<?php
session_start();
require 'includes/db.php';

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    header("Location: login.php");
    exit();
}

$provider_id = $_SESSION['user_id'];

// Handle profile update
if (isset($_POST['update_profile'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $profileError = "Invalid CSRF token. Please refresh the page and try again.";
    } else {
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $profile_pic = trim($_POST['profile_pic']);
        $bio = trim($_POST['bio']);

        // Input validation
        if (empty($name) || !preg_match("/^[a-zA-Z\s'-]+$/", $name)) {
            $profileError = "Please enter a valid name (letters, spaces, hyphens, or apostrophes only).";
        } elseif (empty($phone) || !preg_match("/^[0-9]{10}$/", $phone)) {
            $profileError = "Please enter a valid 10-digit phone number.";
        } elseif (!empty($profile_pic) && !filter_var($profile_pic, FILTER_VALIDATE_URL)) {
            $profileError = "Please enter a valid URL for the profile picture.";
        } else {
            try {
                $stmt = $conn->prepare("UPDATE users SET name = :name, phone = :phone, profile_pic = :profile_pic, bio = :bio WHERE id = :id");
                $stmt->execute([
                    'name' => $name,
                    'phone' => $phone,
                    'profile_pic' => $profile_pic,
                    'bio' => $bio,
                    'id' => $provider_id
                ]);
                $profileSuccess = "Profile updated successfully!";
            } catch (PDOException $e) {
                $profileError = "Failed to update profile: " . $e->getMessage();
            }
        }
    }
}

// Handle service and product selection
if (isset($_POST['save_services_products'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $serviceError = "Invalid CSRF token. Please refresh the page and try again.";
    } else {
        // Delete existing services and products for the provider
        try {
            $stmt = $conn->prepare("DELETE FROM provider_services WHERE provider_id = :provider_id");
            $stmt->execute(['provider_id' => $provider_id]);
            $stmt = $conn->prepare("DELETE FROM provider_products WHERE provider_id = :provider_id");
            $stmt->execute(['provider_id' => $provider_id]);
        } catch (PDOException $e) {
            $serviceError = "Failed to clear existing services/products: " . $e->getMessage();
        }

        // Insert new services
        if (isset($_POST['services']) && is_array($_POST['services']) && !empty($_POST['services'])) {
            $services = array_map('intval', $_POST['services']);
            $placeholders = implode(',', array_fill(0, count($services), '(?, ?)'));
            try {
                $stmt = $conn->prepare("INSERT INTO provider_services (provider_id, service_id) VALUES $placeholders");
                $values = [];
                foreach ($services as $service_id) {
                    $values[] = $provider_id;
                    $values[] = $service_id;
                }
                $stmt->execute($values);
            } catch (PDOException $e) {
                $serviceError = "Failed to save services: " . $e->getMessage();
            }
        } else {
            $serviceError = "Please select at least one service.";
        }

        // Insert new products (validate they belong to selected services)
        if (isset($_POST['products']) && is_array($_POST['products']) && !empty($_POST['services'])) {
            $selected_services = array_map('intval', $_POST['services']);
            
            // Fetch subservices for the selected services
            $stmt = $conn->prepare("SELECT id FROM subservices WHERE service_id IN (" . implode(',', array_fill(0, count($selected_services), '?')) . ")");
            $stmt->execute($selected_services);
            $valid_subservice_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

            // Fetch products under these subservices
            if (!empty($valid_subservice_ids)) {
                $stmt = $conn->prepare("SELECT id FROM products WHERE subservice_id IN (" . implode(',', array_fill(0, count($valid_subservice_ids), '?')) . ")");
                $stmt->execute($valid_subservice_ids);
                $valid_product_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
            } else {
                $valid_product_ids = [];
            }

            foreach ($_POST['products'] as $product_id => $data) {
                if (isset($data['selected']) && $data['selected'] == '1') {
                    $product_id = (int)$product_id;
                    if (in_array($product_id, $valid_product_ids)) {
                        try {
                            $stmt = $conn->prepare("INSERT INTO provider_products (provider_id, product_id) VALUES (:provider_id, :product_id) ON DUPLICATE KEY UPDATE provider_id = :provider_id");
                            $stmt->execute([
                                'provider_id' => $provider_id,
                                'product_id' => $product_id
                            ]);
                        } catch (PDOException $e) {
                            $serviceError = "Failed to save product: " . $e->getMessage();
                        }
                    } else {
                        $serviceError = "Invalid product selected: Product ID $product_id does not belong to the selected services.";
                        break;
                    }
                }
            }
            if (!isset($serviceError)) {
                $serviceSuccess = "Services and products saved successfully!";
            }
        }
    }
}

// Handle availability update and deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Delete availability
    if (isset($_POST['delete_availability'])) {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            $availabilityError = "Invalid CSRF token. Please refresh the page and try again.";
        } else {
            $slot_id = (int)$_POST['slot_id'];
            try {
                $stmt = $conn->prepare("DELETE FROM provider_availability WHERE id = :id AND provider_id = :provider_id");
                $stmt->execute(['id' => $slot_id, 'provider_id' => $provider_id]);
                $availabilitySuccess = "Availability slot deleted successfully!";
            } catch (PDOException $e) {
                $availabilityError = "Failed to delete availability: " . $e->getMessage();
            }
        }
    }

    // Save or update availability
    if (isset($_POST['save_availability'])) {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            $availabilityError = "Invalid CSRF token. Please refresh the page and try again.";
        } else {
            // Delete existing availability for the provider
            try {
                $stmt = $conn->prepare("DELETE FROM provider_availability WHERE provider_id = :provider_id");
                $stmt->execute(['provider_id' => $provider_id]);
            } catch (PDOException $e) {
                $availabilityError = "Failed to clear existing availability: " . $e->getMessage();
            }

            // Insert new availability with predefined time slots
            $days = $_POST['days'] ?? [];
            $time_slots = $_POST['time_slot'] ?? [];
            if (!empty($days) && !empty($time_slots)) {
                try {
                    $stmt = $conn->prepare("INSERT INTO provider_availability (provider_id, day_of_week, start_time, end_time) VALUES (:provider_id, :day, :start_time, :end_time)");
                    foreach ($days as $index => $day) {
                        if (!empty($day) && !empty($time_slots[$index])) {
                            $time_range = explode(' - ', $time_slots[$index]);
                            if (count($time_range) === 2 && preg_match('/^\d{2}:\d{2}$/', $time_range[0]) && preg_match('/^\d{2}:\d{2}$/', $time_range[1])) {
                                $start_time = $time_range[0];
                                $end_time = $time_range[1];
                                $stmt->execute([
                                    'provider_id' => $provider_id,
                                    'day' => $day,
                                    'start_time' => $start_time,
                                    'end_time' => $end_time
                                ]);
                            } else {
                                $availabilityError = "Invalid time slot format for $day.";
                                break;
                            }
                        }
                    }
                    if (!isset($availabilityError)) {
                        $availabilitySuccess = "Availability saved successfully!";
                    }
                } catch (PDOException $e) {
                    $availabilityError = "Failed to save availability: " . $e->getMessage();
                }
            } else {
                $availabilityError = "Please select at least one day and time slot.";
            }
        }
    }
}

// Handle booking actions (accept/reject/complete)
if (isset($_POST['action'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $actionError = "Invalid CSRF token. Please refresh the page and try again.";
    } else {
        $booking_id = (int)$_POST['booking_id'];
        $action = $_POST['action'];

        if ($booking_id && in_array($action, ['accept', 'reject', 'complete'])) {
            try {
                // Verify the provider is assigned to this booking
                $stmt = $conn->prepare("
                    SELECT COUNT(*) FROM booking_service_assignments
                    WHERE booking_id = :booking_id AND provider_id = :provider_id
                ");
                $stmt->execute(['booking_id' => $booking_id, 'provider_id' => $provider_id]);
                $is_assigned = $stmt->fetchColumn() > 0;

                if ($is_assigned) {
                    $stmt = $conn->prepare("SELECT status FROM bookings WHERE id = :id");
                    $stmt->execute(['id' => $booking_id]);
                    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($booking) {
                        if ($action === 'accept' && $booking['status'] === 'pending') {
                            $stmt = $conn->prepare("UPDATE bookings SET status = 'accepted' WHERE id = :id");
                            $stmt->execute(['id' => $booking_id]);
                            $actionSuccess = "Booking accepted successfully!";
                        } elseif ($action === 'reject' && $booking['status'] === 'pending') {
                            $stmt = $conn->prepare("UPDATE bookings SET status = 'rejected' WHERE id = :id");
                            $stmt->execute(['id' => $booking_id]);
                            $actionSuccess = "Booking rejected successfully!";
                        } elseif ($action === 'complete' && $booking['status'] === 'accepted') {
                            $stmt = $conn->prepare("UPDATE bookings SET status = 'completed' WHERE id = :id");
                            $stmt->execute(['id' => $booking_id]);
                            $actionSuccess = "Booking completed successfully!";
                        } else {
                            $actionError = "Invalid action for the current booking status.";
                        }
                    } else {
                        $actionError = "Booking does not exist.";
                    }
                } else {
                    $actionError = "You are not assigned to this booking.";
                }
            } catch (PDOException $e) {
                $actionError = "Failed to update booking status: " . $e->getMessage();
            }
        } else {
            $actionError = "Invalid request.";
        }
    }
}

// Fetch provider details
try {
    $stmt = $conn->prepare("SELECT name, phone, profile_pic, bio FROM users WHERE id = :id");
    $stmt->execute(['id' => $provider_id]);
    $provider = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $provider = [];
}

// Fetch all services
try {
    $servicesStmt = $conn->prepare("SELECT * FROM services");
    $servicesStmt->execute();
    $allServices = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $allServices = [];
}

// Fetch provider's selected services
try {
    $selectedServicesStmt = $conn->prepare("SELECT service_id FROM provider_services WHERE provider_id = :provider_id");
    $selectedServicesStmt->execute(['provider_id' => $provider_id]);
    $selectedServices = $selectedServicesStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $selectedServices = [];
}

// Fetch provider's availability (with IDs for deletion)
try {
    $availabilityStmt = $conn->prepare("SELECT id, day_of_week, start_time, end_time FROM provider_availability WHERE provider_id = :provider_id");
    $availabilityStmt->execute(['provider_id' => $provider_id]);
    $availability = $availabilityStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $availability = [];
}

// Fetch bookings for this provider with pagination
$items_per_page = 10;
$current_page = isset($_GET['booking_page']) ? (int)$_GET['booking_page'] : 1;
$offset = ($current_page - 1) * $items_per_page;

try {
    // Count total bookings for pagination
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT b.id)
        FROM bookings b
        JOIN booking_service_assignments bsa ON b.id = bsa.booking_id
        WHERE bsa.provider_id = :provider_id
    ");
    $stmt->execute(['provider_id' => $provider_id]);
    $total_bookings = $stmt->fetchColumn();
    $total_pages = ceil($total_bookings / $items_per_page);

    // Fetch bookings
    $stmt = $conn->prepare("
        SELECT b.id, b.service_ids, b.day, b.time_slot, b.status, 
               u.name AS customer_name, u.phone AS customer_phone, u.address AS customer_address
        FROM bookings b
        JOIN users u ON b.customer_id = u.id
        JOIN booking_service_assignments bsa ON b.id = bsa.booking_id
        WHERE bsa.provider_id = :provider_id
        GROUP BY b.id
        ORDER BY b.created_at DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':provider_id', $provider_id, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch service names for each booking
    $bookingServices = [];
    foreach ($bookings as $booking) {
        $bookingId = $booking['id'];
        $serviceIds = json_decode($booking['service_ids'], true);
        if (is_array($serviceIds) && !empty($serviceIds)) {
            $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
            $stmt = $conn->prepare("SELECT name FROM services WHERE id IN ($placeholders)");
            $stmt->execute($serviceIds);
            $bookingServices[$bookingId] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $bookingServices[$bookingId] = ['No services assigned'];
        }
    }
} catch (PDOException $e) {
    $bookings = [];
    $bookingServices = [];
    $total_pages = 1;
}

// Fetch job counts
try {
    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT b.id)
        FROM bookings b
        JOIN booking_service_assignments bsa ON b.id = bsa.booking_id
        WHERE bsa.provider_id = :provider_id AND b.status = 'completed'
    ");
    $stmt->execute(['provider_id' => $provider_id]);
    $completedJobs = $stmt->fetchColumn() ?: 0;

    $stmt = $conn->prepare("
        SELECT COUNT(DISTINCT b.id)
        FROM bookings b
        JOIN booking_service_assignments bsa ON b.id = bsa.booking_id
        WHERE bsa.provider_id = :provider_id AND b.status = 'pending'
    ");
    $stmt->execute(['provider_id' => $provider_id]);
    $pendingJobs = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $completedJobs = 0;
    $pendingJobs = 0;
}

// Determine the current page
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Define predefined time slots
$timeSlots = [
    '09:00 - 12:00',
    '12:00 - 15:00',
    '15:00 - 18:00',
    '18:00 - 21:00'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provider Panel - FixO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f7fa;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
        }
        .sidebar {
            width: 250px;
            height: 100vh;
            background: linear-gradient(135deg, #f9f9f9 0%, #e6ecef 100%);
            position: fixed;
            top: 0;
            left: 0;
            padding-top: 20px;
            transition: all 0.3s ease;
            z-index: 100;
        }
        .sidebar .logo {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1a2526;
            text-align: center;
            padding: 20px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .sidebar .logo span {
            color: #e83e8c;
        }
        .sidebar .nav-item {
            padding: 15px 20px;
            color: #343a40;
            font-weight: 600;
            text-decoration: none;
            display: block;
            transition: all 0.3s ease;
        }
        .sidebar .nav-item:hover,
        .sidebar .nav-item.active {
            color: #e83e8c;
            background: rgba(232, 62, 140, 0.1);
            transform: translateX(5px);
        }
        .sidebar .nav-item i {
            margin-right: 10px;
        }
        .content {
            margin-left: 250px;
            padding: 20px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .card-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1a2526;
        }
        .card-text {
            font-size: 1.5rem;
            font-weight: 800;
            color: #e83e8c;
        }
        .profile-img {
            max-width: 150px;
            border-radius: 50%;
            margin-bottom: 15px;
        }
        .btn-save {
            background: linear-gradient(90deg, #e83e8c, #ff6f91);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        .btn-save:hover {
            background: linear-gradient(90deg, #ff6f91, #e83e8c);
            transform: translateY(-2px);
        }
        .service-list, .product-list, .availability-list {
            list-style-type: none;
            padding-left: 0;
        }
        .pink-arrow {
            color: #e83e8c;
            margin-right: 5px;
        }
        .time-slot {
            margin-bottom: 10px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .delete-btn {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .delete-btn:hover {
            background: #c82333;
            transform: translateY(-1px);
        }
        .product-image {
            max-width: 100px;
            max-height: 100px;
            border-radius: 5px;
            margin-right: 10px;
        }
        .booking-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .booking-table th, .booking-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        .booking-table th {
            background: #f8f9fa;
            color: #1a2526;
            font-weight: 600;
        }
        .booking-table td {
            color: #6c757d;
        }
        .status-pending {
            color: #e83e8c;
            font-weight: 600;
        }
        .status-accepted {
            color: #28a745;
            font-weight: 600;
        }
        .status-completed {
            color: #17a2b8;
            font-weight: 600;
        }
        .status-rejected {
            color: #dc3545;
            font-weight: 600;
        }
        .action-buttons form {
            display: inline-block;
            margin-right: 5px;
        }
        .btn-accept {
            background: #28a745;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .btn-reject {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .btn-complete {
            background: #17a2b8;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .btn-accept:hover, .btn-reject:hover, .btn-complete:hover {
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        .alert {
            border-radius: 10px;
            margin-bottom: 20px;
            padding: 15px;
            font-weight: 500;
        }
        .alert-success {
            background: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
        }
        .alert-danger {
            background: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
        #product-section {
            display: none;
        }
        #save-btn {
            display: none;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .content {
                margin-left: 0;
            }
            .booking-table th, .booking-table td {
                font-size: 0.9rem;
                padding: 8px;
            }
            .booking-table {
                display: block;
                overflow-x: auto;
            }
            .product-image {
                max-width: 50px;
                max-height: 50px;
            }
            .time-slot {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo">
            <i class="fas fa-wrench"></i> fix<span>O</span>
        </div>
        <a href="provider_panel.php?page=dashboard" class="nav-item <?php echo ($page === 'dashboard') ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="provider_panel.php?page=profile" class="nav-item <?php echo ($page === 'profile') ? 'active' : ''; ?>">
            <i class="fas fa-user"></i> Profile
        </a>
        <a href="provider_panel.php?page=services" class="nav-item <?php echo ($page === 'services') ? 'active' : ''; ?>">
            <i class="fas fa-tools"></i> Services
        </a>
        <a href="provider_panel.php?page=availability" class="nav-item <?php echo ($page === 'availability') ? 'active' : ''; ?>">
            <i class="fas fa-calendar"></i> Availability
        </a>
        <a href="provider_panel.php?page=bookings" class="nav-item <?php echo ($page === 'bookings') ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i> Bookings
        </a>
        <a href="logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>

    <div class="content">
        <?php if (isset($profileSuccess)): ?>
            <div class='alert alert-success'><?php echo htmlspecialchars($profileSuccess); ?></div>
        <?php endif; ?>
        <?php if (isset($profileError)): ?>
            <div class='alert alert-danger'><?php echo htmlspecialchars($profileError); ?></div>
        <?php endif; ?>
        <?php if (isset($serviceSuccess)): ?>
            <div class='alert alert-success'><?php echo htmlspecialchars($serviceSuccess); ?></div>
        <?php endif; ?>
        <?php if (isset($serviceError)): ?>
            <div class='alert alert-danger'><?php echo htmlspecialchars($serviceError); ?></div>
        <?php endif; ?>
        <?php if (isset($availabilitySuccess)): ?>
            <div class='alert alert-success'><?php echo htmlspecialchars($availabilitySuccess); ?></div>
        <?php endif; ?>
        <?php if (isset($availabilityError)): ?>
            <div class='alert alert-danger'><?php echo htmlspecialchars($availabilityError); ?></div>
        <?php endif; ?>
        <?php if (isset($actionSuccess)): ?>
            <div class='alert alert-success'><?php echo htmlspecialchars($actionSuccess); ?></div>
        <?php endif; ?>
        <?php if (isset($actionError)): ?>
            <div class='alert alert-danger'><?php echo htmlspecialchars($actionError); ?></div>
        <?php endif; ?>

        <?php switch ($page) {
            case 'dashboard':
                echo "<h2>Dashboard</h2>";
                echo "<div class='row mt-4'>";
                echo "<div class='col-md-6 mb-3'><div class='card p-3'><div class='card-title'>Completed Jobs</div><div class='card-text'>" . $completedJobs . "</div></div></div>";
                echo "<div class='col-md-6 mb-3'><div class='card p-3'><div class='card-title'>Pending Jobs</div><div class='card-text'>" . $pendingJobs . "</div></div></div>";
                echo "</div>";
                break;
            case 'profile':
                echo "<h2>Profile</h2>";
                ?>
                <div class="card p-4">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div class="mb-3">
                            <label class="form-label">Profile Picture URL</label>
                            <input type="text" name="profile_pic" class="form-control" value="<?php echo htmlspecialchars($provider['profile_pic'] ?? ''); ?>">
                            <?php if ($provider['profile_pic']): ?>
                                <img src="<?php echo htmlspecialchars($provider['profile_pic']); ?>" alt="Profile Picture" class="profile-img mt-2">
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($provider['name'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($provider['phone'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" class="form-control"><?php echo htmlspecialchars($provider['bio'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-save w-100">Update Profile</button>
                    </form>
                </div>
                <?php
                break;
            case 'services':
                echo "<h2>Services & Products</h2>";
                ?>
                <div class="card p-4">
                    <form method="POST" id="services-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <h4>Select Services</h4>
                        <?php foreach ($allServices as $service): ?>
                            <div class="form-check mb-2">
                                <input type="checkbox" name="services[]" value="<?php echo htmlspecialchars($service['id']); ?>" 
                                       id="service_<?php echo htmlspecialchars($service['id']); ?>" 
                                       <?php echo in_array($service['id'], $selectedServices) ? 'checked' : ''; ?>
                                       onchange="toggleProductSection()">
                                <label class="form-check-label" for="service_<?php echo htmlspecialchars($service['id']); ?>">
                                    <i class="<?php echo htmlspecialchars($service['icon'] ?? 'fas fa-tools'); ?>"></i> <?php echo htmlspecialchars($service['name']); ?>
                                </label>
                            </div>
                        <?php endforeach; ?>

                        <div id="product-section">
                            <!-- Subservices and products will be populated via AJAX -->
                        </div>

                        <button type="submit" name="save_services_products" class="btn btn-save mt-3" id="save-btn">Save Services & Products</button>
                    </form>
                </div>
                <?php
                break;
            case 'availability':
                echo "<h2>Availability</h2>";
                ?>
                <div class="card p-4">
                    <form method="POST" id="availability-form">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <div id="availability-slots">
                            <?php foreach ($availability as $index => $slot): ?>
                                <div class="time-slot mb-3" data-slot-id="<?php echo htmlspecialchars($slot['id']); ?>">
                                    <select name="days[]" class="form-select" required>
                                        <option value="Monday" <?php echo $slot['day_of_week'] === 'Monday' ? 'selected' : ''; ?>>Monday</option>
                                        <option value="Tuesday" <?php echo $slot['day_of_week'] === 'Tuesday' ? 'selected' : ''; ?>>Tuesday</option>
                                        <option value="Wednesday" <?php echo $slot['day_of_week'] === 'Wednesday' ? 'selected' : ''; ?>>Wednesday</option>
                                        <option value="Thursday" <?php echo $slot['day_of_week'] === 'Thursday' ? 'selected' : ''; ?>>Thursday</option>
                                        <option value="Friday" <?php echo $slot['day_of_week'] === 'Friday' ? 'selected' : ''; ?>>Friday</option>
                                        <option value="Saturday" <?php echo $slot['day_of_week'] === 'Saturday' ? 'selected' : ''; ?>>Saturday</option>
                                        <option value="Sunday" <?php echo $slot['day_of_week'] === 'Sunday' ? 'selected' : ''; ?>>Sunday</option>
                                    </select>
                                    <select name="time_slot[]" class="form-select" required>
                                        <?php foreach ($timeSlots as $timeSlot): ?>
                                            <option value="<?php echo htmlspecialchars($timeSlot); ?>" <?php echo ($slot['start_time'] . ' - ' . $slot['end_time'] === $timeSlot) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($timeSlot); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="delete-btn" onclick="deleteAvailabilitySlot(this)">Delete</button>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($availability)): ?>
                                <div class="time-slot mb-3">
                                    <select name="days[]" class="form-select" required>
                                        <option value="Monday">Monday</option>
                                        <option value="Tuesday">Tuesday</option>
                                        <option value="Wednesday">Wednesday</option>
                                        <option value="Thursday">Thursday</option>
                                        <option value="Friday">Friday</option>
                                        <option value="Saturday">Saturday</option>
                                        <option value="Sunday">Sunday</option>
                                    </select>
                                    <select name="time_slot[]" class="form-select" required>
                                        <?php foreach ($timeSlots as $timeSlot): ?>
                                            <option value="<?php echo htmlspecialchars($timeSlot); ?>"><?php echo htmlspecialchars($timeSlot); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="button" class="delete-btn" onclick="deleteAvailabilitySlot(this)">Delete</button>
                                </div>
                            <?php endif; ?>
                        </div>
                        <a href="#" class="add-slot-btn" onclick="addAvailabilitySlot(event)">+ Add Another Slot</a>
                        <button type="submit" name="save_availability" class="btn btn-save mt-3">Save Availability</button>
                    </form>
                </div>
                <?php
                break;
            case 'bookings':
                echo "<h2>Bookings</h2>";
                ?>
                <div class="card p-4">
                    <?php if (!empty($bookings)): ?>
                        <table class="booking-table">
                            <thead>
                                <tr>
                                    <th>Customer Name</th>
                                    <th>Phone</th>
                                    <th>Address</th>
                                    <th>Services</th>
                                    <th>Day</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bookings as $booking): ?>
                                    <?php $bookingId = $booking['id']; ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($booking['customer_name']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['customer_phone']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['customer_address'] ?? 'Not provided'); ?></td>
                                        <td>
                                            <ul class="service-list">
                                                <?php foreach ($bookingServices[$bookingId] as $service): ?>
                                                    <li><span class="pink-arrow">➜</span> <?php echo htmlspecialchars($service); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </td>
                                        <td><?php echo htmlspecialchars($booking['day']); ?></td>
                                        <td><?php echo htmlspecialchars($booking['time_slot']); ?></td>
                                        <td class="status-<?php echo htmlspecialchars($booking['status']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($booking['status'])); ?>
                                        </td>
                                        <td class="action-buttons">
                                            <?php if ($booking['status'] === 'pending'): ?>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['id']); ?>">
                                                    <input type="hidden" name="action" value="accept">
                                                    <button type="submit" class="btn-accept">Accept</button>
                                                </form>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['id']); ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" class="btn-reject">Reject</button>
                                                </form>
                                            <?php elseif ($booking['status'] === 'accepted'): ?>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                    <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['id']); ?>">
                                                    <input type="hidden" name="action" value="complete">
                                                    <button type="submit" class="btn-complete">Complete</button>
                                                </form>
                                            <?php else: ?>
                                                <span>-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php
                        if ($total_pages > 1) {
                            echo '<nav aria-label="Page navigation"><ul class="pagination mt-3">';
                            for ($i = 1; $i <= $total_pages; $i++) {
                                echo '<li class="page-item' . ($i === $current_page ? ' active' : '') . '">';
                                echo '<a class="page-link" href="provider_panel.php?page=bookings&booking_page=' . $i . '">' . $i . '</a>';
                                echo '</li>';
                            }
                            echo '</ul></nav>';
                        }
                        ?>
                    <?php else: ?>
                        <p>No bookings available.</p>
                    <?php endif; ?>
                </div>
                <?php
                break;
            default:
                echo "<h2>Dashboard</h2>";
                echo "<div class='row mt-4'>";
                echo "<div class='col-md-6 mb-3'><div class='card p-3'><div class='card-title'>Completed Jobs</div><div class='card-text'>" . $completedJobs . "</div></div></div>";
                echo "<div class='col-md-6 mb-3'><div class='card p-3'><div class='card-title'>Pending Jobs</div><div class='card-text'>" . $pendingJobs . "</div></div></div>";
                echo "</div>";
                break;
        }
        ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function addAvailabilitySlot(event) {
            event.preventDefault();
            const container = document.getElementById('availability-slots');
            const newSlot = document.createElement('div');
            newSlot.className = 'time-slot mb-3';
            newSlot.innerHTML = `
                <select name="days[]" class="form-select" required>
                    <option value="Monday">Monday</option>
                    <option value="Tuesday">Tuesday</option>
                    <option value="Wednesday">Wednesday</option>
                    <option value="Thursday">Thursday</option>
                    <option value="Friday">Friday</option>
                    <option value="Saturday">Saturday</option>
                    <option value="Sunday">Sunday</option>
                </select>
                <select name="time_slot[]" class="form-select" required>
                    <?php foreach ($timeSlots as $timeSlot): ?>
                        <option value="<?php echo htmlspecialchars($timeSlot); ?>"><?php echo htmlspecialchars($timeSlot); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="delete-btn" onclick="deleteAvailabilitySlot(this)">Delete</button>
            `;
            container.appendChild(newSlot);
        }

        function deleteAvailabilitySlot(button) {
            const slotDiv = button.parentElement;
            const slotId = slotDiv.getAttribute('data-slot-id');
            if (slotId) {
                if (confirm('Are you sure you want to delete this availability slot?')) {
                    const formData = new FormData();
                    formData.append('delete_availability', '1');
                    formData.append('slot_id', slotId);
                    formData.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>');

                    fetch('provider_panel.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text())
                    .then(() => {
                        slotDiv.remove();
                        location.reload(); // Reload to reflect changes
                    })
                    .catch(error => console.error('Error:', error));
                }
            } else {
                slotDiv.remove(); // Remove new (unsaved) slot immediately
            }
        }

        function toggleProductSection() {
            const serviceCheckboxes = document.querySelectorAll('input[name="services[]"]');
            const productSection = document.getElementById('product-section');
            const saveButton = document.getElementById('save-btn');
            const selectedServices = Array.from(serviceCheckboxes)
                .filter(checkbox => checkbox.checked)
                .map(checkbox => checkbox.value);

            if (selectedServices.length > 0) {
                // Make AJAX request to fetch subservices and products
                fetch('fetch_subservices_products.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'service_ids=' + encodeURIComponent(JSON.stringify(selectedServices)) + '&csrf_token=' + encodeURIComponent('<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>')
                })
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        console.error(data.error);
                        productSection.innerHTML = '<p>Error loading subservices and products.</p>';
                        productSection.style.display = 'block';
                        saveButton.style.display = 'block';
                    } else {
                        productSection.innerHTML = data.html;
                        productSection.style.display = 'block';
                        saveButton.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    productSection.innerHTML = '<p>Error loading subservices and products.</p>';
                    productSection.style.display = 'block';
                    saveButton.style.display = 'block';
                });
            } else {
                productSection.style.display = 'none';
                saveButton.style.display = 'none';
                productSection.innerHTML = ''; // Clear content when no services are selected
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', () => {
            toggleProductSection();
        });
    </script>
</body>
</html>
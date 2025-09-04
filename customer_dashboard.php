<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

$customer_id = $_SESSION['user_id'];

// Handle profile update
if (isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $profile_pic = trim($_POST['profile_pic']);

    // Basic input validation
    if (empty($name) || !preg_match("/^[a-zA-Z\s'-]+$/", $name)) {
        $profileError = "Please enter a valid name (letters, spaces, hyphens, or apostrophes only).";
    } elseif (empty($phone) || !preg_match("/^[0-9]{10}$/", $phone)) {
        $profileError = "Please enter a valid 10-digit phone number.";
    } elseif (!empty($profile_pic) && !filter_var($profile_pic, FILTER_VALIDATE_URL)) {
        $profileError = "Please enter a valid URL for the profile picture.";
    } else {
        try {
            $stmt = $conn->prepare("UPDATE users SET name = :name, phone = :phone, address = :address, profile_pic = :profile_pic WHERE id = :id");
            $stmt->execute([
                'name' => $name,
                'phone' => $phone,
                'address' => $address,
                'profile_pic' => $profile_pic,
                'id' => $customer_id
            ]);
            $profileSuccess = "Profile updated successfully!";
        } catch (PDOException $e) {
            $profileError = "Failed to update profile: " . $e->getMessage();
        }
    }
}

// Fetch customer details
try {
    $stmt = $conn->prepare("SELECT name, phone, address, profile_pic FROM users WHERE id = :id");
    $stmt->execute(['id' => $customer_id]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $customer = [];
    echo "<!-- Error fetching customer details: " . $e->getMessage() . " -->";
}

// Fetch bookings for this customer with provider details
$bookings = [];
$bookingServices = [];
$bookingProviders = [];
try {
    // Fetch bookings for the customer
    $stmt = $conn->prepare("
        SELECT b.id, b.service_ids, b.day, b.time_slot, b.status, b.total_price
        FROM bookings b
        WHERE b.customer_id = :customer_id
        ORDER BY b.created_at DESC
    ");
    $stmt->execute(['customer_id' => $customer_id]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "<!-- Debug: Fetched bookings: " . print_r($bookings, true) . " -->";

    // For each booking, fetch the services and assigned providers
    foreach ($bookings as $booking) {
        $bookingId = $booking['id'];
        $serviceIds = json_decode($booking['service_ids'], true);

        // Fetch service names
        if (is_array($serviceIds) && !empty($serviceIds)) {
            $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
            $stmt = $conn->prepare("SELECT id, name FROM services WHERE id IN ($placeholders)");
            $stmt->execute($serviceIds);
            $bookingServices[$bookingId] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $bookingServices[$bookingId] = [];
        }
        echo "<!-- Debug: Services for booking ID $bookingId: " . print_r($bookingServices[$bookingId], true) . " -->";

        // Fetch assigned providers (only name and phone)
        $providerQuery = "
            SELECT bsa.service_id, u.id AS provider_id, u.name AS provider_name, u.phone AS provider_phone
            FROM booking_service_assignments bsa
            JOIN users u ON bsa.provider_id = u.id
            WHERE bsa.booking_id = :booking_id
        ";
        echo "<!-- Debug: Provider query for booking ID $bookingId: $providerQuery -->";
        $stmt = $conn->prepare($providerQuery);
        $stmt->execute(['booking_id' => $bookingId]);
        $bookingProviders[$bookingId] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<!-- Debug: Providers for booking ID $bookingId: " . print_r($bookingProviders[$bookingId], true) . " -->";
    }
} catch (PDOException $e) {
    $bookings = [];
    echo "<!-- Error fetching bookings: " . $e->getMessage() . " -->";
}
?>

<?php require 'includes/header.php'; ?>

<title>Customer Dashboard - FixO</title>

<!-- Page-specific styles -->
<style>
    .dashboard-container {
        display: flex;
        padding: 100px 0;
        min-height: calc(100vh - 80px);
        position: relative;
        overflow: hidden;
    }
    .dashboard-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: url('https://www.transparenttextures.com/patterns/white-diamond.png');
        opacity: 0.05;
        z-index: -1;
    }
    .profile-sidebar {
        width: 300px;
        background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
        border-right: 1px solid rgba(233, 236, 239, 0.5);
        padding: 30px;
        position: sticky;
        top: 80px;
        height: calc(100vh - 80px);
        display: flex;
        flex-direction: column;
        align-items: center;
        box-shadow: 5px 0 20px rgba(0, 0, 0, 0.05);
        transition: transform 0.3s ease;
    }
    .profile-sidebar:hover {
        transform: translateY(-5px);
    }
    .profile-pic {
        max-width: 150px;
        border-radius: 50%;
        margin-bottom: 20px;
        border: 4px solid #ff4d94;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    .profile-pic:hover {
        transform: scale(1.1);
        box-shadow: 0 0 15px rgba(255, 77, 148, 0.3);
    }
    .profile-name {
        font-size: 1.8rem;
        font-weight: 700;
        color: #1a2526;
        margin-bottom: 15px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }
    .btn-edit {
        background: linear-gradient(90deg, #2c3738, #4a5d62);
        color: white;
        border: none;
        padding: 12px 25px;
        border-radius: 30px;
        font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: 0 5px 15px rgba(44, 55, 56, 0.2);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .btn-edit:hover {
        background: linear-gradient(90deg, #4a5d62, #2c3738);
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(44, 55, 56, 0.3);
    }
    .btn-edit i {
        font-size: 1.2rem;
    }
    .dashboard-content {
        flex: 1;
        padding: 40px 60px;
        background: rgba(255, 255, 255, 0.9);
        border-radius: 20px;
        margin: 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        display: flex;
        flex-direction: column;
        gap: 30px;
    }
    .dashboard-content h2 {
        font-size: 3.5rem;
        font-weight: 800;
        color: #1a2526;
        margin-bottom: 25px;
        text-transform: uppercase;
        letter-spacing: 2px;
        position: relative;
        display: inline-block;
    }
    .dashboard-content h2::after {
        content: '';
        position: absolute;
        bottom: -12px;
        left: 50%;
        transform: translateX(-50%);
        width: 60%;
        height: 5px;
        background: linear-gradient(90deg, #ff4d94, #ff6f91);
        border-radius: 3px;
    }
    .dashboard-content p {
        color: #6c757d;
        font-size: 1.3rem;
        margin-bottom: 40px;
        font-weight: 500;
        letter-spacing: 0.5px;
    }
    .profile-edit {
        background: white;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        transition: all 0.4s ease;
        display: none; /* Hidden by default */
    }
    .profile-edit.active {
        display: block;
    }
    .profile-edit form .form-label {
        font-weight: 600;
        color: #1a2526;
    }
    .profile-edit .form-control {
        border-radius: 10px;
        border-color: #e9ecef;
        transition: border-color 0.3s ease;
    }
    .profile-edit .form-control:focus {
        border-color: #ff4d94;
        box-shadow: 0 0 10px rgba(255, 77, 148, 0.2);
    }
    .profile-edit .btn-edit {
        background: linear-gradient(90deg, #ff4d94, #ff6f91);
        width: auto;
        margin-top: 20px;
    }
    .profile-edit .btn-edit:hover {
        background: linear-gradient(90deg, #ff6f91, #ff4d94);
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
    .booking-section {
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.08);
        flex: 1;
    }
    .booking-section h3 {
        font-size: 2rem;
        color: #2c3738;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
        justify-content: center;
    }
    .booking-table {
        width: 100%;
        border-collapse: collapse;
    }
    .booking-table th, .booking-table td {
        padding: 15px;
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
        color: #ff4d94;
        font-weight: 600;
    }
    .status-accepted {
        color: #28a745;
        font-weight: 600;
    }
    .status-rejected {
        color: #dc3545;
        font-weight: 600;
    }
    .status-completed {
        color: #17a2b8;
        font-weight: 600;
    }
    .fade-in {
        animation: fadeIn 0.5s ease-in-out;
    }
    @keyframes fadeIn {
        0% { opacity: 0; transform: translateY(20px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    @media (max-width: 768px) {
        .dashboard-container {
            flex-direction: column;
            padding: 60px 15px;
        }
        .profile-sidebar {
            width: 100%;
            position: relative;
            height: auto;
            border-right: none;
            border-bottom: 1px solid rgba(233, 236, 239, 0.5);
            padding: 20px;
        }
        .dashboard-content {
            padding: 20px;
            margin: 10px;
        }
        .dashboard-content h2 {
            font-size: 2.5rem;
        }
        .profile-edit, .booking-section {
            padding: 20px;
        }
        .btn-edit {
            width: 100%;
            margin-top: 10px;
        }
        .dashboard-content {
            gap: 20px;
        }
        .booking-table th, .booking-table td {
            font-size: 0.9rem;
            padding: 10px;
        }
        .booking-table {
            display: block;
            overflow-x: auto;
        }
    }
</style>

<div class="dashboard-container">
    <div class="profile-sidebar">
        <?php if ($customer['profile_pic']): ?>
            <img src="<?php echo htmlspecialchars($customer['profile_pic']); ?>" alt="Profile Picture" class="profile-pic">
        <?php else: ?>
            <div class="profile-pic" style="width: 150px; height: 150px; background: linear-gradient(135deg, #e9ecef, #dee2e6); border-radius: 50%;"></div>
        <?php endif; ?>
        <div class="profile-name"><?php echo htmlspecialchars($customer['name'] ?? 'Unnamed Customer'); ?></div>
        <button class="btn btn-edit mt-4" onclick="showEditProfile()">
            <i class="fas fa-edit"></i> Edit Profile
        </button>
    </div>
    <div class="dashboard-content">
        <h2 class="fade-in">Dashboard</h2>
        <p class="fade-in">Manage your profile and bookings here.</p>
        <div class="profile-edit fade-in" id="profile-edit">
            <?php if (isset($profileSuccess)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($profileSuccess); ?></div>
            <?php endif; ?>
            <?php if (isset($profileError)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($profileError); ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($customer['name'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control"><?php echo htmlspecialchars($customer['address'] ?? ''); ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Profile Picture URL</label>
                    <input type="text" name="profile_pic" class="form-control" value="<?php echo htmlspecialchars($customer['profile_pic'] ?? ''); ?>">
                </div>
                <button type="submit" name="update_profile" class="btn btn-edit">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>
        <div class="booking-section fade-in">
            <h3><i class="fas fa-calendar-alt"></i> My Bookings</h3>
            <?php if (!empty($bookings)): ?>
                <table class="booking-table">
                    <thead>
                        <tr>
                            <th>Services</th>
                            <th>Provider(s)</th>
                            <th>Phone</th>
                            <th>Day</th>
                            <th>Time</th>
                            <th>Status</th>
                            <th>Total Price (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <?php
                            $bookingId = $booking['id'];
                            echo "<!-- Debug: Booking ID: $bookingId, Status: {$booking['status']}, Total Price: {$booking['total_price']} -->";
                            ?>
                            <tr>
                                <td>
                                    <?php
                                    if (!empty($bookingServices[$bookingId])) {
                                        echo implode(', ', array_map(function($service) {
                                            return htmlspecialchars($service['name']);
                                        }, $bookingServices[$bookingId]));
                                    } else {
                                        echo "No services assigned";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if (!empty($bookingProviders[$bookingId])) {
                                        $providerDetails = array_map(function($provider) use ($bookingServices, $bookingId) {
                                            $serviceName = 'Unknown Service';
                                            if (isset($bookingServices[$bookingId]) && is_array($bookingServices[$bookingId])) {
                                                foreach ($bookingServices[$bookingId] as $service) {
                                                    if ($service['id'] == $provider['service_id']) {
                                                        $serviceName = $service['name'];
                                                        break;
                                                    }
                                                }
                                            }
                                            return htmlspecialchars($provider['provider_name']) . " (" . htmlspecialchars($serviceName) . ")";
                                        }, $bookingProviders[$bookingId]);
                                        echo implode(', ', $providerDetails);
                                    } else {
                                        echo "Not assigned";
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                    if (!empty($bookingProviders[$bookingId])) {
                                        $phones = array_unique(array_map(function($provider) {
                                            return htmlspecialchars($provider['provider_phone']);
                                        }, $bookingProviders[$bookingId]));
                                        echo implode(', ', $phones);
                                    } else {
                                        echo "Not assigned";
                                    }
                                    ?>
                                </td>
                                <td><?php echo htmlspecialchars($booking['day']); ?></td>
                                <td><?php echo htmlspecialchars($booking['time_slot']); ?></td>
                                <td class="status-<?php echo htmlspecialchars($booking['status']); ?>">
                                    <?php echo htmlspecialchars(ucfirst($booking['status'])); ?>
                                </td>
                                <td><?php echo htmlspecialchars(number_format($booking['total_price'], 2)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No bookings available.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function showEditProfile() {
        const profileEdit = document.getElementById('profile-edit');
        profileEdit.classList.add('active');
    }

    window.addEventListener('scroll', () => {
        document.querySelectorAll('.fade-in').forEach((element) => {
            const rect = element.getBoundingClientRect();
            if (rect.top < window.innerHeight && rect.bottom > 0) {
                element.classList.add('fade-in');
            }
        });
    });
</script>
</body>
</html>
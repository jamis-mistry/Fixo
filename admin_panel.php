<?php
// Start output buffering to prevent header errors
ob_start();

// Check if session is not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
} else {
    error_log("Session already active before admin_panel.php at " . __FILE__ . " line " . __LINE__);
}

require 'includes/db.php';

// Check admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    ob_end_flush(); // Flush the buffer and end it
    exit();
}

// Determine the current page
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$selectedServiceId = isset($_GET['service_id']) ? (int)$_GET['service_id'] : 0;
$selectedSubserviceId = isset($_GET['subservice_id']) ? (int)$_GET['subservice_id'] : 0;

// Include the appropriate page based on the 'page' parameter
$pageFile = 'admin_' . $page . '.php';
if (!file_exists($pageFile)) {
    $pageFile = 'admin_dashboard.php'; // Default to dashboard if page is invalid
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - FixO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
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
        background: white; /* Remains white */
        position: fixed;
        top: 0;
        left: 0;
        padding-top: 20px;
        transition: all 0.3s ease;
        z-index: 100;
        overflow-x: hidden; /* Remove horizontal scrollbar */
        overflow-y: auto; /* Keep vertical scrollbar if needed */
    }
    .sidebar::-webkit-scrollbar {
        width: 8px;
    }
    .sidebar::-webkit-scrollbar-track {
        background: #fff5f8; /* Changed to a very pale pink */
    }
    .sidebar::-webkit-scrollbar-thumb {
        background: #ffccd5; /* Changed to light pink */
        border-radius: 4px;
    }
    .sidebar::-webkit-scrollbar-thumb:hover {
        background: #ff99ac; /* Changed to a slightly darker light pink */
    }
    .sidebar.collapsed {
        width: 60px; /* Collapsed width */
    }
    .sidebar .toggle-btn {
        position: absolute;
        top: 10px;
        right: -40px;
        background: #e83e8c; /* Kept the same */
        border: none;
        color: white; /* Kept the same */
        padding: 10px;
        border-radius: 0 5px 5px 0;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 1.2rem;
    }
    .sidebar .toggle-btn:hover {
        background: #ff6f91; /* Kept the same */
    }
    .sidebar .logo {
        font-size: 1.8rem;
        font-weight: 700;
        color: #1a2526; /* Kept the same */
        text-align: center;
        padding: 20px 0;
        border-bottom: 1px solid #e9ecef; /* Kept the same */
        transition: opacity 0.3s ease;
    }
    .sidebar .logo span {
        color: #e83e8c; /* Kept the same for brand consistency */
    }
    .sidebar.collapsed .logo {
        opacity: 0;
        visibility: hidden;
    }
    .sidebar .nav-item {
        padding: 15px 20px;
        color: #4a5d62; /* Kept the same */
        font-weight: 600;
        text-decoration: none;
        display: flex;
        align-items: center;
        transition: all 0.3s ease;
    }
    .sidebar .nav-item:hover,
    .sidebar .nav-item.active {
        color: #1a2526; /* Kept the same */
        background: rgba(232, 62, 140, 0.1); /* Kept the same */
        transform: translateX(5px);
    }
    .sidebar .nav-item i {
        margin-right: 10px;
    }
    .sidebar.collapsed .nav-item span {
        display: none; /* Hide text when collapsed */
    }
    .sidebar.collapsed .nav-item i {
        margin-right: 0;
    }
    .sidebar .service-select,
    .sidebar .subservice-select {
        margin: 10px 20px;
        padding: 5px;
        background: #f5f7fa; /* Kept the same */
        border: none;
        color: #4a5d62; /* Kept the same */
        border-radius: 5px;
        font-weight: 600;
        width: calc(100% - 40px);
    }
    .sidebar.collapsed .service-select,
    .sidebar.collapsed .subservice-select {
        display: none; /* Hide dropdowns when collapsed */
    }
    .sidebar .service-select option,
    .sidebar .subservice-select option {
        background: #ffffff; /* Kept the same */
        color: #4a5d62; /* Kept the same */
    }
    .content {
        margin-left: 250px;
        padding: 20px;
        min-height: 100vh;
        transition: all 0.3s ease;
    }
    .sidebar.collapsed + .content {
        margin-left: 60px; /* Adjust content margin when sidebar is collapsed */
    }
    .card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        transition: transform 0.3s ease;
        margin-bottom: 20px;
        background: #ffffff;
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
        font-size: 1rem;
        color: #4a5d62;
    }
    .card-header {
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        padding: 10px 15px;
        font-weight: 600;
        color: #1a2526;
    }
    .card-body {
        padding: 15px;
    }
    .btn-edit,
    .btn-delete {
        padding: 5px 10px;
        border-radius: 5px;
        margin-right: 5px;
        text-decoration: none;
    }
    .btn-edit {
        background: #007bff;
        color: white;
    }
    .btn-edit:hover {
        background: #0056b3;
    }
    .btn-delete {
        background: #dc3545;
        color: white;
    }
    .btn-delete:hover {
        background: #c82333;
    }
    .real-time-stats {
        font-size: 1.2rem;
        font-weight: 600;
        color: #1a2526;
    }
    .alert {
        margin-top: 20px;
    }
    .form-control, .form-select {
        border-radius: 5px;
    }
    .btn-add-service, .btn-update-service, .btn-add-subservice, .btn-update-subservice, .btn-add-product, .btn-update-product, .btn-add-coupon, .btn-update-coupon {
        background: linear-gradient(90deg, #e83e8c, #ff6f91);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 25px;
        transition: background 0.3s ease, transform 0.2s ease;
    }
    .btn-add-service:hover, .btn-update-service:hover, .btn-add-subservice:hover, .btn-update-subservice:hover, .btn-add-product:hover, .btn-update-product:hover, .btn-add-coupon:hover, .btn-update-coupon:hover {
        background: linear-gradient(90deg, #ff6f91, #e83e8c);
        transform: translateY(-2px);
    }
    .description-point {
        margin-bottom: 10px;
    }
    .add-point-btn {
        cursor: pointer;
        color: #e83e8c;
    }
    .service-list {
        list-style-type: none;
        padding-left: 0;
    }
    .pink-arrow {
        color: #e83e8c;
        margin-right: 5px;
    }
    .product-image {
        max-width: 100px;
        max-height: 100px;
        object-fit: cover;
        border-radius: 5px;
    }
    .product-description {
        font-size: 0.9rem;
        color: #6c757d;
        margin-top: 5px;
    }
    .coupon-code {
        font-family: 'Courier New', Courier, monospace;
        background: #f1f1f1;
        padding: 5px 10px;
        border-radius: 3px;
        display: inline-block;
    }
    @media (max-width: 768px) {
        .sidebar {
            width: 100%;
            height: auto;
            position: relative;
        }
        .sidebar.collapsed {
            width: 60px;
        }
        .sidebar .toggle-btn {
            top: 10px;
            right: -40px;
        }
        .content {
            margin-left: 0;
        }
        .sidebar.collapsed + .content {
            margin-left: 60px;
        }
        .card {
            margin-bottom: 15px;
        }
    }
</style>
</head>
<body>
    <div class="sidebar">
        <button class="toggle-btn" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <div class="logo">
            <i class="fas fa-wrench"></i> fix<span>O</span>
        </div>
        <a href="admin_panel.php?page=dashboard" class="nav-item <?php echo ($page === 'dashboard') ? 'active' : ''; ?>">
            <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
        </a>
        <a href="admin_panel.php?page=customer" class="nav-item <?php echo ($page === 'customer') ? 'active' : ''; ?>">
            <i class="fas fa-users"></i> <span>Customers</span>
        </a>
        <a href="admin_panel.php?page=provider" class="nav-item <?php echo ($page === 'provider') ? 'active' : ''; ?>">
            <i class="fas fa-user-tie"></i> <span>Providers</span>
        </a>
        <a href="admin_panel.php?page=service" class="nav-item <?php echo ($page === 'service') ? 'active' : ''; ?>">
            <i class="fas fa-tools"></i> <span>Services</span>
        </a>
        <select class="service-select" onchange="location = this.value;">
            <option value="">Select a Service</option>
            <?php
            try {
                $servicesStmt = $conn->prepare("SELECT * FROM services");
                $servicesStmt->execute();
                $services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($services as $service) {
                    echo "<option value='admin_panel.php?page=subservice&service_id=" . htmlspecialchars($service['id']) . "' " . ($selectedServiceId == $service['id'] ? 'selected' : '') . ">";
                    echo htmlspecialchars($service['name']);
                    echo "</option>";
                }
            } catch (PDOException $e) {
                $services = [];
            }
            ?>
        </select>
        <a href="admin_panel.php?page=subservice<?php echo $selectedServiceId ? '&service_id=' . $selectedServiceId : ''; ?>" class="nav-item <?php echo ($page === 'subservice') ? 'active' : ''; ?>">
            <i class="fas fa-cogs"></i> <span>Subservices</span>
        </a>
        <select class="subservice-select" onchange="location = this.value;" <?php echo $selectedServiceId ? '' : 'disabled'; ?>>
            <option value="">Select a Subservice</option>
            <?php if ($selectedServiceId):
                try {
                    $subservicesStmt = $conn->prepare("SELECT * FROM subservices WHERE service_id = :service_id");
                    $subservicesStmt->execute(['service_id' => $selectedServiceId]);
                    $subservices = $subservicesStmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($subservices as $subservice) {
                        echo "<option value='admin_panel.php?page=product&service_id=" . htmlspecialchars($selectedServiceId) . "&subservice_id=" . htmlspecialchars($subservice['id']) . "' " . ($selectedSubserviceId == $subservice['id'] ? 'selected' : '') . ">";
                        echo htmlspecialchars($subservice['name']);
                        echo "</option>";
                    }
                } catch (PDOException $e) {
                    $subservices = [];
                }
            endif; ?>
        </select>
        <a href="admin_panel.php?page=product<?php echo $selectedServiceId ? '&service_id=' . $selectedServiceId . ($selectedSubserviceId ? '&subservice_id=' . $selectedSubserviceId : '') : ''; ?>" class="nav-item <?php echo ($page === 'product') ? 'active' : ''; ?>">
            <i class="fas fa-box"></i> <span>Products</span>
        </a>
        <a href="admin_panel.php?page=booking" class="nav-item <?php echo ($page === 'booking') ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i> <span>Bookings</span>
        </a>
        <a href="admin_panel.php?page=message" class="nav-item <?php echo ($page === 'message') ? 'active' : ''; ?>">
            <i class="fas fa-envelope"></i> <span>Messages</span>
        </a>
        <a href="admin_panel.php?page=coupon" class="nav-item <?php echo ($page === 'coupon') ? 'active' : ''; ?>">
            <i class="fas fa-ticket-alt"></i> <span>Coupons</span>
        </a>
        <a href="admin_panel.php?page=assign_provider" class="nav-item <?php echo ($page === 'assign_provider') ? 'active' : ''; ?>">
            <i class="fas fa-user-plus"></i> <span>Assign Providers</span>
        </a>
        <a href="logout.php" class="nav-item">
            <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
        </a>
    </div>

    <div class="content">
        <?php
        // Include the page content (already determined above)
        include $pageFile;
        ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function addDescriptionPoint(event) {
            event.preventDefault();
            const container = document.getElementById('description-points');
            if (container) {
                const newPoint = document.createElement('div');
                newPoint.className = 'description-point';
                newPoint.innerHTML = '<input type="text" name="description_points[]" class="form-control mb-2" placeholder="Enter a description point">';
                container.appendChild(newPoint);
            }
        }

        function updateStats() {
            fetch('get_stats.php')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('realTimeCustomers')?.textContent = data.numCustomers;
                    document.getElementById('realTimeProviders')?.textContent = data.numProviders;
                })
                .catch(error => console.error('Error fetching stats:', error));
        }

        function updateUrl(subserviceId) {
            const serviceId = <?php echo json_encode($selectedServiceId); ?>;
            const productId = <?php echo json_encode(isset($_GET['product_id']) ? $_GET['product_id'] : null); ?>;
            window.location.href = `admin_panel.php?page=product&service_id=${serviceId}&subservice_id=${subserviceId}&edit_product=1&product_id=${productId}`;
        }

        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const content = document.querySelector('.content');
            sidebar.classList.toggle('collapsed');
            if (sidebar.classList.contains('collapsed')) {
                // Change toggle icon to expand (fa-bars to fa-angle-right)
                document.querySelector('.toggle-btn i').classList.remove('fa-bars');
                document.querySelector('.toggle-btn i').classList.add('fa-angle-right');
            } else {
                // Change toggle icon to collapse (fa-angle-right to fa-bars)
                document.querySelector('.toggle-btn i').classList.remove('fa-angle-right');
                document.querySelector('.toggle-btn i').classList.add('fa-bars');
            }
        }

        setInterval(updateStats, 5000);
        updateStats();
    </script>
    <?php ob_end_flush(); // Flush the buffer at the end of the page ?>
</body>
</html>
<?php
// Start output buffering to prevent header errors
ob_start();

// Check if session is not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
} else {
    error_log("Session already active before admin_booking.php at " . __FILE__ . " line " . __LINE__);
}

require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    ob_end_flush();
    exit();
}

// Fetch all bookings with customer details
$bookings = [];
try {
    $stmt = $conn->prepare("
        SELECT b.id, b.service_ids, b.status, b.created_at,
               u.name AS customer_name
        FROM bookings b
        LEFT JOIN users u ON b.customer_id = u.id
        ORDER BY b.created_at DESC
    ");
    $stmt->execute();
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message = "Error fetching bookings: " . $e->getMessage();
}

// Fetch service names for each booking
$bookingServices = [];
foreach ($bookings as $booking) {
    $bookingId = $booking['id'];
    $serviceIds = json_decode($booking['service_ids'], true);

    if (is_array($serviceIds) && !empty($serviceIds)) {
        try {
            $placeholders = implode(',', array_fill(0, count($serviceIds), '?'));
            $stmt = $conn->prepare("SELECT id, name FROM services WHERE id IN ($placeholders)");
            $stmt->execute($serviceIds);
            $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $bookingServices[$bookingId] = $services;
        } catch (PDOException $e) {
            $bookingServices[$bookingId] = [['name' => 'Error fetching services: ' . $e->getMessage()]];
        }
    } else {
        $bookingServices[$bookingId] = [['name' => 'No services assigned']];
    }
}

// Fetch provider assignments for each booking
$assignments = [];
try {
    $stmt = $conn->prepare("
        SELECT bsa.booking_id, bsa.service_id, bsa.provider_id, u.name AS provider_name, s.name AS service_name
        FROM booking_service_assignments bsa
        LEFT JOIN users u ON bsa.provider_id = u.id
        LEFT JOIN services s ON bsa.service_id = s.id
    ");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $bookingId = $row['booking_id'];
        if (!isset($assignments[$bookingId])) {
            $assignments[$bookingId] = [];
        }
        $assignments[$bookingId][] = [
            'service_id' => $row['service_id'],
            'service_name' => $row['service_name'],
            'provider_id' => $row['provider_id'],
            'provider_name' => $row['provider_name']
        ];
    }
} catch (PDOException $e) {
    $message = "Error fetching assignments: " . $e->getMessage();
}
?>

<div class="card">
    <div class="card-header">All Bookings</div>
    <div class="card-body">
        <?php if (isset($message)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($bookings)): ?>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Customer Name</th>
                        <th>Services</th>
                        <th>Assigned Providers</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <?php
                        $bookingId = $booking['id'];
                        $services = $bookingServices[$bookingId];
                        $bookingAssignments = $assignments[$bookingId] ?? [];
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($booking['id']); ?></td>
                            <td><?php echo htmlspecialchars($booking['customer_name'] ?? 'Unknown'); ?></td>
                            <td>
                                <ul class="service-list">
                                    <?php foreach ($services as $service): ?>
                                        <li><span class="pink-arrow">➜</span> <?php echo htmlspecialchars($service['name']); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td>
                                <?php if (!empty($bookingAssignments)): ?>
                                    <ul class="provider-list">
                                        <?php foreach ($bookingAssignments as $assignment): ?>
                                            <li>
                                                <span class="pink-arrow">➜</span> 
                                                <?php echo htmlspecialchars($assignment['service_name']); ?>: 
                                                <?php echo htmlspecialchars($assignment['provider_name'] ?? 'Not assigned'); ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    Not assigned
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars(ucfirst($booking['status'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No bookings found.</p>
        <?php endif; ?>
    </div>
</div>

<style>
    .card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
        margin-bottom: 20px;
        background: #ffffff;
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
    .table {
        width: 100%;
        margin-bottom: 1rem;
        color: #212529;
    }
    .table th,
    .table td {
        padding: 0.75rem;
        vertical-align: top;
        border-top: 1px solid #dee2e6;
    }
    .table thead th {
        vertical-align: bottom;
        border-bottom: 2px solid #dee2e6;
        background-color: #f8f9fa;
    }
    .table-striped tbody tr:nth-of-type(odd) {
        background-color: rgba(0, 0, 0, 0.05);
    }
    .service-list,
    .provider-list {
        list-style-type: none;
        padding-left: 0;
    }
    .pink-arrow {
        color: #e83e8c;
        margin-right: 5px;
    }
</style>

<?php
ob_end_flush();
?>
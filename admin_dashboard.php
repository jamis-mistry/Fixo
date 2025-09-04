<?php
require 'includes/db.php';

// Fetch initial stats
try {
    $numCustomers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
} catch (PDOException $e) {
    $numCustomers = 0;
}

try {
    $numProviders = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'provider'")->fetchColumn();
} catch (PDOException $e) {
    $numProviders = 0;
}

try {
    $numBookings = $conn->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
} catch (PDOException $e) {
    $numBookings = 0;
}

try {
    $numServices = $conn->query("SELECT COUNT(*) FROM services")->fetchColumn();
} catch (PDOException $e) {
    $numServices = 0;
}

try {
    $revenueStmt = $conn->query("SELECT SUM(amount) FROM payments");
    $revenue = $revenueStmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $revenue = 0;
}
?>

<h2>Dashboard</h2>
<div class='row mt-4'>
    <div class='col-md-4 mb-3'><div class='card p-3'><div class='card-title'>Revenue</div><div class='card-text'>₹<?php echo number_format($revenue, 2); ?></div></div></div>
    <div class='col-md-4 mb-3'><div class='card p-3'><div class='card-title'>Customers</div><div class='card-text real-time-stats' id='realTimeCustomers'><?php echo $numCustomers; ?></div></div></div>
    <div class='col-md-4 mb-3'><div class='card p-3'><div class='card-title'>Providers</div><div class='card-text real-time-stats' id='realTimeProviders'><?php echo $numProviders; ?></div></div></div>
    <div class='col-md-4 mb-3'><div class='card p-3'><div class='card-title'>Bookings</div><div class='card-text'><?php echo $numBookings; ?></div></div></div>
    <div class='col-md-4 mb-3'><div class='card p-3'><div class='card-title'>Services</div><div class='card-text'><?php echo $numServices; ?></div></div></div>
</div>
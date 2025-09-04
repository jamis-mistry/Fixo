<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Fetch pending orders
$pendingOrders = [];
try {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE status = 'pending'");
    $stmt->execute();
    $pendingOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching orders: " . $e->getMessage();
}

// Fetch available providers
$availableProviders = [];
try {
    $stmt = $conn->prepare("SELECT id, name, phone, availability FROM providers");
    $stmt->execute();
    $availableProviders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching providers: " . $e->getMessage();
}

// Handle provider assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_provider'])) {
    $orderId = $_POST['order_id'];
    $providerId = $_POST['provider_id'];

    // Check provider availability
    $stmt = $conn->prepare("SELECT availability FROM providers WHERE id = :provider_id");
    $stmt->execute(['provider_id' => $providerId]);
    $provider = $stmt->fetch(PDO::FETCH_ASSOC);
    $availability = json_decode($provider['availability'], true);

    $stmt = $conn->prepare("SELECT day, time_slot FROM orders WHERE id = :order_id");
    $stmt->execute(['order_id' => $orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    $day = $order['day'];
    $timeSlot = $order['time_slot'];

    if (isset($availability[$day]) && in_array($timeSlot, $availability[$day])) {
        try {
            $stmt = $conn->prepare("UPDATE orders SET provider_id = :provider_id, status = 'assigned' WHERE id = :order_id");
            $stmt->execute(['provider_id' => $providerId, 'order_id' => $orderId]);
            $success = "Provider assigned successfully!";
        } catch (PDOException $e) {
            $error = "Error assigning provider: " . $e->getMessage();
        }
    } else {
        $error = "Provider is not available for the selected time slot.";
    }
}
?>

<?php require 'includes/header.php'; ?>

<title>FixO - Admin Panel</title>

<h3>Pending Orders</h3>
<?php if (isset($error)): ?>
    <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
<?php endif; ?>
<?php if (isset($success)): ?>
    <p style="color: green;"><?php echo htmlspecialchars($success); ?></p>
<?php endif; ?>

<?php foreach ($pendingOrders as $order): ?>
    <div style="margin-bottom: 20px; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
        <p><strong>Order ID:</strong> <?php echo htmlspecialchars($order['id']); ?></p>
        <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['user_id']); ?></p>
        <p><strong>Total Price:</strong> ₹<?php echo number_format($order['total_price'], 2); ?></p>
        <p><strong>Address:</strong> <?php echo htmlspecialchars($order['address']); ?></p>
        <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
        <p><strong>Time Slot:</strong> <?php echo htmlspecialchars($order['time_slot'] . ' on ' . $order['day']); ?></p>
        <p><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>

        <form method="post">
            <label for="provider_id">Assign Provider:</label>
            <select name="provider_id" id="provider_id" required>
                <option value="">Select Provider</option>
                <?php foreach ($availableProviders as $provider): ?>
                    <option value="<?php echo htmlspecialchars($provider['id']); ?>">
                        <?php echo htmlspecialchars($provider['name']) . ' (' . htmlspecialchars($provider['phone']) . ')'; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($order['id']); ?>">
            <button type="submit" name="assign_provider" class="btn" style="margin-top: 10px;">Assign</button>
        </form>
    </div>
<?php endforeach; ?>

<?php require 'includes/footer.php'; ?>
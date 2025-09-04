<?php
session_start();
require 'includes/db.php';

if (isset($_GET['payment_id']) && isset($_GET['booking_id'])) {
    $paymentId = $_GET['payment_id'];
    $bookingId = (int)$_GET['booking_id'];
    $userId = $_SESSION['user_id'];

    try {
        // Validate user_id exists
        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE id = :user_id");
        $stmt->execute(['user_id' => $userId]);
        if ($stmt->fetchColumn() == 0) {
            throw new PDOException("User ID $userId does not exist in users table.");
        }

        // Insert payment into the payments table
        $stmt = $conn->prepare("INSERT INTO payments (user_id, booking_id, payment_id, status, amount) VALUES (:user_id, :booking_id, :payment_id, 'success', :amount)");
        $stmt->execute([
            'user_id' => $userId,
            'booking_id' => $bookingId,
            'payment_id' => $paymentId,
            'amount' => $_SESSION['cart_total'] ?? 0
        ]);

        // Clear cart and session data after successful payment
        unset($_SESSION['cart']);
        unset($_SESSION['applied_coupon']);
        unset($_SESSION['user_mobile']);
        unset($_SESSION['user_address']);
        unset($_SESSION['selected_time']);
        unset($_SESSION['selected_day']);
        unset($_SESSION['cart_total']);
    } catch (PDOException $e) {
        echo "<h2>Payment Success Recorded, but Database Error</h2>";
        echo "<p>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<a href='index.php' class='btn'>Back to Home</a>";
        exit();
    }
} else {
    header("Location: cart.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success - FixO</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            padding: 50px;
            background-color: #f0f2f5;
            color: #1a2526;
        }
        .btn {
            background: linear-gradient(90deg, #ff4d94, #ff6f91);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            transition: background 0.3s ease, transform 0.2s ease;
        }
        .btn:hover {
            background: linear-gradient(90deg, #ff6f91, #ff4d94);
            transform: translateY(-2px);
        }
        h2 {
            color: #28a745;
            margin-bottom: 20px;
        }
        p {
            font-size: 1.1rem;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <h2>Payment Successful!</h2>
    <p>Payment ID: <?php echo htmlspecialchars($paymentId); ?></p>
    <p>Booking ID: <?php echo htmlspecialchars($bookingId); ?></p>
    <p>Thank you for your purchase. Your order will be processed soon.</p>
    <p>Redirecting to home page in 2 seconds...</p>
    <a href="index.php" class="btn">Back to Home</a>

    <script>
        // Redirect to index.php after 2 seconds
        setTimeout(() => {
            window.location.href = 'index.php';
        }, 2000);
    </script>
</body>
</html>
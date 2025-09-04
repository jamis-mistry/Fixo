<?php
session_start();
require 'includes/db.php';

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

// Initialize cart if not set
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Initialize applied coupon if not set
if (!isset($_SESSION['applied_coupon']) || !is_array($_SESSION['applied_coupon'])) {
    $_SESSION['applied_coupon'] = null;
}

// Define available days and time slots
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$timeSlots = [
    '09:00 - 12:00',
    '12:00 - 15:00',
    '15:00 - 18:00',
    '18:00 - 21:00'
];

// Fetch user data from database
$userName = '';
$userPhone = '';
$userAddress = '';
$userProfilePic = ''; // Add profile pic
try {
    $stmt = $conn->prepare("SELECT name, phone, address, profile_pic FROM users WHERE id = :user_id");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $userName = $user['name'];
        $userPhone = $user['phone'] ?? '';
        $userAddress = $user['address'] ?? 'No address saved';
        $userProfilePic = $user['profile_pic'] ?? ''; // Store profile pic
    }
} catch (PDOException $e) {
    $error = "Error fetching user data: " . $e->getMessage();
}

// Handle saving new address and phone
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_address'])) {
    // CSRF Validation
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token. Please refresh the page and try again.";
    } else {
        $newAddress = trim($_POST['new_address'] ?? '');
        $newPhone = trim($_POST['new_phone'] ?? '');

        if ($newAddress && $newPhone) {
            try {
                $stmt = $conn->prepare("UPDATE users SET address = :address, phone = :phone WHERE id = :user_id");
                $stmt->execute([
                    'user_id' => $_SESSION['user_id'],
                    'address' => $newAddress,
                    'phone' => $newPhone
                ]);
                $_SESSION['user_address'] = $newAddress;
                $_SESSION['user_phone'] = $newPhone;
                header("Location: cart.php");
                exit();
            } catch (PDOException $e) {
                $error = "Error saving new address: " . $e->getMessage();
            }
        } else {
            $error = "Please fill in both address and phone number.";
        }
    }
}

// Handle time slot selection
$selectedTime = $_SESSION['selected_time'] ?? '';
$selectedDay = $_SESSION['selected_day'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['select_time_slot'])) {
    // CSRF Validation
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token. Please refresh the page and try again.";
    } else {
        $selectedDay = $_POST['day'] ?? '';
        $selectedTime = $_POST['time'] ?? '';

        if ($selectedDay && $selectedTime) {
            $_SESSION['selected_time'] = $selectedTime;
            $_SESSION['selected_day'] = $selectedDay;
        }
    }
}

// Handle coupon application
$discountAmount = 0;
$couponError = '';
$couponSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) {
    // CSRF Validation
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $couponError = "Invalid CSRF token. Please refresh the page and try again.";
    } else {
        $couponCode = trim($_POST['coupon_code'] ?? '');
        if ($couponCode) {
            try {
                $stmt = $conn->prepare("SELECT * FROM coupons WHERE code = :code AND is_active = 1 AND expiry_date >= CURDATE() AND (max_uses = 0 OR used_count < max_uses) AND (customer_id IS NULL OR customer_id = :customer_id)");
                $stmt->execute(['code' => $couponCode, 'customer_id' => $_SESSION['user_id']]);
                $coupon = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($coupon) {
                    $totalPrice = 0;
                    if (is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                        foreach ($_SESSION['cart'] as $item) {
                            $totalPrice += $item['price'] * $item['quantity'];
                        }
                    }

                    if ($coupon['discount_type'] === 'percentage') {
                        $discountAmount = $totalPrice * ($coupon['discount_value'] / 100);
                        $discountAmount = min($discountAmount, $totalPrice);
                    } else {
                        $discountAmount = min($coupon['discount_value'], $totalPrice);
                    }

                    $_SESSION['applied_coupon'] = [
                        'code' => $coupon['code'],
                        'discount_amount' => $discountAmount
                    ];

                    $stmt = $conn->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = :id");
                    $stmt->execute(['id' => $coupon['id']]);
                    $couponSuccess = "Coupon '$couponCode' applied successfully!";
                } else {
                    $couponError = "Invalid or expired coupon code, or not assigned to you.";
                    $_SESSION['applied_coupon'] = null;
                }
            } catch (PDOException $e) {
                $couponError = "Error applying coupon: " . $e->getMessage();
                $_SESSION['applied_coupon'] = null;
            }
        } else {
            $couponError = "Please enter a coupon code.";
        }
    }
}

// Handle removing coupon
if (isset($_GET['remove_coupon'])) {
    $_SESSION['applied_coupon'] = null;
    header("Location: cart.php");
    exit();
}

// Retrieve stored phone and address from session
$userPhone = $_SESSION['user_phone'] ?? $userPhone;
$userAddress = $_SESSION['user_address'] ?? $userAddress;

// Fetch cart products and their subservices/services
$cartProductIds = array_keys($_SESSION['cart'] ?? []);
$cartSubserviceIds = [];
$cartServiceIds = [];
$serviceName = ''; // To store the first service name for display
if (!empty($cartProductIds)) {
    try {
        $stmt = $conn->prepare("SELECT id, subservice_id FROM products WHERE id IN (" . implode(',', array_fill(0, count($cartProductIds), '?')) . ")");
        $stmt->execute($cartProductIds);
        $cartProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $cartSubserviceIds = array_unique(array_column($cartProducts, 'subservice_id'));
        
        if (!empty($cartSubserviceIds)) {
            $stmt = $conn->prepare("SELECT id, service_id FROM subservices WHERE id IN (" . implode(',', array_fill(0, count($cartSubserviceIds), '?')) . ")");
            $stmt->execute($cartSubserviceIds);
            $cartSubservices = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $cartServiceIds = array_unique(array_column($cartSubservices, 'service_id'));

            // Ensure at least one service_id is available
            if (empty($cartServiceIds)) {
                $defaultServiceId = 1; // Replace with a valid default service_id from your services table
                $cartServiceIds = [$defaultServiceId];
                $error = "No valid service found for cart items. Using default service ID ($defaultServiceId). Please check product and subservice data.";
            }

            // Store the first service name for display
            if (!empty($cartServiceIds)) {
                $stmt = $conn->prepare("SELECT name FROM services WHERE id = ? LIMIT 1");
                $stmt->execute([$cartServiceIds[0]]);
                $service = $stmt->fetch(PDO::FETCH_ASSOC);
                $serviceName = $service['name'] ?? 'Unknown Service';
            }
        } else {
            $defaultServiceId = 1; // Replace with a valid default service_id
            $cartServiceIds = [$defaultServiceId];
            $error = "No valid subservice found for cart items. Using default service ID ($defaultServiceId). Please check product data.";
        }
    } catch (PDOException $e) {
        $error = "Error fetching cart products: " . $e->getMessage();
    }
}

// Fetch customer's assigned coupons
$customerCoupons = [];
try {
    $stmt = $conn->prepare("SELECT * FROM coupons WHERE (customer_id = :customer_id OR customer_id IS NULL) AND is_active = 1 AND expiry_date >= CURDATE() AND (max_uses = 0 OR used_count < max_uses)");
    $stmt->execute(['customer_id' => $_SESSION['user_id']]);
    $customerCoupons = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $customerCoupons = [];
}

// Calculate total price
$totalPrice = 0;
if (is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $totalPrice += $item['price'] * $item['quantity'];
    }
}

// Apply discount if coupon is valid
if (is_array($_SESSION['applied_coupon'])) {
    $discountAmount = $_SESSION['applied_coupon']['discount_amount'] ?? 0;
    $totalPrice -= $discountAmount;
}

// Generate a unique booking ID
$bookingId = time(); // Use timestamp as a simple booking ID

// Store total price in session for payment success
$_SESSION['cart_total'] = $totalPrice;

// Handle increment/decrement
if (isset($_GET['increment']) && isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity']++;
    }
    header("Location: cart.php");
    exit();
}
if (isset($_GET['decrement']) && isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['quantity']--;
        if ($_SESSION['cart'][$product_id]['quantity'] <= 0) {
            unset($_SESSION['cart'][$product_id]);
        }
    }
    header("Location: cart.php");
    exit();
}

// Create booking after payment
if (isset($_GET['payment_success']) && isset($_GET['payment_id']) && isset($_GET['booking_id'])) {
    try {
        $productIds = json_encode(array_keys($_SESSION['cart'])); // Store product IDs
        $serviceIds = json_encode($cartServiceIds); // Store all service IDs as JSON
        $serviceId = !empty($cartServiceIds) ? $cartServiceIds[0] : 1; // Use first service ID or default to 1
        $stmt = $conn->prepare("INSERT INTO bookings (customer_id, service_id, service_ids, product_ids, total_price, address, phone, profile_pic, time_slot, day, status, created_at) VALUES (:customer_id, :service_id, :service_ids, :product_ids, :total_price, :address, :phone, :profile_pic, :time_slot, :day, :status, NOW())");
        $stmt->execute([
            'customer_id' => $_SESSION['user_id'],
            'service_id' => $serviceId,
            'service_ids' => $serviceIds,
            'product_ids' => $productIds,
            'total_price' => $_SESSION['cart_total'],
            'address' => $_SESSION['user_address'],
            'phone' => $_SESSION['user_phone'],
            'profile_pic' => $userProfilePic,
            'time_slot' => $_SESSION['selected_time'] ?? '',
            'day' => $_SESSION['selected_day'] ?? '',
            'status' => 'pending'
        ]);
        header("Location: payment_success.php?payment_id=" . urlencode($_GET['payment_id']) . "&booking_id=" . urlencode($_GET['booking_id']));
        exit();
    } catch (PDOException $e) {
        $error = "Failed to process your order: " . $e->getMessage();
    }
}

?>

<?php require 'includes/header.php'; ?>

<title>FixO - Cart</title>

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
    }

    body {
        background-color: #f5f7fa; /* Softer background color */
        color: #1a2526;
        line-height: 1.6;
    }

    .cart-container {
        max-width: 1200px;
        margin: 80px auto;
        padding: 30px;
        background: linear-gradient(145deg, #ffffff, #f9f9f9); /* Subtle gradient background */
        display: flex;
        gap: 30px;
        border-radius: 20px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08); /* Softer shadow */
        transition: transform 0.3s ease;
    }

    .cart-container:hover {
        transform: translateY(-3px); /* Slight lift on hover */
    }

    .left-section, .right-section {
        background: #ffffff;
        border-radius: 15px;
        padding: 30px;
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05); /* Softer shadow */
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .left-section {
        width: 40%;
    }

    .right-section {
        width: 60%;
    }

    .left-section:hover, .right-section:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1); /* Enhanced shadow on hover */
    }

    h3 {
        font-size: 1.8rem;
        font-weight: 700;
        color: #ff4d94;
        margin-bottom: 20px;
        border-bottom: 3px solid #ff4d94;
        padding-bottom: 8px;
        position: relative;
    }

    h3::after {
        content: '';
        position: absolute;
        bottom: -3px;
        left: 0;
        width: 50px;
        height: 3px;
        background: linear-gradient(90deg, #ff4d94, #ff6f91); /* Gradient underline */
        border-radius: 3px;
    }

    label {
        font-weight: 600;
        color: #333;
        margin-bottom: 8px;
        display: block;
        font-size: 0.95rem;
    }

    input[type="text"], select {
        width: 100%;
        padding: 12px;
        margin-bottom: 20px;
        border: 1px solid #e0e0e0;
        border-radius: 10px;
        font-size: 1rem;
        background: #fafafa; /* Subtle background */
        transition: all 0.3s ease;
    }

    input[type="text"]:focus, select:focus {
        border-color: #ff6f91;
        background: #ffffff;
        box-shadow: 0 0 8px rgba(255, 111, 145, 0.2);
        outline: none;
    }

    .btn {
        background: linear-gradient(90deg, #ff4d94, #ff6f91);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 30px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-size: 1rem;
        box-shadow: 0 4px 15px rgba(255, 77, 148, 0.3);
    }

    .btn i {
        font-size: 1.1rem;
    }

    .btn:hover {
        background: linear-gradient(90deg, #ff6f91, #ff4d94);
        transform: translateY(-3px);
        box-shadow: 0 6px 20px rgba(255, 77, 148, 0.5);
    }

    .btn:disabled {
        background: #d3d6da;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }

    .time-slot-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6); /* Darker overlay */
        z-index: 1000;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: linear-gradient(145deg, #ffffff, #fefefe); /* Subtle gradient */
        padding: 35px;
        width: 450px;
        max-width: 90%;
        border-radius: 20px;
        box-shadow: 0 15px 40px rgba(0, 0, 0, 0.2);
        animation: slideIn 0.4s ease;
        position: relative;
    }

    .modal-content::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 5px;
        background: linear-gradient(90deg, #ff4d94, #ff6f91); /* Gradient top border */
        border-radius: 20px 20px 0 0;
    }

    @keyframes slideIn {
        from { transform: translateY(-100px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    .time-slot-item {
        padding: 20px 0;
        border-bottom: 1px solid #f0f0f0;
        transition: background 0.3s ease;
    }

    .time-slot-item:hover {
        background: #f9f9f9;
    }

    .time-slot-item:last-child {
        border-bottom: none;
    }

    .time-slot-item select {
        width: 100%;
        padding: 12px;
        margin: 8px 0;
        border: 1px solid #e0e0e0;
        border-radius: 10px;
        font-size: 1rem;
        background: #ffffff;
        transition: all 0.3s ease;
    }

    .time-slot-item select:focus {
        border-color: #ff6f91;
        box-shadow: 0 0 8px rgba(255, 111, 145, 0.2);
        outline: none;
    }

    .cart-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 20px;
        border-bottom: 1px solid #f0f0f0;
        background: #fafafa; /* Subtle background */
        border-radius: 10px;
        margin-bottom: 10px;
        transition: all 0.3s ease;
    }

    .cart-item:last-child {
        border-bottom: none;
        margin-bottom: 0;
    }

    .cart-item:hover {
        background: #f5f7fa;
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    }

    .quantity-controls {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .quantity-controls a {
        text-decoration: none;
        padding: 8px 12px;
        background: linear-gradient(145deg, #e9ecef, #d3d6da); /* Gradient for buttons */
        color: #1a2526;
        border-radius: 50%;
        font-weight: 600;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .quantity-controls a:hover {
        background: linear-gradient(145deg, #d3d6da, #e9ecef);
        transform: scale(1.15);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .payment-summary, .coupon-section {
        margin-top: 30px;
        padding: 20px;
        background: #fff3f7; /* Light pink background */
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    }

    h4 {
        font-size: 1.4rem;
        font-weight: 600;
        color: #333;
        margin-bottom: 20px;
        position: relative;
    }

    h4::after {
        content: '';
        position: absolute;
        bottom: -5px;
        left: 0;
        width: 30px;
        height: 2px;
        background: #ff4d94;
        border-radius: 2px;
    }

    .total-price {
        font-weight: 700;
        font-size: 1.8rem;
        color: #ff4d94;
        margin: 20px 0;
        padding: 15px;
        background: #ffffff;
        border-radius: 10px;
        display: inline-block;
        box-shadow: 0 4px 15px rgba(255, 77, 148, 0.1);
    }

    .coupon-applied {
        color: #28a745;
        margin-top: 10px;
        font-weight: 500;
        background: #e6f4ea;
        padding: 8px 15px;
        border-radius: 8px;
        display: inline-block;
    }

    .coupon-error {
        color: #dc3545;
        margin-top: 10px;
        font-weight: 500;
        background: #f8d7da;
        padding: 8px 15px;
        border-radius: 8px;
        display: inline-block;
    }

    .customer-coupons h5 {
        font-size: 1.2rem;
        font-weight: 600;
        color: #555;
        margin-bottom: 15px;
    }

    .customer-coupons ul {
        list-style: none;
        padding: 0;
    }

    .customer-coupons li {
        padding: 15px;
        background: #f8f9fa;
        border-radius: 10px;
        margin-bottom: 10px;
        transition: all 0.3s ease;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .customer-coupons li:hover {
        background: #e9ecef;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .copy-btn {
        background: linear-gradient(90deg, #4CAF50, #66BB6A); /* Gradient for copy button */
        color: white;
        border: none;
        padding: 8px 15px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-weight: 500;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .copy-btn:hover {
        background: linear-gradient(90deg, #66BB6A, #4CAF50);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .razorpay-button {
        margin-top: 30px;
        text-align: center;
    }

    .address-error {
        color: #dc3545;
        margin-top: 10px;
        font-weight: 500;
        background: #f8d7da;
        padding: 8px 15px;
        border-radius: 8px;
        display: inline-block;
    }

    @media (max-width: 768px) {
        .cart-container {
            flex-direction: column;
            margin: 50px auto;
            padding: 20px;
            gap: 20px;
        }

        .left-section, .right-section {
            width: 100%;
            margin-bottom: 20px;
        }

        .modal-content {
            width: 90%;
            margin: 20% auto;
            padding: 25px;
        }

        .btn {
            width: 100%;
            padding: 12px;
            justify-content: center;
        }

        .cart-item {
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }

        .quantity-controls {
            margin-top: 10px;
        }

        .total-price {
            font-size: 1.5rem;
            padding: 10px;
        }
    }
</style>
<div class="cart-container">
    <!-- Left 40% - User Details and Time Slot Selection -->
    <div class="left-section">
        <h3>User Details</h3>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($userName); ?></p>
        <?php if ($userProfilePic): ?>
            <p><strong>Profile Pic:</strong> <img src="<?php echo htmlspecialchars($userProfilePic); ?>" alt="Profile Pic" style="max-width: 100px; border-radius: 50%;"></p>
        <?php endif; ?>

        <!-- Display Current Address -->
        <p><strong>Current Address:</strong> <?php echo htmlspecialchars($userAddress); ?></p>
        <p><strong>Phone:</strong> <?php echo htmlspecialchars($userPhone); ?></p>

        <!-- Add New Address Form -->
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <label for="new_phone">Phone Number:</label><br>
            <input type="text" name="new_phone" id="new_phone" value="<?php echo htmlspecialchars($userPhone); ?>" placeholder="Enter phone number" required><br>

            <label for="new_address">New Address:</label><br>
            <input type="text" name="new_address" id="new_address" value="<?php echo htmlspecialchars($userAddress); ?>" placeholder="Enter new address" required><br>

            <button type="submit" name="save_address" class="btn" style="margin-top: 10px;">Add Address</button>
            <?php if (isset($error)): ?>
                <p class="address-error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
        </form>

        <button class="btn" id="time-slot-btn" style="margin-top: 20px;" <?php echo empty($_SESSION['cart']) ? 'disabled' : ''; ?>>Select Time Slot</button>
        <?php if ($selectedTime && $selectedDay): ?>
            <p><strong>Selected Time:</strong> <?php echo htmlspecialchars($selectedTime); ?></p>
            <p><strong>Selected Day:</strong> <?php echo htmlspecialchars($selectedDay); ?></p>
        <?php endif; ?>

        <!-- Time Slot Modal -->
        <div class="time-slot-modal" id="time-slot-modal">
            <div class="modal-content">
                <h3>Select Time Slot</h3>
                <form method="post" id="time-slot-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="time-slot-item">
                        <label for="day">Day:</label>
                        <select name="day" id="day-select">
                            <?php foreach ($days as $day): ?>
                                <option value="<?php echo htmlspecialchars($day); ?>" <?php echo ($day === $selectedDay) ? 'selected' : ''; ?>><?php echo htmlspecialchars($day); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <br>
                        <label for="time">Time:</label>
                        <select name="time" id="time-select">
                            <?php foreach ($timeSlots as $slot): ?>
                                <option value="<?php echo htmlspecialchars($slot); ?>" <?php echo ($slot === $selectedTime) ? 'selected' : ''; ?>><?php echo htmlspecialchars($slot); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <br>
                        <button type="submit" name="select_time_slot" class="btn">Select</button>
                    </div>
                    <button type="button" class="btn" onclick="closeModal()">Close</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Right 60% - Cart Items and Payment Summary -->
    <div class="right-section">
        <h3>Cart</h3>
        <?php if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])): ?>
            <p>Your cart is empty.</p>
        <?php else: ?>
            <?php foreach ($_SESSION['cart'] as $product_id => $item): ?>
                <div class="cart-item">
                    <div>
                        <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                        <div class="quantity-controls">
                            <a href="cart.php?decrement=1&product_id=<?php echo htmlspecialchars($product_id); ?>">-</a>
                            <span><?php echo htmlspecialchars($item['quantity']); ?></span>
                            <a href="cart.php?increment=1&product_id=<?php echo htmlspecialchars($product_id); ?>">+</a>
                        </div>
                    </div>
                    <div>
                        ₹<?php echo number_format($item['price'] * $item['quantity'], 2); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="payment-summary">
            <h4>Payment Summary</h4>
            <?php
            $subTotal = 0;
            if (is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
                foreach ($_SESSION['cart'] as $item) {
                    $itemTotal = $item['price'] * $item['quantity'];
                    echo "<p>" . htmlspecialchars($item['name']) . ": ₹" . number_format($itemTotal, 2) . "</p>";
                    $subTotal += $itemTotal;
                }
            }
            ?>
            <p>Subtotal: ₹<?php echo number_format($subTotal, 2); ?></p>
            <?php if (is_array($_SESSION['applied_coupon'])): ?>
                <p>Discount (<?php echo htmlspecialchars($_SESSION['applied_coupon']['code']); ?>): -₹<?php echo number_format($discountAmount, 2); ?></p>
            <?php endif; ?>
            <p class="total-price">Total: ₹<?php echo number_format($totalPrice, 2); ?></p>
        </div>

        <div class="coupon-section">
            <h4>Apply Coupon</h4>
            <?php if (!empty($customerCoupons)): ?>
                <div class="customer-coupons">
                    <h5>Your Available Coupons</h5>
                    <ul>
                        <?php foreach ($customerCoupons as $coupon): ?>
                            <li>
                                <span>
                                    <strong><?php echo htmlspecialchars($coupon['code']); ?></strong> - 
                                    <?php echo $coupon['discount_type'] === 'percentage' ? $coupon['discount_value'] . '%' : '₹' . number_format($coupon['discount_value'], 2); ?> off
                                    (Expires: <?php echo htmlspecialchars($coupon['expiry_date']); ?>)
                                    <?php if ($coupon['customer_id']): ?>
                                        <em>(Assigned to you)</em>
                                    <?php else: ?>
                                        <em>(General Coupon)</em>
                                    <?php endif; ?>
                                </span>
                                <button class="copy-btn" onclick="copyToClipboard('<?php echo htmlspecialchars($coupon['code']); ?>')"><i class="fas fa-copy"></i></button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php else: ?>
                <p>No coupons available for you.</p>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="text" name="coupon_code" placeholder="Enter coupon code" class="form-control" style="padding: 5px; width: 70%; display: inline-block;">
                <button type="submit" name="apply_coupon" class="btn" style="margin-left: 10px;">Apply</button>
            </form>
            <?php if (is_array($_SESSION['applied_coupon'])): ?>
                <p class="coupon-applied"><?php echo htmlspecialchars($couponSuccess); ?></p>
                <a href="cart.php?remove_coupon=1" class="btn" style="margin-top: 10px;">Remove Coupon</a>
            <?php endif; ?>
            <?php if ($couponError): ?>
                <p class="coupon-error"><?php echo htmlspecialchars($couponError); ?></p>
            <?php endif; ?>
        </div>

        <div class="razorpay-button">
            <?php if (!empty($_SESSION['cart']) && $totalPrice > 0 && $userPhone && $userAddress && $selectedTime && $selectedDay): ?>
                <button class="btn" id="rzp-button" data-booking-id="<?php echo $bookingId; ?>">Pay with Razorpay</button>
            <?php else: ?>
                <button class="btn" disabled>Please fill all details and add items to cart</button>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <p class="address-error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Razorpay SDK -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const timeSlotBtn = document.getElementById('time-slot-btn');
        const timeSlotModal = document.getElementById('time-slot-modal');
        const rzpButton = document.getElementById('rzp-button');

        // Time slot modal
        if (timeSlotBtn && timeSlotModal) {
            timeSlotBtn.addEventListener('click', () => {
                timeSlotModal.style.display = 'block';
            });

            window.addEventListener('click', (event) => {
                if (event.target === timeSlotModal) {
                    closeModal();
                }
            });
        }

        // Razorpay payment initiation
        if (rzpButton) {
            rzpButton.addEventListener('click', async () => {
                const phone = document.getElementById('new_phone').value.trim();
                const address = document.getElementById('new_address').value.trim();
                if (!phone || !address) {
                    alert('Please fill in phone number and address.');
                    return;
                }

                // Submit form to update session (if needed)
                const formData = new FormData();
                formData.append('save_address', '1');
                formData.append('new_phone', phone);
                formData.append('new_address', address);
                formData.append('csrf_token', '<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>');
                const formResponse = await fetch('cart.php', {
                    method: 'POST',
                    body: formData
                });
                if (!formResponse.ok) {
                    console.error('Form submission failed:', await formResponse.text());
                    alert('Error updating details. Please try again.');
                    return;
                }

                // Create Razorpay order
                const bookingId = rzpButton.getAttribute('data-booking-id');
                let response;
                try {
                    response = await fetch('/fixo/create_razorpay_order.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            bookingId: bookingId,
                            amount: <?php echo $totalPrice; ?>
                        })
                    });
                } catch (fetchError) {
                    console.error('Fetch error:', fetchError);
                    alert('Failed to connect to the server. Please check your network and try again.');
                    return;
                }

                if (!response.ok) {
                    const responseText = await response.text();
                    console.error('Server response:', responseText);
                    alert('Error creating order: Server responded with status ' + response.status + '. Check the console for details.');
                    return;
                }

                let result;
                try {
                    result = await response.json();
                } catch (jsonError) {
                    console.error('JSON parse error:', jsonError);
                    const responseText = await response.text();
                    console.error('Response text:', responseText);
                    alert('Error parsing server response. Expected JSON but received something else. Check the console for details.');
                    return;
                }

                if (result.error) {
                    alert('Error creating order: ' + result.error);
                    return;
                }

                const options = {
                    key: 'rzp_test_AIurRjzMPH3oOR',
                    amount: <?php echo $totalPrice * 100; ?>,
                    currency: 'INR',
                    name: 'FixO',
                    description: 'Cart Payment',
                    order_id: result.order_id,
                    handler: function (response) {
                        alert('Payment successful! Payment ID: ' + response.razorpay_payment_id);
                        window.location.href = 'cart.php?payment_success=1&payment_id=' + encodeURIComponent(response.razorpay_payment_id) + '&booking_id=' + encodeURIComponent(bookingId);
                    },
                    prefill: {
                        name: '<?php echo htmlspecialchars($userName); ?>',
                        email: '<?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?>',
                        contact: phone
                    },
                    notes: {
                        address: address,
                        time_slot: '<?php echo htmlspecialchars($selectedTime . ' on ' . $selectedDay); ?>'
                    },
                    theme: {
                        color: '#ff4d94'
                    }
                };

                const rzp = new Razorpay(options);
                rzp.open();
                rzp.on('payment.failed', function (response) {
                    alert('Payment failed: ' + response.error.description);
                });
            });
        }

        // Time slot selection
        window.selectTimeSlot = function() {
            const day = document.getElementById('day-select').value;
            const time = document.getElementById('time-select').value;
            const formData = new FormData(document.getElementById('time-slot-form'));

            fetch('cart.php', {
                method: 'POST',
                body: formData
            }).then(response => {
                if (response.ok) {
                    location.reload();
                }
            }).catch(error => console.error('Error:', error));

            closeModal();
        };

        window.closeModal = function() {
            timeSlotModal.style.display = 'none';
        };

        // Copy to clipboard function
        window.copyToClipboard = function(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Coupon code "' + text + '" copied to clipboard!');
            }).catch(err => {
                console.error('Failed to copy: ', err);
                alert('Failed to copy coupon code. Please try again.');
            });
        };
    });
</script>

<?php require 'includes/footer.php'; ?>
</body>
</html>
<?php
session_start();
require 'includes/db.php';

header('Content-Type: application/json');

try {
    $cart = $_SESSION['cart'] ?? [];
    $totalPrice = 0;
    foreach ($cart as $item) {
        $totalPrice += $item['price'] * $item['quantity'];
    }
    // Log the cart for debugging
    error_log("Cart fetched in get_cart.php: " . print_r($cart, true));
    echo json_encode(['cart' => $cart, 'totalPrice' => $totalPrice]);
} catch (Exception $e) {
    echo json_encode(['error' => 'Error fetching cart: ' . $e->getMessage()]);
}
?>
<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit();
}

// Initialize cart if not set
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];

    // Fetch the product details
    try {
        $stmt = $conn->prepare("SELECT p.id, p.name, p.price, p.subservice_id, s.service_id 
                                FROM products p 
                                JOIN subservices s ON p.subservice_id = s.id 
                                WHERE p.id = :product_id");
        $stmt->execute(['product_id' => $product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            $_SESSION['cart_error'] = "Product not found.";
            header("Location: products.php");
            exit();
        }

        // Get the service ID of the product being added
        $new_service_id = $product['service_id'];

        // Check if the cart already has products
        if (!empty($_SESSION['cart'])) {
            // Get the service IDs of products already in the cart
            $cart_product_ids = array_keys($_SESSION['cart']);
            $stmt = $conn->prepare("SELECT p.id, s.service_id 
                                    FROM products p 
                                    JOIN subservices s ON p.subservice_id = s.id 
                                    WHERE p.id IN (" . implode(',', array_fill(0, count($cart_product_ids), '?')) . ")");
            $stmt->execute($cart_product_ids);
            $cart_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $cart_service_ids = array_unique(array_column($cart_products, 'service_id'));

            // If the cart has products from a different service, prevent adding the new product
            if (!empty($cart_service_ids) && !in_array($new_service_id, $cart_service_ids)) {
                // Fetch service names for error message
                $stmt = $conn->prepare("SELECT id, name FROM services WHERE id IN (" . implode(',', array_fill(0, count($cart_service_ids) + 1, '?')) . ")");
                $service_ids_to_fetch = array_merge($cart_service_ids, [$new_service_id]);
                $stmt->execute($service_ids_to_fetch);
                $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $service_names = array_column($services, 'name', 'id');

                $cart_service_name = $service_names[$cart_service_ids[0]] ?? 'Unknown Service';
                $new_service_name = $service_names[$new_service_id] ?? 'Unknown Service';

                $_SESSION['cart_error'] = "You can only add products from one service at a time. Your cart contains products from '$cart_service_name'. You cannot add a product from '$new_service_name'. Please clear your cart or remove products from other services.";
                header("Location: products.php");
                exit();
            }
        }

        // Add the product to the cart
        if (isset($_SESSION['cart'][$product_id])) {
            $_SESSION['cart'][$product_id]['quantity']++;
        } else {
            $_SESSION['cart'][$product_id] = [
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => 1
            ];
        }

        $_SESSION['cart_success'] = "Product added to cart successfully!";
        header("Location: products.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['cart_error'] = "Error adding product to cart: " . $e->getMessage();
        header("Location: products.php");
        exit();
    }
} else {
    header("Location: products.php");
    exit();
}
?>
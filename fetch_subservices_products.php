<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'provider') {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$provider_id = $_SESSION['user_id'];

// Get selected service IDs from the AJAX request
$selected_service_ids = isset($_POST['service_ids']) ? json_decode($_POST['service_ids'], true) : [];

if (empty($selected_service_ids)) {
    echo json_encode(['html' => '']);
    exit();
}

// Fetch subservices related to the selected services
try {
    $subserviceStmt = $conn->prepare("SELECT * FROM subservices WHERE service_id IN (" . implode(',', array_fill(0, count($selected_service_ids), '?')) . ")");
    $subserviceStmt->execute($selected_service_ids);
    $subservices = $subserviceStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Failed to fetch subservices: ' . $e->getMessage()]);
    exit();
}

// Fetch products related to the subservices
$subservice_ids = array_column($subservices, 'id');
try {
    $productStmt = $conn->prepare("
        SELECT p.* 
        FROM products p 
        WHERE p.subservice_id IN (" . (empty($subservice_ids) ? '0' : implode(',', $subservice_ids)) . ")
    ");
    $productStmt->execute();
    $products = $productStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Failed to fetch products: ' . $e->getMessage()]);
    exit();
}

// Fetch all services for mapping
try {
    $servicesStmt = $conn->prepare("SELECT * FROM services");
    $servicesStmt->execute();
    $allServices = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Failed to fetch services: ' . $e->getMessage()]);
    exit();
}

// Build HTML for subservices and products
$html = '<h4 class="mt-4">Select Subservices & Products</h4>';
foreach ($subservices as $subservice) {
    $service = array_filter($allServices, fn($s) => $s['id'] == $subservice['service_id']);
    $service = reset($service);
    $html .= '<h5>' . htmlspecialchars($subservice['name']) . ' (Under ' . htmlspecialchars($service['name']) . ')</h5>';

    foreach ($products as $product) {
        if ($product['subservice_id'] == $subservice['id']) {
            $isSelected = false; // Since we removed visiting cost, check if product exists in provider_products
            try {
                $checkStmt = $conn->prepare("SELECT 1 FROM provider_products WHERE provider_id = :provider_id AND product_id = :product_id");
                $checkStmt->execute(['provider_id' => $provider_id, 'product_id' => $product['id']]);
                $isSelected = $checkStmt->fetchColumn() ? true : false;
            } catch (PDOException $e) {
                // Ignore error, default to not selected
            }
            $html .= "<div class='form-check mb-2 d-flex align-items-center'>";
            $html .= "<input type='checkbox' name='products[{$product['id']}][selected]' value='1' id='product_{$product['id']}' " . ($isSelected ? 'checked' : '') . ">";
            $html .= "<label class='form-check-label ms-2' for='product_{$product['id']}'>";
            $html .= htmlspecialchars($product['name']) . " (Base Price: ₹" . number_format($product['price'], 2) . ")";
            $html .= "</label>";
            if ($product['image']) {
                $html .= "<img src='" . htmlspecialchars($product['image']) . "' alt='" . htmlspecialchars($product['name']) . "' class='product-image ms-3'>";
            }
            $html .= "</div>";
        }
    }
}

echo json_encode(['html' => $html]);
exit();
?>
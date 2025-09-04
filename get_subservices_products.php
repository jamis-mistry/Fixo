<?php
require 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_GET['service_id'])) {
    echo json_encode(['error' => 'Service ID is required']);
    exit();
}

$service_id = (int)$_GET['service_id'];

try {
    // Fetch the service name
    $serviceStmt = $conn->prepare("SELECT name FROM services WHERE id = :id");
    $serviceStmt->execute(['id' => $service_id]);
    $service = $serviceStmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        echo json_encode(['error' => 'Service not found']);
        exit();
    }

    // Fetch subservices
    $subservicesStmt = $conn->prepare("SELECT * FROM subservices WHERE service_id = :service_id");
    $subservicesStmt->execute(['service_id' => $service_id]);
    $subservices = $subservicesStmt->fetchAll(PDO::FETCH_ASSOC);

    $subservicesData = [];
    foreach ($subservices as $subservice) {
        // Fetch products for each subservice, including description
        $productsStmt = $conn->prepare("SELECT id, name, description, price, image FROM products WHERE subservice_id = :subservice_id");
        $productsStmt->execute(['subservice_id' => $subservice['id']]);
        $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

        $subservicesData[] = [
            'name' => $subservice['name'],
            'products' => $products
        ];
    }

    echo json_encode([
        'service_name' => $service['name'],
        'subservices' => $subservicesData
    ]);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>
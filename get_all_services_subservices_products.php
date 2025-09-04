<?php
require 'includes/db.php';

header('Content-Type: application/json');

try {
    // Fetch all services
    $servicesStmt = $conn->prepare("SELECT * FROM services");
    $servicesStmt->execute();
    $services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);

    $result = [];
    foreach ($services as &$service) {
        // Fetch subservices for each service
        $subservicesStmt = $conn->prepare("SELECT * FROM subservices WHERE service_id = :service_id");
        $subservicesStmt->execute(['service_id' => $service['id']]);
        $subservices = $subservicesStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($subservices as &$subservice) {
            // Fetch products for each subservice
            $productsStmt = $conn->prepare("SELECT * FROM products WHERE subservice_id = :subservice_id");
            $productsStmt->execute(['subservice_id' => $subservice['id']]);
            $subservice['products'] = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        $service['subservices'] = $subservices;
        $result[] = $service;
    }

    echo json_encode(['services' => $result]);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Error fetching data: ' . $e->getMessage()]);
}
?>
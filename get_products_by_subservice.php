<?php
require 'includes/db.php';

header('Content-Type: application/json');

if (!isset($_GET['subservice_id'])) {
    echo json_encode(['error' => 'Subservice ID is required']);
    exit();
}

$subservice_id = (int)$_GET['subservice_id'];

try {
    $stmt = $conn->prepare("SELECT * FROM products WHERE subservice_id = :subservice_id");
    $stmt->execute(['subservice_id' => $subservice_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['products' => $products]);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Failed to fetch products: ' . $e->getMessage()]);
}
?>
<?php
header('Content-Type: application/json');
require 'includes/db.php';

try {
    $numCustomers = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
    $numProviders = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'provider'")->fetchColumn();

    echo json_encode([
        'numCustomers' => $numCustomers,
        'numProviders' => $numProviders
    ]);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>
<?php
session_start();
require 'includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

$service_id = $_GET['service_id'] ?? 0;

try {
    $stmt = $conn->prepare("SELECT id, name FROM subservices WHERE service_id = :service_id");
    $stmt->execute(['service_id' => $service_id]);
    $subservices = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($subservices);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Failed to fetch subservices: ' . $e->getMessage()]);
}
?>
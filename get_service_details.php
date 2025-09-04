<?php
header('Content-Type: application/json');
require 'includes/db.php';

if (!isset($_GET['service_id']) || !is_numeric($_GET['service_id'])) {
    echo json_encode(['error' => 'Invalid service ID']);
    exit;
}

$serviceId = (int)$_GET['service_id'];

try {
    // Fetch service details
    $serviceStmt = $conn->prepare("SELECT * FROM services WHERE id = :id");
    $serviceStmt->execute(['id' => $serviceId]);
    $service = $serviceStmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        echo json_encode(['error' => 'Service not found']);
        exit;
    }

    $descriptionPoints = json_decode($service['description'] ?? '[]', true);

    // Fetch providers
    $providerStmt = $conn->prepare("
        SELECT u.id, u.name, u.bio, u.profile_pic
        FROM users u
        JOIN provider_services ps ON u.id = ps.provider_id
        JOIN provider_availability pa ON u.id = pa.provider_id
        WHERE ps.service_id = :service_id AND u.role = 'provider'
        GROUP BY u.id, u.name, u.bio, u.profile_pic
    ");
    $providerStmt->execute(['service_id' => $serviceId]);
    $providers = $providerStmt->fetchAll(PDO::FETCH_ASSOC);

    $providerData = [];
    foreach ($providers as $provider) {
        $availStmt = $conn->prepare("SELECT day_of_week, start_time, end_time FROM provider_availability WHERE provider_id = :provider_id");
        $availStmt->execute(['provider_id' => $provider['id']]);
        $availability = $availStmt->fetchAll(PDO::FETCH_ASSOC);
        $providerData[] = [
            'id' => $provider['id'],
            'name' => $provider['name'],
            'bio' => $provider['bio'],
            'profile_pic' => $provider['profile_pic'],
            'availability' => $availability
        ];
    }

    echo json_encode([
        'name' => $service['name'],
        'description_points' => $descriptionPoints ?: [],
        'providers' => $providerData
    ]);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
<?php
session_start();
if (isset($_GET['service_id'])) {
    $_SESSION['last_service_id'] = (int)$_GET['service_id'];
}
echo json_encode(['success' => true]);
?>
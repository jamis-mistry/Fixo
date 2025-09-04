<?php
$host = 'localhost';
$dbname = 'fixo_db';
$username = 'root'; // Default XAMPP MySQL user
$password = '';     // Default XAMPP MySQL password (empty)

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
    exit();
}
?>
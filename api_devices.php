<?php
header('Content-Type: application/json');
require_once __DIR__ . '/config.php';

try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT DeviceName, BatteryLevel, DeviceType, Charging, Temperature, LastUpdated FROM devices ORDER BY DeviceName");
    echo json_encode($stmt->fetchAll());
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}

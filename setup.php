<?php

// It is recommended to delete this file once the setup is complete

$host = 'localhost';
$port = 3306;
$user = 'dbuser';
$pass = 'dbpassword';
$db   = 'dbname';

try {
    $pdo = new PDO("mysql:host=$host;port=$port", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$db`");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS devices (
            id           INT             AUTO_INCREMENT PRIMARY KEY,
            DeviceName   VARCHAR(255)    NOT NULL UNIQUE,
            BatteryLevel DECIMAL(5,1),
            DeviceType   VARCHAR(255),
            Charging     TINYINT(1)      DEFAULT 0,
            Temperature  VARCHAR(255)    DEFAULT NULL,
            LastUpdated  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    echo "Database &ndash; setup complete!<br>";
    echo "<b>It is recommended to delete this script once the setup is complete</b><br>";
    echo "<a href='index.php'>Go to Device Monitor</a>";
} catch (PDOException $e) {
    http_response_code(500);
    echo "Error: " . $e->getMessage();
}

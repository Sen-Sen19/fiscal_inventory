<?php


$servername = '172.25.112.172';
$username = 'server_112.172';
$password = 'SystemGroup@2024';

try {
    $conn_tckanban = new PDO(
        "mysql:host=$servername;dbname=tubecutting_kanban_live;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );
} catch (PDOException $e) {
    error_log('Tube Cutting connection failed: ' . $e->getMessage());
}
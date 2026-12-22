<?php


$servername = '172.25.116.188';
$username = 'server_113.4';
$password = 'SystemGroup@2022';

try {
    $conn_tm = new PDO(
        "mysql:host=$servername;dbname=tube_making;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );
} catch (PDOException $e) {
    error_log('Tube Making connection failed: ' . $e->getMessage());
}
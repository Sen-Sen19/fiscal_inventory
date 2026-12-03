<?php
// conn4.php

$host     = "172.25.117.26";
$port     = "1521";
$sid      = "orclpdb";
$username = "fpcsdb";   
$password = "fpcsdb";   

try {
    $ccis = new PDO(
        "oci:dbname=//$host:$port/$sid;charset=UTF8",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("CONNECTION ERROR: " . $e->getMessage());
}
?>

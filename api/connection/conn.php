<?php
$serverName = "172.25.116.188";

$connectionOptions = [
    "Database" => "inventory_db",
    "Uid" => "sa",
    "PWD" => "SystemGroup@2022"
];

$conn_sen = sqlsrv_connect($serverName, $connectionOptions);

if (!$conn_sen) {
   error_log(print_r(sqlsrv_errors(), true));
http_response_code(500);
die('Database connection failed.');
}
?>
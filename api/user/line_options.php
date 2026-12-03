<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';

$type = $_GET['type'] ?? '';

if (!in_array($type, ['Initial', 'Final'], true)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid type']);
    exit;
}

$sql = "SELECT DISTINCT [section], [location]
        FROM [inventory_db].[dbo].[line]
        WHERE [type] = ?
        ORDER BY [section], [location]";

$stmt = sqlsrv_query($conn_sen, $sql, [$type]);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    echo json_encode(['error' => 'Query failed']);
    exit;
}

$rows = [];
while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $rows[] = ['section' => $r['section'], 'location' => $r['location']];
}

echo json_encode($rows);
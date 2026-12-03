<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php'; // api/user/ -> project root

$qr = trim($_GET['qr'] ?? '');

if ($qr === '' || strlen($qr) > 255) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid QR code']);
    exit;
}

// Same server, so $conn_sen can query new_ekanban with a fully qualified name.
// LTRIM/RTRIM on both sides: the QR text is space-padded and the stored value may be too.
// mm_masterlist has [station] and [line_number]; they are aliased to the names
// initial_final uses (kanban_type, kanban_line_no). Adjust the aliases here if the mapping differs.
$sql = "SELECT TOP (1) [id], [kanban_number], [partscode], [partsname], [quantity],
               [station] AS kanban_type, [line_number] AS kanban_line_no
        FROM [new_ekanban].[dbo].[mm_masterlist]
        WHERE LTRIM(RTRIM([kanban_qrcode])) = ?";

$stmt = sqlsrv_query($conn_sen, $sql, [$qr]);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    echo json_encode(['error' => 'Query failed']);
    exit;
}

$row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$row) {
    echo json_encode(['found' => false]);
    exit;
}

$quantity = $row['quantity'];

echo json_encode([
    'found' => true,
    'item'  => [
        'id'             => (int) $row['id'],
        'kanban_number'  => trim((string) $row['kanban_number']),
        'kanban_type'    => trim((string) $row['kanban_type']),
        'kanban_line_no' => trim((string) $row['kanban_line_no']),
        'partscode'     => trim((string) $row['partscode']),
        'partsname'     => trim((string) $row['partsname']),
        // numeric columns can come back as strings like "50.0000"
        'quantity'      => is_numeric($quantity) ? 0 + $quantity : $quantity,
    ],
], JSON_INVALID_UTF8_SUBSTITUTE);
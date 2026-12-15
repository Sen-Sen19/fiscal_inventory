<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'POST only']);
    exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?: [];

$id       = $in['id'] ?? null;
$verified = $in['verified_qty'] ?? null;
$length   = $in['length'] ?? null;   // null = None

if (!is_numeric($id)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid id']);
    exit;
}
if (!is_numeric($verified) || $verified < 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Verified QTY must be 0 or more']);
    exit;
}
if ($length !== null && (!is_numeric($length) || $length < 0)) {
    http_response_code(400);
    echo json_encode(['error' => 'Length must be 0 or more']);
    exit;
}

// serno alone may repeat across type/section/location, so narrow the row down
// with whatever else the page sent
$where  = ['[serno] = ?'];
$params = [$verified + 0, $length === null ? null : $length + 0, (int)$id];

foreach (['type' => 'type', 'section' => 'section', 'location' => 'location',
          'product_no' => 'product_no', 'lot_no' => 'lot_no'] as $key => $col) {
    $v = trim((string)($in[$key] ?? ''));
    if ($v !== '') { $where[] = "[$col] = ?"; $params[] = $v; }
}

// Sub PC no.: NULL (N/A / Initial) matches as 0, same rule as save_shikakari.php.
if (array_key_exists('sub_pc', $in)) {
    $raw = $in['sub_pc'];
    if ($raw !== null && $raw !== '' && (!is_numeric($raw) || (int)$raw < 1 || (int)$raw > 20)) {
        http_response_code(400);
        echo json_encode(['error' => 'Sub PC no. must be 1 to 20']);
        exit;
    }
    $where[]  = 'ISNULL([sub_pc], 0) = ?';
    $params[] = ($raw === null || $raw === '') ? 0 : (int)$raw;
}

$sql = "UPDATE [inventory_db].[dbo].[shikakari_tbl]
        SET [quantity] = ?, [length] = ?
        WHERE " . implode(' AND ', $where);

$stmt = sqlsrv_query($conn_sen, $sql, $params);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    echo json_encode(['error' => 'Update failed']);
    exit;
}

if (sqlsrv_rows_affected($stmt) === 0) {
    http_response_code(404);
    echo json_encode(['error' => 'Record not found']);
    exit;
}

echo json_encode(['ok' => true]);
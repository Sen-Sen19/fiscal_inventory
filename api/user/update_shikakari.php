<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';

function fail($code, $message) {
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'POST only');
}

$in = json_decode(file_get_contents('php://input'), true) ?: [];

$id       = $in['id'] ?? null;
$verified = $in['verified_qty'] ?? null;
$length   = $in['length'] ?? null;   // null = None
$hasId    = is_numeric($id);

if (!$hasId && trim((string)($in['product_no'] ?? '')) === '') {
    fail(400, 'No id or product no. was sent');
}
if (!is_numeric($verified) || $verified < 0) {
    fail(400, 'Verified QTY must be 0 or more');
}
if ($length !== null && (!is_numeric($length) || $length < 0)) {
    fail(400, 'Length must be 0 or more');
}

$where  = [];
$params = [$verified + 0, $length === null ? null : $length + 0];

if ($hasId) {
    $where[]  = '[serno] = ?';
    $params[] = (int)$id;
}

foreach (['type', 'section', 'location', 'product_no', 'lot_no'] as $col) {
    $v = trim((string)($in[$col] ?? ''));
    if ($v !== '') {
        $where[]  = "[$col] = ?";
        $params[] = $v;
    }
}

// Sub PC no.: NULL (N/A / Initial) matches as 0, same rule as save_shikakari.php.
if (array_key_exists('sub_pc', $in)) {
    $raw = $in['sub_pc'];
    if ($raw !== null && $raw !== '' && (!is_numeric($raw) || (int)$raw < 1 || (int)$raw > 20)) {
        fail(400, 'Sub PC no. must be 1 to 20');
    }
    $where[]  = 'ISNULL([sub_pc], 0) = ?';
    $params[] = ($raw === null || $raw === '') ? 0 : (int)$raw;
}

$sql = "UPDATE [inventory_db].[dbo].[shikakari_tbl]
        SET [quantity] = ?, [length] = ?
        WHERE " . implode(' AND ', $where);

// A transaction lets us undo the save if it touched the wrong number of rows
if (sqlsrv_begin_transaction($conn_sen) === false) {
    error_log(print_r(sqlsrv_errors(), true));
    fail(500, 'Update failed');
}

$stmt = sqlsrv_query($conn_sen, $sql, $params);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    sqlsrv_rollback($conn_sen);
    fail(500, 'Update failed');
}

$rows = sqlsrv_rows_affected($stmt);

if ($rows === 0) {
    sqlsrv_rollback($conn_sen);
    fail(404, 'Record not found');
}

// Without an id, never change more than one row
if (!$hasId && $rows !== 1) {
    sqlsrv_rollback($conn_sen);
    fail(409, 'More than one row matches, so nothing was saved');
}

if (sqlsrv_commit($conn_sen) === false) {
    error_log(print_r(sqlsrv_errors(), true));
    fail(500, 'Update failed');
}

echo json_encode(['ok' => true]);
<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';

function fail(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'POST only');
}

$body = json_decode(file_get_contents('php://input'), true);

if (!is_array($body)) {
    fail(400, 'Invalid request');
}

$qr       = trim((string) ($body['kanban_qr'] ?? ''));
$section  = trim((string) ($body['section'] ?? ''));
$location = trim((string) ($body['location'] ?? ''));
$type     = $body['type'] ?? null;          // optional extra safety
$verified = $body['verified_qty'] ?? null;
$length   = $body['length'] ?? null;        // null = None
$hasSubPc = array_key_exists('sub_pc', $body);
$subPc    = $body['sub_pc'] ?? null;        // null / '' = Initial / no sub pc
if ($subPc === '') {
    $subPc = null;
}

if ($qr === '' || strlen($qr) > 255 || $section === '' || $location === '') {
    fail(400, 'Invalid request');
}

if ($type !== null && !in_array($type, ['Initial', 'Final'], true)) {
    fail(400, 'Invalid request');
}

if (!is_numeric($verified) || $verified < 0) {
    fail(400, 'Verified count must be a number, 0 or more');
}

if ($length !== null && (!is_numeric($length) || $length < 0)) {
    fail(400, 'Length must be a number, 0 or more');
}

if ($subPc !== null && (!is_numeric($subPc) || (int) $subPc != $subPc || (int) $subPc < 1 || (int) $subPc > 20)) {
    fail(400, 'Sub PC no. must be 1 to 20');
}

$where  = 'LTRIM(RTRIM([kanban_qr])) = ? AND [section] = ? AND [location] = ?';
$params = [0 + $verified, $length === null ? null : 0 + $length,
           $_SERVER['REMOTE_ADDR'] ?? '', $qr, $section, $location];

if ($type !== null) {
    $where   .= ' AND [type] = ?';
    $params[] = $type;
}

// Only match on sub_pc when the caller sent it (the Final page and modal do).
if ($hasSubPc) {
    $where   .= ' AND ISNULL([sub_pc], 0) = ?';
    $params[] = $subPc === null ? 0 : (int) $subPc;
}

// ip_address = whoever touched the row last
$stmt = sqlsrv_query($conn_sen,
    "UPDATE [inventory_db].[dbo].[initial_final]
     SET [verified_qty] = ?, [length] = ?, [ip_address] = ?
     WHERE $where",
    $params
);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    fail(500, 'Update failed');
}

if (sqlsrv_rows_affected($stmt) < 1) {
    fail(404, 'Record not found');
}

echo json_encode(['ok' => true]);
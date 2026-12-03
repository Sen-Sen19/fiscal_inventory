<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST only']);
    exit;
}

$in = json_decode(file_get_contents('php://input'), true) ?: [];

$type      = trim((string)($in['type'] ?? ''));
$section   = trim((string)($in['section'] ?? ''));
$location  = trim((string)($in['location'] ?? ''));
$productNo = trim((string)($in['productNo'] ?? ''));
$lotNo     = trim((string)($in['lotNo'] ?? ''));
$wType     = trim((string)($in['wType'] ?? ''));
$wSize     = trim((string)($in['wSize'] ?? ''));
$wColor    = trim((string)($in['wColor'] ?? ''));
$wip       = trim((string)($in['wip'] ?? ''));
$lTerminal = trim((string)($in['lTerminal'] ?? ''));
$rTerminal = trim((string)($in['rTerminal'] ?? ''));
$serno     = trim((string)($in['serno'] ?? ''));
$rawScan   = trim((string)($in['rawScan'] ?? ''));
$length    = $in['length'] ?? null;
$quantity  = $in['quantity'] ?? null;

function bad($msg) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $msg]);
    exit;
}

if (!in_array($type, ['Initial', 'Final'], true)) bad('Invalid type');
if ($section === '' || $location === '')          bad('Choose a section and location');
if ($productNo === '' || $rawScan === '')         bad('Missing scan data');
if (!is_numeric($quantity) || $quantity < 0)      bad('Invalid quantity');
if (!is_numeric($length) || $length < 0)          bad('Invalid length');

$ip = $_SERVER['REMOTE_ADDR'] ?? '';

// One statement: insert only if this exact scan isn't already saved for the
// same type + section + location. Checking and inserting together means two
// scans firing at once can't both get in.
$sql = "INSERT INTO [inventory_db].[dbo].[shikakari_tbl]
            ([section], [location], [product_no], [lot_no], [w_type], [w_size], [w_color],
             [length], [wip], [quantity], [l_terminal], [r_terminal],
             [ip_address], [scan_date_time], [serno], [type], [raw_scan])
        SELECT ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, GETDATE(), ?, ?, ?
        WHERE NOT EXISTS (
            SELECT 1 FROM [inventory_db].[dbo].[shikakari_tbl]
            WHERE [type] = ? AND [section] = ? AND [location] = ? AND [raw_scan] = ?
        )";

$params = [
    $section, $location, $productNo, $lotNo, $wType, $wSize, $wColor,
    $length + 0, $wip, $quantity + 0, $lTerminal, $rTerminal,
    $ip, $serno, $type, $rawScan,
    // duplicate check
    $type, $section, $location, $rawScan
];

$stmt = sqlsrv_query($conn_sen, $sql, $params);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Save failed']);
    exit;
}

if (sqlsrv_rows_affected($stmt) === 0) {
    http_response_code(409);
    echo json_encode(['status' => 'duplicate']);
    exit;
}

echo json_encode(['status' => 'success']);
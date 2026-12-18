<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php'; // api/user/ -> api/connection/

function fail(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

function run($conn, string $sql, array $params = [])
{
    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        fail(500, 'Save failed');
    }

    return $stmt;
}

// numeric columns can come back as strings like "50.0000"
function num($value)
{
    return is_numeric($value) ? 0 + $value : $value;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    fail(405, 'POST only');
}

$body = json_decode(file_get_contents('php://input'), true);

if (!is_array($body)) {
    fail(400, 'Invalid request');
}

$type      = $body['type'] ?? '';
$section   = trim((string) ($body['section'] ?? ''));
$location  = trim((string) ($body['location'] ?? ''));
$partscode = trim((string) ($body['partscode'] ?? ''));

if (!in_array($type, ['Initial', 'Final'], true)
    || $section === '' || $location === ''
    || $partscode === '' || strlen($partscode) > 100) {
    fail(400, 'Invalid request');
}

// Sub PC no.: required (1 to 20) for Final, always empty for Initial.
$subPc = null;

if ($type === 'Final') {
    $raw = $body['sub_pc'] ?? null;

    if ($raw !== null && $raw !== '') {
        if (!is_numeric($raw) || (int) $raw != $raw || (int) $raw < 1 || (int) $raw > 20) {
            fail(400, 'Sub PC no. must be 1 to 20');
        }

        $subPc = (int) $raw;
    }
    
}

// 1. Duplicate rule: same part code + section + location + type (+ sub PC for Final).
//    LTRIM/RTRIM so older rows saved with padded text still match.
//    ISNULL(..., 0) so Initial rows (NULL) compare equal to each other.
$stmt = run($conn_sen,
    "SELECT COUNT(*) AS cnt
     FROM [inventory_db].[dbo].[initial_final]
     WHERE LTRIM(RTRIM([partcode])) = ? AND [section] = ? AND [location] = ?
       AND [type] = ? AND ISNULL([sub_pc], 0) = ?",
    [$partscode, $section, $location, $type, $subPc ?? 0]
);
$dup = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if ((int) $dup['cnt'] > 0) {
    fail(409, 'Already added');
}

// 2. Match the part code in the MM master list (same server as inventory_db).
//    A part code can have more than one kanban card; ORDER BY id keeps the pick stable.
$stmt = run($conn_sen,
    "SELECT TOP (1) [id], [kanban_qrcode], [kanban_number], [line_number], [partscode], [partsname], [quantity]
     FROM [new_ekanban].[dbo].[mm_masterlist]
     WHERE LTRIM(RTRIM([partscode])) = ?
     ORDER BY [id]",
    [$partscode]
);

$m = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$m) {
    echo json_encode(['found' => false]);
    exit;
}

$lineNo = trim((string) ($m['line_number'] ?? ''));

$rec = [
    'id'             => (int) $m['id'],
    'kanban_qr'      => $m['kanban_qrcode'], // stored as in the master list
    'kanban_number'  => trim((string) $m['kanban_number']),
    'kanban_type'    => 'MM',
    'kanban_line_no' => $lineNo !== '' ? $lineNo : 'Unknown',
    'partcode'       => trim((string) $m['partscode']),
    'partname'       => trim((string) $m['partsname']),
    'quantity'       => num($m['quantity']),
];

// 3. Save right away. Verified count starts at the physical count, length starts empty (None).
//    scan_date_time uses the database clock.
run($conn_sen,
    "INSERT INTO [inventory_db].[dbo].[initial_final]
        ([id], [partcode], [partname], [scan_date_time], [location], [quantity], [kanban_number],
         [kanban_type], [section], [kanban_line_no], [type], [verified_qty], [ip_address], [kanban_qr], [sub_pc])
     VALUES (?, ?, ?, GETDATE(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
    [
        $rec['id'],
        $rec['partcode'],
        $rec['partname'],
        $location,
        $rec['quantity'],
        $rec['kanban_number'],
        $rec['kanban_type'],
        $section,
        $rec['kanban_line_no'],
        $type,
        $rec['quantity'],
        $_SERVER['REMOTE_ADDR'] ?? '',
        $rec['kanban_qr'],
        $subPc,
    ]
);

echo json_encode([
    'found' => true,
    'item'  => [
        // kanban_qr/section/location/sub_pc identify the saved row for later updates (update_parts.php)
        'id'            => $rec['id'],
        'kanban_qr'     => trim((string) $rec['kanban_qr']),
        'section'       => $section,
        'location'      => $location,
        'sub_pc'        => $subPc,
        'kanban_number' => $rec['kanban_number'],
        'partscode'     => $rec['partcode'],
        'partsname'     => $rec['partname'],
        'quantity'      => $rec['quantity'],
        'verified_qty'  => $rec['quantity'],
        'length'        => null,
    ],
], JSON_INVALID_UTF8_SUBSTITUTE);
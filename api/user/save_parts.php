<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php'; // api/user/ -> project root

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

$type     = $body['type'] ?? '';
$section  = trim((string) ($body['section'] ?? ''));
$location = trim((string) ($body['location'] ?? ''));
$qr       = trim((string) ($body['qr'] ?? ''));

if (!in_array($type, ['Initial', 'Final'], true)
    || $section === '' || $location === ''
    || $qr === '' || strlen($qr) > 255) {
    fail(400, 'Invalid request');
}

// Sub PC no.: optional (1 to 20) for Final; empty = N/A (stored as NULL). Always NULL for Initial.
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

// 1. Duplicate rule: same QR + section + location + type (+ sub PC for Final).
//    LTRIM/RTRIM so older rows saved with padded QR text still match.
//    ISNULL(..., 0) so Initial rows (NULL) compare equal to each other.
$stmt = run($conn_sen,
    "SELECT COUNT(*) AS cnt
     FROM [inventory_db].[dbo].[initial_final]
     WHERE LTRIM(RTRIM([kanban_qr])) = ? AND [section] = ? AND [location] = ?
       AND [type] = ? AND ISNULL([sub_pc], 0) = ?",
    [$qr, $section, $location, $type, $subPc ?? 0]
);
$dup = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if ((int) $dup['cnt'] > 0) {
    fail(409, 'Already scanned');
}

// 2. Find the kanban. First the MM master list (same server as inventory_db).
$rec = null;

$stmt = run($conn_sen,
    "SELECT TOP (1) [id], [kanban_qrcode], [kanban_number], [line_number], [partscode], [partsname], [quantity]
     FROM [new_ekanban].[dbo].[mm_masterlist]
     WHERE LTRIM(RTRIM([kanban_qrcode])) = ?",
    [$qr]
);

if ($m = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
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
}

// 3. Not an MM kanban: try Tube Cutting (MySQL).
if (!$rec) {
    require_once __DIR__ . '/../connection/conn_tube.php'; // provides $conn_tckanban (PDO)

    if (!isset($conn_tckanban)) {
        fail(500, 'Tube Cutting database unavailable');
    }

    try {
        $tc = $conn_tckanban->prepare('SELECT * FROM tc_kanban_masterlist WHERE kanban = ? LIMIT 1');
        $tc->execute([$qr]);
        $data = $tc->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        fail(500, 'Tube Cutting lookup failed');
    }

    if ($data) {
        $partcode = $data['partscode'] ?? $data['parts_code'] ?? $data['partcode'] ?? null;
        $partname = $data['partsname'] ?? $data['parts_name'] ?? $data['partname'] ?? null;
        $quantity = $data['quantity'] ?? $data['packing_quantity'] ?? null;
        $lineNo   = trim((string) ($data['line_number'] ?? $data['line_no'] ?? ''));

        if (!isset($data['id']) || $partcode === null || $quantity === null) {
            error_log('Tube Cutting columns missing: ' . implode(', ', array_keys($data)));
            fail(500, 'Tube Cutting record is incomplete');
        }

        $rec = [
            'id'             => (int) $data['id'],
            'kanban_qr'      => $qr,
            'kanban_number'  => trim((string) ($data['kanban_number'] ?? $data['kanban_no'] ?? '0')),
            'kanban_type'    => 'TUBE CUTTING',
            'kanban_line_no' => $lineNo !== '' ? $lineNo : 'Not Available',
            'partcode'       => trim((string) $partcode),
            'partname'       => trim((string) $partname),
            'quantity'       => num($quantity),
        ];
    }
}

// 4. Still not found: try Tube Making (MySQL).
if (!$rec) {
    require_once __DIR__ . '/../../conn_tubem.php'; // provides $conn_tm (PDO)

    if (!isset($conn_tm)) {
        fail(500, 'Tube Making database unavailable');
    }

    try {
        $tm = $conn_tm->prepare('SELECT * FROM kanban_masterlist WHERE qr_code = ? LIMIT 1');
        $tm->execute([$qr]);
        $data = $tm->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        fail(500, 'Tube Making lookup failed');
    }

    if ($data) {
        $rec = [
            'id'             => (int) $data['id'],
            'kanban_qr'      => $qr,
            'kanban_number'  => '0',
            'kanban_type'    => 'TUBE MAKING',
            'kanban_line_no' => 'Not Available',
            'partcode'       => trim((string) $data['partcode']),
            'partname'       => trim((string) $data['partname']),
            'quantity'       => num($data['packing_quantity']),
        ];
    }
}

if (!$rec) {
    echo json_encode(['found' => false]);
    exit;
}

// 5. Save the scan right away. Verified count starts at the physical count, length starts empty (None).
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
        // section/location/kanban_qr/sub_pc identify the saved row for later updates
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
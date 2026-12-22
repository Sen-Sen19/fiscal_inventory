<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';

function fail(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

// decimal columns can come back as strings like "50.0000"
function num($value)
{
    return is_numeric($value) ? 0 + $value : $value;
}

$type     = $_GET['type'] ?? '';
$section  = trim((string) ($_GET['section'] ?? ''));
$location = trim((string) ($_GET['location'] ?? ''));
$partcode = trim((string) ($_GET['partscode'] ?? ''));
$offset   = max(0, (int) ($_GET['offset'] ?? 0));
$limit    = 100;

if (!in_array($type, ['Initial', 'Final'], true) || strlen($partcode) > 100) {
    fail(400, 'Invalid request');
}

// type is always applied; the other filters only when filled in
$where  = ['[type] = ?'];
$params = [$type];

if ($section !== '') {
    $where[]  = '[section] = ?';
    $params[] = $section;
}

if ($location !== '') {
    $where[]  = '[location] = ?';
    $params[] = $location;
}

if ($partcode !== '') {
    // escape LIKE wildcards so "_" or "%" typed by the user are matched literally
    $escaped  = preg_replace('/([\\\\%_\[])/', '\\\\$1', $partcode);
    $where[]  = "LTRIM(RTRIM([partcode])) LIKE ? ESCAPE '\\'";
    $params[] = '%' . $escaped . '%';
}
// total matching rows, counted once per search (first page only)
$total = null;

if ($offset === 0) {
    $cstmt = sqlsrv_query($conn_sen,
        "SELECT COUNT(*) AS total
         FROM [inventory_db].[dbo].[initial_final]
         WHERE " . implode(' AND ', $where),
        $params
    );

    if ($cstmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        fail(500, 'Search failed');
    }

    $c = sqlsrv_fetch_array($cstmt, SQLSRV_FETCH_ASSOC);
    $total = (int) $c['total'];
}
// fetch one extra row so we know whether there is a next page
$fetch = $limit + 1;

$sql = "SELECT
            [id], [location], [partcode], [partname], [quantity], [kanban_number],
            [section], [verified_qty], [length], [kanban_qr], [sub_pc]
        FROM [inventory_db].[dbo].[initial_final]
        WHERE " . implode(' AND ', $where) . "
        ORDER BY [scan_date_time] DESC, [id] DESC
        OFFSET $offset ROWS FETCH NEXT $fetch ROWS ONLY";

$stmt = sqlsrv_query($conn_sen, $sql, $params);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    fail(500, 'Search failed');
}

$rows = [];
while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $rows[] = [
        'id'            => $r['id'],
        'location'      => trim((string) $r['location']),
        'section'       => trim((string) $r['section']),
        'partscode'     => trim((string) $r['partcode']),
        'partsname'     => trim((string) $r['partname']),
        'length'        => $r['length'] === null ? null : num($r['length']),
        'quantity'      => num($r['quantity']),
        'verified_qty'  => $r['verified_qty'] === null ? null : num($r['verified_qty']),
              'kanban_number' => trim((string) $r['kanban_number']),
             'kanban_qr'     => trim((string) $r['kanban_qr']),
        'sub_pc'        => $r['sub_pc'] === null ? null : (int) $r['sub_pc'],
    ];
}

$hasMore = count($rows) > $limit;
if ($hasMore) {
    array_pop($rows); // drop the extra probe row
}

echo json_encode(
    ['rows' => $rows, 'has_more' => $hasMore, 'total' => $total],
    JSON_INVALID_UTF8_SUBSTITUTE
);
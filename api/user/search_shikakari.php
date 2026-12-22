<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';

const PAGE_SIZE = 100;

$type      = trim($_GET['type'] ?? '');
$section   = trim($_GET['section'] ?? '');
$location  = trim($_GET['location'] ?? '');
$productNo = trim($_GET['product_no'] ?? '');
$lotNo     = trim($_GET['lot_no'] ?? '');
$offset    = max(0, (int)($_GET['offset'] ?? 0));

// ---- WHERE (only the filters that were filled in) ----
$where  = [];
$params = [];

if ($type !== '')      { $where[] = '[type] = ?';          $params[] = $type; }
if ($section !== '')   { $where[] = '[section] = ?';       $params[] = $section; }
if ($location !== '')  { $where[] = '[location] = ?';      $params[] = $location; }
if ($productNo !== '') {
    $escaped   = preg_replace('/([\\\\%_\[])/', '\\\\$1', $productNo);
    $where[]   = "[product_no] LIKE ? ESCAPE '\\'";
    $params[]  = '%' . $escaped . '%';
}
if ($lotNo !== '') {
    $escaped   = preg_replace('/([\\\\%_\[])/', '\\\\$1', $lotNo);
    $where[]   = "[lot_no] LIKE ? ESCAPE '\\'";
    $params[]  = '%' . $escaped . '%';
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

function fail($conn_msg) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    echo json_encode(['error' => $conn_msg]);
    exit;
}

// ---- total ----
$stmt = sqlsrv_query($conn_sen,
    "SELECT COUNT(*) AS total FROM [inventory_db].[dbo].[shikakari_tbl] $whereSql", $params);
if ($stmt === false) fail('Count failed');
$total = (int)sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)['total'];

// ---- one page, newest first ----
$limit = PAGE_SIZE;
$sql = "SELECT [serno], [type], [section], [location], [product_no], [lot_no],
               [w_type], [w_size], [w_color], [length], [wip], [quantity],
               [l_terminal], [r_terminal], [sub_pc], [raw_scan]
        FROM [inventory_db].[dbo].[shikakari_tbl]
        $whereSql
        ORDER BY [scan_date_time] DESC, [serno] DESC
        OFFSET $offset ROWS FETCH NEXT $limit ROWS ONLY";

$stmt = sqlsrv_query($conn_sen, $sql, $params);
if ($stmt === false) fail('Query failed');

$num = fn($v) => $v === null ? null : (float)$v;

$rows = [];
while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $rows[] = [
        'id'         => $r['serno'],
        'type'       => $r['type'],
        'section'    => $r['section'],
        'location'   => $r['location'],
        'product_no' => $r['product_no'],
        'lot_no'     => $r['lot_no'],
        'w_type'     => $r['w_type'],
        'w_size'     => $r['w_size'],
        'w_color'    => $r['w_color'],
        'length'     => $num($r['length']),
        'wip'        => $num($r['wip']),
        'quantity'   => $num($r['quantity']),
        'l_terminal' => $r['l_terminal'],
        'r_terminal' => $r['r_terminal'],
        'sub_pc'     => $r['sub_pc'] === null ? null : (int)$r['sub_pc'],
        'raw_scan'   => $r['raw_scan'] ?? '',
    ];
}

echo json_encode([
    'rows'     => $rows,
    'has_more' => ($offset + count($rows)) < $total,
    'total'    => $total,
]);
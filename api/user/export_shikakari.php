<?php
require __DIR__ . '/../connection/conn.php';

// Setting: stops Excel from running a cell as a formula
// (a text cell that starts with = + - @ gets a ' in front). Set false to turn off.
$protectFormulas = true;

function fail(int $code, string $message): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['error' => $message]);
    exit;
}

function num($value)
{
    return is_numeric($value) ? 0 + $value : $value;
}

function safeText($v, bool $protect): string
{
    $v = trim((string) $v);
    if ($protect && $v !== '' && strpos('=+-@', $v[0]) !== false) {
        return "'" . $v;
    }
    return $v;
}

$type      = trim((string) ($_GET['type'] ?? ''));
$section   = trim((string) ($_GET['section'] ?? ''));
$location  = trim((string) ($_GET['location'] ?? ''));
$productNo = trim((string) ($_GET['product_no'] ?? ''));
$lotNo     = trim((string) ($_GET['lot_no'] ?? ''));

if (($type !== '' && !in_array($type, ['Initial', 'Final'], true))
    || strlen($productNo) > 100 || strlen($lotNo) > 100) {
    fail(400, 'Invalid request');
}

// same filters as search_shikakari.php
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

$sql = "SELECT [product_no], [location], [section], [lot_no],
               [w_type], [w_size], [length], [wip], [quantity]
        FROM [inventory_db].[dbo].[shikakari_tbl]
        $whereSql
        ORDER BY [scan_date_time] DESC, [serno] DESC";

$stmt = sqlsrv_query($conn_sen, $sql, $params);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    fail(500, 'Export failed');
}

// the query worked, so now it is safe to start the file
set_time_limit(0);
$filename = 'shikakari_' . ($type !== '' ? strtolower($type) . '_' : '') . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM, so Excel reads UTF-8 correctly

$put = function (array $row) use ($out) {
    fputcsv($out, $row, ',', '"', '');
};

$put(['Product No', 'Location', 'Section', 'Lot No.', 'Wire Type',
      'Wire Size', 'Length', 'WIP', 'Verified QTY']);

$n = 0;
while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $put([
        safeText($r['product_no'], $protectFormulas),
        safeText($r['location'], $protectFormulas),
        safeText($r['section'], $protectFormulas),
        safeText($r['lot_no'], $protectFormulas),
        safeText($r['w_type'], $protectFormulas),
        safeText($r['w_size'], $protectFormulas),
        $r['length']   === null ? '' : num($r['length']),
        $r['wip']      === null ? '' : num($r['wip']),
        $r['quantity'] === null ? '' : num($r['quantity']),
    ]);

    if (++$n % 2000 === 0) { flush(); }
}

fclose($out);
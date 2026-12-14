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

function safeText(string $v, bool $protect): string
{
    if ($protect && $v !== '' && strpos('=+-@', $v[0]) !== false) {
        return "'" . $v;
    }
    return $v;
}

$type     = $_GET['type'] ?? '';
$section  = trim((string) ($_GET['section'] ?? ''));
$location = trim((string) ($_GET['location'] ?? ''));
$partcode = trim((string) ($_GET['partscode'] ?? ''));

if (!in_array($type, ['Initial', 'Final'], true) || strlen($partcode) > 100) {
    fail(400, 'Invalid request');
}

// same filters as search_parts.php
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
    $escaped  = preg_replace('/([\\\\%_\[])/', '\\\\$1', $partcode);
    $where[]  = "LTRIM(RTRIM([partcode])) LIKE ? ESCAPE '\\'";
    $params[] = '%' . $escaped . '%';
}

$sql = "SELECT
            [id], [location], [partcode], [partname], [quantity], [kanban_number],
            [section], [verified_qty], [length]
        FROM [inventory_db].[dbo].[initial_final]
        WHERE " . implode(' AND ', $where) . "
        ORDER BY [scan_date_time] DESC, [id] DESC";

$stmt = sqlsrv_query($conn_sen, $sql, $params);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    fail(500, 'Export failed');
}

// the query worked, so now it is safe to start the file
set_time_limit(0);
$filename = strtolower($type) . '_inventory_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM, so Excel reads UTF-8 correctly

$put = function (array $row) use ($out) {
    fputcsv($out, $row, ',', '"', '');
};

$put(['Inventory Tag', 'Section', 'Location', 'Part Code', 'Part Name',
      'Length', 'Kanban Count', 'Verified Count', 'Kanban No.', 'Verified Quantity']);

$n = 0;
while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $put([
        $r['id'],
        safeText(trim((string) $r['section']), $protectFormulas),
        safeText(trim((string) $r['location']), $protectFormulas),
        safeText(trim((string) $r['partcode']), $protectFormulas),
        safeText(trim((string) $r['partname']), $protectFormulas),
        $r['length'] === null ? '' : num($r['length']),
        num($r['quantity']),
        $r['verified_qty'] === null ? '' : num($r['verified_qty']),
        safeText(trim((string) $r['kanban_number']), $protectFormulas),
        '', // Verified Quantity: left empty on purpose
    ]);

    if (++$n % 2000 === 0) { flush(); }
}

fclose($out);
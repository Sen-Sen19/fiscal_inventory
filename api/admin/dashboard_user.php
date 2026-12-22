<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';
// "parts" = initial_final vs history, "shikakari" = shikakari_tbl vs shikakari_history
const SOURCES = [
    'parts' => [
        'cur'  => '[inventory_db].[dbo].[initial_final]',
        'hist' => '[inventory_db].[dbo].[history]',
        'item' => 'partcode',
        'item_label' => 'Part code',
    ],
    'shikakari' => [
        'cur'  => '[inventory_db].[dbo].[shikakari_tbl]',
        'hist' => '[inventory_db].[dbo].[shikakari_history]',
        'item' => 'product_no',
        'item_label' => 'Product no.',
    ],
];

const QTY = 'ISNULL(TRY_CAST(quantity AS DECIMAL(18,2)), 0)';

function out($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function fail($msg, $code = 400) {
    out(['error' => $msg], $code);
}

function run($conn, $sql, $params = []) {
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        fail('Database error.', 500);
    }
    return $stmt;
}

function fmtDate($v, $format = 'Y-m-d H:i') {
    return $v instanceof DateTimeInterface ? $v->format($format) : ($v === null ? null : (string)$v);
}

function aggSelect() {
    $q = QTY;
    return "COUNT(*) AS n,
            SUM($q) AS q,
            SUM(CASE WHEN type = 'Initial' THEN 1 ELSE 0 END) AS i_n,
            SUM(CASE WHEN type = 'Final'   THEN 1 ELSE 0 END) AS f_n,
            SUM(CASE WHEN type = 'Initial' THEN $q ELSE 0 END) AS i_q,
            SUM(CASE WHEN type = 'Final'   THEN $q ELSE 0 END) AS f_q";
}

function norm($r) {
    $r = $r ?: [];
    $o = [];
    foreach (['n', 'i_n', 'f_n'] as $k) $o[$k] = (int)($r[$k] ?? 0);
    foreach (['q', 'i_q', 'f_q'] as $k) $o[$k] = (float)($r[$k] ?? 0);
    return $o;
}

function emptyAgg() { return norm([]); }

// one aggregate row
function totals($conn, $table, $where, $params) {
    $stmt = run($conn, "SELECT " . aggSelect() . ", MAX(scan_date_time) AS last_scan
                          FROM $table WHERE $where", $params);
    $r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $o = norm($r);
    $o['last_scan'] = fmtDate($r['last_scan'] ?? null);
    return $o;
}

// 24 hourly buckets
function hourly($conn, $table, $where, $params) {
    $slots = array_fill(0, 24, emptyAgg());
    $stmt = run($conn, "SELECT DATEPART(hour, scan_date_time) AS h, " . aggSelect() . "
                          FROM $table WHERE $where AND scan_date_time IS NOT NULL
                         GROUP BY DATEPART(hour, scan_date_time)", $params);
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $h = (int)$r['h'];
        if ($h >= 0 && $h < 24) $slots[$h] = norm($r);
    }
    return $slots;
}

// grouped by a column -> [key => aggregate] (optional TOP limit, biggest quantity first)
function grouped($conn, $table, $where, $params, $dim, $limit = 0) {
    $expr = "ISNULL(NULLIF(LTRIM(RTRIM($dim)), ''), '-')";
    $top  = $limit > 0 ? "TOP $limit" : '';
    $stmt = run($conn, "SELECT $top $expr AS k, " . aggSelect() . "
                          FROM $table WHERE $where GROUP BY $expr
                         ORDER BY SUM(" . QTY . ") DESC", $params);
    $res = [];
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) $res[(string)$r['k']] = norm($r);
    return $res;
}

// Fetch aggregates for specific keys of $dim (used to backfill top rows missing from TOP 50)
function groupedKeys($conn, $table, $where, $params, $dim, $keys) {
    if (!$keys) return [];
    $expr = "ISNULL(NULLIF(LTRIM(RTRIM($dim)), ''), '-')";
    $placeholders = implode(', ', array_fill(0, count($keys), '?'));
    $stmt = run($conn, "SELECT $expr AS k, " . aggSelect() . "
                          FROM $table WHERE $where AND $expr IN ($placeholders)
                         GROUP BY $expr", array_merge($params, array_values($keys)));
    $res = [];
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) $res[(string)$r['k']] = norm($r);
    return $res;
}

// last 30 days of history, one aggregate per day (oldest first)
function daily($conn, $table, $where, $params) {
    $stmt = run($conn, "SELECT TOP 30 CONVERT(varchar(10), CAST(scan_date_time AS date), 23) AS d, " . aggSelect() . "
                          FROM $table WHERE $where AND scan_date_time IS NOT NULL
                         GROUP BY CAST(scan_date_time AS date)
                         ORDER BY CAST(scan_date_time AS date) DESC", $params);
    $rows = [];
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $o = norm($r);
        $o['d'] = $r['d'];
        $rows[] = $o;
    }
    return array_reverse($rows);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') fail('Method not allowed.', 405);

$source = $_GET['source'] ?? 'parts';
if (!isset(SOURCES[$source])) fail('Invalid source.');
$cur  = SOURCES[$source]['cur'];
$hist = SOURCES[$source]['hist'];

// ---------- FILTER OPTIONS ----------
if (($_GET['action'] ?? '') === 'filters') {
    $res = [];
    foreach (['section', 'location'] as $col) {
        $stmt = run($conn_sen,
            "SELECT v FROM (
                SELECT LTRIM(RTRIM([$col])) AS v FROM $cur
                UNION
                SELECT LTRIM(RTRIM([$col])) FROM $hist
             ) x WHERE v IS NOT NULL AND v <> '' ORDER BY v");
        $res[$col] = [];
        while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) $res[$col][] = $r['v'];
    }

    // dates available in history (each one = a past inventory day)
    $stmt = run($conn_sen,
        "SELECT TOP 60 CONVERT(varchar(10), CAST(scan_date_time AS date), 23) AS d, COUNT(*) AS n
           FROM $hist
          WHERE scan_date_time IS NOT NULL
          GROUP BY CAST(scan_date_time AS date)
          ORDER BY CAST(scan_date_time AS date) DESC");
    $res['history_dates'] = [];
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $res['history_dates'][] = ['date' => $r['d'], 'n' => (int)$r['n']];
    }
    out($res);
}

// ---------- DASHBOARD ----------
$section  = trim($_GET['section']  ?? '');
$location = trim($_GET['location'] ?? '');
$type     = trim($_GET['type']     ?? '');
$compare  = trim($_GET['compare']  ?? '');

$where  = '1=1';
$params = [];
if ($section !== '')  { $where .= ' AND LTRIM(RTRIM(section)) = ?';  $params[] = $section; }
if ($location !== '') { $where .= ' AND LTRIM(RTRIM(location)) = ?'; $params[] = $location; }
if (in_array($type, ['Initial', 'Final'], true)) { $where .= ' AND type = ?'; $params[] = $type; }

// compare with: one history day, or (default) the whole history table
if ($compare !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $compare)) fail('Invalid compare date.');

$stmt = run($conn_sen, "SELECT COUNT(*) AS n FROM $hist");
$r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
$hasHist = (int)($r['n'] ?? 0) > 0;

if ($compare === '') {
    $histWhere = $where;
    $histParam = $params;
    $compareLabel = 'all history';
} else {
    $histWhere = $where . ' AND CAST(scan_date_time AS date) = CAST(? AS date)';
    $histParam = array_merge($params, [$compare]);
    $compareLabel = $compare;
}

$resp = [
    'compare' => $hasHist ? $compareLabel : null,
    'totals'  => [
        'cur'  => totals($conn_sen, $cur, $where, $params),
        'prev' => $hasHist ? totals($conn_sen, $hist, $histWhere, $histParam) : array_merge(emptyAgg(), ['last_scan' => null]),
    ],
    'hourly'  => [
        'cur'  => hourly($conn_sen, $cur, $where, $params),
        'prev' => $hasHist ? hourly($conn_sen, $hist, $histWhere, $histParam) : array_fill(0, 24, emptyAgg()),
    ],
];

$resp['item_label'] = SOURCES[$source]['item_label'];
$resp['daily']      = daily($conn_sen, $hist, $where, $params);

$dims = [
    ['section',                    'by_section',  0],
    ['location',                   'by_location', 0],
    ['ip_address',                 'by_device',   50],
    [SOURCES[$source]['item'],     'by_item',     50],
];
foreach ($dims as [$dim, $key, $limit]) {
    $c = grouped($conn_sen, $cur, $where, $params, $dim, $limit);
    $p = $hasHist ? grouped($conn_sen, $hist, $histWhere, $histParam, $dim, $limit) : [];

    $rows = [];
    foreach (array_unique(array_merge(array_keys($c), array_keys($p))) as $k) {
        $rows[] = ['k' => (string)$k, 'cur' => $c[$k] ?? emptyAgg(), 'prev' => $p[$k] ?? emptyAgg()];
    }
    usort($rows, function ($a, $b) {
        return max($b['cur']['q'], $b['prev']['q']) <=> max($a['cur']['q'], $a['prev']['q']);
    });
    if ($limit) {
        $rows = array_slice($rows, 0, 10);
        $missCur  = [];
        $missPrev = [];
        foreach ($rows as $row) {
            if (!isset($c[$row['k']])) $missCur[] = $row['k'];
            if ($hasHist && !isset($p[$row['k']])) $missPrev[] = $row['k'];
        }
        $fillCur  = $missCur  ? groupedKeys($conn_sen, $cur,  $where,     $params,    $dim, $missCur)  : [];
        $fillPrev = $missPrev ? groupedKeys($conn_sen, $hist, $histWhere, $histParam, $dim, $missPrev) : [];
        foreach ($rows as &$row) {
            if (isset($fillCur[$row['k']]))  $row['cur']  = $fillCur[$row['k']];
            if (isset($fillPrev[$row['k']])) $row['prev'] = $fillPrev[$row['k']];
        }
        unset($row);
    }
    $resp[$key] = $rows;
}

out($resp);
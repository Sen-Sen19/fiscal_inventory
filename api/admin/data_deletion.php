<?php
header('Content-Type: application/json');

$navBase      = '../../';
$allowedRoles = ['Super Admin'];
require __DIR__ . '/../../reusable/auth.php';
if (!isset($conn_sen)) {
    require __DIR__ . '/../connection/conn.php';
}

set_time_limit(300);

const DB      = '[inventory_db].[dbo]';
const CONFIRM = 'RESET';
const TARGETS = [
    'parts'     => ['label' => 'Parts',     'source' => 'initial_final', 'history' => 'history'],
    'shikakari' => ['label' => 'Shikakari', 'source' => 'shikakari_tbl', 'history' => 'shikakari_history'],
];

$TX = null;   // connection with an open transaction; rolled back on any error

function out($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function fail($msg, $code = 400) {
    global $TX;
    if ($TX) { sqlsrv_rollback($TX); $TX = null; }
    out(['error' => $msg], $code);
}

function run($conn, $sql, $params = []) {
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        $errs = sqlsrv_errors();
        error_log(print_r($errs, true));
        fail('Database error: ' . ($errs[0]['message'] ?? 'unknown error'), 500);
    }
    return $stmt;
}

function countRows($conn, $table, $lock = false) {
    $hint = $lock ? ' WITH (TABLOCKX, HOLDLOCK)' : '';
    $stmt = run($conn, "SELECT COUNT(*) AS n FROM " . DB . ".[$table]$hint");
    $r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    return (int)($r['n'] ?? 0);
}

// Columns of a table; "skip" marks columns SQL Server fills itself (identity, computed, rowversion)
function columns($conn, $table) {
    $stmt = run($conn,
        "SELECT c.name, c.is_identity, c.is_computed, t.name AS type_name
           FROM [inventory_db].sys.columns c
           JOIN [inventory_db].sys.types t ON t.user_type_id = c.user_type_id
          WHERE c.object_id = OBJECT_ID(?)
          ORDER BY c.column_id",
        [DB . ".[$table]"]);

    $cols = [];
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $cols[strtolower($r['name'])] = [
            'name' => $r['name'],
            'skip' => (bool)$r['is_identity'] || (bool)$r['is_computed'] || strtolower($r['type_name']) === 'timestamp',
        ];
    }
    return $cols;
}

// Which columns get copied source -> history (matched by name)
function mapping($conn, $t) {
    $srcCols = columns($conn, $t['source']);
    $dstCols = columns($conn, $t['history']);
    if (!$srcCols) fail("Table {$t['source']} was not found.", 500);
    if (!$dstCols) fail("Table {$t['history']} was not found.", 500);

    $copy = [];
    $skipped = [];
    foreach ($srcCols as $key => $c) {
        if (!isset($dstCols[$key])) {
            $skipped[] = $c['name'];                 // exists only in the source: would be lost
        } elseif (!$dstCols[$key]['skip']) {
            $copy[] = ['src' => $c['name'], 'dst' => $dstCols[$key]['name']];
        }
    }
    if (!$copy) fail("No matching columns between {$t['source']} and {$t['history']}.", 500);

    return ['copy' => $copy, 'skipped' => $skipped];
}

$method = $_SERVER['REQUEST_METHOD'];
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$me = (string)($_SESSION['user'] ?? '');

// ---------- PREVIEW ----------
if ($method === 'GET') {
    $res = [];
    foreach (TARGETS as $key => $t) {
        $m = mapping($conn_sen, $t);
        $res[$key] = [
            'label'        => $t['label'],
            'source'       => $t['source'],
            'history'      => $t['history'],
            'source_rows'  => countRows($conn_sen, $t['source']),
            'history_rows' => countRows($conn_sen, $t['history']),
            'columns'      => count($m['copy']),
            'skipped'      => $m['skipped'],
        ];
    }
    out(['targets' => $res]);
}

// ---------- RESET ----------
if ($method === 'POST') {
    if (($in['confirm'] ?? '') !== CONFIRM) fail('Type ' . CONFIRM . ' to confirm.');

    $target = (string)($in['target'] ?? '');
    if ($target === 'both')              $keys = array_keys(TARGETS);
    elseif (isset(TARGETS[$target]))     $keys = [$target];
    else                                 fail('Invalid target.');
    // Who is running this (resolved before the transaction so a slow DNS lookup never holds the table locks)
    $ip     = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $host   = $ip !== '' ? @gethostbyaddr($ip) : '';
    $pcName = ($host && $host !== $ip) ? $host : '';
    $when   = (new DateTime('now', new DateTimeZone('Asia/Manila')))->format('Y-m-d H:i:s');
    if (!sqlsrv_begin_transaction($conn_sen)) fail('Could not start the transaction.', 500);
    $TX = $conn_sen;

    $report = [];
    foreach ($keys as $k) {
        $t   = TARGETS[$k];
        $srcT = DB . ".[{$t['source']}]";
        $dstT = DB . ".[{$t['history']}]";
        $m   = mapping($conn_sen, $t);

        // Lock the source so no new scan can slip in between the copy and the delete
        $srcRows = countRows($conn_sen, $t['source'], true);

        if ($srcRows === 0) {
            $report[$k] = ['label' => $t['label'], 'status' => 'skipped'];
            continue;   // never wipe history when there is nothing to replace it with
        }

        $oldHistory = countRows($conn_sen, $t['history']);

        $dstCols = implode(', ', array_map(function ($c) { return '[' . $c['dst'] . ']'; }, $m['copy']));
        $srcCols = implode(', ', array_map(function ($c) { return '[' . $c['src'] . ']'; }, $m['copy']));

        run($conn_sen, "DELETE FROM $dstT");
        run($conn_sen, "INSERT INTO $dstT ($dstCols) SELECT $srcCols FROM $srcT");

        $copied = countRows($conn_sen, $t['history']);
        if ($copied !== $srcRows) {
            fail("{$t['label']}: copied $copied of $srcRows rows. Nothing was changed.", 500);
        }

        run($conn_sen, "DELETE FROM $srcT");
        if (countRows($conn_sen, $t['source']) !== 0) {
            fail("{$t['label']}: could not clear {$t['source']}. Nothing was changed.", 500);
        }

        $report[$k] = [
            'label'       => $t['label'],
            'status'      => 'done',
            'archived'    => $srcRows,
            'old_history' => $oldHistory,
        ];
               error_log("[data_deletion] $me ($ip) reset {$t['label']}: archived $srcRows rows, replaced $oldHistory old history rows");
    }
    // Log who ran the reset (only when something was actually archived)
    $didReset = false;
    foreach ($report as $r) {
        if ($r['status'] === 'done') $didReset = true;
    }
    if ($didReset) {
        run($conn_sen,
            "INSERT INTO [inventory_db].[dbo].[user_ip] ([ip_address], [pc_name], [date_time])
             VALUES (?, ?, CONVERT(datetime, ?, 120))",
            [$ip, $pcName, $when]);
    }
    if (!sqlsrv_commit($conn_sen)) fail('Commit failed. Nothing was changed.', 500);
    $TX = null;

    out(['ok' => true, 'results' => $report]);
}

fail('Method not allowed.', 405);
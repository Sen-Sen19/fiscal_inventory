<?php
header('Content-Type: application/json');

$navBase      = '../../';
$allowedRoles = ['Admin', 'Super Admin'];
require __DIR__ . '/../../reusable/auth.php';
if (!isset($conn_sen)) {
    require __DIR__ . '/../connection/conn.php';
}

const TYPES    = ['Initial', 'Final'];
const SECTIONS = ['Section 1', 'Section 2', 'Section 3', 'Section 4',
                  'Section 5', 'Section 6', 'Section 7', 'Section 8'];
const TABLE    = '[inventory_db].[dbo].[line]';
const MATCH_TYPE = true;   // also match history / initial_final rows by type (Initial / Final)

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

function exists($conn, $type, $section, $location) {
    $s = run($conn,
        "SELECT 1 FROM " . TABLE . " WHERE [type] = ? AND [section] = ? AND [location] = ?",
        [$type, $section, $location]);
    return (bool)sqlsrv_fetch($s);
}
// LEFT JOIN that counts rows of $table per section + location (+ type)
function countJoin($table, $alias, $byType) {
    $tSel = $byType ? ", LTRIM(RTRIM([type])) AS typ" : "";
    $tGrp = $byType ? ", LTRIM(RTRIM([type]))" : "";
    $tOn  = $byType ? " AND $alias.typ = LTRIM(RTRIM(l.[type]))" : "";
    return "LEFT JOIN (
                SELECT LTRIM(RTRIM([section])) AS sec, LTRIM(RTRIM([location])) AS loc{$tSel}, COUNT(*) AS n
                  FROM $table
                 GROUP BY LTRIM(RTRIM([section])), LTRIM(RTRIM([location])){$tGrp}
            ) $alias ON $alias.sec = LTRIM(RTRIM(l.[section])) AND $alias.loc = LTRIM(RTRIM(l.[location])){$tOn}";
}

// Read + validate a {type, section, location} triple
function readKey($src) {
    $type     = trim((string)($src['type'] ?? ''));
    $section  = trim((string)($src['section'] ?? ''));
    $location = trim((string)($src['location'] ?? ''));

    if (!in_array($type, TYPES, true))       fail('Invalid type.');
    if (!in_array($section, SECTIONS, true)) fail('Invalid section.');
    if ($location === '')                    fail('Location is required.');
    if (mb_strlen($location) > 100)          fail('Location is too long (max 100).');
    return [$type, $section, $location];
}

$method = $_SERVER['REQUEST_METHOD'];
$in = json_decode(file_get_contents('php://input'), true) ?: [];
// ---------- LIST (all lines + record counts) ----------
if ($method === 'GET') {
    $stmt = run($conn_sen,
        "SELECT l.[type], l.[section], l.[location],
                ISNULL(i.n,  0) AS initial_final,
                ISNULL(h.n,  0) AS history,
                ISNULL(s.n,  0) AS shikakari,
                ISNULL(sh.n, 0) AS shikakari_history
           FROM " . TABLE . " l "
        . countJoin('[inventory_db].[dbo].[initial_final]',    'i',  MATCH_TYPE) . " "
        . countJoin('[inventory_db].[dbo].[history]',          'h',  MATCH_TYPE) . " "
        . countJoin('[inventory_db].[dbo].[shikakari_tbl]',    's',  false) . " "
        . countJoin('[inventory_db].[dbo].[shikakari_history]', 'sh', false) . "
          ORDER BY l.[section], CASE l.[type] WHEN 'Initial' THEN 0 ELSE 1 END, l.[location]");

    $rows = [];
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        foreach (['type', 'section', 'location'] as $k) {
            $r[$k] = trim((string)($r[$k] ?? ''));
        }
        $r['initial_final']      = (int)$r['initial_final'];
        $r['history']            = (int)$r['history'];
        $r['shikakari']          = (int)$r['shikakari'];
        $r['shikakari_history']  = (int)$r['shikakari_history'];
        $rows[] = $r;
    }

    out(['rows' => $rows, 'total' => count($rows)]);
}

// ---------- CREATE ----------
if ($method === 'POST') {
    [$type, $section, $location] = readKey($in);

    if (exists($conn_sen, $type, $section, $location)) {
        fail('This line already exists.', 409);
    }

    run($conn_sen,
        "INSERT INTO " . TABLE . " ([type], [section], [location]) VALUES (?, ?, ?)",
        [$type, $section, $location]);

    out(['ok' => true], 201);
}

// ---------- UPDATE ----------
if ($method === 'PUT') {
    [$type, $section, $location] = readKey($in);
    [$oType, $oSection, $oLocation] = readKey($in['orig'] ?? []);

    if (!exists($conn_sen, $oType, $oSection, $oLocation)) fail('Line not found.', 404);

    $changed = ($type !== $oType || $section !== $oSection || $location !== $oLocation);
    if ($changed && exists($conn_sen, $type, $section, $location)) {
        fail('This line already exists.', 409);
    }

    run($conn_sen,
        "UPDATE " . TABLE . "
            SET [type] = ?, [section] = ?, [location] = ?
          WHERE [type] = ? AND [section] = ? AND [location] = ?",
        [$type, $section, $location, $oType, $oSection, $oLocation]);

    out(['ok' => true]);
}

// ---------- DELETE ----------
if ($method === 'DELETE') {
    [$type, $section, $location] = readKey($in);

    if (!exists($conn_sen, $type, $section, $location)) fail('Line not found.', 404);

    
    run($conn_sen,
        "DELETE FROM " . TABLE . " WHERE [type] = ? AND [section] = ? AND [location] = ?",
        [$type, $section, $location]);

    out(['ok' => true]);
}

fail('Method not allowed.', 405);
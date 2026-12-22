<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';

const DB = '[inventory_db].[dbo]';

// The two tables compared. Change HISTORY_TABLE here if Shikakari
// should be measured against a different table.
const CURRENT_TABLE = 'shikakari_tbl';
const HISTORY_TABLE = 'shikakari_history';

function fail(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

// Rows in $table, optionally narrowed to a type, section and location
function countFor($conn, string $table, string $type, string $section, string $location): int
{
    $where  = [];
    $params = [];

    if ($type !== '') {
        $where[]  = '[type] = ?';
        $params[] = $type;
    }
    if ($section !== '') {
        $where[]  = '[section] = ?';
        $params[] = $section;
    }
    if ($location !== '') {
        $where[]  = '[location] = ?';
        $params[] = $location;
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = sqlsrv_query($conn,
        "SELECT COUNT(*) AS n FROM " . DB . ".[$table] $whereSql",
        $params
    );

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        fail(500, 'Progress failed');
    }

    $r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    return (int) ($r['n'] ?? 0);
}

// type is optional here: empty = Initial and Final together
$type     = trim((string) ($_GET['type'] ?? ''));
$section  = trim((string) ($_GET['section'] ?? ''));
$location = trim((string) ($_GET['location'] ?? ''));

if ($type !== '' && !in_array($type, ['Initial', 'Final'], true)) {
    fail(400, 'Invalid request');
}

$current = countFor($conn_sen, CURRENT_TABLE, $type, $section, $location);
$history = countFor($conn_sen, HISTORY_TABLE, $type, $section, $location);

echo json_encode([
    'current' => $current,
    'history' => $history,
    'percent' => $history > 0 ? (int) round($current / $history * 100) : null,
]);
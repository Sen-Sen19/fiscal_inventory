<?php
header('Content-Type: application/json');

require __DIR__ . '/../connection/conn.php';

const DB = '[inventory_db].[dbo]';

function fail(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['error' => $message]);
    exit;
}

// Rows in $table for the type, optionally narrowed to a section and location
function countFor($conn, string $table, string $type, string $section, string $location): int
{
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

    $stmt = sqlsrv_query($conn,
        "SELECT COUNT(*) AS n FROM " . DB . ".[$table] WHERE " . implode(' AND ', $where),
        $params
    );

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        fail(500, 'Progress failed');
    }

    $r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    return (int) ($r['n'] ?? 0);
}

$type     = $_GET['type'] ?? '';
$section  = trim((string) ($_GET['section'] ?? ''));
$location = trim((string) ($_GET['location'] ?? ''));

if (!in_array($type, ['Initial', 'Final'], true)) {
    fail(400, 'Invalid request');
}

$current = countFor($conn_sen, 'initial_final', $type, $section, $location);
$history = countFor($conn_sen, 'history',       $type, $section, $location);

echo json_encode([
    'current' => $current,
    'history' => $history,
    'percent' => $history > 0 ? (int) round($current / $history * 100) : null,
]);
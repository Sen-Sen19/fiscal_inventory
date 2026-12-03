<?php
header('Content-Type: application/json');

// Oracle (FPCSDB) connection from the old system. Copy conn4.php into the
// new connection/ folder; it defines $ccis.
require __DIR__ . '/../connection/fsib_conn.php';

$sijino = trim($_GET['sijino'] ?? '');
$serno  = trim($_GET['serno'] ?? '');

if ($sijino === '' || $serno === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Missing sijino or serno']);
    exit;
}

// The table name comes from the scanned code, and a table name can't be a bound
// parameter, so only letters/digits are allowed before it goes into the query.
$tableSuffix = substr($sijino, 1, 4);
if (!preg_match('/^[A-Za-z0-9]{4}$/', $tableSuffix)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid code.']);
    exit;
}
$table = "FPCSDB.T_BASE_" . $tableSuffix;

try {
    $sql = "SELECT *
            FROM $table
            WHERE TRIM(SIJINO) = :sijino
              AND TRIM(SERNO)  = :serno";

    $stmt = $ccis->prepare($sql);
    $stmt->execute([
        ':sijino' => $sijino,
        ':serno'  => $serno
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        http_response_code(404);
        echo json_encode(['error' => 'No data found. The record may already be archived or removed.']);
        exit;
    }

    // "BASE/STRIPE", or just one of them when the other is empty
    $wColor = implode('/', array_filter([
        trim($row['WBCOLOR'] ?? ''),
        trim($row['WSCOLOR'] ?? '')
    ], fn($c) => $c !== ''));

    echo json_encode([
        'productNo' => $row['HNSSTOCKNUM'],
        'lotNo'     => $row['LOTNO'],
        'wType'     => $row['WKINDNAME'],
        'wSize'     => $row['WSIZENAME'],
        'wColor'    => $wColor,
        'length'    => $row['WLEN'],
        'wip'       => $row['WIPNO'],
        'quantity'  => $row['DIVA_COUNT'],
        'lTerminal' => $row['RTRMLNAME'] ?? '',   // kept as in the old file (L/R as stored)
        'rTerminal' => $row['LTRMLNAME'] ?? '',
        'serno'     => $row['SERNO'] ?? ''
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());               // log it, don't send DB details to the browser
    http_response_code(500);
    echo json_encode(['error' => 'Lookup failed.']);
}
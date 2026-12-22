<?php
header('Content-Type: application/json');

$navBase      = '../../';
$allowedRoles = ['Super Admin'];
require __DIR__ . '/../../reusable/auth.php';
if (!isset($conn_sen)) {
    require __DIR__ . '/../connection/conn.php';
}

const MANAGED_ROLES = ['Admin', 'Super Admin'];
const PAGE_SIZE     = 100;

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

function findEmployee($conn, $emp) {
    $stmt = run($conn,
        "SELECT TOP 1 [full_name], [dept], [section], [position]
           FROM [emp_mgt_db].[dbo].[m_employees]
          WHERE [emp_no] = ?", [$emp]);
    $r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    if (!$r) return null;
    return [
        'full_name' => trim((string)$r['full_name']),
        'dept'      => trim((string)$r['dept']),
        'section'   => trim((string)$r['section']),
        'position'  => trim((string)$r['position']),
    ];
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
    fail('Invalid request.', 415);
}

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$me = (string)($_SESSION['user'] ?? '');   // signed-in emp_no

// ---------- EMPLOYEE LOOKUP ----------
if ($method === 'GET' && isset($_GET['lookup'])) {
    out(['employee' => findEmployee($conn_sen, trim($_GET['lookup']))]);
}

// ---------- LIST (paged) ----------
if ($method === 'GET') {
    $q      = trim($_GET['q'] ?? '');
    $like   = '%' . $q . '%';
    $offset = max(0, (int)($_GET['offset'] ?? 0));

    $from = "FROM [inventory_db].[dbo].[account] a
             OUTER APPLY (
                  SELECT TOP 1 full_name, dept, section, position
                    FROM [emp_mgt_db].[dbo].[m_employees]
                   WHERE emp_no = a.emp_no
             ) e
             WHERE a.role IN ('Admin', 'Super Admin')
               AND (? = '' OR a.emp_no LIKE ? OR e.full_name LIKE ?)";

    $cnt = run($conn_sen, "SELECT COUNT(*) AS n $from", [$q, $like, $like]);
    $total = (int)(sqlsrv_fetch_array($cnt, SQLSRV_FETCH_ASSOC)['n'] ?? 0);

    $stmt = run($conn_sen,
        "SELECT a.id, a.emp_no, a.role, a.ip_address, a.last_active,
                e.full_name, e.dept, e.section, e.position
         $from
         ORDER BY a.id DESC
         OFFSET ? ROWS FETCH NEXT " . PAGE_SIZE . " ROWS ONLY",
        [$q, $like, $like, $offset]);

    $rows = [];
    while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        if ($r['last_active'] instanceof DateTimeInterface) {
            $r['last_active'] = $r['last_active']->format('Y-m-d H:i');
        }
        foreach (['full_name', 'dept', 'section', 'position'] as $k) {
            $r[$k] = trim((string)($r[$k] ?? ''));
        }
        $rows[] = $r;
    }

    out([
        'rows'     => $rows,
        'total'    => $total,
        'has_more' => ($offset + count($rows)) < $total,
    ]);
}

// ---------- validate for POST / PUT ----------
if ($method === 'POST' || $method === 'PUT') {
    $emp  = trim($in['emp_no'] ?? '');
    $role = $in['role'] ?? '';
    $pass = (string)($in['password'] ?? '');

    if ($emp === '')                           fail('Employee no. is required.');
    if (!in_array($role, MANAGED_ROLES, true)) fail('Invalid role.');
}

// ---------- CREATE ----------
if ($method === 'POST') {
    if (!findEmployee($conn_sen, $emp)) fail('Employee no. not found in employee records.');
    if (strlen($pass) < 6)              fail('Password must be at least 6 characters.');

    $dup = run($conn_sen,
        "SELECT 1 FROM [inventory_db].[dbo].[account] WHERE emp_no = ?", [$emp]);
    if (sqlsrv_fetch($dup)) fail('This employee already has an account.', 409);

    run($conn_sen,
        "INSERT INTO [inventory_db].[dbo].[account] (emp_no, username, [password], role)
         VALUES (?, ?, ?, ?)",
[$emp, $emp, $pass, $role]);

    out(['ok' => true], 201);
}

// ---------- UPDATE (only role and password) ----------
if ($method === 'PUT') {
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) fail('Missing account id.');

    $cur = run($conn_sen,
        "SELECT emp_no FROM [inventory_db].[dbo].[account]
          WHERE id = ? AND role IN ('Admin', 'Super Admin')", [$id]);
    $curRow = sqlsrv_fetch_array($cur, SQLSRV_FETCH_ASSOC);
    if (!$curRow) fail('Account not found.', 404);

    if ((string)$curRow['emp_no'] === $me && $role !== 'Super Admin') {
        fail('You cannot remove your own Super Admin role.', 403);
    }

    if ($pass !== '') {
        if (strlen($pass) < 6) fail('Password must be at least 6 characters.');
        run($conn_sen,
            "UPDATE [inventory_db].[dbo].[account]
                SET role = ?, [password] = ?
              WHERE id = ? AND role IN ('Admin', 'Super Admin')",
[$role, $pass, $id]);
    } else {
        run($conn_sen,
            "UPDATE [inventory_db].[dbo].[account]
                SET role = ?
              WHERE id = ? AND role IN ('Admin', 'Super Admin')",
            [$role, $id]);
    }
    out(['ok' => true]);
}

// ---------- DELETE ----------
if ($method === 'DELETE') {
    $id = (int)($in['id'] ?? 0);
    if ($id <= 0) fail('Missing account id.');

    $cur = run($conn_sen,
        "SELECT emp_no FROM [inventory_db].[dbo].[account]
          WHERE id = ? AND role IN ('Admin', 'Super Admin')", [$id]);
    $curRow = sqlsrv_fetch_array($cur, SQLSRV_FETCH_ASSOC);
    if (!$curRow) fail('Account not found.', 404);

    if ((string)$curRow['emp_no'] === $me) fail('You cannot delete your own account.', 403);

    run($conn_sen,
        "DELETE FROM [inventory_db].[dbo].[account]
          WHERE id = ? AND role IN ('Admin', 'Super Admin')", [$id]);
    out(['ok' => true]);
}

fail('Method not allowed.', 405);
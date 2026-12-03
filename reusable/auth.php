<?php
// ---------------------------------------------------------------
// Login guard. Include at the VERY TOP of a protected page, before any HTML,
// after setting:
//   $navBase      = '../../../';              // path from the page back to the site root
//   $allowedRoles = ['Admin', 'Super Admin']; // who may open this page
//
// Also loads the signed-in employee's name, department, section and position
// from m_employees (matched on emp_no) once per login and keeps it in the session.
// ---------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$navBase = $navBase ?? '../';

if (empty($_SESSION['user'])) {
    header('Location: ' . $navBase . 'login.php');
    exit;
}

if (!empty($allowedRoles) && !in_array($_SESSION['role'] ?? '', $allowedRoles, true)) {
    http_response_code(403);
    exit('Access denied.');
}

// ---- employee profile (cached in the session) ----
if (!isset($_SESSION['profile'])) {
    require __DIR__ . '/../api/connection/conn.php';   // defines $conn_sen

    $stmt = sqlsrv_query(
        $conn_sen,
        "SELECT TOP 1 [full_name], [section], [dept], [position]
         FROM [emp_mgt_db].[dbo].[m_employees]
         WHERE [emp_no] = ?",
        [$_SESSION['user']]
    );

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));   // don't cache a failed lookup
    } else {
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC) ?: [];
        $_SESSION['profile'] = [
            'full_name' => trim((string)($row['full_name'] ?? '')),
            'section'   => trim((string)($row['section']   ?? '')),
            'dept'      => trim((string)($row['dept']      ?? '')),
            'position'  => trim((string)($row['position']  ?? '')),
        ];
    }
}
<?php
// ---------------------------------------------------------------
// Login
// Edit the values below to match your users table.
// ---------------------------------------------------------------
$appTitle    = 'Inventory System';
$companyName = 'Furukawa Automotive Systems Lima Philippines, Inc.';
$systemLogo  = 'dist/img/acc_inventory.png';
$companyLogo = 'dist/img/FAS.png';
$homeUrl     = 'index.php';

// Where each role lands after login
$roleHome = [
    'Super Admin' => 'pages/administrator/super_admin/',
    'Admin'       => 'pages/administrator/admin/',
];

// Users table (passwords are compared as plain text)
$usersTable  = '[inventory_db].[dbo].[account]';
$colEmpId    = '[emp_no]';   // matches m_employees.emp_no
$colPassword = '[password]';
$colRole     = '[role]';       // Admin or Super Admin

// Lock the form for a short time after too many wrong tries
const MAX_TRIES = 5;
const LOCK_SECS = 60;

session_start();

// Already logged in: go straight to the role's page
if (!empty($_SESSION['user']) && isset($roleHome[$_SESSION['role'] ?? ''])) {
    header('Location: ' . $roleHome[$_SESSION['role']]);
    exit;
}

// CSRF token
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$error    = '';
$empId    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $empId    = trim($_POST['emp_id'] ?? '');
    $password = $_POST['password'] ?? '';

    $lockedUntil = $_SESSION['lock_until'] ?? 0;

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Your session expired. Please try again.';
    } elseif ($lockedUntil > time()) {
        $error = 'Too many attempts. Try again in ' . ($lockedUntil - time()) . ' seconds.';
    } elseif ($empId === '' || $password === '') {
        $error = 'Enter your Employee ID and password.';
    } else {
        require __DIR__ . '/api/connection/conn.php';   // defines $conn_sen

        $stmt = sqlsrv_query(
            $conn_sen,
            "SELECT TOP 1 $colEmpId AS emp_id, $colPassword AS password, $colRole AS role
             FROM $usersTable
             WHERE $colEmpId = ?",
            [$empId]
        );

        $row = $stmt ? sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC) : null;

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            $error = 'Could not sign in right now. Please try again.';
        } elseif ($row && hash_equals(trim((string)$row['password']), $password)) {
            $role = trim((string)$row['role']);     // 'Admin' or 'Super Admin'

            if (!isset($roleHome[$role])) {
                $error = 'Your account has no access. Contact the administrator.';
            } else {
                session_regenerate_id(true);        // new session id after login
                unset($_SESSION['tries'], $_SESSION['lock_until']);
                $_SESSION['user'] = $row['emp_id'];
                $_SESSION['role'] = $role;
                header('Location: ' . $roleHome[$role]);
                exit;
            }
        } else {
            // same message for "no such employee" and "wrong password"
            $_SESSION['tries'] = ($_SESSION['tries'] ?? 0) + 1;
            if ($_SESSION['tries'] >= MAX_TRIES) {
                $_SESSION['lock_until'] = time() + LOCK_SECS;
                $_SESSION['tries'] = 0;
            }
            $error = 'Incorrect Employee ID or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | <?= htmlspecialchars($companyName) ?></title>
<link rel="icon" href="<?= htmlspecialchars($systemLogo) ?>">
<link rel="stylesheet" href="reusable/css/main.css">
<style>
  /* ---------- Header ---------- */
  header { background: var(--surface); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 10; }
  .topbar {
    min-height: 84px;
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px; flex-wrap: wrap;
    padding-top: 10px; padding-bottom: 10px;
  }
  .company img { height: 60px; width: auto; display: block; }

  /* ---------- Page ---------- */
  main {
    flex: 1;
    display: grid; place-items: center;
    padding: 40px 16px 56px;
    background: var(--surface-alt);
  }

  .login-card {
    width: 100%; max-width: 400px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-top: 4px solid var(--primary);
    border-radius: var(--radius-lg);
    box-shadow: 0 2px 6px rgba(23,32,51,.06), 0 8px 20px rgba(23,32,51,.06);
    overflow: hidden;
  }

  .login-head {
    display: flex; flex-direction: column; align-items: center; text-align: center;
    padding: 28px 28px 20px;
    background: linear-gradient(120deg, var(--navy) 0%, var(--navy-2) 100%);
    color: #fff;
  }
  .login-logo {
    width: 84px; height: 84px;
    display: grid; place-items: center;
    padding: 12px; margin-bottom: 14px;
    background: #fff; border-radius: 14px;
  }
  .login-logo img { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }
  .login-eyebrow { font-size: .7rem; font-weight: 500; letter-spacing: .14em; text-transform: uppercase; color: rgba(255,255,255,.65); margin-bottom: 4px; }
  .login-head h1 { font-size: 1.25rem; font-weight: 500; letter-spacing: 2px; text-transform: uppercase; line-height: 1.2; }

  .login-body { padding: 24px 28px 28px; display: flex; flex-direction: column; gap: 16px; }
  .login-title { font-size: 18px; font-weight: 600; letter-spacing: -.01em; }
  .login-sub { margin-top: 2px; color: var(--muted); font-size: 13px; }

  .login-form { display: flex; flex-direction: column; gap: 14px; }
  .login-form .nexus-field label { font-size: 12px; }

  /* password box with a show/hide button inside */
  .pw-wrap { position: relative; }
  .pw-wrap .nexus-form-control { padding-right: 42px; }
  .pw-toggle {
    position: absolute; top: 50%; right: 4px; transform: translateY(-50%);
    width: 30px; height: 30px;
    display: grid; place-items: center;
    border: 0; border-radius: var(--radius-sm);
    background: transparent; color: var(--muted-light); cursor: pointer;
  }
  .pw-toggle:hover { color: var(--text); background: var(--surface-alt); }
  .pw-toggle:focus-visible { outline: none; box-shadow: var(--focus-ring); }
  .pw-toggle svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }

  .login-error {
    padding: 9px 12px;
    border: 1px solid rgba(207, 34, 46, .25);
    border-radius: var(--radius-md);
    background: rgba(207, 34, 46, .07);
    color: #cf222e; font-size: 13px;
  }

  .login-form .btn { width: 100%; height: 40px; }
  .login-form .btn.nexus-btn-primary { margin-top: 4px; }
  .login-form .btn:disabled { opacity: .7; cursor: not-allowed; }

  @media (max-width: 700px) {
    .company img { height: 40px; }
    .login-body { padding: 20px 20px 24px; }
  }
</style>
</head>
<body>

<header>
  <div class="container topbar">
    <div class="company">
      <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>">
    </div>
  </div>
</header>

<main>
  <div class="login-card">

    <div class="login-head">
      <div class="login-logo"><img src="<?= htmlspecialchars($systemLogo) ?>" alt=""></div>
      <div class="login-eyebrow"><?= htmlspecialchars($companyName) ?></div>
      <h1><?= htmlspecialchars($appTitle) ?></h1>
    </div>

    <div class="login-body">
      <div>
        <h2 class="login-title">Sign in</h2>
        <p class="login-sub">Enter your account to continue.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="login-error" role="alert"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form class="login-form" method="post" action="login.php" id="loginForm" autocomplete="on">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

        <div class="nexus-field">
          <label for="emp_id">Employee ID</label>
          <input type="text" id="emp_id" name="emp_id"
                 class="nexus-form-control" placeholder="Enter your Employee ID"
                 value="<?= htmlspecialchars($empId) ?>"
                 autocomplete="username" required autofocus>
        </div>

        <div class="nexus-field">
          <label for="password">Password</label>
          <div class="pw-wrap">
            <input type="password" id="password" name="password"
                   class="nexus-form-control" placeholder="Enter your password"
                   autocomplete="current-password" required>
            <button type="button" class="pw-toggle" id="pwToggle" aria-label="Show password">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
            </button>
          </div>
        </div>

        <button type="submit" class="btn nexus-btn-primary" id="btnLogin">
          <svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
          Login
        </button>

        <a class="btn nexus-btn-secondary" href="<?= htmlspecialchars($homeUrl) ?>">
          <svg viewBox="0 0 24 24"><path d="M19 12H5"/><path d="M11 6l-6 6 6 6"/></svg>
          Back to Home
        </a>
      </form>
    </div>

  </div>
</main>

<footer>
  <div class="container footer-inner">
    <span>&copy; <?= date('Y') ?> <?= htmlspecialchars($companyName) ?>. All rights reserved.</span>
    <span><?= htmlspecialchars($appTitle) ?> <span class="footer-dim" aria-hidden="true">|</span> <span class="footer-dim">Sen</span></span>
  </div>
</footer>

<script>
(function () {
  const pw     = document.getElementById('password');
  const toggle = document.getElementById('pwToggle');
  const form   = document.getElementById('loginForm');
  const btn    = document.getElementById('btnLogin');

  // show / hide password
  toggle.addEventListener('click', function () {
    const show = pw.type === 'password';
    pw.type = show ? 'text' : 'password';
    toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    pw.focus();
  });

  // stop double submits
  form.addEventListener('submit', function () {
    btn.disabled = true;
  });
})();
</script>

</body>
</html>
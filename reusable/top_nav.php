<?php
// ---------------------------------------------------------------
// Administrator top bar (logo, page title, signed-in employee, Logout)
// with an optional row of page tabs along the bottom.
// Set before including:
//   $pageTitle, $navBase, optional $backUrl,
//   optional $navTabs = [ ['label' => '...', 'url' => 'page.php'], ... ]
// The page must call session_start() before including this file.
// User info, Logout and tabs only show when logged in.
// Styles come from main.css (.topnav*, .btn).
// ---------------------------------------------------------------
$navBase   = $navBase ?? '../';
$pageTitle = $pageTitle ?? 'Administrator';

$p        = $_SESSION['profile'] ?? [];
$navName  = ($p['full_name'] ?? '') !== '' ? $p['full_name'] : ($_SESSION['user'] ?? '');
$navMeta  = implode(' · ', array_filter([$p['dept'] ?? '', $p['section'] ?? '', $p['position'] ?? '']));
$navCurrent = basename($_SERVER['SCRIPT_NAME'] ?? '');

// Logged in = has a user in session.
// To limit to Admin / Super Admin only, use the second line instead
// (match the exact role strings and session key your login saves).
$isLoggedIn = !empty($_SESSION['user']);
// $isLoggedIn = !empty($_SESSION['user']) && in_array($_SESSION['role'] ?? '', ['Admin', 'Super Admin'], true);
?>
<style>
  .topnav-right { display: flex; align-items: center; gap: 14px; }
  .topnav-user  { display: flex; flex-direction: column; align-items: flex-end; min-width: 0; line-height: 1.25; }
  .topnav-user .who  { font-size: .85rem; font-weight: 600; color: var(--text); white-space: nowrap; }
  .topnav-user .meta { font-size: 11px; color: var(--muted); white-space: nowrap; }

  /* page tabs along the bottom of the top bar */
  .topnav-tabs {
    display: flex; gap: 4px;
    padding: 0 35px;
    border-top: 1px solid var(--border-light);
    overflow-x: auto;
  }
  .topnav-tab {
    padding: 11px 16px 9px;
    border-bottom: 2px solid transparent;
    color: var(--muted);
    font-size: .85rem; font-weight: 500;
    text-decoration: none; white-space: nowrap;
    transition: color .15s, border-color .15s;
  }
  .topnav-tab:hover { color: var(--text); }
  .topnav-tab:focus-visible { outline: 2px solid var(--primary); outline-offset: -2px; }
  .topnav-tab.is-active { color: var(--primary); border-bottom-color: var(--primary); font-weight: 600; }

  @media (max-width: 700px) {
    .topnav-inner { grid-template-columns: 1fr; }
    .topnav-right { justify-content: space-between; }
    .topnav-title { text-align: left; }
    .topnav-user  { align-items: flex-start; }
    .topnav-user .meta { white-space: normal; }
    .topnav-tabs  { padding: 0 16px; }
  }
</style>
<header class="topnav">
  <div class="topnav-inner">

    <div class="topnav-left">
      <?php if (!empty($backUrl)): ?>
        <a class="topnav-back" href="<?= htmlspecialchars($backUrl) ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5"/><path d="M11 6l-6 6 6 6"/></svg>
          Back
        </a>
        <span class="topnav-divider"></span>
      <?php endif; ?>

      <a class="topnav-logo" href="<?= htmlspecialchars($navBase) ?>index.php">
        <img src="<?= htmlspecialchars($navBase) ?>dist/img/FAS.png" alt="Furukawa Automotive Systems Lima Philippines, Inc.">
      </a>
    </div>

    <div class="topnav-right">
      <div class="topnav-title"><?= htmlspecialchars($pageTitle) ?></div>

      <?php if ($isLoggedIn): ?>
        <span class="topnav-divider"></span>

        <div class="topnav-user">
          <span class="who"><?= htmlspecialchars($navName) ?></span>
          <?php if ($navMeta !== ''): ?>
            <span class="meta"><?= htmlspecialchars($navMeta) ?></span>
          <?php endif; ?>
        </div>

        <a class="btn nexus-btn-secondary" href="<?= htmlspecialchars($navBase) ?>logout.php">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
          Logout
        </a>
      <?php endif; ?>
    </div>

  </div>

  <?php if ($isLoggedIn && !empty($navTabs)): ?>
    <nav class="topnav-tabs" aria-label="Pages">
      <?php foreach ($navTabs as $tab): ?>
        <a class="topnav-tab<?= $navCurrent === basename($tab['url']) ? ' is-active' : '' ?>"
           href="<?= htmlspecialchars($tab['url']) ?>"
           <?= $navCurrent === basename($tab['url']) ? 'aria-current="page"' : '' ?>>
          <?= htmlspecialchars($tab['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
</header>
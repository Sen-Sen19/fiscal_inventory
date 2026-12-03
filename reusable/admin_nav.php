<?php
// ---------------------------------------------------------------
// Administrator top bar (logo, page title, signed-in employee, Logout)
// with an optional row of page tabs along the bottom.
// Set before including:
//   $pageTitle, $navBase, optional $backUrl,
//   optional $navTabs to override the tabs below
// Styles come from main.css (.topnav*, .btn).
// ---------------------------------------------------------------
$navBase   = $navBase ?? '../';
$pageTitle = $pageTitle ?? 'Administrator';

$p        = $_SESSION['profile'] ?? [];
$navName  = ($p['full_name'] ?? '') !== '' ? $p['full_name'] : ($_SESSION['user'] ?? '');
$navMeta  = implode(' · ', array_filter([$p['dept'] ?? '', $p['section'] ?? '', $p['position'] ?? '']));
$navRole  = $_SESSION['role'] ?? '';
$navPath  = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

// Tabs by role. URLs are from the site root; edit the lists here.
if (!isset($navTabs)) {
   if ($navRole === 'Super Admin') {
    $navTabs = [
        [
            'label' => 'Account Management',
            'url'   => 'pages/administrator/super_admin/index.php',
            'icon'  => '<path d="M16 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 8v6M23 11h-6"/>'
        ],
        [
            'label' => 'Line Registration',
            'url'   => 'pages/administrator/super_admin/line_registration.php',
            'icon'  => '<path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/>'
        ],
        [
            'label' => 'Data Deletion',
            'url'   => 'pages/administrator/super_admin/data_deletion.php',
            'icon'  => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/>'
        ],
    ];
} elseif ($navRole === 'Admin') {
    $navTabs = [
        [
            'label' => 'Dashboard',
            'url'   => 'pages/administrator/admin/index.php',
            'icon'  => '<path d="M3 10.5L12 3l9 7.5V21H3z"/><path d="M9 21v-7h6v7"/>'
        ],
        [
            'label' => 'Export',
            'url'   => 'pages/administrator/admin/export.php',
            'icon'  => '<path d="M12 3v12"/><path d="M7 10l5 5 5-5"/><path d="M5 21h14"/>'
        ],
        [
            'label' => 'Report',
            'url'   => 'pages/administrator/admin/report.php',
            'icon'  => '<path d="M4 3h16v18H4z"/><path d="M8 8h8M8 12h8M8 16h5"/>'
        ],
    ];
}else {
        $navTabs = [];
    }
}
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
      <span class="topnav-divider"></span>
      <div class="topnav-title"><?= htmlspecialchars($pageTitle) ?></div>
    </div>

    <div class="topnav-right">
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
    </div>

  </div>

  <?php if (!empty($navTabs)): ?>
    <nav class="topnav-tabs" aria-label="Pages">
      <?php foreach ($navTabs as $tab):
        $active = substr($navPath, -strlen('/' . $tab['url'])) === '/' . $tab['url']; ?>
        <a class="topnav-tab<?= $active ? ' is-active' : '' ?>"
           href="<?= htmlspecialchars($navBase . $tab['url']) ?>"
           <?= $active ? 'aria-current="page"' : '' ?>>
<svg viewBox="0 0 24 24" aria-hidden="true">
    <?= $tab['icon'] ?? '' ?>
</svg>
<?= htmlspecialchars($tab['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
</header>
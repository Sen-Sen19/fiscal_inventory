<?php
// ---------------------------------------------------------------
// Inventory Redirector
// Edit the 'url' values below to point to your actual pages.
// 'color' = the module's identifying color (hex), used as an accent.
// 'logo'  = PNG file name inside $imgDir. Leave '' to show a placeholder.
// ---------------------------------------------------------------
$appTitle    = 'Inventory System';
$companyName = 'Furukawa Automotive Systems Lima Philippines, Inc.';
$systemLogo  = 'dist/img/acc_inventory.png';
$companyLogo = 'dist/img/FAS.png';
$workInstructionUrl = 'Inventory-System_WI.pdf';
$dashboardUrl = 'dashboard.php';
$loginUrl    = 'login.php';

// Modules
$imgDir  = 'dist/img/';          // folder for module logos
$accPage = 'acc_inventory.php';  // page used by Initial, Final and Manual

// These 3 are pinned. They are always the first row.
// Modules
$pagesDir = 'pages/';

// These 3 are pinned. They are always the first row.
$pinned = [
    ['name' => 'Initial Inventory', 'url' => $pagesDir . 'initial.php', 'color' => '#2563eb', 'icon' => 'clipboard-list'],
    ['name' => 'Final Inventory',   'url' => $pagesDir . 'final.php',   'color' => '#16a34a', 'icon' => 'clipboard-check'],
    ['name' => 'Manual Input',      'url' => $pagesDir . 'manual.php',  'color' => '#dc2626', 'icon' => 'pencil'],
];

$others = [
    ['name' => 'Shikakari Inventory', 'url' => $pagesDir . 'shikakari.php', 'color' => '#e8710a', 'icon' => 'layers'],

];
$icons = [
    'clipboard-list'  => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 012 2v14a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h2"/><path d="M9 12h6M9 16h6"/>',
    'clipboard-check' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 012 2v14a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h2"/><path d="M9 14l2 2 4-4"/>',
    'pencil'          => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4z"/>',
    'layers'          => '<path d="M12 2l10 5-10 5L2 7z"/><path d="M2 12l10 5 10-5"/><path d="M2 17l10 5 10-5"/>',
    'package'         => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/>',
    'wrench'          => '<path d="M14.7 6.3a1 1 0 000 1.4l1.6 1.6a1 1 0 001.4 0l3.77-3.77a6 6 0 01-7.94 7.94l-6.91 6.91a2.12 2.12 0 01-3-3l6.91-6.91a6 6 0 017.94-7.94z"/>',
    'scissors'        => '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4L8.12 15.88M14.47 14.48L20 20M8.12 8.12L12 12"/>',
    'cylinder'        => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
];

$modules = array_merge($pinned, $others);

function rgb($hex) {
    $hex = ltrim($hex, '#');
    return hexdec(substr($hex, 0, 2)) . ',' . hexdec(substr($hex, 2, 2)) . ',' . hexdec(substr($hex, 4, 2));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($appTitle) ?> | <?= htmlspecialchars($companyName) ?></title>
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

  /* ---------- Hero ---------- */
.hero {
  position: relative;
  color: #fff;
  background: linear-gradient(120deg, var(--navy) 0%, var(--navy-2) 100%);
  overflow: hidden;
}
.hero::before {
  content: "";
  position: absolute; inset: 0;
  background: repeating-linear-gradient(135deg, rgba(255,255,255,.06) 0 1px, transparent 1px 14px);
  -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 25%, #000 75%, transparent 100%);
          mask-image: linear-gradient(90deg, transparent 0%, #000 25%, #000 75%, transparent 100%);
  pointer-events: none;
}
.hero-inner {
  position: relative;
  padding-top: 44px; padding-bottom: 48px;
  display: flex; flex-direction: column; align-items: center; text-align: center;
}
.logo-tile {
  width: 120px;
  height: 120px;
  display: grid;
  place-items: center;
  padding: 16px;
  box-sizing: border-box;
  background: #fff;
  border-radius: 16px;
  margin-bottom: 20px;
}

.logo-tile img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  display: block;
}
h1 { font-family: 'TitleFont', 'Poppins', 'Segoe UI', sans-serif; font-size: 2.4rem; font-weight: 500; letter-spacing: 2px; text-transform: uppercase; line-height: 1.1; }
  .eyebrow { font-size: .78rem; font-weight: 500; letter-spacing: .16em; text-transform: uppercase; color: rgba(255,255,255,.65); margin-bottom: 8px; }

  /* ---------- Modules ---------- */
  main { flex: 1; padding-top: 36px; padding-bottom: 56px; }
  .section-head { display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 18px; }
  .section-head h3 { font-size: 1.05rem; font-weight: 600; }
  .section-head span { color: var(--muted); font-size: .85rem; }

  /* 3 cards per row */
/* 4 CARDS PER ROW */
.grid {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 20px;
}

@media (max-width: 900px) {
    .grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
}

@media (max-width: 600px) {
    .grid {
        grid-template-columns: 1fr !important;
    }
}

  .card {
    --c: #2563eb;
    --rgb: 37,99,235;
    display: flex; flex-direction: column;
    background: var(--surface);
    border: 1px solid var(--border);
    border-top: 4px solid #4b5563;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(23,32,51,.06), 0 8px 20px rgba(23,32,51,.06);
    overflow: hidden;
    transition: border-color .15s, box-shadow .15s;
  }
  .card:hover { border-color: var(--border-strong); border-top-color: #4b5563; box-shadow: 0 4px 10px rgba(23,32,51,.08), 0 14px 30px rgba(23,32,51,.10); }
  .card-head {
    display: flex; align-items: center; gap: 14px;
    padding: 18px 24px 16px;
    background: #f8f9fb;
    border-bottom: 1px solid var(--border);
  }
 .card-logo {
  flex: 0 0 52px; width: 52px; height: 52px;
  display: grid; place-items: center;
  background: rgba(var(--rgb), .10);
  border: 1px solid rgba(var(--rgb), .20);
  border-radius: 12px;
  color: var(--c);
}
.card-logo svg {
  width: 26px; height: 26px;
  fill: none; stroke: currentColor;
  stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round;
}
  .card-logo img { width: 40px; height: 40px; object-fit: contain; display: block; }
  .card-logo .ph {
    width: 100%; height: 100%;
    display: grid; place-items: center;
    background: rgba(var(--rgb), .12); color: var(--c);
    font-size: 1.3rem; font-weight: 700;
  }
  .card-label { display: block; font-size: .68rem; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: var(--muted); margin-bottom: 4px; }
  .card h2 { font-size: 1.2rem; font-weight: 600; text-transform: uppercase; letter-spacing: .3px; }
.card-body { padding: 20px 24px 24px; display: flex; flex-direction: column; flex: 1; }
  .card p { color: var(--muted); font-size: .9rem; line-height: 1.55; margin-bottom: 22px; }
  .card .go {
    margin-top: auto;
    display: flex; align-items: center; justify-content: center; gap: 8px;
    padding: 11px 16px;
    border-radius: 6px;
    background: var(--c);
    color: #fff;
    font-size: .9rem; font-weight: 500;
    text-decoration: none;
    transition: filter .15s;
  }
  .card .go:hover { filter: brightness(.92); }
  .card .go:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
  .card .go svg { width: 16px; height: 16px; stroke: #fff; fill: none; stroke-width: 2.2; stroke-linecap: round; stroke-linejoin: round; }

.rule { height: 1px; background: var(--border-strong); margin-top: 72px; }


  @media (max-width: 700px) {
    .hero-inner { padding-top: 30px; padding-bottom: 30px; }
  .logo-tile {
    width: 100px;
    height: 100px;
    border-radius: 14px;
}


    h1 { font-size: 1.5rem; }
    .company img { height: 40px; }
  }
  .actions { display: flex; align-items: center; gap: 10px; }
 /* ==================== CUSTOM SCROLLBAR ==================== */

/* Chrome, Edge, Safari */
::-webkit-scrollbar {
    width: 9px;
    height: 9px;
}

::-webkit-scrollbar-track {
    background: #eef1f6;
}

::-webkit-scrollbar-thumb {
    background: #9caac0;
    border-radius: 20px;
    border: 2px solid #eef1f6;
}

::-webkit-scrollbar-thumb:hover {
    background: #2563eb;
}

/* Firefox */
* {
    scrollbar-width: thin;
    scrollbar-color: #9caac0 #eef1f6;
}
</style>
</head>
<body>

<header>
  <div class="container topbar">
    <div class="company">
      <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>">
    </div>

  <div class="actions">
<a class="btn btn-work" href="<?= htmlspecialchars($workInstructionUrl) ?>" target="_blank" rel="noopener">
    <svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/></svg>
    Work Instruction
  </a>
  <a class="btn btn-work" href="<?= htmlspecialchars($dashboardUrl) ?>">
    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
    Dashboard
  </a>
  <a class="btn btn-primary" href="<?= htmlspecialchars($loginUrl) ?>">
    <svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
    Login
  </a>
</div>
  </div>
</header>

<section class="hero">
  <div class="container hero-inner">
    <div class="logo-tile"><img src="<?= htmlspecialchars($systemLogo) ?>" alt=""></div>
    <div class="eyebrow"><?= htmlspecialchars($companyName) ?></div>
    <h1><?= htmlspecialchars($appTitle) ?></h1>
  </div>
</section>

<main>
  <div class="container">
    <div class="section-head">
      <h3>Modules</h3>
      <span><?= count($modules) ?> available</span>
    </div>
    <div class="grid">
      <?php foreach ($modules as $i => $m): ?>
        <div class="card" style="--c: <?= htmlspecialchars($m['color']) ?>; --rgb: <?= rgb($m['color']) ?>;">
          <div class="card-head">
        <div class="card-logo">
  <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$m['icon'] ?? ''] ?? $icons['package'] ?></svg>
</div>
            <div>
              <span class="card-label">Module <?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></span>
              <h2><?= htmlspecialchars($m['name']) ?></h2>
            </div>
          </div>
          <div class="card-body">
            <?php if (!empty($m['desc'])): ?>
              <p><?= htmlspecialchars($m['desc']) ?></p>
            <?php endif; ?>
            <a class="go" href="<?= htmlspecialchars($m['url']) ?>">
              Proceed
              <svg viewBox="0 0 24 24"><path d="M5 12h14"/><path d="M13 6l6 6-6 6"/></svg>
            </a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="rule"></div>
  </div>
</main>

<footer>
  <div class="container footer-inner">
    <span>&copy; <?= date('Y') ?> <?= htmlspecialchars($companyName) ?>. All rights reserved.</span>
    <span><?= htmlspecialchars($appTitle) ?> <span class="footer-dim" aria-hidden="true">|</span> <span class="footer-dim">Sen</span></span>
  </div>
</footer>

</body>
</html>
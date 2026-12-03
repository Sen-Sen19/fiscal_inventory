<?php
// ---------------------------------------------------------------
// Reusable footer
//
// Set these BEFORE including the file (all optional):
//   $footerCompany = 'Furukawa Automotive Systems Lima Philippines, Inc.';
//   $footerSystem  = 'Inventory System';   // right-side label
//
// Usage in a page (place after </main>):
//   include __DIR__ . '/../reusable/footer.php';   // from pages/
//   include __DIR__ . '/reusable/footer.php';      // from the root
//
// Styles live in reusable/css/main.css (footer, .footer-inner),
// and top_nav.php already loads that file, so nothing else is needed.
// ---------------------------------------------------------------
$footerCompany = $footerCompany ?? 'Furukawa Automotive Systems Lima Philippines, Inc.';
$footerSystem  = $footerSystem  ?? 'Inventory System';

?>
<footer>
  <div class="container footer-inner">
    <span>&copy; <?= date('Y') ?> <?= htmlspecialchars($footerCompany) ?>. All rights reserved.</span>
<span><?= htmlspecialchars($footerSystem) ?> <span class="footer-dim" aria-hidden="true">|</span> <span class="footer-dim">Sen</span></span>
  </div>
</footer>
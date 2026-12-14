<?php
$navBase      = '../../../';
$allowedRoles = ['Super Admin'];
require __DIR__ . '/../../../reusable/auth.php';

$pageTitle = 'Data Deletion';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Deletion | Furukawa Automotive Systems Lima Philippines, Inc.</title>
<link rel="icon" href="../../../dist/img/acc_inventory.png">
<link rel="stylesheet" href="../../../reusable/css/main.css">
<style>
  main { padding: 28px 40px 56px; }

  .dd-banner {
    margin-bottom: 16px;
    padding: 12px 16px;
    border: 1px solid rgba(207, 34, 46, .3);
    border-left: 4px solid #cf222e;
    border-radius: var(--radius-md);
    background: rgba(207, 34, 46, .06);
    font-size: 13px;
    line-height: 20px;
  }
  .dd-banner strong { color: #cf222e; }

  .dd-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(360px, 1fr));
    gap: 16px;
  }

  .dd-card {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 18px 20px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
  }
  .dd-card h2 { font-size: 16px; font-weight: 600; color: var(--navy); }

  .dd-flow {
    display: grid;
    grid-template-columns: 1fr auto 1fr;
    align-items: center;
    gap: 10px;
  }
  .dd-table {
    padding: 10px 12px;
    background: var(--surface-alt);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-md);
    min-width: 0;
  }
  .dd-table small {
    display: block;
    font-size: 11px;
    color: var(--muted);
    word-break: break-all;
  }
  .dd-table strong { display: block; font-size: 22px; font-weight: 600; line-height: 30px; }
  .dd-table span { font-size: 11px; color: var(--muted-light); }
  .dd-arrow { color: var(--muted-light); font-size: 18px; }

  .dd-steps { margin: 0; padding-left: 20px; font-size: 13px; line-height: 22px; color: var(--text); }
  .dd-steps b { font-weight: 600; }

  .dd-warn {
    padding: 8px 12px;
    border-radius: var(--radius-md);
    background: rgba(212, 167, 44, .14);
    color: #7d4e00;
    font-size: 12px;
    line-height: 18px;
  }

  .dd-foot { margin-top: auto; display: flex; justify-content: flex-end; }

  .btn.nexus-btn-secondary.dd-danger { background: #cf222e; border-color: #cf222e; color: #fff; }
  .btn.nexus-btn-secondary.dd-danger:hover { background: #a40e26; border-color: #a40e26; }
  .btn.nexus-btn-secondary.dd-danger:disabled { opacity: .45; cursor: not-allowed; background: #cf222e; border-color: #cf222e; }

  /* ==================== MODAL ==================== */
  .dd-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 12px;
    background: rgba(15, 42, 77, .5);
  }
  .dd-overlay.active { display: flex; animation: ddFade .18s ease-out; }

  .dd-modal {
    display: flex;
    flex-direction: column;
    width: 100%;
    max-width: 480px;
    max-height: 92vh;
    overflow: hidden;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: 0 24px 64px rgba(15, 42, 77, .25);
  }
  .dd-modal-head { padding: 14px 24px; border-bottom: 1px solid var(--border); }
  .dd-modal-head .page-title { margin: 0; color: #cf222e; }
  .dd-modal-body { display: flex; flex-direction: column; gap: 14px; padding: 20px 24px; overflow-y: auto; }
  .dd-modal-body ul { margin: 0; padding-left: 20px; font-size: 13px; line-height: 22px; }
  .dd-modal-body .nexus-field { flex: none; }
  .dd-modal-foot {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 12px 24px;
    background: var(--surface-alt);
    border-top: 1px solid var(--border);
  }
  .dd-err { margin: 0; font-size: 12px; color: #cf222e; }
  .dd-err:empty { display: none; }

  @keyframes ddFade { from { opacity: 0; } to { opacity: 1; } }
  @keyframes ddBounce {
    0%   { transform: scale(1); }
    25%  { transform: scale(.98); }
    50%  { transform: scale(1.015); }
    75%  { transform: scale(.995); }
    100% { transform: scale(1); }
  }
  .dd-modal.bounce { animation: ddBounce .35s ease; }
  @media (prefers-reduced-motion: reduce) {
    .dd-overlay.active, .dd-modal.bounce { animation: none; }
  }

  @media (max-width: 700px) {
    main { padding: 20px 16px 40px; }
    .dd-grid { grid-template-columns: 1fr; }
    .dd-flow { grid-template-columns: 1fr; }
    .dd-arrow { text-align: center; transform: rotate(90deg); }
    .dd-modal-head, .dd-modal-body, .dd-modal-foot { padding-left: 16px; padding-right: 16px; }
  }
</style>
</head>
<body>

<?php include __DIR__ . '/../../../reusable/admin_nav.php'; ?>

<main>
  <div class="page-head">
    <h1 class="page-title">Data Deletion</h1>
    <p class="page-subtitle">Archive the current records into a fresh history, then clear them. Run this when you start a new count.</p>
  </div>

  <div class="dd-banner">
    <strong>This cannot be undone.</strong>
    The old history is deleted and replaced by the current records, and the current records are then cleared. Take a database backup first if you may need the old history.
  </div>

  <form class="nexus-toolbar" onsubmit="return false">
    <button type="button" class="btn nexus-btn-secondary" id="btnRefresh">
      <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
      Refresh
    </button>
    <button type="button" class="btn nexus-btn-secondary dd-danger" id="btnBoth" disabled>Reset both</button>
  </form>

  <p class="insp-msg" id="ddMsg" role="status" aria-live="polite"></p>

  <div class="dd-grid" id="ddGrid">
    <div class="nexus-state">Loading...</div>
  </div>
</main>

<!-- ==================== CONFIRM MODAL ==================== -->
<div class="dd-overlay" id="ddOverlay">
  <div class="dd-modal" role="dialog" aria-modal="true" aria-labelledby="ddTitle">
    <div class="dd-modal-head"><h2 class="page-title" id="ddTitle">Confirm reset</h2></div>
    <div class="dd-modal-body">
      <ul id="ddSummary"></ul>
      <div class="nexus-field">
        <label for="ddConfirm">Type <b>RESET</b> to continue</label>
        <input type="text" id="ddConfirm" class="nexus-form-control" autocomplete="off" spellcheck="false">
      </div>
      <p class="dd-err" id="ddErr" role="alert"></p>
    </div>
    <div class="dd-modal-foot">
      <button type="button" class="btn nexus-btn-secondary" id="ddCancel">Cancel</button>
      <button type="button" class="btn nexus-btn-secondary dd-danger" id="ddGo" disabled>Archive &amp; clear</button>
    </div>
  </div>
</div>

<script>
(function () {
  const API = '../../../api/admin/data_deletion.php';

  const grid     = document.getElementById('ddGrid');
  const msgEl    = document.getElementById('ddMsg');
  const btnBoth  = document.getElementById('btnBoth');
  const overlay  = document.getElementById('ddOverlay');
  const dialog   = overlay.querySelector('.dd-modal');
  const summary  = document.getElementById('ddSummary');
  const confirmI = document.getElementById('ddConfirm');
  const errEl    = document.getElementById('ddErr');
  const btnGo    = document.getElementById('ddGo');

  let targets = {};
  let pending = null;   // 'parts' | 'shikakari' | 'both'
  let working = false;

  const fmt = n => Number(n).toLocaleString();

  function el(tag, cls, text) {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  function setMsg(t, err) {
    msgEl.textContent = t;
    msgEl.classList.toggle('is-error', Boolean(err));
  }

  async function api(method, payload) {
    const res = await fetch(API, {
      method,
      headers: { 'Content-Type': 'application/json' },
      body: payload ? JSON.stringify(payload) : undefined
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || res.status);
    return data;
  }

  // ==================== LOAD + RENDER ====================
  async function load() {
    try {
      const data = await api('GET');
      targets = data.targets;
      render();
    } catch (err) {
      console.error('Load failed:', err);
      grid.innerHTML = '';
      grid.appendChild(el('div', 'nexus-state', 'Failed to load: ' + (err.message || 'unknown error')));
      btnBoth.disabled = true;
    }
  }

  function tableBox(name, n) {
    const d = el('div', 'dd-table');
    d.append(el('small', '', name), el('strong', '', fmt(n)), el('span', '', n === 1 ? 'row' : 'rows'));
    return d;
  }

  function buildCard(key, t) {
    const card = el('section', 'dd-card');
    card.appendChild(el('h2', '', t.label));

    const flow = el('div', 'dd-flow');
    flow.append(tableBox(t.source, t.source_rows), el('span', 'dd-arrow', '→'), tableBox(t.history, t.history_rows));
    card.appendChild(flow);

    // const steps = el('ol', 'dd-steps');
    // [
    //   ['Delete all ', fmt(t.history_rows) + ' rows', ' from ' + t.history],
    //   ['Copy ',       fmt(t.source_rows) + ' rows',  ' from ' + t.source + ' into ' + t.history],
    //   ['Delete all ', fmt(t.source_rows) + ' rows',  ' from ' + t.source]
    // ].forEach(p => {
    //   const li = document.createElement('li');
    //   const b = el('b', '', p[1]);
    //   li.append(p[0], b, p[2]);
    //   steps.appendChild(li);
    // });
    // card.appendChild(steps);

    if (t.source_rows === 0) {
      card.appendChild(el('div', 'dd-warn', 'Nothing to archive: ' + t.source + ' is empty, so ' + t.history + ' will not be touched.'));
    }
    if (t.skipped && t.skipped.length) {
      card.appendChild(el('div', 'dd-warn', 'Not copied (no matching column in ' + t.history + '): ' + t.skipped.join(', ')));
    }

    const foot = el('div', 'dd-foot');
    const btn = el('button', 'btn nexus-btn-secondary dd-danger', 'Archive & clear ' + t.label);
    btn.type = 'button';
    btn.disabled = t.source_rows === 0;
    btn.addEventListener('click', () => openConfirm(key));
    foot.appendChild(btn);
    card.appendChild(foot);
    return card;
  }

  function render() {
    grid.innerHTML = '';
    Object.keys(targets).forEach(k => grid.appendChild(buildCard(k, targets[k])));
    btnBoth.disabled = !Object.values(targets).some(t => t.source_rows > 0);
  }

  // ==================== CONFIRM ====================
  function openConfirm(key) {
    pending = key;
    const keys = key === 'both' ? Object.keys(targets) : [key];

    summary.innerHTML = '';
    keys.forEach(k => {
      const t = targets[k];
      const li = document.createElement('li');
      li.append(
        el('b', '', t.label + ': '),
        document.createTextNode(
          t.source_rows === 0
            ? 'nothing to archive, skipped.'
            : 'delete ' + fmt(t.history_rows) + ' rows from ' + t.history +
              ', copy ' + fmt(t.source_rows) + ' rows from ' + t.source +
              ', then clear ' + t.source + '.'
        )
      );
      summary.appendChild(li);
    });

    confirmI.value = '';
    errEl.textContent = '';
    btnGo.disabled = true;
    overlay.classList.add('active');
    setTimeout(() => confirmI.focus(), 100);
  }

  function closeConfirm() {
    if (working) return;
    overlay.classList.remove('active');
    pending = null;
  }

  confirmI.addEventListener('input', () => { btnGo.disabled = working || confirmI.value !== 'RESET'; });
  document.getElementById('ddCancel').addEventListener('click', closeConfirm);
  overlay.addEventListener('click', e => {
    if (e.target !== overlay) return;
    dialog.classList.remove('bounce');
    void dialog.offsetWidth;
    dialog.classList.add('bounce');
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && overlay.classList.contains('active')) closeConfirm();
  });

  btnGo.addEventListener('click', async function () {
    if (!pending || working) return;
    working = true;
    btnGo.disabled = true;
    btnGo.textContent = 'Working...';
    errEl.textContent = '';

    try {
      const data = await api('POST', { target: pending, confirm: confirmI.value });
      working = false;
      closeConfirm();

      const parts = Object.values(data.results).map(r =>
        r.status === 'done'
          ? r.label + ': archived ' + fmt(r.archived) + ' rows (replaced ' + fmt(r.old_history) + ' old history rows).'
          : r.label + ': skipped, nothing to archive.'
      );
      setMsg(parts.join(' '), false);
      load();
    } catch (err) {
      errEl.textContent = err.message || 'Reset failed.';
    } finally {
      working = false;
      btnGo.textContent = 'Archive & clear';
      btnGo.disabled = confirmI.value !== 'RESET';
    }
  });

  document.getElementById('btnRefresh').addEventListener('click', () => { setMsg(''); load(); });
  btnBoth.addEventListener('click', () => openConfirm('both'));

  load();
})();
</script>

<?php include __DIR__ . '/../../../reusable/footer.php'; ?>
</body>
</html>
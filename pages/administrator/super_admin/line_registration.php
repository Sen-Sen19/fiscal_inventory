<?php
$navBase      = '../../../';
$allowedRoles = ['Super Admin'];
require __DIR__ . '/../../../reusable/auth.php';

$pageTitle = 'Line Registration';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Line Registration | Furukawa Automotive Systems Lima Philippines, Inc.</title>
<link rel="icon" href="../../../dist/img/acc_inventory.png">
<link rel="stylesheet" href="../../../reusable/css/main.css">
<style>
  /* ==================== LAYOUT ==================== */
  main { padding: 28px 40px 24px; }
  .nexus-toolbar select.nexus-form-control { min-width: 140px; }

  /* ==================== SUMMARY ==================== */
  .line-summary {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 12px;
    margin-bottom: 14px;
  }
  .sum-card {
    padding: 12px 16px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
  }
  .sum-card small {
    display: block;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .05em;
    text-transform: uppercase;
    color: var(--muted);
  }
  .sum-card strong { display: block; margin-top: 2px; font-size: 24px; font-weight: 600; line-height: 32px; }
  .sum-card.is-working strong { color: #1a7f37; }
  .sum-card.is-idle strong    { color: #9a6700; }

  /* ==================== BOARD ==================== */
  .line-board {
    flex: 1;
    min-height: 240px;
    overflow-y: auto;
    padding-right: 4px;
  }

  .sec-group { margin-bottom: 26px; }
  .sec-head {
    display: flex;
    align-items: baseline;
    gap: 10px;
    margin-bottom: 10px;
    padding-bottom: 6px;
    border-bottom: 2px solid var(--border);
  }
  .sec-head h2 { font-size: 15px; font-weight: 700; color: var(--navy); letter-spacing: .02em; }
  .sec-head span { font-size: 12px; color: var(--muted); }

  /* ---- Initial | Final lanes ---- */
  .lane-wrap {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    align-items: start;
  }
  .lane-wrap.single { grid-template-columns: 1fr; }

  .lane {
    overflow: hidden;
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
  }
  .lane-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 9px 14px;
    color: #fff;
  }
  .lane-head b { font-size: 12.5px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
  .lane-head span { font-size: 12px; opacity: .92; }
  .lane.initial .lane-head { background: #0969da; }
  .lane.final   .lane-head { background: #8250df; }
  .lane.initial { border-color: rgba(9, 105, 218, .35); }
  .lane.final   { border-color: rgba(130, 80, 223, .35); }

  .lane-body {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 10px;
    padding: 12px;
  }
  .lane-empty { grid-column: 1 / -1; padding: 10px 2px; font-size: 12px; color: var(--muted); }

  /* ---- Cards ---- */
  .line-card {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 9px;
    padding: 12px 14px 12px 18px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    cursor: pointer;
    overflow: hidden;
    transition: border-color .15s, box-shadow .15s, transform .15s, opacity .15s;
  }
  .line-card::before {
    content: "";
    position: absolute;
    inset: 0 auto 0 0;
    width: 5px;
    background: #d0d7de;
  }
  .line-card.initial::before { background: #0969da; }
  .line-card.final::before   { background: #8250df; }
  .line-card.idle { opacity: .72; }
  .line-card:hover { opacity: 1; border-color: var(--border-strong); box-shadow: 0 4px 14px rgba(23, 32, 51, .08); transform: translateY(-1px); }
  .line-card:focus-visible { opacity: 1; outline: none; box-shadow: var(--focus-ring); border-color: var(--blue); }

  .lc-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
  .lc-loc { font-size: 15px; font-weight: 600; line-height: 22px; word-break: break-word; }
  .lc-statrow { display: flex; align-items: baseline; justify-content: space-between; gap: 6px; }
  .lc-statrow em { font-style: normal; font-size: 11px; font-weight: 600; color: var(--muted); }
  .lc-stat .lc-bar { margin: 5px 0 4px; }
  .lc-of { display: block; font-size: 10.5px; color: var(--muted-light); overflow-wrap: anywhere; }
  
  .type-badge {
    display: inline-block;
    padding: 1px 9px;
    border-radius: 999px;
    border: 1px solid transparent;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
    white-space: nowrap;
  }
  .type-badge.initial { color: #0969da; background: rgba(9, 105, 218, .1);  border-color: rgba(9, 105, 218, .25); }
  .type-badge.final   { color: #8250df; background: rgba(130, 80, 223, .1); border-color: rgba(130, 80, 223, .28); }

  .status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
  }
  .status-pill::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
  .status-pill.working { color: #1a7f37; background: rgba(26, 127, 55, .1); }
  .status-pill.idle    { color: #9a6700; background: rgba(212, 167, 44, .16); }

   .lc-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
  .lc-stat {
    padding: 7px 10px;
    background: var(--surface-alt);
    border: 1px solid var(--border-light);
    border-radius: var(--radius-md);
  }
    .lc-stat small { display: block; font-size: 10px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; overflow-wrap: anywhere; }
  .lc-stat strong { display: block; font-size: 19px; font-weight: 600; line-height: 25px; }
  .lc-stat.zero strong { color: var(--muted-light); }

  .lc-bar { height: 5px; border-radius: 999px; background: var(--border-light); overflow: hidden; }
  .lc-bar i { display: block; height: 100%; border-radius: inherit; background: #8c959f; transition: width .3s ease; }
  .line-card.initial .lc-bar i { background: #0969da; }
  .line-card.final   .lc-bar i { background: #8250df; }

  .board-state { padding: 40px 18px; color: var(--muted); font-size: 13px; text-align: center; }

  /* ==================== OVERLAY + CONTAINER ==================== */
  .line-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 12px;
    background: rgba(15, 42, 77, .5);
  }
  .line-modal-overlay.active { display: flex; animation: lineFadeIn .18s ease-out; }

  .line-modal {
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
  .line-modal form { display: flex; flex-direction: column; min-height: 0; flex: 1; }

  .line-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 24px;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
  }
  .line-modal-header .page-title { margin: 0; }

  .line-modal-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border: 0;
    border-radius: var(--radius-md);
    background: transparent;
    color: var(--muted);
    cursor: pointer;
    transition: background .15s, color .15s;
  }
  .line-modal-close:hover { background: var(--surface-alt); color: var(--text); }
  .line-modal-close:focus-visible { outline: none; box-shadow: var(--focus-ring); }

  .line-modal svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
  }

  .line-modal-body {
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex: 1;
    min-height: 0;
    padding: 20px 24px;
    overflow-y: auto;
  }
  .line-modal .nexus-field { flex: none; }

  .modal-usage {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    background: var(--surface-alt);
  }
  .modal-usage[hidden] { display: none; }
  .modal-usage small { display: block; font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: .04em; }
  .modal-usage span { font-size: 16px; font-weight: 600; }
  .modal-note { grid-column: 1 / -1; font-size: 12px; color: var(--muted); }

  .line-err { font-size: 12px; color: #cf222e; margin: 0; }
  .line-err:empty { display: none; }

  .line-modal-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    padding: 12px 24px;
    background: var(--surface-alt);
    border-top: 1px solid var(--border);
    flex-shrink: 0;
  }
  .line-modal-footer #btnDelete { margin-right: auto; color: #cf222e; }
  .line-modal-footer #btnDelete:hover { background: rgba(207, 34, 46, .08); }
  .line-modal-footer #btnDelete.confirm { background: #cf222e; border-color: #cf222e; color: #fff; }

  /* ==================== MOTION ==================== */
  @keyframes lineFadeIn { from { opacity: 0; } to { opacity: 1; } }
  @keyframes lineBounce {
    0%   { transform: scale(1); }
    25%  { transform: scale(.98); }
    50%  { transform: scale(1.015); }
    75%  { transform: scale(.995); }
    100% { transform: scale(1); }
  }
  .line-modal.bounce { animation: lineBounce .35s ease; }

  @media (prefers-reduced-motion: reduce) {
    .line-modal-overlay.active,
    .line-modal.bounce { animation: none; }
    .line-card, .lc-bar i { transition: none; }
  }

  /* ==================== RESPONSIVE ==================== */
  @media (max-width: 1000px) {
    .lane-wrap { grid-template-columns: 1fr; }
  }
  @media (max-width: 900px) {
    .line-summary {       grid-template-columns: 1fr 1fr; }
  }
  @media (max-width: 700px) {
    main { padding: 20px 16px 24px; }
    .lane-body { grid-template-columns: 1fr; }
    .line-modal-overlay { padding: 8px; }
    .line-modal-header,
    .line-modal-body,
    .line-modal-footer { padding-left: 16px; padding-right: 16px; }
  }
    .sum-card.is-pct strong { color: var(--blue); }
  .sum-card .lc-bar { margin: 6px 0 4px; }
  .sum-card .lc-bar i { background: var(--blue); }

  .pct-pills { display: flex; flex-wrap: wrap; gap: 6px; margin-left: auto; }
  .pct-pill {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 999px;
    border: 1px solid rgba(9, 105, 218, .25);
    background: rgba(9, 105, 218, .1);
    color: #0969da;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
  }
  .sec-head .pct-pill  { color: #0969da; }
  .lane-head { flex-wrap: wrap; }
  .lane-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 6px 10px; }
  .lane-head .pct-pill { background: rgba(255, 255, 255, .2); border-color: rgba(255, 255, 255, .35); color: #fff; }
  @media (max-width: 1200px) {
    .line-summary { grid-template-columns: repeat(3, 1fr); }
  }

</style>
</head>
<body class="page-fit">

<?php include __DIR__ . '/../../../reusable/admin_nav.php'; ?>

<main>
  <div class="page-head">
    <h1 class="page-title">Line Registration</h1>
    <p class="page-subtitle">Each section is split into Initial and Final lines. Click a line to update or delete.</p>
  </div>

  <form class="nexus-toolbar" id="searchForm" role="search" autocomplete="off">
    <div class="nexus-field">
      <label for="q">Search</label>
      <div class="nexus-search">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
        <input type="text" id="q" class="nexus-form-control" placeholder="Location">
      </div>
    </div>

    <div class="nexus-field">
      <label for="fltType">Type</label>
      <select id="fltType" class="nexus-form-control">
        <option value="">All</option>
        <option value="Initial">Initial</option>
        <option value="Final">Final</option>
      </select>
    </div>

    <div class="nexus-field">
      <label for="fltSection">Section</label>
      <select id="fltSection" class="nexus-form-control">
        <option value="">All</option>
        <option>Section 1</option><option>Section 2</option><option>Section 3</option>
        <option>Section 4</option><option>Section 5</option><option>Section 6</option>
        <option>Section 7</option><option>Section 8</option>
      </select>
    </div>

    <div class="nexus-field">
      <label for="fltStatus">Status</label>
      <select id="fltStatus" class="nexus-form-control">
        <option value="">All</option>
        <option value="working">Working</option>
        <option value="idle">Idle</option>
      </select>
    </div>

    <button type="button" class="btn nexus-btn-secondary" id="btnRefresh">
      <svg viewBox="0 0 24 24"><path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>
      Refresh
    </button>

    <button type="button" class="btn nexus-btn-primary nexus-btn-wide" id="btnAdd">
      <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
      Add Line
    </button>

    <span class="nexus-toolbar-count" id="lineCount"></span>
  </form>

  <div class="line-summary">
    <div class="sum-card"><small>Lines</small><strong id="sumLines">0</strong></div>
    <div class="sum-card is-working"><small>Working</small><strong id="sumWorking">0</strong></div>
    <div class="sum-card is-idle"><small>Idle</small><strong id="sumIdle">0</strong></div>
    <div class="sum-card"><small>Total records</small><strong id="sumRecords">0</strong></div>
        <div class="sum-card is-pct">
      <small>Parts vs History</small>
      <strong id="sumPartsPct">—</strong>
      <div class="lc-bar"><i id="sumPartsBar"></i></div>
      <span class="lc-of" id="sumPartsOf"></span>
    </div>
    <div class="sum-card is-pct">
      <small>Shikakari vs History</small>
      <strong id="sumShikPct">—</strong>
      <div class="lc-bar"><i id="sumShikBar"></i></div>
      <span class="lc-of" id="sumShikOf"></span>
    </div>
  </div>

  <p class="insp-msg" id="lineMsg" role="status" aria-live="polite"></p>

  <div class="line-board" id="lineBoard">
    <div class="board-state">Loading...</div>
  </div>
</main>

<!-- ==================== LINE MODAL ==================== -->
<div class="line-modal-overlay" id="lineModal">
  <div class="line-modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <form id="lineForm" autocomplete="off">

      <div class="line-modal-header">
        <h2 class="page-title" id="modalTitle">Add Line</h2>
        <button type="button" class="line-modal-close" id="closeLineModal" aria-label="Close">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </div>

      <div class="line-modal-body">
        <div class="modal-usage" id="modalUsage" hidden>
                            <div><small>Parts</small><span id="mUsageIF">0</span></div>
          <div><small>History</small><span id="mUsageHi">0</span></div>
          <div><small>Shikakari</small><span id="mUsageSh">0</span></div>
          <div><small>Shikakari history</small><span id="mUsageShHi">0</span></div>
               <p class="modal-note">Parts and History are matched by type, section and location. Shikakari counts are matched by section and location. Changing any of these will detach existing records from this line.</p>
        </div>

        <div class="nexus-field">
          <label for="fType">Type</label>
          <select id="fType" class="nexus-form-control" required>
            <option value="Initial">Initial</option>
            <option value="Final">Final</option>
          </select>
        </div>

        <div class="nexus-field">
          <label for="fSection">Section</label>
          <select id="fSection" class="nexus-form-control" required>
            <option>Section 1</option><option>Section 2</option><option>Section 3</option>
            <option>Section 4</option><option>Section 5</option><option>Section 6</option>
            <option>Section 7</option><option>Section 8</option>
          </select>
        </div>

        <div class="nexus-field">
          <label for="fLocation">Location</label>
          <input type="text" id="fLocation" class="nexus-form-control" maxlength="100" required>
        </div>

        <p class="line-err" id="formErr" role="alert"></p>
      </div>

      <div class="line-modal-footer">
        <button type="button" class="btn nexus-btn-secondary" id="btnDelete" hidden>Delete</button>
        <button type="button" class="btn nexus-btn-secondary" id="btnCancel">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
          Cancel
        </button>
        <button type="submit" class="btn nexus-btn-primary" id="btnSave">Save</button>
      </div>

    </form>
  </div>
</div>

<script>
(function () {
  const API = '../../../api/admin/line.php';
  const SECTIONS = ['Section 1','Section 2','Section 3','Section 4','Section 5','Section 6','Section 7','Section 8'];
  const TYPES = ['Initial', 'Final'];

  const board    = document.getElementById('lineBoard');
  const countEl  = document.getElementById('lineCount');
  const msgEl    = document.getElementById('lineMsg');
  const overlay  = document.getElementById('lineModal');
  const dialog   = overlay.querySelector('.line-modal');
  const form     = document.getElementById('lineForm');
  const formErr  = document.getElementById('formErr');
  const btnSave  = document.getElementById('btnSave');
  const btnDel   = document.getElementById('btnDelete');
  const usageBox = document.getElementById('modalUsage');
  const f = {
    type:     document.getElementById('fType'),
    section:  document.getElementById('fSection'),
    location: document.getElementById('fLocation')
  };
  const flt = {
    q:       document.getElementById('q'),
    type:    document.getElementById('fltType'),
    section: document.getElementById('fltSection'),
    status:  document.getElementById('fltStatus')
  };
  const sum = {
    lines:   document.getElementById('sumLines'),
    working: document.getElementById('sumWorking'),
    idle:    document.getElementById('sumIdle'),
    records: document.getElementById('sumRecords')
  };

  let all = [];            // every line from the server, with counts
  let editingKey = null;   // original {type, section, location} of the row being edited
  let deleteArmed = false;
  let busy = false;

  function setMsg(t, err) {
    msgEl.textContent = t;
    msgEl.classList.toggle('is-error', Boolean(err));
  }

  function el(tag, cls, text) {
    const n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  async function api(method, payload, query) {
    const url = API + (query ? '?' + new URLSearchParams(query) : '');
    const res = await fetch(url, {
      method,
      headers: { 'Content-Type': 'application/json' },
      body: payload ? JSON.stringify(payload) : undefined
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.error || res.status);
    return data;
  }

  // ==================== LOAD ====================
  async function load() {
    if (busy) return;
    busy = true;
    try {
      const data = await api('GET');
      all = data.rows.map(r => ({
        ...r,
        initial_final: Number(r.initial_final) || 0,
        history:       Number(r.history) || 0,
                shikakari_history: Number(r.shikakari_history) || 0,
        shikakari:     Number(r.shikakari) || 0,
        total:         (Number(r.initial_final) || 0) + (Number(r.shikakari) || 0)
      }));
      render();
    } catch (err) {
      console.error('Load failed:', err);
      board.innerHTML = '';
      board.appendChild(el('div', 'board-state', 'Failed to load lines. Please try again.'));
    } finally {
      busy = false;
    }
  }
  // ==================== RENDER ====================
  function filtered() {
    const q = flt.q.value.trim().toLowerCase();
    return all.filter(r =>
      (!flt.type.value    || r.type === flt.type.value) &&
      (!flt.section.value || r.section === flt.section.value) &&
      (!flt.status.value  || (flt.status.value === 'working' ? r.total > 0 : r.total === 0)) &&
      (!q || r.location.toLowerCase().includes(q))
    );
  }
    // ---- percentage helpers (history = 100%) ----
  function pctOf(n, h) { return h > 0 ? Math.round((n / h) * 100) : null; }
  function pctText(n, h) { const p = pctOf(n, h); return p === null ? '—' : p + '%'; }

  // Totals for a group of lines. Shikakari is matched by section + location only,
  // so count it once per section + location even if both an Initial and a Final line exist.
  function agg(list) {
    const t = { parts: 0, hist: 0, shik: 0, shikHist: 0 };
    const seen = new Set();
    list.forEach(r => {
      t.parts += r.initial_final;
      t.hist  += r.history;
      const k = r.section + '|' + r.location;
      if (!seen.has(k)) { seen.add(k); t.shik += r.shikakari; t.shikHist += r.shikakari_history; }
    });
    return t;
  }

  function pctPills(t) {
    const mk = (label, n, h) => {
      const s = el('span', 'pct-pill', label + ' ' + pctText(n, h));
      s.title = n.toLocaleString() + ' of ' + h.toLocaleString() + ' history';
      return s;
    };
    const box = el('div', 'pct-pills');
    box.append(mk('Parts', t.parts, t.hist), mk('Shikakari', t.shik, t.shikHist));
    return box;
  }

  function setPct(id, n, h) {
    const p = pctOf(n, h);
    document.getElementById(id + 'Pct').textContent = p === null ? '—' : p + '%';
    document.getElementById(id + 'Bar').style.width = (p === null ? 0 : Math.min(100, p)) + '%';
    document.getElementById(id + 'Of').textContent =
      h > 0 ? n.toLocaleString() + ' of ' + h.toLocaleString() + ' history' : 'no history';
  }
  // One count with its own bar, compared to its history count (history = 100%)
  function statBox(label, n, hist) {
    const d = el('div', 'lc-stat' + (n === 0 ? ' zero' : ''));
    const pct = hist > 0 ? Math.round((n / hist) * 100) : null;

    const row = el('div', 'lc-statrow');
    row.append(el('strong', '', n.toLocaleString()), el('em', '', pct === null ? '—' : pct + '%'));

    const bar = el('div', 'lc-bar');
    const fill = document.createElement('i');
    fill.style.width = (pct === null ? 0 : Math.min(100, pct)) + '%';
    bar.appendChild(fill);

    d.append(
      el('small', '', label),
      row,
      bar,
      el('span', 'lc-of', hist > 0 ? 'of ' + hist.toLocaleString() + ' history' : 'no history')
    );
    return d;
  }

  function buildCard(r) {
    const working = r.total > 0;
    const t = r.type.toLowerCase();
    const card = el('div', 'line-card ' + t + ' ' + (working ? 'working' : 'idle'));
    card.tabIndex = 0;
    card.setAttribute('role', 'button');

    const top = el('div', 'lc-top');
    top.append(el('span', 'type-badge ' + t, r.type),
               el('span', 'status-pill ' + (working ? 'working' : 'idle'), working ? 'Working' : 'Idle'));

    const stats = el('div', 'lc-stats');
    stats.append(
      statBox('Parts',     r.initial_final, r.history),
      statBox('Shikakari', r.shikakari,     r.shikakari_history)
    );

    card.append(top, el('div', 'lc-loc', r.location), stats);

    card.addEventListener('click', () => openModal(r));
    card.addEventListener('keydown', e => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openModal(r); }
    });
    return card;
  }
  function buildLane(type, items) {
    const lane = el('div', 'lane ' + type.toLowerCase());
    const working = items.filter(r => r.total > 0).length;

    const meta = el('div', 'lane-meta');
    meta.append(
      el('span', '', items.length + (items.length === 1 ? ' line' : ' lines') + ' · ' + working + ' working'),
      pctPills(agg(items))
    );

    const head = el('div', 'lane-head');
    head.append(el('b', '', type), meta);

    const body = el('div', 'lane-body');
    if (!items.length) body.appendChild(el('div', 'lane-empty', 'No ' + type + ' lines.'));
    else items.forEach(r => body.appendChild(buildCard(r)));

    lane.append(head, body);
    return lane;
  }
  function render() {
    const rows = filtered();
    const working = rows.filter(r => r.total > 0).length;

    sum.lines.textContent   = rows.length.toLocaleString();
    sum.working.textContent = working.toLocaleString();
    sum.idle.textContent    = (rows.length - working).toLocaleString();
    const tot = agg(rows);
    sum.records.textContent = (tot.parts + tot.shik).toLocaleString();
    setPct('sumParts', tot.parts, tot.hist);
    setPct('sumShik',  tot.shik,  tot.shikHist);
    countEl.textContent     = rows.length.toLocaleString() + (rows.length === 1 ? ' line' : ' lines');

    board.innerHTML = '';
    if (!rows.length) {
      board.appendChild(el('div', 'board-state', all.length ? 'No lines match your filters.' : 'No lines registered yet.'));
      return;
    }


    const lanes = flt.type.value ? [flt.type.value] : TYPES;

    SECTIONS.forEach(sec => {
      const list = rows.filter(r => r.section === sec);
      if (!list.length) return;

      const group = el('section', 'sec-group');
      const head = el('div', 'sec-head');
      const secWorking = list.filter(r => r.total > 0).length;
      head.append(
        el('h2', '', sec),
        el('span', '', list.length + (list.length === 1 ? ' line' : ' lines') + ' · ' + secWorking + ' working'),
        pctPills(agg(list))
      );

      const wrap = el('div', 'lane-wrap' + (lanes.length === 1 ? ' single' : ''));
          lanes.forEach(t => wrap.appendChild(buildLane(t, list.filter(r => r.type === t))));

      group.append(head, wrap);
      board.appendChild(group);
    });
  }

  // ==================== OPEN / CLOSE ====================
  function disarmDelete() {
    deleteArmed = false;
    btnDel.textContent = 'Delete';
    btnDel.classList.remove('confirm');
  }

  function openModal(row) {
    editingKey = row ? { type: row.type, section: row.section, location: row.location } : null;
    disarmDelete();

    document.getElementById('modalTitle').textContent = row ? row.type + ' Line Details' : 'Add Line';
    btnSave.textContent = row ? 'Update' : 'Save';
    btnDel.hidden = !row;

    usageBox.hidden = !row;
    if (row) {
      document.getElementById('mUsageIF').textContent = row.initial_final.toLocaleString();
      document.getElementById('mUsageSh').textContent = row.shikakari.toLocaleString();
            document.getElementById('mUsageHi').textContent = row.history.toLocaleString();
                  document.getElementById('mUsageShHi').textContent = row.shikakari_history.toLocaleString();
    }

    f.type.value     = row ? row.type : (flt.type.value || 'Initial');
    f.section.value  = row ? row.section : (flt.section.value || 'Section 1');
    f.location.value = row ? row.location : '';
    formErr.textContent = '';

    overlay.classList.add('active');
    setTimeout(() => f.location.focus(), 100);
  }

  function closeModal() {
    overlay.classList.remove('active');
    disarmDelete();
  }

  function bounceModal() {
    dialog.classList.remove('bounce');
    void dialog.offsetWidth;
    dialog.classList.add('bounce');
  }

  document.getElementById('closeLineModal').addEventListener('click', closeModal);
  document.getElementById('btnCancel').addEventListener('click', closeModal);

  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) bounceModal();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && overlay.classList.contains('active')) closeModal();
  });

  // ==================== DELETE (two-step) ====================
  btnDel.addEventListener('click', async function () {
    if (!deleteArmed) {
      deleteArmed = true;
      btnDel.textContent = 'Click again to confirm';
      btnDel.classList.add('confirm');
      return;
    }

    btnDel.disabled = btnSave.disabled = true;
    try {
      await api('DELETE', editingKey);
      closeModal();
      setMsg('Line deleted.', false);
      load();
    } catch (err) {
      formErr.textContent = err.message || 'Delete failed.';
      disarmDelete();
    } finally {
      btnDel.disabled = btnSave.disabled = false;
    }
  });

  // ==================== SAVE / UPDATE ====================
  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    formErr.textContent = '';
    disarmDelete();
    btnSave.disabled = true;

    const payload = {
      type:     f.type.value,
      section:  f.section.value,
      location: f.location.value.trim()
    };

    try {
      const wasEdit = Boolean(editingKey);
      if (wasEdit) await api('PUT', { ...payload, orig: editingKey });
      else         await api('POST', payload);
      closeModal();
      setMsg(wasEdit ? 'Line updated.' : 'Line created.', false);
      load();
    } catch (err) {
      formErr.textContent = err.message || 'Save failed.';
    } finally {
      btnSave.disabled = false;
    }
  });

  // ==================== FILTERS ====================
  document.getElementById('searchForm').addEventListener('submit', e => { e.preventDefault(); render(); });
  flt.q.addEventListener('input', render);
  [flt.type, flt.section, flt.status].forEach(s => s.addEventListener('change', render));
  document.getElementById('btnRefresh').addEventListener('click', () => { setMsg(''); load(); });
  document.getElementById('btnAdd').addEventListener('click', () => openModal(null));

  load();
})();
</script>

<?php include __DIR__ . '/../../../reusable/footer.php'; ?>
</body>
</html>
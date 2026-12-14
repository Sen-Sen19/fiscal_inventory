<?php
$navBase      = '../../../';

$pageTitle = 'Dashboard';

$companyName        = 'Furukawa Automotive Systems Lima Philippines, Inc.';
$companyLogo        = 'dist/img/FAS.png';
$workInstructionUrl = 'work_instruction.php';
$categoriesUrl      = 'index.php';   // change to your real page
$loginUrl           = 'login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard | <?= htmlspecialchars($companyName) ?></title>
<link rel="icon" href="/dist/img/acc_inventory.png" type="image/png">
<link rel="stylesheet" href="reusable/css/main.css">
<style>
  /* ==================== HEADER ==================== */
  header { background: var(--surface); border-bottom: 1px solid var(--border); position: sticky; top: 0; z-index: 10; }
  .topbar {
    min-height: 84px;
    display: flex; align-items: center; justify-content: space-between;
    gap: 16px; flex-wrap: wrap;
    padding-top: 10px; padding-bottom: 10px;
  }
  .company img { height: 60px; width: auto; display: block; }
  .actions { display: flex; align-items: center; gap: 10px; }

  .btn.btn-categories {
    --cat: #0f766e;
    background: var(--cat);
    border-color: var(--cat);
    color: #fff;
    transition: filter .15s, box-shadow .15s;
  }
  .btn.btn-categories:hover { filter: brightness(.92); color: #fff; }
  .btn.btn-categories:focus-visible { outline: 2px solid var(--cat); outline-offset: 2px; }
  .btn.btn-categories svg { stroke: #fff; }

  @media (max-width: 700px) {
    .company img { height: 40px; }
  }

  /* ==================== LAYOUT ==================== */
  main { padding: 28px 40px 56px; }

  .dash-head { display: flex; align-items: flex-end; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
  .dash-grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 12px; margin-top: 12px; }
  .span-4  { grid-column: span 4; }
  .span-6  { grid-column: span 6; }
  .span-8  { grid-column: span 8; }
  .span-12 { grid-column: span 12; }
  .dash-panel { display: none; }
  .dash-panel.active { display: block; animation: dashFade .25s ease-out; }

  /* ==================== LIVE BADGE ==================== */
  .live {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 5px 12px;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--surface);
    color: var(--muted);
    font-size: 12px;
  }
  .live i {
    width: 8px; height: 8px; border-radius: 50%;
    background: #1a7f37;
    box-shadow: 0 0 0 0 rgba(26, 127, 55, .5);
    animation: livePulse 2s infinite;
  }
  .live.is-error i { background: #cf222e; animation: none; }

  /* ==================== FILTERS ==================== */
  .dash-filters { padding: 12px 16px 4px; margin-bottom: 14px; }
  .dash-filters .nexus-toolbar { margin-bottom: 8px; }
  .dash-filters select { min-width: 150px; }

  /* ==================== SEGMENTED CONTROLS ==================== */
  .seg {
    display: inline-flex;
    padding: 3px;
    gap: 2px;
    background: var(--surface-alt);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
  }
  .seg button {
    height: 28px;
    padding: 0 14px;
    border: 0;
    border-radius: var(--radius-sm);
    background: transparent;
    color: var(--muted);
    font: inherit;
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    transition: background .15s, color .15s;
  }
  .seg button:hover { color: var(--text); }
  .seg button.active { background: var(--surface); color: var(--text); box-shadow: var(--shadow-sm); }
  .seg button:focus-visible { outline: none; box-shadow: var(--focus-ring); }
  .seg.seg-source button { height: 32px; padding: 0 20px; }
  .seg.seg-source button.active { background: var(--blue); color: #fff; }

  /* ==================== ACTIVE FILTER CHIPS ==================== */
  .chips { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 0 0 12px; }
  .chips:empty { display: none; }
  .chip {
    display: inline-flex; align-items: center; gap: 6px;
    height: 28px; padding: 0 6px 0 12px;
    border: 1px solid rgba(9, 105, 218, .25);
    border-radius: 999px;
    background: rgba(9, 105, 218, .08);
    color: #0969da;
    font-size: 12px; font-weight: 500;
  }
  .chip button {
    display: inline-flex; align-items: center; justify-content: center;
    width: 18px; height: 18px;
    border: 0; border-radius: 50%;
    background: transparent; color: inherit; cursor: pointer;
  }
  .chip button:hover { background: rgba(9, 105, 218, .18); }
  .chip button:focus-visible { outline: none; box-shadow: var(--focus-ring); }
  .chip button svg { width: 12px; height: 12px; fill: none; stroke: currentColor; stroke-width: 2.5; stroke-linecap: round; }
  .chips .chips-clear {
    border: 0; background: transparent; color: var(--muted);
    font: inherit; font-size: 12px; cursor: pointer; padding: 4px 6px;
  }
  .chips .chips-clear:hover { color: var(--text); text-decoration: underline; }

  /* ==================== TABS ==================== */
  .dash-tabs {
    display: flex; gap: 4px;
    margin-bottom: 2px;
    border-bottom: 1px solid var(--border);
    overflow-x: auto;
  }
  .dash-tabs button {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 10px 16px;
    margin-bottom: -1px;
    border: 0;
    border-bottom: 2px solid transparent;
    background: transparent;
    color: var(--muted);
    font: inherit;
    font-size: 13px;
    font-weight: 500;
    white-space: nowrap;
    cursor: pointer;
    transition: color .15s, border-color .15s;
  }
  .dash-tabs button svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
  .dash-tabs button:hover { color: var(--text); }
  .dash-tabs button.active { color: var(--blue); border-bottom-color: var(--blue); }
  .dash-tabs button:focus-visible { outline: none; box-shadow: var(--focus-ring); border-radius: var(--radius-sm); }

  /* ==================== KPI CARDS ==================== */
  .kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 12px; }
  .kpi {
    padding: 14px 16px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
  }
  .kpi small {
    display: block;
    font-size: 11px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase;
    color: var(--muted);
  }
  .kpi strong { display: block; margin: 4px 0 8px; font-size: 28px; font-weight: 600; letter-spacing: -.01em; line-height: 1.15; }
  .kpi .sub { display: block; margin-top: 8px; font-size: 12px; color: var(--muted); }
  .kpi.k-initial strong { color: #3a8fe0; }
  .k-initial .meter b { background: #6cb6ff; }
  .kpi.k-final strong   { color: #1e4e8c; }
  .kpi.plain strong { margin-bottom: 0; }

  .meter { height: 6px; border-radius: 999px; background: var(--border-light); overflow: hidden; }
  .meter b { display: block; height: 100%; width: 0; border-radius: 999px; background: var(--blue); transition: width .5s ease; }
  .k-final .meter b { background: #1e4e8c; }
  .meter.is-over b { background: #2fb5c7; }

  /* ==================== CHART CARDS ==================== */
  .chart-card { padding: 14px 16px 10px; min-width: 0; }
  .cc-head { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; margin-bottom: 6px; }
  .cc-head h2 { font-size: 14px; font-weight: 600; letter-spacing: -.005em; }
  .cc-head span { font-size: 12px; color: var(--muted); }
  .chart-empty { padding: 60px 0; text-align: center; font-size: 13px; color: var(--muted); }

  /* ==================== MOTION ==================== */
  @keyframes dashFade { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }
  @keyframes livePulse {
    0%   { box-shadow: 0 0 0 0 rgba(26, 127, 55, .45); }
    70%  { box-shadow: 0 0 0 7px rgba(26, 127, 55, 0); }
    100% { box-shadow: 0 0 0 0 rgba(26, 127, 55, 0); }
  }
  @media (prefers-reduced-motion: reduce) {
    .dash-panel.active, .live i { animation: none; }
    .meter b { transition: none; }
  }

  /* ==================== RESPONSIVE ==================== */
  @media (max-width: 1000px) {
    .kpis { grid-template-columns: repeat(2, 1fr); }
    .span-4, .span-6, .span-8 { grid-column: span 12; }
  }
  @media (max-width: 700px) {
    main { padding: 20px 16px 40px; }
    .seg.seg-source { width: 100%; }
    .seg.seg-source button { flex: 1; }
    .dash-filters .nexus-field { flex: 1 1 100%; }
    .dash-filters select { width: 100%; }
  }
    /* scrollable chart areas */
  #ovSection, #ovLocation,
  #bdSecPct, #bdLocPct,
  #bdSecStack, #bdLocStack {
    height: 420px !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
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
      <a class="btn btn-work" href="<?= htmlspecialchars($workInstructionUrl) ?>">
        <svg viewBox="0 0 24 24"><path d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h6"/></svg>
        Work Instruction
      </a>
      <a class="btn btn-categories" href="<?= htmlspecialchars($categoriesUrl) ?>">
        <svg viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><circle cx="7" cy="7" r="1.5"/></svg>
        Categories
      </a>
      <a class="btn btn-primary" href="<?= htmlspecialchars($loginUrl) ?>">
        <svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/></svg>
        Login
      </a>
    </div>
  </div>
</header>

<main>
  <div class="dash-head page-head">
    <div>
      <h1 class="page-title">Dashboard</h1>
      <p class="page-subtitle">Current inventory compared with a past inventory.</p>
    </div>
    <span class="live" id="live"><i></i><span id="liveText">Loading...</span></span>
  </div>

  <!-- ==================== FILTERS ==================== -->
  <div class="nexus-card dash-filters">
    <div class="nexus-toolbar">
      <div class="nexus-field">
        <label>Data</label>
        <div class="seg seg-source" id="segSource">
          <button type="button" class="active" data-source="parts">Parts</button>
          <button type="button" data-source="shikakari">Shikakari</button>
        </div>
      </div>

      <div class="nexus-field">
        <label>Type</label>
        <div class="seg" id="segType">
          <button type="button" class="active" data-type="">All</button>
          <button type="button" data-type="Initial">Initial</button>
          <button type="button" data-type="Final">Final</button>
        </div>
      </div>

      <div class="nexus-field">
        <label for="fSection">Section</label>
        <select id="fSection" class="nexus-form-control"><option value="">All sections</option></select>
      </div>

      <div class="nexus-field">
        <label for="fLocation">Location</label>
        <select id="fLocation" class="nexus-form-control"><option value="">All locations</option></select>
      </div>

      <div class="nexus-field">
        <label for="fCompare">Compare with</label>
        <select id="fCompare" class="nexus-form-control"><option value="">All history</option></select>
      </div>

      <div class="nexus-field">
        <label>Measure</label>
        <div class="seg" id="segMetric">
          <button type="button" class="active" data-metric="q">Quantity</button>
          <button type="button" data-metric="n">Scans</button>
        </div>
      </div>

      <button type="button" class="btn nexus-btn-secondary" id="btnReset">Reset</button>
    </div>
  </div>

  <p class="insp-msg" id="dashMsg" role="status" aria-live="polite"></p>

  <div class="chips" id="chips" aria-label="Active filters"></div>

  <!-- ==================== TABS ==================== -->
  <div class="dash-tabs" id="tabs" role="tablist">
    <button type="button" class="active" data-tab="overview" role="tab">
      <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
      Overview
    </button>
    <button type="button" data-tab="hourly" role="tab">
      <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
      Hourly
    </button>
    <button type="button" data-tab="breakdown" role="tab">
      <svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
      Section &amp; Location
    </button>
    <button type="button" data-tab="activity" role="tab">
      <svg viewBox="0 0 24 24"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
      Activity
    </button>
    <button type="button" data-tab="history" role="tab">
      <svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 8v4l3 2"/></svg>
      History
    </button>
  </div>

  <!-- ==================== OVERVIEW ==================== -->
  <section class="dash-panel active" id="p-overview">
    <div class="kpis">
      <div class="kpi">
        <small>Overall vs last</small>
        <strong id="kAll">-</strong>
        <div class="meter" id="mAll"><b></b></div>
        <span class="sub" id="sAll">&nbsp;</span>
      </div>
      <div class="kpi k-initial">
        <small>Initial vs last</small>
        <strong id="kInit">-</strong>
        <div class="meter" id="mInit"><b></b></div>
        <span class="sub" id="sInit">&nbsp;</span>
      </div>
      <div class="kpi k-final">
        <small>Final vs last</small>
        <strong id="kFinal">-</strong>
        <div class="meter" id="mFinal"><b></b></div>
        <span class="sub" id="sFinal">&nbsp;</span>
      </div>
      <div class="kpi plain">
        <small>Last scan</small>
        <strong id="kLast" style="font-size:20px">-</strong>
        <span class="sub" id="sLast">&nbsp;</span>
      </div>
    </div>

    <div class="dash-grid">
      <div class="nexus-card chart-card span-8">
        <div class="cc-head"><h2>Hourly</h2><span>current vs last inventory</span></div>
        <div id="ovHourly"></div>
      </div>
      <div class="nexus-card chart-card span-4">
        <div class="cc-head"><h2>Initial vs Final</h2><span>current</span></div>
        <div id="ovDonut"></div>
      </div>
      <div class="nexus-card chart-card span-6">
        <div class="cc-head"><h2>By Section</h2><span>click a bar to filter</span></div>
        <div id="ovSection"></div>
      </div>
      <div class="nexus-card chart-card span-6">
        <div class="cc-head"><h2>By Location</h2><span>top 20 · select a section to see all</span></div>
        <div id="ovLocation"></div>
      </div>
    </div>
  </section>

  <!-- ==================== HOURLY ==================== -->
  <section class="dash-panel" id="p-hourly">
    <div class="kpis" id="hrStats"></div>
    <div class="dash-grid">
      <div class="nexus-card chart-card span-12">
        <div class="cc-head"><h2>Scans per hour</h2><span>hour of day, stacked by type</span></div>
        <div id="hrBars"></div>
      </div>
      <div class="nexus-card chart-card span-12">
        <div class="cc-head"><h2>Cumulative progress</h2><span>how fast the inventory builds up through the day</span></div>
        <div id="hrCum"></div>
      </div>
    </div>
  </section>

  <!-- ==================== SECTION & LOCATION ==================== -->
  <section class="dash-panel" id="p-breakdown">
    <div class="dash-grid">
      <div class="nexus-card chart-card span-6">
        <div class="cc-head"><h2>Section &mdash; % </h2><span>100% = same as last inventory</span></div>
        <div id="bdSecPct"></div>
      </div>
      <div class="nexus-card chart-card span-6">
        <div class="cc-head"><h2>Location &mdash; % </h2><span>100% = same as last inventory</span></div>
        <div id="bdLocPct"></div>
      </div>
      <div class="nexus-card chart-card span-6">
        <div class="cc-head"><h2>Section &mdash; Initial / Final</h2><span>current</span></div>
        <div id="bdSecStack"></div>
      </div>
      <div class="nexus-card chart-card span-6">
        <div class="cc-head"><h2>Location &mdash; Initial / Final</h2><span>current</span></div>
        <div id="bdLocStack"></div>
      </div>
    </div>
  </section>

  <!-- ==================== ACTIVITY ==================== -->
  <section class="dash-panel" id="p-activity">
    <div class="dash-grid">
      <div class="nexus-card chart-card span-6">
        <div class="cc-head"><h2>Top scanner devices</h2><span>by IP address</span></div>
        <div id="acDevice"></div>
      </div>
      <div class="nexus-card chart-card span-6">
        <div class="cc-head"><h2 id="acItemTitle">Top items</h2><span>current vs last</span></div>
        <div id="acItem"></div>
      </div>
    </div>
  </section>

  <!-- ==================== HISTORY ==================== -->
  <section class="dash-panel" id="p-history">
    <div class="dash-grid">
      <div class="nexus-card chart-card span-12">
        <div class="cc-head"><h2>Inventory per day</h2><span>past inventories and the current one</span></div>
        <div id="hsDaily"></div>
      </div>
      <div class="nexus-card chart-card span-12">
        <div class="cc-head"><h2>Current vs each past inventory</h2><span>current as % of that day</span></div>
        <div id="hsPct"></div>
      </div>
    </div>
  </section>
<!-- <script src="https://code.highcharts.com/highcharts.js"></script> -->
<script src="dist/js/highcharts.js"></script>
<script>
(function () {
  /* ==================== CONFIG ==================== */
  const API = 'api/admin/dashboard_user.php';
  const HOURS = Array.from({ length: 24 }, (_, h) => String(h).padStart(2, '0'));
  const C = {
    init: '#6cb6ff', fin: '#1e4e8c', cur: '#0969da', over: '#2fb5c7', last: '#c9d1dc', lastLine: '#8c959f',
    grid: '#eaeef2', text: '#64708a', ink: '#172033'
  };

  const selSection  = document.getElementById('fSection');
  const selLocation = document.getElementById('fLocation');
  const selCompare  = document.getElementById('fCompare');
  const msgEl  = document.getElementById('dashMsg');
  const liveEl = document.getElementById('live');

  let source = 'parts';
  let type = '';
  let metric = 'q';        // q = quantity, n = scans
  let tab = 'overview';
  let data = null;
  let busy = false;
  let seq = 0;
  let animate = true;
  const charts = {};

  // metric accessors on an aggregate {n,q,i_n,f_n,i_q,f_q}
  const tot  = o => o[metric];
  const init = o => o['i_' + metric];
  const fin  = o => o['f_' + metric];

  /* ==================== UTILS ==================== */
  const num = x => Math.round((x || 0) * 100) / 100;
  const fmt = n => Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 2 });
  const pct = (cur, prev) => prev > 0 ? cur / prev * 100 : null;
  const pctText = p => p === null ? '-' : p.toLocaleString(undefined, { maximumFractionDigits: 1 }) + '%';

  const dot   = c => '<span style="color:' + c + '">\u25CF</span> ';
  const share = (v, t) => t > 0 ? ' &middot; ' + (v / t * 100).toFixed(1) + '%' : '';

  function setMsg(t, err) {
    msgEl.textContent = t;
    msgEl.classList.toggle('is-error', Boolean(err));
  }

  function setLive(text, err) {
    document.getElementById('liveText').textContent = text;
    liveEl.classList.toggle('is-error', Boolean(err));
  }

  /* ==================== FETCH / API ==================== */
  async function api(query) {
    const res = await fetch(API + '?' + new URLSearchParams(query), { credentials: 'same-origin' });
    const text = await res.text();
    let json;
    try { json = JSON.parse(text); }
    catch (e) {
      console.error('API returned non-JSON:', text.slice(0, 300));
      throw new Error('Server did not return JSON (not logged in, or a PHP error).');
    }
    if (!res.ok) throw new Error(json.error || res.status);
    return json;
  }

  async function loadFilters() {
    try {
      const d = await api({ action: 'filters', source });
      fillSelect(selSection,  (d.section  || []).map(v => ({ value: v, label: v })), 'All sections');
      fillSelect(selLocation, (d.location || []).map(v => ({ value: v, label: v })), 'All locations');
      fillSelect(selCompare,  (d.history_dates || []).map(h => ({ value: h.date, label: h.date + '  (' + fmt(h.n) + ' scans)' })), 'All history');
      if (!(d.history_dates || []).length) selCompare.options[0].textContent = 'No history';
    } catch (err) {
      console.error('Filter options failed:', err);
    }
  }

  async function load(silent) {
    if (busy) return;
    busy = true;
    const mySeq = ++seq;
    if (!silent) setMsg('');

    try {
      const d = await api({
        source, type,
        section: selSection.value,
        location: selLocation.value,
        compare: selCompare.value
      });
      if (mySeq !== seq) return;
      data = d;
      animate = !silent;
      renderTab();
      setLive('Updated ' + new Date().toLocaleTimeString(), false);
    } catch (err) {
      console.error('Dashboard load failed:', err);
      setLive('Offline', true);
      setMsg('Failed to load data. Please try again.', true);
    } finally {
      busy = false;
    }
  }

  /* ==================== RENDER: HELPERS ==================== */
  function fillSelect(sel, items, allLabel) {
    sel.innerHTML = '';
    const o = document.createElement('option');
    o.value = ''; o.textContent = allLabel;
    sel.appendChild(o);
    items.forEach(it => {
      const opt = document.createElement('option');
      opt.value = it.value; opt.textContent = it.label;
      sel.appendChild(opt);
    });
  }

  function setupHighcharts() {
    Highcharts.setOptions({
      lang: { thousandsSep: ',' },
      chart: { style: { fontFamily: 'inherit' }, backgroundColor: 'transparent', spacing: [8, 4, 4, 4] },
      title: { text: undefined },
      credits: { enabled: false },
      colors: [C.init, C.fin, C.last],
      legend: {
        itemStyle: { fontWeight: '500', color: C.ink, fontSize: '11px' },
        itemHoverStyle: { color: C.init },
        symbolRadius: 3
      },
      xAxis: {
        lineColor: C.grid, tickColor: C.grid,
        labels: { style: { color: C.text, fontSize: '11px' } }
      },
      yAxis: {
        gridLineColor: C.grid, title: { text: undefined },
        labels: { style: { color: C.text, fontSize: '11px' } }
      },
      tooltip: {
        shared: true,
        backgroundColor: '#ffffff',
        borderColor: '#dde2ea',
        borderRadius: 8,
        shadow: { color: 'rgba(15,42,77,.12)', offsetX: 0, offsetY: 4, width: 12, opacity: 1 },
        style: { color: C.ink, fontSize: '12px' }
      },
      plotOptions: {
        column: { borderRadius: 3, borderWidth: 0 },
        bar: { borderRadius: 3, borderWidth: 0 },
        series: { states: { inactive: { opacity: 1 } } }
      }
    });
  }

  // create (or re-create) a chart in container id
  function mk(id, opts) {
    if (charts[id]) { charts[id].destroy(); delete charts[id]; }
    opts.plotOptions = Highcharts.merge(
      { series: { animation: animate ? { duration: 500 } : false } },
      opts.plotOptions || {}
    );
    charts[id] = Highcharts.chart(id, opts);
  }

  function emptyBox(id, text) {
    if (charts[id]) { charts[id].destroy(); delete charts[id]; }
    document.getElementById(id).innerHTML = '<div class="chart-empty">' + text + '</div>';
  }

  function pickFilter(sel) {
    return function (key) {
      sel.value = (sel.value === key) ? '' : key;   // click again to go back
      load();
    };
  }

  /* ==================== RENDER: KPIs ==================== */
  function setKpi(idVal, idMeter, idSub, cur, prev) {
    const p = pct(cur, prev);
    document.getElementById(idVal).textContent = pctText(p);
    const meter = document.getElementById(idMeter);
    meter.classList.toggle('is-over', p !== null && p >= 100);
    meter.firstElementChild.style.width = (p === null ? 0 : Math.min(p, 100)) + '%';
    document.getElementById(idSub).textContent =
      prev > 0 ? 'Current ' + fmt(cur) + ' of ' + fmt(prev) : 'Current ' + fmt(cur) + ' · no last data';
  }

  function renderKpis() {
    const c = data.totals.cur, p = data.totals.prev;
    setKpi('kAll',   'mAll',   'sAll',   tot(c),  tot(p));
    setKpi('kInit',  'mInit',  'sInit',  init(c), init(p));
    setKpi('kFinal', 'mFinal', 'sFinal', fin(c),  fin(p));
    document.getElementById('kLast').textContent = c.last_scan || '-';
    document.getElementById('sLast').textContent = data.compare
      ? 'Comparing with ' + data.compare
      : 'No history data to compare';
  }

  function statCard(label, value, sub) {
    const d = document.createElement('div');
    d.className = 'kpi plain';
    const s = document.createElement('small'); s.textContent = label;
    const v = document.createElement('strong'); v.textContent = value; v.style.fontSize = '22px';
    const u = document.createElement('span'); u.className = 'sub'; u.textContent = sub;
    d.append(s, v, u);
    return d;
  }

  function hourStats(arr) {
    let best = 0, idx = -1, sum = 0, active = 0;
    arr.forEach((v, i) => { sum += v; if (v > 0) active++; if (v > best) { best = v; idx = i; } });
    return { best, idx, sum, active, avg: active ? sum / active : 0 };
  }

  function renderHourStats() {
    const host = document.getElementById('hrStats');
    host.innerHTML = '';
    const c = hourStats(data.hourly.cur.map(tot));
    const p = hourStats(data.hourly.prev.map(tot));
    const hh = s => s.idx < 0 ? '-' : HOURS[s.idx] + ':00';
    host.append(
      statCard('Peak hour (current)', hh(c), fmt(c.best) + (metric === 'q' ? ' qty' : ' scans')),
      statCard('Peak hour (last)', hh(p), fmt(p.best) + (metric === 'q' ? ' qty' : ' scans')),
      statCard('Active hours', c.active + ' now', p.active + ' last'),
      statCard('Avg per active hour', fmt(c.avg), 'Last: ' + fmt(p.avg))
    );
  }

  /* ==================== RENDER: CHARTS ==================== */
  function hourlyBars(id, height) {
    const series = [
      { name: 'Initial', type: 'column', color: C.init, data: data.hourly.cur.map(o => num(init(o))) },
      { name: 'Final',   type: 'column', color: C.fin,  data: data.hourly.cur.map(o => num(fin(o))) }
    ];
    if (data.compare) {
      series.push({
        name: 'Last inventory', type: 'spline', color: C.lastLine, dashStyle: 'ShortDash', zIndex: 5,
        lineWidth: 2, marker: { radius: 3, symbol: 'circle' },
        data: data.hourly.prev.map(o => num(tot(o)))
      });
    }
    mk(id, {
      chart: { height },
      xAxis: { categories: HOURS, crosshair: { color: 'rgba(9,105,218,.06)' } },
      yAxis: { min: 0, allowDecimals: false },
      legend: { align: 'right', verticalAlign: 'top' },
      plotOptions: { column: { stacking: 'normal', pointPadding: 0.06, groupPadding: 0.08 } },
      tooltip: {
        formatter() {
          const i  = this.points[0].point.index;
          const ci = num(init(data.hourly.cur[i])), cf = num(fin(data.hourly.cur[i])), ct = ci + cf;
          const p  = data.compare ? tot(data.hourly.prev[i]) : null;
          let h = '<b>' + HOURS[i] + ':00</b><br/>';
          h += dot(C.init) + 'Initial: <b>' + fmt(ci) + '</b>' + share(ci, ct) + '<br/>';
          h += dot(C.fin)  + 'Final: <b>'   + fmt(cf) + '</b>' + share(cf, ct) + '<br/>';
          h += 'Total: <b>' + fmt(ct) + '</b>';
          if (p !== null) {
            h += '<br/>' + dot(C.lastLine) + 'Last: <b>' + fmt(p) + '</b>';
            if (p > 0) h += ' &middot; now is <b>' + pctText(ct / p * 100) + '</b> ';
          }
          return h;
        }
      },
      series
    });
  }

  function hourlyCumulative(id, height) {
    const cum = arr => { let a = 0; return arr.map(v => num(a += v)); };
    const series = [{
      name: 'Current', type: 'areaspline', color: C.init, lineWidth: 2.5, fillOpacity: 0.14,
      marker: { enabled: false }, data: cum(data.hourly.cur.map(tot))
    }];
    if (data.compare) {
      series.push({
        name: 'Last inventory', type: 'spline', color: C.lastLine, dashStyle: 'ShortDash',
        lineWidth: 2, marker: { enabled: false }, data: cum(data.hourly.prev.map(tot))
      });
    }
    mk(id, {
      chart: { height },
      xAxis: { categories: HOURS, crosshair: true },
      yAxis: { min: 0, allowDecimals: false },
      legend: { align: 'right', verticalAlign: 'top' },
      tooltip: {
        formatter() {
          const c = this.points[0].y;
          const p = this.points[1] ? this.points[1].y : null;
          let h = '<b>up to ' + HOURS[this.points[0].point.index] + ':59</b><br/>';
          h += dot(C.init) + 'Current: <b>' + fmt(c) + '</b>';
          if (p !== null) {
            h += (p > 0 ? ' &middot; <b>' + pctText(c / p * 100) + '</b> ' : '');
            h += '<br/>' + dot(C.lastLine) + 'Last: <b>' + fmt(p) + '</b>';
          }
          return h;
        }
      },
      series
    });
  }

  function donut(id) {
    const c = data.totals.cur;
    const total = tot(c);
    mk(id, {
      chart: { type: 'pie', height: 320 },
      title: { text: fmt(total), align: 'center', verticalAlign: 'middle', y: -4,
               style: { fontSize: '26px', fontWeight: '600', color: C.ink } },
      subtitle: { text: metric === 'q' ? 'total quantity' : 'total scans', align: 'center', verticalAlign: 'middle', y: 22,
                  style: { fontSize: '12px', color: C.text } },
      tooltip: { shared: false, pointFormat: '<b>{point.y:,.0f}</b> &middot; {point.percentage:.1f}%' },
      legend: { align: 'center', verticalAlign: 'bottom' },
      plotOptions: { pie: { innerSize: '74%', borderWidth: 4, borderColor: '#ffffff', borderRadius: 6,
                            dataLabels: { enabled: false }, showInLegend: true, center: ['50%', '45%'] } },
      series: [{ name: 'Current', data: [
        { name: 'Initial', y: num(init(c)), color: C.init },
        { name: 'Final',   y: num(fin(c)),  color: C.fin }
      ] }]
    });
  }

  // horizontal bars: current vs last
  function compareBars(id, rows, onPick, max) {
    rows = rows.slice(0, max || 12);
    if (!rows.length) { emptyBox(id, 'No data.'); return; }
    const withPrev = Boolean(data.compare);
    const series = [{
      name: 'Current', color: C.cur,
      data: rows.map(r => ({ name: r.k, y: num(tot(r.cur)) })),
      dataLabels: { enabled: true, formatter() { return fmt(this.y); },
                    style: { fontSize: '10px', fontWeight: '500', textOutline: 'none', color: C.ink } }
    }];
    if (withPrev) {
      series.push({ name: 'Last inventory', color: C.last, data: rows.map(r => ({ name: r.k, y: num(tot(r.prev)) })) });
    }
    mk(id, {
      chart: { type: 'bar', height: Math.max(220, 64 + rows.length * (withPrev ? 36 : 26)) },
      xAxis: { categories: rows.map(r => r.k), labels: { style: { color: C.ink, fontSize: '12px', fontWeight: '500' } } },
      yAxis: { min: 0, allowDecimals: false },
      legend: { align: 'right', verticalAlign: 'top' },
      tooltip: {
        formatter() {
          const c = this.points[0].y;
          const p = this.points[1] ? this.points[1].y : null;
          let h = '<b>' + this.points[0].point.name + '</b><br/>';
          h += dot(C.cur) + 'Current: <b>' + fmt(c) + '</b>';
          if (p !== null) {
            h += (p > 0 ? ' &middot; <b>' + pctText(c / p * 100) + '</b> ' : '');
            h += '<br/>' + dot(C.lastLine) + 'Last: <b>' + fmt(p) + '</b>';
          }
          return h;
        }
      },
      plotOptions: {
        bar: { pointPadding: 0.06, groupPadding: 0.12 },
        series: {
          cursor: onPick ? 'pointer' : 'default',
          point: { events: { click() { if (onPick) onPick(this.name); } } }
        }
      },
      series
    });
  }

  // vertical columns: current vs last (ALL rows, card scrolls sideways)
  function compareColumns(id, rows, onPick, max) {
    rows = rows.slice(0, max || rows.length);
    if (!rows.length) { emptyBox(id, 'No data.'); return; }
    const withPrev = Boolean(data.compare);
    const series = [{
      name: 'Current', color: C.cur,
      data: rows.map(r => ({ name: r.k, y: num(tot(r.cur)) })),
      dataLabels: { enabled: true, formatter() { return fmt(this.y); },
                    style: { fontSize: '10px', fontWeight: '500', textOutline: 'none', color: C.ink } }
    }];
    if (withPrev) {
      series.push({ name: 'Last inventory', color: C.last, data: rows.map(r => ({ name: r.k, y: num(tot(r.prev)) })) });
    }

    const box = document.getElementById(id);
const width = Math.max(box.clientWidth, rows.length * (withPrev ? 50 : 35));

    mk(id, {
      chart: { type: 'column', height: 340, width },
      xAxis: {
        categories: rows.map(r => r.k),
        labels: { step: 1, rotation: -45, style: { color: C.ink, fontSize: '11px', fontWeight: '500' } }
      },
      yAxis: { min: 0, allowDecimals: false },
      legend: { align: 'right', verticalAlign: 'top' },
      tooltip: {
        formatter() {
          const c = this.points[0].y;
          const p = this.points[1] ? this.points[1].y : null;
          let h = '<b>' + this.points[0].point.name + '</b><br/>';
          h += dot(C.cur) + 'Current: <b>' + fmt(c) + '</b>';
          if (p !== null) {
            h += (p > 0 ? ' &middot; <b>' + pctText(c / p * 100) + '</b> ' : '');
            h += '<br/>' + dot(C.lastLine) + 'Last: <b>' + fmt(p) + '</b>';
          }
          return h;
        }
      },
      plotOptions: {
        column: { pointPadding: 0.06, groupPadding: 0.12 },
        series: {
          cursor: onPick ? 'pointer' : 'default',
          point: { events: { click() { if (onPick) onPick(this.name); } } }
        }
      },
      series
    });
  }

  // columns: current as %  (100% line)
  function pctColumns(id, rows, onPick, max) {
    rows = rows.slice(0, max || 15);
    if (!rows.length || !data.compare) { emptyBox(id, data.compare ? 'No data.' : 'No history data to compare.'); return; }

    const box = document.getElementById(id);
    const width = Math.max(box.clientWidth, rows.length * 45);

    mk(id, {
      chart: { type: 'column', height: 320, width },
      xAxis: { categories: rows.map(r => r.k), labels: { step: 1, rotation: -45, style: { color: C.ink, fontSize: '11px' } } },
      yAxis: {
        min: 0, labels: { format: '{value}%' },
        plotLines: [{ value: 100, color: C.lastLine, width: 1.5, dashStyle: 'ShortDash', zIndex: 4,
                      label: { text: '100%', align: 'right', style: { color: C.text, fontSize: '10px' } } }]
      },
      legend: { enabled: false },
      tooltip: {
        shared: false,
        formatter() {
          const p = this.point;
          return '<b>' + p.name + '</b><br/>' + pctText(this.y) + ' <br/>' + fmt(p.cur) + ' now / ' + fmt(p.prev) + ' last';
        }
      },
      plotOptions: {
        column: { pointPadding: 0.1, groupPadding: 0.1 },
        series: {
          cursor: onPick ? 'pointer' : 'default',
          zones: [{ value: 100, color: C.cur }, { color: C.over }],
          point: { events: { click() { if (onPick) onPick(this.name); } } }
        }
      },
      series: [{
        name: '% ',
        data: rows.map(r => {
          const c = tot(r.cur), p = tot(r.prev);
          return { name: r.k, y: p > 0 ? num(c / p * 100) : null, cur: c, prev: p };
        }),
        dataLabels: { enabled: true, formatter() { return this.y === null ? '' : Math.round(this.y) + '%'; },
                      style: { fontSize: '10px', fontWeight: '500', textOutline: 'none', color: C.ink } }
      }]
    });
  }
  // horizontal bars: current as % (100% line)
  function pctBars(id, rows, onPick, max) {
    rows = rows.slice(0, max || rows.length);
    if (!rows.length || !data.compare) { emptyBox(id, data.compare ? 'No data.' : 'No history data to compare.'); return; }
    mk(id, {
      chart: { type: 'bar', height: Math.max(220, 64 + rows.length * 26) },
      xAxis: { categories: rows.map(r => r.k), labels: { style: { color: C.ink, fontSize: '12px', fontWeight: '500' } } },
      yAxis: {
        min: 0, labels: { format: '{value}%' },
        plotLines: [{ value: 100, color: C.lastLine, width: 1.5, dashStyle: 'ShortDash', zIndex: 4 }]
      },
      legend: { enabled: false },
      tooltip: {
        shared: false,
        formatter() {
          const p = this.point;
          return '<b>' + p.name + '</b><br/>' + pctText(this.y) + '<br/>' + fmt(p.cur) + ' now / ' + fmt(p.prev) + ' last';
        }
      },
      plotOptions: {
        bar: { pointPadding: 0.1, groupPadding: 0.1 },
        series: {
          cursor: onPick ? 'pointer' : 'default',
          zones: [{ value: 100, color: C.cur }, { color: C.over }],
          point: { events: { click() { if (onPick) onPick(this.name); } } }
        }
      },
      series: [{
        name: '% ',
        data: rows.map(r => {
          const c = tot(r.cur), p = tot(r.prev);
          return { name: r.k, y: p > 0 ? num(c / p * 100) : null, cur: c, prev: p };
        }),
        dataLabels: { enabled: true, formatter() { return this.y === null ? '' : Math.round(this.y) + '%'; },
                      style: { fontSize: '10px', fontWeight: '500', textOutline: 'none', color: C.ink } }
      }]
    });
  }
  // horizontal stacked Initial / Final (current)
  function stackedBars(id, rows, onPick, max) {
    rows = rows.slice().sort((a, b) => tot(b.cur) - tot(a.cur)).slice(0, max || 12);
    if (!rows.length) { emptyBox(id, 'No data.'); return; }
    mk(id, {
      chart: { type: 'bar', height: Math.max(220, 80 + rows.length * 28) },
      xAxis: { categories: rows.map(r => r.k), labels: { style: { color: C.ink, fontSize: '12px', fontWeight: '500' } } },
      yAxis: { min: 0, allowDecimals: false,
               stackLabels: { enabled: true, formatter() { return fmt(this.total); },
                              style: { fontSize: '10px', fontWeight: '500', textOutline: 'none', color: C.text } } },
      legend: { align: 'right', verticalAlign: 'top' },
      tooltip: {
        formatter() {
          const i = this.points[0].y, f = this.points[1] ? this.points[1].y : 0, t = i + f;
          return '<b>' + this.x + '</b><br/>'
            + dot(C.init) + 'Initial: <b>' + fmt(i) + '</b>' + share(i, t) + '<br/>'
            + dot(C.fin)  + 'Final: <b>'   + fmt(f) + '</b>' + share(f, t) + '<br/>'
            + 'Total: <b>' + fmt(t) + '</b>';
        }
      },
      plotOptions: {
        bar: { stacking: 'normal', pointPadding: 0.1, groupPadding: 0.1 },
        series: {
          cursor: onPick ? 'pointer' : 'default',
          point: { events: { click() { if (onPick) onPick(this.category); } } }
        }
      },
      series: [
        { name: 'Initial', color: C.init, data: rows.map(r => num(init(r.cur))) },
        { name: 'Final',   color: C.fin,  data: rows.map(r => num(fin(r.cur))) }
      ]
    });
  }

  function historyDaily(id) {
    const days = data.daily || [];
    if (!days.length) { emptyBox(id, 'No history data.'); return; }
    const cats = days.map(d => d.d).concat(['Current']);
    const c = data.totals.cur;
    mk(id, {
      chart: { type: 'column', height: 340 },
      xAxis: { categories: cats, crosshair: true, labels: { rotation: -45, style: { color: C.text, fontSize: '11px' } } },
      yAxis: { min: 0, allowDecimals: false,
               stackLabels: { enabled: days.length <= 14, formatter() { return fmt(this.total); },
                              style: { fontSize: '10px', fontWeight: '500', textOutline: 'none', color: C.text } } },
      legend: { align: 'right', verticalAlign: 'top' },
      tooltip: {
        formatter() {
          const i = this.points[0].y, f = this.points[1] ? this.points[1].y : 0, t = i + f;
          return '<b>' + this.x + '</b><br/>'
            + dot(C.init) + 'Initial: <b>' + fmt(i) + '</b>' + share(i, t) + '<br/>'
            + dot(C.fin)  + 'Final: <b>'   + fmt(f) + '</b>' + share(f, t) + '<br/>'
            + 'Total: <b>' + fmt(t) + '</b>';
        }
      },
      plotOptions: { column: { stacking: 'normal', pointPadding: 0.06, groupPadding: 0.1 } },
      series: [
        { name: 'Initial', color: C.init, data: days.map(d => num(init(d))).concat([num(init(c))]) },
        { name: 'Final',   color: C.fin,  data: days.map(d => num(fin(d))).concat([num(fin(c))]) }
      ]
    });
  }

  function historyPct(id) {
    const days = data.daily || [];
    if (!days.length) { emptyBox(id, 'No history data.'); return; }
    const cur = tot(data.totals.cur);
    mk(id, {
      chart: { type: 'column', height: 300 },
      xAxis: { categories: days.map(d => d.d), labels: { rotation: -45, style: { color: C.text, fontSize: '11px' } } },
      yAxis: {
        min: 0, labels: { format: '{value}%' },
        plotLines: [{ value: 100, color: C.lastLine, width: 1.5, dashStyle: 'ShortDash', zIndex: 4,
                      label: { text: '100%', align: 'right', style: { color: C.text, fontSize: '10px' } } }]
      },
      legend: { enabled: false },
      tooltip: {
        shared: false,
        formatter() {
          const p = this.point;
          return '<b>' + p.name + '</b><br/>' + pctText(this.y) + ' of that day<br/>' + fmt(cur) + ' now / ' + fmt(p.prev) + ' then';
        }
      },
      plotOptions: { column: { pointPadding: 0.1, groupPadding: 0.1 },
                     series: { zones: [{ value: 100, color: C.cur }, { color: C.over }] } },
      series: [{
        name: '% of that day',
        data: days.map(d => {
          const p = tot(d);
          return { name: d.d, y: p > 0 ? num(cur / p * 100) : null, prev: p };
        })
      }]
    });
  }

  /* ==================== ACTIVE FILTER CHIPS ==================== */
  function renderChips() {
    const host = document.getElementById('chips');
    host.innerHTML = '';
    const items = [];
    if (selSection.value)  items.push(['Section: ' + selSection.value,   () => { selSection.value = ''; }]);
    if (selLocation.value) items.push(['Location: ' + selLocation.value, () => { selLocation.value = ''; }]);
    if (type) items.push(['Type: ' + type, () => {
      type = '';
      document.querySelectorAll('#segType button').forEach(x => x.classList.toggle('active', x.dataset.type === ''));
    }]);
    if (selCompare.value)  items.push(['Compare: ' + selCompare.value,   () => { selCompare.value = ''; }]);
    if (!items.length) return;

    items.forEach(([label, clear]) => {
      const chip = document.createElement('span');
      chip.className = 'chip';
      chip.append(document.createTextNode(label));
      const b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('aria-label', 'Remove filter ' + label);
      b.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>';
      b.addEventListener('click', () => { clear(); load(); });
      chip.appendChild(b);
      host.appendChild(chip);
    });

    if (items.length > 1) {
      const all = document.createElement('button');
      all.type = 'button'; all.className = 'chips-clear'; all.textContent = 'Clear all';
      all.addEventListener('click', () => document.getElementById('btnReset').click());
      host.appendChild(all);
    }
  }

  /* ==================== RENDER: TABS ==================== */
   function renderTab() {
    if (!data) return;
    renderChips();
    if (!window.Highcharts) { setMsg('Highcharts could not be loaded.', true); return; }

    const pickSec = pickFilter(selSection), pickLoc = pickFilter(selLocation);

    // no Section selected = top 20 locations, Section selected = all of its locations
    const locMax = selSection.value ? 1000 : 20;

    if (tab === 'overview') {
      renderKpis();
      hourlyBars('ovHourly', 320);
      donut('ovDonut');
      compareBars('ovSection',  data.by_section,  pickSec, 1000);
      compareBars('ovLocation', data.by_location, pickLoc, locMax);
    } else if (tab === 'hourly') {
      renderHourStats();
      hourlyBars('hrBars', 340);
      hourlyCumulative('hrCum', 320);
    } else if (tab === 'breakdown') {
      pctBars('bdSecPct', data.by_section,  pickSec, 1000);
      pctBars('bdLocPct', data.by_location, pickLoc, locMax);
      stackedBars('bdSecStack', data.by_section,  pickSec, 1000);
      stackedBars('bdLocStack', data.by_location, pickLoc, locMax);
    } else if (tab === 'activity') {
      document.getElementById('acItemTitle').textContent = 'Top ' + (data.item_label || 'items').toLowerCase() + 's';
      compareBars('acDevice', data.by_device, null, 10);
      compareBars('acItem',   data.by_item,   null, 10);
    } else if (tab === 'history') {
      historyDaily('hsDaily');
      historyPct('hsPct');
    }
  }
  /* ==================== EVENTS ==================== */
  document.getElementById('tabs').addEventListener('click', function (e) {
    const b = e.target.closest('button[data-tab]');
    if (!b || b.dataset.tab === tab) return;
    this.querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b));
    tab = b.dataset.tab;
    document.querySelectorAll('.dash-panel').forEach(p => p.classList.toggle('active', p.id === 'p-' + tab));
    animate = true;
    renderTab();
  });

  document.getElementById('segSource').addEventListener('click', async function (e) {
    const b = e.target.closest('button[data-source]');
    if (!b || b.dataset.source === source || busy) return;
    this.querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b));
    source = b.dataset.source;
    await loadFilters();
    load();
  });

  document.getElementById('segType').addEventListener('click', function (e) {
    const b = e.target.closest('button[data-type]');
    if (!b) return;
    this.querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b));
    type = b.dataset.type;
    load();
  });

  document.getElementById('segMetric').addEventListener('click', function (e) {
    const b = e.target.closest('button[data-metric]');
    if (!b) return;
    this.querySelectorAll('button').forEach(x => x.classList.toggle('active', x === b));
    metric = b.dataset.metric;
    animate = true;
    renderTab();
  });

  /* ==================== SEARCH / FILTER ==================== */
  selSection.addEventListener('change',  () => load());
  selLocation.addEventListener('change', () => load());
  selCompare.addEventListener('change',  () => load());

  document.getElementById('btnReset').addEventListener('click', function () {
    type = '';
    document.querySelectorAll('#segType button').forEach(x => x.classList.toggle('active', x.dataset.type === ''));
    selSection.value = '';
    selLocation.value = '';
    selCompare.value = '';
    load();
  });

  /* ==================== INIT ==================== */
  if (window.Highcharts) setupHighcharts();
  else setMsg('Highcharts could not be loaded. Check internet access or put highcharts.js in dist/js/.', true);

  // live feel: refresh every minute while the tab is visible
  setInterval(() => { if (!document.hidden) load(true); }, 60000);

  loadFilters().then(() => load());
})();
</script>

<?php include __DIR__ . '/reusable/footer.php'; ?>
</body>
</html>
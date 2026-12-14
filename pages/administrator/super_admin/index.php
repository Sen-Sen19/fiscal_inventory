<?php
$navBase      = '../../../';
$allowedRoles = ['Super Admin'];
require __DIR__ . '/../../../reusable/auth.php';

$pageTitle = 'Super Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Account Management | Furukawa Automotive Systems Lima Philippines, Inc.</title>
<link rel="icon" href="../../../dist/img/acc_inventory.png">
<link rel="stylesheet" href="../../../reusable/css/main.css">
<style>
  /* ==================== LAYOUT ==================== */
  main { padding: 28px 40px 56px; }

  #acctBody tr.acct-row { cursor: pointer; }
  #acctBody tr.acct-row:focus-visible { outline: none; box-shadow: inset 0 0 0 2px var(--focus-ring, #0969da); }

  /* ==================== OVERLAY + CONTAINER ==================== */
  .acct-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 12px;
    background: rgba(15, 42, 77, .5);
  }

  .acct-modal-overlay.active {
    display: flex;
    animation: acctFadeIn .18s ease-out;
  }

  .acct-modal {
    display: flex;
    flex-direction: column;
    width: 100%;
    max-width: 520px;
    max-height: 92vh;
    overflow: hidden;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: 0 24px 64px rgba(15, 42, 77, .25);
  }

  .acct-modal form {
    display: flex;
    flex-direction: column;
    min-height: 0;
    flex: 1;
  }

  /* ==================== HEADER ==================== */
  .acct-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 24px;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
  }

  .acct-modal-header .page-title { margin: 0; }

  .acct-modal-close {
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

  .acct-modal-close:hover { background: var(--surface-alt); color: var(--text); }
  .acct-modal-close:focus-visible { outline: none; box-shadow: var(--focus-ring); }

  .acct-modal svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
  }

  /* ==================== BODY ==================== */
  .acct-modal-body {
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex: 1;
    min-height: 0;
    padding: 20px 24px;
    overflow-y: auto;
  }

  .acct-modal .hint { font-size: 12px; color: var(--muted); }

  .acct-modal .nexus-form-control:disabled,
  .acct-modal .nexus-form-control[readonly] {
    background: var(--surface-alt);
    color: var(--muted-light);
    cursor: not-allowed;
  }

  .emp-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px 16px;
    padding: 14px;
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    background: var(--surface-alt);
  }
  .emp-info .full { grid-column: 1 / -1; }
  .emp-info small {
    display: block;
    font-size: 11px;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: .04em;
  }
  .emp-info span { font-size: 14px; font-weight: 500; color: var(--text); word-break: break-word; }

  .acct-err { font-size: 12px; color: #cf222e; margin: 0; }
  .acct-err:empty { display: none; }

  /* ==================== FOOTER ==================== */
  .acct-modal-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    padding: 12px 24px;
    background: var(--surface-alt);
    border-top: 1px solid var(--border);
    flex-shrink: 0;
  }

  .acct-modal-footer #btnDelete { margin-right: auto; color: #cf222e; }
  .acct-modal-footer #btnDelete:hover { background: rgba(207, 34, 46, .08); }
  .acct-modal-footer #btnDelete.confirm { background: #cf222e; border-color: #cf222e; color: #fff; }

  /* ==================== MOTION ==================== */
  @keyframes acctFadeIn { from { opacity: 0; } to { opacity: 1; } }

  @keyframes acctBounce {
    0%   { transform: scale(1); }
    25%  { transform: scale(.98); }
    50%  { transform: scale(1.015); }
    75%  { transform: scale(.995); }
    100% { transform: scale(1); }
  }
  .acct-modal.bounce { animation: acctBounce .35s ease; }

  @media (prefers-reduced-motion: reduce) {
    .acct-modal-overlay.active,
    .acct-modal.bounce { animation: none; }
  }

  /* ==================== RESPONSIVE ==================== */
  @media (max-width: 700px) {
    main { padding: 20px 16px 40px; }
    .acct-modal-overlay { padding: 8px; }
    .emp-info { grid-template-columns: 1fr; }
    .acct-modal-header,
    .acct-modal-body,
    .acct-modal-footer { padding-left: 16px; padding-right: 16px; }
  }
</style>
</head>
<body class="page-fit">

<?php include __DIR__ . '/../../../reusable/admin_nav.php'; ?>

<main>
  <div class="page-head">
    <h1 class="page-title">Account Management</h1>
    <p class="page-subtitle">Manage Admin and Super Admin accounts. Click a row to update or delete.</p>
  </div>

  <form class="nexus-toolbar" id="searchForm" role="search" autocomplete="off">
    <div class="nexus-field">
      <label for="q">Search</label>
      <div class="nexus-search">
        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
        <input type="text" id="q" class="nexus-form-control" placeholder="Employee no. or name">
      </div>
    </div>

    <button type="submit" class="btn nexus-btn-primary" id="btnSearch">
      <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
      Search
    </button>

    <button type="button" class="btn nexus-btn-primary nexus-btn-wide" id="btnAdd">
      <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
      Add Account
    </button>

    <span class="nexus-toolbar-count" id="acctCount"></span>
  </form>

  <p class="insp-msg" id="acctMsg" role="status" aria-live="polite"></p>

  <div class="nexus-card">
    <div class="nexus-table-scroll" id="acctScroll">
      <table class="nexus-table">
        <thead>
          <tr>
            <th>Employee No.</th>
            <th>Full Name</th>
            <th>Department</th>
            <th>Section</th>
            <th>Position</th>
            <th>Role</th>
            <th>IP Address</th>
            <th>Last Active</th>
          </tr>
        </thead>
        <tbody id="acctBody">
          <tr><td colspan="8"><div class="nexus-state">Loading...</div></td></tr>
        </tbody>
      </table>

      <div class="scroll-sentinel" id="scrollSentinel" aria-hidden="true"></div>
    </div>
  </div>
</main>

<!-- ==================== ACCOUNT MODAL ==================== -->
<div class="acct-modal-overlay" id="acctModal">
  <div class="acct-modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
    <form id="acctForm" autocomplete="off">

      <!-- HEADER -->
      <div class="acct-modal-header">
        <h2 class="page-title" id="modalTitle">Add Account</h2>
        <button type="button" class="acct-modal-close" id="closeAcctModal" aria-label="Close">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
      </div>

      <!-- BODY -->
      <div class="acct-modal-body">
        <div class="nexus-field">
          <label for="fEmp">Employee No.</label>
          <input type="text" id="fEmp" class="nexus-form-control" maxlength="30" required>
        </div>

        <div class="emp-info" id="empInfo">
          <div class="full"><small>Full Name</small><span id="iName">-</span></div>
          <div><small>Department</small><span id="iDept">-</span></div>
          <div><small>Section</small><span id="iSection">-</span></div>
          <div class="full"><small>Position</small><span id="iPosition">-</span></div>
        </div>

        <div class="nexus-field">
          <label for="fRole">Role</label>
          <select id="fRole" class="nexus-form-control">
            <option value="Admin">Admin</option>
            <option value="Super Admin">Super Admin</option>
          </select>
        </div>

        <div class="nexus-field">
          <label for="fPass">Password</label>
          <input type="password" id="fPass" class="nexus-form-control" autocomplete="new-password">
          <span class="hint" id="passHint"></span>
        </div>

        <p class="acct-err" id="formErr" role="alert"></p>
      </div>

      <!-- FOOTER -->
      <div class="acct-modal-footer">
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
  const API = '../../../api/admin/accounts.php';

  const body      = document.getElementById('acctBody');
  const scrollEl  = document.getElementById('acctScroll');
  const sentinel  = document.getElementById('scrollSentinel');
  const countEl   = document.getElementById('acctCount');
  const msgEl     = document.getElementById('acctMsg');
  const btnSearch = document.getElementById('btnSearch');
  const overlay   = document.getElementById('acctModal');
  const dialog    = overlay.querySelector('.acct-modal');
  const form      = document.getElementById('acctForm');
  const formErr   = document.getElementById('formErr');
  const btnSave   = document.getElementById('btnSave');
  const btnDel    = document.getElementById('btnDelete');
  const f = {
    emp:  document.getElementById('fEmp'),
    role: document.getElementById('fRole'),
    pass: document.getElementById('fPass')
  };
  const info = {
    name:     document.getElementById('iName'),
    dept:     document.getElementById('iDept'),
    section:  document.getElementById('iSection'),
    position: document.getElementById('iPosition')
  };

  let editingId = null;
  let lookupTimer = null;
  let lookupSeq = 0;
  let deleteArmed = false;

  let filters = null;   // filters used by the last search
  let loaded = 0;       // rows currently in the table
  let total = 0;        // all rows matching the filters (from the server)
  let hasMore = false;  // is there another page on the server?
  let busy = false;

  function setMsg(t, err) {
    msgEl.textContent = t;
    msgEl.classList.toggle('is-error', Boolean(err));
  }

  function showState(text) {
    body.innerHTML = '';
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = 8;
    const d = document.createElement('div');
    d.className = 'nexus-state';
    d.textContent = text;
    td.appendChild(d); tr.appendChild(td); body.appendChild(tr);
  }

  function cell(content) {
    const td = document.createElement('td');
    if (content instanceof Node) td.appendChild(content);
    else td.textContent = content ?? '';
    return td;
  }

  function badge(text) {
    if (!text) return '';
    const s = document.createElement('span');
    s.className = 'insp-badge';
    s.textContent = text;
    return s;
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

  // ==================== LIST + LAZY SCROLL ====================
  function appendRows(rows) {
    const frag = document.createDocumentFragment();
    rows.forEach(r => {
      const tr = document.createElement('tr');
      tr.className = 'acct-row';
      tr.tabIndex = 0;
      tr.append(
        cell(r.emp_no), cell(r.full_name), cell(r.dept), cell(r.section),
        cell(r.position), cell(badge(r.role)),
        cell(r.ip_address), cell(r.last_active)
      );
      tr.addEventListener('click', () => openModal(r));
      tr.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openModal(r); }
      });
      frag.appendChild(tr);
    });
    body.appendChild(frag);
  }

  function updateCount() {
    countEl.textContent = total.toLocaleString() + (total === 1 ? ' account' : ' accounts');
  }

  function fetchPage(offset) {
    return api('GET', null, { q: filters.q, offset });   // { rows, has_more, total }
  }

  // The marker sits at the bottom of the table box. When it comes into view
  // (200px early), load the next 100.
  const observer = new IntersectionObserver(function (entries) {
    if (entries.some(e => e.isIntersecting)) loadMore();
  }, { root: scrollEl, rootMargin: '0px 0px 200px 0px' });

  // Observing again makes the browser re-check right away (needed when the
  // new rows still don't fill the box).
  function rearm() {
    observer.unobserve(sentinel);
    if (hasMore) observer.observe(sentinel);
  }

  // Search / reload: start over from the newest accounts
  async function search() {
    if (busy) return;
    busy = true;

    filters = { q: document.getElementById('q').value.trim() };

    btnSearch.disabled = true;
    observer.unobserve(sentinel);
    sentinel.textContent = '';
    countEl.textContent = '';
    showState('Loading...');
    loaded = 0;
    total = 0;
    hasMore = false;
    scrollEl.scrollTop = 0;

    try {
      const data = await fetchPage(0);

      if (!data.rows.length) {
        showState('No accounts found.');
        return;
      }

      body.innerHTML = '';
      appendRows(data.rows);
      loaded = data.rows.length;
      total = data.total;
      hasMore = data.has_more;
      updateCount();
    } catch (err) {
      console.error('Search failed:', err);
      showState('Failed to load accounts. Please try again.');
    } finally {
      btnSearch.disabled = false;
      busy = false;
      rearm();
    }
  }

  // Called by the observer: append the next 100 below
  async function loadMore() {
    if (busy || !filters || !hasMore) return;
    busy = true;
    sentinel.textContent = 'Loading more...';

    try {
      const data = await fetchPage(loaded);
      appendRows(data.rows);
      loaded += data.rows.length;
      hasMore = data.has_more;
      updateCount();
      sentinel.textContent = '';
    } catch (err) {
      console.error('Load more failed:', err);
      sentinel.textContent = 'Could not load more. Scroll up and down to retry.';
    } finally {
      busy = false;
      rearm();
    }
  }

  // ==================== EMPLOYEE INFO ====================
  function fillInfo(e) {
    info.name.textContent     = (e && e.full_name) || '-';
    info.dept.textContent     = (e && e.dept)      || '-';
    info.section.textContent  = (e && e.section)   || '-';
    info.position.textContent = (e && e.position)  || '-';
  }

  async function lookupEmployee() {
    const emp = f.emp.value.trim();
    const seq = ++lookupSeq;
    if (!emp) { fillInfo(null); return; }

    try {
      const data = await api('GET', null, { lookup: emp });
      if (seq !== lookupSeq) return;
      fillInfo(data.employee);
      formErr.textContent = data.employee ? '' : 'Employee no. not found in employee records.';
    } catch (err) {
      if (seq !== lookupSeq) return;
      fillInfo(null);
      formErr.textContent = 'Could not look up employee.';
    }
  }

  f.emp.addEventListener('input', function () {
    if (editingId) return;
    clearTimeout(lookupTimer);
    lookupTimer = setTimeout(lookupEmployee, 350);
  });

  // ==================== OPEN / CLOSE ====================
  function disarmDelete() {
    deleteArmed = false;
    btnDel.textContent = 'Delete';
    btnDel.classList.remove('confirm');
  }

  function openModal(row) {
    editingId = row ? row.id : null;
    disarmDelete();

    document.getElementById('modalTitle').textContent = row ? 'Account Details' : 'Add Account';
    btnSave.textContent = row ? 'Update' : 'Save';
    btnDel.hidden = !row;

    f.emp.value    = row ? row.emp_no : '';
    f.emp.readOnly = Boolean(row);
    f.role.value   = row ? row.role : 'Admin';
    f.pass.value   = '';
    f.pass.required = !row;
    document.getElementById('passHint').textContent =
      row ? 'Leave blank to keep the current password.' : 'At least 6 characters.';
    formErr.textContent = '';

    fillInfo(row);
    overlay.classList.add('active');
    setTimeout(() => (row ? f.role : f.emp).focus(), 100);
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

  document.getElementById('closeAcctModal').addEventListener('click', closeModal);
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
      await api('DELETE', { id: editingId });
      closeModal();
      setMsg('Account deleted.', false);
      search();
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
      emp_no: f.emp.value.trim(),
      role: f.role.value,
      password: f.pass.value
    };

    try {
      const wasEdit = Boolean(editingId);
      if (wasEdit) await api('PUT', { ...payload, id: editingId });
      else         await api('POST', payload);
      closeModal();
      setMsg(wasEdit ? 'Account updated.' : 'Account created.', false);
      search();
    } catch (err) {
      formErr.textContent = err.message || 'Save failed.';
    } finally {
      btnSave.disabled = false;
    }
  });

  document.getElementById('searchForm').addEventListener('submit', e => { e.preventDefault(); setMsg(''); search(); });
  document.getElementById('btnAdd').addEventListener('click', () => openModal(null));

  search();
})();
</script>

<?php include __DIR__ . '/../../../reusable/footer.php'; ?>
</body>
</html>
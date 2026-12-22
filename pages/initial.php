<?php
// ---------------------------------------------------------------
// Initial Inventory
// ---------------------------------------------------------------
$pageTitle = 'Initial Inventory';
$backUrl   = '../index.php';
$navBase   = '../';
$footerSystem = 'Initial Inventory';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?> | Furukawa Automotive Systems Lima Philippines, Inc.</title>
<link rel="icon" href="../dist/img/acc_inventory.png">
<link rel="stylesheet" href="../reusable/css/main.css">
<style>
  /* ==================== LAYOUT ==================== */
  main { padding: 28px 40px 56px; }

  /* ==================== RESPONSIVE ==================== */
  @media (max-width: 700px) {
    main { padding: 20px 16px 40px; }
  }
</style>
</head>
<body class="page-fit">

<?php include __DIR__ . '/../reusable/top_nav.php'; ?>

<main>
  <div class="page-head">
    <h1 class="page-title">Initial Inventory</h1>
    <p class="page-subtitle">Search parts by code and add new inventory records.</p>
  </div>

  <form class="nexus-toolbar" id="searchForm" role="search" autocomplete="off">
    <div class="nexus-field">
      <label for="sectionFilter">Section</label>
      <select id="sectionFilter" name="section" class="nexus-form-control">
        <option value="">Choose Section...</option>
      </select>
    </div>

    <div class="nexus-field">
      <label for="locationFilter">Location</label>
      <select id="locationFilter" name="location" class="nexus-form-control">
        <option value="">Choose Location...</option>
      </select>
    </div>

    <div class="nexus-field">
      <label for="partsCode">Parts code</label>
      <div class="nexus-search">
        <svg viewBox="0 0 24 24">
          <circle cx="11" cy="11" r="7"/>
          <path d="M21 21l-4.3-4.3"/>
        </svg>
        <input type="text" id="partsCode" name="partscode"
          class="nexus-form-control" placeholder="Search parts code">
      </div>
    </div>

    <button type="submit" class="btn nexus-btn-primary" id="btnSearch">
      <svg viewBox="0 0 24 24">
        <circle cx="11" cy="11" r="7"/>
        <path d="M21 21l-4.3-4.3"/>
      </svg>
      Search
    </button>

    <button type="button" class="btn nexus-btn-primary nexus-btn-wide" id="btnAdd">
      <svg viewBox="0 0 24 24">
        <path d="M12 5v14M5 12h14"/>
      </svg>
      Add
    </button>
        <button type="button" class="btn nexus-btn-primary nexus-btn-wide" id="btnExport">
      <svg viewBox="0 0 24 24">
        <path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>
      </svg>
      Export
    </button>

    <span class="nexus-toolbar-count" id="inspCount"></span>
  </form>

      <div class="prog" id="prog">
    <span class="prog-label">Progress</span>
    <span id="progScope">All sections</span>
    <span class="insp-badge prog-pct" id="progPct">—</span>
  </div>
  <p class="insp-msg" id="inspMsg" role="status" aria-live="polite"></p>

  <div class="nexus-card">
    <div class="nexus-table-scroll" id="inspScroll">
      <table class="nexus-table">
        <thead>
          <tr>
            <th>Inventory Tag</th>
            <th>Section</th>
            <th>Location</th>
            <th>Part Code</th>
            <th>Part Name</th>
            <th>Length</th>
            <th>Kanban Count</th>
            <th>Verified Count</th>
            <th>Kanban No.</th>
          </tr>
        </thead>
        <tbody id="inspTableBody">
          <tr>
            <td colspan="9">
              <div class="nexus-state" id="inspState">
                Enter a parts code and press Search.
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <div class="scroll-sentinel" id="scrollSentinel" aria-hidden="true"></div>
    </div>
  </div>
</main>

<?php include __DIR__ . '/../modals/parts.php'; ?>

<!-- ==================== SECTION / LOCATION FILTERS ==================== -->
<script>
(function () {
  const sectionFilter  = document.getElementById('sectionFilter');
  const locationFilter = document.getElementById('locationFilter');

  // reuse the type and endpoint the modal already carries
  const { type, endpoint } = document.getElementById('partsModal').dataset;

  let lineRows = [];

  function fillSelect(select, values, placeholder) {
    select.innerHTML = '';
    select.add(new Option(placeholder, ''));
    values.forEach(v => select.add(new Option(v, v)));
  }

  function renderSections() {
    const sections = [...new Set(lineRows.map(r => r.section))];
    fillSelect(sectionFilter, sections, 'Choose Section...');
    renderLocations();
  }

  function renderLocations() {
    const section = sectionFilter.value;
    const locations = lineRows
      .filter(r => r.section === section)
      .map(r => r.location);

    fillSelect(locationFilter, [...new Set(locations)], 'Choose Location...');
    locationFilter.disabled = !section;
  }

  async function loadLineOptions() {
    try {
      const res = await fetch(`${endpoint}?type=${encodeURIComponent(type)}`);
      if (!res.ok) throw new Error(res.status);
      lineRows = await res.json();
    } catch (err) {
      console.error('Failed to load sections/locations:', err);
      lineRows = [];
    }
    renderSections();
  }

  sectionFilter.addEventListener('change', renderLocations);

  loadLineOptions(); // populate on page load
})();
</script>

<!-- ==================== SEARCH, LAZY SCROLL, EDIT ==================== -->
<script>
(function () {
  const form      = document.getElementById('searchForm');
  const tbody     = document.getElementById('inspTableBody');
  const countEl   = document.getElementById('inspCount');
  const msgEl     = document.getElementById('inspMsg');
  const btnSearch = document.getElementById('btnSearch');
  const scrollEl  = document.getElementById('inspScroll');
  const sentinel  = document.getElementById('scrollSentinel');

  const { type, updateEndpoint } = document.getElementById('partsModal').dataset;
  const searchEndpoint = '<?= htmlspecialchars($navBase) ?>api/user/search_parts.php';

  let filters = null;   // filters used by the last Search click
  let loaded = 0;       // rows currently in the table
  let total = 0;        // all rows matching the filters (from the server)
  let hasMore = false;  // is there another page on the server?
  let busy = false;

  function setMsg(text, isError) {
    msgEl.textContent = text;
    msgEl.classList.toggle('is-error', Boolean(isError));
  }

  function showState(text) {
    tbody.innerHTML = '';
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = 9;
    const div = document.createElement('div');
    div.className = 'nexus-state';
    div.textContent = text;
    td.appendChild(div);
    tr.appendChild(td);
    tbody.appendChild(tr);
  }

  function numberInput(value, label, placeholder) {
    const input = document.createElement('input');
    input.type = 'number';
    input.min = '0';
    input.step = 'any';
    input.value = value ?? '';
    input.placeholder = placeholder;
    input.className = 'nexus-form-control insp-input';
    input.setAttribute('aria-label', label);
    // Enter commits the value (blur fires the change event)
    input.addEventListener('keydown', e => {
      if (e.key === 'Enter') { e.preventDefault(); input.blur(); }
    });
    return input;
  }

  function cell(content) {
    const td = document.createElement('td');
    if (content instanceof Node) td.appendChild(content);
    else td.textContent = content ?? '';
    return td;
  }

  function badge(text) {
    if (!text) return '';
    const span = document.createElement('span');
    span.className = 'insp-badge';
    span.textContent = text; // textContent, so DB values can't inject markup
    return span;
  }

  // Edited Length / Verified Count -> save. On any problem the fields go back
  // to the last saved values, so the screen never shows what isn't in the database.
  async function updateRow(tr, st) {
    const { r, lengthInput, verifiedInput, saved } = st;

    const verified = Number(verifiedInput.value);
    const length = lengthInput.value === '' ? null : Number(lengthInput.value);

    const restore = function (message) {
      verifiedInput.value = saved.verified ?? '';
      lengthInput.value = saved.length ?? '';
      setMsg(message, true);
    };

    if (verifiedInput.value === '' || !Number.isFinite(verified) || verified < 0) {
      restore('Verified count must be a number, 0 or more.');
      return;
    }
    if (length !== null && (!Number.isFinite(length) || length < 0)) {
      restore('Length must be a number, 0 or more, or empty for None.');
      return;
    }
    if (verified === saved.verified && length === saved.length) return; // nothing changed

    lengthInput.disabled = verifiedInput.disabled = true;

    try {
      const res = await fetch(updateEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          type,
          kanban_qr: r.kanban_qr,
          section: r.section,
          location: r.location,
          verified_qty: verified,
          length
        })
      });
      const data = await res.json().catch(() => ({}));
     if (!res.ok || data.ok !== true) throw new Error(data.error || res.status);

      saved.verified = verified;
      saved.length = length;
      tr.classList.remove('is-saved');
      void tr.offsetWidth; // restart the animation
      tr.classList.add('is-saved');
      setMsg('Updated ' + r.partscode + '.', false);
    } catch (err) {
      console.error('Update failed:', err);
      restore('Update failed. The previous value was restored.');
    } finally {
      lengthInput.disabled = verifiedInput.disabled = false;
    }
  }

  function appendRows(rows) {
    const frag = document.createDocumentFragment();

    rows.forEach(r => {
      const lengthInput   = numberInput(r.length, 'Length for ' + r.partscode, 'None');
      const verifiedInput = numberInput(r.verified_qty, 'Verified count for ' + r.partscode, '');

      const st = {
        r, lengthInput, verifiedInput,
        saved: { length: r.length ?? null, verified: r.verified_qty ?? null }
      };

      const tr = document.createElement('tr');
      lengthInput.addEventListener('change', () => updateRow(tr, st));
      verifiedInput.addEventListener('change', () => updateRow(tr, st));

      tr.append(
        cell(r.id),                 // Inventory Tag
        cell(r.section),
        cell(r.location),
        cell(badge(r.partscode)),   // Part Code as a badge
        cell(r.partsname),
        cell(lengthInput),          // Length: editable, empty = None
        cell(r.quantity),           // Physical Count
        cell(verifiedInput),        // Verified Count: editable
        cell(r.kanban_number)
      );
      frag.appendChild(tr);
    });

    tbody.appendChild(frag);
  }

  function updateCount() {
    countEl.textContent = total.toLocaleString() + (total === 1 ? ' record' : ' records');
  }

  async function fetchPage(offset) {
    const params = new URLSearchParams({ ...filters, offset });
    const res = await fetch(`${searchEndpoint}?${params}`);
    if (!res.ok) throw new Error(res.status);
    return res.json(); // { rows, has_more, total }
  }

  // ---------- lazy scroll ----------
  // The marker sits at the bottom of the table box. When it comes into view
  // (200px early, so rows are ready before you hit the end), load the next 100.
  const observer = new IntersectionObserver(function (entries) {
    if (entries.some(e => e.isIntersecting)) loadMore();
  }, { root: scrollEl, rootMargin: '0px 0px 200px 0px' });

  // Observing again makes the browser re-check right away. Needed when the
  // new rows still don't fill the box, because then the marker never left view.
  function rearm() {
    observer.unobserve(sentinel);
    if (hasMore) observer.observe(sentinel);
  }

  // Search button: start over from the newest rows
  async function search() {
    if (busy) return;
    busy = true;

    filters = {
      type,
      section:   document.getElementById('sectionFilter').value,
      location:  document.getElementById('locationFilter').value,
      partscode: document.getElementById('partsCode').value.trim()
    };

    btnSearch.disabled = true;
    observer.unobserve(sentinel);
    sentinel.textContent = '';
    countEl.textContent = '';
    setMsg('');
    showState('Searching...');
    loaded = 0;
    total = 0;
    hasMore = false;
    scrollEl.scrollTop = 0;

    try {
      const data = await fetchPage(0);

      if (!data.rows.length) {
        showState('No records found.');
        return;
      }

      tbody.innerHTML = '';
      appendRows(data.rows);
      loaded = data.rows.length;
      total = data.total;
      hasMore = data.has_more;
      updateCount();
    } catch (err) {
      console.error('Search failed:', err);
      showState('Search failed. Please try again.');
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

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    search();
  });
  // ---------- export to CSV ----------
  // Uses the filters from the last Search click, so the file matches the table.
  const btnExport = document.getElementById('btnExport');
  const exportEndpoint = '<?= htmlspecialchars($navBase) ?>api/user/export_parts.php';

  btnExport.addEventListener('click', async function () {
    if (!filters) {
      setMsg('Press Search first, then Export.', true);
      return;
    }

    btnExport.disabled = true;
    setMsg('Preparing CSV...');

    try {
      const res = await fetch(`${exportEndpoint}?${new URLSearchParams(filters)}`);
      if (!res.ok) throw new Error(res.status);

      const blob = await res.blob();
      const stamp = new Date().toISOString().slice(0, 19).replace(/[-:T]/g, '');
      const a = document.createElement('a');
      a.href = URL.createObjectURL(blob);
      a.download = type.toLowerCase() + '_inventory_' + stamp + '.csv';
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(() => URL.revokeObjectURL(a.href), 1000);

      setMsg('CSV downloaded.', false);
    } catch (err) {
      console.error('Export failed:', err);
      setMsg('Export failed. Please try again.', true);
    } finally {
      btnExport.disabled = false;
    }
  });
  // Refresh after the modal closes so new scans appear at the top.
  // Only if a search was already done, so the empty page stays empty.
  ['closePartsModal', 'closePartsModalFooter'].forEach(id => {
    document.getElementById(id).addEventListener('click', function () {
      if (filters) search();
    });
  });
})();
</script>
<!-- ==================== PROGRESS (initial_final vs history) ==================== -->
<!-- ==================== PROGRESS (initial_final vs history) ==================== -->
<script>
(function () {
  const sectionFilter  = document.getElementById('sectionFilter');
  const locationFilter = document.getElementById('locationFilter');
  const progEl  = document.getElementById('prog');
  const scopeEl = document.getElementById('progScope');
  const pctEl   = document.getElementById('progPct');

  const { type } = document.getElementById('partsModal').dataset;
  const progEndpoint = '<?= htmlspecialchars($navBase) ?>api/user/line_progress.php';

  let seq = 0;   // ignore answers that arrive out of order

  function scopeText() {
    const s = sectionFilter.value, l = locationFilter.value;
    if (!s) return 'All sections';
    return l ? s + ' · ' + l : s + ' · all locations';
  }

  function fmtPct(current, history) {
    if (!(history > 0)) return '—';
    const p = (current / history) * 100;
    if (current > 0 && p < 0.01) return '<0.01%';
    if (p >= 10) return Math.round(p) + '%';
    if (p >= 1)  return p.toFixed(1) + '%';
    return p.toFixed(2) + '%';
  }

  function paint(scope, d) {
    const done = d.history > 0 && d.current >= d.history;
    scopeEl.textContent = scope;
    pctEl.textContent   = fmtPct(d.current, d.history);
    pctEl.title         = Number(d.current).toLocaleString() + ' / ' + Number(d.history).toLocaleString();
    progEl.classList.toggle('is-done', done);
  }
  async function loadProgress() {
    const my = ++seq;
    const scope = scopeText();
    const params = new URLSearchParams({
      type,
      section:  sectionFilter.value,
      location: locationFilter.value
    });

    try {
      const res = await fetch(`${progEndpoint}?${params}`);
      if (!res.ok) throw new Error(res.status);
      const d = await res.json();
      if (my === seq) paint(scope, d);
    } catch (err) {
      console.error('Progress failed:', err);   // keep showing the last value
    }
  }

  sectionFilter.addEventListener('change', loadProgress);
  locationFilter.addEventListener('change', loadProgress);
  document.getElementById('searchForm').addEventListener('submit', loadProgress);

  // New scans happen in the modal, so refresh when it closes...
  ['closePartsModal', 'closePartsModalFooter'].forEach(id => {
    document.getElementById(id).addEventListener('click', loadProgress);
  });

  // ...and keep it live while the page is open and visible (every 20 s)
  setInterval(function () { if (!document.hidden) loadProgress(); }, 20000);

  loadProgress();
})();
</script>
<?php include __DIR__ . '/../reusable/footer.php'; ?>
</body>
</html>
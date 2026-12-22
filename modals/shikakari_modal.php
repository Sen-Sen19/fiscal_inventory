<style>
  /* Modal-specific rules only. Colors, controls, table and buttons come from main.css. */

  /* ==================== OVERLAY + CONTAINER ==================== */
  .shk-modal-overlay {
    position: fixed; inset: 0; z-index: 9999;
    display: none; align-items: center; justify-content: center;
    padding: 12px; background: rgba(15, 42, 77, .5);
  }
  .shk-modal-overlay.active { display: flex; animation: shkFadeIn .18s ease-out; }

  .shk-modal {
    display: flex; flex-direction: column;
    width: 100%; max-width: 1500px; height: 92vh; max-height: 950px;
    overflow: hidden; background: var(--surface);
    border: 1px solid var(--border); border-radius: var(--radius-lg);
    box-shadow: 0 24px 64px rgba(15, 42, 77, .25);
  }

  /* ==================== HEADER ==================== */
  .shk-modal-header {
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 24px; border-bottom: 1px solid var(--border); flex-shrink: 0;
  }
  .shk-modal-header .page-title { margin: 0; }

  .shk-modal-close {
    display: inline-flex; align-items: center; justify-content: center;
    width: 32px; height: 32px; border: 0; border-radius: var(--radius-md);
    background: transparent; color: var(--muted); cursor: pointer;
    transition: background .15s, color .15s;
  }
  .shk-modal-close:hover { background: var(--surface-alt); color: var(--text); }
  .shk-modal-close:focus-visible { outline: none; box-shadow: var(--focus-ring); }
  .shk-modal-close svg {
    width: 16px; height: 16px; fill: none; stroke: currentColor;
    stroke-width: 2; stroke-linecap: round; stroke-linejoin: round;
  }

  /* ==================== BODY ==================== */
  .shk-modal-body {
    display: flex; flex-direction: column; gap: 16px;
    flex: 1; min-height: 0; padding: 20px 24px; overflow-y: auto;
  }
  .shk-modal-fields {
    display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; flex-shrink: 0;
  }

  /* Final adds the Sub PC no. field */
  .shk-modal-fields.has-subpc { grid-template-columns: 1fr 1fr 1fr 1fr; }
  .shk-modal-fields [hidden] { display: none; }

  /* main.css makes .nexus-field flex: 1 1 100% on mobile; keep it from stretching here */
  .shk-modal .nexus-field { flex: none; }
  .shk-modal .nexus-search { flex: none; width: 100%; min-width: 0; }

  .shk-modal .nexus-form-control:disabled {
    background: var(--surface-alt); color: var(--muted-light); cursor: not-allowed;
  }

  /* ==================== TABLE ==================== */
  .shk-table-section { display: flex; flex-direction: column; gap: 8px; flex: 1; min-height: 0; }

  .shk-table-head {
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 8px; flex-shrink: 0;
  }
  .shk-table-heading { font-size: 13px; font-weight: 600; color: var(--text); }
  .shk-summary { display: flex; gap: 16px; font-size: 12px; color: var(--muted); }
  .shk-summary b { color: var(--text); font-weight: 600; }

  .shk-table-card { display: flex; flex-direction: column; flex: 1; min-height: 240px; }
  .shk-table-card .nexus-table-scroll { flex: 1; height: auto; min-height: 0; }
  .shk-table-card .nexus-table { min-width: 1200px; }
  .shk-table-card .shk-qty-input { width: 110px; height: 30px; }
  .shk-table-card tr.is-new { animation: shkRowFlash 1s ease-out; }

  /* ==================== FOOTER ==================== */
  .shk-modal-footer {
    display: flex; justify-content: flex-end; gap: 8px;
    padding: 12px 24px; background: var(--surface-alt);
    border-top: 1px solid var(--border); flex-shrink: 0;
  }

  /* ==================== SCANNING ==================== */
  .shk-scan-msg { font-size: 12px; color: var(--muted); }
  .shk-scan-msg:empty { display: none; }
  .shk-scan-msg.is-error { color: #cf222e; }

  /* ==================== MOTION ==================== */
  @keyframes shkFadeIn { from { opacity: 0; } to { opacity: 1; } }
  @keyframes shkRowFlash {
    from { background: rgba(9, 105, 218, .14); }
    to   { background: transparent; }
  }
  @keyframes shkModalBounce {
    0% { transform: scale(1); } 25% { transform: scale(.98); }
    50% { transform: scale(1.015); } 75% { transform: scale(.995); } 100% { transform: scale(1); }
  }
  .shk-modal.bounce { animation: shkModalBounce .35s ease; }

  @media (prefers-reduced-motion: reduce) {
    .shk-modal-overlay.active, .shk-modal.bounce, .shk-table-card tr.is-new { animation: none; }
  }

  /* ==================== RESPONSIVE ==================== */
  @media (max-width: 700px) {
    .shk-modal-overlay { padding: 8px; }
    .shk-modal { height: 95vh; max-height: 95vh; }
    .shk-modal-fields,
    .shk-modal-fields.has-subpc { grid-template-columns: 1fr; }
    .shk-modal-header, .shk-modal-body, .shk-modal-footer { padding-left: 16px; padding-right: 16px; }
  }
</style>

<div class="shk-modal-overlay" id="shkModal"
     data-line-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/line_options.php') ?>"
     data-rows-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/search_shikakari.php') ?>"
     data-save-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/save_shikakari.php') ?>"
     data-manual-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/fetch_manual_shikakari.php') ?>"
     data-update-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/update_shikakari.php') ?>">

  <div class="shk-modal" role="dialog" aria-modal="true" aria-labelledby="shkModalTitle">

    <!-- HEADER -->
    <div class="shk-modal-header">
      <h2 class="page-title" id="shkModalTitle">Shikakari Barcode Scanning</h2>

      <button type="button" class="shk-modal-close" id="closeShikakariModal" aria-label="Close">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
      </button>
    </div>

    <!-- BODY -->
    <div class="shk-modal-body">

      <!-- TYPE, SECTION, LOCATION AND SUB PC (Final only) -->
      <div class="shk-modal-fields" id="shkFields">
        <div class="nexus-field">
          <label for="shkType">Type</label>
          <select id="shkType" class="nexus-form-control">
            <option value="">Choose Type...</option>
            <option value="Initial">Initial</option>
            <option value="Final">Final</option>
          </select>
        </div>

        <div class="nexus-field">
          <label for="shkSection">Section</label>
          <select id="shkSection" class="nexus-form-control" disabled>
            <option value="">Choose Section...</option>
          </select>
        </div>

        <div class="nexus-field">
          <label for="shkLocation">Location</label>
          <select id="shkLocation" class="nexus-form-control" disabled>
            <option value="">Choose Location...</option>
          </select>
        </div>

        <!-- Final only: optional, 1 to 20, empty = N/A -->
        <div class="nexus-field" id="shkSubPcField" hidden>
          <label for="shkSubPc">Sub PC no.</label>
          <select id="shkSubPc" class="nexus-form-control">
            <option value="">N/A</option>
            <?php for ($i = 1; $i <= 20; $i++): ?>
              <option value="<?= $i ?>"><?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
      </div>

      <!-- QR SCANNER -->
      <div class="nexus-field">
        <label for="shkQrScan">Scan Shikakari QR Code</label>

        <div class="nexus-search">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M3 7V4a1 1 0 0 1 1-1h3"/>
            <path d="M17 3h3a1 1 0 0 1 1 1v3"/>
            <path d="M21 17v3a1 1 0 0 1-1 1h-3"/>
            <path d="M7 21H4a1 1 0 0 1-1-1v-3"/>
            <path d="M7 7h3v3H7z"/>
            <path d="M14 7h3v3h-3z"/>
            <path d="M7 14h3v3H7z"/>
            <path d="M14 14h3v3h-3z"/>
          </svg>

          <input type="text" id="shkQrScan" class="nexus-form-control"
                 placeholder="Scan QR here, or type the code below the Kanban if it is faded..."
                 autocomplete="off">
        </div>

        <p class="shk-scan-msg" id="shkScanMsg" role="status" aria-live="polite"></p>
      </div>

      <!-- SCANNED TABLE -->
      <div class="shk-table-section">

        <div class="shk-table-head">
          <div class="shk-table-heading">Scanned Shikakari</div>
          <div class="shk-summary">
            <span>Total Scanned: <b id="shkCount">0</b></span>
            <span>Total Length: <b id="shkTotalLength">0</b></span>
          </div>
        </div>

        <div class="nexus-card shk-table-card">
          <div class="nexus-table-scroll">
            <table class="nexus-table">
              <thead>
                <tr>
                  <th>Product No</th>
                  <th>Sub PC</th>
                  <th>Lot No.</th>
                  <th>W Type</th>
                  <th>W Size</th>
                  <th>W Color</th>
                  <th>Length</th>
                  <th>WIP</th>
                  <th>Quantity</th>
                  <th>L Terminal</th>
                  <th>R Terminal</th>
                </tr>
              </thead>

              <tbody id="shkBody">
                <tr>
                  <td colspan="11">
                    <div class="nexus-state">Choose a type, section and location, then scan.</div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </div>

    <!-- FOOTER -->
    <div class="shk-modal-footer">
      <button type="button" class="btn nexus-btn-secondary" id="closeShikakariModalFooter">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>
        Close
      </button>
    </div>

  </div>
</div>

<script>
(function () {

  const modal      = document.getElementById('shkModal');
  const dialog     = modal.querySelector('.shk-modal');
  const openBtn    = document.getElementById('btnManualAdd');
  const closeBtn   = document.getElementById('closeShikakariModal');
  const cancelBtn  = document.getElementById('closeShikakariModalFooter');

  const fieldsEl    = document.getElementById('shkFields');
  const typeSel     = document.getElementById('shkType');
  const sectionSel  = document.getElementById('shkSection');
  const locationSel = document.getElementById('shkLocation');
  const subPcField  = document.getElementById('shkSubPcField');
  const subPcSel    = document.getElementById('shkSubPc');
  const qrInput     = document.getElementById('shkQrScan');
  const scanMsg     = document.getElementById('shkScanMsg');
  const tableBody   = document.getElementById('shkBody');
  const countEl     = document.getElementById('shkCount');
  const lengthEl    = document.getElementById('shkTotalLength');

  const { lineEndpoint, rowsEndpoint, saveEndpoint, manualEndpoint, updateEndpoint } = modal.dataset;

  const COLS = 11;
  let lineRows = [];
  let loadToken = 0;

  // scanned code -> its <tr> (null while the scan is being saved).
  // Tracking in-flight scans means a scanner firing twice never double-saves.
  const records = new Map();

  // row -> { item, qtyInput, saved }
  const rowState = new WeakMap();

  const isFinal = () => typeSel.value === 'Final';

  // Sub PC no. only exists for Final
  function toggleSubPc() {
    const show = isFinal();
    subPcField.hidden = !show;
    fieldsEl.classList.toggle('has-subpc', show);
    if (!show) subPcSel.value = '';
  }

  // ==================== OPEN / CLOSE ====================
  function openModal() {
    modal.classList.add('active');
    setTimeout(() => (typeSel.value ? qrInput : typeSel).focus(), 100);
  }
  function closeModal() {
    if (!modal.classList.contains('active')) return;
    modal.classList.remove('active');
    modal.dispatchEvent(new CustomEvent('modal:close'));
  }
  function bounceModal() {
    dialog.classList.remove('bounce');
    void dialog.offsetWidth; // restart the animation
    dialog.classList.add('bounce');
  }

  if (openBtn) openBtn.addEventListener('click', openModal);
  closeBtn.addEventListener('click', closeModal);
  cancelBtn.addEventListener('click', closeModal);
  modal.addEventListener('click', e => { if (e.target === modal) bounceModal(); });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && modal.classList.contains('active')) closeModal();
  });

  // ==================== TYPE / SECTION / LOCATION ====================
  function fillSelect(select, values, placeholder) {
    select.innerHTML = '';
    select.add(new Option(placeholder, ''));
    values.forEach(v => select.add(new Option(v, v)));
  }

  function renderSections() {
    fillSelect(sectionSel, [...new Set(lineRows.map(r => r.section))], 'Choose Section...');
    sectionSel.disabled = !typeSel.value;
    renderLocations();
  }

  function renderLocations() {
    const section = sectionSel.value;
    const locations = lineRows.filter(r => r.section === section).map(r => r.location);
    fillSelect(locationSel, [...new Set(locations)], 'Choose Location...');
    locationSel.disabled = !section;
    loadRows();
  }

  async function loadLineOptions() {
    if (!typeSel.value) {
      lineRows = [];
      renderSections();
      return;
    }
    try {
      const res = await fetch(`${lineEndpoint}?type=${encodeURIComponent(typeSel.value)}`);
      if (!res.ok) throw new Error(res.status);
      lineRows = await res.json();
    } catch (err) {
      console.error('Failed to load sections/locations:', err);
      lineRows = [];
    }
    renderSections();
  }

  typeSel.addEventListener('change', () => { toggleSubPc(); loadLineOptions(); });
  sectionSel.addEventListener('change', renderLocations);
  locationSel.addEventListener('change', () => { loadRows(); (isFinal() ? subPcSel : qrInput).focus(); });
  subPcSel.addEventListener('change', () => qrInput.focus());

  toggleSubPc();

  // ==================== TABLE HELPERS ====================
  function setScanMsg(text, isError) {
    scanMsg.textContent = text;
    scanMsg.classList.toggle('is-error', Boolean(isError));
  }

  function showState(text) {
    tableBody.innerHTML = '';
    const tr = document.createElement('tr');
    const td = document.createElement('td');
    td.colSpan = COLS;
    const div = document.createElement('div');
    div.className = 'nexus-state';
    div.textContent = text;
    td.appendChild(div);
    tr.appendChild(td);
    tableBody.appendChild(tr);
  }

  function flashRow(tr) {
    tr.classList.remove('is-new');
    void tr.offsetWidth;
    tr.classList.add('is-new');
    tr.scrollIntoView({ block: 'nearest' });
  }

  function makeCell(content) {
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

  // Count and Total Length (quantity x length) for the rows on screen
  function sumRows() {
    let count = 0, totalLength = 0;
    Array.from(tableBody.rows).forEach(tr => {
      const st = rowState.get(tr);
      if (!st) return;
      count++;
      totalLength += (Number(st.item.quantity) || 0) * (Number(st.item.length) || 0);
    });
    return { count, totalLength };
  }

  function updateSummary() {
    const { count, totalLength } = sumRows();
    countEl.textContent = count.toLocaleString();
    lengthEl.textContent = totalLength.toLocaleString();
  }

  // ==================== ROWS ====================
  function buildRow(item) {
    const qtyInput = document.createElement('input');
    qtyInput.type = 'number';
    qtyInput.min = '0';
    qtyInput.step = 'any';
    qtyInput.value = item.quantity ?? '';
    qtyInput.className = 'nexus-form-control shk-qty-input';
    qtyInput.setAttribute('aria-label', 'Quantity for ' + item.product_no);

    // Enter commits the value, then goes back to the scan field
    qtyInput.addEventListener('keydown', e => {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      qtyInput.blur();
      qrInput.focus();
    });

    const tr = document.createElement('tr');
    rowState.set(tr, { item, qtyInput, saved: Number(item.quantity) });
    qtyInput.addEventListener('change', () => updateQuantity(tr));

    // N/A for Final rows without a Sub PC, blank for Initial
    const rowIsFinal = (item.type || typeSel.value) === 'Final';
    const subPcText  = rowIsFinal ? (item.sub_pc ?? 'N/A') : '';

    tr.append(
      makeCell(badge(item.product_no)),
      makeCell(subPcText),
      makeCell(item.lot_no),
      makeCell(item.w_type),
      makeCell(item.w_size),
      makeCell(item.w_color),
      makeCell(item.length === null || item.length === undefined ? '' : Number(item.length).toLocaleString()),
      makeCell(item.wip),
      makeCell(qtyInput),               // Quantity: editable
      makeCell(item.l_terminal),
      makeCell(item.r_terminal)
    );
    return tr;
  }

  function addRecord(item) {
    const emptyState = tableBody.querySelector('.nexus-state');
    if (emptyState) emptyState.closest('tr').remove();

    const tr = buildRow(item);
    tableBody.prepend(tr); // newest on top
    flashRow(tr);
    updateSummary();
    return tr;
  }

  // Load what is already saved for this type + section + location
  async function loadRows() {
    const type = typeSel.value, section = sectionSel.value, location = locationSel.value;
    const token = ++loadToken;

    records.clear();

    if (!type || !section || !location) {
      showState('Choose a type, section and location, then scan.');
      updateSummary();
      return;
    }

    showState('Loading...');

    const all = [];
    try {
      let offset = 0, more = true;
      while (more) {
        const params = new URLSearchParams({ type, section, location, offset });
        const res = await fetch(`${rowsEndpoint}?${params}`);
        if (!res.ok) throw new Error(res.status);
        const data = await res.json();
        if (token !== loadToken) return; // the selection changed while loading
        all.push(...data.rows);
        offset += data.rows.length;
        more = data.has_more && data.rows.length > 0;
      }
    } catch (err) {
      console.error('Failed to load rows:', err);
      if (token === loadToken) showState('Could not load records.');
      return;
    }

    if (!all.length) {
      showState('No scans yet. Scan a QR code to add records.');
      updateSummary();
      return;
    }

    tableBody.innerHTML = '';
    const frag = document.createDocumentFragment();
    all.forEach(item => {
      const tr = buildRow(item);
      if (item.raw_scan) {
        const key = [item.type, item.section, item.location, item.sub_pc ?? '', item.raw_scan].join('|');
        records.set(key, tr);
      }
      frag.appendChild(tr);
    });
    tableBody.appendChild(frag);
    updateSummary();
  }

  // ==================== EDIT QUANTITY ====================
  // On any problem the field goes back to the last saved value, so the screen
  // never shows a number that isn't in the database.
  async function updateQuantity(tr) {
    const st = rowState.get(tr);
    const { item, qtyInput } = st;
    const qty = Number(qtyInput.value);

    const restore = message => {
      qtyInput.value = st.saved ?? '';
      setScanMsg(message, true);
    };

    if (qtyInput.value === '' || !Number.isFinite(qty) || qty < 0) {
      restore('Quantity must be a number, 0 or more.');
      return;
    }
    if (qty === st.saved) return; // nothing changed

    qtyInput.disabled = true;
    try {
      const res = await fetch(updateEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          id: item.id,
          type: item.type,
          section: item.section,
          location: item.location,
          sub_pc: item.sub_pc ?? null,   // identifies the row for Final (null = N/A)
          product_no: item.product_no,
          lot_no: item.lot_no,
          verified_qty: qty,
          length: item.length ?? null
        })
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(data.error || res.status);

      st.saved = qty;
      item.quantity = qty;
      updateSummary();
      flashRow(tr);
      setScanMsg('Updated ' + item.product_no + '.', false);
    } catch (err) {
      console.error('Update failed:', err);
      restore('Update failed. The previous value was restored.');
    } finally {
      qtyInput.disabled = false;
    }
  }

  // ==================== SCAN PARSING ====================
  // Same rules as the old scanner.
  function isValidQR(input) {
    const parts = input.split(';');
    if (parts.length < 20) return false;
    if (!parts[0] || !parts[1] || !parts[3]) return false;

    // terminal-like codes: letters-dash-numbers
    const terminalRegex = /^[A-Z]+-\d+$/i;
    const terminals = parts
      .flatMap(p => (p ? p.split(',') : []))
      .filter(p => terminalRegex.test(p.trim()));

    return terminals.length >= 2;
  }

  // Returns a row item from a scan. Throws Error(message) when it can't.
  async function resolveScan(input) {
    const ctx = { type: typeSel.value, section: sectionSel.value, location: locationSel.value };

    // ---- manual code (typed under the Kanban) ----
    if (/^[A-Z0-9]{10,20}$/i.test(input)) {
      const sijino = input.substring(0, 11);
      const serno  = input.substring(11).replace(/^0+/, ''); // drop leading zeros

      const res  = await fetch(`${manualEndpoint}?sijino=${encodeURIComponent(sijino)}&serno=${encodeURIComponent(serno)}`);
      const data = await res.json().catch(() => null);
      if (!data) throw new Error('Manual lookup returned an invalid response (check fetch_manual_shikakari.php and the Oracle connection).');
      if (data.error) throw new Error(data.error);
      if (!res.ok || !data.productNo) throw new Error('Failed to fetch manual code.');

      return {
        ...ctx,
        id: data.serno, serno: data.serno,
        product_no: data.productNo, lot_no: data.lotNo,
        w_type: data.wType, w_size: data.wSize, w_color: data.wColor,
        length: parseFloat(data.length), wip: data.wip,
        quantity: parseFloat(data.quantity),
        l_terminal: data.lTerminal, r_terminal: data.rTerminal,
        raw_scan: input
      };
    }

    // ---- full QR ----
    if (!isValidQR(input)) throw new Error('Invalid QR. Please scan a proper barcode.');

    const parts = input.split(';');
    const terminal = parts[25] ? parts[25].trim() : ''; // both terminals come from index 25
    const serno    = parts[66] ? parts[66].trim() : '';

    return {
      ...ctx,
      id: serno, serno,
      product_no: parts[0] || '',
      lot_no: parts[1] || '',
      w_type: parts[3] || '',
      w_size: parts[4] || '',
      w_color: [parts[5], parts[6]].filter(Boolean).join('/'),
      length: parseFloat(parts[7]) || 0,
      wip: parts[8] || '',
      quantity: parseFloat(parts[10]) || 0,
      l_terminal: terminal,
      r_terminal: terminal,
      raw_scan: input
    };
  }

  // ==================== SCAN HANDLING ====================
  async function handleScan(input) {
    const { value: type } = typeSel, { value: section } = sectionSel, { value: location } = locationSel;

    // empty = N/A -> null; otherwise the chosen number
    const subPc = (isFinal() && subPcSel.value !== '') ? Number(subPcSel.value) : null;

    if (!type || !section || !location) {
      setScanMsg('Choose a type, section and location before scanning.', true);
      return;
    }

    // same rule as the server: type + section + location + sub PC + scan
    const key = [type, section, location, subPc ?? '', input].join('|');
    if (records.has(key)) {
      const existing = records.get(key);
      if (existing) flashRow(existing);
      setScanMsg('Already scanned.', true);
      return;
    }
    records.set(key, null);

    try {
      const item = await resolveScan(input);
      item.sub_pc = subPc;

      if (!item.product_no || !Number.isFinite(item.quantity) || !Number.isFinite(item.length)) {
        throw new Error('Scan data is incomplete. Nothing was saved.');
      }

      // same payload the old save_shikakari.php received
      const { totalLength } = sumRows();
      const totalQuantity = Array.from(tableBody.rows)
        .reduce((s, tr) => s + (Number(rowState.get(tr)?.item.quantity) || 0), 0) + item.quantity;

      const res = await fetch(saveEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          location, section, type,
          sub_pc: subPc,
          productNo: item.product_no, lotNo: item.lot_no,
          wType: item.w_type, wSize: item.w_size, wColor: item.w_color,
          length: item.length, wip: item.wip, quantity: item.quantity,
          lTerminal: item.l_terminal, rTerminal: item.r_terminal,
          serno: item.serno, rawScan: item.raw_scan,
          kanbanNumber: item.product_no,
          totalQuantity,
          totalLength: totalLength + item.quantity * item.length
        })
      });
      const data = await res.json().catch(() => ({}));

      if (data.status === 'duplicate') {
        records.delete(key);
        setScanMsg('Duplicate scan. This item was already scanned.', true);
        return;
      }
      if (!res.ok || data.status === 'error') throw new Error(data.message || data.error || res.status);

      records.set(key, addRecord(item));
      setScanMsg('Saved ' + item.product_no + '.', false);
    } catch (err) {
      console.error('Scan failed:', err);
      records.delete(key);
      setScanMsg(err.message || 'Could not save the scan. Please scan again.', true);
    }
  }

  qrInput.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();

    const value = qrInput.value.trim();
    if (!value) return;

    qrInput.value = ''; // clear immediately so the next scan starts clean
    handleScan(value);
  });

})();
</script>
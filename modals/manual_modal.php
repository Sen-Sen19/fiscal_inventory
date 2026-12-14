<style>
  /* Modal-specific rules only.
     Colors, radii, controls, table and buttons come from main.css
     (tokens + .nexus-* classes), so a theme change there updates this too. */

  /* ==================== OVERLAY + CONTAINER ==================== */
  .manual-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 12px;
    background: rgba(15, 42, 77, .5);
  }

  .manual-modal-overlay.active {
    display: flex;
    animation: manualFadeIn .18s ease-out;
  }

  .manual-modal {
    display: flex;
    flex-direction: column;
    width: 100%;
    max-width: 1500px;
    height: 92vh;
    max-height: 950px;
    overflow: hidden;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: 0 24px 64px rgba(15, 42, 77, .25);
  }

  /* ==================== HEADER ==================== */
  .manual-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 24px;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
  }

  .manual-modal-header .page-title { margin: 0; }

  .manual-modal-close {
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

  .manual-modal-close:hover { background: var(--surface-alt); color: var(--text); }
  .manual-modal-close:focus-visible { outline: none; box-shadow: var(--focus-ring); }

  .manual-modal-close svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
  }

  /* ==================== BODY ==================== */
  .manual-modal-body {
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex: 1;
    min-height: 0;
    padding: 20px 24px;
    overflow-y: auto;
  }

  .manual-modal-fields {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr 180px;
    gap: 12px;
    flex-shrink: 0;
  }

  /* Final adds the Sub PC no. field, so one more column */
  .manual-modal-fields.has-subpc {
    grid-template-columns: 1fr 1fr 1fr 1fr 180px;
  }

  .manual-modal-fields [hidden] { display: none; }

  /* part code field: reuse .nexus-search but let it fill the row */
  .manual-modal .nexus-search { flex: none; width: 100%; min-width: 0; }

  /* disabled state is not in main.css yet; move this there when convenient */
  .manual-modal .nexus-form-control:disabled {
    background: var(--surface-alt);
    color: var(--muted-light);
    cursor: not-allowed;
  }

  /* ==================== TABLE ==================== */
  .manual-table-section {
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex: 1;
    min-height: 0;
  }

  .manual-table-heading {
    flex-shrink: 0;
    font-size: 13px;
    font-weight: 600;
    color: var(--text);
  }

  .manual-table-card {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 240px;
  }

  /* main.css gives .nexus-table-scroll a viewport-based height; fill the card instead */
  .manual-table-card .nexus-table-scroll { flex: 1; height: auto; min-height: 0; }
  .manual-table-card .nexus-table { min-width: 960px; }

  /* ==================== FOOTER ==================== */
  .manual-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 12px 24px;
    background: var(--surface-alt);
    border-top: 1px solid var(--border);
    flex-shrink: 0;
  }

  .manual-modal-footer svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
  }

  /* ==================== ENTRY ==================== */
  .manual-msg { font-size: 12px; color: var(--muted); }
  .manual-msg:empty { display: none; }
  .manual-msg.is-error { color: #cf222e; }

  .manual-table-card .manual-count-input { width: 110px; height: 30px; }

  .manual-table-card tr.is-new { animation: manualRowFlash 1s ease-out; }

  @keyframes manualRowFlash {
    from { background: rgba(9, 105, 218, .14); }
    to   { background: transparent; }
  }

  /* ==================== MOTION ==================== */
  @keyframes manualFadeIn {
    from { opacity: 0; }
    to   { opacity: 1; }
  }

  /* outside click bounce */
  @keyframes manualModalBounce {
    0%   { transform: scale(1); }
    25%  { transform: scale(.98); }
    50%  { transform: scale(1.015); }
    75%  { transform: scale(.995); }
    100% { transform: scale(1); }
  }

  .manual-modal.bounce { animation: manualModalBounce .35s ease; }

  @media (prefers-reduced-motion: reduce) {
    .manual-modal-overlay.active,
    .manual-modal.bounce,
    .manual-table-card tr.is-new { animation: none; }
  }

  /* ==================== RESPONSIVE ==================== */
  @media (max-width: 700px) {
    .manual-modal-overlay { padding: 8px; }

    .manual-modal {
      height: 95vh;
      max-height: 95vh;
    }

    .manual-modal-fields,
    .manual-modal-fields.has-subpc { grid-template-columns: 1fr; }

    .manual-modal-header,
    .manual-modal-body,
    .manual-modal-footer { padding-left: 16px; padding-right: 16px; }
  }
</style>


<div class="manual-modal-overlay" id="manualModal"
     data-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/line_options.php') ?>"
     data-save-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/save_manual.php') ?>"
     data-update-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/update_parts.php') ?>">

  <div class="manual-modal" role="dialog"
       aria-modal="true" aria-labelledby="manualModalTitle">

    <!-- HEADER -->
    <div class="manual-modal-header">
      <h2 class="page-title" id="manualModalTitle"><?= htmlspecialchars($modalTitle ?? $pageTitle ?? 'Manual Entry') ?></h2>

      <button type="button"
              class="manual-modal-close"
              id="closeManualModal"
              aria-label="Close">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M18 6L6 18M6 6l12 12"/>
        </svg>
      </button>
    </div>

    <!-- BODY -->
    <div class="manual-modal-body">

      <!-- TYPE, SECTION, LOCATION, SUB PC (Final only) AND PART CODE -->
      <div class="manual-modal-fields" id="manualFields">

        <div class="nexus-field">
          <label for="manualType">Type</label>
          <select id="manualType" class="nexus-form-control">
            <option value="">Choose Type...</option>
            <option value="Initial">Initial</option>
            <option value="Final">Final</option>
          </select>
        </div>

        <div class="nexus-field">
          <label for="manualSection">Section</label>
          <select id="manualSection" class="nexus-form-control">
            <option value="">Choose Section...</option>
          </select>
        </div>

        <div class="nexus-field">
          <label for="manualLocation">Location</label>
          <select id="manualLocation" class="nexus-form-control">
            <option value="">Choose Location...</option>
          </select>
        </div>

        <!-- Final only: required, 1 to 20 -->
        <div class="nexus-field" id="manualSubPcField" hidden>
          <label for="manualSubPc">Sub PC no.</label>
          <select id="manualSubPc" class="nexus-form-control" required>
            <option value="">Choose Sub PC...</option>
            <?php for ($i = 1; $i <= 20; $i++): ?>
              <option value="<?= $i ?>"><?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>

        <div class="nexus-field">
          <label for="manualPartCode">Parts code</label>
          <input type="text"
                 id="manualPartCode"
                 class="nexus-form-control"
                 placeholder="Parts code"
                 autocomplete="off">
        </div>

      </div>

      <p class="manual-msg" id="manualMsg" role="status" aria-live="polite"></p>

      <!-- INVENTORY TABLE -->
      <div class="manual-table-section">

        <div class="manual-table-heading">Added Inventory</div>

        <div class="nexus-card manual-table-card">
          <div class="nexus-table-scroll">
            <table class="nexus-table">

              <thead>
                <tr>
                  <th>Kanban No.</th>
                  <th>Sub PC</th>
                  <th>Part Code</th>
                  <th>Part Name</th>
                  <th>Length</th>
                  <th>Physical Count</th>
                  <th>Verified Count</th>
                </tr>
              </thead>

              <tbody id="manualInventoryBody">
                <tr>
                  <td colspan="7">
                    <div class="nexus-state">Enter a parts code to add inventory records.</div>
                  </td>
                </tr>
              </tbody>

            </table>
          </div>
        </div>

      </div>

    </div>

    <!-- FOOTER -->
    <div class="manual-modal-footer">

      <button type="button"
              class="btn nexus-btn-secondary"
              id="closeManualModalFooter">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M18 6L6 18M6 6l12 12"/>
        </svg>
        Close
      </button>

    </div>

  </div>

</div>

<script>
(function () {

  const modal     = document.getElementById('manualModal');
  const dialog    = modal.querySelector('.manual-modal');
  const openBtn   = document.getElementById('btnManualAdd');
  const closeBtn  = document.getElementById('closeManualModal');
  const cancelBtn = document.getElementById('closeManualModalFooter');

  const fieldsEl      = document.getElementById('manualFields');
  const modalType     = document.getElementById('manualType');
  const modalSection  = document.getElementById('manualSection');
  const modalLocation = document.getElementById('manualLocation');
  const subPcField    = document.getElementById('manualSubPcField');
  const modalSubPc    = document.getElementById('manualSubPc');
  const partInput     = document.getElementById('manualPartCode');

  const { endpoint, saveEndpoint, updateEndpoint } = modal.dataset;

  let lineRows = [];

  // ==================== TYPE / SECTION / LOCATION / SUB PC ====================
  function fillSelect(select, values, placeholder) {
    select.innerHTML = '';
    select.add(new Option(placeholder, ''));
    values.forEach(v => select.add(new Option(v, v)));
  }

  const isFinal = () => modalType.value === 'Final';

  // Sub PC no. only exists for Final
  function toggleSubPc() {
    const show = isFinal();
    subPcField.hidden = !show;
    fieldsEl.classList.toggle('has-subpc', show);
    if (!show) modalSubPc.value = '';
  }

  function renderSections() {
    const sections = [...new Set(lineRows.map(r => r.section))];
    fillSelect(modalSection, sections, 'Choose Section...');
    modalSection.disabled = !modalType.value;
    renderLocations();
  }

  function renderLocations() {
    const section = modalSection.value;
    const locations = lineRows
      .filter(r => r.section === section)
      .map(r => r.location);

    fillSelect(modalLocation, [...new Set(locations)], 'Choose Location...');
    modalLocation.disabled = !section;
  }

  async function loadLineOptions() {
    if (!modalType.value) {
      lineRows = [];
      renderSections();
      return;
    }

    try {
      const res = await fetch(`${endpoint}?type=${encodeURIComponent(modalType.value)}`);
      if (!res.ok) throw new Error(res.status);
      lineRows = await res.json();
    } catch (err) {
      console.error('Failed to load sections/locations:', err);
      lineRows = [];
    }
    renderSections();
  }

  modalType.addEventListener('change', function () {
    setMsg('');
    toggleSubPc();
    loadLineOptions();
  });
  modalSection.addEventListener('change', renderLocations);

  toggleSubPc();

  // ==================== OPEN / CLOSE ====================
  function openModal() {
    if (!lineRows.length) loadLineOptions(); // load once, keep selections between opens
    modal.classList.add('active');
    setTimeout(() => partInput.focus(), 100);
  }

  function closeModal() {
    modal.classList.remove('active');
  }

  function bounceModal() {
    dialog.classList.remove('bounce');
    void dialog.offsetWidth; // restart the animation
    dialog.classList.add('bounce');
  }

  openBtn.addEventListener('click', openModal);
  closeBtn.addEventListener('click', closeModal);
  cancelBtn.addEventListener('click', closeModal);

  modal.addEventListener('click', function (event) {
    if (event.target === modal) bounceModal();
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && modal.classList.contains('active')) {
      closeModal();
    }
  });

  // ==================== MANUAL ENTRY ====================
  // Every entry is saved right away. Editing Length or Verified Count updates that saved row.
  const msgEl     = document.getElementById('manualMsg');
  const tableBody = document.getElementById('manualInventoryBody');

  // type|section|location|subpc|partscode -> its <tr> (null while being saved).
  // Tracking in-flight entries too means a double Enter never double-saves.
  const records = new Map();

  // row -> { item, verified input, length input, last saved values }
  const rowState = new WeakMap();

  function setMsg(text, isError) {
    msgEl.textContent = text;
    msgEl.classList.toggle('is-error', Boolean(isError));
  }

  function flashRow(tr) {
    tr.classList.remove('is-new');
    void tr.offsetWidth; // restart the animation
    tr.classList.add('is-new');
    tr.scrollIntoView({ block: 'nearest' });
  }

  function makeCell(text) {
    const td = document.createElement('td');
    td.textContent = text ?? '';
    return td;
  }

  async function postJson(url, payload) {
    const res = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json().catch(() => ({}));
    return { res, data };
  }

  // textContent (not innerHTML) so values from the DB can't inject markup.
  function buildRow(item) {
    const verified = document.createElement('input');
    verified.type = 'number';
    verified.min = '0';
    verified.step = 'any';
    verified.value = item.verified_qty ?? '';
    verified.className = 'nexus-form-control manual-count-input';
    verified.setAttribute('aria-label', 'Verified count for ' + item.partscode);

    // Length: empty means "None"; accepts whole numbers or decimals.
    const lengthInput = document.createElement('input');
    lengthInput.type = 'number';
    lengthInput.min = '0';
    lengthInput.step = 'any';
    lengthInput.value = item.length ?? '';
    lengthInput.placeholder = 'None';
    lengthInput.className = 'nexus-form-control manual-count-input';
    lengthInput.setAttribute('aria-label', 'Length for ' + item.partscode);

    // Enter moves to the next field (length -> verified count -> part code field).
    lengthInput.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      verified.focus();
    });

    verified.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      partInput.focus();
    });

    const verifiedCell = document.createElement('td');
    verifiedCell.appendChild(verified);

    const lengthCell = document.createElement('td');
    lengthCell.appendChild(lengthInput);

    const tr = document.createElement('tr');

    rowState.set(tr, {
      item,
      verified,
      lengthInput,
      saved: {
        verified: item.verified_qty == null ? null : Number(item.verified_qty),
        length: item.length == null ? null : Number(item.length)
      }
    });

    // 'change' fires when the value is committed (Enter or leaving the field).
    verified.addEventListener('change', () => updateRecord(tr));
    lengthInput.addEventListener('change', () => updateRecord(tr));

    tr.append(
      makeCell(item.kanban_number),
      makeCell(item.sub_pc),       // Sub PC: Final only, blank for Initial
      makeCell(item.partscode),
      makeCell(item.partsname),
      lengthCell,                  // Length: editable, empty = None
      makeCell(item.quantity),     // Physical Count
      verifiedCell                 // Verified Count: editable
    );
    return tr;
  }

  function addRecord(item) {
    const emptyState = tableBody.querySelector('.nexus-state');
    if (emptyState) emptyState.closest('tr').remove();

    const tr = buildRow(item);
    tableBody.prepend(tr); // newest on top, no scrolling to find it
    flashRow(tr);
    return tr;
  }

  // Edited Verified Count / Length -> update the saved row.
  // On any problem the field goes back to the last saved value, so the screen never
  // shows a number that isn't in the database.
  async function updateRecord(tr) {
    const { item, verified, lengthInput, saved } = rowState.get(tr);

    const verifiedQty = Number(verified.value);
    const length = lengthInput.value === '' ? null : Number(lengthInput.value);

    const restore = function (message) {
      verified.value = saved.verified ?? '';
      lengthInput.value = saved.length ?? '';
      setMsg(message, true);
    };

    if (verified.value === '' || !Number.isFinite(verifiedQty) || verifiedQty < 0) {
      restore('Verified count must be a number, 0 or more.');
      return;
    }

    if (length !== null && (!Number.isFinite(length) || length < 0)) {
      restore('Length must be a number, 0 or more, or empty for None.');
      return;
    }

    if (verifiedQty === saved.verified && length === saved.length) return; // nothing changed

    try {
      const { res, data } = await postJson(updateEndpoint, {
        id: item.id,
        type: item.type,
        kanban_qr: item.kanban_qr,
        section: item.section,
        location: item.location,
        sub_pc: item.sub_pc ?? null,   // identifies the row for Final
        verified_qty: verifiedQty,
        length
      });

      if (!res.ok) throw new Error(data.error || res.status);

      saved.verified = verifiedQty;
      saved.length = length;
      flashRow(tr);
      setMsg('Updated ' + item.partscode + '.', false);
    } catch (err) {
      console.error('Update failed:', err);
      restore('Update failed. The previous value was restored.');
    }
  }

  // Expected response: { found: true, item: { id, partscode, partsname, kanban_number, quantity, kanban_qr, sub_pc } }
  async function handleEntry(partscode) {
    const type     = modalType.value;
    const section  = modalSection.value;
    const location = modalLocation.value;
    const subPc    = isFinal() ? Number(modalSubPc.value) : null;

    if (!type || !section || !location) {
      setMsg('Choose a type, section and location before adding.', true);
      return;
    }

    if (isFinal() && !(Number.isInteger(subPc) && subPc >= 1 && subPc <= 20)) {
      setMsg('Choose a Sub PC no. (1 to 20) before adding.', true);
      modalSubPc.focus();
      return;
    }

    // same rule as the server: type + section + location + sub pc + part code
    const key = [type, section, location, subPc ?? '', partscode].join('|');

    if (records.has(key)) {
      const existing = records.get(key);
      if (existing) flashRow(existing);
      setMsg('Already added.', true);
      return;
    }

    records.set(key, null);

    try {
      const { res, data } = await postJson(saveEndpoint, {
        type, section, location, sub_pc: subPc, partscode
      });

      if (res.status === 409) {
        records.delete(key);
        setMsg('Already added.', true);
        return;
      }

      if (!res.ok) throw new Error(data.error || res.status);

      if (!data.found) {
        records.delete(key);
        setMsg('Parts code not found.', true);
        return;
      }

      // the row keeps the parameters it was saved with, even if the selects change later
      records.set(key, addRecord({ type, section, location, sub_pc: subPc, ...data.item }));
      setMsg('Saved ' + data.item.partscode + '.', false);
    } catch (err) {
      console.error('Manual save failed:', err);
      records.delete(key);
      setMsg('Could not save the entry. Please try again.', true);
    }
  }

  partInput.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter') return;

    event.preventDefault();

    const value = partInput.value.trim();
    if (!value) return;

    partInput.value = ''; // clear immediately so the next entry starts clean
    handleEntry(value);
  });

})();
</script>
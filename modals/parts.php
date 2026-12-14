<?php
$lineType = stripos($pageTitle ?? '', 'final') !== false ? 'Final' : 'Initial';
$isFinal  = $lineType === 'Final';
?>

<style>
  /* Modal-specific rules only.
     Colors, radii, controls, table and buttons come from main.css
     (tokens + .nexus-* classes), so a theme change there updates this too. */

  /* ==================== OVERLAY + CONTAINER ==================== */
  .parts-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 12px;
    background: rgba(15, 42, 77, .5);
  }

  .parts-modal-overlay.active {
    display: flex;
    animation: partsFadeIn .18s ease-out;
  }

  .parts-modal {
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
  .parts-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 24px;
    border-bottom: 1px solid var(--border);
    flex-shrink: 0;
  }

  .parts-modal-header .page-title { margin: 0; }

  .parts-modal-close {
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

  .parts-modal-close:hover { background: var(--surface-alt); color: var(--text); }
  .parts-modal-close:focus-visible { outline: none; box-shadow: var(--focus-ring); }

  .parts-modal-close svg {
    width: 16px;
    height: 16px;
    fill: none;
    stroke: currentColor;
    stroke-width: 2;
    stroke-linecap: round;
    stroke-linejoin: round;
  }

  /* ==================== BODY ==================== */
  .parts-modal-body {
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex: 1;
    min-height: 0;
    padding: 20px 24px;
    overflow-y: auto;
  }

  .parts-modal-fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    flex-shrink: 0;
  }

  /* Final adds the Sub PC no. field */
  .parts-modal-fields.has-subpc { grid-template-columns: 1fr 1fr 1fr; }

  /* scan field: reuse .nexus-search but let it fill the row */
  .parts-modal .nexus-search { flex: none; width: 100%; min-width: 0; }

  /* disabled state is not in main.css yet; move this there when convenient */
  .parts-modal .nexus-form-control:disabled {
    background: var(--surface-alt);
    color: var(--muted-light);
    cursor: not-allowed;
  }

  /* ==================== TABLE ==================== */
  .parts-table-section {
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex: 1;
    min-height: 0;
  }

  .parts-table-heading {
    flex-shrink: 0;
    font-size: 13px;
    font-weight: 600;
    color: var(--text);
  }

  .parts-table-card {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-height: 240px;
  }

  /* main.css gives .nexus-table-scroll a viewport-based height; fill the card instead */
  .parts-table-card .nexus-table-scroll { flex: 1; height: auto; min-height: 0; }
  .parts-table-card .nexus-table { min-width: 900px; }

  /* ==================== FOOTER ==================== */
  .parts-modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding: 12px 24px;
    background: var(--surface-alt);
    border-top: 1px solid var(--border);
    flex-shrink: 0;
  }

  /* ==================== SCANNING ==================== */
  .parts-scan-msg { font-size: 12px; color: var(--muted); }
  .parts-scan-msg:empty { display: none; }
  .parts-scan-msg.is-error { color: #cf222e; }

  .parts-table-card .parts-count-input { width: 110px; height: 30px; }

  .parts-table-card tr.is-new { animation: partsRowFlash 1s ease-out; }

  @keyframes partsRowFlash {
    from { background: rgba(9, 105, 218, .14); }
    to   { background: transparent; }
  }

  /* ==================== MOTION ==================== */
  @keyframes partsFadeIn {
    from { opacity: 0; }
    to   { opacity: 1; }
  }

  /* outside click bounce */
  @keyframes partsModalBounce {
    0%   { transform: scale(1); }
    25%  { transform: scale(.98); }
    50%  { transform: scale(1.015); }
    75%  { transform: scale(.995); }
    100% { transform: scale(1); }
  }

  .parts-modal.bounce { animation: partsModalBounce .35s ease; }

  @media (prefers-reduced-motion: reduce) {
    .parts-modal-overlay.active,
    .parts-modal.bounce,
    .parts-table-card tr.is-new { animation: none; }
  }

  /* ==================== RESPONSIVE ==================== */
  @media (max-width: 700px) {
    .parts-modal-overlay { padding: 8px; }

    .parts-modal {
      height: 95vh;
      max-height: 95vh;
    }

    .parts-modal-fields,
    .parts-modal-fields.has-subpc { grid-template-columns: 1fr; }

    .parts-modal-header,
    .parts-modal-body,
    .parts-modal-footer { padding-left: 16px; padding-right: 16px; }
  }
</style>


<div class="parts-modal-overlay" id="partsModal"
     data-type="<?= htmlspecialchars($lineType) ?>"
     data-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/line_options.php') ?>"
     data-scan-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/save_parts.php') ?>"
     data-update-endpoint="<?= htmlspecialchars(($navBase ?? '') . 'api/user/update_parts.php') ?>">

  <div class="parts-modal" role="dialog"
       aria-modal="true" aria-labelledby="partsModalTitle">

    <!-- HEADER -->
    <div class="parts-modal-header">
      <h2 class="page-title" id="partsModalTitle"><?= htmlspecialchars($modalTitle ?? $pageTitle ?? 'Inventory') ?></h2>

      <button type="button"
              class="parts-modal-close"
              id="closePartsModal"
              aria-label="Close">
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M18 6L6 18M6 6l12 12"/>
        </svg>
      </button>
    </div>

    <!-- BODY -->
    <div class="parts-modal-body">

      <!-- SECTION, LOCATION AND SUB PC (Final only) -->
      <div class="parts-modal-fields<?= $isFinal ? ' has-subpc' : '' ?>">

        <div class="nexus-field">
          <label for="modalSection">Section</label>
          <select id="modalSection" class="nexus-form-control">
            <option value="">Choose Section...</option>
          </select>
        </div>

        <div class="nexus-field">
          <label for="modalLocation">Location</label>
          <select id="modalLocation" class="nexus-form-control">
            <option value="">Choose Location...</option>
          </select>
        </div>

        <?php if ($isFinal): ?>
        <div class="nexus-field">
          <label for="modalSubPc">Sub PC no.</label>
          <select id="modalSubPc" class="nexus-form-control" required>
            <option value="">Choose Sub PC...</option>
            <?php for ($i = 1; $i <= 20; $i++): ?>
              <option value="<?= $i ?>"><?= $i ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <?php endif; ?>

      </div>

      <!-- QR SCANNER -->
      <div class="nexus-field">
        <label for="partsQrScan">Scan Kanban QR Code</label>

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

          <input type="text"
                 id="partsQrScan"
                 class="nexus-form-control"
                 placeholder="Scan or enter Kanban QR code..."
                 autocomplete="off">
        </div>

        <p class="parts-scan-msg" id="partsScanMsg" role="status" aria-live="polite"></p>
      </div>

      <!-- INVENTORY TABLE -->
      <div class="parts-table-section">

        <div class="parts-table-heading">Scanned Inventory</div>

        <div class="nexus-card parts-table-card">
          <div class="nexus-table-scroll">
            <table class="nexus-table">

              <thead>
                <tr>
                  <th>Kanban No.</th>
                  <?php if ($isFinal): ?><th>Sub PC</th><?php endif; ?>
                  <th>Part Code</th>
                  <th>Part Name</th>
                  <th>Length</th>
                  <th>Kanban Count</th>
                  <th>Verified Count</th>
                </tr>
              </thead>

              <tbody id="partsInventoryBody">
                <tr>
                  <td colspan="<?= $isFinal ? 7 : 6 ?>">
                    <div class="nexus-state">Scan a QR code to add inventory records.</div>
                  </td>
                </tr>
              </tbody>

            </table>
          </div>
        </div>

      </div>

    </div>

    <!-- FOOTER -->
    <div class="parts-modal-footer">

      <button type="button"
              class="btn nexus-btn-secondary"
              id="closePartsModalFooter">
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

  const modal = document.getElementById('partsModal');
  const openBtn = document.getElementById('btnAdd');
  const closeBtn = document.getElementById('closePartsModal');
  const cancelBtn = document.getElementById('closePartsModalFooter');

  const sectionFilter = document.getElementById('sectionFilter');
  const locationFilter = document.getElementById('locationFilter');

  const modalSection = document.getElementById('modalSection');
  const modalLocation = document.getElementById('modalLocation');
  const modalSubPc = document.getElementById('modalSubPc'); // only exists on the Final page

  const qrInput = document.getElementById('partsQrScan');

  const isFinal = modal.dataset.type === 'Final';

  let lineRows = [];

function fillSelect(select, values, placeholder) {
  select.innerHTML = '';
  select.add(new Option(placeholder, ''));
  values.forEach(v => select.add(new Option(v, v)));
}

function renderSections() {
  const sections = [...new Set(lineRows.map(r => r.section))];
  fillSelect(modalSection, sections, 'Choose Section...');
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
  const { type, endpoint } = modal.dataset;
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

modalSection.addEventListener('change', renderLocations);

function openModal() {
  if (!lineRows.length) loadLineOptions(); // load once, keep selections between opens
  modal.classList.add('active');
  setTimeout(() => qrInput.focus(), 100);
}
  function closeModal() {
    modal.classList.remove('active');
  }
  function bounceModal() {
  modal.querySelector('.parts-modal').classList.remove('bounce');

  // Restart animation
  void modal.querySelector('.parts-modal').offsetWidth;

  modal.querySelector('.parts-modal').classList.add('bounce');
}

  openBtn.addEventListener('click', openModal);
  closeBtn.addEventListener('click', closeModal);
  cancelBtn.addEventListener('click', closeModal);

modal.addEventListener('click', function (event) {
  if (event.target === modal) {
    bounceModal();
  }
});
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && modal.classList.contains('active')) {
      closeModal();
    }
  });

  // ==================== KANBAN SCANNING ====================
  // Every scan is saved right away. Editing Length or Verified Count updates that saved row.
  const scanMsg = document.getElementById('partsScanMsg');
  const tableBody = document.getElementById('partsInventoryBody');

  // scanned QR -> its <tr> (null while the scan is being saved).
  // Tracking in-flight scans too means a scanner firing twice never double-saves.
  const records = new Map();

  // row -> { item, verified input, length input, last saved values }
  const rowState = new WeakMap();

  function setScanMsg(text, isError) {
    scanMsg.textContent = text;
    scanMsg.classList.toggle('is-error', Boolean(isError));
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
    verified.className = 'nexus-form-control parts-count-input';
    verified.setAttribute('aria-label', 'Verified count for ' + item.partscode);

    // Length: empty means "None"; accepts whole numbers or decimals.
    const lengthInput = document.createElement('input');
    lengthInput.type = 'number';
    lengthInput.min = '0';
    lengthInput.step = 'any';
    lengthInput.value = item.length ?? '';
    lengthInput.placeholder = 'None';
    lengthInput.className = 'nexus-form-control parts-count-input';
    lengthInput.setAttribute('aria-label', 'Length for ' + item.partscode);

    // Enter moves to the next field (length -> verified count -> scan field).
    lengthInput.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      verified.focus();
    });

    verified.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      qrInput.focus();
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

    tr.append(makeCell(item.kanban_number));
    if (isFinal) tr.append(makeCell(item.sub_pc)); // Sub PC: Final only
    tr.append(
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
      setScanMsg(message, true);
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
      const { res, data } = await postJson(modal.dataset.updateEndpoint, {
        type: modal.dataset.type,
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
      setScanMsg('Updated ' + item.partscode + '.', false);
    } catch (err) {
      console.error('Update failed:', err);
      restore('Update failed. The previous value was restored.');
    }
  }

 async function handleScan(qr) {
  const section  = modalSection.value;
  const location = modalLocation.value;
  const subPc    = isFinal ? Number(modalSubPc.value) : null;

  if (!section || !location) {
    setScanMsg('Choose a section and location before scanning.', true);
    return;
  }

  if (isFinal && !(Number.isInteger(subPc) && subPc >= 1 && subPc <= 20)) {
    setScanMsg('Choose a Sub PC no. (1 to 20) before scanning.', true);
    modalSubPc.focus();
    return;
  }

  // same rule as the server: QR + section + location (+ sub PC for Final)
  const key = [section, location, subPc ?? '', qr].join('|');

  if (records.has(key)) {
    const existing = records.get(key);
    if (existing) flashRow(existing);
    setScanMsg('Already scanned.', true);
    return;
  }

  records.set(key, null);

  try {
    const { res, data } = await postJson(modal.dataset.scanEndpoint, {
      type: modal.dataset.type,
      section,
      location,
      sub_pc: subPc,
      qr
    });

    if (res.status === 409) {
      records.delete(key);
      setScanMsg('Already scanned.', true);
      return;
    }

    if (!res.ok) throw new Error(data.error || res.status);

    if (!data.found) {
      records.delete(key);
      setScanMsg('Kanban not found in the master list.', true);
      return;
    }

    records.set(key, addRecord({ ...data.item, sub_pc: subPc }));
    setScanMsg('Saved ' + data.item.partscode + '.', false);
  } catch (err) {
    console.error('Scan save failed:', err);
    records.delete(key);
    setScanMsg('Could not save the scan. Please scan again.', true);
  }
}

  qrInput.addEventListener('keydown', function (event) {
    if (event.key !== 'Enter') return;

    event.preventDefault();

    const qrValue = qrInput.value.trim();
    if (!qrValue) return;

    qrInput.value = ''; // clear immediately so the next scan starts clean
    handleScan(qrValue);
  });

})();
</script>
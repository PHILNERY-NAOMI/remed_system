document.addEventListener('DOMContentLoaded', function () {

  const toast = document.getElementById('toast');
  const toastMessage = document.getElementById('toastMessage');

  function showToast(message, type = 'success') {
    toast.className = 'toast show ' + type;
    toastMessage.textContent = message;
    setTimeout(() => { toast.classList.remove('show'); }, 3200);
  }

  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  /* =========================================================
     SIDEBAR NAVIGATION (Overview / Inventory / Orders / ...)
     ========================================================= */
  const navLinks = document.querySelectorAll('.ph-nav-link');
  const sections = document.querySelectorAll('.ph-section');

  function goToSection(name) {
    navLinks.forEach(l => l.classList.toggle('active', l.dataset.section === name));
    sections.forEach(s => s.classList.toggle('active', s.id === 'section-' + name));
    document.getElementById('phSidebar')?.classList.remove('open');
  }

  navLinks.forEach(link => {
    link.addEventListener('click', () => goToSection(link.dataset.section));
  });

  // Mobile sidebar toggle
  const sidebar = document.querySelector('.ph-sidebar');
  const mobileToggle = document.getElementById('phMobileToggle');
  if (mobileToggle && sidebar) {
    mobileToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  }

  /* =========================================================
     INVENTORY SUB-TABS (My Inventory / Drug Catalog)
     ========================================================= */
  const subtabLinks = document.querySelectorAll('[data-subtab]');
  const subsections = document.querySelectorAll('.ph-subsection');

  function goToSubtab(name) {
    subtabLinks.forEach(l => l.classList.toggle('active', l.dataset.subtab === name));
    subsections.forEach(s => s.classList.toggle('active', s.id === 'subtab-' + name));
  }

  subtabLinks.forEach(link => {
    link.addEventListener('click', function (e) {
      e.preventDefault();
      goToSubtab(this.dataset.subtab);
    });
  });

  // Quick action cards on the overview page jump straight into a section/subtab
  document.querySelectorAll('.ph-quick-action').forEach(btn => {
    btn.addEventListener('click', function () {
      if (this.dataset.goto) goToSection(this.dataset.goto);
      if (this.dataset.tab) goToSubtab(this.dataset.tab);
      if (this.id === 'quickAddCustomBtn') {
        setTimeout(() => openCustomDrugModal(), 150);
      }
    });
  });

  /* =========================================================
     MODAL HELPERS
     ========================================================= */
  function openModal(id) { document.getElementById(id).classList.add('active'); }
  function closeModal(id) { document.getElementById(id).classList.remove('active'); }

  document.querySelectorAll('.ph-modal-close').forEach(btn => {
    btn.addEventListener('click', () => closeModal(btn.dataset.close));
  });
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) overlay.classList.remove('active');
    });
  });

  /* =========================================================
     EXPIRY BADGE HELPER (mirrors the PHP logic server-side)
     ========================================================= */
  function expiryBadge(expiryDate) {
    if (!expiryDate) return { label: '—', cls: 'total' };
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const expiry = new Date(expiryDate + 'T00:00:00');
    const daysLeft = Math.round((expiry - today) / 86400000);
    const label = expiry.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    let cls = 'approved';
    if (daysLeft < 0) cls = 'rejected';
    else if (daysLeft <= 30) cls = 'pending';
    return { label, cls };
  }

  /* =========================================================
     BUILD / INSERT / REPLACE AN INVENTORY TABLE ROW
     ========================================================= */
  const inventoryTableBody = document.getElementById('inventoryTableBody');

  function buildRowHtml(item) {
    const badge = expiryBadge(item.expiry_date);
    const rxHtml = parseInt(item.requires_prescription, 10) === 1
      ? '<span class="status-badge rejected">Rx Required</span>'
      : '<span class="status-badge approved">OTC</span>';

    return `
      <td>
        <div class="name-cell">
          <span class="avatar-placeholder"><i class="fas fa-pills"></i></span>
          <div>
            <div style="font-weight:600;">${escapeHtml(item.drug_name)}</div>
            <div style="font-size:12px;color:var(--text-muted);">${escapeHtml(item.dosage || '—')}</div>
          </div>
        </div>
      </td>
      <td class="cell-category">${escapeHtml(item.category || '—')}</td>
      <td>${rxHtml}</td>
      <td class="cell-quantity">${parseInt(item.quantity, 10)}</td>
      <td class="cell-price">$${parseFloat(item.unit_price).toFixed(2)}</td>
      <td><span class="status-badge ${badge.cls} cell-expiry">${badge.label}</span></td>
      <td class="cell-batch">${escapeHtml(item.batch_number || '—')}</td>
      <td>
        <div class="table-actions">
          <button class="btn-sm btn-view btn-edit-item"
            data-id="${item.id}"
            data-name="${escapeHtml(item.drug_name)}"
            data-dosage="${escapeHtml(item.dosage || '')}"
            data-category="${escapeHtml(item.category || '')}"
            data-rx="${parseInt(item.requires_prescription, 10)}"
            data-quantity="${parseInt(item.quantity, 10)}"
            data-price="${parseFloat(item.unit_price)}"
            data-expiry="${item.expiry_date || ''}"
            data-batch="${escapeHtml(item.batch_number || '')}"
            data-manufacturer="${escapeHtml(item.manufacturer || '')}"
            data-notes="${escapeHtml(item.notes || '')}"
          ><i class="fas fa-pen"></i> Edit</button>
          <button class="btn-sm btn-reject btn-delete-item" data-id="${item.id}">
            <i class="fas fa-trash"></i> Delete
          </button>
        </div>
      </td>`;
  }

  function insertInventoryRow(item) {
    const emptyRow = document.getElementById('inventoryEmptyRow');
    if (emptyRow) emptyRow.remove();

    const tr = document.createElement('tr');
    tr.setAttribute('data-row-id', item.id);
    tr.innerHTML = buildRowHtml(item);
    inventoryTableBody.prepend(tr);
    attachRowEvents(tr);
  }

  function replaceInventoryRow(item) {
    const tr = inventoryTableBody.querySelector(`tr[data-row-id="${item.id}"]`);
    if (!tr) { insertInventoryRow(item); return; }
    tr.innerHTML = buildRowHtml(item);
    attachRowEvents(tr);
  }

  function removeInventoryRow(id) {
    const tr = inventoryTableBody.querySelector(`tr[data-row-id="${id}"]`);
    if (tr) tr.remove();

    if (!inventoryTableBody.querySelector('tr[data-row-id]')) {
      const tr2 = document.createElement('tr');
      tr2.id = 'inventoryEmptyRow';
      tr2.innerHTML = `<td colspan="8"><div class="empty-state"><i class="fas fa-box-open"></i>
        No drugs in your inventory yet. Add one from the catalog or create a custom drug.</div></td>`;
      inventoryTableBody.appendChild(tr2);
    }
  }

  /* =========================================================
     ADD FROM CATALOG
     ========================================================= */
  document.querySelectorAll('.btn-add-catalog').forEach(btn => {
    btn.addEventListener('click', function () {
      const d = this.dataset;
      document.getElementById('catalogAddCatalogId').value = d.catalogId;
      document.getElementById('catalogAddName').value = d.name;
      document.getElementById('catalogAddDosageField').value = d.dosage;
      document.getElementById('catalogAddCategoryField').value = d.category;
      document.getElementById('catalogAddRxField').value = d.rx;

      document.getElementById('catalogAddDrugName').textContent = d.name;
      document.getElementById('catalogAddDosage').textContent = d.dosage ? (' • ' + d.dosage) : '';

      const rxBadge = document.getElementById('catalogAddRxBadge');
      if (d.rx === '1') {
        rxBadge.className = 'status-badge rejected';
        rxBadge.textContent = 'Rx Required';
      } else {
        rxBadge.className = 'status-badge approved';
        rxBadge.textContent = 'OTC';
      }

      document.getElementById('catalogAddForm').reset();
      // reset() clears hidden fields too, so re-set them after reset
      document.getElementById('catalogAddCatalogId').value = d.catalogId;
      document.getElementById('catalogAddName').value = d.name;
      document.getElementById('catalogAddDosageField').value = d.dosage;
      document.getElementById('catalogAddCategoryField').value = d.category;
      document.getElementById('catalogAddRxField').value = d.rx;

      openModal('catalogAddModal');
    });
  });

  document.getElementById('catalogAddForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const submitBtn = this.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';

    const formData = new FormData();
    formData.append('source', 'catalog');
    formData.append('catalog_id', document.getElementById('catalogAddCatalogId').value);
    formData.append('quantity', document.getElementById('catalogAddQuantity').value);
    formData.append('unit_price', document.getElementById('catalogAddPrice').value);
    formData.append('expiry_date', document.getElementById('catalogAddExpiry').value);
    formData.append('batch_number', document.getElementById('catalogAddBatch').value);
    formData.append('manufacturer', document.getElementById('catalogAddManufacturer').value);
    formData.append('notes', document.getElementById('catalogAddNotes').value);

    fetch('actions/inventory_add.php', { method: 'POST', body: formData })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          insertInventoryRow(data.item);
          showToast(data.message, 'success');
          closeModal('catalogAddModal');
        } else {
          showToast(data.message || 'Could not add this drug.', 'error');
        }
      })
      .catch(() => showToast('Something went wrong. Please try again.', 'error'))
      .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      });
  });

  /* =========================================================
     ADD CUSTOM DRUG / EDIT DRUG (shared modal + form)
     ========================================================= */
  const drugForm = document.getElementById('drugForm');
  const drugFormTitle = document.getElementById('drugFormTitle');
  const drugFormSubmitBtn = document.getElementById('drugFormSubmitBtn');

  function openCustomDrugModal() {
    drugForm.reset();
    document.getElementById('drugFormMode').value = 'add';
    document.getElementById('drugFormItemId').value = '';
    drugFormTitle.innerHTML = '<i class="fas fa-pen-to-square"></i> Add Custom Drug';
    drugFormSubmitBtn.innerHTML = '<i class="fas fa-plus"></i> Add Drug';
    openModal('drugFormModal');
  }

  document.getElementById('openCustomDrugBtn').addEventListener('click', openCustomDrugModal);

  function attachRowEvents(scope) {
    scope.querySelectorAll('.btn-edit-item').forEach(btn => {
      btn.addEventListener('click', function () {
        const d = this.dataset;
        document.getElementById('drugFormMode').value = 'edit';
        document.getElementById('drugFormItemId').value = d.id;
        document.getElementById('drugFormName').value = d.name;
        document.getElementById('drugFormDosage').value = d.dosage;
        document.getElementById('drugFormCategory').value = d.category;
        document.getElementById('drugFormRx').value = d.rx;
        document.getElementById('drugFormQuantity').value = d.quantity;
        document.getElementById('drugFormPrice').value = d.price;
        document.getElementById('drugFormExpiry').value = d.expiry;
        document.getElementById('drugFormBatch').value = d.batch;
        document.getElementById('drugFormManufacturer').value = d.manufacturer;
        document.getElementById('drugFormNotes').value = d.notes;

        drugFormTitle.innerHTML = '<i class="fas fa-pen-to-square"></i> Edit ' + escapeHtml(d.name);
        drugFormSubmitBtn.innerHTML = '<i class="fas fa-check"></i> Save Changes';
        openModal('drugFormModal');
      });
    });

    scope.querySelectorAll('.btn-delete-item').forEach(btn => {
      btn.addEventListener('click', function () {
        const id = this.dataset.id;
        if (!confirm('Remove this drug from your inventory? This cannot be undone.')) return;

        const formData = new FormData();
        formData.append('id', id);

        fetch('actions/inventory_delete.php', { method: 'POST', body: formData })
          .then(res => res.json())
          .then(data => {
            if (data.success) {
              removeInventoryRow(id);
              showToast(data.message, 'success');
            } else {
              showToast(data.message || 'Could not delete this item.', 'error');
            }
          })
          .catch(() => showToast('Something went wrong. Please try again.', 'error'));
      });
    });
  }

  // Wire up the rows that were already rendered server-side on page load.
  attachRowEvents(inventoryTableBody);

  drugForm.addEventListener('submit', function (e) {
    e.preventDefault();
    const mode = document.getElementById('drugFormMode').value;
    const isEdit = mode === 'edit';

    const submitBtn = drugFormSubmitBtn;
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

    const formData = new FormData();
    if (isEdit) formData.append('id', document.getElementById('drugFormItemId').value);
    else formData.append('source', 'custom');
    formData.append('drug_name', document.getElementById('drugFormName').value.trim());
    formData.append('dosage', document.getElementById('drugFormDosage').value.trim());
    formData.append('category', document.getElementById('drugFormCategory').value.trim());
    formData.append('requires_prescription', document.getElementById('drugFormRx').value);
    formData.append('quantity', document.getElementById('drugFormQuantity').value);
    formData.append('unit_price', document.getElementById('drugFormPrice').value);
    formData.append('expiry_date', document.getElementById('drugFormExpiry').value);
    formData.append('batch_number', document.getElementById('drugFormBatch').value.trim());
    formData.append('manufacturer', document.getElementById('drugFormManufacturer').value.trim());
    formData.append('notes', document.getElementById('drugFormNotes').value.trim());

    const endpoint = isEdit ? 'actions/inventory_update.php' : 'actions/inventory_add.php';

    fetch(endpoint, { method: 'POST', body: formData })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          if (isEdit) replaceInventoryRow(data.item);
          else insertInventoryRow(data.item);
          showToast(data.message, 'success');
          closeModal('drugFormModal');
        } else {
          showToast(data.message || 'Please check the form and try again.', 'error');
        }
      })
      .catch(() => showToast('Something went wrong. Please try again.', 'error'))
      .finally(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
      });
  });

  /* =========================================================
     LIVE CATALOG SEARCH (client-side filter, no round trip)
     ========================================================= */
  const catalogSearchInput = document.getElementById('catalogSearchInput');
  if (catalogSearchInput) {
    catalogSearchInput.addEventListener('input', function () {
      const query = this.value.trim().toLowerCase();
      const rows = document.querySelectorAll('#catalogTable .catalog-row');
      let visibleCount = 0;

      rows.forEach(row => {
        const match = row.dataset.search.includes(query);
        row.style.display = match ? '' : 'none';
        if (match) visibleCount++;
      });

      document.getElementById('catalogNoResults').style.display = visibleCount === 0 ? 'block' : 'none';
    });
  }

});


// Pharmacy GPS location capture
function setPharmacyLocation(){
  const status=document.getElementById('pharmacyLocationStatus');
  if(!navigator.geolocation){ alert('GPS is not supported'); return; }
  status.innerHTML='Getting location...';
  navigator.geolocation.getCurrentPosition(function(pos){
    fetch('actions/save_pharmacy_location.php',{
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body:'latitude='+pos.coords.latitude+'&longitude='+pos.coords.longitude
    }).then(r=>r.text()).then(()=>{
      status.innerHTML='Location saved successfully.';
    });
  }, function(){
    status.innerHTML='Unable to get location. Please allow GPS access.';
  });
}

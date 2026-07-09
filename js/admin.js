document.addEventListener('DOMContentLoaded', function () {

  const modal = document.getElementById('detailModal');
  const toast = document.getElementById('toast');
  const toastMessage = document.getElementById('toastMessage');

  let currentPharmacyId = null;

  /* ---------- Toast helper ---------- */
  function showToast(message, type = 'success') {
    toast.className = 'toast show ' + type;
    toastMessage.textContent = message;
    setTimeout(() => { toast.classList.remove('show'); }, 3200);
  }

  /* ---------- Status badge helper ---------- */
  function statusBadgeHtml(status) {
    return `<span class="status-badge ${status}">${status}</span>`;
  }

  /* ---------- Open detail modal ---------- */
  document.querySelectorAll('.btn-view').forEach(btn => {
    btn.addEventListener('click', function () {
      const d = this.dataset;
      currentPharmacyId = d.id;

      document.getElementById('modalPharmacyName').textContent = d.name;
      document.getElementById('modalOwnerName').textContent = d.owner;
      document.getElementById('modalStatusBadgeWrap').innerHTML = statusBadgeHtml(d.status);
      document.getElementById('modalEmail').textContent = d.email;
      document.getElementById('modalPhone').textContent = d.phone;
      document.getElementById('modalExperience').textContent = d.experience + ' years';
      document.getElementById('modalLocation').textContent = d.area + ', ' + d.city;
      document.getElementById('modalRegistered').textContent = d.registered;

      // Avatar
      const avatarImg = document.getElementById('modalAvatarImg');
      const avatarPlaceholder = document.getElementById('modalAvatarPlaceholder');
      if (d.profile) {
        avatarImg.src = d.profile;
        avatarImg.style.display = 'block';
        avatarPlaceholder.style.display = 'none';
      } else {
        avatarImg.style.display = 'none';
        avatarPlaceholder.style.display = 'flex';
      }

      // License document (PDF) — larger embedded view + open-in-new-tab link
      const frame = document.getElementById('modalLicenseFrame');
      const noLicense = document.getElementById('modalNoLicense');
      const openLink = document.getElementById('modalLicenseOpenLink');
      if (d.license) {
        frame.src = d.license;
        frame.style.display = 'block';
        noLicense.style.display = 'none';
        openLink.href = d.license;
        openLink.style.display = 'inline';
      } else {
        frame.removeAttribute('src');
        frame.style.display = 'none';
        noLicense.style.display = 'block';
        openLink.style.display = 'none';
      }

      // Disable approve/reject in modal if already in that status
      document.getElementById('modalApproveBtn').disabled = (d.status === 'approved');
      document.getElementById('modalRejectBtn').disabled = (d.status === 'rejected');

      modal.classList.add('active');
    });
  });

  /* ---------- Close modal ---------- */
  document.getElementById('detailCloseBtn').addEventListener('click', () => {
    modal.classList.remove('active');
    document.getElementById('modalLicenseFrame').removeAttribute('src'); // stop loading PDF in background
  });
  modal.addEventListener('click', (e) => {
    if (e.target === modal) {
      modal.classList.remove('active');
      document.getElementById('modalLicenseFrame').removeAttribute('src');
    }
  });

  /* ---------- Approve / Reject (shared logic) ---------- */
  function updateStatus(pharmacyId, action, triggerBtn) {
    const originalHTML = triggerBtn ? triggerBtn.innerHTML : null;
    if (triggerBtn) {
      triggerBtn.disabled = true;
      triggerBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ...';
    }

    fetch('actions/update_pharmacy_status.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `pharmacy_id=${encodeURIComponent(pharmacyId)}&action=${encodeURIComponent(action)}`,
    })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          showToast(data.message, 'success');
          setTimeout(() => window.location.reload(), 700);
        } else {
          showToast(data.message || 'Something went wrong.', 'error');
          if (triggerBtn) {
            triggerBtn.disabled = false;
            triggerBtn.innerHTML = originalHTML;
          }
        }
      })
      .catch(() => {
        showToast('Could not reach the server.', 'error');
        if (triggerBtn) {
          triggerBtn.disabled = false;
          triggerBtn.innerHTML = originalHTML;
        }
      });
  }

  // Row-level approve/reject buttons
  document.querySelectorAll('.btn-approve, .btn-reject').forEach(btn => {
    btn.addEventListener('click', function () {
      updateStatus(this.dataset.id, this.dataset.action, this);
    });
  });

  // Modal approve/reject buttons
  document.getElementById('modalApproveBtn').addEventListener('click', function () {
    if (currentPharmacyId) updateStatus(currentPharmacyId, 'approve', this);
  });
  document.getElementById('modalRejectBtn').addEventListener('click', function () {
    if (currentPharmacyId) updateStatus(currentPharmacyId, 'reject', this);
  });
});

<?php
/**
 * admin_dashboard.php
 * Admin-only dashboard listing pharmacy registrations. Excludes
 * password_hash from every query — admins should never see passwords.
 */
require __DIR__ . '/includes/admin_auth.php';
require_admin_login();

require __DIR__ . '/config/db.php';

// ---------- Status filter ----------
$allowedStatuses = ['all', 'pending', 'approved', 'rejected'];
$statusFilter = $_GET['status'] ?? 'all';
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

// ---------- Counts for stat cards ----------
$counts = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
$countStmt = $pdo->query('SELECT status, COUNT(*) AS c FROM pharmacies GROUP BY status');
foreach ($countStmt->fetchAll() as $row) {
    $counts[$row['status']] = (int) $row['c'];
    $counts['total'] += (int) $row['c'];
}

// ---------- Pharmacy list (never select password_hash) ----------
$sql = 'SELECT id, pharmacy_name, owner_name, email, years_experience, city, area,
               phone_number, profile_picture, license_document, status, created_at
        FROM pharmacies';
$params = [];

if ($statusFilter !== 'all') {
    $sql .= ' WHERE status = :status';
    $params['status'] = $statusFilter;
}

$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pharmacies = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Remed</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/auth.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>

<!-- ================= ADMIN TOPBAR ================= -->
<div class="admin-topbar">
  <div class="container">
    <a href="index.php" class="logo">
      <span class="logo-mark"><i class="fas fa-mortar-pestle"></i></span>
      <span>Remed<small>ADMIN PANEL</small></span>
    </a>
    <div class="admin-topbar-actions">
      <span class="admin-name"><i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['admin_name']) ?></span>
      <a href="actions/admin_logout.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Log out</a>
    </div>
  </div>
</div>

<!-- ================= DASHBOARD ================= -->
<section class="dashboard-section">
  <div class="container">

    <div class="dashboard-heading">
      <div>
        <h1>Pharmacy Registrations</h1>
        <p>Review pharmacy details and license documents before approving accounts.</p>
      </div>
    </div>

    <!-- Stat cards -->
    <div class="stats-row">
      <div class="stat-card total">
        <span class="stat-icon"><i class="fas fa-store"></i></span>
        <div><div class="stat-value"><?= $counts['total'] ?></div><div class="stat-label">Total Registrations</div></div>
      </div>
      <div class="stat-card pending">
        <span class="stat-icon"><i class="fas fa-clock"></i></span>
        <div><div class="stat-value"><?= $counts['pending'] ?></div><div class="stat-label">Pending Review</div></div>
      </div>
      <div class="stat-card approved">
        <span class="stat-icon"><i class="fas fa-check-circle"></i></span>
        <div><div class="stat-value"><?= $counts['approved'] ?></div><div class="stat-label">Approved</div></div>
      </div>
      <div class="stat-card rejected">
        <span class="stat-icon"><i class="fas fa-times-circle"></i></span>
        <div><div class="stat-value"><?= $counts['rejected'] ?></div><div class="stat-label">Rejected</div></div>
      </div>
    </div>

    <!-- Filter tabs -->
    <div class="filter-tabs">
      <a href="?status=all" class="<?= $statusFilter === 'all' ? 'active' : '' ?>">All (<?= $counts['total'] ?>)</a>
      <a href="?status=pending" class="<?= $statusFilter === 'pending' ? 'active' : '' ?>">Pending (<?= $counts['pending'] ?>)</a>
      <a href="?status=approved" class="<?= $statusFilter === 'approved' ? 'active' : '' ?>">Approved (<?= $counts['approved'] ?>)</a>
      <a href="?status=rejected" class="<?= $statusFilter === 'rejected' ? 'active' : '' ?>">Rejected (<?= $counts['rejected'] ?>)</a>
    </div>

    <!-- Table -->
    <div class="table-card">
      <?php if (empty($pharmacies)): ?>
        <div class="empty-state">
          <i class="fas fa-inbox"></i>
          No pharmacy registrations found<?= $statusFilter !== 'all' ? ' for this filter' : '' ?>.
        </div>
      <?php else: ?>
        <table class="pharmacy-table">
          <thead>
            <tr>
              <th>Pharmacy</th>
              <th>Owner</th>
              <th>Email</th>
              <th>Location</th>
              <th>Experience</th>
              <th>Registered</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pharmacies as $p): ?>
              <tr>
                <td>
                  <div class="name-cell">
                    <?php if ($p['profile_picture']): ?>
                      <img src="<?= htmlspecialchars($p['profile_picture']) ?>" class="avatar-thumb" alt="">
                    <?php else: ?>
                      <span class="avatar-placeholder"><i class="fas fa-clinic-medical"></i></span>
                    <?php endif; ?>
                    <?= htmlspecialchars($p['pharmacy_name']) ?>
                  </div>
                </td>
                <td><?= htmlspecialchars($p['owner_name']) ?></td>
                <td><?= htmlspecialchars($p['email']) ?></td>
                <td><?= htmlspecialchars($p['area']) ?>, <?= htmlspecialchars($p['city']) ?></td>
                <td><?= (int) $p['years_experience'] ?> yrs</td>
                <td><?= date('M j, Y', strtotime($p['created_at'])) ?></td>
                <td><span class="status-badge <?= htmlspecialchars($p['status']) ?>"><?= htmlspecialchars($p['status']) ?></span></td>
                <td>
                  <div class="table-actions">
                    <button
                      class="btn-sm btn-view"
                      data-id="<?= $p['id'] ?>"
                      data-name="<?= htmlspecialchars($p['pharmacy_name']) ?>"
                      data-owner="<?= htmlspecialchars($p['owner_name']) ?>"
                      data-email="<?= htmlspecialchars($p['email']) ?>"
                      data-phone="<?= htmlspecialchars($p['phone_number']) ?>"
                      data-experience="<?= (int) $p['years_experience'] ?>"
                      data-city="<?= htmlspecialchars($p['city']) ?>"
                      data-area="<?= htmlspecialchars($p['area']) ?>"
                      data-status="<?= htmlspecialchars($p['status']) ?>"
                      data-registered="<?= date('M j, Y', strtotime($p['created_at'])) ?>"
                      data-profile="<?= htmlspecialchars($p['profile_picture'] ?? '') ?>"
                      data-license="<?= htmlspecialchars($p['license_document'] ?? '') ?>"
                    ><i class="fas fa-eye"></i> View</button>

                    <button class="btn-sm btn-approve" data-id="<?= $p['id'] ?>" data-action="approve" <?= $p['status'] === 'approved' ? 'disabled' : '' ?>>
                      <i class="fas fa-check"></i> Approve
                    </button>
                    <button class="btn-sm btn-reject" data-id="<?= $p['id'] ?>" data-action="reject" <?= $p['status'] === 'rejected' ? 'disabled' : '' ?>>
                      <i class="fas fa-times"></i> Reject
                    </button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ================= DETAIL / LICENSE VIEW MODAL ================= -->
<div class="detail-modal-overlay" id="detailModal">
  <div class="detail-modal">
    <div class="detail-modal-header">
      <h3 id="modalPharmacyName">Pharmacy Details</h3>
      <button class="detail-close-btn" id="detailCloseBtn"><i class="fas fa-times"></i></button>
    </div>

    <div class="detail-profile-row">
      <img id="modalAvatarImg" class="detail-avatar" style="display:none;" alt="">
      <span id="modalAvatarPlaceholder" class="detail-avatar-placeholder"><i class="fas fa-clinic-medical"></i></span>
      <div>
        <h4 id="modalOwnerName">—</h4>
        <span id="modalStatusBadgeWrap"></span>
      </div>
    </div>

    <div class="detail-grid">
      <div class="detail-field"><label>Email</label><div id="modalEmail">—</div></div>
      <div class="detail-field"><label>Phone Number</label><div id="modalPhone">—</div></div>
      <div class="detail-field"><label>Years of Experience</label><div id="modalExperience">—</div></div>
      <div class="detail-field"><label>Location</label><div id="modalLocation">—</div></div>
      <div class="detail-field"><label>Registered On</label><div id="modalRegistered">—</div></div>
    </div>

    <div class="license-section">
      <div class="section-label">
        <span>License Document</span>
        <a id="modalLicenseOpenLink" href="#" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> Open in new tab</a>
      </div>
      <iframe id="modalLicenseFrame" class="license-frame" style="display:none;"></iframe>
      <div id="modalNoLicense" class="no-license" style="display:none;">No license document was uploaded.</div>
    </div>

    <div class="detail-modal-footer">
      <button class="btn-modal-reject" id="modalRejectBtn"><i class="fas fa-times"></i> Reject</button>
      <button class="btn-modal-approve" id="modalApproveBtn"><i class="fas fa-check"></i> Approve</button>
    </div>
  </div>
</div>

<!-- ================= TOAST ================= -->
<div class="toast" id="toast">
  <i class="fas fa-check-circle"></i>
  <span id="toastMessage"></span>
</div>

<script src="js/admin.js"></script>
</body>
</html>

<?php
/**
 * pharmacy_dashboard.php
 * The logged-in pharmacy's dashboard.
 *
 * IMPORTANT: the ONLY thing trusted from the session is pharmacy_id.
 * Every detail shown on this page (name, profile picture, inventory...)
 * is fetched fresh from the database using that ID, so switching
 * between two different pharmacy accounts never shows stale or
 * mixed-up information.
 */
require __DIR__ . '/includes/pharmacy_auth.php';
require_pharmacy_login();

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/pharmacy_helpers.php';

$pharmacyId = (int) $_SESSION['pharmacy_id'];
$pharmacy   = get_pharmacy_by_id($pdo, $pharmacyId);

// If the pharmacy record no longer exists (e.g. deleted by admin), bail out.
if (!$pharmacy) {
    header('Location: actions/pharmacy_logout.php');
    exit;
}

$inventory = get_pharmacy_inventory($pdo, $pharmacyId);
$catalog   = get_drug_catalog($pdo);

// ---------- Stat calculations (for the overview cards) ----------
$totalItems    = count($inventory);
$lowStockCount = 0;
$expiringCount = 0;
$expiredCount  = 0;
$today         = new DateTime('today');
$priorityItem  = null; // soonest-expiring item still in date, used on the snapshot card

foreach ($inventory as $item) {
    if ((int) $item['quantity'] <= 10) {
        $lowStockCount++;
    }
    if (!empty($item['expiry_date'])) {
        $expiry = new DateTime($item['expiry_date']);
        $daysLeft = (int) $today->diff($expiry)->format('%r%a');
        if ($daysLeft < 0) {
            $expiredCount++;
        } elseif ($daysLeft <= 30) {
            $expiringCount++;
            if ($priorityItem === null) {
                $priorityItem = $item;
                $priorityDaysLeft = $daysLeft;
            }
        }
    }
}
$healthyCount = max(0, $totalItems - $lowStockCount - $expiredCount);

/**
 * Resolve a stored profile-picture path into something safe to render.
 * This is what actually fixes the "picture doesn't show up" bug: previously
 * the <img> tag was pointed at whatever path was in the database even if
 * that file didn't really exist on disk (e.g. it was never uploaded, was
 * removed, or the path was malformed), which silently rendered a broken
 * image icon. Now we verify the file is actually there first, and fall
 * back to a clean initials avatar whenever it isn't.
 */
function resolve_profile_picture(?string $relativePath): ?string {
    if (!$relativePath) return null;
    $relativePath = ltrim(str_replace('\\', '/', $relativePath), '/');
    $absolutePath = __DIR__ . '/' . $relativePath;
    return is_file($absolutePath) ? $relativePath : null;
}

$profilePicture = resolve_profile_picture($pharmacy['profile_picture'] ?? null);
$pharmacyInitial = strtoupper(substr(trim($pharmacy['pharmacy_name']), 0, 1)) ?: 'P';

/** Small helper so we don't repeat the avatar markup everywhere. */
function render_avatar(?string $picture, string $initial, string $class): string {
    if ($picture) {
        return '<img src="' . htmlspecialchars($picture) . '" class="' . $class . '" alt="">';
    }
    return '<span class="' . $class . ' avatar-initial">' . htmlspecialchars($initial) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — <?= htmlspecialchars($pharmacy['pharmacy_name']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/auth.css">
<link rel="stylesheet" href="css/admin.css">
<style>
/* ===========================================================
   Moving Medicine — Pharmacy Dashboard (redesign)
   Layout language borrowed from the CoachPro-style reference:
   soft gradient backdrop, one floating rounded "shell", a light
   sidebar with a solid accent-blue active pill, and colourful
   rounded stat/insight cards. Colours are pulled straight from
   the site's own palette (--accent-blue etc. from css/style.css)
   so the pharmacy portal matches index.php instead of the old
   dark-navy look.
   =========================================================== */

body.pharmacy-body {
  background: linear-gradient(135deg, #eaf7fb 0%, #eef2fb 45%, #f3eefb 100%);
  min-height: 100vh;
}

.ph-shell {
  display: flex;
  gap: 22px;
  max-width: 1500px;
  margin: 0 auto;
  padding: 22px;
  min-height: 100vh;
  align-items: flex-start;
}

/* ---------- Sidebar ---------- */
.ph-sidebar {
  width: 250px;
  flex-shrink: 0;
  background: #fff;
  border-radius: 22px;
  box-shadow: 0 10px 30px rgba(20,40,70,.07);
  display: flex;
  flex-direction: column;
  position: sticky;
  top: 22px;
  height: calc(100vh - 44px);
  padding: 22px 16px;
}
.ph-logo {
  display: flex;
  align-items: center;
  gap: 12px;
  color: var(--text-dark);
  padding: 4px 8px 22px;
  border-bottom: 1px solid #eef1f6;
  margin-bottom: 18px;
  font-weight: 700;
}
.ph-logo .logo-mark {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  background: linear-gradient(135deg, var(--accent-blue), #7fd8f0);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 17px;
  flex-shrink: 0;
}
.ph-logo small { display: block; font-weight: 600; color: var(--text-muted); font-size: 10px; letter-spacing: .4px; }

.ph-nav {
  display: flex;
  flex-direction: column;
  gap: 5px;
  flex: 1;
}
.ph-nav-link {
  display: flex;
  align-items: center;
  gap: 12px;
  background: transparent;
  border: none;
  color: var(--text-muted);
  padding: 12px 14px;
  border-radius: 12px;
  font-size: 13.5px;
  font-weight: 600;
  font-family: inherit;
  text-align: left;
  cursor: pointer;
  transition: background .15s ease, color .15s ease;
}
.ph-nav-link i { width: 18px; text-align: center; color: var(--text-muted); font-size: 14px; }
.ph-nav-link:hover { background: #f2f7fc; color: var(--text-dark); }
.ph-nav-link.active {
  background: var(--accent-blue);
  color: #fff;
  box-shadow: 0 8px 18px rgba(47,182,224,.35);
}
.ph-nav-link.active i { color: #fff; }

.ph-sidebar-footer { padding-top: 14px; border-top: 1px solid #eef1f6; }
.ph-logout-btn {
  width: 100%;
  justify-content: center;
  background: #fdeceb;
  color: #c8342f;
  border-radius: 12px;
  padding: 12px 14px;
  font-weight: 600;
  font-size: 13.5px;
  display: flex;
  align-items: center;
  gap: 10px;
}
.ph-logout-btn:hover { background: #fbdbd9; }

/* ---------- Main column ---------- */
.ph-main {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

/* ---------- Persistent top bar ---------- */
.ph-topbar {
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 10px 30px rgba(20,40,70,.06);
  padding: 14px 22px;
  display: flex;
  align-items: center;
  gap: 16px;
}
.ph-mobile-toggle {
  display: none;
  background: #f2f4f8;
  border: none;
  width: 38px;
  height: 38px;
  border-radius: 10px;
  color: var(--text-dark);
  font-size: 15px;
  flex-shrink: 0;
}
.mm-topbar-search {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #f5f8fc;
  border-radius: 14px;
  padding: 9px 16px;
  color: var(--text-muted);
  font-size: 13px;
  max-width: 280px;
  flex: 1;
}
.mm-topbar-search i { color: var(--text-muted); }
.ph-topbar-right { display: flex; align-items: center; gap: 14px; margin-left: auto; }
.mm-icon-btn {
  width: 40px;
  height: 40px;
  border-radius: 12px;
  background: #f2f7fc;
  border: none;
  color: var(--accent-blue);
  font-size: 15px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  position: relative;
}
.mm-icon-btn .dot {
  position: absolute;
  top: 8px;
  right: 9px;
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #f2545b;
  border: 1.5px solid #fff;
}
.ph-topbar-divider { width: 1px; height: 30px; background: #eef1f6; }
.ph-topbar-avatar, .ph-welcome-avatar {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  object-fit: cover;
  background: #eaf0fb;
  flex-shrink: 0;
}
.avatar-initial {
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, var(--accent-blue), #7fd8f0);
  color: #fff;
  font-weight: 700;
  font-size: 16px;
}
.ph-topbar-name { display: flex; flex-direction: column; line-height: 1.3; }
.ph-topbar-name strong { font-size: 13.5px; color: var(--text-dark); }
.ph-topbar-name span { font-size: 11.5px; color: var(--text-muted); }

/* ---------- Section switching ---------- */
.ph-section { display: none; }
.ph-section.active { display: block; }

/* ---------- Overview: welcome row ---------- */
.mm-welcome-row { margin-bottom: 20px; }
.mm-eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--accent-blue-dark);
  background: #eaf7fb;
  padding: 5px 14px;
  border-radius: 30px;
  font-size: 12px;
  font-weight: 600;
  margin-bottom: 10px;
}
.mm-welcome-row h1 { font-size: 27px; font-weight: 700; color: var(--text-dark); margin: 0; }

/* ---------- Generic rounded card ---------- */
.mm-card {
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 10px 30px rgba(20,40,70,.06);
  padding: 22px;
}
.mm-card-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}
.mm-card-head h3 { font-size: 14.5px; font-weight: 700; color: var(--text-dark); margin: 0; }
.mm-view-all { font-size: 12px; font-weight: 600; color: var(--accent-blue); text-decoration: none; background: none; border: none; cursor: pointer; font-family: inherit; }
.mm-view-all:hover { color: var(--accent-blue-dark); }

/* ---------- Top row: snapshot + stock health ---------- */
.mm-grid-top {
  display: grid;
  grid-template-columns: 1.1fr 1fr;
  gap: 18px;
  margin-bottom: 18px;
}
.mm-snapshot-meta {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--text-muted);
  font-size: 12.5px;
  font-weight: 500;
  margin-bottom: 16px;
}
.mm-snapshot-meta i { color: var(--accent-blue); }
.mm-priority-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #f7f9fc;
  border-radius: 14px;
  padding: 14px 16px;
  gap: 12px;
}
.mm-priority-drug { display: flex; align-items: center; gap: 12px; }
.mm-priority-icon {
  width: 42px;
  height: 42px;
  border-radius: 12px;
  background: #fff6e0;
  color: #a9781a;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  flex-shrink: 0;
}
.mm-priority-drug strong { display: block; font-size: 13.5px; color: var(--text-dark); }
.mm-priority-drug span { font-size: 11.5px; color: var(--text-muted); }
.mm-priority-badge {
  font-size: 11.5px;
  font-weight: 700;
  padding: 5px 12px;
  border-radius: 20px;
  background: #fdeceb;
  color: #c8342f;
  white-space: nowrap;
}
.mm-empty-priority {
  display: flex;
  align-items: center;
  gap: 12px;
  background: #e7f7ec;
  border-radius: 14px;
  padding: 14px 16px;
  color: #1f8a4c;
  font-size: 13px;
  font-weight: 600;
}
.mm-empty-priority i { font-size: 18px; }

.mm-health-bar-wrap { margin-top: 4px; }
.mm-health-bar {
  display: flex;
  height: 12px;
  border-radius: 20px;
  overflow: hidden;
  background: #eef1f6;
  margin-bottom: 18px;
}
.mm-health-seg.healthy { background: var(--accent-blue); }
.mm-health-seg.low { background: #ffc95c; }
.mm-health-seg.expired { background: #f2545b; }
.mm-health-legend {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  text-align: center;
}
.mm-health-legend .legend-value { font-size: 18px; font-weight: 700; color: var(--text-dark); }
.mm-health-legend .legend-label {
  font-size: 10.5px;
  font-weight: 600;
  color: var(--text-muted);
  text-transform: uppercase;
  letter-spacing: .3px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
}
.mm-health-legend .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.mm-health-legend .dot.healthy { background: var(--accent-blue); }
.mm-health-legend .dot.low { background: #ffc95c; }
.mm-health-legend .dot.expired { background: #f2545b; }

/* ---------- Bottom row: inventory preview + side column ---------- */
.mm-grid-bottom {
  display: grid;
  grid-template-columns: 1.6fr 1fr;
  gap: 18px;
  align-items: start;
}
.mm-preview-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.mm-preview-table th {
  text-align: left;
  color: var(--text-muted);
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: .3px;
  padding: 0 10px 12px;
  font-weight: 600;
}
.mm-preview-table td { padding: 12px 10px; border-top: 1px solid #f2f4f8; vertical-align: middle; }
.mm-preview-table tr:first-child td { border-top: none; }
.mm-drug-cell { display: flex; align-items: center; gap: 10px; }
.mm-drug-cell strong { display: block; font-size: 13px; color: var(--text-dark); }
.mm-drug-cell span { font-size: 11px; color: var(--text-muted); }

.mm-side-col { display: flex; flex-direction: column; gap: 18px; }
.mm-mini-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
}
.mm-mini-card {
  border-radius: 18px;
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.mm-mini-card.blue   { background: var(--card-blue); }
.mm-mini-card.yellow { background: var(--card-yellow); }
.mm-mini-card.pink   { background: var(--card-pink); }
.mm-mini-card.green  { background: var(--card-green); }
.mm-mini-icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: rgba(255,255,255,.65);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 14px;
}
.mm-mini-card.blue .mm-mini-icon   { color: var(--accent-blue-dark); }
.mm-mini-card.yellow .mm-mini-icon { color: #a9781a; }
.mm-mini-card.pink .mm-mini-icon   { color: #c8342f; }
.mm-mini-card.green .mm-mini-icon  { color: #1f8a4c; }
.mm-mini-value { font-size: 20px; font-weight: 700; color: var(--text-dark); }
.mm-mini-label { font-size: 11.5px; color: var(--text-dark); opacity: .7; font-weight: 500; }

.mm-promo-card {
  background: linear-gradient(135deg, var(--accent-blue) 0%, #1a9dc7 100%);
  border-radius: 20px;
  padding: 22px;
  color: #fff;
  position: relative;
  overflow: hidden;
  display: block;
  width: 100%;
  border: none;
  text-align: left;
  cursor: pointer;
  font-family: inherit;
}
.mm-promo-card::after {
  content: '';
  position: absolute;
  right: -30px;
  bottom: -40px;
  width: 140px;
  height: 140px;
  border-radius: 50%;
  background: rgba(255,255,255,.12);
}
.mm-promo-icon {
  width: 42px;
  height: 42px;
  border-radius: 12px;
  background: rgba(255,255,255,.18);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  margin-bottom: 14px;
  position: relative;
  z-index: 1;
}
.mm-promo-card h4 { font-size: 15px; font-weight: 700; margin: 0 0 6px; position: relative; z-index: 1; }
.mm-promo-card p { font-size: 12px; margin: 0 0 16px; color: rgba(255,255,255,.85); position: relative; z-index: 1; }
.mm-promo-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: #fff;
  color: var(--accent-blue-dark);
  padding: 9px 18px;
  border-radius: 20px;
  font-size: 12.5px;
  font-weight: 700;
  position: relative;
  z-index: 1;
}

/* ---------- Section headings (Inventory / Orders / Articles / Reports) ---------- */
.dashboard-heading { margin-bottom: 22px; }

/* ---------- Quick actions ---------- */
.ph-quick-actions { margin-top: 26px; }
.ph-quick-actions h3 { font-size: 15px; font-weight: 700; color: var(--text-dark); margin: 0 0 14px; }
.ph-quick-actions-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.ph-quick-action {
  background: #fff;
  border: none;
  border-radius: 18px;
  padding: 20px;
  display: flex;
  align-items: center;
  gap: 14px;
  font-size: 13.5px;
  font-weight: 600;
  color: var(--text-dark);
  box-shadow: 0 8px 20px rgba(20,40,70,.05);
  text-align: left;
  transition: transform .15s ease, box-shadow .15s ease;
  cursor: pointer;
  font-family: inherit;
}
.ph-quick-action:hover { transform: translateY(-2px); box-shadow: 0 12px 26px rgba(20,40,70,.09); }
.ph-quick-action .qa-icon {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  background: #eaf0fb;
  color: var(--accent-blue);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 17px;
  flex-shrink: 0;
}

/* ---------- Primary pill button (reused across dashboard) ---------- */
.btn-primary-pill {
  background: var(--accent-blue);
  color: #fff;
  border: none;
  padding: 11px 22px;
  border-radius: 24px;
  font-weight: 600;
  font-size: 13.5px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  white-space: nowrap;
  cursor: pointer;
  font-family: inherit;
}
.btn-primary-pill:hover { background: var(--accent-blue-dark); }

/* ---------- Inventory sub-tabs ---------- */
.ph-subtabs { margin-top: 4px; }
.ph-subsection { display: none; }
.ph-subsection.active { display: block; }

/* ---------- Catalog search ---------- */
.ph-catalog-toolbar { margin-bottom: 16px; }
.ph-search-box { position: relative; max-width: 420px; }
.ph-search-box i {
  position: absolute;
  left: 16px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--text-muted);
  font-size: 13px;
}
.ph-search-box input {
  width: 100%;
  padding: 12px 16px 12px 40px;
  border-radius: 24px;
  border: 1.5px solid #e6e9f0;
  font-size: 13.5px;
  font-family: inherit;
  background: #fff;
  outline: none;
}
.ph-search-box input:focus { border-color: var(--accent-blue); box-shadow: 0 0 0 4px rgba(47,182,224,.12); }

/* ---------- Coming soon placeholder ---------- */
.ph-coming-soon {
  background: #fff;
  border: 1px dashed #d5dae3;
  border-radius: 20px;
  padding: 70px 20px;
  text-align: center;
  color: var(--text-muted);
}
.ph-coming-soon i { font-size: 36px; color: #d5dae3; margin-bottom: 14px; display: block; }
.ph-coming-soon h3 { font-size: 16px; color: var(--text-dark); margin: 0 0 6px; }
.ph-coming-soon p { font-size: 13px; margin: 0; }

/* ---------- Inventory / catalog form modal ---------- */
.ph-form-modal { max-width: 560px; text-align: left; padding: 34px 32px; position: relative; max-height: 90vh; overflow-y: auto; border-radius: 22px; }
.ph-form-modal h3 { font-size: 18px; font-weight: 700; color: var(--text-dark); margin: 0 0 18px; display: flex; align-items: center; gap: 10px; }
.ph-form-modal h3 i { color: var(--accent-blue); }
.ph-modal-close { position: absolute; top: 20px; right: 20px; }
.ph-catalog-preview {
  background: #f7f9fc;
  border-radius: 14px;
  padding: 14px 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 20px;
}
.ph-catalog-preview strong { display: block; font-size: 14.5px; color: var(--text-dark); }
.ph-catalog-preview span { font-size: 12.5px; color: var(--text-muted); }

/* ---------- Misc table cell tweaks ---------- */
.cell-quantity, .cell-price { font-weight: 600; }
.table-card { border-radius: 20px; }
.stat-card { border-radius: 18px; border: none; }

/* ---------- Responsive ---------- */
@media (max-width: 1100px) {
  .mm-grid-top { grid-template-columns: 1fr; }
  .mm-grid-bottom { grid-template-columns: 1fr; }
}
@media (max-width: 1000px) {
  .ph-quick-actions-row { grid-template-columns: 1fr; }
}
@media (max-width: 900px) {
  .ph-shell { padding: 0; gap: 0; }
  .ph-sidebar {
    position: fixed;
    left: -260px;
    top: 0;
    z-index: 1200;
    border-radius: 0;
    transition: left .2s ease;
    box-shadow: 10px 0 30px rgba(0,0,0,.2);
    height: 100vh;
  }
  .ph-sidebar.open { left: 0; }
  .ph-mobile-toggle { display: flex; align-items: center; justify-content: center; }
  .ph-main { padding: 14px; gap: 14px; }
  .ph-topbar { border-radius: 16px; }
  .mm-topbar-search { display: none; }
}
@media (max-width: 700px) {
  .mm-mini-grid { grid-template-columns: 1fr 1fr; }
  .mm-health-legend { grid-template-columns: repeat(3, 1fr); }
}
</style>
<script>
function saveFixedPharmacyLocation(){
 const lat=document.getElementById("pharmacyLatitude").value;
 const lng=document.getElementById("pharmacyLongitude").value;
 const status=document.getElementById("pharmacyLocationStatus");
 if(!lat || !lng){
   status.innerHTML="Please enter both latitude and longitude.";
   return;
 }
 fetch("actions/save_pharmacy_location.php",{
   method:"POST",
   headers:{"Content-Type":"application/x-www-form-urlencoded"},
   body:"latitude="+encodeURIComponent(lat)+"&longitude="+encodeURIComponent(lng)
 })
 .then(r=>r.json())
 .then(d=>status.innerHTML=d.message);
}
</script>
</head>
<body class="pharmacy-body">

<div class="ph-shell">

  <!-- ================= SIDEBAR ================= -->
  <aside class="ph-sidebar" id="phSidebar">
    <a href="pharmacy_dashboard.php" class="ph-logo">
      <span class="logo-mark"><i class="fas fa-mortar-pestle"></i></span>
      <span>Remed<small>PHARMACY PORTAL</small></span>
    </a>

    <nav class="ph-nav">
      <button class="ph-nav-link active" data-section="overview">
        <i class="fas fa-chart-pie"></i> Overview
      </button>
      <button class="ph-nav-link" data-section="inventory">
        <i class="fas fa-boxes-stacked"></i> Inventory Management
      </button>
      <button class="ph-nav-link" data-section="orders">
        <i class="fas fa-receipt"></i> Manage Orders
      </button>
      <button class="ph-nav-link" data-section="articles">
        <i class="fas fa-newspaper"></i> Articles
      </button>
      <button class="ph-nav-link" data-section="reports">
        <i class="fas fa-chart-line"></i> Reports
      </button>
    </nav>

    <div class="ph-sidebar-footer">
      <a href="actions/pharmacy_logout.php" class="btn-logout ph-logout-btn">
        <i class="fas fa-sign-out-alt"></i> Log out
      </a>
    </div>
  </aside>

  <!-- ================= MAIN ================= -->
  <div class="ph-main">

    <!-- Persistent topbar -->
    <div class="ph-topbar">
      <button class="ph-mobile-toggle" id="phMobileToggle"><i class="fas fa-bars"></i></button>
      <div class="mm-topbar-search"><i class="fas fa-magnifying-glass"></i> Search...</div>
      <div class="ph-topbar-right">
        <button class="mm-icon-btn" type="button"><i class="fas fa-bell"></i><span class="dot"></span></button>
        <div class="ph-topbar-divider"></div>
        <?= render_avatar($profilePicture, $pharmacyInitial, 'ph-topbar-avatar') ?>
        <div class="ph-topbar-name">
          <strong><?= htmlspecialchars($pharmacy['pharmacy_name']) ?></strong>
          <span><?= htmlspecialchars($pharmacy['area']) ?>, <?= htmlspecialchars($pharmacy['city']) ?></span>
        </div>
      </div>
    </div>

    <!-- ============ SECTION: OVERVIEW ============ -->
    <section class="ph-section active" id="section-overview">

      <div class="mm-welcome-row">
        <span class="mm-eyebrow"><i class="fas fa-hand-sparkles"></i> Welcome back, <?= htmlspecialchars($pharmacy['pharmacy_name']) ?></span>
        <h1>Dashboard</h1>
      </div>

      <div class="mm-grid-top">
        <!-- Pharmacy snapshot -->
        <div class="mm-card">
          <div class="mm-card-head">
            <h3><i class="fas fa-store" style="color:var(--accent-blue);margin-right:6px;"></i>Pharmacy Snapshot</h3>
          </div>
          <div class="mm-snapshot-meta">
            <i class="fas fa-location-dot"></i>
            <span><?= htmlspecialchars($pharmacy['area']) ?>, <?= htmlspecialchars($pharmacy['city']) ?> &nbsp;•&nbsp; Member since <?= date('M Y', strtotime($pharmacy['created_at'])) ?></span>
          </div>
          <?php if ($priorityItem): ?>
            <div class="mm-priority-row">
              <div class="mm-priority-drug">
                <span class="mm-priority-icon"><i class="fas fa-pills"></i></span>
                <div>
                  <strong><?= htmlspecialchars($priorityItem['drug_name']) ?></strong>
                  <span>Qty <?= (int) $priorityItem['quantity'] ?> &nbsp;•&nbsp; Batch <?= htmlspecialchars($priorityItem['batch_number'] ?: '—') ?></span>
                </div>
              </div>
              <span class="mm-priority-badge">
                <?= $priorityDaysLeft <= 0 ? 'Expires today' : 'Expires in ' . $priorityDaysLeft . 'd' ?>
              </span>
            </div>
          <?php else: ?>
            <div class="mm-empty-priority">
              <i class="fas fa-circle-check"></i>
              Nothing expiring in the next 30 days — your stock looks healthy.
            </div>
          <?php endif; ?>
        </div>

        <!-- Stock health -->
        <div class="mm-card">
          <div class="mm-card-head">
            <h3><i class="fas fa-heart-pulse" style="color:var(--accent-blue);margin-right:6px;"></i>Stock Health</h3>
          </div>
          <div class="mm-health-bar-wrap">
            <div class="mm-health-bar">
              <?php if ($totalItems > 0): ?>
                <div class="mm-health-seg healthy" style="width:<?= round($healthyCount / $totalItems * 100) ?>%"></div>
                <div class="mm-health-seg low" style="width:<?= round($lowStockCount / $totalItems * 100) ?>%"></div>
                <div class="mm-health-seg expired" style="width:<?= round($expiredCount / $totalItems * 100) ?>%"></div>
              <?php else: ?>
                <div class="mm-health-seg healthy" style="width:100%"></div>
              <?php endif; ?>
            </div>
            <div class="mm-health-legend">
              <div>
                <div class="legend-value"><?= $healthyCount ?></div>
                <div class="legend-label"><span class="dot healthy"></span>Healthy</div>
              </div>
              <div>
                <div class="legend-value"><?= $lowStockCount ?></div>
                <div class="legend-label"><span class="dot low"></span>Low Stock</div>
              </div>
              <div>
                <div class="legend-value"><?= $expiredCount ?></div>
                <div class="legend-label"><span class="dot expired"></span>Expired</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="mm-grid-bottom">
        <!-- Inventory preview -->
        <div class="mm-card">
          <div class="mm-card-head">
            <h3>Inventory Preview</h3>
            <button type="button" class="mm-view-all ph-quick-action" style="all:unset;cursor:pointer;font-size:12px;font-weight:600;color:var(--accent-blue);" data-goto="inventory" data-tab="my-inventory">View all</button>
          </div>
          <table class="mm-preview-table">
            <thead>
              <tr><th>Drug</th><th>Qty</th><th>Expiry</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php if (empty($inventory)): ?>
                <tr><td colspan="4">
                  <div class="empty-state">
                    <i class="fas fa-box-open"></i>
                    No drugs in your inventory yet.
                  </div>
                </td></tr>
              <?php else: ?>
                <?php foreach (array_slice($inventory, 0, 6) as $item): ?>
                  <?php
                    $expiryClass = 'total';
                    $expiryLabel = '—';
                    if (!empty($item['expiry_date'])) {
                        $expiry = new DateTime($item['expiry_date']);
                        $daysLeft = (int) $today->diff($expiry)->format('%r%a');
                        $expiryLabel = date('M j, Y', strtotime($item['expiry_date']));
                        if ($daysLeft < 0) { $expiryClass = 'rejected'; }
                        elseif ($daysLeft <= 30) { $expiryClass = 'pending'; }
                        else { $expiryClass = 'approved'; }
                    }
                  ?>
                  <tr>
                    <td>
                      <div class="mm-drug-cell">
                        <span class="avatar-placeholder"><i class="fas fa-pills"></i></span>
                        <div>
                          <strong><?= htmlspecialchars($item['drug_name']) ?></strong>
                          <span><?= htmlspecialchars($item['category'] ?: '—') ?></span>
                        </div>
                      </div>
                    </td>
                    <td><?= (int) $item['quantity'] ?></td>
                    <td><?= $expiryLabel ?></td>
                    <td><span class="status-badge <?= $expiryClass ?>"><?= $expiryClass === 'total' ? 'No date' : ($expiryClass === 'rejected' ? 'Expired' : ($expiryClass === 'pending' ? 'Expiring' : 'Good')) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Side column: mini stats + promo -->
        <div class="mm-side-col">
          <div class="stats-row mm-mini-grid">
            <div class="mm-mini-card blue">
              <span class="mm-mini-icon"><i class="fas fa-boxes-stacked"></i></span>
              <div class="mm-mini-value"><?= $totalItems ?></div>
              <div class="mm-mini-label">Drugs in Inventory</div>
            </div>
            <div class="mm-mini-card yellow">
              <span class="mm-mini-icon"><i class="fas fa-triangle-exclamation"></i></span>
              <div class="mm-mini-value"><?= $lowStockCount ?></div>
              <div class="mm-mini-label">Low Stock (≤10)</div>
            </div>
            <div class="mm-mini-card pink">
              <span class="mm-mini-icon"><i class="fas fa-hourglass-half"></i></span>
              <div class="mm-mini-value"><?= $expiringCount ?></div>
              <div class="mm-mini-label">Expiring in 30 Days</div>
            </div>
            <div class="mm-mini-card green">
              <span class="mm-mini-icon"><i class="fas fa-ban"></i></span>
              <div class="mm-mini-value"><?= $expiredCount ?></div>
              <div class="mm-mini-label">Expired Items</div>
            </div>
          </div>

          <button type="button" class="mm-promo-card ph-quick-action" data-goto="inventory" data-tab="my-inventory">
            <span class="mm-promo-icon"><i class="fas fa-book-medical"></i></span>
            <h4>Stock up from the catalog</h4>
            <p>Browse the shared drug catalog and add new items to your inventory in seconds.</p>
            <span class="mm-promo-btn"><i class="fas fa-arrow-right"></i> Go to Inventory</span>
          </button>
        </div>
      </div>

      <div class="ph-quick-actions">
        <h3>Quick actions</h3>
        <div class="ph-quick-actions-row">
          <button class="ph-quick-action" data-goto="inventory" data-tab="catalog">
            <span class="qa-icon"><i class="fas fa-book-medical"></i></span>
            <span>Add drug from catalog</span>
          </button>
          <button class="ph-quick-action" data-goto="inventory" data-tab="my-inventory" id="quickAddCustomBtn">
            <span class="qa-icon"><i class="fas fa-pen-to-square"></i></span>
            <span>Add a custom drug</span>
          </button>
          <button class="ph-quick-action" data-goto="inventory" data-tab="my-inventory">
            <span class="qa-icon"><i class="fas fa-list-check"></i></span>
            <span>View my inventory</span>
          </button>
        </div>
      </div>
    </section>

    <!-- ============ SECTION: INVENTORY ============ -->
    <section class="ph-section" id="section-inventory">
      <div class="dashboard-heading">
        <div>
          <h1>Inventory Management</h1>
          <p>Stock drugs from the shared catalog, or add your own custom drugs.</p>
        </div>
        <button class="btn-primary-pill" id="openCustomDrugBtn"><i class="fas fa-plus"></i> Add Custom Drug</button>
      </div>

      <!-- Inventory sub-tabs -->
      <div class="filter-tabs ph-subtabs">
        <a href="#" class="active" data-subtab="my-inventory">My Inventory (<?= $totalItems ?>)</a>
        <a href="#" data-subtab="catalog">Drug Catalog (<?= count($catalog) ?>)</a>
      </div>

      <!-- ---- My Inventory ---- -->
      <div class="ph-subsection active" id="subtab-my-inventory">
        <div class="table-card">
          <table class="pharmacy-table" id="inventoryTable">
            <thead>
              <tr>
                <th>Drug</th>
                <th>Category</th>
                <th>Prescription</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Expiry</th>
                <th>Batch No.</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="inventoryTableBody">
              <?php if (empty($inventory)): ?>
                <tr id="inventoryEmptyRow">
                  <td colspan="8">
                    <div class="empty-state">
                      <i class="fas fa-box-open"></i>
                      No drugs in your inventory yet. Add one from the catalog or create a custom drug.
                    </div>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($inventory as $item): ?>
                  <?php
                    $expiryClass = '';
                    $expiryLabel = '—';
                    if (!empty($item['expiry_date'])) {
                        $expiry = new DateTime($item['expiry_date']);
                        $daysLeft = (int) $today->diff($expiry)->format('%r%a');
                        $expiryLabel = date('M j, Y', strtotime($item['expiry_date']));
                        if ($daysLeft < 0) { $expiryClass = 'rejected'; }
                        elseif ($daysLeft <= 30) { $expiryClass = 'pending'; }
                        else { $expiryClass = 'approved'; }
                    }
                  ?>
                  <tr data-row-id="<?= $item['id'] ?>">
                    <td>
                      <div class="name-cell">
                        <span class="avatar-placeholder"><i class="fas fa-pills"></i></span>
                        <div>
                          <div style="font-weight:600;"><?= htmlspecialchars($item['drug_name']) ?></div>
                          <div style="font-size:12px;color:var(--text-muted);"><?= htmlspecialchars($item['dosage'] ?? '—') ?></div>
                        </div>
                      </div>
                    </td>
                    <td class="cell-category"><?= htmlspecialchars($item['category'] ?: '—') ?></td>
                    <td>
                      <?php if ($item['requires_prescription']): ?>
                        <span class="status-badge rejected">Rx Required</span>
                      <?php else: ?>
                        <span class="status-badge approved">OTC</span>
                      <?php endif; ?>
                    </td>
                    <td class="cell-quantity"><?= (int) $item['quantity'] ?></td>
                    <td class="cell-price">$<?= number_format((float) $item['unit_price'], 2) ?></td>
                    <td><span class="status-badge <?= $expiryClass ?: 'total' ?> cell-expiry"><?= $expiryLabel ?></span></td>
                    <td class="cell-batch"><?= htmlspecialchars($item['batch_number'] ?: '—') ?></td>
                    <td>
                      <div class="table-actions">
                        <button class="btn-sm btn-view btn-edit-item"
                          data-id="<?= $item['id'] ?>"
                          data-name="<?= htmlspecialchars($item['drug_name']) ?>"
                          data-dosage="<?= htmlspecialchars($item['dosage'] ?? '') ?>"
                          data-category="<?= htmlspecialchars($item['category'] ?? '') ?>"
                          data-rx="<?= (int) $item['requires_prescription'] ?>"
                          data-quantity="<?= (int) $item['quantity'] ?>"
                          data-price="<?= (float) $item['unit_price'] ?>"
                          data-expiry="<?= htmlspecialchars($item['expiry_date'] ?? '') ?>"
                          data-batch="<?= htmlspecialchars($item['batch_number'] ?? '') ?>"
                          data-manufacturer="<?= htmlspecialchars($item['manufacturer'] ?? '') ?>"
                          data-notes="<?= htmlspecialchars($item['notes'] ?? '') ?>"
                        ><i class="fas fa-pen"></i> Edit</button>
                        <button class="btn-sm btn-reject btn-delete-item" data-id="<?= $item['id'] ?>">
                          <i class="fas fa-trash"></i> Delete
                        </button>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ---- Drug Catalog ---- -->
      <div class="ph-subsection" id="subtab-catalog">
        <div class="ph-catalog-toolbar">
          <div class="ph-search-box">
            <i class="fas fa-magnifying-glass"></i>
            <input type="text" id="catalogSearchInput" placeholder="Search the catalog by drug name or category...">
          </div>
        </div>
        <div class="table-card">
          <table class="pharmacy-table" id="catalogTable">
            <thead>
              <tr>
                <th>Drug</th>
                <th>Dosage</th>
                <th>Category</th>
                <th>Prescription</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($catalog)): ?>
                <tr>
                  <td colspan="5">
                    <div class="empty-state">
                      <i class="fas fa-book-medical"></i>
                      The catalog is empty right now.
                    </div>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($catalog as $drug): ?>
                  <tr class="catalog-row"
                      data-search="<?= htmlspecialchars(strtolower($drug['drug_name'] . ' ' . ($drug['category'] ?? ''))) ?>">
                    <td style="font-weight:600;"><?= htmlspecialchars($drug['drug_name']) ?></td>
                    <td><?= htmlspecialchars($drug['dosage'] ?: '—') ?></td>
                    <td><?= htmlspecialchars($drug['category'] ?: '—') ?></td>
                    <td>
                      <?php if ($drug['requires_prescription']): ?>
                        <span class="status-badge rejected">Rx Required</span>
                      <?php else: ?>
                        <span class="status-badge approved">OTC</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <button class="btn-sm btn-approve btn-add-catalog"
                        data-catalog-id="<?= $drug['id'] ?>"
                        data-name="<?= htmlspecialchars($drug['drug_name']) ?>"
                        data-dosage="<?= htmlspecialchars($drug['dosage'] ?? '') ?>"
                        data-category="<?= htmlspecialchars($drug['category'] ?? '') ?>"
                        data-rx="<?= (int) $drug['requires_prescription'] ?>"
                      ><i class="fas fa-plus"></i> Add to Inventory</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <p id="catalogNoResults" class="empty-state" style="display:none;">
          <i class="fas fa-magnifying-glass"></i> No drugs match your search.
        </p>
      </div>
    </section>

    <!-- ============ SECTION: ORDERS (placeholder) ============ -->
    <section class="ph-section" id="section-orders">
      <div class="dashboard-heading"><div><h1>Manage Orders</h1><p>Track and fulfill customer orders.</p></div></div>
      <div class="ph-card"><table class="pharmacy-table"><tr><th>Drug</th><th>Customer</th><th>Phone</th><th>Payment</th><th>Status</th></tr><?php $orders=$pdo->prepare("SELECT * FROM drug_orders WHERE pharmacy_id=? ORDER BY created_at DESC"); $orders->execute([$pharmacyId]); foreach($orders as $o): ?><tr><td><?=htmlspecialchars($o['drug_name'])?></td><td><?=htmlspecialchars($o['customer_name'])?></td><td><?=htmlspecialchars($o['phone_number'])?></td><td><?=htmlspecialchars($o['payment_method'])?></td><td><?=htmlspecialchars($o['status'])?></td></tr><?php endforeach;?></table></div>
    </section>

    <!-- ============ SECTION: ARTICLES (placeholder) ============ -->
    <section class="ph-section" id="section-articles">
      <div class="dashboard-heading"><div><h1>Articles</h1><p>Publish health tips and updates for your customers.</p></div></div>
      <div class="ph-coming-soon"><i class="fas fa-newspaper"></i><h3>Coming soon</h3><p>The articles tool will land in a future update.</p></div>
    </section>

    <!-- ============ SECTION: REPORTS (placeholder) ============ -->
    <section class="ph-section" id="section-reports">
      <div class="dashboard-heading"><div><h1>Reports</h1><p>Sales, stock, and performance insights.</p></div></div>
      <div class="ph-coming-soon"><i class="fas fa-chart-line"></i><h3>Coming soon</h3><p>Reporting is being built next.</p></div>
    </section>

  </div>
</div>

<!-- ================= MODAL: Add from catalog ================= -->
<div class="modal-overlay" id="catalogAddModal">
  <div class="modal-box ph-form-modal">
    <button class="detail-close-btn ph-modal-close" data-close="catalogAddModal"><i class="fas fa-times"></i></button>
    <h3><i class="fas fa-book-medical"></i> Add to Inventory</h3>
    <div class="ph-catalog-preview">
      <div><strong id="catalogAddDrugName">—</strong><span id="catalogAddDosage"></span></div>
      <span class="status-badge" id="catalogAddRxBadge"></span>
    </div>
    <form id="catalogAddForm">
      <input type="hidden" id="catalogAddCatalogId" name="catalog_id">
      <input type="hidden" id="catalogAddName" name="drug_name">
      <input type="hidden" id="catalogAddDosageField" name="dosage">
      <input type="hidden" id="catalogAddCategoryField" name="category">
      <input type="hidden" id="catalogAddRxField" name="requires_prescription">
      <div class="form-grid">
        <div class="form-group">
          <label>Quantity <span class="req">*</span></label>
          <input type="number" min="0" class="form-control" id="catalogAddQuantity" name="quantity" required>
        </div>
        <div class="form-group">
          <label>Unit Price (XAF) <span class="req">*</span></label>
          <input type="number" min="0" step="0.01" class="form-control" id="catalogAddPrice" name="unit_price" required>
        </div>
        <div class="form-group">
          <label>Expiry Date <span class="req">*</span></label>
          <input type="date" class="form-control" id="catalogAddExpiry" name="expiry_date" required>
        </div>
        <div class="form-group">
          <label>Batch Number</label>
          <input type="text" class="form-control" id="catalogAddBatch" name="batch_number">
        </div>
        <div class="form-group full">
          <label>Manufacturer</label>
          <input type="text" class="form-control" id="catalogAddManufacturer" name="manufacturer">
        </div>
        <div class="form-group full">
          <label>Notes</label>
          <input type="text" class="form-control" id="catalogAddNotes" name="notes" placeholder="Optional">
        </div>
      </div>
      <button type="submit" class="btn-submit" style="margin-top:20px;"><i class="fas fa-plus"></i> Add to Inventory</button>
    </form>
  </div>
</div>

<!-- ================= MODAL: Add Custom / Edit Drug ================= -->
<div class="modal-overlay" id="drugFormModal">
  <div class="modal-box ph-form-modal">
    <button class="detail-close-btn ph-modal-close" data-close="drugFormModal"><i class="fas fa-times"></i></button>
    <h3 id="drugFormTitle"><i class="fas fa-pen-to-square"></i> Add Custom Drug</h3>
    <form id="drugForm">
      <input type="hidden" id="drugFormMode" value="add">
      <input type="hidden" id="drugFormItemId" value="">
      <div class="form-grid">
        <div class="form-group full">
          <label>Drug Name <span class="req">*</span></label>
          <input type="text" class="form-control" id="drugFormName" required>
        </div>
        <div class="form-group">
          <label>Dosage</label>
          <input type="text" class="form-control" id="drugFormDosage" placeholder="e.g. 500mg">
        </div>
        <div class="form-group">
          <label>Category</label>
          <input type="text" class="form-control" id="drugFormCategory" placeholder="e.g. Pain Relief">
        </div>
        <div class="form-group">
          <label>Prescription Required? <span class="req">*</span></label>
          <select class="form-control" id="drugFormRx" required>
            <option value="0">No — Over the counter</option>
            <option value="1">Yes — Prescription required</option>
          </select>
        </div>
        <div class="form-group">
          <label>Quantity <span class="req">*</span></label>
          <input type="number" min="0" class="form-control" id="drugFormQuantity" required>
        </div>
        <div class="form-group">
          <label>Unit Price ($) <span class="req">*</span></label>
          <input type="number" min="0" step="0.01" class="form-control" id="drugFormPrice" required>
        </div>
        <div class="form-group">
          <label>Expiry Date <span class="req">*</span></label>
          <input type="date" class="form-control" id="drugFormExpiry" required>
        </div>
        <div class="form-group">
          <label>Batch Number</label>
          <input type="text" class="form-control" id="drugFormBatch">
        </div>
        <div class="form-group full">
          <label>Manufacturer</label>
          <input type="text" class="form-control" id="drugFormManufacturer">
        </div>
        <div class="form-group full">
          <label>Notes</label>
          <input type="text" class="form-control" id="drugFormNotes" placeholder="Optional">
        </div>
      </div>
      <button type="submit" class="btn-submit" style="margin-top:20px;" id="drugFormSubmitBtn"><i class="fas fa-plus"></i> Add Drug</button>
    </form>
  </div>
</div>


<!-- Fixed Pharmacy Location -->
<div class="mm-card pharmacy-location-card">
  <div class="mm-card-head">
    <h3><i class="fas fa-location-dot"></i> Fixed Pharmacy Location</h3>
  </div>
  <p id="pharmacyLocationStatus">Enter the permanent coordinates of this pharmacy. These coordinates will be used to calculate customer distance.</p>
  <div style="display:grid;gap:12px;max-width:420px;">
    <div>
      <label>Latitude</label>
      <input class="form-control" id="pharmacyLatitude" placeholder="Example: 3.897634" value="<?= htmlspecialchars($pharmacy['latitude'] ?? '') ?>">
    </div>
    <div>
      <label>Longitude</label>
      <input class="form-control" id="pharmacyLongitude" placeholder="Example: 11.518742" value="<?= htmlspecialchars($pharmacy['longitude'] ?? '') ?>">
    </div>
    <button type="button" class="btn-submit" onclick="saveFixedPharmacyLocation()">Save Pharmacy Coordinates</button>
  </div>
</div>

<!-- ================= TOAST ================= -->
<div class="toast" id="toast">
  <i class="fas fa-check-circle"></i>
  <span id="toastMessage"></span>
</div>

<script src="js/pharmacy.js"></script>
<script src="js/pharmacy_ai.js"></script>
</body>
</html>
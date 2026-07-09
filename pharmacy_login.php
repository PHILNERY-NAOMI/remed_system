<?php
/**
 * pharmacy_login.php
 * Login page for approved pharmacies. On success, redirects to
 * pharmacy_dashboard.php. Handles the POST itself via
 * actions/pharmacy_login_process.php.
 */
session_start();

// Already logged in? Skip straight to the dashboard.
if (!empty($_SESSION['pharmacy_id'])) {
    header('Location: pharmacy_dashboard.php');
    exit;
}

$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pharmacy Login — Moving Medicine</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/auth.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>

<!-- ================= MINIMAL TOPBAR ================= -->
<div class="admin-topbar">
  <div class="container">
    <a href="index.php" class="logo">
      <span class="logo-mark"><i class="fas fa-mortar-pestle"></i></span>
      <span>Moving Medicine<small>PHARMACY PORTAL</small></span>
    </a>
    <div class="admin-topbar-actions">
      <a href="register.php" style="color:rgba(255,255,255,.85); font-weight:600;">New pharmacy? Sign up <i class="fas fa-arrow-right"></i></a>
    </div>
  </div>
</div>

<!-- ================= INTRO BAND ================= -->
<section class="admin-login-hero">
  <div class="container">
    <span class="eyebrow">Pharmacy Access</span>
    <h1>Pharmacy Login</h1>
    <p>Sign in to manage your inventory, orders and storefront.</p>
  </div>
</section>

<!-- ================= LOGIN CARD ================= -->
<section class="admin-login-section">
  <div class="container">
    <div class="admin-login-card">
      <h2>Log in to your account</h2>

      <div class="form-alert <?= $error ? 'active' : '' ?>">
        <?= htmlspecialchars($error) ?>
      </div>

      <form action="actions/pharmacy_login_process.php" method="POST" novalidate>
        <div class="form-group full" style="margin-bottom:20px;">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" class="form-control" placeholder="yourpharmacy@email.com" required>
        </div>

        <div class="form-group full" style="margin-bottom:24px;">
          <label for="password">Password</label>
          <div class="input-with-icon">
            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" required>
            <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
              <i class="far fa-eye"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn-submit">Log In</button>
      </form>

      <p class="form-footnote">
        Don't have an account yet? <a href="register.php" style="color:var(--accent-blue); font-weight:600;">Register your pharmacy</a>
      </p>
    </div>
  </div>
</section>

<script src="js/password-toggle.js"></script>
</body>
</html>

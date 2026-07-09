<?php
/**
 * admin_login.php
 * Login page for the Moving Medicine admin. On success, redirects to
 * admin_dashboard.php. Handles the POST itself via actions/admin_login_process.php.
 */
session_start();

// Already logged in? Skip straight to the dashboard.
if (!empty($_SESSION['admin_id'])) {
    header('Location: admin_dashboard.php');
    exit;
}

$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Moving Medicine</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/auth.css">
<link rel="stylesheet" href="css/admin.css">
</head>
<body>

<!-- ================= MINIMAL ADMIN TOPBAR ================= -->
<div class="admin-topbar">
  <div class="container">
    <a href="index.php" class="logo">
      <span class="logo-mark"><i class="fas fa-mortar-pestle"></i></span>
      <span>Moving Medicine<small>ADMIN PANEL</small></span>
    </a>
  </div>
</div>

<!-- ================= INTRO BAND ================= -->
<section class="admin-login-hero">
  <div class="container">
    <span class="eyebrow">Admin Access</span>
    <h1>Admin Login</h1>
    <p>Sign in to review and approve pharmacy registrations.</p>
  </div>
</section>

<!-- ================= LOGIN CARD ================= -->
<section class="admin-login-section">
  <div class="container">
    <div class="admin-login-card">
      <h2>Log in to your account</h2>

      <div class="form-alert <?= $error ? 'active' : '' ?>">
        <?= $error === '1' ? 'Invalid email or password.' : htmlspecialchars($error) ?>
      </div>

      <form action="actions/admin_login_process.php" method="POST" novalidate>
        <div class="form-group full" style="margin-bottom:20px;">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" class="form-control" placeholder="admin@remed.com" required>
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
    </div>
  </div>
</section>

<script src="js/password-toggle.js"></script>
</body>
</html>

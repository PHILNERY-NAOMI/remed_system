<?php
/**
 * register.php
 * Pharmacy registration page for Moving Medicine.
 * Submits via AJAX to actions/register_process.php.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pharmacy Registration — Remed</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="css/auth.css">
</head>                           
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<!-- ================= INTRO BAND ================= -->
<section class="auth-hero">
  <div class="container">
    <span class="eyebrow">Pharmacy Partner Program</span>
    <h1>Register your pharmacy</h1>
    <p>Join our verified network and get discovered by customers searching for medicine near them. Already registered? <a href="pharmacy_login.php">Log in here</a>.</p>
  </div>
</section> <br><br><br>

<!-- ================= FORM SECTION ================= -->
<section class="auth-form-section">
  <div class="container">

    <div class="auth-benefits-strip">
      <div class="auth-benefit-card">
        <span class="b-icon"><i class="fas fa-shield-alt"></i></span>
        <div>
          <strong>Verified &amp; trusted</strong>
          <span>Every pharmacy is reviewed by our admin team before going live.</span>
        </div>
      </div>
      <div class="auth-benefit-card">
        <span class="b-icon"><i class="fas fa-chart-line"></i></span>
        <div>
          <strong>Grow your reach</strong>
          <span>Get discovered by customers browsing medicine nearby.</span>
        </div>
      </div>
      <div class="auth-benefit-card">
        <span class="b-icon"><i class="fas fa-headset"></i></span>
        <div>
          <strong>Dedicated support</strong>
          <span>Our team helps you set up your storefront and inventory.</span>
        </div>
      </div>
    </div>

    <div class="auth-card">
      <div class="card-heading">
        <h2>Create your pharmacy account</h2>
        <p>Fields marked <span class="req" style="color:var(--price-red);">*</span> are required.</p>
      </div>

      <div class="form-alert" id="formAlert"></div>

      <form id="registerForm" novalidate autocomplete="off">
        <div class="form-grid">

          <div class="form-group full">
            <label for="pharmacyName">Pharmacy name<span class="req">*</span></label>
            <input type="text" id="pharmacyName" name="pharmacy_name" class="form-control" placeholder="e.g. Wellcare Pharmacy" required>
            <span class="error-message"></span>
          </div>

          <div class="form-group">
            <label for="ownerName">Owner's name<span class="req">*</span></label>
            <input type="text" id="ownerName" name="owner_name" class="form-control" placeholder="Full name" required>
            <span class="error-message"></span>
          </div>

          <div class="form-group">
            <label for="email">Email<span class="req">*</span></label>
            <input type="email" id="email" name="email" class="form-control" placeholder="you@example.com" required>
            <span class="error-message"></span>
          </div>

          <div class="form-group">
            <label for="password">Password<span class="req">*</span></label>
            <div class="input-with-icon">
              <input type="password" id="password" name="password" class="form-control" placeholder="Minimum 8 characters" minlength="8" required>
              <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                <i class="far fa-eye"></i>
              </button>
            </div>
            <span class="error-message"></span>
          </div>

          <div class="form-group">
            <label for="confirmPassword">Confirm password<span class="req">*</span></label>
            <div class="input-with-icon">
              <input type="password" id="confirmPassword" name="confirm_password" class="form-control" placeholder="Re-enter password" minlength="8" required>
              <button type="button" class="toggle-password" data-target="confirmPassword" aria-label="Show password">
                <i class="far fa-eye"></i>
              </button>
            </div>
            <span class="error-message"></span>
          </div>

          <div class="form-group">
            <label for="yearsExperience">Years of experience<span class="req">*</span></label>
            <input type="number" id="yearsExperience" name="years_experience" class="form-control" placeholder="e.g. 5" min="0" max="80" required>
            <span class="error-message"></span>
          </div>

          <div class="form-group">
            <label for="phoneNumber">Phone number<span class="req">*</span></label>
            <input type="tel" id="phoneNumber" name="phone_number" class="form-control" placeholder="e.g. 6 78 78 53 01" required>
            <span class="error-message"></span>
          </div>

          <div class="form-group">
            <label for="city">City<span class="req">*</span></label>
            <input type="text" id="city" name="city" class="form-control" placeholder="e.g. Yaoundé" required>
            <span class="error-message"></span>
          </div>

          <div class="form-group">
            <label for="area">Area<span class="req">*</span></label>
            <input type="text" id="area" name="area" class="form-control" placeholder="e.g. Bastos" required>
            <span class="error-message"></span>
          </div>

          <div class="form-group full">
            <label>Profile picture <span style="font-weight:400;color:var(--text-muted);">(optional)</span></label>
            <label class="upload-box" id="profileUploadBox">
              <span class="upload-icon"><i class="fas fa-image"></i></span>
              <span class="upload-text">
                <strong>Upload a profile picture</strong>
                <span>JPG, PNG, GIF or WEBP — max 5MB</span>
                <span class="upload-filename" id="profileFileName"></span>
              </span>
              <input type="file" id="profilePicture" name="profile_picture" accept="image/*">
            </label>
            <span class="error-message"></span>
          </div>

          <div class="form-group full">
            <label>License document<span class="req">*</span></label>
            <label class="upload-box" id="licenseUploadBox">
              <span class="upload-icon"><i class="fas fa-file-pdf"></i></span>
              <span class="upload-text">
                <strong>Upload your pharmacy license</strong>
                <span>PDF only — max 5MB</span>
                <span class="upload-filename" id="licenseFileName"></span>
              </span>
              <input type="file" id="licenseDocument" name="license_document" accept=".pdf,application/pdf" required>
            </label>
            <span class="error-message"></span>
          </div>

        </div>

        <button type="submit" class="btn-submit" id="submitBtn">
          <span id="submitText">Create Account</span>
        </button>

        <p class="form-footnote">By creating an account you agree to our Terms of Service and Privacy Policy.</p>
      </form>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

<!-- ============ APPROVAL                                                                                      DAL ============ -->
<div class="modal-overlay" id="approvalModal">
  <div class="modal-box">
    <div class="modal-icon"><i class="fas fa-clock"></i></div>
    <h3>Account submitted for review</h3>
    <p>Thanks for registering! Your pharmacy account must be approved by an admin before you can log in. We'll notify you by email once your account has been verified.</p>
    <button class="btn-ok" id="modalOkBtn">OK</button>
  </div>
</div>

<script src="js/password-toggle.js"></script>
<script src="js/auth.js"></script>
</body>
</html>

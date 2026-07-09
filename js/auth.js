document.addEventListener('DOMContentLoaded', function () {

  /* Password toggles are handled by js/password-toggle.js (shared across pages) */

  /* ---------- File upload preview + type/size checks ---------- */
  function setupUpload(inputId, boxId, filenameId, options) {
    const input = document.getElementById(inputId);
    const box = document.getElementById(boxId);
    if (!input || !box) return; // page doesn't have this uploader — skip safely
    const filenameEl = document.getElementById(filenameId);
    const errorEl = box.closest('.form-group').querySelector('.error-message');

    input.addEventListener('change', function () {
      errorEl.textContent = '';
      box.classList.remove('has-file');
      input.classList.remove('error');

      const file = this.files[0];
      if (!file) { filenameEl.textContent = ''; return; }

      if (options.maxSizeMB && file.size > options.maxSizeMB * 1024 * 1024) {
        errorEl.textContent = `File is too large. Max size is ${options.maxSizeMB}MB.`;
        this.value = '';
        filenameEl.textContent = '';
        return;
      }

      if (options.acceptedTypes && !options.acceptedTypes.includes(file.type)) {
        errorEl.textContent = options.typeErrorMessage || 'Unsupported file type.';
        this.value = '';
        filenameEl.textContent = '';
        return;
      }

      filenameEl.textContent = file.name;
      box.classList.add('has-file');
    });
  }

  setupUpload('profilePicture', 'profileUploadBox', 'profileFileName', {
    maxSizeMB: 5,
    acceptedTypes: ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
    typeErrorMessage: 'Please upload a valid image (JPG, PNG, GIF or WEBP).',
  });

  setupUpload('licenseDocument', 'licenseUploadBox', 'licenseFileName', {
    maxSizeMB: 5,
    acceptedTypes: ['application/pdf'],
    typeErrorMessage: 'License document must be a PDF file.',
  });

  /* ---------- Form validation + AJAX submit ---------- */
  const form = document.getElementById('registerForm');
  if (!form) return; // this page doesn't have the registration form — nothing more to do

  const alertBox = document.getElementById('formAlert');
  const submitBtn = document.getElementById('submitBtn');
  const submitText = document.getElementById('submitText');

  function clearErrors() {
    form.querySelectorAll('.error-message').forEach(el => el.textContent = '');
    form.querySelectorAll('.form-control').forEach(el => el.classList.remove('error'));
    alertBox.classList.remove('active');
    alertBox.textContent = '';
  }

  function showFieldError(input, message) {
    input.classList.add('error');
    const group = input.closest('.form-group');
    if (group) {
      const errorEl = group.querySelector('.error-message');
      if (errorEl) errorEl.textContent = message;
    }
  }

  function validateForm() {
    let isValid = true;

    const requiredFields = [
      ['pharmacyName', 'Pharmacy name is required.'],
      ['ownerName', "Owner's name is required."],
      ['email', 'A valid email is required.'],
      ['password', 'Password is required (min 8 characters).'],
      ['confirmPassword', 'Please confirm your password.'],
      ['yearsExperience', 'Years of experience is required.'],
      ['phoneNumber', 'Phone number is required.'],
      ['city', 'City is required.'],
      ['area', 'Area is required.'],
    ];

    requiredFields.forEach(([id, message]) => {
      const input = document.getElementById(id);
      if (!input.value.trim()) {
        showFieldError(input, message);
        isValid = false;
      }
    });

    const emailInput = document.getElementById('email');
    if (emailInput.value.trim() && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim())) {
      showFieldError(emailInput, 'Please enter a valid email address.');
      isValid = false;
    }

    const password = document.getElementById('password');
    if (password.value && password.value.length < 8) {
      showFieldError(password, 'Password must be at least 8 characters.');
      isValid = false;
    }

    const confirmPassword = document.getElementById('confirmPassword');
    if (password.value && confirmPassword.value && password.value !== confirmPassword.value) {
      showFieldError(confirmPassword, 'Passwords do not match.');
      isValid = false;
    }

    const licenseInput = document.getElementById('licenseDocument');
    if (!licenseInput.files.length) {
      showFieldError(licenseInput, 'License document (PDF) is required.');
      isValid = false;
    }

    return isValid;
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();

    if (!validateForm()) {
      alertBox.textContent = 'Please fix the errors below and try again.';
      alertBox.classList.add('active');
      return;
    }

    const formData = new FormData(form);

    submitBtn.disabled = true;
    submitText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating account...';

    fetch('actions/register_process.php', {
      method: 'POST',
      body: formData,
    })
      .then(res => res.json())
      .then(data => {
        submitBtn.disabled = false;
        submitText.textContent = 'Create Account';

        if (data.success) {
          document.getElementById('approvalModal').classList.add('active');
          form.reset();
          document.querySelectorAll('.upload-box').forEach(b => b.classList.remove('has-file'));
          document.querySelectorAll('.upload-filename').forEach(f => f.textContent = '');
        } else {
          if (data.errors) {
            Object.keys(data.errors).forEach(fieldName => {
              const input = form.querySelector(`[name="${fieldName}"]`);
              if (input) showFieldError(input, data.errors[fieldName]);
            });
          }
          alertBox.textContent = data.message || 'Something went wrong. Please check the form and try again.';
          if (data.debug) {
            alertBox.textContent += ' — Debug: ' + data.debug;
          }
          alertBox.classList.add('active');
        }
      })
      .catch(() => {
        submitBtn.disabled = false;
        submitText.textContent = 'Create Account';
        alertBox.textContent = 'Could not reach the server. Please try again.';
        alertBox.classList.add('active');
      });
  });

  /* ---------- Modal OK button ---------- */
  const modalOkBtn = document.getElementById('modalOkBtn');
  if (modalOkBtn) {
    modalOkBtn.addEventListener('click', function () {
      document.getElementById('approvalModal').classList.remove('active');
      window.location.href = 'pharmacy_login.php';
    });
  }
});

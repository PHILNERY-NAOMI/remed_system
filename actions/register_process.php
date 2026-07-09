<?php
/**
 * actions/register_process.php
 * Handles the pharmacy registration form submission (AJAX / multipart).
 * Validates input, stores uploaded files, and inserts a pending
 * pharmacy record for admin approval.
 */

// TEMPORARY DEBUG SWITCH — set to false (or remove) once registration
// works, so real visitors never see raw database error details.
define('APP_DEBUG', true);

header('Content-Type: application/json');
require __DIR__ . '/../config/db.php';

$errors = [];

/* ---------- Collect + trim text fields ---------- */
$pharmacyName    = trim($_POST['pharmacy_name'] ?? '');
$ownerName       = trim($_POST['owner_name'] ?? '');
$email           = trim($_POST['email'] ?? '');
$password        = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$yearsExperience = trim($_POST['years_experience'] ?? '');
$city            = trim($_POST['city'] ?? '');
$area            = trim($_POST['area'] ?? '');
$phoneNumber     = trim($_POST['phone_number'] ?? '');

/* ---------- Required field validation ---------- */
if ($pharmacyName === '') $errors['pharmacy_name'] = 'Pharmacy name is required.';
if ($ownerName === '')    $errors['owner_name']    = "Owner's name is required.";

if ($email === '') {
    $errors['email'] = 'Email is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}

if (strlen($password) < 8) {
    $errors['password'] = 'Password must be at least 8 characters.';
} elseif ($password !== $confirmPassword) {
    $errors['confirm_password'] = 'Passwords do not match.';
}

if ($yearsExperience === '' || !is_numeric($yearsExperience) || (int) $yearsExperience < 0) {
    $errors['years_experience'] = 'Enter a valid number of years.';
}

if ($city === '')        $errors['city'] = 'City is required.';
if ($area === '')        $errors['area'] = 'Area is required.';
if ($phoneNumber === '') $errors['phone_number'] = 'Phone number is required.';

/* ---------- File upload validation ---------- */
$uploadDirProfiles  = __DIR__ . '/../uploads/profile_pictures/';
$uploadDirLicenses  = __DIR__ . '/../uploads/license_documents/';

$profilePicturePath = null;
$licenseDocumentPath = null;

// Profile picture — optional, any common image type
if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['profile_picture'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['profile_picture'] = 'There was a problem uploading the profile picture.';
    } else {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMimes, true)) {
            $errors['profile_picture'] = 'Profile picture must be a JPG, PNG, GIF or WEBP image.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors['profile_picture'] = 'Profile picture must be under 5MB.';
        } else {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $newName = 'profile_' . bin2hex(random_bytes(8)) . '.' . strtolower($ext);
            if (!is_dir($uploadDirProfiles)) mkdir($uploadDirProfiles, 0755, true);
            if (move_uploaded_file($file['tmp_name'], $uploadDirProfiles . $newName)) {
                $profilePicturePath = 'uploads/profile_pictures/' . $newName;
            } else {
                $errors['profile_picture'] = 'Failed to save profile picture. Please try again.';
            }
        }
    }
}

// License document — required, PDF only
if (!isset($_FILES['license_document']) || $_FILES['license_document']['error'] === UPLOAD_ERR_NO_FILE) {
    $errors['license_document'] = 'License document (PDF) is required.';
} else {
    $file = $_FILES['license_document'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['license_document'] = 'There was a problem uploading the license document.';
    } else {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($mime !== 'application/pdf' || $ext !== 'pdf') {
            $errors['license_document'] = 'License document must be a PDF file.';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors['license_document'] = 'License document must be under 5MB.';
        } else {
            $newName = 'license_' . bin2hex(random_bytes(8)) . '.pdf';
            if (!is_dir($uploadDirLicenses)) mkdir($uploadDirLicenses, 0755, true);
            if (move_uploaded_file($file['tmp_name'], $uploadDirLicenses . $newName)) {
                $licenseDocumentPath = 'uploads/license_documents/' . $newName;
            } else {
                $errors['license_document'] = 'Failed to save license document. Please try again.';
            }
        }
    }
}

/* ---------- Stop here if validation failed ---------- */
if (!empty($errors)) {
    // Clean up any files we already saved before failing
    if ($profilePicturePath && file_exists(__DIR__ . '/../' . $profilePicturePath)) {
        unlink(__DIR__ . '/../' . $profilePicturePath);
    }
    if ($licenseDocumentPath && file_exists(__DIR__ . '/../' . $licenseDocumentPath)) {
        unlink(__DIR__ . '/../' . $licenseDocumentPath);
    }

    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Please fix the errors below and try again.',
        'errors'  => $errors,
    ]);
    exit;
}

/* ---------- Check for duplicate email ---------- */
try {
    $stmt = $pdo->prepare('SELECT id FROM pharmacies WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);

    if ($stmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'An account with this email already exists.',
            'errors'  => ['email' => 'This email is already registered.'],
        ]);
        exit;
    }

    /* ---------- Insert pharmacy record (status: pending) ---------- */
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare('
        INSERT INTO pharmacies
            (pharmacy_name, owner_name, email, password_hash, years_experience,
             city, area, phone_number, profile_picture, license_document, status)
        VALUES
            (:pharmacy_name, :owner_name, :email, :password_hash, :years_experience,
             :city, :area, :phone_number, :profile_picture, :license_document, "pending")
    ');

    $insert->execute([
        'pharmacy_name'    => $pharmacyName,
        'owner_name'       => $ownerName,
        'email'            => $email,
        'password_hash'    => $passwordHash,
        'years_experience' => (int) $yearsExperience,
        'city'             => $city,
        'area'             => $area,
        'phone_number'     => $phoneNumber,
        'profile_picture'  => $profilePicturePath,
        'license_document' => $licenseDocumentPath,
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Registration submitted. Your account is pending admin approval.',
    ]);

} catch (PDOException $e) {
    // Clean up uploaded files if the DB insert failed
    if ($profilePicturePath && file_exists(__DIR__ . '/../' . $profilePicturePath)) {
        unlink(__DIR__ . '/../' . $profilePicturePath);
    }
    if ($licenseDocumentPath && file_exists(__DIR__ . '/../' . $licenseDocumentPath)) {
        unlink(__DIR__ . '/../' . $licenseDocumentPath);
    }

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Something went wrong on our end. Please try again shortly.',
        'debug'   => APP_DEBUG ? $e->getMessage() : null,
    ]);
}

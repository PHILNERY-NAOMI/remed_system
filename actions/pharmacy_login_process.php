<?php
/**
 * actions/pharmacy_login_process.php
 * Validates pharmacy credentials against the `pharmacies` table.
 * A pharmacy may only log in once the admin has approved it.
 *
 * IMPORTANT: we look the pharmacy up by email to authenticate (email is
 * unique), but the only thing we store in the session afterwards is the
 * numeric pharmacy_id. Every other page must re-fetch the pharmacy's
 * details from the database using that ID — never trust or cache a
 * pharmacy name here, so accounts never mix.
 */

session_start();
require __DIR__ . '/../config/db.php';

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header('Location: ../pharmacy_login.php?error=' . urlencode('Please enter your email and password.'));
    exit;
}

$stmt = $pdo->prepare('SELECT id, email, password_hash, status FROM pharmacies WHERE email = :email LIMIT 1');
$stmt->execute(['email' => $email]);
$pharmacy = $stmt->fetch();

if (!$pharmacy || !password_verify($password, $pharmacy['password_hash'])) {
    header('Location: ../pharmacy_login.php?error=' . urlencode('Invalid email or password.'));
    exit;
}

if ($pharmacy['status'] === 'pending') {
    header('Location: ../pharmacy_login.php?error=' . urlencode('Your registration is still pending admin approval. Please check back soon.'));
    exit;
}

if ($pharmacy['status'] === 'rejected') {
    header('Location: ../pharmacy_login.php?error=' . urlencode('Your registration was not approved. Please contact support for details.'));
    exit;
}

// Regenerate session ID on login to guard against session fixation.
session_regenerate_id(true);

// Only the ID is trusted long-term — every other pharmacy detail is
// fetched fresh from the DB by this ID whenever it's needed.
$_SESSION['pharmacy_id'] = (int) $pharmacy['id'];

header('Location: ../pharmacy_dashboard.php');
exit;

<?php
/**
 * actions/admin_login_process.php
 * Validates admin credentials against the `admins` table and starts
 * a session on success. Plain POST + redirect (no AJAX needed here).
 */

session_start();
require __DIR__ . '/../config/db.php';

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header('Location: ../admin_login.php?error=' . urlencode('Please enter your email and password.'));
    exit;
}

$stmt = $pdo->prepare('SELECT id, full_name, email, password_hash FROM admins WHERE email = :email LIMIT 1');
$stmt->execute(['email' => $email]);
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, $admin['password_hash'])) {
    header('Location: ../admin_login.php?error=1');
    exit;
}

// Regenerate session ID on login to guard against session fixation.
session_regenerate_id(true);

$_SESSION['admin_id']    = $admin['id'];
$_SESSION['admin_name']  = $admin['full_name'];
$_SESSION['admin_email'] = $admin['email'];

header('Location: ../admin_dashboard.php');
exit;

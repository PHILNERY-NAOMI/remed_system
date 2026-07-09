<?php
/**
 * seed_admin.php
 * ONE-TIME SETUP SCRIPT — creates the first admin account.
 *
 * How to use:
 *   1. Run sql/admin_schema.sql first (creates the `admins` table).
 *   2. Visit this file once in your browser:
 *        http://localhost/pharmacy-site/seed_admin.php
 *   3. Log in with the credentials it prints, then change the password.
 *   4. DELETE this file afterwards — leaving it on a live server would let
 *      anyone (re)create an admin account.
 */

require __DIR__ . '/config/db.php';

// Change these before running if you'd like a different default login.
$defaultEmail    = 'admin@remed.com';
$defaultPassword = 'Admin@123';
$defaultName     = 'REMED Admin';

$stmt = $pdo->prepare('SELECT id FROM admins LIMIT 1');
$stmt->execute();

if ($stmt->fetch()) {
    die('An admin account already exists. Delete this file — no action taken.');
}

$hash = password_hash($defaultPassword, PASSWORD_DEFAULT);

$insert = $pdo->prepare('
    INSERT INTO admins (full_name, email, password_hash)
    VALUES (:full_name, :email, :password_hash)
');
$insert->execute([
    'full_name'     => $defaultName,
    'email'         => $defaultEmail,
    'password_hash' => $hash,
]);

echo "Admin account created.<br>";
echo "Email: {$defaultEmail}<br>";
echo "Password: {$defaultPassword}<br><br>";
echo "<strong>Log in at admin_login.php, then delete seed_admin.php.</strong>";

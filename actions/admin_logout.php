<?php
/**
 * actions/admin_logout.php
 * Destroys the admin session and redirects to the login page.
 */
session_start();
$_SESSION = [];
session_destroy();
header('Location: ../admin_login.php');
exit;

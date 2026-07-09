<?php
/**
 * actions/pharmacy_logout.php
 * Destroys the pharmacy session and returns to the login page.
 */
session_start();
$_SESSION = [];
session_destroy();
header('Location: ../pharmacy_login.php');
exit;

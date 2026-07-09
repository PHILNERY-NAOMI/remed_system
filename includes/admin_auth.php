<?php
/**
 * includes/admin_auth.php
 * Session guard for admin-only pages. Include at the very top of any
 * admin page, before any HTML output.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_admin_login(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: admin_login.php');
        exit;
    }
}

<?php
/**
 * includes/pharmacy_auth.php
 * Session guard for pharmacy-only pages (e.g. pharmacy_dashboard.php).
 * Include at the very top of any pharmacy page, before any HTML output.
 *
 * Only $_SESSION['pharmacy_id'] is trusted long-term. Every page that
 * needs pharmacy details (name, profile picture, etc.) must look them
 * up fresh from the database using this ID — never cache or reuse a
 * pharmacy's name/details across sessions, so two different pharmacy
 * accounts never show each other's information.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_pharmacy_login(): void {
    if (empty($_SESSION['pharmacy_id'])) {
        header('Location: pharmacy_login.php');
        exit;
    }
}

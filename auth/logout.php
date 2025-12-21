<?php
/**
 * BorrowBox - Logout Script
 * File: auth/logout.php
 * Redirects to home.php (landing page)
 */
session_start();
session_unset();
session_destroy();

// Clear session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Redirect to landing page (home.php)
header("Location: ../home.php");
exit;
?>
<?php
/**
 * Online Food Ordering System - Logout Handler
 * Securely destroys session and redirects to homepage
 */

session_start();

// Prevent back-button access with cache headers
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Unset all session variables
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to home page
header("Location: ../index.php");
exit();
?>
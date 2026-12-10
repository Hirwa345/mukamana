

<?php
require_once __DIR__ . '/config.php';

// Destroy the admin session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION = [];

session_destroy();

// Redirect to login page
header("Location: login.php?msg=You have logged out successfully&type=success");
exit;

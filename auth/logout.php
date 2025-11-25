<?php
// auth/logout.php - Handles the user logout process.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../functions.php'; // Need access to logout_user() and redirect()

// Perform the logout
logout_user();

// Set a confirmation message
$_SESSION['message'] = "You have been successfully logged out.";

// Redirect to the home page
redirect('../index.php');
?>
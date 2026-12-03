<?php
/*
  File: logout.php
  Purpose: Ends the user session securely and redirects to the login page.
*/

require_once 'database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Unset all session variables
$_SESSION = array();

// Destroy session cookie if set
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destroy session
session_destroy();

// Redirect to login page
header("Location: " . BASE_URL . "login.php?success=" . urlencode("You have been logged out successfully."));
exit;
?>

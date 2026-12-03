<?php
/*
  File: database.php
  Purpose: Connects the PHP application to the MySQL database.
  Database Name: skillconnect
  Description: Uses standard MySQLi extension with clean error handling and helper functions.
*/

$host     = "localhost";
$username = "root";
$password = "";
$database = "skillconnect";

// Attempt MySQL database connection
$conn = @new mysqli($host, $username, $password, $database);

// Check if connection succeeded
if ($conn->connect_error) {
    // If the database does not exist yet or connection fails
    die("<div style='font-family:sans-serif; max-width:600px; margin:40px auto; padding:25px; background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.05); text-align:center;'>"
        . "<h3 style='color:#ef4444; margin-top:0;'>Database Not Initialized</h3>"
        . "<p style='color:#64748b;'>The database <strong>$database</strong> has not been created or MySQL is not running in XAMPP.</p>"
        . "<div style='margin:20px 0;'>"
        . "<a href='/skill/setup.php' style='display:inline-block; padding:12px 24px; background:#3b82f6; color:#fff; text-decoration:none; font-weight:bold; border-radius:8px;'>Click Here for One-Click Database Setup</a>"
        . "</div>"
        . "<p style='font-size:13px; color:#94a3b8;'>Or import <code>database/database.sql</code> via phpMyAdmin.</p>"
        . "<p style='font-size:12px; color:#dc2626; font-style:italic;'>MySQL Error: " . htmlspecialchars($conn->connect_error) . "</p>"
        . "</div>");
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

// Base URL helper to ensure links work smoothly from root and subfolders
if (!defined('BASE_URL')) {
    define('BASE_URL', '/skill/');
}

// Session starter and role access control helper
if (!function_exists('check_auth')) {
    function check_auth($allowed_roles = []) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Check if user session exists
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
            header("Location: " . BASE_URL . "login.php?error=" . urlencode("Please log in to continue"));
            exit;
        }
        
        // If user must change password, redirect to change password unless already on that page
        if (!empty($_SESSION['must_change_password'])) {
            $currentPage = basename($_SERVER['PHP_SELF']);
            if ($currentPage !== 'change-password.php' && $currentPage !== 'logout.php') {
                if ($_SESSION['role'] === 'student') {
                    header("Location: " . BASE_URL . "student/change-password.php?warning=" . urlencode("You must change your temporary password before proceeding."));
                    exit;
                }
            }
        }
        
        // If specific roles are restricted
        if (!empty($allowed_roles)) {
            if (is_string($allowed_roles)) {
                $allowed_roles = [$allowed_roles];
            }
            if (!in_array($_SESSION['role'], $allowed_roles)) {
                header("Location: " . BASE_URL . "login.php?error=" . urlencode("Unauthorized access for your role"));
                exit;
            }
        }
    }
}
?>

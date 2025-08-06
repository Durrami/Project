<?php
// config.php - Database configuration
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Base URL (adjust as needed)
define('BASE_URL', 'http://localhost/dev/Project/');

// Database connection parameters
define('DB_HOST', 'localhost');
define('DB_NAME', 'entry_test_system');
define('DB_USER', 'webuser');       // Dedicated non-root DB user
define('DB_PASS', 'webpass123');    // Dedicated web user password

// MySQLi
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Disable SSL for local MariaDB connection
    mysqli_options($conn, MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);

    return $conn;
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_email']) && isset($_SESSION['user_role']);
}

// Function to check user role
function hasRole($role) {
    return isLoggedIn() && $_SESSION['user_role'] === $role;
}

// Function to redirect if not authenticated
function requireAuth() {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit();
    }
}

// Function to require specific role
function requireRole($role) {
    requireAuth();
    if (!hasRole($role)) {
        header('Location: dashboard.php');
        exit();
    }
}
?>

<?php
// includes/config.php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'acrylic_website');

// Site configuration
define('SITE_URL', 'http://localhost/website-acrylic/');
define('SITE_NAME', 'Acrylic Studio');
define('ADMIN_EMAIL', 'admin@acrylicstudio.com');

// File upload configuration
define('UPLOAD_DIR', 'assets/images/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp']);

// Create database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Function to sanitize input
function sanitize_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = $conn->real_escape_string($data);
    return $data;
}

// Function to check if user is admin
function is_admin_logged_in() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

// Function to redirect if not admin
function require_admin() {
    if (!is_admin_logged_in()) {
        header('Location: ' . SITE_URL . 'admin/index.php');
        exit();
    }
}

// Function to get site URL
function get_site_url($path = '') {
    return SITE_URL . ltrim($path, '/');
}

// Function to get upload URL
function get_upload_url($filename) {
    if (empty($filename)) {
        return get_site_url('assets/images/placeholder.jpg');
    }
    return get_site_url(UPLOAD_DIR . $filename);
}

// Function to format price
function format_price($price) {
    return 'Rp ' . number_format($price, 0, ',', '.');
}

// Function to truncate text
function truncate_text($text, $length = 100) {
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . '...';
}

// Error reporting for development
if ($_SERVER['SERVER_NAME'] === 'localhost' || $_SERVER['SERVER_NAME'] === '127.0.0.1') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
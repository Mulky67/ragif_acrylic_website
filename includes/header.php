<?php
// includes/header.php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'acrylic_website');

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
    
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// File upload configuration
define('UPLOAD_DIR', 'assets/images/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/jpg', 'image/gif']);

// Fetch portfolio data for header if needed
$portfolioQuery = $conn->query("SELECT * FROM portfolio LIMIT 1");
$portfolio = $portfolioQuery->fetch_assoc();

// Fetch footer settings for header if needed
$footerQuery = $conn->query("SELECT * FROM footer_settings LIMIT 1");
$footerSettings = $footerQuery->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : (htmlspecialchars($portfolio['title'] ?? 'Acrylic Creations')); ?></title>
    <meta name="description" content="<?php echo isset($page_description) ? htmlspecialchars($page_description) : 'Kreasi acrylic berkualitas tinggi dengan desain modern dan elegan untuk kebutuhan bisnis dan personal Anda.'; ?>">
    <meta name="keywords" content="acrylic, desain, produk acrylic, kreasi acrylic, dekorasi">
    <meta name="author" content="Acrylic Studio">
    
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    <link rel="apple-touch-icon" href="assets/images/apple-touch-icon.png">
    
    <!-- Open Graph Meta Tags for Social Media -->
    <meta property="og:title" content="<?php echo isset($page_title) ? htmlspecialchars($page_title) : (htmlspecialchars($portfolio['title'] ?? 'Acrylic Creations')); ?>">
    <meta property="og:description" content="<?php echo isset($page_description) ? htmlspecialchars($page_description) : 'Kreasi acrylic berkualitas tinggi dengan desain modern dan elegan.'; ?>">
    <meta property="og:image" content="assets/images/og-image.jpg">
    <meta property="og:url" content="<?php echo 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>">
    <meta property="og:type" content="website">
    
    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?php echo isset($page_title) ? htmlspecialchars($page_title) : (htmlspecialchars($portfolio['title'] ?? 'Acrylic Creations')); ?>">
    <meta name="twitter:description" content="<?php echo isset($page_description) ? htmlspecialchars($page_description) : 'Kreasi acrylic berkualitas tinggi dengan desain modern dan elegan.'; ?>">
    <meta name="twitter:image" content="assets/images/twitter-image.jpg">
    
    <style>
        /* Additional inline styles if needed */
        .page-loader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: white;
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            transition: opacity 0.5s, visibility 0.5s;
        }
        
        .page-loader.fade-out {
            opacity: 0;
            visibility: hidden;
        }
        
        .loader {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Page Loader -->
    <div class="page-loader" id="pageLoader">
        <div class="loader"></div>
    </div>
    
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <a href="index.php" class="logo-link">
                    <span class="logo-text">Acrylic<span class="logo-highlight">Studio</span></span>
                </a>
            </div>
            <div class="nav-menu">
                <a href="index.php#home" class="nav-link">Home</a>
                <a href="index.php#portfolio" class="nav-link">Portfolio</a>
                <a href="index.php#products" class="nav-link">Products</a>
                <a href="index.php#testimonials" class="nav-link">Testimonials</a>
                <a href="index.php#contact" class="nav-link">Contact</a>
                <a href="admin/index.php" class="nav-link admin-btn"><i class="fas fa-lock"></i> Admin</a>
            </div>
            <div class="nav-toggle">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>
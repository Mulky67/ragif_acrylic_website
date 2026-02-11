<?php
// admin/dashboard.php
session_start();

// Check login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

// Database connection
$conn = new mysqli('localhost', 'root', '', 'acrylic_website');

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit();
}

// Get counts
$portfolio = $conn->query("SELECT COUNT(*) as count FROM portfolio")->fetch_assoc()['count'];
$products = $conn->query("SELECT COUNT(*) as count FROM products")->fetch_assoc()['count'];
$testimonials = $conn->query("SELECT COUNT(*) as count FROM testimonials")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Acrylic Studio</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        .sidebar {
            width: 250px;
            background: white;
            height: 100vh;
            position: fixed;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            padding: 20px;
        }

        .logo img {
            width: 70px;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .logo h2 {
            color: #667eea;
            font-size: 24px;
        }

        .menu {
            list-style: none;
        }

        .menu li {
            margin-bottom: 10px;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            color: #555;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .menu a:hover, .menu a.active {
            background: #667eea;
            color: white;
        }

        .menu i {
            width: 20px;
            text-align: center;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #333;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logout-btn {
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
        }

        .icon-1 { background: #667eea; }
        .icon-2 { background: #10b981; }
        .icon-3 { background: #f59e0b; }

        .stat-info h3 {
            font-size: 32px;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-info p {
            color: #666;
            font-size: 14px;
        }

        .quick-actions {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .quick-actions h2 {
            margin-bottom: 20px;
            color: #333;
        }

        .actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
        }

        .action-btn {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            padding: 20px 15px;
            border-radius: 10px;
            text-decoration: none;
            color: #333;
            text-align: center;
            transition: all 0.3s;
        }

        .action-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
            transform: translateY(-3px);
        }

        .action-btn i {
            font-size: 24px;
            margin-bottom: 10px;
            display: block;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">
            <h2><img src="../assets/images/ragif.jpg" alt=""> AcrylicAdmin</h2>
        </div>
        
        <ul class="menu">
            <li><a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="portfolio.php"><i class="fas fa-user-tie"></i> Portfolio</a></li>
            <li><a href="projects.php"><i class="fas fa-user-tie"></i> Project</a></li>
            <li><a href="products.php"><i class="fas fa-box-open"></i> Products</a></li>
            <li><a href="testimonials.php"><i class="fas fa-star"></i> Testimonials</a></li>
            <li><a href="footer.php"><i class="fas fa-address-card"></i> Footer</a></li>
        </ul>
        
        <div style="position: absolute; bottom: 30px; width: calc(100% - 40px);">
            <button class="logout-btn" onclick="if(confirm('Logout?')) window.location='?logout=1'">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="header">
            <h1>Dashboard Admin</h1>
            <div class="user-info">
                <span>Hello, <?php echo $_SESSION['admin_username'] ?? 'Admin'; ?></span>
                <a href="../index.php" target="_blank" style="color: #667eea; text-decoration: none;">
                    <i class="fas fa-external-link-alt"></i> View Site
                </a>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="stats">
            <div class="stat-card">
                <div class="stat-icon icon-1">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $portfolio; ?></h3>
                    <p>Portfolio Settings</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon icon-2">
                    <i class="fas fa-box-open"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $products; ?></h3>
                    <p>Total Products</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon icon-3">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-info">
                    <h3><?php echo $testimonials; ?></h3>
                    <p>Testimonials</p>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2>Quick Actions</h2>
            <div class="actions">
                <a href="products.php?action=add" class="action-btn">
                    <i class="fas fa-plus-circle"></i>
                    <span>Add Product</span>
                </a>
                <a href="testimonials.php?action=add" class="action-btn">
                    <i class="fas fa-comment-medical"></i>
                    <span>Add Testimonial</span>
                </a>
                <a href="portfolio.php" class="action-btn">
                    <i class="fas fa-edit"></i>
                    <span>Edit Portfolio</span>
                </a>
                <a href="footer.php" class="action-btn">
                    <i class="fas fa-cog"></i>
                    <span>Footer Settings</span>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
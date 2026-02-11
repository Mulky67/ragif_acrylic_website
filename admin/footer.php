<?php
// admin/footer.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkAdminLogin();

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name = $_POST['company_name'] ?? '';
    $address = $_POST['address'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $instagram = $_POST['instagram'] ?? '';
    $facebook = $_POST['facebook'] ?? '';
    $twitter = $_POST['twitter'] ?? '';
    $working_hours = $_POST['working_hours'] ?? '';
    
    // Check if footer settings exist
    $checkQuery = $conn->query("SELECT COUNT(*) as count FROM footer_settings");
    $count = $checkQuery->fetch_assoc()['count'];
    
    if ($count > 0) {
        // Update existing
        $stmt = $conn->prepare("UPDATE footer_settings SET company_name = ?, address = ?, phone = ?, email = ?, instagram = ?, facebook = ?, twitter = ?, working_hours = ? WHERE id = 1");
        $stmt->bind_param("ssssssss", $company_name, $address, $phone, $email, $instagram, $facebook, $twitter, $working_hours);
    } else {
        // Insert new
        $stmt = $conn->prepare("INSERT INTO footer_settings (company_name, address, phone, email, instagram, facebook, twitter, working_hours) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $company_name, $address, $phone, $email, $instagram, $facebook, $twitter, $working_hours);
    }
    
    if ($stmt->execute()) {
        $message = 'Pengaturan footer berhasil diperbarui!';
        $message_type = 'success';
    } else {
        $message = 'Terjadi kesalahan: ' . $stmt->error;
        $message_type = 'error';
    }
    
    $stmt->close();
}

// Fetch current footer settings
$footerQuery = $conn->query("SELECT * FROM footer_settings LIMIT 1");
$footer = $footerQuery->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Footer - Acrylic Studio</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-container {
            min-height: 100vh;
            background: #f3f4f6;
            display: flex;
        }
        
        .admin-sidebar {
            width: 250px;
            background: white;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            position: fixed;
            height: 100vh;
            z-index: 100;
        }
        
        .admin-content {
            flex: 1;
            margin-left: 250px;
            padding: 2rem;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .sidebar-header h2 {
            font-family: 'Montserrat', sans-serif;
            color: var(--primary-color);
            font-size: 1.5rem;
        }
        
        .sidebar-menu {
            padding: 1rem 0;
        }
        
        .menu-item {
            display: block;
            padding: 0.8rem 1.5rem;
            color: var(--text-color);
            text-decoration: none;
            transition: var(--transition);
            border-left: 3px solid transparent;
        }
        
        .menu-item:hover, .menu-item.active {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
            border-left-color: var(--primary-color);
        }
        
        .menu-item i {
            width: 20px;
            margin-right: 10px;
        }
        
        .logout-btn {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 1rem 1.5rem;
            border-top: 1px solid #e5e7eb;
        }
        
        .admin-header {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }
        
        .admin-header h1 {
            font-family: 'Montserrat', sans-serif;
            font-size: 1.8rem;
            color: var(--text-color);
            margin-bottom: 0.5rem;
        }
        
        .back-link {
            color: var(--primary-color);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-color);
            font-weight: 500;
        }
        
        .form-input, .form-textarea {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            transition: var(--transition);
        }
        
        .form-input:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }
        
        .social-inputs {
            background: #f9fafb;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .social-input-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .social-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        
        .icon-instagram {
            background: linear-gradient(45deg, #405DE6, #5851DB, #833AB4, #C13584, #E1306C, #FD1D1D);
        }
        
        .icon-facebook {
            background: #1877F2;
        }
        
        .icon-twitter {
            background: #1DA1F2;
        }
        
        .form-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(99, 102, 241, 0.3);
        }
        
        .btn-cancel {
            background: #e5e7eb;
            color: var(--text-color);
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            text-align: center;
        }
        
        .btn-cancel:hover {
            background: #d1d5db;
        }
        
        .message {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        
        .message.error {
            background: #fee2e2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 70px;
            }
            
            .admin-content {
                margin-left: 70px;
            }
            
            .sidebar-header h2 span,
            .menu-item span {
                display: none;
            }
            
            .menu-item i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .social-input-group {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .social-icon {
                margin-bottom: 0.5rem;
            }
        }

        .sidebar-header img {
            width: 35px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <h2><img src="../assets/images/ragif.jpg" alt=""> <span>Acrylic Admin</span></h2>
            </div>
            
            <div class="sidebar-menu">
                <a href="dashboard.php" class="menu-item">
                    <i class="fas fa-tachometer-alt"></i> <span>Dashboard</span>
                </a>
                <a href="portfolio.php" class="menu-item">
                    <i class="fas fa-user-tie"></i> <span>Portfolio</span>
                </a>
                
                <a href="projects.php" class="menu-item">
                    <i class="fas fa-user-tie"></i> <span>Project</span>
                </a>

                <a href="products.php" class="menu-item">
                    <i class="fas fa-box-open"></i> <span>Products</span>
                </a>
                <a href="testimonials.php" class="menu-item">
                    <i class="fas fa-star"></i> <span>Testimonials</span>
                </a>
                <a href="footer.php" class="menu-item active">
                    <i class="fas fa-address-card"></i> <span>Footer</span>
                </a>
            </div>
            
            <div class="logout-btn">
                <a href="?logout=1" class="menu-item">
                    <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <a href="dashboard.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
            </a>
            
            <div class="admin-header">
                <h1>Pengaturan Footer</h1>
                <p>Kelola informasi kontak dan sosial media di footer website</p>
            </div>
            
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label" for="company_name">Nama Perusahaan *</label>
                        <input type="text" id="company_name" name="company_name" class="form-input" 
                               value="<?php echo htmlspecialchars($footer['company_name'] ?? ''); ?>" 
                               required placeholder="Masukkan nama perusahaan">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="address">Alamat *</label>
                        <textarea id="address" name="address" class="form-textarea" 
                                  required placeholder="Masukkan alamat lengkap perusahaan"><?php echo htmlspecialchars($footer['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="phone">Telepon *</label>
                            <input type="text" id="phone" name="phone" class="form-input" 
                                   value="<?php echo htmlspecialchars($footer['phone'] ?? ''); ?>" 
                                   required placeholder="Contoh: +62 812 3456 7890">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="email">Email *</label>
                            <input type="email" id="email" name="email" class="form-input" 
                                   value="<?php echo htmlspecialchars($footer['email'] ?? ''); ?>" 
                                   required placeholder="Contoh: info@perusahaan.com">
                        </div>
                    </div>
                    
                    <div class="social-inputs">
                        <h3 style="margin-bottom: 1.5rem; color: var(--text-color);">Sosial Media</h3>
                        
                        <div class="social-input-group">
                            <div class="social-icon icon-instagram">
                                <i class="fab fa-instagram"></i>
                            </div>
                            <input type="text" id="instagram" name="instagram" class="form-input" 
                                   value="<?php echo htmlspecialchars($footer['instagram'] ?? ''); ?>" 
                                   placeholder="Username Instagram (tanpa @)">
                        </div>
                        
                        <div class="social-input-group">
                            <div class="social-icon icon-facebook">
                                <i class="fab fa-facebook-f"></i>
                            </div>
                            <input type="text" id="facebook" name="facebook" class="form-input" 
                                   value="<?php echo htmlspecialchars($footer['facebook'] ?? ''); ?>" 
                                   placeholder="Username Facebook">
                        </div>
                        
                        <div class="social-input-group">
                            <div class="social-icon icon-twitter">
                                <i class="fab fa-twitter"></i>
                            </div>
                            <input type="text" id="twitter" name="twitter" class="form-input" 
                                   value="<?php echo htmlspecialchars($footer['twitter'] ?? ''); ?>" 
                                   placeholder="Username Twitter">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="working_hours">Jam Operasional *</label>
                        <textarea id="working_hours" name="working_hours" class="form-textarea" 
                                  required placeholder="Masukkan jam operasional perusahaan"><?php echo htmlspecialchars($footer['working_hours'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-buttons">
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-save"></i> Simpan Pengaturan
                        </button>
                        <a href="dashboard.php" class="btn-cancel">Batal</a>
                    </div>
                    <!-- Inside the form in footer.php -->
                    <div class="form-group">
                        <label class="form-label" for="whatsapp">WhatsApp Number</label>
                        <input type="text" id="whatsapp" name="whatsapp" class="form-input" 
                            value="<?php echo htmlspecialchars($footer['whatsapp'] ?? ''); ?>" 
                            placeholder="Contoh: +62 812 3456 7890">
                        <small class="form-text">Nomor WhatsApp untuk chat langsung dari website</small>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php
    // Handle logout
    if (isset($_GET['logout'])) {
        logoutAdmin();
    }
    ?>
    
    <script>
        // Add active class to current menu item
        document.querySelectorAll('.menu-item').forEach(item => {
            if (item.href === window.location.href) {
                item.classList.add('active');
            }
        });
        
        // Format phone number input
        const phoneInput = document.getElementById('phone');
        if (phoneInput) {
            phoneInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                
                if (value.length > 0) {
                    // Format Indonesian phone number
                    if (value.startsWith('0')) {
                        value = '+62' + value.substring(1);
                    } else if (!value.startsWith('62') && !value.startsWith('+')) {
                        value = '+62' + value;
                    }
                    
                    // Add spaces for readability
                    value = value.replace(/(\+62)(\d{3})(\d{4})(\d{4})/, '$1 $2 $3 $4');
                    value = value.replace(/(\+62)(\d{2})(\d{4})(\d{4})/, '$1 $2 $3 $4');
                }
                
                e.target.value = value;
            });
        }
    </script>
</body>
</html>
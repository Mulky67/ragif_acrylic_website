<?php
// admin/portfolio.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkAdminLogin();

$message = '';
$message_type = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $founder_name = $_POST['founder_name'] ?? '';
    $founder_position = $_POST['founder_position'] ?? '';
    $founder_quote = $_POST['founder_quote'] ?? '';
    
    // Handle file upload
    $founder_image = '';
    if (isset($_FILES['founder_image']) && $_FILES['founder_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['founder_image'];
        $file_name = time() . '_' . basename($file['name']);
        $file_tmp = $file['tmp_name'];
        $file_size = $file['size'];
        $file_type = mime_content_type($file_tmp);
        
        // Validate file
        if ($file_size <= MAX_FILE_SIZE && in_array($file_type, ALLOWED_TYPES)) {
            $upload_path = '../' . UPLOAD_DIR . $file_name;
            if (move_uploaded_file($file_tmp, $upload_path)) {
                $founder_image = $file_name;
                
                // Delete old image if exists
                if (!empty($_POST['old_image'])) {
                    $old_image_path = '../' . UPLOAD_DIR . $_POST['old_image'];
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }
            }
        }
    } else {
        $founder_image = $_POST['old_image'] ?? '';
    }
    
    // Check if portfolio exists
    $checkQuery = $conn->query("SELECT COUNT(*) as count FROM portfolio");
    $count = $checkQuery->fetch_assoc()['count'];
    
    if ($count > 0) {
        // Update existing
        $stmt = $conn->prepare("UPDATE portfolio SET title = ?, description = ?, founder_image = ?, founder_name = ?, founder_position = ?, founder_quote = ? WHERE id = 1");
        $stmt->bind_param("ssssss", $title, $description, $founder_image, $founder_name, $founder_position, $founder_quote);
    } else {
        // Insert new
        $stmt = $conn->prepare("INSERT INTO portfolio (title, description, founder_image, founder_name, founder_position, founder_quote) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $title, $description, $founder_image, $founder_name, $founder_position, $founder_quote);
    }
    
    if ($stmt->execute()) {
        $message = 'Portfolio berhasil diperbarui!';
        $message_type = 'success';
    } else {
        $message = 'Terjadi kesalahan: ' . $stmt->error;
        $message_type = 'error';
    }
    
    $stmt->close();
}

// Fetch current portfolio data
$portfolioQuery = $conn->query("SELECT * FROM portfolio LIMIT 1");
$portfolio = $portfolioQuery->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Portfolio - Acrylic Studio</title>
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
            min-height: 120px;
            resize: vertical;
        }
        
        .image-preview {
            width: 200px;
            height: 200px;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 1rem;
            border: 2px dashed #d1d5db;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .image-placeholder {
            text-align: center;
            color: var(--text-light);
        }
        
        .image-placeholder i {
            font-size: 3rem;
            margin-bottom: 0.5rem;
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
        }
        .sidebar-header img {
            width: 35px;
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
                <a href="portfolio.php" class="menu-item active">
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
                <a href="footer.php" class="menu-item">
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
                <h1>Kelola Portfolio</h1>
                <p>Edit informasi perusahaan dan foto pendiri</p>
            </div>
            
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label" for="title">Judul Perusahaan</label>
                        <input type="text" id="title" name="title" class="form-input" 
                               value="<?php echo htmlspecialchars($portfolio['title'] ?? ''); ?>" 
                               required placeholder="Masukkan judul perusahaan">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="description">Deskripsi Perusahaan</label>
                        <textarea id="description" name="description" class="form-textarea" 
                                  required placeholder="Masukkan deskripsi perusahaan"><?php echo htmlspecialchars($portfolio['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="founder_name">Nama Pendiri</label>
                        <input type="text" id="founder_name" name="founder_name" class="form-input" 
                               value="<?php echo htmlspecialchars($portfolio['founder_name'] ?? ''); ?>" 
                               required placeholder="Masukkan nama pendiri">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="founder_position">Posisi/Jabatan Pendiri</label>
                        <input type="text" id="founder_position" name="founder_position" class="form-input" 
                               value="<?php echo htmlspecialchars($portfolio['founder_position'] ?? ''); ?>" 
                               required placeholder="Contoh: CEO & Founder">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="founder_quote">Quote/Kata-kata Pendiri</label>
                        <textarea id="founder_quote" name="founder_quote" class="form-textarea" 
                                  required placeholder="Masukkan quote atau kata-kata inspiratif dari pendiri"><?php echo htmlspecialchars($portfolio['founder_quote'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Foto Pendiri</label>
                        
                        <div class="image-preview" id="imagePreview">
                            <?php if (!empty($portfolio['founder_image'])): ?>
                                <img src="../assets/images/uploads/<?php echo htmlspecialchars($portfolio['founder_image']); ?>" 
                                     alt="Foto Pendiri" id="previewImage">
                                <input type="hidden" name="old_image" value="<?php echo htmlspecialchars($portfolio['founder_image']); ?>">
                            <?php else: ?>
                                <div class="image-placeholder" id="imagePlaceholder">
                                    <i class="fas fa-user-tie"></i>
                                    <p>Belum ada foto</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <input type="file" id="founder_image" name="founder_image" 
                               accept="image/*" class="form-input" 
                               onchange="previewImage(event)">
                        <small class="form-text">Format: JPG, PNG, GIF. Maksimal 5MB.</small>
                    </div>
                    
                    <div class="form-buttons">
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        <a href="dashboard.php" class="btn-cancel">Batal</a>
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
        // Image preview function
        function previewImage(event) {
            const reader = new FileReader();
            const preview = document.getElementById('imagePreview');
            const placeholder = document.getElementById('imagePlaceholder');
            let previewImage = document.getElementById('previewImage');
            
            reader.onload = function() {
                if (!previewImage) {
                    previewImage = document.createElement('img');
                    previewImage.id = 'previewImage';
                    preview.innerHTML = '';
                    preview.appendChild(previewImage);
                }
                previewImage.src = reader.result;
            };
            
            if (event.target.files[0]) {
                reader.readAsDataURL(event.target.files[0]);
            }
        }
        
        // Add active class to current menu item
        document.querySelectorAll('.menu-item').forEach(item => {
            if (item.href === window.location.href) {
                item.classList.add('active');
            }
        });
    </script>
</body>
</html>
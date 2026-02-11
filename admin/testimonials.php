<?php
// admin/testimonials.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkAdminLogin();

$message = '';
$message_type = '';

// Handle delete testimonial
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get photo path before deleting
    $stmt = $conn->prepare("SELECT client_photo FROM testimonials WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($client_photo);
    $stmt->fetch();
    $stmt->close();
    
    // Delete photo file if exists
    if (!empty($client_photo) && file_exists('../assets/images/uploads/' . $client_photo)) {
        unlink('../assets/images/uploads/' . $client_photo);
    }
    
    // Delete testimonial from database
    $stmt = $conn->prepare("DELETE FROM testimonials WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $message = 'Testimoni berhasil dihapus!';
        $message_type = 'success';
    } else {
        $message = 'Terjadi kesalahan: ' . $stmt->error;
        $message_type = 'error';
    }
    
    $stmt->close();
}

// Handle toggle active status
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    
    // Get current status
    $currentQuery = $conn->query("SELECT is_active FROM testimonials WHERE id = $id");
    $current = $currentQuery->fetch_assoc();
    $newStatus = $current['is_active'] ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE testimonials SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $newStatus, $id);
    
    if ($stmt->execute()) {
        $message = 'Status testimoni berhasil diperbarui!';
        $message_type = 'success';
    } else {
        $message = 'Terjadi kesalahan: ' . $stmt->error;
        $message_type = 'error';
    }
    
    $stmt->close();
}

// Handle form submission for add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $client_name = $_POST['client_name'] ?? '';
    $testimonial = $_POST['testimonial'] ?? '';
    $rating = $_POST['rating'] ?? 5;
    $client_position = $_POST['client_position'] ?? '';
    $company = $_POST['company'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Handle file upload
    $client_photo = $_POST['existing_photo'] ?? '';
    
    if (isset($_FILES['client_photo']) && $_FILES['client_photo']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['client_photo'];
        
        // Check file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($file['tmp_name']);
        
        if (in_array($file_type, $allowed_types)) {
            // Check file size (max 2MB)
            if ($file['size'] <= 2 * 1024 * 1024) {
                // Generate unique filename
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'testimonial_' . time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = '../assets/images/uploads/' . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    // Delete old photo if exists
                    if (!empty($client_photo) && file_exists('../assets/images/uploads/' . $client_photo)) {
                        unlink('../assets/images/uploads/' . $client_photo);
                    }
                    $client_photo = $filename;
                } else {
                    $message = 'Gagal mengupload foto.';
                    $message_type = 'error';
                }
            } else {
                $message = 'Ukuran foto terlalu besar. Maksimal 2MB.';
                $message_type = 'error';
            }
        } else {
            $message = 'Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP.';
            $message_type = 'error';
        }
    }
    
    // Only proceed if no error occurred during file upload
    if ($message_type !== 'error') {
        if ($id > 0) {
            // Update existing testimonial
            $stmt = $conn->prepare("UPDATE testimonials SET client_name = ?, testimonial = ?, rating = ?, client_position = ?, company = ?, client_photo = ?, is_active = ? WHERE id = ?");
            $stmt->bind_param("ssissssi", $client_name, $testimonial, $rating, $client_position, $company, $client_photo, $is_active, $id);
        } else {
            // Insert new testimonial
            $stmt = $conn->prepare("INSERT INTO testimonials (client_name, testimonial, rating, client_position, company, client_photo, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssissss", $client_name, $testimonial, $rating, $client_position, $company, $client_photo, $is_active);
        }
        
        if ($stmt->execute()) {
            $message = ($id > 0) ? 'Testimoni berhasil diperbarui!' : 'Testimoni berhasil ditambahkan!';
            $message_type = 'success';
        } else {
            $message = 'Terjadi kesalahan: ' . $stmt->error;
            $message_type = 'error';
        }
        
        $stmt->close();
    }
}

// Fetch all testimonials
$testimonialsQuery = $conn->query("SELECT * FROM testimonials ORDER BY created_at DESC");
$testimonials = [];
while ($row = $testimonialsQuery->fetch_assoc()) {
    $testimonials[] = $row;
}

// Fetch testimonial for editing if ID is provided
$editTestimonial = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $editQuery = $conn->prepare("SELECT * FROM testimonials WHERE id = ?");
    $editQuery->bind_param("i", $editId);
    $editQuery->execute();
    $editResult = $editQuery->get_result();
    
    if ($editResult->num_rows > 0) {
        $editTestimonial = $editResult->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Testimonials - Acrylic Studio</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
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
        
        .tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 0.5rem;
        }
        
        .tab-btn {
            padding: 0.8rem 1.5rem;
            background: none;
            border: none;
            border-radius: 8px 8px 0 0;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            font-weight: 500;
            color: var(--text-light);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .tab-btn.active {
            background: var(--primary-color);
            color: white;
        }
        
        .tab-btn:hover:not(.active) {
            background: #f3f4f6;
            color: var(--text-color);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        .testimonials-table-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }
        
        .testimonials-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .testimonials-table th {
            text-align: left;
            padding: 1rem;
            background: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
            color: var(--text-color);
            font-weight: 600;
        }
        
        .testimonials-table td {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }
        
        .client-photo-cell {
            width: 100px;
        }
        
        .client-photo-preview {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e5e7eb;
        }
        
        .client-photo-responsive {
            max-width: 80px;
            max-height: 80px;
            object-fit: contain;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
        }
        
        .no-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
        }
        
        .testimonial-preview {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .rating-stars {
            color: var(--accent-color);
        }
        
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .testimonial-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .action-btn {
            padding: 0.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            text-decoration: none;
        }
        
        .btn-edit {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }
        
        .btn-delete {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }
        
        .btn-toggle {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-edit:hover {
            background: #3b82f6;
            color: white;
        }
        
        .btn-delete:hover {
            background: #ef4444;
            color: white;
        }
        
        .btn-toggle:hover {
            background: #22c55e;
            color: white;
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
        
        .rating-input {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .star-rating {
            display: flex;
            gap: 0.2rem;
            font-size: 1.5rem;
            cursor: pointer;
        }
        
        .star-rating i {
            color: #d1d5db;
            transition: var(--transition);
        }
        
        .star-rating i:hover,
        .star-rating i.active {
            color: var(--accent-color);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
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
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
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
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-light);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #d1d5db;
        }
        
        /* File Upload Styles - Responsif */
        .file-upload-container {
            position: relative;
        }
        
        .file-upload-input {
            width: 0.1px;
            height: 0.1px;
            opacity: 0;
            overflow: hidden;
            position: absolute;
            z-index: -1;
        }
        
        .file-upload-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            max-width: 300px;
            min-height: 200px;
            border: 2px dashed #d1d5db;
            border-radius: 10px;
            background: #f9fafb;
            cursor: pointer;
            transition: var(--transition);
            overflow: hidden;
            padding: 20px;
        }
        
        .file-upload-label:hover {
            border-color: var(--primary-color);
            background: #f0f9ff;
        }
        
        .file-upload-label i {
            font-size: 3rem;
            color: #9ca3af;
            margin-bottom: 1rem;
            transition: var(--transition);
        }
        
        .file-upload-label:hover i {
            color: var(--primary-color);
        }
        
        .file-upload-label span {
            color: #6b7280;
            font-size: 0.9rem;
            text-align: center;
        }
        
        /* Preview Container Responsif */
        .preview-container {
            width: 100%;
            max-width: 300px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .preview-wrapper {
            position: relative;
            width: 100%;
            overflow: hidden;
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            background: #f9fafb;
        }
        
        .photo-preview-responsive {
            width: 100%;
            height: auto;
            max-height: 250px;
            object-fit: contain;
            display: block;
        }
        
        .photo-info {
            padding: 10px;
            background: white;
            border-top: 1px solid #e5e7eb;
        }
        
        .photo-info p {
            margin: 5px 0;
            font-size: 0.8rem;
            color: #6b7280;
        }
        
        .current-photo-container {
            margin-bottom: 1.5rem;
        }
        
        .current-photo-responsive {
            max-width: 150px;
            max-height: 150px;
            object-fit: contain;
            border-radius: 10px;
            border: 3px solid #e5e7eb;
            background: #f9fafb;
            padding: 5px;
        }
        
        .remove-photo-btn {
            background: #fee2e2;
            color: #dc2626;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .remove-photo-btn:hover {
            background: #fecaca;
        }
        
        .photo-upload-info {
            margin-top: 0.5rem;
            font-size: 0.8rem;
            color: #6b7280;
            text-align: center;
        }
        
        .preview-controls {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        
        .aspect-ratio-btn {
            padding: 5px 10px;
            border: 1px solid #d1d5db;
            background: white;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: var(--transition);
        }
        
        .aspect-ratio-btn:hover {
            background: #f3f4f6;
        }
        
        .aspect-ratio-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        /* Image Preview Modal */
        .preview-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .preview-modal.active {
            display: flex;
        }
        
        .modal-image {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
        }
        
        .close-preview {
            position: absolute;
            top: 20px;
            right: 20px;
            color: white;
            font-size: 30px;
            cursor: pointer;
            background: none;
            border: none;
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
            
            .testimonials-table {
                font-size: 0.9rem;
            }
            
            .file-upload-label {
                max-width: 100%;
                min-height: 150px;
            }
            
            .current-photo-responsive {
                max-width: 100px;
                max-height: 100px;
            }
        }
        
        .sidebar-header img {
            width: 35px;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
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
                <a href="testimonials.php" class="menu-item active">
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
                <div>
                    <h1>Kelola Testimoni</h1>
                    <p>Kelola testimoni dari pelanggan Anda</p>
                </div>
                <div>
                    <a href="?action=add" class="btn-primary">
                        <i class="fas fa-plus"></i> Tambah Testimoni Baru
                    </a>
                </div>
            </div>
            
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>">
                    <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="tabs">
                <button class="tab-btn <?php echo !isset($_GET['action']) ? 'active' : ''; ?>" 
                        onclick="switchTab('list')">
                    <i class="fas fa-list"></i> Daftar Testimoni
                </button>
                <button class="tab-btn <?php echo isset($_GET['action']) ? 'active' : ''; ?>" 
                        onclick="switchTab('form')">
                    <i class="fas fa-<?php echo $editTestimonial ? 'edit' : 'plus'; ?>"></i> 
                    <?php echo $editTestimonial ? 'Edit Testimoni' : 'Tambah Testimoni'; ?>
                </button>
            </div>
            
            <!-- Testimonials List Tab -->
            <div id="listTab" class="tab-content <?php echo !isset($_GET['action']) ? 'active' : ''; ?>">
                <div class="testimonials-table-container">
                    <?php if (count($testimonials) > 0): ?>
                        <table class="testimonials-table">
                            <thead>
                                <tr>
                                    <th>Foto</th>
                                    <th>Nama Client</th>
                                    <th>Testimoni</th>
                                    <th>Rating</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($testimonials as $testimonial): ?>
                                <tr>
                                    <td class="client-photo-cell">
                                        <?php if (!empty($testimonial['client_photo'])): 
                                            $photo_path = '../assets/images/uploads/' . $testimonial['client_photo'];
                                            if (file_exists($photo_path)):
                                                // Get image dimensions for responsive display
                                                list($width, $height) = getimagesize($photo_path);
                                                $isLandscape = $width > $height;
                                        ?>
                                            <img src="<?php echo $photo_path; ?>" 
                                                 alt="<?php echo htmlspecialchars($testimonial['client_name']); ?>" 
                                                 class="<?php echo $isLandscape ? 'client-photo-responsive' : 'client-photo-preview'; ?>"
                                                 onclick="viewPhoto(this.src, '<?php echo htmlspecialchars($testimonial['client_name']); ?>')"
                                                 style="cursor: pointer;"
                                                 title="Klik untuk melihat foto">
                                        <?php else: ?>
                                            <div class="no-photo">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        <?php endif; else: ?>
                                            <div class="no-photo">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($testimonial['client_name']); ?></strong>
                                        <?php if (!empty($testimonial['company'])): ?>
                                            <p style="font-size: 0.9rem; color: #6b7280; margin-top: 0.3rem;">
                                                <?php echo htmlspecialchars($testimonial['company']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="testimonial-preview" title="<?php echo htmlspecialchars($testimonial['testimonial']); ?>">
                                            <?php echo htmlspecialchars(substr($testimonial['testimonial'], 0, 60)) . '...'; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="rating-stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= $testimonial['rating']): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($testimonial['is_active']): ?>
                                            <span class="status-badge status-active">Aktif</span>
                                        <?php else: ?>
                                            <span class="status-badge status-inactive">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="testimonial-actions">
                                            <a href="?edit=<?php echo $testimonial['id']; ?>" class="action-btn btn-edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?toggle=<?php echo $testimonial['id']; ?>" 
                                               class="action-btn btn-toggle"
                                               title="<?php echo $testimonial['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                                <i class="fas fa-<?php echo $testimonial['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                            </a>
                                            <a href="?delete=<?php echo $testimonial['id']; ?>" 
                                               class="action-btn btn-delete"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus testimoni ini?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-comments"></i>
                            <h3>Belum ada testimoni</h3>
                            <p>Tambahkan testimoni pertama Anda dengan mengklik tombol "Tambah Testimoni Baru"</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Add/Edit Testimonial Form Tab -->
            <div id="formTab" class="tab-content <?php echo isset($_GET['action']) ? 'active' : ''; ?>">
                <div class="form-container">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="id" value="<?php echo $editTestimonial['id'] ?? 0; ?>">
                        <input type="hidden" name="existing_photo" id="existingPhoto" 
                               value="<?php echo htmlspecialchars($editTestimonial['client_photo'] ?? ''); ?>">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="client_name">Nama Client *</label>
                                <input type="text" id="client_name" name="client_name" class="form-input" 
                                       value="<?php echo htmlspecialchars($editTestimonial['client_name'] ?? ''); ?>" 
                                       required placeholder="Masukkan nama client">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="client_position">Posisi/Jabatan</label>
                                <input type="text" id="client_position" name="client_position" class="form-input" 
                                       value="<?php echo htmlspecialchars($editTestimonial['client_position'] ?? ''); ?>" 
                                       placeholder="Contoh: Marketing Manager">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="company">Perusahaan</label>
                            <input type="text" id="company" name="company" class="form-input" 
                                   value="<?php echo htmlspecialchars($editTestimonial['company'] ?? ''); ?>" 
                                   placeholder="Nama perusahaan client">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="testimonial">Testimoni *</label>
                            <textarea id="testimonial" name="testimonial" class="form-textarea" 
                                      required placeholder="Masukkan testimoni dari client"><?php echo htmlspecialchars($editTestimonial['testimonial'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Rating</label>
                                <div class="rating-input">
                                    <div class="star-rating" id="starRating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo ($i <= ($editTestimonial['rating'] ?? 5)) ? 'active' : ''; ?>" 
                                               data-value="<?php echo $i; ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <input type="hidden" id="rating" name="rating" value="<?php echo $editTestimonial['rating'] ?? 5; ?>">
                                    <span id="ratingValue"><?php echo $editTestimonial['rating'] ?? 5; ?> bintang</span>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <div class="checkbox-group">
                                    <input type="checkbox" id="is_active" name="is_active" 
                                           value="1" <?php echo ($editTestimonial['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                    <label for="is_active">Aktif (tampilkan di website)</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Foto Client</label>
                            <div class="file-upload-container">
                                <!-- Current Photo Preview -->
                                <?php if (!empty($editTestimonial['client_photo'])): 
                                    $current_photo_path = '../assets/images/uploads/' . $editTestimonial['client_photo'];
                                    if (file_exists($current_photo_path)):
                                        list($width, $height) = getimagesize($current_photo_path);
                                        $isLandscape = $width > $height;
                                ?>
                                <div class="current-photo-container">
                                    <img src="<?php echo $current_photo_path; ?>" 
                                         alt="Current Photo" 
                                         class="current-photo-responsive" 
                                         id="currentPhotoPreview"
                                         onclick="viewPhoto(this.src, 'Foto Saat Ini')"
                                         style="cursor: pointer;">
                                    <button type="button" class="remove-photo-btn" onclick="removePhoto()">
                                        <i class="fas fa-trash"></i> Hapus Foto
                                    </button>
                                </div>
                                <?php endif; endif; ?>
                                
                                <!-- File Upload Area -->
                                <div class="preview-container">
                                    <input type="file" id="client_photo" name="client_photo" 
                                           accept="image/*" class="file-upload-input"
                                           onchange="previewPhoto(event)">
                                    <label for="client_photo" class="file-upload-label" id="uploadLabel">
                                        <?php if (empty($editTestimonial['client_photo'])): ?>
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            <span>Upload Foto Client</span>
                                            <div class="photo-upload-info">
                                                Format: JPG, PNG, GIF, WebP<br>
                                                Maks: 2MB
                                            </div>
                                        <?php else: ?>
                                            <div class="preview-wrapper">
                                                <img src="<?php echo $current_photo_path; ?>" 
                                                     alt="Preview" 
                                                     class="photo-preview-responsive" 
                                                     id="photoPreview">
                                            </div>
                                        <?php endif; ?>
                                    </label>
                                    
                                    <?php if (empty($editTestimonial['client_photo'])): ?>
                                    <div id="previewWrapper" style="display: none;">
                                        <div class="preview-wrapper">
                                            <img src="" alt="Preview" class="photo-preview-responsive" id="dynamicPreview">
                                        </div>
                                        <div class="photo-info">
                                            <p id="previewSize">Ukuran: -</p>
                                            <p id="previewDimensions">Dimensi: -</p>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-buttons">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-save"></i> 
                                <?php echo $editTestimonial ? 'Update Testimoni' : 'Simpan Testimoni'; ?>
                            </button>
                            <a href="testimonials.php" class="btn-cancel">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Image Preview Modal -->
    <div class="preview-modal" id="previewModal">
        <button class="close-preview" onclick="closePreview()">
            <i class="fas fa-times"></i>
        </button>
        <img class="modal-image" id="modalImage" src="" alt="">
        <div id="modalCaption" style="position: absolute; bottom: 20px; left: 0; right: 0; text-align: center; color: white; font-size: 18px;"></div>
    </div>
    
    <?php
    // Handle logout
    if (isset($_GET['logout'])) {
        logoutAdmin();
    }
    ?>
    
    <script>
        // Tab switching
        function switchTab(tabName) {
            // Update URL without reloading
            if (tabName === 'form' && !<?php echo isset($_GET['action']) ? 'true' : 'false'; ?>) {
                window.history.pushState({}, '', '?action=add');
            } else if (tabName === 'list') {
                window.history.pushState({}, '', '?');
            }
            
            // Switch tabs
            document.getElementById('listTab').classList.remove('active');
            document.getElementById('formTab').classList.remove('active');
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            
            if (tabName === 'list') {
                document.getElementById('listTab').classList.add('active');
                document.querySelectorAll('.tab-btn')[0].classList.add('active');
            } else {
                document.getElementById('formTab').classList.add('active');
                document.querySelectorAll('.tab-btn')[1].classList.add('active');
            }
        }
        
        // Star rating functionality
        const stars = document.querySelectorAll('#starRating i');
        const ratingInput = document.getElementById('rating');
        const ratingValue = document.getElementById('ratingValue');
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const value = parseInt(this.getAttribute('data-value'));
                ratingInput.value = value;
                ratingValue.textContent = value + ' bintang';
                
                // Update star display
                stars.forEach(s => {
                    const starValue = parseInt(s.getAttribute('data-value'));
                    if (starValue <= value) {
                        s.classList.add('active');
                        s.classList.remove('far');
                        s.classList.add('fas');
                    } else {
                        s.classList.remove('active');
                        s.classList.remove('fas');
                        s.classList.add('far');
                    }
                });
            });
            
            star.addEventListener('mouseover', function() {
                const value = parseInt(this.getAttribute('data-value'));
                
                stars.forEach(s => {
                    const starValue = parseInt(s.getAttribute('data-value'));
                    if (starValue <= value) {
                        s.style.color = 'var(--accent-color)';
                    } else {
                        s.style.color = '#d1d5db';
                    }
                });
            });
            
            star.addEventListener('mouseout', function() {
                const currentRating = parseInt(ratingInput.value);
                
                stars.forEach(s => {
                    const starValue = parseInt(s.getAttribute('data-value'));
                    if (starValue <= currentRating) {
                        s.style.color = 'var(--accent-color)';
                    } else {
                        s.style.color = '#d1d5db';
                    }
                });
            });
        });
        
        // Photo upload preview with responsive handling
        function previewPhoto(event) {
            const input = event.target;
            const uploadLabel = document.getElementById('uploadLabel');
            const previewWrapper = document.getElementById('previewWrapper');
            const dynamicPreview = document.getElementById('dynamicPreview');
            const previewSize = document.getElementById('previewSize');
            const previewDimensions = document.getElementById('previewDimensions');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    // Remove current photo preview if exists
                    const currentPhoto = document.getElementById('currentPhotoPreview');
                    if (currentPhoto) {
                        currentPhoto.parentElement.remove();
                    }
                    
                    // Create image to get dimensions
                    const img = new Image();
                    img.onload = function() {
                        // Calculate file size in KB/MB
                        const fileSize = file.size;
                        let sizeText = '';
                        if (fileSize < 1024) {
                            sizeText = fileSize + ' bytes';
                        } else if (fileSize < 1048576) {
                            sizeText = (fileSize / 1024).toFixed(2) + ' KB';
                        } else {
                            sizeText = (fileSize / 1048576).toFixed(2) + ' MB';
                        }
                        
                        // Determine orientation
                        const isLandscape = img.width > img.height;
                        const aspectRatio = img.width / img.height;
                        
                        // Update preview info
                        previewSize.textContent = `Ukuran: ${sizeText}`;
                        previewDimensions.textContent = `Dimensi: ${img.width} × ${img.height} (${isLandscape ? 'Landscape' : 'Portrait'})`;
                        
                        // Update dynamic preview
                        dynamicPreview.src = e.target.result;
                        
                        // Update upload label with preview
                        uploadLabel.innerHTML = `
                            <div class="preview-wrapper">
                                <img src="${e.target.result}" 
                                     alt="Preview" 
                                     class="photo-preview-responsive" 
                                     style="max-height: ${isLandscape ? '180px' : '250px'}">
                            </div>
                        `;
                        
                        // Show preview wrapper with details
                        if (previewWrapper) {
                            previewWrapper.style.display = 'block';
                        }
                    };
                    img.src = e.target.result;
                };
                
                reader.readAsDataURL(file);
            }
        }
        
        // Remove photo function
        function removePhoto() {
            // Clear file input
            const fileInput = document.getElementById('client_photo');
            fileInput.value = '';
            
            // Clear existing photo input
            document.getElementById('existingPhoto').value = '';
            
            // Remove current photo preview
            const currentPhotoContainer = document.querySelector('.current-photo-container');
            if (currentPhotoContainer) {
                currentPhotoContainer.remove();
            }
            
            // Reset upload label
            const uploadLabel = document.getElementById('uploadLabel');
            const previewWrapper = document.getElementById('previewWrapper');
            
            uploadLabel.innerHTML = `
                <i class="fas fa-cloud-upload-alt"></i>
                <span>Upload Foto Client</span>
                <div class="photo-upload-info">
                    Format: JPG, PNG, GIF, WebP<br>
                    Maks: 2MB
                </div>
            `;
            
            // Hide preview wrapper if exists
            if (previewWrapper) {
                previewWrapper.style.display = 'none';
            }
        }
        
        // View photo in modal
        function viewPhoto(src, caption) {
            const modal = document.getElementById('previewModal');
            const modalImage = document.getElementById('modalImage');
            const modalCaption = document.getElementById('modalCaption');
            
            modalImage.src = src;
            modalCaption.textContent = caption || 'Foto Preview';
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        // Close preview modal
        function closePreview() {
            const modal = document.getElementById('previewModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        // Auto switch to form tab if editing or adding
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (isset($_GET['action']) || isset($_GET['edit'])): ?>
                switchTab('form');
            <?php endif; ?>
            
            // Initialize file upload label
            const uploadLabel = document.getElementById('uploadLabel');
            const fileInput = document.getElementById('client_photo');
            
            uploadLabel.addEventListener('dragover', function(e) {
                e.preventDefault();
                this.style.borderColor = 'var(--primary-color)';
                this.style.background = '#f0f9ff';
            });
            
            uploadLabel.addEventListener('dragleave', function(e) {
                e.preventDefault();
                this.style.borderColor = '#d1d5db';
                this.style.background = '#f9fafb';
            });
            
            uploadLabel.addEventListener('drop', function(e) {
                e.preventDefault();
                this.style.borderColor = '#d1d5db';
                this.style.background = '#f9fafb';
                
                if (e.dataTransfer.files.length) {
                    fileInput.files = e.dataTransfer.files;
                    
                    // Trigger change event
                    const event = new Event('change');
                    fileInput.dispatchEvent(event);
                }
            });
            
            // Close modal with Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closePreview();
                }
            });
            
            // Close modal when clicking outside
            document.getElementById('previewModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closePreview();
                }
            });
        });
        
        // Add active class to current menu item
        document.querySelectorAll('.menu-item').forEach(item => {
            if (item.href === window.location.href) {
                item.classList.add('active');
            }
        });
    </script>
</body>
</html>
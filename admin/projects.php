<?php
// admin/projects.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkAdminLogin();

$message = '';
$message_type = '';

// Handle delete project
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get image path before deleting
    $stmt = $conn->prepare("SELECT project_image FROM projects WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($project_image);
    $stmt->fetch();
    $stmt->close();
    
    // Delete image file if exists
    if (!empty($project_image) && file_exists('../assets/images/uploads/' . $project_image)) {
        unlink('../assets/images/uploads/' . $project_image);
    }
    
    // Delete project from database
    $stmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $message = 'Project berhasil dihapus!';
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
    $currentQuery = $conn->query("SELECT is_active FROM projects WHERE id = $id");
    $current = $currentQuery->fetch_assoc();
    $newStatus = $current['is_active'] ? 0 : 1;
    
    $stmt = $conn->prepare("UPDATE projects SET is_active = ? WHERE id = ?");
    $stmt->bind_param("ii", $newStatus, $id);
    
    if ($stmt->execute()) {
        $message = 'Status project berhasil diperbarui!';
        $message_type = 'success';
    } else {
        $message = 'Terjadi kesalahan: ' . $stmt->error;
        $message_type = 'error';
    }
    
    $stmt->close();
}

// Handle update sort order
if (isset($_POST['update_sort'])) {
    $orders = $_POST['sort_order'] ?? [];
    
    foreach ($orders as $id => $order) {
        $id = intval($id);
        $order = intval($order);
        $stmt = $conn->prepare("UPDATE projects SET sort_order = ? WHERE id = ?");
        $stmt->bind_param("ii", $order, $id);
        $stmt->execute();
        $stmt->close();
    }
    
    $message = 'Urutan project berhasil diperbarui!';
    $message_type = 'success';
}

// Handle form submission for add/edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['update_sort'])) {
    $id = $_POST['id'] ?? 0;
    $project_name = $_POST['project_name'] ?? '';
    $project_description = $_POST['project_description'] ?? '';
    $project_category = $_POST['project_category'] ?? '';
    $project_year = $_POST['project_year'] ?? date('Y');
    $client_name = $_POST['client_name'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $sort_order = $_POST['sort_order'] ?? 0;
    
    // Handle file upload
    $project_image = $_POST['existing_image'] ?? '';
    
    if (isset($_FILES['project_image']) && $_FILES['project_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['project_image'];
        
        // Check file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($file['tmp_name']);
        
        if (in_array($file_type, $allowed_types)) {
            // Check file size (max 2MB)
            if ($file['size'] <= 2 * 1024 * 1024) {
                // Generate unique filename
                $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'project_' . time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = '../assets/images/uploads/' . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                    // Delete old image if exists
                    if (!empty($project_image) && file_exists('../assets/images/uploads/' . $project_image)) {
                        unlink('../assets/images/uploads/' . $project_image);
                    }
                    $project_image = $filename;
                } else {
                    $message = 'Gagal mengupload gambar.';
                    $message_type = 'error';
                }
            } else {
                $message = 'Ukuran gambar terlalu besar. Maksimal 2MB.';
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
            // Update existing project
            $stmt = $conn->prepare("UPDATE projects SET project_name = ?, project_description = ?, project_image = ?, project_category = ?, project_year = ?, client_name = ?, is_active = ?, sort_order = ? WHERE id = ?");
            $stmt->bind_param("ssssssiii", $project_name, $project_description, $project_image, $project_category, $project_year, $client_name, $is_active, $sort_order, $id);
        } else {
            // Insert new project
            $stmt = $conn->prepare("INSERT INTO projects (project_name, project_description, project_image, project_category, project_year, client_name, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssii", $project_name, $project_description, $project_image, $project_category, $project_year, $client_name, $is_active, $sort_order);
        }
        
        if ($stmt->execute()) {
            $message = ($id > 0) ? 'Project berhasil diperbarui!' : 'Project berhasil ditambahkan!';
            $message_type = 'success';
        } else {
            $message = 'Terjadi kesalahan: ' . $stmt->error;
            $message_type = 'error';
        }
        
        $stmt->close();
    }
}

// Fetch all projects
$projectsQuery = $conn->query("SELECT * FROM projects ORDER BY sort_order ASC, created_at DESC");
$projects = [];
while ($row = $projectsQuery->fetch_assoc()) {
    $projects[] = $row;
}

// Fetch project for editing if ID is provided
$editProject = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $editQuery = $conn->prepare("SELECT * FROM projects WHERE id = ?");
    $editQuery->bind_param("i", $editId);
    $editQuery->execute();
    $editResult = $editQuery->get_result();
    
    if ($editResult->num_rows > 0) {
        $editProject = $editResult->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Projects - Acrylic Studio</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Gunakan style yang sama seperti testimonials.php dengan beberapa penyesuaian */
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
        
        .projects-table-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }
        
        .projects-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .projects-table th {
            text-align: left;
            padding: 1rem;
            background: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
            color: var(--text-color);
            font-weight: 600;
        }
        
        .projects-table td {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }
        
        .project-image-cell {
            width: 120px;
        }
        
        .project-image-preview {
            width: 100px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
        }
        
        .no-image {
            width: 100px;
            height: 70px;
            border-radius: 8px;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #9ca3af;
        }
        
        .project-name {
            font-weight: 600;
            color: var(--text-color);
            margin-bottom: 0.3rem;
        }
        
        .project-category {
            font-size: 0.85rem;
            color: var(--text-light);
            background: #f3f4f6;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            display: inline-block;
        }
        
        .project-description {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: var(--text-color);
        }
        
        .sort-order-input {
            width: 60px;
            padding: 0.3rem 0.5rem;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            font-size: 0.9rem;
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
        
        .project-actions {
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
        
        /* File Upload Styles */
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
        
        .current-image-container {
            margin-bottom: 1.5rem;
        }
        
        .current-image-preview {
            max-width: 200px;
            max-height: 150px;
            object-fit: cover;
            border-radius: 10px;
            border: 3px solid #e5e7eb;
            background: #f9fafb;
            padding: 5px;
        }
        
        .remove-image-btn {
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
        
        .remove-image-btn:hover {
            background: #fecaca;
        }
        
        .image-upload-info {
            margin-top: 0.5rem;
            font-size: 0.8rem;
            color: #6b7280;
            text-align: center;
        }
        
        .preview-wrapper {
            position: relative;
            width: 100%;
            max-width: 300px;
            overflow: hidden;
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            background: #f9fafb;
        }
        
        .image-preview-responsive {
            width: 100%;
            height: auto;
            max-height: 250px;
            object-fit: contain;
            display: block;
        }
        
        .drag-drop-area {
            border: 2px dashed #3b82f6;
            background: rgba(59, 130, 246, 0.05);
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
            
            .projects-table {
                font-size: 0.9rem;
            }
            
            .file-upload-label {
                max-width: 100%;
                min-height: 150px;
            }
            
            .current-image-preview {
                max-width: 150px;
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
        
        .sortable-handle {
            cursor: move;
            color: #9ca3af;
            padding: 0 5px;
        }
        
        .sortable-handle:hover {
            color: var(--primary-color);
        }
        
        .update-sort-btn {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .update-sort-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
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
                <a href="products.php" class="menu-item">
                    <i class="fas fa-box-open"></i> <span>Products</span>
                </a>
                <a href="projects.php" class="menu-item active">
                    <i class="fas fa-project-diagram"></i> <span>Projects</span>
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
                <div>
                    <h1>Kelola Projects</h1>
                    <p>Kelola project-project yang telah dibuat</p>
                </div>
                <div>
                    <a href="?action=add" class="btn-primary">
                        <i class="fas fa-plus"></i> Tambah Project Baru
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
                    <i class="fas fa-list"></i> Daftar Projects
                </button>
                <button class="tab-btn <?php echo isset($_GET['action']) ? 'active' : ''; ?>" 
                        onclick="switchTab('form')">
                    <i class="fas fa-<?php echo $editProject ? 'edit' : 'plus'; ?>"></i> 
                    <?php echo $editProject ? 'Edit Project' : 'Tambah Project'; ?>
                </button>
            </div>
            
            <!-- Projects List Tab -->
            <div id="listTab" class="tab-content <?php echo !isset($_GET['action']) ? 'active' : ''; ?>">
                <div class="projects-table-container">
                    <?php if (count($projects) > 0): ?>
                        <form method="POST" action="" id="sortForm">
                            <input type="hidden" name="update_sort" value="1">
                            <table class="projects-table" id="sortableTable">
                                <thead>
                                    <tr>
                                        <th width="50">#</th>
                                        <th>Gambar</th>
                                        <th>Project</th>
                                        <th>Deskripsi</th>
                                        <th width="100">Urutan</th>
                                        <th width="100">Status</th>
                                        <th width="150">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="sortableTbody">
                                    <?php foreach ($projects as $project): ?>
                                    <tr data-id="<?php echo $project['id']; ?>">
                                        <td>
                                            <i class="fas fa-grip-vertical sortable-handle"></i>
                                        </td>
                                        <td class="project-image-cell">
                                            <?php if (!empty($project['project_image'])): 
                                                $image_path = '../assets/images/uploads/' . $project['project_image'];
                                                if (file_exists($image_path)):
                                            ?>
                                                <img src="<?php echo $image_path; ?>" 
                                                     alt="<?php echo htmlspecialchars($project['project_name']); ?>" 
                                                     class="project-image-preview">
                                            <?php else: ?>
                                                <div class="no-image">
                                                    <i class="fas fa-image"></i>
                                                </div>
                                            <?php endif; else: ?>
                                                <div class="no-image">
                                                    <i class="fas fa-image"></i>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="project-name"><?php echo htmlspecialchars($project['project_name']); ?></div>
                                            <div class="project-category"><?php echo htmlspecialchars($project['project_category'] ?? 'Uncategorized'); ?></div>
                                            <?php if (!empty($project['client_name'])): ?>
                                            <div style="font-size: 0.85rem; color: #6b7280; margin-top: 0.3rem;">
                                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($project['client_name']); ?>
                                            </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="project-description" title="<?php echo htmlspecialchars($project['project_description']); ?>">
                                                <?php echo htmlspecialchars(substr($project['project_description'], 0, 80)) . '...'; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="number" name="sort_order[<?php echo $project['id']; ?>]" 
                                                   value="<?php echo $project['sort_order']; ?>" 
                                                   class="sort-order-input">
                                        </td>
                                        <td>
                                            <?php if ($project['is_active']): ?>
                                                <span class="status-badge status-active">Aktif</span>
                                            <?php else: ?>
                                                <span class="status-badge status-inactive">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="project-actions">
                                                <a href="?edit=<?php echo $project['id']; ?>" class="action-btn btn-edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="?toggle=<?php echo $project['id']; ?>" 
                                                   class="action-btn btn-toggle"
                                                   title="<?php echo $project['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>">
                                                    <i class="fas fa-<?php echo $project['is_active'] ? 'eye-slash' : 'eye'; ?>"></i>
                                                </a>
                                                <a href="?delete=<?php echo $project['id']; ?>" 
                                                   class="action-btn btn-delete"
                                                   onclick="return confirm('Apakah Anda yakin ingin menghapus project ini?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <div style="margin-top: 1.5rem; text-align: right;">
                                <button type="submit" class="update-sort-btn">
                                    <i class="fas fa-save"></i> Simpan Urutan
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-project-diagram"></i>
                            <h3>Belum ada project</h3>
                            <p>Tambahkan project pertama Anda dengan mengklik tombol "Tambah Project Baru"</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Add/Edit Project Form Tab -->
            <div id="formTab" class="tab-content <?php echo isset($_GET['action']) ? 'active' : ''; ?>">
                <div class="form-container">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="id" value="<?php echo $editProject['id'] ?? 0; ?>">
                        <input type="hidden" name="existing_image" id="existingImage" 
                               value="<?php echo htmlspecialchars($editProject['project_image'] ?? ''); ?>">
                        
                        <div class="form-group">
                            <label class="form-label" for="project_name">Nama Project *</label>
                            <input type="text" id="project_name" name="project_name" class="form-input" 
                                   value="<?php echo htmlspecialchars($editProject['project_name'] ?? ''); ?>" 
                                   required placeholder="Masukkan nama project">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="project_description">Deskripsi Project *</label>
                            <textarea id="project_description" name="project_description" class="form-textarea" 
                                      required placeholder="Deskripsi lengkap tentang project"><?php echo htmlspecialchars($editProject['project_description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="project_category">Kategori</label>
                                <input type="text" id="project_category" name="project_category" class="form-input" 
                                       value="<?php echo htmlspecialchars($editProject['project_category'] ?? ''); ?>" 
                                       placeholder="Contoh: Interior, Eksterior, Furniture">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="project_year">Tahun Project</label>
                                <input type="number" id="project_year" name="project_year" class="form-input" 
                                       value="<?php echo htmlspecialchars($editProject['project_year'] ?? date('Y')); ?>" 
                                       min="2000" max="<?php echo date('Y') + 5; ?>"
                                       placeholder="<?php echo date('Y'); ?>">
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="client_name">Nama Client</label>
                                <input type="text" id="client_name" name="client_name" class="form-input" 
                                       value="<?php echo htmlspecialchars($editProject['client_name'] ?? ''); ?>" 
                                       placeholder="Nama client pemesan">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="sort_order">Urutan Tampil</label>
                                <input type="number" id="sort_order" name="sort_order" class="form-input" 
                                       value="<?php echo htmlspecialchars($editProject['sort_order'] ?? 0); ?>" 
                                       min="0" placeholder="0 (paling atas)">
                                <small style="color: #6b7280; font-size: 0.85rem;">Angka lebih kecil akan ditampilkan lebih dulu</small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Gambar Project</label>
                            <div class="file-upload-container">
                                <!-- Current Image Preview -->
                                <?php if (!empty($editProject['project_image'])): 
                                    $current_image_path = '../assets/images/uploads/' . $editProject['project_image'];
                                    if (file_exists($current_image_path)):
                                ?>
                                <div class="current-image-container">
                                    <img src="<?php echo $current_image_path; ?>" 
                                         alt="Current Image" 
                                         class="current-image-preview" 
                                         id="currentImagePreview">
                                    <button type="button" class="remove-image-btn" onclick="removeImage()">
                                        <i class="fas fa-trash"></i> Hapus Gambar
                                    </button>
                                </div>
                                <?php endif; endif; ?>
                                
                                <!-- File Upload Area -->
                                <div class="preview-container">
                                    <input type="file" id="project_image" name="project_image" 
                                           accept="image/*" class="file-upload-input"
                                           onchange="previewImage(event)">
                                    <label for="project_image" class="file-upload-label" id="uploadLabel">
                                        <?php if (empty($editProject['project_image'])): ?>
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            <span>Upload Gambar Project</span>
                                            <div class="image-upload-info">
                                                Format: JPG, PNG, GIF, WebP<br>
                                                Maks: 2MB
                                            </div>
                                        <?php else: ?>
                                            <div class="preview-wrapper">
                                                <img src="<?php echo $current_image_path; ?>" 
                                                     alt="Preview" 
                                                     class="image-preview-responsive" 
                                                     id="imagePreview">
                                            </div>
                                        <?php endif; ?>
                                    </label>
                                    
                                    <?php if (empty($editProject['project_image'])): ?>
                                    <div id="previewWrapper" style="display: none;">
                                        <div class="preview-wrapper">
                                            <img src="" alt="Preview" class="image-preview-responsive" id="dynamicPreview">
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="is_active" name="is_active" 
                                       value="1" <?php echo ($editProject['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                <label for="is_active">Aktif (tampilkan di website)</label>
                            </div>
                        </div>
                        
                        <div class="form-buttons">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-save"></i> 
                                <?php echo $editProject ? 'Update Project' : 'Simpan Project'; ?>
                            </button>
                            <a href="projects.php" class="btn-cancel">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
    <script>
        // Tab switching
        function switchTab(tabName) {
            if (tabName === 'form' && !<?php echo isset($_GET['action']) ? 'true' : 'false'; ?>) {
                window.history.pushState({}, '', '?action=add');
            } else if (tabName === 'list') {
                window.history.pushState({}, '', '?');
            }
            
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
        
        // Image upload preview
        function previewImage(event) {
            const input = event.target;
            const uploadLabel = document.getElementById('uploadLabel');
            const previewWrapper = document.getElementById('previewWrapper');
            const dynamicPreview = document.getElementById('dynamicPreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    // Remove current image preview if exists
                    const currentImage = document.getElementById('currentImagePreview');
                    if (currentImage) {
                        currentImage.parentElement.remove();
                    }
                    
                    // Update dynamic preview
                    dynamicPreview.src = e.target.result;
                    
                    // Update upload label with preview
                    uploadLabel.innerHTML = `
                        <div class="preview-wrapper">
                            <img src="${e.target.result}" 
                                 alt="Preview" 
                                 class="image-preview-responsive">
                        </div>
                    `;
                    
                    // Show preview wrapper
                    if (previewWrapper) {
                        previewWrapper.style.display = 'none';
                    }
                };
                
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Remove image function
        function removeImage() {
            // Clear file input
            const fileInput = document.getElementById('project_image');
            fileInput.value = '';
            
            // Clear existing image input
            document.getElementById('existingImage').value = '';
            
            // Remove current image preview
            const currentImageContainer = document.querySelector('.current-image-container');
            if (currentImageContainer) {
                currentImageContainer.remove();
            }
            
            // Reset upload label
            const uploadLabel = document.getElementById('uploadLabel');
            const previewWrapper = document.getElementById('previewWrapper');
            
            uploadLabel.innerHTML = `
                <i class="fas fa-cloud-upload-alt"></i>
                <span>Upload Gambar Project</span>
                <div class="image-upload-info">
                    Format: JPG, PNG, GIF, WebP<br>
                    Maks: 2MB
                </div>
            `;
            
            // Show preview wrapper if exists
            if (previewWrapper) {
                previewWrapper.style.display = 'block';
                document.getElementById('dynamicPreview').src = '';
            }
        }
        
        // Initialize sortable table
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (isset($_GET['action']) || isset($_GET['edit'])): ?>
                switchTab('form');
            <?php endif; ?>
            
            // Initialize file upload label
            const uploadLabel = document.getElementById('uploadLabel');
            const fileInput = document.getElementById('project_image');
            
            if (uploadLabel) {
                uploadLabel.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    this.classList.add('drag-drop-area');
                });
                
                uploadLabel.addEventListener('dragleave', function(e) {
                    e.preventDefault();
                    this.classList.remove('drag-drop-area');
                });
                
                uploadLabel.addEventListener('drop', function(e) {
                    e.preventDefault();
                    this.classList.remove('drag-drop-area');
                    
                    if (e.dataTransfer.files.length) {
                        fileInput.files = e.dataTransfer.files;
                        
                        // Trigger change event
                        const event = new Event('change');
                        fileInput.dispatchEvent(event);
                    }
                });
            }
            
            // Make table sortable
            const tbody = document.getElementById('sortableTbody');
            if (tbody) {
                new Sortable(tbody, {
                    handle: '.sortable-handle',
                    animation: 150,
                    onEnd: function(evt) {
                        // Update sort order numbers
                        const rows = tbody.querySelectorAll('tr');
                        rows.forEach((row, index) => {
                            const input = row.querySelector('.sort-order-input');
                            if (input) {
                                input.value = index + 1;
                            }
                        });
                    }
                });
            }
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
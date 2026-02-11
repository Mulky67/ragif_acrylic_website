<?php
// admin/products.php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkAdminLogin();

$message = '';
$message_type = '';

// Handle delete product
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get product image first
    $imageQuery = $conn->query("SELECT image FROM products WHERE id = $id");
    if ($imageQuery->num_rows > 0) {
        $product = $imageQuery->fetch_assoc();
        
        // Delete image file if exists
        if (!empty($product['image'])) {
            $image_path = '../' . UPLOAD_DIR . $product['image'];
            if (file_exists($image_path)) {
                unlink($image_path);
            }
        }
    }
    
    // Delete from database
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $message = 'Produk berhasil dihapus!';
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
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $price = $_POST['price'] ?? 0;
    $category = $_POST['category'] ?? '';
    $featured = isset($_POST['featured']) ? 1 : 0;
    
    // Handle file upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $file_name = time() . '_' . basename($file['name']);
        $file_tmp = $file['tmp_name'];
        $file_size = $file['size'];
        $file_type = mime_content_type($file_tmp);
        
        // Validate file
        if ($file_size <= MAX_FILE_SIZE && in_array($file_type, ALLOWED_TYPES)) {
            $upload_path = '../' . UPLOAD_DIR . $file_name;
            if (move_uploaded_file($file_tmp, $upload_path)) {
                $image = $file_name;
                
                // Delete old image if exists and we're updating
                if ($id > 0 && !empty($_POST['old_image'])) {
                    $old_image_path = '../' . UPLOAD_DIR . $_POST['old_image'];
                    if (file_exists($old_image_path)) {
                        unlink($old_image_path);
                    }
                }
            }
        }
    } else {
        $image = $_POST['old_image'] ?? '';
    }
    
    if ($id > 0) {
        // Update existing product
        $stmt = $conn->prepare("UPDATE products SET name = ?, description = ?, price = ?, image = ?, category = ?, featured = ? WHERE id = ?");
        $stmt->bind_param("ssdssii", $name, $description, $price, $image, $category, $featured, $id);
    } else {
        // Insert new product
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, image, category, featured) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdssi", $name, $description, $price, $image, $category, $featured);
    }
    
    if ($stmt->execute()) {
        $message = ($id > 0) ? 'Produk berhasil diperbarui!' : 'Produk berhasil ditambahkan!';
        $message_type = 'success';
    } else {
        $message = 'Terjadi kesalahan: ' . $stmt->error;
        $message_type = 'error';
    }
    
    $stmt->close();
}

// Fetch all products
$productsQuery = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
$products = [];
while ($row = $productsQuery->fetch_assoc()) {
    $products[] = $row;
}

// Fetch product for editing if ID is provided
$editProduct = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $editId = intval($_GET['edit']);
    $editQuery = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $editQuery->bind_param("i", $editId);
    $editQuery->execute();
    $editResult = $editQuery->get_result();
    
    if ($editResult->num_rows > 0) {
        $editProduct = $editResult->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Acrylic Studio</title>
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
        
        .products-table-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }
        
        .products-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .products-table th {
            text-align: left;
            padding: 1rem;
            background: #f9fafb;
            border-bottom: 2px solid #e5e7eb;
            color: var(--text-color);
            font-weight: 600;
        }
        
        .products-table td {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }
        
        .product-image-small {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid #e5e7eb;
        }
        
        .product-actions {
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
        
        .btn-featured {
            background: rgba(139, 92, 246, 0.1);
            color: #8b5cf6;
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
        
        .btn-featured:hover {
            background: #8b5cf6;
            color: white;
        }
        
        .featured-badge {
            background: linear-gradient(135deg, #8b5cf6, #a78bfa);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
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
            width: 150px;
            height: 150px;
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
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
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
            
            .products-table {
                font-size: 0.9rem;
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
                <a href="portfolio.php" class="menu-item">
                    <i class="fas fa-user-tie"></i> <span>Portfolio</span>
                </a>
                <a href="projects.php" class="menu-item">
                    <i class="fas fa-user-tie"></i> <span>Project</span>
                </a>
                <a href="products.php" class="menu-item active">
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
                <div>
                    <h1>Kelola Produk</h1>
                    <p>Tambahkan, edit, atau hapus produk acrylic</p>
                </div>
                <div>
                    <a href="?action=add" class="btn-primary">
                        <i class="fas fa-plus"></i> Tambah Produk Baru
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
                    <i class="fas fa-list"></i> Daftar Produk
                </button>
                <button class="tab-btn <?php echo isset($_GET['action']) ? 'active' : ''; ?>" 
                        onclick="switchTab('form')">
                    <i class="fas fa-<?php echo $editProduct ? 'edit' : 'plus'; ?>"></i> 
                    <?php echo $editProduct ? 'Edit Produk' : 'Tambah Produk'; ?>
                </button>
            </div>
            
            <!-- Products List Tab -->
            <div id="listTab" class="tab-content <?php echo !isset($_GET['action']) ? 'active' : ''; ?>">
                <div class="products-table-container">
                    <?php if (count($products) > 0): ?>
                        <table class="products-table">
                            <thead>
                                <tr>
                                    <th>Gambar</th>
                                    <th>Nama Produk</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Featured</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($product['image'])): ?>
                                            <img src="../assets/images/uploads/<?php echo htmlspecialchars($product['image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                                 class="product-image-small">
                                        <?php else: ?>
                                            <div class="image-placeholder">
                                                <i class="fas fa-box-open"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($product['name']); ?></strong>
                                        <p style="font-size: 0.9rem; color: #6b7280; margin-top: 0.3rem;">
                                            <?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 60)) . '...'; ?>
                                        </p>
                                    </td>
                                    <td><?php echo htmlspecialchars($product['category']); ?></td>
                                    <td>Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></td>
                                    <td>
                                        <?php if ($product['featured']): ?>
                                            <span class="featured-badge">Featured</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="product-actions">
                                            <a href="?edit=<?php echo $product['id']; ?>" class="action-btn btn-edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="?delete=<?php echo $product['id']; ?>" 
                                               class="action-btn btn-delete"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')">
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
                            <i class="fas fa-box-open"></i>
                            <h3>Belum ada produk</h3>
                            <p>Tambahkan produk pertama Anda dengan mengklik tombol "Tambah Produk Baru"</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Add/Edit Product Form Tab -->
            <div id="formTab" class="tab-content <?php echo isset($_GET['action']) ? 'active' : ''; ?>">
                <div class="form-container">
                    <form method="POST" action="" enctype="multipart/form-data">
                        <input type="hidden" name="id" value="<?php echo $editProduct['id'] ?? 0; ?>">
                        <input type="hidden" name="old_image" value="<?php echo $editProduct['image'] ?? ''; ?>">
                        
                        <div class="form-group">
                            <label class="form-label" for="name">Nama Produk *</label>
                            <input type="text" id="name" name="name" class="form-input" 
                                   value="<?php echo htmlspecialchars($editProduct['name'] ?? ''); ?>" 
                                   required placeholder="Masukkan nama produk">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="description">Deskripsi Produk *</label>
                            <textarea id="description" name="description" class="form-textarea" 
                                      required placeholder="Deskripsikan produk Anda"><?php echo htmlspecialchars($editProduct['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="price">Harga (Rp) *</label>
                                <input type="number" id="price" name="price" class="form-input" 
                                       value="<?php echo htmlspecialchars($editProduct['price'] ?? ''); ?>" 
                                       required placeholder="Contoh: 150000" min="0" step="1000">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="category">Kategori *</label>
                                <input type="text" id="category" name="category" class="form-input" 
                                       value="<?php echo htmlspecialchars($editProduct['category'] ?? ''); ?>" 
                                       required placeholder="Contoh: Lampu, Aksesoris, Dekorasi">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Gambar Produk</label>
                            
                            <div class="image-preview" id="imagePreview">
                                <?php if (!empty($editProduct['image'])): ?>
                                    <img src="../assets/images/uploads/<?php echo htmlspecialchars($editProduct['image']); ?>" 
                                         alt="Gambar Produk" id="previewImage">
                                <?php else: ?>
                                    <div class="image-placeholder" id="imagePlaceholder">
                                        <i class="fas fa-image"></i>
                                        <p>Belum ada gambar</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <input type="file" id="image" name="image" 
                                   accept="image/*" class="form-input" 
                                   onchange="previewImage(event)">
                            <small class="form-text">Format: JPG, PNG, GIF. Maksimal 5MB.</small>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox-group">
                                <input type="checkbox" id="featured" name="featured" 
                                       value="1" <?php echo ($editProduct['featured'] ?? 0) ? 'checked' : ''; ?>>
                                <label for="featured">Tandai sebagai produk featured (akan ditampilkan di halaman utama)</label>
                            </div>
                        </div>
                        
                        <div class="form-buttons">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-save"></i> 
                                <?php echo $editProduct ? 'Update Produk' : 'Simpan Produk'; ?>
                            </button>
                            <a href="products.php" class="btn-cancel">Batal</a>
                        </div>
                    </form>
                </div>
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
        
        // Auto switch to form tab if editing or adding
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (isset($_GET['action']) || isset($_GET['edit'])): ?>
                switchTab('form');
            <?php endif; ?>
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
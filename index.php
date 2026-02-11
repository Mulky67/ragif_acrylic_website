<?php
// index.php
require_once 'includes/config.php';

// Fetch portfolio data
$portfolioQuery = $conn->query("SELECT * FROM portfolio LIMIT 1");
$portfolio = $portfolioQuery->fetch_assoc();

// Fetch projects (aktif dan diurutkan)
$projectsQuery = $conn->query("SELECT * FROM projects WHERE is_active = 1 ORDER BY sort_order ASC, created_at DESC LIMIT 8");
$projects = [];
while ($row = $projectsQuery->fetch_assoc()) {
    $projects[] = $row;
}

// Fetch products
$productsQuery = $conn->query("SELECT * FROM products WHERE featured = 1 ORDER BY created_at DESC LIMIT 6");
$products = [];
while ($row = $productsQuery->fetch_assoc()) {
    $products[] = $row;
}

// Fetch testimonials
$testimonialsQuery = $conn->query("SELECT * FROM testimonials WHERE is_active = 1 ORDER BY created_at DESC LIMIT 6");
$testimonials = [];
while ($row = $testimonialsQuery->fetch_assoc()) {
    $testimonials[] = $row;
}

// Fetch footer settings
$footerQuery = $conn->query("SELECT * FROM footer_settings LIMIT 1");
$footerSettings = $footerQuery->fetch_assoc();

// Get WhatsApp number from footer
$whatsapp_number = $footerSettings['phone'] ?? '';
// Clean phone number for WhatsApp link
$whatsapp_clean = preg_replace('/[^0-9]/', '', $whatsapp_number);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($portfolio['title'] ?? 'Acrylic Creations'); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* Additional styles for product modal */
        .product-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .product-modal.active {
            display: flex;
            opacity: 1;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            transform: translateY(20px);
            transition: transform 0.3s ease;
        }

        .product-modal.active .modal-content {
            transform: translateY(0);
        }

        .close-modal {
            position: absolute;
            top: 15px;
            right: 15px;
            background: none;
            border: none;
            font-size: 24px;
            color: #666;
            cursor: pointer;
            z-index: 10;
        }

        .close-modal:hover {
            color: #333;
        }

        .modal-product-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 20px 20px 0 0;
        }

        .modal-product-info {
            padding: 30px;
        }

        .modal-product-title {
            font-size: 28px;
            color: #333;
            margin-bottom: 10px;
        }

        .modal-product-price {
            font-size: 24px;
            color: #4f46e5;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .modal-product-description {
            color: #666;
            line-height: 1.8;
            margin-bottom: 25px;
        }

        .modal-product-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
            background: #f9fafb;
            padding: 20px;
            border-radius: 10px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 5px;
        }

        .detail-value {
            font-weight: 500;
            color: #333;
        }

        .modal-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .whatsapp-btn {
            flex: 1;
            background: #25D366;
            color: white;
            border: none;
            padding: 15px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s ease;
        }

        .whatsapp-btn:hover {
            background: #128C7E;
            transform: translateY(-2px);
        }

        .close-btn {
            padding: 15px 30px;
            background: #e5e7eb;
            color: #374151;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .close-btn:hover {
            background: #d1d5db;
        }

        .whatsapp-float {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: #25D366;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 4px 20px rgba(37, 211, 102, 0.3);
            z-index: 999;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .whatsapp-float:hover {
            background: #128C7E;
            transform: scale(1.1);
            box-shadow: 0 8px 30px rgba(37, 211, 102, 0.4);
        }

        .whatsapp-float span {
            position: absolute;
            top: -40px;
            right: 0;
            background: #25D366;
            color: white;
            padding: 8px 15px;
            border-radius: 10px;
            font-size: 14px;
            white-space: nowrap;
            opacity: 0;
            transform: translateY(10px);
            transition: all 0.3s ease;
            pointer-events: none;
        }

        .whatsapp-float:hover span {
            opacity: 1;
            transform: translateY(0);
        }

        /* Projects Section Styles */
        .projects-section {
            padding: 80px 5%;
            background: white;
        }
        
        .projects-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }
        
        .project-card {
            background: #f8fafc;
            border-radius: 15px;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            cursor: pointer;
        }
        
        .project-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }
        
        .project-image {
            width: 100%;
            height: 200px;
            overflow: hidden;
            position: relative;
        }
        
        .project-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        
        .project-card:hover .project-image img {
            transform: scale(1.05);
        }
        
        .project-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to bottom, rgba(0,0,0,0.1), rgba(0,0,0,0.3));
            opacity: 0;
            transition: opacity 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .project-card:hover .project-overlay {
            opacity: 1;
        }
        
        .view-project {
            background: rgba(255, 255, 255, 0.9);
            color: var(--primary-color);
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.9rem;
            transform: translateY(20px);
            transition: transform 0.3s ease;
        }
        
        .project-card:hover .view-project {
            transform: translateY(0);
        }
        
        .project-info {
            padding: 20px;
        }
        
        .project-title {
            font-size: 1.2rem;
            color: var(--text-color);
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .project-description {
            color: var(--text-light);
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 15px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .project-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }
        
        .project-category {
            background: var(--primary-color);
            color: white;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .project-year {
            color: var(--text-light);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .no-projects {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 20px;
            background: #f8fafc;
            border-radius: 15px;
            border: 2px dashed #e5e7eb;
        }
        
        .no-projects i {
            font-size: 60px;
            color: #d1d5db;
            margin-bottom: 20px;
        }
        
        .no-projects p {
            color: var(--text-light);
            font-size: 1rem;
        }
        
        /* Project Modal */
        .project-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 1001;
            justify-content: center;
            align-items: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .project-modal.active {
            display: flex;
            opacity: 1;
        }

        .project-modal-content {
            background: white;
            border-radius: 20px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            transform: translateY(20px);
            transition: transform 0.3s ease;
        }

        .project-modal.active .project-modal-content {
            transform: translateY(0);
        }

        .close-project-modal {
            position: absolute;
            top: 15px;
            right: 15px;
            background: none;
            border: none;
            font-size: 24px;
            color: #666;
            cursor: pointer;
            z-index: 10;
        }

        .close-project-modal:hover {
            color: #333;
        }

        .modal-project-image {
            width: 100%;
            height: 300px;
            object-fit: cover;
            border-radius: 20px 20px 0 0;
        }

        .modal-project-info {
            padding: 30px;
        }

        .modal-project-title {
            font-size: 28px;
            color: #333;
            margin-bottom: 10px;
        }

        .modal-project-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 0.95rem;
        }

        .meta-item i {
            color: var(--primary-color);
        }

        .modal-project-description {
            color: #666;
            line-height: 1.8;
            font-size: 1rem;
        }

        @media (max-width: 768px) {
            .modal-content,
            .project-modal-content {
                width: 95%;
                max-height: 80vh;
            }
            
            .modal-actions {
                flex-direction: column;
            }
            
            .whatsapp-float {
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
                font-size: 20px;
            }
            
            .projects-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
            
            .project-image {
                height: 180px;
            }
            
            .project-info {
                padding: 15px;
            }
            
            .project-title {
                font-size: 1.1rem;
            }
            
            .project-description {
                font-size: 0.9rem;
            }
            
            .modal-project-image {
                height: 200px;
            }
            
            .modal-project-info {
                padding: 20px;
            }
            
            .modal-project-title {
                font-size: 24px;
            }
        }
        
        @media (max-width: 480px) {
            .projects-grid {
                grid-template-columns: 1fr;
            }
            
            .project-image {
                height: 150px;
            }
        }
    </style>
</head>
<body>
    <!-- WhatsApp Float Button -->
    <?php if (!empty($whatsapp_clean)): ?>
    <a href="https://wa.me/<?php echo $whatsapp_clean; ?>?text=Halo%20Acrylic%20Studio,%20saya%20ingin%20bertanya%20tentang%20produk%20Anda" 
       target="_blank" 
       class="whatsapp-float"
       title="Chat via WhatsApp">
        <i class="fab fa-whatsapp"></i>
        <span>Chat via WhatsApp</span>
    </a>
    <?php endif; ?>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <span class="logo-text">Acrylic<span class="logo-highlight">Studio</span></span>
            </div>
            <div class="nav-menu">
                <a href="#home" class="nav-link">Home</a>
                <a href="#portfolio" class="nav-link">Portfolio</a>
                <a href="#projects" class="nav-link">Projects</a>
                <a href="#products" class="nav-link">Products</a>
                <a href="#testimonials" class="nav-link">Testimonials</a>
                <a href="#contact" class="nav-link">Contact</a>
                <?php if (!empty($whatsapp_clean)): ?>
                <?php endif; ?>
                <a href="admin/index.php" class="nav-link admin-btn"><i class="fas fa-lock"></i> Admin</a>
            </div>
            <div class="nav-toggle">
                <i class="fas fa-bars"></i>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="hero-content">
            <h1 class="hero-title animate-fade-in">Kreasi Acrylic <span class="highlight">Terbaik</span></h1>
            <p class="hero-subtitle animate-fade-in-delay">Desain eksklusif dengan material berkualitas tinggi untuk kebutuhan bisnis dan personal Anda</p>
            <div class="hero-buttons">
                <a href="#projects" class="btn-primary animate-slide-up">Lihat Projects</a>
                <?php if (!empty($whatsapp_clean)): ?>
                <a href="https://wa.me/<?php echo $whatsapp_clean; ?>?text=Halo%20Acrylic%20Studio,%20saya%20ingin%20konsultasi%20produk%20acrylic" 
                   target="_blank" 
                   class="btn-secondary animate-slide-up">
                    <i class="fab fa-whatsapp"></i> Konsultasi via WhatsApp
                </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-background">
            <div class="acrylic-blur acrylic-blur-1"></div>
            <div class="acrylic-blur acrylic-blur-2"></div>
            <div class="acrylic-blur acrylic-blur-3"></div>
        </div>
    </section>

    <!-- Portfolio Section -->
    <section id="portfolio" class="portfolio-section">
        <div class="section-header">
            <h2 class="section-title">Tentang Kami</h2>
            <p class="section-subtitle">Mengenal lebih dekat dengan pendiri dan visi perusahaan</p>
        </div>
        
        <div class="portfolio-container">
            <div class="portfolio-content animate-slide-left">
                <h3><?php echo htmlspecialchars($portfolio['title'] ?? 'Acrylic Creations'); ?></h3>
                <p><?php echo htmlspecialchars($portfolio['description'] ?? 'Deskripsi perusahaan akan ditampilkan di sini.'); ?></p>
                
                <?php if (!empty($portfolio['founder_quote'])): ?>
                <div class="founder-quote">
                    <i class="fas fa-quote-left quote-icon"></i>
                    <p class="quote-text">"<?php echo htmlspecialchars($portfolio['founder_quote']); ?>"</p>
                    <div class="quote-author">
                        <strong><?php echo htmlspecialchars($portfolio['founder_name'] ?? 'Nama Founder'); ?></strong>
                        <span><?php echo htmlspecialchars($portfolio['founder_position'] ?? 'Posisi'); ?></span>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <div class="portfolio-image animate-slide-right">
                <?php if (!empty($portfolio['founder_image'])): ?>
                    <img src="assets/images/uploads/<?php echo htmlspecialchars($portfolio['founder_image']); ?>" alt="<?php echo htmlspecialchars($portfolio['founder_name'] ?? 'Founder'); ?>" class="founder-img">
                <?php else: ?>
                    <div class="founder-placeholder">
                        <i class="fas fa-user-tie"></i>
                        <p>Foto Founder</p>
                    </div>
                <?php endif; ?>
                <div class="image-frame"></div>
            </div>
        </div>
    </section>

    <!-- Projects Section -->
    <section id="projects" class="projects-section">
        <div class="section-header">
            <h2 class="section-title">Project Kami</h2>
            <p class="section-subtitle">Koleksi project acrylic yang telah kami selesaikan dengan hasil terbaik</p>
        </div>
        
        <div class="projects-grid">
            <?php if (count($projects) > 0): ?>
                <?php foreach ($projects as $project): ?>
                <div class="project-card animate-scale-up" onclick="openProjectModal(<?php echo htmlspecialchars(json_encode($project)); ?>)">
                    <div class="project-image">
                        <?php if (!empty($project['project_image'])): ?>
                            <img src="assets/images/uploads/<?php echo htmlspecialchars($project['project_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($project['project_name']); ?>"
                                 onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAwIiBoZWlnaHQ9IjYwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iODAwIiBoZWlnaHQ9IjYwMCIgZmlsbD0iI2YzZjRmNiIvPjx0ZXh0IHg9IjQwMCIgeT0iMzAwIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMjQiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZpbGw9IiM2YjcyODAiPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg=='">
                        <?php else: ?>
                            <div style="width: 100%; height: 100%; background: #f3f4f6; display: flex; align-items: center; justify-content: center;">
                                <i class="fas fa-project-diagram" style="font-size: 50px; color: #d1d5db;"></i>
                            </div>
                        <?php endif; ?>
                        <div class="project-overlay">
                            <span class="view-project">Lihat Detail</span>
                        </div>
                    </div>
                    <div class="project-info">
                        <h3 class="project-title"><?php echo htmlspecialchars($project['project_name']); ?></h3>
                        <p class="project-description"><?php echo htmlspecialchars(substr($project['project_description'] ?? '', 0, 120)) . '...'; ?></p>
                        <div class="project-meta">
                            <?php if (!empty($project['project_category'])): ?>
                            <span class="project-category"><?php echo htmlspecialchars($project['project_category']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($project['project_year'])): ?>
                            <span class="project-year"><?php echo htmlspecialchars($project['project_year']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-projects">
                    <i class="fas fa-project-diagram"></i>
                    <p>Belum ada project yang ditampilkan</p>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if (count($projects) > 0): ?>
        <div class="section-footer" style="text-align: center; margin-top: 40px;">
            <a href="#contact" class="btn-primary">Ingin Project Seperti Ini?</a>
        </div>
        <?php endif; ?>
    </section>

    <!-- Products Section -->
    <section id="products" class="products-section">
        <div class="section-header">
            <h2 class="section-title">Produk Kami</h2>
            <p class="section-subtitle">Koleksi produk acrylic berkualitas dengan desain terbaru</p>
        </div>
        
        <div class="products-grid">
            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $product): ?>
                <div class="product-card animate-scale-up" onclick="openProductModal(<?php echo htmlspecialchars(json_encode($product)); ?>)">
                    <div class="product-image">
                        <?php if (!empty($product['image'])): ?>
                            <img src="assets/images/uploads/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php else: ?>
                            <div class="product-placeholder">
                                <i class="fas fa-box-open"></i>
                            </div>
                        <?php endif; ?>
                        <div class="product-overlay">
                            <span class="view-detail">Lihat Detail</span>
                        </div>
                        <?php if ($product['featured']): ?>
                        <div class="featured-badge">
                            <i class="fas fa-star"></i> Featured
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                        <p class="product-desc"><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 80)) . '...'; ?></p>
                        <div class="product-footer">
                            <span class="product-price">Rp <?php echo number_format($product['price'] ?? 0, 0, ',', '.'); ?></span>
                            <span class="product-category"><?php echo htmlspecialchars($product['category'] ?? 'Uncategorized'); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-products">
                    <i class="fas fa-box-open"></i>
                    <p>Belum ada produk yang ditampilkan</p>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if (count($products) > 0): ?>
        <div class="section-footer">
            <a href="#contact" class="btn-primary">Hubungi untuk Custom Order</a>
        </div>
        <?php endif; ?>
    </section>

    <!-- Testimonials Section -->
    <section id="testimonials" class="testimonials-section">
        <div class="section-header">
            <h2 class="section-title">Testimoni Klien</h2>
            <p class="section-subtitle">Apa yang pelanggan kami katakan tentang produk dan layanan kami</p>
        </div>
        
        <div class="testimonials-container">
            <?php if (count($testimonials) > 0): ?>
                <?php foreach ($testimonials as $testimonial): ?>
                <div class="testimonial-card animate-slide-up">
                    <!-- Header dengan rating dan avatar -->
                    <div class="testimonial-header">
                        <div class="testimonial-avatar-section">
                            <?php if (!empty($testimonial['client_photo'])): 
                                $photo_path = 'assets/images/uploads/' . $testimonial['client_photo'];
                                if (file_exists($photo_path)):
                                    list($width, $height) = getimagesize($photo_path);
                                    $isLandscape = $width > $height;
                            ?>
                            <div class="author-avatar <?php echo $isLandscape ? 'landscape' : 'portrait'; ?>">
                                <img src="<?php echo $photo_path; ?>" 
                                     alt="<?php echo htmlspecialchars($testimonial['client_name']); ?>"
                                     onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMTAwIiBoZWlnaHQ9IjEwMCIgZmlsbD0iI2YzZjRmNiIvPjx0ZXh0IHg9IjUwIiB5PSI1MCIgZm9udC1mYW1pbHk9IkFyaWFsIiBmb250LXNpemU9IjEyIiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBhbGlnbm1lbnQtYmFzZWxpbmU9Im1pZGRsZSIgZmlsbD0iI2NiY2JjYiI+Tm8gSW1hZ2U8L3RleHQ+PC9zdmc+'"
                                     style="object-fit: <?php echo $isLandscape ? 'cover' : 'contain'; ?>; <?php echo $isLandscape ? 'width: 100%; height: 100%;' : 'max-width: 100%; max-height: 100%;'; ?>">
                            </div>
                            <?php else: ?>
                            <div class="author-avatar default">
                                <i class="fas fa-user"></i>
                            </div>
                            <?php endif; else: ?>
                            <div class="author-avatar default">
                                <i class="fas fa-user"></i>
                            </div>
                            <?php endif; ?>
                            
                            <div class="author-info-header">
                                <h5><?php echo htmlspecialchars($testimonial['client_name']); ?></h5>
                                <div class="stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= $testimonial['rating']): ?>
                                            <i class="fas fa-star"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="quote-icon-small">
                            <i class="fas fa-quote-right"></i>
                        </div>
                    </div>
                    
                    <!-- Testimonial text di bawah -->
                    <div class="testimonial-content">
                        <p class="testimonial-text"><?php echo htmlspecialchars($testimonial['testimonial']); ?></p>
                    </div>
                    
                    <!-- Info tambahan di bawah testimonial -->
                    <div class="testimonial-footer">
                        <?php if (!empty($testimonial['client_position'])): ?>
                        <span class="client-position"><?php echo htmlspecialchars($testimonial['client_position']); ?></span>
                        <?php endif; ?>
                        
                        <?php if (!empty($testimonial['company'])): ?>
                        <span class="company"><?php echo htmlspecialchars($testimonial['company']); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-testimonials">
                    <i class="fas fa-comments"></i>
                    <h3>Belum ada testimoni</h3>
                    <p>Tambahkan testimoni pertama Anda</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Contact CTA Section -->
    <section class="contact-cta">
        <div class="cta-container">
            <h2 class="cta-title">Siap Membuat Kreasi Acrylic Anda?</h2>
            <p class="cta-text">Hubungi kami sekarang untuk konsultasi gratis dan mendapatkan penawaran terbaik</p>
            <div class="cta-buttons">
                <a href="#contact" class="btn-primary">Hubungi Kami</a>
                <?php if (!empty($whatsapp_clean)): ?>
                <a href="https://wa.me/<?php echo $whatsapp_clean; ?>?text=Halo%20Acrylic%20Studio,%20saya%20ingin%20konsultasi%20dan%20mendapatkan%20penawaran" 
                   target="_blank" 
                   class="btn-secondary">
                    <i class="fab fa-whatsapp"></i> Chat via WhatsApp
                </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact" class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3 class="footer-logo">Acrylic<span>Studio</span></h3>
                <p><?php echo htmlspecialchars($footerSettings['company_name'] ?? 'Acrylic Creations'); ?></p>
                <div class="social-links">
                    <?php if (!empty($footerSettings['whatsapp'])): ?>
                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $footerSettings['whatsapp']); ?>" 
                           target="_blank" 
                           class="social-link whatsapp-social" 
                           title="WhatsApp">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($footerSettings['facebook'])): ?>
                        <a href="https://facebook.com/<?php echo htmlspecialchars($footerSettings['facebook']); ?>" 
                           target="_blank" 
                           class="social-link" 
                           title="Facebook">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($footerSettings['instagram'])): ?>
                        <a href="https://instagram.com/<?php echo htmlspecialchars($footerSettings['instagram']); ?>" 
                           target="_blank" 
                           class="social-link" 
                           title="Instagram">
                            <i class="fab fa-instagram"></i>
                        </a>
                    <?php endif; ?>
                    <?php if (!empty($footerSettings['twitter'])): ?>
                        <a href="https://twitter.com/<?php echo htmlspecialchars($footerSettings['twitter']); ?>" 
                           target="_blank" 
                           class="social-link" 
                           title="Twitter">
                            <i class="fab fa-twitter"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="footer-section">
                <h4>Kontak Kami</h4>
                <ul class="contact-info">
                    <?php if (!empty($footerSettings['address'])): ?>
                        <li><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($footerSettings['address']); ?></li>
                    <?php endif; ?>
                    <?php if (!empty($footerSettings['phone'])): ?>
                        <li>
                            <i class="fas fa-phone"></i> 
                            <?php echo htmlspecialchars($footerSettings['phone']); ?>
                            <?php if (!empty($whatsapp_clean)): ?>
                            <a href="https://wa.me/<?php echo $whatsapp_clean; ?>" 
                               target="_blank" 
                               class="whatsapp-call">
                                <i class="fab fa-whatsapp"></i> WhatsApp
                            </a>
                            <?php endif; ?>
                        </li>
                    <?php endif; ?>
                    <?php if (!empty($footerSettings['email'])): ?>
                        <li><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($footerSettings['email']); ?></li>
                    <?php endif; ?>
                </ul>
            </div>
            
            <div class="footer-section">
                <h4>Jam Operasional</h4>
                <p><?php echo nl2br(htmlspecialchars($footerSettings['working_hours'] ?? 'Senin - Jumat: 9:00 - 17:00')); ?></p>
                <div class="footer-links">
                    <a href="admin/index.php" class="admin-login-link">
                        <i class="fas fa-lock"></i> Admin Login
                    </a>
                </div>
            </div>
            
            <div class="footer-section">
                <h4>Quick Order</h4>
                <?php if (!empty($whatsapp_clean)): ?>
                <a href="https://wa.me/<?php echo $whatsapp_clean; ?>?text=Halo%20Acrylic%20Studio,%20saya%20ingin%20order%20produk" 
                   target="_blank" 
                   class="btn-primary whatsapp-order">
                    <i class="fab fa-whatsapp"></i> Order via WhatsApp
                </a>
                <?php endif; ?>
                <p class="footer-note">Respon cepat dalam 1x24 jam</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Acrylic Studio. All rights reserved.</p>
            <p>Design with <i class="fas fa-heart" style="color: #ef4444;"></i> by Acrylic Team</p>
        </div>
    </footer>

    <!-- Product Modal -->
    <div class="product-modal" id="productModal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeProductModal()">
                <i class="fas fa-times"></i>
            </button>
            <div id="modalProductContent">
                <!-- Product content will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Project Modal -->
    <div class="project-modal" id="projectModal">
        <div class="project-modal-content">
            <button class="close-project-modal" onclick="closeProjectModal()">
                <i class="fas fa-times"></i>
            </button>
            <div id="modalProjectContent">
                <!-- Project content will be loaded here -->
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        // Product Modal Functions
        function openProductModal(product) {
            const modal = document.getElementById('productModal');
            const content = document.getElementById('modalProductContent');
            
            // Format price
            const price = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                minimumFractionDigits: 0
            }).format(product.price);
            
            // Create WhatsApp message
            const whatsappMessage = `Halo Acrylic Studio, saya tertarik dengan produk: ${product.name} - ${price}. Bisa beri info detail lebih lanjut?`;
            const whatsappUrl = `https://wa.me/<?php echo $whatsapp_clean; ?>?text=${encodeURIComponent(whatsappMessage)}`;
            
            // Create modal content
            content.innerHTML = `
                <img src="${product.image ? 'assets/images/uploads/' + product.image : ''}" 
                     alt="${product.name}" 
                     class="modal-product-image"
                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAwIiBoZWlnaHQ9IjYwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iODAwIiBoZWlnaHQ9IjYwMCIgZmlsbD0iI2YzZjRmNiIvPjx0ZXh0IHg9IjQwMCIgeT0iMzAwIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMjQiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZpbGw9IiM2YjcyODAiPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg=='">
                
                <div class="modal-product-info">
                    <h2 class="modal-product-title">${product.name}</h2>
                    <div class="modal-product-price">${price}</div>
                    
                    <p class="modal-product-description">${product.description || 'Deskripsi produk tidak tersedia.'}</p>
                    
                    <div class="modal-product-details">
                        <div class="detail-item">
                            <span class="detail-label">Kategori</span>
                            <span class="detail-value">${product.category || 'Uncategorized'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Status</span>
                            <span class="detail-value">${product.featured ? 'Featured Product' : 'Available'}</span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Kode Produk</span>
                            <span class="detail-value">#${product.id.toString().padStart(3, '0')}</span>
                        </div>
                    </div>
                    
                    <div class="modal-actions">
                        <a href="${whatsappUrl}" 
                           target="_blank" 
                           class="whatsapp-btn"
                           onclick="trackWhatsAppClick('${product.name}')">
                            <i class="fab fa-whatsapp"></i> Tanya via WhatsApp
                        </a>
                        <button class="close-btn" onclick="closeProductModal()">Tutup</button>
                    </div>
                    
                    <div style="margin-top: 20px; padding: 15px; background: #f0f9ff; border-radius: 10px; border-left: 4px solid #3b82f6;">
                        <p style="color: #1e40af; margin: 0; font-size: 14px;">
                            <i class="fas fa-info-circle"></i> 
                            <strong>Info:</strong> Klik tombol WhatsApp untuk konsultasi langsung dengan kami. 
                            Kami siap membantu Anda dari jam ${'<?php echo $footerSettings["working_hours"] ?? "9:00 - 17:00"; ?>'}.
                        </p>
                    </div>
                </div>
            `;
            
            // Show modal
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeProductModal() {
            const modal = document.getElementById('productModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        // Project Modal Functions
        function openProjectModal(project) {
            const modal = document.getElementById('projectModal');
            const content = document.getElementById('modalProjectContent');
            
            // Create modal content
            content.innerHTML = `
                <img src="${project.project_image ? 'assets/images/uploads/' + project.project_image : ''}" 
                     alt="${project.project_name}" 
                     class="modal-project-image"
                     onerror="this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iODAwIiBoZWlnaHQ9IjYwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iODAwIiBoZWlnaHQ9IjYwMCIgZmlsbD0iI2YzZjRmNiIvPjx0ZXh0IHg9IjQwMCIgeT0iMzAwIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMjQiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGZpbGw9IiM2YjcyODAiPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg=='">
                
                <div class="modal-project-info">
                    <h2 class="modal-project-title">${project.project_name}</h2>
                    
                    <div class="modal-project-meta">
                        ${project.project_category ? `
                        <div class="meta-item">
                            <i class="fas fa-tag"></i>
                            <span>${project.project_category}</span>
                        </div>
                        ` : ''}
                        
                        ${project.project_year ? `
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            <span>Tahun: ${project.project_year}</span>
                        </div>
                        ` : ''}
                        
                        ${project.client_name ? `
                        <div class="meta-item">
                            <i class="fas fa-user"></i>
                            <span>Client: ${project.client_name}</span>
                        </div>
                        ` : ''}
                    </div>
                    
                    <div class="modal-project-description">
                        ${project.project_description || 'Deskripsi project tidak tersedia.'}
                    </div>
                    
                    <div style="margin-top: 30px; padding: 20px; background: #f0f9ff; border-radius: 10px; border-left: 4px solid #3b82f6;">
                        <p style="color: #1e40af; margin: 0; font-size: 16px; font-weight: 500;">
                            <i class="fas fa-lightbulb"></i> 
                            Tertarik dengan project ini? Hubungi kami untuk membuat project acrylic custom sesuai kebutuhan Anda!
                        </p>
                        <div style="margin-top: 15px;">
                            <?php if (!empty($whatsapp_clean)): ?>
                            <a href="https://wa.me/<?php echo $whatsapp_clean; ?>?text=Halo%20Acrylic%20Studio,%20saya%20tertarik%20dengan%20project:%20${project.project_name}.%20Bisa%20buatkan%20project%20serupa?" 
                               target="_blank" 
                               style="background: #25D366; color: white; padding: 12px 25px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 10px; font-weight: 600;">
                                <i class="fab fa-whatsapp"></i> Konsultasi via WhatsApp
                            </a>
                            <?php endif; ?>
                            <button onclick="closeProjectModal()" style="margin-left: 15px; padding: 12px 25px; background: #e5e7eb; color: #374151; border: none; border-radius: 8px; cursor: pointer; font-weight: 600;">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            // Show modal
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeProjectModal() {
            const modal = document.getElementById('projectModal');
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
        
        // Close modals when clicking outside
        document.getElementById('productModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeProductModal();
            }
        });
        
        document.getElementById('projectModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeProjectModal();
            }
        });
        
        // Close modals with Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeProductModal();
                closeProjectModal();
            }
        });
        
        // Track WhatsApp clicks
        function trackWhatsAppClick(productName) {
            console.log('WhatsApp clicked for product:', productName);
            // You can add analytics tracking here
        }
        
        // Initialize clickable cards
        document.addEventListener('DOMContentLoaded', function() {
            // Make product cards clickable
            const productCards = document.querySelectorAll('.product-card');
            productCards.forEach(card => {
                card.style.cursor = 'pointer';
            });
            
            // Make project cards clickable
            const projectCards = document.querySelectorAll('.project-card');
            projectCards.forEach(card => {
                card.style.cursor = 'pointer';
            });
        });
    </script>
</body>
</html>
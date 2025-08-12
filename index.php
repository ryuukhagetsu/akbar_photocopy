<?php
// Include database functions
require_once 'includes/functions.php';

// Handle AJAX request for loading more products - SIMPLE VERSION
if (isset($_GET['action']) && $_GET['action'] === 'load_more_products') {
    header('Content-Type: application/json');
    
    $offset = intval($_GET['offset'] ?? 0);
    $limit = 5; // Fixed 5 products per load
    
    try {
        $db = getDB();
        
        // Get products with offset, excluding featured products already shown
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.status != 'inactive'
                ORDER BY p.created_at DESC 
                LIMIT :limit OFFSET :offset";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll();
        
        // Get total count
        $countStmt = $db->prepare("SELECT COUNT(*) as total FROM products WHERE status != 'inactive'");
        $countStmt->execute();
        $totalProducts = $countStmt->fetch()['total'];
        
        $hasMore = ($offset + $limit) < $totalProducts;
        
        // Generate HTML for products
        $html = '';
        foreach ($products as $product) {
            $html .= '<div class="col-md-4 mb-4">';
            $html .= '<div class="product-card">';
            $html .= getProductBadge($product);
            $html .= '<img src="/' . escape($product['image']) . '" alt="' . escape($product['name']) . '" class="product-image">';
            $html .= '<div class="product-info">';
            $html .= '<h5 class="fw-bold">' . escape($product['name']) . '</h5>';
            $html .= '<p class="text-muted">' . escape(truncateText($product['description'], 50)) . '</p>';
            $html .= '<div class="price-tag">';
            
            if ($product['is_promo'] && $product['promo_price']) {
                $html .= '<span class="price-old">' . formatPrice($product['price']) . '</span>';
                $html .= '<span class="price">' . formatPrice($product['promo_price']) . '</span>';
            } else {
                $html .= '<span class="price">' . formatPrice($product['price']) . '</span>';
            }
            
            $html .= '<span class="unit">/' . escape($product['unit']) . '</span>';
            $html .= '</div>';
            $html .= '<div class="d-flex justify-content-between align-items-center mt-2">';
            $html .= '<small class="text-muted">';
            $html .= '<span class="badge ' . getStatusClass($product['status']) . '">';
            $html .= getStatusText($product['status']);
            $html .= '</span>';
            $html .= '</small>';
            $html .= '<small class="text-muted">Stok: ' . $product['stock'] . '</small>';
            $html .= '</div>';
            $html .= '<button class="btn btn-primary btn-sm w-100 mt-2">Pesan Sekarang</button>';
            $html .= '</div>';
            $html .= '</div>';
            $html .= '</div>';
        }
        
        echo json_encode([
            'success' => true,
            'html' => $html,
            'hasMore' => $hasMore,
            'loadedCount' => count($products)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit();
}

// Get data from database for initial load - TIDAK BERUBAH
$featuredProducts = getFeaturedProducts(6);
$allServices = getAllServices();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akbar Photocopy - Solusi Lengkap Fotokopi & Alat Tulis Anda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>

<body>
    <!-- Header - TIDAK BERUBAH -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas me-2 text-primary"></i>Akbar Photocopy
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link" href="#services">Layanan</a></li>
                    <li class="nav-item"><a class="nav-link" href="#products">Produk</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">Tentang Kami</a></li>
                    <li class="nav-item"><a class="nav-link" href="#location">Lokasi</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Kontak</a></li>
                </ul>
                <div class="d-flex">
                    <button class="btn btn-outline-primary me-2">Hubungi Kami</button>
                    <button class="btn btn-primary">Pesan Online</button>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section - TIDAK BERUBAH -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <h1 class="display-4 fw-bold mb-4">
                            Solusi Lengkap <span class="text-primary">Alat Tulis</span> Anda, Hanya Sekali Klik
                        </h1>
                        <p class="lead text-muted mb-5">
                            Layanan fotokopi berkualitas, alat tulis premium, dan pengiriman cepat untuk mahasiswa,
                            kantor, dan bisnis.
                        </p>
                        <div class="d-flex gap-3 mb-5">
                            <button class="btn btn-primary btn-lg">
                                <i class="fas fa-shopping-cart me-2"></i>Belanja Sekarang
                            </button>
                            <button class="btn btn-outline-primary btn-lg">
                                <i class="fas fa-phone me-2"></i>Telepon Pesan
                            </button>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-illustration">
                        <div class="floating-elements">
                            <div class="floating-card card-1">
                                <i class="fas fa-pencil-alt text-primary"></i>
                            </div>
                            <div class="floating-card card-2">
                                <i class="fas fa-book text-success"></i>
                            </div>
                            <div class="floating-card card-3">
                                <i class="fas fa-copy text-warning"></i>
                            </div>
                            <div class="floating-card card-4">
                                <i class="fas fa-pen text-info"></i>
                            </div>
                            <div class="floating-card card-5">
                                <i class="fas fa-folder text-secondary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="hero-bg-elements">
            <div class="bg-shape shape-1"></div>
            <div class="bg-shape shape-2"></div>
            <div class="bg-shape shape-3"></div>
        </div>
    </section>

    <!-- Partners Section - TIDAK BERUBAH -->
    <section class="partners-section py-6">
        <div class="container">
            <div class="text-center mb-5">
                <p class="text-muted">Dipercaya oleh <strong>500+</strong> mahasiswa, kantor, dan bisnis di sekitar</p>
            </div>
            <div class="row align-items-center justify-content-center">
                <div class="col-6 col-md-2 text-center mb-4">
                    <i class="fas fa-university fs-1 text-muted"></i>
                    <p class="small text-muted mt-2">Universities</p>
                </div>
                <div class="col-6 col-md-2 text-center mb-4">
                    <i class="fas fa-building fs-1 text-muted"></i>
                    <p class="small text-muted mt-2">Offices</p>
                </div>
                <div class="col-6 col-md-2 text-center mb-4">
                    <i class="fas fa-graduation-cap fs-1 text-muted"></i>
                    <p class="small text-muted mt-2">Students</p>
                </div>
                <div class="col-6 col-md-2 text-center mb-4">
                    <i class="fas fa-store fs-1 text-muted"></i>
                    <p class="small text-muted mt-2">Businesses</p>
                </div>
                <div class="col-6 col-md-2 text-center mb-4">
                    <i class="fas fa-school fs-1 text-muted"></i>
                    <p class="small text-muted mt-2">Schools</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section - TIDAK BERUBAH -->
    <section id="services" class="features-section py-6">
        <div class="container">
            <div class="text-center mb-6">
                <h2 class="fw-bold">Layanan & <span class="text-primary">Produk</span> Kami</h2>
            </div>
            <div class="row">
                <?php if (!empty($allServices)): ?>
                <?php 
                    $serviceColors = ['primary', 'success', 'warning', 'info', 'danger'];
                    $serviceCount = 0;
                    ?>
                <?php foreach ($allServices as $service): ?>
                <?php if ($serviceCount < 3): ?>
                <div class="col-md-4 mb-4">
                    <div class="feature-card text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="<?= escape($service['icon']) ?> fs-1 text-<?= $serviceColors[$serviceCount % count($serviceColors)] ?>"></i>
                        </div>
                        <h5 class="fw-bold"><?= escape($service['name']) ?></h5>
                        <p class="text-muted"><?= escape($service['description']) ?></p>
                        <small class="text-primary fw-bold"><?= formatPrice($service['price']) ?>/<?= escape($service['unit']) ?></small>
                    </div>
                </div>
                <?php $serviceCount++; ?>
                <?php endif; ?>
                <?php endforeach; ?>
                <?php else: ?>
                <!-- Fallback -->
                <div class="col-md-4 mb-4">
                    <div class="feature-card text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-copy fs-1 text-primary"></i>
                        </div>
                        <h5 class="fw-bold">Layanan Fotokopi</h5>
                        <p class="text-muted">Fotokopi hitam putih dan berwarna berkualitas tinggi dengan harga terjangkau</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-card text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-pencil-alt fs-1 text-success"></i>
                        </div>
                        <h5 class="fw-bold">Produk Alat Tulis</h5>
                        <p class="text-muted">Lengkap pulpen, pensil, buku tulis, dan perlengkapan kantor</p>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="feature-card text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-truck fs-1 text-warning"></i>
                        </div>
                        <h5 class="fw-bold">Pengiriman Cepat</h5>
                        <p class="text-muted">Layanan antar dan ambil cepat untuk pesanan dalam jumlah besar</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Products Section - HANYA SEDIKIT BERUBAH -->
    <section id="products" class="products-section py-6">
        <div class="container">
            <div class="text-center mb-6">
                <h2 class="fw-bold">Produk <span class="text-primary">Terlaris</span> Kami</h2>
                <p class="text-muted">Pilihan lengkap alat tulis dan layanan fotokopi dengan harga terjangkau</p>
            </div>
            
            <!-- Products Container - SAMA SEPERTI ASLINYA -->
            <div class="row" id="productsContainer">
                <?php if (!empty($featuredProducts)): ?>
                <?php foreach ($featuredProducts as $product): ?>
                <div class="col-md-4 mb-4">
                    <div class="product-card">
                        <?= getProductBadge($product) ?>
                        <img src="/<?= escape($product['image']) ?>" alt="<?= escape($product['name']) ?>" class="product-image">
                        <div class="product-info">
                            <h5 class="fw-bold"><?= escape($product['name']) ?></h5>
                            <p class="text-muted"><?= escape(truncateText($product['description'], 50)) ?></p>
                            <div class="price-tag">
                                <?php if ($product['is_promo'] && $product['promo_price']): ?>
                                <span class="price-old"><?= formatPrice($product['price']) ?></span>
                                <span class="price"><?= formatPrice($product['promo_price']) ?></span>
                                <?php else: ?>
                                <span class="price"><?= formatPrice($product['price']) ?></span>
                                <?php endif; ?>
                                <span class="unit">/<?= escape($product['unit']) ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <small class="text-muted">
                                    <span class="badge <?= getStatusClass($product['status']) ?>">
                                        <?= getStatusText($product['status']) ?>
                                    </span>
                                </small>
                                <small class="text-muted">Stok: <?= $product['stock'] ?></small>
                            </div>
                            <button class="btn btn-primary btn-sm w-100 mt-2">Pesan Sekarang</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="col-12 text-center">
                    <p class="text-muted">Produk sedang dalam proses update. Silakan hubungi kami untuk informasi produk terbaru.</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Load More Button - SIMPLE VERSION -->
            <?php if (!empty($featuredProducts)): ?>
            <div class="text-center mt-5" id="loadMoreContainer">
                <button class="btn btn-outline-primary btn-lg" id="loadMoreBtn" onclick="loadMoreProducts()">
                    <i class="fas fa-eye me-2"></i>Lihat Semua Produk
                </button>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- About, Location, Footer sections tetap sama... -->
    <section id="about" class="about-section py-6">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0">
                    <div class="about-content">
                        <h2 class="fw-bold mb-4">
                            Tentang <span class="text-primary">Akbar Photocopy</span>
                        </h2>
                        <p class="text-muted mb-4">
                            Akbar Photocopy telah menjadi mitra terpercaya dalam menyediakan layanan fotokopi dan alat
                            tulis berkualitas sejak tahun 2015. Dengan pengalaman lebih dari 8 tahun, kami telah
                            melayani ribuan pelanggan dari berbagai kalangan.
                        </p>
                        <div class="row mb-4">
                            <div class="col-6">
                                <div class="about-stat text-center">
                                    <h3 class="text-primary fw-bold">500+</h3>
                                    <p class="text-muted small">Pelanggan Setia</p>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="about-stat text-center">
                                    <h3 class="text-primary fw-bold">8+</h3>
                                    <p class="text-muted small">Tahun Pengalaman</p>
                                </div>
                            </div>
                        </div>
                        <div class="about-features">
                            <div class="d-flex align-items-center mb-3">
                                <div class="feature-check me-3">
                                    <i class="fas fa-check-circle text-success"></i>
                                </div>
                                <span class="text-muted">Kualitas terjamin dengan harga terjangkau</span>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <div class="feature-check me-3">
                                    <i class="fas fa-check-circle text-success"></i>
                                </div>
                                <span class="text-muted">Pelayanan cepat dan ramah</span>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <div class="feature-check me-3">
                                    <i class="fas fa-check-circle text-success"></i>
                                </div>
                                <span class="text-muted">Produk lengkap dan selalu tersedia</span>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="feature-check me-3">
                                    <i class="fas fa-check-circle text-success"></i>
                                </div>
                                <span class="text-muted">Buka 6 hari seminggu untuk kemudahan Anda</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="about-image">
                        <div class="image-wrapper">
                            <img src="https://images.unsplash.com/photo-1560472354-b33ff0c44a43?w=500&h=400&fit=crop"
                                alt="Toko Akbar Photocopy" class="img-fluid rounded-3 shadow-lg">
                        </div>
                        <div class="floating-badge">
                            <div class="badge-content text-center">
                                <h4 class="text-primary fw-bold mb-1">Terpercaya</h4>
                                <p class="small text-muted mb-0">Sejak 2015</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Location/Maps Section -->
    <section id="location" class="location-section py-6">
        <div class="container">
            <div class="text-center mb-6">
                <h2 class="fw-bold">
                    Lokasi <span class="text-primary">Toko</span> Kami
                </h2>
                <p class="text-muted">Kunjungi toko kami untuk pengalaman berbelanja langsung</p>
            </div>
            
            <!-- MAIN ROW - MUST BE 2 COLUMNS -->
            <div class="row location-main-row">
                <!-- COLUMN 1: Location Info Card (Left Side) -->
                <div class="col-lg-5 col-md-12 mb-4 mb-lg-0">
                    <div class="location-card p-4 bg-white rounded-3 shadow-lg">
                        <div class="d-flex align-items-center mb-4">
                            <div class="location-icon me-3">
                                <i class="fas fa-map-marker-alt fs-1 text-primary"></i>
                            </div>
                            <div>
                                <h4 class="fw-bold mb-1">Akbar Photocopy</h4>
                                <p class="text-muted mb-0">Toko Alat Tulis & Fotokopi</p>
                            </div>
                        </div>
                        
                        <!-- Address Details -->
                        <div class="location-details">
                            <div class="detail-item d-flex align-items-start mb-4">
                                <i class="fas fa-home text-primary me-3 mt-1"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Alamat Lengkap</h6>
                                    <p class="text-muted mb-0">
                                        Jl. Pedongkelan Raya<br>
                                        Kecamatan Cengkareng<br>
                                        Kota Jakarta Barat<br>
                                        DKI Jakarta
                                    </p>
                                </div>
                            </div>
                            
                            <div class="detail-item d-flex align-items-start mb-4">
                                <i class="fas fa-clock text-primary me-3 mt-1"></i>
                                <div>
                                    <h6 class="fw-bold mb-2">Jam Operasional</h6>
                                    <div class="operating-hours">
                                        <div class="operating-day mb-2">
                                            <span class="text-muted">Senin - Jumat</span>
                                            <span class="fw-bold text-success">08.00 - 20.00</span>
                                        </div>
                                        <div class="operating-day mb-2">
                                            <span class="text-muted">Sabtu</span>
                                            <span class="fw-bold text-success">08.00 - 18.00</span>
                                        </div>
                                        <div class="operating-day mb-2">
                                            <span class="text-muted">Minggu</span>
                                            <span class="fw-bold text-danger">Tutup</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="detail-item d-flex align-items-start">
                                <i class="fas fa-phone text-primary me-3 mt-1"></i>
                                <div>
                                    <h6 class="fw-bold mb-1">Kontak</h6>
                                    <p class="text-muted mb-1">
                                        <a href="tel:+6281234567890" class="text-decoration-none">+62 812-3456-7890</a>
                                    </p>
                                    <p class="text-muted mb-0">
                                        <a href="mailto:info@akbarphotocopy.com" class="text-decoration-none">info@akbarphotocopy.com</a>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- COLUMN 2: Google Maps (Right Side) -->
                <div class="col-lg-7 col-md-12">
                    <div class="map-container">
                        <div class="map-wrapper rounded-3 overflow-hidden shadow-lg">
                            <iframe 
                                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.521260322183!2d106.73829731476612!3d-6.1944491954584975!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e69f5d2e764b12d%3A0x3d2ad6e1e0a7a1a1!2sJl.%20Pedongkelan%20Belakang%2C%20RT.6%2FRW.16%2C%20Kapuk%2C%20Kecamatan%20Cengkareng%2C%20Kota%20Jakarta%20Barat%2C%20Daerah%20Khusus%20Ibukota%20Jakarta%2011720!5e0!3m2!1sen!2sid!4v1641123456789!5m2!1sen!2sid"
                                width="100%" 
                                height="500" 
                                style="border:0;" 
                                allowfullscreen="" 
                                loading="lazy" 
                                referrerpolicy="no-referrer-when-downgrade"
                                title="Lokasi Akbar Photocopy">
                            </iframe>
                            
                            <!-- Map Overlay -->
                            <div class="map-overlay">
                                <div class="map-overlay-content">
                                    <div class="bg-white p-3 rounded-3 shadow">
                                        <h6 class="fw-bold mb-1">📍 Akbar Photocopy</h6>
                                        <small class="text-muted">Klik untuk membuka di Google Maps</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Map Legend -->
                        <div class="map-legend mt-3">
                            <div class="row g-2">
                                <div class="col-6 col-md-3">
                                    <div class="legend-item text-center p-2 bg-white rounded-2 shadow-sm">
                                        <i class="fas fa-store text-primary fs-5"></i>
                                        <small class="d-block text-muted mt-1">Toko Utama</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="legend-item text-center p-2 bg-white rounded-2 shadow-sm">
                                        <i class="fas fa-parking text-success fs-5"></i>
                                        <small class="d-block text-muted mt-1">Area Parkir</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="legend-item text-center p-2 bg-white rounded-2 shadow-sm">
                                        <i class="fas fa-road text-warning fs-5"></i>
                                        <small class="d-block text-muted mt-1">Jalan Utama</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="legend-item text-center p-2 bg-white rounded-2 shadow-sm">
                                        <i class="fas fa-subway text-info fs-5"></i>
                                        <small class="d-block text-muted mt-1">Stasiun KRL</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Additional Info -->
            <div class="row mt-5">
                <div class="col-12">
                    <div class="location-tips bg-primary bg-opacity-10 p-4 rounded-3">
                        <h5 class="fw-bold text-primary mb-3">
                            <i class="fas fa-lightbulb me-2"></i>Tips Berkunjung
                        </h5>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-clock text-primary me-2"></i>
                                    <strong>Jam Sibuk:</strong> 12.00-14.00 & 17.00-19.00
                                </small>
                            </div>
                            <div class="col-md-4 mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-car text-primary me-2"></i>
                                    <strong>Parkir:</strong> Gratis untuk pelanggan
                                </small>
                            </div>
                            <div class="col-md-4 mb-2">
                                <small class="text-muted">
                                    <i class="fas fa-phone text-primary me-2"></i>
                                    <strong>Pesanan Besar:</strong> Hubungi terlebih dahulu
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="contact" class="footer-section bg-white py-6 border-top">
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5 class="fw-bold mb-3 text-dark">
                        <i class="fas fa-copy me-2 text-primary"></i>Akbar Photocopy
                    </h5>
                    <p class="text-muted mb-3">Mitra terpercaya untuk semua kebutuhan alat tulis dan fotokopi Anda.</p>
                    <div class="social-links">
                        <a href="#" class="text-primary me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-primary me-3"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-primary me-3"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-3 col-6 mb-4">
                    <h6 class="fw-bold mb-3 text-dark">Layanan</h6>
                    <ul class="list-unstyled">
                        <li><a href="#services" class="text-muted text-decoration-none">Fotokopi</a></li>
                        <li><a href="#services" class="text-muted text-decoration-none">Cetak Warna</a></li>
                        <li><a href="#services" class="text-muted text-decoration-none">Jilid</a></li>
                        <li><a href="#services" class="text-muted text-decoration-none">Laminasi</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-3 col-6 mb-4">
                    <h6 class="fw-bold mb-3 text-dark">Produk</h6>
                    <ul class="list-unstyled">
                        <li><a href="#products" class="text-muted text-decoration-none">Buku Tulis</a></li>
                        <li><a href="#products" class="text-muted text-decoration-none">Pulpen & Pensil</a></li>
                        <li><a href="#products" class="text-muted text-decoration-none">Map & Folder</a></li>
                        <li><a href="#products" class="text-muted text-decoration-none">Alat Kantor</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-6 col-6 mb-4">
                    <h6 class="fw-bold mb-3 text-dark">Perusahaan</h6>
                    <ul class="list-unstyled">
                        <li><a href="#about" class="text-muted text-decoration-none">Tentang Kami</a></li>
                        <li><a href="#contact" class="text-muted text-decoration-none">Kontak</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Lokasi</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h6 class="fw-bold mb-3 text-dark">Info Kontak</h6>
                    <ul class="list-unstyled footer-contact-list">
                        <li class="text-muted mb-2">
                            <i class="fas fa-phone me-2 text-primary"></i>
                            <span class="contact-text">+62 812-3456-7890</span>
                        </li>
                        <li class="text-muted mb-2">
                            <i class="fas fa-envelope me-2 text-primary"></i>
                            <span class="contact-text">info@akbarPhotocopy.com</span>
                        </li>
                        <li class="text-muted mb-2">
                            <i class="fas fa-map-marker-alt me-2 text-primary"></i>
                            <span class="contact-text">Jl. Raya No. 123, Kota</span>
                        </li>
                        <li class="text-muted">
                            <i class="fas fa-clock me-2 text-primary"></i>
                            <span class="contact-text">Sen-Sab: 09.00-20.00</span>
                        </li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start mb-2 mb-md-0">
                    <p class="mb-0 text-muted small">Copyright Akbar Photocopy © 2025. All Rights Reserved</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="#" class="text-muted text-decoration-none me-3 small">Syarat Layanan</a>
                    <a href="#" class="text-muted text-decoration-none small">Kebijakan Privasi</a>
                </div>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
    
    <!-- SIMPLE Load More Script -->
    <script>
        let currentOffset = <?= count($featuredProducts) ?>; // Mulai dari 6 produk featured
        let isLoading = false;

        function loadMoreProducts() {
            if (isLoading) return;
            
            isLoading = true;
            const loadMoreBtn = document.getElementById('loadMoreBtn');
            
            // Ubah button jadi loading
            loadMoreBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Memuat Produk...';
            loadMoreBtn.disabled = true;
            
            // Fetch produk baru
            fetch(`?action=load_more_products&offset=${currentOffset}&limit=5`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.html.trim() !== '') {
                        // Tambahkan produk baru ke container
                        document.getElementById('productsContainer').insertAdjacentHTML('beforeend', data.html);
                        
                        // Update offset
                        currentOffset += data.loadedCount;
                        
                        // Update button
                        if (data.hasMore) {
                            loadMoreBtn.innerHTML = '<i class="fas fa-plus me-2"></i>Muat Lebih Banyak';
                            loadMoreBtn.disabled = false;
                        } else {
                            loadMoreBtn.innerHTML = '<i class="fas fa-check me-2"></i>Semua Produk Dimuat';
                            loadMoreBtn.disabled = true;
                            loadMoreBtn.classList.add('btn-success');
                            loadMoreBtn.classList.remove('btn-outline-primary');
                        }
                        
                        console.log(`Loaded ${data.loadedCount} more products. Total: ${currentOffset}`);
                    } else {
                        // Tidak ada produk lagi
                        loadMoreBtn.innerHTML = '<i class="fas fa-check me-2"></i>Semua Produk Dimuat';
                        loadMoreBtn.disabled = true;
                        loadMoreBtn.classList.add('btn-success');
                        loadMoreBtn.classList.remove('btn-outline-primary');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    loadMoreBtn.innerHTML = '<i class="fas fa-exclamation-triangle me-2"></i>Gagal Memuat';
                    loadMoreBtn.disabled = false;
                })
                .finally(() => {
                    isLoading = false;
                });
        }
    </script>
</body>

</html>
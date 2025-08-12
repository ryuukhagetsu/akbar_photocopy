<?php
// reports/index.php - FIXED VERSION
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../config/database.php';

// Check admin login
requireAdminLogin();
$admin = getCurrentAdmin();

// FIXED EXPORT HANDLER - Pindahkan ke atas sebelum output apapun
if (isset($_GET['export'])) {
    $exportType = $_GET['export'];
    $format = $_GET['format'] ?? 'excel';
    
    try {
        // Pastikan tidak ada output sebelumnya
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        $db = getDB();
        $data = generateReportData($db);
        
        // Generate filename yang aman
        $filename = sanitizeReportsFilename('akbar_photocopy_' . $exportType . '_report_' . date('Y-m-d_H-i-s'));
        
        if ($format === 'csv') {
            // Set headers untuk CSV
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
            header('Cache-Control: no-cache, must-revalidate');
            header('Expires: 0');
            header('Pragma: no-cache');
            
            // Prepare data untuk CSV berdasarkan type
            switch ($exportType) {
                case 'products':
                    $csvData = [];
                    foreach ($data['products'] as $product) {
                        $csvData[] = [
                            'ID' => $product['id'],
                            'Nama Produk' => $product['name'],
                            'Kategori' => $product['category_name'] ?? 'Tanpa Kategori',
                            'Harga' => $product['price'],
                            'Stok' => $product['stock'],
                            'Status' => getStatusText($product['status']),
                            'Featured' => $product['is_featured'] ? 'Ya' : 'Tidak',
                            'Bestseller' => $product['is_bestseller'] ? 'Ya' : 'Tidak',
                            'Promo' => $product['is_promo'] ? 'Ya' : 'Tidak'
                        ];
                    }
                    break;
                    
                case 'categories':
                    $csvData = [];
                    foreach ($data['categories'] as $category) {
                        $csvData[] = [
                            'Kategori' => $category['name'],
                            'Jumlah Produk' => $category['product_count'],
                            'Rata-rata Harga' => $category['avg_price'],
                            'Total Stok' => $category['total_stock'],
                            'Total Nilai' => $category['total_value']
                        ];
                    }
                    break;
                    
                case 'services':
                    $csvData = [];
                    foreach ($data['services'] as $service) {
                        $csvData[] = [
                            'ID' => $service['id'],
                            'Nama Layanan' => $service['name'],
                            'Deskripsi' => $service['description'],
                            'Harga' => $service['price'],
                            'Satuan' => $service['unit'],
                            'Status' => $service['status']
                        ];
                    }
                    break;
                    
                case 'summary':
                    $csvData = [
                        ['Metrik', 'Nilai'],
                        ['Total Produk', count($data['products'])],
                        ['Total Kategori', count($data['categories'])],
                        ['Total Layanan', count($data['services'])],
                        ['Harga Tertinggi', 'Rp ' . number_format($data['price_stats']['max_price'], 0, ',', '.')],
                        ['Harga Terendah', 'Rp ' . number_format($data['price_stats']['min_price'], 0, ',', '.')],
                        ['Rata-rata Harga', 'Rp ' . number_format($data['price_stats']['avg_price'], 0, ',', '.')],
                        ['Total Nilai Inventori', 'Rp ' . number_format($data['price_stats']['total_inventory_value'], 0, ',', '.')]
                    ];
                    break;
            }
            
            // Generate CSV menggunakan fungsi yang sudah ada
            generateReportsCSV($csvData, $filename);
            
        } else {
            // Excel format
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
            header('Cache-Control: no-cache, must-revalidate');
            header('Expires: 0');
            header('Pragma: no-cache');
            
            // Prepare data untuk Excel
            switch ($exportType) {
                case 'products':
                    $excelData = [];
                    foreach ($data['products'] as $product) {
                        $excelData[] = [
                            'ID' => $product['id'],
                            'Nama Produk' => $product['name'],
                            'Kategori' => $product['category_name'] ?? 'Tanpa Kategori',
                            'Harga' => $product['price'],
                            'Stok' => $product['stock'],
                            'Status' => getStatusText($product['status']),
                            'Featured' => $product['is_featured'] ? 'Ya' : 'Tidak',
                            'Bestseller' => $product['is_bestseller'] ? 'Ya' : 'Tidak',
                            'Promo' => $product['is_promo'] ? 'Ya' : 'Tidak'
                        ];
                    }
                    break;
                    
                case 'categories':
                    $excelData = [];
                    foreach ($data['categories'] as $category) {
                        $excelData[] = [
                            'Kategori' => $category['name'],
                            'Jumlah Produk' => $category['product_count'],
                            'Rata-rata Harga' => $category['avg_price'],
                            'Total Stok' => $category['total_stock'],
                            'Total Nilai' => $category['total_value']
                        ];
                    }
                    break;
                    
                case 'services':
                    $excelData = [];
                    foreach ($data['services'] as $service) {
                        $excelData[] = [
                            'ID' => $service['id'],
                            'Nama Layanan' => $service['name'],
                            'Deskripsi' => $service['description'],
                            'Harga' => $service['price'],
                            'Satuan' => $service['unit'],
                            'Status' => $service['status']
                        ];
                    }
                    break;
                    
                case 'summary':
                    $excelData = [
                        ['Metrik' => 'Total Produk', 'Nilai' => count($data['products'])],
                        ['Metrik' => 'Total Kategori', 'Nilai' => count($data['categories'])],
                        ['Metrik' => 'Total Layanan', 'Nilai' => count($data['services'])],
                        ['Metrik' => 'Harga Tertinggi', 'Nilai' => 'Rp ' . number_format($data['price_stats']['max_price'], 0, ',', '.')],
                        ['Metrik' => 'Harga Terendah', 'Nilai' => 'Rp ' . number_format($data['price_stats']['min_price'], 0, ',', '.')],
                        ['Metrik' => 'Rata-rata Harga', 'Nilai' => 'Rp ' . number_format($data['price_stats']['avg_price'], 0, ',', '.')],
                        ['Metrik' => 'Total Nilai Inventori', 'Nilai' => 'Rp ' . number_format($data['price_stats']['total_inventory_value'], 0, ',', '.')]
                    ];
                    break;
            }
            
            // Generate Excel menggunakan fungsi yang sudah ada
            generateReportsExcelHTML($excelData, $filename, 'Laporan ' . ucfirst($exportType));
        }
        
        // Log aktivitas export jika function tersedia
        if (function_exists('logReportActivity')) {
            logReportActivity($exportType, $format, count($excelData ?? $csvData ?? []));
        }
        
        exit();
        
    } catch (Exception $e) {
        error_log("Export error: " . $e->getMessage());
        
        // Clear output dan set error headers
        if (ob_get_level()) {
            ob_end_clean();
        }
        
        header('Content-Type: text/html; charset=utf-8');
        header('HTTP/1.1 500 Internal Server Error');
        
        echo '<!DOCTYPE html>';
        echo '<html><head><title>Export Error</title></head><body>';
        echo '<h2>Error Export</h2>';
        echo '<p>Terjadi kesalahan: ' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<p><a href="javascript:history.back()">Kembali</a></p>';
        echo '</body></html>';
        exit();
    }
}

$page_title = "Laporan";
require_once '../includes/header.php';

// Get report data
try {
    $db = getDB();
    $reportData = generateReportData($db);
} catch (Exception $e) {
    error_log("Reports error: " . $e->getMessage());
    $reportData = [
        'products' => [],
        'categories' => [],
        'services' => [],
        'price_stats' => [
            'min_price' => 0,
            'max_price' => 0,
            'avg_price' => 0,
            'total_products' => 0,
            'total_inventory_value' => 0
        ],
        'status_distribution' => [],
        'features' => [
            'featured_count' => 0,
            'bestseller_count' => 0,
            'promo_count' => 0
        ]
    ];
}

function generateReportData($db) {
    $data = [];
    
    // 1. Stock Analysis
    $stmt = $db->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.stock ASC
    ");
    $stmt->execute();
    $data['products'] = $stmt->fetchAll();
    
    // 2. Category Distribution
    $stmt = $db->prepare("
        SELECT c.name, COUNT(p.id) as product_count, 
               AVG(p.price) as avg_price,
               SUM(p.stock) as total_stock,
               SUM(p.stock * p.price) as total_value
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        WHERE c.status = 'active'
        GROUP BY c.id, c.name
        ORDER BY product_count DESC
    ");
    $stmt->execute();
    $data['categories'] = $stmt->fetchAll();
    
    // 3. Price Analysis
    $stmt = $db->prepare("
        SELECT 
            MIN(price) as min_price,
            MAX(price) as max_price,
            AVG(price) as avg_price,
            COUNT(*) as total_products,
            SUM(stock * price) as total_inventory_value
        FROM products
    ");
    $stmt->execute();
    $data['price_stats'] = $stmt->fetch();
    
    // 4. Status Distribution
    $stmt = $db->prepare("
        SELECT status, COUNT(*) as count 
        FROM products 
        GROUP BY status
    ");
    $stmt->execute();
    $data['status_distribution'] = $stmt->fetchAll();
    
    // 5. Featured Products Analysis
    $stmt = $db->prepare("
        SELECT 
            SUM(is_featured) as featured_count,
            SUM(is_bestseller) as bestseller_count,
            SUM(is_promo) as promo_count
        FROM products
    ");
    $stmt->execute();
    $data['features'] = $stmt->fetch();
    
    // 6. Services Data
    $stmt = $db->prepare("
        SELECT * FROM services WHERE status = 'active' ORDER BY price DESC
    ");
    $stmt->execute();
    $data['services'] = $stmt->fetchAll();
    
    return $data;
}

function generateInsights($data) {
    $insights = [];
    
    // Low stock alerts
    $lowStockProducts = array_filter($data['products'], function($product) {
        return $product['stock'] <= 10 && $product['status'] === 'in_stock';
    });
    
    if (!empty($lowStockProducts)) {
        $insights[] = [
            'type' => 'warning',
            'title' => 'Peringatan Stok Rendah',
            'message' => count($lowStockProducts) . ' produk memiliki stok ≤ 10 unit',
            'action' => 'Segera lakukan restocking untuk produk: ' . 
                       implode(', ', array_slice(array_column($lowStockProducts, 'name'), 0, 3)) .
                       (count($lowStockProducts) > 3 ? ' dan ' . (count($lowStockProducts) - 3) . ' lainnya' : '')
        ];
    }
    
    // Out of stock
    $outOfStock = array_filter($data['products'], function($product) {
        return $product['stock'] == 0;
    });
    
    if (!empty($outOfStock)) {
        $insights[] = [
            'type' => 'danger',
            'title' => 'Produk Habis',
            'message' => count($outOfStock) . ' produk sudah habis',
            'action' => 'Prioritas tinggi untuk restocking: ' . implode(', ', array_column($outOfStock, 'name'))
        ];
    }
    
    // High value products with low stock
    $highValueLowStock = array_filter($data['products'], function($product) {
        return $product['price'] >= 20000 && $product['stock'] <= 50;
    });
    
    if (!empty($highValueLowStock)) {
        $insights[] = [
            'type' => 'info',
            'title' => 'Produk Bernilai Tinggi Stok Rendah',
            'message' => count($highValueLowStock) . ' produk mahal (≥Rp 20k) memiliki stok ≤ 50',
            'action' => 'Pertimbangkan untuk menambah stok produk dengan nilai tinggi untuk memaksimalkan revenue'
        ];
    }
    
    // Category analysis
    $topCategory = null;
    $maxProducts = 0;
    foreach ($data['categories'] as $category) {
        if ($category['product_count'] > $maxProducts) {
            $maxProducts = $category['product_count'];
            $topCategory = $category;
        }
    }
    
    if ($topCategory) {
        $insights[] = [
            'type' => 'success',
            'title' => 'Kategori Terpopuler',
            'message' => $topCategory['name'] . ' memiliki ' . $topCategory['product_count'] . ' produk',
            'action' => 'Kategori ini bisa dijadikan fokus utama untuk pengembangan produk'
        ];
    }
    
    // Promo analysis
    $promoProducts = array_filter($data['products'], function($product) {
        return $product['is_promo'] == 1;
    });
    
    if (count($promoProducts) > 0) {
        $insights[] = [
            'type' => 'warning',
            'title' => 'Produk Promo Aktif',
            'message' => count($promoProducts) . ' produk sedang dalam promo',
            'action' => 'Monitor penjualan produk promo dan evaluasi efektivitas diskon'
        ];
    }
    
    return $insights;
}

$insights = generateInsights($reportData);
?>

<?php include '../includes/sidebar.php'; ?>

<!-- Main Content with proper sidebar spacing -->
<div class="main-content" style="margin-left: 250px; transition: margin-left 0.3s ease;">
    <!-- Top Header -->
    <div class="top-header">
        <h1 class="page-title">Laporan</h1>
        <div class="header-actions">
            <button class="btn btn-outline-primary btn-sm me-2" onclick="refreshReports()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <div class="user-avatar">
                <?= strtoupper(substr($admin['username'], 0, 1)) ?>
            </div>
        </div>
    </div>

    <!-- Content Area -->
    <div class="content-area">
        <!-- Insights & Recommendations -->
        <?php if (!empty($insights)): ?>
        <div class="insights-section mb-4">
            <h4 class="mb-3">
                <i class="fas fa-lightbulb text-warning me-2"></i>
                Insights & Rekomendasi
            </h4>
            <div class="row">
                <?php foreach ($insights as $insight): ?>
                <div class="col-md-6 mb-3">
                    <div class="alert alert-<?= $insight['type'] ?> h-100">
                        <h6 class="alert-heading">
                            <i class="fas fa-<?= $insight['type'] === 'warning' ? 'exclamation-triangle' : 
                                                   ($insight['type'] === 'danger' ? 'times-circle' : 
                                                   ($insight['type'] === 'success' ? 'check-circle' : 'info-circle')) ?> me-2"></i>
                            <?= $insight['title'] ?>
                        </h6>
                        <p class="mb-2"><?= $insight['message'] ?></p>
                        <small><strong>Rekomendasi:</strong> <?= $insight['action'] ?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Reports Grid -->
        <div class="reports-grid">
            <!-- Products Report -->
            <div class="report-card">
                <div class="report-header">
                    <h5 class="report-title">
                        <i class="fas fa-box me-2"></i>Laporan Produk
                    </h5>
                    <div class="report-actions">
                        <div class="btn-group">
                            <button class="btn btn-success btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fas fa-download me-1"></i>Export
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item export-link" href="?export=products&format=excel">
                                    <i class="fas fa-file-excel me-2"></i>Excel
                                </a></li>
                                <li><a class="dropdown-item export-link" href="?export=products&format=csv">
                                    <i class="fas fa-file-csv me-2"></i>CSV
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="report-content">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Stok</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($reportData['products'], 0, 10) as $product): ?>
                                <tr class="<?= $product['stock'] <= 5 ? 'table-danger' : ($product['stock'] <= 10 ? 'table-warning' : '') ?>">
                                    <td>
                                        <strong><?= htmlspecialchars($product['name']) ?></strong>
                                        <?php if ($product['is_featured']): ?>
                                            <span class="badge bg-warning ms-1">Featured</span>
                                        <?php endif; ?>
                                        <?php if ($product['is_promo']): ?>
                                            <span class="badge bg-success ms-1">Promo</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori') ?></td>
                                    <td>Rp <?= number_format($product['price'], 0, ',', '.') ?></td>
                                    <td>
                                        <?= $product['stock'] ?>
                                        <?php if ($product['stock'] <= 5): ?>
                                            <i class="fas fa-exclamation-triangle text-danger ms-1" title="Stok sangat rendah"></i>
                                        <?php elseif ($product['stock'] <= 10): ?>
                                            <i class="fas fa-exclamation-circle text-warning ms-1" title="Stok rendah"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $product['status'] === 'in_stock' ? 'success' : 'danger' ?>">
                                            <?= getStatusText($product['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <small class="text-muted">Menampilkan 10 produk pertama. Gunakan export untuk data lengkap.</small>
                    </div>
                </div>
            </div>

            <!-- Categories Report -->
            <div class="report-card">
                <div class="report-header">
                    <h5 class="report-title">
                        <i class="fas fa-folder me-2"></i>Laporan Kategori
                    </h5>
                    <div class="report-actions">
                        <div class="btn-group">
                            <button class="btn btn-success btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fas fa-download me-1"></i>Export
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item export-link" href="?export=categories&format=excel">
                                    <i class="fas fa-file-excel me-2"></i>Excel
                                </a></li>
                                <li><a class="dropdown-item export-link" href="?export=categories&format=csv">
                                    <i class="fas fa-file-csv me-2"></i>CSV
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="report-content">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Kategori</th>
                                    <th>Produk</th>
                                    <th>Rata-rata Harga</th>
                                    <th>Total Stok</th>
                                    <th>Total Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData['categories'] as $category): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($category['name']) ?></strong></td>
                                    <td><?= $category['product_count'] ?></td>
                                    <td>Rp <?= number_format($category['avg_price'], 0, ',', '.') ?></td>
                                    <td><?= $category['total_stock'] ?></td>
                                    <td>Rp <?= number_format($category['total_value'], 0, ',', '.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Services Report -->
            <div class="report-card">
                <div class="report-header">
                    <h5 class="report-title">
                        <i class="fas fa-cogs me-2"></i>Laporan Layanan
                    </h5>
                    <div class="report-actions">
                        <div class="btn-group">
                            <button class="btn btn-success btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fas fa-download me-1"></i>Export
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item export-link" href="?export=services&format=excel">
                                    <i class="fas fa-file-excel me-2"></i>Excel
                                </a></li>
                                <li><a class="dropdown-item export-link" href="?export=services&format=csv">
                                    <i class="fas fa-file-csv me-2"></i>CSV
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="report-content">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Layanan</th>
                                    <th>Deskripsi</th>
                                    <th>Harga</th>
                                    <th>Satuan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData['services'] as $service): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($service['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($service['description']) ?></td>
                                    <td>Rp <?= number_format($service['price'], 0, ',', '.') ?></td>
                                    <td><?= $service['unit'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Summary Statistics -->
            <div class="report-card">
                <div class="report-header">
                    <h5 class="report-title">
                        <i class="fas fa-chart-bar me-2"></i>Ringkasan Statistik
                    </h5>
                    <div class="report-actions">
                        <div class="btn-group">
                            <button class="btn btn-success btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fas fa-download me-1"></i>Export
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item export-link" href="?export=summary&format=excel">
                                    <i class="fas fa-file-excel me-2"></i>Excel
                                </a></li>
                                <li><a class="dropdown-item export-link" href="?export=summary&format=csv">
                                    <i class="fas fa-file-csv me-2"></i>CSV
                                </a></li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="report-content">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="stat-item">
                                <span class="stat-label">Total Produk</span>
                                <span class="stat-value"><?= count($reportData['products']) ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Total Kategori</span>
                                <span class="stat-value"><?= count($reportData['categories']) ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Total Layanan</span>
                                <span class="stat-value"><?= count($reportData['services']) ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="stat-item">
                                <span class="stat-label">Harga Tertinggi</span>
                                <span class="stat-value">Rp <?= number_format($reportData['price_stats']['max_price'], 0, ',', '.') ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Rata-rata Harga</span>
                                <span class="stat-value">Rp <?= number_format($reportData['price_stats']['avg_price'], 0, ',', '.') ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-label">Total Nilai Inventori</span>
                                <span class="stat-value text-primary">Rp <?= number_format($reportData['price_stats']['total_inventory_value'], 0, ',', '.') ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reports Styles - Reuse dari sebelumnya -->
<style>
/* Insights section */

.export-link {
    pointer-events: auto !important;
    position: relative !important;
    z-index: 9999 !important;
}

.dropdown-menu {
    z-index: 10000 !important;
}

.dropdown-item {
    pointer-events: auto !important;
    cursor: pointer !important;
}

.insights-section {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px;
    border-left: 4px solid #ffc107;
    margin-bottom: 2rem;
}

.insights-section h4 {
    color: #333;
    font-weight: 600;
    margin-bottom: 1rem;
}

.insights-section .alert {
    transition: all 0.3s ease;
    margin-bottom: 1rem;
}

.insights-section .alert:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

/* Reports grid */
.reports-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
    gap: 20px;
}

/* Report cards */
.report-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    border: 1px solid #e9ecef;
    animation: fadeInUp 0.5s ease forwards;
    opacity: 0;
    transform: translateY(20px);
}

.report-card:nth-child(1) { animation-delay: 0.1s; }
.report-card:nth-child(2) { animation-delay: 0.2s; }
.report-card:nth-child(3) { animation-delay: 0.3s; }
.report-card:nth-child(4) { animation-delay: 0.4s; }

.report-header {
    background: #f8f9fa;
    padding: 16px 20px;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.report-title {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: #333;
}

.report-content {
    padding: 20px;
}

.report-actions .btn {
    border-radius: 6px;
    font-size: 12px;
    padding: 6px 12px;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f1f3f4;
}

.stat-item:last-child {
    border-bottom: none;
}

.stat-label {
    font-weight: 500;
    color: #6c757d;
}

.stat-value {
    font-weight: 600;
    color: #333;
    font-size: 16px;
}

.table th {
    background-color: #f8f9fa;
    border-top: none;
    font-weight: 600;
    font-size: 14px;
    color: #333;
}

.table td {
    vertical-align: middle;
    font-size: 14px;
}

.table-responsive {
    border-radius: 8px;
    overflow: hidden;
}

/* Color coding for stock levels */
.table-danger td {
    background-color: rgba(220, 53, 69, 0.1) !important;
}

.table-warning td {
    background-color: rgba(255, 193, 7, 0.1) !important;
}

/* Enhanced button styling */
.btn-success {
    background: linear-gradient(135deg, #28a745, #20c997);
    border: none;
}

.btn-success:hover {
    background: linear-gradient(135deg, #218838, #1abc9c);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
}

/* Animation keyframes */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Loading states */
.spinner-border-sm {
    width: 0.875rem;
    height: 0.875rem;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .reports-grid {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .report-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
        padding: 16px 18px;
    }
    
    .report-actions {
        width: 100%;
    }
    
    .report-actions .btn-group {
        width: 100%;
    }
    
    .report-actions .btn {
        width: 100%;
    }
}

@media (max-width: 576px) {
    .table-responsive {
        font-size: 12px;
    }
    
    .table th, 
    .table td {
        padding: 6px 4px;
        font-size: 11px;
    }
    
    .stat-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 4px;
    }
}
</style>

<?php 
include '../../includes/footer.php'; 
?>
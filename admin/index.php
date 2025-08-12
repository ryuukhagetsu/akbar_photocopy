<?php
// Include dependencies dengan path yang benar sesuai struktur folder
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

// Check if admin is logged in, if not redirect to login
if (!isAdminLoggedIn()) {
    // Get current directory path to determine correct redirect
    $current_dir = dirname($_SERVER['REQUEST_URI']);
    
    // If current path ends with '/admin', redirect to './login.php'
    // If current path is '/admin/' redirect to 'login.php'
    if (substr($current_dir, -6) === '/admin' || $current_dir === '/admin/') {
        header('Location: ./login.php');
    } else {
        // Fallback to relative path
        header('Location: login.php');
    }
    exit();
}

// Handle AJAX requests FIRST - sebelum ada output HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireAdminLogin();
    
    header('Content-Type: application/json');
    
    try {
        $db = getDB();
        
        switch ($_POST['action']) {
            case 'get_stats':
                // Ambil statistik terbaru untuk refresh dashboard
                $stats = getDashboardStats($db);
                echo json_encode(['success' => true, 'data' => $stats]);
                break;
                
            case 'quick_stock_alert':
                // Ambil produk dengan stok rendah
                $stmt = $db->prepare("SELECT name, stock FROM products WHERE stock <= 5 AND status = 'in_stock' ORDER BY stock ASC LIMIT 10");
                $stmt->execute();
                $lowStock = $stmt->fetchAll();
                echo json_encode(['success' => true, 'data' => $lowStock]);
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
        }
    } catch (PDOException $e) {
        error_log("Dashboard AJAX Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    } catch (Exception $e) {
        error_log("Dashboard Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'System error: ' . $e->getMessage()]);
    }
    exit();
}

// Pastikan user sudah login sebagai admin
requireAdminLogin();

// Get current admin info
$admin = getCurrentAdmin();

// Set page title
$page_title = "Dashboard";
require_once 'includes/header.php';

// Fungsi untuk mendapatkan statistik dashboard
function getDashboardStats($db) {
    $stats = [];
    
    // Total products
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM products");
    $stmt->execute();
    $stats['total_products'] = $stmt->fetch()['total'];
    
    // Products by status
    $stmt = $db->prepare("SELECT status, COUNT(*) as count FROM products GROUP BY status");
    $stmt->execute();
    $stats['products_by_status'] = $stmt->fetchAll();
    
    // Total categories
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM categories WHERE status = 'active'");
    $stmt->execute();
    $stats['total_categories'] = $stmt->fetch()['total'];
    
    // Total services
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM services WHERE status = 'active'");
    $stmt->execute();
    $stats['total_services'] = $stmt->fetch()['total'];
    
    // Total stock value
    $stmt = $db->prepare("
        SELECT 
            SUM(CASE 
                WHEN status = 'in_stock' AND stock > 0 THEN 
                    stock * COALESCE(CASE WHEN is_promo = 1 AND promo_price > 0 THEN promo_price ELSE price END, price)
                ELSE 0 
            END) as total_value,
            COUNT(CASE WHEN status = 'in_stock' AND stock > 0 THEN 1 END) as products_with_stock
        FROM products
    ");
    $stmt->execute();
    $stockData = $stmt->fetch();
    $stats['total_stock_value'] = $stockData['total_value'] ?? 0;
    $stats['products_with_stock'] = $stockData['products_with_stock'] ?? 0;
    
    // Low stock products
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE stock <= 5 AND status = 'in_stock'");
    $stmt->execute();
    $stats['low_stock_count'] = $stmt->fetch()['count'];
    
    // Recent activity (last 5 products added)
    $stmt = $db->prepare("SELECT name, created_at FROM products ORDER BY created_at DESC LIMIT 5");
    $stmt->execute();
    $stats['recent_products'] = $stmt->fetchAll();
    
    return $stats;
}

// Get dashboard statistics
try {
    $db = getDB();
    $dashboardStats = getDashboardStats($db);
    
    $totalProducts = $dashboardStats['total_products'];
    $productsByStatus = $dashboardStats['products_by_status'];
    $totalCategories = $dashboardStats['total_categories'];
    $totalServices = $dashboardStats['total_services'];
    $totalStockValue = $dashboardStats['total_stock_value'];
    $productsWithStock = $dashboardStats['products_with_stock'];
    $lowStockCount = $dashboardStats['low_stock_count'];
    $recentProducts = $dashboardStats['recent_products'];
    
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $totalProducts = $totalCategories = $totalServices = 0;
    $productsByStatus = [];
    $totalStockValue = 0;
    $productsWithStock = 0;
    $lowStockCount = 0;
    $recentProducts = [];
}
?>

<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Header -->
    <div class="top-header">
        <h1 class="page-title">Dashboard</h1>
        <div class="header-actions">
            <button class="btn btn-outline-primary btn-sm me-2" onclick="refreshDashboard()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
            <div class="user-avatar">
                <?= strtoupper(substr($admin['username'], 0, 1)) ?>
            </div>
        </div>
    </div>

    <!-- Content Area -->
    <div class="content-area">
        <!-- Welcome Message -->
        <div class="alert alert-primary alert-dismissible">
            <i class="fas fa-hand-wave me-2"></i>
            Selamat datang, <strong><?= htmlspecialchars($admin['username']) ?></strong>! 
            Ini adalah ringkasan sistem Akbar Photocopy.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid" id="statsContainer">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-menu">
                        <a href="products/" class="stat-link">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                </div>
                <div class="stat-number" id="totalProducts"><?= number_format($totalProducts) ?></div>
                <div class="stat-label">Total Produk</div>
                <div class="stat-footer">
                    <span class="stat-change positive">
                        <i class="fas fa-arrow-up"></i> Kelola Produk
                    </span>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-number" id="productsInStock">
                    <?php 
                    $inStock = 0;
                    foreach ($productsByStatus as $status) {
                        if ($status['status'] == 'in_stock') $inStock = $status['count'];
                    }
                    echo number_format($inStock);
                    ?>
                </div>
                <div class="stat-label">Produk Tersedia</div>
                <div class="stat-footer">
                    <span class="stat-change positive">
                        <i class="fas fa-check"></i> Ready Stock
                    </span>
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                <div class="stat-number" id="lowStockCount"><?= number_format($lowStockCount) ?></div>
                <div class="stat-label">Stok Rendah</div>
                <div class="stat-footer">
                    <span class="stat-change negative">
                        <i class="fas fa-arrow-down"></i> Perlu Perhatian
                    </span>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-icon info">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
                <div class="stat-number" id="totalStockValue"><?= formatPrice($totalStockValue) ?></div>
                <div class="stat-label">Nilai Total Stok</div>
                <div class="stat-footer">
                    <span class="stat-change positive">
                        <i class="fas fa-boxes"></i> <?= $productsWithStock ?> produk
                    </span>
                </div>
            </div>
        </div>

        <!-- Dashboard Content Grid -->
        <div class="dashboard-grid">

            <!-- Recent Activity -->
            <div class="dashboard-card full-width">
                <div class="card-header">
                    <h5 class="card-title">
                        <i class="fas fa-clock me-2"></i>Aktivitas Terbaru
                    </h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($recentProducts)): ?>
                        <div class="activity-list">
                            <?php foreach ($recentProducts as $product): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-plus-circle text-success"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-title"><?= htmlspecialchars($product['name']) ?></div>
                                        <div class="activity-time"><?= date('d/m/Y H:i', strtotime($product['created_at'])) ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-2x mb-3"></i>
                            <p>Belum ada aktivitas terbaru</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Low Stock Alert -->
            <div class="dashboard-card" id="lowStockCard" style="display: none;">
                <div class="card-header bg-warning text-dark">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-exclamation-triangle me-2"></i>Peringatan Stok Rendah
                    </h5>
                </div>
                <div class="card-body" id="lowStockContent">
                    <!-- Content will be loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Refresh dashboard data
function refreshDashboard() {
    fetch('index.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_stats'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateStatsDisplay(data.data);
            showAlert('success', '✅ Dashboard berhasil diperbarui');
        } else {
            showAlert('danger', '❌ Gagal memperbarui dashboard');
        }
    })
    .catch(error => {
        showAlert('danger', '❌ Error: ' + error.message);
    });
}

// Update stats display
function updateStatsDisplay(stats) {
    document.getElementById('totalProducts').textContent = new Intl.NumberFormat('id-ID').format(stats.total_products);
    
    let inStock = 0;
    stats.products_by_status.forEach(status => {
        if (status.status === 'in_stock') inStock = status.count;
    });
    document.getElementById('productsInStock').textContent = new Intl.NumberFormat('id-ID').format(inStock);
    
    document.getElementById('lowStockCount').textContent = new Intl.NumberFormat('id-ID').format(stats.low_stock_count);
    document.getElementById('totalStockValue').textContent = formatPrice(stats.total_stock_value);
}

// Check low stock products
function checkLowStock() {
    fetch('index.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=quick_stock_alert'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayLowStock(data.data);
        } else {
            showAlert('danger', '❌ Gagal mengambil data stok rendah');
        }
    })
    .catch(error => {
        showAlert('danger', '❌ Error: ' + error.message);
    });
}

// Display low stock products
function displayLowStock(products) {
    const lowStockCard = document.getElementById('lowStockCard');
    const lowStockContent = document.getElementById('lowStockContent');
    
    if (products.length === 0) {
        lowStockContent.innerHTML = `
            <div class="text-center text-success py-3">
                <i class="fas fa-check-circle fa-2x mb-2"></i>
                <p class="mb-0">Semua produk memiliki stok yang cukup!</p>
            </div>
        `;
    } else {
        let html = '<div class="list-group list-group-flush">';
        products.forEach(product => {
            html += `
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <span>${product.name}</span>
                    <span class="badge bg-warning text-dark">${product.stock} tersisa</span>
                </div>
            `;
        });
        html += '</div>';
        lowStockContent.innerHTML = html;
    }
    
    lowStockCard.style.display = 'block';
    lowStockCard.scrollIntoView({ behavior: 'smooth' });
}

// Show alert function
function showAlert(type, message) {
    // Remove existing alerts
    document.querySelectorAll('.temp-alert').forEach(alert => alert.remove());
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show temp-alert`;
    alertDiv.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px; max-width: 400px;';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    // Auto dismiss after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}

// Format price (simple client-side version)
function formatPrice(price) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(price);
}

// Auto-refresh every 5 minutes
setInterval(refreshDashboard, 5 * 60 * 1000);

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // F5 untuk refresh dashboard
    if (e.key === 'F5') {
        e.preventDefault();
        refreshDashboard();
    }
    
    // Ctrl+N untuk tambah produk
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        window.location.href = 'products/add.php';
    }
    
    // Ctrl+P untuk kelola produk
    if (e.ctrlKey && e.key === 'p') {
        e.preventDefault();
        window.location.href = 'products/';
    }
});

console.log('✅ Dashboard loaded with proper redirect handling');
</script>

<!-- Dashboard Styles -->
<style>
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
    border-left: 4px solid #007bff;
    transition: all 0.3s ease;
    position: relative;
}

.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
}

.stat-card.success { border-left-color: #28a745; }
.stat-card.warning { border-left-color: #ffc107; }
.stat-card.danger { border-left-color: #dc3545; }
.stat-card.info { border-left-color: #17a2b8; }

.stat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    color: white;
}

.stat-icon.primary { background: linear-gradient(135deg, #007bff, #0056b3); }
.stat-icon.success { background: linear-gradient(135deg, #28a745, #1e7e34); }
.stat-icon.warning { background: linear-gradient(135deg, #ffc107, #e0a800); }
.stat-icon.danger { background: linear-gradient(135deg, #dc3545, #c82333); }
.stat-icon.info { background: linear-gradient(135deg, #17a2b8, #138496); }

.stat-link {
    color: #6c757d;
    text-decoration: none;
    padding: 4px;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.stat-link:hover {
    color: #007bff;
    background: #f8f9fa;
}

.stat-number {
    font-size: 36px;
    font-weight: 700;
    color: #333;
    margin-bottom: 8px;
    line-height: 1;
}

.stat-label {
    color: #6c757d;
    font-size: 14px;
    font-weight: 500;
    margin-bottom: 12px;
}

.stat-footer {
    border-top: 1px solid #f1f3f4;
    padding-top: 12px;
}

.stat-change {
    font-size: 12px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 4px;
}

.stat-change.positive { color: #28a745; }
.stat-change.negative { color: #dc3545; }

.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.dashboard-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.dashboard-card.full-width {
    grid-column: 1 / -1;
}

.card-header {
    background: #f8f9fa;
    padding: 16px 20px;
    border-bottom: 1px solid #e9ecef;
}

.card-title {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: #333;
}

.card-body {
    padding: 20px;
}

.mini-stat {
    padding: 12px;
}

.mini-stat-number {
    font-size: 24px;
    font-weight: 700;
    color: #007bff;
    margin-bottom: 4px;
}

.mini-stat-label {
    font-size: 11px;
    color: #6c757d;
    text-transform: uppercase;
    font-weight: 500;
}

.activity-list {
    max-height: 300px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #f1f3f4;
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
}

.activity-content {
    flex: 1;
}

.activity-title {
    font-weight: 500;
    color: #333;
    margin-bottom: 2px;
}

.activity-time {
    font-size: 12px;
    color: #6c757d;
}

.temp-alert {
    animation: slideInRight 0.3s ease;
}

@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .dashboard-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-number {
        font-size: 28px;
    }
}
</style>

<?php 
$additional_scripts = "
// Dashboard initialization
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide welcome alert after 10 seconds
    setTimeout(() => {
        const welcomeAlert = document.querySelector('.alert-primary');
        if (welcomeAlert && !localStorage.getItem('dashboard_welcome_dismissed_' + new Date().toDateString())) {
            welcomeAlert.classList.add('fade');
            setTimeout(() => welcomeAlert.remove(), 300);
            localStorage.setItem('dashboard_welcome_dismissed_' + new Date().toDateString(), 'true');
        }
    }, 10000);
    
    console.log('Dashboard ready - Akbar Photocopy Admin');
});
";

include 'includes/footer.php'; 
?>
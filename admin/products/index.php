<?php
$page_title = "Kelola Produk";
require_once '../includes/header.php';

// Include functions.php untuk fungsi getDB(), formatPrice(), dll
$functions_path = dirname(__DIR__) . '/includes/functions.php';
if (file_exists($functions_path)) {
    require_once $functions_path;
} else {
    require_once '../../includes/functions.php';
}

// Get dashboard statistics
try {
    $db = getDB();
    
    // Count total products
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM products");
    $stmt->execute();
    $totalProducts = $stmt->fetch()['total'];
    
    // Count products by status
    $stmt = $db->prepare("SELECT status, COUNT(*) as count FROM products GROUP BY status");
    $stmt->execute();
    $productsByStatus = $stmt->fetchAll();
    
    // Count categories
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM categories WHERE status = 'active'");
    $stmt->execute();
    $totalCategories = $stmt->fetch()['total'];
    
    // Count services
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM services WHERE status = 'active'");
    $stmt->execute();
    $totalServices = $stmt->fetch()['total'];
    
    // Get recent products
    $stmt = $db->prepare("SELECT p.*, c.name as category_name FROM products p 
                          LEFT JOIN categories c ON p.category_id = c.id 
                          ORDER BY p.created_at DESC LIMIT 10");
    $stmt->execute();
    $recentProducts = $stmt->fetchAll();
    
    // Calculate total stock value (perbaikan)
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
    $totalStockValue = $stockData['total_value'] ?? 0;
    $productsWithStock = $stockData['products_with_stock'] ?? 0;
    
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $totalProducts = $totalCategories = $totalServices = 0;
    $recentProducts = [];
    $productsByStatus = [];
    $totalStockValue = 0;
}
?>

<?php include '../includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Header -->
    <div class="top-header">
        <h1 class="page-title">Kelola Produk</h1>
        <div class="header-actions">
            <a href="add.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Tambah Produk
            </a>
            <div class="user-avatar">
                <?= strtoupper(substr($admin['username'], 0, 1)) ?>
            </div>
        </div>
    </div>

    <!-- Content Area -->
    <div class="content-area">
        <!-- Welcome Message -->
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            <strong>Kelola Produk:</strong> 
            Anda dapat menambah, edit, atau menghapus produk dari halaman ini.
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-box"></i>
                    </div>
                </div>
                <div class="stat-number"><?= number_format($totalProducts) ?></div>
                <div class="stat-label">Total Produk</div>
                <div class="stat-change positive">
                    <i class="fas fa-arrow-up"></i> Aktif
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-number">
                    <?php 
                    $inStock = 0;
                    foreach ($productsByStatus as $status) {
                        if ($status['status'] == 'in_stock') $inStock = $status['count'];
                    }
                    echo $inStock;
                    ?>
                </div>
                <div class="stat-label">Produk Tersedia</div>
                <div class="stat-change positive">
                    <i class="fas fa-arrow-up"></i> Ready Stock
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                <div class="stat-number">
                    <?php 
                    $outOfStock = 0;
                    foreach ($productsByStatus as $status) {
                        if ($status['status'] == 'out_of_stock') $outOfStock = $status['count'];
                    }
                    echo $outOfStock;
                    ?>
                </div>
                <div class="stat-label">Stok Habis</div>
                <div class="stat-change negative">
                    <i class="fas fa-arrow-down"></i> Perlu Restock
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <div class="stat-icon info">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                </div>
                <div class="stat-number"><?= formatPrice($totalStockValue) ?></div>
                <div class="stat-label">Nilai Stok Tersedia</div>
                <div class="stat-change positive">
                    <i class="fas fa-boxes"></i> <?= $productsWithStock ?> produk berisi
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="products-table">
            <div class="table-header">
                <h3 class="table-title">Daftar Produk</h3>
                <div class="header-actions">
                    <div class="search-box me-3">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Cari produk..." id="quickSearch">
                    </div>
                    <a href="add.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Tambah Produk
                    </a>
                </div>
            </div>
            
            <?php if (!empty($recentProducts)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 300px;">PRODUK</th>
                                <th style="width: 120px;">KATEGORI</th>
                                <th style="width: 100px;">STATUS</th>
                                <th style="width: 80px;">STOK</th>
                                <th style="width: 140px;">HARGA</th>
                                <th style="width: 100px;">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentProducts as $product): ?>
                            <tr id="product-<?= $product['id'] ?>">
                                <td data-label="Produk">
                                    <div class="product-info d-flex align-items-center">
                                        <div class="product-image-container me-3">
                                            <img src="/<?= htmlspecialchars($product['image']) ?>" 
                                                 alt="<?= htmlspecialchars($product['name']) ?>" 
                                                 class="product-image">
                                        </div>
                                        <div class="product-details flex-grow-1">
                                            <h6 class="product-name mb-1"><?= htmlspecialchars($product['name']) ?></h6>
                                            <small class="product-description text-muted">
                                                <?= htmlspecialchars(substr($product['description'], 0, 80)) ?>...
                                            </small>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Kategori">
                                    <span class="badge bg-secondary">
                                        <?= htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori') ?>
                                    </span>
                                </td>
                                <td data-label="Status">
                                    <span class="status-badge status-<?= $product['status'] ?>">
                                        <?= getStatusText($product['status']) ?>
                                    </span>
                                </td>
                                <td data-label="Stok">
                                    <div class="stock-container">
                                        <input type="number" class="stock-input form-control form-control-sm" 
                                               value="<?= $product['stock'] ?>" 
                                               onchange="updateStock(<?= $product['id'] ?>, this.value)"
                                               min="0" style="width: 70px;">
                                    </div>
                                </td>
                                <td data-label="Harga">
                                    <div class="price-info">
                                        <?php if ($product['is_promo'] && $product['promo_price']): ?>
                                            <div class="price-original">
                                                <del class="text-muted small"><?= formatPrice($product['price']) ?></del>
                                            </div>
                                            <div class="price-promo">
                                                <strong class="text-success"><?= formatPrice($product['promo_price']) ?></strong>
                                            </div>
                                        <?php else: ?>
                                            <div class="price-normal">
                                                <strong><?= formatPrice($product['price']) ?></strong>
                                            </div>
                                        <?php endif; ?>
                                        <small class="text-muted d-block">per <?= $product['unit'] ?></small>
                                    </div>
                                </td>
                                <td data-label="Aksi">
                                    <div class="action-buttons">
                                        <button class="action-btn edit" onclick="editProduct(<?= $product['id'] ?>)" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="action-btn view" onclick="viewProduct(<?= $product['id'] ?>)" title="Lihat">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="action-btn delete" onclick="deleteProduct(<?= $product['id'] ?>)" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <h5>Belum ada produk</h5>
                    <p class="text-muted">Mulai dengan menambahkan produk pertama Anda</p>
                    <a href="add.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Tambah Produk Pertama
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Update stock function - MENGGUNAKAN ajax_handler.php
function updateStock(productId, newStock) {
    if (newStock < 0) {
        showAlert('danger', '❌ Stok tidak boleh negatif');
        return;
    }
    
    fetch('ajax_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=update_stock&product_id=${productId}&new_stock=${newStock}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', '✅ ' + data.message);
        } else {
            showAlert('danger', '❌ ' + data.message);
            // Reset input value jika error
            document.querySelector(`#product-${productId} .stock-input`).value = '';
        }
    })
    .catch(error => {
        showAlert('danger', '❌ Error: ' + error.message);
    });
}

// Delete product function - MENGGUNAKAN ajax_handler.php
function deleteProduct(productId) {
    if (!confirm('Yakin ingin menghapus produk ini? Tindakan ini tidak dapat dibatalkan!')) {
        return;
    }
    
    fetch('ajax_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=delete_product&product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Hapus row dari tabel dengan animasi
            const row = document.getElementById(`product-${productId}`);
            row.style.transition = 'opacity 0.3s ease';
            row.style.opacity = '0';
            setTimeout(() => {
                row.remove();
                showAlert('success', '✅ ' + data.message);
            }, 300);
        } else {
            showAlert('danger', '❌ ' + data.message);
        }
    })
    .catch(error => {
        showAlert('danger', '❌ Error: ' + error.message);
    });
}

// Edit product function
function editProduct(productId) {
    window.location.href = `edit.php?id=${productId}`;
}

// View product function
function viewProduct(productId) {
    window.open(`../view_product.php?id=${productId}`, '_blank');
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

// Quick search function
document.getElementById('quickSearch').addEventListener('input', function(e) {
    const searchTerm = e.target.value.toLowerCase();
    const rows = document.querySelectorAll('tbody tr');
    
    rows.forEach(row => {
        const productName = row.querySelector('.product-name').textContent.toLowerCase();
        const category = row.cells[1].textContent.toLowerCase();
        const description = row.querySelector('.product-description').textContent.toLowerCase();
        
        if (productName.includes(searchTerm) || 
            category.includes(searchTerm) || 
            description.includes(searchTerm)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl+N untuk tambah produk baru
    if (e.ctrlKey && e.key === 'n') {
        e.preventDefault();
        window.location.href = 'add.php';
    }
    
    // Focus search dengan Ctrl+F
    if (e.ctrlKey && e.key === 'f') {
        e.preventDefault();
        document.getElementById('quickSearch').focus();
    }
});

// Auto-refresh page setiap 5 menit untuk update data
setInterval(() => {
    console.log('Auto-refreshing data...');
    // Bisa diganti dengan AJAX reload jika perlu
}, 5 * 60 * 1000);

console.log('✅ Products page loaded with improved layout');
</script>

<!-- Enhanced CSS for better product layout -->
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
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    border-left: 4px solid #007bff;
    transition: transform 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-4px);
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

.stat-icon.primary { background: #007bff; }
.stat-icon.success { background: #28a745; }
.stat-icon.warning { background: #ffc107; }
.stat-icon.danger { background: #dc3545; }
.stat-icon.info { background: #17a2b8; }

.stat-number {
    font-size: 32px;
    font-weight: 700;
    color: #333;
    margin-bottom: 4px;
}

.stat-label {
    color: #6c757d;
    font-size: 14px;
    margin-bottom: 8px;
}

.stat-change {
    font-size: 12px;
    font-weight: 500;
}

.stat-change.positive { color: #28a745; }
.stat-change.negative { color: #dc3545; }

.products-table {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    overflow: hidden;
}

.table-header {
    padding: 20px 24px;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f8f9fa;
}

.table-title {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
    color: #333;
}

.header-actions {
    display: flex;
    align-items: center;
}

.search-box {
    position: relative;
}

.search-box i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    z-index: 2;
}

.search-box input {
    padding-left: 40px;
    border: 1px solid #ddd;
    border-radius: 6px;
    padding: 8px 12px 8px 40px;
    width: 250px;
    font-size: 14px;
}

/* Enhanced Product Info Layout */
.product-info {
    display: flex;
    align-items: center;
    min-height: 60px;
}

.product-image-container {
    flex-shrink: 0;
    width: 60px;
    height: 60px;
    border-radius: 8px;
    overflow: hidden;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
}

.product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.product-image:hover {
    transform: scale(1.05);
}

.product-details {
    min-width: 0; /* Allow text to wrap */
}

.product-name {
    font-weight: 600;
    color: #333;
    margin: 0;
    font-size: 14px;
    line-height: 1.3;
    word-wrap: break-word;
}

.product-description {
    font-size: 12px;
    color: #6c757d;
    line-height: 1.4;
    display: block;
    word-wrap: break-word;
    margin-top: 4px;
}

/* Status Badge */
.status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.status-in_stock {
    background: #d4edda;
    color: #155724;
}

.status-out_of_stock {
    background: #f8d7da;
    color: #721c24;
}

.status-coming_soon {
    background: #fff3cd;
    color: #856404;
}

/* Stock Input */
.stock-container {
    display: flex;
    align-items: center;
}

.stock-input {
    width: 70px !important;
    padding: 4px 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 12px;
    text-align: center;
    transition: all 0.3s ease;
}

.stock-input:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
}

/* Price Info */
.price-info {
    text-align: right;
}

.price-normal strong,
.price-promo strong {
    font-size: 14px;
    display: block;
}

.price-original {
    margin-bottom: 2px;
}

.price-original del {
    font-size: 11px;
}

/* Action Buttons */
.action-buttons {
    display: flex;
    gap: 4px;
    justify-content: center;
}

.action-btn {
    background: none;
    border: none;
    padding: 6px 8px;
    border-radius: 4px;
    color: #6c757d;
    cursor: pointer;
    transition: all 0.3s ease;
    font-size: 12px;
}

.action-btn:hover {
    background: #f8f9fa;
    transform: translateY(-1px);
}

.action-btn.edit:hover {
    color: #007bff;
    background: #e3f2fd;
}

.action-btn.view:hover {
    color: #28a745;
    background: #e8f5e9;
}

.action-btn.delete:hover {
    color: #dc3545;
    background: #ffebee;
}

/* Table Enhancements */
.table {
    margin: 0;
    font-size: 14px;
}

.table thead th {
    background: #f8f9fa;
    border: none;
    padding: 16px 12px;
    font-weight: 600;
    color: #495057;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #e9ecef;
}

.table tbody td {
    padding: 12px;
    border-top: 1px solid #f1f3f4;
    vertical-align: middle;
}

.table tbody tr:hover {
    background-color: #f8f9fa;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: #6c757d;
}

.empty-icon {
    font-size: 48px;
    color: #dee2e6;
    margin-bottom: 20px;
}

.empty-state h5 {
    color: #495057;
    margin-bottom: 10px;
}

/* Alert Animation */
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

/* Enhanced Mobile Responsive Design */
@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }
    
    .stat-card {
        padding: 16px;
    }
    
    .stat-number {
        font-size: 24px;
    }
    
    .table-header {
        flex-direction: row !important;
        justify-content: space-between;
        align-items: center;
        padding: 16px;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .table-title {
        flex: 1;
        min-width: 120px;
    }
    
    .header-actions {
        flex-direction: row !important;
        align-items: center;
        gap: 10px;
        flex-wrap: nowrap;
    }
    
    .search-box {
        flex: 1;
        max-width: 200px;
    }
    
    .search-box input {
        width: 100%;
        font-size: 14px;
    }
    
    .btn-primary {
        flex-shrink: 0;
        white-space: nowrap;
    }
}

@media (max-width: 576px) {
    .content-area {
        padding: 12px;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    
    .stat-card {
        padding: 12px;
    }
    
    .stat-number {
        font-size: 20px;
    }
    
    .stat-label {
        font-size: 12px;
    }
    
    .products-table {
        border-radius: 8px;
        margin-top: 20px;
    }
    
    .table-header {
        flex-direction: column !important;
        align-items: stretch !important;
        gap: 15px !important;
        padding: 12px;
    }
    
    .table-title {
        font-size: 16px;
        text-align: center;
    }
    
    .header-actions {
        flex-direction: row !important;
        justify-content: space-between !important;
        align-items: center !important;
        gap: 10px !important;
    }
    
    .search-box {
        flex: 1 !important;
        max-width: none !important;
    }
    
    .search-box input {
        font-size: 16px; /* Prevent zoom on iOS */
    }
    
    .btn-primary {
        flex-shrink: 0 !important;
        padding: 8px 12px !important;
        font-size: 14px !important;
    }
    
    /* Mobile Card Layout for Table */
    .table-responsive {
        overflow: visible;
    }
    
    .table thead {
        display: none;
    }
    
    .table tbody tr {
        display: block;
        border: 1px solid #e9ecef;
        margin-bottom: 15px;
        border-radius: 12px;
        padding: 0;
        background: white;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        overflow: hidden;
    }
    
    .table tbody tr:hover {
        background: white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
    }
    
    .table tbody td {
        display: block;
        border: none;
        padding: 12px 16px;
        text-align: left !important;
        border-bottom: 1px solid #f8f9fa;
    }
    
    .table tbody td:last-child {
        border-bottom: none;
    }
    
    .table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: #495057;
        display: block;
        margin-bottom: 6px;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    /* Mobile Product Info Layout */
    .table tbody td[data-label="Produk"] {
        background: #f8f9fa;
        padding: 16px;
    }
    
    .table tbody td[data-label="Produk"]::before {
        display: none;
    }
    
    .product-info {
        flex-direction: row !important;
        align-items: center !important;
        gap: 12px !important;
    }
    
    .product-image-container {
        width: 60px !important;
        height: 60px !important;
        flex-shrink: 0;
    }
    
    .product-details {
        flex: 1;
        width: auto !important;
    }
    
    .product-name {
        font-size: 16px !important;
        margin-bottom: 4px !important;
    }
    
    .product-description {
        font-size: 12px !important;
        line-height: 1.4 !important;
    }
    
    /* Mobile Status and Badge Layout */
    .table tbody td[data-label="Kategori"],
    .table tbody td[data-label="Status"] {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .table tbody td[data-label="Kategori"]::before,
    .table tbody td[data-label="Status"]::before {
        margin-bottom: 0;
        margin-right: 10px;
    }
    
    /* Mobile Stock Input */
    .table tbody td[data-label="Stok"] {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .table tbody td[data-label="Stok"]::before {
        margin-bottom: 0;
        margin-right: 10px;
    }
    
    .stock-input {
        width: 80px !important;
        margin-left: auto;
    }
    
    /* Mobile Price Layout */
    .table tbody td[data-label="Harga"] {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    
    .table tbody td[data-label="Harga"]::before {
        margin-bottom: 0;
        margin-right: 10px;
    }
    
    .price-info {
        text-align: right !important;
        margin-left: auto;
    }
    
    /* Mobile Action Buttons */
    .table tbody td[data-label="Aksi"] {
        background: #f8f9fa;
        text-align: center;
        padding: 16px;
    }
    
    .table tbody td[data-label="Aksi"]::before {
        text-align: center;
        margin-bottom: 10px;
    }
    
    .action-buttons {
        flex-direction: row !important;
        justify-content: center;
        gap: 12px !important;
    }
    
    .action-btn {
        padding: 10px 12px !important;
        border-radius: 8px !important;
        font-size: 14px !important;
        min-width: 44px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .action-btn.edit {
        background: #e3f2fd !important;
        color: #1976d2 !important;
    }
    
    .action-btn.view {
        background: #e8f5e9 !important;
        color: #388e3c !important;
    }
    
    .action-btn.delete {
        background: #ffebee !important;
        color: #d32f2f !important;
    }
    
    /* Empty State Mobile */
    .empty-state {
        padding: 40px 20px;
    }
    
    .empty-icon {
        font-size: 36px;
    }
    
    .empty-state h5 {
        font-size: 18px;
    }
}

/* Extra small devices */
@media (max-width: 375px) {
    .stats-grid {
        gap: 10px;
    }
    
    .stat-card {
        padding: 10px;
    }
    
    .stat-number {
        font-size: 18px;
    }
    
    .product-image-container {
        width: 50px !important;
        height: 50px !important;
    }
    
    .product-name {
        font-size: 14px !important;
    }
    
    .action-buttons {
        gap: 8px !important;
    }
    
    .action-btn {
        min-width: 40px !important;
        height: 40px !important;
        padding: 8px !important;
    }
    
    .header-actions {
        flex-direction: column !important;
        gap: 8px !important;
    }
    
    .search-box {
        order: 1;
    }
    
    .btn-primary {
        order: 2;
        width: 100% !important;
        justify-content: center !important;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
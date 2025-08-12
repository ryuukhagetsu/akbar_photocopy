<?php
/**
 * Delete Product Handler
 * Handle product deletion with confirmation
 */

require_once '../includes/auth.php';
require_once '../../includes/functions.php';

// Require admin login
requireAdminLogin();

// Get product ID
$product_id = intval($_GET['id'] ?? $_POST['id'] ?? 0);

if ($product_id <= 0) {
    header('Location: index.php?error=invalid_id');
    exit();
}

// Get product info before deletion
try {
    $product = getProductById($product_id);
    if (!$product) {
        header('Location: index.php?error=product_not_found');
        exit();
    }
} catch (Exception $e) {
    header('Location: index.php?error=database_error');
    exit();
}

// Handle deletion confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    try {
        $db = getDB();
        
        // Delete the product
        $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
        $stmt->bindParam(':id', $product_id);
        $stmt->execute();
        
        // Log the activity
        logAdminActivity('DELETE_PRODUCT', "Deleted product: {$product['name']} (ID: $product_id)");
        
        // Redirect with success message
        header('Location: index.php?success=product_deleted&name=' . urlencode($product['name']));
        exit();
        
    } catch (PDOException $e) {
        error_log("Delete product error: " . $e->getMessage());
        header('Location: index.php?error=delete_failed');
        exit();
    }
}

// If not POST request, show confirmation page
$page_title = "Hapus Produk";
require_once '../includes/header.php';
?>

<?php include '../includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Header -->
    <div class="top-header">
        <h1 class="page-title">Hapus Produk</h1>
        <div class="header-actions">
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
            <div class="user-avatar">
                <?= strtoupper(substr($admin['username'], 0, 1)) ?>
            </div>
        </div>
    </div>

    <!-- Content Area -->
    <div class="content-area">
        <!-- Warning Alert -->
        <div class="alert alert-danger">
            <h5><i class="fas fa-exclamation-triangle me-2"></i>Peringatan!</h5>
            <p class="mb-0">Anda akan menghapus produk secara permanen. Aksi ini tidak dapat dibatalkan.</p>
        </div>

        <!-- Product Info to Delete -->
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="form-card">
                    <div class="form-header bg-danger text-white">
                        <h5 class="mb-0">Konfirmasi Penghapusan Produk</h5>
                    </div>
                    <div class="form-body">
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <img src="<?= htmlspecialchars($product['image']) ?>" 
                                     alt="<?= htmlspecialchars($product['name']) ?>" 
                                     class="img-fluid rounded mb-3"
                                     style="max-height: 200px;"
                                     onerror="this.src='https://via.placeholder.com/200x200?text=No+Image'">
                            </div>
                            <div class="col-md-8">
                                <table class="table table-borderless">
                                    <tr>
                                        <td class="fw-bold">ID Produk:</td>
                                        <td>#<?= $product['id'] ?></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Nama Produk:</td>
                                        <td><?= htmlspecialchars($product['name']) ?></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Kategori:</td>
                                        <td><?= htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori') ?></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Harga:</td>
                                        <td><?= formatPrice($product['price']) ?></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Stok:</td>
                                        <td><?= $product['stock'] ?> <?= htmlspecialchars($product['unit']) ?></td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Status:</td>
                                        <td>
                                            <span class="status-badge status-<?= $product['status'] ?>">
                                                <?= getStatusText($product['status']) ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Fitur:</td>
                                        <td>
                                            <?php if ($product['is_featured']): ?>
                                                <span class="badge bg-warning me-1">Unggulan</span>
                                            <?php endif; ?>
                                            <?php if ($product['is_bestseller']): ?>
                                                <span class="badge bg-danger me-1">Terlaris</span>
                                            <?php endif; ?>
                                            <?php if ($product['is_promo']): ?>
                                                <span class="badge bg-success me-1">Promo</span>
                                            <?php endif; ?>
                                            <?php if (!$product['is_featured'] && !$product['is_bestseller'] && !$product['is_promo']): ?>
                                                <span class="text-muted">Tidak ada</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="fw-bold">Dibuat:</td>
                                        <td><?= date('d M Y H:i', strtotime($product['created_at'])) ?></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <hr>
                        
                        <!-- Confirmation Form -->
                        <form method="POST" id="deleteForm">
                            <input type="hidden" name="id" value="<?= $product['id'] ?>">
                            
                            <div class="alert alert-warning">
                                <h6><i class="fas fa-info-circle me-2"></i>Yang akan terjadi:</h6>
                                <ul class="mb-0">
                                    <li>Produk akan dihapus secara permanen dari database</li>
                                    <li>Data tidak dapat dipulihkan setelah dihapus</li>
                                    <li>Produk akan hilang dari website utama</li>
                                    <li>Aktivitas ini akan dicatat dalam log admin</li>
                                </ul>
                            </div>
                            
                            <div class="form-group">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="confirmCheck" required>
                                    <label class="form-check-label" for="confirmCheck">
                                        <strong>Saya memahami konsekuensi dan yakin ingin menghapus produk ini</strong>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Ketik nama produk untuk konfirmasi:</label>
                                <input type="text" class="form-control" id="confirmName" 
                                       placeholder="<?= htmlspecialchars($product['name']) ?>" required>
                                <small class="form-text text-muted">
                                    Ketik: <strong><?= htmlspecialchars($product['name']) ?></strong>
                                </small>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mt-4">
                                <div>
                                    <a href="index.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Batal
                                    </a>
                                    <a href="edit.php?id=<?= $product['id'] ?>" class="btn btn-outline-primary">
                                        <i class="fas fa-edit me-2"></i>Edit Saja
                                    </a>
                                </div>
                                <div>
                                    <button type="submit" name="confirm_delete" class="btn btn-danger" id="deleteBtn" disabled>
                                        <i class="fas fa-trash me-2"></i>Ya, Hapus Produk
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const confirmCheck = document.getElementById('confirmCheck');
    const confirmName = document.getElementById('confirmName');
    const deleteBtn = document.getElementById('deleteBtn');
    const expectedName = <?= json_encode($product['name']) ?>;
    
    function checkFormValidity() {
        const isChecked = confirmCheck.checked;
        const isNameMatch = confirmName.value.trim() === expectedName;
        
        deleteBtn.disabled = !(isChecked && isNameMatch);
        
        if (isNameMatch) {
            confirmName.classList.remove('is-invalid');
            confirmName.classList.add('is-valid');
        } else if (confirmName.value.trim() !== '') {
            confirmName.classList.remove('is-valid');
            confirmName.classList.add('is-invalid');
        } else {
            confirmName.classList.remove('is-valid', 'is-invalid');
        }
    }
    
    confirmCheck.addEventListener('change', checkFormValidity);
    confirmName.addEventListener('input', checkFormValidity);
    
    // Form submission with final confirmation
    document.getElementById('deleteForm').addEventListener('submit', function(e) {
        if (!confirm('TERAKHIR: Yakin 100% ingin menghapus produk ini? Aksi ini TIDAK BISA DIBATALKAN!')) {
            e.preventDefault();
            return;
        }
        
        // Show loading state
        deleteBtn.disabled = true;
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Menghapus...';
    });
});

// Prevent accidental page close
window.addEventListener('beforeunload', function(e) {
    e.preventDefault();
    e.returnValue = 'Anda berada di halaman penghapusan produk. Yakin ingin keluar?';
});
</script>

<?php 
$additional_scripts = "
// Additional security
document.addEventListener('contextmenu', function(e) {
    e.preventDefault();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'F12' || (e.ctrlKey && e.shiftKey && e.key === 'I')) {
        e.preventDefault();
    }
});
";

include '../includes/footer.php'; 
?>
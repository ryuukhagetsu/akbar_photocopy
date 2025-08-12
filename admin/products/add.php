<?php
require_once '../includes/header.php';
require_once '../../includes/functions.php';
$page_title = "Tambah Produk";

// Include auth first - path yang benar ke root includes


// Require admin login
requireAdminLogin();

// Get current admin
$admin = getCurrentAdmin();



// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$errors = [];
$success_message = '';
$form_data = [];

// Get categories for dropdown
try {
    $categories = getAllCategories();
} catch (Exception $e) {
    $categories = [];
    $errors[] = "Error loading categories: " . $e->getMessage();
}

// Handle file upload
function uploadImage($file) {
    $upload_dir = dirname(__DIR__, 2) . '/assets/images/';
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    // Create upload directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            throw new Exception("Failed to create upload directory");
        }
    }
    
    // Check if file was uploaded
    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new Exception("File terlalu besar. Maksimal 5MB");
            case UPLOAD_ERR_PARTIAL:
                throw new Exception("Upload tidak lengkap");
            case UPLOAD_ERR_NO_FILE:
                throw new Exception("Tidak ada file yang dipilih");
            default:
                throw new Exception("Error upload: " . $file['error']);
        }
    }
    
    // Validate file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $allowed_types)) {
        throw new Exception("Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP");
    }
    
    // Validate file size
    if ($file['size'] > $max_size) {
        throw new Exception("File terlalu besar. Maksimal 5MB");
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'product_' . time() . '_' . random_int(1000, 9999) . '.' . strtolower($extension);
    $filepath = $upload_dir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception("Gagal menyimpan file");
    }
    
    // Return relative path for database
    return 'assets/images/' . $filename;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Store form data for repopulation
        $form_data = $_POST;
        
        // Validate inputs with clear messages
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category_id_input = $_POST['category_id'] ?? '';
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $unit = trim($_POST['unit'] ?? 'pcs');
        $status = $_POST['status'] ?? 'in_stock';
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $is_bestseller = isset($_POST['is_bestseller']) ? 1 : 0;
        $is_promo = isset($_POST['is_promo']) ? 1 : 0;
        $promo_price = $is_promo ? floatval($_POST['promo_price'] ?? 0) : null;
        
        // Category validation (optional field)
        $category_id = null;
        if (!empty($category_id_input) && $category_id_input !== '0') {
            $temp_category_id = intval($category_id_input);
            if ($temp_category_id > 0) {
                try {
                    $db = getDB();
                    $stmt = $db->prepare("SELECT id FROM categories WHERE id = :id AND status = 'active'");
                    $stmt->bindParam(':id', $temp_category_id, PDO::PARAM_INT);
                    $stmt->execute();
                    
                    if ($stmt->fetch()) {
                        $category_id = $temp_category_id;
                    } else {
                        $errors[] = "⚠️ Kategori yang dipilih tidak valid";
                    }
                } catch (PDOException $e) {
                    $errors[] = "❌ Error validating category: " . $e->getMessage();
                }
            }
        }
        
        // Required field validations with clear messages
        if (empty($name)) {
            $errors[] = "📝 Nama produk wajib diisi";
        } elseif (strlen($name) < 3) {
            $errors[] = "📝 Nama produk minimal 3 karakter";
        }
        
        if (empty($description)) {
            $errors[] = "📄 Deskripsi produk wajib diisi";
        } elseif (strlen($description) < 10) {
            $errors[] = "📄 Deskripsi minimal 10 karakter";
        }
        
        if ($price <= 0) {
            $errors[] = "💰 Harga harus lebih dari 0";
        } elseif ($price > 999999999) {
            $errors[] = "💰 Harga terlalu besar (maksimal 999,999,999)";
        }
        
        if ($stock < 0) {
            $errors[] = "📦 Stok tidak boleh negatif";
        } elseif ($stock > 999999) {
            $errors[] = "📦 Stok terlalu besar (maksimal 999,999)";
        }
        
        // Image upload validation
        $image_path = '';
        if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = "🖼️ Gambar produk wajib dipilih";
        } else {
            try {
                $image_path = uploadImage($_FILES['image']);
            } catch (Exception $e) {
                $errors[] = "🖼️ " . $e->getMessage();
            }
        }
        
        if ($is_promo && ($promo_price <= 0 || $promo_price >= $price)) {
            $errors[] = "🏷️ Harga promo harus lebih dari 0 dan lebih kecil dari harga normal";
        }
        
        $valid_statuses = ['in_stock', 'out_of_stock', 'coming_soon'];
        if (!in_array($status, $valid_statuses)) {
            $errors[] = "📋 Status produk tidak valid";
        }
        
        // If no errors, save to database
        if (empty($errors)) {
            try {
                $db = getDB();
                
                $sql = "INSERT INTO products (name, description, category_id, price, stock, unit, status, image, is_featured, is_bestseller, is_promo, promo_price, created_at) 
                        VALUES (:name, :description, :category_id, :price, :stock, :unit, :status, :image, :is_featured, :is_bestseller, :is_promo, :promo_price, NOW())";
                
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                
                if ($category_id === null) {
                    $stmt->bindValue(':category_id', null, PDO::PARAM_NULL);
                } else {
                    $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
                }
                
                $stmt->bindParam(':price', $price);
                $stmt->bindParam(':stock', $stock);
                $stmt->bindParam(':unit', $unit);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':image', $image_path);
                $stmt->bindParam(':is_featured', $is_featured, PDO::PARAM_INT);
                $stmt->bindParam(':is_bestseller', $is_bestseller, PDO::PARAM_INT);
                $stmt->bindParam(':is_promo', $is_promo, PDO::PARAM_INT);
                
                if ($promo_price !== null) {
                    $stmt->bindParam(':promo_price', $promo_price);
                } else {
                    $stmt->bindValue(':promo_price', null, PDO::PARAM_NULL);
                }
                
                $stmt->execute();
                
                $product_id = $db->lastInsertId();
                
                logAdminActivity('ADD_PRODUCT', "Added product: $name (ID: $product_id)");
                
                $success_message = "✅ Produk berhasil ditambahkan!";
                $form_data = []; // Clear form after success
                
            } catch (PDOException $e) {
                $errors[] = "❌ Database error: " . $e->getMessage();
                error_log("Add product error: " . $e->getMessage());
                
                // Delete uploaded image if database insert failed
                if (!empty($image_path) && file_exists(dirname(__DIR__, 2) . '/' . $image_path)) {
                    unlink(dirname(__DIR__, 2) . '/' . $image_path);
                }
            }
        }
        
    } catch (Exception $e) {
        $errors[] = "❌ System error: " . $e->getMessage();
        error_log("Add product system error: " . $e->getMessage());
    }
}
?>

<?php include '../includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Header -->
    <div class="top-header">
        <h1 class="page-title">Tambah Produk Baru</h1>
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
        <!-- Required Fields Info -->
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            <strong>Panduan Pengisian:</strong> 
            Field dengan tanda <span class="text-danger">*</span> wajib diisi. 
            Field lainnya bersifat opsional dan dapat diisi sesuai kebutuhan.
        </div>

        <!-- Alert Messages -->
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <h6><i class="fas fa-exclamation-triangle me-2"></i>Mohon perbaiki kesalahan berikut:</h6>
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success_message) ?>
                <div class="mt-2">
                    <a href="index.php" class="btn btn-sm btn-outline-success me-2">Lihat Daftar Produk</a>
                    <button class="btn btn-sm btn-success" onclick="resetForm()">Tambah Produk Lagi</button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Product Form -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="form-card">
                    <div class="form-header">
                        <h5 class="mb-0">
                            <i class="fas fa-plus-circle me-2"></i>Informasi Produk
                        </h5>
                        <small class="text-muted">
                            Field bertanda <span class="text-danger">*</span> wajib diisi
                        </small>
                    </div>
                    <div class="form-body">
                        <form method="POST" id="addProductForm" enctype="multipart/form-data" novalidate>
                            <div class="row">
                                <!-- Basic Information -->
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-tag me-1"></i>Nama Produk 
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control" name="name" 
                                               value="<?= htmlspecialchars($form_data['name'] ?? '') ?>" 
                                               placeholder="Contoh: Kertas A4 80gsm, Pulpen Joyko, dll"
                                               required minlength="3" maxlength="200"
                                               data-field="Nama Produk">
                                        <div class="invalid-feedback"></div>
                                        <small class="form-text text-muted">Minimal 3 karakter, maksimal 200 karakter</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-align-left me-1"></i>Deskripsi Produk 
                                            <span class="text-danger">*</span>
                                        </label>
                                        <textarea class="form-control" name="description" rows="4" 
                                                  placeholder="Deskripsikan produk secara detail: spesifikasi, kegunaan, kualitas, dll"
                                                  required minlength="10" maxlength="1000"
                                                  data-field="Deskripsi"><?= htmlspecialchars($form_data['description'] ?? '') ?></textarea>
                                        <div class="invalid-feedback"></div>
                                        <small class="form-text text-muted">
                                            <span id="descCount">0</span>/1000 karakter (minimal 10)
                                        </small>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="form-label">
                                                    <i class="fas fa-folder me-1"></i>Kategori 
                                                    <small class="text-muted">(Opsional)</small>
                                                </label>
                                                <select class="form-control" name="category_id" id="categorySelect">
                                                    <option value="">-- Tanpa Kategori --</option>
                                                    <?php foreach ($categories as $category): ?>
                                                        <option value="<?= $category['id'] ?>" 
                                                                <?= (isset($form_data['category_id']) && $form_data['category_id'] == $category['id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($category['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <small class="form-text text-muted">
                                                    Produk tanpa kategori akan tetap tersimpan
                                                </small>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="form-label">
                                                    <i class="fas fa-traffic-light me-1"></i>Status Produk 
                                                    <span class="text-danger">*</span>
                                                </label>
                                                <select class="form-control" name="status" required data-field="Status">
                                                    <option value="in_stock" <?= ($form_data['status'] ?? 'in_stock') === 'in_stock' ? 'selected' : '' ?>>
                                                        🟢 Tersedia
                                                    </option>
                                                    <option value="out_of_stock" <?= ($form_data['status'] ?? '') === 'out_of_stock' ? 'selected' : '' ?>>
                                                        🔴 Habis
                                                    </option>
                                                    <option value="coming_soon" <?= ($form_data['status'] ?? '') === 'coming_soon' ? 'selected' : '' ?>>
                                                        🟡 Segera Hadir
                                                    </option>
                                                </select>
                                                <div class="invalid-feedback"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Image Preview -->
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-image me-1"></i>Preview Gambar
                                        </label>
                                        <div class="text-center">
                                            <img id="imagePreview" 
                                                 src="https://via.placeholder.com/300x200?text=Preview+Gambar" 
                                                 alt="Preview" 
                                                 class="img-fluid rounded"
                                                 style="max-height: 200px; border: 2px dashed #ddd; cursor: pointer;"
                                                 onclick="document.getElementById('imageFile').click()">
                                        </div>
                                        <small class="text-muted d-block text-center mt-1">
                                            Klik gambar untuk pilih file
                                        </small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Price and Stock -->
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-money-bill me-1"></i>Harga 
                                            <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" class="form-control" name="price" 
                                                   value="<?= htmlspecialchars($form_data['price'] ?? '') ?>" 
                                                   min="1" max="999999999" step="1" placeholder="10000"
                                                   required data-field="Harga">
                                        </div>
                                        <div class="invalid-feedback"></div>
                                        <small class="form-text text-muted">Harga dalam Rupiah</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-boxes me-1"></i>Stok 
                                            <span class="text-danger">*</span>
                                        </label>
                                        <input type="number" class="form-control" name="stock" 
                                               value="<?= htmlspecialchars($form_data['stock'] ?? '') ?>" 
                                               min="0" max="999999" placeholder="100"
                                               required data-field="Stok">
                                        <div class="invalid-feedback"></div>
                                        <small class="form-text text-muted">Jumlah stok tersedia</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-ruler me-1"></i>Satuan
                                        </label>
                                        <select class="form-control" name="unit">
                                            <option value="pcs" <?= ($form_data['unit'] ?? 'pcs') === 'pcs' ? 'selected' : '' ?>>Pcs (Buah)</option>
                                            <option value="pack" <?= ($form_data['unit'] ?? '') === 'pack' ? 'selected' : '' ?>>Pack (Kemasan)</option>
                                            <option value="box" <?= ($form_data['unit'] ?? '') === 'box' ? 'selected' : '' ?>>Box (Kotak)</option>
                                            <option value="rim" <?= ($form_data['unit'] ?? '') === 'rim' ? 'selected' : '' ?>>Rim</option>
                                            <option value="lembar" <?= ($form_data['unit'] ?? '') === 'lembar' ? 'selected' : '' ?>>Lembar</option>
                                            <option value="set" <?= ($form_data['unit'] ?? '') === 'set' ? 'selected' : '' ?>>Set</option>
                                        </select>
                                        <small class="form-text text-muted">Unit satuan produk</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-percent me-1"></i>Harga Promo
                                            <small class="text-muted">(Opsional)</small>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" class="form-control" name="promo_price" 
                                                   value="<?= htmlspecialchars($form_data['promo_price'] ?? '') ?>" 
                                                   min="1" step="1" placeholder="8000" id="promoPrice">
                                        </div>
                                        <div class="invalid-feedback"></div>
                                        <small class="form-text text-muted">Harus lebih kecil dari harga normal</small>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Image Upload -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-upload me-1"></i>Upload Gambar Produk 
                                    <span class="text-danger">*</span>
                                </label>
                                <input type="file" class="form-control" name="image" 
                                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" 
                                       id="imageFile" required data-field="Gambar Produk">
                                <div class="invalid-feedback"></div>
                                <small class="form-text text-muted">
                                    Format: JPG, PNG, GIF, WebP. Maksimal 5MB
                                    <span class="text-info ms-2">
                                        <i class="fas fa-lightbulb"></i> Tip: Gunakan gambar dengan rasio 4:3 untuk hasil terbaik
                                    </span>
                                </small>
                            </div>
                            
                            <!-- Product Features -->
                            <div class="form-group">
                                <label class="form-label">
                                    <i class="fas fa-star me-1"></i>Fitur Produk 
                                    <small class="text-muted">(Opsional)</small>
                                </label>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_featured" 
                                                   id="is_featured" <?= ($form_data['is_featured'] ?? 0) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="is_featured">
                                                <i class="fas fa-star text-warning me-1"></i>Produk Unggulan
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_bestseller" 
                                                   id="is_bestseller" <?= ($form_data['is_bestseller'] ?? 0) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="is_bestseller">
                                                <i class="fas fa-fire text-danger me-1"></i>Terlaris
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="is_promo" 
                                                   id="is_promo" <?= ($form_data['is_promo'] ?? 0) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="is_promo">
                                                <i class="fas fa-percent text-success me-1"></i>Sedang Promo
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <small class="form-text text-muted">
                                    Fitur-fitur ini akan membantu produk lebih mudah ditemukan
                                </small>
                            </div>
                            
                            <!-- Form Actions -->
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-muted">
                                        <i class="fas fa-keyboard me-1"></i>
                                        Tips: Tekan <kbd>Ctrl+S</kbd> untuk simpan cepat
                                    </span>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-outline-secondary me-2" onclick="resetForm()">
                                        <i class="fas fa-undo me-2"></i>Reset
                                    </button>
                                    <button type="button" class="btn btn-outline-info me-2" onclick="previewProduct()">
                                        <i class="fas fa-eye me-2"></i>Preview
                                    </button>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="fas fa-save me-2"></i>Simpan Produk
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Help Sidebar -->
            <div class="col-md-4">
                <div class="form-card">
                    <div class="form-header">
                        <h6 class="mb-0">
                            <i class="fas fa-question-circle me-2"></i>Bantuan Pengisian
                        </h6>
                    </div>
                    <div class="form-body">
                        <div class="help-item mb-3">
                            <h6 class="text-primary">📝 Nama Produk</h6>
                            <p class="text-muted mb-1">Gunakan nama yang jelas dan mudah dicari</p>
                            <small class="text-success">✓ Contoh: "Kertas A4 80gsm"</small><br>
                            <small class="text-danger">✗ Hindari: "Kertas"</small>
                        </div>
                        
                        <div class="help-item mb-3">
                            <h6 class="text-primary">💰 Harga</h6>
                            <p class="text-muted mb-1">Masukkan harga dalam Rupiah tanpa titik</p>
                            <small class="text-success">✓ Contoh: 15000 (untuk Rp 15.000)</small>
                        </div>
                        
                        <div class="help-item mb-3">
                            <h6 class="text-primary">🖼️ Gambar</h6>
                            <p class="text-muted mb-1">Upload gambar berkualitas baik</p>
                            <small class="text-info">💡 Tip: Gunakan rasio 4:3 untuk hasil optimal</small>
                        </div>
                        
                        <div class="help-item">
                            <h6 class="text-primary">🏷️ Promo</h6>
                            <p class="text-muted mb-1">Centang "Sedang Promo" jika ada diskon</p>
                            <small class="text-warning">⚠️ Harga promo harus lebih kecil dari harga normal</small>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="form-card mt-3">
                    <div class="form-header">
                        <h6 class="mb-0">
                            <i class="fas fa-zap me-2"></i>Aksi Cepat
                        </h6>
                    </div>
                    <div class="form-body">
                        <div class="d-grid gap-2">
                            <button class="btn btn-sm btn-outline-primary" onclick="fillSample()">
                                <i class="fas fa-magic me-1"></i>Isi Contoh Data
                            </button>
                            <button class="btn btn-sm btn-outline-info" onclick="validateAllFields()">
                                <i class="fas fa-check-circle me-1"></i>Cek Validasi
                            </button>
                            <button class="btn btn-sm btn-outline-warning" onclick="saveDraft()">
                                <i class="fas fa-save me-1"></i>Simpan Draft
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-eye me-2"></i>Preview Produk
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <img id="previewImage" src="" alt="Preview" class="img-fluid rounded">
                    </div>
                    <div class="col-md-6">
                        <h4 id="previewName"></h4>
                        <p class="text-muted" id="previewDescription"></p>
                        <div class="mb-3">
                            <span class="badge bg-secondary" id="previewCategory"></span>
                            <span class="status-badge" id="previewStatus"></span>
                        </div>
                        <div class="price-info">
                            <h3 id="previewPrice" class="text-primary"></h3>
                            <p class="text-muted" id="previewUnit"></p>
                        </div>
                        <div id="previewFeatures"></div>
                        <p><strong>Stok:</strong> <span id="previewStock"></span></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Tutup
                </button>
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal" onclick="document.getElementById('submitBtn').click()">
                    <i class="fas fa-save me-2"></i>Simpan Produk
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced UX JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Real-time validation for all fields
    setupRealTimeValidation();
    
    // Character counter for description
    setupCharacterCounter();
    
    // Image preview functionality
    setupImagePreview();
    
    // Promo price validation
    setupPromoValidation();
    
    // Form submission handling
    setupFormSubmission();
    
    // Keyboard shortcuts
    setupKeyboardShortcuts();
    
    // Auto-save draft functionality
    setupAutoSave();
});

// Real-time validation setup
function setupRealTimeValidation() {
    const requiredFields = document.querySelectorAll('input[required], textarea[required], select[required]');
    
    requiredFields.forEach(field => {
        // Validate on blur
        field.addEventListener('blur', function() {
            validateField(this);
        });
        
        // Clear validation on input
        field.addEventListener('input', function() {
            if (this.classList.contains('is-invalid')) {
                validateField(this);
            }
        });
    });
}

// Field validation function
function validateField(field) {
    const fieldName = field.dataset.field || field.name;
    const value = field.value.trim();
    let isValid = true;
    let message = '';
    
    // Required field check
    if (field.required && !value) {
        isValid = false;
        message = `${fieldName} wajib diisi`;
    }
    
    // Specific field validations
    switch (field.name) {
        case 'name':
            if (value && value.length < 3) {
                isValid = false;
                message = 'Nama produk minimal 3 karakter';
            }
            break;
            
        case 'description':
            if (value && value.length < 10) {
                isValid = false;
                message = 'Deskripsi minimal 10 karakter';
            }
            break;
            
        case 'price':
            const price = parseFloat(value);
            if (value && (price <= 0 || price > 999999999)) {
                isValid = false;
                message = 'Harga harus antara 1 - 999,999,999';
            }
            break;
            
        case 'stock':
            const stock = parseInt(value);
            if (value && (stock < 0 || stock > 999999)) {
                isValid = false;
                message = 'Stok harus antara 0 - 999,999';
            }
            break;
            
        case 'image':
            if (field.files && field.files[0]) {
                const file = field.files[0];
                const maxSize = 5 * 1024 * 1024; // 5MB
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
                
                if (file.size > maxSize) {
                    isValid = false;
                    message = 'File terlalu besar. Maksimal 5MB';
                } else if (!allowedTypes.includes(file.type)) {
                    isValid = false;
                    message = 'Format file tidak didukung';
                }
            } else if (field.required) {
                isValid = false;
                message = 'Gambar produk wajib dipilih';
            }
            break;
            
        case 'promo_price':
            const normalPrice = parseFloat(document.querySelector('[name="price"]').value);
            const promoPrice = parseFloat(value);
            const isPromoChecked = document.getElementById('is_promo').checked;
            
            if (isPromoChecked && value) {
                if (promoPrice <= 0) {
                    isValid = false;
                    message = 'Harga promo harus lebih dari 0';
                } else if (promoPrice >= normalPrice) {
                    isValid = false;
                    message = 'Harga promo harus lebih kecil dari harga normal';
                }
            }
            break;
    }
    
    // Update field appearance
    if (isValid) {
        field.classList.remove('is-invalid');
        field.classList.add('is-valid');
        const feedback = field.nextElementSibling;
        if (feedback && feedback.classList.contains('invalid-feedback')) {
            feedback.textContent = '';
        }
    } else {
        field.classList.remove('is-valid');
        field.classList.add('is-invalid');
        const feedback = field.nextElementSibling;
        if (feedback && feedback.classList.contains('invalid-feedback')) {
            feedback.textContent = message;
        }
    }
    
    return isValid;
}

// Character counter setup
function setupCharacterCounter() {
    const descriptionField = document.querySelector('[name="description"]');
    const counter = document.getElementById('descCount');
    
    if (descriptionField && counter) {
        descriptionField.addEventListener('input', function() {
            const count = this.value.length;
            counter.textContent = count;
            
            // Color coding
            if (count < 10) {
                counter.className = 'text-danger';
            } else if (count > 900) {
                counter.className = 'text-warning';
            } else {
                counter.className = 'text-success';
            }
        });
        
        // Initial count
        counter.textContent = descriptionField.value.length;
    }
}

// Image preview setup
function setupImagePreview() {
    const imageFile = document.getElementById('imageFile');
    const imagePreview = document.getElementById('imagePreview');
    
    if (imageFile && imagePreview) {
        imageFile.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    showToast('success', '✅ Gambar berhasil dipilih');
                };
                
                reader.onerror = function() {
                    showToast('error', '❌ Gagal membaca file gambar');
                };
                
                reader.readAsDataURL(file);
                
                // Validate file
                validateField(imageFile);
            } else {
                imagePreview.src = 'https://via.placeholder.com/300x200?text=Preview+Gambar';
            }
        });
    }
}

// Promo validation setup
function setupPromoValidation() {
    const promoCheckbox = document.getElementById('is_promo');
    const promoPrice = document.getElementById('promoPrice');
    const normalPrice = document.querySelector('[name="price"]');
    
    if (promoCheckbox && promoPrice) {
        // Toggle promo price requirement
        promoCheckbox.addEventListener('change', function() {
            if (this.checked) {
                promoPrice.required = true;
                promoPrice.parentElement.parentElement.classList.add('required-field');
                showToast('info', '💡 Masukkan harga promo yang lebih rendah');
            } else {
                promoPrice.required = false;
                promoPrice.value = '';
                promoPrice.classList.remove('is-invalid', 'is-valid');
                promoPrice.parentElement.parentElement.classList.remove('required-field');
            }
        });
        
        // Validate promo price on input
        promoPrice.addEventListener('input', function() {
            if (promoCheckbox.checked) {
                validateField(this);
            }
        });
        
        // Re-validate promo when normal price changes
        normalPrice?.addEventListener('input', function() {
            if (promoCheckbox.checked && promoPrice.value) {
                validateField(promoPrice);
            }
        });
    }
}

// Form submission setup
function setupFormSubmission() {
    const form = document.getElementById('addProductForm');
    const submitBtn = document.getElementById('submitBtn');
    
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validate all fields
        if (!validateAllFields()) {
            showToast('error', '❌ Mohon perbaiki kesalahan pada form');
            return;
        }
        
        // Set loading state
        setLoadingState(submitBtn, true);
        
        // Submit form using FormData for file upload
        const formData = new FormData(this);
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(html => {
            // Parse response and check for success/error
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const successAlert = doc.querySelector('.alert-success');
            const errorAlert = doc.querySelector('.alert-danger');
            
            if (successAlert) {
                showToast('success', '✅ Produk berhasil ditambahkan!');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else if (errorAlert) {
                const errors = Array.from(errorAlert.querySelectorAll('li')).map(li => li.textContent);
                showToast('error', '❌ ' + errors.join(', '));
                setLoadingState(submitBtn, false);
            } else {
                // If no specific alert found, reload the page to show the result
                window.location.reload();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('error', '❌ Terjadi kesalahan sistem');
            setLoadingState(submitBtn, false);
        });
    });
}

// Validate all fields function
function validateAllFields() {
    const allFields = document.querySelectorAll('input, textarea, select');
    let isValid = true;
    let firstInvalidField = null;
    
    allFields.forEach(field => {
        if (field.required || field.value.trim()) {
            if (!validateField(field)) {
                isValid = false;
                if (!firstInvalidField) {
                    firstInvalidField = field;
                }
            }
        }
    });
    
    // Focus first invalid field
    if (firstInvalidField) {
        firstInvalidField.focus();
        firstInvalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    
    return isValid;
}

// Keyboard shortcuts setup
function setupKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        // Ctrl+S to save
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            document.getElementById('submitBtn').click();
        }
        
        // Ctrl+R to reset
        if (e.ctrlKey && e.key === 'r') {
            e.preventDefault();
            resetForm();
        }
        
        // Ctrl+P for preview
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            previewProduct();
        }
    });
}

// Auto-save setup
function setupAutoSave() {
    let autoSaveTimer;
    const form = document.getElementById('addProductForm');
    
    form.addEventListener('input', function() {
        clearTimeout(autoSaveTimer);
        autoSaveTimer = setTimeout(saveDraft, 30000); // Auto-save after 30 seconds
    });
    
    // Load draft on page load
    loadDraft();
}

// Utility functions
function setLoadingState(button, loading) {
    if (loading) {
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
    } else {
        button.disabled = false;
        button.innerHTML = '<i class="fas fa-save me-2"></i>Simpan Produk';
    }
}

function showToast(type, message) {
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    toast.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(toast);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            toast.remove();
        }
    }, 5000);
}

// Feature functions
function fillSample() {
    if (confirm('Isi form dengan data contoh? Data yang sudah diisi akan ditimpa.')) {
        document.querySelector('[name="name"]').value = 'Kertas A4 80gsm';
        document.querySelector('[name="description"]').value = 'Kertas fotokopi berkualitas tinggi dengan ketebalan 80gsm. Cocok untuk keperluan kantor, sekolah, dan printing dokumen penting.';
        document.querySelector('[name="price"]').value = '50000';
        document.querySelector('[name="stock"]').value = '100';
        document.querySelector('[name="category_id"]').value = '4'; // Buku & Kertas
        
        showToast('success', '✅ Data contoh berhasil diisi');
    }
}

function resetForm() {
    if (confirm('Reset semua data yang telah diisi?')) {
        document.getElementById('addProductForm').reset();
        
        // Clear validation classes
        document.querySelectorAll('.is-valid, .is-invalid').forEach(el => {
            el.classList.remove('is-valid', 'is-invalid');
        });
        
        // Reset image preview
        document.getElementById('imagePreview').src = 'https://via.placeholder.com/300x200?text=Preview+Gambar';
        
        // Reset character counter
        document.getElementById('descCount').textContent = '0';
        
        // Clear draft
        localStorage.removeItem('product_draft');
        
        showToast('info', '🔄 Form telah direset');
    }
}

function previewProduct() {
    const form = document.getElementById('addProductForm');
    const formData = new FormData(form);
    
    // Update preview modal
    const imageFile = document.getElementById('imageFile').files[0];
    if (imageFile) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImage').src = e.target.result;
        };
        reader.readAsDataURL(imageFile);
    } else {
        document.getElementById('previewImage').src = 'https://via.placeholder.com/300x200?text=No+Image';
    }
    
    document.getElementById('previewName').textContent = formData.get('name') || 'Nama Produk';
    document.getElementById('previewDescription').textContent = formData.get('description') || 'Deskripsi produk';
    
    // Category
    const categorySelect = form.querySelector('[name="category_id"]');
    const categoryText = categorySelect.selectedOptions[0]?.text || 'Tanpa Kategori';
    document.getElementById('previewCategory').textContent = categoryText;
    
    // Status
    const statusSelect = form.querySelector('[name="status"]');
    const statusText = statusSelect.selectedOptions[0]?.text || '🟢 Tersedia';
    const statusBadge = document.getElementById('previewStatus');
    statusBadge.textContent = statusText;
    statusBadge.className = `status-badge status-${formData.get('status')}`;
    
    // Price
    const price = parseFloat(formData.get('price')) || 0;
    const promoPrice = parseFloat(formData.get('promo_price')) || 0;
    const unit = formData.get('unit') || 'pcs';
    
    if (formData.get('is_promo') && promoPrice > 0) {
        document.getElementById('previewPrice').innerHTML = 
            `<del class="text-muted">Rp ${price.toLocaleString('id-ID')}</del><br>Rp ${promoPrice.toLocaleString('id-ID')}`;
    } else {
        document.getElementById('previewPrice').textContent = `Rp ${price.toLocaleString('id-ID')}`;
    }
    
    document.getElementById('previewUnit').textContent = `per ${unit}`;
    document.getElementById('previewStock').textContent = formData.get('stock') || '0';
    
    // Features
    const features = [];
    if (formData.get('is_featured')) features.push('<span class="badge bg-warning">Unggulan</span>');
    if (formData.get('is_bestseller')) features.push('<span class="badge bg-danger">Terlaris</span>');
    if (formData.get('is_promo')) features.push('<span class="badge bg-success">Promo</span>');
    
    document.getElementById('previewFeatures').innerHTML = features.join(' ');
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('previewModal'));
    modal.show();
}

function saveDraft() {
    const form = document.getElementById('addProductForm');
    const formData = new FormData(form);
    const draftData = {};
    
    for (let [key, value] of formData.entries()) {
        if (key !== 'image') { // Don't save file input
            draftData[key] = value;
        }
    }
    
    try {
        localStorage.setItem('product_draft', JSON.stringify(draftData));
        showToast('success', '💾 Draft berhasil disimpan');
    } catch (e) {
        showToast('error', '❌ Gagal menyimpan draft');
    }
}

function loadDraft() {
    try {
        const draft = localStorage.getItem('product_draft');
        if (draft) {
            const draftData = JSON.parse(draft);
            const form = document.getElementById('addProductForm');
            
            Object.keys(draftData).forEach(key => {
                const input = form.querySelector(`[name="${key}"]`);
                if (input && key !== 'image') {
                    if (input.type === 'checkbox') {
                        input.checked = draftData[key] === 'on';
                    } else {
                        input.value = draftData[key];
                    }
                }
            });
            
            // Update character counter
            if (draftData.description) {
                document.getElementById('descCount').textContent = draftData.description.length;
            }
            
            showToast('info', '📄 Draft dimuat. Jangan lupa simpan!');
        }
    } catch (e) {
        console.log('Could not load draft:', e.message);
    }
}

// Clear draft after successful submission
<?php if (!empty($success_message)): ?>
try {
    localStorage.removeItem('product_draft');
} catch (e) {
    console.log('Could not clear draft:', e.message);
}
<?php endif; ?>

// Auto-format price inputs
document.querySelectorAll('input[name="price"], input[name="promo_price"]').forEach(input => {
    input.addEventListener('blur', function() {
        const value = parseFloat(this.value);
        if (!isNaN(value) && value > 0) {
            this.value = Math.round(value);
        }
    });
});

console.log('✅ Enhanced UX loaded successfully');
</script>

<!-- Additional CSS for better UX -->
<style>
.form-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    margin-bottom: 20px;
}

.form-header {
    padding: 20px 24px;
    border-bottom: 1px solid #e9ecef;
    background: #f8f9fa;
}

.form-body {
    padding: 24px;
}

.form-group {
    margin-bottom: 20px;
}

.form-label {
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    display: block;
}

.form-control {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 10px 16px;
    font-size: 14px;
    transition: all 0.3s ease;
}

.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.form-control.is-invalid {
    border-color: #dc3545;
    background-image: none;
}

.form-control.is-valid {
    border-color: #28a745;
    background-image: none;
}

.invalid-feedback {
    display: block;
    color: #dc3545;
    font-size: 12px;
    margin-top: 4px;
}

.status-badge {
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 500;
}

.status-in_stock { background: #d4edda; color: #155724; }
.status-out_of_stock { background: #f8d7da; color: #721c24; }
.status-coming_soon { background: #fff3cd; color: #856404; }

.help-item h6 {
    font-size: 13px;
    margin-bottom: 4px;
}

.help-item p {
    font-size: 12px;
    margin-bottom: 4px;
}

.help-item small {
    font-size: 11px;
}

kbd {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    padding: 2px 4px;
    font-size: 11px;
}

.required-field {
    position: relative;
}

.required-field::before {
    content: "";
    position: absolute;
    left: -5px;
    top: 0;
    bottom: 0;
    width: 3px;
    background: #007bff;
    border-radius: 2px;
}

/* File upload styling */
input[type="file"].form-control {
    padding: 8px 12px;
}

input[type="file"].form-control::-webkit-file-upload-button {
    background: #007bff;
    color: white;
    border: none;
    padding: 6px 12px;
    border-radius: 4px;
    margin-right: 8px;
    cursor: pointer;
}

input[type="file"].form-control::-webkit-file-upload-button:hover {
    background: #0056b3;
}

@media (max-width: 768px) {
    .form-body {
        padding: 16px;
    }
    
    .row .col-md-3,
    .row .col-md-4,
    .row .col-md-6 {
        margin-bottom: 15px;
    }
}
</style>

<?php 
include '../includes/footer.php'; 
?>
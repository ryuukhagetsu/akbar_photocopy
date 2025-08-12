<?php
$page_title = "Edit Produk";
require_once '../includes/header.php';
require_once '../../includes/functions.php';

$errors = [];
$success_message = '';
$product = null;

// Get product ID
$product_id = intval($_GET['id'] ?? 0);

if ($product_id <= 0) {
    header('Location: index.php');
    exit();
}

// Get product data
try {
    $product = getProductById($product_id);
    if (!$product) {
        header('Location: index.php');
        exit();
    }
} catch (Exception $e) {
    $errors[] = "Error loading product: " . $e->getMessage();
}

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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $product) {
    try {
        // Validate inputs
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
        
        // Required field validations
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
        
        // Image validation - optional on edit (keep existing if no new upload)
        $image_path = $product['image']; // Keep existing by default
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $new_image_path = uploadImage($_FILES['image']);
                
                // Delete old image if upload successful
                $old_image_full_path = dirname(__DIR__, 2) . '/' . ltrim($product['image'], '/');
                if (file_exists($old_image_full_path) && is_file($old_image_full_path)) {
                    unlink($old_image_full_path);
                }
                
                $image_path = $new_image_path;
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
        
        // If no errors, update database
        if (empty($errors)) {
            try {
                $db = getDB();
                
                $sql = "UPDATE products SET 
                        name = :name, 
                        description = :description, 
                        category_id = :category_id, 
                        price = :price, 
                        stock = :stock, 
                        unit = :unit, 
                        status = :status, 
                        image = :image, 
                        is_featured = :is_featured, 
                        is_bestseller = :is_bestseller, 
                        is_promo = :is_promo, 
                        promo_price = :promo_price
                        WHERE id = :id";
                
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
                
                $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
                
                $stmt->execute();
                
                logAdminActivity('EDIT_PRODUCT', "Updated product: $name (ID: $product_id)");
                
                $success_message = "✅ Produk berhasil diupdate!";
                
                // Reload product data
                $product = getProductById($product_id);
                
            } catch (PDOException $e) {
                $errors[] = "❌ Database error: " . $e->getMessage();
                error_log("Edit product error: " . $e->getMessage());
                
                // Delete uploaded image if database update failed
                if (isset($new_image_path) && file_exists(dirname(__DIR__, 2) . '/' . $new_image_path)) {
                    unlink(dirname(__DIR__, 2) . '/' . $new_image_path);
                }
            }
        }
        
    } catch (Exception $e) {
        $errors[] = "❌ System error: " . $e->getMessage();
        error_log("Edit product system error: " . $e->getMessage());
    }
}

// Use POST data if available, otherwise use product data
$form_data = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $product;
?>

<?php include '../includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="main-content">
    <!-- Top Header with Mobile Support -->
    <div class="top-header">
        <h1 class="page-title d-none d-md-block">Edit Produk: <?= htmlspecialchars($product['name'] ?? 'Unknown') ?></h1>
        <h1 class="page-title d-md-none">Edit Produk</h1>
        <div class="header-actions">
            <a href="index.php" class="btn btn-outline-secondary btn-sm me-2 d-none d-sm-inline-flex">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
            <!-- Mobile Back Button -->
            <a href="index.php" class="btn btn-outline-secondary btn-sm d-sm-none" title="Kembali">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="user-avatar">
                <?= strtoupper(substr($admin['username'], 0, 1)) ?>
            </div>
        </div>
    </div>

    <!-- Content Area -->
    <div class="content-area">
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
                    <a href="index.php" class="btn btn-sm btn-outline-success me-2">Kembali ke Daftar</a>
                    <button class="btn btn-sm btn-success" onclick="location.reload()">Edit Lagi</button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Product Info -->
        <div class="row mb-4">
            <div class="col-md-8">
                <div class="form-card">
                    <div class="form-header">
                        <h5 class="mb-0">
                            <i class="fas fa-edit me-2"></i>Edit Informasi Produk
                        </h5>
                        <small class="text-muted">
                            Field bertanda <span class="text-danger">*</span> wajib diisi
                        </small>
                    </div>
                    <div class="form-body">
                        <form method="POST" id="editProductForm" enctype="multipart/form-data" novalidate>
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
                                                 src="/<?= htmlspecialchars($product['image'] ?? 'https://via.placeholder.com/300x200?text=Preview+Gambar') ?>" 
                                                 alt="Preview" 
                                                 class="img-fluid rounded"
                                                 style="max-height: 200px; border: 2px dashed #ddd; cursor: pointer;"
                                                 onclick="document.getElementById('imageFile').click()">
                                        </div>
                                        <small class="text-muted d-block text-center mt-1">
                                            Klik gambar untuk ganti file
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
                                    <i class="fas fa-upload me-1"></i>Ganti Gambar Produk 
                                    <small class="text-muted">(Opsional - kosongkan jika tidak ingin mengganti)</small>
                                </label>
                                <input type="file" class="form-control" name="image" 
                                       accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" 
                                       id="imageFile" data-field="Gambar Produk">
                                <div class="invalid-feedback"></div>
                                <small class="form-text text-muted">
                                    Format: JPG, PNG, GIF, WebP. Maksimal 5MB. 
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
                            <div class="d-block d-md-none mobile-form-actions">
                                <!-- Mobile Buttons Row -->
                                <div class="row g-2 mb-3 mobile-button-row">
                                    <div class="col-4">
                                        <button type="button" class="btn btn-outline-secondary w-100 btn-sm" onclick="resetToOriginal()" title="Reset ke data asli">
                                            <i class="fas fa-undo me-1 d-none d-sm-inline"></i>
                                            <span class="d-inline d-sm-none">↶</span>
                                            Reset
                                        </button>
                                    </div>
                                    <div class="col-4">
                                        <button type="button" class="btn btn-outline-info w-100 btn-sm" onclick="previewProduct()" title="Preview produk">
                                            <i class="fas fa-eye me-1 d-none d-sm-inline"></i>
                                            <span class="d-inline d-sm-none">👁</span>
                                            Preview
                                        </button>
                                    </div>
                                    <div class="col-4">
                                        <button type="submit" class="btn btn-primary w-100 btn-sm" id="submitBtnMobile" title="Update produk">
                                            <i class="fas fa-save me-1 d-none d-sm-inline"></i>
                                            <span class="d-inline d-sm-none">💾</span>
                                            Update
                                        </button>
                                    </div>
                                </div>
                                
                                <!-- Mobile Tips -->
                                <div class="tips-container text-center">
                                    <small class="text-muted">
                                        <i class="fas fa-keyboard me-1"></i>
                                        Tips: Tekan <kbd>Ctrl+S</kbd> untuk simpan cepat
                                    </small>
                                </div>
                            </div>

                            <!-- Desktop Layout (visible only on desktop) -->
                            <div class="d-none d-md-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-muted">
                                        <i class="fas fa-keyboard me-1"></i>
                                        Tips: Tekan <kbd>Ctrl+S</kbd> untuk simpan cepat
                                    </span>
                                </div>
                                <div>
                                    <button type="button" class="btn btn-outline-secondary me-2" onclick="resetToOriginal()">
                                        <i class="fas fa-undo me-2"></i>Reset
                                    </button>
                                    <button type="button" class="btn btn-outline-info me-2" onclick="previewProduct()">
                                        <i class="fas fa-eye me-2"></i>Preview
                                    </button>
                                    <button type="submit" class="btn btn-primary" id="submitBtn">
                                        <i class="fas fa-save me-2"></i>Update Produk
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Product History/Info Sidebar -->
            <div class="col-md-4">
                <div class="form-card">
                    <div class="form-header">
                        <h6 class="mb-0">
                            <i class="fas fa-info-circle me-2"></i>Informasi Produk
                        </h6>
                    </div>
                    <div class="form-body">
                        <div class="mb-3">
                            <label class="form-label text-muted">ID Produk</label>
                            <div class="fw-bold">#<?= $product['id'] ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label text-muted">Dibuat</label>
                            <div><?= date('d M Y H:i', strtotime($product['created_at'])) ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label text-muted">Status Saat Ini</label>
                            <div>
                                <span class="status-badge status-<?= $product['status'] ?>">
                                    <?= getStatusText($product['status']) ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label text-muted">Fitur Aktif</label>
                            <div>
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
                            </div>
                        </div>
                        
                        <hr>
                        
                        <div class="d-grid gap-2">
                            <a href="../view_product.php?id=<?= $product['id'] ?>" 
                               class="btn btn-outline-primary" target="_blank">
                                <i class="fas fa-external-link-alt me-2"></i>Lihat di Website
                            </a>
                            
                            <button class="btn btn-outline-danger" onclick="deleteProduct(<?= $product['id'] ?>)">
                                <i class="fas fa-trash me-2"></i>Hapus Produk
                            </button>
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
                        <div class="row g-2">
                            <div class="col-6">
                                <button class="btn btn-sm btn-outline-success w-100" onclick="setStock(50)">
                                    Stok 50
                                </button>
                            </div>
                            <div class="col-6">
                                <button class="btn btn-sm btn-outline-success w-100" onclick="setStock(100)">
                                    Stok 100
                                </button>
                            </div>
                            <div class="col-6">
                                <button class="btn btn-sm btn-outline-warning w-100" onclick="setStatus('out_of_stock')">
                                    Habis
                                </button>
                            </div>
                            <div class="col-6">
                                <button class="btn btn-sm btn-outline-primary w-100" onclick="setStatus('in_stock')">
                                    Tersedia
                                </button>
                            </div>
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
                    <i class="fas fa-save me-2"></i>Update Produk
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced UX JavaScript -->
<script>
// Store original product data for reset
const originalData = <?= json_encode($product) ?>;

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
                promoPrice.required = false; // Optional even when checked for edit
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
// Tambahkan ini ke dalam fungsi setupFormSubmission() yang sudah ada

function setupFormSubmission() {
    const form = document.getElementById('editProductForm');
    const submitBtn = document.getElementById('submitBtn');
    const submitBtnMobile = document.getElementById('submitBtnMobile'); // Button mobile baru
    
    // Function untuk handle submit
    function handleSubmit(e) {
        e.preventDefault();
        
        // Validate all fields
        if (!validateAllFields()) {
            showToast('error', '❌ Mohon perbaiki kesalahan pada form');
            return;
        }
        
        // Determine which button was clicked
        const clickedBtn = e.target.closest('button');
        
        // Set loading state untuk kedua button
        setLoadingState(submitBtn, true);
        if (submitBtnMobile) setLoadingState(submitBtnMobile, true);
        
        // Submit form using FormData for file upload
        const formData = new FormData(form);
        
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
                showToast('success', '✅ Produk berhasil diupdate!');
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            } else if (errorAlert) {
                const errors = Array.from(errorAlert.querySelectorAll('li')).map(li => li.textContent);
                showToast('error', '❌ ' + errors.join(', '));
                setLoadingState(submitBtn, false);
                if (submitBtnMobile) setLoadingState(submitBtnMobile, false);
            } else {
                // If no specific alert found, reload the page to show the result
                window.location.reload();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('error', '❌ Terjadi kesalahan sistem');
            setLoadingState(submitBtn, false);
            if (submitBtnMobile) setLoadingState(submitBtnMobile, false);
        });
    }
    
    // Attach event listeners
    form.addEventListener('submit', handleSubmit);
    
    // Handle click events untuk kedua button
    if (submitBtn) {
        submitBtn.addEventListener('click', handleSubmit);
    }
    
    if (submitBtnMobile) {
        submitBtnMobile.addEventListener('click', handleSubmit);
    }
}

// Update fungsi setLoadingState untuk handle multiple buttons
function setLoadingState(button, loading) {
    if (!button) return;
    
    if (loading) {
        button.disabled = true;
        // Cek apakah ini button mobile atau desktop berdasarkan class
        if (button.classList.contains('btn-sm')) {
            // Mobile button (lebih compact)
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Update...';
        } else {
            // Desktop button (lebih lengkap)
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengupdate...';
        }
    } else {
        button.disabled = false;
        // Reset ke text original berdasarkan ID
        if (button.id === 'submitBtnMobile') {
            button.innerHTML = '<i class="fas fa-save me-1 d-none d-sm-inline"></i>Update';
        } else {
            button.innerHTML = '<i class="fas fa-save me-2"></i>Update Produk';
        }
    }
}

// Update keyboard shortcut untuk trigger kedua button
function setupKeyboardShortcuts() {
    document.addEventListener('keydown', function(e) {
        // Ctrl+S to save
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            // Trigger desktop button jika ada, kalau tidak trigger mobile
            const desktopBtn = document.getElementById('submitBtn');
            const mobileBtn = document.getElementById('submitBtnMobile');
            
            if (desktopBtn && getComputedStyle(desktopBtn).display !== 'none') {
                desktopBtn.click();
            } else if (mobileBtn) {
                mobileBtn.click();
            }
        }
        
        // Ctrl+R to reset
        if (e.ctrlKey && e.key === 'r') {
            e.preventDefault();
            resetToOriginal();
        }
        
        // Ctrl+P for preview
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            previewProduct();
        }
        
        // Escape to go back
        if (e.key === 'Escape') {
            if (confirm('Yakin ingin keluar? Perubahan yang belum disimpan akan hilang.')) {
                window.location.href = 'index.php';
            }
        }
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
            resetToOriginal();
        }
        
        // Ctrl+P for preview
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            previewProduct();
        }
        
        // Escape to go back
        if (e.key === 'Escape') {
            if (confirm('Yakin ingin keluar? Perubahan yang belum disimpan akan hilang.')) {
                window.location.href = 'index.php';
            }
        }
    });
}

// Utility functions
function setLoadingState(button, loading) {
    if (loading) {
        button.disabled = true;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengupdate...';
    } else {
        button.disabled = false;
        button.innerHTML = '<i class="fas fa-save me-2"></i>Update Produk';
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
function resetToOriginal() {
    if (confirm('Yakin ingin mereset ke data asli? Semua perubahan akan hilang.')) {
        const form = document.getElementById('editProductForm');
        
        // Reset all form fields to original values
        form.querySelector('[name="name"]').value = originalData.name || '';
        form.querySelector('[name="description"]').value = originalData.description || '';
        form.querySelector('[name="category_id"]').value = originalData.category_id || '';
        form.querySelector('[name="price"]').value = originalData.price || '';
        form.querySelector('[name="stock"]').value = originalData.stock || '';
        form.querySelector('[name="unit"]').value = originalData.unit || 'pcs';
        form.querySelector('[name="status"]').value = originalData.status || 'in_stock';
        form.querySelector('[name="promo_price"]').value = originalData.promo_price || '';
        
        // Reset checkboxes
        form.querySelector('[name="is_featured"]').checked = originalData.is_featured == 1;
        form.querySelector('[name="is_bestseller"]').checked = originalData.is_bestseller == 1;
        form.querySelector('[name="is_promo"]').checked = originalData.is_promo == 1;
        
        // Reset file input
        form.querySelector('[name="image"]').value = '';
        
        // Update image preview to original
        document.getElementById('imagePreview').src = '/' + originalData.image;
        
        // Remove validation classes
        form.querySelectorAll('.is-invalid, .is-valid').forEach(el => {
            el.classList.remove('is-invalid', 'is-valid');
        });
        
        // Update character counter
        const descCount = document.getElementById('descCount');
        if (descCount) {
            descCount.textContent = originalData.description ? originalData.description.length : 0;
        }
        
        showToast('info', '🔄 Form telah direset ke data asli');
    }
}

function previewProduct() {
    const form = document.getElementById('editProductForm');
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
        document.getElementById('previewImage').src = document.getElementById('imagePreview').src;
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

// Quick action functions
function setStock(amount) {
    document.querySelector('[name="stock"]').value = amount;
    showToast('info', `Stok diset ke ${amount}`);
}

function setStatus(status) {
    document.querySelector('[name="status"]').value = status;
    const statusText = document.querySelector('[name="status"] option:checked').text;
    showToast('info', `Status diset ke ${statusText}`);
}

// Delete product function
function deleteProduct(productId) {
    if (!confirm('Yakin ingin menghapus produk ini? Tindakan ini tidak dapat dibatalkan!')) {
        return;
    }
    
    if (!confirm('Konfirmasi sekali lagi. Produk akan dihapus permanen!')) {
        return;
    }
    
    fetch('../products/ajax_handler.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=delete_product&product_id=${productId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('success', '✅ ' + data.message);
            setTimeout(() => {
                window.location.href = 'index.php';
            }, 2000);
        } else {
            showToast('error', '❌ ' + data.message);
        }
    })
    .catch(error => {
        showToast('error', '❌ Error: ' + error.message);
    });
}

// Auto-format price inputs
document.querySelectorAll('input[name="price"], input[name="promo_price"]').forEach(input => {
    input.addEventListener('blur', function() {
        const value = parseFloat(this.value);
        if (!isNaN(value) && value > 0) {
            this.value = Math.round(value);
        }
    });
});

console.log('✅ Enhanced Edit Product UX loaded successfully');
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

@media (max-width: 767.98px) {
    /* Mobile form actions */
    .mobile-form-actions {
        padding: 15px 0;
        border-top: 1px solid #e9ecef;
        margin-top: 20px;
        background: #f8f9fa;
        margin-left: -24px;
        margin-right: -24px;
        padding-left: 24px;
        padding-right: 24px;
    }
    
    /* Mobile buttons styling */
    .btn-sm {
        font-size: 12px;
        padding: 8px 12px;
        border-radius: 6px;
        font-weight: 500;
    }
    
    /* Ensure mobile buttons are full width and equal */
    .mobile-buttons .btn {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    /* Mobile tips styling */
    .mobile-tips {
        background: #fff;
        padding: 10px 15px;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        margin-top: 15px;
    }
    
    /* Adjust kbd styling for mobile */
    kbd {
        font-size: 10px;
        padding: 1px 3px;
    }
    
    /* Button spacing for mobile */
    .g-2 > .col-4 {
        padding-left: 4px;
        padding-right: 4px;
    }
    
    /* Icon spacing adjustment for small screens */
    .btn-sm .fas {
        font-size: 11px;
    }
    
    /* Make sure form doesn't overflow on small screens */
    .form-body {
        padding: 16px 20px;
    }
    
    /* Responsive button text */
    @media (max-width: 480px) {
        .btn-sm .me-1 {
            margin-right: 0 !important;
        }
        
        /* Hide icons on very small screens to save space */
        .btn-sm .fas {
            display: none !important;
        }
        
        .mobile-tips small {
            font-size: 11px;
        }
    }
}

/* Desktop override to ensure layout doesn't break */
@media (min-width: 768px) {
    .mobile-form-actions {
        display: none !important;
    }
}

/* Loading state improvements */
.btn:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.spinner-border-sm {
    width: 0.875rem;
    height: 0.875rem;
}

/* Consistent button heights */
.btn-sm {
    min-height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Improved focus states for accessibility */
.btn:focus,
.btn:focus-visible {
    outline: 2px solid #007bff;
    outline-offset: 2px;
}

/* Better visual feedback for button press */
.btn:active {
    transform: translateY(1px);
    transition: transform 0.1s ease;
}

/* Ensure consistent spacing in mobile layout */
.mobile-button-row {
    margin-bottom: 1rem;
}

/* Tips container styling */
.tips-container {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 8px;
    padding: 12px 16px;
    border-left: 3px solid #007bff;
}

/* Responsive grid improvements */
@media (max-width: 576px) {
    .row.g-2 {
        --bs-gutter-x: 0.25rem;
    }
    
    .col-4 {
        flex: 0 0 33.333333%;
        max-width: 33.333333%;
    }
}
</style>

<?php 
include '../includes/footer.php'; 
?>
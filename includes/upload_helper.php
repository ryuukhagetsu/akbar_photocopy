<?php
/**
 * Upload Helper Functions
 * Akbar Photocopy - File Upload Management
 */

class ImageUploader {
    private $upload_dir;
    private $allowed_types;
    private $max_size;
    private $quality;
    
    public function __construct() {
        // Set upload directory relative to document root
        $this->upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/assets/images/';
        
        // Allowed file types
        $this->allowed_types = [
            'image/jpeg',
            'image/jpg', 
            'image/png',
            'image/gif',
            'image/webp'
        ];
        
        // Max file size (5MB)
        $this->max_size = 5 * 1024 * 1024;
        
        // JPEG quality for compression
        $this->quality = 85;
        
        // Create directory if doesn't exist
        $this->createUploadDirectory();
    }
    
    /**
     * Create upload directory with proper permissions
     */
    private function createUploadDirectory() {
        if (!is_dir($this->upload_dir)) {
            if (!mkdir($this->upload_dir, 0755, true)) {
                throw new Exception("Failed to create upload directory: " . $this->upload_dir);
            }
        }
        
        // Ensure directory is writable
        if (!is_writable($this->upload_dir)) {
            throw new Exception("Upload directory is not writable: " . $this->upload_dir);
        }
    }
    
    /**
     * Upload and process image file
     */
    public function uploadImage($file, $prefix = 'product') {
        try {
            // Validate file upload
            $this->validateUpload($file);
            
            // Generate unique filename
            $filename = $this->generateFilename($file, $prefix);
            $filepath = $this->upload_dir . $filename;
            
            // Move uploaded file
            if (!move_uploaded_file($file['tmp_name'], $filepath)) {
                throw new Exception("Failed to move uploaded file");
            }
            
            // Process image (resize, optimize)
            $this->processImage($filepath);
            
            // Return relative path for database storage
            return 'assets/images/' . $filename;
            
        } catch (Exception $e) {
            // Clean up if error occurred
            if (isset($filepath) && file_exists($filepath)) {
                unlink($filepath);
            }
            throw $e;
        }
    }
    
    /**
     * Validate file upload
     */
    private function validateUpload($file) {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            switch ($file['error']) {
                case UPLOAD_ERR_INI_SIZE:
                case UPLOAD_ERR_FORM_SIZE:
                    throw new Exception("File terlalu besar. Maksimal " . $this->formatBytes($this->max_size));
                case UPLOAD_ERR_PARTIAL:
                    throw new Exception("Upload tidak lengkap. Silakan coba lagi");
                case UPLOAD_ERR_NO_FILE:
                    throw new Exception("Tidak ada file yang dipilih");
                case UPLOAD_ERR_NO_TMP_DIR:
                    throw new Exception("Direktori temporary tidak tersedia");
                case UPLOAD_ERR_CANT_WRITE:
                    throw new Exception("Gagal menulis file ke disk");
                default:
                    throw new Exception("Error upload: " . $file['error']);
            }
        }
        
        // Check file size
        if ($file['size'] > $this->max_size) {
            throw new Exception("File terlalu besar. Maksimal " . $this->formatBytes($this->max_size));
        }
        
        // Validate file type using multiple methods
        $this->validateFileType($file);
        
        // Additional security checks
        $this->securityChecks($file);
    }
    
    /**
     * Validate file type using multiple methods
     */
    private function validateFileType($file) {
        // Check MIME type using finfo
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mime_type, $this->allowed_types)) {
                throw new Exception("Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WebP");
            }
        }
        
        // Check file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($extension, $allowed_extensions)) {
            throw new Exception("Ekstensi file tidak didukung: ." . $extension);
        }
        
        // Verify it's actually an image using getimagesize
        $image_info = getimagesize($file['tmp_name']);
        if ($image_info === false) {
            throw new Exception("File bukan gambar yang valid");
        }
    }
    
    /**
     * Additional security checks
     */
    private function securityChecks($file) {
        // Check for executable content in file
        $content = file_get_contents($file['tmp_name'], false, null, 0, 1024);
        
        // Look for suspicious patterns
        $suspicious_patterns = [
            '<?php',
            '<?=',
            '<script',
            'javascript:',
            'vbscript:',
            'onload=',
            'onerror='
        ];
        
        foreach ($suspicious_patterns as $pattern) {
            if (stripos($content, $pattern) !== false) {
                throw new Exception("File mengandung konten berbahaya");
            }
        }
    }
    
    /**
     * Generate unique filename
     */
    private function generateFilename($file, $prefix) {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $timestamp = time();
        $random = random_int(1000, 9999);
        
        // Create unique filename
        $filename = $prefix . '_' . $timestamp . '_' . $random . '.' . $extension;
        
        // Ensure filename doesn't exist
        $counter = 1;
        while (file_exists($this->upload_dir . $filename)) {
            $filename = $prefix . '_' . $timestamp . '_' . $random . '_' . $counter . '.' . $extension;
            $counter++;
        }
        
        return $filename;
    }
    
    /**
     * Process image (resize, optimize)
     */
    private function processImage($filepath) {
        $image_info = getimagesize($filepath);
        $mime_type = $image_info['mime'];
        
        // Load image based on type
        switch ($mime_type) {
            case 'image/jpeg':
                $source = imagecreatefromjpeg($filepath);
                break;
            case 'image/png':
                $source = imagecreatefrompng($filepath);
                break;
            case 'image/gif':
                $source = imagecreatefromgif($filepath);
                break;
            case 'image/webp':
                if (function_exists('imagecreatefromwebp')) {
                    $source = imagecreatefromwebp($filepath);
                } else {
                    return; // Skip processing if WebP not supported
                }
                break;
            default:
                return; // Skip processing for unsupported types
        }
        
        if (!$source) {
            throw new Exception("Gagal memproses gambar");
        }
        
        $original_width = imagesx($source);
        $original_height = imagesy($source);
        
        // Only resize if image is too large
        $max_width = 1200;
        $max_height = 900;
        
        if ($original_width > $max_width || $original_height > $max_height) {
            // Calculate new dimensions
            $ratio = min($max_width / $original_width, $max_height / $original_height);
            $new_width = round($original_width * $ratio);
            $new_height = round($original_height * $ratio);
            
            // Create resized image
            $resized = imagecreatetruecolor($new_width, $new_height);
            
            // Preserve transparency for PNG and GIF
            if ($mime_type == 'image/png' || $mime_type == 'image/gif') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
                imagefill($resized, 0, 0, $transparent);
            }
            
            // Resize image
            imagecopyresampled($resized, $source, 0, 0, 0, 0, $new_width, $new_height, $original_width, $original_height);
            
            // Save resized image
            switch ($mime_type) {
                case 'image/jpeg':
                    imagejpeg($resized, $filepath, $this->quality);
                    break;
                case 'image/png':
                    imagepng($resized, $filepath, 6); // Compression level 6
                    break;
                case 'image/gif':
                    imagegif($resized, $filepath);
                    break;
                case 'image/webp':
                    if (function_exists('imagewebp')) {
                        imagewebp($resized, $filepath, $this->quality);
                    }
                    break;
            }
            
            // Clean up memory
            imagedestroy($resized);
        }
        
        imagedestroy($source);
    }
    
    /**
     * Delete uploaded image
     */
    public function deleteImage($image_path) {
        if (empty($image_path)) {
            return false;
        }
        
        // Convert relative path to absolute
        $full_path = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($image_path, '/');
        
        if (file_exists($full_path) && is_file($full_path)) {
            // Security check - ensure file is in allowed directory
            $real_upload_dir = realpath($this->upload_dir);
            $real_file_path = realpath($full_path);
            
            if ($real_file_path && strpos($real_file_path, $real_upload_dir) === 0) {
                return unlink($full_path);
            }
        }
        
        return false;
    }
    
    /**
     * Format bytes to human readable format
     */
    private function formatBytes($bytes, $precision = 2) {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    /**
     * Get image dimensions
     */
    public function getImageDimensions($image_path) {
        $full_path = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($image_path, '/');
        
        if (file_exists($full_path)) {
            $image_info = getimagesize($full_path);
            if ($image_info) {
                return [
                    'width' => $image_info[0],
                    'height' => $image_info[1],
                    'type' => $image_info['mime']
                ];
            }
        }
        
        return false;
    }
    
    /**
     * Create thumbnail
     */
    public function createThumbnail($image_path, $thumb_width = 300, $thumb_height = 200) {
        $full_path = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($image_path, '/');
        
        if (!file_exists($full_path)) {
            return false;
        }
        
        $image_info = getimagesize($full_path);
        $mime_type = $image_info['mime'];
        
        // Load source image
        switch ($mime_type) {
            case 'image/jpeg':
                $source = imagecreatefromjpeg($full_path);
                break;
            case 'image/png':
                $source = imagecreatefrompng($full_path);
                break;
            case 'image/gif':
                $source = imagecreatefromgif($full_path);
                break;
            case 'image/webp':
                if (function_exists('imagecreatefromwebp')) {
                    $source = imagecreatefromwebp($full_path);
                } else {
                    return false;
                }
                break;
            default:
                return false;
        }
        
        if (!$source) {
            return false;
        }
        
        $original_width = imagesx($source);
        $original_height = imagesy($source);
        
        // Calculate thumbnail dimensions
        $ratio = min($thumb_width / $original_width, $thumb_height / $original_height);
        $new_width = round($original_width * $ratio);
        $new_height = round($original_height * $ratio);
        
        // Create thumbnail
        $thumbnail = imagecreatetruecolor($new_width, $new_height);
        
        // Preserve transparency
        if ($mime_type == 'image/png' || $mime_type == 'image/gif') {
            imagealphablending($thumbnail, false);
            imagesavealpha($thumbnail, true);
            $transparent = imagecolorallocatealpha($thumbnail, 255, 255, 255, 127);
            imagefill($thumbnail, 0, 0, $transparent);
        }
        
        // Resize
        imagecopyresampled($thumbnail, $source, 0, 0, 0, 0, $new_width, $new_height, $original_width, $original_height);
        
        // Generate thumbnail filename
        $path_info = pathinfo($full_path);
        $thumb_filename = $path_info['filename'] . '_thumb.' . $path_info['extension'];
        $thumb_path = $path_info['dirname'] . '/' . $thumb_filename;
        
        // Save thumbnail
        $success = false;
        switch ($mime_type) {
            case 'image/jpeg':
                $success = imagejpeg($thumbnail, $thumb_path, $this->quality);
                break;
            case 'image/png':
                $success = imagepng($thumbnail, $thumb_path, 6);
                break;
            case 'image/gif':
                $success = imagegif($thumbnail, $thumb_path);
                break;
            case 'image/webp':
                if (function_exists('imagewebp')) {
                    $success = imagewebp($thumbnail, $thumb_path, $this->quality);
                }
                break;
        }
        
        // Clean up
        imagedestroy($source);
        imagedestroy($thumbnail);
        
        if ($success) {
            // Return relative path
            return str_replace($_SERVER['DOCUMENT_ROOT'], '', $thumb_path);
        }
        
        return false;
    }
}

/**
 * Helper function to upload product image
 */
function uploadProductImage($file) {
    $uploader = new ImageUploader();
    return $uploader->uploadImage($file, 'product');
}

/**
 * Helper function to delete product image
 */
function deleteProductImage($image_path) {
    $uploader = new ImageUploader();
    return $uploader->deleteImage($image_path);
}

/**
 * Helper function to create product thumbnail
 */
function createProductThumbnail($image_path, $width = 300, $height = 200) {
    $uploader = new ImageUploader();
    return $uploader->createThumbnail($image_path, $width, $height);
}

/**
 * Validate image file before upload
 */
function validateImageFile($file) {
    try {
        $uploader = new ImageUploader();
        // This will throw exception if validation fails
        $reflection = new ReflectionClass($uploader);
        $method = $reflection->getMethod('validateUpload');
        $method->setAccessible(true);
        $method->invoke($uploader, $file);
        return true;
    } catch (Exception $e) {
        return $e->getMessage();
    }
}
?>
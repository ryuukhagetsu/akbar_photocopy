<?php
/**
 * Helper Functions
 * Akbar Photocopy - Functions untuk mengambil data dari database
 */

// Get the correct path to config/database.php regardless of where this file is called from
$config_path = dirname(__DIR__) . '/config/database.php';
if (file_exists($config_path)) {
    require_once $config_path;
} else {
    // Alternative paths if the structure is different
    $alt_paths = [
        '../config/database.php',
        '../../config/database.php',
        './config/database.php'
    ];
    
    $loaded = false;
    foreach ($alt_paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            $loaded = true;
            break;
        }
    }
    
    if (!$loaded) {
        die('Error: Cannot find config/database.php. Please check your file structure.');
    }
}

// Include upload helper if it exists
$upload_helper_path = __DIR__ . '/upload_helper.php';
if (file_exists($upload_helper_path)) {
    require_once $upload_helper_path;
}

/**
 * Fungsi untuk mengambil semua produk
 */
function getAllProducts($limit = null) {
    try {
        $db = getDB();
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.status != 'inactive'
                ORDER BY p.is_featured DESC, p.id DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting products: " . $e->getMessage());
        return [];
    }
}

/**
 * Fungsi untuk mengambil produk featured (untuk halaman utama)
 */
function getFeaturedProducts($limit = 6) {
    try {
        $db = getDB();
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.is_featured = 1 AND p.status != 'inactive'
                ORDER BY p.id DESC 
                LIMIT " . intval($limit);
        
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting featured products: " . $e->getMessage());
        return [];
    }
}

/**
 * Fungsi untuk mengambil produk berdasarkan kategori
 */
function getProductsByCategory($categoryId, $limit = null) {
    try {
        $db = getDB();
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.category_id = :category_id AND p.status != 'inactive'
                ORDER BY p.id DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting products by category: " . $e->getMessage());
        return [];
    }
}

/**
 * Fungsi untuk mengambil semua kategori
 */
function getAllCategories() {
    try {
        $db = getDB();
        $sql = "SELECT * FROM categories WHERE status = 'active' ORDER BY name";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting categories: " . $e->getMessage());
        return [];
    }
}

/**
 * Fungsi untuk mengambil semua layanan
 */
function getAllServices() {
    try {
        $db = getDB();
        $sql = "SELECT * FROM services WHERE status = 'active' ORDER BY id";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error getting services: " . $e->getMessage());
        return [];
    }
}

/**
 * Fungsi untuk format harga
 */
function formatPrice($price) {
    return 'Rp ' . number_format($price, 0, ',', '.');
}

/**
 * Fungsi untuk mendapatkan badge status
 */
function getProductBadge($product) {
    if ($product['is_bestseller']) {
        return '<div class="product-badge badge-bestseller"><i class="fas fa-fire me-1"></i>Terlaris</div>';
    } elseif ($product['is_promo']) {
        return '<div class="product-badge badge-promo"><i class="fas fa-percent me-1"></i>Promo</div>';
    } elseif ($product['status'] == 'coming_soon') {
        return '<div class="product-badge badge-new"><i class="fas fa-star me-1"></i>Segera</div>';
    }
    return '';
}

/**
 * Fungsi untuk mendapatkan status class CSS
 */
function getStatusClass($status) {
    switch($status) {
        case 'in_stock': return 'status-in-stock';
        case 'out_of_stock': return 'status-out-of-stock';
        case 'coming_soon': return 'status-coming-soon';
        default: return '';
    }
}

/**
 * Fungsi untuk mendapatkan status text dalam bahasa Indonesia
 */
function getStatusText($status) {
    switch($status) {
        case 'in_stock': return 'Tersedia';
        case 'out_of_stock': return 'Habis';
        case 'coming_soon': return 'Segera';
        default: return 'Unknown';
    }
}

/**
 * Fungsi untuk mendapatkan single product by ID
 */
function getProductById($id) {
    try {
        $db = getDB();
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.id = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Error getting product by ID: " . $e->getMessage());
        return null;
    }
}

/**
 * Fungsi untuk search produk
 */
function searchProducts($keyword, $limit = null) {
    try {
        $db = getDB();
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE (p.name LIKE :keyword OR p.description LIKE :keyword OR c.name LIKE :keyword)
                AND p.status != 'inactive'
                ORDER BY p.is_featured DESC, p.id DESC";
        
        if ($limit) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        $stmt = $db->prepare($sql);
        $searchTerm = '%' . $keyword . '%';
        $stmt->bindParam(':keyword', $searchTerm);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log("Error searching products: " . $e->getMessage());
        return [];
    }
}

/**
 * Fungsi untuk escape HTML (security)
 */
function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Fungsi untuk truncate text
 */
function truncateText($text, $length = 100) {
    if (strlen($text) > $length) {
        return substr($text, 0, $length) . '...';
    }
    return $text;
}

function generateReportsCSV($data, $filename = 'export') {
    if (empty($data)) {
        return false;
    }
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    // Add UTF-8 BOM for Excel compatibility
    echo "\xEF\xBB\xBF";
    
    $output = fopen('php://output', 'w');
    
    // Write header row
    fputcsv($output, array_keys($data[0]));
    
    // Write data rows
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    return true;
}


function generateReportsExcelHTML($data, $filename = 'export', $title = 'Report') {
    if (empty($data)) {
        return false;
    }
    
    // Set headers for Excel download
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    
    echo '<!DOCTYPE html>';
    echo '<html>';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<title>' . htmlspecialchars($title) . '</title>';
    echo '<style>';
    echo 'table { border-collapse: collapse; width: 100%; }';
    echo 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }';
    echo 'th { background-color: #f2f2f2; font-weight: bold; }';
    echo '.number { text-align: right; }';
    echo '.currency { text-align: right; }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    echo '<h2>' . htmlspecialchars($title) . '</h2>';
    echo '<p>Generated on: ' . date('d/m/Y H:i:s') . '</p>';
    
    echo '<table>';
    
    // Header row
    echo '<tr>';
    foreach (array_keys($data[0]) as $header) {
        echo '<th>' . htmlspecialchars($header) . '</th>';
    }
    echo '</tr>';
    
    // Data rows
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($row as $key => $value) {
            $class = '';
            if (is_numeric($value) && strpos($key, 'Harga') !== false) {
                $class = 'currency';
                $value = 'Rp ' . number_format($value, 0, ',', '.');
            } elseif (is_numeric($value) && in_array($key, ['Stok', 'ID', 'Jumlah'])) {
                $class = 'number';
            }
            
            echo '<td class="' . $class . '">' . htmlspecialchars($value) . '</td>';
        }
        echo '</tr>';
    }
    
    echo '</table>';
    echo '</body>';
    echo '</html>';
    
    return true;
}

/**
 * Get stock status text and class (rename agar tidak bentrok)
 * @param int $stock Stock amount
 * @return array
 */
function getReportsStockStatus($stock) {
    if ($stock <= 0) {
        return ['text' => 'Habis', 'class' => 'danger', 'icon' => 'times-circle'];
    } elseif ($stock <= 5) {
        return ['text' => 'Kritis', 'class' => 'danger', 'icon' => 'exclamation-triangle'];
    } elseif ($stock <= 10) {
        return ['text' => 'Rendah', 'class' => 'warning', 'icon' => 'exclamation-circle'];
    } elseif ($stock <= 50) {
        return ['text' => 'Sedang', 'class' => 'info', 'icon' => 'info-circle'];
    } else {
        return ['text' => 'Aman', 'class' => 'success', 'icon' => 'check-circle'];
    }
}

/**
 * Generate stock recommendation based on sales pattern and current stock
 * @param array $product Product data
 * @return array
 */
function generateStockRecommendation($product) {
    $recommendation = [
        'action' => 'maintain',
        'quantity' => 0,
        'reason' => 'Stok dalam kondisi normal',
        'priority' => 'low'
    ];
    
    $stock = $product['stock'];
    $price = $product['price'];
    $isFeatured = $product['is_featured'];
    $isBestseller = $product['is_bestseller'];
    $isPromo = $product['is_promo'];
    
    // Critical stock level
    if ($stock <= 5) {
        $recommendation['action'] = 'urgent_restock';
        $recommendation['quantity'] = max(50, $stock * 10);
        $recommendation['reason'] = 'Stok sangat rendah, perlu restocking segera';
        $recommendation['priority'] = 'urgent';
    }
    // Low stock level
    elseif ($stock <= 10) {
        $recommendation['action'] = 'restock';
        $recommendation['quantity'] = max(30, $stock * 5);
        $recommendation['reason'] = 'Stok rendah, pertimbangkan untuk restock';
        $recommendation['priority'] = 'high';
    }
    // High value products with medium stock
    elseif ($price >= 20000 && $stock <= 30) {
        $recommendation['action'] = 'increase_stock';
        $recommendation['quantity'] = $stock * 2;
        $recommendation['reason'] = 'Produk bernilai tinggi, tingkatkan stok untuk maksimalkan revenue';
        $recommendation['priority'] = 'medium';
    }
    // Bestseller or featured products
    elseif (($isBestseller || $isFeatured) && $stock <= 20) {
        $recommendation['action'] = 'priority_restock';
        $recommendation['quantity'] = $stock * 3;
        $recommendation['reason'] = 'Produk unggulan/terlaris, pastikan stok selalu tersedia';
        $recommendation['priority'] = 'high';
    }
    // Products on promotion
    elseif ($isPromo && $stock <= 15) {
        $recommendation['action'] = 'promo_restock';
        $recommendation['quantity'] = $stock * 4;
        $recommendation['reason'] = 'Produk sedang promo, antisipasi permintaan tinggi';
        $recommendation['priority'] = 'high';
    }
    // Overstocked items
    elseif ($stock > 100 && !$isBestseller && !$isFeatured) {
        $recommendation['action'] = 'reduce_or_promote';
        $recommendation['quantity'] = 0;
        $recommendation['reason'] = 'Stok berlebih, pertimbangkan promosi atau kurangi pembelian';
        $recommendation['priority'] = 'low';
    }
    
    return $recommendation;
}

/**
 * Generate category analysis
 * @param PDO $db Database connection
 * @return array
 */
function getReportsCategoryAnalysis($db) {
    $stmt = $db->prepare("
        SELECT 
            c.id,
            c.name,
            COUNT(p.id) as product_count,
            COALESCE(AVG(p.price), 0) as avg_price,
            COALESCE(SUM(p.stock), 0) as total_stock,
            COALESCE(SUM(p.stock * p.price), 0) as total_value,
            COALESCE(MIN(p.price), 0) as min_price,
            COALESCE(MAX(p.price), 0) as max_price,
            COUNT(CASE WHEN p.stock <= 10 THEN 1 END) as low_stock_count,
            COUNT(CASE WHEN p.is_featured = 1 THEN 1 END) as featured_count,
            COUNT(CASE WHEN p.is_promo = 1 THEN 1 END) as promo_count
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        WHERE c.status = 'active'
        GROUP BY c.id, c.name
        ORDER BY total_value DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Generate business insights from data
 * @param PDO $db Database connection
 * @return array
 */
function generateBusinessInsights($db) {
    $insights = [];
    
    // Get basic statistics
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_products,
            SUM(stock) as total_stock,
            SUM(stock * price) as total_value,
            AVG(price) as avg_price,
            COUNT(CASE WHEN stock <= 5 THEN 1 END) as critical_stock,
            COUNT(CASE WHEN stock <= 10 THEN 1 END) as low_stock,
            COUNT(CASE WHEN is_featured = 1 THEN 1 END) as featured_products,
            COUNT(CASE WHEN is_promo = 1 THEN 1 END) as promo_products
        FROM products
    ");
    $stmt->execute();
    $stats = $stmt->fetch();
    
    // Revenue potential analysis
    if ($stats['total_value'] > 0) {
        $insights['revenue_potential'] = [
            'total_inventory_value' => $stats['total_value'],
            'average_product_value' => $stats['avg_price'],
            'high_value_products' => $stats['total_products'] > 0 ? 
                round(($stats['total_value'] / $stats['total_products']), 2) : 0
        ];
    }
    
    // Stock health analysis
    $stockHealthScore = 100;
    if ($stats['total_products'] > 0) {
        $criticalPercentage = ($stats['critical_stock'] / $stats['total_products']) * 100;
        $lowStockPercentage = ($stats['low_stock'] / $stats['total_products']) * 100;
        
        $stockHealthScore -= ($criticalPercentage * 3); // Critical stock heavily penalized
        $stockHealthScore -= ($lowStockPercentage * 1.5); // Low stock moderately penalized
        $stockHealthScore = max(0, min(100, $stockHealthScore));
    }
    
    $insights['stock_health'] = [
        'score' => round($stockHealthScore, 1),
        'critical_count' => $stats['critical_stock'],
        'low_stock_count' => $stats['low_stock'],
        'status' => $stockHealthScore >= 80 ? 'excellent' : 
                   ($stockHealthScore >= 60 ? 'good' : 
                   ($stockHealthScore >= 40 ? 'fair' : 'poor'))
    ];
    
    // Marketing analysis
    if ($stats['total_products'] > 0) {
        $featuredPercentage = ($stats['featured_products'] / $stats['total_products']) * 100;
        $promoPercentage = ($stats['promo_products'] / $stats['total_products']) * 100;
        
        $insights['marketing_analysis'] = [
            'featured_percentage' => round($featuredPercentage, 1),
            'promo_percentage' => round($promoPercentage, 1),
            'marketing_coverage' => round(($featuredPercentage + $promoPercentage) / 2, 1)
        ];
    }
    
    return $insights;
}

/**
 * Export data to JSON format
 * @param array $data
 * @param string $filename
 */
function exportReportsToJSON($data, $filename = 'export') {
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="' . $filename . '.json"');
    
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

/**
 * Generate automated report summary
 * @param array $reportData All report data
 * @return string
 */
function generateReportSummary($reportData) {
    $summary = [];
    
    if (!empty($reportData['products'])) {
        $totalProducts = count($reportData['products']);
        $lowStockProducts = array_filter($reportData['products'], function($p) {
            return $p['stock'] <= 10;
        });
        $outOfStockProducts = array_filter($reportData['products'], function($p) {
            return $p['stock'] == 0;
        });
        
        $summary[] = "Total {$totalProducts} produk terdaftar dalam sistem.";
        
        if (count($lowStockProducts) > 0) {
            $summary[] = count($lowStockProducts) . " produk memiliki stok rendah (≤10 unit).";
        }
        
        if (count($outOfStockProducts) > 0) {
            $summary[] = count($outOfStockProducts) . " produk sudah habis dan perlu segera di-restock.";
        }
    }
    
    if (!empty($reportData['price_stats'])) {
        $stats = $reportData['price_stats'];
        $summary[] = "Nilai total inventori mencapai Rp " . number_format($stats['total_inventory_value'], 0, ',', '.') . ".";
        $summary[] = "Rata-rata harga produk adalah Rp " . number_format($stats['avg_price'], 0, ',', '.') . ".";
    }
    
    if (!empty($reportData['categories'])) {
        $topCategory = array_reduce($reportData['categories'], function($carry, $item) {
            return ($carry === null || $item['product_count'] > $carry['product_count']) ? $item : $carry;
        });
        
        if ($topCategory) {
            $summary[] = "Kategori '{$topCategory['name']}' memiliki produk terbanyak ({$topCategory['product_count']} produk).";
        }
    }
    
    return implode(' ', $summary);
}

/**
 * Get trending products (mock function - could be enhanced with actual sales data)
 * @param PDO $db
 * @param int $limit
 * @return array
 */
function getTrendingProducts($db, $limit = 5) {
    // For now, return featured and bestseller products
    // In real implementation, this would use sales data
    $stmt = $db->prepare("
        SELECT p.*, c.name as category_name
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE (p.is_featured = 1 OR p.is_bestseller = 1) 
        AND p.status = 'in_stock'
        ORDER BY p.is_bestseller DESC, p.is_featured DESC, p.stock DESC
        LIMIT :limit
    ");
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Calculate inventory turnover estimation
 * @param array $product
 * @return array
 */
function calculateInventoryTurnover($product) {
    // Mock calculation - in real scenario, this would use sales data
    $daysOfStock = 0;
    $turnoverRate = 'Unknown';
    
    if ($product['is_bestseller']) {
        $daysOfStock = max(7, $product['stock'] / 5); // Assume 5 units sold per day
        $turnoverRate = 'High';
    } elseif ($product['is_featured']) {
        $daysOfStock = max(14, $product['stock'] / 3); // Assume 3 units sold per day
        $turnoverRate = 'Medium';
    } elseif ($product['is_promo']) {
        $daysOfStock = max(10, $product['stock'] / 4); // Assume 4 units sold per day
        $turnoverRate = 'Medium-High';
    } else {
        $daysOfStock = max(30, $product['stock'] / 1); // Assume 1 unit sold per day
        $turnoverRate = 'Low';
    }
    
    return [
        'days_of_stock' => round($daysOfStock),
        'turnover_rate' => $turnoverRate,
        'reorder_suggestion' => $daysOfStock <= 14 ? 'Soon' : ($daysOfStock <= 7 ? 'Urgent' : 'Later')
    ];
}

/**
 * Log report generation activity (hanya jika fungsi logAdminActivity ada)
 * @param string $reportType
 * @param string $format
 * @param int $recordCount
 */
function logReportActivity($reportType, $format = 'view', $recordCount = 0) {
    try {
        if (function_exists('logAdminActivity')) {
            $message = "Generated {$reportType} report";
            if ($format !== 'view') {
                $message .= " (exported as {$format})";
            }
            if ($recordCount > 0) {
                $message .= " with {$recordCount} records";
            }
            
            logAdminActivity('GENERATE_REPORT', $message);
        }
    } catch (Exception $e) {
        error_log("Failed to log report activity: " . $e->getMessage());
    }
}

/**
 * Validate report parameters
 * @param array $params
 * @return array
 */
function validateReportParams($params) {
    $errors = [];
    
    if (isset($params['date_from']) && !empty($params['date_from'])) {
        if (!strtotime($params['date_from'])) {
            $errors[] = 'Format tanggal mulai tidak valid';
        }
    }
    
    if (isset($params['date_to']) && !empty($params['date_to'])) {
        if (!strtotime($params['date_to'])) {
            $errors[] = 'Format tanggal akhir tidak valid';
        }
    }
    
    if (isset($params['date_from'], $params['date_to']) && 
        !empty($params['date_from']) && !empty($params['date_to'])) {
        if (strtotime($params['date_from']) > strtotime($params['date_to'])) {
            $errors[] = 'Tanggal mulai tidak boleh lebih besar dari tanggal akhir';
        }
    }
    
    if (isset($params['min_price']) && !empty($params['min_price'])) {
        if (!is_numeric($params['min_price']) || $params['min_price'] < 0) {
            $errors[] = 'Harga minimum harus berupa angka positif';
        }
    }
    
    if (isset($params['max_price']) && !empty($params['max_price'])) {
        if (!is_numeric($params['max_price']) || $params['max_price'] < 0) {
            $errors[] = 'Harga maksimum harus berupa angka positif';
        }
    }
    
    if (isset($params['min_price'], $params['max_price']) && 
        !empty($params['min_price']) && !empty($params['max_price'])) {
        if (floatval($params['min_price']) > floatval($params['max_price'])) {
            $errors[] = 'Harga minimum tidak boleh lebih besar dari harga maksimum';
        }
    }
    
    return $errors;
}

/**
 * Utility function untuk sanitize filename (aman untuk export)
 * @param string $filename
 * @return string
 */
function sanitizeReportsFilename($filename) {
    return preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename);
}

/**
 * Format header text untuk export
 * @param string $header
 * @return string
 */
function formatReportsHeaderText($header) {
    $formatted = str_replace('_', ' ', $header);
    return ucwords($formatted);
}


?> 
<?php
// admin/reports/ajax_handler.php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../config/database.php';

// Check admin login
requireAdminLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$action = $_POST['action'] ?? '';

try {
    $db = getDB();
    
    switch ($action) {
        case 'get_low_stock_details':
            $threshold = intval($_POST['threshold'] ?? 10);
            
            $stmt = $db->prepare("
                SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.stock <= :threshold AND p.status = 'in_stock'
                ORDER BY p.stock ASC
            ");
            $stmt->bindParam(':threshold', $threshold, PDO::PARAM_INT);
            $stmt->execute();
            $products = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $products,
                'count' => count($products)
            ]);
            break;
            
        case 'get_category_analysis':
            $categoryId = intval($_POST['category_id'] ?? 0);
            
            if ($categoryId > 0) {
                $stmt = $db->prepare("
                    SELECT p.*, c.name as category_name
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id 
                    WHERE p.category_id = :category_id
                    ORDER BY p.price DESC
                ");
                $stmt->bindParam(':category_id', $categoryId, PDO::PARAM_INT);
            } else {
                $stmt = $db->prepare("
                    SELECT p.*, c.name as category_name
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id 
                    ORDER BY p.price DESC
                ");
            }
            
            $stmt->execute();
            $products = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $products
            ]);
            break;
            
        case 'get_price_range_analysis':
            $minPrice = floatval($_POST['min_price'] ?? 0);
            $maxPrice = floatval($_POST['max_price'] ?? 999999999);
            
            $stmt = $db->prepare("
                SELECT p.*, c.name as category_name
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.price BETWEEN :min_price AND :max_price
                ORDER BY p.price ASC
            ");
            $stmt->bindParam(':min_price', $minPrice);
            $stmt->bindParam(':max_price', $maxPrice);
            $stmt->execute();
            $products = $stmt->fetchAll();
            
            // Calculate statistics
            $totalValue = 0;
            $totalStock = 0;
            foreach ($products as $product) {
                $totalValue += $product['price'] * $product['stock'];
                $totalStock += $product['stock'];
            }
            
            echo json_encode([
                'success' => true,
                'data' => $products,
                'statistics' => [
                    'count' => count($products),
                    'total_value' => $totalValue,
                    'total_stock' => $totalStock,
                    'avg_price' => count($products) > 0 ? array_sum(array_column($products, 'price')) / count($products) : 0
                ]
            ]);
            break;
            
        case 'get_featured_analysis':
            $type = $_POST['type'] ?? 'featured'; // featured, bestseller, promo
            
            $validTypes = ['featured', 'bestseller', 'promo'];
            if (!in_array($type, $validTypes)) {
                throw new Exception('Invalid analysis type');
            }
            
            $column = 'is_' . $type;
            
            $stmt = $db->prepare("
                SELECT p.*, c.name as category_name
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.$column = 1
                ORDER BY p.price DESC
            ");
            $stmt->execute();
            $products = $stmt->fetchAll();
            
            echo json_encode([
                'success' => true,
                'data' => $products,
                'type' => $type
            ]);
            break;
            
        case 'generate_recommendations':
            // Generate smart recommendations based on data analysis
            $recommendations = [];
            
            // Check for products that need restocking
            $stmt = $db->prepare("
                SELECT COUNT(*) as count 
                FROM products 
                WHERE stock <= 5 AND status = 'in_stock'
            ");
            $stmt->execute();
            $criticalStock = $stmt->fetch()['count'];
            
            if ($criticalStock > 0) {
                $recommendations[] = [
                    'type' => 'urgent',
                    'title' => 'Restocking Urgent',
                    'message' => "$criticalStock produk memerlukan restocking segera (stok ≤ 5)",
                    'action' => 'Prioritaskan pembelian untuk produk dengan stok kritis'
                ];
            }
            
            // Check for high-value products with medium stock
            $stmt = $db->prepare("
                SELECT COUNT(*) as count 
                FROM products 
                WHERE price >= 20000 AND stock BETWEEN 6 AND 30
            ");
            $stmt->execute();
            $highValueMediumStock = $stmt->fetch()['count'];
            
            if ($highValueMediumStock > 0) {
                $recommendations[] = [
                    'type' => 'opportunity',
                    'title' => 'Peluang Revenue',
                    'message' => "$highValueMediumStock produk bernilai tinggi memiliki stok sedang",
                    'action' => 'Pertimbangkan menambah stok produk mahal untuk meningkatkan potensi revenue'
                ];
            }
            
            // Check category balance
            $stmt = $db->prepare("
                SELECT c.name, COUNT(p.id) as product_count 
                FROM categories c 
                LEFT JOIN products p ON c.id = p.category_id 
                WHERE c.status = 'active'
                GROUP BY c.id 
                ORDER BY product_count ASC 
                LIMIT 1
            ");
            $stmt->execute();
            $leastCategory = $stmt->fetch();
            
            if ($leastCategory && $leastCategory['product_count'] < 3) {
                $recommendations[] = [
                    'type' => 'balance',
                    'title' => 'Keseimbangan Kategori',
                    'message' => "Kategori '{$leastCategory['name']}' hanya memiliki {$leastCategory['product_count']} produk",
                    'action' => 'Pertimbangkan menambah variasi produk pada kategori yang kurang'
                ];
            }
            
            // Check for products without promotions
            $stmt = $db->prepare("
                SELECT COUNT(*) as count 
                FROM products 
                WHERE is_promo = 0 AND is_featured = 0 AND stock > 50
            ");
            $stmt->execute();
            $nonPromoHighStock = $stmt->fetch()['count'];
            
            if ($nonPromoHighStock > 0) {
                $recommendations[] = [
                    'type' => 'marketing',
                    'title' => 'Peluang Promosi',
                    'message' => "$nonPromoHighStock produk dengan stok tinggi belum dipromosikan",
                    'action' => 'Pertimbangkan membuat promo untuk produk dengan stok berlebih'
                ];
            }
            
            echo json_encode([
                'success' => true,
                'recommendations' => $recommendations
            ]);
            break;
            
        case 'export_custom':
            $filters = $_POST['filters'] ?? [];
            $format = $_POST['format'] ?? 'excel';
            
            // Build query based on filters
            $where = [];
            $params = [];
            
            if (!empty($filters['category_id'])) {
                $where[] = "p.category_id = :category_id";
                $params['category_id'] = $filters['category_id'];
            }
            
            if (!empty($filters['min_price'])) {
                $where[] = "p.price >= :min_price";
                $params['min_price'] = $filters['min_price'];
            }
            
            if (!empty($filters['max_price'])) {
                $where[] = "p.price <= :max_price";
                $params['max_price'] = $filters['max_price'];
            }
            
            if (!empty($filters['status'])) {
                $where[] = "p.status = :status";
                $params['status'] = $filters['status'];
            }
            
            if (!empty($filters['low_stock'])) {
                $where[] = "p.stock <= :stock_threshold";
                $params['stock_threshold'] = 10;
            }
            
            $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
            
            $stmt = $db->prepare("
                SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                $whereClause
                ORDER BY p.name ASC
            ");
            
            foreach ($params as $key => $value) {
                $stmt->bindValue(':' . $key, $value);
            }
            
            $stmt->execute();
            $products = $stmt->fetchAll();
            
            // Generate export data
            $exportData = [];
            foreach ($products as $product) {
                $exportData[] = [
                    'ID' => $product['id'],
                    'Nama' => $product['name'],
                    'Kategori' => $product['category_name'] ?? 'Tanpa Kategori',
                    'Harga' => $product['price'],
                    'Stok' => $product['stock'],
                    'Status' => $product['status'],
                    'Featured' => $product['is_featured'] ? 'Ya' : 'Tidak',
                    'Bestseller' => $product['is_bestseller'] ? 'Ya' : 'Tidak',
                    'Promo' => $product['is_promo'] ? 'Ya' : 'Tidak'
                ];
            }
            
            echo json_encode([
                'success' => true,
                'data' => $exportData,
                'filename' => 'custom_report_' . date('Y-m-d_H-i-s')
            ]);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (PDOException $e) {
    error_log("Reports AJAX Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Reports Error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
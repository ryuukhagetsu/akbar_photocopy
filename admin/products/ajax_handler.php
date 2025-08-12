<?php
require_once '../../includes/auth.php';

// Fix path untuk functions.php
$functions_path = dirname(__DIR__, 2) . '/includes/functions.php';
if (file_exists($functions_path)) {
    require_once $functions_path;
} else {
    require_once '../../includes/functions.php';
}

// Require admin login
requireAdminLogin();

// Set header untuk JSON response
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $db = getDB();
        
        switch ($_POST['action']) {
            case 'delete_product':
                $productId = intval($_POST['product_id']);
                
                // Validasi product exists
                $stmt = $db->prepare("SELECT id FROM products WHERE id = :id");
                $stmt->bindParam(':id', $productId);
                $stmt->execute();
                
                if (!$stmt->fetch()) {
                    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
                    exit();
                }
                
                // Delete product
                $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
                $stmt->bindParam(':id', $productId);
                $stmt->execute();
                
                logAdminActivity('DELETE_PRODUCT', "Deleted product ID: $productId");
                echo json_encode(['success' => true, 'message' => 'Produk berhasil dihapus']);
                break;
                
            case 'update_stock':
                $productId = intval($_POST['product_id']);
                $newStock = intval($_POST['new_stock']);
                
                // Validasi input
                if ($newStock < 0) {
                    echo json_encode(['success' => false, 'message' => 'Stok tidak boleh negatif']);
                    exit();
                }
                
                if ($newStock > 999999) {
                    echo json_encode(['success' => false, 'message' => 'Stok maksimal 999,999']);
                    exit();
                }
                
                // Update stock
                $stmt = $db->prepare("UPDATE products SET stock = :stock WHERE id = :id");
                $stmt->bindParam(':stock', $newStock);
                $stmt->bindParam(':id', $productId);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    logAdminActivity('UPDATE_STOCK', "Updated stock for product ID: $productId to $newStock");
                    echo json_encode(['success' => true, 'message' => 'Stok berhasil diupdate']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
                }
                break;
                
            case 'update_status':
                $productId = intval($_POST['product_id']);
                $newStatus = $_POST['new_status'] ?? '';
                
                // Validasi status
                $validStatuses = ['in_stock', 'out_of_stock', 'coming_soon'];
                if (!in_array($newStatus, $validStatuses)) {
                    echo json_encode(['success' => false, 'message' => 'Status tidak valid']);
                    exit();
                }
                
                // Update status
                $stmt = $db->prepare("UPDATE products SET status = :status WHERE id = :id");
                $stmt->bindParam(':status', $newStatus);
                $stmt->bindParam(':id', $productId);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    logAdminActivity('UPDATE_STATUS', "Updated product status ID: $productId to $newStatus");
                    
                    // Return status text untuk UI update
                    $statusText = [
                        'in_stock' => 'Tersedia',
                        'out_of_stock' => 'Habis',
                        'coming_soon' => 'Segera'
                    ];
                    
                    echo json_encode([
                        'success' => true, 
                        'message' => 'Status berhasil diupdate',
                        'new_status' => $newStatus,
                        'status_text' => $statusText[$newStatus]
                    ]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
                }
                break;
                
            default:
                echo json_encode(['success' => false, 'message' => 'Action tidak valid']);
        }
        
    } catch (PDOException $e) {
        error_log("AJAX Error: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    } catch (Exception $e) {
        error_log("General AJAX Error: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'System error: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request method or missing action'
    ]);
}
?>
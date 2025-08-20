<?php
/**
 * CMS Actions Handler
 * 
 * This file handles AJAX requests for CMS operations including featured products management.
 */

require_once '../includes/db.php';
require_once '../includes/session.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    switch ($action) {
        case 'add_featured':
            handleAddFeatured();
            break;
        case 'remove_featured':
            handleRemoveFeatured();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
    }
}

function handleAddFeatured() {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        exit;
    }
    
    // Check if product exists and is active
    $product = fetchRow("SELECT id, name FROM products WHERE id = ? AND is_active = 1", [$product_id]);
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }
    
    try {
        $sql = "UPDATE products SET is_featured = 1 WHERE id = ?";
        $stmt = getDBConnection()->prepare($sql);
        $stmt->execute([$product_id]);
        
        echo json_encode(['success' => true, 'message' => 'Product added to featured']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function handleRemoveFeatured() {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        exit;
    }
    
    try {
        $sql = "UPDATE products SET is_featured = 0 WHERE id = ?";
        $stmt = getDBConnection()->prepare($sql);
        $stmt->execute([$product_id]);
        
        echo json_encode(['success' => false, 'message' => 'Product removed from featured']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}
?>

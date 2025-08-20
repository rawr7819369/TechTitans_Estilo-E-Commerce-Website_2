<?php
/**
 * Get Product Data for AJAX
 * 
 * This file handles AJAX requests to fetch product data for editing in the admin panel.
 */

include '../includes/session.php';
include '../includes/db.php';

// Set JSON response header
header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Check if product ID is provided
$product_id = (int)($_GET['id'] ?? 0);

if (!$product_id) {
    echo json_encode(['success' => false, 'message' => 'Product ID is required']);
    exit;
}

try {
    // Get product data
    $sql = "SELECT * FROM products WHERE id = ?";
    $product = fetchRow($sql, [$product_id]);
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }
    
    echo json_encode(['success' => true, 'product' => $product]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>

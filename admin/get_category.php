<?php
/**
 * Get Category Data for AJAX
 * 
 * This file handles AJAX requests to fetch category data for editing in the admin panel.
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

// Check if category ID is provided
$category_id = (int)($_GET['id'] ?? 0);

if (!$category_id) {
    echo json_encode(['success' => false, 'message' => 'Category ID is required']);
    exit;
}

try {
    // Get category data
    $sql = "SELECT * FROM categories WHERE id = ?";
    $category = fetchRow($sql, [$category_id]);
    
    if (!$category) {
        echo json_encode(['success' => false, 'message' => 'Category not found']);
        exit;
    }
    
    echo json_encode(['success' => true, 'category' => $category]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>

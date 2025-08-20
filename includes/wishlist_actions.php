<?php
/**
 * Wishlist Actions Handler
 * 
 * This file handles wishlist operations including adding, removing, and fetching wishlist items.
 * Implements security measures and prevents duplicate wishlist entries.
 */

require_once 'db.php';
require_once 'session.php';

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    // Verify user is logged in
    if (!isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Please log in to use wishlist']);
        exit;
    }
    
    $user_id = $_SESSION['user_id'];
    
    switch ($action) {
        case 'add_to_wishlist':
            handleAddToWishlist($user_id);
            break;
        case 'remove_from_wishlist':
            handleRemoveFromWishlist($user_id);
            break;
        case 'get_wishlist':
            handleGetWishlist($user_id);
            break;
        case 'move_to_cart':
            handleMoveToCart($user_id);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            exit;
    }
}

function handleAddToWishlist($user_id) {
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
    
    // Check if already in wishlist
    $existing = fetchRow("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?", [$user_id, $product_id]);
    if ($existing) {
        echo json_encode(['success' => false, 'message' => 'Product already in wishlist']);
        exit;
    }
    
    try {
        $sql = "INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)";
        $stmt = getDBConnection()->prepare($sql);
        $stmt->execute([$user_id, $product_id]);
        
        echo json_encode(['success' => true, 'message' => 'Added to wishlist']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function handleRemoveFromWishlist($user_id) {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        exit;
    }
    
    try {
        $sql = "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?";
        $stmt = getDBConnection()->prepare($sql);
        $stmt->execute([$user_id, $product_id]);
        
        echo json_encode(['success' => true, 'message' => 'Removed from wishlist']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function handleGetWishlist($user_id) {
    $sql = "SELECT w.id, w.created_at, p.id as product_id, p.name, p.price, p.sale_price, 
                   p.image_url, p.stock_quantity, c.name as category_name
            FROM wishlist w
            JOIN products p ON w.product_id = p.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE w.user_id = ? AND p.is_active = 1
            ORDER BY w.created_at DESC";
    
    $wishlist_items = fetchAll($sql, [$user_id]);
    
    echo json_encode(['success' => true, 'wishlist' => $wishlist_items]);
}

function handleMoveToCart($user_id) {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        exit;
    }
    
    try {
        $pdo = getDBConnection();
        $pdo->beginTransaction();
        
        // Check if product is already in cart
        $existing_cart = fetchRow("SELECT id FROM cart_items WHERE user_id = ? AND product_id = ?", [$user_id, $product_id]);
        
        if ($existing_cart) {
            // Update quantity
            $sql = "UPDATE cart_items SET quantity = quantity + 1 WHERE user_id = ? AND product_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $product_id]);
        } else {
            // Add to cart
            $sql = "INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, 1)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$user_id, $product_id]);
        }
        
        // Remove from wishlist
        $sql = "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id, $product_id]);
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Moved to cart']);
    } catch (Exception $e) {
        $pdo->rollback();
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}
?>

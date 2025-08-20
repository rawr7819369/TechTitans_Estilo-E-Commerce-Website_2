<?php
/**
 * Cart Actions Handler
 * 
 * This file handles AJAX requests for cart operations like add, update, remove items.
 * Uses session-based cart for guest users and database cart for logged-in users.
 */

session_start();
include 'db.php';

// Set JSON response header
header('Content-Type: application/json');

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get action from POST data
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'add':
        handleAddToCart();
        break;
    case 'update':
        handleUpdateCart();
        break;
    case 'remove':
        handleRemoveFromCart();
        break;
    case 'clear':
        handleClearCart();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleAddToCart() {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);
    
    if (!$product_id || $quantity < 1) {
        echo json_encode(['success' => false, 'message' => 'Invalid product or quantity']);
        return;
    }
    
    // Check if product exists and is active
    $product = fetchRow("SELECT * FROM products WHERE id = ? AND is_active = 1", [$product_id]);
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        return;
    }
    
    // Check stock availability
    if ($product['stock_quantity'] < $quantity) {
        echo json_encode(['success' => false, 'message' => 'Insufficient stock']);
        return;
    }
    
    if (isset($_SESSION['user_id'])) {
        // Logged-in user: use database cart
        addToDatabaseCart($_SESSION['user_id'], $product_id, $quantity);
    } else {
        // Guest user: use session cart
        addToSessionCart($product_id, $quantity);
    }
}

function handleUpdateCart() {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);
    
    if (!$product_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        return;
    }
    
    if (isset($_SESSION['user_id'])) {
        updateDatabaseCart($_SESSION['user_id'], $product_id, $quantity);
    } else {
        updateSessionCart($product_id, $quantity);
    }
}

function handleRemoveFromCart() {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if (!$product_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        return;
    }
    
    if (isset($_SESSION['user_id'])) {
        removeFromDatabaseCart($_SESSION['user_id'], $product_id);
    } else {
        removeFromSessionCart($product_id);
    }
}

function handleClearCart() {
    if (isset($_SESSION['user_id'])) {
        clearDatabaseCart($_SESSION['user_id']);
    } else {
        clearSessionCart();
    }
}

// Database cart functions for logged-in users
function addToDatabaseCart($user_id, $product_id, $quantity) {
    try {
        $pdo = getDBConnection();
        
        // Check if item already exists in cart
        $existing = fetchRow("SELECT * FROM cart_items WHERE user_id = ? AND product_id = ?", [$user_id, $product_id]);
        
        if ($existing) {
            // Update existing item
            $new_quantity = $existing['quantity'] + $quantity;
            executeQuery("UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE id = ?", [$new_quantity, $existing['id']]);
        } else {
            // Add new item
            executeQuery("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)", [$user_id, $product_id, $quantity]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Added to cart successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function updateDatabaseCart($user_id, $product_id, $quantity) {
    try {
        if ($quantity <= 0) {
            // Remove item if quantity is 0 or negative
            executeQuery("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?", [$user_id, $product_id]);
        } else {
            // Update quantity
            executeQuery("UPDATE cart_items SET quantity = ?, updated_at = NOW() WHERE user_id = ? AND product_id = ?", [$quantity, $user_id, $product_id]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Cart updated successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function removeFromDatabaseCart($user_id, $product_id) {
    try {
        executeQuery("DELETE FROM cart_items WHERE user_id = ? AND product_id = ?", [$user_id, $product_id]);
        echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function clearDatabaseCart($user_id) {
    try {
        executeQuery("DELETE FROM cart_items WHERE user_id = ?", [$user_id]);
        echo json_encode(['success' => true, 'message' => 'Cart cleared successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Session cart functions for guest users
function addToSessionCart($product_id, $quantity) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    echo json_encode(['success' => true, 'message' => 'Added to cart successfully']);
}

function updateSessionCart($product_id, $quantity) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$product_id]);
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    echo json_encode(['success' => true, 'message' => 'Cart updated successfully']);
}

function removeFromSessionCart($product_id) {
    if (isset($_SESSION['cart'][$product_id])) {
        unset($_SESSION['cart'][$product_id]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
}

function clearSessionCart() {
    $_SESSION['cart'] = [];
    echo json_encode(['success' => true, 'message' => 'Cart cleared successfully']);
}
?>

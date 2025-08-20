<?php
/**
 * Order Actions Handler
 * 
 * This file handles order processing and checkout functionality.
 * Creates orders and order items from cart data.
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

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User must be logged in to place orders']);
    exit;
}

// Get action from POST data
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'create_order':
        handleCreateOrder();
        break;
    case 'get_order':
        handleGetOrder();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleCreateOrder() {
    global $pdo;
    
    try {
        $pdo = getDBConnection();
        $pdo->beginTransaction();
        
        $user_id = $_SESSION['user_id'];
        
        // Get cart items for the user
        $cart_sql = "SELECT ci.*, p.name, p.price, p.stock_quantity 
                     FROM cart_items ci 
                     JOIN products p ON ci.product_id = p.id 
                     WHERE ci.user_id = ? AND p.is_active = 1";
        $cart_items = fetchAll($cart_sql, [$user_id]);
        
        if (empty($cart_items)) {
            echo json_encode(['success' => false, 'message' => 'Cart is empty']);
            return;
        }
        
        // Validate stock availability
        foreach ($cart_items as $item) {
            if ($item['stock_quantity'] < $item['quantity']) {
                echo json_encode(['success' => false, 'message' => "Insufficient stock for {$item['name']}"]);
                return;
            }
        }
        
        // Calculate totals
        $subtotal = 0;
        foreach ($cart_items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        
        $shipping_amount = $subtotal > 50 ? 0 : 5.99;
        $tax_amount = $subtotal * 0.085; // 8.5% tax rate
        $total_amount = $subtotal + $shipping_amount + $tax_amount;
        
        // Generate order number
        $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());
        
        // Get shipping and billing addresses from form data
        $shipping_address = formatAddress($_POST);
        $billing_address = isset($_POST['billing_same']) && $_POST['billing_same'] === 'on' 
                          ? $shipping_address 
                          : formatBillingAddress($_POST);
        
        // Create order
        $order_sql = "INSERT INTO orders (user_id, order_number, status, subtotal, tax_amount, shipping_amount, total_amount, shipping_address, billing_address, payment_method, payment_status, notes) 
                      VALUES (?, ?, 'pending', ?, ?, ?, ?, ?, ?, ?, 'pending', ?)";
        
        $payment_method = $_POST['payment_method'] ?? 'credit_card';
        $notes = $_POST['notes'] ?? '';
        
        $stmt = $pdo->prepare($order_sql);
        $stmt->execute([
            $user_id, $order_number, $subtotal, $tax_amount, $shipping_amount, 
            $total_amount, $shipping_address, $billing_address, $payment_method, $notes
        ]);
        
        $order_id = $pdo->lastInsertId();
        
        // Create order items
        $order_item_sql = "INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, total_price) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($order_item_sql);
        
        foreach ($cart_items as $item) {
            $item_total = $item['price'] * $item['quantity'];
            $stmt->execute([
                $order_id, $item['product_id'], $item['name'], 
                $item['price'], $item['quantity'], $item_total
            ]);
            
            // Update product stock
            $new_stock = $item['stock_quantity'] - $item['quantity'];
            executeQuery("UPDATE products SET stock_quantity = ? WHERE id = ?", [$new_stock, $item['product_id']]);
        }
        
        // Clear user's cart
        executeQuery("DELETE FROM cart_items WHERE user_id = ?", [$user_id]);
        
        // Create notification for order placement
        createOrderNotification($user_id, $order_number, 'confirmed');
        
        $pdo->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'Order placed successfully!',
            'order_id' => $order_id,
            'order_number' => $order_number
        ]);
        
    } catch (Exception $e) {
        $pdo->rollback();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleGetOrder() {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $user_id = $_SESSION['user_id'];
    
    if (!$order_id) {
        echo json_encode(['success' => false, 'message' => 'Order ID is required']);
        return;
    }
    
    try {
        // Get order details
        $order_sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
        $order = fetchRow($order_sql, [$order_id, $user_id]);
        
        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            return;
        }
        
        // Get order items
        $items_sql = "SELECT oi.*, p.image_url 
                      FROM order_items oi 
                      LEFT JOIN products p ON oi.product_id = p.id 
                      WHERE oi.order_id = ?";
        $order_items = fetchAll($items_sql, [$order_id]);
        
        echo json_encode([
            'success' => true,
            'order' => $order,
            'items' => $order_items
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function formatAddress($data) {
    $address = [];
    $address[] = $data['firstName'] . ' ' . $data['lastName'];
    $address[] = $data['address'];
    if (!empty($data['address2'])) {
        $address[] = $data['address2'];
    }
    $address[] = $data['city'] . ', ' . $data['state'] . ' ' . $data['zipCode'];
    $address[] = $data['country'] ?? 'USA';
    $address[] = 'Phone: ' . $data['phone'];
    
    return implode("\n", $address);
}

function formatBillingAddress($data) {
    $address = [];
    $address[] = $data['billingFirstName'] . ' ' . $data['billingLastName'];
    $address[] = $data['billingAddress'];
    if (!empty($data['billingAddress2'])) {
        $address[] = $data['billingAddress2'];
    }
    $address[] = $data['billingCity'] . ', ' . $data['billingState'] . ' ' . $data['billingZipCode'];
    $address[] = $data['billingCountry'] ?? 'USA';
    
    return implode("\n", $address);
}

// Helper function to create order notifications
function createOrderNotification($user_id, $order_number, $status, $message = null) {
    $type = 'order_update';
    $title = 'Order ' . ucfirst($status);
    
    if (!$message) {
        switch ($status) {
            case 'confirmed':
                $message = "Your order #{$order_number} has been confirmed and is being processed.";
                break;
            case 'processing':
                $message = "Your order #{$order_number} is now being processed.";
                break;
            case 'shipped':
                $message = "Your order #{$order_number} has been shipped and is on its way to you.";
                break;
            case 'delivered':
                $message = "Your order #{$order_number} has been delivered successfully.";
                break;
            case 'cancelled':
                $message = "Your order #{$order_number} has been cancelled.";
                break;
            default:
                $message = "Your order #{$order_number} status has been updated to {$status}.";
        }
    }
    
    try {
        $sql = "INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)";
        executeQuery($sql, [$user_id, $type, $title, $message]);
        return true;
    } catch (Exception $e) {
        error_log("Error creating order notification: " . $e->getMessage());
        return false;
    }
}
?>

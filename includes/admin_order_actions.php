<?php
/**
 * Admin Order Actions Handler
 * 
 * This file handles admin order operations including fetching orders, order details, and status updates.
 * Implements security measures to ensure only authenticated admin users can access.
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

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit;
}

// Get action from POST data
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'get_orders':
        handleGetOrders();
        break;
    case 'get_order_details':
        handleGetOrderDetails();
        break;
    case 'update_order_status':
        handleUpdateOrderStatus();
        break;
    case 'get_order_statistics':
        handleGetOrderStatistics();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleGetOrders() {
    $page = (int)($_POST['page'] ?? 1);
    $limit = (int)($_POST['limit'] ?? 10);
    $status_filter = $_POST['status'] ?? '';
    $payment_method_filter = $_POST['payment_method'] ?? '';
    $date_filter = $_POST['date'] ?? '';
    $search = $_POST['search'] ?? '';
    
    $offset = ($page - 1) * $limit;
    
    try {
        // Build WHERE clause
        $where_conditions = [];
        $params = [];
        
        if (!empty($status_filter)) {
            $where_conditions[] = "o.status = ?";
            $params[] = $status_filter;
        }
        
        if (!empty($payment_method_filter)) {
            $where_conditions[] = "o.payment_method = ?";
            $params[] = $payment_method_filter;
        }
        
        if (!empty($date_filter)) {
            $where_conditions[] = "DATE(o.created_at) = ?";
            $params[] = $date_filter;
        }
        
        if (!empty($search)) {
            $where_conditions[] = "(o.order_number LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
        
        // Get total count
        $count_sql = "SELECT COUNT(*) as total FROM orders o 
                      JOIN users u ON o.user_id = u.id 
                      $where_clause";
        $count_result = fetchRow($count_sql, $params);
        $total_orders = $count_result['total'];
        
        // Get orders with user information
        $sql = "SELECT o.*, u.name as customer_name, u.email as customer_email 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                $where_clause 
                ORDER BY o.created_at DESC 
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $orders = fetchAll($sql, $params);
        
        // Format orders for display
        $formatted_orders = [];
        foreach ($orders as $order) {
            $formatted_orders[] = [
                'id' => $order['id'],
                'order_number' => $order['order_number'],
                'customer_name' => htmlspecialchars($order['customer_name']),
                'customer_email' => htmlspecialchars($order['customer_email']),
                'status' => $order['status'],
                'total_amount' => $order['total_amount'],
                'payment_method' => $order['payment_method'],
                'payment_status' => $order['payment_status'],
                'created_at' => formatOrderDate($order['created_at']),
                'updated_at' => formatOrderDate($order['updated_at'])
            ];
        }
        
        echo json_encode([
            'success' => true,
            'orders' => $formatted_orders,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => ceil($total_orders / $limit),
                'total_orders' => $total_orders,
                'limit' => $limit
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleGetOrderDetails() {
    $order_id = (int)($_POST['order_id'] ?? 0);
    
    if (!$order_id) {
        echo json_encode(['success' => false, 'message' => 'Order ID is required']);
        return;
    }
    
    try {
        // Get order details with user information
        $order_sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone 
                      FROM orders o 
                      JOIN users u ON o.user_id = u.id 
                      WHERE o.id = ?";
        $order = fetchRow($order_sql, [$order_id]);
        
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
        
        // Format order details
        $formatted_order = [
            'id' => $order['id'],
            'order_number' => $order['order_number'],
            'status' => $order['status'],
            'customer_name' => htmlspecialchars($order['customer_name']),
            'customer_email' => htmlspecialchars($order['customer_email']),
            'customer_phone' => htmlspecialchars($order['customer_phone']),
            'subtotal' => $order['subtotal'],
            'tax_amount' => $order['tax_amount'],
            'shipping_amount' => $order['shipping_amount'],
            'total_amount' => $order['total_amount'],
            'shipping_address' => nl2br(htmlspecialchars($order['shipping_address'])),
            'billing_address' => nl2br(htmlspecialchars($order['billing_address'])),
            'payment_method' => $order['payment_method'],
            'payment_status' => $order['payment_status'],
            'notes' => htmlspecialchars($order['notes']),
            'created_at' => formatOrderDate($order['created_at']),
            'updated_at' => formatOrderDate($order['updated_at']),
            'items' => []
        ];
        
        // Format order items
        foreach ($order_items as $item) {
            $formatted_order['items'][] = [
                'id' => $item['id'],
                'product_name' => htmlspecialchars($item['product_name']),
                'product_price' => $item['product_price'],
                'quantity' => $item['quantity'],
                'total_price' => $item['total_price'],
                'image_url' => $item['image_url'] ?: 'assets/images/products/default.jpg'
            ];
        }
        
        echo json_encode([
            'success' => true,
            'order' => $formatted_order
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleUpdateOrderStatus() {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';
    
    if (!$order_id) {
        echo json_encode(['success' => false, 'message' => 'Order ID is required']);
        return;
    }
    
    if (!in_array($new_status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        return;
    }
    
    try {
        // Get current order details
        $order = fetchRow("SELECT * FROM orders WHERE id = ?", [$order_id]);
        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found']);
            return;
        }
        
        $old_status = $order['status'];
        
        // Update order status
        $update_sql = "UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        executeQuery($update_sql, [$new_status, $order_id]);
        
        // Create notification for customer
        if ($new_status !== $old_status) {
            createOrderNotification($order['user_id'], $order['order_number'], $new_status);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Order status updated successfully',
            'new_status' => $new_status
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleGetOrderStatistics() {
    try {
        // Get total orders
        $total_orders = fetchRow("SELECT COUNT(*) as count FROM orders")['count'];
        
        // Get orders by status
        $status_stats = fetchAll("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
        
        // Get recent orders (last 7 days)
        $recent_orders = fetchRow("SELECT COUNT(*) as count FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")['count'];
        
        // Get total revenue
        $total_revenue = fetchRow("SELECT SUM(total_amount) as total FROM orders WHERE status != 'cancelled'")['total'] ?? 0;
        
        // Get average order value
        $avg_order_value = fetchRow("SELECT AVG(total_amount) as avg FROM orders WHERE status != 'cancelled'")['avg'] ?? 0;
        
        // Format status statistics
        $status_data = [];
        foreach ($status_stats as $stat) {
            $status_data[$stat['status']] = (int)$stat['count'];
        }
        
        echo json_encode([
            'success' => true,
            'statistics' => [
                'total_orders' => (int)$total_orders,
                'recent_orders' => (int)$recent_orders,
                'total_revenue' => round($total_revenue, 2),
                'avg_order_value' => round($avg_order_value, 2),
                'status_breakdown' => $status_data
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function formatOrderDate($date_string) {
    $date = new DateTime($date_string);
    return $date->format('M j, Y g:i A');
}

// Helper function to create order notifications (reuse from notification_actions.php)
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

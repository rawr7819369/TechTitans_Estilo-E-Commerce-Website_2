<?php
/**
 * Customer Order Actions Handler
 * 
 * This file handles customer order operations including fetching orders and order details.
 * Implements security measures to ensure only authenticated customers can access their own orders.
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
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit;
}

// Get action from POST data
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'get_order_details':
        handleGetOrderDetails();
        break;
    case 'get_orders':
        handleGetOrders();
        break;
    case 'get_order_statistics':
        handleGetOrderStatistics();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleGetOrderDetails() {
    $order_id = (int)($_POST['order_id'] ?? 0);
    
    if (!$order_id) {
        echo json_encode(['success' => false, 'message' => 'Order ID is required']);
        return;
    }
    
    try {
        // Get order details with user information - ensure user can only access their own orders
        $order_sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone 
                      FROM orders o 
                      JOIN users u ON o.user_id = u.id 
                      WHERE o.id = ? AND o.user_id = ?";
        $order = fetchRow($order_sql, [$order_id, $_SESSION['user_id']]);
        
        if (!$order) {
            echo json_encode(['success' => false, 'message' => 'Order not found or access denied']);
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

function handleGetOrders() {
    $page = (int)($_POST['page'] ?? 1);
    $limit = (int)($_POST['limit'] ?? 10);
    $status_filter = $_POST['status'] ?? '';
    $payment_method_filter = $_POST['payment_method'] ?? '';
    $date_filter = $_POST['date'] ?? '';
    $search = $_POST['search'] ?? '';
    
    $offset = ($page - 1) * $limit;
    
    try {
        // Build WHERE clause - always include user_id for security
        $where_conditions = ["o.user_id = ?"];
        $params = [$_SESSION['user_id']];
        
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
            $where_conditions[] = "(o.order_number LIKE ? OR oi.product_name LIKE ?)";
            $search_param = "%$search%";
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        
        // Get total count
        $count_sql = "SELECT COUNT(DISTINCT o.id) as total FROM orders o 
                      LEFT JOIN order_items oi ON o.id = oi.order_id 
                      $where_clause";
        $count_result = fetchRow($count_sql, $params);
        $total_orders = $count_result['total'];
        
        // Get orders with item count
        $sql = "SELECT o.*, COUNT(oi.id) as item_count 
                FROM orders o 
                LEFT JOIN order_items oi ON o.id = oi.order_id 
                $where_clause 
                GROUP BY o.id 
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
                'status' => $order['status'],
                'total_amount' => $order['total_amount'],
                'payment_method' => $order['payment_method'],
                'payment_status' => $order['payment_status'],
                'item_count' => $order['item_count'],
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

function handleGetOrderStatistics() {
    try {
        // Get order statistics for the current user only
        $stats_sql = "SELECT 
                        COUNT(*) as total_orders,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                        SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
                        SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped_orders,
                        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
                        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                        SUM(total_amount) as total_spent,
                        AVG(total_amount) as avg_order_value
                      FROM orders 
                      WHERE user_id = ?";
        
        $stats = fetchRow($stats_sql, [$_SESSION['user_id']]);
        
        // Get recent orders (last 7 days)
        $recent_sql = "SELECT COUNT(*) as count FROM orders 
                       WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        $recent_orders = fetchRow($recent_sql, [$_SESSION['user_id']]);
        
        // Get orders by status for charts
        $status_breakdown_sql = "SELECT status, COUNT(*) as count FROM orders 
                                 WHERE user_id = ? AND status != 'cancelled' 
                                 GROUP BY status";
        $status_breakdown = fetchAll($status_breakdown_sql, [$_SESSION['user_id']]);
        
        // Format status breakdown
        $status_data = [];
        foreach ($status_breakdown as $stat) {
            $status_data[$stat['status']] = (int)$stat['count'];
        }
        
        echo json_encode([
            'success' => true,
            'statistics' => [
                'total_orders' => (int)$stats['total_orders'],
                'pending_orders' => (int)$stats['pending_orders'],
                'processing_orders' => (int)$stats['processing_orders'],
                'shipped_orders' => (int)$stats['shipped_orders'],
                'delivered_orders' => (int)$stats['delivered_orders'],
                'cancelled_orders' => (int)$stats['cancelled_orders'],
                'recent_orders' => (int)$recent_orders['count'],
                'total_spent' => round($stats['total_spent'] ?? 0, 2),
                'avg_order_value' => round($stats['avg_order_value'] ?? 0, 2),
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

// Helper function to validate user access to order
function validateOrderAccess($order_id, $user_id) {
    try {
        $sql = "SELECT id FROM orders WHERE id = ? AND user_id = ?";
        $order = fetchRow($sql, [$order_id, $user_id]);
        return $order !== false;
    } catch (Exception $e) {
        return false;
    }
}
?>

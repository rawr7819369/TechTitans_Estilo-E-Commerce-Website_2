<?php
/**
 * Notification Actions Handler
 * 
 * This file handles notification operations including fetching, marking as read, and managing notifications.
 * Implements security measures to ensure users can only access their own notifications.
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
    echo json_encode(['success' => false, 'message' => 'User must be logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// Get action from POST data
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'get_notifications':
        handleGetNotifications();
        break;
    case 'mark_as_read':
        handleMarkAsRead();
        break;
    case 'mark_all_as_read':
        handleMarkAllAsRead();
        break;
    case 'get_unread_count':
        handleGetUnreadCount();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleGetNotifications() {
    global $user_id;
    
    $limit = (int)($_POST['limit'] ?? 10);
    $offset = (int)($_POST['offset'] ?? 0);
    
    try {
        // Get notifications for the current user
        $sql = "SELECT * FROM notifications 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?";
        $notifications = fetchAll($sql, [$user_id, $limit, $offset]);
        
        // Format notifications for display
        $formatted_notifications = [];
        foreach ($notifications as $notification) {
            $formatted_notifications[] = [
                'id' => $notification['id'],
                'type' => $notification['type'],
                'title' => htmlspecialchars($notification['title']),
                'message' => htmlspecialchars($notification['message']),
                'is_read' => (bool)$notification['is_read'],
                'created_at' => formatNotificationDate($notification['created_at'])
            ];
        }
        
        echo json_encode([
            'success' => true,
            'notifications' => $formatted_notifications
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleMarkAsRead() {
    global $user_id;
    
    $notification_id = (int)($_POST['notification_id'] ?? 0);
    
    if (!$notification_id) {
        echo json_encode(['success' => false, 'message' => 'Notification ID is required']);
        return;
    }
    
    try {
        // Mark specific notification as read (only for the current user)
        $sql = "UPDATE notifications SET is_read = 1 
                WHERE id = ? AND user_id = ?";
        $result = executeQuery($sql, [$notification_id, $user_id]);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'message' => 'Notification marked as read'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Notification not found or already read']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleMarkAllAsRead() {
    global $user_id;
    
    try {
        // Mark all notifications as read for the current user
        $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
        executeQuery($sql, [$user_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleGetUnreadCount() {
    global $user_id;
    
    try {
        // Get count of unread notifications for the current user
        $sql = "SELECT COUNT(*) as count FROM notifications 
                WHERE user_id = ? AND is_read = 0";
        $result = fetchRow($sql, [$user_id]);
        
        $unread_count = (int)$result['count'];
        
        echo json_encode([
            'success' => true,
            'unread_count' => $unread_count
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function formatNotificationDate($date_string) {
    $date = new DateTime($date_string);
    $now = new DateTime();
    $diff = $now->diff($date);
    
    if ($diff->days == 0) {
        if ($diff->h == 0) {
            if ($diff->i == 0) {
                return 'Just now';
            }
            return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
        }
        return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    } elseif ($diff->days == 1) {
        return 'Yesterday';
    } elseif ($diff->days < 7) {
        return $diff->days . ' day' . ($diff->days > 1 ? 's' : '') . ' ago';
    } elseif ($diff->days < 30) {
        $weeks = floor($diff->days / 7);
        return $weeks . ' week' . ($weeks > 1 ? 's' : '') . ' ago';
    } else {
        return $date->format('M j, Y');
    }
}

// Helper function to create notifications (used by other parts of the system)
function createNotification($user_id, $type, $title, $message) {
    try {
        $sql = "INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)";
        executeQuery($sql, [$user_id, $type, $title, $message]);
        return true;
    } catch (Exception $e) {
        error_log("Error creating notification: " . $e->getMessage());
        return false;
    }
}

// Helper function to create order-related notifications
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
    
    return createNotification($user_id, $type, $title, $message);
}

// Helper function to create system notifications
function createSystemNotification($user_id, $title, $message) {
    return createNotification($user_id, 'system_message', $title, $message);
}
?>

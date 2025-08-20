<?php
/**
 * Review Actions Handler
 * 
 * This file handles review operations including adding, fetching, and managing reviews.
 * Implements security measures and prevents duplicate reviews.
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
    case 'add_review':
        handleAddReview();
        break;
    case 'get_reviews':
        handleGetReviews();
        break;
    case 'get_review_stats':
        handleGetReviewStats();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function handleAddReview() {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'You must be logged in to submit a review']);
        return;
    }
    
    $user_id = $_SESSION['user_id'];
    $product_id = (int)($_POST['product_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    
    // Validation
    if (!$product_id || $product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product']);
        return;
    }
    
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
        return;
    }
    
    if (empty($comment)) {
        echo json_encode(['success' => false, 'message' => 'Please provide a comment']);
        return;
    }
    
    if (strlen($comment) > 1000) {
        echo json_encode(['success' => false, 'message' => 'Comment is too long (maximum 1000 characters)']);
        return;
    }
    
    // Check if product exists and is active
    $product = fetchRow("SELECT * FROM products WHERE id = ? AND is_active = 1", [$product_id]);
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        return;
    }
    
    // Check if user has already reviewed this product
    $existing_review = fetchRow("SELECT * FROM reviews WHERE user_id = ? AND product_id = ?", [$user_id, $product_id]);
    if ($existing_review) {
        echo json_encode(['success' => false, 'message' => 'You have already reviewed this product']);
        return;
    }
    
    try {
        // Insert the review
        $sql = "INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)";
        executeQuery($sql, [$product_id, $user_id, $rating, $comment]);
        
        // Get updated review statistics
        $stats = getReviewStats($product_id);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Review submitted successfully!',
            'stats' => $stats
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleGetReviews() {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if (!$product_id || $product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        return;
    }
    
    try {
        // Get reviews with user information
        $sql = "SELECT r.*, u.name as user_name 
                FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.product_id = ? 
                ORDER BY r.created_at DESC";
        $reviews = fetchAll($sql, [$product_id]);
        
        // Format reviews for display
        $formatted_reviews = [];
        foreach ($reviews as $review) {
            $formatted_reviews[] = [
                'id' => $review['id'],
                'rating' => $review['rating'],
                'comment' => htmlspecialchars($review['comment']),
                'user_name' => htmlspecialchars($review['user_name']),
                'created_at' => formatDate($review['created_at'])
            ];
        }
        
        echo json_encode([
            'success' => true,
            'reviews' => $formatted_reviews
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function handleGetReviewStats() {
    $product_id = (int)($_POST['product_id'] ?? 0);
    
    if (!$product_id || $product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        return;
    }
    
    try {
        $stats = getReviewStats($product_id);
        echo json_encode([
            'success' => true,
            'stats' => $stats
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getReviewStats($product_id) {
    // Get total reviews and average rating
    $sql = "SELECT COUNT(*) as total_reviews, AVG(rating) as avg_rating 
            FROM reviews WHERE product_id = ?";
    $result = fetchRow($sql, [$product_id]);
    
    $total_reviews = (int)$result['total_reviews'];
    $avg_rating = $result['avg_rating'] ? round($result['avg_rating'], 1) : 0;
    
    // Get rating distribution
    $distribution_sql = "SELECT rating, COUNT(*) as count 
                        FROM reviews 
                        WHERE product_id = ? 
                        GROUP BY rating 
                        ORDER BY rating DESC";
    $distribution = fetchAll($distribution_sql, [$product_id]);
    
    // Create rating distribution array
    $rating_distribution = array_fill(1, 5, 0); // Initialize with 0 for ratings 1-5
    foreach ($distribution as $item) {
        $rating_distribution[$item['rating']] = (int)$item['count'];
    }
    
    return [
        'total_reviews' => $total_reviews,
        'average_rating' => $avg_rating,
        'rating_distribution' => $rating_distribution
    ];
}

function formatDate($date_string) {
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
?>

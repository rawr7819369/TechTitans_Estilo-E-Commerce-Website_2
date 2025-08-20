<?php
$page_title = 'Product Details';
include '../includes/header.php';
include '../includes/db.php';

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    header('Location: products.php');
    exit;
}

// Get product details
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ? AND p.is_active = 1";

$product = fetchRow($sql, [$product_id]);

if (!$product) {
    header('Location: products.php');
    exit;
}

// Get review statistics
function getReviewStats($product_id) {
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

// Get reviews for this product
$reviews_sql = "SELECT r.*, u.name as user_name 
                FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.product_id = ? 
                ORDER BY r.created_at DESC 
                LIMIT 10";
$reviews = fetchAll($reviews_sql, [$product_id]);

// Check if current user has already reviewed this product
$user_has_reviewed = false;
if (isset($_SESSION['user_id'])) {
    $existing_review = fetchRow("SELECT * FROM reviews WHERE user_id = ? AND product_id = ?", 
                               [$_SESSION['user_id'], $product_id]);
    $user_has_reviewed = $existing_review ? true : false;
}

$review_stats = getReviewStats($product_id);

// Get related products (same category, excluding current product)
$related_sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 
                ORDER BY p.created_at DESC 
                LIMIT 4";

$related_products = fetchAll($related_sql, [$product['category_id'], $product_id]);

// Get product images
$images_sql = "SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC";
$product_images = fetchAll($images_sql, [$product_id]);

// If no additional images, use the main image
if (empty($product_images) && $product['image_url']) {
    $product_images = [['image_url' => $product['image_url'], 'alt_text' => $product['name']]];
}

$page_title = $product['name'];
?>

<div class="container mt-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="products.php">Products</a></li>
            <?php if ($product['category_name']): ?>
                <li class="breadcrumb-item">
                    <a href="products.php?category=<?php echo $product['category_id']; ?>">
                        <?php echo htmlspecialchars($product['category_name']); ?>
                    </a>
                </li>
            <?php endif; ?>
            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
        </ol>
    </nav>

    <div class="row">
        <!-- Product Images -->
        <div class="col-md-6">
            <div class="product-gallery">
                <!-- Main Image -->
                <div class="main-image-container mb-3">
                    <?php
                    $mainImage = !empty($product_images[0]['image_url']) ? '../' . $product_images[0]['image_url'] : '../assets/images/no-image.png';
                    $mainImage = str_replace(' ', '%20', $mainImage);
                    $mainAlt = htmlspecialchars($product_images[0]['alt_text'] ?: $product['name']);
                    ?>
                    <img id="mainImage" 
                         src="<?php echo $mainImage; ?>" 
                         alt="<?php echo $mainAlt; ?>" 
                         class="img-fluid rounded"
                         onerror="this.onerror=null; this.src='../assets/images/no-image.png';">
                </div>
                
                <!-- Thumbnail Images -->
                <?php if (count($product_images) > 1): ?>
                    <div class="thumbnail-images">
                        <div class="row">
                            <?php foreach ($product_images as $index => $image): ?>
                                <div class="col-3 mb-2">
                                    <?php
                                    $thumbImage = !empty($image['image_url']) ? '../' . $image['image_url'] : '../assets/images/no-image.png';
                                    $thumbImage = str_replace(' ', '%20', $thumbImage);
                                    $thumbAlt = htmlspecialchars($image['alt_text'] ?: $product['name']);
                                    ?>
                                    <img src="<?php echo $thumbImage; ?>" 
                                         alt="<?php echo $thumbAlt; ?>" 
                                         class="img-fluid rounded thumbnail-image <?php echo $index === 0 ? 'active' : ''; ?>"
                                         onerror="this.onerror=null; this.src='../assets/images/no-image.png';"
                                         onclick="changeMainImage(this, '<?php echo $thumbImage; ?>', '<?php echo $thumbAlt; ?>')">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Product Info -->
        <div class="col-md-6">
            <div class="product-info">
                <h1 class="product-title mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <!-- Price -->
                <div class="product-price mb-4">
                    <?php 
                    $price = (float)($product['price'] ?? 0);
                    $salePrice = isset($product['sale_price']) ? (float)$product['sale_price'] : null;
                    $hasSale = $salePrice && $salePrice < $price;
                    
                    if ($hasSale): 
                        $formattedPrice = '₱' . number_format($price, 0, '.', ',');
                        $formattedSalePrice = '₱' . number_format($salePrice, 0, '.', ',');
                    ?>
                        <div class="d-flex align-items-center">
                            <span class="sale-price text-danger h2 fw-bold me-3"><?php echo $formattedSalePrice; ?></span>
                            <span class="original-price text-muted text-decoration-line-through"><?php echo $formattedPrice; ?></span>
                            <?php if ($price > 0): ?>
                                <?php $discountPercent = round((($price - $salePrice) / $price) * 100); ?>
                                <span class="badge bg-danger ms-2">Save <?php echo $discountPercent; ?>%</span>
                            <?php endif; ?>
                        </div>
                    <?php else: 
                        $formattedPrice = '₱' . number_format($price, 0, '.', ',');
                    ?>
                        <span class="price h2 fw-bold"><?php echo $formattedPrice; ?></span>
                    <?php endif; ?>
                </div>

                <!-- Rating Summary -->
                <div class="rating-summary mb-3">
                    <div class="d-flex align-items-center">
                        <div class="stars me-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if ($i <= $review_stats['average_rating']): ?>
                                    <i class="fas fa-star text-warning"></i>
                                <?php else: ?>
                                    <i class="far fa-star text-warning"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <span class="rating-text">
                            <?php echo $review_stats['average_rating']; ?> out of 5
                        </span>
                        <span class="review-count text-muted ms-2">
                            (<?php echo $review_stats['total_reviews']; ?> reviews)
                        </span>
                    </div>
                </div>

                <!-- Description -->
                <div class="product-description mb-4">
                    <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                </div>

                <!-- Stock Status -->
                <div class="stock-status mb-3">
                    <?php if ($product['stock_quantity'] > 0): ?>
                        <span class="badge bg-success">In Stock (<?php echo $product['stock_quantity']; ?> available)</span>
                    <?php else: ?>
                        <span class="badge bg-danger">Out of Stock</span>
                    <?php endif; ?>
                </div>

                <!-- Add to Cart Form -->
                <?php if ($product['stock_quantity'] > 0): ?>
                    <form id="addToCartForm" class="mb-4">
                        <div class="row">
                            <div class="col-md-4">
                                <label for="quantity" class="form-label">Quantity</label>
                                <input type="number" class="form-control" id="quantity" name="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>">
                            </div>
                            <div class="col-md-8 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="fas fa-cart-plus"></i> Add to Cart
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Product Details -->
                <div class="product-details">
                    <h5>Product Details</h5>
                    <ul class="list-unstyled">
                        <?php if ($product['sku']): ?>
                            <li><strong>SKU:</strong> <?php echo htmlspecialchars($product['sku']); ?></li>
                        <?php endif; ?>
                        <?php if ($product['category_name']): ?>
                            <li><strong>Category:</strong> <?php echo htmlspecialchars($product['category_name']); ?></li>
                        <?php endif; ?>
                        <?php if ($product['weight']): ?>
                            <li><strong>Weight:</strong> <?php echo $product['weight']; ?> lbs</li>
                        <?php endif; ?>
                        <?php if ($product['dimensions']): ?>
                            <li><strong>Dimensions:</strong> <?php echo htmlspecialchars($product['dimensions']); ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Reviews Section -->
    <div class="reviews-section mt-5">
        <h3>Customer Reviews</h3>
        
        <!-- Overall Rating Summary -->
        <div class="overall-rating mb-4">
            <div class="row">
                <div class="col-md-4">
                    <div class="rating-summary-card text-center p-3 border rounded">
                        <h4><?php echo $review_stats['average_rating']; ?></h4>
                        <div class="stars mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if ($i <= $review_stats['average_rating']): ?>
                                    <i class="fas fa-star text-warning"></i>
                                <?php else: ?>
                                    <i class="far fa-star text-warning"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <p class="mb-0"><?php echo $review_stats['total_reviews']; ?> reviews</p>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="rating-bars">
                        <?php for ($rating = 5; $rating >= 1; $rating--): ?>
                            <div class="rating-bar d-flex align-items-center mb-2">
                                <span class="rating-label me-2"><?php echo $rating; ?> stars</span>
                                <div class="progress flex-grow-1 me-2" style="height: 8px;">
                                    <?php 
                                    $percentage = $review_stats['total_reviews'] > 0 
                                        ? ($review_stats['rating_distribution'][$rating] / $review_stats['total_reviews']) * 100 
                                        : 0;
                                    ?>
                                    <div class="progress-bar bg-warning" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                                <span class="rating-count text-muted small"><?php echo $review_stats['rating_distribution'][$rating]; ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Write Review Form -->
        <?php if (isset($_SESSION['user_id']) && !$user_has_reviewed): ?>
            <div class="write-review mb-4">
                <h5>Write a Review</h5>
                <form id="reviewForm">
                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                    <div class="mb-3">
                        <label class="form-label">Rating</label>
                        <div class="star-rating">
                            <input type="radio" name="rating" value="5" id="star5" class="star-input">
                            <label for="star5" class="star-label"><i class="far fa-star"></i></label>
                            <input type="radio" name="rating" value="4" id="star4" class="star-input">
                            <label for="star4" class="star-label"><i class="far fa-star"></i></label>
                            <input type="radio" name="rating" value="3" id="star3" class="star-input">
                            <label for="star3" class="star-label"><i class="far fa-star"></i></label>
                            <input type="radio" name="rating" value="2" id="star2" class="star-input">
                            <label for="star2" class="star-label"><i class="far fa-star"></i></label>
                            <input type="radio" name="rating" value="1" id="star1" class="star-input">
                            <label for="star1" class="star-label"><i class="far fa-star"></i></label>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="reviewComment" class="form-label">Your Review</label>
                        <textarea class="form-control" id="reviewComment" name="comment" rows="4" 
                                  placeholder="Share your experience with this product..." maxlength="1000"></textarea>
                        <div class="form-text">Maximum 1000 characters</div>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit Review</button>
                </form>
            </div>
        <?php elseif (isset($_SESSION['user_id']) && $user_has_reviewed): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> You have already reviewed this product.
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> Please <a href="login.php">log in</a> to write a review.
            </div>
        <?php endif; ?>

        <!-- Reviews List -->
        <div class="reviews-list">
            <h5>Recent Reviews</h5>
            <div id="reviewsContainer">
                <?php if (empty($reviews)): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> No reviews yet. Be the first to review this product!
                    </div>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-item card mb-3">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                        <div class="stars mb-1">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= $review['rating']): ?>
                                                    <i class="fas fa-star text-warning"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star text-warning"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></small>
                                    </div>
                                </div>
                                <p class="review-content mb-0"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($related_products)): ?>
        <div class="related-products mt-5">
            <h3>Related Products</h3>
            <div class="row">
                <?php foreach ($related_products as $related): ?>
                    <div class="col-md-3 mb-4">
                        <div class="product-card">
                            <img src="<?php echo htmlspecialchars($related['image_url'] ?: 'https://via.placeholder.com/300x200?text=' . urlencode($related['name'])); ?>" 
                                 alt="<?php echo htmlspecialchars($related['name']); ?>" class="card-img-top">
                            <div class="product-card-body">
                                <h6 class="product-title"><?php echo htmlspecialchars($related['name']); ?></h6>
                                <p class="product-price">$<?php echo number_format($related['price'], 2); ?></p>
                                <a href="product_details.php?id=<?php echo $related['id']; ?>" class="btn btn-outline-primary btn-sm">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function changeMainImage(thumbnail, imageUrl, altText) {
    // Update main image
    document.getElementById('mainImage').src = imageUrl;
    document.getElementById('mainImage').alt = altText;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail-image').forEach(img => {
        img.classList.remove('active');
    });
    thumbnail.classList.add('active');
}

// Add to cart functionality
document.getElementById('addToCartForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const quantity = document.getElementById('quantity').value;
    const productId = <?php echo $product_id; ?>;
    
    // Add to cart via AJAX
    fetch('../includes/cart_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=add&product_id=' + productId + '&quantity=' + quantity
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            const button = document.querySelector('#addToCartForm button[type="submit"]');
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-check"></i> Added to Cart!';
            button.classList.remove('btn-primary');
            button.classList.add('btn-success');
            
            setTimeout(() => {
                button.innerHTML = originalText;
                button.classList.remove('btn-success');
                button.classList.add('btn-primary');
            }, 2000);
            
            // Update cart count if available
            if (typeof updateCartCount === 'function') {
                updateCartCount();
            }
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error adding to cart');
    });
});

// Star rating functionality
document.querySelectorAll('.star-input').forEach(input => {
    input.addEventListener('change', function() {
        const rating = this.value;
        const starLabels = document.querySelectorAll('.star-label');
        
        // Update star display
        starLabels.forEach((label, index) => {
            const icon = label.querySelector('i');
            if (index < rating) {
                icon.className = 'fas fa-star text-warning';
            } else {
                icon.className = 'far fa-star text-warning';
            }
        });
    });
});

// Review form submission
document.getElementById('reviewForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    formData.append('action', 'add_review');
    
    // Validate rating
    const rating = formData.get('rating');
    if (!rating) {
        alert('Please select a rating');
        return;
    }
    
    // Validate comment
    const comment = formData.get('comment').trim();
    if (!comment) {
        alert('Please provide a review comment');
        return;
    }
    
    // Submit review
    fetch('../includes/review_actions.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Review submitted successfully!');
            location.reload(); // Reload page to show new review
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error submitting review');
    });
});
</script>

<?php include '../includes/footer.php'; ?>

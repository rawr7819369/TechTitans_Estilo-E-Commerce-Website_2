<?php
$page_title = 'My Wishlist';
include '../includes/header.php';
include '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get wishlist items
$wishlist_sql = "SELECT w.id, w.created_at, p.id as product_id, p.name, p.price, p.sale_price, 
                         p.image_url, p.stock_quantity, c.name as category_name
                  FROM wishlist w
                  JOIN products p ON w.product_id = p.id
                  LEFT JOIN categories c ON p.category_id = c.id
                  WHERE w.user_id = ? AND p.is_active = 1
                  ORDER BY w.created_at DESC";
$wishlist_items = fetchAll($wishlist_sql, [$_SESSION['user_id']]);
?>

<div class="container py-5">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h2 mb-0">
                    <i class="fas fa-heart text-danger"></i> My Wishlist
                </h1>
                <a href="products.php" class="btn btn-outline-primary">
                    <i class="fas fa-arrow-left"></i> Continue Shopping
                </a>
            </div>
            
            <?php if (empty($wishlist_items)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-heart fa-4x text-muted mb-3"></i>
                    <h3>Your wishlist is empty</h3>
                    <p class="text-muted">Start adding products you love to your wishlist!</p>
                    <a href="products.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-shopping-bag"></i> Browse Products
                    </a>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($wishlist_items as $item): ?>
                        <div class="col-lg-4 col-md-6 mb-4" data-product-id="<?php echo $item['product_id']; ?>">
                            <div class="card h-100 wishlist-card">
                                <div class="position-relative">
                                    <img src="<?php echo $item['image_url'] ? '../' . $item['image_url'] : '../assets/images/products/default.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                         class="card-img-top product-image"
                                         onerror="this.src='../assets/images/products/default.jpg'">
                                    
                                    <!-- Wishlist Badge -->
                                    <div class="wishlist-badge position-absolute top-0 end-0 m-2">
                                        <i class="fas fa-heart text-danger"></i>
                                    </div>
                                    
                                    <!-- Stock Status -->
                                    <?php if ($item['stock_quantity'] <= 0): ?>
                                        <div class="stock-badge position-absolute top-0 start-0 m-2">
                                            <span class="badge bg-danger">Out of Stock</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h5>
                                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($item['category_name']); ?></p>
                                    
                                    <div class="price-section mb-3">
                                        <?php if ($item['sale_price'] && $item['sale_price'] < $item['price']): ?>
                                            <span class="text-decoration-line-through text-muted me-2">₱<?php echo number_format($item['price'], 2); ?></span>
                                            <span class="h5 text-danger mb-0">₱<?php echo number_format($item['sale_price'], 2); ?></span>
                                        <?php else: ?>
                                            <span class="h5 text-primary mb-0">₱<?php echo number_format($item['price'], 2); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mt-auto">
                                        <div class="d-grid gap-2">
                                            <?php if ($item['stock_quantity'] > 0): ?>
                                                <button class="btn btn-primary" onclick="moveToCart(<?php echo $item['product_id']; ?>)">
                                                    <i class="fas fa-shopping-cart"></i> Move to Cart
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-secondary" disabled>
                                                    <i class="fas fa-times"></i> Out of Stock
                                                </button>
                                            <?php endif; ?>
                                            
                                            <button class="btn btn-outline-danger" onclick="removeFromWishlist(<?php echo $item['product_id']; ?>)">
                                                <i class="fas fa-trash"></i> Remove
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card-footer text-muted small">
                                    <i class="fas fa-clock"></i> Added <?php echo date('M j, Y', strtotime($item['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Wishlist Actions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h5 class="mb-1">Wishlist Summary</h5>
                                        <p class="text-muted mb-0"><?php echo count($wishlist_items); ?> items in your wishlist</p>
                                    </div>
                                    <div>
                                        <a href="products.php" class="btn btn-outline-primary me-2">
                                            <i class="fas fa-plus"></i> Add More Items
                                        </a>
                                        <a href="cart.php" class="btn btn-primary">
                                            <i class="fas fa-shopping-cart"></i> View Cart
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function moveToCart(productId) {
    if (confirm('Move this item to your cart?')) {
        fetch('../includes/wishlist_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=move_to_cart&product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('success', data.message);
                // Remove the item from the wishlist display
                document.querySelector(`[data-product-id="${productId}"]`).remove();
                updateWishlistCount();
            } else {
                showAlert('danger', data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('danger', 'An error occurred. Please try again.');
        });
    }
}

function removeFromWishlist(productId) {
    if (confirm('Remove this item from your wishlist?')) {
        fetch('../includes/wishlist_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=remove_from_wishlist&product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('success', data.message);
                // Remove the item from the wishlist display
                document.querySelector(`[data-product-id="${productId}"]`).remove();
                updateWishlistCount();
                
                // Check if wishlist is now empty
                if (document.querySelectorAll('.wishlist-card').length === 0) {
                    location.reload(); // Reload to show empty state
                }
            } else {
                showAlert('danger', data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('danger', 'An error occurred. Please try again.');
        });
    }
}

function updateWishlistCount() {
    // Update wishlist count in header if it exists
    const wishlistCount = document.querySelector('.wishlist-count');
    if (wishlistCount) {
        const currentCount = parseInt(wishlistCount.textContent) || 0;
        wishlistCount.textContent = Math.max(0, currentCount - 1);
    }
}

function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    const container = document.querySelector('.container');
    container.insertBefore(alertDiv, container.firstChild);
    
    // Auto-dismiss after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}
</script>

<style>
.wishlist-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border: 1px solid #e9ecef;
}

.wishlist-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

.wishlist-badge {
    background: rgba(255,255,255,0.9);
    border-radius: 50%;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.stock-badge {
    z-index: 1;
}

.product-image {
    height: 250px;
    object-fit: cover;
}

.price-section {
    min-height: 40px;
}

.card-footer {
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
}
</style>

<?php include '../includes/footer.php'; ?>

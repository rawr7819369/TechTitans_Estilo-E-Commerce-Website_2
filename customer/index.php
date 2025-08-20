<?php
$page_title = 'Home';
include '../includes/header.php';
include '../includes/db.php';

// Get featured products
$featured_products = fetchAll("SELECT p.*, c.name as category_name 
                               FROM products p 
                               LEFT JOIN categories c ON p.category_id = c.id 
                               WHERE p.is_featured = 1 AND p.is_active = 1 
                               ORDER BY p.created_at DESC 
                               LIMIT 8");

// Get category counts
$category_stats = fetchAll("SELECT c.id, c.name, c.slug, COUNT(p.id) as product_count 
                           FROM categories c 
                           LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1 
                           WHERE c.parent_id IS NULL 
                           GROUP BY c.id, c.name, c.slug 
                           ORDER BY c.name");

// Reorder/replace homepage categories to: Accessories, Men's Apparel, Women's Apparel, Kids Apparel
$desired_slugs = ['accessories', 'mens-apparel', 'womens-apparel', 'kids-apparel'];
$desired_names = [
    'Accessories',
    "Men's Apparel",
    "Women's Apparel",
    'Kids Apparel'
];

$ordered_categories = [];
foreach ($desired_slugs as $index => $slug) {
    $nameFallback = $desired_names[$index];
    foreach ($category_stats as $cat) {
        $catSlug = isset($cat['slug']) ? strtolower($cat['slug']) : '';
        $catName = isset($cat['name']) ? $cat['name'] : '';
        if ($catSlug === $slug || strcasecmp($catName, $nameFallback) === 0) {
            $ordered_categories[] = $cat;
            break;
        }
    }
}

// Build final list for homepage.
// Preferred: accessories + specific apparel categories if they exist.
// Fallback: rename existing generic categories (Clothing, Electronics, Home & Garden)
// to Men's, Women's, Kids while preserving IDs and counts.
$categories_for_home = [];
if (count($ordered_categories) >= 2) { // at least accessories + one apparel
    // Ensure Accessories is first if present
    usort($ordered_categories, function($a, $b) {
        $aSlug = strtolower($a['slug'] ?? '');
        $bSlug = strtolower($b['slug'] ?? '');
        if ($aSlug === 'accessories') return -1;
        if ($bSlug === 'accessories') return 1;
        return strcmp($a['name'], $b['name']);
    });
    $categories_for_home = $ordered_categories;
} else {
    // Fallback mapping
    $map = [
        'clothing' => "Men's Apparel",
        'electronics' => "Women's Apparel",
        'home & garden' => 'Kids Apparel',
    ];
    $accessories = null;
    $mapped = [];
    foreach ($category_stats as $cat) {
        $nameLower = strtolower($cat['name'] ?? '');
        if ($nameLower === 'accessories') {
            $accessories = $cat;
            continue;
        }
        foreach ($map as $from => $to) {
            if ($nameLower === $from) {
                $newCat = $cat;
                $newCat['name'] = $to;
                $mapped[$from] = $newCat;
            }
        }
    }
    if ($accessories) {
        $categories_for_home[] = $accessories;
    }
    // Order: Men, Women, Kids if present
    foreach (['clothing', 'electronics', 'home & garden'] as $key) {
        if (isset($mapped[$key])) {
            $categories_for_home[] = $mapped[$key];
        }
    }
    // If still empty, just show whatever we have
    if (empty($categories_for_home)) {
        $categories_for_home = $category_stats;
    }
}
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="hero-title">🇵🇭 Estilo Filipino Clothing</h1>
                <p class="hero-subtitle">Celebrate Philippine heritage with authentic Filipino clothing and accessories. From traditional Terno to modern streetwear, discover the beauty of Filipino fashion.</p>
                <div class="hero-buttons">
                    <a href="products.php" class="btn btn-primary btn-lg me-3">
                        <i class="fas fa-tshirt"></i> Shop Collection
                    </a>
                    <a href="#featured-products" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-star"></i> Featured Items
                    </a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <div class="hero-image-placeholder">
                    <i class="fas fa-flag fa-6x text-white mb-3"></i>
                    <p class="text-white">Authentic Filipino Fashion</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Categories -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Shop by Category</h2>
        <div class="row">
            <?php foreach ($categories_for_home as $category): ?>
            <div class="col-md-3 mb-4">
                <div class="category-card text-center h-100">
                    <div class="card-body">
                        <div class="category-icon mb-3">
                            <?php if (strpos(strtolower($category['name']), 'women') !== false): ?>
                                <i class="fas fa-female fa-3x text-primary"></i>
                            <?php elseif (strpos(strtolower($category['name']), 'men') !== false): ?>
                                <i class="fas fa-male fa-3x text-primary"></i>
                            <?php elseif (strpos(strtolower($category['name']), 'kids') !== false): ?>
                                <i class="fas fa-child fa-3x text-primary"></i>
                            <?php else: ?>
                                <i class="fas fa-gem fa-3x text-primary"></i>
                            <?php endif; ?>
                        </div>
                        <h5 class="card-title"><?php echo htmlspecialchars($category['name']); ?></h5>
                        <p class="card-text"><?php echo $category['product_count']; ?> products</p>
                        <a href="products.php?category=<?php echo $category['id']; ?>" class="btn btn-primary">Browse <?php echo htmlspecialchars($category['name']); ?></a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Products -->
<section id="featured-products" class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-5">Featured Filipino Collection</h2>
        <div class="row" id="productsGrid">
            <?php if (!empty($featured_products)): ?>
                <?php foreach ($featured_products as $product): ?>
                <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                    <div class="product-card h-100">
                        <div class="product-image-container">
                            <div class="image-skeleton"></div>
                            <img src="<?php echo htmlspecialchars($product['image_url'] ?: '../assets/images/products/default.jpg'); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                 class="card-img-top"
                                 onerror="this.src='../assets/images/products/default.jpg'"
                                 loading="lazy"
                                 onload="this.classList.add('loaded')"
                                 onerror="this.classList.add('error')">
                            <div class="featured-badge">
                                <i class="fas fa-star"></i> Featured
                            </div>
                            <div class="product-overlay">
                                <a href="product_details.php?id=<?php echo $product['id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <button class="btn btn-outline-danger btn-sm mt-2" 
                                            onclick="toggleWishlist(<?php echo $product['id']; ?>, this)"
                                            data-product-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-heart"></i>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="product-card-body">
                            <div class="category-badge">
                                <?php echo htmlspecialchars($product['category_name']); ?>
                            </div>
                            <h5 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                            <p class="product-description">
                                <?php echo htmlspecialchars(substr($product['description'], 0, 80)) . (strlen($product['description']) > 80 ? '...' : ''); ?>
                            </p>
                            <div class="product-price">
                                ₱<?php echo number_format($product['price'], 2); ?>
                            </div>
                            <div class="actions">
                                <?php if ($product['stock_quantity'] > 0): ?>
                                    <button class="btn btn-primary add-to-cart" data-product-id="<?php echo $product['id']; ?>">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-secondary" disabled>
                                        <i class="fas fa-times"></i> Out of Stock
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No featured products available at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-4">
            <a href="products.php" class="btn btn-primary btn-lg">
                <i class="fas fa-eye"></i> View All Products
            </a>
        </div>
    </div>
</section>

<!-- Special Offers -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5">Special Offers</h2>
        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="offer-card bg-gradient text-white">
                    <div class="card-body text-center">
                        <h3 class="card-title">🇵🇭 Free Shipping</h3>
                        <p class="card-text">On orders over ₱2,500</p>
                        <a href="products.php" class="btn btn-light">Shop Now</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-4">
                <div class="offer-card bg-gradient text-white">
                    <div class="card-body text-center">
                        <h3 class="card-title">🎉 New Customer Discount</h3>
                        <p class="card-text">Get 10% off your first order</p>
                        <a href="register.php" class="btn btn-light">Sign Up Now</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Cultural Heritage Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h2>Celebrating Filipino Heritage</h2>
                <p class="lead">At Estilo, we believe in preserving and promoting the rich cultural heritage of the Philippines through fashion. Our clothing combines traditional Filipino craftsmanship with modern design sensibilities.</p>
                <ul class="heritage-features">
                    <li><i class="fas fa-check text-success"></i> Handcrafted by local Filipino artisans</li>
                    <li><i class="fas fa-check text-success"></i> Traditional Filipino patterns and designs</li>
                    <li><i class="fas fa-check text-success"></i> Sustainable and eco-friendly materials</li>
                    <li><i class="fas fa-check text-success"></i> Supporting local Filipino communities</li>
                </ul>
                <a href="products.php" class="btn btn-primary">Explore Our Collection</a>
            </div>
            <div class="col-lg-6 text-center">
                <div class="heritage-image">
                    <i class="fas fa-heart fa-5x text-primary mb-3"></i>
                    <p class="text-muted">Made with Filipino Pride</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Newsletter Signup -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <h3>Stay Updated with Estilo</h3>
                <p class="text-muted">Get the latest updates on new collections, special offers, and Filipino fashion trends.</p>
                <form class="newsletter-form">
                    <div class="input-group mb-3">
                        <input type="email" class="form-control" placeholder="Enter your email address">
                        <button class="btn btn-primary" type="submit">Subscribe</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
// Wishlist functionality
function toggleWishlist(productId, button) {
    const isInWishlist = button.classList.contains('btn-danger');
    const action = isInWishlist ? 'remove_from_wishlist' : 'add_to_wishlist';
    
    fetch('../includes/wishlist_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=' + action + '&product_id=' + productId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (action === 'add_to_wishlist') {
                button.classList.remove('btn-outline-danger');
                button.classList.add('btn-danger');
                button.title = 'Remove from Wishlist';
            } else {
                button.classList.remove('btn-danger');
                button.classList.add('btn-outline-danger');
                button.title = 'Add to Wishlist';
            }
            
            // Update wishlist count in header
            updateWishlistCount();
            showAlert('success', data.message);
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('danger', 'An error occurred. Please try again.');
    });
}

function updateWishlistCount() {
    const wishlistCount = document.querySelector('.wishlist-count');
    if (wishlistCount) {
        const currentCount = parseInt(wishlistCount.textContent) || 0;
        if (currentCount > 0) {
            wishlistCount.style.display = 'inline';
        } else {
            wishlistCount.style.display = 'none';
        }
    }
}

function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alertDiv.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(alertDiv);
    
    // Auto-dismiss after 3 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 3000);
}

// Check wishlist status on page load
document.addEventListener('DOMContentLoaded', function() {
    const wishlistButtons = document.querySelectorAll('[onclick*="toggleWishlist"]');
    wishlistButtons.forEach(button => {
        const productId = button.getAttribute('data-product-id');
        checkWishlistStatus(productId, button);
    });
});

function checkWishlistStatus(productId, button) {
    if (button && productId) {
        fetch('../includes/wishlist_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=get_wishlist&product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.wishlist) {
                const isInWishlist = data.wishlist.some(item => item.product_id == productId);
                if (isInWishlist) {
                    button.classList.remove('btn-outline-danger');
                    button.classList.add('btn-danger');
                    button.title = 'Remove from Wishlist';
                }
            }
        })
        .catch(error => console.error('Error checking wishlist status:', error));
    }
}
</script>

<?php include '../includes/footer.php'; ?>

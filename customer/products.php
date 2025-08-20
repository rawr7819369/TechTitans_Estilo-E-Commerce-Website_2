<?php
$page_title = 'Filipino Clothing Collection';
include '../includes/header.php';
include '../includes/db.php';

// Get search parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Build the query
$where_conditions = ['p.is_active = 1'];
$params = [];

if (!empty($search)) {
    $where_conditions[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($category > 0) {
    $where_conditions[] = 'p.category_id = ?';
    $params[] = $category;
}

if ($min_price > 0) {
    $where_conditions[] = 'p.price >= ?';
    $params[] = $min_price;
}

if ($max_price > 0) {
    $where_conditions[] = 'p.price <= ?';
    $params[] = $max_price;
}

$where_clause = implode(' AND ', $where_conditions);

// Build sort clause
$sort_clause = 'p.name ASC';
switch ($sort) {
    case 'name-desc':
        $sort_clause = 'p.name DESC';
        break;
    case 'price':
        $sort_clause = 'p.price ASC';
        break;
    case 'price-desc':
        $sort_clause = 'p.price DESC';
        break;
    case 'newest':
        $sort_clause = 'p.created_at DESC';
        break;
    case 'featured':
        $sort_clause = 'p.is_featured DESC, p.name ASC';
        break;
}

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM products p WHERE $where_clause";
$total_result = fetchRow($count_sql, $params);
$total_products = $total_result ? $total_result['total'] : 0;
$total_pages = ceil($total_products / $per_page);

// Get products
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE $where_clause 
        ORDER BY $sort_clause 
        LIMIT $per_page OFFSET $offset";

$products = fetchAll($sql, $params);

// Get categories for filter
$categories = fetchAll("SELECT id, name, slug FROM categories WHERE parent_id IS NULL ORDER BY name");
$subcategories = fetchAll("SELECT id, name, slug, parent_id FROM categories WHERE parent_id IS NOT NULL ORDER BY name");

// Map generic seed names to apparel-focused labels for display only
$category_name_map = [
    'clothing' => "Men's Apparel",
    'electronics' => "Women's Apparel",
    'home & garden' => 'Kids Apparel',
];

foreach ($categories as &$catRef) {
    $nameLower = strtolower($catRef['name'] ?? '');
    if (isset($category_name_map[$nameLower])) {
        $catRef['name'] = $category_name_map[$nameLower];
    }
}
unset($catRef);
?>

<!-- Hero Section -->
<div class="hero-section text-center mb-5">
    <div class="container">
        <h1 class="display-4 mb-3">🇵🇭 Estilo Filipino Collection</h1>
        <p class="lead mb-4">Discover authentic Filipino clothing and accessories that celebrate our rich cultural heritage</p>
        <div class="row justify-content-center">
            <div class="col-md-8">
                <form method="GET" action="" class="search-form">
                    <div class="input-group">
                        <input type="text" class="form-control form-control-lg" name="search" 
                               placeholder="Search for Filipino clothing, accessories..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-primary btn-lg" type="submit">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="row">
        <!-- Sidebar Filters -->
        <div class="col-lg-3">
            <div class="filters-sidebar">
                <h5><i class="fas fa-filter"></i> Filters</h5>
                <form method="GET" action="" id="filterForm">
                    <!-- Search -->
                    <div class="mb-4">
                        <label for="search" class="form-label">Search Products</label>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Search products...">
                    </div>

                    <!-- Category Filter -->
                    <div class="mb-4">
                        <h6>Categories</h6>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="category" value="0" 
                                   id="cat-all" <?php echo $category == 0 ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="cat-all">
                                <strong>All Categories</strong>
                            </label>
                        </div>
                        <?php foreach ($categories as $cat): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="category" 
                                   value="<?php echo $cat['id']; ?>" 
                                   id="cat-<?php echo $cat['id']; ?>" 
                                   <?php echo $category == $cat['id'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="cat-<?php echo $cat['id']; ?>">
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Price Range Filter -->
                    <div class="mb-4">
                        <h6>Price Range (₱)</h6>
                        <div class="mb-2">
                            <label for="min_price" class="form-label">Min Price</label>
                            <input type="number" class="form-control" id="min_price" name="min_price" 
                                   value="<?php echo $min_price; ?>" min="0" step="100" placeholder="0">
                        </div>
                        <div class="mb-2">
                            <label for="max_price" class="form-label">Max Price</label>
                            <input type="number" class="form-control" id="max_price" name="max_price" 
                                   value="<?php echo $max_price; ?>" min="0" step="100" placeholder="5000">
                        </div>
                    </div>

                    <!-- Sort Options -->
                    <div class="mb-4">
                        <h6>Sort By</h6>
                        <select class="form-select" id="sort" name="sort">
                            <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Name A-Z</option>
                            <option value="name-desc" <?php echo $sort == 'name-desc' ? 'selected' : ''; ?>>Name Z-A</option>
                            <option value="price" <?php echo $sort == 'price' ? 'selected' : ''; ?>>Price Low to High</option>
                            <option value="price-desc" <?php echo $sort == 'price-desc' ? 'selected' : ''; ?>>Price High to Low</option>
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                            <option value="featured" <?php echo $sort == 'featured' ? 'selected' : ''; ?>>Featured First</option>
                        </select>
                    </div>

                    <!-- Apply Filters Button -->
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        <i class="fas fa-search"></i> Apply Filters
                    </button>
                    
                    <!-- Clear Filters -->
                    <a href="products.php" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </form>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="col-lg-9">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2>Filipino Clothing Collection</h2>
                    <p class="text-muted mb-0">Showing <?php echo count($products); ?> of <?php echo $total_products; ?> products</p>
                </div>
                <div class="d-flex align-items-center">
                    <span class="me-3">View:</span>
                    <div class="btn-group" role="group">
                        <button type="button" class="btn btn-outline-primary active" onclick="setViewMode('grid')">
                            <i class="fas fa-th"></i>
                        </button>
                        <button type="button" class="btn btn-outline-primary" onclick="setViewMode('list')">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Products Grid -->
            <div class="products-grid" id="productsGrid">
                <?php if (empty($products)): ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> No products found matching your criteria.
                            <br><a href="products.php" class="btn btn-primary mt-2">View All Products</a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card fade-in">
                            <div class="product-image-container">
                                <?php
                                // Prepare image path with proper URL encoding and fallback
                                $imagePath = !empty($product['image_url']) ? '../' . $product['image_url'] : '../assets/images/no-image.png';
                                $imagePath = str_replace(' ', '%20', $imagePath); // Ensure spaces are encoded
                                $altText = htmlspecialchars($product['name']);
                                ?>
                                <img src="<?php echo $imagePath; ?>" 
                                     alt="<?php echo $altText; ?>" 
                                     class="card-img-top"
                                     loading="lazy" 
                                     decoding="async"
                                     onerror="this.onerror=null; this.src='../assets/images/no-image.png';">
                                <?php if ($product['is_featured']): ?>
                                    <div class="featured-badge">
                                        <i class="fas fa-star"></i> Featured
                                    </div>
                                <?php endif; ?>
                                <div class="product-overlay">
                                    <a href="product_details.php?id=<?php echo $product['id']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                </div>
                            </div>
                            <div class="product-card-body">
                                <div class="category-badge">
                                    <?php
                                        $catDisplay = $product['category_name'];
                                        $nameLower = strtolower($catDisplay ?? '');
                                        if ($nameLower === 'clothing') $catDisplay = "Men's Apparel";
                                        elseif ($nameLower === 'electronics') $catDisplay = "Women's Apparel";
                                        elseif ($nameLower === 'home & garden') $catDisplay = 'Kids Apparel';
                                        echo htmlspecialchars($catDisplay);
                                    ?>
                                </div>
                                <h5 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="product-description">
                                    <?php echo htmlspecialchars(substr($product['description'], 0, 120)) . (strlen($product['description']) > 120 ? '...' : ''); ?>
                                </p>
                                
                                <div class="product-meta">
                                    <div class="stock-status <?php echo $product['stock_quantity'] > 10 ? 'in-stock' : ($product['stock_quantity'] > 0 ? 'low-stock' : 'out-of-stock'); ?>">
                                        <?php if ($product['stock_quantity'] > 10): ?>
                                            In Stock (<?php echo $product['stock_quantity']; ?>)
                                        <?php elseif ($product['stock_quantity'] > 0): ?>
                                            Low Stock (<?php echo $product['stock_quantity']; ?>)
                                        <?php else: ?>
                                            Out of Stock
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <?php
                                $price = (float)($product['price'] ?? 0);
                                $formattedPrice = '₱' . number_format($price, 0, '.', ',');
                                ?>
                                <div class="product-price">
                                    <?php echo $formattedPrice; ?>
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
                                    <a href="product_details.php?id=<?php echo $product['id']; ?>" 
                                       class="btn btn-outline-primary">
                                        <i class="fas fa-eye"></i> Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Products pagination" class="mt-5">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                    <i class="fas fa-chevron-left"></i> Previous
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                    Next <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
/* Product Card Enhancements */
.product-image-container {
    position: relative;
    overflow: hidden;
}

.product-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(21, 77, 113, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.product-card:hover .product-overlay {
    opacity: 1;
}

.featured-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: linear-gradient(135deg, var(--golden-yellow), var(--warm-red));
    color: white;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
    font-weight: 600;
    z-index: 2;
}

.search-form .input-group {
    box-shadow: var(--shadow-md);
    border-radius: var(--border-radius-lg);
    overflow: hidden;
}

.search-form .form-control {
    border: none;
    padding: 15px 20px;
}

.search-form .btn {
    padding: 15px 25px;
    border: none;
}

/* List View Styles */
.list-view .product-card {
    display: flex;
    flex-direction: row;
    height: auto;
    max-width: 100%;
}

.list-view .product-image-container {
    width: 200px;
    flex-shrink: 0;
}

.list-view .product-card-body {
    flex: 1;
    padding: 1.5rem;
}

.list-view .product-title {
    font-size: 1.25rem;
    margin-bottom: 0.5rem;
}

.list-view .product-description {
    margin-bottom: 1rem;
}

.list-view .actions {
    flex-direction: row;
    gap: 0.5rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .list-view .product-card {
        flex-direction: column;
    }
    
    .list-view .product-image-container {
        width: 100%;
    }
    
    .hero-section h1 {
        font-size: 2rem;
    }
    
    .hero-section .lead {
        font-size: 1rem;
    }
}

/* Animation for product cards */
.product-card {
    animation: fadeInUp 0.6s ease-out;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Stagger animation for multiple cards */
.product-card:nth-child(1) { animation-delay: 0.1s; }
.product-card:nth-child(2) { animation-delay: 0.2s; }
.product-card:nth-child(3) { animation-delay: 0.3s; }
.product-card:nth-child(4) { animation-delay: 0.4s; }
.product-card:nth-child(5) { animation-delay: 0.5s; }
.product-card:nth-child(6) { animation-delay: 0.6s; }
</style>

<script>
let currentViewMode = 'grid';

function setViewMode(mode) {
    currentViewMode = mode;
    
    // Update button states
    document.querySelectorAll('.btn-group .btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // Toggle view mode classes
    const productsGrid = document.getElementById('productsGrid');
    if (mode === 'list') {
        productsGrid.classList.add('list-view');
    } else {
        productsGrid.classList.remove('list-view');
    }
}

// Auto-submit form when sort changes
document.getElementById('sort').addEventListener('change', function() {
    document.getElementById('filterForm').submit();
});

// Add to cart functionality
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('add-to-cart') || e.target.closest('.add-to-cart')) {
        e.preventDefault();
        const button = e.target.classList.contains('add-to-cart') ? e.target : e.target.closest('.add-to-cart');
        const productId = button.dataset.productId;
        
        // Show loading state
        const originalText = button.innerHTML;
        button.innerHTML = '<span class="loading-spinner"></span> Adding...';
        button.disabled = true;
        
        // Add to cart via AJAX
        fetch('../includes/cart_actions.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=add&product_id=' + productId + '&quantity=1'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                button.innerHTML = '<i class="fas fa-check"></i> Added!';
                button.classList.remove('btn-primary');
                button.classList.add('btn-success');
                setTimeout(() => {
                    button.innerHTML = originalText;
                    button.classList.remove('btn-success');
                    button.classList.add('btn-primary');
                    button.disabled = false;
                }, 2000);
            } else {
                button.innerHTML = originalText;
                button.disabled = false;
                alert('Error: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            button.innerHTML = originalText;
            button.disabled = false;
            alert('Error adding to cart');
        });
    }
});

// Smooth scrolling for pagination
document.querySelectorAll('.pagination a').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const href = this.getAttribute('href');
        window.location.href = href;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
});

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    // Add any additional initialization here
    console.log('Filipino Clothing Collection loaded successfully! 🇵🇭');
});
</script>

<?php include '../includes/footer.php'; ?>

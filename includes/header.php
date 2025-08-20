<?php
// Include session management
require_once __DIR__ . '/session.php';

// Get current user if logged in
$currentUser = getCurrentUser();

// Get cart count for badge
$cart_count = 0;
if (isLoggedIn()) {
    // For logged-in users, get count from database
    require_once __DIR__ . '/db.php';
    $cart_sql = "SELECT SUM(ci.quantity) as total_items 
                  FROM cart_items ci 
                  JOIN products p ON ci.product_id = p.id 
                  WHERE ci.user_id = ? AND p.is_active = 1";
    $result = fetchRow($cart_sql, [$_SESSION['user_id']]);
    $cart_count = $result ? (int)$result['total_items'] : 0;
} else {
    // For guest users, get count from session
    $cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
}

// Get notification count for logged-in users
$notification_count = 0;
if (isLoggedIn()) {
    $notification_sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
    $result = fetchRow($notification_sql, [$_SESSION['user_id']]);
    $notification_count = $result ? (int)$result['count'] : 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - Estilo Filipino Clothing' : 'Estilo - Authentic Filipino Clothing'; ?></title>
    <meta name="description" content="Discover authentic Filipino clothing and accessories that celebrate Philippine heritage. Shop traditional and modern Filipino fashion at Estilo.">
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/images/favicon.ico">
</head>
<body>
    <!-- Header Navigation -->
    <header class="main-header">
        <nav class="navbar navbar-expand-lg">
            <div class="container">
                <!-- Logo -->
                <a class="navbar-brand" href="../customer/index.php">
                    <span class="brand-icon">🇵🇭</span>
                    <span class="brand-text">Estilo</span>
                    <span class="brand-tagline">Filipino Clothing</span>
                </a>
                
                <!-- Mobile Toggle -->
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                
                <!-- Navigation Menu -->
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="../customer/index.php">
                                <i class="fas fa-home"></i> Home
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="productsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-tshirt"></i> Collections
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="productsDropdown">
                                <li><a class="dropdown-item" href="../customer/products.php?category=1">Women's Apparel</a></li>
                                <li><a class="dropdown-item" href="../customer/products.php?category=2">Men's Apparel</a></li>
                                <li><a class="dropdown-item" href="../customer/products.php?category=3">Kids Apparel</a></li>
                                <li><a class="dropdown-item" href="../customer/products.php?category=4">Accessories</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="../customer/products.php?sort=featured">Featured Items</a></li>
                                <li><a class="dropdown-item" href="../customer/products.php">All Products</a></li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../customer/products.php">
                                <i class="fas fa-search"></i> Shop All
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../customer/cart.php">
                                <i class="fas fa-shopping-cart"></i> Cart
                                <?php if ($cart_count > 0): ?>
                                    <span class="badge bg-danger ms-1"><?php echo $cart_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../customer/orders.php">
                                <i class="fas fa-box"></i> My Orders
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../customer/contact.php">
                                <i class="fas fa-envelope"></i> Contact
                            </a>
                        </li>
                    </ul>
                    
                    <!-- Search Bar -->
                    <form class="d-flex me-3" method="GET" action="../customer/products.php">
                        <div class="input-group">
                            <input class="form-control" type="search" name="search" placeholder="Search Filipino clothing..." aria-label="Search">
                            <button class="btn btn-outline-light" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                    
                    <!-- Wishlist -->
                    <?php if (isLoggedIn()): ?>
                    <div class="nav-item me-3">
                        <a class="nav-link position-relative" href="../customer/wishlist.php" title="My Wishlist">
                            <i class="fas fa-heart"></i>
                            <?php
                            $wishlist_count = 0;
                            if (isset($_SESSION['user_id'])) {
                                $wishlist_sql = "SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?";
                                $wishlist_result = fetchRow($wishlist_sql, [$_SESSION['user_id']]);
                                $wishlist_count = $wishlist_result ? $wishlist_result['count'] : 0;
                            }
                            ?>
                            <?php if ($wishlist_count > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger wishlist-count">
                                    <?php echo $wishlist_count; ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Notifications -->
                    <?php if (isLoggedIn()): ?>
                    <div class="nav-item dropdown me-3">
                        <a class="nav-link position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-bell"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationBadge" style="display: <?php echo $notification_count > 0 ? 'inline' : 'none'; ?>;">
                                <?php echo $notification_count; ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end notifications-dropdown" aria-labelledby="notificationsDropdown">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../customer/profile.php#notifications">View All Notifications</a></li>
                        </ul>
                    </div>
                    <?php endif; ?>
                    
                    <!-- User Menu -->
                    <ul class="navbar-nav">
                        <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($currentUser['name']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                <li><a class="dropdown-item" href="../customer/account.php">
                                    <i class="fas fa-user"></i> My Account
                                </a></li>
                                <li><a class="dropdown-item" href="../customer/orders.php">
                                    <i class="fas fa-box"></i> My Orders
                                </a></li>
                                <li><a class="dropdown-item" href="../customer/wishlist.php">
                                    <i class="fas fa-heart"></i> My Wishlist
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="../customer/logout.php">
                                    <i class="fas fa-sign-out-alt"></i> Logout
                                </a></li>
                            </ul>
                        </li>
                        <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../customer/login.php">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../customer/register.php">
                                <i class="fas fa-user-plus"></i> Register
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Flash Messages -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['flash_type'] ?? 'info'; ?> alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['flash_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
        <?php endif; ?>

<style>
/* Header Branding */
.navbar-brand {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 700;
    font-size: 1.5rem;
    color: var(--white) !important;
    text-decoration: none;
}

.brand-icon {
    font-size: 1.8rem;
    animation: pulse 2s infinite;
}

.brand-text {
    font-family: var(--font-family-heading);
    background: linear-gradient(135deg, var(--highlight-yellow), var(--warm-red));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-weight: 800;
}

.brand-tagline {
    font-size: 0.8rem;
    color: var(--accent-light-blue);
    font-weight: 400;
    opacity: 0.9;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

/* Navigation Enhancements */
.navbar-nav .nav-link {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.navbar-nav .nav-link:hover {
    color: var(--highlight-yellow) !important;
    transform: translateY(-1px);
}

.dropdown-menu {
    border: none;
    box-shadow: var(--shadow-lg);
    border-radius: var(--border-radius-md);
    background: var(--white);
}

.dropdown-item {
    padding: 0.75rem 1rem;
    transition: all 0.3s ease;
}

.dropdown-item:hover {
    background: linear-gradient(135deg, var(--accent-light-blue), var(--secondary-blue));
    color: var(--white);
    transform: translateX(5px);
}

/* Search Bar */
.navbar .input-group {
    max-width: 300px;
}

.navbar .form-control {
    border: 2px solid rgba(255, 255, 255, 0.3);
    background: rgba(255, 255, 255, 0.1);
    color: var(--white);
}

.navbar .form-control::placeholder {
    color: rgba(255, 255, 255, 0.7);
}

.navbar .form-control:focus {
    border-color: var(--highlight-yellow);
    background: rgba(255, 255, 255, 0.2);
    color: var(--white);
    box-shadow: 0 0 0 0.2rem rgba(255, 249, 175, 0.25);
}

.navbar .btn-outline-light {
    border-color: rgba(255, 255, 255, 0.3);
    color: var(--white);
}

.navbar .btn-outline-light:hover {
    background: var(--highlight-yellow);
    border-color: var(--highlight-yellow);
    color: var(--primary-dark-blue);
}

/* Notifications */
.notifications-dropdown {
    min-width: 250px;
}

/* Responsive */
@media (max-width: 768px) {
    .navbar-brand {
        font-size: 1.2rem;
    }
    
    .brand-tagline {
        display: none;
    }
    
    .navbar .input-group {
        max-width: 100%;
        margin: 1rem 0;
    }
}
</style>

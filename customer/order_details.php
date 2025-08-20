<?php
$page_title = 'Order Details - Estilo Filipino Clothing';
include '../includes/header.php';
include '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get order ID from URL
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if (!$order_id) {
    header('Location: orders.php');
    exit;
}

// Get order details - ensure user can only access their own orders
$order_sql = "SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone 
               FROM orders o 
               JOIN users u ON o.user_id = u.id 
               WHERE o.id = ? AND o.user_id = ?";
$order = fetchRow($order_sql, [$order_id, $_SESSION['user_id']]);

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Get order items
$items_sql = "SELECT oi.*, p.image_url 
               FROM order_items oi 
               LEFT JOIN products p ON oi.product_id = p.id 
               WHERE oi.order_id = ?";
$order_items = fetchAll($items_sql, [$order_id]);

// Format payment method for display
$payment_methods = [
    'cod' => 'Cash on Delivery (COD)',
    'gcash' => 'GCash',
    'maya' => 'Maya',
    'paypal' => 'PayPal'
];

$payment_display = $payment_methods[$order['payment_method']] ?? $order['payment_method'];

// Format order status
$status_display = ucfirst($order['status']);
$status_class = [
    'pending' => 'warning',
    'processing' => 'info',
    'shipped' => 'primary',
    'delivered' => 'success',
    'cancelled' => 'danger'
][$order['status']] ?? 'secondary';
?>

<div class="container">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="page-header text-center">
                <h1 class="mb-3">
                    <span class="brand-icon">🇵🇭</span>
                    <i class="fas fa-shopping-bag"></i> Order Details
                </h1>
                <p class="lead">Order #<?php echo htmlspecialchars($order['order_number']); ?></p>
            </div>
        </div>
    </div>

    <!-- Order Status Banner -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="alert alert-<?php echo $status_class; ?> d-flex align-items-center">
                <i class="fas fa-info-circle fa-2x me-3"></i>
                <div>
                    <h5 class="mb-1">Order Status: <?php echo $status_display; ?></h5>
                    <p class="mb-0">
                        <?php if ($order['status'] === 'pending'): ?>
                            Your order is being reviewed and will be processed within 24 hours.
                        <?php elseif ($order['status'] === 'processing'): ?>
                            Your order is being prepared and will be shipped soon.
                        <?php elseif ($order['status'] === 'shipped'): ?>
                            Your order has been shipped and is on its way to you.
                        <?php elseif ($order['status'] === 'delivered'): ?>
                            Your order has been delivered successfully!
                        <?php elseif ($order['status'] === 'cancelled'): ?>
                            This order has been cancelled.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Order Information -->
        <div class="col-lg-8">
            <!-- Order Items -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-box"></i> Order Items
                    </h5>
                </div>
                <div class="card-body">
                    <?php foreach ($order_items as $item): ?>
                        <div class="order-item d-flex align-items-center mb-3 p-3 border rounded">
                            <div class="order-item-image me-3">
                                <img src="<?php echo $item['image_url'] ? '../' . $item['image_url'] : '../assets/images/products/default.jpg'; ?>" 
                                     alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                     class="img-fluid rounded" style="width: 80px; height: 80px; object-fit: cover;">
                            </div>
                            <div class="order-item-details flex-grow-1">
                                <h6 class="mb-1"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                                <p class="text-muted mb-1">Quantity: <?php echo $item['quantity']; ?></p>
                                <p class="text-muted mb-0">Price: ₱<?php echo number_format($item['product_price'], 2); ?> each</p>
                            </div>
                            <div class="order-item-total text-end">
                                <strong>₱<?php echo number_format($item['total_price'], 2); ?></strong>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Shipping Information -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-shipping-fast"></i> Shipping Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="shipping-address">
                        <pre class="mb-0"><?php echo htmlspecialchars($order['shipping_address']); ?></pre>
                    </div>
                </div>
            </div>

            <!-- Order Notes -->
            <?php if (!empty($order['notes'])): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-sticky-note"></i> Order Notes
                    </h5>
                </div>
                <div class="card-body">
                    <p class="mb-0"><?php echo htmlspecialchars($order['notes']); ?></p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Order Summary Sidebar -->
        <div class="col-lg-4">
            <!-- Order Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-calculator"></i> Order Summary
                    </h5>
                </div>
                <div class="card-body">
                    <div class="summary-item">
                        <strong>Order Number:</strong>
                        <span><?php echo htmlspecialchars($order['order_number']); ?></span>
                    </div>
                    <div class="summary-item">
                        <strong>Order Date:</strong>
                        <span><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></span>
                    </div>
                    <div class="summary-item">
                        <strong>Order Status:</strong>
                        <span class="badge bg-<?php echo $status_class; ?>"><?php echo $status_display; ?></span>
                    </div>
                    <div class="summary-item">
                        <strong>Payment Method:</strong>
                        <span><?php echo htmlspecialchars($payment_display); ?></span>
                    </div>
                    <div class="summary-item">
                        <strong>Payment Status:</strong>
                        <span class="badge bg-<?php echo $order['payment_status'] === 'paid' ? 'success' : 'warning'; ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Price Breakdown -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-receipt"></i> Price Breakdown
                    </h5>
                </div>
                <div class="card-body">
                    <div class="price-breakdown">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>₱<?php echo number_format($order['subtotal'], 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping:</span>
                            <span>₱<?php echo number_format($order['shipping_amount'], 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>VAT (12%):</span>
                            <span>₱<?php echo number_format($order['tax_amount'], 2); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-0">
                            <strong>Total:</strong>
                            <strong class="text-primary">₱<?php echo number_format($order['total_amount'], 2); ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Order Actions -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-cog"></i> Order Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="orders.php" class="btn btn-outline-primary">
                            <i class="fas fa-list"></i> Back to Orders
                        </a>
                        <button class="btn btn-outline-info" onclick="window.print()">
                            <i class="fas fa-print"></i> Print Order
                        </button>
                        <?php if ($order['status'] === 'delivered'): ?>
                        <a href="review_order.php?order_id=<?php echo $order['id']; ?>" class="btn btn-outline-success">
                            <i class="fas fa-star"></i> Write Review
                        </a>
                        <?php endif; ?>
                        <a href="products.php" class="btn btn-outline-secondary">
                            <i class="fas fa-shopping-bag"></i> Continue Shopping
                        </a>
                    </div>
                </div>
            </div>

            <!-- Customer Support -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-headset"></i> Need Help?
                    </h6>
                </div>
                <div class="card-body">
                    <p class="mb-3">Have questions about your order? We're here to help!</p>
                    <div class="support-info">
                        <div class="support-item">
                            <i class="fas fa-phone text-primary"></i>
                            <div>
                                <strong>Call Us</strong><br>
                                <small>+63 917 ESTILO-00</small>
                            </div>
                        </div>
                        <div class="support-item">
                            <i class="fas fa-envelope text-primary"></i>
                            <div>
                                <strong>Email Us</strong><br>
                                <small>support@estilo.com</small>
                            </div>
                        </div>
                        <div class="support-item">
                            <i class="fas fa-clock text-primary"></i>
                            <div>
                                <strong>Hours</strong><br>
                                <small>Mon-Fri: 9AM-6PM</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Page Header */
.page-header h1 {
    color: var(--primary-dark-blue);
    font-weight: 700;
}

.brand-icon {
    font-size: 1.2em;
    margin-right: 0.5rem;
}

/* Order Status Banner */
.alert {
    border: none;
    border-radius: var(--border-radius-lg);
}

.alert h5 {
    margin-bottom: 0.5rem;
    font-weight: 600;
}

/* Order Items */
.order-item {
    transition: all 0.3s ease;
}

.order-item:hover {
    box-shadow: var(--shadow-sm);
    transform: translateY(-2px);
}

.order-item-image img {
    border: 1px solid #dee2e6;
}

/* Summary Items */
.summary-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: var(--spacing-sm) 0;
    border-bottom: 1px solid #f8f9fa;
}

.summary-item:last-child {
    border-bottom: none;
}

/* Price Breakdown */
.price-breakdown {
    background: var(--light-gray);
    padding: var(--spacing-md);
    border-radius: var(--border-radius-md);
}

/* Shipping Address */
.shipping-address pre {
    background: var(--light-gray);
    padding: var(--spacing-md);
    border-radius: var(--border-radius-md);
    font-family: inherit;
    font-size: 0.9rem;
    line-height: 1.5;
    margin: 0;
}

/* Support Info */
.support-info {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.support-item {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
}

.support-item i {
    font-size: 1.2rem;
    width: 20px;
}

/* Print Styles */
@media print {
    .navbar, .footer, .btn, .card-header {
        display: none !important;
    }
    
    .card {
        border: 1px solid #000 !important;
        box-shadow: none !important;
    }
    
    .page-header {
        text-align: left !important;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .summary-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .support-item {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<?php include '../includes/footer.php'; ?>

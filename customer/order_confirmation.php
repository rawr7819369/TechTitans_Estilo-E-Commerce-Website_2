<?php
$page_title = 'Order Confirmation - Estilo Filipino Clothing';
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

// Get order details
$order_sql = "SELECT o.*, u.name as customer_name, u.email 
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
    <!-- Success Message -->
    <div class="text-center mb-5">
        <div class="success-animation">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <h1 class="mb-3">🎉 Salamat sa iyong order!</h1>
        <p class="lead">Your order has been successfully placed and is being processed.</p>
        <div class="alert alert-success">
            <strong>Order Number:</strong> <?php echo htmlspecialchars($order['order_number']); ?>
        </div>
    </div>

    <div class="row">
        <!-- Order Details -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">
                        <span class="brand-icon">🇵🇭</span>
                        <i class="fas fa-shopping-bag"></i> Order Details
                    </h4>
                </div>
                <div class="card-body">
                    <!-- Order Items -->
                    <div class="order-items mb-4">
                        <h5 class="mb-3">Items Ordered</h5>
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

                    <!-- Order Summary -->
                    <div class="order-summary">
                        <h5 class="mb-3">Order Summary</h5>
                        <div class="row">
                            <div class="col-md-6">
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
                            <div class="col-md-6">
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
                    </div>
                </div>
            </div>

            <!-- Shipping Information -->
            <div class="card mt-4">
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

            <!-- Next Steps -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle"></i> What's Next?
                    </h5>
                </div>
                <div class="card-body">
                    <div class="next-steps">
                        <?php if ($order['payment_method'] === 'cod'): ?>
                            <div class="step-item">
                                <div class="step-icon">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="step-content">
                                    <h6>Order Processing</h6>
                                    <p>We'll process your order within 24 hours and send you a confirmation email.</p>
                                </div>
                            </div>
                            <div class="step-item">
                                <div class="step-icon">
                                    <i class="fas fa-truck"></i>
                                </div>
                                <div class="step-content">
                                    <h6>Delivery</h6>
                                    <p>Your order will be delivered within 3-5 business days. Pay with cash upon delivery.</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="step-item">
                                <div class="step-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="step-content">
                                    <h6>Payment Confirmed</h6>
                                    <p>Your payment has been received and your order is being processed.</p>
                                </div>
                            </div>
                            <div class="step-item">
                                <div class="step-icon">
                                    <i class="fas fa-truck"></i>
                                </div>
                                <div class="step-content">
                                    <h6>Delivery</h6>
                                    <p>Your order will be delivered within 3-5 business days.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="step-item">
                            <div class="step-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="step-content">
                                <h6>Review Your Purchase</h6>
                                <p>After receiving your order, please leave a review to help other customers.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Order Actions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-cog"></i> Order Actions
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="orders.php" class="btn btn-outline-primary">
                            <i class="fas fa-list"></i> View All Orders
                        </a>
                        <a href="products.php" class="btn btn-outline-secondary">
                            <i class="fas fa-shopping-bag"></i> Continue Shopping
                        </a>
                        <button class="btn btn-outline-info" onclick="window.print()">
                            <i class="fas fa-print"></i> Print Receipt
                        </button>
                    </div>
                </div>
            </div>

            <!-- Customer Support -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-headset"></i> Need Help?
                    </h5>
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

            <!-- Social Sharing -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-share-alt"></i> Share Your Purchase
                    </h5>
                </div>
                <div class="card-body">
                    <p class="mb-3">Love your Filipino clothing? Share it with friends!</p>
                    <div class="social-sharing">
                        <a href="#" class="btn btn-outline-primary btn-sm">
                            <i class="fab fa-facebook-f"></i> Facebook
                        </a>
                        <a href="#" class="btn btn-outline-info btn-sm">
                            <i class="fab fa-twitter"></i> Twitter
                        </a>
                        <a href="#" class="btn btn-outline-danger btn-sm">
                            <i class="fab fa-instagram"></i> Instagram
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Success Animation */
.success-animation {
    margin-bottom: var(--spacing-lg);
}

.success-icon {
    font-size: 4rem;
    color: var(--success-green);
    animation: bounceIn 1s ease-out;
}

@keyframes bounceIn {
    0% {
        transform: scale(0);
        opacity: 0;
    }
    50% {
        transform: scale(1.2);
    }
    100% {
        transform: scale(1);
        opacity: 1;
    }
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

/* Next Steps */
.next-steps {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-lg);
}

.step-item {
    display: flex;
    align-items: flex-start;
    gap: var(--spacing-md);
}

.step-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--accent-light-blue), var(--secondary-blue));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--white);
    font-size: 1.2rem;
    flex-shrink: 0;
}

.step-content h6 {
    color: var(--primary-dark-blue);
    margin-bottom: 0.5rem;
}

.step-content p {
    color: var(--medium-gray);
    margin-bottom: 0;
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

/* Social Sharing */
.social-sharing {
    display: flex;
    gap: var(--spacing-sm);
    flex-wrap: wrap;
}

.social-sharing .btn {
    flex: 1;
    min-width: 80px;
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
    
    .success-animation {
        display: none !important;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .summary-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 0.5rem;
    }
    
    .step-item {
        flex-direction: column;
        text-align: center;
    }
    
    .support-item {
        flex-direction: column;
        text-align: center;
    }
    
    .social-sharing {
        justify-content: center;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add animation to order items
    const orderItems = document.querySelectorAll('.order-item');
    orderItems.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.1}s`;
        item.classList.add('fade-in');
    });
    
    // Add animation to step items
    const stepItems = document.querySelectorAll('.step-item');
    stepItems.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.2}s`;
        item.classList.add('slide-in-left');
    });
});

// Social sharing functionality
function shareOnSocial(platform) {
    const url = encodeURIComponent(window.location.href);
    const text = encodeURIComponent('Just ordered authentic Filipino clothing from Estilo! 🇵🇭');
    
    let shareUrl = '';
    switch(platform) {
        case 'facebook':
            shareUrl = `https://www.facebook.com/sharer/sharer.php?u=${url}`;
            break;
        case 'twitter':
            shareUrl = `https://twitter.com/intent/tweet?url=${url}&text=${text}`;
            break;
        case 'instagram':
            // Instagram doesn't support direct sharing via URL
            alert('Please copy the link and share it on Instagram!');
            return;
    }
    
    if (shareUrl) {
        window.open(shareUrl, '_blank', 'width=600,height=400');
    }
}

// Add click handlers to social buttons
document.querySelectorAll('.social-sharing a').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        const platform = this.querySelector('i').className.includes('facebook') ? 'facebook' :
                        this.querySelector('i').className.includes('twitter') ? 'twitter' : 'instagram';
        shareOnSocial(platform);
    });
});
</script>

<?php include '../includes/footer.php'; ?>

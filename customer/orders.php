<?php
$page_title = 'My Orders - Estilo Filipino Clothing';
include '../includes/header.php';
include '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$payment_filter = $_GET['payment'] ?? '';
$date_filter = $_GET['date'] ?? '';

// Build WHERE clause for filtering
$where_conditions = ["o.user_id = ?"];
$params = [$_SESSION['user_id']];

if (!empty($status_filter)) {
    $where_conditions[] = "o.status = ?";
    $params[] = $status_filter;
}

if (!empty($payment_filter)) {
    $where_conditions[] = "o.payment_method = ?";
    $params[] = $payment_filter;
}

if (!empty($date_filter)) {
    $where_conditions[] = "DATE(o.created_at) = ?";
    $params[] = $date_filter;
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get orders with filtering
$orders_sql = "SELECT o.*, COUNT(oi.id) as item_count 
               FROM orders o 
               LEFT JOIN order_items oi ON o.id = oi.order_id 
               $where_clause 
               GROUP BY o.id 
               ORDER BY o.created_at DESC";
$orders = fetchAll($orders_sql, $params);

// Get order statistics for current user
$stats_sql = "SELECT 
                COUNT(*) as total_orders,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
                SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END) as shipped_orders,
                SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
                SUM(total_amount) as total_spent
              FROM orders 
              WHERE user_id = ? AND status != 'cancelled'";
$stats = fetchRow($stats_sql, [$_SESSION['user_id']]);
?>

<div class="container">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="page-header text-center">
                <h1 class="mb-3">
                    <span class="brand-icon">🇵🇭</span>
                    <i class="fas fa-shopping-bag"></i> My Orders
                </h1>
                <p class="lead">Track your orders and view order history</p>
            </div>
        </div>
    </div>

    <!-- Order Statistics -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <i class="fas fa-shopping-bag fa-2x mb-2"></i>
                    <h4><?php echo $stats['total_orders']; ?></h4>
                    <small>Total Orders</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <i class="fas fa-clock fa-2x mb-2"></i>
                    <h4><?php echo $stats['pending_orders']; ?></h4>
                    <small>Pending</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <i class="fas fa-truck fa-2x mb-2"></i>
                    <h4><?php echo $stats['shipped_orders']; ?></h4>
                    <small>Shipped</small>
                </div>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <i class="fas fa-check-circle fa-2x mb-2"></i>
                    <h4><?php echo $stats['delivered_orders']; ?></h4>
                    <small>Delivered</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-filter"></i> Filter Orders
                    </h6>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="status" class="form-label">Order Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="shipped" <?php echo $status_filter === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="payment" class="form-label">Payment Method</label>
                            <select class="form-select" id="payment" name="payment">
                                <option value="">All Methods</option>
                                <option value="cod" <?php echo $payment_filter === 'cod' ? 'selected' : ''; ?>>Cash on Delivery (COD)</option>
                                <option value="gcash" <?php echo $payment_filter === 'gcash' ? 'selected' : ''; ?>>GCash</option>
                                <option value="maya" <?php echo $payment_filter === 'maya' ? 'selected' : ''; ?>>Maya</option>
                                <option value="paypal" <?php echo $payment_filter === 'paypal' ? 'selected' : ''; ?>>PayPal</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="date" class="form-label">Order Date</label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="<?php echo $date_filter; ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-search"></i> Filter
                            </button>
                            <a href="orders.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times"></i> Clear
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Orders List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-list"></i> Order History
                    </h5>
                    <span class="text-muted"><?php echo count($orders); ?> order(s) found</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($orders)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-shopping-bag fa-3x text-muted mb-3"></i>
                            <h4>No orders found</h4>
                            <p class="text-muted">
                                <?php if (!empty($status_filter) || !empty($payment_filter) || !empty($date_filter)): ?>
                                    Try adjusting your filters or 
                                <?php endif; ?>
                                <a href="products.php">start shopping</a> to place your first order!
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Order #</th>
                                        <th>Date</th>
                                        <th>Items</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr class="order-row" data-order-id="<?php echo $order['id']; ?>">
                                        <td>
                                            <strong><?php echo htmlspecialchars($order['order_number']); ?></strong>
                                        </td>
                                        <td>
                                            <div><?php echo date('M j, Y', strtotime($order['created_at'])); ?></div>
                                            <small class="text-muted"><?php echo date('g:i A', strtotime($order['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark">
                                                <?php echo $order['item_count']; ?> item(s)
                                            </span>
                                        </td>
                                        <td>
                                            <strong class="text-primary">₱<?php echo number_format($order['total_amount'], 2); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo getStatusColor($order['status']); ?>">
                                                <?php echo ucfirst($order['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="payment-method">
                                                <span class="badge bg-<?php echo getPaymentMethodColor($order['payment_method']); ?>">
                                                    <?php echo getPaymentMethodDisplay($order['payment_method']); ?>
                                                </span>
                                            </div>
                                            <small class="text-muted d-block">
                                                <?php echo ucfirst($order['payment_status']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                                <?php if ($order['status'] === 'delivered'): ?>
                                                <a href="review_order.php?order_id=<?php echo $order['id']; ?>" 
                                                   class="btn btn-sm btn-outline-success">
                                                    <i class="fas fa-star"></i> Review
                                                </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Order Details Modal -->
<div class="modal fade" id="orderDetailModal" tabindex="-1" aria-labelledby="orderDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="orderDetailModalLabel">
                    <span class="brand-icon">🇵🇭</span>
                    Order Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="orderDetailContent">
                <!-- Order details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="printOrder()">
                    <i class="fas fa-print"></i> Print
                </button>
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

/* Order Statistics Cards */
.card.bg-primary, .card.bg-warning, .card.bg-info, .card.bg-success {
    border: none;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    transition: transform 0.2s ease;
}

.card.bg-primary:hover, .card.bg-warning:hover, .card.bg-info:hover, .card.bg-success:hover {
    transform: translateY(-2px);
}

/* Filters */
.form-label {
    font-weight: 600;
    color: var(--primary-dark-blue);
}

.form-select:focus, .form-control:focus {
    border-color: var(--secondary-blue);
    box-shadow: 0 0 0 0.2rem rgba(51, 161, 224, 0.25);
}

/* Orders Table */
.table th {
    background: var(--light-gray);
    border-bottom: 2px solid var(--secondary-blue);
    color: var(--primary-dark-blue);
    font-weight: 600;
}

.table td {
    vertical-align: middle;
}

.order-row {
    transition: background-color 0.2s ease;
}

.order-row:hover {
    background-color: rgba(51, 161, 224, 0.05);
}

/* Payment Method Badges */
.payment-method .badge {
    font-size: 0.8rem;
}

/* Responsive */
@media (max-width: 768px) {
    .table-responsive {
        font-size: 0.9rem;
    }
    
    .btn-group {
        flex-direction: column;
    }
    
    .btn-group .btn {
        border-radius: 0.375rem !important;
        margin-bottom: 0.25rem;
    }
}

/* Modal Styling */
.modal-header .brand-icon {
    font-size: 1.5em;
}

.modal-xl {
    max-width: 90%;
}
</style>

<script>
function viewOrderDetails(orderId) {
    // Show loading state
    const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
    const content = document.getElementById('orderDetailContent');
    
    content.innerHTML = `
        <div class="text-center py-4">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Loading order details...</p>
        </div>
    `;
    
    modal.show();
    
    // Fetch order details
    fetch('../includes/customer_order_actions.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=get_order_details&order_id=${orderId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            displayOrderDetails(data.order);
        } else {
            content.innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    Error loading order details: ${data.message}
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        content.innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                Error loading order details. Please try again.
            </div>
        `;
    });
}

function displayOrderDetails(order) {
    const content = document.getElementById('orderDetailContent');
    
    content.innerHTML = `
        <div class="row">
            <div class="col-md-6">
                <h6><i class="fas fa-info-circle"></i> Order Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>Order Number:</strong></td><td>${order.order_number}</td></tr>
                    <tr><td><strong>Status:</strong></td><td>
                        <span class="badge bg-${getStatusColor(order.status)}">${order.status}</span>
                    </td></tr>
                    <tr><td><strong>Created:</strong></td><td>${order.created_at}</td></tr>
                    <tr><td><strong>Payment Method:</strong></td><td>${order.payment_method}</td></tr>
                    <tr><td><strong>Payment Status:</strong></td><td>
                        <span class="badge bg-${getPaymentStatusColor(order.payment_status)}">${order.payment_status}</span>
                    </td></tr>
                </table>
            </div>
            <div class="col-md-6">
                <h6><i class="fas fa-user"></i> Customer Information</h6>
                <table class="table table-sm">
                    <tr><td><strong>Name:</strong></td><td>${order.customer_name}</td></tr>
                    <tr><td><strong>Email:</strong></td><td>${order.customer_email}</td></tr>
                    <tr><td><strong>Phone:</strong></td><td>${order.customer_phone}</td></tr>
                </table>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-6">
                <h6><i class="fas fa-shipping-fast"></i> Shipping Address</h6>
                <div class="border p-2 bg-light">${order.shipping_address}</div>
            </div>
            <div class="col-md-6">
                <h6><i class="fas fa-credit-card"></i> Billing Address</h6>
                <div class="border p-2 bg-light">${order.billing_address}</div>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-12">
                <h6><i class="fas fa-box"></i> Order Items</h6>
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${order.items.map(item => `
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="../${item.image_url}" alt="${item.product_name}" 
                                                 style="width: 40px; height: 40px; object-fit: cover;" class="me-2">
                                            ${item.product_name}
                                        </div>
                                    </td>
                                    <td>₱${parseFloat(item.product_price).toFixed(2)}</td>
                                    <td>${item.quantity}</td>
                                    <td>₱${parseFloat(item.total_price).toFixed(2)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-6 offset-md-6">
                <table class="table table-sm">
                    <tr><td><strong>Subtotal:</strong></td><td>₱${parseFloat(order.subtotal).toFixed(2)}</td></tr>
                    <tr><td><strong>VAT (12%):</strong></td><td>₱${parseFloat(order.tax_amount).toFixed(2)}</td></tr>
                    <tr><td><strong>Shipping:</strong></td><td>₱${parseFloat(order.shipping_amount).toFixed(2)}</td></tr>
                    <tr><td><strong>Total:</strong></td><td><strong class="text-primary">₱${parseFloat(order.total_amount).toFixed(2)}</strong></td></tr>
                </table>
            </div>
        </div>
        
        ${order.notes ? `
        <div class="row mt-3">
            <div class="col-12">
                <h6><i class="fas fa-sticky-note"></i> Order Notes</h6>
                <div class="border p-2 bg-light">${order.notes}</div>
            </div>
        </div>
        ` : ''}
    `;
}

function getStatusColor(status) {
    const colors = {
        'pending': 'warning',
        'processing': 'info',
        'shipped': 'primary',
        'delivered': 'success',
        'cancelled': 'danger'
    };
    return colors[status] || 'secondary';
}

function getPaymentStatusColor(status) {
    const colors = {
        'pending': 'warning',
        'paid': 'success',
        'failed': 'danger',
        'refunded': 'info'
    };
    return colors[status] || 'secondary';
}

function getPaymentMethodColor(method) {
    const colors = {
        'cod': 'warning',
        'gcash': 'success',
        'maya': 'info',
        'paypal': 'primary'
    };
    return colors[method] || 'secondary';
}

function getPaymentMethodDisplay(method) {
    const displays = {
        'cod': 'COD',
        'gcash': 'GCash',
        'maya': 'Maya',
        'paypal': 'PayPal'
    };
    return displays[method] || method;
}

function printOrder() {
    window.print();
}

// Auto-submit form when filters change
document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.querySelector('form[method="GET"]');
    const filterInputs = filterForm.querySelectorAll('select, input[type="date"]');
    
    filterInputs.forEach(input => {
        input.addEventListener('change', function() {
            filterForm.submit();
        });
    });
});
</script>

<?php
// Helper functions
function getStatusColor($status) {
    $colors = [
        'pending' => 'warning',
        'processing' => 'info',
        'shipped' => 'primary',
        'delivered' => 'success',
        'cancelled' => 'danger'
    ];
    return $colors[$status] ?? 'secondary';
}

function getPaymentMethodColor($method) {
    $colors = [
        'cod' => 'warning',
        'gcash' => 'success',
        'maya' => 'info',
        'paypal' => 'primary'
    ];
    return $colors[$method] ?? 'secondary';
}

function getPaymentMethodDisplay($method) {
    $displays = [
        'cod' => 'COD',
        'gcash' => 'GCash',
        'maya' => 'Maya',
        'paypal' => 'PayPal'
    ];
    return $displays[$method] ?? $method;
}
?>

<?php include '../includes/footer.php'; ?>

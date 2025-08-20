<?php
$page_title = 'My Account - Estilo Filipino Clothing';
include '../includes/header.php';
include '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get user information
$user_sql = "SELECT * FROM users WHERE id = ?";
$user = fetchRow($user_sql, [$_SESSION['user_id']]);

// Get recent orders for dashboard
$recent_orders_sql = "SELECT o.*, COUNT(oi.id) as item_count 
                      FROM orders o 
                      LEFT JOIN order_items oi ON o.id = oi.order_id 
                      WHERE o.user_id = ? 
                      GROUP BY o.id 
                      ORDER BY o.created_at DESC 
                      LIMIT 5";
$recent_orders = fetchAll($recent_orders_sql, [$_SESSION['user_id']]);

// Get order statistics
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

// Handle profile update
$update_message = '';
$update_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $errors = [];
    
    // Validate required fields
    $required_fields = ['name', 'email', 'phone', 'address', 'city', 'state', 'zip_code'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }
    }
    
    // Validate email
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    // Validate phone number (Philippine format)
    if (!preg_match('/^(\+63|0)[0-9]{9,10}$/', $_POST['phone'])) {
        $errors[] = 'Please enter a valid Philippine phone number.';
    }
    
    // Check if email is already taken by another user
    if ($_POST['email'] !== $user['email']) {
        $email_check_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $email_exists = fetchRow($email_check_sql, [$_POST['email'], $_SESSION['user_id']]);
        if ($email_exists) {
            $errors[] = 'This email address is already registered by another user.';
        }
    }
    
    if (empty($errors)) {
        try {
            $update_sql = "UPDATE users SET 
                          name = ?, email = ?, phone = ?, address = ?, 
                          city = ?, state = ?, zip_code = ?, country = 'Philippines', 
                          updated_at = CURRENT_TIMESTAMP 
                          WHERE id = ?";
            
            $update_params = [
                $_POST['name'],
                $_POST['email'],
                $_POST['phone'],
                $_POST['address'],
                $_POST['city'],
                $_POST['state'],
                $_POST['zip_code'],
                $_SESSION['user_id']
            ];
            
            executeQuery($update_sql, $update_params);
            
            // Refresh user data
            $user = fetchRow($user_sql, [$_SESSION['user_id']]);
            
            $update_message = 'Profile updated successfully!';
            $update_type = 'success';
            
        } catch (Exception $e) {
            $update_message = 'Error updating profile. Please try again.';
            $update_type = 'danger';
            error_log("Profile update error: " . $e->getMessage());
        }
    } else {
        $update_message = implode(' ', $errors);
        $update_type = 'danger';
    }
}
?>

<div class="container">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="page-header text-center">
                <h1 class="mb-3">
                    <span class="brand-icon">🇵🇭</span>
                    <i class="fas fa-user-circle"></i> My Account
                </h1>
                <p class="lead">Manage your profile and view your order history</p>
            </div>
        </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if (!empty($update_message)): ?>
        <div class="alert alert-<?php echo $update_type; ?> alert-dismissible fade show">
            <i class="fas fa-<?php echo $update_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
            <?php echo htmlspecialchars($update_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Account Statistics -->
        <div class="col-lg-4 mb-4">
            <div class="card account-stats">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie"></i> Account Overview
                    </h5>
                </div>
                <div class="card-body">
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <div class="stat-content">
                            <h4><?php echo $stats['total_orders']; ?></h4>
                            <span>Total Orders</span>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h4><?php echo $stats['pending_orders'] + $stats['processing_orders']; ?></h4>
                            <span>Active Orders</span>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-peso-sign"></i>
                        </div>
                        <div class="stat-content">
                            <h4>₱<?php echo number_format($stats['total_spent'], 2); ?></h4>
                            <span>Total Spent</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-bolt"></i> Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="orders.php" class="btn btn-outline-primary">
                            <i class="fas fa-list"></i> View All Orders
                        </a>
                        <a href="products.php" class="btn btn-outline-secondary">
                            <i class="fas fa-shopping-bag"></i> Continue Shopping
                        </a>
                        <a href="cart.php" class="btn btn-outline-success">
                            <i class="fas fa-shopping-cart"></i> Shopping Cart
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Profile Information -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-user-edit"></i> Profile Information
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="profileForm">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   placeholder="+63 917 123 4567"
                                   value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                            <small class="form-text text-muted">Enter your Philippine mobile number</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="address" class="form-label">Complete Address *</label>
                            <input type="text" class="form-control" id="address" name="address" 
                                   placeholder="Street Address, Barangay"
                                   value="<?php echo htmlspecialchars($user['address']); ?>" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="city" class="form-label">City/Municipality *</label>
                                <input type="text" class="form-control" id="city" name="city" 
                                       value="<?php echo htmlspecialchars($user['city']); ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="state" class="form-label">Province *</label>
                                <input type="text" class="form-control" id="state" name="state" 
                                       value="<?php echo htmlspecialchars($user['state']); ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="zip_code" class="form-label">ZIP Code *</label>
                                <input type="text" class="form-control" id="zip_code" name="zip_code" 
                                       value="<?php echo htmlspecialchars($user['zip_code']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <?php if (!empty($recent_orders)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-clock"></i> Recent Orders
                    </h5>
                    <a href="orders.php" class="btn btn-outline-primary btn-sm">
                        View All Orders
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                                    <td><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                                    <td><?php echo $order['item_count']; ?> item(s)</td>
                                    <td><strong>₱<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo getStatusColor($order['status']); ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo getPaymentMethodColor($order['payment_method']); ?>">
                                            <?php echo getPaymentMethodDisplay($order['payment_method']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="order_details.php?order_id=<?php echo $order['id']; ?>" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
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

/* Account Statistics */
.account-stats .stat-item {
    display: flex;
    align-items: center;
    padding: 1rem 0;
    border-bottom: 1px solid #f8f9fa;
}

.account-stats .stat-item:last-child {
    border-bottom: none;
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--accent-light-blue), var(--secondary-blue));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--white);
    font-size: 1.2rem;
    margin-right: 1rem;
    flex-shrink: 0;
}

.stat-content h4 {
    color: var(--primary-dark-blue);
    margin-bottom: 0.25rem;
    font-weight: 700;
}

.stat-content span {
    color: var(--medium-gray);
    font-size: 0.9rem;
}

/* Form Styling */
.form-label {
    font-weight: 600;
    color: var(--primary-dark-blue);
}

.form-control:focus {
    border-color: var(--secondary-blue);
    box-shadow: 0 0 0 0.2rem rgba(51, 161, 224, 0.25);
}

/* Recent Orders Table */
.table th {
    background: var(--light-gray);
    border-bottom: 2px solid var(--secondary-blue);
    color: var(--primary-dark-blue);
    font-weight: 600;
}

.table td {
    vertical-align: middle;
}

/* Responsive */
@media (max-width: 768px) {
    .stat-item {
        flex-direction: column;
        text-align: center;
    }
    
    .stat-icon {
        margin-right: 0;
        margin-bottom: 0.5rem;
    }
    
    .table-responsive {
        font-size: 0.9rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form validation
    const form = document.getElementById('profileForm');
    
    form.addEventListener('submit', function(e) {
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                field.classList.add('is-invalid');
                isValid = false;
            } else {
                field.classList.remove('is-invalid');
            }
        });
        
        // Validate phone number format
        const phone = document.getElementById('phone');
        const phoneRegex = /^(\+63|0)[0-9]{9,10}$/;
        if (phone.value && !phoneRegex.test(phone.value)) {
            phone.classList.add('is-invalid');
            isValid = false;
        }
        
        // Validate email format
        const email = document.getElementById('email');
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (email.value && !emailRegex.test(email.value)) {
            email.classList.add('is-invalid');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields correctly.');
        }
    });
    
    // Real-time validation
    const inputs = form.querySelectorAll('input');
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.hasAttribute('required') && !this.value.trim()) {
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
            }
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

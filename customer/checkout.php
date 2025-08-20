<?php
$page_title = 'Checkout - Estilo Filipino Clothing';
include '../includes/header.php';
include '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get cart items from database
$cart_sql = "SELECT ci.*, p.name, p.price, p.image_url, p.stock_quantity, p.sku 
             FROM cart_items ci 
             JOIN products p ON ci.product_id = p.id 
             WHERE ci.user_id = ? AND p.is_active = 1";
$cart_items = fetchAll($cart_sql, [$_SESSION['user_id']]);

// Redirect if cart is empty
if (empty($cart_items)) {
    header('Location: cart.php');
    exit;
}

// Calculate totals with Filipino pricing
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = 120.00; // Flat ₱120 nationwide shipping
$tax = $subtotal * 0.12; // 12% VAT
$total = $subtotal + $shipping + $tax;

// Get user information for pre-filling form
$user_sql = "SELECT * FROM users WHERE id = ?";
$user = fetchRow($user_sql, [$_SESSION['user_id']]);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Validate required fields
    $required_fields = ['firstName', 'lastName', 'email', 'phone', 'address', 'city', 'state', 'zipCode', 'payment_method'];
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
    
    // If no errors, process the order
    if (empty($errors)) {
        try {
            // Start transaction
            $pdo = getDBConnection();
            $pdo->beginTransaction();
            
            // Generate order number
            $order_number = 'EST-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
            
            // Prepare shipping address
            $shipping_address = $_POST['firstName'] . ' ' . $_POST['lastName'] . "\n";
            $shipping_address .= $_POST['address'] . "\n";
            if (!empty($_POST['address2'])) {
                $shipping_address .= $_POST['address2'] . "\n";
            }
            $shipping_address .= $_POST['city'] . ', ' . $_POST['state'] . ' ' . $_POST['zipCode'] . "\n";
            $shipping_address .= 'Philippines' . "\n";
            $shipping_address .= 'Phone: ' . $_POST['phone'];
            
            // Prepare billing address (same as shipping for now)
            $billing_address = $shipping_address;
            
            // Determine payment status based on payment method
            $payment_status = ($_POST['payment_method'] === 'gcash') ? 'paid' : 'pending';
            $order_status = ($_POST['payment_method'] === 'gcash') ? 'processing' : 'pending';
            
            // Insert order
            $order_sql = "INSERT INTO orders (user_id, order_number, status, subtotal, tax_amount, shipping_amount, 
                          total_amount, shipping_address, billing_address, payment_method, payment_status, notes) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $order_params = [
                $_SESSION['user_id'],
                $order_number,
                $order_status,
                $subtotal,
                $tax,
                $shipping,
                $total,
                $shipping_address,
                $billing_address,
                $_POST['payment_method'],
                $payment_status,
                $_POST['notes'] ?? ''
            ];
            
            $stmt = $pdo->prepare($order_sql);
            $stmt->execute($order_params);
            $order_id = $pdo->lastInsertId();
            
            // Insert order items
            $item_sql = "INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, total_price) 
                        VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($item_sql);
            
            foreach ($cart_items as $item) {
                $item_total = $item['price'] * $item['quantity'];
                $stmt->execute([
                    $order_id,
                    $item['product_id'],
                    $item['name'],
                    $item['price'],
                    $item['quantity'],
                    $item_total
                ]);
                
                // Update product stock
                $new_stock = $item['stock_quantity'] - $item['quantity'];
                $update_stock_sql = "UPDATE products SET stock_quantity = ? WHERE id = ?";
                $pdo->prepare($update_stock_sql)->execute([$new_stock, $item['product_id']]);
            }
            
            // Clear cart
            $clear_cart_sql = "DELETE FROM cart_items WHERE user_id = ?";
            $pdo->prepare($clear_cart_sql)->execute([$_SESSION['user_id']]);
            
            // Create notification
            $notification_sql = "INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)";
            $notification_title = 'Order Confirmed';
            $notification_message = "Your order #$order_number has been confirmed and is being processed.";
            $pdo->prepare($notification_sql)->execute([
                $_SESSION['user_id'],
                'order_update',
                $notification_title,
                $notification_message
            ]);
            
            $pdo->commit();
            
            // Redirect to order confirmation
            header("Location: order_confirmation.php?order_id=$order_id");
            exit;
            
        } catch (Exception $e) {
            $pdo->rollback();
            $errors[] = 'An error occurred while processing your order. Please try again.';
            error_log("Order processing error: " . $e->getMessage());
        }
    }
}
?>

<div class="container">
    <!-- Checkout Progress -->
    <div class="checkout-progress mb-4">
        <div class="row">
            <div class="col-md-4">
                <div class="progress-step active">
                    <div class="progress-circle">1</div>
                    <span>Shipping</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="progress-step">
                    <div class="progress-circle">2</div>
                    <span>Payment</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="progress-step">
                    <div class="progress-circle">3</div>
                    <span>Review</span>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <h5><i class="fas fa-exclamation-triangle"></i> Please correct the following errors:</h5>
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Checkout Form -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">
                        <span class="brand-icon">🇵🇭</span>
                        <i class="fas fa-credit-card"></i> Checkout Information
                    </h4>
                </div>
                <div class="card-body">
                    <form id="checkoutForm" method="POST">
                        <!-- Shipping Information -->
                        <h5 class="mb-3">
                            <i class="fas fa-shipping-fast"></i> Shipping Information
                        </h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="firstName" class="form-label">First Name *</label>
                                <input type="text" class="form-control" id="firstName" name="firstName" 
                                       value="<?php echo htmlspecialchars($_POST['firstName'] ?? $user['name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="lastName" class="form-label">Last Name *</label>
                                <input type="text" class="form-control" id="lastName" name="lastName" 
                                       value="<?php echo htmlspecialchars($_POST['lastName'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? $user['email'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone Number *</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   placeholder="+63 917 123 4567"
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? $user['phone'] ?? ''); ?>" required>
                            <small class="form-text text-muted">Enter your Philippine mobile number</small>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label">Complete Address *</label>
                            <input type="text" class="form-control" id="address" name="address" 
                                   placeholder="Street Address, Barangay"
                                   value="<?php echo htmlspecialchars($_POST['address'] ?? $user['address'] ?? ''); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="address2" class="form-label">Address 2 (Optional)</label>
                            <input type="text" class="form-control" id="address2" name="address2" 
                                   placeholder="Unit, Building, Landmark"
                                   value="<?php echo htmlspecialchars($_POST['address2'] ?? ''); ?>">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="city" class="form-label">City/Municipality *</label>
                                <input type="text" class="form-control" id="city" name="city" 
                                       value="<?php echo htmlspecialchars($_POST['city'] ?? $user['city'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="state" class="form-label">Province *</label>
                                <input type="text" class="form-control" id="state" name="state" 
                                       value="<?php echo htmlspecialchars($_POST['state'] ?? $user['state'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="zipCode" class="form-label">ZIP Code *</label>
                                <input type="text" class="form-control" id="zipCode" name="zipCode" 
                                       value="<?php echo htmlspecialchars($_POST['zipCode'] ?? $user['zip_code'] ?? ''); ?>" required>
                            </div>
                        </div>

                        <!-- Payment Information -->
                        <h5 class="mb-3 mt-4">
                            <i class="fas fa-credit-card"></i> Payment Method
                        </h5>
                        <div class="payment-methods">
                            <div class="payment-option mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked>
                                    <label class="form-check-label" for="cod">
                                        <div class="payment-method-content">
                                            <div class="payment-icon">
                                                <i class="fas fa-money-bill-wave"></i>
                                            </div>
                                            <div class="payment-details">
                                                <strong>Cash on Delivery (COD)</strong>
                                                <small class="text-muted">Pay when you receive your order</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="payment-option mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="gcash" value="gcash">
                                    <label class="form-check-label" for="gcash">
                                        <div class="payment-method-content">
                                            <div class="payment-icon">
                                                <i class="fas fa-mobile-alt"></i>
                                            </div>
                                            <div class="payment-details">
                                                <strong>GCash</strong>
                                                <small class="text-muted">Pay instantly with your GCash wallet</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="payment-option mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="maya" value="maya">
                                    <label class="form-check-label" for="maya">
                                        <div class="payment-method-content">
                                            <div class="payment-icon">
                                                <i class="fas fa-credit-card"></i>
                                            </div>
                                            <div class="payment-details">
                                                <strong>Maya</strong>
                                                <small class="text-muted">Coming soon - Digital wallet payment</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="payment-option mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal">
                                    <label class="form-check-label" for="paypal">
                                        <div class="payment-method-content">
                                            <div class="payment-icon">
                                                <i class="fab fa-paypal"></i>
                                            </div>
                                            <div class="payment-details">
                                                <strong>PayPal</strong>
                                                <small class="text-muted">Coming soon - International payments</small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Payment Method Specific Fields -->
                        <div id="gcash_fields" class="payment-fields" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="gcash_number" class="form-label">GCash Number *</label>
                                    <input type="tel" class="form-control" id="gcash_number" name="gcash_number" 
                                           placeholder="+63 917 123 4567" pattern="^(\+63|0)[0-9]{9,10}$">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="gcash_name" class="form-label">Account Name *</label>
                                    <input type="text" class="form-control" id="gcash_name" name="gcash_name" 
                                           placeholder="Full name on GCash account">
                                </div>
                            </div>
                        </div>
                        
                        <div id="maya_fields" class="payment-fields" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="maya_number" class="form-label">Maya Number *</label>
                                    <input type="tel" class="form-control" id="maya_number" name="maya_number" 
                                           placeholder="+63 917 123 4567" pattern="^(\+63|0)[0-9]{9,10}$">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="maya_name" class="form-label">Account Name *</label>
                                    <input type="text" class="form-control" id="maya_name" name="maya_name" 
                                           placeholder="Full name on Maya account">
                                </div>
                            </div>
                        </div>
                        
                        <div id="paypal_fields" class="payment-fields" style="display: none;">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="paypal_email" class="form-label">PayPal Email *</label>
                                    <input type="email" class="form-control" id="paypal_email" name="paypal_email" 
                                           placeholder="your-email@example.com">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="paypal_name" class="form-label">PayPal Account Name *</label>
                                    <input type="text" class="form-control" id="paypal_name" name="paypal_name" 
                                           placeholder="Full name on PayPal account">
                                </div>
                            </div>
                        </div>

                        <!-- Order Notes -->
                        <div class="mb-3">
                            <label for="notes" class="form-label">Order Notes (Optional)</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                      placeholder="Special instructions for delivery, gift wrapping, etc."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                        </div>

                        <!-- Terms and Conditions -->
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="terms" required>
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" target="_blank">Terms and Conditions</a> and 
                                    <a href="#" target="_blank">Privacy Policy</a> of Estilo Filipino Clothing
                                </label>
                            </div>
                        </div>

                        <!-- Place Order Button -->
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-lock"></i> Place Order Securely
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-shopping-bag"></i> Order Summary
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Cart Items -->
                    <div class="order-items mb-3">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="order-item d-flex align-items-center mb-2">
                                <div class="order-item-image me-2">
                                    <img src="<?php echo $item['image_url'] ? '../' . $item['image_url'] : '../assets/images/products/default.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                         class="img-fluid rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                </div>
                                <div class="order-item-details flex-grow-1">
                                    <h6 class="mb-0"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <small class="text-muted">Qty: <?php echo $item['quantity']; ?></small>
                                </div>
                                <div class="order-item-price text-end">
                                    <strong>₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Price Breakdown -->
                    <div class="price-breakdown">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <span>₱<?php echo number_format($subtotal, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping:</span>
                            <span>₱<?php echo number_format($shipping, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>VAT (12%):</span>
                            <span>₱<?php echo number_format($tax, 2); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong class="text-primary">₱<?php echo number_format($total, 2); ?></strong>
                        </div>
                    </div>

                    <!-- Security Info -->
                    <div class="security-info">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-shield-alt text-success me-2"></i>
                            <small>SSL Encrypted Checkout</small>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-lock text-success me-2"></i>
                            <small>Secure Payment Processing</small>
                        </div>
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user-shield text-success me-2"></i>
                            <small>Privacy Protected</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Shipping Info -->
            <div class="card mt-3">
                <div class="card-header">
                    <h6 class="mb-0">
                        <i class="fas fa-shipping-fast"></i> Shipping Information
                    </h6>
                </div>
                <div class="card-body">
                    <p class="mb-2"><strong>Standard Shipping:</strong> ₱120.00</p>
                    <p class="mb-2"><strong>Delivery Time:</strong> 3-5 business days</p>
                    <p class="mb-0"><strong>Coverage:</strong> Nationwide Philippines</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Checkout Progress */
.checkout-progress {
    background: var(--white);
    border-radius: var(--border-radius-lg);
    padding: var(--spacing-lg);
    box-shadow: var(--shadow-sm);
}

.progress-step {
    text-align: center;
    position: relative;
}

.progress-step:not(:last-child)::after {
    content: '';
    position: absolute;
    top: 20px;
    left: 50%;
    width: 100%;
    height: 2px;
    background: #dee2e6;
    z-index: 1;
}

.progress-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #dee2e6;
    color: var(--white);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    margin: 0 auto var(--spacing-sm);
    position: relative;
    z-index: 2;
}

.progress-step.active .progress-circle {
    background: linear-gradient(135deg, var(--secondary-blue), var(--primary-dark-blue));
}

.progress-step span {
    font-weight: 500;
    color: var(--medium-gray);
}

.progress-step.active span {
    color: var(--primary-dark-blue);
}

/* Payment Methods */
.payment-methods {
    border: 1px solid #dee2e6;
    border-radius: var(--border-radius-md);
    padding: var(--spacing-md);
}

.payment-option {
    border: 2px solid #dee2e6;
    border-radius: var(--border-radius-md);
    transition: all 0.3s ease;
}

.payment-option:hover {
    border-color: var(--accent-light-blue);
    box-shadow: var(--shadow-sm);
}

.form-check-input:checked + .form-check-label .payment-option {
    border-color: var(--secondary-blue);
    background: rgba(51, 161, 224, 0.05);
}

.payment-method-content {
    display: flex;
    align-items: center;
    padding: var(--spacing-md);
}

.payment-icon {
    width: 50px;
    height: 50px;
    background: linear-gradient(135deg, var(--accent-light-blue), var(--secondary-blue));
    border-radius: var(--border-radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--white);
    font-size: 1.5rem;
    margin-right: var(--spacing-md);
}

.payment-details {
    flex: 1;
}

.payment-details strong {
    display: block;
    color: var(--primary-dark-blue);
    margin-bottom: 0.25rem;
}

.payment-details small {
    color: var(--medium-gray);
}

/* Order Items */
.order-item {
    padding: var(--spacing-sm);
    border-radius: var(--border-radius-sm);
    background: var(--light-gray);
}

.order-item-image img {
    border: 1px solid #dee2e6;
}

/* Price Breakdown */
.price-breakdown {
    background: var(--light-gray);
    padding: var(--spacing-md);
    border-radius: var(--border-radius-md);
}

/* Security Info */
.security-info {
    border-top: 1px solid #dee2e6;
    padding-top: var(--spacing-md);
    margin-top: var(--spacing-md);
}

/* Responsive */
@media (max-width: 768px) {
    .checkout-progress {
        padding: var(--spacing-md);
    }
    
    .progress-step:not(:last-child)::after {
        display: none;
    }
    
    .payment-method-content {
        flex-direction: column;
        text-align: center;
    }
    
    .payment-icon {
        margin-right: 0;
        margin-bottom: var(--spacing-sm);
    }
}
</style>

<script>
// Form validation and enhancement
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('checkoutForm');
    const paymentMethods = document.querySelectorAll('input[name="payment_method"]');
    
    // Handle payment method selection
    paymentMethods.forEach(method => {
        method.addEventListener('change', function() {
            // Remove active class from all payment options
            document.querySelectorAll('.payment-option').forEach(option => {
                option.classList.remove('active');
            });
            
            // Add active class to selected payment option
            if (this.checked) {
                this.closest('.payment-option').classList.add('active');
            }
            
            // Toggle payment method specific fields
            togglePaymentFields();
        });
    });
    
    // Payment method field toggling
    function togglePaymentFields() {
        const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
        
        // Hide all payment fields first
        document.querySelectorAll('.payment-fields').forEach(field => {
            field.style.display = 'none';
        });
        
        // Show relevant fields based on payment method
        switch (paymentMethod) {
            case 'gcash':
                document.getElementById('gcash_fields').style.display = 'block';
                break;
            case 'maya':
                document.getElementById('maya_fields').style.display = 'block';
                break;
            case 'paypal':
                document.getElementById('paypal_fields').style.display = 'block';
                break;
            default:
                // COD - no additional fields needed
                break;
        }
    }
    
    // Initial call to set correct fields
    togglePaymentFields();
    
    // Form validation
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
        
        // Validate payment method specific fields
        const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
        switch (paymentMethod) {
            case 'gcash':
                const gcashNumber = document.getElementById('gcash_number').value.trim();
                const gcashName = document.getElementById('gcash_name').value.trim();
                if (!gcashNumber || !gcashName) {
                    alert('Please fill in all GCash fields.');
                    isValid = false;
                }
                break;
            case 'maya':
                const mayaNumber = document.getElementById('maya_number').value.trim();
                const mayaName = document.getElementById('maya_name').value.trim();
                if (!mayaNumber || !mayaName) {
                    alert('Please fill in all Maya fields.');
                    isValid = false;
                }
                break;
            case 'paypal':
                const paypalEmail = document.getElementById('paypal_email').value.trim();
                const paypalName = document.getElementById('paypal_name').value.trim();
                if (!paypalEmail || !paypalName) {
                    alert('Please fill in all PayPal fields.');
                    isValid = false;
                }
                // Basic email validation
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(paypalEmail)) {
                    alert('Please enter a valid PayPal email address.');
                    isValid = false;
                }
                break;
        }
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields correctly.');
        }
    });
    
    // Real-time validation
    const inputs = form.querySelectorAll('input, select, textarea');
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

<?php include '../includes/footer.php'; ?>

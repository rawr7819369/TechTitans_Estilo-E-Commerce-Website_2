<?php
$page_title = 'Shopping Cart';
include '../includes/header.php';
include '../includes/db.php';

// Get cart items from database for logged-in users or session for guests
$cart_items = [];
$cart_total = 0;

if (isset($_SESSION['user_id'])) {
    // Logged-in user: get cart from database
    $sql = "SELECT ci.*, p.name, p.price, p.image_url, p.stock_quantity 
            FROM cart_items ci 
            JOIN products p ON ci.product_id = p.id 
            WHERE ci.user_id = ? AND p.is_active = 1";
    $cart_items = fetchAll($sql, [$_SESSION['user_id']]);
} else {
    // Guest user: get cart from session
    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        $product_ids = array_keys($_SESSION['cart']);
        if (!empty($product_ids)) {
            $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
            $sql = "SELECT id, name, price, image_url, stock_quantity 
                    FROM products 
                    WHERE id IN ($placeholders) AND is_active = 1";
            $products = fetchAll($sql, $product_ids);
            
            foreach ($products as $product) {
                $quantity = $_SESSION['cart'][$product['id']];
                $cart_items[] = [
                    'product_id' => $product['id'],
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'image_url' => $product['image_url'],
                    'stock_quantity' => $product['stock_quantity'],
                    'quantity' => $quantity
                ];
            }
        }
    }
}

// Calculate totals with Filipino pricing
$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = 120.00; // Flat ₱120 nationwide shipping
$tax = $subtotal * 0.12; // 12% VAT
$cart_total = $subtotal + $shipping + $tax;
?>

<div class="row">
    <!-- Cart Items -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0"><i class="fas fa-shopping-cart"></i> Shopping Cart</h4>
            </div>
            <div class="card-body">
                <?php if (empty($cart_items)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                        <h4>Your cart is empty</h4>
                        <p class="text-muted">Add some products to get started!</p>
                        <a href="products.php" class="btn btn-primary">Continue Shopping</a>
                    </div>
                <?php else: ?>
                    <div id="cartItems">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item d-flex align-items-center mb-3 p-3 border rounded" data-product-id="<?php echo $item['product_id']; ?>">
                                <div class="cart-item-image me-3">
                                    <img src="<?php echo $item['image_url'] ? '../' . $item['image_url'] : 'https://via.placeholder.com/80x80?text=Product'; ?>" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                         class="img-fluid rounded" style="width: 80px; height: 80px; object-fit: cover;">
                                </div>
                                <div class="cart-item-details flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <p class="text-muted mb-1">Price: ₱<?php echo number_format($item['price'], 2); ?></p>
                                    <div class="d-flex align-items-center">
                                        <label class="me-2">Qty:</label>
                                        <div class="input-group" style="width: 120px;">
                                            <button class="btn btn-outline-secondary btn-sm" type="button" onclick="updateCartQuantity(<?php echo $item['product_id']; ?>, -1)">-</button>
                                            <input type="number" class="form-control form-control-sm text-center" 
                                                   value="<?php echo $item['quantity']; ?>" 
                                                   min="1" max="<?php echo $item['stock_quantity']; ?>"
                                                   onchange="updateCartQuantity(<?php echo $item['product_id']; ?>, this.value - <?php echo $item['quantity']; ?>)">
                                            <button class="btn btn-outline-secondary btn-sm" type="button" onclick="updateCartQuantity(<?php echo $item['product_id']; ?>, 1)">+</button>
                                        </div>
                                        <button class="btn btn-outline-danger btn-sm ms-2" onclick="removeFromCart(<?php echo $item['product_id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="cart-item-total text-end">
                                    <h6 class="mb-0">₱<?php echo number_format($item['price'] * $item['quantity'], 2); ?></h6>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Cart Summary -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-calculator"></i> Order Summary</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span>Subtotal:</span>
                    <span id="subtotal">₱<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Shipping:</span>
                    <span id="shipping">₱<?php echo number_format($shipping, 2); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>VAT (12%):</span>
                    <span id="tax">₱<?php echo number_format($tax, 2); ?></span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-3">
                    <strong>Total:</strong>
                    <strong id="cartTotal">₱<?php echo number_format($cart_total, 2); ?></strong>
                </div>

                <!-- Coupon Code -->
                <div class="mb-3">
                    <label for="couponCode" class="form-label">Coupon Code</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="couponCode" placeholder="Enter coupon code">
                        <button class="btn btn-outline-secondary" type="button" onclick="applyCoupon()">
                            Apply
                        </button>
                    </div>
                </div>

                <!-- Checkout Button -->
                <?php if (!empty($cart_items)): ?>
                    <button class="btn btn-success w-100 mb-2" onclick="proceedToCheckout()">
                        <i class="fas fa-credit-card"></i> Proceed to Checkout
                    </button>
                <?php endif; ?>
                
                <!-- Continue Shopping -->
                <a href="products.php" class="btn btn-outline-primary w-100">
                    <i class="fas fa-arrow-left"></i> Continue Shopping
                </a>
            </div>
        </div>

        <!-- Shipping Info -->
        <div class="card mt-3">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-shipping-fast"></i> Shipping Information</h6>
            </div>
            <div class="card-body">
                <p class="mb-2"><strong>Standard Shipping:</strong> ₱120.00</p>
                <p class="mb-2"><strong>Coverage:</strong> Nationwide Philippines</p>
                <p class="mb-0"><strong>Delivery:</strong> 3-5 business days</p>
            </div>
        </div>

        <!-- Security Info -->
        <div class="card mt-3">
            <div class="card-header">
                <h6 class="mb-0"><i class="fas fa-shield-alt"></i> Secure Checkout</h6>
            </div>
            <div class="card-body">
                <p class="mb-2"><i class="fas fa-lock text-success"></i> SSL Encrypted</p>
                <p class="mb-2"><i class="fas fa-credit-card text-success"></i> Secure Payment</p>
                <p class="mb-0"><i class="fas fa-user-shield text-success"></i> Privacy Protected</p>
            </div>
        </div>
    </div>
</div>

<script>
// Cart management functions using AJAX
function updateCartQuantity(productId, change) {
    const quantityInput = document.querySelector(`[data-product-id="${productId}"] input`);
    const currentQuantity = parseInt(quantityInput.value);
    const newQuantity = currentQuantity + change;
    
    if (newQuantity <= 0) {
        removeFromCart(productId);
        return;
    }
    
    // Update via AJAX
    const formData = new FormData();
    formData.append('action', 'update');
    formData.append('product_id', productId);
    formData.append('quantity', newQuantity);
    
    fetch('../includes/cart_actions.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Reload page to show updated cart
            location.reload();
        } else {
            showNotification(data.message || 'Error updating cart', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error updating cart', 'error');
    });
}

function removeFromCart(productId) {
    const formData = new FormData();
    formData.append('action', 'remove');
    formData.append('product_id', productId);
    
    fetch('../includes/cart_actions.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showNotification(data.message || 'Error removing item', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Error removing item', 'error');
    });
}

function applyCoupon() {
    const couponCode = document.getElementById('couponCode').value.trim();
    
    if (!couponCode) {
        showNotification('Please enter a coupon code', 'warning');
        return;
    }

    // TODO: Implement actual coupon validation in backend phase
    // For now, simulate coupon application
    if (couponCode.toLowerCase() === 'welcome10') {
        showNotification('Coupon applied! 10% discount added.', 'success');
        // Apply discount logic here
    } else {
        showNotification('Invalid coupon code', 'error');
    }
}

function proceedToCheckout() {
    // Check if user is logged in
    <?php if (!isset($_SESSION['user_id'])): ?>
        showNotification('Please log in to proceed with checkout', 'warning');
        setTimeout(() => {
            window.location.href = 'login.php';
        }, 2000);
        return;
    <?php endif; ?>
    
    // Redirect to checkout page
    window.location.href = 'checkout.php';
}

function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}
</script>

<?php include '../includes/footer.php'; ?>

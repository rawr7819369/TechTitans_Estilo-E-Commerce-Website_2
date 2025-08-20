/**
 * Estilo Filipino Clothing - Main JavaScript File
 * 
 * This file contains all the interactive functionality for the Filipino clothing e-commerce site.
 * Currently using dummy data - will be connected to backend in phase 2.
 */

// Global variables
let cart = JSON.parse(localStorage.getItem('cart')) || [];
let user = JSON.parse(localStorage.getItem('user')) || null;

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

/**
 * Initialize the application
 */
function initializeApp() {
    updateCartBadge();
    setupEventListeners();
    loadDummyData();
    
    // Check if user is logged in
    if (user) {
        updateUserInterface();
    }
}

/**
 * Setup event listeners for interactive elements
 */
function setupEventListeners() {
    // Search functionality
    const searchForm = document.querySelector('form[role="search"]');
    if (searchForm) {
        searchForm.addEventListener('submit', handleSearch);
    }
    
    // Add to cart buttons
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('add-to-cart')) {
            e.preventDefault();
            const productId = e.target.dataset.productId;
            addToCart(productId);
        }
        
        if (e.target.classList.contains('remove-from-cart')) {
            e.preventDefault();
            const productId = e.target.dataset.productId;
            removeFromCart(productId);
        }
        
        if (e.target.classList.contains('update-quantity')) {
            e.preventDefault();
            const productId = e.target.dataset.productId;
            const quantity = e.target.value;
            updateCartQuantity(productId, quantity);
        }
    });
    
    // Form submissions
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
    
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', handleRegister);
    }
    
    const checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', handleCheckout);
    }
}

/**
 * Handle search functionality
 */
function handleSearch(e) {
    e.preventDefault();
    const searchTerm = e.target.querySelector('input[type="search"]').value;
    
    // TODO: Implement actual search in backend phase
    console.log('Searching for:', searchTerm);
    
    // For now, just show a message
    showNotification('Search functionality will be implemented in the backend phase', 'info');
}

/**
 * Add product to cart
 */
function addToCart(productId) {
    // Find product in dummy data
    const product = findProductById(productId);
    
    if (product) {
        // Check if product already in cart
        const existingItem = cart.find(item => item.id === productId);
        
        if (existingItem) {
            existingItem.quantity += 1;
        } else {
            cart.push({
                id: product.id,
                name: product.name,
                price: product.price,
                image: product.image,
                quantity: 1
            });
        }
        
        // Save to localStorage
        localStorage.setItem('cart', JSON.stringify(cart));
        
        // Update UI
        updateCartBadge();
        showNotification(`${product.name} added to cart!`, 'success');
        
        // If on cart page, refresh cart display
        if (window.location.pathname.includes('cart.php')) {
            displayCart();
        }
    }
}

/**
 * Remove product from cart
 */
function removeFromCart(productId) {
    cart = cart.filter(item => item.id !== productId);
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartBadge();
    
    if (window.location.pathname.includes('cart.php')) {
        displayCart();
    }
    
    showNotification('Product removed from cart', 'info');
}

/**
 * Update product quantity in cart
 */
function updateCartQuantity(productId, quantity) {
    const item = cart.find(item => item.id === productId);
    if (item) {
        if (quantity <= 0) {
            removeFromCart(productId);
        } else {
            item.quantity = parseInt(quantity);
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartBadge();
            
            if (window.location.pathname.includes('cart.php')) {
                displayCart();
            }
        }
    }
}

/**
 * Update cart badge in navigation
 */
function updateCartBadge() {
    const cartBadge = document.querySelector('.badge');
    if (cartBadge) {
        const totalItems = cart.reduce((total, item) => total + item.quantity, 0);
        cartBadge.textContent = totalItems;
        
        if (totalItems === 0) {
            cartBadge.style.display = 'none';
        } else {
            cartBadge.style.display = 'inline';
        }
    }
}

/**
 * Display cart items on cart page
 */
function displayCart() {
    const cartContainer = document.getElementById('cartItems');
    if (!cartContainer) return;
    
    if (cart.length === 0) {
        cartContainer.innerHTML = `
            <div class="text-center py-5">
                <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>
                <h4>Your cart is empty</h4>
                <p class="text-muted">Add some products to get started!</p>
                <a href="products.php" class="btn btn-primary">Continue Shopping</a>
            </div>
        `;
        return;
    }
    
    let cartHTML = '';
    let total = 0;
    
    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        
        cartHTML += `
            <div class="cart-item d-flex align-items-center">
                <img src="${item.image}" alt="${item.name}" class="me-3">
                <div class="flex-grow-1">
                    <h6 class="mb-1">${item.name}</h6>
                    <p class="text-muted mb-0">$${item.price.toFixed(2)} each</p>
                </div>
                <div class="d-flex align-items-center">
                    <input type="number" class="form-control me-2 update-quantity" 
                           data-product-id="${item.id}" value="${item.quantity}" 
                           min="1" style="width: 80px;">
                    <span class="me-3">$${itemTotal.toFixed(2)}</span>
                    <button class="btn btn-danger btn-sm remove-from-cart" 
                            data-product-id="${item.id}">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        `;
    });
    
    cartContainer.innerHTML = cartHTML;
    
    // Update total
    const totalElement = document.getElementById('cartTotal');
    if (totalElement) {
        totalElement.textContent = `$${total.toFixed(2)}`;
    }
}

/**
 * Handle login form submission
 */
function handleLogin(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const email = formData.get('email');
    const password = formData.get('password');
    
    // TODO: Implement actual login in backend phase
    console.log('Login attempt:', { email, password });
    
    // For now, simulate successful login
    user = {
        id: 1,
        name: 'John Doe',
        email: email,
        role: 'customer'
    };
    
    localStorage.setItem('user', JSON.stringify(user));
    updateUserInterface();
    showNotification('Login successful!', 'success');
    
    // Redirect to home page
    setTimeout(() => {
        window.location.href = 'index.php';
    }, 1000);
}

/**
 * Handle registration form submission
 */
function handleRegister(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const name = formData.get('name');
    const email = formData.get('email');
    const password = formData.get('password');
    
    // TODO: Implement actual registration in backend phase
    console.log('Registration attempt:', { name, email, password });
    
    showNotification('Registration successful! Please log in.', 'success');
    
    // Redirect to login page
    setTimeout(() => {
        window.location.href = 'login.php';
    }, 1000);
}

/**
 * Handle checkout form submission
 */
function handleCheckout(e) {
    e.preventDefault();
    
    if (cart.length === 0) {
        showNotification('Your cart is empty!', 'error');
        return;
    }
    
    const formData = new FormData(e.target);
    
    // TODO: Implement actual checkout in backend phase
    console.log('Checkout attempt:', Object.fromEntries(formData));
    
    // Simulate successful order
    const orderId = Math.floor(Math.random() * 1000000);
    
    showNotification(`Order #${orderId} placed successfully!`, 'success');
    
    // Clear cart
    cart = [];
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartBadge();
    
    // Redirect to orders page
    setTimeout(() => {
        window.location.href = 'orders.php';
    }, 2000);
}

/**
 * Update user interface based on login status
 */
function updateUserInterface() {
    const userMenu = document.getElementById('navbarDropdown');
    if (userMenu && user) {
        userMenu.innerHTML = `<i class="fas fa-user"></i> ${user.name}`;
    }
}

/**
 * Show notification message
 */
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

/**
 * Load dummy data for demonstration
 */
function loadDummyData() {
    // This will be replaced with actual database queries in backend phase
    window.dummyProducts = [
        {
            id: 1,
            name: 'Terno-Inspired Street Dress',
            price: 2500.00,
            description: 'A modern take on the traditional Terno with contemporary street style elements. Perfect for both formal and casual occasions.',
            image: '../assets/images/products/Estilo_Product Images/Women\'s Apparel/Dresses/Terno-Inspired Street Dress.webp',
            category: 'Women\'s Apparel'
        },
        {
            id: 2,
            name: 'Barong-inspired Street Tee',
            price: 800.00,
            description: 'Street-style t-shirt inspired by traditional Barong design. Modern interpretation of Filipino formal wear for casual occasions.',
            image: '../assets/images/products/Estilo_Product Images/Men\'s Apparel/Tshirt/Barong-inspired Street Tee.jpg',
            category: 'Men\'s Apparel'
        },
        {
            id: 3,
            name: 'Filipiniana Dress for Girls',
            price: 1500.00,
            description: 'Beautiful Filipiniana dress designed for girls. Perfect for formal occasions and cultural events.',
            image: '../assets/images/products/Estilo_Product Images/Kids Apparel/Traditional-Inspired Clothing/Filipiniana Dress for Girls.avif',
            category: 'Kids Apparel'
        },
        {
            id: 4,
            name: 'Beaded Statement Necklace (Mindanao)',
            price: 650.00,
            description: 'Beautiful beaded necklace inspired by Mindanao tribal designs. Handcrafted by local artisans using traditional techniques.',
            image: '../assets/images/products/Estilo_Product Images/Women\'s Apparel/Accessories/Beaded Statement Necklace (Mindanao).webp',
            category: 'Accessories'
        }
    ];
}

/**
 * Find product by ID in dummy data
 */
function findProductById(id) {
    return window.dummyProducts.find(product => product.id == id);
}

/**
 * Display products on products page
 */
function displayProducts(products = window.dummyProducts) {
    const productsContainer = document.getElementById('productsGrid');
    if (!productsContainer) return;
    
    let productsHTML = '';
    
    products.forEach(product => {
        productsHTML += `
            <div class="col-md-6 col-lg-3 mb-4">
                <div class="product-card">
                    <img src="${product.image}" alt="${product.name}" class="card-img-top">
                    <div class="product-card-body">
                        <h5 class="product-title">${product.name}</h5>
                        <p class="product-description">${product.description}</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="product-price">$${product.price.toFixed(2)}</span>
                            <button class="btn btn-primary add-to-cart" data-product-id="${product.id}">
                                <i class="fas fa-cart-plus"></i> Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    productsContainer.innerHTML = productsHTML;
}

// Image loading functionality
function initializeImageLoading() {
    const productImages = document.querySelectorAll('.product-card .card-img-top, .wishlist-card .product-image');
    
    productImages.forEach(img => {
        // Add skeleton immediately to reduce layout shift
        addImageSkeleton(img);

        // Ensure lazy loading for grid images
        if (!img.getAttribute('loading')) {
            img.setAttribute('loading', 'lazy');
        }
        img.setAttribute('decoding', 'async');

        if (img.complete) {
            if (typeof img.naturalWidth === 'number' && img.naturalWidth === 0) {
                handleImageError(img);
            } else {
                handleImageLoad(img);
            }
        } else {
            img.addEventListener('load', () => handleImageLoad(img), { once: true });
            img.addEventListener('error', () => handleImageError(img), { once: true });
        }
    });
}

function handleImageLoad(img) {
    img.classList.add('loaded');
    img.classList.remove('error');
    
    // Remove skeleton if it exists
    const skeleton = img.parentElement.querySelector('.image-skeleton');
    if (skeleton) {
        skeleton.remove();
    }
}

function handleImageError(img) {
    // Prevent infinite error loops and mark as handled
    if (img.dataset.fallbackApplied === '1') {
        return;
    }
    img.dataset.fallbackApplied = '1';

    img.classList.add('error');
    img.classList.remove('loaded');

    // Detach native onerror to avoid recursion when changing src
    img.onerror = null;

    // Lightweight inline SVG placeholder (always available)
    const placeholderSvg =
        'data:image/svg+xml;charset=UTF-8,' +
        encodeURIComponent(
            `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 400">
                <defs>
                    <linearGradient id="g" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0%" stop-color="#f0f0f0"/>
                        <stop offset="100%" stop-color="#e0e0e0"/>
                    </linearGradient>
                </defs>
                <rect width="600" height="400" fill="url(#g)"/>
                <g fill="#9aa0a6" font-family="Segoe UI, Tahoma, sans-serif" text-anchor="middle">
                    <text x="300" y="190" font-size="22">Image unavailable</text>
                    <text x="300" y="220" font-size="14">Estilo Filipino Clothing</text>
                </g>
            </svg>`
        );

    img.src = placeholderSvg;

    // Remove skeleton if it exists
    const skeleton = img.parentElement && img.parentElement.querySelector
        ? img.parentElement.querySelector('.image-skeleton')
        : null;
    if (skeleton) {
        skeleton.remove();
    }
}

// Add skeleton loader to product images
function addImageSkeleton(img) {
    if (!img.parentElement.querySelector('.image-skeleton')) {
        const skeleton = document.createElement('div');
        skeleton.className = 'image-skeleton';
        img.parentElement.style.position = 'relative';
        img.parentElement.appendChild(skeleton);
    }
}

// Initialize image loading when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    initializeImageLoading();
});

// Export functions for use in other scripts
window.ecommerceApp = {
    addToCart,
    removeFromCart,
    updateCartQuantity,
    displayCart,
    displayProducts,
    showNotification,
    initializeImageLoading,
    handleImageLoad,
    handleImageError,
    addImageSkeleton
};

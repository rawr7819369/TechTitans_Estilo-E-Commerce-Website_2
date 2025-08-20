        </div> <!-- End of main content container -->
    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="footer-brand">
                        <h5 class="mb-3">
                            <span class="brand-icon">🇵🇭</span>
                            <span class="brand-text">Estilo</span>
                        </h5>
                        <p class="mb-3">Celebrating Filipino heritage through authentic clothing and accessories. Discover the beauty of Philippine culture in every piece.</p>
                        <div class="social-links">
                            <a href="#" class="social-link"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                            <a href="#" class="social-link"><i class="fab fa-youtube"></i></a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Collections</h5>
                    <ul class="list-unstyled">
                        <li><a href="../customer/products.php?category=1">Women's Apparel</a></li>
                        <li><a href="../customer/products.php?category=2">Men's Apparel</a></li>
                        <li><a href="../customer/products.php?category=3">Kids Apparel</a></li>
                        <li><a href="../customer/products.php?category=4">Accessories</a></li>
                        <li><a href="../customer/products.php?sort=featured">Featured Items</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Customer Service</h5>
                    <ul class="list-unstyled">
                        <li><a href="../customer/orders.php">My Orders</a></li>
                        <li><a href="../customer/profile.php">My Profile</a></li>
                        <li><a href="../customer/cart.php">Shopping Cart</a></li>
                        <li><a href="#">Size Guide</a></li>
                        <li><a href="#">Care Instructions</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5>Contact Information</h5>
                    <div class="contact-info">
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>
                                <strong>Address:</strong><br>
                                123 Rizal Street, Manila<br>
                                Metro Manila, Philippines
                            </div>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <div>
                                <strong>Phone:</strong><br>
                                +63 917 ESTILO-00<br>
                                +63 2 8123 4567
                            </div>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <strong>Email:</strong><br>
                                info@estilo.com<br>
                                support@estilo.com
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <hr class="footer-divider">
            
            <div class="footer-bottom">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <p class="mb-0">&copy; 2024 Estilo Filipino Clothing. All rights reserved. | Proudly Made in the Philippines 🇵🇭</p>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div class="footer-links">
                            <a href="#">Privacy Policy</a>
                            <a href="#">Terms of Service</a>
                            <a href="#">Shipping Policy</a>
                            <a href="#">Returns & Exchanges</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript Files -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js"></script>
    
    <!-- Page-specific scripts -->
    <?php if (isset($page_scripts)): ?>
        <?php foreach ($page_scripts as $script): ?>
            <script src="<?php echo $script; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>

<style>
/* Footer Styling */
.footer {
    background: linear-gradient(135deg, var(--primary-dark-blue), var(--secondary-blue));
    color: var(--white);
    padding: var(--spacing-xxl) 0 var(--spacing-lg);
    margin-top: var(--spacing-xxl);
    position: relative;
}

.footer::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--highlight-yellow), var(--warm-red), var(--accent-light-blue));
}

.footer h5 {
    color: var(--highlight-yellow);
    margin-bottom: var(--spacing-lg);
    font-weight: 600;
    position: relative;
}

.footer h5::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 0;
    width: 30px;
    height: 2px;
    background: var(--warm-red);
    border-radius: 1px;
}

.footer-brand .brand-icon {
    font-size: 1.5rem;
    margin-right: 0.5rem;
}

.footer-brand .brand-text {
    font-family: var(--font-family-heading);
    background: linear-gradient(135deg, var(--highlight-yellow), var(--warm-red));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    font-weight: 700;
}

.footer p {
    color: rgba(255, 255, 255, 0.8);
    line-height: 1.6;
}

.footer ul {
    list-style: none;
    padding: 0;
}

.footer ul li {
    margin-bottom: 0.5rem;
}

.footer ul li a {
    color: rgba(255, 255, 255, 0.8);
    text-decoration: none;
    transition: all 0.3s ease;
    display: inline-block;
    position: relative;
}

.footer ul li a::before {
    content: '🇵🇭';
    margin-right: 0.5rem;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.footer ul li a:hover {
    color: var(--highlight-yellow);
    transform: translateX(5px);
}

.footer ul li a:hover::before {
    opacity: 1;
}

.social-links {
    display: flex;
    gap: 1rem;
    margin-top: var(--spacing-md);
}

.social-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    background: rgba(255, 255, 255, 0.1);
    color: var(--white);
    border-radius: 50%;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 2px solid transparent;
}

.social-link:hover {
    background: var(--highlight-yellow);
    color: var(--primary-dark-blue);
    transform: translateY(-3px);
    border-color: var(--warm-red);
}

.contact-info {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.contact-item {
    display: flex;
    align-items: flex-start;
    gap: var(--spacing-sm);
}

.contact-item i {
    color: var(--highlight-yellow);
    font-size: 1.2rem;
    margin-top: 0.2rem;
    flex-shrink: 0;
}

.contact-item div {
    color: rgba(255, 255, 255, 0.8);
    line-height: 1.5;
}

.contact-item strong {
    color: var(--white);
}

.footer-divider {
    border-color: rgba(255, 255, 255, 0.2);
    margin: var(--spacing-xl) 0 var(--spacing-lg);
}

.footer-bottom {
    padding-top: var(--spacing-lg);
}

.footer-bottom p {
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.9rem;
}

.footer-links {
    display: flex;
    gap: var(--spacing-md);
    flex-wrap: wrap;
    justify-content: flex-end;
}

.footer-links a {
    color: rgba(255, 255, 255, 0.7);
    text-decoration: none;
    font-size: 0.9rem;
    transition: color 0.3s ease;
}

.footer-links a:hover {
    color: var(--highlight-yellow);
}

/* Responsive Footer */
@media (max-width: 768px) {
    .footer {
        text-align: center;
    }
    
    .footer h5::after {
        left: 50%;
        transform: translateX(-50%);
    }
    
    .social-links {
        justify-content: center;
    }
    
    .contact-item {
        justify-content: center;
    }
    
    .footer-links {
        justify-content: center;
        margin-top: var(--spacing-md);
    }
    
    .footer-bottom .row {
        text-align: center;
    }
    
    .footer-bottom .col-md-6:last-child {
        text-align: center !important;
    }
}

/* Animation for footer elements */
.footer-brand,
.footer h5,
.footer ul li,
.contact-item {
    animation: fadeInUp 0.6s ease-out;
}

.footer-brand { animation-delay: 0.1s; }
.footer h5:nth-child(1) { animation-delay: 0.2s; }
.footer h5:nth-child(2) { animation-delay: 0.3s; }
.footer h5:nth-child(3) { animation-delay: 0.4s; }
.footer h5:nth-child(4) { animation-delay: 0.5s; }

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

</body>
</html>

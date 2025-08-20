-- Estilo Filipino Clothing E-Commerce Database Schema
-- This file contains the complete database structure for the Filipino clothing e-commerce platform

-- Create database
CREATE DATABASE IF NOT EXISTS ecommerce_db;
USE ecommerce_db;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(10),
    country VARCHAR(50) DEFAULT 'Philippines',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Categories table
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    slug VARCHAR(100) UNIQUE NOT NULL,
    parent_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Products table
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    sale_price DECIMAL(10,2) NULL,
    sku VARCHAR(50) UNIQUE,
    category_id INT,
    stock_quantity INT DEFAULT 0,
    weight DECIMAL(8,2) DEFAULT 0.00,
    dimensions VARCHAR(50),
    image_url VARCHAR(255),
    is_featured BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Product images table (for multiple images per product)
CREATE TABLE product_images (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    alt_text VARCHAR(200),
    is_primary BOOLEAN DEFAULT FALSE,
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Reviews table
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
);

-- Notifications table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Orders table
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    subtotal DECIMAL(10,2) NOT NULL,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    shipping_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    shipping_address TEXT NOT NULL,
    billing_address TEXT NOT NULL,
    payment_method VARCHAR(50),
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Order items table
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    product_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Shopping cart table (for logged-in users)
CREATE TABLE cart_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Wishlist table
CREATE TABLE wishlist (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
);

-- Coupons table
CREATE TABLE coupons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    minimum_order_amount DECIMAL(10,2) DEFAULT 0.00,
    max_uses INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    valid_from TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    valid_until TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Coupon usage table
CREATE TABLE coupon_usage (
    id INT PRIMARY KEY AUTO_INCREMENT,
    coupon_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT NOT NULL,
    discount_amount DECIMAL(10,2) NOT NULL,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Settings table
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Contact messages table
CREATE TABLE contact_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- CMS pages table
CREATE TABLE cms_pages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    page_type VARCHAR(50) UNIQUE NOT NULL,
    title VARCHAR(200) NOT NULL,
    content LONGTEXT NOT NULL,
    meta_description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Promotions table
CREATE TABLE promotions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    image_url VARCHAR(255),
    start_date DATE,
    end_date DATE,
    is_active BOOLEAN DEFAULT TRUE,
    position INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Admin logs table
CREATE TABLE admin_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    old_values TEXT,
    new_values TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert Filipino Clothing Categories
INSERT INTO categories (name, description, slug) VALUES
('Women''s Apparel', 'Elegant Filipino-inspired clothing for women', 'womens-apparel'),
('Men''s Apparel', 'Traditional and modern Filipino clothing for men', 'mens-apparel'),
('Kids Apparel', 'Adorable Filipino clothing for children', 'kids-apparel'),
('Accessories', 'Filipino-inspired accessories and jewelry', 'accessories');

-- Insert sub-categories
INSERT INTO categories (name, description, slug, parent_id) VALUES
-- Women's sub-categories
('Dresses', 'Elegant Filipino-inspired dresses and modern Filipiniana', 'womens-dresses', 1),
('Tops & Blouses', 'Traditional and contemporary tops with Filipino elements', 'womens-tops-blouses', 1),
('Accessories', 'Filipino-inspired accessories for women', 'womens-accessories', 1),

-- Men's sub-categories
('T-shirts', 'Casual Filipino-inspired t-shirts for men', 'mens-tshirts', 2),
('Bottoms', 'Traditional and modern bottoms for men', 'mens-bottoms', 2),
('Outerwear', 'Jackets and outerwear with Filipino design elements', 'mens-outerwear', 2),

-- Kids sub-categories
('T-shirts', 'Adorable Filipino-inspired t-shirts for kids', 'kids-tshirts', 3),
('Traditional-Inspired Clothing', 'Traditional Filipino clothing for children', 'kids-traditional', 3),
('Accessories', 'Filipino-inspired accessories for kids', 'kids-accessories', 3);

-- Insert Filipino Clothing Products (Estilo Collection)
INSERT INTO products (name, description, price, stock_quantity, category_id, image_url, is_featured, sku) VALUES
-- Women's Dresses
('Terno-Inspired Street Dress', 'A modern take on the traditional Terno with contemporary street style elements. Perfect for both formal and casual occasions. Features elegant embroidery and comfortable fit.', 2500.00, 15, 5, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Dresses/Terno-Inspired Street Dress.webp', 1, 'EST-WD-001'),
('Tie-Dye Maxi Dress – Local Made', 'Handcrafted tie-dye maxi dress made by local artisans. Features vibrant colors and comfortable fit. Perfect for summer and beach occasions.', 1800.00, 12, 5, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Dresses/Tie-Dye Maxi Dress – Local Made.avif', 1, 'EST-WD-002'),
('Linen Mini Dress – White', 'Elegant white linen mini dress perfect for summer. Lightweight and breathable fabric with Filipino-inspired details.', 1200.00, 20, 5, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Dresses/Linen Mini Dress – White.jpg', 0, 'EST-WD-003'),
('Wrap Dress with Ifugao Patterns', 'Beautiful wrap dress featuring traditional Ifugao patterns. Cultural heritage meets modern fashion. Perfect for special occasions.', 2200.00, 8, 5, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Dresses/Wrap Dress with Ifugao Patterns.jpg', 1, 'EST-WD-004'),
('Modern Filipiniana Casual Dress', 'Contemporary Filipiniana dress perfect for everyday wear. Combines traditional elements with modern comfort and style.', 1900.00, 18, 5, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Dresses/Modern Filipiniana Casual Dress.webp', 1, 'EST-WD-005'),

-- Women's Tops & Blouses
('Sleeveless Top – Coconut Buttons', 'Elegant sleeveless top with coconut shell buttons. Perfect for warm weather and casual occasions. Features Filipino-inspired design elements.', 850.00, 25, 6, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Tops & Blouses/Sleeveless Top – Coconut Buttons.jpg', 0, 'EST-WT-001'),
('Camisa-Inspired Shirt', 'Traditional Camisa-inspired shirt with modern fit. Features delicate embroidery and comfortable cotton fabric. Perfect for both casual and semi-formal occasions.', 1100.00, 22, 6, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Tops & Blouses/Camisa-Inspired Shirt.jpg', 1, 'EST-WT-002'),
('Ruffled Cotton Top – Handwoven Accents', 'Beautiful cotton top with handwoven accents and ruffled details. Showcases Filipino craftsmanship and traditional weaving techniques.', 950.00, 16, 6, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Tops & Blouses/Ruffled Cotton Top – Handwoven Accents.jpg', 0, 'EST-WT-003'),
('Crop Top with Local Embroidery', 'Stylish crop top featuring local embroidery patterns. Perfect for casual and semi-formal occasions. Celebrates Filipino artistry.', 750.00, 30, 6, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Tops & Blouses/Crop Top with Local Embroidery.jpg', 0, 'EST-WT-004'),

-- Women's Accessories
('Abaca Fabric Headband', 'Handcrafted headband made from abaca fabric. Features traditional Filipino weaving patterns and comfortable fit.', 350.00, 40, 7, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Accessories/Abaca Fabric Headband.webp', 0, 'EST-WA-001'),
('Beaded Statement Necklace (Mindanao)', 'Beautiful beaded necklace inspired by Mindanao tribal designs. Handcrafted by local artisans using traditional techniques.', 650.00, 15, 7, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Accessories/Beaded Statement Necklace (Mindanao).webp', 1, 'EST-WA-002'),
('Embroidered Tote Bag – "Estilo" Logo', 'Stylish tote bag featuring embroidered "Estilo" logo and Filipino-inspired patterns. Perfect for everyday use.', 450.00, 25, 7, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Accessories/Embroidered Tote Bag – "Estilo" Logo.jpg', 0, 'EST-WA-003'),
('Handwoven Rattan Belt', 'Elegant handwoven rattan belt with traditional Filipino design. Perfect accessory for dresses and formal wear.', 550.00, 20, 7, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Accessories/Handwoven Rattan Belt.jpg', 0, 'EST-WA-004'),
('Straw Hat with Baybayin Script', 'Beautiful straw hat featuring traditional Baybayin script. Perfect for summer and beach occasions.', 400.00, 30, 7, 'assets/images/products/Estilo_Product Images/Women''s Apparel/Accessories/Straw Hat with Baybayin Script.jpg', 0, 'EST-WA-005'),

-- Men's T-shirts
('Signature Black Tee', 'Premium cotton signature black t-shirt with Filipino-inspired design. Comfortable and stylish for everyday wear.', 650.00, 35, 8, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Tshirt/signature-black-tee.webp', 1, 'EST-MT-001'),
('Embroidered Sinulog Festival Shirt', 'Vibrant t-shirt celebrating the Sinulog Festival with intricate embroidery. Perfect for festivals and celebrations.', 1200.00, 15, 8, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Tshirt/Embroidered Sinulog Festival Shirt.png', 1, 'EST-MT-002'),
('Plain Oversized Cotton Tee', 'Comfortable oversized cotton t-shirt in classic Filipino colors. Perfect for casual everyday wear.', 450.00, 40, 8, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Tshirt/Plain Oversized Cotton Tee.webp', 0, 'EST-MT-003'),
('Bayanihan Graphic T-Shirt', 'T-shirt featuring the Bayanihan spirit with modern graphic design. Celebrates Filipino community values and unity.', 550.00, 28, 8, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Tshirt/Bayanihan" Graphic T-Shirt.jpg', 0, 'EST-MT-004'),
('Barong-inspired Street Tee', 'Street-style t-shirt inspired by traditional Barong design. Modern interpretation of Filipino formal wear for casual occasions.', 800.00, 20, 8, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Tshirt/Barong-inspired Street Tee.jpg', 1, 'EST-MT-005'),

-- Men's Bottoms
('Casual Chino Shorts – Sand Beige', 'Comfortable chino shorts in sand beige color. Perfect for casual wear and warm weather.', 750.00, 25, 9, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Bottoms/Casual Chino Shorts – Sand Beige.jpg', 0, 'EST-MB-001'),
('Corduroy Slacks with Filipino Pattern', 'Elegant corduroy slacks featuring traditional Filipino patterns. Perfect for semi-formal occasions.', 1200.00, 18, 9, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Bottoms/Corduroy Slacks with Filipino Pattern.jpg', 1, 'EST-MB-002'),
('Dark Denim Jeans (Local Weave Trim)', 'Classic dark denim jeans with local weave trim details. Combines traditional Filipino craftsmanship with modern denim.', 950.00, 22, 9, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Bottoms/Dark Denim Jeans (Local Weave Trim).webp', 0, 'EST-MB-003'),
('Linen Drawstring Pants', 'Comfortable linen drawstring pants perfect for casual wear. Lightweight and breathable fabric.', 850.00, 30, 9, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Bottoms/Linen Drawstring Pants.jpg', 0, 'EST-MB-004'),
('Streetwear Joggers – Manila Print', 'Modern streetwear joggers featuring Manila-inspired prints. Perfect for casual and athleisure wear.', 700.00, 20, 9, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Bottoms/Streetwear Joggers – Manila Print.webp', 0, 'EST-MB-005'),

-- Men's Outerwear
('Denim Jacket – "Proudly Pinoy" Patch', 'Classic denim jacket with "Proudly Pinoy" embroidered patch. Celebrates Filipino pride and heritage.', 1500.00, 15, 10, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Outwear/Denim Jacket – "Proudly Pinoy" Patch.webp', 1, 'EST-MO-001'),
('Embroidered Festival Windbreaker', 'Lightweight windbreaker featuring embroidered festival designs. Perfect for outdoor activities and celebrations.', 1100.00, 20, 10, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Outwear/Embroidered Festival Windbreaker.jpg', 0, 'EST-MO-002'),
('Lightweight Bamboo Fiber Jacket', 'Eco-friendly jacket made from bamboo fiber. Features Filipino-inspired design elements and sustainable materials.', 1300.00, 12, 10, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Outwear/Lightweight Bamboo Fiber Jacket.jpg', 1, 'EST-MO-003'),
('Modern Barong Bomber Jacket', 'Modern bomber jacket inspired by traditional Barong design. Perfect blend of traditional and contemporary style.', 1800.00, 10, 10, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Outwear/Modern Barong Bomber Jacket.webp', 1, 'EST-MO-004'),
('Tribal-Pattern Hoodie', 'Comfortable hoodie featuring tribal patterns inspired by Filipino indigenous designs. Perfect for casual wear.', 950.00, 25, 10, 'assets/images/products/Estilo_Product Images/Men''s Apparel/Outwear/Tribal-Pattern Hoodie.jpg', 0, 'EST-MO-005'),

-- Kids T-shirts
('"Batang Makabayan" Tee', 'Adorable t-shirt featuring "Batang Makabayan" design. Celebrates Filipino patriotism and heritage for children.', 450.00, 30, 11, 'assets/images/products/Estilo_Product Images/Kids Apparel/T-shirts/"Batang Makabayan" Tee.jpg', 1, 'EST-KT-001'),
('"Laging Handa" Scout-Inspired Tee', 'Scout-inspired t-shirt with "Laging Handa" motto. Perfect for active children who love adventure.', 500.00, 25, 11, 'assets/images/products/Estilo_Product Images/Kids Apparel/T-shirts/"Laging Handa" Scout-Inspired Tee.jpg', 0, 'EST-KT-002'),
('Baby Onesie – "Gigil sa Cute" Print', 'Adorable baby onesie with "Gigil sa Cute" print. Perfect for Filipino babies and toddlers.', 350.00, 40, 11, 'assets/images/products/Estilo_Product Images/Kids Apparel/T-shirts/Baby Onesie – "Gigil sa Cute" Print.jpg', 0, 'EST-KT-003'),

-- Kids Traditional Clothing
('Barong Shirt for Boys', 'Traditional Barong shirt designed for boys. Perfect for formal occasions and cultural celebrations.', 1200.00, 15, 12, 'assets/images/products/Estilo_Product Images/Kids Apparel/Traditional-Inspired Clothing/Barong Shirt for Boys.webp', 1, 'EST-KTC-001'),
('Bayani Hero Shirt Series', 'Hero-inspired shirt series featuring Filipino heroes. Educational and patriotic clothing for children.', 650.00, 20, 12, 'assets/images/products/Estilo_Product Images/Kids Apparel/Traditional-Inspired Clothing/Bayani Hero Shirt Series.jpg', 1, 'EST-KTC-002'),
('Cultural Festival Set (Top + Shorts)', 'Complete cultural festival set including top and shorts. Perfect for traditional celebrations and performances.', 950.00, 18, 12, 'assets/images/products/Estilo_Product Images/Kids Apparel/Traditional-Inspired Clothing/Cultural Festival Set (Top + Shorts).webp', 0, 'EST-KTC-003'),
('Filipiniana Dress for Girls', 'Beautiful Filipiniana dress designed for girls. Perfect for formal occasions and cultural events.', 1500.00, 12, 12, 'assets/images/products/Estilo_Product Images/Kids Apparel/Traditional-Inspired Clothing/Filipiniana Dress for Girls.avif', 1, 'EST-KTC-004'),
('Jeepney Print Shirt', 'Fun t-shirt featuring colorful jeepney prints. Celebrates Filipino transportation culture.', 550.00, 25, 12, 'assets/images/products/Estilo_Product Images/Kids Apparel/Traditional-Inspired Clothing/Jeepney Print Shirt.jpg', 0, 'EST-KTC-005'),
('Kalesa Cartoon Tee', 'Adorable cartoon t-shirt featuring traditional kalesa (horse-drawn carriage). Educational and fun for children.', 500.00, 30, 12, 'assets/images/products/Estilo_Product Images/Kids Apparel/Traditional-Inspired Clothing/Kalesa Cartoon Tee.jpg', 0, 'EST-KTC-006'),
('Mindanao Patterned Shirt', 'Beautiful shirt featuring traditional Mindanao patterns. Celebrates the rich cultural heritage of Mindanao.', 650.00, 20, 12, 'assets/images/products/Estilo_Product Images/Kids Apparel/Traditional-Inspired Clothing/Mindanao Patterned Shirt.webp', 0, 'EST-KTC-007'),

-- Kids Accessories
('Adjustable Banig Backpack', 'Adorable backpack made from traditional banig (woven mat) material. Perfect for school and outdoor activities.', 450.00, 25, 13, 'assets/images/products/Estilo_Product Images/Kids Apparel/Acceessories/Adjustable Banig Backpack.webp', 0, 'EST-KA-001'),
('Embroidered Baseball Cap', 'Stylish baseball cap with embroidered Filipino designs. Perfect for outdoor activities and casual wear.', 350.00, 30, 13, 'assets/images/products/Estilo_Product Images/Kids Apparel/Acceessories/Embroidered Baseball Cap.webp', 0, 'EST-KA-002'),
('Kid-Safe Woven Slippers', 'Comfortable and safe woven slippers for children. Made from natural materials with traditional Filipino design.', 250.00, 40, 13, 'assets/images/products/Estilo_Product Images/Kids Apparel/Acceessories/Kid-Safe Woven Slippers.webp', 0, 'EST-KA-003'),
('Reusable Lunch Tote', 'Eco-friendly lunch tote with Filipino-inspired design. Perfect for school lunches and picnics.', 300.00, 35, 13, 'assets/images/products/Estilo_Product Images/Kids Apparel/Acceessories/Reusable Lunch Tote.jpg', 0, 'EST-KA-004'),
('Traditional Bead Bracelets', 'Beautiful bead bracelets featuring traditional Filipino patterns. Perfect accessories for children.', 200.00, 50, 13, 'assets/images/products/Estilo_Product Images/Kids Apparel/Acceessories/Traditional Bead Bracelets.jpg', 0, 'EST-KA-005');

-- Insert sample users (password is 'password123' hashed)
INSERT INTO users (name, email, password, role, phone, address, city, state, zip_code) VALUES
('Maria Santos', 'maria@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '0917-123-4567', '123 Rizal Street', 'Manila', 'NCR', '1000'),
('Juan Dela Cruz', 'juan@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', '0918-987-6543', '456 Bonifacio Avenue', 'Quezon City', 'NCR', '1100'),
('Admin User', 'admin@estilo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '0919-000-0000', '789 Admin Boulevard', 'Makati', 'NCR', '1200');

-- Insert sample reviews
INSERT INTO reviews (product_id, user_id, rating, comment) VALUES
(1, 1, 5, 'Beautiful Terno-inspired dress! The quality is excellent and it fits perfectly. Perfect for both formal and casual occasions.'),
(1, 2, 4, 'Great dress with beautiful Filipino design elements. The fabric is comfortable and the embroidery is stunning.'),
(2, 1, 5, 'Amazing tie-dye dress! The colors are vibrant and it''s so comfortable. Perfect for summer and beach trips.'),
(3, 2, 4, 'Elegant white linen dress. Lightweight and perfect for warm weather. The Filipino-inspired details are lovely.'),
(4, 1, 5, 'Stunning wrap dress with Ifugao patterns. The cultural heritage elements are beautifully incorporated.'),
(5, 2, 4, 'Modern Filipiniana dress is perfect for everyday wear. Comfortable and stylish with traditional elements.'),
(6, 1, 5, 'Love the coconut buttons on this sleeveless top! Unique Filipino touch and very comfortable.'),
(7, 2, 4, 'Beautiful Camisa-inspired shirt with delicate embroidery. Perfect for both casual and semi-formal occasions.'),
(8, 1, 5, 'Gorgeous cotton top with handwoven accents. The Filipino craftsmanship is evident in every detail.'),
(9, 2, 4, 'Stylish crop top with local embroidery. Perfect for casual wear and showcases Filipino artistry.'),
(10, 1, 5, 'Beautiful abaca headband! Handcrafted with traditional weaving patterns.'),
(11, 2, 4, 'Stunning beaded necklace inspired by Mindanao designs. Handcrafted by local artisans.'),
(12, 1, 5, 'Great tote bag with embroidered Estilo logo. Perfect for everyday use and shows Filipino pride.'),
(13, 2, 4, 'Elegant rattan belt with traditional Filipino design. Perfect accessory for formal wear.'),
(14, 1, 5, 'Beautiful straw hat with Baybayin script. Perfect for summer and beach occasions.');

-- Insert sample notifications
INSERT INTO notifications (user_id, type, title, message) VALUES
(1, 'order_update', 'Order Confirmed', 'Your order #ORD-20241201-ABC123 has been confirmed and is being processed.'),
(1, 'order_update', 'Order Shipped', 'Your order #ORD-20241201-ABC123 has been shipped and is on its way to you.'),
(1, 'system_message', 'Welcome to Estilo!', 'Thank you for joining Estilo Filipino Clothing. We''re excited to have you as part of our community.'),
(2, 'order_update', 'Order Delivered', 'Your order #ORD-20241201-DEF456 has been delivered successfully.'),
(2, 'system_message', 'New Product Alert', 'Check out our latest Terno-Inspired Street Dress with amazing Filipino design elements!'),
(1, 'order_update', 'Payment Received', 'Payment for order #ORD-20241201-GHI789 has been received successfully.'),
(2, 'system_message', 'Special Offer', 'Get 20% off on all Filipino-inspired accessories this weekend!'),
(1, 'order_update', 'Order Cancelled', 'Your order #ORD-20241201-JKL012 has been cancelled as requested.');

-- Insert sample orders
INSERT INTO orders (user_id, order_number, status, subtotal, tax_amount, shipping_amount, total_amount, shipping_address, billing_address, payment_method, payment_status, notes) VALUES
(1, 'ORD-20241201-001', 'delivered', 2500.00, 212.50, 0.00, 2712.50, 'Maria Santos\n123 Rizal Street\nManila, NCR 1000\nPhilippines\nPhone: 0917-123-4567', 'Maria Santos\n123 Rizal Street\nManila, NCR 1000\nPhilippines\nPhone: 0917-123-4567', 'credit_card', 'paid', 'Delivered on time'),
(1, 'ORD-20241201-002', 'shipped', 1800.00, 153.00, 0.00, 1953.00, 'Maria Santos\n123 Rizal Street\nManila, NCR 1000\nPhilippines\nPhone: 0917-123-4567', 'Maria Santos\n123 Rizal Street\nManila, NCR 1000\nPhilippines\nPhone: 0917-123-4567', 'credit_card', 'paid', 'Shipped via Express'),
(2, 'ORD-20241201-003', 'processing', 1200.00, 102.00, 5.99, 1307.99, 'Juan Dela Cruz\n456 Bonifacio Avenue\nQuezon City, NCR 1100\nPhilippines\nPhone: 0918-987-6543', 'Juan Dela Cruz\n456 Bonifacio Avenue\nQuezon City, NCR 1100\nPhilippines\nPhone: 0918-987-6543', 'paypal', 'paid', 'Processing order'),
(2, 'ORD-20241201-004', 'pending', 650.00, 55.25, 5.99, 711.24, 'Juan Dela Cruz\n456 Bonifacio Avenue\nQuezon City, NCR 1100\nPhilippines\nPhone: 0918-987-6543', 'Juan Dela Cruz\n456 Bonifacio Avenue\nQuezon City, NCR 1100\nPhilippines\nPhone: 0918-987-6543', 'credit_card', 'pending', 'Awaiting payment confirmation'),
(1, 'ORD-20241201-005', 'cancelled', 1100.00, 93.50, 5.99, 1199.49, 'Maria Santos\n123 Rizal Street\nManila, NCR 1000\nPhilippines\nPhone: 0917-123-4567', 'Maria Santos\n123 Rizal Street\nManila, NCR 1000\nPhilippines\nPhone: 0917-123-4567', 'credit_card', 'refunded', 'Customer requested cancellation'),
(2, 'ORD-20241201-006', 'delivered', 450.00, 38.25, 0.00, 488.25, 'Juan Dela Cruz\n456 Bonifacio Avenue\nQuezon City, NCR 1100\nPhilippines\nPhone: 0918-987-6543', 'Juan Dela Cruz\n456 Bonifacio Avenue\nQuezon City, NCR 1100\nPhilippines\nPhone: 0918-987-6543', 'paypal', 'paid', 'Delivered successfully'),
(1, 'ORD-20241201-007', 'shipped', 350.00, 29.75, 5.99, 385.74, 'Maria Santos\n123 Rizal Street\nManila, NCR 1000\nPhilippines\nPhone: 0917-123-4567', 'Maria Santos\n123 Rizal Street\nManila, NCR 1000\nPhilippines\nPhone: 0917-123-4567', 'credit_card', 'paid', 'Shipped via Standard'),
(2, 'ORD-20241201-008', 'pending', 800.00, 68.00, 5.99, 873.99, 'Juan Dela Cruz\n456 Bonifacio Avenue\nQuezon City, NCR 1100\nPhilippines\nPhone: 0918-987-6543', 'Juan Dela Cruz\n456 Bonifacio Avenue\nQuezon City, NCR 1100\nPhilippines\nPhone: 0918-987-6543', 'credit_card', 'pending', 'New order');

-- Insert sample order items
INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, total_price) VALUES
(1, 1, 'Terno-Inspired Street Dress', 2500.00, 1, 2500.00),
(2, 2, 'Tie-Dye Maxi Dress – Local Made', 1800.00, 1, 1800.00),
(3, 3, 'Linen Mini Dress – White', 1200.00, 1, 1200.00),
(4, 15, 'Signature Black Tee', 650.00, 1, 650.00),
(5, 7, 'Camisa-Inspired Shirt', 1100.00, 1, 1100.00),
(6, 10, 'Abaca Fabric Headband', 450.00, 1, 450.00),
(7, 11, 'Beaded Statement Necklace (Mindanao)', 350.00, 1, 350.00),
(8, 19, 'Barong-inspired Street Tee', 800.00, 1, 800.00);

-- Insert sample settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('site_name', 'Estilo - Filipino Clothing', 'Website name'),
('site_description', 'Authentic Filipino clothing and accessories celebrating Philippine heritage', 'Website description'),
('currency', 'PHP', 'Default currency'),
('tax_rate', '8.5', 'Default tax rate percentage'),
('shipping_cost', '5.99', 'Default shipping cost'),
('free_shipping_threshold', '50.00', 'Order amount for free shipping'),
('contact_email', 'support@estilo.com', 'Contact email address'),
('contact_phone', '0917-ESTILO-00', 'Contact phone number');

-- Password Resets Table
CREATE TABLE password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    used TINYINT(1) DEFAULT 0,
    used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create indexes for better performance
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_active ON products(is_active);
CREATE INDEX idx_products_featured ON products(is_featured);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_created ON orders(created_at);
CREATE INDEX idx_cart_items_user ON cart_items(user_id);
CREATE INDEX idx_reviews_product ON reviews(product_id);
CREATE INDEX idx_reviews_user ON reviews(user_id);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_read ON notifications(is_read);
CREATE INDEX idx_notifications_created ON notifications(created_at);
CREATE INDEX idx_admin_logs_admin ON admin_logs(admin_id);
CREATE INDEX idx_admin_logs_created ON admin_logs(created_at);
CREATE INDEX idx_password_resets_token ON password_resets(token);
CREATE INDEX idx_password_resets_user ON password_resets(user_id);
CREATE INDEX idx_password_resets_expires ON password_resets(expires_at);

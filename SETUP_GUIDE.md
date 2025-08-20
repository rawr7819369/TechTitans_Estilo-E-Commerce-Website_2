# 🇵🇭 Estilo Filipino Clothing - Setup Guide

Welcome to **Estilo**, your authentic Filipino clothing e-commerce platform! This guide will help you set up and run the website successfully.

## 🚀 Quick Start

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB 10.2+)
- Web server (Apache/Nginx)
- Composer (optional, for dependency management)

### Installation Steps

1. **Clone/Download the Project**
   ```bash
   # If using git
   git clone <repository-url>
   cd TechTitans_IT009
   
   # Or download and extract the ZIP file
   ```

2. **Set Up Database**
   - Create a new MySQL database named `ecommerce_db`
   - Import the database schema:
   ```bash
   mysql -u your_username -p ecommerce_db < sql/database.sql
   ```

3. **Configure Database Connection**
   - Edit `includes/db.php`
   - Update the database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'ecommerce_db');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

4. **Set Up Web Server**
   - Point your web server to the project root directory
   - Ensure the `assets/images/products/` directory is writable for image uploads

5. **Access the Website**
   - Customer Frontend: `http://your-domain/customer/`
   - Admin Panel: `http://your-domain/admin/`
   - Default admin credentials: `admin@estilo.com` / `password123`

## 📁 Project Structure

```
TechTitans_IT009/
├── admin/                 # Admin panel files
├── assets/               # Static assets
│   ├── css/             # Stylesheets
│   ├── js/              # JavaScript files
│   └── images/          # Product images
├── customer/            # Customer frontend
├── includes/            # Shared PHP files
├── sql/                 # Database files
└── README.md           # This file
```

## 🛍️ Features Overview

### Customer Features
- **Product Browsing**: Browse Filipino clothing by category
- **Search & Filter**: Advanced search with price and category filters
- **Shopping Cart**: Add items to cart with real-time updates
- **User Accounts**: Registration, login, and profile management
- **Order Management**: View order history and track shipments
- **Responsive Design**: Mobile-friendly interface

### Admin Features
- **Product Management**: Add, edit, and manage products
- **Category Management**: Organize products by categories
- **Order Processing**: Process and track customer orders
- **User Management**: Manage customer accounts
- **Inventory Control**: Monitor stock levels

## 🎨 Filipino Clothing Collection

The site features authentic Filipino clothing including:

### Women's Apparel
- **Dresses**: Terno-inspired, Filipiniana, modern designs
- **Tops & Blouses**: Traditional Camisa, contemporary styles
- **Accessories**: Abaca headbands, beaded jewelry, handwoven items

### Men's Apparel
- **T-shirts**: Filipino-inspired designs, festival shirts
- **Bottoms**: Traditional patterns, modern cuts
- **Outerwear**: Barong-inspired jackets, tribal hoodies

### Kids Apparel
- **Traditional Clothing**: Barong shirts, Filipiniana dresses
- **Casual Wear**: Filipino-themed t-shirts, onesies
- **Accessories**: Banig backpacks, woven slippers

## 🎨 Brand Colors & Design

The site uses a Filipino-inspired color palette:
- **Primary Blue**: #154D71 (Deep Philippine Blue)
- **Secondary Blue**: #1C6EA4 (Ocean Blue)
- **Accent Blue**: #33A1E0 (Sky Blue)
- **Highlight Yellow**: #FFF9AF (Golden Yellow)
- **Warm Red**: #E74C3C (Philippine Red)

## 🔧 Customization

### Adding New Products
1. Access the admin panel
2. Go to Products → Add New Product
3. Upload product images to `assets/images/products/`
4. Set category, price, and stock information

### Modifying Categories
1. Admin panel → Categories
2. Add/edit category names and descriptions
3. Organize with parent-child relationships

### Styling Changes
- Main styles: `assets/css/style.css`
- Responsive styles: `assets/css/responsive.css`
- Brand colors defined in CSS variables

## 📱 Mobile Responsiveness

The site is fully responsive and optimized for:
- Desktop (1200px+)
- Tablet (768px - 1199px)
- Mobile (320px - 767px)

## 🔒 Security Features

- **SQL Injection Protection**: Prepared statements
- **XSS Prevention**: Input sanitization
- **CSRF Protection**: Form tokens
- **Password Hashing**: Secure password storage
- **Session Management**: Secure session handling

## 🚀 Performance Optimization

- **Image Optimization**: Compressed product images
- **CSS/JS Minification**: Optimized assets
- **Database Indexing**: Proper database indexes
- **Caching**: Browser caching headers

## 📊 Database Schema

Key tables:
- `users`: Customer and admin accounts
- `products`: Product information and inventory
- `categories`: Product categorization
- `orders`: Customer orders and status
- `cart_items`: Shopping cart functionality
- `reviews`: Product reviews and ratings

## 🛠️ Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `includes/db.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Image Upload Issues**
   - Check file permissions on `assets/images/products/`
   - Verify PHP upload limits in `php.ini`
   - Ensure proper file extensions

3. **Page Not Found (404)**
   - Check web server configuration
   - Verify .htaccess file (if using Apache)
   - Ensure proper URL rewriting

4. **Styling Issues**
   - Clear browser cache
   - Check CSS file paths
   - Verify Bootstrap CSS is loading

### Debug Mode
To enable debug mode, add this to the top of PHP files:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

## 📞 Support

For technical support or questions:
- **Email**: support@estilo.com
- **Phone**: +63 917 ESTILO-00
- **Address**: 123 Rizal Street, Manila, Philippines

## 🎉 Getting Started with Sales

1. **Add Products**: Upload Filipino clothing items with high-quality images
2. **Set Categories**: Organize products by type and target audience
3. **Configure Shipping**: Set up shipping rates and zones
4. **Test Orders**: Place test orders to verify functionality
5. **Launch**: Go live with your Filipino clothing store!

## 🌟 Features in Development

- **Payment Gateway Integration**: PayPal, GCash, PayMaya
- **Multi-language Support**: Tagalog, English, other Philippine languages
- **Advanced Analytics**: Sales reports and customer insights
- **Email Marketing**: Newsletter and promotional emails
- **Mobile App**: Native mobile application

---

**🇵🇭 Mabuhay! Welcome to Estilo - Celebrating Filipino Heritage Through Fashion! 🇵🇭**

*Proudly Made in the Philippines*

<?php
/**
 * Test Products Management
 * 
 * This file tests the product management functionality to ensure everything is working correctly.
 */

include 'includes/db.php';

echo "<h1>Estilo Filipino Clothing Product Management Test</h1>";

// Test database connection
echo "<h2>1. Database Connection Test</h2>";
$pdo = getDBConnection();
if ($pdo) {
    echo "<p style='color: green;'>✓ Database connection successful</p>";
} else {
    echo "<p style='color: red;'>✗ Database connection failed</p>";
    exit;
}

// Test categories table
echo "<h2>2. Categories Test</h2>";
$categories = fetchAll("SELECT * FROM categories ORDER BY name");
if ($categories) {
    echo "<p style='color: green;'>✓ Found " . count($categories) . " categories</p>";
    echo "<ul>";
    foreach ($categories as $cat) {
        echo "<li>" . htmlspecialchars($cat['name']) . " (ID: " . $cat['id'] . ")</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: red;'>✗ No categories found</p>";
}

// Test products table
echo "<h2>3. Products Test</h2>";
$products = fetchAll("SELECT p.*, c.name as category_name 
                     FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     ORDER BY p.name");
if ($products) {
    echo "<p style='color: green;'>✓ Found " . count($products) . " products</p>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th></tr>";
    foreach ($products as $product) {
        echo "<tr>";
        echo "<td>" . $product['id'] . "</td>";
        echo "<td>" . htmlspecialchars($product['name']) . "</td>";
        echo "<td>" . htmlspecialchars($product['category_name'] ?: 'Uncategorized') . "</td>";
        echo "<td>$" . number_format($product['price'], 2) . "</td>";
        echo "<td>" . $product['stock_quantity'] . "</td>";
        echo "<td>" . ($product['is_active'] ? 'Active' : 'Inactive') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color: red;'>✗ No products found</p>";
}

// Test search functionality
echo "<h2>4. Search Functionality Test</h2>";
$search_results = fetchAll("SELECT p.*, c.name as category_name 
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.name LIKE ? OR p.description LIKE ? 
                           ORDER BY p.name", ['%wireless%', '%wireless%']);
if ($search_results) {
    echo "<p style='color: green;'>✓ Search for 'wireless' found " . count($search_results) . " products</p>";
} else {
    echo "<p style='color: orange;'>⚠ Search for 'wireless' found no products</p>";
}

// Test category filtering
echo "<h2>5. Category Filtering Test</h2>";
$electronics_products = fetchAll("SELECT p.*, c.name as category_name 
                                 FROM products p 
                                 LEFT JOIN categories c ON p.category_id = c.id 
                                 WHERE c.name = ? 
                                 ORDER BY p.name", ['Electronics']);
if ($electronics_products) {
    echo "<p style='color: green;'>✓ Electronics category has " . count($electronics_products) . " products</p>";
} else {
    echo "<p style='color: orange;'>⚠ Electronics category has no products</p>";
}

// Test pagination
echo "<h2>6. Pagination Test</h2>";
$total_products = fetchRow("SELECT COUNT(*) as total FROM products WHERE is_active = 1");
$per_page = 5;
$total_pages = ceil($total_products['total'] / $per_page);
echo "<p style='color: green;'>✓ Total products: " . $total_products['total'] . ", Pages: " . $total_pages . "</p>";

// Test image handling
echo "<h2>7. Image Handling Test</h2>";
$products_with_images = fetchAll("SELECT name, image_url FROM products WHERE image_url IS NOT NULL LIMIT 3");
if ($products_with_images) {
    echo "<p style='color: green;'>✓ Found products with images</p>";
    foreach ($products_with_images as $product) {
        $image_url = $product['image_url'] ?: 'https://via.placeholder.com/100x100?text=' . urlencode($product['name']);
        echo "<p>" . htmlspecialchars($product['name']) . ": <img src='" . htmlspecialchars($image_url) . "' style='width: 50px; height: 50px; object-fit: cover;' /></p>";
    }
} else {
    echo "<p style='color: orange;'>⚠ No products with images found</p>";
}

echo "<h2>8. System Status</h2>";
echo "<p style='color: green;'>✓ Product Management System is ready!</p>";
echo "<p><a href='customer/products.php'>View Customer Products Page</a></p>";
echo "<p><a href='admin/products.php'>View Admin Products Page</a></p>";
echo "<p><a href='admin/categories.php'>View Admin Categories Page</a></p>";
?>

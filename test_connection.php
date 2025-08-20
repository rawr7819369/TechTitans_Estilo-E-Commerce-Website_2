<?php
// Test database connection
require_once 'includes/db.php';

try {
    $pdo = getDBConnection();
    
    if ($pdo) {
        echo "<h2>Database Connection Successful!</h2>";
        
        // Test query to get product count
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM products");
        $result = $stmt->fetch();
        
        echo "<p>Total products in database: " . $result['count'] . "</p>";
        
        // Show some sample products
        echo "<h3>Sample Products:</h3>";
        $products = $pdo->query("SELECT p.id, p.name, p.image_url, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id LIMIT 5")->fetchAll();
        
        echo "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse: collapse;'>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Image Path</th>
                </tr>";
        
        foreach ($products as $product) {
            echo "<tr>
                    <td>" . htmlspecialchars($product['id']) . "</td>
                    <td>" . htmlspecialchars($product['name']) . "</td>
                    <td>" . htmlspecialchars($product['category_name'] ?? 'N/A') . "</td>
                    <td>" . htmlspecialchars($product['image_url']) . "</td>
                  </tr>";
        }
        
        echo "</table>";
        
        // Show categories
        echo "<h3>Categories:</h3>";
        $categories = $pdo->query("SELECT * FROM categories")->fetchAll();
        
        echo "<table border='1' cellpadding='8' cellspacing='0' style='border-collapse: collapse;'>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Parent ID</th>
                </tr>";
        
        foreach ($categories as $category) {
            echo "<tr>
                    <td>" . htmlspecialchars($category['id']) . "</td>
                    <td>" . htmlspecialchars($category['name']) . "</td>
                    <td>" . htmlspecialchars($category['slug']) . "</td>
                    <td>" . ($category['parent_id'] ? htmlspecialchars($category['parent_id']) : 'None') . "</td>
                  </tr>";
        }
        
        echo "</table>";
        
        // Add navigation links
        echo "<div style='margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 5px;'>
                <h3>Next Steps:</h3>
                <ol>
                    <li><a href='update_categories.php'>Update Categories</a> - Run this first to reset and update the category structure</li>
                    <li><a href='update_product_categories.php'>Update Product Categories</a> - Run this after updating categories to assign products to the correct categories</li>
                    <li><a href='update_products_direct.php'>Update Product Images</a> - Update product image paths</li>
                </ol>
              </div>";
        
    } else {
        echo "<h2>Database Connection Failed!</h2>";
        echo "<p>Please check your database configuration in includes/db.php</p>";
    }
    
} catch (Exception $e) {
    echo "<h2>Error:</h2>";
    echo "<div style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>

<style>
    body { 
        font-family: Arial, sans-serif; 
        line-height: 1.6; 
        margin: 20px; 
        padding: 20px;
        max-width: 1200px;
        margin: 0 auto;
    }
    h2 { 
        color: #2c3e50; 
        border-bottom: 2px solid #3498db;
        padding-bottom: 10px;
    }
    h3 { 
        color: #34495e; 
        margin-top: 30px;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin: 20px 0;
    }
    th, td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    th {
        background-color: #f2f2f2;
        font-weight: bold;
    }
    tr:hover {
        background-color: #f5f5f5;
    }
    a {
        color: #3498db;
        text-decoration: none;
    }
    a:hover {
        text-decoration: underline;
    }
    .success { 
        color: #27ae60; 
        font-weight: bold;
    }
    .error { 
        color: #e74c3c; 
        font-weight: bold;
    }
</style>

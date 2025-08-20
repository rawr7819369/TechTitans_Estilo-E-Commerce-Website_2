<?php
// Database connection
require_once 'includes/db.php';

// Base directory for product images
$baseDir = __DIR__ . '/assets/images/products/';

// Create database connection
$pdo = getDBConnection();
if (!$pdo) {
    die("Failed to connect to database");
}

// Initialize counters
$inserted = 0;
$updated = 0;
$pathsFixed = 0;
$pricesAssigned = 0;
$errors = [];

try {
    // Get all .webp files in the products directory
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($baseDir),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($files as $file) {
        if ($file->isFile() && in_array(strtolower($file->getExtension()), ['webp', 'jpg', 'jpeg', 'png', 'avif'])) {
            $filename = $file->getFilename();
            $relativePath = 'assets/images/products/' . $filename;

            // Extract product name and category from filename
            $parts = explode('_', $filename);
            if (count($parts) < 2) continue; // Skip files without category prefix
            
            $categoryName = $parts[0];
            $productName = pathinfo(implode('_', array_slice($parts, 1)), PATHINFO_FILENAME);
            $productName = str_replace('_', ' ', $productName);
            $productName = ucwords(strtolower($productName));

            // Get or create category
            $categoryStmt = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
            $categoryStmt->execute([$categoryName]);
            $category = $categoryStmt->fetch();

            if (!$category) {
                // Create new category if it doesn't exist
                $slug = strtolower(str_replace(' ', '-', $categoryName));
                $insertCat = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
                $insertCat->execute([$categoryName, $slug]);
                $categoryId = $pdo->lastInsertId();
            } else {
                $categoryId = $category['id'];
            }

            // Check if product exists
            $productStmt = $pdo->prepare("SELECT id FROM products WHERE name = ?");
            $productStmt->execute([$productName]);
            $product = $productStmt->fetch();

            if ($product) {
                // Check if we need to update the path or price
                $needsUpdate = [];
                $params = [];
                
                // Check if image path needs updating
                $currentPath = $pdo->query("SELECT image_url FROM products WHERE id = " . $product['id'])->fetchColumn();
                if ($currentPath !== $relativePath) {
                    $needsUpdate[] = 'image_url = ?';
                    $params[] = $relativePath;
                    $pathsFixed++;
                }
                
                // Check if price needs updating
                $currentPrice = $pdo->query("SELECT price FROM products WHERE id = " . $product['id'])->fetchColumn();
                if (empty($currentPrice)) {
                    $needsUpdate[] = 'price = ?';
                    $params[] = rand(200, 2000);
                    $pricesAssigned++;
                }
                
                // Only update if needed
                if (!empty($needsUpdate)) {
                    $params[] = $product['id'];
                    $updateStmt = $pdo->prepare("UPDATE products SET " . implode(', ', $needsUpdate) . " WHERE id = ?");
                    $updateStmt->execute($params);
                    $updated++;
                }
            } else {
                // Insert new product with random price
                $description = 'A beautiful ' . $productName . ' from our collection.';
                $price = rand(200, 2000);
                $insertStmt = $pdo->prepare("
                    INSERT INTO products (name, category_id, image_url, price, description, stock_quantity, is_active) 
                    VALUES (?, ?, ?, ?, ?, 10, 1)
                ")->execute([$productName, $categoryId, $relativePath, $price, $description]);
                $inserted++;
                $pricesAssigned++;
            }
        }
    }

    // Output results with some styling
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Product Import Results</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; margin: 20px; padding: 20px; }
            h2 { color: #2c3e50; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
            ul { list-style-type: none; padding: 0; }
            li { padding: 5px 0; }
            .success { color: #27ae60; font-weight: bold; }
            .error { color: #e74c3c; }
            .container { max-width: 800px; margin: 0 auto; }
        </style>
    </head>
    <body>
        <div class='container'>
            <h2>Product Import Results</h2>
            <p>Successfully processed <span class='success'>" . ($inserted + $updated) . " products</span>:</p>
            <ul>
                <li>✅ Inserted: <span class='success'>$inserted</span> new products</li>
                <li>🔄 Updated: <span class='success'>$updated</span> existing products</li>
                <li>📁 Fixed: <span class='success'>$pathsFixed</span> image paths</li>
                <li>💰 Assigned: <span class='success'>$pricesAssigned</span> random prices</li>
            </ul>";
    
    if (!empty($errors)) {
        echo "<h3>⚠️ Errors:</h3>
              <ul class='error'>";
        foreach ($errors as $error) {
            echo "<li>❌ $error</li>";
        }
        echo "</ul>";
    }
    
    echo "<p><a href='test_connection.php'>View all products in database</a> | 
           <a href='customer/products.php'>View products page</a></p>
        </div>
    </body>
    </html>";

} catch (Exception $e) {
    // Rollback transaction if there was an error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    die("<div style='color:red;'><h2>Error:</h2><p>" . htmlspecialchars($e->getMessage()) . "</p><pre>" . 
       htmlspecialchars($e->getTraceAsString()) . "</pre></div>");
}

?>

<style>
    body { 
        font-family: Arial, sans-serif; 
        line-height: 1.6; 
        margin: 20px; 
        padding: 20px;
        max-width: 800px;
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
    ul { 
        list-style-type: none; 
        padding: 0; 
        background: #f9f9f9;
        border-radius: 5px;
        padding: 15px;
    }
    li { 
        padding: 8px 0; 
        border-bottom: 1px solid #eee; 
    }
    li:last-child {
        border-bottom: none;
    }
    .success { 
        color: #27ae60; 
        font-weight: bold;
    }
    .error { 
        color: #e74c3c; 
        font-weight: bold;
    }
    .info-box {
        background: #e3f2fd;
        border-left: 4px solid #2196F3;
        padding: 15px;
        margin: 20px 0;
        border-radius: 0 4px 4px 0;
    }
</style>

<div class="info-box">
    <p>This script updates product images in the database to match the new image paths. Please verify the results below.</p>
    <p>If you need to make changes, update the <code>$productImageMap</code> array in this script and run it again.</p>
</div>

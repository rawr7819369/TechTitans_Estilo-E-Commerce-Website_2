<?php
// Database connection
require_once 'includes/db.php';

// Function to get all product files from the directory
function getProductFiles($dir) {
    $files = [];
    $scanned = scandir($dir);
    
    foreach ($scanned as $file) {
        if ($file === '.' || $file === '..') continue;
        
        $filePath = $dir . '/' . $file;
        if (is_dir($filePath)) {
            $files = array_merge($files, getProductFiles($filePath));
        } else {
            $files[] = $filePath;
        }
    }
    
    return $files;
}

// Function to parse filename and extract product info
function parseProductInfo($filename) {
    $baseName = basename($filename);
    $pathParts = explode('_', $baseName);
    
    // Handle filenames with the format: Category_Subcategory_ProductName.extension
    if (count($pathParts) >= 3) {
        $category = $pathParts[0];
        $subcategory = $pathParts[1];
        $productName = implode('_', array_slice($pathParts, 2));
        $productName = pathinfo($productName, PATHINFO_FILENAME); // Remove extension
        
        // Clean up product name (replace underscores with spaces)
        $productName = str_replace('_', ' ', $productName);
        
        return [
            'category' => $category,
            'subcategory' => $subcategory,
            'name' => $productName,
            'image_path' => str_replace('\\', '/', $filename) // Fix path separators for web
        ];
    }
    
    return null;
}

// Main execution
try {
    $productsDir = __DIR__ . '/assets/images/products';
    $imageFiles = getProductFiles($productsDir);
    
    $updates = [];
    $skipped = [];
    
    // Process each image file
    foreach ($imageFiles as $file) {
        $relativePath = str_replace('\\', '/', str_replace(realpath(__DIR__) . '\\', '', $file));
        $relativePath = str_replace('\', '/', $relativePath); // Normalize path separators
        
        $productInfo = parseProductInfo($relativePath);
        
        if ($productInfo) {
            $updates[] = $productInfo;
        } else {
            $skipped[] = $relativePath;
        }
    }
    
    // Update database
    $updated = 0;
    $notFound = [];
    
    foreach ($updates as $update) {
        // Clean up the product name for better matching
        $cleanName = preg_replace('/[^\w\s]/', '', $update['name']);
        $cleanName = preg_replace('/\s+/', ' ', $cleanName);
        $cleanName = trim($cleanName);
        
        // Try to find matching product by name
        $sql = "SELECT id FROM products WHERE name LIKE ? LIMIT 1";
        $product = fetchRow($sql, ["%$clean%"]);
        
        if ($product) {
            // Update the product's image URL
            $updateSql = "UPDATE products SET image_url = ? WHERE id = ?";
            executeQuery($updateSql, [$update['image_path'], $product['id']]);
            $updated++;
        } else {
            $notFound[] = $update['name'];
        }
    }
    
    // Output results
    echo "<h2>Product Image Update Results</h2>";
    echo "<p>Successfully updated: " . $updated . " products</p>";
    
    if (!empty($notFound)) {
        echo "<h3>Products not found in database:</h3>";
        echo "<ul>";
        foreach ($notFound as $name) {
            echo "<li>" . htmlspecialchars($name) . "</li>";
        }
        echo "</ul>";
    }
    
    if (!empty($skipped)) {
        echo "<h3>Skipped files (invalid format):</h3>";
        echo "<ul>";
        foreach ($skipped as $file) {
            echo "<li>" . htmlspecialchars($file) . "</li>";
        }
        echo "</ul>";
    }
    
} catch (Exception $e) {
    echo "<div style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}
?>

<style>
    body { font-family: Arial, sans-serif; line-height: 1.6; margin: 20px; }
    h2 { color: #2c3e50; }
    h3 { color: #34495e; margin-top: 20px; }
    ul { list-style-type: none; padding: 0; }
    li { padding: 5px 0; border-bottom: 1px solid #eee; }
    .success { color: #27ae60; }
    .error { color: #e74c3c; }
</style>

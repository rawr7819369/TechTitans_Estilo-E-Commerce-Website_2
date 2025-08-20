<?php
// Database connection
require_once 'includes/db.php';

try {
    $pdo = getDBConnection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Get all products with their current categories
    $products = $pdo->query("SELECT p.id, p.name, p.image_url, c.name as category_name, c.id as category_id FROM products p LEFT JOIN categories c ON p.category_id = c.id")->fetchAll();
    
    // Map image paths to category IDs
    $categoryMap = [
        "Men's Apparel" => [
            'Tshirt' => 8,  // Tshirt subcategory
            'Bottoms' => 6,
            'Outerwear' => 7,
            'Tops' => 5
        ],
        "Women's Apparel" => [
            'Dresses' => 9,
            'Tops and Blouses' => 10,
            'Accessories' => 4
        ],
        "Kids Apparel" => [
            'Traditional' => 11,
            'Casual' => 12,
            'Accessories' => 4,
            'Tshirt' => 12  // Map kids t-shirts to casual
        ]
    ];
    
    $updated = 0;
    $notUpdated = [];
    
    // Prepare the update statement
    $updateStmt = $pdo->prepare("UPDATE products SET category_id = ? WHERE id = ?");
    
    foreach ($products as $product) {
        $newCategoryId = null;
        $imagePath = $product['image_url'];
        
        // Extract category and subcategory from image path
        if (preg_match('/\/([^\/]+?)_([^\/]+?)_/', $imagePath, $matches)) {
            $mainCategory = $matches[1];
            $subCategory = $matches[2];
            
            if (isset($categoryMap[$mainCategory][$subCategory])) {
                $newCategoryId = $categoryMap[$mainCategory][$subCategory];
            } elseif (isset($categoryMap[$mainCategory])) {
                // If subcategory not found, use the main category's default subcategory
                $newCategoryId = reset($categoryMap[$mainCategory]);
            }
        }
        
        // If we found a new category, update the product
        if ($newCategoryId !== null && $newCategoryId != $product['category_id']) {
            $updateStmt->execute([$newCategoryId, $product['id']]);
            $updated++;
        } else {
            $notUpdated[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'current_category' => $product['category_name'] . ' (ID: ' . $product['category_id'] . ')',
                'image_path' => $imagePath
            ];
        }
    }
    
    // Commit transaction
    $pdo->commit();
    
    // Output results
    echo "<h2>Product Category Update Results</h2>";
    echo "<p>Successfully updated categories for: " . $updated . " products</p>";
    
    if (!empty($notUpdated)) {
        echo "<h3>Products not updated (already in correct category or no match found):</h3>";
        echo "<table border='1' cellpadding='8' cellspacing='0' style='width: 100%; border-collapse: collapse;'>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Current Category</th>
                    <th>Image Path</th>
                </tr>";
        
        foreach ($notUpdated as $product) {
            echo "<tr>
                    <td>" . htmlspecialchars($product['id']) . "</td>
                    <td>" . htmlspecialchars($product['name']) . "</td>
                    <td>" . htmlspecialchars($product['current_category']) . "</td>
                    <td>" . htmlspecialchars($product['image_path']) . "</td>
                  </tr>";
        }
        
        echo "</table>";
    }
    
} catch (Exception $e) {
    // Rollback transaction on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    echo "<div style='color: red;'><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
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
    .success { 
        color: #27ae60; 
        font-weight: bold;
    }
    .error { 
        color: #e74c3c; 
        font-weight: bold;
    }
</style>

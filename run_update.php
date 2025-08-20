<?php
require_once 'includes/db.php';

// Set content type to HTML
header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html>
<head>
    <title>Update Product Prices</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; margin: 20px; }
        .success { color: #28a745; }
        .info { color: #17a2b8; }
        .error { color: #dc3545; }
        .summary { 
            background: #f8f9fa; 
            padding: 15px; 
            border-radius: 5px; 
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <h1>Update Product Prices</h1>
";

try {
    $pdo = getDBConnection();
    if (!$pdo) {
        throw new Exception("Failed to connect to database");
    }

    // Initialize counters
    $newProducts = 0;
    $updatedProducts = 0;
    $pricesAssigned = 0;
    $errors = [];

    // Get all products
    $products = $pdo->query("SELECT id, name, price FROM products")->fetchAll(PDO::FETCH_ASSOC);
    $totalProducts = count($products);

    echo "<p>Found $totalProducts products in the database.</p>";
    echo "<div class='summary'>";

    // Process each product
    foreach ($products as $product) {
        $price = (float)$product['price'];
        $needsUpdate = false;
        $updateType = '';

        // Check if price needs to be updated
        if (empty($price) || $price == 0) {
            $newPrice = rand(200, 2000);
            $updateStmt = $pdo->prepare("UPDATE products SET price = ? WHERE id = ?");
            
            if ($updateStmt->execute([$newPrice, $product['id']])) {
                $pricesAssigned++;
                $updateType = 'assigned price';
                $needsUpdate = true;
            } else {
                $errors[] = "Failed to update price for product ID: " . $product['id'];
            }
        }

        if ($needsUpdate) {
            $updatedProducts++;
            echo "<p class='info'>✅ Updated product #{$product['id']} - {$product['name']}: $updateType to ₱" . number_format($newPrice ?? $price) . "</p>";
        }
    }

    // Get count of new products (for reference)
    $newProducts = $pdo->query("SELECT COUNT(*) FROM products WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)")->fetchColumn();

    // Display summary
    echo "</div>";
    echo "<h2>Update Summary</h2>";
    echo "<ul>";
    echo "<li class='success'>✅ Total products processed: $totalProducts</li>";
    echo "<li class='info'>🔄 Products with prices assigned/updated: $pricesAssigned</li>";
    echo "<li class='info'>🆕 New products (last 24h): $newProducts</li>";
    
    if (!empty($errors)) {
        echo "<li class='error'>❌ Errors occurred: " . count($errors) . "</li>";
        echo "</ul><h3>Errors:</h3><ul>";
        foreach ($errors as $error) {
            echo "<li class='error'>$error</li>";
        }
    }
    
    echo "</ul>";
    echo "<p><a href='customer/products.php'>View Products</a> | <a href='customer/'>Back to Home</a></p>";
    
} catch (Exception $e) {
    echo "<div class='error'><h2>Error:</h2><p>" . htmlspecialchars($e->getMessage()) . "</p>";
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
        echo "<p>Transaction rolled back.</p>";
    }
    echo "</div>";
}

echo "</body></html>";
?>

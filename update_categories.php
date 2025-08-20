<?php
// Database connection
require_once 'includes/db.php';

try {
    $pdo = getDBConnection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Clear existing categories
    $pdo->exec("DELETE FROM categories");
    
    // Insert main categories
    $mainCategories = [
        [1, "Men's Apparel", "Traditional and modern Filipino-inspired clothing for men", "mens-apparel", null],
        [2, "Women's Apparel", "Elegant and stylish Filipino-inspired clothing for women", "womens-apparel", null],
        [3, "Kids Apparel", "Adorable Filipino-inspired clothing for children", "kids-apparel", null],
        [4, "Accessories", "Complementary accessories to complete your Filipino-inspired look", "accessories", null]
    ];
    
    $stmt = $pdo->prepare("INSERT INTO categories (id, name, description, slug, parent_id) VALUES (?, ?, ?, ?, ?)");
    
    foreach ($mainCategories as $category) {
        $stmt->execute($category);
    }
    
    // Insert subcategories
    $subCategories = [
        // Men's Apparel
        [5, "Tops", "Shirts, polos, and other upper body wear for men", "mens-tops", 1],
        [6, "Bottoms", "Pants, shorts, and other lower body wear for men", "mens-bottoms", 1],
        [7, "Outerwear", "Jackets, coats, and other outerwear for men", "mens-outerwear", 1],
        [8, "Tshirt", "Casual t-shirts with Filipino designs", "mens-tshirts", 1],
        
        // Women's Apparel
        [9, "Dresses", "Elegant dresses with Filipino-inspired designs", "womens-dresses", 2],
        [10, "Tops and Blouses", "Beautiful tops and blouses with Filipino accents", "womens-tops", 2],
        
        // Kids Apparel
        [11, "Traditional", "Traditional Filipino clothing for kids", "kids-traditional", 3],
        [12, "Casual", "Casual everyday wear for kids with Filipino designs", "kids-casual", 3],
        
        // Accessories
        [13, "Bags", "Handwoven bags and accessories", "bags", 4],
        [14, "Jewelry", "Handcrafted jewelry with Filipino designs", "jewelry", 4],
        [15, "Hats", "Traditional and modern Filipino headwear", "hats", 4],
        [16, "Shoes", "Comfortable footwear with Filipino designs", "shoes", 4]
    ];
    
    foreach ($subCategories as $subCategory) {
        $stmt->execute($subCategory);
    }
    
    // Commit transaction
    $pdo->commit();
    
    echo "<h2>Categories Updated Successfully</h2>";
    echo "<p>Successfully updated categories and subcategories.</p>";
    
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
        max-width: 800px;
        margin: 0 auto;
    }
    h2 { 
        color: #2c3e50; 
        border-bottom: 2px solid #3498db;
        padding-bottom: 10px;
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

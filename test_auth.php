<?php
/**
 * Authentication System Test
 * 
 * This file tests the authentication system components.
 */

echo "<h1>Estilo Filipino Clothing Authentication System Test</h1>";

// Test 1: Database Connection
echo "<h2>1. Database Connection Test</h2>";
require_once 'includes/db.php';

if (isDBConnected()) {
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
} else {
    echo "<p style='color: red;'>❌ Database connection failed!</p>";
    echo "<p><strong>To fix this:</strong></p>";
    echo "<ol>";
    echo "<li>Start XAMPP Control Panel</li>";
    echo "<li>Start Apache and MySQL services</li>";
    echo "<li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>";
    echo "<li>Create a new database named 'ecommerce_db'</li>";
    echo "<li>Import the 'sql/database.sql' file</li>";
    echo "</ol>";
}

// Test 2: Session Management
echo "<h2>2. Session Management Test</h2>";
require_once 'includes/session.php';

echo "<p>Session status: " . (session_status() === PHP_SESSION_ACTIVE ? "Active" : "Not Active") . "</p>";

// Test 3: CSRF Token Generation
echo "<h2>3. CSRF Token Test</h2>";
$token1 = generateCSRFToken();
$token2 = generateCSRFToken();
echo "<p>Token 1: " . substr($token1, 0, 20) . "...</p>";
echo "<p>Token 2: " . substr($token2, 0, 20) . "...</p>";
echo "<p>Tokens are same: " . ($token1 === $token2 ? "Yes (correct)" : "No (incorrect)") . "</p>";

// Test 4: Input Sanitization
echo "<h2>4. Input Sanitization Test</h2>";
$testInput = "  <script>alert('xss')</script>  ";
$sanitized = sanitizeInput($testInput);
echo "<p>Original: '" . htmlspecialchars($testInput) . "'</p>";
echo "<p>Sanitized: '" . htmlspecialchars($sanitized) . "'</p>";

// Test 5: Email Validation
echo "<h2>5. Email Validation Test</h2>";
$testEmails = ['test@example.com', 'invalid-email', 'admin@estilo.com'];
foreach ($testEmails as $email) {
    $isValid = isValidEmail($email);
    echo "<p>Email: $email - " . ($isValid ? "✅ Valid" : "❌ Invalid") . "</p>";
}

// Test 6: Password Hashing
echo "<h2>6. Password Hashing Test</h2>";
$password = "testpassword123";
$hashed = password_hash($password, PASSWORD_DEFAULT);
$verify = password_verify($password, $hashed);
echo "<p>Password: $password</p>";
echo "<p>Hashed: " . substr($hashed, 0, 30) . "...</p>";
echo "<p>Verification: " . ($verify ? "✅ Success" : "❌ Failed") . "</p>";

echo "<hr>";
echo "<h2>Next Steps:</h2>";
echo "<ol>";
echo "<li>Set up XAMPP and create the database</li>";
echo "<li>Test user registration at: <a href='customer/register.php'>customer/register.php</a></li>";
echo "<li>Test user login at: <a href='customer/login.php'>customer/login.php</a></li>";
echo "<li>Test logout at: <a href='customer/logout.php'>customer/logout.php</a></li>";
echo "</ol>";

echo "<h2>Database Setup Instructions:</h2>";
echo "<ol>";
echo "<li>Start XAMPP Control Panel</li>";
echo "<li>Click 'Start' for Apache and MySQL</li>";
echo "<li>Click 'Admin' next to MySQL (opens phpMyAdmin)</li>";
echo "<li>Click 'New' to create a new database</li>";
echo "<li>Enter 'ecommerce_db' as the database name</li>";
echo "<li>Click 'Create'</li>";
echo "<li>Select the 'ecommerce_db' database</li>";
echo "<li>Click 'Import' tab</li>";
echo "<li>Click 'Choose File' and select 'sql/database.sql'</li>";
echo "<li>Click 'Go' to import the database structure and sample data</li>";
echo "</ol>";
?>

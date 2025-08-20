<?php
$page_title = 'Register';

// Include required files
require_once '../includes/db.php';
require_once '../includes/session.php';

// Handle form submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        // Sanitize and validate input
        $firstName = sanitizeInput($_POST['firstName'] ?? '');
        $lastName = sanitizeInput($_POST['lastName'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirmPassword'] ?? '';
        $address = sanitizeInput($_POST['address'] ?? '');
        $city = sanitizeInput($_POST['city'] ?? '');
        $state = sanitizeInput($_POST['state'] ?? '');
        $zipCode = sanitizeInput($_POST['zipCode'] ?? '');
        $terms = isset($_POST['terms']);
        
        // Validation
        if (empty($firstName)) $errors[] = 'First name is required.';
        if (empty($lastName)) $errors[] = 'Last name is required.';
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!isValidEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }
        if (!$terms) {
            $errors[] = 'You must agree to the Terms of Service.';
        }
        
        // Check if email already exists
        if (empty($errors)) {
            $existingUser = fetchRow("SELECT id FROM users WHERE email = ?", [$email]);
            if ($existingUser) {
                $errors[] = 'An account with this email already exists.';
            }
        }
        
        // If no errors, create user
        if (empty($errors)) {
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            // Prepare full name
            $fullName = trim($firstName . ' ' . $lastName);
            
            // Insert user into database
            $sql = "INSERT INTO users (name, email, phone, password, address, city, state, zip_code, role, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'customer', NOW())";
            
            $result = executeQuery($sql, [
                $fullName, $email, $phone, $hashedPassword, 
                $address, $city, $state, $zipCode
            ]);
            
            if ($result) {
                $success = true;
                // Redirect to login page after successful registration
                header('Location: login.php?registered=success');
                exit();
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

include '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card">
            <div class="card-header text-center">
                <h4 class="mb-0"><i class="fas fa-user-plus"></i> Create Account</h4>
            </div>
            <div class="card-body">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="registerForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="firstName" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="firstName" name="firstName" 
                                   value="<?php echo htmlspecialchars($_POST['firstName'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="lastName" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="lastName" name="lastName" 
                                   value="<?php echo htmlspecialchars($_POST['lastName'] ?? ''); ?>" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address *</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                        <div class="form-text">We'll never share your email with anyone else.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password *</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="form-text">Password must be at least 8 characters long.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirmPassword" class="form-label">Confirm Password *</label>
                        <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" 
                                   value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="state" class="form-label">State</label>
                            <select class="form-select" id="state" name="state">
                                <option value="">Select State</option>
                                <option value="AL" <?php echo ($_POST['state'] ?? '') === 'AL' ? 'selected' : ''; ?>>Alabama</option>
                                <option value="AK" <?php echo ($_POST['state'] ?? '') === 'AK' ? 'selected' : ''; ?>>Alaska</option>
                                <option value="AZ" <?php echo ($_POST['state'] ?? '') === 'AZ' ? 'selected' : ''; ?>>Arizona</option>
                                <option value="AR" <?php echo ($_POST['state'] ?? '') === 'AR' ? 'selected' : ''; ?>>Arkansas</option>
                                <option value="CA" <?php echo ($_POST['state'] ?? '') === 'CA' ? 'selected' : ''; ?>>California</option>
                                <option value="CO" <?php echo ($_POST['state'] ?? '') === 'CO' ? 'selected' : ''; ?>>Colorado</option>
                                <option value="CT" <?php echo ($_POST['state'] ?? '') === 'CT' ? 'selected' : ''; ?>>Connecticut</option>
                                <option value="DE" <?php echo ($_POST['state'] ?? '') === 'DE' ? 'selected' : ''; ?>>Delaware</option>
                                <option value="FL" <?php echo ($_POST['state'] ?? '') === 'FL' ? 'selected' : ''; ?>>Florida</option>
                                <option value="GA" <?php echo ($_POST['state'] ?? '') === 'GA' ? 'selected' : ''; ?>>Georgia</option>
                                <option value="HI" <?php echo ($_POST['state'] ?? '') === 'HI' ? 'selected' : ''; ?>>Hawaii</option>
                                <option value="ID" <?php echo ($_POST['state'] ?? '') === 'ID' ? 'selected' : ''; ?>>Idaho</option>
                                <option value="IL" <?php echo ($_POST['state'] ?? '') === 'IL' ? 'selected' : ''; ?>>Illinois</option>
                                <option value="IN" <?php echo ($_POST['state'] ?? '') === 'IN' ? 'selected' : ''; ?>>Indiana</option>
                                <option value="IA" <?php echo ($_POST['state'] ?? '') === 'IA' ? 'selected' : ''; ?>>Iowa</option>
                                <option value="KS" <?php echo ($_POST['state'] ?? '') === 'KS' ? 'selected' : ''; ?>>Kansas</option>
                                <option value="KY" <?php echo ($_POST['state'] ?? '') === 'KY' ? 'selected' : ''; ?>>Kentucky</option>
                                <option value="LA" <?php echo ($_POST['state'] ?? '') === 'LA' ? 'selected' : ''; ?>>Louisiana</option>
                                <option value="ME" <?php echo ($_POST['state'] ?? '') === 'ME' ? 'selected' : ''; ?>>Maine</option>
                                <option value="MD" <?php echo ($_POST['state'] ?? '') === 'MD' ? 'selected' : ''; ?>>Maryland</option>
                                <option value="MA" <?php echo ($_POST['state'] ?? '') === 'MA' ? 'selected' : ''; ?>>Massachusetts</option>
                                <option value="MI" <?php echo ($_POST['state'] ?? '') === 'MI' ? 'selected' : ''; ?>>Michigan</option>
                                <option value="MN" <?php echo ($_POST['state'] ?? '') === 'MN' ? 'selected' : ''; ?>>Minnesota</option>
                                <option value="MS" <?php echo ($_POST['state'] ?? '') === 'MS' ? 'selected' : ''; ?>>Mississippi</option>
                                <option value="MO" <?php echo ($_POST['state'] ?? '') === 'MO' ? 'selected' : ''; ?>>Missouri</option>
                                <option value="MT" <?php echo ($_POST['state'] ?? '') === 'MT' ? 'selected' : ''; ?>>Montana</option>
                                <option value="NE" <?php echo ($_POST['state'] ?? '') === 'NE' ? 'selected' : ''; ?>>Nebraska</option>
                                <option value="NV" <?php echo ($_POST['state'] ?? '') === 'NV' ? 'selected' : ''; ?>>Nevada</option>
                                <option value="NH" <?php echo ($_POST['state'] ?? '') === 'NH' ? 'selected' : ''; ?>>New Hampshire</option>
                                <option value="NJ" <?php echo ($_POST['state'] ?? '') === 'NJ' ? 'selected' : ''; ?>>New Jersey</option>
                                <option value="NM" <?php echo ($_POST['state'] ?? '') === 'NM' ? 'selected' : ''; ?>>New Mexico</option>
                                <option value="NY" <?php echo ($_POST['state'] ?? '') === 'NY' ? 'selected' : ''; ?>>New York</option>
                                <option value="NC" <?php echo ($_POST['state'] ?? '') === 'NC' ? 'selected' : ''; ?>>North Carolina</option>
                                <option value="ND" <?php echo ($_POST['state'] ?? '') === 'ND' ? 'selected' : ''; ?>>North Dakota</option>
                                <option value="OH" <?php echo ($_POST['state'] ?? '') === 'OH' ? 'selected' : ''; ?>>Ohio</option>
                                <option value="OK" <?php echo ($_POST['state'] ?? '') === 'OK' ? 'selected' : ''; ?>>Oklahoma</option>
                                <option value="OR" <?php echo ($_POST['state'] ?? '') === 'OR' ? 'selected' : ''; ?>>Oregon</option>
                                <option value="PA" <?php echo ($_POST['state'] ?? '') === 'PA' ? 'selected' : ''; ?>>Pennsylvania</option>
                                <option value="RI" <?php echo ($_POST['state'] ?? '') === 'RI' ? 'selected' : ''; ?>>Rhode Island</option>
                                <option value="SC" <?php echo ($_POST['state'] ?? '') === 'SC' ? 'selected' : ''; ?>>South Carolina</option>
                                <option value="SD" <?php echo ($_POST['state'] ?? '') === 'SD' ? 'selected' : ''; ?>>South Dakota</option>
                                <option value="TN" <?php echo ($_POST['state'] ?? '') === 'TN' ? 'selected' : ''; ?>>Tennessee</option>
                                <option value="TX" <?php echo ($_POST['state'] ?? '') === 'TX' ? 'selected' : ''; ?>>Texas</option>
                                <option value="UT" <?php echo ($_POST['state'] ?? '') === 'UT' ? 'selected' : ''; ?>>Utah</option>
                                <option value="VT" <?php echo ($_POST['state'] ?? '') === 'VT' ? 'selected' : ''; ?>>Vermont</option>
                                <option value="VA" <?php echo ($_POST['state'] ?? '') === 'VA' ? 'selected' : ''; ?>>Virginia</option>
                                <option value="WA" <?php echo ($_POST['state'] ?? '') === 'WA' ? 'selected' : ''; ?>>Washington</option>
                                <option value="WV" <?php echo ($_POST['state'] ?? '') === 'WV' ? 'selected' : ''; ?>>West Virginia</option>
                                <option value="WI" <?php echo ($_POST['state'] ?? '') === 'WI' ? 'selected' : ''; ?>>Wisconsin</option>
                                <option value="WY" <?php echo ($_POST['state'] ?? '') === 'WY' ? 'selected' : ''; ?>>Wyoming</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="zipCode" class="form-label">ZIP Code</label>
                            <input type="text" class="form-control" id="zipCode" name="zipCode" 
                                   value="<?php echo htmlspecialchars($_POST['zipCode'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="terms" name="terms" required>
                        <label class="form-check-label" for="terms">
                            I agree to the <a href="#" target="_blank">Terms of Service</a> and <a href="#" target="_blank">Privacy Policy</a> *
                        </label>
                    </div>
                    
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="newsletter" name="newsletter">
                        <label class="form-check-label" for="newsletter">
                            Subscribe to our newsletter for updates and special offers
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mb-3">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </form>
                
                <hr>
                
                <div class="text-center">
                    <p class="mb-2">Already have an account?</p>
                    <a href="login.php" class="btn btn-outline-primary">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('registerForm');
    
    // Real-time password validation
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirmPassword');
    
    function validatePasswords() {
        if (password.value && confirmPassword.value) {
            if (password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
            } else {
                confirmPassword.setCustomValidity('');
            }
        }
    }
    
    password.addEventListener('input', validatePasswords);
    confirmPassword.addEventListener('input', validatePasswords);
});
</script>

<?php include '../includes/footer.php'; ?>

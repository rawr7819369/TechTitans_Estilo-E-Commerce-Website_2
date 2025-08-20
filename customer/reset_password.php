<?php
$page_title = 'Reset Password - Estilo Filipino Clothing';
include '../includes/header.php';
include '../includes/db.php';

$message = '';
$message_type = '';
$token_valid = false;
$user_id = null;

// Get token from URL
$token = $_GET['token'] ?? '';

if (empty($token)) {
    header('Location: forgot_password.php');
    exit;
}

// Validate token
try {
    $token_sql = "SELECT pr.user_id, pr.expires_at, u.email 
                   FROM password_resets pr 
                   JOIN users u ON pr.user_id = u.id 
                   WHERE pr.token = ? AND pr.used = 0";
    $token_data = fetchRow($token_sql, [$token]);
    
    if ($token_data) {
        // Check if token is expired
        if (strtotime($token_data['expires_at']) > time()) {
            $token_valid = true;
            $user_id = $token_data['user_id'];
        } else {
            $message = 'This password reset link has expired. Please request a new one.';
            $message_type = 'danger';
        }
    } else {
        $message = 'Invalid or expired password reset link. Please request a new one.';
        $message_type = 'danger';
    }
} catch (Exception $e) {
    $message = 'An error occurred. Please try again later.';
    $message_type = 'danger';
    error_log("Token validation error: " . $e->getMessage());
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valid) {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors = [];
    
    // Validate password
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter, one uppercase letter, and one number.';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }
    
    if (empty($errors)) {
        try {
            // Hash new password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Update user password
            $update_sql = "UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            executeQuery($update_sql, [$hashed_password, $user_id]);
            
            // Mark token as used
            $mark_used_sql = "UPDATE password_resets SET used = 1, used_at = CURRENT_TIMESTAMP WHERE token = ?";
            executeQuery($mark_used_sql, [$token]);
            
            // Clear session
            unset($_SESSION['reset_token']);
            unset($_SESSION['reset_email']);
            
            $message = 'Your password has been successfully reset! You can now login with your new password.';
            $message_type = 'success';
            $token_valid = false; // Hide the form
            
        } catch (Exception $e) {
            $message = 'An error occurred while resetting your password. Please try again.';
            $message_type = 'danger';
            error_log("Password reset error: " . $e->getMessage());
        }
    } else {
        $message = implode(' ', $errors);
        $message_type = 'danger';
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg border-0">
                <div class="card-header text-center bg-success text-white">
                    <h4 class="mb-0">
                        <span class="brand-icon">🇵🇭</span>
                        <i class="fas fa-key"></i> Reset Password
                    </h4>
                </div>
                <div class="card-body p-4">
                    <?php if (!empty($message)): ?>
                        <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                            <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                            <?php echo htmlspecialchars($message); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($token_valid): ?>
                        <p class="text-muted mb-4">
                            Enter your new password below. Make sure it's strong and secure.
                        </p>
                        
                        <form method="POST" id="resetPasswordForm">
                            <div class="mb-3">
                                <label for="password" class="form-label">New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Enter new password" required minlength="8">
                                    <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                                <div class="form-text">
                                    <small>Password must be at least 8 characters with uppercase, lowercase, and number.</small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                                           placeholder="Confirm new password" required minlength="8">
                                </div>
                            </div>
                            
                            <!-- Password Strength Indicator -->
                            <div class="mb-3">
                                <label class="form-label">Password Strength</label>
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar" id="passwordStrength" role="progressbar" style="width: 0%"></div>
                                </div>
                                <small class="text-muted" id="strengthText">Enter a password to see strength</small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-save"></i> Reset Password
                                </button>
                            </div>
                        </form>
                        
                    <?php elseif ($message_type === 'success'): ?>
                        <div class="text-center">
                            <div class="mb-3">
                                <i class="fas fa-check-circle text-success" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="text-success">Password Reset Successful!</h5>
                            <p class="text-muted">You can now login with your new password.</p>
                            <a href="login.php" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt"></i> Go to Login
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center">
                            <div class="mb-3">
                                <i class="fas fa-exclamation-triangle text-warning" style="font-size: 3rem;"></i>
                            </div>
                            <h5 class="text-warning">Invalid Reset Link</h5>
                            <p class="text-muted">The password reset link is invalid or has expired.</p>
                            <a href="forgot_password.php" class="btn btn-primary">
                                <i class="fas fa-redo"></i> Request New Reset Link
                            </a>
                        </div>
                    <?php endif; ?>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <a href="login.php" class="btn btn-link">
                            <i class="fas fa-arrow-left"></i> Back to Login
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Security Information -->
            <div class="card mt-3 border-0 bg-light">
                <div class="card-body">
                    <h6 class="text-success">
                        <i class="fas fa-shield-alt"></i> Password Requirements
                    </h6>
                    <ul class="list-unstyled mb-0 small">
                        <li><i class="fas fa-check text-success"></i> Minimum 8 characters</li>
                        <li><i class="fas fa-check text-success"></i> At least one uppercase letter</li>
                        <li><i class="fas fa-check text-success"></i> At least one lowercase letter</li>
                        <li><i class="fas fa-check text-success"></i> At least one number</li>
                        <li><i class="fas fa-check text-success"></i> Secure bcrypt hashing</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card {
    border-radius: var(--border-radius-lg);
}

.card-header {
    border-radius: var(--border-radius-lg) var(--border-radius-lg) 0 0 !important;
}

.brand-icon {
    font-size: 1.2em;
    margin-right: 0.5rem;
}

.form-control:focus {
    border-color: var(--secondary-blue);
    box-shadow: 0 0 0 0.2rem rgba(51, 161, 224, 0.25);
}

.btn-success {
    background: linear-gradient(135deg, #28a745, #20c997);
    border: none;
    transition: all 0.3s ease;
}

.btn-success:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.input-group-text {
    background: var(--light-gray);
    border-color: #dee2e6;
}

.progress {
    border-radius: 10px;
    background-color: #e9ecef;
}

.progress-bar {
    transition: width 0.3s ease;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('resetPasswordForm');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const togglePasswordBtn = document.getElementById('togglePassword');
    const passwordStrength = document.getElementById('passwordStrength');
    const strengthText = document.getElementById('strengthText');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (password.length < 8) {
                e.preventDefault();
                passwordInput.classList.add('is-invalid');
                alert('Password must be at least 8 characters long.');
                return;
            }
            
            if (password !== confirmPassword) {
                e.preventDefault();
                confirmPasswordInput.classList.add('is-invalid');
                alert('Passwords do not match.');
                return;
            }
            
            // Check password strength
            const strength = checkPasswordStrength(password);
            if (strength < 2) {
                e.preventDefault();
                alert('Please choose a stronger password.');
                return;
            }
        });
    }
    
    // Toggle password visibility
    if (togglePasswordBtn) {
        togglePasswordBtn.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.querySelector('i').classList.toggle('fa-eye');
            this.querySelector('i').classList.toggle('fa-eye-slash');
        });
    }
    
    // Password strength checker
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const strength = checkPasswordStrength(this.value);
            updatePasswordStrength(strength);
        });
    }
    
    function checkPasswordStrength(password) {
        let score = 0;
        
        if (password.length >= 8) score++;
        if (/[a-z]/.test(password)) score++;
        if (/[A-Z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[^A-Za-z0-9]/.test(password)) score++;
        
        return score;
    }
    
    function updatePasswordStrength(strength) {
        const colors = ['#dc3545', '#ffc107', '#17a2b8', '#28a745', '#20c997'];
        const texts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
        
        const percentage = (strength / 5) * 100;
        passwordStrength.style.width = percentage + '%';
        passwordStrength.style.backgroundColor = colors[strength - 1] || '#e9ecef';
        strengthText.textContent = texts[strength - 1] || 'Enter a password';
        strengthText.className = 'text-muted';
        
        if (strength >= 4) {
            strengthText.className = 'text-success';
        } else if (strength >= 3) {
            strengthText.className = 'text-info';
        } else if (strength >= 2) {
            strengthText.className = 'text-warning';
        } else {
            strengthText.className = 'text-danger';
        }
    }
    
    // Real-time validation
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', function() {
            if (this.value !== passwordInput.value) {
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>

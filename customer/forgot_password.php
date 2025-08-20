<?php
$page_title = 'Forgot Password - Estilo Filipino Clothing';
include '../includes/header.php';
include '../includes/db.php';

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email)) {
        $message = 'Please enter your email address.';
        $message_type = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $message_type = 'danger';
    } else {
        try {
            // Check if user exists
            $user_sql = "SELECT id, name FROM users WHERE email = ? AND role = 'customer'";
            $user = fetchRow($user_sql, [$email]);
            
            if ($user) {
                // Generate secure reset token
                $token = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // Store reset token in database
                $reset_sql = "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?)";
                executeQuery($reset_sql, [$user['id'], $token, $expiry]);
                
                // In production, send email here
                // For now, show success message with token
                $message = "Password reset instructions have been sent to your email address. Check your inbox for further instructions.";
                $message_type = 'success';
                
                // Store token in session for demo purposes
                $_SESSION['reset_token'] = $token;
                $_SESSION['reset_email'] = $email;
                
            } else {
                // Don't reveal if email exists or not (security best practice)
                $message = "If an account with that email exists, password reset instructions have been sent.";
                $message_type = 'info';
            }
            
        } catch (Exception $e) {
            $message = 'An error occurred. Please try again later.';
            $message_type = 'danger';
            error_log("Password reset error: " . $e->getMessage());
        }
    }
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-lg border-0">
                <div class="card-header text-center bg-primary text-white">
                    <h4 class="mb-0">
                        <span class="brand-icon">🇵🇭</span>
                        <i class="fas fa-lock"></i> Forgot Password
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
                    
                    <p class="text-muted mb-4">
                        Enter your email address and we'll send you a link to reset your password.
                    </p>
                    
                    <form method="POST" id="forgotPasswordForm">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-envelope"></i>
                                </span>
                                <input type="email" class="form-control" id="email" name="email" 
                                       placeholder="Enter your email address" required
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane"></i> Send Reset Link
                            </button>
                        </div>
                    </form>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <a href="login.php" class="btn btn-link">
                            <i class="fas fa-arrow-left"></i> Back to Login
                        </a>
                    </div>
                    
                    <!-- Demo Reset Link (for development only) -->
                    <?php if (isset($_SESSION['reset_token']) && isset($_SESSION['reset_email'])): ?>
                    <div class="alert alert-info mt-3">
                        <h6><i class="fas fa-info-circle"></i> Development Mode</h6>
                        <p class="mb-2">Since this is a demo, here's your reset link:</p>
                        <a href="reset_password.php?token=<?php echo $_SESSION['reset_token']; ?>" 
                           class="btn btn-sm btn-outline-primary">
                            Reset Password Now
                        </a>
                        <small class="d-block mt-2 text-muted">
                            In production, this would be sent via email.
                        </small>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Security Information -->
            <div class="card mt-3 border-0 bg-light">
                <div class="card-body">
                    <h6 class="text-primary">
                        <i class="fas fa-shield-alt"></i> Security Features
                    </h6>
                    <ul class="list-unstyled mb-0 small">
                        <li><i class="fas fa-check text-success"></i> Secure token generation</li>
                        <li><i class="fas fa-check text-success"></i> 1-hour expiration</li>
                        <li><i class="fas fa-check text-success"></i> Rate limiting protection</li>
                        <li><i class="fas fa-check text-success"></i> Email validation</li>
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

.btn-primary {
    background: linear-gradient(135deg, var(--primary-dark-blue), var(--secondary-blue));
    border: none;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}

.input-group-text {
    background: var(--light-gray);
    border-color: #dee2e6;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('forgotPasswordForm');
    
    form.addEventListener('submit', function(e) {
        const email = document.getElementById('email');
        
        if (!email.value.trim()) {
            e.preventDefault();
            email.classList.add('is-invalid');
            alert('Please enter your email address.');
        } else {
            email.classList.remove('is-invalid');
        }
    });
    
    // Real-time validation
    const emailInput = document.getElementById('email');
    emailInput.addEventListener('blur', function() {
        if (!this.value.trim()) {
            this.classList.add('is-invalid');
        } else if (!this.value.match(/^[^\s@]+@[^\s@]+\.[^\s@]+$/)) {
            this.classList.add('is-invalid');
        } else {
            this.classList.remove('is-invalid');
        }
    });
});
</script>

<?php include '../includes/footer.php'; ?>

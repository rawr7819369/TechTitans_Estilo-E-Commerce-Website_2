<?php
$page_title = 'Contact Us';
include '../includes/header.php';
include '../includes/db.php';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error_message = 'Invalid request. Please try again.';
    } else {
        // Sanitize input
        $name = sanitizeInput($_POST['name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $subject = sanitizeInput($_POST['subject'] ?? '');
        $message = sanitizeInput($_POST['message'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        
        // Validation
        $errors = [];
        
        if (empty($name)) {
            $errors[] = 'Name is required.';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!isValidEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if (empty($subject)) {
            $errors[] = 'Subject is required.';
        }
        
        if (empty($message)) {
            $errors[] = 'Message is required.';
        }
        
        if (empty($errors)) {
            try {
                // Insert into database
                $sql = "INSERT INTO contact_messages (name, email, phone, subject, message, ip_address, user_agent) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = getDBConnection()->prepare($sql);
                $stmt->execute([
                    $name, 
                    $email, 
                    $phone, 
                    $subject, 
                    $message,
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    $_SERVER['HTTP_USER_AGENT'] ?? ''
                ]);
                
                // Send email notification to admin
                $admin_email = 'admin@estilo.com'; // Change this to actual admin email
                $email_subject = "New Contact Form Submission: $subject";
                $email_body = "
                    New contact form submission received:
                    
                    Name: $name
                    Email: $email
                    Phone: $phone
                    Subject: $subject
                    Message: $message
                    
                    Submitted on: " . date('Y-m-d H:i:s') . "
                    IP Address: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "
                ";
                
                $headers = "From: $email\r\n";
                $headers .= "Reply-To: $email\r\n";
                $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
                
                // Send email (commented out for development - uncomment for production)
                // mail($admin_email, $email_subject, $email_body, $headers);
                
                $success_message = 'Thank you for your message! We will get back to you within 24 hours.';
                
                // Clear form data
                $_POST = [];
                
            } catch (Exception $e) {
                $error_message = 'An error occurred while sending your message. Please try again later.';
            }
        } else {
            $error_message = implode('<br>', $errors);
        }
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="text-center mb-5">
                <h1 class="display-4 mb-3">
                    <i class="fas fa-envelope text-primary"></i> Contact Us
                </h1>
                <p class="lead text-muted">
                    Have questions about our Filipino clothing collection? We'd love to hear from you!
                </p>
            </div>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- Contact Information -->
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="fas fa-map-marker-alt fa-2x text-primary"></i>
                            </div>
                            <h5>Visit Our Store</h5>
                            <p class="text-muted mb-0">
                                123 Estilo Street<br>
                                Makati City, Metro Manila<br>
                                Philippines 1200
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="fas fa-phone fa-2x text-primary"></i>
                            </div>
                            <h5>Call Us</h5>
                            <p class="text-muted mb-0">
                                +63 2 8123 4567<br>
                                +63 917 123 4567<br>
                                Mon-Fri: 9AM-6PM
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i class="fas fa-envelope fa-2x text-primary"></i>
                            </div>
                            <h5>Email Us</h5>
                            <p class="text-muted mb-0">
                                info@estilo.com<br>
                                support@estilo.com<br>
                                We reply within 24 hours
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Contact Form -->
            <div class="card border-0 shadow">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-paper-plane"></i> Send us a Message
                    </h4>
                </div>
                <div class="card-body p-4">
                    <form method="POST" id="contactForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                       placeholder="+63 917 123 4567">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="subject" class="form-label">Subject *</label>
                                <select class="form-select" id="subject" name="subject" required>
                                    <option value="">Select a subject</option>
                                    <option value="General Inquiry" <?php echo ($_POST['subject'] ?? '') === 'General Inquiry' ? 'selected' : ''; ?>>General Inquiry</option>
                                    <option value="Product Information" <?php echo ($_POST['subject'] ?? '') === 'Product Information' ? 'selected' : ''; ?>>Product Information</option>
                                    <option value="Order Status" <?php echo ($_POST['subject'] ?? '') === 'Order Status' ? 'selected' : ''; ?>>Order Status</option>
                                    <option value="Returns & Exchanges" <?php echo ($_POST['subject'] ?? '') === 'Returns & Exchanges' ? 'selected' : ''; ?>>Returns & Exchanges</option>
                                    <option value="Size & Fit Questions" <?php echo ($_POST['subject'] ?? '') === 'Size & Fit Questions' ? 'selected' : ''; ?>>Size & Fit Questions</option>
                                    <option value="Feedback" <?php echo ($_POST['subject'] ?? '') === 'Feedback' ? 'selected' : ''; ?>>Feedback</option>
                                    <option value="Other" <?php echo ($_POST['subject'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message *</label>
                            <textarea class="form-control" id="message" name="message" rows="6" 
                                      placeholder="Tell us how we can help you..." required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane"></i> Send Message
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Live Chat Placeholder -->
            <div class="card border-0 shadow mt-4">
                <div class="card-body text-center p-4">
                    <div class="mb-3">
                        <i class="fas fa-comments fa-3x text-primary"></i>
                    </div>
                    <h4>Need Immediate Help?</h4>
                    <p class="text-muted mb-3">
                        Our customer support team is available to help you with any questions about our Filipino clothing collection.
                    </p>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <div class="d-grid">
                                <button class="btn btn-outline-primary" onclick="startLiveChat()">
                                    <i class="fas fa-comments"></i> Start Live Chat
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <div class="d-grid">
                                <a href="https://wa.me/639171234567" class="btn btn-success" target="_blank">
                                    <i class="fab fa-whatsapp"></i> WhatsApp Support
                                </a>
                            </div>
                        </div>
                    </div>
                    <small class="text-muted">
                        Live chat available Mon-Fri 9AM-6PM Philippine Time
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function startLiveChat() {
    // Placeholder for future live chat integration
    alert('Live chat feature coming soon! For now, please use our contact form or WhatsApp support.');
}

// Form validation
document.getElementById('contactForm').addEventListener('submit', function(e) {
    const name = document.getElementById('name').value.trim();
    const email = document.getElementById('email').value.trim();
    const subject = document.getElementById('subject').value;
    const message = document.getElementById('message').value.trim();
    
    if (!name || !email || !subject || !message) {
        e.preventDefault();
        alert('Please fill in all required fields.');
        return false;
    }
    
    // Basic email validation
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        e.preventDefault();
        alert('Please enter a valid email address.');
        return false;
    }
});
</script>

<style>
.card {
    transition: transform 0.2s, box-shadow 0.2s;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.1) !important;
}

.form-control:focus, .form-select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
}

.btn-primary {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    border: none;
    transition: all 0.3s ease;
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(13, 110, 253, 0.4);
}
</style>

<?php include '../includes/footer.php'; ?>

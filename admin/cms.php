<?php
$page_title = 'Content Management System';
include '../includes/session.php';
include '../includes/db.php';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../customer/login.php');
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'save_page':
            handleSavePage();
            break;
        case 'save_promotion':
            handleSavePromotion();
            break;
        case 'delete_promotion':
            handleDeletePromotion();
            break;
    }
}

function handleSavePage() {
    global $pdo;
    
    $page_type = $_POST['page_type'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $meta_description = trim($_POST['meta_description'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    if (empty($page_type) || empty($title) || empty($content)) {
        $_SESSION['error'] = 'Please fill in all required fields.';
        header('Location: cms.php');
        exit;
    }
    
    try {
        // Check if page exists
        $existing = fetchRow("SELECT id FROM cms_pages WHERE page_type = ?", [$page_type]);
        
        if ($existing) {
            // Update existing page
            $sql = "UPDATE cms_pages SET title = ?, content = ?, meta_description = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE page_type = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $content, $meta_description, $is_active, $page_type]);
            $_SESSION['success'] = 'Page updated successfully.';
        } else {
            // Insert new page
            $sql = "INSERT INTO cms_pages (page_type, title, content, meta_description, is_active) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$page_type, $title, $content, $meta_description, $is_active]);
            $_SESSION['success'] = 'Page created successfully.';
        }
        
        header('Location: cms.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = 'Database error: ' . $e->getMessage();
        header('Location: cms.php');
        exit;
    }
}

function handleSavePromotion() {
    global $pdo;
    
    $promotion_id = (int)($_POST['promotion_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $image_url = '';
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $position = (int)($_POST['position'] ?? 1);
    
    if (empty($title) || empty($description)) {
        $_SESSION['error'] = 'Please fill in all required fields.';
        header('Location: cms.php');
        exit;
    }
    
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../assets/images/promotions/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $filename = 'promo_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image_url = 'assets/images/promotions/' . $filename;
            }
        }
    }
    
    try {
        if ($promotion_id > 0) {
            // Update existing promotion
            $sql = "UPDATE promotions SET title = ?, description = ?, start_date = ?, end_date = ?, is_active = ?, position = ?, updated_at = CURRENT_TIMESTAMP";
            $params = [$title, $description, $start_date, $end_date, $is_active, $position];
            
            if ($image_url) {
                $sql .= ", image_url = ?";
                $params[] = $image_url;
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $promotion_id;
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $_SESSION['success'] = 'Promotion updated successfully.';
        } else {
            // Insert new promotion
            $sql = "INSERT INTO promotions (title, description, image_url, start_date, end_date, is_active, position) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $description, $image_url, $start_date, $end_date, $is_active, $position]);
            $_SESSION['success'] = 'Promotion created successfully.';
        }
        
        header('Location: cms.php');
        exit;
    } catch (Exception $e) {
        $_SESSION['error'] = 'Database error: ' . $e->getMessage();
        header('Location: cms.php');
        exit;
    }
}

function handleDeletePromotion() {
    global $pdo;
    
    $promotion_id = (int)($_POST['promotion_id'] ?? 0);
    
    if ($promotion_id > 0) {
        try {
            $sql = "DELETE FROM promotions WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$promotion_id]);
            $_SESSION['success'] = 'Promotion deleted successfully.';
        } catch (Exception $e) {
            $_SESSION['error'] = 'Database error: ' . $e->getMessage();
        }
    }
    
    header('Location: cms.php');
    exit;
}

// Get existing pages
$pages = fetchAll("SELECT * FROM cms_pages ORDER BY page_type");
$pages_by_type = [];
foreach ($pages as $page) {
    $pages_by_type[$page['page_type']] = $page;
}

// Get promotions
$promotions = fetchAll("SELECT * FROM promotions ORDER BY position, created_at DESC");

// Get featured products for selection
$featured_products = fetchAll("SELECT id, name, image_url FROM products WHERE is_active = 1 ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Estilo Admin</title>
    
    <!-- CSS Files -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/responsive.css">
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Summernote CSS -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Admin Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block admin-sidebar sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <i class="fas fa-user-shield fa-2x text-light mb-2"></i>
                        <h5 class="text-light">Admin Panel</h5>
                    </div>
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="products.php">
                                <i class="fas fa-box"></i> Products
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <i class="fas fa-shopping-cart"></i> Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="users.php">
                                <i class="fas fa-users"></i> Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="categories.php">
                                <i class="fas fa-tags"></i> Categories
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="cms.php">
                                <i class="fas fa-edit"></i> CMS
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="analytics.php">
                                <i class="fas fa-chart-bar"></i> Analytics
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="settings.php">
                                <i class="fas fa-cog"></i> Settings
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="../customer/index.php">
                                <i class="fas fa-external-link-alt"></i> View Site
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="logout()">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 admin-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Content Management System</h1>
                </div>

                <!-- Flash Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <!-- CMS Tabs -->
                <ul class="nav nav-tabs" id="cmsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="pages-tab" data-bs-toggle="tab" data-bs-target="#pages" type="button" role="tab">
                            <i class="fas fa-file-alt"></i> Static Pages
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="promotions-tab" data-bs-toggle="tab" data-bs-target="#promotions" type="button" role="tab">
                            <i class="fas fa-bullhorn"></i> Promotions & Banners
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="featured-tab" data-bs-toggle="tab" data-bs-target="#featured" type="button" role="tab">
                            <i class="fas fa-star"></i> Featured Products
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="cmsTabsContent">
                    <!-- Static Pages Tab -->
                    <div class="tab-pane fade show active" id="pages" role="tabpanel">
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Manage Static Pages</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <!-- About Us -->
                                            <div class="col-md-6 mb-4">
                                                <div class="card h-100">
                                                    <div class="card-header">
                                                        <h6 class="mb-0">
                                                            <i class="fas fa-info-circle"></i> About Us
                                                        </h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <form method="POST">
                                                            <input type="hidden" name="action" value="save_page">
                                                            <input type="hidden" name="page_type" value="about">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Page Title</label>
                                                                <input type="text" class="form-control" name="title" 
                                                                       value="<?php echo htmlspecialchars($pages_by_type['about']['title'] ?? 'About Estilo'); ?>" required>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Meta Description</label>
                                                                <input type="text" class="form-control" name="meta_description" 
                                                                       value="<?php echo htmlspecialchars($pages_by_type['about']['meta_description'] ?? ''); ?>">
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Content</label>
                                                                <textarea class="form-control summernote" name="content" rows="8" required><?php echo htmlspecialchars($pages_by_type['about']['content'] ?? ''); ?></textarea>
                                                            </div>
                                                            
                                                            <div class="form-check mb-3">
                                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" 
                                                                       <?php echo ($pages_by_type['about']['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                                                <label class="form-check-label">Active</label>
                                                            </div>
                                                            
                                                            <button type="submit" class="btn btn-primary">
                                                                <i class="fas fa-save"></i> Save About Us
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Contact -->
                                            <div class="col-md-6 mb-4">
                                                <div class="card h-100">
                                                    <div class="card-header">
                                                        <h6 class="mb-0">
                                                            <i class="fas fa-envelope"></i> Contact Information
                                                        </h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <form method="POST">
                                                            <input type="hidden" name="action" value="save_page">
                                                            <input type="hidden" name="page_type" value="contact">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Page Title</label>
                                                                <input type="text" class="form-control" name="title" 
                                                                       value="<?php echo htmlspecialchars($pages_by_type['contact']['title'] ?? 'Contact Us'); ?>" required>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Meta Description</label>
                                                                <input type="text" class="form-control" name="meta_description" 
                                                                       value="<?php echo htmlspecialchars($pages_by_type['contact']['meta_description'] ?? ''); ?>">
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Content</label>
                                                                <textarea class="form-control summernote" name="content" rows="8" required><?php echo htmlspecialchars($pages_by_type['contact']['content'] ?? ''); ?></textarea>
                                                            </div>
                                                            
                                                            <div class="form-check mb-3">
                                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" 
                                                                       <?php echo ($pages_by_type['contact']['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                                                <label class="form-check-label">Active</label>
                                                            </div>
                                                            
                                                            <button type="submit" class="btn btn-primary">
                                                                <i class="fas fa-save"></i> Save Contact
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- FAQs -->
                                            <div class="col-md-6 mb-4">
                                                <div class="card h-100">
                                                    <div class="card-header">
                                                        <h6 class="mb-0">
                                                            <i class="fas fa-question-circle"></i> Frequently Asked Questions
                                                        </h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <form method="POST">
                                                            <input type="hidden" name="action" value="save_page">
                                                            <input type="hidden" name="page_type" value="faqs">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Page Title</label>
                                                                <input type="text" class="form-control" name="title" 
                                                                       value="<?php echo htmlspecialchars($pages_by_type['faqs']['title'] ?? 'Frequently Asked Questions'); ?>" required>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Meta Description</label>
                                                                <input type="text" class="form-control" name="meta_description" 
                                                                       value="<?php echo htmlspecialchars($pages_by_type['faqs']['meta_description'] ?? ''); ?>">
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Content</label>
                                                                <textarea class="form-control summernote" name="content" rows="8" required><?php echo htmlspecialchars($pages_by_type['faqs']['content'] ?? ''); ?></textarea>
                                                            </div>
                                                            
                                                            <div class="form-check mb-3">
                                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" 
                                                                       <?php echo ($pages_by_type['faqs']['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                                                <label class="form-check-label">Active</label>
                                                            </div>
                                                            
                                                            <button type="submit" class="btn btn-primary">
                                                                <i class="fas fa-save"></i> Save FAQs
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Privacy Policy -->
                                            <div class="col-md-6 mb-4">
                                                <div class="card h-100">
                                                    <div class="card-header">
                                                        <h6 class="mb-0">
                                                            <i class="fas fa-shield-alt"></i> Privacy Policy
                                                        </h6>
                                                    </div>
                                                    <div class="card-body">
                                                        <form method="POST">
                                                            <input type="hidden" name="action" value="save_page">
                                                            <input type="hidden" name="page_type" value="privacy">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Page Title</label>
                                                                <input type="text" class="form-control" name="title" 
                                                                       value="<?php echo htmlspecialchars($pages_by_type['privacy']['title'] ?? 'Privacy Policy'); ?>" required>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Meta Description</label>
                                                                <input type="text" class="form-control" name="meta_description" 
                                                                       value="<?php echo htmlspecialchars($pages_by_type['privacy']['meta_description'] ?? ''); ?>">
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Content</label>
                                                                <textarea class="form-control summernote" name="content" rows="8" required><?php echo htmlspecialchars($pages_by_type['privacy']['content'] ?? ''); ?></textarea>
                                                            </div>
                                                            
                                                            <div class="form-check mb-3">
                                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" 
                                                                       <?php echo ($pages_by_type['privacy']['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                                                <label class="form-check-label">Active</label>
                                                            </div>
                                                            
                                                            <button type="submit" class="btn btn-primary">
                                                                <i class="fas fa-save"></i> Save Privacy Policy
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Promotions Tab -->
                    <div class="tab-pane fade" id="promotions" role="tabpanel">
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <h5 class="mb-0">Manage Promotions & Banners</h5>
                                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPromotionModal">
                                            <i class="fas fa-plus"></i> Add Promotion
                                        </button>
                                    </div>
                                    <div class="card-body">
                                        <?php if (empty($promotions)): ?>
                                            <div class="text-center py-4">
                                                <i class="fas fa-bullhorn fa-3x text-muted mb-3"></i>
                                                <h5>No promotions yet</h5>
                                                <p class="text-muted">Create your first promotion to display on the homepage.</p>
                                            </div>
                                        <?php else: ?>
                                            <div class="table-responsive">
                                                <table class="table table-striped">
                                                    <thead>
                                                        <tr>
                                                            <th>Image</th>
                                                            <th>Title</th>
                                                            <th>Description</th>
                                                            <th>Duration</th>
                                                            <th>Status</th>
                                                            <th>Position</th>
                                                            <th>Actions</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($promotions as $promo): ?>
                                                            <tr>
                                                                <td>
                                                                    <?php if ($promo['image_url']): ?>
                                                                        <img src="../<?php echo htmlspecialchars($promo['image_url']); ?>" 
                                                                             alt="<?php echo htmlspecialchars($promo['title']); ?>" 
                                                                             style="width: 60px; height: 40px; object-fit: cover;">
                                                                    <?php else: ?>
                                                                        <div class="bg-light text-center" style="width: 60px; height: 40px; line-height: 40px;">
                                                                            <i class="fas fa-image text-muted"></i>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td><?php echo htmlspecialchars($promo['title']); ?></td>
                                                                <td><?php echo htmlspecialchars(substr($promo['description'], 0, 50)) . '...'; ?></td>
                                                                <td>
                                                                    <?php if ($promo['start_date'] && $promo['end_date']): ?>
                                                                        <?php echo date('M j', strtotime($promo['start_date'])); ?> - 
                                                                        <?php echo date('M j, Y', strtotime($promo['end_date'])); ?>
                                                                    <?php else: ?>
                                                                        <span class="text-muted">No date set</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td>
                                                                    <?php if ($promo['is_active']): ?>
                                                                        <span class="badge bg-success">Active</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-secondary">Inactive</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td><?php echo $promo['position']; ?></td>
                                                                <td>
                                                                    <button class="btn btn-sm btn-outline-primary" onclick="editPromotion(<?php echo htmlspecialchars(json_encode($promo)); ?>)">
                                                                        <i class="fas fa-edit"></i>
                                                                    </button>
                                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this promotion?')">
                                                                        <input type="hidden" name="action" value="delete_promotion">
                                                                        <input type="hidden" name="promotion_id" value="<?php echo $promo['id']; ?>">
                                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                            <i class="fas fa-trash"></i>
                                                                        </button>
                                                                    </form>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Featured Products Tab -->
                    <div class="tab-pane fade" id="featured" role="tabpanel">
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="mb-0">Manage Featured Products</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <h6>Current Featured Products</h6>
                                                <div class="featured-products-list">
                                                    <?php
                                                    $featured = fetchAll("SELECT id, name, image_url FROM products WHERE is_featured = 1 AND is_active = 1 ORDER BY name");
                                                    if (empty($featured)):
                                                    ?>
                                                        <p class="text-muted">No featured products selected.</p>
                                                    <?php else: ?>
                                                        <?php foreach ($featured as $product): ?>
                                                            <div class="d-flex align-items-center mb-2 p-2 border rounded">
                                                <img src="../<?php echo htmlspecialchars($product['image_url'] ?: 'assets/images/products/default.jpg'); ?>" 
                                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                                     style="width: 40px; height: 40px; object-fit: cover;" class="me-3">
                                                <span class="flex-grow-1"><?php echo htmlspecialchars($product['name']); ?></span>
                                                <button class="btn btn-sm btn-outline-danger" onclick="removeFeatured(<?php echo $product['id']; ?>)">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-6">
                                                <h6>Add Featured Product</h6>
                                                <form id="addFeaturedForm">
                                                    <div class="mb-3">
                                                        <label class="form-label">Select Product</label>
                                                        <select class="form-select" id="productSelect">
                                                            <option value="">Choose a product...</option>
                                                            <?php foreach ($featured_products as $product): ?>
                                                                <option value="<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <button type="button" class="btn btn-primary" onclick="addFeatured()">
                                                        <i class="fas fa-plus"></i> Add to Featured
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add/Edit Promotion Modal -->
    <div class="modal fade" id="addPromotionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="promotionModalTitle">Add New Promotion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data" id="promotionForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="save_promotion">
                        <input type="hidden" name="promotion_id" id="promotion_id" value="">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Title *</label>
                                <input type="text" class="form-control" name="title" id="promo_title" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Position</label>
                                <input type="number" class="form-control" name="position" id="promo_position" value="1" min="1">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea class="form-control" name="description" id="promo_description" rows="3" required></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" class="form-control" name="start_date" id="promo_start_date">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">End Date</label>
                                <input type="date" class="form-control" name="end_date" id="promo_end_date">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Banner Image</label>
                            <input type="file" class="form-control" name="image" accept="image/*">
                            <small class="form-text text-muted">Recommended size: 1200x400 pixels</small>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="promo_is_active" checked>
                            <label class="form-check-label">Active</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Promotion</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.js"></script>
    
    <script>
        // Initialize Summernote editor
        $(document).ready(function() {
            $('.summernote').summernote({
                height: 200,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture']],
                    ['view', ['fullscreen', 'codeview', 'help']]
                ]
            });
        });

        // Edit promotion
        function editPromotion(promotion) {
            document.getElementById('promotionModalTitle').textContent = 'Edit Promotion';
            document.getElementById('promotion_id').value = promotion.id;
            document.getElementById('promo_title').value = promotion.title;
            document.getElementById('promo_description').value = promotion.description;
            document.getElementById('promo_position').value = promotion.position;
            document.getElementById('promo_start_date').value = promotion.start_date;
            document.getElementById('promo_end_date').value = promotion.end_date;
            document.getElementById('promo_is_active').checked = promotion.is_active == 1;
            
            new bootstrap.Modal(document.getElementById('addPromotionModal')).show();
        }

        // Add featured product
        function addFeatured() {
            const productId = document.getElementById('productSelect').value;
            if (!productId) {
                alert('Please select a product.');
                return;
            }
            
            fetch('cms_actions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=add_featured&product_id=' + productId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred.');
            });
        }

        // Remove featured product
        function removeFeatured(productId) {
            if (confirm('Remove this product from featured?')) {
                fetch('cms_actions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-urlencoded',
                    },
                    body: 'action=remove_featured&product_id=' + productId
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred.');
                });
            }
        }

        // Reset modal when closed
        document.getElementById('addPromotionModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('promotionModalTitle').textContent = 'Add New Promotion';
            document.getElementById('promotionForm').reset();
            document.getElementById('promotion_id').value = '';
        });

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../customer/logout.php';
            }
        }
    </script>

    <style>
    .admin-sidebar {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        min-height: 100vh;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    }

    .admin-content {
        background: #f8f9fa;
        min-height: 100vh;
    }

    .nav-tabs .nav-link {
        color: var(--primary);
        border: none;
        border-bottom: 2px solid transparent;
    }

    .nav-tabs .nav-link.active {
        color: var(--primary);
        border-bottom-color: var(--primary);
        background: none;
    }

    .summernote {
        border: 1px solid #dee2e6;
    }

    .featured-products-list {
        max-height: 400px;
        overflow-y: auto;
    }
    </style>
</body>
</html>

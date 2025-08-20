<?php
$page_title = 'Users Management';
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
                            <a class="nav-link active" href="users.php">
                                <i class="fas fa-users"></i> Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="categories.php">
                                <i class="fas fa-tags"></i> Categories
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-chart-bar"></i> Reports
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
                    <h1 class="h2">Users Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary" onclick="openAddUserModal()">
                            <i class="fas fa-user-plus"></i> Add New User
                        </button>
                    </div>
                </div>

                <!-- Filters and Search -->
                <div class="row mb-3">
                    <div class="col-md-2">
                        <select class="form-select" id="roleFilter">
                            <option value="">All Roles</option>
                            <option value="customer">Customer</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" id="statusFilter">
                            <option value="">All Status</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <input type="text" class="form-control" id="searchUsers" placeholder="Search users...">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-secondary w-100" onclick="applyFilters()">
                            <i class="fas fa-search"></i> Filter
                        </button>
                    </div>
                </div>

                <!-- Users Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-sm">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersTableBody">
                            <!-- Users will be loaded by JavaScript -->
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <!-- Add/Edit User Modal -->
    <div class="modal fade" id="userModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="userModalTitle">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="userForm">
                        <input type="hidden" id="userId" name="userId">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="userName" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="userName" name="userName" required>
                                </div>
                                <div class="mb-3">
                                    <label for="userEmail" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="userEmail" name="userEmail" required>
                                </div>
                                <div class="mb-3">
                                    <label for="userPhone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="userPhone" name="userPhone">
                                </div>
                                <div class="mb-3">
                                    <label for="userRole" class="form-label">Role *</label>
                                    <select class="form-select" id="userRole" name="userRole" required>
                                        <option value="">Select Role</option>
                                        <option value="customer">Customer</option>
                                        <option value="admin">Admin</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="userPassword" class="form-label">Password *</label>
                                    <input type="password" class="form-control" id="userPassword" name="userPassword" required>
                                </div>
                                <div class="mb-3">
                                    <label for="userStatus" class="form-label">Status</label>
                                    <select class="form-select" id="userStatus" name="userStatus">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="userAddress" class="form-label">Address</label>
                                    <textarea class="form-control" id="userAddress" name="userAddress" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="saveUser()">Save User</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirm Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete this user? This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" onclick="confirmDelete()">Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Files -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Sample users data (will be replaced with database data in backend phase)
    let users = [
        {
            id: 1,
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+1 (555) 123-4567',
            role: 'customer',
            status: 'active',
            address: '123 Main St, Anytown, CA 12345',
            joinedDate: '2024-01-01'
        },
        {
            id: 2,
            name: 'Jane Smith',
            email: 'jane@example.com',
            phone: '+1 (555) 987-6543',
            role: 'customer',
            status: 'active',
            address: '456 Oak Ave, Somewhere, NY 67890',
            joinedDate: '2024-01-05'
        },
        {
            id: 3,
            name: 'Admin User',
            email: 'admin@estilo.com',
            phone: '+1 (555) 111-2222',
            role: 'admin',
            status: 'active',
            address: '789 Admin Blvd, Admin City, AC 11111',
            joinedDate: '2023-12-01'
        },
        {
            id: 4,
            name: 'Bob Johnson',
            email: 'bob@example.com',
            phone: '+1 (555) 333-4444',
            role: 'customer',
            status: 'inactive',
            address: '321 Pine Rd, Elsewhere, TX 54321',
            joinedDate: '2024-01-10'
        }
    ];

    let filteredUsers = [...users];
    let currentUserId = null;

    // Check admin authentication
    document.addEventListener('DOMContentLoaded', function() {
        const admin = JSON.parse(localStorage.getItem('admin'));
        if (!admin || admin.role !== 'admin') {
            window.location.href = 'index.php';
            return;
        }
        
        displayUsers();
        setupEventListeners();
    });

    function setupEventListeners() {
        document.getElementById('roleFilter').addEventListener('change', applyFilters);
        document.getElementById('statusFilter').addEventListener('change', applyFilters);
        document.getElementById('searchUsers').addEventListener('input', applyFilters);
    }

    function applyFilters() {
        const roleFilter = document.getElementById('roleFilter').value;
        const statusFilter = document.getElementById('statusFilter').value;
        const searchTerm = document.getElementById('searchUsers').value.toLowerCase();

        filteredUsers = users.filter(user => {
            const roleMatch = !roleFilter || user.role === roleFilter;
            const statusMatch = !statusFilter || user.status === statusFilter;
            const searchMatch = !searchTerm || 
                               user.name.toLowerCase().includes(searchTerm) ||
                               user.email.toLowerCase().includes(searchTerm);

            return roleMatch && statusMatch && searchMatch;
        });

        displayUsers();
    }

    function displayUsers() {
        const tbody = document.getElementById('usersTableBody');
        
        if (filteredUsers.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-4">
                        <i class="fas fa-users fa-2x text-muted mb-2"></i>
                        <p class="text-muted">No users found</p>
                    </td>
                </tr>
            `;
            return;
        }

        let html = '';
        filteredUsers.forEach(user => {
            const roleClass = user.role === 'admin' ? 'bg-danger' : 'bg-primary';
            const statusClass = user.status === 'active' ? 'bg-success' : 'bg-secondary';
            
            html += `
                <tr>
                    <td>${user.id}</td>
                    <td>
                        <strong>${user.name}</strong><br>
                        <small class="text-muted">${user.phone}</small>
                    </td>
                    <td>${user.email}</td>
                    <td>
                        <span class="badge ${roleClass}">${capitalizeFirst(user.role)}</span>
                    </td>
                    <td>
                        <span class="badge ${statusClass}">${capitalizeFirst(user.status)}</span>
                    </td>
                    <td>${formatDate(user.joinedDate)}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary me-1" onclick="editUser(${user.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${user.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
        
        tbody.innerHTML = html;
    }

    function openAddUserModal() {
        currentUserId = null;
        document.getElementById('userModalTitle').textContent = 'Add New User';
        document.getElementById('userForm').reset();
        const modal = new bootstrap.Modal(document.getElementById('userModal'));
        modal.show();
    }

    function editUser(userId) {
        const user = users.find(u => u.id === userId);
        if (!user) return;

        currentUserId = userId;
        document.getElementById('userModalTitle').textContent = 'Edit User';
        
        // Fill form with user data
        document.getElementById('userId').value = user.id;
        document.getElementById('userName').value = user.name;
        document.getElementById('userEmail').value = user.email;
        document.getElementById('userPhone').value = user.phone;
        document.getElementById('userRole').value = user.role;
        document.getElementById('userStatus').value = user.status;
        document.getElementById('userAddress').value = user.address;
        document.getElementById('userPassword').value = ''; // Don't show password

        const modal = new bootstrap.Modal(document.getElementById('userModal'));
        modal.show();
    }

    function saveUser() {
        const form = document.getElementById('userForm');
        const formData = new FormData(form);
        
        const userData = {
            name: formData.get('userName'),
            email: formData.get('userEmail'),
            phone: formData.get('userPhone'),
            role: formData.get('userRole'),
            status: formData.get('userStatus'),
            address: formData.get('userAddress')
        };

        if (currentUserId) {
            // Update existing user
            const index = users.findIndex(u => u.id === currentUserId);
            if (index !== -1) {
                users[index] = { ...users[index], ...userData };
                showNotification('User updated successfully!', 'success');
            }
        } else {
            // Add new user
            const newUser = {
                id: Math.max(...users.map(u => u.id)) + 1,
                ...userData,
                joinedDate: new Date().toISOString().split('T')[0]
            };
            users.push(newUser);
            showNotification('User added successfully!', 'success');
        }

        // Close modal and refresh display
        const modal = bootstrap.Modal.getInstance(document.getElementById('userModal'));
        modal.hide();
        
        filteredUsers = [...users];
        displayUsers();
    }

    function deleteUser(userId) {
        currentUserId = userId;
        const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
        modal.show();
    }

    function confirmDelete() {
        if (currentUserId) {
            users = users.filter(u => u.id !== currentUserId);
            filteredUsers = [...users];
            displayUsers();
            showNotification('User deleted successfully!', 'success');
        }
        
        const modal = bootstrap.Modal.getInstance(document.getElementById('deleteModal'));
        modal.hide();
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    function capitalizeFirst(str) {
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    function showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        notification.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        // Add to page
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }

    function logout() {
        localStorage.removeItem('admin');
        window.location.href = 'index.php';
    }
    </script>
</body>
</html>

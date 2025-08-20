<?php
$page_title = 'Orders Management';

// Check if user is logged in and is admin
session_start();
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../customer/login.php');
    exit;
}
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
                            <a class="nav-link active" href="orders.php">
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
                            <a class="nav-link" href="cms.php">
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
                    <h1 class="h2">Orders Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-download"></i> Export
                        </button>
                        <button type="button" class="btn btn-outline-secondary">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>

                <!-- Filters and Search -->
                <div class="row mb-3">
                    <div class="col-md-2">
                        <select class="form-select" id="statusFilter">
                            <option value="">All Status</option>
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="shipped">Shipped</option>
                            <option value="delivered">Delivered</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" id="paymentFilter">
                            <option value="">All Payment Methods</option>
                            <option value="cod">Cash on Delivery (COD)</option>
                            <option value="gcash">GCash</option>
                            <option value="maya">Maya</option>
                            <option value="paypal">PayPal</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <input type="date" class="form-control" id="dateFilter" placeholder="Filter by date">
                    </div>
                    <div class="col-md-3">
                        <input type="text" class="form-control" id="searchOrders" placeholder="Search orders, customers...">
                    </div>
                    <div class="col-md-1">
                        <button class="btn btn-outline-secondary w-100" onclick="loadOrders()">
                            <i class="fas fa-search"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-outline-primary w-100" onclick="loadOrderStatistics()">
                            <i class="fas fa-sync"></i> Refresh
                        </button>
                    </div>
                </div>

                <!-- Orders Statistics -->
                <div class="row mb-4" id="orderStatistics">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0" id="totalOrders">0</h4>
                                        <small>Total Orders</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-shopping-cart fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0" id="pendingOrders">0</h4>
                                        <small>Pending</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-clock fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0" id="recentOrders">0</h4>
                                        <small>Recent (7 days)</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-calendar fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4 class="mb-0" id="totalRevenue">$0.00</h4>
                                        <small>Total Revenue</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-dollar-sign fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Orders List</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Status</th>
                                        <th>Total</th>
                                        <th>Payment</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="ordersTableBody">
                                    <!-- Orders will be loaded here -->
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="d-flex justify-content-between align-items-center p-3 border-top">
                            <div>
                                <span id="paginationInfo">Showing 0 of 0 orders</span>
                            </div>
                            <nav>
                                <ul class="pagination mb-0" id="pagination">
                                    <!-- Pagination will be generated here -->
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Order Detail Modal -->
    <div class="modal fade" id="orderDetailModal" tabindex="-1" aria-labelledby="orderDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderDetailModalLabel">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="orderDetailContent">
                    <!-- Order details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="printOrder()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        let currentPage = 1;
        let currentFilters = {
            status: '',
            payment_method: '',
            date: '',
            search: ''
        };

        // Load orders on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadOrders();
            loadOrderStatistics();
        });

        function loadOrders(page = 1) {
            currentPage = page;
            
            const formData = new FormData();
            formData.append('action', 'get_orders');
            formData.append('page', page);
            formData.append('limit', 10);
            
            if (currentFilters.status) formData.append('status', currentFilters.status);
            if (currentFilters.payment_method) formData.append('payment_method', currentFilters.payment_method);
            if (currentFilters.date) formData.append('date', currentFilters.date);
            if (currentFilters.search) formData.append('search', currentFilters.search);

            fetch('../includes/admin_order_actions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayOrders(data.orders);
                    displayPagination(data.pagination);
                } else {
                    console.error('Error loading orders:', data.message);
                    showAlert('Error loading orders: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('Error loading orders', 'danger');
            });
        }

        function loadOrderStatistics() {
            const formData = new FormData();
            formData.append('action', 'get_order_statistics');

            fetch('../includes/admin_order_actions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayOrderStatistics(data.statistics);
                } else {
                    console.error('Error loading statistics:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }

        function displayOrders(orders) {
            const tbody = document.getElementById('ordersTableBody');
            tbody.innerHTML = '';

            if (orders.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">No orders found</td></tr>';
                return;
            }

            orders.forEach(order => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td><strong>${order.order_number}</strong></td>
                    <td>
                        <div>${order.customer_name}</div>
                        <small class="text-muted">${order.customer_email}</small>
                    </td>
                    <td><span class="badge bg-${getStatusColor(order.status)}">${order.status}</span></td>
                    <td><strong>₱${parseFloat(order.total_amount).toFixed(2)}</strong></td>
                    <td>
                        <div class="payment-method">
                            <span class="badge bg-${getPaymentMethodColor(order.payment_method)}">${getPaymentMethodDisplay(order.payment_method)}</span>
                        </div>
                        <small class="text-muted">${order.payment_status}</small>
                    </td>
                    <td>${order.created_at}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" onclick="viewOrderDetails(${order.id})">
                            <i class="fas fa-eye"></i> View
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        function displayOrderStatistics(stats) {
            document.getElementById('totalOrders').textContent = stats.total_orders;
            document.getElementById('pendingOrders').textContent = stats.status_breakdown.pending || 0;
            document.getElementById('recentOrders').textContent = stats.recent_orders;
            document.getElementById('totalRevenue').textContent = '$' + stats.total_revenue.toFixed(2);
        }

        function displayPagination(pagination) {
            const paginationElement = document.getElementById('pagination');
            const infoElement = document.getElementById('paginationInfo');
            
            infoElement.textContent = `Showing ${((pagination.current_page - 1) * pagination.limit) + 1} to ${Math.min(pagination.current_page * pagination.limit, pagination.total_orders)} of ${pagination.total_orders} orders`;
            
            paginationElement.innerHTML = '';
            
            // Previous button
            const prevLi = document.createElement('li');
            prevLi.className = `page-item ${pagination.current_page === 1 ? 'disabled' : ''}`;
            prevLi.innerHTML = `<a class="page-link" href="#" onclick="loadOrders(${pagination.current_page - 1})">Previous</a>`;
            paginationElement.appendChild(prevLi);
            
            // Page numbers
            for (let i = 1; i <= pagination.total_pages; i++) {
                const li = document.createElement('li');
                li.className = `page-item ${i === pagination.current_page ? 'active' : ''}`;
                li.innerHTML = `<a class="page-link" href="#" onclick="loadOrders(${i})">${i}</a>`;
                paginationElement.appendChild(li);
            }
            
            // Next button
            const nextLi = document.createElement('li');
            nextLi.className = `page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}`;
            nextLi.innerHTML = `<a class="page-link" href="#" onclick="loadOrders(${pagination.current_page + 1})">Next</a>`;
            paginationElement.appendChild(nextLi);
        }

        function viewOrderDetails(orderId) {
            const formData = new FormData();
            formData.append('action', 'get_order_details');
            formData.append('order_id', orderId);

            fetch('../includes/admin_order_actions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayOrderDetails(data.order);
                    const modal = new bootstrap.Modal(document.getElementById('orderDetailModal'));
                    modal.show();
                } else {
                    showAlert('Error loading order details: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('Error loading order details', 'danger');
            });
        }

        function displayOrderDetails(order) {
            const content = document.getElementById('orderDetailContent');
            
            content.innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <h6>Order Information</h6>
                        <table class="table table-sm">
                            <tr><td><strong>Order Number:</strong></td><td>${order.order_number}</td></tr>
                            <tr><td><strong>Status:</strong></td><td>
                                <select class="form-select form-select-sm" id="orderStatus" onchange="updateOrderStatus(${order.id}, this.value)">
                                    <option value="pending" ${order.status === 'pending' ? 'selected' : ''}>Pending</option>
                                    <option value="processing" ${order.status === 'processing' ? 'selected' : ''}>Processing</option>
                                    <option value="shipped" ${order.status === 'shipped' ? 'selected' : ''}>Shipped</option>
                                    <option value="delivered" ${order.status === 'delivered' ? 'selected' : ''}>Delivered</option>
                                    <option value="cancelled" ${order.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                                </select>
                            </td></tr>
                            <tr><td><strong>Created:</strong></td><td>${order.created_at}</td></tr>
                            <tr><td><strong>Updated:</strong></td><td>${order.updated_at}</td></tr>
                            <tr><td><strong>Payment Method:</strong></td><td>${order.payment_method}</td></tr>
                            <tr><td><strong>Payment Status:</strong></td><td><span class="badge bg-${getPaymentStatusColor(order.payment_status)}">${order.payment_status}</span></td></tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6>Customer Information</h6>
                        <table class="table table-sm">
                            <tr><td><strong>Name:</strong></td><td>${order.customer_name}</td></tr>
                            <tr><td><strong>Email:</strong></td><td>${order.customer_email}</td></tr>
                            <tr><td><strong>Phone:</strong></td><td>${order.customer_phone}</td></tr>
                        </table>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-md-6">
                        <h6>Shipping Address</h6>
                        <div class="border p-2 bg-light">${order.shipping_address}</div>
                    </div>
                    <div class="col-md-6">
                        <h6>Billing Address</h6>
                        <div class="border p-2 bg-light">${order.billing_address}</div>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-12">
                        <h6>Order Items</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price</th>
                                        <th>Quantity</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${order.items.map(item => `
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <img src="../${item.image_url}" alt="${item.product_name}" style="width: 40px; height: 40px; object-fit: cover;" class="me-2">
                                                    ${item.product_name}
                                                </div>
                                            </td>
                                            <td>$${parseFloat(item.product_price).toFixed(2)}</td>
                                            <td>${item.quantity}</td>
                                            <td>$${parseFloat(item.total_price).toFixed(2)}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-md-6 offset-md-6">
                        <table class="table table-sm">
                            <tr><td><strong>Subtotal:</strong></td><td>$${parseFloat(order.subtotal).toFixed(2)}</td></tr>
                            <tr><td><strong>Tax:</strong></td><td>$${parseFloat(order.tax_amount).toFixed(2)}</td></tr>
                            <tr><td><strong>Shipping:</strong></td><td>$${parseFloat(order.shipping_amount).toFixed(2)}</td></tr>
                            <tr><td><strong>Total:</strong></td><td><strong>$${parseFloat(order.total_amount).toFixed(2)}</strong></td></tr>
                        </table>
                    </div>
                </div>
                
                ${order.notes ? `
                <div class="row mt-3">
                    <div class="col-12">
                        <h6>Notes</h6>
                        <div class="border p-2 bg-light">${order.notes}</div>
                    </div>
                </div>
                ` : ''}
            `;
        }

        function updateOrderStatus(orderId, newStatus) {
            const formData = new FormData();
            formData.append('action', 'update_order_status');
            formData.append('order_id', orderId);
            formData.append('status', newStatus);

            fetch('../includes/admin_order_actions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('Order status updated successfully', 'success');
                    loadOrders(currentPage);
                    loadOrderStatistics();
                } else {
                    showAlert('Error updating order status: ' + data.message, 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('Error updating order status', 'danger');
            });
        }

        function getStatusColor(status) {
            const colors = {
                'pending': 'warning',
                'processing': 'info',
                'shipped': 'primary',
                'delivered': 'success',
                'cancelled': 'danger'
            };
            return colors[status] || 'secondary';
        }

        function getPaymentStatusColor(status) {
            const colors = {
                'pending': 'warning',
                'paid': 'success',
                'failed': 'danger',
                'refunded': 'info'
            };
            return colors[status] || 'secondary';
        }

        function getPaymentMethodColor(method) {
            const colors = {
                'cod': 'warning',
                'gcash': 'success',
                'maya': 'info',
                'paypal': 'primary'
            };
            return colors[method] || 'secondary';
        }

        function getPaymentMethodDisplay(method) {
            const displays = {
                'cod': 'COD',
                'gcash': 'GCash',
                'maya': 'Maya',
                'paypal': 'PayPal'
            };
            return displays[method] || method;
        }

        function showAlert(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
            alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }

        function printOrder() {
            window.print();
        }

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../customer/logout.php';
            }
        }

        // Filter functionality
        document.getElementById('statusFilter').addEventListener('change', function() {
            currentFilters.status = this.value;
        });

        document.getElementById('paymentFilter').addEventListener('change', function() {
            currentFilters.payment_method = this.value;
        });

        document.getElementById('dateFilter').addEventListener('change', function() {
            currentFilters.date = this.value;
        });

        document.getElementById('searchOrders').addEventListener('input', function() {
            currentFilters.search = this.value;
        });
    </script>
</body>
</html>

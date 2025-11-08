<?php
session_start();
require_once 'ketnoi.php';

// Kiểm tra đăng nhập và quyền admin
if (!isset($_SESSION['user_id']) || !isAdmin($conn, $_SESSION['user_id'])) {
    header("Location: dangnhap.php?loi=" . urlencode("Vui lòng đăng nhập để truy cập trang quản trị"));
    exit();
}

// Lấy thông tin người dùng hiện tại - SỬA THEO CSDL MỚI
$user_id = $_SESSION['user_id'];
$user_query = $conn->prepare("SELECT user_id, username, email, first_name, last_name FROM Users WHERE user_id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$current_user = $user_result->fetch_assoc();

if (!$current_user) {
    session_destroy();
    header("Location: dangnhap.php?loi=" . urlencode("Tài khoản không tồn tại"));
    exit();
}

// Lấy thống kê tổng quan - SỬA THEO CSDL MỚI
function getDashboardStats($conn) {
    $stats = [];
    
    // Tổng đơn hàng
    $result = $conn->query("SELECT COUNT(*) as total_orders FROM Orders");
    $stats['total_orders'] = $result->fetch_assoc()['total_orders'];
    
    // Tổng doanh thu (chỉ tính đơn hàng completed)
    $result = $conn->query("SELECT SUM(total_amount) as total_revenue FROM Orders WHERE status = 'completed'");
    $revenue = $result->fetch_assoc()['total_revenue'];
    $stats['total_revenue'] = $revenue ? $revenue : 0;
    
    // Tổng sản phẩm
    $result = $conn->query("SELECT COUNT(*) as total_products FROM Products");
    $stats['total_products'] = $result->fetch_assoc()['total_products'];
    
    // Tổng người dùng
    $result = $conn->query("SELECT COUNT(*) as total_users FROM Users");
    $stats['total_users'] = $result->fetch_assoc()['total_users'];
    
    return $stats;
}

// Lấy đơn hàng gần đây - SỬA THEO CSDL MỚI
function getRecentOrders($conn, $limit = 5) {
    $stmt = $conn->prepare("
        SELECT o.*, u.username 
        FROM Orders o 
        LEFT JOIN Users u ON o.user_id = u.user_id 
        ORDER BY o.created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Lấy người dùng gần đây - SỬA THEO CSDL MỚI
function getRecentUsers($conn, $limit = 4) {
    $stmt = $conn->prepare("
        SELECT user_id, username, email, created_at 
        FROM Users 
        ORDER BY created_at DESC 
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Lấy sản phẩm bán chạy - SỬA THEO CSDL MỚI
function getTopProducts($conn, $limit = 4) {
    $stmt = $conn->prepare("
        SELECT p.product_id, p.name, p.price, p.stock, c.name as category_name,
               COALESCE(SUM(oi.quantity), 0) as total_sold
        FROM Products p
        LEFT JOIN Categories c ON p.category_id = c.category_id
        LEFT JOIN Order_Items oi ON p.product_id = oi.product_id
        GROUP BY p.product_id
        ORDER BY total_sold DESC
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Lấy dữ liệu
$stats = getDashboardStats($conn);
$recent_orders = getRecentOrders($conn);
$recent_users = getRecentUsers($conn);
$top_products = getTopProducts($conn);

// Format số tiền
function formatPrice($price) {
    return number_format($price, 0, ',', '.') . 'đ';
}

// Lấy class cho trạng thái đơn hàng
function getStatusBadge($status) {
    $statusClasses = [
        'pending' => 'bg-warning',
        'processing' => 'bg-info',
        'completed' => 'bg-success',
        'cancelled' => 'bg-danger'
    ];
    return $statusClasses[$status] ?? 'bg-secondary';
}

// Lấy text tiếng Việt cho trạng thái
function getStatusText($status) {
    $statusTexts = [
        'pending' => 'Chờ xử lý',
        'processing' => 'Đang xử lý',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy'
    ];
    return $statusTexts[$status] ?? $status;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản trị ShopOnline</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS giữ nguyên */
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #27ae60;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #34495e;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .sidebar {
            background-color: var(--secondary-color);
            color: white;
            height: 100vh;
            position: fixed;
            transition: all 0.3s;
            box-shadow: 3px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            border-radius: 5px;
            margin-bottom: 5px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: var(--primary-color);
            color: white;
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 250px;
            transition: all 0.3s;
        }
        
        .navbar {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 999;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card .card-body {
            padding: 20px;
        }
        
        .stat-card i {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        
        .bg-primary-light {
            background-color: rgba(52, 152, 219, 0.1);
        }
        
        .bg-success-light {
            background-color: rgba(39, 174, 96, 0.1);
        }
        
        .bg-warning-light {
            background-color: rgba(243, 156, 18, 0.1);
        }
        
        .bg-danger-light {
            background-color: rgba(231, 76, 60, 0.1);
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .badge {
            padding: 6px 10px;
            font-weight: 500;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .action-btn {
            width: 35px;
            height: 35px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            margin: 0 3px;
        }
        
        .sidebar-collapsed {
            width: 70px;
        }
        
        .sidebar-collapsed .nav-link span {
            display: none;
        }
        
        .sidebar-collapsed .nav-link i {
            margin-right: 0;
        }
        
        .sidebar-collapsed .brand-text {
            display: none;
        }
        
        .main-content-expanded {
            margin-left: 70px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar .nav-link span {
                display: none;
            }
            
            .sidebar .nav-link i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .brand-text {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-0" id="sidebar">
                <div class="p-3 text-center border-bottom">
                    <h4 class="mb-0 brand-text">
                     <a href="trang-chu.php"> <i class="fas fa-shopping-bag me-2"></i>ShopOnlin</a> 
                    </h4>
                    <small class="text-muted brand-text">Trang quản trị</small>
                </div>
                
                <div class="p-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="admin.php">
                                <i class="fas fa-tachometer-alt"></i>
                                <span>Tổng quan</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="san-pham.php">
                                <i class="fas fa-shopping-bag"></i>
                                <span>Sản phẩm</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="categories.php">
                                <i class="fas fa-tags"></i>
                                <span>Danh mục</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="donhang.php">
                                <i class="fas fa-file-invoice-dollar"></i>
                                <span>Đơn hàng</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="users.php">
                                <i class="fas fa-users"></i>
                                <span>Người dùng</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="reports.php">
                                <i class="fas fa-chart-bar"></i>
                                <span>Thống kê</span>
                            </a>
                        </li>
                        <li class="nav-item mt-4">
                            <div class="nav-link">
                                <small class="text-muted brand-text">HỆ THỐNG</small>
                            </div>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="permissions.php">
                                <i class="fas fa-user-shield"></i>
                                <span>Phân quyền</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="settings.php">
                                <i class="fas fa-cog"></i>
                                <span>Cài đặt</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 main-content p-0" id="mainContent">
                <!-- Navbar -->
                <nav class="navbar navbar-expand-lg">
                    <div class="container-fluid">
                        <button class="navbar-toggler" type="button" id="sidebarToggle">
                            <i class="fas fa-bars"></i>
                        </button>
                        
                        <div class="d-flex align-items-center">
                            <div class="dropdown me-3">
                                <a href="#" class="dropdown-toggle text-dark text-decoration-none" data-bs-toggle="dropdown">
                                    <i class="fas fa-bell"></i>
                                    <span class="badge bg-danger rounded-pill">3</span>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <h6 class="dropdown-header">Thông báo</h6>
                                    <a class="dropdown-item" href="#">
                                        <i class="fas fa-shopping-cart me-2"></i>Đơn hàng mới #1234
                                    </a>
                                    <a class="dropdown-item" href="#">
                                        <i class="fas fa-box me-2"></i>Sản phẩm sắp hết hàng
                                    </a>
                                    <a class="dropdown-item" href="#">
                                        <i class="fas fa-user me-2"></i>Người dùng mới đăng ký
                                    </a>
                                </div>
                            </div>
                            
                            <div class="dropdown">
                                <a href="#" class="dropdown-toggle text-dark text-decoration-none d-flex align-items-center" data-bs-toggle="dropdown">
                                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($current_user['username']); ?>&background=3498db&color=fff" 
                                         class="user-avatar me-2" 
                                         alt="Avatar">
                                    <span><?php echo htmlspecialchars($current_user['username']); ?></span>
                                </a>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <h6 class="dropdown-header"><?php echo htmlspecialchars($current_user['email']); ?></h6>
                                    <a class="dropdown-item" href="profile.php">
                                        <i class="fas fa-user me-2"></i> Hồ sơ
                                    </a>
                                    <a class="dropdown-item" href="settings.php">
                                        <i class="fas fa-cog me-2"></i> Cài đặt
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <a class="dropdown-item text-danger" href="dang-xuat.php">
                                        <i class="fas fa-sign-out-alt me-2"></i> Đăng xuất
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </nav>
                
                <!-- Page Content -->
                <div class="p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h3 class="mb-0">Tổng quan hệ thống</h3>
                        <div class="btn-group">
                            <button class="btn btn-outline-secondary">
                                <i class="fas fa-calendar me-2"></i> Hôm nay
                            </button>
                            <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="fas fa-filter me-2"></i> Lọc
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="#">7 ngày qua</a>
                                <a class="dropdown-item" href="#">Tháng này</a>
                                <a class="dropdown-item" href="#">Tháng trước</a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-primary-light">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="card-title text-primary">Đơn hàng</h5>
                                            <h2 class="text-primary"><?php echo $stats['total_orders']; ?></h2>
                                            <p class="card-text"><small class="text-success"><i class="fas fa-arrow-up"></i> 12% so với tháng trước</small></p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-shopping-cart text-primary"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-success-light">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="card-title text-success">Doanh thu</h5>
                                            <h2 class="text-success"><?php echo formatPrice($stats['total_revenue']); ?></h2>
                                            <p class="card-text"><small class="text-success"><i class="fas fa-arrow-up"></i> 8% so với tháng trước</small></p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-dollar-sign text-success"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-warning-light">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="card-title text-warning">Sản phẩm</h5>
                                            <h2 class="text-warning"><?php echo $stats['total_products']; ?></h2>
                                            <p class="card-text"><small class="text-danger"><i class="fas fa-arrow-down"></i> 3% so với tháng trước</small></p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-box text-warning"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card bg-danger-light">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="card-title text-danger">Người dùng</h5>
                                            <h2 class="text-danger"><?php echo $stats['total_users']; ?></h2>
                                            <p class="card-text"><small class="text-success"><i class="fas fa-arrow-up"></i> 15% so với tháng trước</small></p>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-users text-danger"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <!-- Recent Orders -->
                        <div class="col-md-8 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Đơn hàng gần đây</h5>
                                    <a href="orders.php" class="btn btn-sm btn-outline-primary">Xem tất cả</a>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Mã đơn</th>
                                                    <th>Khách hàng</th>
                                                    <th>Ngày đặt</th>
                                                    <th>Tổng tiền</th>
                                                    <th>Trạng thái</th>
                                                    <th>Thao tác</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($recent_orders)): ?>
                                                    <?php foreach ($recent_orders as $order): ?>
                                                    <tr>
                                                        <td>#ORD-<?php echo $order['order_id']; ?></td>
                                                        <td><?php echo htmlspecialchars($order['full_name']); ?></td>
                                                        <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                                                        <td><?php echo formatPrice($order['total_amount']); ?></td>
                                                        <td>
                                                            <span class="badge <?php echo getStatusBadge($order['status']); ?>">
                                                                <?php echo getStatusText($order['status']); ?>
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <button class="btn btn-sm btn-outline-primary action-btn">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button class="btn btn-sm btn-outline-warning action-btn">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted py-3">
                                                            <i class="fas fa-inbox fa-2x mb-2"></i>
                                                            <br>Chưa có đơn hàng nào
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- User Management -->
                        <div class="col-md-4 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Người dùng mới</h5>
                                    <a href="users.php" class="btn btn-sm btn-outline-primary">Thêm mới</a>
                                </div>
                                <div class="card-body">
                                    <?php if (!empty($recent_users)): ?>
                                        <?php foreach ($recent_users as $user): ?>
                                        <div class="d-flex align-items-center mb-3">
                                            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($user['username']); ?>&background=3498db&color=fff" 
                                                 class="user-avatar me-3" 
                                                 alt="Avatar">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-0"><?php echo htmlspecialchars($user['username']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                            </div>
                                            <span class="badge bg-success">Active</span>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="text-center text-muted py-3">
                                            <i class="fas fa-users fa-2x mb-2"></i>
                                            <br>Chưa có người dùng nào
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="mt-3 text-center">
                                        <a href="users.php" class="btn btn-sm btn-outline-primary">Quản lý tất cả người dùng</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Products and Permissions -->
                    <div class="row">
                        <!-- Top Products -->
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Sản phẩm bán chạy</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Sản phẩm</th>
                                                    <th>Giá</th>
                                                    <th>Đã bán</th>
                                                    <th>Tồn kho</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (!empty($top_products)): ?>
                                                    <?php foreach ($top_products as $product): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <img src="https://via.placeholder.com/40" class="product-img me-2" alt="Product">
                                                                <div>
                                                                    <h6 class="mb-0"><?php echo htmlspecialchars($product['name']); ?></h6>
                                                                    <small class="text-muted"><?php echo htmlspecialchars($product['category_name']); ?></small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td><?php echo formatPrice($product['price']); ?></td>
                                                        <td><?php echo $product['total_sold']; ?></td>
                                                        <td><?php echo $product['stock']; ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="4" class="text-center text-muted py-3">
                                                            <i class="fas fa-box fa-2x mb-2"></i>
                                                            <br>Chưa có sản phẩm nào
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Permissions -->
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Quản lý phân quyền</h5>
                                    <a href="permissions.php" class="btn btn-sm btn-outline-primary">Cấu hình</a>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <h6>Quản trị viên</h6>
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="badge bg-primary">Quản lý người dùng</span>
                                            <span class="badge bg-primary">Quản lý sản phẩm</span>
                                            <span class="badge bg-primary">Quản lý đơn hàng</span>
                                            <span class="badge bg-primary">Phân quyền</span>
                                            <span class="badge bg-primary">Xem báo cáo</span>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <h6>Nhân viên</h6>
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="badge bg-success">Quản lý sản phẩm</span>
                                            <span class="badge bg-success">Quản lý đơn hàng</span>
                                            <span class="badge bg-success">Xem báo cáo</span>
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <h6>Khách hàng</h6>
                                        <div class="d-flex flex-wrap gap-2">
                                            <span class="badge bg-secondary">Đặt hàng</span>
                                            <span class="badge bg-secondary">Xem sản phẩm</span>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-4">
                                        <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#permissionModal">
                                            <i class="fas fa-user-shield me-2"></i> Quản lý phân quyền
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Permission Modal -->
    <div class="modal fade" id="permissionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Quản lý phân quyền</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Quyền</th>
                                    <th class="text-center">Quản trị viên</th>
                                    <th class="text-center">Nhân viên</th>
                                    <th class="text-center">Khách hàng</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Quản lý người dùng</td>
                                    <td class="text-center"><input type="checkbox" checked></td>
                                    <td class="text-center"><input type="checkbox"></td>
                                    <td class="text-center"><input type="checkbox" disabled></td>
                                </tr>
                                <tr>
                                    <td>Quản lý sản phẩm</td>
                                    <td class="text-center"><input type="checkbox" checked></td>
                                    <td class="text-center"><input type="checkbox" checked></td>
                                    <td class="text-center"><input type="checkbox" disabled></td>
                                </tr>
                                <tr>
                                    <td>Quản lý đơn hàng</td>
                                    <td class="text-center"><input type="checkbox" checked></td>
                                    <td class="text-center"><input type="checkbox" checked></td>
                                    <td class="text-center"><input type="checkbox" disabled></td>
                                </tr>
                                <tr>
                                    <td>Quản lý danh mục</td>
                                    <td class="text-center"><input type="checkbox" checked></td>
                                    <td class="text-center"><input type="checkbox"></td>
                                    <td class="text-center"><input type="checkbox" disabled></td>
                                </tr>
                                <tr>
                                    <td>Xem báo cáo</td>
                                    <td class="text-center"><input type="checkbox" checked></td>
                                    <td class="text-center"><input type="checkbox" checked></td>
                                    <td class="text-center"><input type="checkbox" disabled></td>
                                </tr>
                                <tr>
                                    <td>Phân quyền</td>
                                    <td class="text-center"><input type="checkbox" checked></td>
                                    <td class="text-center"><input type="checkbox"></td>
                                    <td class="text-center"><input type="checkbox" disabled></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-primary">Lưu thay đổi</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            sidebar.classList.toggle('sidebar-collapsed');
            mainContent.classList.toggle('main-content-expanded');
        });

        // Auto update notifications
        function updateNotifications() {
            // Có thể tích hợp AJAX để cập nhật thông báo real-time
            console.log('Updating notifications...');
        }

        // Cập nhật mỗi 30 giây
        setInterval(updateNotifications, 30000);
    </script>
</body>
</html>
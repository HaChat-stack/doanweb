<?php
session_start();
require_once 'ketnoi.php';

// Kiểm tra đăng nhập và quyền admin
if (!isset($_SESSION['user_id']) || !isAdmin($conn, $_SESSION['user_id'])) {
    header("Location: dangnhap.php?loi=" . urlencode("Vui lòng đăng nhập để truy cập trang quản trị"));
    exit();
}

// Lấy thông tin người dùng hiện tại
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

// Xử lý các thao tác CRUD
$message = '';
$message_type = '';

// Trong phần xử lý xóa sản phẩm
if (isset($_GET['xoa'])) {
    $product_id = $_GET['xoa'];
    
    try {
        $conn->begin_transaction();
        
        // 1. Xóa các bản ghi liên quan trong stock_audit trước
        $delete_audit_sql = "DELETE FROM stock_audit WHERE product_id = ?";
        $delete_audit_stmt = $conn->prepare($delete_audit_sql);
        $delete_audit_stmt->bind_param("i", $product_id);
        $delete_audit_stmt->execute();
        $delete_audit_stmt->close();
        
        // 2. Xóa các bản ghi trong order_items
        $delete_order_items_sql = "DELETE FROM order_items WHERE product_id = ?";
        $delete_order_items_stmt = $conn->prepare($delete_order_items_sql);
        $delete_order_items_stmt->bind_param("i", $product_id);
        $delete_order_items_stmt->execute();
        $delete_order_items_stmt->close();
        
        // 3. Xóa các bản ghi trong cart_items
        $delete_cart_sql = "DELETE FROM cart_items WHERE product_id = ?";
        $delete_cart_stmt = $conn->prepare($delete_cart_sql);
        $delete_cart_stmt->bind_param("i", $product_id);
        $delete_cart_stmt->execute();
        $delete_cart_stmt->close();
        
        // 4. Xóa các bản ghi trong reviews
        $delete_reviews_sql = "DELETE FROM reviews WHERE product_id = ?";
        $delete_reviews_stmt = $conn->prepare($delete_reviews_sql);
        $delete_reviews_stmt->bind_param("i", $product_id);
        $delete_reviews_stmt->execute();
        $delete_reviews_stmt->close();
        
        // 5. Cuối cùng mới xóa sản phẩm
        $delete_sql = "DELETE FROM products WHERE product_id = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("i", $product_id);
        
        if ($delete_stmt->execute()) {
            $conn->commit();
            $_SESSION['success'] = "Đã xóa sản phẩm thành công!";
        } else {
            $conn->rollback();
            $_SESSION['error'] = "Lỗi khi xóa sản phẩm!";
        }
        
        $delete_stmt->close();
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Lỗi: " . $e->getMessage();
    }
    
    header("Location: quan-ly-san-pham.php");
    exit();
}

// Toggle trạng thái nổi bật
if (isset($_GET['feature']) && is_numeric($_GET['feature'])) {
    $product_id = $_GET['feature'];
    
    // Lấy trạng thái hiện tại
    $check_stmt = $conn->prepare("SELECT featured FROM Products WHERE product_id = ?");
    $check_stmt->bind_param("i", $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        $product = $check_result->fetch_assoc();
        $new_featured = $product['featured'] ? 0 : 1;
        
        $update_stmt = $conn->prepare("UPDATE Products SET featured = ? WHERE product_id = ?");
        $update_stmt->bind_param("ii", $new_featured, $product_id);
        
        if ($update_stmt->execute()) {
            $message = "Đã cập nhật trạng thái nổi bật!";
            $message_type = "success";
        } else {
            $message = "Lỗi khi cập nhật: " . $conn->error;
            $message_type = "error";
        }
        
        $update_stmt->close();
    }
    
    $check_stmt->close();
}

// Lấy danh sách sản phẩm với phân trang và tìm kiếm
$search = isset($_GET['search']) ? $_GET['search'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Xây dựng câu truy vấn cho COUNT (không có LIMIT)
$count_query = "SELECT COUNT(*) as total 
                FROM Products p 
                LEFT JOIN Categories c ON p.category_id = c.category_id 
                WHERE 1=1";

$count_params = [];
$count_types = "";

// Xây dựng câu truy vấn cho dữ liệu (có LIMIT)
$query = "SELECT p.*, c.name as category_name 
          FROM Products p 
          LEFT JOIN Categories c ON p.category_id = c.category_id 
          WHERE 1=1";

$query_params = [];
$query_types = "";

if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $count_query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $search_term = "%$search%";
    $query_params[] = $search_term;
    $query_params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
    $query_types .= "ss";
    $count_types .= "ss";
}

if (!empty($category_filter) && is_numeric($category_filter)) {
    $query .= " AND p.category_id = ?";
    $count_query .= " AND p.category_id = ?";
    $query_params[] = $category_filter;
    $count_params[] = $category_filter;
    $query_types .= "i";
    $count_types .= "i";
}

$query .= " ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$query_params[] = $limit;
$query_params[] = $offset;
$query_types .= "ii";

// Đếm tổng số sản phẩm (COUNT query - không có LIMIT params)
$count_stmt = $conn->prepare($count_query);
if (!empty($count_params)) {
    $count_stmt->bind_param($count_types, ...$count_params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_products = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_products / $limit);
$count_stmt->close();

// Lấy danh sách sản phẩm (SELECT query - có LIMIT params)
$stmt = $conn->prepare($query);
if (!empty($query_params)) {
    $stmt->bind_param($query_types, ...$query_params);
}
$stmt->execute();
$products_result = $stmt->get_result();
$products = $products_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Lấy danh sách danh mục cho bộ lọc
$categories_result = $conn->query("SELECT category_id, name FROM Categories WHERE parent_id IS NULL ORDER BY name");
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);

// Format số tiền
function formatPrice($price) {
    return number_format($price, 0, ',', '.') . 'đ';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý sản phẩm - ShopOnline</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* CSS từ admin.php giữ nguyên */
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
        
        /* CSS riêng cho trang quản lý sản phẩm */
        .status-badge {
            font-size: 0.75rem;
        }
        
        .featured-badge {
            background-color: var(--warning-color);
        }
        
        .low-stock {
            color: var(--danger-color);
            font-weight: bold;
        }
        
        .search-form {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .pagination .page-link {
            color: var(--primary-color);
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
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
                        <a href="trang-chu.php" style="color: white; text-decoration: none;">
                            <i class="fas fa-shopping-bag me-2"></i>ShopOnline
                        </a>
                    </h4>
                    <small class="text-muted brand-text">Trang quản trị</small>
                </div>
                
                <div class="p-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="admin.php">
                                <i class="fas fa-tachometer-alt"></i>
                                <span>Tổng quan</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="quan-ly-san-pham.php">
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
                        <h3 class="mb-0">Quản lý sản phẩm</h3>
                        <a href="themsanpham.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i> Thêm sản phẩm mới
                        </a>
                    </div>
                    
                    <!-- Thông báo -->
                    <?php if (!empty($message)): ?>
                    <div class="alert alert-<?php echo $message_type == 'success' ? 'success' : 'danger'; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Form tìm kiếm và lọc -->
                    <div class="card search-form">
                        <div class="card-body">
                            <form method="GET" action="">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="search" class="form-label">Tìm kiếm sản phẩm</label>
                                        <input type="text" class="form-control" id="search" name="search" 
                                               value="<?php echo htmlspecialchars($search); ?>" 
                                               placeholder="Nhập tên hoặc mô tả sản phẩm...">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="category" class="form-label">Lọc theo danh mục</label>
                                        <select class="form-select" id="category" name="category">
                                            <option value="">Tất cả danh mục</option>
                                            <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['category_id']; ?>" 
                                                    <?php echo $category_filter == $category['category_id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-search me-2"></i> Tìm kiếm
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Thống kê nhanh -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body py-3">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="card-title">Tổng sản phẩm</h5>
                                            <h3><?php echo $total_products; ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-box fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body py-3">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="card-title">Sản phẩm nổi bật</h5>
                                            <h3>
                                                <?php 
                                                $featured_count = $conn->query("SELECT COUNT(*) as count FROM Products WHERE featured = 1")->fetch_assoc()['count'];
                                                echo $featured_count;
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-star fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body py-3">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="card-title">Sắp hết hàng</h5>
                                            <h3>
                                                <?php 
                                                $low_stock_count = $conn->query("SELECT COUNT(*) as count FROM Products WHERE stock < 10")->fetch_assoc()['count'];
                                                echo $low_stock_count;
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body py-3">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h5 class="card-title">Hết hàng</h5>
                                            <h3>
                                                <?php 
                                                $out_of_stock_count = $conn->query("SELECT COUNT(*) as count FROM Products WHERE stock = 0")->fetch_assoc()['count'];
                                                echo $out_of_stock_count;
                                                ?>
                                            </h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-times-circle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Bảng sản phẩm -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Danh sách sản phẩm</h5>
                            <div>
                                <span class="text-muted">Hiển thị <?php echo count($products); ?> trên tổng <?php echo $total_products; ?> sản phẩm</span>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="60">Hình ảnh</th>
                                            <th>Tên sản phẩm</th>
                                            <th>Danh mục</th>
                                            <th>Giá</th>
                                            <th>Tồn kho</th>
                                            <th>Trạng thái</th>
                                            <th>Ngày tạo</th>
                                            <th width="150">Thao tác</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($products)): ?>
                                            <?php foreach ($products as $product): 
                                                $stock_class = $product['stock'] == 0 ? 'text-danger' : ($product['stock'] < 10 ? 'text-warning' : '');
                                            ?>
                                            <tr>
                                                <td>
                                                    <img src="<?php echo !empty($product['image_url']) ? htmlspecialchars($product['image_url']) : 'https://via.placeholder.com/60'; ?>" 
                                                         class="product-img" 
                                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                         onerror="this.src='https://via.placeholder.com/60'">
                                                </td>
                                                <td>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($product['name']); ?></div>
                                                    <small class="text-muted"><?php echo substr($product['description'], 0, 50) . '...'; ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($product['category_name']); ?></td>
                                                <td class="fw-bold"><?php echo formatPrice($product['price']); ?></td>
                                                <td class="<?php echo $stock_class; ?> fw-bold">
                                                    <?php echo $product['stock']; ?>
                                                </td>
                                                <td>
                                                    <?php if ($product['featured']): ?>
                                                        <span class="badge featured-badge status-badge">Nổi bật</span>
                                                    <?php endif; ?>
                                                    <?php if ($product['stock'] == 0): ?>
                                                        <span class="badge bg-danger status-badge">Hết hàng</span>
                                                    <?php elseif ($product['stock'] < 10): ?>
                                                        <span class="badge bg-warning status-badge">Sắp hết</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success status-badge">Còn hàng</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></td>
                                                <td>
                                                    <div class="d-flex">
                                                        <a href="sua-san-pham.php?id=<?php echo $product['product_id']; ?>" 
                                                           class="btn btn-sm btn-outline-primary action-btn" 
                                                           title="Sửa sản phẩm">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="?feature=<?php echo $product['product_id']; ?>" 
                                                           class="btn btn-sm btn-outline-warning action-btn" 
                                                           title="<?php echo $product['featured'] ? 'Bỏ nổi bật' : 'Đánh dấu nổi bật'; ?>">
                                                            <i class="fas fa-star"></i>
                                                        </a>
                                                        <a href="chi-tiet-san-pham.php?id=<?php echo $product['product_id']; ?>" 
                                                           target="_blank"
                                                           class="btn btn-sm btn-outline-info action-btn" 
                                                           title="Xem chi tiết">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <button type="button" 
                                                                class="btn btn-sm btn-outline-danger action-btn" 
                                                                title="Xóa sản phẩm"
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#deleteModal"
                                                                data-product-id="<?php echo $product['product_id']; ?>"
                                                                data-product-name="<?php echo htmlspecialchars($product['name']); ?>">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted py-4">
                                                    <i class="fas fa-box-open fa-3x mb-3"></i>
                                                    <h5>Không tìm thấy sản phẩm nào</h5>
                                                    <p>Hãy thử thay đổi điều kiện tìm kiếm hoặc <a href="them-san-pham.php">thêm sản phẩm mới</a></p>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Phân trang -->
                        <?php if ($total_pages > 1): ?>
                        <div class="card-footer">
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center mb-0">
                                    <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>">Trước</a>
                                    </li>
                                    <?php endif; ?>
                                    
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_filter; ?>">Sau</a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal xác nhận xóa -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Xác nhận xóa sản phẩm</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Bạn có chắc chắn muốn xóa sản phẩm <strong id="productName"></strong>?</p>
                    <p class="text-danger"><small>Hành động này không thể hoàn tác. Tất cả dữ liệu liên quan đến sản phẩm này sẽ bị xóa.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <a href="#" id="confirmDelete" class="btn btn-danger">Xóa sản phẩm</a>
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

        // Xử lý modal xóa
        const deleteModal = document.getElementById('deleteModal');
        if (deleteModal) {
            deleteModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const productId = button.getAttribute('data-product-id');
                const productName = button.getAttribute('data-product-name');
                
                document.getElementById('productName').textContent = productName;
                document.getElementById('confirmDelete').href = '?xoa=' + productId;
            });
        }

        // Auto refresh notifications
        function updateNotifications() {
            // Có thể tích hợp AJAX để cập nhật thông báo real-time
            console.log('Updating notifications...');
        }

        // Cập nhật mỗi 30 giây
        setInterval(updateNotifications, 30000);
    </script>
</body>
</html>
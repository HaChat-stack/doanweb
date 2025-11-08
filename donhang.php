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

// ==================== CÁC HÀM QUAN TRỌNG ====================

/**
 * Cập nhật trạng thái đơn hàng sử dụng Stored Procedure
 */
function updateOrderStatusWithSP($conn, $order_id, $new_status) {
    try {
        $stmt = $conn->prepare("CALL UpdateOrderStatus(?, ?)");
        $stmt->bind_param("is", $order_id, $new_status);
        $result = $stmt->execute();
        $stmt->close();
        
        return [
            'success' => true, 
            'message' => 'Cập nhật trạng thái đơn hàng #' . $order_id . ' thành công!'
        ];
    } catch (mysqli_sql_exception $e) {
        return [
            'success' => false, 
            'message' => 'Lỗi: ' . $e->getMessage()
        ];
    }
}

/**
 * Hủy đơn hàng sử dụng Stored Procedure
 */

function cancelOrderWithSP($conn, $order_id) {
    try {
        // Kiểm tra đơn hàng có tồn tại không
        $check_sql = "SELECT order_id, status FROM Orders WHERE order_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $order_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $order = $check_result->fetch_assoc();
        $check_stmt->close();
        
        if (!$order) {
            return [
                'success' => false, 
                'message' => "Không tìm thấy đơn hàng #$order_id!"
            ];
        }
        
        // Không cho phép hủy đơn hàng đã hoàn thành
        if ($order['status'] === 'completed') {
            return [
                'success' => false, 
                'message' => "Không thể hủy đơn hàng đã hoàn thành!"
            ];
        }
        
        // Lấy thông tin sản phẩm trước khi hủy để hiển thị
        $items_sql = "SELECT oi.product_id, oi.quantity, p.name 
                      FROM Order_Items oi 
                      JOIN Products p ON oi.product_id = p.product_id 
                      WHERE oi.order_id = ?";
        $items_stmt = $conn->prepare($items_sql);
        $items_stmt->bind_param("i", $order_id);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();
        $order_items = $items_result->fetch_all(MYSQLI_ASSOC);
        $items_stmt->close();
        
        // Gọi stored procedure
        $stmt = $conn->prepare("CALL CancelOrder(?)");
        $stmt->bind_param("i", $order_id);
        $result = $stmt->execute();
        $stmt->close();
        
        $message = 'Đã hủy đơn hàng #' . $order_id . ' thành công!';
        
        // Thêm thông báo về việc khôi phục số lượng nếu đơn hàng đã được xác nhận
        if ($order['status'] === 'confirmed' && !empty($order_items)) {
            $restored_items = [];
            foreach ($order_items as $item) {
                $restored_items[] = $item['name'] . ' (+' . $item['quantity'] . ')';
            }
            $message .= " Đã trả lại số lượng sản phẩm vào kho: " . implode(', ', $restored_items);
        }
        
        return [
            'success' => true, 
            'message' => $message
        ];
        
    } catch (mysqli_sql_exception $e) {
        return [
            'success' => false, 
            'message' => 'Lỗi hệ thống: ' . $e->getMessage()
        ];
    }
}

/**
 * Kiểm tra tồn kho sử dụng Function
 */
function checkStockWithFunction($conn, $product_id, $quantity) {
    $stmt = $conn->prepare("SELECT CheckStockAvailability(?, ?) as available");
    $stmt->bind_param("ii", $product_id, $quantity);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return (bool)$row['available'];
}

/**
 * Lấy chi tiết sản phẩm trong đơn hàng để hiển thị thông tin khôi phục
 */
function getOrderItemsWithProducts($conn, $order_id) {
    $sql = "SELECT oi.*, p.name as product_name, p.stock as current_stock 
            FROM Order_Items oi 
            JOIN Products p ON oi.product_id = p.product_id 
            WHERE oi.order_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $items = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    return $items;
}

// ==================== XỬ LÝ FORM VÀ ACTIONS ====================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $order_id = $_POST['order_id'];
        $new_status = $_POST['new_status'];
        
        // Kiểm tra trước khi hủy
        if ($new_status === 'cancelled') {
            $check_sql = "SELECT status FROM Orders WHERE order_id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $order_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $order = $check_result->fetch_assoc();
            $check_stmt->close();
            
            if ($order['status'] === 'completed') {
                $_SESSION['error'] = "Không thể hủy đơn hàng đã hoàn thành!";
                header("Location: donhang.php");
                exit();
            }
        }
        
        $result = updateOrderStatusWithSP($conn, $order_id, $new_status);
        
        if ($result['success']) {
            $_SESSION['success'] = $result['message'];
            
            // Thêm thông báo chi tiết về việc khôi phục số lượng
            if ($new_status === 'cancelled') {
                $old_status_sql = "SELECT status FROM Orders WHERE order_id = ?";
                $old_stmt = $conn->prepare($old_status_sql);
                $old_stmt->bind_param("i", $order_id);
                $old_stmt->execute();
                $old_result = $old_stmt->get_result();
                $old_order = $old_result->fetch_assoc();
                $old_stmt->close();
                
                if ($old_order['status'] === 'confirmed') {
                    // Lấy chi tiết sản phẩm để hiển thị thông tin
                    $order_items = getOrderItemsWithProducts($conn, $order_id);
                    $product_details = [];
                    foreach ($order_items as $item) {
                        $product_details[] = $item['product_name'] . ' (+' . $item['quantity'] . ')';
                    }
                    
                    $_SESSION['success'] .= " Đã trả lại số lượng sản phẩm vào kho: " . implode(', ', $product_details);
                }
            }
        } else {
            $_SESSION['error'] = $result['message'];
        }
        
        header("Location: donhang.php?status=" . urlencode($_GET['status'] ?? '') . "&search=" . urlencode($_GET['search'] ?? '') . "&page=" . ($_GET['page'] ?? 1));
        exit();
    }
    
    // Xử lý hủy nhiều đơn hàng cùng lúc
    if (isset($_POST['bulk_cancel'])) {
        $order_ids = $_POST['order_ids'] ?? [];
        
        if (empty($order_ids)) {
            $_SESSION['error'] = "Vui lòng chọn ít nhất một đơn hàng để hủy!";
            header("Location: donhang.php");
            exit();
        }
        
        $success_count = 0;
        $error_messages = [];
        
        foreach ($order_ids as $order_id) {
            $result = cancelOrderWithSP($conn, $order_id);
            if ($result['success']) {
                $success_count++;
            } else {
                $error_messages[] = "Đơn hàng #$order_id: " . $result['message'];
            }
        }
        
        if ($success_count > 0) {
            $_SESSION['success'] = "Đã hủy thành công $success_count đơn hàng!";
        }
        
        if (!empty($error_messages)) {
            $_SESSION['error'] = implode('<br>', $error_messages);
        }
        
        header("Location: donhang.php");
        exit();
    }
}

// Xử lý hủy đơn hàng qua GET
if (isset($_GET['huy_don']) && is_numeric($_GET['huy_don'])) {
    $order_id = $_GET['huy_don'];
    
    $result = cancelOrderWithSP($conn, $order_id);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
    } else {
        $_SESSION['error'] = $result['message'];
    }
    
    header("Location: donhang.php");
    exit();
}

// ==================== CÁC HÀM HIỂN THỊ ====================

function getOrders($conn, $filters = []) {
    $sql = "SELECT o.*, u.username, u.email as user_email 
            FROM Orders o 
            LEFT JOIN Users u ON o.user_id = u.user_id 
            WHERE 1=1";
    
    $params = [];
    $types = "";
    
    if (!empty($filters['status'])) {
        $sql .= " AND o.status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    }
    
    if (!empty($filters['search'])) {
        $sql .= " AND (o.full_name LIKE ? OR o.phone LIKE ? OR o.email LIKE ? OR o.order_id = ?)";
        $search_term = "%{$filters['search']}%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $filters['search'];
        $types .= "ssss";
    }
    
    if (!empty($filters['date_from'])) {
        $sql .= " AND DATE(o.created_at) >= ?";
        $params[] = $filters['date_from'];
        $types .= "s";
    }
    
    if (!empty($filters['date_to'])) {
        $sql .= " AND DATE(o.created_at) <= ?";
        $params[] = $filters['date_to'];
        $types .= "s";
    }
    
    $sql .= " ORDER BY o.created_at DESC";
    
    if (!empty($filters['limit'])) {
        $sql .= " LIMIT ? OFFSET ?";
        $params[] = $filters['limit'];
        $params[] = $filters['offset'];
        $types .= "ii";
    }
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function countOrders($conn, $filters = []) {
    $sql = "SELECT COUNT(*) as total FROM Orders o WHERE 1=1";
    
    $params = [];
    $types = "";
    
    if (!empty($filters['status'])) {
        $sql .= " AND o.status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    }
    
    if (!empty($filters['search'])) {
        $sql .= " AND (o.full_name LIKE ? OR o.phone LIKE ? OR o.email LIKE ? OR o.order_id = ?)";
        $search_term = "%{$filters['search']}%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $filters['search'];
        $types .= "ssss";
    }
    
    if (!empty($filters['date_from'])) {
        $sql .= " AND DATE(o.created_at) >= ?";
        $params[] = $filters['date_from'];
        $types .= "s";
    }
    
    if (!empty($filters['date_to'])) {
        $sql .= " AND DATE(o.created_at) <= ?";
        $params[] = $filters['date_to'];
        $types .= "s";
    }
    
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc()['total'];
}

// Lấy thống kê đơn hàng
function getOrderStats($conn) {
    $sql = "SELECT 
                status,
                COUNT(*) as count,
                SUM(total_amount) as total_amount
            FROM Orders 
            GROUP BY status";
    
    $result = $conn->query($sql);
    $stats = [];
    while ($row = $result->fetch_assoc()) {
        $stats[$row['status']] = $row;
    }
    return $stats;
}

// Lấy tham số lọc
$status_filter = $_GET['status'] ?? '';
$search_filter = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$page = $_GET['page'] ?? 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Áp dụng bộ lọc
$filters = [
    'status' => $status_filter,
    'search' => $search_filter,
    'date_from' => $date_from,
    'date_to' => $date_to,
    'limit' => $limit,
    'offset' => $offset
];

// Lấy dữ liệu
$orders = getOrders($conn, $filters);
$total_orders = countOrders($conn, ['status' => $status_filter, 'search' => $search_filter, 'date_from' => $date_from, 'date_to' => $date_to]);
$total_pages = ceil($total_orders / $limit);
$order_stats = getOrderStats($conn);

function formatPrice($price) {
    return number_format($price, 0, ',', '.') . 'đ';
}

function getStatusBadge($status) {
    $statusClasses = [
        'pending' => 'bg-warning',
        'confirmed' => 'bg-info',
        'shipping' => 'bg-primary',
        'completed' => 'bg-success',
        'cancelled' => 'bg-danger'
    ];
    return $statusClasses[$status] ?? 'bg-secondary';
}

function getStatusText($status) {
    $statusTexts = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy'
    ];
    return $statusTexts[$status] ?? $status;
}

function getPaymentMethodText($method) {
    $methodTexts = [
        'cod' => 'Thanh toán khi nhận hàng',
        'banking' => 'Chuyển khoản ngân hàng',
        'momo' => 'Ví MoMo'
    ];
    return $methodTexts[$method] ?? $method;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn hàng - ShopOnline</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar {
            background-color: #2c3e50;
            color: white;
            height: 100vh;
            position: fixed;
        }
        
        .main-content {
            margin-left: 250px;
        }
        
        .stat-card {
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
        }
        
        .badge {
            padding: 6px 10px;
            font-weight: 500;
        }
        
        .status-select {
            min-width: 140px;
        }
        
        .action-buttons {
            white-space: nowrap;
        }
        
        .stock-warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 8px;
            margin-top: 5px;
            font-size: 0.8rem;
        }
        
        .order-info {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .loading-spinner {
            color: white;
            font-size: 2rem;
        }
        
        .auto-refresh-badge {
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .auto-refresh-badge:hover {
            transform: scale(1.1);
        }
        
        .product-restore-info {
            font-size: 0.8rem;
            color: #28a745;
            margin-top: 5px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .status-select {
                min-width: 120px;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin"></i>
            <span class="ms-2">Đang xử lý...</span>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar p-0">
                <div class="p-3 text-center border-bottom">
                    <h4 class="mb-0">
                        <a href="trang-chu.php" class="text-white text-decoration-none">
                            <i class="fas fa-shopping-bag me-2"></i>ShopOnline
                        </a>
                    </h4>
                    <small class="text-muted">Trang quản trị</small>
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
                            <a class="nav-link" href="quan-ly-san-pham.php">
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
                            <a class="nav-link active" href="donhang.php">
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
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 main-content p-0">
                <!-- Navbar -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                    <div class="container-fluid">
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                            <i class="fas fa-bars"></i>
                        </button>
                        
                        <div class="collapse navbar-collapse" id="navbarNav">
                            <div class="d-flex align-items-center ms-auto">
                                <!-- Auto Refresh Toggle -->
                                <div class="me-3">
                                    <span class="badge auto-refresh-badge bg-info" id="autoRefreshToggle" title="Click để bật/tắt tự động làm mới">
                                        <i class="fas fa-sync-alt me-1"></i>
                                        <span id="refreshStatus">Tự động: Tắt</span>
                                    </span>
                                </div>
                                
                                <div class="dropdown me-3">
                                    <a href="#" class="dropdown-toggle text-dark text-decoration-none" data-bs-toggle="dropdown">
                                        <i class="fas fa-bell"></i>
                                        <span class="badge bg-danger rounded-pill" id="notificationCount">0</span>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <h6 class="dropdown-header">Thông báo</h6>
                                        <div id="notificationList">
                                            <a class="dropdown-item" href="#">
                                                <i class="fas fa-shopping-cart me-2"></i>Đang tải thông báo...
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="dropdown">
                                    <a href="#" class="dropdown-toggle text-dark text-decoration-none d-flex align-items-center" data-bs-toggle="dropdown">
                                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($current_user['username']); ?>&background=3498db&color=fff" 
                                             class="rounded-circle me-2" 
                                             width="32" 
                                             height="32"
                                             alt="Avatar">
                                        <span><?php echo htmlspecialchars($current_user['username']); ?></span>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <h6 class="dropdown-header"><?php echo htmlspecialchars($current_user['email']); ?></h6>
                                        <a class="dropdown-item" href="profile.php">
                                            <i class="fas fa-user me-2"></i> Hồ sơ
                                        </a>
                                        <div class="dropdown-divider"></div>
                                        <a class="dropdown-item text-danger" href="dang-xuat.php">
                                            <i class="fas fa-sign-out-alt me-2"></i> Đăng xuất
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </nav>
                
                <!-- Page Content -->
                <div class="p-4">
                    <!-- Thông báo -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert" id="successAlert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert" id="errorAlert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h3 class="mb-0">Quản lý đơn hàng</h3>
                            <small class="text-muted" id="lastUpdateTime">Cập nhật lúc: <?php echo date('H:i:s'); ?></small>
                        </div>
                        <div class="btn-group">
                            <button class="btn btn-outline-primary" onclick="printOrderList()">
                                <i class="fas fa-print me-2"></i> In danh sách
                            </button>
                            <button class="btn btn-outline-success" onclick="exportToExcel()">
                                <i class="fas fa-file-excel me-2"></i> Xuất Excel
                            </button>
                        </div>
                    </div>
                    
                    <!-- Thống kê nhanh -->
                    <div class="row mb-4">
                        <div class="col-md-2">
                            <div class="card stat-card bg-primary text-white">
                                <div class="card-body text-center">
                                    <h4><?php echo $total_orders; ?></h4>
                                    <small>Tổng đơn hàng</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card stat-card bg-warning text-dark">
                                <div class="card-body text-center">
                                    <h4><?php echo $order_stats['pending']['count'] ?? 0; ?></h4>
                                    <small>Chờ xác nhận</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card stat-card bg-info text-white">
                                <div class="card-body text-center">
                                    <h4><?php echo $order_stats['confirmed']['count'] ?? 0; ?></h4>
                                    <small>Đã xác nhận</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card stat-card bg-success text-white">
                                <div class="card-body text-center">
                                    <h4><?php echo $order_stats['completed']['count'] ?? 0; ?></h4>
                                    <small>Hoàn thành</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card stat-card bg-danger text-white">
                                <div class="card-body text-center">
                                    <h4><?php echo $order_stats['cancelled']['count'] ?? 0; ?></h4>
                                    <small>Đã hủy</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card stat-card bg-secondary text-white">
                                <div class="card-body text-center">
                                    <h4><?php echo number_format(($order_stats['completed']['total_amount'] ?? 0), 0, ',', '.'); ?>đ</h4>
                                    <small>Doanh thu</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Bộ lọc và tìm kiếm -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            <form method="get" class="row g-3" id="filterForm">
                                <div class="col-md-3">
                                    <label for="status" class="form-label">Trạng thái</label>
                                    <select name="status" id="status" class="form-select">
                                        <option value="">Tất cả trạng thái</option>
                                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Chờ xác nhận</option>
                                        <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                                        <option value="shipping" <?php echo $status_filter == 'shipping' ? 'selected' : ''; ?>>Đang giao</option>
                                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Hoàn thành</option>
                                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="search" class="form-label">Tìm kiếm</label>
                                    <input type="text" name="search" id="search" class="form-control" 
                                           value="<?php echo htmlspecialchars($search_filter); ?>" 
                                           placeholder="Tên, SĐT, Email, Mã đơn">
                                </div>
                                <div class="col-md-2">
                                    <label for="date_from" class="form-label">Từ ngày</label>
                                    <input type="date" name="date_from" id="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
                                </div>
                                <div class="col-md-2">
                                    <label for="date_to" class="form-label">Đến ngày</label>
                                    <input type="date" name="date_to" id="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary me-2 w-100">
                                        <i class="fas fa-filter me-1"></i> Lọc
                                    </button>
                                </div>
                            </form>
                            <div class="mt-2">
                                <a href="donhang.php" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i> Xóa lọc
                                </a>
                                <button class="btn btn-sm btn-outline-info" onclick="saveFilterPreset()">
                                    <i class="fas fa-save me-1"></i> Lưu bộ lọc
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Danh sách đơn hàng -->
                    <div class="card shadow-sm">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Danh sách đơn hàng</h5>
                            <div>
                                <span class="text-muted me-3">Tổng: <?php echo $total_orders; ?> đơn hàng</span>
                                <button class="btn btn-sm btn-outline-secondary" onclick="refreshData()">
                                    <i class="fas fa-redo"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($orders)): ?>
                                <div class="text-center py-5" id="emptyState">
                                    <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                                    <h5 class="text-muted">Không có đơn hàng nào</h5>
                                    <p class="text-muted">Hãy thử thay đổi bộ lọc hoặc từ khóa tìm kiếm</p>
                                </div>
                            <?php else: ?>
                                <form method="post" id="bulkForm">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle" id="ordersTable">
                                            <thead class="table-light">
                                                <tr>
                                                    <th width="100">
                                                        <input type="checkbox" id="selectAll" class="form-check-input">
                                                        Mã đơn
                                                    </th>
                                                    <th>Khách hàng</th>
                                                    <th>Số điện thoại</th>
                                                    <th width="120">Tổng tiền</th>
                                                    <th width="150">Trạng thái</th>
                                                    <th width="140">Ngày đặt</th>
                                                    <th width="200" class="text-center">Thao tác</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($orders as $order): ?>
                                                    <?php
                                                    // Lấy chi tiết sản phẩm trong đơn hàng
                                                    $order_items = getOrderItemsWithProducts($conn, $order['order_id']);
                                                    ?>
                                                    <tr data-order-id="<?php echo $order['order_id']; ?>">
                                                        <td>
                                                            <input type="checkbox" name="order_ids[]" class="form-check-input order-checkbox" value="<?php echo $order['order_id']; ?>">
                                                            <strong class="text-primary">#<?php echo $order['order_id']; ?></strong>
                                                            <div class="order-info">
                                                                <?php echo getPaymentMethodText($order['payment_method']); ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div>
                                                                <strong><?php echo htmlspecialchars($order['full_name']); ?></strong>
                                                                <?php if ($order['username']): ?>
                                                                    <br>
                                                                    <small class="text-muted">@<?php echo htmlspecialchars($order['username']); ?></small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <code><?php echo htmlspecialchars($order['phone']); ?></code>
                                                        </td>
                                                        <td>
                                                            <strong class="text-success"><?php echo formatPrice($order['total_amount']); ?></strong>
                                                        </td>
                                                        <td>
                                                            <form method="post" class="d-inline" onsubmit="return confirmUpdateStatus(<?php echo $order['order_id']; ?>, '<?php echo $order['status']; ?>')">
                                                                <input type="hidden" name="order_id" value="<?php echo $order['order_id']; ?>">
                                                                <input type="hidden" name="update_status" value="1">
                                                                <select name="new_status" class="form-select form-select-sm status-select" 
                                                                        onchange="showUpdateButton(this, <?php echo $order['order_id']; ?>)"
                                                                        data-current-status="<?php echo $order['status']; ?>">
                                                                    <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Chờ xác nhận</option>
                                                                    <option value="confirmed" <?php echo $order['status'] == 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                                                                    <option value="shipping" <?php echo $order['status'] == 'shipping' ? 'selected' : ''; ?>>Đang giao</option>
                                                                    <option value="completed" <?php echo $order['status'] == 'completed' ? 'selected' : ''; ?>>Hoàn thành</option>
                                                                    <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                                                                </select>
                                                                <button type="submit" class="btn btn-sm btn-success mt-1 d-none" id="update-btn-<?php echo $order['order_id']; ?>">
                                                                    <i class="fas fa-save me-1"></i> Cập nhật
                                                                </button>
                                                            </form>
                                                            <?php if ($order['status'] === 'confirmed'): ?>
                                                                <div class="product-restore-info">
                                                                    <small><i class="fas fa-info-circle"></i> Khi hủy sẽ trả lại số lượng sản phẩm</small>
                                                                </div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <small><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></small>
                                                            <br>
                                                            <small class="text-muted"><?php echo date('H:i', strtotime($order['created_at'])); ?></small>
                                                        </td>
                                                        <td class="text-center action-buttons">
                                                            <div class="btn-group btn-group-sm">
                                                                <a href="chi-tiet-don-hang.php?id=<?php echo $order['order_id']; ?>" 
                                                                   class="btn btn-outline-primary" title="Xem chi tiết">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                
                                                                <?php if ($order['status'] !== 'cancelled' && $order['status'] !== 'completed'): ?>
                                                                    <a href="donhang.php?huy_don=<?php echo $order['order_id']; ?>" 
                                                                       class="btn btn-outline-danger" 
                                                                       title="Hủy đơn hàng"
                                                                       onclick="return confirmCancelOrder(<?php echo $order['order_id']; ?>, '<?php echo $order['status']; ?>', <?php echo htmlspecialchars(json_encode($order_items)); ?>)">
                                                                        <i class="fas fa-times"></i>
                                                                    </a>
                                                                <?php endif; ?>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <!-- Bulk Actions -->
                                    <div class="mt-3" id="bulkActions" style="display: none;">
                                        <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                            <span id="selectedCount">Đã chọn 0 đơn hàng</span>
                                            <div class="btn-group">
                                                <button type="submit" name="bulk_cancel" class="btn btn-sm btn-outline-danger" onclick="return confirmBulkCancel()">
                                                    <i class="fas fa-times me-1"></i> Hủy đơn hàng đã chọn
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearSelection()">
                                                    <i class="fas fa-times-circle me-1"></i> Bỏ chọn
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                                
                                <!-- Phân trang -->
                                <?php if ($total_pages > 1): ?>
                                    <nav aria-label="Page navigation" class="mt-4">
                                        <ul class="pagination justify-content-center">
                                            <li class="page-item <?php echo $page == 1 ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="donhang.php?status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search_filter); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&page=<?php echo $page - 1; ?>">
                                                    <i class="fas fa-chevron-left"></i>
                                                </a>
                                            </li>
                                            
                                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                    <a class="page-link" href="donhang.php?status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search_filter); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&page=<?php echo $i; ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <li class="page-item <?php echo $page == $total_pages ? 'disabled' : ''; ?>">
                                                <a class="page-link" href="donhang.php?status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search_filter); ?>&date_from=<?php echo $date_from; ?>&date_to=<?php echo $date_to; ?>&page=<?php echo $page + 1; ?>">
                                                    <i class="fas fa-chevron-right"></i>
                                                </a>
                                            </li>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        // ==================== BIẾN TOÀN CỤC ====================
        let autoRefreshInterval = null;
        let isAutoRefreshEnabled = false;
        let selectedOrders = new Set();

        // ==================== HÀM TIỆN ÍCH ====================
        function getStatusText(status) {
            const statusTexts = {
                'pending': 'Chờ xác nhận',
                'confirmed': 'Đã xác nhận',
                'shipping': 'Đang giao',
                'completed': 'Hoàn thành',
                'cancelled': 'Đã hủy'
            };
            return statusTexts[status] || status;
        }

        function showLoading(show = true) {
            document.getElementById('loadingOverlay').style.display = show ? 'flex' : 'none';
        }

        function updateLastUpdateTime() {
            const now = new Date();
            document.getElementById('lastUpdateTime').textContent = 
                `Cập nhật lúc: ${now.toLocaleTimeString('vi-VN')}`;
        }

        // ==================== XỬ LÝ TRẠNG THÁI ĐƠN HÀNG ====================
        function showUpdateButton(selectElement, orderId) {
            const currentStatus = selectElement.getAttribute('data-current-status');
            const newStatus = selectElement.value;
            const updateButton = document.getElementById('update-btn-' + orderId);
            
            if (currentStatus !== newStatus) {
                updateButton.classList.remove('d-none');
            } else {
                updateButton.classList.add('d-none');
            }
        }
        
        function confirmUpdateStatus(orderId, currentStatus) {
            const newStatus = document.querySelector(`select[name="new_status"][data-current-status="${currentStatus}"]`).value;
            
            let message = `Bạn có chắc muốn cập nhật trạng thái đơn hàng #${orderId} từ "${getStatusText(currentStatus)}" thành "${getStatusText(newStatus)}"?`;
            
            if (newStatus === 'confirmed' && currentStatus !== 'confirmed') {
                message += '\n\n⚠️ Điều này sẽ TRỪ số lượng sản phẩm từ kho.';
            } else if (newStatus === 'cancelled' && currentStatus === 'confirmed') {
                message += '\n\n⚠️ Điều này sẽ TRẢ LẠI số lượng sản phẩm vào kho.';
            }
            
            return confirm(message);
        }
        
        function confirmCancelOrder(orderId, currentStatus, orderItems = []) {
            let message = `Bạn có chắc muốn HỦY đơn hàng #${orderId}?`;
            
            if (currentStatus === 'confirmed') {
                message += '\n\n⚠️ Số lượng sản phẩm sẽ được TRẢ LẠI vào kho:';
                orderItems.forEach(item => {
                    message += `\n- ${item.product_name}: +${item.quantity} sản phẩm`;
                });
            }
            
            return confirm(message);
        }

        function confirmBulkCancel() {
            const count = selectedOrders.size;
            if (count === 0) return false;
            
            return confirm(`Bạn có chắc muốn hủy ${count} đơn hàng đã chọn? Số lượng sản phẩm sẽ được trả lại vào kho nếu đơn hàng đã được xác nhận.`);
        }

        // ==================== TỰ ĐỘNG LÀM MỚI ====================
        function toggleAutoRefresh() {
            isAutoRefreshEnabled = !isAutoRefreshEnabled;
            const toggleBtn = document.getElementById('autoRefreshToggle');
            const statusText = document.getElementById('refreshStatus');
            
            if (isAutoRefreshEnabled) {
                statusText.textContent = 'Tự động: Bật (30s)';
                toggleBtn.classList.remove('bg-info');
                toggleBtn.classList.add('bg-success');
                autoRefreshInterval = setInterval(refreshData, 30000);
                showNotification('Đã bật tự động làm mới mỗi 30 giây', 'info');
            } else {
                statusText.textContent = 'Tự động: Tắt';
                toggleBtn.classList.remove('bg-success');
                toggleBtn.classList.add('bg-info');
                clearInterval(autoRefreshInterval);
                showNotification('Đã tắt tự động làm mới', 'warning');
            }
        }

        function refreshData() {
            showLoading(true);
            updateLastUpdateTime();
            
            // Simulate API call - in real app, this would be an AJAX request
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }

        // ==================== THÔNG BÁO ====================
        function showNotification(message, type = 'info') {
            const alertClass = {
                'success': 'alert-success',
                'error': 'alert-danger',
                'warning': 'alert-warning',
                'info': 'alert-info'
            }[type] || 'alert-info';

            const notification = document.createElement('div');
            notification.className = `alert ${alertClass} alert-dismissible fade show`;
            notification.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check' : 'info'}-circle me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            document.querySelector('.p-4').insertBefore(notification, document.querySelector('.p-4').firstChild);
            
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 5000);
        }

        // ==================== XỬ LÝ CHỌN NHIỀU ====================
        document.getElementById('selectAll').addEventListener('change', function(e) {
            const checkboxes = document.querySelectorAll('.order-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = e.target.checked;
                updateSelectedOrders(checkbox);
            });
            updateBulkActions();
        });

        function updateSelectedOrders(checkbox) {
            const orderId = checkbox.value;
            if (checkbox.checked) {
                selectedOrders.add(orderId);
            } else {
                selectedOrders.delete(orderId);
            }
        }

        function updateBulkActions() {
            const bulkActions = document.getElementById('bulkActions');
            const selectedCount = document.getElementById('selectedCount');
            const count = selectedOrders.size;
            
            selectedCount.textContent = `Đã chọn ${count} đơn hàng`;
            
            if (count > 0) {
                bulkActions.style.display = 'block';
            } else {
                bulkActions.style.display = 'none';
            }
        }

        function clearSelection() {
            selectedOrders.clear();
            document.querySelectorAll('.order-checkbox').forEach(checkbox => {
                checkbox.checked = false;
            });
            document.getElementById('selectAll').checked = false;
            updateBulkActions();
        }

        // ==================== XUẤT & IN ẤN ====================
        function printOrderList() {
            const printContent = document.getElementById('ordersTable').outerHTML;
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Danh sách đơn hàng - ShopOnline</title>
                        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
                        <style>
                            @media print {
                                .btn, .action-buttons { display: none !important; }
                                .table { font-size: 12px; }
                            }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <h4 class="text-center mb-4">Danh sách đơn hàng - ShopOnline</h4>
                            ${printContent}
                            <div class="mt-4 text-end">
                                <small>In ngày: ${new Date().toLocaleDateString('vi-VN')}</small>
                            </div>
                        </div>
                    </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.print();
        }

        function exportToExcel() {
            const table = document.getElementById('ordersTable');
            const ws = XLSX.utils.table_to_sheet(table);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Đơn hàng');
            XLSX.writeFile(wb, `don-hang-${new Date().toISOString().split('T')[0]}.xlsx`);
        }

        // ==================== BỘ LỌC NÂNG CAO ====================
        function saveFilterPreset() {
            const formData = new FormData(document.getElementById('filterForm'));
            const filters = {};
            for (let [key, value] of formData.entries()) {
                if (value) filters[key] = value;
            }
            
            localStorage.setItem('orderFilterPreset', JSON.stringify(filters));
            showNotification('Đã lưu bộ lọc thành công!', 'success');
        }

        function loadFilterPreset() {
            const preset = localStorage.getItem('orderFilterPreset');
            if (preset) {
                const filters = JSON.parse(preset);
                Object.keys(filters).forEach(key => {
                    const element = document.querySelector(`[name="${key}"]`);
                    if (element) element.value = filters[key];
                });
            }
        }

        // ==================== KHỞI TẠO ====================
        document.addEventListener('DOMContentLoaded', function() {
            // Khởi tạo nút cập nhật
            const statusSelects = document.querySelectorAll('select[name="new_status"]');
            statusSelects.forEach(select => {
                const orderId = select.closest('form').querySelector('input[name="order_id"]').value;
                showUpdateButton(select, orderId);
            });

            // Khởi tạo sự kiện cho checkbox
            document.querySelectorAll('.order-checkbox').forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    updateSelectedOrders(this);
                    updateBulkActions();
                    
                    // Bỏ chọn "Chọn tất cả" nếu có checkbox nào đó không được chọn
                    const allChecked = document.querySelectorAll('.order-checkbox:checked').length === document.querySelectorAll('.order-checkbox').length;
                    document.getElementById('selectAll').checked = allChecked;
                });
            });

            // Tải bộ lọc đã lưu
            loadFilterPreset();

            // Cập nhật thời gian
            updateLastUpdateTime();

            // Tự động ẩn thông báo sau 5 giây
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);

            // Simulate notifications
            simulateNotifications();
        });

        function simulateNotifications() {
            // In real app, this would fetch from API
            const notifications = [
                { message: 'Đơn hàng mới #' + (1000 + Math.floor(Math.random() * 100)), type: 'new' },
                { message: 'Sản phẩm iPhone sắp hết hàng', type: 'warning' }
            ];

            const notificationList = document.getElementById('notificationList');
            const notificationCount = document.getElementById('notificationCount');
            
            notificationList.innerHTML = '';
            notifications.forEach(notif => {
                const item = document.createElement('a');
                item.className = 'dropdown-item';
                item.href = '#';
                item.innerHTML = `
                    <i class="fas fa-${notif.type === 'new' ? 'shopping-cart' : 'exclamation-triangle'} me-2 text-${notif.type === 'new' ? 'success' : 'warning'}"></i>
                    ${notif.message}
                `;
                notificationList.appendChild(item);
            });

            notificationCount.textContent = notifications.length;
        }

        // ==================== SỰ KIỆN ====================
        document.getElementById('autoRefreshToggle').addEventListener('click', toggleAutoRefresh);

        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case 'r':
                        e.preventDefault();
                        refreshData();
                        break;
                    case 'f':
                        e.preventDefault();
                        document.getElementById('search').focus();
                        break;
                    case 'p':
                        e.preventDefault();
                        printOrderList();
                        break;
                }
            }
        });
    </script>
</body>
</html>
<?php
// Đóng kết nối
$conn->close();
?>
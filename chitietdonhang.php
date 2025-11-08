<?php
session_start();
require_once 'ketnoi.php';

// Kiểm tra đăng nhập và quyền admin
if (!isset($_SESSION['user_id']) || !isAdmin($conn, $_SESSION['user_id'])) {
    header("Location: dangnhap.php");
    exit();
}

// Lấy thông tin người dùng hiện tại
$user_id = $_SESSION['user_id'];
$user_query = $conn->prepare("SELECT user_id, username, email, first_name, last_name FROM Users WHERE user_id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$current_user = $user_result->fetch_assoc();

$order_id = $_GET['id'] ?? 0;

// Lấy thông tin đơn hàng
$order_sql = "SELECT o.*, u.username, u.email as user_email 
              FROM Orders o 
              LEFT JOIN Users u ON o.user_id = u.user_id 
              WHERE o.order_id = ?";
$order_stmt = $conn->prepare($order_sql);
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();
$order = $order_result->fetch_assoc();

if (!$order) {
    header("Location: donhang.php?error=Đơn hàng không tồn tại");
    exit();
}

// Lấy sản phẩm trong đơn hàng
$items_sql = "SELECT oi.*, p.name as product_name, p.image_url, p.stock, p.product_id
              FROM Order_Items oi 
              JOIN Products p ON oi.product_id = p.product_id 
              WHERE oi.order_id = ?";
$items_stmt = $conn->prepare($items_sql);
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$order_items = $items_result->fetch_all(MYSQLI_ASSOC);

// Hàm cập nhật trạng thái đơn hàng (copy từ donhang.php)
function updateOrderStatus($conn, $order_id, $new_status, $old_status = null) {
    if (!$old_status) {
        $old_sql = "SELECT status FROM Orders WHERE order_id = ?";
        $old_stmt = $conn->prepare($old_sql);
        $old_stmt->bind_param("i", $order_id);
        $old_stmt->execute();
        $old_result = $old_stmt->get_result();
        $old_order = $old_result->fetch_assoc();
        $old_status = $old_order['status'];
        $old_stmt->close();
    }
    
    // Kiểm tra số lượng sản phẩm khi xác nhận đơn hàng
    if ($new_status === 'confirmed' && $old_status !== 'confirmed') {
        $items_sql = "SELECT oi.product_id, oi.quantity, p.stock, p.name 
                      FROM Order_Items oi 
                      JOIN Products p ON oi.product_id = p.product_id 
                      WHERE oi.order_id = ?";
        $stmt = $conn->prepare($items_sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
        $items_result = $stmt->get_result();
        $items = $items_result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        
        $insufficient_stock = [];
        foreach ($items as $item) {
            if ($item['stock'] < $item['quantity']) {
                $insufficient_stock[] = [
                    'product_name' => $item['name'],
                    'required' => $item['quantity'],
                    'available' => $item['stock']
                ];
            }
        }
        
        if (!empty($insufficient_stock)) {
            return [
                'success' => false,
                'message' => 'Số lượng sản phẩm không đủ',
                'insufficient_stock' => $insufficient_stock
            ];
        }
    }
    
    // Cập nhật trạng thái đơn hàng
    $sql = "UPDATE Orders SET status = ?, updated_at = NOW() WHERE order_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $new_status, $order_id);
    $result = $stmt->execute();
    $stmt->close();
    
    if ($result) {
        // Xử lý cập nhật số lượng sản phẩm
        if ($new_status === 'cancelled' && $old_status === 'confirmed') {
            // Trả lại số lượng
            $items_sql = "SELECT product_id, quantity FROM Order_Items WHERE order_id = ?";
            $items_stmt = $conn->prepare($items_sql);
            $items_stmt->bind_param("i", $order_id);
            $items_stmt->execute();
            $items_result = $items_stmt->get_result();
            $order_items = $items_result->fetch_all(MYSQLI_ASSOC);
            $items_stmt->close();
            
            foreach ($order_items as $item) {
                $update_sql = "UPDATE Products SET stock = stock + ?, updated_at = NOW() WHERE product_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
                $update_stmt->execute();
                $update_stmt->close();
            }
        } elseif ($new_status === 'confirmed' && $old_status !== 'confirmed') {
            // Trừ số lượng
            $items_sql = "SELECT product_id, quantity FROM Order_Items WHERE order_id = ?";
            $items_stmt = $conn->prepare($items_sql);
            $items_stmt->bind_param("i", $order_id);
            $items_stmt->execute();
            $items_result = $items_stmt->get_result();
            $order_items = $items_result->fetch_all(MYSQLI_ASSOC);
            $items_stmt->close();
            
            foreach ($order_items as $item) {
                $update_sql = "UPDATE Products SET stock = stock - ?, updated_at = NOW() WHERE product_id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("ii", $item['quantity'], $item['product_id']);
                $update_stmt->execute();
                $update_stmt->close();
            }
        }
        
        return ['success' => true, 'message' => 'Cập nhật trạng thái thành công'];
    }
    
    return ['success' => false, 'message' => 'Có lỗi xảy ra khi cập nhật trạng thái'];
}

// Xử lý cập nhật trạng thái từ trang chi tiết
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_status'])) {
        $new_status = $_POST['new_status'];
        $result = updateOrderStatus($conn, $order_id, $new_status, $order['status']);
        
        if ($result['success']) {
            $_SESSION['success'] = "Cập nhật trạng thái đơn hàng #$order_id thành công!";
            
            if ($new_status === 'confirmed') {
                $_SESSION['success'] .= " Đã trừ số lượng sản phẩm từ kho.";
            } elseif ($new_status === 'cancelled' && $order['status'] === 'confirmed') {
                $_SESSION['success'] .= " Đã trả lại số lượng sản phẩm vào kho.";
            }
            
            // Cập nhật lại thông tin đơn hàng
            $order['status'] = $new_status;
        } else {
            if (isset($result['insufficient_stock'])) {
                $stock_message = "Số lượng sản phẩm không đủ: ";
                foreach ($result['insufficient_stock'] as $item) {
                    $stock_message .= "{$item['product_name']} (cần: {$item['required']}, có: {$item['available']}); ";
                }
                $_SESSION['error'] = $stock_message;
            } else {
                $_SESSION['error'] = $result['message'];
            }
        }
        
        header("Location: chi-tiet-don-hang.php?id=$order_id");
        exit();
    }
}

// Format số tiền
function formatPrice($price) {
    return number_format($price, 0, ',', '.') . 'đ';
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
    <title>Chi tiết đơn hàng #<?php echo $order_id; ?> - ShopOnline</title>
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
        
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .info-card {
            border-left: 4px solid #007bff;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar (giống donhang.php) -->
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
                <!-- Navbar (giống donhang.php) -->
                <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
                    <div class="container-fluid">
                        <div class="d-flex align-items-center">
                            <div class="dropdown me-3">
                                <a href="#" class="dropdown-toggle text-dark text-decoration-none" data-bs-toggle="dropdown">
                                    <i class="fas fa-bell"></i>
                                    <span class="badge bg-danger rounded-pill">3</span>
                                </a>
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
                            </div>
                        </div>
                    </div>
                </nav>
                
                <!-- Page Content -->
                <div class="p-4">
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h3 class="mb-0">Chi tiết đơn hàng #<?php echo $order_id; ?></h3>
                            <span class="badge <?php echo getStatusBadge($order['status']); ?> fs-6 mt-2">
                                <?php echo getStatusText($order['status']); ?>
                            </span>
                        </div>
                        <div class="btn-group">
                            <a href="donhang.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i> Quay lại
                            </a>
                            <?php if ($order['status'] !== 'cancelled' && $order['status'] !== 'completed'): ?>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="update_status" value="1">
                                    <input type="hidden" name="new_status" value="cancelled">
                                    <button type="submit" class="btn btn-danger" 
                                            onclick="return confirm('Bạn có chắc muốn hủy đơn hàng này? <?php echo $order['status'] === 'confirmed' ? 'Số lượng sản phẩm sẽ được trả lại vào kho.' : ''; ?>')">
                                        <i class="fas fa-times me-2"></i> Hủy đơn hàng
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Thông tin sản phẩm -->
                        <div class="col-md-8">
                            <div class="card mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Sản phẩm trong đơn hàng</h5>
                                </div>
                                <div class="card-body">
                                    <?php 
                                    $total_items = 0;
                                    foreach ($order_items as $item): 
                                        $total_items += $item['quantity'];
                                    ?>
                                        <div class="d-flex align-items-center mb-3 p-3 border rounded">
                                            <img src="<?php echo !empty($item['image_url']) ? htmlspecialchars($item['image_url']) : 'https://via.placeholder.com/60'; ?>" 
                                                 class="product-img me-3" 
                                                 alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                                 onerror="this.src='https://via.placeholder.com/60'">
                                            <div class="flex-grow-1">
                                                <h6 class="mb-1"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                                                <div class="text-muted small">
                                                    Số lượng: <?php echo $item['quantity']; ?> × 
                                                    <?php echo formatPrice($item['product_price']); ?>
                                                </div>
                                                <div class="text-muted small">
                                                    Tồn kho hiện tại: <?php echo $item['stock']; ?> sản phẩm
                                                </div>
                                                <?php if ($order['status'] === 'pending' && $item['stock'] < $item['quantity']): ?>
                                                    <div class="text-warning small">
                                                        <i class="fas fa-exclamation-triangle"></i>
                                                        Số lượng không đủ (cần: <?php echo $item['quantity']; ?>, có: <?php echo $item['stock']; ?>)
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-end">
                                                <strong class="text-success">
                                                    <?php echo formatPrice($item['product_price'] * $item['quantity']); ?>
                                                </strong>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <div class="border-top pt-3">
                                        <div class="row">
                                            <div class="col-6">
                                                <div class="text-muted">Tổng sản phẩm:</div>
                                                <div class="text-muted">Tổng tiền hàng:</div>
                                                <div class="text-muted">Phí vận chuyển:</div>
                                                <div class="fw-bold mt-2">Tổng thanh toán:</div>
                                            </div>
                                            <div class="col-6 text-end">
                                                <div><?php echo $total_items; ?> sản phẩm</div>
                                                <div><?php echo formatPrice($order['total_amount']); ?></div>
                                                <div>0đ</div>
                                                <div class="fw-bold mt-2 text-success h5"><?php echo formatPrice($order['total_amount']); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Thông tin đơn hàng -->
                        <div class="col-md-4">
                            <div class="card mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Thông tin đơn hàng</h5>
                                </div>
                                <div class="card-body">
                                    <form method="post">
                                        <input type="hidden" name="update_status" value="1">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Trạng thái đơn hàng</label>
                                            <select name="new_status" class="form-select" onchange="this.form.submit()">
                                                <option value="pending" <?php echo $order['status'] == 'pending' ? 'selected' : ''; ?>>Chờ xác nhận</option>
                                                <option value="confirmed" <?php echo $order['status'] == 'confirmed' ? 'selected' : ''; ?>>Đã xác nhận</option>
                                                <option value="shipping" <?php echo $order['status'] == 'shipping' ? 'selected' : ''; ?>>Đang giao</option>
                                                <option value="completed" <?php echo $order['status'] == 'completed' ? 'selected' : ''; ?>>Hoàn thành</option>
                                                <option value="cancelled" <?php echo $order['status'] == 'cancelled' ? 'selected' : ''; ?>>Đã hủy</option>
                                            </select>
                                        </div>
                                    </form>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Phương thức thanh toán</label>
                                        <div><?php echo getPaymentMethodText($order['payment_method']); ?></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Ngày đặt hàng</label>
                                        <div><?php echo date('d/m/Y H:i:s', strtotime($order['created_at'])); ?></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Cập nhật lần cuối</label>
                                        <div><?php echo date('d/m/Y H:i:s', strtotime($order['updated_at'])); ?></div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Thông tin khách hàng -->
                            <div class="card">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0">Thông tin khách hàng</h5>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Họ tên</label>
                                        <div><?php echo htmlspecialchars($order['full_name']); ?></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Email</label>
                                        <div><?php echo htmlspecialchars($order['email']); ?></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Số điện thoại</label>
                                        <div><?php echo htmlspecialchars($order['phone']); ?></div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Địa chỉ giao hàng</label>
                                        <div>
                                            <?php echo htmlspecialchars($order['address']); ?><br>
                                            <?php echo htmlspecialchars($order['district']); ?>, <?php echo htmlspecialchars($order['city']); ?>
                                        </div>
                                    </div>
                                    
                                    <?php if (!empty($order['notes'])): ?>
                                    <div class="mb-3">
                                        <label class="form-label fw-bold">Ghi chú</label>
                                        <div class="border rounded p-2 bg-light"><?php echo htmlspecialchars($order['notes']); ?></div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Tự động ẩn thông báo sau 5 giây
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
</body>
</html>
<?php
// Đóng kết nối
$conn->close();
?>
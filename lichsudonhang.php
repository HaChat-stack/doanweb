<?php
session_start();
require_once 'ketnoi.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: dangnhap.php?loi=" . urlencode("Vui lòng đăng nhập để xem lịch sử đơn hàng"));
    exit();
}

// Lấy thông tin người dùng
$user_id = $_SESSION['user_id'];
$user_query = $conn->prepare("SELECT user_id, username, email, first_name, last_name, phone FROM Users WHERE user_id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$current_user = $user_result->fetch_assoc();

if (!$current_user) {
    session_destroy();
    header("Location: dangnhap.php?loi=" . urlencode("Tài khoản không tồn tại"));
    exit();
}

// Lấy danh sách đơn hàng của user
$sql = "SELECT * FROM Orders WHERE user_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$orders_result = $stmt->get_result();
$orders = $orders_result->fetch_all(MYSQLI_ASSOC);

// Lấy tất cả sản phẩm cho tất cả đơn hàng cùng lúc
$order_items_data = [];
if (!empty($orders)) {
    $order_ids = array_column($orders, 'order_id');
    $placeholders = str_repeat('?,', count($order_ids) - 1) . '?';
    
    $items_sql = "SELECT oi.*, p.image_url 
                 FROM Order_Items oi 
                 LEFT JOIN Products p ON oi.product_id = p.product_id 
                 WHERE oi.order_id IN ($placeholders) 
                 ORDER BY oi.order_id";
    
    $items_stmt = $conn->prepare($items_sql);
    $items_stmt->bind_param(str_repeat('i', count($order_ids)), ...$order_ids);
    $items_stmt->execute();
    $items_result = $items_stmt->get_result();
    
    while ($item = $items_result->fetch_assoc()) {
        $order_items_data[$item['order_id']][] = $item;
    }
    $items_stmt->close();
}

// Format số tiền
function formatPrice($price) {
    return number_format($price, 0, ',', '.') . 'đ';
}

// Lấy class cho trạng thái
function getStatusBadge($status) {
    $statusClasses = [
        'pending' => 'bg-warning text-dark',
        'confirmed' => 'bg-info',
        'shipping' => 'bg-primary',
        'completed' => 'bg-success',
        'cancelled' => 'bg-danger'
    ];
    return $statusClasses[$status] ?? 'bg-secondary';
}

// Lấy text tiếng Việt cho trạng thái
function getStatusText($status) {
    $statusTexts = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao hàng',
        'completed' => 'Đã hoàn thành',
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
    <title>Lịch sử đơn hàng - ShopOnline</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .order-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }
        
        .order-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px 12px 0 0;
            padding: 15px 20px;
        }
        
        .status-badge {
            font-size: 0.8rem;
            padding: 6px 12px;
            border-radius: 20px;
        }
        
        .product-img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'header.php'; ?>

    <div class="container py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="trangchu.php">Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="profile.php">Tài khoản</a></li>
                <li class="breadcrumb-item active">Lịch sử đơn hàng</li>
            </ol>
        </nav>

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="h3 mb-1">Lịch sử đơn hàng</h1>
                <p class="text-muted mb-0">Xem lại tất cả đơn hàng của bạn</p>
            </div>
            <a href="profile.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Quay lại hồ sơ
            </a>
        </div>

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

        <!-- Orders List -->
        <div class="row">
            <div class="col-12">
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                        <?php
                        // Lấy sản phẩm từ dữ liệu đã query trước đó
                        $order_items = $order_items_data[$order['order_id']] ?? [];
                        $preview_items = array_slice($order_items, 0, 3); // Chỉ hiển thị 3 sản phẩm đầu
                        ?>
                        
                        <div class="card order-card">
                            <div class="order-header">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h5 class="mb-1">Đơn hàng #<?php echo $order['order_id']; ?></h5>
                                        <small class="opacity-75">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('H:i \\n\\gà\\y d/m/Y', strtotime($order['created_at'])); ?>
                                        </small>
                                    </div>
                                    <div class="col-md-6 text-md-end">
                                        <span class="badge status-badge <?php echo getStatusBadge($order['status']); ?>">
                                            <?php echo getStatusText($order['status']); ?>
                                        </span>
                                        <h4 class="mb-0 mt-2"><?php echo formatPrice($order['total_amount']); ?></h4>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <!-- Order Items Preview -->
                                <div class="row mb-3">
                                    <div class="col-12">
                                        <div class="d-flex align-items-center mb-3">
                                            <small class="text-muted me-3">Sản phẩm:</small>
                                            <div class="d-flex">
                                                <?php foreach ($preview_items as $item): ?>
                                                    <img src="<?php echo $item['image_url'] ?: 'https://via.placeholder.com/60?text=No+Image'; ?>" 
                                                         class="product-img me-2" 
                                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                                         onerror="this.src='https://via.placeholder.com/60?text=No+Image'"
                                                         title="<?php echo htmlspecialchars($item['product_name']); ?>">
                                                <?php endforeach; ?>
                                                <?php if (count($order_items) > 3): ?>
                                                    <div class="product-img bg-light text-muted d-flex align-items-center justify-content-center">
                                                        +<?php echo count($order_items) - 3; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Order Info -->
                                <div class="row">
                                    <div class="col-md-6">
                                        <small class="text-muted d-block">
                                            <i class="fas fa-map-marker-alt me-2"></i>
                                            <?php echo htmlspecialchars($order['district'] . ', ' . $order['city']); ?>
                                        </small>
                                        <small class="text-muted">
                                            <i class="fas fa-phone me-2"></i>
                                            <?php echo htmlspecialchars($order['phone']); ?>
                                        </small>
                                    </div>
                                    <div class="col-md-6 text-md-end">
                                        <a href="chitietdonhang_user.php?order_id=<?php echo $order['order_id']; ?>" 
                                           class="btn btn-primary btn-sm">
                                            <i class="fas fa-eye me-1"></i>Xem chi tiết
                                        </a>
                                        <?php if ($order['status'] == 'pending'): ?>
                                            <a href="huy_donhang.php?order_id=<?php echo $order['order_id']; ?>" 
                                               class="btn btn-outline-danger btn-sm"
                                               onclick="return confirm('Bạn có chắc chắn muốn hủy đơn hàng này?')">
                                                <i class="fas fa-times me-1"></i>Hủy đơn
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="card">
                        <div class="empty-state">
                            <i class="fas fa-shopping-bag"></i>
                            <h4 class="mb-3">Chưa có đơn hàng nào</h4>
                            <p class="text-muted mb-4">Bạn chưa có đơn hàng nào. Hãy bắt đầu mua sắm ngay!</p>
                            <a href="sanpham.php" class="btn btn-primary">
                                <i class="fas fa-shopping-cart me-2"></i>Mua sắm ngay
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-shopping-bag me-2"></i>ShopOnline</h5>
                    <p class="mb-0">Cung cấp sản phẩm chất lượng với giá tốt nhất</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">&copy; 2024 ShopOnline. Tất cả các quyền được bảo lưu.</p>
                </div>
            </div>
        </div>
    </footer>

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
// KHÔNG đóng kết nối ở đây để tránh lỗi
?>
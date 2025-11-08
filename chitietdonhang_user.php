[file name]: chitietdonhang_user.php
[file content begin]
<?php
session_start();
require_once 'ketnoi.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: dangnhap.php?loi=" . urlencode("Vui lòng đăng nhập để xem đơn hàng"));
    exit();
}

// Lấy thông tin người dùng hiện tại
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

// Lấy ID đơn hàng từ URL
$order_id = $_GET['order_id'] ?? 0;

if (!$order_id) {
    header("Location: lichsudonhang.php?error=" . urlencode("Không tìm thấy đơn hàng"));
    exit();
}

// Hàm lấy chi tiết đơn hàng (chỉ lấy đơn hàng của user hiện tại)
function getOrderDetails($conn, $order_id, $user_id) {
    $sql = "SELECT o.*, u.username, u.email as user_email, u.phone as user_phone
            FROM Orders o 
            LEFT JOIN Users u ON o.user_id = u.user_id 
            WHERE o.order_id = ? AND o.user_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Hàm lấy sản phẩm trong đơn hàng
function getOrderItems($conn, $order_id) {
    $sql = "SELECT oi.*, p.image_url, p.stock, p.product_id
            FROM Order_Items oi 
            LEFT JOIN Products p ON oi.product_id = p.product_id 
            WHERE oi.order_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Hàm hủy đơn hàng (chỉ cho phép hủy khi ở trạng thái pending)
function cancelOrder($conn, $order_id, $user_id) {
    // Kiểm tra xem đơn hàng có thuộc về user và có thể hủy không
    $check_sql = "SELECT status FROM Orders WHERE order_id = ? AND user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("ii", $order_id, $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    $order = $result->fetch_assoc();
    
    if (!$order || $order['status'] != 'pending') {
        return false;
    }
    
    // Cập nhật trạng thái thành cancelled
    $update_sql = "UPDATE Orders SET status = 'cancelled', updated_at = NOW() WHERE order_id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("i", $order_id);
    return $update_stmt->execute();
}

// Xử lý hủy đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    if (cancelOrder($conn, $order_id, $user_id)) {
        $_SESSION['success'] = "Đã hủy đơn hàng #$order_id thành công!";
    } else {
        $_SESSION['error'] = "Không thể hủy đơn hàng #$order_id. Đơn hàng không tồn tại hoặc không thể hủy.";
    }
    
    header("Location: chitietdonhang_user.php?order_id=$order_id");
    exit();
}

// Lấy dữ liệu đơn hàng
$order = getOrderDetails($conn, $order_id, $user_id);
$order_items = getOrderItems($conn, $order_id);

if (!$order) {
    header("Location: lichsudonhang.php?error=" . urlencode("Đơn hàng không tồn tại hoặc không thuộc về bạn"));
    exit();
}

// Format số tiền
function formatPrice($price) {
    return number_format($price, 0, ',', '.') . 'đ';
}

// Lấy class cho trạng thái đơn hàng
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

// Lấy text phương thức thanh toán
function getPaymentMethodText($method) {
    $methodTexts = [
        'cod' => 'Thanh toán khi nhận hàng (COD)',
        'banking' => 'Chuyển khoản ngân hàng',
        'momo' => 'Ví MoMo'
    ];
    return $methodTexts[$method] ?? $method;
}

// Lấy icon phương thức thanh toán
function getPaymentMethodIcon($method) {
    $methodIcons = [
        'cod' => 'fas fa-money-bill-wave',
        'banking' => 'fas fa-university',
        'momo' => 'fas fa-wallet'
    ];
    return $methodIcons[$method] ?? 'fas fa-credit-card';
}

// Tính tổng số lượng sản phẩm
$total_quantity = 0;
foreach ($order_items as $item) {
    $total_quantity += $item['quantity'];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đơn hàng #<?php echo $order_id; ?> - ShopOnline</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #3498db;
            --secondary: #2c3e50;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .order-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            margin-bottom: 24px;
        }
        
        .card-header {
            background: white;
            border-bottom: 2px solid #e9ecef;
            font-weight: 600;
            padding: 15px 20px;
            border-radius: 12px 12px 0 0 !important;
        }
        
        .product-img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #e9ecef;
        }
        
        .status-badge {
            font-size: 0.9rem;
            padding: 8px 16px;
            border-radius: 20px;
        }
        
        .progress-tracker {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin: 30px 0;
        }
        
        .progress-tracker::before {
            content: '';
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 4px;
            background-color: #e9ecef;
            z-index: 1;
        }
        
        .progress-tracker .progress-bar {
            position: absolute;
            top: 15px;
            left: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--success));
            z-index: 2;
            transition: width 0.5s ease;
        }
        
        .tracker-step {
            position: relative;
            z-index: 3;
            text-align: center;
            flex: 1;
        }
        
        .step-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background-color: #e9ecef;
            color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
            font-size: 0.9rem;
            border: 3px solid white;
            transition: all 0.3s ease;
        }
        
        .tracker-step.active .step-icon {
            background-color: var(--primary);
            color: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }
        
        .tracker-step.completed .step-icon {
            background-color: var(--success);
            color: white;
        }
        
        .step-label {
            font-size: 0.8rem;
            color: #6c757d;
            font-weight: 500;
        }
        
        .tracker-step.active .step-label {
            color: var(--primary);
            font-weight: 600;
        }
        
        .tracker-step.completed .step-label {
            color: var(--success);
        }
        
        .order-timeline {
            position: relative;
            padding-left: 30px;
        }
        
        .order-timeline::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(to bottom, var(--primary), var(--success));
        }
        
        .timeline-event {
            position: relative;
            margin-bottom: 25px;
            padding: 15px;
            background: white;
            border-radius: 8px;
            border-left: 4px solid var(--primary);
        }
        
        .timeline-event::before {
            content: '';
            position: absolute;
            left: -27px;
            top: 20px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background-color: var(--primary);
            border: 3px solid white;
            box-shadow: 0 0 0 2px var(--primary);
        }
        
        .timeline-event.completed::before {
            background-color: var(--success);
            box-shadow: 0 0 0 2px var(--success);
        }
        
        .summary-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-left: 4px solid var(--success);
        }
        
        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #f1f1f1;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-icon {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background-color: rgba(52, 152, 219, 0.1);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            font-size: 0.9rem;
        }
        
        .breadcrumb {
            background: transparent;
            padding: 0;
        }
        
        .breadcrumb-item a {
            text-decoration: none;
            color: var(--primary);
        }
        
        .action-buttons .btn {
            margin-left: 8px;
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
            
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            
            .breadcrumb {
                display: none !important;
            }
        }
        
        @media (max-width: 768px) {
            .progress-tracker {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .progress-tracker::before {
                display: none;
            }
            
            .tracker-step {
                margin-bottom: 15px;
                text-align: left;
                display: flex;
                align-items: center;
            }
            
            .step-icon {
                margin: 0 12px 0 0;
            }
            
            .action-buttons {
                margin-top: 15px;
            }
            
            .action-buttons .btn {
                margin: 2px;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include 'header.php'; ?>

    <!-- Main Content -->
    <div class="container py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4 no-print">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="trangchu.php"><i class="fas fa-home me-1"></i>Trang chủ</a></li>
                <li class="breadcrumb-item"><a href="profile.php">Tài khoản</a></li>
                <li class="breadcrumb-item"><a href="lichsudonhang.php">Lịch sử đơn hàng</a></li>
                <li class="breadcrumb-item active">Đơn hàng #<?php echo $order_id; ?></li>
            </ol>
        </nav>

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

        <!-- Header Section -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <div>
                <a href="lichsudonhang.php" class="btn btn-outline-secondary btn-sm mb-2">
                    <i class="fas fa-arrow-left me-1"></i> Quay lại danh sách đơn hàng
                </a>
                <h1 class="h3 mb-1">Chi tiết đơn hàng</h1>
                <p class="text-muted mb-0">Mã đơn hàng: <strong>#<?php echo $order_id; ?></strong></p>
            </div>
            <div class="btn-group action-buttons">
                <button class="btn btn-outline-primary" onclick="window.print()">
                    <i class="fas fa-print me-2"></i> In đơn hàng
                </button>
                <?php if ($order['status'] == 'pending'): ?>
                <form method="post" class="d-inline">
                    <button type="submit" name="cancel_order" class="btn btn-outline-danger" 
                            onclick="return confirm('Bạn có chắc muốn hủy đơn hàng #<?php echo $order_id; ?>?')">
                        <i class="fas fa-times me-2"></i> Hủy đơn hàng
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <!-- Left Column - Main Content -->
            <div class="col-lg-8">
                <!-- Order Status Card -->
                <div class="card order-header">
                    <div class="card-body">
                        <div class="row align-items-center text-white">
                            <div class="col-md-7">
                                <h3 class="mb-2">Đơn hàng #<?php echo $order_id; ?></h3>
                                <p class="mb-0 opacity-75">
                                    <i class="fas fa-clock me-1"></i>
                                    Đặt lúc <?php echo date('H:i \\n\\gà\\y d/m/Y', strtotime($order['created_at'])); ?>
                                </p>
                            </div>
                            <div class="col-md-5 text-md-end">
                                <span class="badge status-badge <?php echo getStatusBadge($order['status']); ?> fs-6 mb-2">
                                    <?php echo getStatusText($order['status']); ?>
                                </span>
                                <h2 class="mb-0"><?php echo formatPrice($order['total_amount']); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Progress Tracker -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Tiến trình đơn hàng</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        // Xác định tiến độ dựa trên trạng thái
                        $progress = 0;
                        $steps = [
                            'pending' => 25,
                            'confirmed' => 50,
                            'shipping' => 75,
                            'completed' => 100,
                            'cancelled' => 0
                        ];
                        $progress = $steps[$order['status']] ?? 0;
                        ?>
                        
                        <div class="progress-tracker">
                            <div class="progress-bar" style="width: <?php echo $progress; ?>%"></div>
                            
                            <div class="tracker-step <?php echo in_array($order['status'], ['pending', 'confirmed', 'shipping', 'completed']) ? 'completed' : ''; ?> <?php echo $order['status'] == 'pending' ? 'active' : ''; ?>">
                                <div class="step-icon">
                                    <i class="fas fa-receipt"></i>
                                </div>
                                <div class="step-label">Đã đặt hàng</div>
                            </div>
                            
                            <div class="tracker-step <?php echo in_array($order['status'], ['confirmed', 'shipping', 'completed']) ? 'completed' : ''; ?> <?php echo $order['status'] == 'confirmed' ? 'active' : ''; ?>">
                                <div class="step-icon">
                                    <i class="fas fa-check"></i>
                                </div>
                                <div class="step-label">Xác nhận</div>
                            </div>
                            
                            <div class="tracker-step <?php echo in_array($order['status'], ['shipping', 'completed']) ? 'completed' : ''; ?> <?php echo $order['status'] == 'shipping' ? 'active' : ''; ?>">
                                <div class="step-icon">
                                    <i class="fas fa-shipping-fast"></i>
                                </div>
                                <div class="step-label">Đang giao</div>
                            </div>
                            
                            <div class="tracker-step <?php echo $order['status'] == 'completed' ? 'completed active' : ''; ?>">
                                <div class="step-icon">
                                    <i class="fas fa-box-open"></i>
                                </div>
                                <div class="step-label">Hoàn thành</div>
                            </div>
                        </div>

                        <!-- Order Timeline -->
                        <div class="order-timeline mt-4">
                            <div class="timeline-event completed">
                                <small class="text-muted"><?php echo date('H:i d/m/Y', strtotime($order['created_at'])); ?></small>
                                <div class="fw-bold text-success">Đơn hàng được đặt thành công</div>
                                <small class="text-muted">Hệ thống đã nhận được đơn hàng của bạn và đang chờ xác nhận từ cửa hàng</small>
                            </div>
                            
                            <?php if (in_array($order['status'], ['confirmed', 'shipping', 'completed'])): ?>
                            <div class="timeline-event completed">
                                <small class="text-muted"><?php echo date('H:i d/m/Y', strtotime($order['updated_at'])); ?></small>
                                <div class="fw-bold text-info">Đơn hàng đã được xác nhận</div>
                                <small class="text-muted">Cửa hàng đã xác nhận đơn hàng của bạn và đang chuẩn bị hàng</small>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (in_array($order['status'], ['shipping', 'completed'])): ?>
                            <div class="timeline-event <?php echo $order['status'] == 'shipping' ? 'active' : 'completed'; ?>">
                                <small class="text-muted"><?php echo date('H:i d/m/Y', strtotime($order['updated_at'])); ?></small>
                                <div class="fw-bold text-primary">Đơn hàng đang được vận chuyển</div>
                                <small class="text-muted">Đơn hàng đang trên đường giao đến bạn. Dự kiến giao trong 2-3 ngày</small>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($order['status'] == 'completed'): ?>
                            <div class="timeline-event completed">
                                <small class="text-muted"><?php echo date('H:i d/m/Y', strtotime($order['updated_at'])); ?></small>
                                <div class="fw-bold text-success">Giao hàng thành công</div>
                                <small class="text-muted">Đơn hàng đã được giao thành công. Cảm ơn bạn đã mua sắm!</small>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($order['status'] == 'cancelled'): ?>
                            <div class="timeline-event">
                                <small class="text-muted"><?php echo date('H:i d/m/Y', strtotime($order['updated_at'])); ?></small>
                                <div class="fw-bold text-danger">Đơn hàng đã bị hủy</div>
                                <small class="text-muted">Đơn hàng đã được hủy theo yêu cầu của bạn</small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Sản phẩm đã đặt</h5>
                        <span class="badge bg-primary"><?php echo $total_quantity; ?> sản phẩm</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="80" class="text-center">Hình ảnh</th>
                                        <th>Sản phẩm</th>
                                        <th width="120" class="text-center">Đơn giá</th>
                                        <th width="100" class="text-center">Số lượng</th>
                                        <th width="140" class="text-end">Thành tiền</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($order_items)): ?>
                                        <?php foreach ($order_items as $item): ?>
                                            <tr>
                                                <td class="text-center">
                                                    <img src="<?php echo $item['image_url'] ?: 'https://via.placeholder.com/80?text=No+Image'; ?>" 
                                                         class="product-img" 
                                                         alt="<?php echo htmlspecialchars($item['product_name']); ?>"
                                                         onerror="this.src='https://via.placeholder.com/80?text=No+Image'">
                                                </td>
                                                <td>
                                                    <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                                                    <small class="text-muted">Mã SP: <?php echo $item['product_id']; ?></small>
                                                    <?php if (!empty($item['product_variant'])): ?>
                                                        <br>
                                                        <small class="text-muted">Phân loại: <?php echo htmlspecialchars($item['product_variant']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <span class="fw-semibold"><?php echo formatPrice($item['product_price']); ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-secondary"><?php echo $item['quantity']; ?></span>
                                                </td>
                                                <td class="text-end">
                                                    <strong class="text-success"><?php echo formatPrice($item['product_price'] * $item['quantity']); ?></strong>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4">
                                                <i class="fas fa-box fa-3x text-muted mb-3"></i>
                                                <p class="text-muted mb-0">Không có sản phẩm nào trong đơn hàng</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="4" class="text-end fw-bold">Tổng tiền hàng:</td>
                                        <td class="text-end fw-bold text-success"><?php echo formatPrice($order['total_amount']); ?></td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-end">Phí vận chuyển:</td>
                                        <td class="text-end text-success">Miễn phí</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-end">Giảm giá:</td>
                                        <td class="text-end text-danger">0đ</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="text-end fw-bold fs-5">Tổng thanh toán:</td>
                                        <td class="text-end fw-bold fs-5 text-success"><?php echo formatPrice($order['total_amount']); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Sidebar -->
            <div class="col-lg-4">
                <!-- Customer Information -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Thông tin khách hàng</h5>
                    </div>
                    <div class="card-body">
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-user"></i>
                            </div>
                            <div>
                                <strong><?php echo htmlspecialchars($order['full_name']); ?></strong>
                                <br>
                                <small class="text-muted">@<?php echo htmlspecialchars($current_user['username']); ?></small>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div>
                                <div><?php echo htmlspecialchars($order['phone']); ?></div>
                                <small class="text-muted">Số điện thoại nhận hàng</small>
                            </div>
                        </div>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div>
                                <div><?php echo htmlspecialchars($order['email']); ?></div>
                                <small class="text-muted">Email nhận thông báo</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Địa chỉ giao hàng</h5>
                    </div>
                    <div class="card-body">
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div>
                                <strong>Địa chỉ nhận hàng</strong>
                                <p class="text-muted mb-0 mt-1">
                                    <?php echo nl2br(htmlspecialchars($order['address'])); ?>
                                </p>
                                <small class="text-muted mt-1 d-block">
                                    <i class="fas fa-city me-1"></i>
                                    <?php echo htmlspecialchars($order['district']); ?>, 
                                    <?php echo htmlspecialchars($order['city']); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="card summary-card">
                    <div class="card-body">
                        <h5 class="mb-3">Thông tin thanh toán</h5>
                        
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="<?php echo getPaymentMethodIcon($order['payment_method']); ?>"></i>
                            </div>
                            <div>
                                <strong>Phương thức thanh toán</strong>
                                <div class="text-muted mt-1">
                                    <?php echo getPaymentMethodText($order['payment_method']); ?>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($order['notes']): ?>
                        <div class="info-item mt-3">
                            <div class="info-icon">
                                <i class="fas fa-sticky-note"></i>
                            </div>
                            <div>
                                <strong>Ghi chú đơn hàng</strong>
                                <div class="text-muted mt-1">
                                    <?php echo nl2br(htmlspecialchars($order['notes'])); ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mt-4 p-3 bg-white rounded">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Tổng tiền hàng:</span>
                                <span class="fw-semibold"><?php echo formatPrice($order['total_amount']); ?></span>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span>Phí vận chuyển:</span>
                                <span class="text-success">Miễn phí</span>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-2">
                                <span>Giảm giá:</span>
                                <span class="text-danger">0đ</span>
                            </div>
                            
                            <hr>
                            
                            <div class="d-flex justify-content-between">
                                <strong class="fs-5">Tổng thanh toán:</strong>
                                <strong class="text-success fs-5"><?php echo formatPrice($order['total_amount']); ?></strong>
                            </div>
                        </div>
                        
                        <div class="text-center mt-4">
                            <small class="text-muted">
                                <i class="fas fa-question-circle me-1"></i>
                                Cần hỗ trợ? <a href="lienhe.php" class="text-primary">Liên hệ chúng tôi</a>
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card no-print">
                    <div class="card-header">
                        <h5 class="mb-0">Thao tác nhanh</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="lichsudonhang.php" class="btn btn-outline-primary">
                                <i class="fas fa-list me-2"></i>Xem tất cả đơn hàng
                            </a>
                            <a href="trang-chu.php" class="btn btn-outline-success">
                                <i class="fas fa-shopping-cart me-2"></i>Tiếp tục mua sắm
                            </a>
                            <?php if ($order['status'] == 'completed'): ?>
                                <button class="btn btn-outline-info">
                                    <i class="fas fa-star me-2"></i>Đánh giá sản phẩm
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4 no-print">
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

        // Xử lý responsive cho progress tracker
        function handleProgressTrackerResponsive() {
            const progressTracker = document.querySelector('.progress-tracker');
            if (window.innerWidth <= 768) {
                progressTracker.classList.add('mobile-view');
            } else {
                progressTracker.classList.remove('mobile-view');
            }
        }

        // Chạy khi load và resize
        window.addEventListener('load', handleProgressTrackerResponsive);
        window.addEventListener('resize', handleProgressTrackerResponsive);

        // Thêm hiệu ứng cho timeline events
        document.addEventListener('DOMContentLoaded', function() {
            const timelineEvents = document.querySelectorAll('.timeline-event');
            timelineEvents.forEach((event, index) => {
                event.style.opacity = '0';
                event.style.transform = 'translateX(-20px)';
                
                setTimeout(() => {
                    event.style.transition = 'all 0.5s ease';
                    event.style.opacity = '1';
                    event.style.transform = 'translateX(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>
<?php
// Đóng kết nối
$conn->close();
?>
[file content end]
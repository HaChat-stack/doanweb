<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'ketnoi.php';

// Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: dangnhap.php");
    exit();
}

// Lấy thông tin người dùng - SỬA LẠI THEO CẤU TRÚC DATABASE THỰC TẾ
$user_id = $_SESSION['user_id'];
$user_query = $conn->prepare("SELECT user_id, username, email, first_name, last_name, phone, created_at FROM Users WHERE user_id = ?");
$user_query->bind_param("i", $user_id);
$user_query->execute();
$user_result = $user_query->get_result();
$current_user = $user_result->fetch_assoc();

if (!$current_user) {
    session_destroy();
    header("Location: dangnhap.php");
    exit();
}

// Đếm số đơn hàng
$order_count_sql = "SELECT COUNT(*) as order_count FROM Orders WHERE user_id = ?";
$order_count_stmt = $conn->prepare($order_count_sql);
$order_count_stmt->bind_param("i", $user_id);
$order_count_stmt->execute();
$order_count_result = $order_count_stmt->get_result();
$order_count = $order_count_result->fetch_assoc()['order_count'];
$order_count_stmt->close();

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân - ShopOnline</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 30px;
            text-align: center;
        }
        
        .avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 4px solid white;
            margin: 0 auto 15px;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }
        
        .stat-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        
        .nav-pills .nav-link {
            border-radius: 8px;
            margin-bottom: 8px;
            padding: 12px 20px;
            color: #333;
            text-decoration: none;
        }
        
        .nav-pills .nav-link.active,
        .nav-pills .nav-link:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .info-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid #4CAF50;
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
                <li class="breadcrumb-item active">Hồ sơ cá nhân</li>
            </ol>
        </nav>

        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-4 mb-4">
                <div class="card profile-card">
                    <div class="profile-header">
                        <div class="avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <h4 class="mb-2"><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?></h4>
                        <p class="mb-0 opacity-75">@<?php echo htmlspecialchars($current_user['username']); ?></p>
                    </div>
                    <div class="card-body">
                        <div class="nav flex-column nav-pills" id="v-pills-tab" role="tablist">
                            <a class="nav-link active" href="profile.php">
                                <i class="fas fa-user-circle me-2"></i>Thông tin cá nhân
                            </a>
                            <a class="nav-link" href="lichsudonhang.php">
                                <i class="fas fa-history me-2"></i>Lịch sử đơn hàng
                            </a>
                            <a class="nav-link" href="#">
                                <i class="fas fa-heart me-2"></i>Sản phẩm yêu thích
                            </a>
                            <a class="nav-link" href="#">
                                <i class="fas fa-lock me-2"></i>Đổi mật khẩu
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Stats -->
                <div class="card stat-card mt-4">
                    <div class="card-body text-center">
                        <div class="stat-icon bg-primary text-white mx-auto">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                        <h3 class="text-primary"><?php echo $order_count; ?></h3>
                        <p class="text-muted mb-0">Đơn hàng</p>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-8">
                <div class="card profile-card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>Thông tin cá nhân</h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <div class="info-item">
                            <small class="text-muted">Họ và tên đệm</small>
                            <div class="fw-bold fs-6"><?php echo htmlspecialchars($current_user['first_name']); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <small class="text-muted">Tên</small>
                            <div class="fw-bold fs-6"><?php echo htmlspecialchars($current_user['last_name']); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <small class="text-muted">Tên đăng nhập</small>
                            <div class="fw-bold fs-6">@<?php echo htmlspecialchars($current_user['username']); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <small class="text-muted">Email</small>
                            <div class="fw-bold fs-6"><?php echo htmlspecialchars($current_user['email']); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <small class="text-muted">Số điện thoại</small>
                            <div class="fw-bold fs-6"><?php echo htmlspecialchars($current_user['phone'] ?: 'Chưa cập nhật'); ?></div>
                        </div>
                        
                        <div class="info-item">
                            <small class="text-muted">Thành viên từ</small>
                            <div class="fw-bold fs-6"><?php echo date('d/m/Y', strtotime($current_user['created_at'])); ?></div>
                        </div>
                        
                        <div class="d-flex gap-2 mt-4">
                            <a href="edit_profile.php" class="btn btn-primary">
                                <i class="fas fa-edit me-2"></i>Chỉnh sửa thông tin
                            </a>
                            <a href="lichsudonhang.php" class="btn btn-outline-primary">
                                <i class="fas fa-history me-2"></i>Xem đơn hàng
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Thông tin bổ sung (nếu cần) -->
                <div class="card profile-card mt-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Thông tin bổ sung</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h6><i class="fas fa-exclamation-circle me-2"></i>Lưu ý</h6>
                            <p class="mb-0">Để cập nhật địa chỉ giao hàng, vui lòng thêm địa chỉ khi đặt hàng. Thông tin địa chỉ sẽ được lưu trong từng đơn hàng cụ thể.</p>
                        </div>
                    </div>
                </div>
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
</body>
</html>

<?php
session_start();
require_once 'ketnoi.php';

// Kiểm tra xem có thông tin đơn hàng thành công không
if (!isset($_SESSION['order_success']) || !$_SESSION['order_success']) {
    header('Location: trang-chu.php');
    exit();
}

// Lấy thông tin đơn hàng từ session
$order_id = $_SESSION['order_id'] ?? '';
$order_total = $_SESSION['order_total'] ?? 0;
$customer_name = $_SESSION['customer_name'] ?? '';

// Lấy thông tin user nếu đã đăng nhập
$user_id = $_SESSION['user_id'] ?? null;
if ($user_id) {
    $user_query = $conn->prepare("SELECT username, email, first_name, last_name FROM Users WHERE user_id = ?");
    $user_query->bind_param("i", $user_id);
    $user_query->execute();
    $user_result = $user_query->get_result();
    $current_user = $user_result->fetch_assoc();
}

// Lấy thông tin chi tiết đơn hàng từ database
if ($order_id) {
    $order_query = $conn->prepare("
        SELECT o.*, COUNT(oi.order_item_id) as item_count 
        FROM Orders o 
        LEFT JOIN Order_Items oi ON o.order_id = oi.order_id 
        WHERE o.order_id = ? 
        GROUP BY o.order_id
    ");
    $order_query->bind_param("i", $order_id);
    $order_query->execute();
    $order_result = $order_query->get_result();
    $order_details = $order_result->fetch_assoc();
}

// Xóa session đơn hàng sau khi hiển thị
unset($_SESSION['order_success']);
unset($_SESSION['order_id']);
unset($_SESSION['order_total']);
unset($_SESSION['customer_name']);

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
    <title>Cảm ơn bạn đã đặt hàng - ShopOnline</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #3498db;
            --success: #27ae60;
            --warning: #f39c12;
            --danger: #e74c3c;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .thank-you-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .success-header {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            padding: 40px 30px;
            text-align: center;
            position: relative;
        }
        
        .success-icon {
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.5rem;
            color: #27ae60;
            box-shadow: 0 10px 20px rgba(39, 174, 96, 0.3);
        }
        
        .order-details {
            padding: 30px;
            background: #f8f9fa;
        }
        
        .detail-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border-left: 4px solid var(--primary);
        }
        
        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f1f1f1;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #666;
            font-weight: 500;
        }
        
        .info-value {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .order-id {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .next-steps {
            background: white;
            padding: 30px;
        }
        
        .step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .step-content h5 {
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .step-content p {
            color: #666;
            margin: 0;
        }
        
        .action-buttons {
            padding: 30px;
            background: #f8f9fa;
            text-align: center;
        }
        
        .btn-custom {
            border-radius: 25px;
            padding: 12px 30px;
            font-weight: 600;
            margin: 0 10px;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }
        
        .btn-success-custom {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background: #ffd700;
            border-radius: 50%;
            animation: confetti-fall 3s ease-in-out infinite;
        }
        
        @keyframes confetti-fall {
            0% {
                transform: translateY(-100px) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(500px) rotate(360deg);
                opacity: 0;
            }
        }
        
        .pulse {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
            100% {
                transform: scale(1);
            }
        }
        
        @media (max-width: 768px) {
            body {
                padding: 20px 0;
            }
            
            .thank-you-card {
                margin: 0 15px;
            }
            
            .btn-custom {
                display: block;
                width: 100%;
                margin: 10px 0;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="thank-you-card">
            <!-- Header Success -->
            <div class="success-header">
                <!-- Confetti Effect -->
                <div class="confetti" style="left: 10%; animation-delay: 0s;"></div>
                <div class="confetti" style="left: 20%; animation-delay: 0.5s;"></div>
                <div class="confetti" style="left: 30%; animation-delay: 1s;"></div>
                <div class="confetti" style="left: 40%; animation-delay: 1.5s;"></div>
                <div class="confetti" style="left: 50%; animation-delay: 2s;"></div>
                <div class="confetti" style="left: 60%; animation-delay: 2.5s;"></div>
                <div class="confetti" style="left: 70%; animation-delay: 0.2s;"></div>
                <div class="confetti" style="left: 80%; animation-delay: 0.7s;"></div>
                <div class="confetti" style="left: 90%; animation-delay: 1.2s;"></div>
                
                <div class="success-icon pulse">
                    <i class="fas fa-check"></i>
                </div>
                <h1 class="display-5 fw-bold mb-3">Đặt hàng thành công!</h1>
                <p class="lead mb-0">Cảm ơn bạn đã tin tưởng và mua sắm tại ShopOnline</p>
            </div>
            
            <!-- Order Details -->
            <div class="order-details">
                <div class="detail-card">
                    <h4 class="mb-4"><i class="fas fa-receipt me-2"></i>Thông tin đơn hàng</h4>
                    
                    <div class="info-item">
                        <span class="info-label">Mã đơn hàng:</span>
                        <span class="order-id">#<?php echo $order_id; ?></span>
                    </div>
                    
                    <?php if ($customer_name): ?>
                    <div class="info-item">
                        <span class="info-label">Khách hàng:</span>
                        <span class="info-value"><?php echo htmlspecialchars($customer_name); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($order_details['item_count'])): ?>
                    <div class="info-item">
                        <span class="info-label">Số lượng sản phẩm:</span>
                        <span class="info-value"><?php echo $order_details['item_count']; ?> sản phẩm</span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="info-item">
                        <span class="info-label">Tổng thanh toán:</span>
                        <span class="info-value fw-bold text-success fs-5"><?php echo formatPrice($order_total); ?></span>
                    </div>
                    
                    <?php if (isset($order_details['payment_method'])): ?>
                    <div class="info-item">
                        <span class="info-label">Phương thức thanh toán:</span>
                        <span class="info-value">
                            <?php 
                            $payment_methods = [
                                'cod' => 'Thanh toán khi nhận hàng (COD)',
                                'banking' => 'Chuyển khoản ngân hàng',
                                'momo' => 'Ví MoMo'
                            ];
                            echo $payment_methods[$order_details['payment_method']] ?? 'Không xác định';
                            ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (isset($order_details['created_at'])): ?>
                    <div class="info-item">
                        <span class="info-label">Thời gian đặt hàng:</span>
                        <span class="info-value"><?php echo date('H:i \\n\\gà\\y d/m/Y', strtotime($order_details['created_at'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Next Steps -->
            <div class="next-steps">
                <h4 class="mb-4"><i class="fas fa-list-alt me-2"></i>Những việc tiếp theo</h4>
                
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-content">
                        <h5>Xác nhận đơn hàng</h5>
                        <p>Chúng tôi sẽ liên hệ với bạn trong vòng 24 giờ để xác nhận đơn hàng và thông tin giao hàng.</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-content">
                        <h5>Chuẩn bị & giao hàng</h5>
                        <p>Đơn hàng sẽ được chuẩn bị và giao đến bạn trong vòng 2-3 ngày làm việc.</p>
                    </div>
                </div>
                
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-content">
                        <h5>Nhận hàng & thanh toán</h5>
                        <p>Kiểm tra hàng hóa và thanh toán khi nhận được đơn hàng (nếu chọn COD).</p>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <a href="trang-chu.php" class="btn btn-success-custom btn-custom w-100">
                            <i class="fas fa-shopping-bag me-2"></i>Tiếp tục mua sắm
                        </a>
                    </div>
                    <div class="col-md-6 mb-3">
                        <?php if ($user_id): ?>
                            <a href="chitietdonhang_user.php?order_id=<?php echo $order_id; ?>" class="btn btn-primary-custom btn-custom w-100">
                                <i class="fas fa-eye me-2"></i>Xem chi tiết đơn hàng
                            </a>
                        <?php else: ?>
                            <a href="dangnhap.php" class="btn btn-primary-custom btn-custom w-100">
                                <i class="fas fa-sign-in-alt me-2"></i>Đăng nhập để theo dõi đơn hàng
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if (!$user_id): ?>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Đăng nhập để dễ dàng theo dõi trạng thái đơn hàng và lịch sử mua sắm
                    </small>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Support Info -->
            <div class="bg-light py-3 text-center">
                <small class="text-muted">
                    <i class="fas fa-headset me-1"></i>
                    Cần hỗ trợ? Gọi ngay <strong>1900 1234</strong> hoặc 
                    <a href="lienhe.php" class="text-primary">Liên hệ chúng tôi</a>
                </small>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Thêm hiệu ứng confetti
        function createConfetti() {
            const header = document.querySelector('.success-header');
            for (let i = 0; i < 15; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + '%';
                confetti.style.animationDelay = Math.random() * 3 + 's';
                confetti.style.background = getRandomColor();
                header.appendChild(confetti);
            }
        }
        
        function getRandomColor() {
            const colors = ['#ffd700', '#ff6b6b', '#48dbfb', '#1dd1a1', '#f368e0', '#ff9ff3'];
            return colors[Math.floor(Math.random() * colors.length)];
        }
        
        // Tạo confetti khi trang load
        document.addEventListener('DOMContentLoaded', function() {
            createConfetti();
            
            // Hiệu ứng typewriter cho tiêu đề
            const title = document.querySelector('.success-header h1');
            const text = title.textContent;
            title.textContent = '';
            let i = 0;
            
            function typeWriter() {
                if (i < text.length) {
                    title.textContent += text.charAt(i);
                    i++;
                    setTimeout(typeWriter, 100);
                }
            }
            
            setTimeout(typeWriter, 1000);
        });
        
        // Lưu thông tin đơn hàng vào localStorage để backup
        const orderData = {
            id: '<?php echo $order_id; ?>',
            total: '<?php echo $order_total; ?>',
            timestamp: new Date().getTime()
        };
        localStorage.setItem('lastOrder', JSON.stringify(orderData));
    </script>
</body>
</html>
<?php
// Đóng kết nối database
if (isset($conn)) {
    $conn->close();
}
?>
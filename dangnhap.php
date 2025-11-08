<?php
session_start();
// Nếu đã đăng nhập, chuyển hướng về trang chủ
if (isset($_SESSION['da_dang_nhap']) && $_SESSION['da_dang_nhap'] === true) {
    header('Location: trang-chu.php');
    exit();
}

$page_title = "Đăng Nhập";
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - ShopOnline</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }

        .login-box {
            background: white;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .login-box:hover {
            transform: translateY(-5px);
        }

        .login-box h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: 600;
        }

        .nhap-lieu {
            margin-bottom: 20px;
        }

        .nhap-lieu label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }

        .nhap-lieu input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s ease;
        }

        .nhap-lieu input:focus {
            outline: none;
            border-color: #667eea;
        }

        .nut-dang-nhap {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .nut-dang-nhap:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .chuyen-trang {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }

        .chuyen-trang a {
            color: #667eea;
            text-decoration: none;
            font-weight: 500;
        }

        .chuyen-trang a:hover {
            text-decoration: underline;
        }

        .thong-bao-loi {
            background: #fee;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 12px;
            border-radius: 8px;
            margin-top: 20px;
            text-align: center;
        }

        .thong-bao-thanh-cong {
            background: #e8f5e8;
            border: 1px solid #c3e6cb;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-top: 20px;
            text-align: center;
        }

        .logo {
            text-align: center;
            margin-bottom: 20px;
        }

        .logo i {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 10px;
        }

        .logo h2 {
            color: #333;
            font-size: 20px;
        }

        .quen-mat-khau {
            text-align: center;
            margin-top: 15px;
        }

        .quen-mat-khau a {
            color: #666;
            text-decoration: none;
            font-size: 14px;
        }

        .quen-mat-khau a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-box">
            <div class="logo">
                <i class="fas fa-shopping-bag"></i>
                <h2>ShopOnline</h2>
            </div>
            
            <h1>ĐĂNG NHẬP HỆ THỐNG</h1>
            
            <?php if(isset($_GET['dangky']) && $_GET['dangky'] == 'thanhcong'): ?>
                <div class="thong-bao-thanh-cong">
                    <i class="fas fa-check-circle"></i> Đăng ký thành công! Vui lòng đăng nhập.
                </div>
            <?php endif; ?>
            
            <form action="xu-ly-dang-nhap.php" method="POST">
                <div class="nhap-lieu">
                    <label for="username">
                        <i class="fas fa-user"></i> Tên đăng nhập:
                    </label>
                    <input type="text" id="username" name="username" placeholder="Nhập tên đăng nhập" required
                           value="<?php echo isset($_GET['username']) ? htmlspecialchars($_GET['username']) : ''; ?>">
                </div>
                
                <div class="nhap-lieu">
                    <label for="password">
                        <i class="fas fa-lock"></i> Mật khẩu:
                    </label>
                    <input type="password" id="password" name="password" placeholder="Nhập mật khẩu" required>
                </div>
                
                <button type="submit" class="nut-dang-nhap">
                    <i class="fas fa-sign-in-alt"></i> Đăng Nhập
                </button>
            </form>
            
            <div class="quen-mat-khau">
                <a href="quen-mat-khau.php">Quên mật khẩu?</a>
            </div>
            
            <div class="chuyen-trang">
                Chưa có tài khoản? <a href="dangky.php">Đăng ký ngay</a>
            </div>
            
            <?php if(isset($_GET['loi'])): ?>
                <div class="thong-bao-loi">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($_GET['loi']); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Focus vào ô username khi trang load
        document.getElementById('username').focus();

        // Hiển thị/ẩn mật khẩu (có thể thêm nút toggle sau)
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            // Có thể thêm nút toggle mật khẩu ở đây
        });
    </script>
</body>
</html>
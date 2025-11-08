<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Ký - ShopOnline</title>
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
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 500px;
        }

        .register-box {
            background: white;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .register-box:hover {
            transform: translateY(-5px);
        }

        .register-box h1 {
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

        .form-row {
            display: flex;
            gap: 15px;
        }

        .form-row .nhap-lieu {
            flex: 1;
        }

        .nut-dang-ky {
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
            margin-top: 10px;
        }

        .nut-dang-ky:hover {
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

        .required::after {
            content: " *";
            color: #e74c3c;
        }

        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .container {
                padding: 10px;
            }
            
            .register-box {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-box">
            <div class="logo">
                <i class="fas fa-shopping-bag"></i>
                <h2>ShopOnline</h2>
            </div>
            
            <h1>ĐĂNG KÝ TÀI KHOẢN</h1>
            
            <?php if(isset($_GET['loi'])): ?>
                <div class="thong-bao-loi">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($_GET['loi']); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="xulydangki.php">
                <div class="form-row">
                    <div class="nhap-lieu">
                        <label for="first_name" class="required">Họ:</label>
                        <input type="text" id="first_name" name="first_name" placeholder="Nhập họ" 
                               value="<?php echo isset($_GET['first_name']) ? htmlspecialchars($_GET['first_name']) : ''; ?>" required>
                    </div>
                    
                    <div class="nhap-lieu">
                        <label for="last_name" class="required">Tên:</label>
                        <input type="text" id="last_name" name="last_name" placeholder="Nhập tên" 
                               value="<?php echo isset($_GET['last_name']) ? htmlspecialchars($_GET['last_name']) : ''; ?>" required>
                    </div>
                </div>
                
                <div class="nhap-lieu">
                    <label for="username" class="required">Tên đăng nhập:</label>
                    <input type="text" id="username" name="username" placeholder="Nhập tên đăng nhập" 
                           value="<?php echo isset($_GET['username']) ? htmlspecialchars($_GET['username']) : ''; ?>" required>
                </div>
                
                <div class="nhap-lieu">
                    <label for="email" class="required">Email:</label>
                    <input type="email" id="email" name="email" placeholder="Nhập email" 
                           value="<?php echo isset($_GET['email']) ? htmlspecialchars($_GET['email']) : ''; ?>" required>
                </div>
                
                <div class="nhap-lieu">
                    <label for="phone">Số điện thoại:</label>
                    <input type="tel" id="phone" name="phone" placeholder="Nhập số điện thoại" 
                           value="<?php echo isset($_GET['phone']) ? htmlspecialchars($_GET['phone']) : ''; ?>">
                </div>
                
                <div class="nhap-lieu">
                    <label for="password" class="required">Mật khẩu:</label>
                    <input type="password" id="password" name="password" placeholder="Nhập mật khẩu (ít nhất 6 ký tự)" required>
                </div>
                
                <div class="nhap-lieu">
                    <label for="confirm_password" class="required">Nhập lại mật khẩu:</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu" required>
                </div>
                
                <button type="submit" class="nut-dang-ky">
                    <i class="fas fa-user-plus"></i> Đăng Ký
                </button>
            </form>
            
            <div class="chuyen-trang">
                Đã có tài khoản? <a href="dangnhap.php">Đăng nhập ngay</a>
            </div>
        </div>
    </div>

    <script>
        // Focus vào ô first_name khi trang load
        document.getElementById('first_name').focus();

        // Kiểm tra mật khẩu khớp trước khi submit
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Mật khẩu nhập lại không khớp!');
                document.getElementById('confirm_password').focus();
            }
            
            if (password.length < 6) {
                e.preventDefault();
                alert('Mật khẩu phải có ít nhất 6 ký tự!');
                document.getElementById('password').focus();
            }
        });

        // Hiển thị/ẩn mật khẩu (có thể thêm nút toggle)
        const passwordInputs = document.querySelectorAll('input[type="password"]');
        passwordInputs.forEach(input => {
            const parent = input.parentElement;
            const toggleBtn = document.createElement('button');
            toggleBtn.type = 'button';
            toggleBtn.innerHTML = '<i class="fas fa-eye"></i>';
            toggleBtn.style.cssText = `
                position: absolute;
                right: 10px;
                top: 35px;
                background: none;
                border: none;
                cursor: pointer;
                color: #666;
            `;
            parent.style.position = 'relative';
            parent.appendChild(toggleBtn);
            
            toggleBtn.addEventListener('click', function() {
                const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                input.setAttribute('type', type);
                this.innerHTML = type === 'password' ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
            });
        });
    </script>
</body>
</html>
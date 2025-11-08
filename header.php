<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ShopOnline' : 'ShopOnline'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        /* CSS cho danh mục con */
        .sub-categories {
            display: none;
            position: absolute;
            left: 100%;
            top: 0;
            background: white;
            min-width: 200px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.15);
            border-radius: 0 8px 8px 8px;
            z-index: 1001;
        }

        .dropdown-menu li {
            position: relative;
        }

        .dropdown-menu li:hover .sub-categories {
            display: block;
        }

        .sub-categories a {
            padding: 12px 20px;
            border-bottom: 1px solid #f0f0f0;
            color: #333;
            text-decoration: none;
            display: block;
            transition: all 0.3s;
            font-size: 14px;
        }

        .sub-categories a:hover {
            background: #4CAF50;
            color: white;
        }

        .sub-categories a:last-child {
            border-bottom: none;
        }

        .has-submenu > a::after {
            content: "▸";
            float: right;
            margin-left: 10px;
            color: #666;
        }

        .dropdown-menu li:hover > a::after {
            color: white;
        }

        /* CSS cho dropdown user */
        .user-dropdown {
            position: relative;
            display: inline-block;
        }

        .user-dropdown-toggle {
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 4px;
            transition: background-color 0.3s;
            color: #333;
            text-decoration: none;
            border: none;
            background: none;
        }

        .user-dropdown-toggle:hover {
            background-color: rgba(0,0,0,0.1);
        }

        .user-dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            min-width: 200px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.15);
            border-radius: 8px;
            z-index: 1000;
            padding: 8px 0;
        }

        .user-dropdown:hover .user-dropdown-menu {
            display: block;
        }

        .user-dropdown-item {
            display: block;
            padding: 10px 16px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
            border-bottom: 1px solid #f0f0f0;
        }

        .user-dropdown-item:hover {
            background: #4CAF50;
            color: white;
            text-decoration: none;
        }

        .user-dropdown-item:last-child {
            border-bottom: none;
        }

        .user-dropdown-divider {
            height: 1px;
            background: #f0f0f0;
            margin: 8px 0;
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: #4CAF50;
        }

        .logo a {
            text-decoration: none;
            color: inherit;
        }

        .search-bar {
            display: flex;
            flex: 0 1 400px;
        }

        .search-bar input {
            flex: 1;
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 4px 0 0 4px;
            border-right: none;
        }

        .search-bar button {
            padding: 8px 15px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 0 4px 4px 0;
            cursor: pointer;
        }

        .user-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cart-count {
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            margin-left: 4px;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-top">
                <div class="logo">
                    <i class="fas fa-shopping-bag"></i>
                    <a href="trang-chu.php">ShopOnline</a>
                </div>
                <form class="search-bar" action="san-pham.php" method="GET">
                    <input type="text" name="q" placeholder="Tìm kiếm sản phẩm..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>
                <div class="user-actions">
                    <?php if(isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])): ?>
                        <div class="user-dropdown">
                            <button class="user-dropdown-toggle">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['first_name'] ?? $_SESSION['username']); ?>
                                <i class="fas fa-chevron-down ms-1" style="font-size: 12px;"></i>
                            </button>
                            <div class="user-dropdown-menu">
                                <a href="profile.php" class="user-dropdown-item">
                                    <i class="fas fa-user-circle me-2"></i>Hồ sơ cá nhân
                                </a>
                                <a href="lich-su-don-hang.php" class="user-dropdown-item">
                                    <i class="fas fa-history me-2"></i>Lịch sử đơn hàng
                                </a>
                                <div class="user-dropdown-divider"></div>
                                <?php if(isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true): ?>
                                    <a href="admin.php" class="user-dropdown-item">
                                        <i class="fas fa-cog me-2"></i>Trang quản trị
                                    </a>
                                <?php endif; ?>
                                <a href="dang-xuat.php" class="user-dropdown-item text-danger">
                                    <i class="fas fa-sign-out-alt me-2"></i>Đăng xuất
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="dang-nhap.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-user me-1"></i>Đăng nhập
                        </a>
                        <a href="dang-ky.php" class="btn btn-primary btn-sm ms-2">
                            <i class="fas fa-user-plus me-1"></i>Đăng ký
                        </a>
                    <?php endif; ?>
                    <a href="gio-hang.php" class="btn btn-outline-secondary btn-sm ms-2 position-relative">
                        <i class="fas fa-shopping-cart"></i>
                        <?php 
                        $cart_count = 0;
                        if(isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
                            $cart_count = count($_SESSION['cart']);
                        }
                        if($cart_count > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?php echo $cart_count; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </div>
        <nav class="navbar navbar-expand-lg navbar-light bg-light">
            <div class="container">
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="trang-chu.php">Trang chủ</a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="san-pham.php" data-bs-toggle="dropdown">
                                Sản phẩm
                            </a>
                            <ul class="dropdown-menu">
                                <?php
                                require 'ketnoi.php';
                                
                                // Lấy danh mục cha (parent_id IS NULL)
                                $sql = "SELECT * FROM Categories WHERE parent_id IS NULL AND status = 'active' ORDER BY sort_order ASC";
                                $result = $conn->query($sql);
                                
                                if ($result && $result->num_rows > 0) {
                                    while($row = $result->fetch_assoc()) {
                                        $category_id = $row['category_id'];
                                        $category_name = $row['name'];
                                        $category_slug = $row['slug'];
                                        
                                        echo '<li class="dropdown-submenu">';
                                        echo '<a class="dropdown-item dropdown-toggle" href="san-pham.php?danh_muc=' . urlencode($category_slug) . '">' . htmlspecialchars($category_name) . '</a>';
                                        
                                        // Lấy danh mục con
                                        $sub_sql = "SELECT * FROM Categories WHERE parent_id = ? AND status = 'active' ORDER BY sort_order ASC";
                                        $stmt = $conn->prepare($sub_sql);
                                        $stmt->bind_param("i", $category_id);
                                        $stmt->execute();
                                        $sub_result = $stmt->get_result();
                                        
                                        if ($sub_result->num_rows > 0) {
                                            echo '<ul class="dropdown-menu">';
                                            while($sub_row = $sub_result->fetch_assoc()) {
                                                echo '<li><a class="dropdown-item" href="san-pham.php?danh_muc=' . urlencode($category_slug) . '&danh_muc_con=' . urlencode($sub_row['slug']) . '">' . htmlspecialchars($sub_row['name']) . '</a></li>';
                                            }
                                            echo '</ul>';
                                        }
                                        $stmt->close();
                                        
                                        echo '</li>';
                                    }
                                } else {
                                    echo '<li><a class="dropdown-item" href="san-pham.php">Tất cả sản phẩm</a></li>';
                                }
                                
                                $conn->close();
                                ?>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="khuyen-mai.php">Khuyến mãi</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="tin-tuc.php">Tin tức</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="lien-he.php">Liên hệ</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <main class="container my-4">

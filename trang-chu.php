<?php
session_start();
// Hiển thị lỗi để debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['da_dang_nhap']) || $_SESSION['da_dang_nhap'] !== true) {
    header('Location: dangnhap.php');
    exit();
}

$page_title = "Trang chủ";
include 'header.php';

require 'ketnoi.php';

// Lấy thông tin user và quyền
$user_id = $_SESSION['user_id'] ?? 0;
$is_admin = false;
$current_user = null;

// Debug: kiểm tra session
echo "<!-- Debug: user_id = " . $user_id . " -->";

if ($user_id) {
    // Cách 1: Sử dụng hàm isAdmin
    $is_admin = isAdmin($conn, $user_id);
    
    // Cách 2: Truy vấn trực tiếp để debug - SỬA LẠI THEO CSDL MỚI
    $debug_sql = "SELECT user_id, username FROM Users WHERE user_id = ?";
    $debug_stmt = $conn->prepare($debug_sql);
    
    if ($debug_stmt) {
        $debug_stmt->bind_param("i", $user_id);
        $debug_stmt->execute();
        $debug_result = $debug_stmt->get_result();
        
        if ($debug_result->num_rows > 0) {
            $debug_user = $debug_result->fetch_assoc();
            echo "<!-- Debug: Tìm thấy user - Username: " . $debug_user['username'] . " -->";
        } else {
            echo "<!-- Debug: Không tìm thấy user với ID = " . $user_id . " -->";
        }
        $debug_stmt->close();
    } else {
        echo "<!-- Debug: Lỗi prepare statement -->";
    }
}

// Kiểm tra kết nối và query sản phẩm
echo "<!-- Debug: Kết nối CSDL " . ($conn ? 'thành công' : 'thất bại') . " -->";
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-content">
        <h1>Khám phá thế giới công nghệ</h1>
        <p>Những sản phẩm công nghệ mới nhất với giá tốt nhất</p>
        <div class="hero-buttons">
            <a href="san-pham.php" class="btn">Mua ngay</a>
            <?php if ($is_admin): ?>
                <a href="admin.php" class="btn btn-admin">Trang Quản Trị</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Thông báo chào mừng -->
<section class="welcome-section">
    <div class="container">
        <div class="welcome-message">
            <h2>Chào mừng, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h2>
            <p>
                <?php if ($is_admin): ?>
                    <span style="color: #e74c3c; font-weight: bold;">✓ Bạn đang đăng nhập với quyền QUẢN TRỊ VIÊN</span>
                <?php else: ?>
                    Cảm ơn bạn đã đăng nhập. Chúc bạn mua sắm vui vẻ!
                <?php endif; ?>
            </p>
        </div>
    </div>
</section>

<!-- Sản phẩm nổi bật -->
<section class="featured-products">
    <div class="section-header">
        <h2 class="section-title">Sản phẩm nổi bật</h2>
        <?php if ($is_admin): ?>
            <a href="themsanpham.php" class="btn btn-small">+ Thêm sản phẩm</a>
        <?php endif; ?>
    </div>
    <div class="product-grid">
        <?php
        // Kiểm tra và lấy sản phẩm nổi bật - SỬA LẠI THEO CSDL MỚI
        $sql = "SELECT p.product_id, p.name, p.description, p.price, p.image_url, p.stock, c.name as category_name 
                FROM Products p 
                JOIN Categories c ON p.category_id = c.category_id 
                WHERE p.featured = 1 
                LIMIT 8";
        
        echo "<!-- Debug: Query = " . htmlspecialchars($sql) . " -->";
        
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $image_url = !empty($row["image_url"]) ? htmlspecialchars($row["image_url"]) : 'images/default-product.jpg';
                $stock = isset($row["stock"]) ? $row["stock"] : 100;
                $is_out_of_stock = $stock <= 0;
                $stock_text = $is_out_of_stock ? '<span style="color: #e74c3c">● Hết hàng</span>' : '<span style="color: #4CAF50">● Còn ' . $stock . ' sản phẩm</span>';
                
                echo '
                <div class="product-card">
                    ' . ($is_admin ? '<div class="admin-badge">Quản trị</div>' : '') . '
                    <a href="chi-tiet-san-pham.php?id=' . $row["product_id"] . '">
                        <img src="' . $image_url . '" 
                             alt="' . htmlspecialchars($row["name"]) . '" 
                             class="product-image"
                             onerror="this.src=\'images/default-product.jpg\'">
                    </a>
                    <div class="product-info">
                        <h3 class="product-name">
                            <a href="chi-tiet-san-pham.php?id=' . $row["product_id"] . '">' . htmlspecialchars($row["name"]) . '</a>
                        </h3>
                        <p class="product-category">' . htmlspecialchars($row["category_name"]) . '</p>
                        <p class="product-description">' . htmlspecialchars(substr($row["description"], 0, 100)) . '...</p>
                        <div class="product-price">' . number_format($row["price"], 0, ',', '.') . ' ₫</div>
                        <div class="product-stock">' . $stock_text . '</div>
                        <div class="product-actions">
                            <button class="add-to-cart" onclick="addToCart(' . $row["product_id"] . ')" ' . ($is_out_of_stock ? 'disabled' : '') . '>
                                <i class="fas fa-shopping-cart"></i> ' . ($is_out_of_stock ? 'Hết hàng' : 'Thêm giỏ') . '
                            </button>
                            ' . ($is_admin ? '
                            <button class="btn-edit" onclick="editProduct(' . $row["product_id"] . ')" title="Sửa sản phẩm">
                                <i class="fas fa-edit"></i>
                            </button>
                            ' : '') . '
                            <button class="wishlist" onclick="toggleWishlist(' . $row["product_id"] . ')">
                                <i class="far fa-heart"></i>
                            </button>
                        </div>
                    </div>
                </div>';
            }
        } else {
            $error_msg = $conn->error ? "Lỗi: " . $conn->error : "Không có sản phẩm nổi bật";
            echo "<!-- Debug: " . $error_msg . " -->";
            echo "<div class='no-products' style='grid-column: 1 / -1; text-align: center; padding: 40px;'>
                    <i class='fas fa-box-open' style='font-size: 60px; color: #ddd; margin-bottom: 20px;'></i>
                    <h3>Không tìm thấy sản phẩm nổi bật</h3>
                    <p>" . $error_msg . "</p>
                    " . ($is_admin ? '<a href="them-san-pham.php" class="btn" style="margin-top: 15px;">Thêm sản phẩm</a>' : '') . "
                  </div>";
        }
        ?>
    </div>
</section>

<!-- Sản phẩm mới -->
<section class="new-products">
    <div class="section-header">
        <h2 class="section-title">Sản phẩm mới</h2>
        <?php if ($is_admin): ?>
            <a href="quan-ly-san-pham.php" class="btn btn-small">Quản lý sản phẩm</a>
        <?php endif; ?>
    </div>
    <div class="product-grid">
        <?php
        // Kiểm tra và lấy sản phẩm mới - SỬA LẠI THEO CSDL MỚI
        $sql = "SELECT p.product_id, p.name, p.description, p.price, p.image_url, p.stock, c.name as category_name 
                FROM Products p 
                JOIN Categories c ON p.category_id = c.category_id 
                ORDER BY p.created_at DESC 
                LIMIT 8";
        
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $image_url = !empty($row["image_url"]) ? htmlspecialchars($row["image_url"]) : 'images/default-product.jpg';
                $stock = isset($row["stock"]) ? $row["stock"] : 100;
                $is_out_of_stock = $stock <= 0;
                $stock_text = $is_out_of_stock ? '<span style="color: #e74c3c">● Hết hàng</span>' : '<span style="color: #4CAF50">● Còn ' . $stock . ' sản phẩm</span>';
                
                echo '
                <div class="product-card">
                    ' . ($is_admin ? '<div class="admin-badge">Quản trị</div>' : '') . '
                    <a href="chi-tiet-san-pham.php?id=' . $row["product_id"] . '">
                        <img src="' . $image_url . '" 
                             alt="' . htmlspecialchars($row["name"]) . '" 
                             class="product-image"
                             onerror="this.src=\'images/default-product.jpg\'">
                    </a>
                    <div class="product-info">
                        <h3 class="product-name">
                            <a href="chi-tiet-san-pham.php?id=' . $row["product_id"] . '">' . htmlspecialchars($row["name"]) . '</a>
                        </h3>
                        <p class="product-category">' . htmlspecialchars($row["category_name"]) . '</p>
                        <p class="product-description">' . htmlspecialchars(substr($row["description"], 0, 100)) . '...</p>
                        <div class="product-price">' . number_format($row["price"], 0, ',', '.') . ' ₫</div>
                        <div class="product-stock">' . $stock_text . '</div>
                        <div class="product-actions">
                            <button class="add-to-cart" onclick="addToCart(' . $row["product_id"] . ')" ' . ($is_out_of_stock ? 'disabled' : '') . '>
                                <i class="fas fa-shopping-cart"></i> ' . ($is_out_of_stock ? 'Hết hàng' : 'Thêm giỏ') . '
                            </button>
                            ' . ($is_admin ? '
                            <button class="btn-edit" onclick="editProduct(' . $row["product_id"] . ')" title="Sửa sản phẩm">
                                <i class="fas fa-edit"></i>
                            </button>
                            ' : '') . '
                            <button class="wishlist" onclick="toggleWishlist(' . $row["product_id"] . ')">
                                <i class="far fa-heart"></i>
                            </button>
                        </div>
                    </div>
                </div>';
            }
        } else {
            $error_msg = $conn->error ? "Lỗi: " . $conn->error : "Không có sản phẩm mới";
            echo "<div class='no-products' style='grid-column: 1 / -1; text-align: center; padding: 40px;'>
                    <i class='fas fa-search' style='font-size: 60px; color: #ddd; margin-bottom: 20px;'></i>
                    <h3>Không tìm thấy sản phẩm</h3>
                    <p>" . $error_msg . "</p>
                    " . ($is_admin ? '<a href="them-san-pham.php" class="btn" style="margin-top: 15px;">Thêm sản phẩm</a>' : '') . "
                  </div>";
        }
        
        // Đóng kết nối
        $conn->close();
        ?>
    </div>
</section>

<!-- Quick Admin Panel (chỉ hiện cho admin) -->
<?php if ($is_admin): ?>
<section class="quick-admin-panel">
    <div class="container">
        <h3 class="section-title">Quản Lý Nhanh</h3>
        <div class="admin-quick-links">
            <a href="quan-ly-san-pham.php" class="admin-quick-link">
                <i class="fas fa-box"></i>
                <span>Quản lý sản phẩm</span>
            </a>
            <a href="donhang.php" class="admin-quick-link">
                <i class="fas fa-shopping-cart"></i>
                <span>Quản lý đơn hàng</span>
            </a>
            
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CSS và JavaScript giữ nguyên như trước -->
<!-- ... -->


<script>
function addToCart(productId) {
    fetch('them-vao-gio-hang.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=1`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Đã thêm sản phẩm vào giỏ hàng!', 'success');
            if (document.querySelector('.cart-count')) {
                document.querySelector('.cart-count').textContent = data.cart_count;
            }
        } else {
            showNotification('Có lỗi xảy ra: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Có lỗi xảy ra khi thêm vào giỏ hàng', 'error');
    });
}

function editProduct(productId) {
    window.location.href = 'sua-san-pham.php?id=' + productId;
}

function toggleWishlist(productId) {
    const heart = event.target;
    if (heart.classList.contains('far')) {
        heart.classList.remove('far');
        heart.classList.add('fas');
        heart.style.color = '#e74c3c';
        showNotification('Đã thêm vào yêu thích', 'success');
    } else {
        heart.classList.remove('fas');
        heart.classList.add('far');
        heart.style.color = '';
        showNotification('Đã xóa khỏi yêu thích', 'info');
    }
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        background: ${type === 'success' ? '#4CAF50' : type === 'error' ? '#e74c3c' : '#3498db'};
        color: white;
        border-radius: 5px;
        z-index: 10000;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease;
    `;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Thêm CSS animation
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
`;
document.head.appendChild(style);
</script>

<style>
/* CSS cho các nút quản trị */
.hero-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
    flex-wrap: wrap;
    margin-top: 20px;
}

.btn-admin {
    background: linear-gradient(45deg, #e74c3c, #c0392b);
    border: none;
}

.btn-admin:hover {
    background: linear-gradient(45deg, #c0392b, #a93226);
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(231, 76, 60, 0.3);
}

.welcome-section {
    background: #f8f9fa;
    padding: 30px 0;
    margin: 40px 0;
    border-radius: 10px;
}

.welcome-message {
    text-align: center;
    max-width: 600px;
    margin: 0 auto;
}

.welcome-message h2 {
    color: #2c3e50;
    margin-bottom: 10px;
}

.welcome-message p {
    color: #7f8c8d;
    font-size: 16px;
    line-height: 1.6;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

.btn-small {
    padding: 8px 16px;
    font-size: 14px;
    background: #3498db;
}

.btn-small:hover {
    background: #2980b9;
}

.admin-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #e74c3c;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: bold;
    z-index: 2;
}

.product-card {
    position: relative;
}

.btn-edit {
    background: #3498db;
    border: none;
    color: white;
    padding: 8px 12px;
    border-radius: 4px;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-edit:hover {
    background: #2980b9;
}

.quick-admin-panel {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 40px 0;
    margin: 40px 0;
    border-radius: 15px;
    color: white;
}

.quick-admin-panel .section-title {
    color: white;
    text-align: center;
    margin-bottom: 30px;
}

.admin-quick-links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    max-width: 800px;
    margin: 0 auto;
}

.admin-quick-link {
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    padding: 20px;
    border-radius: 10px;
    text-align: center;
    color: white;
    text-decoration: none;
    transition: all 0.3s ease;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.admin-quick-link:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateY(-5px);
    text-decoration: none;
    color: white;
}

.admin-quick-link i {
    font-size: 2rem;
    margin-bottom: 10px;
    display: block;
}

.admin-quick-link span {
    font-weight: 500;
}

/* Responsive */
@media (max-width: 768px) {
    .hero-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .section-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .admin-quick-links {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 480px) {
    .admin-quick-links {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'footer.php'; ?>
<?php
session_start();
if (!isset($_SESSION['da_dang_nhap']) || $_SESSION['da_dang_nhap'] !== true) {
    header('Location: dangnhap.php');
    exit();
}

$page_title = "Sản phẩm";
include 'header.php';

require 'ketnoi.php';

// Xử lý filter
$category_slug = $_GET['danh_muc'] ?? '';
$sub_category_slug = $_GET['danh_muc_con'] ?? '';
$search = $_GET['q'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

// Kiểm tra quyền admin
$is_admin = false;
if (isset($_SESSION['user_id'])) {
    $is_admin = isAdmin($conn, $_SESSION['user_id']);
}

// Xây dựng query với JOIN bảng Categories
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM Products p 
        JOIN Categories c ON p.category_id = c.category_id 
        WHERE p.stock > 0"; // Chỉ hiển thị sản phẩm còn hàng

$params = [];
$types = "";

// Filter theo danh mục
if (!empty($category_slug)) {
    if (!empty($sub_category_slug)) {
        // Filter theo danh mục con
        $sql .= " AND c.slug = ?";
        $params[] = $sub_category_slug;
        $types .= "s";
    } else {
        // Filter theo danh mục cha (bao gồm cả danh mục con)
        $sql .= " AND (c.slug = ? OR c.parent_id = (SELECT category_id FROM Categories WHERE slug = ?))";
        $params[] = $category_slug;
        $params[] = $category_slug;
        $types .= "ss";
    }
}

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ss";
}

if (!empty($min_price)) {
    $sql .= " AND p.price >= ?";
    $params[] = $min_price;
    $types .= "i";
}

if (!empty($max_price)) {
    $sql .= " AND p.price <= ?";
    $params[] = $max_price;
    $types .= "i";
}

// Sắp xếp
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'name_asc':
        $sql .= " ORDER BY p.name ASC";
        break;
    case 'name_desc':
        $sql .= " ORDER BY p.name DESC";
        break;
    case 'stock_asc':
        $sql .= " ORDER BY p.stock ASC";
        break;
    case 'stock_desc':
        $sql .= " ORDER BY p.stock DESC";
        break;
    default:
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Lấy danh sách danh mục cho filter
$categories_sql = "SELECT * FROM Categories WHERE parent_id IS NULL AND status = 'active' ORDER BY sort_order ASC";
$categories_result = $conn->query($categories_sql);

// Lấy thống kê số lượng sản phẩm
$stats_sql = "SELECT 
                COUNT(*) as total_products,
                SUM(CASE WHEN stock > 10 THEN 1 ELSE 0 END) as well_stocked,
                SUM(CASE WHEN stock BETWEEN 1 AND 10 THEN 1 ELSE 0 END) as low_stock,
                SUM(CASE WHEN stock = 0 THEN 1 ELSE 0 END) as out_of_stock
              FROM Products";
$stats_result = $conn->query($stats_sql);
$stats = $stats_result->fetch_assoc();
?>

<div class="products-page">
    <div class="page-header">
        <h1>Sản phẩm</h1>
        <div class="product-stats">
            <div class="stat-item">
                <span class="stat-number"><?php echo $stats['total_products']; ?></span>
                <span class="stat-label">Tổng sản phẩm</span>
            </div>
            <div class="stat-item">
                <span class="stat-number text-success"><?php echo $stats['well_stocked']; ?></span>
                <span class="stat-label">Còn nhiều</span>
            </div>
            <div class="stat-item">
                <span class="stat-number text-warning"><?php echo $stats['low_stock']; ?></span>
                <span class="stat-label">Sắp hết</span>
            </div>
            <div class="stat-item">
                <span class="stat-number text-danger"><?php echo $stats['out_of_stock']; ?></span>
                <span class="stat-label">Hết hàng</span>
            </div>
        </div>
        <p class="product-count">Tìm thấy <?php echo $result->num_rows; ?> sản phẩm phù hợp</p>
    </div>

    <div class="products-container">
        <aside class="filters-sidebar">
            <h3>Bộ lọc</h3>
            
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Sắp xếp</label>
                    <select name="sort" onchange="this.form.submit()">
                        <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Mới nhất</option>
                        <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Giá tăng dần</option>
                        <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Giá giảm dần</option>
                        <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Tên A-Z</option>
                        <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>Tên Z-A</option>
                        <option value="stock_desc" <?php echo $sort == 'stock_desc' ? 'selected' : ''; ?>>Số lượng nhiều nhất</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Danh mục</label>
                    <select name="danh_muc" onchange="this.form.submit()">
                        <option value="">Tất cả danh mục</option>
                        <?php
                        if ($categories_result->num_rows > 0) {
                            while($cat = $categories_result->fetch_assoc()) {
                                $selected = ($category_slug == $cat['slug']) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($cat['slug']) . '" ' . $selected . '>' . htmlspecialchars($cat['name']) . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>

                <?php if (!empty($category_slug)): ?>
                    <?php
                    // Lấy danh mục con nếu có danh mục cha được chọn
                    $sub_cats_sql = "SELECT * FROM Categories WHERE parent_id = (SELECT category_id FROM Categories WHERE slug = ?) AND status = 'active' ORDER BY sort_order ASC";
                    $sub_stmt = $conn->prepare($sub_cats_sql);
                    $sub_stmt->bind_param("s", $category_slug);
                    $sub_stmt->execute();
                    $sub_cats_result = $sub_stmt->get_result();
                    
                    if ($sub_cats_result->num_rows > 0): ?>
                        <div class="filter-group">
                            <label>Danh mục con</label>
                            <select name="danh_muc_con" onchange="this.form.submit()">
                                <option value="">Tất cả</option>
                                <?php
                                while($sub_cat = $sub_cats_result->fetch_assoc()) {
                                    $selected = ($sub_category_slug == $sub_cat['slug']) ? 'selected' : '';
                                    echo '<option value="' . htmlspecialchars($sub_cat['slug']) . '" ' . $selected . '>' . htmlspecialchars($sub_cat['name']) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                    <?php 
                    endif;
                    $sub_stmt->close();
                    ?>
                <?php endif; ?>

                <div class="filter-group">
                    <label>Khoảng giá</label>
                    <div class="price-inputs">
                        <input type="number" name="min_price" placeholder="Giá thấp nhất" value="<?php echo htmlspecialchars($min_price); ?>">
                        <input type="number" name="max_price" placeholder="Giá cao nhất" value="<?php echo htmlspecialchars($max_price); ?>">
                    </div>
                </div>

                <div class="filter-group">
                    <label>Tìm kiếm</label>
                    <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Tên sản phẩm...">
                </div>

                <button type="submit" class="btn-filter">Áp dụng bộ lọc</button>
                <a href="san-pham.php" class="btn-reset">Xóa bộ lọc</a>

                <?php if ($is_admin): ?>
                <div class="admin-actions">
                    <hr>
                    <h4>Quản trị</h4>
                    <a href="quan-ly-san-pham.php" class="btn-admin">
                        <i class="fas fa-cog"></i> Quản lý sản phẩm
                    </a>
                    <a href="them-san-pham.php" class="btn-admin">
                        <i class="fas fa-plus"></i> Thêm sản phẩm
                    </a>
                </div>
                <?php endif; ?>
            </form>
        </aside>

        <div class="products-grid">
            <?php
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // Xử lý URL hình ảnh
                    $image_url = !empty($row["image_url"]) ? htmlspecialchars($row["image_url"]) : 'images/default-product.jpg';
                    
                    // Xác định trạng thái số lượng
                    $stock_status = '';
                    $stock_class = '';
                    if ($row["stock"] > 20) {
                        $stock_status = '<span style="color: #28a745">● Còn ' . $row["stock"] . ' sản phẩm</span>';
                        $stock_class = 'well-stocked';
                    } elseif ($row["stock"] > 5) {
                        $stock_status = '<span style="color: #ffc107">● Còn ' . $row["stock"] . ' sản phẩm</span>';
                        $stock_class = 'medium-stock';
                    } elseif ($row["stock"] > 0) {
                        $stock_status = '<span style="color: #fd7e14">● Sắp hết (' . $row["stock"] . ')</span>';
                        $stock_class = 'low-stock';
                    } else {
                        $stock_status = '<span style="color: #dc3545">● Hết hàng</span>';
                        $stock_class = 'out-of-stock';
                    }
                    
                    echo '
                    <div class="product-card ' . $stock_class . '">
                        ' . ($is_admin ? '<div class="admin-badge">Quản trị</div>' : '') . '
                        <div class="product-image-container">
                            <a href="chi-tiet-san-pham.php?id=' . $row["product_id"] . '">
                                <img src="' . $image_url . '" 
                                     alt="' . htmlspecialchars($row["name"]) . '" 
                                     class="product-image"
                                     onerror="this.src=\'images/default-product.jpg\'">
                            </a>
                            ' . ($row["featured"] ? '<div class="featured-badge">Nổi bật</div>' : '') . '
                        </div>
                        <div class="product-info">
                            <h3 class="product-name">
                                <a href="chi-tiet-san-pham.php?id=' . $row["product_id"] . '">' . htmlspecialchars($row["name"]) . '</a>
                            </h3>
                            <p class="product-category">' . htmlspecialchars($row["category_name"]) . '</p>
                            <p class="product-description">' . htmlspecialchars(substr($row["description"], 0, 100)) . '...</p>
                            <div class="product-price">' . number_format($row["price"], 0, ',', '.') . ' ₫</div>
                            <div class="product-stock">' . $stock_status . '</div>
                            <div class="product-actions">
                                <button class="add-to-cart" onclick="addToCart(' . $row["product_id"] . ')" ' . ($row["stock"] == 0 ? 'disabled' : '') . '>
                                    <i class="fas fa-shopping-cart"></i> ' . ($row["stock"] == 0 ? 'Hết hàng' : 'Thêm giỏ') . '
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
                echo '<div class="no-products">
                    <i class="fas fa-search" style="font-size: 60px; color: #ddd; margin-bottom: 20px;"></i>
                    <h3>Không tìm thấy sản phẩm nào</h3>
                    <p>Hãy thử điều chỉnh bộ lọc hoặc tìm kiếm với từ khóa khác</p>
                    <a href="san-pham.php" class="btn" style="margin-top: 20px;">Xem tất cả sản phẩm</a>
                </div>';
            }
            $stmt->close();
            $conn->close();
            ?>
        </div>
    </div>
</div>

<style>
.products-page {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.page-header {
    margin-bottom: 30px;
    text-align: center;
}

.page-header h1 {
    color: #333;
    font-size: 2.5rem;
    margin-bottom: 20px;
}

.product-stats {
    display: flex;
    justify-content: center;
    gap: 30px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.stat-item {
    text-align: center;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 10px;
    min-width: 120px;
}

.stat-number {
    display: block;
    font-size: 1.8rem;
    font-weight: bold;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.9rem;
    color: #666;
}

.product-count {
    color: #666;
    font-size: 1.1rem;
}

.products-container {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 30px;
    margin-top: 30px;
}

/* Filters Sidebar */
.filters-sidebar {
    background: #f8f9fa;
    padding: 25px;
    border-radius: 10px;
    height: fit-content;
    position: sticky;
    top: 20px;
}

.filters-sidebar h3 {
    margin-bottom: 20px;
    color: #333;
    font-size: 1.3rem;
    border-bottom: 2px solid #007bff;
    padding-bottom: 10px;
}

.filter-group {
    margin-bottom: 20px;
}

.filter-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #333;
}

.filter-group select,
.filter-group input {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 14px;
}

.price-inputs {
    display: flex;
    gap: 10px;
}

.price-inputs input {
    flex: 1;
}

.btn-filter {
    background: #007bff;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    cursor: pointer;
    width: 100%;
    font-size: 16px;
    margin-bottom: 10px;
    transition: background 0.3s;
}

.btn-filter:hover {
    background: #0056b3;
}

.btn-reset {
    display: block;
    text-align: center;
    color: #666;
    text-decoration: none;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 5px;
    transition: all 0.3s;
}

.btn-reset:hover {
    background: #e9ecef;
    color: #333;
}

/* Admin Actions */
.admin-actions {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #ddd;
}

.admin-actions h4 {
    margin-bottom: 15px;
    color: #333;
}

.btn-admin {
    display: block;
    background: #6c757d;
    color: white;
    text-decoration: none;
    padding: 10px 15px;
    border-radius: 5px;
    margin-bottom: 10px;
    text-align: center;
    transition: background 0.3s;
}

.btn-admin:hover {
    background: #545b62;
    color: white;
    text-decoration: none;
}

/* Products Grid */
.products-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 25px;
}

.product-card {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    transition: transform 0.3s, box-shadow 0.3s;
    border: 1px solid #eee;
    position: relative;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

/* Stock Status Colors */
.product-card.well-stocked {
    border-left: 4px solid #28a745;
}

.product-card.medium-stock {
    border-left: 4px solid #ffc107;
}

.product-card.low-stock {
    border-left: 4px solid #fd7e14;
}

.product-card.out-of-stock {
    border-left: 4px solid #dc3545;
    opacity: 0.8;
}

.product-image-container {
    position: relative;
    overflow: hidden;
}

.product-image {
    width: 100%;
    height: 200px;
    object-fit: cover;
    border-bottom: 1px solid #eee;
    transition: transform 0.3s;
}

.product-card:hover .product-image {
    transform: scale(1.05);
}

.admin-badge {
    position: absolute;
    top: 10px;
    left: 10px;
    background: #e74c3c;
    color: white;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: bold;
    z-index: 2;
}

.featured-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #ffc107;
    color: #333;
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: bold;
    z-index: 2;
}

.product-info {
    padding: 20px;
}

.product-name {
    margin-bottom: 8px;
}

.product-name a {
    color: #333;
    text-decoration: none;
    font-size: 1.1rem;
    font-weight: 600;
    line-height: 1.4;
}

.product-name a:hover {
    color: #007bff;
}

.product-category {
    color: #007bff;
    font-size: 0.9rem;
    margin-bottom: 8px;
    font-weight: 500;
}

.product-description {
    color: #666;
    font-size: 0.9rem;
    line-height: 1.4;
    margin-bottom: 15px;
    height: 40px;
    overflow: hidden;
}

.product-price {
    font-size: 1.3rem;
    font-weight: bold;
    color: #e74c3c;
    margin-bottom: 8px;
}

.product-stock {
    font-size: 0.85rem;
    margin-bottom: 15px;
    font-weight: 500;
}

.product-actions {
    display: flex;
    gap: 10px;
    align-items: center;
}

.add-to-cart {
    flex: 1;
    background: #28a745;
    color: white;
    border: none;
    padding: 10px 15px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    transition: background 0.3s;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
}

.add-to-cart:hover:not(:disabled) {
    background: #218838;
}

.add-to-cart:disabled {
    background: #6c757d;
    cursor: not-allowed;
}

.btn-edit {
    background: #3498db;
    border: none;
    color: white;
    padding: 10px 12px;
    border-radius: 5px;
    cursor: pointer;
    transition: background 0.3s;
}

.btn-edit:hover {
    background: #2980b9;
}

.wishlist {
    background: #f8f9fa;
    border: 1px solid #ddd;
    padding: 10px 12px;
    border-radius: 5px;
    cursor: pointer;
    transition: all 0.3s;
}

.wishlist:hover {
    background: #e9ecef;
    border-color: #ccc;
}

/* No Products State */
.no-products {
    grid-column: 1 / -1;
    text-align: center;
    padding: 60px 20px;
    color: #666;
}

.no-products h3 {
    margin-bottom: 10px;
    color: #333;
}

/* Responsive Design */
@media (max-width: 768px) {
    .products-container {
        grid-template-columns: 1fr;
    }
    
    .filters-sidebar {
        position: static;
        margin-bottom: 20px;
    }
    
    .products-grid {
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
    }
    
    .products-page {
        padding: 15px;
    }
    
    .product-stats {
        gap: 15px;
    }
    
    .stat-item {
        min-width: 100px;
        padding: 10px;
    }
    
    .stat-number {
        font-size: 1.5rem;
    }
}

@media (max-width: 480px) {
    .products-grid {
        grid-template-columns: 1fr;
    }
    
    .product-actions {
        flex-direction: column;
    }
    
    .add-to-cart {
        width: 100%;
    }
    
    .product-stats {
        flex-direction: column;
        align-items: center;
    }
    
    .stat-item {
        width: 100%;
        max-width: 200px;
    }
}
</style>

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

const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
`;
document.head.appendChild(style);

// Cập nhật số lượng real-time (nếu cần)
function updateStockDisplay() {
    // Có thể thêm AJAX để cập nhật số lượng real-time
    console.log('Checking stock updates...');
}

// Kiểm tra cập nhật số lượng mỗi 30 giây
setInterval(updateStockDisplay, 30000);
</script>

<?php include 'footer.php'; ?>
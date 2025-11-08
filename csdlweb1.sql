-- Tạo database
CREATE DATABASE IF NOT EXISTS shoponline 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE shoponline;

-- Bảng người dùng (Users)
CREATE TABLE Users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    phone VARCHAR(20),
    avatar_url VARCHAR(255),
    date_of_birth DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    is_verified BOOLEAN DEFAULT FALSE
);

-- Bảng admin (tham chiếu user_id)
CREATE TABLE Admins (
    admin_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL UNIQUE,
    admin_level ENUM('superadmin', 'manager', 'staff') DEFAULT 'manager',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
);

-- Bảng danh mục
CREATE TABLE Categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    slug VARCHAR(255) UNIQUE,
    parent_id INT DEFAULT NULL,
    sort_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES Categories(category_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bảng sản phẩm
CREATE TABLE Products (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(12,2) NOT NULL,
    category_id INT NOT NULL,
    image_url VARCHAR(500),
    featured BOOLEAN DEFAULT FALSE,
    stock INT DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES Categories(category_id)
);

-- Bảng đơn hàng
CREATE TABLE Orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(50) NOT NULL,
    district VARCHAR(50) NOT NULL,
    notes TEXT,
    payment_method ENUM('cod', 'banking', 'momo') DEFAULT 'cod',
    total_amount DECIMAL(12,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'shipping', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id)
);

-- Bảng chi tiết đơn hàng
CREATE TABLE Order_Items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    product_price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES Orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES Products(product_id)
);

-- Bảng quyền (permissions)
CREATE TABLE Permissions (
    permission_id INT AUTO_INCREMENT PRIMARY KEY,
    permission_name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    category VARCHAR(50) DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bảng phân quyền người dùng
CREATE TABLE User_Permissions (
    user_permission_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    permission_id INT NOT NULL,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES Permissions(permission_id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_permission (user_id, permission_id)
);

-- Bảng đánh giá sản phẩm
CREATE TABLE Reviews (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id),
    FOREIGN KEY (product_id) REFERENCES Products(product_id)
);

-- Bảng giỏ hàng
CREATE TABLE Cart_Items (
    cart_item_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(user_id),
    FOREIGN KEY (product_id) REFERENCES Products(product_id),
    UNIQUE KEY unique_user_product (user_id, product_id)
);

-- =============================================
-- CHÈN DỮ LIỆU MẪU - TÀI KHOẢN MẶC ĐỊNH
-- =============================================

-- Chèn dữ liệu mẫu cho danh mục
INSERT INTO Categories (name, description, slug, sort_order) VALUES
('Điện thoại', 'Các loại điện thoại thông minh', 'dien-thoai', 1),
('Máy tính bảng', 'Máy tính bảng các hãng', 'may-tinh-bang', 2),
('Laptop', 'Máy tính xách tay', 'laptop', 3),
('Phụ kiện', 'Phụ kiện điện tử', 'phu-kien', 4);

-- Chèn danh mục con
INSERT INTO Categories (name, description, slug, parent_id, sort_order) VALUES
('iPhone', 'Điện thoại iPhone', 'iphone', 1, 1),
('Samsung', 'Điện thoại Samsung', 'samsung', 1, 2),
('Xiaomi', 'Điện thoại Xiaomi', 'xiaomi', 1, 3),
('Oppo', 'Điện thoại Oppo', 'oppo', 1, 4),
('iPad', 'Máy tính bảng iPad', 'ipad', 2, 1),
('Samsung Tablet', 'Máy tính bảng Samsung', 'samsung-tablet', 2, 2),
('MacBook', 'Laptop Apple', 'macbook', 3, 1),
('Dell', 'Laptop Dell', 'dell', 3, 2),
('HP', 'Laptop HP', 'hp', 3, 3),
('Tai nghe', 'Tai nghe các loại', 'tai-nghe', 4, 1),
('Sạc dự phòng', 'Pin sạc dự phòng', 'sac-du-phong', 4, 2),
('Ốp lưng', 'Ốp lưng điện thoại', 'op-lung', 4, 3);


-- Chèn các quyền cơ bản
INSERT INTO Permissions (permission_name, description, category) VALUES
('manage_products', 'Quản lý sản phẩm', 'products'),
('add_products', 'Thêm sản phẩm mới', 'products'),
('edit_products', 'Sửa sản phẩm', 'products'),
('delete_products', 'Xóa sản phẩm', 'products'),
('manage_categories', 'Quản lý danh mục', 'categories'),
('manage_orders', 'Quản lý đơn hàng', 'orders'),
('manage_users', 'Quản lý người dùng', 'users'),
('view_reports', 'Xem báo cáo', 'reports'),
('manage_permissions', 'Quản lý phân quyền', 'system'),
('system_settings', 'Cài đặt hệ thống', 'system');

-- Cấp tất cả quyền cho tất cả admin
INSERT INTO User_Permissions (user_id, permission_id)
SELECT u.user_id, p.permission_id 
FROM Users u 
CROSS JOIN Permissions p 
WHERE u.user_id IN (1, 2);

-- Cấp một số quyền cơ bản cho user (tuỳ chọn)
INSERT INTO User_Permissions (user_id, permission_id)
SELECT u.user_id, p.permission_id 
FROM Users u 
CROSS JOIN Permissions p 
WHERE u.user_id NOT IN (1, 2) 
AND p.permission_name IN ('view_reports');

-- =============================================
-- TẠO INDEXES ĐỂ TỐI ƯU HIỆU SUẤT
-- =============================================

-- Indexes cho bảng Users
CREATE INDEX idx_users_username ON Users(username);
CREATE INDEX idx_users_email ON Users(email);
CREATE INDEX idx_users_active ON Users(is_active);

-- Indexes cho bảng Admins
CREATE INDEX idx_admins_user_id ON Admins(user_id);
CREATE INDEX idx_admins_level ON Admins(admin_level);

-- Indexes cho bảng Categories
CREATE INDEX idx_categories_parent_id ON Categories(parent_id);
CREATE INDEX idx_categories_status ON Categories(status);
CREATE INDEX idx_categories_slug ON Categories(slug);

-- Indexes cho bảng Products
CREATE INDEX idx_products_category_id ON Products(category_id);
CREATE INDEX idx_products_featured ON Products(featured);
CREATE INDEX idx_products_created_at ON Products(created_at);
CREATE INDEX idx_products_price ON Products(price);

-- Indexes cho bảng Orders
CREATE INDEX idx_orders_user_id ON Orders(user_id);
CREATE INDEX idx_orders_status ON Orders(status);
CREATE INDEX idx_orders_created_at ON Orders(created_at);

-- Indexes cho bảng Order_Items
CREATE INDEX idx_order_items_order_id ON Order_Items(order_id);
CREATE INDEX idx_order_items_product_id ON Order_Items(product_id);

-- Indexes cho bảng Reviews
CREATE INDEX idx_reviews_user_id ON Reviews(user_id);
CREATE INDEX idx_reviews_product_id ON Reviews(product_id);
CREATE INDEX idx_reviews_rating ON Reviews(rating);

-- Indexes cho bảng Cart_Items
CREATE INDEX idx_cart_items_user_id ON Cart_Items(user_id);
CREATE INDEX idx_cart_items_product_id ON Cart_Items(product_id);

-- =============================================
-- HIỂN THỊ THÔNG TIN KIỂM TRA
-- =============================================

SELECT '=== TÀI KHOẢN MẶC ĐỊNH ===' as '';
SELECT 'Admin: username: admin, password: admin123' as '';
SELECT 'Admin: username: quantri, password: admin123' as '';
SELECT 'User: username: user, password: user123' as '';
SELECT 'User: username: khachhang, password: user123' as '';
SELECT 'User: username: nguoidung, password: user123' as '';

SELECT '=== DANH SÁCH NGƯỜI DÙNG ===' as '';
SELECT user_id, username, email, is_active, is_verified FROM Users;

SELECT '=== DANH SÁCH ADMIN ===' as '';
SELECT a.admin_id, u.username, u.email, a.admin_level 
FROM Admins a 
JOIN Users u ON a.user_id = u.user_id;

SELECT '=== DANH SÁCH DANH MỤC ===' as '';
SELECT category_id, name, slug, parent_id FROM Categories;

SELECT '=== DANH SÁCH SẢN PHẨM ===' as '';
SELECT p.product_id, p.name, p.price, c.name as category_name, p.stock 
FROM Products p 
JOIN Categories c ON p.category_id = c.category_id;

SELECT '=== DANH SÁCH QUYỀN ===' as '';
SELECT permission_id, permission_name, description, category 
FROM Permissions 
ORDER BY category, permission_name;

SELECT '=== QUYỀN CỦA NGƯỜI DÙNG ===' as '';
SELECT u.username, COUNT(up.permission_id) as so_quyen
FROM Users u 
LEFT JOIN User_Permissions up ON u.user_id = up.user_id 
GROUP BY u.user_id, u.username
ORDER BY u.username;

-- Kiểm tra trong phpMyAdmin
SELECT * FROM users;
SELECT * FROM admins;
SELECT * FROM user_permissions;
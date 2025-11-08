<?php
// File: tao-admin-mac-dinh.php
session_start();

echo "<h2>Tạo Lại Tài Khoản Admin Mặc Định</h2>";

// Kết nối database
$servername = "127.0.0.1";
$username = "root";
$password = "Ha28062005@";
$dbname = "shoponline";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Tạo tài khoản admin mặc định
$pass_hash = password_hash('admin123', PASSWORD_DEFAULT);

$sql = "INSERT INTO Users (username, password_hash, email, first_name, last_name, phone, is_active, is_verified) VALUES 
        ('admin', ?, 'admin@shoponline.com', 'Nguyễn Văn', 'Quản Trị', '0901234567', TRUE, TRUE),
        ('quantri', ?, 'quantri@shoponline.com', 'Trần Thị', 'Quản Lý', '0912345678', TRUE, TRUE)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $pass_hash, $pass_hash);

if ($stmt->execute()) {
    echo "✅ Đã tạo tài khoản admin mặc định<br>";
    
    // Lấy ID của admin vừa tạo
    $admin_id = $stmt->insert_id; // ID của admin đầu tiên
    $quantri_id = $admin_id + 1;  // ID của quantri (tiếp theo)
    
    // Thêm vào bảng Admins
    $sql2 = "INSERT INTO Admins (user_id, admin_level) VALUES (?, 'superadmin'), (?, 'manager')";
    $stmt2 = $conn->prepare($sql2);
    $stmt2->bind_param("ii", $admin_id, $quantri_id);
    
    if ($stmt2->execute()) {
        echo "✅ Đã thêm vào bảng Admins<br>";
        
        // Cấp quyền cho admin
        $sql3 = "INSERT INTO User_Permissions (user_id, permission_id) 
                 SELECT u.user_id, p.permission_id 
                 FROM Users u 
                 CROSS JOIN Permissions p 
                 WHERE u.username IN ('admin', 'quantri')";
        
        if ($conn->query($sql3)) {
            echo "✅ Đã cấp quyền cho admin<br>";
        }
    }
    
    $stmt2->close();
    
    echo "<br><strong>Thông tin đăng nhập:</strong><br>";
    echo "Admin 1: <strong>admin / admin123</strong><br>";
    echo "Admin 2: <strong>quantri / admin123</strong><br>";
    
} else {
    echo "❌ Lỗi khi tạo tài khoản: " . $stmt->error;
}

$stmt->close();

// Hiển thị danh sách tài khoản hiện có
echo "<hr><h3>Danh sách tài khoản hiện có:</h3>";
$sql_list = "SELECT user_id, username, email FROM Users";
$result = $conn->query($sql_list);

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "Không có tài khoản nào";
}

$conn->close();
?>
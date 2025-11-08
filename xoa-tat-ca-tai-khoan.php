<?php
// File: xoa-tat-ca-tai-khoan.php
session_start();

echo "<h2>Xóa Tất Cả Tài Khoản User và Admin</h2>";

// Kết nối database
$servername = "127.0.0.1";
$username = "root";
$password = "Ha28062005@";
$dbname = "shoponline";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Bắt đầu transaction
$conn->begin_transaction();

try {
    // 1. Xóa dữ liệu từ bảng User_Permissions (quan hệ khóa ngoại)
    $sql1 = "DELETE FROM User_Permissions";
    if ($conn->query($sql1) === TRUE) {
        echo "✅ Đã xóa dữ liệu từ User_Permissions<br>";
    } else {
        throw new Exception("Lỗi xóa User_Permissions: " . $conn->error);
    }

    // 2. Xóa dữ liệu từ bảng Admins
    $sql2 = "DELETE FROM Admins";
    if ($conn->query($sql2) === TRUE) {
        echo "✅ Đã xóa dữ liệu từ Admins<br>";
    } else {
        throw new Exception("Lỗi xóa Admins: " . $conn->error);
    }

    // 3. Xóa tất cả user (trừ user đang đăng nhập nếu có)
    $current_user_id = $_SESSION['user_id'] ?? 0;
    
    if ($current_user_id > 0) {
        $sql3 = "DELETE FROM Users WHERE user_id != ?";
        $stmt = $conn->prepare($sql3);
        $stmt->bind_param("i", $current_user_id);
        
        if ($stmt->execute()) {
            $affected_rows = $stmt->affected_rows;
            echo "✅ Đã xóa $affected_rows tài khoản user (giữ lại user hiện tại)<br>";
        } else {
            throw new Exception("Lỗi xóa Users: " . $stmt->error);
        }
        $stmt->close();
    } else {
        $sql3 = "DELETE FROM Users";
        if ($conn->query($sql3) === TRUE) {
            $affected_rows = $conn->affected_rows;
            echo "✅ Đã xóa $affected_rows tài khoản user<br>";
        } else {
            throw new Exception("Lỗi xóa Users: " . $conn->error);
        }
    }

    // Commit transaction
    $conn->commit();
    echo "<br><strong>🎉 Đã xóa thành công tất cả tài khoản!</strong><br>";

} catch (Exception $e) {
    // Rollback transaction nếu có lỗi
    $conn->rollback();
    echo "❌ Lỗi: " . $e->getMessage() . "<br>";
}

// Hiển thị số lượng tài khoản còn lại
$sql_count = "SELECT COUNT(*) as total FROM Users";
$result = $conn->query($sql_count);
$row = $result->fetch_assoc();
echo "<br>Số tài khoản còn lại trong database: <strong>" . $row['total'] . "</strong>";

$conn->close();

echo "<hr>";
echo '<h3>Tạo lại tài khoản admin mặc định</h3>';
echo '<a href="tao-admin-mac-dinh.php" class="btn" style="padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;">Tạo Admin Mặc Định</a>';
?>
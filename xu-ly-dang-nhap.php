<?php
session_start();
require 'ketnoi.php';

// Bật debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Debug
    error_log("Login attempt: username=$username");

    if (empty($username) || empty($password)) {
        header('Location: dangnhap.php?loi=' . urlencode('Vui lòng điền đầy đủ thông tin!'));
        exit();
    }

    try {
        $sql = "SELECT user_id, username, password_hash, email, first_name, last_name, is_active, is_verified 
                FROM Users 
                WHERE (username = ? OR email = ?) AND is_active = TRUE";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception('Lỗi kết nối cơ sở dữ liệu: ' . $conn->error);
        }

        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Debug chi tiết
            error_log("User found: " . $user['username']);
            error_log("Stored hash: " . $user['password_hash']);
            error_log("Input password: " . $password);
            
            // Kiểm tra mật khẩu
            if (password_verify($password, $user['password_hash'])) {
                error_log("Password verification: SUCCESS");
                
                // Đăng nhập thành công
                $_SESSION['da_dang_nhap'] = true;
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                
                // Kiểm tra admin
                $_SESSION['is_admin'] = isAdmin($conn, $user['user_id']);
                error_log("Is admin: " . ($_SESSION['is_admin'] ? 'YES' : 'NO'));
                
                // Chuyển hướng
                if ($_SESSION['is_admin']) {
                    header('Location: admin.php');
                } else {
                    header('Location: trang-chu.php');
                }
                exit();
            } else {
                error_log("Password verification: FAILED");
                throw new Exception('Sai mật khẩu!');
            }
        } else {
            error_log("User not found: " . $username);
            throw new Exception('Tên đăng nhập hoặc email không tồn tại!');
        }

        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        header('Location: dangnhap.php?loi=' . urlencode($e->getMessage()) . '&username=' . urlencode($username));
        exit();
    }

    $conn->close();
} else {
    header('Location: dangnhap.php');
    exit();
}
?>
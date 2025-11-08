<?php
// File: ketnoi.php

// Hiển thị lỗi để debug (chỉ dùng trong development)
error_reporting(E_ALL);
ini_set('display_errors', 1);

$servername = "127.0.0.1";
$username = "root";
$password = "Ha28062005@";
$dbname = "shoponline";

// Tạo kết nối
$conn = new mysqli($servername, $username, $password, $dbname);

// Kiểm tra kết nối
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Set charset utf8
$conn->set_charset("utf8mb4");

if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['da_dang_nhap']) && $_SESSION['da_dang_nhap'] === true;
    }
}

if (!function_exists('isAdmin')) {
    function isAdmin($conn = null, $user_id = null) {
        if (!$conn) {
            // Nếu không có kết nối, kiểm tra từ session
            return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
        }
        
        if (!$user_id && isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
        }
        
        if (!$user_id) {
            return false;
        }
        
        // Kiểm tra trong bảng Admins
        $sql = "SELECT a.admin_id 
                FROM Admins a 
                WHERE a.user_id = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $is_admin = $result->num_rows > 0;
            $stmt->close();
            
            error_log("Admin check for user_id $user_id: " . ($is_admin ? 'Yes' : 'No'));
            return $is_admin;
        }
        
        error_log("Admin check failed - statement preparation failed");
        return false;
    }
}

// ... (giữ nguyên các hàm khác)

if (!function_exists('getAdminLevel')) {
    function getAdminLevel($conn, $user_id) {
        $sql = "SELECT a.admin_level 
                FROM Admins a 
                JOIN Users u ON a.user_id = u.user_id 
                WHERE u.user_id = ? AND u.is_active = TRUE";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $admin = $result->fetch_assoc();
                $stmt->close();
                return $admin['admin_level'];
            }
            $stmt->close();
        }
        return null;
    }
}

if (!function_exists('getCurrentUser')) {
    function getCurrentUser($conn) {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        $user_id = $_SESSION['user_id'];
        $sql = "SELECT user_id, username, email, first_name, last_name, phone, avatar_url, 
                       date_of_birth, is_active, is_verified 
                FROM Users 
                WHERE user_id = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            return null;
        }
        
        $stmt->bind_param("i", $user_id);
        
        if (!$stmt->execute()) {
            return null;
        }
        
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $stmt->close();
            return $user;
        }
        
        $stmt->close();
        return null;
    }
}

if (!function_exists('requireLogin')) {
    function requireLogin() {
        if (!isLoggedIn()) {
            header('Location: dangnhap.php');
            exit();
        }
    }
}

if (!function_exists('requireAdmin')) {
    function requireAdmin($conn = null) {
        requireLogin();
        if (!isAdmin($conn, $_SESSION['user_id'])) {
            header('Location: trang-chu.php?loi=' . urlencode('Bạn không có quyền truy cập trang này!'));
            exit();
        }
    }
}

if (!function_exists('requireSuperAdmin')) {
    function requireSuperAdmin($conn) {
        requireAdmin($conn);
        $admin_level = getAdminLevel($conn, $_SESSION['user_id']);
        if ($admin_level !== 'superadmin') {
            header('Location: trang-chu.php?loi=' . urlencode('Bạn cần quyền superadmin để truy cập trang này!'));
            exit();
        }
    }
}

// Hàm kiểm tra quyền
if (!function_exists('hasPermission')) {
    function hasPermission($permission, $conn = null, $user_id = null) {
        if (!$conn) return false;
        if (!$user_id && isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
        }
        if (!$user_id) return false;
        
        // Admin có tất cả quyền
        if (isAdmin($conn, $user_id)) {
            return true;
        }
        
        // Kiểm tra quyền cụ thể cho user
        $sql = "SELECT p.permission_name 
                FROM User_Permissions up 
                JOIN Permissions p ON up.permission_id = p.permission_id 
                WHERE up.user_id = ? AND p.permission_name = ?";
        
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("is", $user_id, $permission);
            $stmt->execute();
            $result = $stmt->get_result();
            $has_permission = $result->num_rows > 0;
            $stmt->close();
            return $has_permission;
        }
        
        return false;
    }
}
?>
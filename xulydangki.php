<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'ketnoi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Lấy dữ liệu từ form
    $username = trim($_POST["username"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];
    $first_name = trim($_POST["first_name"] ?? '');
    $last_name = trim($_POST["last_name"] ?? '');
    $phone = trim($_POST["phone"] ?? '');

    // Kiểm tra trường rỗng
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        header("Location: dangky.php?loi=" . urlencode("Vui lòng điền đầy đủ thông tin bắt buộc.") . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
        exit();
    }

    // Kiểm tra định dạng email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: dangky.php?loi=" . urlencode("Email không đúng định dạng.") . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
        exit();
    }

    // Kiểm tra tên đăng nhập đã tồn tại
    $stmt = $conn->prepare("SELECT user_id FROM Users WHERE username = ?");
    if ($stmt === false) {
        header("Location: dangky.php?loi=" . urlencode("Lỗi kết nối database.") . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
        exit();
    }
    
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        header("Location: dangky.php?loi=" . urlencode("Tên đăng nhập đã tồn tại. Vui lòng chọn tên khác.") . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
        exit();
    }
    $stmt->close();

    // Kiểm tra mật khẩu khớp
    if ($password !== $confirm_password) {
        header("Location: dangky.php?loi=" . urlencode("Mật khẩu nhập lại không khớp.") . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
        exit();
    }

    // Kiểm tra độ dài mật khẩu
    if (strlen($password) < 6) {
        header("Location: dangky.php?loi=" . urlencode("Mật khẩu phải có ít nhất 6 ký tự.") . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
        exit();
    }

    // Kiểm tra email đã tồn tại
    $stmt = $conn->prepare("SELECT user_id FROM Users WHERE email = ?");
    if ($stmt === false) {
        header("Location: dangky.php?loi=" . urlencode("Lỗi kết nối database.") . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
        exit();
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        header("Location: dangky.php?loi=" . urlencode("Email đã được đăng ký.") . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
        exit();
    }
    $stmt->close();

    // Mã hóa mật khẩu và thêm người dùng
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Chuẩn bị câu lệnh INSERT với bảng Users mới
    $stmt = $conn->prepare("INSERT INTO Users (username, password_hash, email, first_name, last_name, phone, is_active, is_verified) VALUES (?, ?, ?, ?, ?, ?, TRUE, FALSE)");
    
    if ($stmt === false) {
        header("Location: dangky.php?loi=" . urlencode("Lỗi chuẩn bị câu lệnh: " . $conn->error) . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
        exit();
    }
    
    $stmt->bind_param("ssssss", $username, $hashed_password, $email, $first_name, $last_name, $phone);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = "Đăng ký thành công! Bạn có thể đăng nhập.";
        header("Location: dangnhap.php?dangky=thanhcong");
    } else {
        header("Location: dangky.php?loi=" . urlencode("Lỗi khi đăng ký: " . $stmt->error) . "&username=" . urlencode($username) . "&email=" . urlencode($email) . "&first_name=" . urlencode($first_name) . "&last_name=" . urlencode($last_name) . "&phone=" . urlencode($phone));
    }
    $stmt->close();
    $conn->close();
} else {
    // Nếu không phải phương thức POST, chuyển hướng về trang đăng ký
    header("Location: dangky.php");
    exit();
}
?>
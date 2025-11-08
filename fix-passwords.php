<?php
// File: fix-passwords.php
session_start();

echo "<h2>Reset Mật Khẩu Admin</h2>";

// Kết nối database
$servername = "localhost";
$username = "root";
$password = "dolong@16072005";
$dbname = "shoponline";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Reset mật khẩu cho tài khoản admin
$admin_password = 'admin123';
$hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);

$sql = "UPDATE Users SET password_hash = ? WHERE username IN ('admin', 'quantri')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $hashed_password);

if ($stmt->execute()) {
    echo "✅ Đã reset mật khẩu cho tài khoản admin và quantri<br>";
    echo "Mật khẩu mới: <strong>admin123</strong><br>";
    echo "Hash: " . $hashed_password . "<br>";
} else {
    echo "❌ Lỗi: " . $stmt->error;
}

$stmt->close();

// Hiển thị thông tin tài khoản admin
echo "<h3>Thông tin tài khoản Admin:</h3>";
$sql = "SELECT user_id, username, email, password_hash FROM Users WHERE username IN ('admin', 'quantri')";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Password Hash</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['username'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td style='font-size: 10px;'>" . $row['password_hash'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

$conn->close();
?>
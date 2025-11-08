<?php
// File: debug-login.php
session_start();
require_once 'ketnoi.php';

echo "<h2>Debug Login Information</h2>";

// Kiểm tra kết nối database
echo "<h3>1. Database Connection</h3>";
if ($conn->connect_error) {
    echo "❌ Database connection failed: " . $conn->connect_error;
} else {
    echo "✅ Database connected successfully";
}

// Kiểm tra bảng Users
echo "<h3>2. Users Table Check</h3>";
$result = $conn->query("SELECT COUNT(*) as count FROM Users");
if ($result) {
    $row = $result->fetch_assoc();
    echo "✅ Users table exists with " . $row['count'] . " records<br>";
    
    // Hiển thị danh sách users
    $users = $conn->query("SELECT user_id, username, email, password_hash FROM Users");
    echo "<h4>User List:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Password Hash</th></tr>";
    while ($user = $users->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $user['user_id'] . "</td>";
        echo "<td>" . $user['username'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td style='font-size: 10px;'>" . substr($user['password_hash'], 0, 30) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Users table query failed: " . $conn->error;
}

// Kiểm tra bảng Admins
echo "<h3>3. Admins Table Check</h3>";
$result = $conn->query("SELECT COUNT(*) as count FROM Admins");
if ($result) {
    $row = $result->fetch_assoc();
    echo "✅ Admins table exists with " . $row['count'] . " records<br>";
    
    // Hiển thị danh sách admins
    $admins = $conn->query("SELECT a.admin_id, u.username, a.admin_level 
                           FROM Admins a 
                           JOIN Users u ON a.user_id = u.user_id");
    echo "<h4>Admin List:</h4>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Admin ID</th><th>Username</th><th>Level</th></tr>";
    while ($admin = $admins->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $admin['admin_id'] . "</td>";
        echo "<td>" . $admin['username'] . "</td>";
        echo "<td>" . $admin['admin_level'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Admins table query failed: " . $conn->error;
}

// Kiểm tra password hash
echo "<h3>4. Password Verification Test</h3>";
$test_user = $conn->query("SELECT username, password_hash FROM Users WHERE username = 'admin'");
if ($test_user && $test_user->num_rows > 0) {
    $user = $test_user->fetch_assoc();
    $test_password = 'admin123';
    $is_valid = password_verify($test_password, $user['password_hash']);
    
    echo "Testing password for user 'admin':<br>";
    echo "Stored hash: " . $user['password_hash'] . "<br>";
    echo "Test password: 'admin123'<br>";
    echo "Verification result: " . ($is_valid ? "✅ SUCCESS" : "❌ FAILED") . "<br>";
    
    if (!$is_valid) {
        echo "<br><strong>Password mismatch! Creating new hash...</strong><br>";
        $new_hash = password_hash('admin123', PASSWORD_DEFAULT);
        echo "New hash: " . $new_hash . "<br>";
        
        // Cập nhật mật khẩu
        $update_sql = "UPDATE Users SET password_hash = ? WHERE username = 'admin'";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("s", $new_hash);
        if ($stmt->execute()) {
            echo "✅ Password updated successfully!";
        } else {
            echo "❌ Password update failed: " . $stmt->error;
        }
        $stmt->close();
    }
} else {
    echo "❌ Cannot find admin user";
}

// Kiểm tra session
echo "<h3>5. Session Information</h3>";
echo "Session ID: " . session_id() . "<br>";
echo "Session status: " . session_status() . "<br>";
echo "<pre>Session data: ";
print_r($_SESSION);
echo "</pre>";

$conn->close();
?>
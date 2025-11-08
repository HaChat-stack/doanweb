<?php
require_once 'ketnoi.php';

echo "<h2>Kiểm Tra Tổng Quan Hệ Thống</h2>";

// 1. Kiểm tra số lượng đơn hàng theo trạng thái
$stats_sql = "SELECT status, COUNT(*) as count FROM Orders GROUP BY status";
$stats_result = $conn->query($stats_sql);

echo "<h3>Thống kê đơn hàng:</h3>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><th>Trạng thái</th><th>Số lượng</th></tr>";
while ($stat = $stats_result->fetch_assoc()) {
    echo "<tr><td>{$stat['status']}</td><td>{$stat['count']}</td></tr>";
}
echo "</table>";

// 2. Kiểm tra sản phẩm có số lượng thay đổi gần đây
$products_sql = "SELECT product_id, name, stock, updated_at 
                 FROM Products 
                 ORDER BY updated_at DESC 
                 LIMIT 5";
$products_result = $conn->query($products_sql);

echo "<h3>Sản phẩm cập nhật gần đây:</h3>";
echo "<table border='1' cellpadding='8'>";
echo "<tr><th>ID</th><th>Tên</th><th>Tồn kho</th><th>Cập nhật</th></tr>";
while ($product = $products_result->fetch_assoc()) {
    echo "<tr>
            <td>{$product['product_id']}</td>
            <td>{$product['name']}</td>
            <td>{$product['stock']}</td>
            <td>{$product['updated_at']}</td>
          </tr>";
}
echo "</table>";

// 3. Kiểm tra đơn hàng đã hủy gần đây
$cancelled_sql = "SELECT o.order_id, o.updated_at, oi.product_id, oi.quantity, p.name
                  FROM Orders o
                  JOIN Order_Items oi ON o.order_id = oi.order_id
                  JOIN Products p ON oi.product_id = p.product_id
                  WHERE o.status = 'cancelled'
                  ORDER BY o.updated_at DESC
                  LIMIT 5";
$cancelled_result = $conn->query($cancelled_sql);

echo "<h3>Đơn hàng hủy gần đây:</h3>";
if ($cancelled_result->num_rows > 0) {
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>Mã đơn</th><th>Sản phẩm</th><th>Số lượng</th><th>Thời gian hủy</th></tr>";
    while ($order = $cancelled_result->fetch_assoc()) {
        echo "<tr>
                <td>#{$order['order_id']}</td>
                <td>{$order['name']}</td>
                <td>{$order['quantity']}</td>
                <td>{$order['updated_at']}</td>
              </tr>";
    }
    echo "</table>";
} else {
    echo "<p>Không có đơn hàng nào đã hủy</p>";
}

$conn->close();

echo "<p><a href='donhang.php'>→ Quay lại trang quản lý đơn hàng</a></p>";
?>
<?php
// includes/db_connect.php

// Cấu hình thông tin kết nối
$host = "127.0.0.1";
$user = "root";
$password = "";
$database = "website_ban_quan_ao";
$port = 3307;

// Kết nối tới MySQL
$conn = @new mysqli($host, $user, $password, $database, $port);

// Kiểm tra lỗi kết nối
if ($conn->connect_errno) {
    die("<p style='color:red'>Kết nối thất bại: " . htmlspecialchars($conn->connect_error) . "</p>");
}

// Đặt bộ mã ký tự UTF-8 để tránh lỗi tiếng Việt
$conn->set_charset("utf8mb4");

// Tùy chọn: Bật chế độ báo lỗi nghiêm ngặt (nếu bạn muốn debug)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Tùy chọn: Hàm đóng kết nối tự động (nếu muốn dùng include nhiều lần)
register_shutdown_function(function() use ($conn) {
    if ($conn && $conn->ping()) {
        $conn->close();
    }
});
?>

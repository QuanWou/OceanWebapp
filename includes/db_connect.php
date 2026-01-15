<?php
// includes/db_connect.php

// ==== 0. BẬT / TẮT CHẾ ĐỘ DEBUG ====
// Khi nộp bài cho thầy => để false (ẩn lỗi chi tiết)
define('DB_DEBUG', true);

// ==== 1. CẤU HÌNH MẶC ĐỊNH ====
$DB_CONFIG = [
    'host'    => '127.0.0.1',
    'user'    => 'root',
    'pass'    => '',
    'name'    => 'website_ban_quan_ao',
    // Port ưu tiên của bạn
    'port'    => 3307,
    'charset' => 'utf8mb4',
];

// ==== 2. KIỂM TRA ĐÃ BẬT mysqli CHƯA ====
if (!extension_loaded('mysqli')) {
    http_response_code(500);
    if (DB_DEBUG) {
        die("PHP chưa bật extension mysqli. Vui lòng mở php.ini và bỏ dấu ; trước 'extension=mysqli'.");
    } else {
        die("Lỗi cấu hình máy chủ, vui lòng liên hệ quản trị.");
    }
}

// Bật chế độ báo lỗi (tiện cho dev)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/**
 * Thử kết nối với nhiều cấu hình port khác nhau:
 *  - Port ưu tiên trong $DB_CONFIG
 *  - Nếu fail, thử lại port 3306 (port mặc định trên nhiều máy)
 */
function db_connect_try(array $baseConfig): mysqli
{
    $portsToTry = [$baseConfig['port'] ?? 3307];

    // Nếu port mặc định chưa có trong danh sách thì thêm 3306 vào
    if (!in_array(3306, $portsToTry, true)) {
        $portsToTry[] = 3306;
    }

    $lastError = null;

    foreach ($portsToTry as $p) {
        try {
            $conn = new mysqli(
                $baseConfig['host'],
                $baseConfig['user'],
                $baseConfig['pass'],
                $baseConfig['name'],
                $p
            );
            $conn->set_charset($baseConfig['charset'] ?? 'utf8mb4');
            return $conn;
        } catch (mysqli_sql_exception $e) {
            $lastError = $e;
        }
    }

    // Nếu tất cả đều fail thì ném lỗi cuối cùng ra
    throw $lastError ?? new mysqli_sql_exception("Không thể kết nối MySQL");
}

try {
    $conn = db_connect_try($DB_CONFIG);
} catch (Throwable $e) {
    http_response_code(500);

    if (DB_DEBUG) {
        // Hiện chi tiết cho bạn debug ở máy mình
        echo "<h3>Lỗi kết nối CSDL</h3>";
        echo "<p><strong>Thông báo:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
        echo "<p>Vui lòng kiểm tra lại:</p>";
        echo "<ul>
                <li>Đã bật extension <code>mysqli</code> trong <code>php.ini</code> chưa?</li>
                <li>MySQL đã chạy chưa?</li>
                <li>Tên CSDL: <code>{$DB_CONFIG['name']}</code> đã import chưa?</li>
                <li>Tài khoản / mật khẩu MySQL (user: <code>{$DB_CONFIG['user']}</code>)</li>
                <li>Port MySQL: <code>{$DB_CONFIG['port']}</code> hoặc <code>3306</code></li>
              </ul>";
        exit;
    } else {
        // Khi đưa cho người khác/chấm bài => ẩn chi tiết
        die("Lỗi kết nối CSDL, vui lòng thử lại sau.");
    }
}

// Tự động đóng kết nối khi script kết thúc
register_shutdown_function(function () use ($conn) {
    if ($conn instanceof mysqli) {
        @$conn->close();
    }
});

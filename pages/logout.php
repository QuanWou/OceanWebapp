<?php
// pages/logout.php
require_once __DIR__ . '/../includes/session.php';

// Hủy toàn bộ session hiện tại
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

// Nếu có lưu thông tin đăng nhập tự động (ví dụ remember-me)
setcookie('remember_token', '', time() - 3600, '/');

// Điều hướng về trang chủ (hoặc trang đăng nhập)
header('Location: ../index.php?page=login');
exit;
?>

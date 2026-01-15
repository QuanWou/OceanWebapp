<?php
// auth/logout.php

require_once __DIR__ . '/../includes/session.php';

// Xóa các thông tin đăng nhập & giỏ hàng trong session
unset(
    $_SESSION['user_id'],
    $_SESSION['user_name'],
    $_SESSION['user_role'],
    $_SESSION['cart_id'],
    $_SESSION['redirect_after_login'],
    $_SESSION['login_attempts']
);

// Xóa toàn bộ session array (phòng còn giá trị khác)
$_SESSION = [];

// Xóa cookie session nếu có
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Hủy session
session_destroy();

// Quay về trang chủ
header('Location: ../index.php?page=home');
exit;

<?php
// ===========================
//  OCEAN - Central Router
// ===========================

require_once __DIR__ . '/includes/session.php';   // start session + helpers
require_once __DIR__ . '/includes/db_connect.php';

// -------- Route whitelist (page => file path) --------
$ROUTES = [
  'home'           => __DIR__ . '/pages/home.php',
  'products'       => __DIR__ . '/pages/products.php',
  'product-detail' => __DIR__ . '/pages/product-detail.php',
  'cart'           => __DIR__ . '/pages/cart.php',
  'checkout'       => __DIR__ . '/pages/checkout.php',
  'login'          => __DIR__ . '/pages/login.php',
  'register'       => __DIR__ . '/pages/register.php',
  'search'         => __DIR__ . '/pages/search.php',
  'my-orders'     => __DIR__ . '/pages/my-orders.php',
  'profile'        => __DIR__ . '/pages/profile.php',
];

// -------- Lấy & chuẩn hoá tham số "page" --------
$rawPage = $_GET['page'] ?? 'home';
$page    = preg_replace('~[^a-z0-9\-_]~i', '', $rawPage); // chỉ cho phép a-z0-9-_

// Nếu không có trong whitelist thì 404
$is404 = !isset($ROUTES[$page]);

// -------- Set biến layout dùng trong header/footer --------
$activePage = $is404 ? '404' : $page;
$pageTitleMap = [
  'home'           => 'OCEAN | Trang chủ',
  'products'       => 'OCEAN | Sản phẩm',
  'product-detail' => 'OCEAN | Chi tiết sản phẩm',
  'cart'           => 'OCEAN | Giỏ hàng',
  'checkout'       => 'OCEAN | Thanh toán',
  'login'          => 'OCEAN | Đăng nhập',
  'register'       => 'OCEAN | Đăng ký',
  'search'         => 'OCEAN | Tìm kiếm',
  'my-orders'     => 'OCEAN | Đơn hàng của tôi',
  'profile'        => 'OCEAN | Hồ sơ của tôi',
];
$pageTitle = $pageTitleMap[$page] ?? 'OCEAN Store';

// Trang có thể “tiêm” thêm JS cuối trang qua $extraScripts (optional)
$extraScripts = [];

// Ví dụ: nếu muốn chỉ nạp JS riêng cho một số page
switch ($page) {
  case 'product-detail':
    // $extraScripts[] = 'assets/js/product-detail.js';
    break;
  case 'cart':
    // $extraScripts[] = 'assets/js/cart-page.js';
    break;
  default:
    break;
}

// Thông báo cho các trang con biết đã có layout
if (!defined('LAYOUT_INCLUDED')) {
  define('LAYOUT_INCLUDED', true);
}

// -------- Header (navbar, head, css/js chung) --------
require_once __DIR__ . '/includes/header.php';

// -------- Nội dung trang (content) --------
if ($is404) {
  http_response_code(404);
  echo "<div class='container py-5 text-center'>
          <h2>404 - Trang không tồn tại</h2>
          <p>Xin lỗi, trang bạn tìm không có trong hệ thống.</p>
          <a href='index.php?page=home' class='btn btn-primary mt-3'>Về trang chủ</a>
        </div>";
} else {
  require $ROUTES[$page];
}

// -------- Footer (script chung, đóng body/html) --------
require_once __DIR__ . '/includes/footer.php';

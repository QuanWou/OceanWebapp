<?php
// includes/header.php

require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/session.php';

/* --- Site config --- */
$site = ['ten_site' => 'OCEAN', 'logo_duong_dan' => null];
if ($rs = $conn->query("SELECT ten_site, logo_duong_dan FROM cau_hinh_site WHERE id = 1")) {
  if ($rs->num_rows) $site = $rs->fetch_assoc();
  $rs->close();
}

/* --- Header nav --- */
$navHeader = [];
$sqlNav = "SELECT ten, url FROM dieu_huong WHERE vi_tri='header' AND hoat_dong=1 ORDER BY thu_tu ASC, id ASC";
if ($r = $conn->query($sqlNav)) {
  while ($row = $r->fetch_assoc()) $navHeader[] = $row;
  $r->close();
}

/* --- Page state --- */
$activePage = $activePage ?? ($_GET['page'] ?? 'home');

/* --- Server-side cart count (tùy chọn) --- */
$cartCountServer = 0;
if (function_exists('cart_count')) {
  try { $cartCountServer = cart_count(); } catch (\Throwable $e) { $cartCountServer = 0; }
}
$pageTitle = $pageTitle ?? ($site['ten_site'].' Store');
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($pageTitle) ?></title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
<nav class="navbar navbar-expand-lg bg-body sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php?page=home">
      <?php if (!empty($site['logo_duong_dan'])): ?>
        <img src="<?= htmlspecialchars(ltrim($site['logo_duong_dan'], '/')) ?>" alt="Logo" height="28">
      <?php endif; ?>
      <span><?= htmlspecialchars($site['ten_site'] ?? 'OCEAN') ?></span>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMain">
      <!-- Search -->
      <form class="ms-lg-4 my-3 my-lg-0 w-100 order-2 order-lg-1" role="search" action="index.php" method="get">
        <input type="hidden" name="page" value="products">
        <div class="input-group searchbox">
          <span class="input-group-text border-0"><i class="bi bi-search"></i></span>
          <input class="form-control border-0" type="search" name="q" placeholder="Tìm sản phẩm..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
        </div>
      </form>

      <!-- Nav links -->
      <ul class="navbar-nav ms-auto gap-lg-2 order-1 order-lg-2">
        <?php foreach ($navHeader as $item):
          $isActive = !empty($item['url']) && (stripos($item['url'], 'page='.$activePage) !== false);
        ?>
          <li class="nav-item">
            <a class="nav-link <?= $isActive ? 'active' : '' ?>" href="<?= htmlspecialchars($item['url']) ?>">
              <?= htmlspecialchars($item['ten']) ?>
            </a>
          </li>
        <?php endforeach; ?>

        <!-- Cart with badge -->
        <li class="nav-item">
          <a class="nav-link position-relative <?= ($activePage==='cart') ? 'active' : '' ?>" href="index.php?page=cart">
            <i class="bi bi-cart"></i> Giỏ hàng
            <span id="nav-cart-count"
                  class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
              <?= (int)$cartCountServer ?>
            </span>
          </a>
        </li>

        <?php if (!empty($_SESSION['user_id'])): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle fw-semibold text-primary" href="#" role="button" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['user_name'] ?? 'Người dùng') ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="index.php?page=profile"><i class="bi bi-gear"></i> Hồ sơ</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="auth/logout.php"><i class="bi bi-box-arrow-right"></i> Đăng xuất</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="btn btn-outline-primary ms-lg-2 <?= ($activePage==='login')?'active':'' ?>" href="index.php?page=login">
              <i class="bi bi-person"></i> Đăng nhập
            </a>
          </li>
          <li class="nav-item">
            <a class="btn btn-primary ms-lg-2 <?= ($activePage==='register')?'active':'' ?>" href="index.php?page=register">
              <i class="bi bi-pencil-square"></i> Đăng ký
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- JS cho badge giỏ hàng tự update -->
<script>
/* ====== Cart helpers (localStorage) ====== */
const CART_KEYS = ['SHOP_CART','cart']; // chuẩn mới + fallback cũ

function loadCart() {
  for (const k of CART_KEYS) {
    try {
      const raw = localStorage.getItem(k);
      if (raw) {
        const arr = JSON.parse(raw);
        if (Array.isArray(arr)) return { key: k, items: arr };
      }
    } catch(e) {}
  }
  return { key: 'SHOP_CART', items: [] };
}

function saveCart(items, keyHint) {
  const key = keyHint || 'SHOP_CART';
  localStorage.setItem(key, JSON.stringify(items));
  // phát sự kiện nội bộ để các trang khác biết (không phải storage event)
  window.dispatchEvent(new CustomEvent('cart:updated', { detail: { items } }));
}

function cartTotalQty(items) {
  return items.reduce((sum, it) => sum + (Number(it.qty || 1)), 0);
}

function updateNavBadge(total) {
  const badge = document.getElementById('nav-cart-count');
  if (badge) badge.textContent = String(total);
}

/* ====== Cập nhật khi vào trang & khi thay đổi ====== */
function refreshBadgeFromStorage() {
  const { items } = loadCart();
  updateNavBadge(cartTotalQty(items));
}
document.addEventListener('DOMContentLoaded', refreshBadgeFromStorage);
window.addEventListener('storage', (e) => {
  if (CART_KEYS.includes(e.key)) refreshBadgeFromStorage();
});
window.addEventListener('cart:updated', refreshBadgeFromStorage);

/* ====== Bắt nút "Thêm vào giỏ" ======
   Nút cần có data-add-to-cart, data-name, data-price, data-image
   và có thể có data-variant-id, input#product-quantity (nếu có) */
document.addEventListener('click', function(e){
  const btn = e.target.closest('[data-add-to-cart]');
  if (!btn) return;

  // Lấy info từ DOM
  const productId = Number(btn.dataset.addToCart || 0);
  const variantId = Number(btn.dataset.variantId || 0);
  const name      = btn.dataset.name || 'Sản phẩm';
  const price     = Number(btn.dataset.price || 0);
  const image     = btn.dataset.image || '';

  // Số lượng: ưu tiên ô #product-quantity nếu tồn tại, không thì 1
  let qty = 1;
  const qtyInput = document.getElementById('product-quantity');
  if (qtyInput && qtyInput.value) qty = Math.max(1, Number(qtyInput.value));

  // Đọc giỏ
  const { key, items } = loadCart();

  // Tìm item trùng (ưu tiên theo variant, sau đó product)
  const idx = items.findIndex(i =>
    Number(i.productId) === productId &&
    Number(i.variantId || 0) === variantId
  );

  if (idx >= 0) {
    items[idx].qty = Number(items[idx].qty || 1) + qty;
  } else {
    items.push({ productId, variantId, name, price, image, qty });
  }

  // Lưu & cập nhật badge ngay
  saveCart(items, key);
  updateNavBadge(cartTotalQty(items));

  // UX nhỏ: rung badge một chút
  const badge = document.getElementById('nav-cart-count');
  if (badge) {
    badge.classList.add('animate__animated','animate__tada');
    setTimeout(()=>badge.classList.remove('animate__animated','animate__tada'), 700);
  }
});
</script>

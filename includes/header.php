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

/* --- Server-side cart count --- */
$cartCountServer = 0;
if (function_exists('cart_count')) {
  try { $cartCountServer = cart_count(); } catch (\Throwable $e) { $cartCountServer = 0; }
}
$pageTitle = $pageTitle ?? ($site['ten_site'].' Store');

/* --- User authentication --- */
$isLoggedIn = !empty($_SESSION['user_id']);
$userRole   = $_SESSION['user_role'] ?? '';
$isAdmin    = ($userRole === 'admin');
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars($pageTitle) ?></title>

  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  
  <!-- Custom CSS -->
  <link rel="stylesheet" href="assets/css/main.css">
  
  <!-- Animate.css for badge animation -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
</head>
<body>

<!-- ========== NAVIGATION ========== -->
<nav class="navbar navbar-expand-lg sticky-top shadow-sm" style="backdrop-filter: blur(10px); background: rgba(var(--bs-body-bg-rgb), 0.95);">
  <div class="container">
    <!-- Brand -->
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="index.php?page=home">
      <?php if (!empty($site['logo_duong_dan'])): ?>
        <img src="<?= htmlspecialchars(ltrim($site['logo_duong_dan'], '/')) ?>" 
             alt="<?= htmlspecialchars($site['ten_site']) ?>" 
             height="32"
             style="object-fit: contain;">
      <?php else: ?>
        <i class="bi bi-water fs-4 text-primary"></i>
      <?php endif; ?>
      <span style="letter-spacing: -0.02em; font-size: 1.5rem;">
        <?= htmlspecialchars($site['ten_site'] ?? 'OCEAN') ?>
      </span>
    </a>

    <!-- Mobile Toggle -->
    <button class="navbar-toggler border-0" 
            type="button" 
            data-bs-toggle="collapse" 
            data-bs-target="#navMain"
            aria-controls="navMain" 
            aria-expanded="false" 
            aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Navbar Content -->
    <div class="collapse navbar-collapse" id="navMain">
      <!-- Search Form -->
      <form class="ms-lg-4 my-3 my-lg-0 flex-grow-1 order-2 order-lg-1" 
            role="search" 
            action="index.php" 
            method="get"
            style="max-width: 500px;">
        <input type="hidden" name="page" value="products">
        <div class="searchbox d-flex align-items-center">
          <span class="input-group-text bg-transparent border-0 ps-3">
            <i class="bi bi-search text-muted"></i>
          </span>
          <input class="form-control border-0 bg-transparent" 
                 type="search" 
                 name="q" 
                 placeholder="Tìm kiếm sản phẩm..." 
                 value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
        </div>
      </form>

      <!-- Navigation Links -->
      <!--  foreach ($navHeader as $item): ?> -->

      <ul class="navbar-nav ms-auto align-items-lg-center gap-1 order-1 order-lg-2">
        <!-- Dynamic Nav Items -->
        <?php foreach ($navHeader as $item): 
  if (mb_strtolower(trim($item['ten']), 'UTF-8') === 'giỏ hàng') continue;
?>

          <li class="nav-item">
            <a class="nav-link <?= $isActive ? 'active' : '' ?>" 
               href="<?= htmlspecialchars($item['url']) ?>">
              <?= htmlspecialchars($item['ten']) ?>
            </a>
          </li>
        <?php endforeach; ?>

        <!-- Cart -->
        <li class="nav-item">
  <a class="nav-link position-relative <?= ($activePage==='cart') ? 'active' : '' ?>" 
     href="index.php?page=cart">
    <i class="bi bi-cart2 fs-5"></i>

    <span id="nav-cart-count"
          class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
          style="font-size: 0.65rem;">
      <?= (int)$cartCountServer ?>
    </span>
  </a>
</li>


        <!-- User Menu -->
        <?php if ($isLoggedIn): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" 
               href="#" 
               role="button" 
               data-bs-toggle="dropdown"
               aria-expanded="false">
              <i class="bi bi-person-circle fs-5"></i>
              <span class="d-none d-lg-inline fw-semibold">
                <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?>
              </span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0">
              <?php if ($isAdmin): ?>
                <li>
                  <a class="dropdown-item" href="admin/dashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    <span>Trang quản trị</span>
                  </a>
                </li>
                <li><hr class="dropdown-divider"></li>
              <?php endif; ?>
              
              <li>
                <a class="dropdown-item" href="index.php?page=profile">
                  <i class="bi bi-person"></i>
                  <span>Hồ sơ của tôi</span>
                </a>
              </li>
              <li><a class="dropdown-item" href="index.php?page=my-orders">
                <i class="bi bi-receipt"></i> Đơn hàng của tôi
                </a></li>

             
              <li><hr class="dropdown-divider"></li>
              <li>
                <a class="dropdown-item text-danger" href="auth/logout.php">
                  <i class="bi bi-box-arrow-right"></i>
                  <span>Đăng xuất</span>
                </a>
              </li>
            </ul>
          </li>
        <?php else: ?>
          <!-- Login/Register Buttons -->
          <li class="nav-item d-lg-flex gap-2 align-items-center">
            <a class="btn btn-outline-primary rounded-pill <?= ($activePage==='login')?'active':'' ?>" 
               href="index.php?page=login">
              <i class="bi bi-box-arrow-in-right"></i>
              <span class="ms-1">Đăng nhập</span>
            </a>
          </li>
          <li class="nav-item mt-2 mt-lg-0">
            <a class="btn btn-primary rounded-pill <?= ($activePage==='register')?'active':'' ?>" 
               href="index.php?page=register">
              <i class="bi bi-person-plus"></i>
              <span class="ms-1">Đăng ký</span>
            </a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<!-- ========== CART MANAGEMENT SCRIPT ========== -->
<script>
/* ====== Cart helpers (localStorage) ====== */
const CART_KEYS = ['SHOP_CART', 'cart'];

function loadCart() {
  for (const k of CART_KEYS) {
    try {
      const raw = localStorage.getItem(k);
      if (raw) {
        const arr = JSON.parse(raw);
        if (Array.isArray(arr)) return { key: k, items: arr };
      }
    } catch(e) {
      console.error('Cart load error:', e);
    }
  }
  return { key: 'SHOP_CART', items: [] };
}

function saveCart(items, keyHint) {
  const key = keyHint || 'SHOP_CART';
  try {
    localStorage.setItem(key, JSON.stringify(items));
    window.dispatchEvent(new CustomEvent('cart:updated', { detail: { items } }));
  } catch(e) {
    console.error('Cart save error:', e);
  }
}

function cartTotalQty(items) {
  return items.reduce((sum, it) => sum + (Number(it.qty || 1)), 0);
}

function updateNavBadge(total) {
  const badge = document.getElementById('nav-cart-count');
  if (badge) {
    badge.textContent = String(total);
    // Hide badge if empty
    badge.style.display = total > 0 ? 'inline-block' : 'none';
  }
}

/* ====== Update badge on page load & changes ====== */
function refreshBadgeFromStorage() {
  const { items } = loadCart();
  updateNavBadge(cartTotalQty(items));
}

document.addEventListener('DOMContentLoaded', refreshBadgeFromStorage);
window.addEventListener('storage', (e) => {
  if (CART_KEYS.includes(e.key)) refreshBadgeFromStorage();
});
window.addEventListener('cart:updated', refreshBadgeFromStorage);

/* ====== Add to Cart Button Handler ======
   Button should have: data-add-to-cart, data-name, data-price, data-image
   Optional: data-variant-id, #product-quantity input */
document.addEventListener('click', function(e) {
  const btn = e.target.closest('[data-add-to-cart]');
  if (!btn) return;

  e.preventDefault();

  // Get product info from button data attributes
  const productId = Number(btn.dataset.addToCart || 0);
  const variantId = Number(btn.dataset.variantId || 0);
  const name      = btn.dataset.name || 'Sản phẩm';
  const price     = Number(btn.dataset.price || 0);
  const image     = btn.dataset.image || '';

  // Get quantity from input or default to 1
  let qty = 1;
  const qtyInput = document.getElementById('product-quantity');
  if (qtyInput && qtyInput.value) {
    qty = Math.max(1, Number(qtyInput.value));
  }

  // Load current cart
  const { key, items } = loadCart();

  // Find existing item (match by product + variant)
  const idx = items.findIndex(i =>
    Number(i.productId) === productId &&
    Number(i.variantId || 0) === variantId
  );

  if (idx >= 0) {
    // Update quantity
    items[idx].qty = Number(items[idx].qty || 1) + qty;
  } else {
    // Add new item
    items.push({ productId, variantId, name, price, image, qty });
  }

  // Save cart & update badge
  saveCart(items, key);
  updateNavBadge(cartTotalQty(items));

  // Visual feedback: animate badge
  const badge = document.getElementById('nav-cart-count');
  if (badge) {
    badge.classList.add('animate__animated', 'animate__tada');
    setTimeout(() => {
      badge.classList.remove('animate__animated', 'animate__tada');
    }, 1000);
  }

  // Show success message (optional)
  showCartNotification(name, qty);
});

/* ====== Cart Notification Toast ====== */
function showCartNotification(productName, qty) {
  // Simple notification
  const notification = document.createElement('div');
  notification.className = 'position-fixed top-0 start-50 translate-middle-x mt-3 alert alert-success shadow-lg animate__animated animate__slideInDown';
  notification.style.cssText = 'z-index: 9999; min-width: 300px; max-width: 400px;';
  notification.innerHTML = `
    <div class="d-flex align-items-center">
      <i class="bi bi-check-circle-fill fs-4 me-3"></i>
      <div class="flex-grow-1">
        <strong>Đã thêm vào giỏ hàng!</strong>
        <div class="small">${productName} (${qty})</div>
      </div>
      <button type="button" class="btn-close ms-2" aria-label="Close"></button>
    </div>
  `;

  document.body.appendChild(notification);

  // Auto remove
  setTimeout(() => {
    notification.classList.remove('animate__slideInDown');
    notification.classList.add('animate__slideOutUp');
    setTimeout(() => notification.remove(), 500);
  }, 3000);

  // Manual close
  notification.querySelector('.btn-close').addEventListener('click', () => {
    notification.classList.add('animate__slideOutUp');
    setTimeout(() => notification.remove(), 500);
  });
}
 window.OCEAN_USER = {
    loggedIn: <?= is_logged_in() ? 'true' : 'false' ?>,
    id: <?= is_logged_in() ? (int)($_SESSION['user_id'] ?? 0) : 'null' ?>,
  };
</script>

<style>
/* Additional header styles */
.navbar {
  border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}

[data-bs-theme="dark"] .navbar {
  border-bottom-color: rgba(255, 255, 255, 0.05);
}

.searchbox {
  transition: var(--transition);
}

.searchbox:focus-within {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
}

/* Badge pulse animation */
@keyframes pulse {
  0%, 100% { transform: scale(1); }
  50% { transform: scale(1.1); }
}

.badge.animate__tada {
  animation: pulse 0.5s ease;
}

/* Dropdown menu improvements */
.dropdown-menu {
  animation: fadeIn 0.2s ease;
}

@keyframes fadeIn {
  from {
    opacity: 0;
    transform: translateY(-10px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
</style> 
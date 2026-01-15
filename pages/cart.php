<?php
// pages/cart.php

if (!defined('LAYOUT_INCLUDED')) {
    header('Location: ../index.php?page=home');
    exit;
}

$pageTitle  = 'Giỏ hàng - OCEAN Store';
$activePage = 'cart';

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
?>

<!-- ========== BREADCRUMB ========== -->
<section class="bg-light py-3">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
        <li class="breadcrumb-item active" aria-current="page">Giỏ hàng</li>
      </ol>
    </nav>
  </div>
</section>

<!-- ========== CART CONTENT ========== -->
<main class="container py-5">
  <!-- Header -->
  <div class="text-center mb-5">
    <h2 class="fw-bold mb-2" style="font-size: 2rem; letter-spacing: -0.02em;">
      <i class="bi bi-cart3 me-2"></i>Giỏ hàng của bạn
    </h2>
    <p class="text-muted">Quản lý các sản phẩm trong giỏ hàng của bạn</p>
  </div>

  <div class="row g-4">
    <!-- Cart Items -->
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-0">
          <!-- Desktop Table View -->
          <div class="table-responsive d-none d-md-block">
            <table class="table align-middle mb-0">
              <thead class="bg-light">
                <tr>
                  <th class="border-0 ps-4 py-3" colspan="2">Sản phẩm</th>
                  <th class="border-0 text-center py-3">Đơn giá</th>
                  <th class="border-0 text-center py-3">Số lượng</th>
                  <th class="border-0 text-center py-3">Thành tiền</th>
                  <th class="border-0 text-center pe-4 py-3"></th>
                </tr>
              </thead>
              <tbody id="cart-table-body">
                <!-- JS render -->
              </tbody>
            </table>
          </div>

          <!-- Mobile Card View -->
          <div class="d-md-none" id="cart-mobile-body">
            <!-- JS render -->
          </div>
        </div>
      </div>
    </div>

    <!-- Order Summary -->
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 1rem;">
        <div class="card-body p-4">
          <h5 class="fw-bold mb-4">
            <i class="bi bi-receipt me-2"></i>Tóm tắt đơn hàng
          </h5>

          <!-- Summary Items -->
          <div class="mb-3">
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Tạm tính</span>
              <span id="cart-subtotal-preview" class="fw-semibold">0₫</span>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Phí vận chuyển</span>
              <span class="text-success fw-semibold">Miễn phí</span>
            </div>
          </div>

          <hr class="my-3">

          <!-- Total -->
          <div class="d-flex justify-content-between mb-4">
            <span class="fw-bold fs-5">Tổng cộng</span>
            <span id="cart-total" class="fw-bold fs-4 text-primary">0₫</span>
          </div>

          <!-- Checkout Button -->
          <a href="index.php?page=checkout" 
             class="btn btn-dark w-100 btn-lg rounded-pill mb-3 shadow"
             id="checkout-btn">
            <i class="bi bi-credit-card me-2"></i>Thanh toán ngay
          </a>

          <!-- Continue Shopping -->
          <a href="index.php?page=products" 
             class="btn btn-outline-secondary w-100 rounded-pill">
            <i class="bi bi-arrow-left me-2"></i>Tiếp tục mua sắm
          </a>

          <!-- Features -->
          <div class="mt-4 pt-4 border-top">
            <div class="d-flex align-items-center mb-3">
              <i class="bi bi-shield-check text-success fs-4 me-3"></i>
              <div class="small">
                <div class="fw-semibold">Thanh toán an toàn</div>
                <div class="text-muted">Bảo mật thông tin 100%</div>
              </div>
            </div>
            <div class="d-flex align-items-center">
              <i class="bi bi-arrow-repeat text-info fs-4 me-3"></i>
              <div class="small">
                <div class="fw-semibold">Đổi trả dễ dàng</div>
                <div class="text-muted">Trong vòng 7 ngày</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Empty Cart State (Hidden by default) -->
  <div id="empty-cart" class="text-center py-5" style="display: none;">
    <div class="mb-4">
      <i class="bi bi-cart-x text-muted" style="font-size: 5rem;"></i>
    </div>
    <h4 class="mb-3">Giỏ hàng của bạn đang trống</h4>
    <p class="text-muted mb-4">
      Hãy khám phá các sản phẩm tuyệt vời của chúng tôi!
    </p>
    <a href="index.php?page=products" class="btn btn-dark btn-lg rounded-pill px-5">
      <i class="bi bi-bag me-2"></i>Bắt đầu mua sắm
    </a>
  </div>
</main>

<style>
/* Cart Styles */
.cart-item-card {
  border-bottom: 1px solid var(--bs-border-color);
  transition: var(--transition);
}

.cart-item-card:last-child {
  border-bottom: none;
}

.cart-item-card:hover {
  background-color: var(--bs-light);
}

.cart-product-image {
  width: 80px;
  height: 80px;
  object-fit: cover;
  border-radius: 0.75rem;
}

.qty-control {
  display: inline-flex;
  align-items: center;
  border: 1px solid var(--bs-border-color);
  border-radius: 999px;
  overflow: hidden;
  background: var(--bs-body-bg);
}

.qty-control button {
  border: none;
  background: transparent;
  width: 36px;
  height: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: var(--transition);
  font-weight: 600;
  color: var(--bs-body-color);
}

.qty-control button:hover {
  background: var(--bs-light);
}

.qty-control input {
  border: none;
  width: 60px;
  text-align: center;
  font-weight: 600;
  background: transparent;
}

.qty-control input:focus {
  outline: none;
  box-shadow: none;
}

.btn-remove-item {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px solid var(--bs-border-color);
  background: var(--bs-body-bg);
  transition: var(--transition);
}

.btn-remove-item:hover {
  background: #dc3545;
  border-color: #dc3545;
  color: white;
  transform: scale(1.1);
}

/* Sticky summary card */
@media (min-width: 992px) {
  .sticky-top {
    position: sticky;
    z-index: 1020;
  }
}

/* Mobile table alternative */
@media (max-width: 767px) {
  .cart-product-image {
    width: 60px;
    height: 60px;
  }
}

/* Animation for remove */
@keyframes fadeOut {
  from {
    opacity: 1;
    transform: translateX(0);
  }
  to {
    opacity: 0;
    transform: translateX(100px);
  }
}

.removing {
  animation: fadeOut 0.3s ease forwards;
}
</style>

<script src="assets/js/cart.js"></script>
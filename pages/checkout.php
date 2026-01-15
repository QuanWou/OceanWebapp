<?php
// pages/checkout.php
if (!defined('LAYOUT_INCLUDED')) {
  header('Location: ../index.php?page=home');
  exit;
}

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

$pageTitle  = 'Thanh toán - OCEAN Store';
$activePage = 'checkout';

// Nếu muốn bắt buộc đăng nhập để thanh toán thì mở dòng dưới:
 require_login();
?>

<!-- ========== BREADCRUMB ========== -->
<section class="bg-light py-3">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="index.php?page=cart">Giỏ hàng</a></li>
        <li class="breadcrumb-item active" aria-current="page">Thanh toán</li>
      </ol>
    </nav>
  </div>
</section>

<main class="flex-grow-1 py-5">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="section-title m-0">
        <i class="bi bi-credit-card me-2"></i>Thanh toán
      </h2>
      <p class="text-muted mt-2">Hoàn tất thông tin để đặt hàng tại OCEAN</p>
    </div>

    <div class="row g-4">
      <!-- Form thông tin giao hàng -->
      <div class="col-lg-8">
        <div class="card shadow-sm border-0 rounded-4">
          <div class="card-body p-4 p-md-5">
            <h5 class="fw-bold mb-3">Thông tin giao hàng</h5>
            <form id="checkout-form" autocomplete="on">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Họ và Tên</label>
                  <input type="text"
                         class="form-control"
                         name="fullname"
                         value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>"
                         required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Số điện thoại</label>
                  <input type="tel"
                         class="form-control"
                         name="phone"
                         pattern="^[0-9\+\-\s]{8,14}$"
                         required>
                </div>
                <div class="col-12 mb-3">
                  <label class="form-label">Địa chỉ</label>
                  <input type="text"
                         class="form-control"
                         name="address"
                         required>
                </div>
                <div class="col-12 mb-3">
                  <label class="form-label">Ghi chú (không bắt buộc)</label>
                  <textarea class="form-control"
                            rows="3"
                            name="note"
                            placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao..."></textarea>
                </div>
              </div>

              <h5 class="fw-bold mt-4 mb-3">Phương thức thanh toán</h5>
              <div class="vstack gap-2 mb-4">
                <div class="form-check">
                  <input class="form-check-input"
                         type="radio"
                         name="payment_method"
                         id="cod"
                         value="COD"
                         checked>
                  <label class="form-check-label" for="cod">
                    Thanh toán khi nhận hàng (COD)
                  </label>
                </div>
                <div class="form-check">
                  <input class="form-check-input"
                         type="radio"
                         name="payment_method"
                         id="bank"
                         value="BankTransfer">
                  <label class="form-check-label" for="bank">
                    Thẻ ngân hàng / Chuyển khoản
                  </label>
                </div>
              </div>

              <button type="submit"
                      class="btn btn-dark w-100 btn-lg rounded-pill shadow"
                      id="checkout-button">
                <i class="bi bi-lock-fill me-2"></i>Đặt hàng
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Tóm tắt đơn hàng -->
      <div class="col-lg-4">
        <div class="card shadow-sm border-0 rounded-4 sticky-top" style="top: 1rem;">
          <div class="card-body p-4">
            <h5 class="fw-bold mb-3">
              <i class="bi bi-receipt me-2"></i>Tóm tắt đơn hàng
            </h5>

            <div id="order-summary-container" class="mb-3 small">
              <!-- JS render -->
            </div>

            <hr>

            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Tạm tính</span>
              <span id="checkout-subtotal" class="fw-semibold">0₫</span>
            </div>
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">
                Phí vận chuyển
                <span class="d-block small text-muted">(Miễn phí cho đơn từ 500.000₫)</span>
              </span>
              <span id="checkout-shipping" class="fw-semibold">0₫</span>
            </div>

            <hr>

            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="fw-bold fs-5">Tổng cộng</span>
              <span class="fw-bold fs-4 text-primary" id="checkout-total">0₫</span>
            </div>

            <p class="text-muted small mb-0">
              Bằng việc tiếp tục, bạn đồng ý với
              <a href="#" class="link-secondary">Điều khoản sử dụng</a> của OCEAN.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<script>
// ====== Helpers ======
const VND   = n => new Intl.NumberFormat('vi-VN').format(Number(n || 0)) + '₫';
const numFrom = t => Number(String(t || '0').replace(/[^\d]/g, '')) || 0;
const CART_KEY = 'SHOP_CART';

function getCart() {
  try {
    return JSON.parse(localStorage.getItem(CART_KEY) || '[]') || [];
  } catch (e) {
    return [];
  }
}

// ====== Render tóm tắt đơn hàng ======
function renderSummary() {
  const wrap    = document.getElementById('order-summary-container');
  const subEl   = document.getElementById('checkout-subtotal');
  const shipEl  = document.getElementById('checkout-shipping');
  const totalEl = document.getElementById('checkout-total');

  const cart = getCart();

  if (!wrap || !subEl || !shipEl || !totalEl) {
    return { subtotal: 0, shipping: 0, total: 0, cart: [] };
  }

  if (!cart.length) {
    wrap.innerHTML = `
      <div class="alert alert-warning text-center rounded-4" role="alert">
        🛒 Giỏ hàng của bạn đang trống!<br>
        Vui lòng thêm sản phẩm trước khi thanh toán.
      </div>
    `;
    subEl.textContent   = '0₫';
    shipEl.textContent  = '0₫';
    totalEl.textContent = '0₫';
    return { subtotal: 0, shipping: 0, total: 0, cart: [] };
  }

  let subtotal = 0;
  let html = '<div class="vstack gap-3">';

  cart.forEach(it => {
    const price = numFrom(it.price);
    const qty   = Math.max(1, Number(it.qty ?? it.quantity ?? 1));
    const line  = price * qty;
    subtotal   += line;

    const img = (it.image || '').replace(/^\/?assets\//, 'assets/');
    const productId = it.productId || it.id || '—';

    html += `
      <div class="d-flex align-items-center gap-3">
        <img src="${img || 'assets/img/default-product.jpg'}"
             alt="${(it.name || '')}"
             class="rounded-4"
             style="width:64px;height:64px;object-fit:cover">
        <div class="flex-grow-1">
          <div class="fw-semibold text-truncate">${(it.name || 'Sản phẩm')}</div>
          <div class="small text-muted">
            Mã SP: ${productId}${it.variantId ? (' • Var: ' + it.variantId) : ''}<br>
            SL: ${qty} × ${VND(price)}
          </div>
        </div>
        <div class="fw-semibold">${VND(line)}</div>
      </div>
    `;
  });

  html += '</div>';
  wrap.innerHTML = html;

  const shipping = subtotal >= 500000 ? 0 : 30000;
  const total    = subtotal + shipping;

  subEl.textContent   = VND(subtotal);
  shipEl.textContent  = VND(shipping);
  totalEl.textContent = VND(total);

  return { subtotal, shipping, total, cart };
}

// ====== Gửi đơn hàng về backend ======
async function placeOrder(payload) {
  const res = await fetch('api/place_order.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  if (!res.ok) throw new Error('HTTP ' + res.status);
  return res.json();
}

document.addEventListener('DOMContentLoaded', () => {
  // Render tóm tắt lần đầu
  renderSummary();

  const form = document.getElementById('checkout-form');
  const btn  = document.getElementById('checkout-button');

  if (!form || !btn) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const { subtotal, shipping, total, cart } = renderSummary();
    if (!cart.length || subtotal <= 0) {
      alert('Giỏ hàng trống hoặc không hợp lệ! Vui lòng kiểm tra lại.');
      return;
    }

    const fd = new FormData(form);
    const orderInfo = Object.fromEntries(fd.entries());

    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Đang xử lý...';

    try {
      const payload = {
        customer: {
          fullname: orderInfo.fullname,
          phone:    orderInfo.phone,
          address:  orderInfo.address,
          note:     orderInfo.note || ''
        },
        items: cart.map(i => ({
          product_id: Number(i.productId || i.id || 0),
          variant_id: Number(i.variantId || 0),
          name:       i.name || '',
          price:      numFrom(i.price),
          qty:        Number(i.qty ?? i.quantity ?? 1),
          image:      (i.image || '').replace(/^\/?assets\//, 'assets/')
        })),
        amounts: { subtotal, shipping, total },
        payment_method: orderInfo.payment_method || 'COD'
      };

      const data = await placeOrder(payload);

      // Xoá giỏ + broadcast event cho header/cart
      localStorage.removeItem(CART_KEY);
      window.dispatchEvent(new Event('cart:changed'));
      window.dispatchEvent(new CustomEvent('cart:updated', { detail: { items: [] } }));

      if (typeof showToast === 'function') {
        showToast('Đặt hàng thành công! Mã đơn: ' + (data.order_code || data.order_id || 'N/A'), 'success');
      } else {
        alert('Đặt hàng thành công! Mã đơn: ' + (data.order_code || data.order_id || 'N/A'));
      }

      // Điều hướng về trang chủ (hoặc bạn có thể chuyển sang trang "order-success")
      window.location.href = 'index.php?page=home';
    } catch (err) {
      console.error(err);
      if (typeof showToast === 'function') {
        showToast('Có lỗi khi đặt hàng. Vui lòng thử lại!', 'danger');
      } else {
        alert('Có lỗi khi đặt hàng. Vui lòng thử lại!');
      }
    } finally {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-lock-fill me-2"></i>Đặt hàng';
    }
  });

  // Nếu giỏ hàng thay đổi ở tab khác
  window.addEventListener('storage', (e) => {
    if (e.key === CART_KEY) renderSummary();
  });
});
</script>

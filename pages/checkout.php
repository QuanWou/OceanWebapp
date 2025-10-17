<?php
// pages/checkout.php
if (!defined('LAYOUT_INCLUDED')) {
  header('Location: ../index.php?page=home');
  exit;
}
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

$pageTitle  = 'Checkout - OCEAN Store';
$activePage = 'checkout';
?>
<main class="flex-grow-1 py-5">
  <div class="container">
    <h2 class="fw-semibold mb-4 text-center">Checkout</h2>
    <div class="row g-4">
      <!-- Form thông tin giao hàng -->
      <div class="col-lg-8">
        <div class="card p-4 shadow-sm border-0">
          <h5 class="mb-3">Thông tin giao hàng</h5>
          <form id="checkout-form" autocomplete="on">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Họ và Tên</label>
                <input type="text" class="form-control" name="fullname"
                       value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" required />
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Số điện thoại</label>
                <input type="tel" class="form-control" name="phone"
                       pattern="^[0-9\+\-\s]{8,14}$" required />
              </div>
              <div class="col-12 mb-3">
                <label class="form-label">Địa chỉ</label>
                <input type="text" class="form-control" name="address" required />
              </div>
            </div>

            <h5 class="mt-4 mb-3">Phương thức thanh toán</h5>
            <div class="form-check mb-2">
              <input class="form-check-input" type="radio" name="payment_method" id="cod" value="COD" checked />
              <label class="form-check-label" for="cod">Thanh toán khi nhận hàng</label>
            </div>
            <div class="form-check mb-3">
              <input class="form-check-input" type="radio" name="payment_method" id="bank" value="BankTransfer" />
              <label class="form-check-label" for="bank">Thẻ ngân hàng</label>
            </div>

            <button type="submit" class="btn btn-primary w-100" id="checkout-button">Thanh toán</button>
          </form>
        </div>
      </div>

      <!-- Tóm tắt đơn hàng -->
      <div class="col-lg-4">
        <div class="card p-4 shadow-sm border-0">
          <h5 class="mb-3">Tóm tắt đơn hàng</h5>
          <div id="order-summary-container"></div>
          <hr />
          <div class="d-flex justify-content-between mb-2">
            <span>Tạm tính</span>
            <span id="checkout-subtotal">0₫</span>
          </div>
          <div class="d-flex justify-content-between mb-2">
            <span>Phí vận chuyển</span>
            <span id="checkout-shipping">0₫</span>
          </div>
          <hr />
          <div class="d-flex justify-content-between fw-bold">
            <span>Tổng cộng</span>
            <span class="text-primary" id="checkout-total">0₫</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</main>

<script>
// ===== Helpers =====
const VND = n => (n||0).toLocaleString('vi-VN') + '₫';
const numFrom = t => Number(String(t||'0').replace(/[^\d]/g,'')) || 0;

// Lấy cart từ localStorage theo khoá chuẩn 'SHOP_CART'
function getCart() {
  try { return JSON.parse(localStorage.getItem('SHOP_CART') || '[]'); }
  catch(e){ return []; }
}

// Render tóm tắt đơn
function renderSummary() {
  const wrap   = document.getElementById('order-summary-container');
  const subEl  = document.getElementById('checkout-subtotal');
  const shipEl = document.getElementById('checkout-shipping');
  const totalEl= document.getElementById('checkout-total');

  const cart = getCart();

  if (!cart.length) {
    wrap.innerHTML = '<div class="text-muted">Giỏ hàng trống.</div>';
    subEl.textContent  = '0₫';
    shipEl.textContent = '0₫';
    totalEl.textContent= '0₫';
    setTimeout(()=> window.location.href = 'index.php?page=products', 800);
    return { subtotal:0, shipping:0, total:0, cart: [] };
  }

  let subtotal = 0;
  let html = '<div class="vstack gap-3">';
  cart.forEach(it => {
    const price = +it.price || numFrom(it.price);
    const qty   = Math.max(1, +it.qty || 1);
    const line  = price * qty;
    subtotal   += line;

    const img = (it.image || '').replace(/^\/?assets\//, 'assets/');
    html += `
      <div class="d-flex align-items-center gap-3">
        <img src="${img || 'assets/img/default-product.jpg'}" alt="${(it.name||'')}" class="rounded" style="width:64px;height:64px;object-fit:cover">
        <div class="flex-grow-1">
          <div class="fw-semibold text-truncate">${(it.name||'Sản phẩm')}</div>
          <div class="small text-muted">
            Mã SP: ${(it.productId||'—')}${it.variantId?(' • Var: '+it.variantId):''}
            — SL: ${qty} × ${VND(price)}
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

  subEl.textContent  = VND(subtotal);
  shipEl.textContent = VND(shipping);
  totalEl.textContent= VND(total);

  return { subtotal, shipping, total, cart };
}

// Gọi API tạo đơn
async function placeOrder(payload) {
  const res = await fetch('api/place_order.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify(payload)
  });
  if (!res.ok) throw new Error('HTTP ' + res.status);
  return res.json();
}

document.addEventListener('DOMContentLoaded', () => {
  renderSummary();

  // đồng bộ badge trong header (đã có listener cart:updated)
  if (window.ShopCart && typeof ShopCart.renderCount === 'function') ShopCart.renderCount();

  const form = document.getElementById('checkout-form');
  const btn  = document.getElementById('checkout-button');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const { subtotal, shipping, total, cart } = renderSummary();
    if (!cart.length) {
      alert('Giỏ hàng trống! Vui lòng thêm sản phẩm để thanh toán.');
      return;
    }

    const fd = new FormData(form);
    const orderInfo = Object.fromEntries(fd.entries());

    btn.disabled = true;
    btn.textContent = 'Đang xử lý...';

    try {
      const payload = {
        customer: {
          fullname: orderInfo.fullname,
          phone: orderInfo.phone,
          address: orderInfo.address
        },
        items: cart.map(i => ({
          product_id: Number(i.productId || 0),
          variant_id: Number(i.variantId || 0),
          name: i.name || '',
          price: Number(i.price || 0),
          qty: Number(i.qty || 1),
          image: (i.image || '').replace(/^\/?assets\//,'assets/')
        })),
        amounts: { subtotal, shipping, total },
        payment_method: orderInfo.payment_method || 'COD'
      };

      const data = await placeOrder(payload);

      // Clear giỏ + phát tín hiệu để header cập nhật badge
      localStorage.removeItem('SHOP_CART');
      window.dispatchEvent(new CustomEvent('cart:updated', { detail: { items: [] }}));

      alert('Đặt hàng thành công! Mã đơn: ' + (data.order_code || data.order_id || 'N/A'));
      window.location.href = 'index.php?page=home';
    } catch (err) {
      console.error(err);
      alert('Có lỗi khi đặt hàng. Vui lòng thử lại!');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Thanh toán';
    }
  });

  // nếu mở nhiều tab – thay đổi giỏ ở tab khác thì cập nhật lại tóm tắt
  window.addEventListener('storage', (e) => {
    if (e.key === 'SHOP_CART') renderSummary();
  });
});
</script>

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

<main class="flex-grow-1 py-5">
  <div class="container">
    <h2 class="fw-semibold mb-4 text-center">🛒 Giỏ hàng của bạn</h2>

    <!-- Bảng sản phẩm -->
    <div class="table-responsive mb-4">
      <table class="table align-middle">
        <thead class="table-light">
          <tr>
            <th style="width:8%"></th>
            <th style="width:42%">Sản phẩm</th>
            <th class="text-end"   style="width:15%">Giá</th>
            <th                    style="width:15%">Số lượng</th>
            <th class="text-end"   style="width:15%">Tạm tính</th>
            <th class="text-end"   style="width:5%"></th>
          </tr>
        </thead>
        <tbody id="cart-table-body"><!-- JS render --></tbody>
      </table>
    </div>

    <!-- Tổng cộng -->
    <div class="d-flex justify-content-between align-items-center">
      <a href="index.php?page=products" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Tiếp tục mua sắm
      </a>
      <div class="text-end">
        <h5>
          Tổng tiền:
          <span id="cart-subtotal" class="text-primary fw-bold">0₫</span>
        </h5>
        <a href="index.php?page=checkout" class="btn btn-primary mt-2" id="checkout-btn">Thanh toán ngay</a>
      </div>
    </div>
  </div>
</main>

<script>
// ====== Nếu bạn đã có assets/js/cart-actions.js (ShopCart) thì dùng luôn:
document.addEventListener('DOMContentLoaded', function () {
  const hasShopCart = !!(window.ShopCart && typeof ShopCart.renderTable === 'function');

  function updateBadge() {
    // header.js đã nghe 'cart:updated' & 'storage', nhưng gọi lại cho chắc
    const ev = new CustomEvent('cart:updated', { detail: { items: loadCart().items } });
    window.dispatchEvent(ev);
  }

  function loadCart() {
    const keys = ['SHOP_CART','cart'];
    for (const k of keys) {
      try {
        const arr = JSON.parse(localStorage.getItem(k) || '[]');
        if (Array.isArray(arr)) return { key: k, items: arr };
      } catch(e){}
    }
    return { key: 'SHOP_CART', items: [] };
  }

  function renderFallback() {
    const tbody = document.getElementById('cart-table-body');
    const subtotalEl = document.getElementById('cart-subtotal');
    const btnCheckout = document.getElementById('checkout-btn');
    const cart = loadCart().items;

    tbody.innerHTML = '';
    let subtotal = 0;

    if (!cart.length) {
      tbody.innerHTML = `<tr><td colspan="6" class="text-center text-secondary py-5">Giỏ hàng trống.</td></tr>`;
      subtotalEl.textContent = '0₫';
      btnCheckout.classList.add('disabled'); btnCheckout.setAttribute('aria-disabled','true');
      return;
    }

    btnCheckout.classList.remove('disabled'); btnCheckout.removeAttribute('aria-disabled');

    cart.forEach((it, idx) => {
      const line = Number(it.price || 0) * Number(it.qty || 1);
      subtotal += line;
      const img = it.image ? it.image.replace(/^\/?assets\//,'assets/') : 'assets/img/default-product.jpg';

      tbody.insertAdjacentHTML('beforeend', `
        <tr data-idx="${idx}">
          <td><img src="${img}" alt="" class="rounded" style="width:56px;height:56px;object-fit:cover"></td>
          <td>
            <div class="fw-semibold">${(it.name||'Sản phẩm')}</div>
            ${it.variantId ? `<div class="small text-muted">#${it.variantId}</div>` : ''}
          </td>
          <td class="text-end">${new Intl.NumberFormat('vi-VN').format(it.price||0)}₫</td>
          <td>
            <div class="input-group input-group-sm" style="max-width:140px">
              <button class="btn btn-outline-secondary btn-sm btn-dec" type="button">-</button>
              <input type="number" class="form-control text-center qty-input" min="1" value="${it.qty||1}">
              <button class="btn btn-outline-secondary btn-sm btn-inc" type="button">+</button>
            </div>
          </td>
          <td class="text-end line-total">${new Intl.NumberFormat('vi-VN').format(line)}₫</td>
          <td class="text-end">
            <button class="btn btn-sm btn-outline-danger btn-remove"><i class="bi bi-trash"></i></button>
          </td>
        </tr>
      `);
    });

    subtotalEl.textContent = new Intl.NumberFormat('vi-VN').format(subtotal) + '₫';
  }

  function saveCart(items) {
    localStorage.setItem('SHOP_CART', JSON.stringify(items));
    window.dispatchEvent(new CustomEvent('cart:updated', { detail: { items } }));
  }

  // Fallback events
  document.getElementById('cart-table-body').addEventListener('click', (e) => {
    const row = e.target.closest('tr[data-idx]');
    if (!row) return;
    const idx = Number(row.dataset.idx);
    const cart = loadCart().items;

    if (e.target.closest('.btn-inc')) {
      cart[idx].qty = Number(cart[idx].qty||1) + 1;
      saveCart(cart);
      renderFallback();
      return;
    }
    if (e.target.closest('.btn-dec')) {
      cart[idx].qty = Math.max(1, Number(cart[idx].qty||1) - 1);
      saveCart(cart);
      renderFallback();
      return;
    }
    if (e.target.closest('.btn-remove')) {
      cart.splice(idx,1);
      saveCart(cart);
      renderFallback();
      return;
    }
  });

  document.getElementById('cart-table-body').addEventListener('change', (e) => {
    if (!e.target.classList.contains('qty-input')) return;
    const row = e.target.closest('tr[data-idx]');
    const idx = Number(row.dataset.idx);
    const cart = loadCart().items;
    cart[idx].qty = Math.max(1, Number(e.target.value||1));
    saveCart(cart);
    renderFallback();
  });

  // Render
  if (hasShopCart) {
    ShopCart.renderTable();   // nếu bạn có sẵn module này
    ShopCart.renderCount();   // badge
  } else {
    renderFallback();
    updateBadge();
  }

  // Đồng bộ đa tab
  window.addEventListener('storage', (e) => {
    if (['SHOP_CART','cart'].includes(e.key)) {
      if (hasShopCart) { ShopCart.renderTable(); ShopCart.renderCount(); }
      else { renderFallback(); }
    }
  });
});
</script>

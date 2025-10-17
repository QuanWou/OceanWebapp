// ===== Utilities =====
function parsePriceToNumber(raw) {
  // nhận "299.000₫" hoặc "299000" -> 299000 (number)
  if (typeof raw === "number") return raw;
  if (!raw) return 0;
  return Number(String(raw).replace(/[^\d]/g, "")) || 0;
}

function getCart() {
  return JSON.parse(localStorage.getItem("cart") || "[]");
}

function setCart(c) {
  localStorage.setItem("cart", JSON.stringify(c));
  updateNavBadge();
}

// badge ở header (ưu tiên id, fallback class cũ)
function updateNavBadge() {
  const cart = getCart();
  const count = cart.reduce((s, i) => s + Number(i.quantity || i.qty || 1), 0);
  const badge =
    document.getElementById("nav-cart-count") ||
    document.querySelector(".cart-counter");
  if (badge) badge.textContent = String(count || 0);
}

// ===== Add to cart (gọi từ button) =====
window.addToCart = function (id, name, price, image, qty = 1) {
  const cart = getCart();
  const priceNum = parsePriceToNumber(price);
  const quantity = Math.max(1, parseInt(qty, 10) || 1);

  const idx = cart.findIndex((p) => p.id === id);
  if (idx >= 0) {
    cart[idx].quantity += quantity;
  } else {
    cart.push({ id, name, price: priceNum, image, quantity });
  }
  setCart(cart);
  alert("Đã thêm vào giỏ hàng!");
};

// ===== Cart page render =====
function renderCart() {
  const tbody = document.getElementById("cart-items-body");
  const totalDisplay = document.getElementById("cart-total-display");

  if (!tbody || !totalDisplay) return; // không phải trang cart

  let cart = getCart();
  tbody.innerHTML = "";
  let total = 0;

  if (cart.length === 0) {
    tbody.innerHTML = `
      <tr>
        <td colspan="5" class="text-center py-5 text-muted">
          <i class="bi bi-bag-x fs-1 d-block mb-3"></i>
          Giỏ hàng của bạn đang trống 😢
        </td>
      </tr>`;
    totalDisplay.textContent = "0₫";
    updateNavBadge();
    return;
  }

  cart.forEach((item, index) => {
    const price = parsePriceToNumber(item.price);
    const qty = Number(item.quantity || 1);
    const line = price * qty;
    total += line;

    const tr = document.createElement("tr");
    tr.innerHTML = `
      <td>
        <div class="d-flex align-items-center">
          <img src="${
            item.image
          }" width="60" height="60" class="rounded me-3" alt="${item.name}">
          <span>${item.name}</span>
        </div>
      </td>
      <td class="text-center">${price.toLocaleString("vi-VN")}₫</td>
      <td class="text-center">
        <div class="d-inline-flex align-items-center">
          <button class="btn btn-sm btn-outline-secondary me-1" data-action="minus" data-index="${index}">
            <i class="bi bi-dash"></i>
          </button>
          <span class="px-2">${qty}</span>
          <button class="btn btn-sm btn-outline-secondary ms-1" data-action="plus" data-index="${index}">
            <i class="bi bi-plus"></i>
          </button>
        </div>
      </td>
      <td class="text-end">${line.toLocaleString("vi-VN")}₫</td>
      <td class="text-end">
        <button class="btn btn-sm btn-outline-danger" data-action="remove" data-index="${index}">
          <i class="bi bi-trash"></i>
        </button>
      </td>
    `;
    tbody.appendChild(tr);
  });

  totalDisplay.textContent = total.toLocaleString("vi-VN") + "₫";
  updateNavBadge();

  // Uỷ quyền sự kiện (ít listener hơn)
  tbody.onclick = (e) => {
    const btn = e.target.closest("button[data-action]");
    if (!btn) return;
    const action = btn.getAttribute("data-action");
    const i = Number(btn.getAttribute("data-index"));
    cart = getCart();

    if (action === "minus") {
      cart[i].quantity -= 1;
      if (cart[i].quantity <= 0) cart.splice(i, 1);
    } else if (action === "plus") {
      cart[i].quantity += 1;
    } else if (action === "remove") {
      if (confirm("Bạn có chắc muốn xóa sản phẩm này không?"))
        cart.splice(i, 1);
    }
    setCart(cart);
    renderCart(); // re-render
  };
}

// ===== Checkout summary render =====
function renderCheckoutSummary() {
  const container = document.getElementById("order-summary-container");
  const subEl = document.getElementById("checkout-subtotal");
  const shipEl = document.getElementById("checkout-shipping");
  const totalEl = document.getElementById("checkout-total");
  if (!container || !subEl || !shipEl || !totalEl) return; // không phải trang checkout

  const cart = getCart();
  let subtotal = 0;

  container.innerHTML = cart
    .map((item) => {
      const price = parsePriceToNumber(item.price);
      const qty = Number(item.quantity || 1);
      const line = price * qty;
      subtotal += line;
      return `
      <div class="d-flex justify-content-between mb-2 small">
        <span>${item.name} × ${qty}</span>
        <span>${line.toLocaleString("vi-VN")}₫</span>
      </div>`;
    })
    .join("");

  const ship = subtotal > 0 ? 30000 : 0;
  subEl.textContent = subtotal.toLocaleString("vi-VN") + "₫";
  shipEl.textContent = ship.toLocaleString("vi-VN") + "₫";
  totalEl.textContent = (subtotal + ship).toLocaleString("vi-VN") + "₫";
}

// ===== Init =====
document.addEventListener("DOMContentLoaded", () => {
  updateNavBadge();
  renderCart();
  renderCheckoutSummary();
});

// Đồng bộ nhiều tab
window.addEventListener("storage", (e) => {
  if (e.key === "cart") {
    updateNavBadge();
    renderCart();
    renderCheckoutSummary();
  }
});
// Lấy giỏ hàng từ localStorage
const cart = JSON.parse(localStorage.getItem("cart") || "[]");

// Tính tổng số lượng sản phẩm
const tongSoLuong = cart.reduce(
  (tong, item) => tong + Number(item.quantity || 1),
  0
);

// Gán vào badge trong navbar
const navCountEl = document.getElementById("nav-cart-count");
if (navCountEl) navCountEl.textContent = String(tongSoLuong);

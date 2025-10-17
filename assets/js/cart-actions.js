// assets/js/cart-actions.js
// Guard: nếu đã init rồi thì thoát
if (window.__SHOPCART_INIT__) {
  /* đã khởi tạo, không chạy lại */
} else {
  window.__SHOPCART_INIT__ = true;
}

(function () {
  // === GUARD: nếu script bị nạp lần 2 thì thoát ngay
  if (window.__SHOPCART_LOADED__) return;
  window.__SHOPCART_LOADED__ = true;

  const STORAGE_KEY = "SHOP_CART";

  function load() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY) || "[]";
      const arr = JSON.parse(raw);
      return Array.isArray(arr) ? arr : [];
    } catch (e) {
      return [];
    }
  }

  function save(items) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
    // Cập nhật ngay cho cùng tab
    window.dispatchEvent(new Event("cart:changed"));
  }

  function add(item) {
    const items = load();
    // Khóa duy nhất theo sản phẩm + biến thể
    const key = `${Number(item.id)}-${Number(item.variantId || 0)}`;
    const idx = items.findIndex((x) => `${x.id}-${x.variantId || 0}` === key);
    if (idx >= 0) {
      items[idx].qty = (items[idx].qty || 1) + (item.qty || 1);
    } else {
      items.push({
        id: Number(item.id),
        variantId: Number(item.variantId || 0),
        name: String(item.name || "Sản phẩm"),
        price: Number(item.price || 0),
        image: String(item.image || ""),
        qty: Math.max(1, Number(item.qty || 1)),
      });
    }
    save(items);
  }

  function remove(index) {
    const items = load();
    items.splice(index, 1);
    save(items);
  }

  function updateQty(index, qty) {
    const items = load();
    if (!items[index]) return;
    items[index].qty = Math.max(1, Number(qty || 1));
    save(items);
  }

  function subtotal() {
    return load().reduce((s, i) => s + Number(i.price) * Number(i.qty || 1), 0);
  }

  function totalQty() {
    return load().reduce((s, i) => s + Number(i.qty || 1), 0);
  }

  // ----- RENDER UI -----
  function renderCount() {
    const el = document.getElementById("nav-cart-count");
    if (!el) return;
    el.textContent = String(totalQty() || 0);
  }

  function renderTable() {
    const tbody = document.getElementById("cart-table-body");
    if (!tbody) return;

    const items = load();
    if (!items.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="text-center text-secondary py-5">
            Giỏ hàng trống.
          </td>
        </tr>`;
      const subEl = document.getElementById("cart-subtotal");
      if (subEl) subEl.textContent = "0₫";
      return;
    }

    const rows = items
      .map((it, i) => {
        const line = Number(it.price) * Number(it.qty || 1);
        const img = it.image || "assets/img/default-product.jpg";
        return `
        <tr>
          <td><img src="${img}" alt="" class="rounded" style="width:56px;height:56px;object-fit:cover"></td>
          <td>
            <div class="fw-semibold">${escapeHtml(it.name)}</div>
            ${
              it.variantId
                ? `<div class="text-muted small">Variant ID: ${it.variantId}</div>`
                : ``
            }
          </td>
          <td class="text-end">${fmtVND(it.price)}</td>
          <td>
            <input type="number" min="1" value="${it.qty || 1}"
              data-cart-qty-index="${i}"
              class="form-control form-control-sm" style="width:88px">
          </td>
          <td class="text-end">${fmtVND(line)}</td>
          <td class="text-end">
            <button type="button" class="btn btn-sm btn-outline-danger" data-cart-remove-index="${i}">
              <i class="bi bi-trash"></i>
            </button>
          </td>
        </tr>`;
      })
      .join("");

    tbody.innerHTML = rows;

    const subEl = document.getElementById("cart-subtotal");
    if (subEl) subEl.textContent = fmtVND(subtotal());

    // Bind xóa
    tbody.querySelectorAll("[data-cart-remove-index]").forEach((btn) => {
      btn.addEventListener(
        "click",
        () => {
          remove(Number(btn.getAttribute("data-cart-remove-index")));
        },
        { once: true }
      );
    });

    // Bind thay đổi số lượng
    tbody.querySelectorAll("[data-cart-qty-index]").forEach((inp) => {
      inp.addEventListener("change", () => {
        updateQty(
          Number(inp.getAttribute("data-cart-qty-index")),
          Number(inp.value || 1)
        );
      });
    });
  }

  // ----- BẮT SỰ KIỆN THÊM VÀO GIỎ (event delegation, gắn 1 lần) -----
  document.addEventListener(
    "click",
    function (e) {
      const btn = e.target.closest("[data-add-to-cart]");
      if (!btn) return;

      e.preventDefault(); // đề phòng button trong form
      const id = Number(btn.dataset.addToCart);
      const variantId = Number(btn.dataset.variantId || 0);
      const name = btn.dataset.name || "Sản phẩm";
      const price = Number(btn.dataset.price || 0);
      const image = btn.dataset.image || "";
      const qtyInput = document.getElementById("product-quantity");
      const qty = qtyInput ? Number(qtyInput.value || 1) : 1;

      add({ id, variantId, name, price, image, qty });

      try {
        btn.blur();
      } catch (e) {}
      if (typeof bootstrap !== "undefined") {
        const toast = document.createElement("div");
        toast.className =
          "position-fixed bottom-0 end-0 m-3 toast align-items-center text-white bg-success border-0";
        toast.role = "alert";
        toast.innerHTML = `
        <div class="d-flex">
          <div class="toast-body">
            Đã thêm <strong>${escapeHtml(name)}</strong> vào giỏ.
          </div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>`;
        document.body.appendChild(toast);
        const t = new bootstrap.Toast(toast, { delay: 1500 });
        t.show();
        toast.addEventListener("hidden.bs.toast", () => toast.remove());
      } else {
        alert("Đã thêm vào giỏ!");
      }
    },
    { passive: false }
  );

  // ----- UTIL -----
  function fmtVND(n) {
    return new Intl.NumberFormat("vi-VN").format(Number(n || 0)) + "₫";
  }
  function escapeHtml(s) {
    return String(s).replace(
      /[&<>"']/g,
      (m) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#039;",
        }[m])
    );
  }

  // Expose
  window.ShopCart = {
    load,
    save,
    add,
    remove,
    updateQty,
    subtotal,
    totalQty,
    renderCount,
    renderTable,
  };

  // Khởi tạo
  document.addEventListener("DOMContentLoaded", () => {
    renderCount();
    renderTable();
  });

  // Đồng bộ giữa tab và trong cùng tab
  window.addEventListener("storage", (e) => {
    if (e.key === STORAGE_KEY) {
      renderCount();
      renderTable();
    }
  });
  window.addEventListener("cart:changed", () => {
    renderCount();
    renderTable();
  });
})();

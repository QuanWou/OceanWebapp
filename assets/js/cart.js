// assets/js/cart.js

(function () {
  // Chặn load 2 lần
  if (window.__OCEAN_CART_CORE__) return;
  window.__OCEAN_CART_CORE__ = true;

  // Dùng 2 key để tương thích dữ liệu cũ
  const CART_KEYS = ["SHOP_CART", "cart"];

  // ====== CORE STORAGE ======

  //ĐỌC GIỎ HÀNG TỪ localStorage
  function loadCart() {
    // Trả về { items: [...] }
    for (const k of CART_KEYS) {
      try {
        const raw = localStorage.getItem(k);
        if (!raw) continue;
        const arr = JSON.parse(raw);
        if (Array.isArray(arr)) return { key: k, items: arr };
      } catch (e) {}
    }
    return { key: "SHOP_CART", items: [] };
  }

  //Chuẩn hóa số lượng sản phẩm, đảm bảo luôn ≥ 1.
  function normalizeQty(item) {
    return Math.max(
      1,
      Number(item.qty ?? item.quantity ?? item.so_luong ?? 1) || 1
    );
  }

  //Tính tổng số lượng tất cả sản phẩm trong giỏ.
  function totalQty() {
    const { items } = loadCart();
    return items.reduce((sum, it) => sum + normalizeQty(it), 0);
  }

  //Định dạng số tiền theo tiền Việt Nam.
  function fmtVND(n) {
    return new Intl.NumberFormat("vi-VN").format(Number(n || 0)) + "₫";
  }

  //Chuyển giá từ chuỗi sang số để phục vụ tính toán.
  function parsePrice(val) {
    if (typeof val === "number") return val;
    if (!val) return 0;
    return Number(String(val).replace(/[^\d]/g, "")) || 0;
  }

  // Cập nhật số lượng sản phẩm trên icon giỏ hàng ở navbar.
  function renderNavCount() {
    const el = document.getElementById("nav-cart-count");
    if (!el) return;
    el.textContent = String(totalQty());
  }

  // ====== THAO TÁC GIỎ HÀNG ======

  //Thêm sản phẩm vào giỏ hoặc tăng số lượng nếu sản phẩm đã tồn tại.
  function addToCart(item) {
    const data = loadCart();
    const items = data.items;

    const id = Number(item.id);
    const variantId = Number(item.variantId || 0);
    const key = `${id}-${variantId}`;

    //KIỂM TRA SẢN PHẨM ĐÃ TỒN TẠI CHƯA
    const idx = items.findIndex((x) => `${x.id}-${x.variantId || 0}` === key);

    const addQty = normalizeQty(item);

    //CẬP NHẬT SỐ LƯỢNG HOẶC THÊM MỚI Nếu đã có → tăng số lượng .Nếu chưa có → thêm mới
    if (idx >= 0) {
      const old = normalizeQty(items[idx]);
      items[idx].qty = old + addQty;
    } else {
      items.push({
        id,
        variantId,
        name: String(item.name || "Sản phẩm"),
        price: Number(item.price || 0),
        image: String(item.image || ""),
        qty: addQty,
      });
    }
    //LƯU LẠI localStorage
    saveCart(items);
    renderNavCount();
  }

  //Lưu giỏ hàng vào localStorage và phát sự kiện để các trang khác cập nhật.
  function saveCart(items) {
    const json = JSON.stringify(items); //JSON.stringify → chuyển mảng thành chuỗi
    localStorage.setItem("SHOP_CART", json);
    localStorage.setItem("cart", json); // ghi cả 2 key vào localStorage
    window.dispatchEvent(new Event("cart:changed")); //Phát sự kiện để các trang khác tự cập nhật
  }

  //Cập nhật số lượng của một sản phẩm trong giỏ.
  function updateQty(index, qty) {
    const data = loadCart();
    const items = data.items;
    if (!items[index]) return;
    items[index].qty = Math.max(1, Number(qty || 1));
    saveCart(items);
    renderNavCount();
  }

  //Xóa sản phẩm khỏi giỏ hàng theo vị trí.
  function removeItem(index) {
    const data = loadCart();
    const items = data.items;
    items.splice(index, 1);
    saveCart(items);
    renderNavCount();
  }

  // Render toàn bộ giao diện trang giỏ hàng (desktop + mobile), tính tạm tính và tổng tiền.
  function renderCartPage() {
    const tbody = document.getElementById("cart-table-body");
    const mobileBody = document.getElementById("cart-mobile-body");
    const subtotalEl = document.getElementById("cart-subtotal-preview");
    const totalEl = document.getElementById("cart-total");
    const checkoutBtn = document.getElementById("checkout-btn");
    const emptyCart = document.getElementById("empty-cart");
    const cartSection = document.querySelector(".row.g-4");

    // Không phải trang giỏ thì bỏ qua
    if (!tbody || !mobileBody || !subtotalEl || !totalEl) return;

    const { items } = loadCart();
    let subtotal = 0;

    // Giỏ rỗng
    if (!items.length) {
      if (cartSection) cartSection.style.display = "none";
      if (emptyCart) emptyCart.style.display = "block";

      subtotalEl.textContent = "0₫";
      totalEl.textContent = "0₫";
      if (checkoutBtn) {
        checkoutBtn.classList.add("disabled");
        checkoutBtn.setAttribute("aria-disabled", "true");
      }
      renderNavCount();
      return;
    }

    // Có hàng
    if (cartSection) cartSection.style.display = "flex";
    if (emptyCart) emptyCart.style.display = "none";

    tbody.innerHTML = "";
    mobileBody.innerHTML = "";

    //Cộng dồn từng sản phẩm
    items.forEach((it, idx) => {
      const price = parsePrice(it.price ?? it.unit_price);
      const qty = normalizeQty(it);
      const line = price * qty;
      subtotal += line;

      const img = it.image
        ? String(it.image).replace(/^\/?assets\//, "assets/")
        : "assets/img/default-product.jpg";
      const name = it.name || "Sản phẩm";

      // --- Desktop row ---
      tbody.insertAdjacentHTML(
        "beforeend",
        `
        <tr data-idx="${idx}" class="cart-item-row">
          <td class="ps-4 py-3" style="width:100px;">
            <img src="${img}" alt="${name}" class="cart-product-image">
          </td>
          <td class="py-3">
            <div class="fw-semibold mb-1">${name}</div>
            ${
              it.variantId
                ? `<div class="small text-muted">Mã: ${it.variantId}</div>`
                : ""
            }
          </td>
          <td class="text-center py-3">
            <span class="fw-semibold">${fmtVND(price)}</span>
          </td>
          <td class="text-center py-3">
            <div class="qty-control">
              <button class="btn-dec" type="button" aria-label="Giảm">−</button>
              <input type="number" class="qty-input" min="1" value="${qty}" aria-label="Số lượng">
              <button class="btn-inc" type="button" aria-label="Tăng">+</button>
            </div>
          </td>
          <td class="text-center py-3">
            <span class="fw-bold line-total">${fmtVND(line)}</span>
          </td>
          <td class="text-center pe-4 py-3">
            <button class="btn-remove-item btn-remove" type="button" title="Xóa">
              <i class="bi bi-trash"></i>
            </button>
          </td>
        </tr>
      `
      );

      // --- Mobile card ---
      mobileBody.insertAdjacentHTML(
        "beforeend",
        `
        <div class="cart-item-card p-3" data-idx="${idx}">
          <div class="d-flex gap-3 mb-3">
            <img src="${img}" alt="${name}" class="cart-product-image flex-shrink-0">
            <div class="flex-grow-1">
              <h6 class="mb-1">${name}</h6>
              ${
                it.variantId
                  ? `<div class="small text-muted mb-2">Mã: ${it.variantId}</div>`
                  : ""
              }
              <div class="fw-bold text-primary">${fmtVND(price)}</div>
            </div>
            <button class="btn-remove-item btn-remove align-self-start" type="button" title="Xóa">
              <i class="bi bi-trash"></i>
            </button>
          </div>
          <div class="d-flex justify-content-between align-items-center">
            <div class="qty-control">
              <button class="btn-dec" type="button" aria-label="Giảm">−</button>
              <input type="number" class="qty-input" min="1" value="${qty}" aria-label="Số lượng">
              <button class="btn-inc" type="button" aria-label="Tăng">+</button>
            </div>
            <div class="text-end">
              <div class="small text-muted">Thành tiền</div>
              <div class="fw-bold line-total">${fmtVND(line)}</div>
            </div>
          </div>
        </div>
      `
      );
    });

    // Tổng tiền
    subtotalEl.textContent = fmtVND(subtotal);
    totalEl.textContent = fmtVND(subtotal);

    if (checkoutBtn) {
      checkoutBtn.classList.remove("disabled");
      checkoutBtn.removeAttribute("aria-disabled");
    }

    renderNavCount();
  }

  document.addEventListener("click", (e) => {
    const itemEl = e.target.closest("[data-idx]");
    if (!itemEl) return;

    const idx = Number(itemEl.dataset.idx);
    const data = loadCart();
    const items = data.items;
    if (!items[idx]) return;

    // Tăng
    if (e.target.closest(".btn-inc")) {
      const old = normalizeQty(items[idx]);
      items[idx].qty = old + 1;
      saveCart(items);
      renderCartPage();
      return;
    }

    // Giảm
    if (e.target.closest(".btn-dec")) {
      const old = normalizeQty(items[idx]);
      items[idx].qty = Math.max(1, old - 1);
      saveCart(items);
      renderCartPage();
      return;
    }

    // Xóa
    if (e.target.closest(".btn-remove")) {
      itemEl.classList.add("removing");
      setTimeout(() => {
        items.splice(idx, 1);
        saveCart(items);
        renderCartPage();
      }, 250);
    }
  });

  //TRƯỜNG HỢP NHẬP SỐ TRỰC TIẾP
  document.addEventListener("change", (e) => {
    if (!e.target.classList.contains("qty-input")) return;
    const itemEl = e.target.closest("[data-idx]");
    if (!itemEl) return;

    const idx = Number(itemEl.dataset.idx);
    const data = loadCart();
    const items = data.items;
    if (!items[idx]) return;

    const val = Math.max(1, parseInt(e.target.value, 10) || 1);
    items[idx].qty = val;
    saveCart(items);
    renderCartPage();
  });

  // ====== SYNC GIỮA CÁC TAB ======
  window.addEventListener("storage", (e) => {
    if (CART_KEYS.includes(e.key)) {
      renderCartPage();
      renderNavCount();
    }
  });

  window.addEventListener("cart:changed", () => {
    renderCartPage();
    renderNavCount();
  });

  // ====== INIT ======
  // Khi MỞ TRANG GIỎ HÀNG → JS TỰ ĐỌC LẠI localStorage
  document.addEventListener("DOMContentLoaded", () => {
    renderNavCount();
    renderCartPage(); //ĐỌC DỮ LIỆU GIỎ
  });

  // ====== PUBLIC API ======
  window.OceanCart = {
    loadCart,
    saveCart,
    addToCart,
    updateQty,
    removeItem,
    totalQty,
    renderNavCount,
    renderCartPage,
  };
})();

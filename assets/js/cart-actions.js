// assets/js/cart-actions.js

document.addEventListener("DOMContentLoaded", () => {
  if (!window.OceanCart) return;

  // Bắt sự kiện các nút "Thêm vào giỏ"
  document.querySelectorAll("[data-add-to-cart]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const id = Number(btn.dataset.addToCart);
      const name = btn.dataset.name || "Sản phẩm";
      const price = Number(btn.dataset.price || 0);
      const image = btn.dataset.image || "";
      const variantId = Number(btn.dataset.variantId || 0);
    //GỌI HÀM THÊM VÀO GIỎ . Khi bấm “Thêm vào giỏ” → DỮ LIỆU ĐƯỢC LƯU
      OceanCart.addToCart({
        id,
        variantId,
        name,
        price,
        image,
        qty: 1,
      });

      // Optional: thêm hiệu ứng
      btn.classList.add("active");
      setTimeout(() => btn.classList.remove("active"), 200);
    });
  });

  // Render lại icon khi vào trang
  OceanCart.renderNavCount();
});

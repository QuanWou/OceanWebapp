// assets/js/home.js

// Wishlist function
function addToWishlist(e, productId) {
  const btn = e.currentTarget;
  const icon = btn.querySelector("i");

  if (!icon) return;

  // Toggle heart icon
  const isActive = icon.classList.contains("bi-heart-fill");

  if (isActive) {
    icon.classList.remove("bi-heart-fill");
    icon.classList.add("bi-heart");
    icon.style.color = "";

    if (typeof showToast === "function") {
      showToast("Đã xóa khỏi yêu thích", "info");
    }
  } else {
    icon.classList.remove("bi-heart");
    icon.classList.add("bi-heart-fill");
    icon.style.color = "#dc3545";

    if (typeof showToast === "function") {
      showToast("Đã thêm vào yêu thích", "success");
    }
  }

  // TODO: Send AJAX request to save wishlist
  // fetch('api/wishlist.php', { method: 'POST', body: ... })
}

// Load images with fade effect
document.addEventListener("DOMContentLoaded", function () {
  const lazyImages = document.querySelectorAll('img[loading="lazy"]');

  lazyImages.forEach((img) => {
    const onLoad = () => img.classList.add("loaded");

    if (img.complete) {
      onLoad();
    } else {
      img.addEventListener("load", onLoad, { once: true });
    }
  });
});
// assets/js/products.js

// Wishlist function
function addToWishlist(e, productId) {
  const btn = e.currentTarget;
  const icon = btn.querySelector("i");
  if (!icon) return;

  const isActive = icon.classList.contains("bi-heart-fill");

  if (isActive) {
    icon.classList.remove("bi-heart-fill");
    icon.classList.add("bi-heart");
    icon.style.color = "";

    if (typeof showToast === "function") {
      showToast("Đã xóa khỏi yêu thích", "info");
    }
  } else {
    icon.classList.remove("bi-heart");
    icon.classList.add("bi-heart-fill");
    icon.style.color = "#dc3545";

    // Animation
    btn.style.transform = "scale(1.2)";
    setTimeout(() => {
      btn.style.transform = "scale(1)";
    }, 200);

    if (typeof showToast === "function") {
      showToast("Đã thêm vào yêu thích", "success");
    }
  }

  // TODO: gửi AJAX lưu wishlist nếu cần
  // fetch('api/wishlist.php', { method: 'POST', body: ... })
}

// Smooth scroll to top when changing page
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".pagination a").forEach((link) => {
    link.addEventListener("click", function () {
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  });

  // Image lazy loading effect
  const images = document.querySelectorAll('img[loading="lazy"]');
  images.forEach((img) => {
    const onLoad = () => {
      img.style.opacity = "0";
      setTimeout(() => {
        img.style.transition = "opacity 0.3s ease";
        img.style.opacity = "1";
      }, 50);
    };

    if (img.complete) {
      onLoad();
    } else {
      img.addEventListener("load", onLoad, { once: true });
    }
  });
});

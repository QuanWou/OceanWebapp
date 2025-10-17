// assets/js/app.js
(function () {
  // ---------- CART BADGE ----------
  function getCart() {
    try {
      return JSON.parse(localStorage.getItem("cart") || "[]");
    } catch {
      return [];
    }
  }
  function updateNavBadge() {
    const cart = getCart();
    const total = cart.reduce((s, i) => s + Number(i.quantity || 1), 0);
    const badge =
      document.getElementById("nav-cart-count") ||
      document.querySelector(".cart-counter");
    if (badge) badge.textContent = String(total || 0);
  }

  // Đồng bộ nhiều tab
  window.addEventListener("storage", (e) => {
    if (e.key === "cart") updateNavBadge();
  });

  // ---------- THEME TOGGLE ----------
  function initThemeToggle() {
    const btn = document.getElementById("themeToggle");
    const htmlEl = document.documentElement;
    if (!btn || !htmlEl) return;

    // trạng thái từ localStorage
    const saved = localStorage.getItem("theme");
    if (saved === "dark" || saved === "light") {
      htmlEl.setAttribute("data-bs-theme", saved);
      btn.innerHTML =
        saved === "dark"
          ? '<i class="bi bi-sun"></i>'
          : '<i class="bi bi-moon"></i>';
    }

    btn.addEventListener("click", () => {
      const isLight = htmlEl.getAttribute("data-bs-theme") === "light";
      const next = isLight ? "dark" : "light";
      htmlEl.setAttribute("data-bs-theme", next);
      btn.innerHTML = isLight
        ? '<i class="bi bi-sun"></i>'
        : '<i class="bi bi-moon"></i>';
      localStorage.setItem("theme", next);
    });
  }

  // ---------- HERO CAROUSEL PING-PONG ----------
  function initHeroCarousel() {
    const carouselEl = document.getElementById("heroCarousel");
    if (!carouselEl || typeof bootstrap === "undefined") return;

    const bsCarousel = new bootstrap.Carousel(carouselEl, {
      interval: false,
      ride: false,
      pause: false,
      wrap: true,
    });

    let directionRight = true;
    let currentIndex = 0;
    const slidesCount = carouselEl.querySelectorAll(".carousel-item").length;
    const intervalTime = 3500;

    // Cập nhật index khi người dùng tự chuyển slide
    carouselEl.addEventListener("slid.bs.carousel", (e) => {
      currentIndex = e.to;
      if (currentIndex === slidesCount - 1) directionRight = false;
      else if (currentIndex === 0) directionRight = true;
    });

    function slideCustom() {
      if (document.hidden) return;
      if (directionRight) {
        bsCarousel.next();
        currentIndex++;
        if (currentIndex >= slidesCount - 1) directionRight = false;
      } else {
        bsCarousel.prev();
        currentIndex--;
        if (currentIndex <= 0) directionRight = true;
      }
    }

    setInterval(slideCustom, intervalTime);
  }

  // ---------- SEARCH SAFETY ----------
  function initSearchGuard() {
    // mọi form có role="search" sẽ bị chặn nếu trống
    document.querySelectorAll('form[role="search"]').forEach((form) => {
      form.addEventListener("submit", (e) => {
        const input = form.querySelector(
          "input[type='search'], input[name='q']"
        );
        if (!input) return;
        if (!input.value.trim()) {
          e.preventDefault();
          input.focus();
        }
      });
    });
  }

  // ---------- BOOT ----------
  document.addEventListener("DOMContentLoaded", () => {
    updateNavBadge();
    initThemeToggle();
    initHeroCarousel();
    initSearchGuard();
  });
})();

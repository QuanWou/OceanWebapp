<?php
if (!defined('LAYOUT_INCLUDED')) {
    define('LAYOUT_INCLUDED', true);
    include __DIR__ . '/../includes/header.php';
}

$pageTitle  = 'Đăng nhập - OCEAN Store';
$activePage = 'login';
?>

<main class="flex-grow-1 d-flex align-items-center justify-content-center py-5">
  <div class="auth-card">
    <h3>Welcome Back 👋</h3>

    <?php if (isset($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['success'])): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <form id="loginForm" action="auth/login.php" method="POST" novalidate>
      <!-- CSRF -->
      <input type="hidden" name="csrf_token"
             value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

      <!-- Email -->
      <div class="mb-3">
        <label class="form-label fw-semibold" for="email">Email address</label>
        <input
          type="email"
          name="email"
          id="email"
          class="form-control"
          placeholder="Enter your email"
          required
        />
        <div class="invalid-feedback">Vui lòng nhập email hợp lệ.</div>
      </div>

      <!-- Password -->
      <div class="mb-3">
        <label class="form-label fw-semibold" for="password">Password</label>
        <input
          type="password"
          name="password"
          id="password"
          class="form-control"
          placeholder="Enter your password"
          required
          minlength="6"
        />
        <div class="invalid-feedback">Mật khẩu phải có ít nhất 6 ký tự.</div>
      </div>

      <!-- Remember + Quên mật khẩu -->
      <div class="d-flex justify-content-between mb-4 align-items-center">
        <div class="form-check">
          <input type="checkbox" class="form-check-input" id="remember" name="remember">
          <label for="remember" class="form-check-label">Remember me</label>
        </div>
        <a href="#" class="text-decoration-none small">Quên mật khẩu?</a>
      </div>

      <!-- Nút đăng nhập -->
      <button type="submit" class="btn btn-primary w-100 mb-3">Đăng nhập</button>

      <!-- Link đăng ký -->
      <p class="text-center small mb-0">
        Bạn chưa có tài khoản?
        <a href="?page=register" class="fw-semibold">Đăng ký ngay</a>
      </p>
    </form>
  </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const form = document.querySelector("#loginForm");
  if (!form) return;

  form.addEventListener("submit", function (e) {
    e.preventDefault();

    const email = document.getElementById("email");
    const password = document.getElementById("password");
    let valid = true;

    // Reset trạng thái
    email.classList.remove("is-invalid");
    password.classList.remove("is-invalid");

    // Validate email
    const emailPattern = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i;
    if (!emailPattern.test(email.value.trim())) {
      email.classList.add("is-invalid");
      valid = false;
    }

    // Validate password
    if (password.value.trim().length < 6) {
      password.classList.add("is-invalid");
      valid = false;
    }

    // Submit nếu hợp lệ
    if (valid) {
      form.submit();
    }
  });

  // Real-time validation khi người dùng nhập
  const email = document.getElementById("email");
  const password = document.getElementById("password");

  email.addEventListener("input", function() {
    const emailPattern = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i;
    if (emailPattern.test(email.value.trim())) {
      email.classList.remove("is-invalid");
    }
  });

  password.addEventListener("input", function() {
    if (password.value.trim().length >= 6) {
      password.classList.remove("is-invalid");
    }
  });
});
</script>

<?php
if (!defined('LAYOUT_INCLUDED_ONCE')) {
    include __DIR__ . '/../includes/footer.php';
}
?>

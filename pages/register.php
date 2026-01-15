<?php
if (!defined('LAYOUT_INCLUDED')) {
    define('LAYOUT_INCLUDED', true);
    include __DIR__ . '/../includes/header.php';
}

$pageTitle  = 'Đăng ký - OCEAN Store';
$activePage = 'register';
?>

<main class="flex-grow-1 d-flex align-items-center justify-content-center py-5">
  <div class="auth-card">
    <h3>Tạo tài khoản mới</h3>

    <!-- Thông báo lỗi -->
    <?php if (isset($_GET['error'])): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <!-- Thông báo thành công -->
    <?php if (isset($_GET['success'])): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($_GET['success'], ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <!-- Form đăng ký -->
    <form id="registerForm" action="auth/register.php" method="POST" novalidate>
      <!-- CSRF -->
      <input type="hidden" name="csrf_token"
             value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

      <div class="mb-3">
        <label class="form-label fw-semibold" for="name">Họ và tên</label>
        <input
          type="text"
          name="name"
          id="name"
          class="form-control"
          placeholder="Nhập họ tên"
          required
        />
        <div class="invalid-feedback">Vui lòng nhập họ và tên.</div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold" for="email">Địa chỉ email</label>
        <input
          type="email"
          name="email"
          id="email"
          class="form-control"
          placeholder="Nhập email"
          required
        />
        <div class="invalid-feedback">Vui lòng nhập email hợp lệ.</div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold" for="password">Mật khẩu</label>
        <input
          type="password"
          name="password"
          id="password"
          class="form-control"
          placeholder="Nhập mật khẩu (tối thiểu 6 ký tự, gồm chữ và số)"
          required
          minlength="6"
        />
        <div class="invalid-feedback">
          Mật khẩu phải có ít nhất 6 ký tự và chứa cả chữ và số.
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label fw-semibold" for="confirm_password">Nhập lại mật khẩu</label>
        <input
          type="password"
          name="confirm_password"
          id="confirm_password"
          class="form-control"
          placeholder="Xác nhận mật khẩu"
          required
        />
        <div class="invalid-feedback">Mật khẩu xác nhận không khớp.</div>
      </div>

      <div class="form-check mb-4">
        <input
          type="checkbox"
          class="form-check-input"
          id="agree"
          required
        />
        <label for="agree" class="form-check-label">
          Tôi đồng ý với
          <a href="#" class="text-decoration-none">Điều khoản sử dụng</a>
        </label>
        <div class="invalid-feedback">Bạn cần đồng ý với điều khoản.</div>
      </div>

      <button type="submit" class="btn btn-primary w-100 mb-3">Đăng ký</button>

      <p class="text-center small mb-0">
        Bạn đã có tài khoản?
        <a href="?page=login" class="fw-semibold">Đăng nhập ngay</a>
      </p>
    </form>
  </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const form = document.getElementById("registerForm");
  if (!form) return;

  const name            = document.getElementById("name");
  const email           = document.getElementById("email");
  const password        = document.getElementById("password");
  const confirmPassword = document.getElementById("confirm_password");
  const agree           = document.getElementById("agree");

  const emailPattern    = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i;
  const passwordPattern = /^(?=.*[A-Za-z])(?=.*\d).{6,}$/; // ít nhất 1 chữ + 1 số, >= 6 ký tự

  form.addEventListener("submit", function (e) {
    e.preventDefault();

    let valid = true;

    // Reset trạng thái
    [name, email, password, confirmPassword, agree].forEach(el => {
      el.classList.remove("is-invalid");
    });

    // Validate name
    if (!name.value.trim()) {
      name.classList.add("is-invalid");
      valid = false;
    }

    // Validate email
    if (!emailPattern.test(email.value.trim())) {
      email.classList.add("is-invalid");
      valid = false;
    }

    // Validate password: độ dài + chứa chữ và số
    if (!passwordPattern.test(password.value.trim())) {
      password.classList.add("is-invalid");
      valid = false;
    }

    // Validate confirm password
    if (confirmPassword.value.trim() !== password.value.trim()) {
      confirmPassword.classList.add("is-invalid");
      valid = false;
    }

    // Validate agree checkbox
    if (!agree.checked) {
      agree.classList.add("is-invalid");
      valid = false;
    }

    // Submit nếu hợp lệ
    if (valid) {
      form.submit();
    }
  });

  // Real-time validation
  name.addEventListener("input", function() {
    if (name.value.trim()) {
      name.classList.remove("is-invalid");
    }
  });

  email.addEventListener("input", function() {
    if (emailPattern.test(email.value.trim())) {
      email.classList.remove("is-invalid");
    }
  });

  password.addEventListener("input", function() {
    const value = password.value.trim();

    if (passwordPattern.test(value)) {
      password.classList.remove("is-invalid");
    } else {
      password.classList.add("is-invalid");
    }

    // Kiểm tra lại confirm password nếu đã nhập
    if (confirmPassword.value.trim()) {
      if (confirmPassword.value.trim() === value) {
        confirmPassword.classList.remove("is-invalid");
      } else {
        confirmPassword.classList.add("is-invalid");
      }
    }
  });

  confirmPassword.addEventListener("input", function() {
    if (confirmPassword.value.trim() === password.value.trim()) {
      confirmPassword.classList.remove("is-invalid");
    } else {
      confirmPassword.classList.add("is-invalid");
    }
  });

  agree.addEventListener("change", function() {
    if (agree.checked) {
      agree.classList.remove("is-invalid");
    }
  });
});
</script>

<?php
if (!defined('LAYOUT_INCLUDED_ONCE')) {
    include __DIR__ . '/../includes/footer.php';
}
?>

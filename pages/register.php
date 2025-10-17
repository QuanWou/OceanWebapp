<?php
if (!defined('LAYOUT_INCLUDED')) {
  header('Location: ../index.php?page=home');
  exit;
}
$pageTitle  = 'Đăng ký - OCEAN Store';
$activePage = 'register';
include __DIR__ . '/includes/header.php';
?>

<main class="flex-grow-1 d-flex align-items-center justify-content-center py-5">
  <div class="card shadow p-4" style="max-width: 450px; width: 100%;">
    <h3 class="text-center mb-4">Tạo tài khoản mới 🧑‍💻</h3>

    <!-- Form đăng ký -->
    <form action="auth/register.php" method="POST">

      <div class="mb-3">
        <label class="form-label">Họ và tên</label>
        <input
          type="text"
          name="name"
          class="form-control"
          placeholder="Nhập họ tên"
          required
        />
      </div>

      <div class="mb-3">
        <label class="form-label">Địa chỉ email</label>
        <input
          type="email"
          name="email"
          class="form-control"
          placeholder="Nhập email"
          required
        />
      </div>

      <div class="mb-3">
        <label class="form-label">Mật khẩu</label>
        <input
          type="password"
          name="password"
          class="form-control"
          placeholder="Nhập mật khẩu"
          required
        />
      </div>

      <div class="mb-3">
        <label class="form-label">Nhập lại mật khẩu</label>
        <input
          type="password"
          name="confirm_password"
          class="form-control"
          placeholder="Xác nhận mật khẩu"
          required
        />
      </div>

      <div class="form-check mb-3">
        <input type="checkbox" class="form-check-input" id="agree" required />
        <label for="agree" class="form-check-label">
          Tôi đồng ý với
          <a href="#" class="text-decoration-none">Điều khoản sử dụng</a>
        </label>
      </div>

      <button type="submit" class="btn btn-primary w-100 mb-3">
        Đăng ký
      </button>

      <p class="text-center small mb-0">
        Bạn đã có tài khoản?
        <a href="?page=login" class="text-primary fw-semibold">Đăng nhập</a>
      </p>
    </form>
  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

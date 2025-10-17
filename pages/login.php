<?php
if (!defined('LAYOUT_INCLUDED')) {
  header('Location: ../index.php?page=home');
  exit;
}
$pageTitle  = 'Đăng nhập - OCEAN Store';
$activePage = 'login';
include __DIR__ . '/includes/header.php';
?>

<main class="flex-grow-1 d-flex align-items-center justify-content-center py-5">
  <div class="card shadow p-4" style="max-width: 420px; width: 100%;">
    <h3 class="text-center mb-4">Welcome Back 👋</h3>

    <!-- Form đăng nhập -->
    <form action="auth/login.php" method="POST">
      <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" name="email" class="form-control" placeholder="Enter your email" required />
      </div>

      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" placeholder="Enter your password" required />
      </div>

      <div class="d-flex justify-content-between mb-3">
        <div class="form-check">
          <input type="checkbox" class="form-check-input" id="remember" />
          <label for="remember" class="form-check-label">Remember me</label>
        </div>
        <a href="#" class="text-decoration-none small">Quên mật khẩu?</a>
      </div>

      <button type="submit" class="btn btn-primary w-100 mb-3">Login</button>

      <p class="text-center small mb-0">
        Bạn chưa có tài khoản?
        <a href="?page=register" class="text-primary fw-semibold">Đăng ký</a>
      </p>
    </form><?php
// pages/login.php
if (!defined('LAYOUT_INCLUDED')) {  // chỉ cho phép đi qua index.php
  header('Location: ../index.php?page=login'); exit;
}
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

$activePage = 'login';
$pageTitle  = 'Đăng nhập - OCEAN';
?>

<!-- form login ở đây, KHÔNG include header/footer -->
<div class="container py-5" style="max-width:640px">
  <div class="card p-4 shadow-sm border-0">
    <h3 class="text-center mb-4">Welcome Back 👋</h3>
    <form method="post" action="auth/login.php" autocomplete="on">
      <div class="mb-3">
        <label class="form-label">Email address</label>
        <input type="email" name="email" class="form-control" required />
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required />
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="remember" name="remember">
        <label class="form-check-label" for="remember">Remember me</label>
      </div>
      <button class="btn btn-primary w-100">Login</button>
    </form>
    <div class="text-center mt-3">Bạn chưa có tài khoản? <a href="index.php?page=register">Đăng ký</a></div>
  </div>
</div>

  </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

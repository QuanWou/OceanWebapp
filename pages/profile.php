<?php
if (!defined('LAYOUT_INCLUDED')) {
    header('Location: ../index.php?page=home');
    exit;
}

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

require_login(); // yêu cầu đăng nhập

$userId = current_user_id();

$pageTitle  = "Hồ sơ của tôi – OCEAN";
$activePage = "profile";

// Lấy thông tin user
$stmt = $conn->prepare("SELECT id, ho_ten, email, so_dien_thoai, dia_chi_mac_dinh FROM nguoi_dung WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    echo "<main class='container py-5'><div class='alert alert-danger'>Không tìm thấy tài khoản.</div></main>";
    exit;
}
?>

<main class="flex-grow-1 py-5">
  <div class="container">
    <h2 class="fw-semibold mb-4 text-center">Hồ sơ cá nhân</h2>

    <div class="row g-4">

      <!-- ===== Thông tin cá nhân ===== -->
      <div class="col-lg-6">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-light fw-semibold">Thông tin cá nhân</div>
          <div class="card-body">
            <form action="api/profile_update.php" method="post">

              <div class="mb-3">
                <label class="form-label">Họ và tên</label>
                <input type="text" name="ho_ten" class="form-control"
                       value="<?= htmlspecialchars($user['ho_ten']) ?>" required>
              </div>

              <div class="mb-3">
                <label class="form-label">Email (không thể thay đổi)</label>
                <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
              </div>

              <div class="mb-3">
                <label class="form-label">Số điện thoại</label>
                <input type="text" name="so_dien_thoai" class="form-control"
                       value="<?= htmlspecialchars($user['so_dien_thoai'] ?? '') ?>">
              </div>

              <div class="mb-3">
                <label class="form-label">Địa chỉ mặc định</label>
                <textarea name="dia_chi" class="form-control" rows="2"><?= htmlspecialchars($user['dia_chi_mac_dinh'] ?? '') ?></textarea>
              </div>

              <button type="submit" class="btn btn-primary w-100">Cập nhật thông tin</button>
            </form>
          </div>
        </div>
      </div>

      <!-- ===== Đổi mật khẩu ===== -->
      <div class="col-lg-6">
        <div class="card shadow-sm border-0">
          <div class="card-header bg-light fw-semibold">Đổi mật khẩu</div>
          <div class="card-body">
            <form action="api/change_password.php" method="post">
              <div class="mb-3">
                <label class="form-label">Mật khẩu hiện tại</label>
                <input type="password" name="current_password" class="form-control" required>
              </div>

              <div class="mb-3">
                <label class="form-label">Mật khẩu mới</label>
                <input type="password" name="new_password" class="form-control" required minlength="6">
              </div>

              <div class="mb-3">
                <label class="form-label">Nhập lại mật khẩu mới</label>
                <input type="password" name="confirm_password" class="form-control" required minlength="6">
              </div>

              <button type="submit" class="btn btn-outline-primary w-100">Đổi mật khẩu</button>
            </form>
          </div>
        </div>
      </div>

    </div>
  </div>
</main>

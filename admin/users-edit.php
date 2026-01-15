<?php
// admin/users-edit.php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho admin (vai_tro_id = 1)
if (empty($_SESSION['user_id']) || (int)($_SESSION['user_role'] ?? 0) !== 1) {
  header('Location: ../index.php?page=login&error=' . urlencode('Bạn không có quyền truy cập trang quản trị.'));
  exit;
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
if ($id <= 0) {
  header('Location: users.php');
  exit;
}

$errors  = [];
$success = "";

// Lấy danh sách vai trò
$roles = [];
$rRes = $conn->query("SELECT id, ten_vai_tro FROM vai_tro ORDER BY id ASC");
while ($rRes && $row = $rRes->fetch_assoc()) {
  $roles[] = $row;
}
if ($rRes) $rRes->close();

// ====== SUBMIT ======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $token = $_POST['csrf_token'] ?? '';
  if (!verify_csrf($token)) {
    $errors[] = 'Mã CSRF không hợp lệ, vui lòng tải lại trang.';
  } else {
    $ho_ten  = trim($_POST['ho_ten'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $sdt     = trim($_POST['so_dien_thoai'] ?? '');
    $diachi  = trim($_POST['dia_chi_mac_dinh'] ?? '');
    $roleId  = (int)($_POST['vai_tro_id'] ?? 0);
    $status  = isset($_POST['trang_thai']) ? 1 : 0;

    if ($ho_ten === '') $errors[] = 'Họ tên không được để trống.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $errors[] = 'Email không hợp lệ.';
    }

    // Kiểm tra trùng email với user khác
    $stmt = $conn->prepare("SELECT id FROM nguoi_dung WHERE email = ? AND id <> ? LIMIT 1");
    $stmt->bind_param("si", $email, $id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
      $errors[] = 'Email đã được sử dụng bởi tài khoản khác.';
    }
    $stmt->close();

    if (!$errors) {
      $sql = "
        UPDATE nguoi_dung
        SET ho_ten = ?, email = ?, so_dien_thoai = ?, dia_chi_mac_dinh = ?,
            vai_tro_id = ?, trang_thai = ?
        WHERE id = ?
      ";
      $stmt = $conn->prepare($sql);
      $stmt->bind_param(
        "ssssiis",
        $ho_ten,
        $email,
        $sdt,
        $diachi,
        $roleId,
        $status,
        $id
      );
      // Sửa kiểu bind_param: vai_tro_id, trang_thai, id đều là int
      $stmt->close();
    }
  }
}

// Lấy lại thông tin user để hiển thị (luôn luôn)
$stmt = $conn->prepare("
  SELECT id, email, ho_ten, so_dien_thoai, dia_chi_mac_dinh, vai_tro_id, trang_thai, ngay_tao
  FROM nguoi_dung
  WHERE id = ?
  LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
  header('Location: users.php?error=' . urlencode('Không tìm thấy người dùng.'));
  exit;
}
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <title>Sửa người dùng - OCEAN Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    body { min-height: 100vh; background:#f5f5f7; }
    .sidebar { min-height:100vh; background:#0f172a; color:#e5e7eb; }
    .sidebar a { color:#cbd5f5; text-decoration:none; }
    .sidebar a.active, .sidebar a:hover { background:rgba(148,163,184,.2); color:#fff; }
  </style>
</head>
<body>
<div class="d-flex">
  <!-- SIDEBAR -->
  <?php require_once __DIR__ . '/sidebar.php'; ?>
    
  <!-- MAIN -->
  <main class="flex-grow-1">
    <header class="border-bottom bg-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <h5 class="mb-0">Sửa người dùng</h5>
        <small class="text-muted">ID #<?= (int)$user['id'] ?> · tạo ngày <?= htmlspecialchars($user['ngay_tao']) ?></small>
      </div>
      <a href="users.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Danh sách
      </a>
    </header>

    <div class="p-4">
      <div class="card shadow-sm border-0">
        <div class="card-body">
          <?php if ($errors): ?>
            <div class="alert alert-danger">
              <ul class="mb-0">
                <?php foreach ($errors as $er): ?>
                  <li><?= htmlspecialchars($er) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" class="row g-3">
            <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">

            <div class="col-md-6">
              <label class="form-label">Họ và tên</label>
              <input type="text" name="ho_ten" class="form-control"
                     value="<?= htmlspecialchars($user['ho_ten'] ?? '') ?>" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control"
                     value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
            </div>

            <div class="col-md-6">
              <label class="form-label">Số điện thoại</label>
              <input type="text" name="so_dien_thoai" class="form-control"
                     value="<?= htmlspecialchars($user['so_dien_thoai'] ?? '') ?>">
            </div>

            <div class="col-md-6">
              <label class="form-label">Vai trò</label>
              <select name="vai_tro_id" class="form-select">
                <?php foreach ($roles as $r): ?>
                  <option value="<?= (int)$r['id'] ?>" <?= (int)$user['vai_tro_id']==(int)$r['id']?'selected':'' ?>>
                    <?= htmlspecialchars($r['ten_vai_tro']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-12">
              <label class="form-label">Địa chỉ mặc định</label>
              <textarea name="dia_chi_mac_dinh" rows="2" class="form-control"><?= htmlspecialchars($user['dia_chi_mac_dinh'] ?? '') ?></textarea>
            </div>

            <div class="col-md-4">
              <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="trang_thai" id="status"
                       <?= (int)$user['trang_thai'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="status">
                  Tài khoản hoạt động
                </label>
              </div>
            </div>

            <div class="col-12 mt-3">
              <button class="btn btn-primary">
                <i class="bi bi-save"></i> Lưu thay đổi
              </button>
              <a href="users.php" class="btn btn-outline-secondary ms-2">Hủy</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

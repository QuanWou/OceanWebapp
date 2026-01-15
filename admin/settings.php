<?php
// admin/settings.php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho admin (vai_tro_id = 1)
if (empty($_SESSION['user_id']) || (int)($_SESSION['user_role'] ?? 0) !== 1) {
  header('Location: ../index.php?page=login&error=' . urlencode('Bạn không có quyền truy cập trang quản trị.'));
  exit;
}

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

$adminName = $_SESSION['user_name'] ?? 'Admin';
$errors = [];
$msg    = $_GET['msg'] ?? '';

// Lấy cấu hình site (id=1)
$stmt = $conn->prepare("SELECT id, ten_site, logo_duong_dan FROM cau_hinh_site WHERE id = 1 LIMIT 1");
$stmt->execute();
$site = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$site) {
  // Nếu chưa có bản ghi thì tạo mới 
  $conn->query("INSERT INTO cau_hinh_site (id, ten_site, logo_duong_dan) VALUES (1, 'OCEAN', NULL)");
  $site = ['id' => 1, 'ten_site' => 'OCEAN', 'logo_duong_dan' => null];
}

// Xử lý POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $token = $_POST['csrf_token'] ?? '';
  if (!verify_csrf($token)) {
    $errors[] = 'Mã CSRF không hợp lệ, vui lòng tải lại trang.';
  } else {
    $tenSite = trim($_POST['ten_site'] ?? '');
    $logo    = trim($_POST['logo_duong_dan'] ?? '');

    if ($tenSite === '') {
      $errors[] = 'Tên site không được để trống.';
    }

    if (!$errors) {
      $stmt = $conn->prepare("UPDATE cau_hinh_site SET ten_site = ?, logo_duong_dan = ? WHERE id = 1");
      $stmt->bind_param("ss", $tenSite, $logo);
      $stmt->execute();
      $stmt->close();

      header('Location: settings.php?msg=' . urlencode('Đã lưu cấu hình site.'));
      exit;
    } else {
      // giữ lại giá trị đã nhập
      $site['ten_site']      = $tenSite;
      $site['logo_duong_dan']= $logo;
    }
  }
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <title>Cấu hình site - OCEAN Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    body { min-height:100vh; background:#f5f5f7; }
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
        <h5 class="mb-0">Cấu hình site</h5>
        <small class="text-muted">Thay đổi tên shop và logo hiển thị trên header.</small>
      </div>
    </header>

    <div class="p-4">
      <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <?= h($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $er): ?>
              <li><?= h($er) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-lg-7">
          <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
              <h6 class="mb-0"><i class="bi bi-shop me-1"></i> Thông tin chung</h6>
            </div>
            <div class="card-body">
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">

                <div class="mb-3">
                  <label class="form-label">Tên site / Brand name</label>
                  <input type="text"
                         name="ten_site"
                         class="form-control"
                         value="<?= h($site['ten_site']) ?>"
                         required>
                  <div class="form-text">
                    Ví dụ: <code>OCEAN</code>, <code>OCEAN Store</code>...
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label">Đường dẫn logo</label>
                  <input type="text"
                         name="logo_duong_dan"
                         class="form-control"
                         value="<?= h($site['logo_duong_dan']) ?>"
                         placeholder="VD: uploads/logo-ocean.png hoặc https://...">
                  <div class="form-text">
                    Nếu để trống sẽ chỉ hiển thị chữ tên shop.  
                    Header đang dùng cột <code>logo_duong_dan</code> này.
                  </div>
                </div>

                <button class="btn btn-primary">
                  <i class="bi bi-save me-1"></i> Lưu cấu hình
                </button>
              </form>
            </div>
          </div>
        </div>

        <!-- Preview logo nhỏ -->
        <div class="col-lg-5 mt-4 mt-lg-0">
          <div class="card shadow-sm border-0">
            <div class="card-header bg-white">
              <h6 class="mb-0"><i class="bi bi-eye me-1"></i> Xem trước header</h6>
            </div>
            <div class="card-body">
              <div class="border rounded-3 p-3 d-flex align-items-center gap-3">
                <?php if (!empty($site['logo_duong_dan'])): ?>
                  <img src="<?= h($site['logo_duong_dan']) ?>" alt="Logo preview"
                       style="height:32px;object-fit:contain">
                <?php else: ?>
                  <div class="border rounded-circle d-flex align-items-center justify-content-center"
                       style="width:40px;height:40px;">
                    <span class="fw-bold"><?= mb_strtoupper(mb_substr($site['ten_site'],0,1,'UTF-8'),'UTF-8') ?></span>
                  </div>
                <?php endif; ?>
                <span class="fw-semibold"><?= h($site['ten_site']) ?></span>
                <span class="badge bg-light text-muted ms-auto">Preview</span>
              </div>
              <div class="mt-3 small text-muted">
                Phần này mô phỏng nhanh header: logo + tên site.  
                Khi bạn lưu, toàn bộ front-end (header.php) sẽ dùng cấu hình mới.
              </div>
            </div>
          </div>
        </div>

      </div><!-- row -->
    </div><!-- p-4 -->
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

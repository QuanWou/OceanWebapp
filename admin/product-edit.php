<?php
// admin/product-edit.php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho admin
if (empty($_SESSION['user_id']) || (int)($_SESSION['user_role'] ?? 0) !== 1) {
    header('Location: ../index.php?page=login&error=' . urlencode('Bạn không có quyền truy cập trang quản trị.'));
    exit;
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

// Lấy danh sách danh mục
$categories = [];
if ($rs = $conn->query("SELECT id, ten_danh_muc FROM danh_muc ORDER BY ten_danh_muc ASC")) {
    while ($row = $rs->fetch_assoc()) $categories[] = $row;
    $rs->close();
}

$id          = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit      = $id > 0;
$errors      = [];
$successMsg  = "";

// Giá trị mặc định
$product = [
    'ten_san_pham' => '',
    'danh_muc_id'  => null,
    'mo_ta'        => '',
    'trang_thai'   => 1,
    'ngay_tao'     => null,
];

// Nếu là edit thì load sản phẩm
if ($isEdit) {
    $stmt = $conn->prepare("SELECT * FROM san_pham WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        $product = $row;
    } else {
        $errors[] = "Sản phẩm không tồn tại.";
        $isEdit = false;
        $id = 0;
    }
    $stmt->close();
}

// Xử lý submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPost = (int)($_POST['id'] ?? 0);
    $name   = trim($_POST['ten_san_pham'] ?? '');
    $catId  = (int)($_POST['danh_muc_id'] ?? 0);
    $desc   = trim($_POST['mo_ta'] ?? '');
    $status = isset($_POST['trang_thai']) ? 1 : 0;

    if ($name === '') {
        $errors[] = "Vui lòng nhập tên sản phẩm.";
    }

    if (empty($errors)) {
        if ($idPost > 0) {
            // UPDATE
            $sql = "UPDATE san_pham
                    SET ten_san_pham = ?, danh_muc_id = ?, mo_ta = ?, trang_thai = ?
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            // cho phép danh_muc_id = 0 => NULL nếu muốn
            $catVal = $catId > 0 ? $catId : null;
            $stmt->bind_param("sisii", $name, $catVal, $desc, $status, $idPost);
            $stmt->execute();
            $stmt->close();

            $successMsg = "Cập nhật sản phẩm thành công.";
            // cập nhật biến product để hiển thị lại form
            $product['ten_san_pham'] = $name;
            $product['danh_muc_id']  = $catVal;
            $product['mo_ta']        = $desc;
            $product['trang_thai']   = $status;
        } else {
            // INSERT
            $sql = "INSERT INTO san_pham (ten_san_pham, danh_muc_id, mo_ta, trang_thai, ngay_tao)
                    VALUES (?, ?, ?, ?, NOW())";
            $stmt = $conn->prepare($sql);
            $catVal = $catId > 0 ? $catId : null;
            $stmt->bind_param("sisi", $name, $catVal, $desc, $status);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();

            header('Location: product-edit.php?id=' . (int)$newId . '&saved=1');
            exit;
        }
    }
}

if (isset($_GET['saved']) && $_GET['saved'] == 1) {
    $successMsg = "Đã tạo sản phẩm mới thành công.";
}
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <title><?= $isEdit ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?> - OCEAN Admin</title>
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
        <h5 class="mb-0"><?= $isEdit ? 'Sửa sản phẩm' : 'Thêm sản phẩm mới' ?></h5>
        <small class="text-muted">
          <?= $isEdit ? 'ID: ' . (int)$product['id'] : 'Tạo mới sản phẩm' ?>
        </small>
      </div>
      <a href="products.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Danh sách
      </a>
    </header>

    <div class="p-4">
      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0">
            <?php foreach ($errors as $e): ?>
              <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php if ($successMsg): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <?= htmlspecialchars($successMsg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <div class="card border-0 shadow-sm">
        <div class="card-body">
          <form method="post">
            <input type="hidden" name="id" value="<?= $isEdit ? (int)$product['id'] : 0 ?>">

            <div class="mb-3">
              <label class="form-label">Tên sản phẩm <span class="text-danger">*</span></label>
              <input type="text"
                     name="ten_san_pham"
                     class="form-control"
                     required
                     value="<?= htmlspecialchars($product['ten_san_pham'] ?? '') ?>">
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Danh mục</label>
                <select name="danh_muc_id" class="form-select">
                  <option value="0">— Chưa phân loại —</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>"
                      <?= (int)($product['danh_muc_id'] ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                      <?= htmlspecialchars($cat['ten_danh_muc']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="col-md-6 mb-3">
                <label class="form-label">Trạng thái hiển thị</label>
                <div class="form-check form-switch mt-1">
                  <input class="form-check-input" type="checkbox"
                         id="switchStatus"
                         name="trang_thai"
                    <?= (int)($product['trang_thai'] ?? 1) === 1 ? 'checked' : '' ?>>
                  <label class="form-check-label" for="switchStatus">
                    Hiển thị trên cửa hàng
                  </label>
                </div>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label">Mô tả</label>
              <textarea name="mo_ta" rows="5" class="form-control"
                        placeholder="Mô tả chi tiết sản phẩm..."><?= htmlspecialchars($product['mo_ta'] ?? '') ?></textarea>
            </div>

            <?php if (!empty($product['ngay_tao'])): ?>
              <div class="mb-3">
                <label class="form-label">Ngày tạo</label>
                <input type="text" class="form-control" value="<?= htmlspecialchars($product['ngay_tao']) ?>" disabled>
              </div>
            <?php endif; ?>

           

            <div class="d-flex justify-content-end gap-2">
              <a href="products.php" class="btn btn-outline-secondary">Hủy</a>

              <?php if ($isEdit && !empty($product['id'])): ?>
                <a href="product-media.php?id=<?= (int)$product['id'] ?>" class="btn btn-outline-info">
                  <i class="bi bi-image"></i> Quản lý media
                </a>
              <?php endif; ?>

              <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Lưu sản phẩm
              </button>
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

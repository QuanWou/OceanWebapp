<?php
// admin/product-media.php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho admin (vai_tro_id = 1)
if (empty($_SESSION['user_id']) || (int)($_SESSION['user_role'] ?? 0) !== 1) {
  header('Location: ../index.php?page=login&error=' . urlencode('Bạn không có quyền truy cập trang quản trị.'));
  exit;
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

$pid = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['product_id'] ?? 0);
if ($pid <= 0) {
  header('Location: products.php?error=' . urlencode('Thiếu ID sản phẩm.'));
  exit;
}

function h($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

$errors = [];
$msg    = $_GET['msg'] ?? '';

// Lấy sản phẩm
$stmt = $conn->prepare("SELECT id, ten_san_pham FROM san_pham WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $pid);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
  header('Location: products.php?error=' . urlencode('Không tìm thấy sản phẩm.'));
  exit;
}

/* ========== XỬ LÝ POST (ẢNH + BIẾN THỂ) ========== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $token = $_POST['csrf_token'] ?? '';
  if (!verify_csrf($token)) {
    $errors[] = 'Mã CSRF không hợp lệ, vui lòng tải lại trang.';
  } else {
    $action = $_POST['action'] ?? '';

    try {
      if ($action === 'add_image') {
        $path   = trim($_POST['duong_dan'] ?? '');
        $desc   = trim($_POST['mo_ta'] ?? '');
        $isMain = !empty($_POST['anh_chinh']) ? 1 : 0;
        $order  = (int)($_POST['thu_tu'] ?? 0);

        if ($path === '') throw new Exception('Đường dẫn ảnh không được để trống.');

        if ($isMain) {
          $stmt = $conn->prepare("UPDATE anh_san_pham SET anh_chinh = 0 WHERE san_pham_id = ?");
          $stmt->bind_param("i", $pid);
          $stmt->execute();
          $stmt->close();
        }

        $stmt = $conn->prepare("
          INSERT INTO anh_san_pham (san_pham_id, duong_dan, mo_ta, anh_chinh, thu_tu)
          VALUES (?,?,?,?,?)
        ");
        $stmt->bind_param("issii", $pid, $path, $desc, $isMain, $order);
        $stmt->execute();
        $stmt->close();
        $msg = 'Đã thêm ảnh mới.';
      }

     elseif ($action === 'upload_image') {

  if (empty($_FILES['image_file']) || $_FILES['image_file']['error'] !== UPLOAD_ERR_OK) {
    throw new Exception('Không có tệp hoặc upload lỗi.');
  }

  $maxSize = 5 * 1024 * 1024;
  if ($_FILES['image_file']['size'] > $maxSize) {
    throw new Exception('Ảnh tối đa 5MB.');
  }

  $finfo = finfo_open(FILEINFO_MIME_TYPE);
  $mime  = finfo_file($finfo, $_FILES['image_file']['tmp_name']);
  finfo_close($finfo);

  $allow = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif'
  ];
  if (!isset($allow[$mime])) {
    throw new Exception('Chỉ chấp nhận JPG, PNG, WEBP, GIF.');
  }

  // ✅ THƯ MỤC LƯU THỰC TẾ
  $uploadDir = __DIR__ . '/../assets/img/products';
  if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
  }

  $filename = time() . '_' . bin2hex(random_bytes(6)) . '.' . $allow[$mime];
  $target   = $uploadDir . '/' . $filename;

  if (!move_uploaded_file($_FILES['image_file']['tmp_name'], $target)) {
    throw new Exception('Không thể lưu ảnh.');
  }

  // ✅ CHUẨN: KHÔNG ĐƯỢC CÓ DẤU "/" Ở ĐẦU
  $urlPath = 'assets/img/products/' . $filename;

  $desc   = trim($_POST['mo_ta'] ?? '');
  $isMain = !empty($_POST['anh_chinh']) ? 1 : 0;
  $order  = (int)($_POST['thu_tu'] ?? 0);

  if ($isMain) {
    $stmt = $conn->prepare("UPDATE anh_san_pham SET anh_chinh = 0 WHERE san_pham_id = ?");
    $stmt->bind_param("i", $pid);
    $stmt->execute();
    $stmt->close();
  }

  $stmt = $conn->prepare("
    INSERT INTO anh_san_pham (san_pham_id, duong_dan, mo_ta, anh_chinh, thu_tu)
    VALUES (?,?,?,?,?)
  ");
  $stmt->bind_param("issii", $pid, $urlPath, $desc, $isMain, $order);
  $stmt->execute();
  $stmt->close();

  $msg = 'Đã tải ảnh từ máy lên thành công.';
}


      elseif ($action === 'delete_image') {
        $imgId = (int)($_POST['image_id'] ?? 0);
        if ($imgId > 0) {
          $stmt = $conn->prepare("DELETE FROM anh_san_pham WHERE id = ? AND san_pham_id = ?");
          $stmt->bind_param("ii", $imgId, $pid);
          $stmt->execute();
          $stmt->close();
          $msg = 'Đã xóa ảnh.';
        }
      }

      elseif ($action === 'set_main_image') {
        $imgId = (int)($_POST['image_id'] ?? 0);
        if ($imgId > 0) {
          $stmt = $conn->prepare("UPDATE anh_san_pham SET anh_chinh = 0 WHERE san_pham_id = ?");
          $stmt->bind_param("i", $pid);
          $stmt->execute();
          $stmt->close();

          $stmt = $conn->prepare("UPDATE anh_san_pham SET anh_chinh = 1 WHERE id = ? AND san_pham_id = ?");
          $stmt->bind_param("ii", $imgId, $pid);
          $stmt->execute();
          $stmt->close();
          $msg = 'Đã đặt ảnh chính.';
        }
      }

      elseif ($action === 'add_variant') {
  $sku    = trim($_POST['ma_sku'] ?? '');
  $color  = trim($_POST['mau_sac'] ?? '');
  $size   = trim($_POST['kich_thuoc'] ?? '');
  $gia    = (int)($_POST['gia'] ?? 0);
  $stock  = max(0, (int)($_POST['so_luong'] ?? 0)); // ✅ số lượng tồn ban đầu
  $active = !empty($_POST['trang_thai']) ? 1 : 0;

  if ($gia <= 0) {
    throw new Exception('Giá phải > 0.');
  }
  if ($sku === '' && $color === '' && $size === '') {
    throw new Exception('Ít nhất phải nhập SKU hoặc màu hoặc size.');
  }

  // 1. Tạo biến thể
  $stmt = $conn->prepare("
    INSERT INTO bien_the_san_pham
      (san_pham_id, ma_sku, mau_sac, kich_thuoc, gia, trang_thai)
    VALUES (?,?,?,?,?,?)
  ");
  $stmt->bind_param("isssii", $pid, $sku, $color, $size, $gia, $active);
  $stmt->execute();
  $variantId = $stmt->insert_id;
  $stmt->close();

  // 2. Nếu có nhập số lượng > 0 thì đẩy vào bảng ton_kho
// 2. Nếu có nhập số lượng > 0 thì đẩy vào bảng ton_kho
if ($stock > 0) {
    // Lấy 1 kho mặc định (ví dụ "Kho chính")
    $khoId = 0;
    $rsKho = $conn->query("SELECT id FROM kho ORDER BY id ASC LIMIT 1");
    if ($rowKho = $rsKho->fetch_assoc()) {
        $khoId = (int)$rowKho['id'];
    }

    if ($khoId <= 0) {
        throw new Exception('Chưa có kho nào trong bảng kho, không thể tạo tồn kho.');
    }

    // Chèn tồn kho: chú ý có cả kho_id
    $stmtStock = $conn->prepare("
      INSERT INTO ton_kho (kho_id, bien_the_id, so_luong)
      VALUES (?, ?, ?)
    ");
    $stmtStock->bind_param("iii", $khoId, $variantId, $stock);
    $stmtStock->execute();
    $stmtStock->close();
}


  $msg = 'Đã thêm biến thể' . ($stock > 0 ? ' và tạo tồn kho.' : '.');
}


      elseif ($action === 'toggle_variant') {
        $vid  = (int)($_POST['variant_id'] ?? 0);
        $stat = (int)($_POST['trang_thai'] ?? 0);
        if ($vid > 0) {
          $stmt = $conn->prepare("
            UPDATE bien_the_san_pham
            SET trang_thai = ?
            WHERE id = ? AND san_pham_id = ?
          ");
          $stmt->bind_param("iii", $stat, $vid, $pid);
          $stmt->execute();
          $stmt->close();
          $msg = 'Đã cập nhật trạng thái biến thể.';
        }
      }

      elseif ($action === 'delete_variant') {
        $vid = (int)($_POST['variant_id'] ?? 0);
        if ($vid > 0) {
          // Có thể soft-delete: UPDATE trang_thai = 0; ở đây demo xóa hẳn
          $stmt = $conn->prepare("DELETE FROM bien_the_san_pham WHERE id = ? AND san_pham_id = ?");
          $stmt->bind_param("ii", $vid, $pid);
          $stmt->execute();
          $stmt->close();
          $msg = 'Đã xóa biến thể.';
        }
      }
            elseif ($action === 'update_stock') {
        $vid  = (int)($_POST['variant_id'] ?? 0);
        $qty  = max(0, (int)($_POST['so_luong'] ?? 0));

        if ($vid <= 0) {
          throw new Exception('Biến thể không hợp lệ khi cập nhật tồn kho.');
        }

        // Lấy 1 kho mặc định
        $khoId = 0;
        $rsKho = $conn->query("SELECT id FROM kho ORDER BY id ASC LIMIT 1");
        if ($rowKho = $rsKho->fetch_assoc()) {
          $khoId = (int)$rowKho['id'];
        }
        if ($khoId <= 0) {
          throw new Exception('Chưa có kho nào trong bảng kho, không thể cập nhật tồn kho.');
        }

        // Dùng REPLACE để set tồn kho cho (kho_id, bien_the_id)
        $stmt = $conn->prepare("
          REPLACE INTO ton_kho (kho_id, bien_the_id, so_luong)
          VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iii", $khoId, $vid, $qty);
        $stmt->execute();
        $stmt->close();

        $msg = 'Đã cập nhật tồn kho cho biến thể.';
      }


    } catch (Exception $e) {
      $errors[] = $e->getMessage();
    }
  }

  // PRG pattern – tránh F5 gửi lại form
  if (!$errors) {
    header('Location: product-media.php?id='.$pid.'&msg='.urlencode($msg));
    exit;
  }
}

/* ========== LẤY DATA ẢNH & BIẾN THỂ ========== */
$images = [];
$stmt = $conn->prepare("
  SELECT id, duong_dan, mo_ta, anh_chinh, thu_tu
  FROM anh_san_pham
  WHERE san_pham_id = ?
  ORDER BY anh_chinh DESC, thu_tu ASC, id ASC
");
$stmt->bind_param("i", $pid);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $images[] = $row;
$stmt->close();

$variants = [];
$stmt = $conn->prepare("
  SELECT 
    bt.id,
    bt.ma_sku,
    bt.mau_sac,
    bt.kich_thuoc,
    bt.gia,
    bt.trang_thai,
    COALESCE(SUM(tk.so_luong), 0) AS ton_kho
  FROM bien_the_san_pham bt
  LEFT JOIN ton_kho tk ON tk.bien_the_id = bt.id
  WHERE bt.san_pham_id = ?
  GROUP BY bt.id, bt.ma_sku, bt.mau_sac, bt.kich_thuoc, bt.gia, bt.trang_thai
  ORDER BY bt.gia ASC, bt.id ASC
");
$stmt->bind_param("i", $pid);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $variants[] = $row;
$stmt->close();


$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <title>Ảnh & Biến thể - OCEAN Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    body { min-height:100vh; background:#f5f5f7; }
    .sidebar { min-height:100vh; background:#0f172a; color:#e5e7eb; }
    .sidebar a { color:#cbd5f5; text-decoration:none; }
    .sidebar a.active, .sidebar a:hover { background:rgba(148,163,184,.2); color:#fff; }
    .thumb-img { width:72px; height:72px; object-fit:cover; border-radius:.5rem; }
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
        <h5 class="mb-0">Ảnh & Biến thể sản phẩm</h5>
        <small class="text-muted">
          Sản phẩm: <strong><?= h($product['ten_san_pham']) ?></strong> (ID #<?= (int)$product['id'] ?>)
        </small>
      </div>
      <a href="products.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Danh sách sản phẩm
      </a>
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

      <div class="row g-4">
        <!-- ẢNH SẢN PHẨM -->
        <div class="col-lg-6">
          <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
              <h6 class="mb-0"><i class="bi bi-images me-1"></i> Ảnh sản phẩm</h6>
            </div>
            <div class="card-body">
              <?php if ($images): ?>
                <div class="table-responsive mb-3">
                  <table class="table align-middle">
                    <thead>
                      <tr>
                        <th>Ảnh</th>
                        <th>Mô tả</th>
                        <th class="text-center">Chính</th>
                        <th class="text-end">Thao tác</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($images as $img): ?>
                        <tr>
                          <td>
                            <?php
$src = $img['duong_dan'] ?? '';
if (!preg_match('~^(https?://|/)~', $src)) {
  $src = '../' . ltrim($src, '/');  //  SỬA LỖI admin/assets/...
}
?>
<img src="<?= h($src) ?>" class="thumb-img me-2">

                          </td>
                          <td>
                            <div class="small text-muted"><?= h($img['mo_ta']) ?></div>
                            <div class="small text-secondary">Thứ tự: <?= (int)$img['thu_tu'] ?></div>
                          </td>
                          <td class="text-center">
                            <?php if ($img['anh_chinh']): ?>
                              <span class="badge bg-success">Chính</span>
                            <?php else: ?>
                              <form method="post" class="d-inline">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                <input type="hidden" name="product_id" value="<?= (int)$pid ?>">
                                <input type="hidden" name="action" value="set_main_image">
                                <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
                                <button class="btn btn-sm btn-outline-primary">Đặt làm chính</button>
                              </form>
                            <?php endif; ?>
                          </td>
                          <td class="text-end">
                            <form method="post" onsubmit="return confirm('Xóa ảnh này?');" class="d-inline">
                              <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                              <input type="hidden" name="product_id" value="<?= (int)$pid ?>">
                              <input type="hidden" name="action" value="delete_image">
                              <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
                              <button class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash"></i>
                              </button>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php else: ?>
                <p class="text-muted">Chưa có ảnh nào cho sản phẩm này.</p>
              <?php endif; ?>

              <hr>
              <h6 class="mb-2">Thêm ảnh mới</h6>
              <form method="post" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="product_id" value="<?= (int)$pid ?>">
                <input type="hidden" name="action" value="add_image">

                <div class="col-12">
                  <label class="form-label small mb-1">Đường dẫn ảnh (URL hoặc /uploads/...)</label>
                  <input type="text" name="duong_dan" class="form-control form-control-sm" required>
                </div>
                <div class="col-12">
                  <label class="form-label small mb-1">Mô tả</label>
                  <input type="text" name="mo_ta" class="form-control form-control-sm">
                </div>
                <div class="col-4">
                  <label class="form-label small mb-1">Thứ tự</label>
                  <input type="number" name="thu_tu" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-8 d-flex align-items-end">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="anh_chinh" id="anh_chinh">
                    <label class="form-check-label small" for="anh_chinh">
                      Đặt làm ảnh chính
                    </label>
                  </div>
                </div>
                <div class="col-12 mt-2">
                  <button class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle"></i> Thêm ảnh
                  </button>
                </div>
              </form>

              <!-- Form tải lên file -->
              <form method="post" enctype="multipart/form-data" class="row g-2 mt-3">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="product_id" value="<?= (int)$pid ?>">
                <input type="hidden" name="action" value="upload_image">

                <div class="col-12">
                  <label class="form-label small mb-1">Tải ảnh từ máy</label>
                  <input type="file" name="image_file" accept="image/*" class="form-control form-control-sm" required>
                </div>
                <div class="col-4">
                  <label class="form-label small mb-1">Thứ tự</label>
                  <input type="number" name="thu_tu" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-8 d-flex align-items-end">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="anh_chinh" id="anh_chinh_file">
                    <label class="form-check-label small" for="anh_chinh_file">Đặt làm ảnh chính</label>
                  </div>
                </div>
                <div class="col-12 mt-2">
                  <button class="btn btn-success btn-sm">
                    <i class="bi bi-upload"></i> Tải lên
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <!-- BIẾN THỂ (MÀU / SIZE) -->
        <div class="col-lg-6">
          <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
              <h6 class="mb-0"><i class="bi bi-sliders me-1"></i> Biến thể (Màu / Size)</h6>
            </div>
            <div class="card-body">
              <?php if ($variants): ?>
                <div class="table-responsive mb-3">
                  <table class="table align-middle">
                    <thead>
  <tr>
    <th>SKU</th>
    <th>Màu</th>
    <th>Size</th>
    <th class="text-end">Giá</th>
    <th class="text-end">Tồn kho</th>
    <th class="text-center">Trạng thái</th>
    <th class="text-end">Thao tác</th>
  </tr>
</thead>

                    <tbody>
                      <?php foreach ($variants as $v): ?>
                        <tr>
                          <td><?= h($v['ma_sku']) ?></td>
                          <td><?= h($v['mau_sac']) ?></td>
                          <td><?= h($v['kich_thuoc']) ?></td>
                          <td class="text-end"><?= number_format((int)$v['gia'], 0, ',', '.') ?>₫</td>
                          <td class="text-end">
    <form method="post" class="d-inline-flex align-items-center justify-content-end gap-1">
      <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
      <input type="hidden" name="product_id" value="<?= (int)$pid ?>">
      <input type="hidden" name="action" value="update_stock">
      <input type="hidden" name="variant_id" value="<?= (int)$v['id'] ?>">

      <input type="number"
             name="so_luong"
             class="form-control form-control-sm text-end"
             style="width:80px"
             min="0"
             value="<?= (int)($v['ton_kho'] ?? 0) ?>">

      <button class="btn btn-sm btn-outline-primary" title="Lưu tồn kho">
        <i class="bi bi-save"></i>
      </button>
    </form>
  </td>
                          <td class="text-center">
                            <form method="post" class="d-inline">
                              <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                              <input type="hidden" name="product_id" value="<?= (int)$pid ?>">
                              <input type="hidden" name="action" value="toggle_variant">
                              <input type="hidden" name="variant_id" value="<?= (int)$v['id'] ?>">
                              <input type="hidden" name="trang_thai" value="<?= $v['trang_thai'] ? 0 : 1 ?>">
                              <?php if ($v['trang_thai']): ?>
                                <button class="btn btn-sm btn-success">Đang bán</button>
                              <?php else: ?>
                                <button class="btn btn-sm btn-outline-secondary">Ẩn</button>
                              <?php endif; ?>
                            </form>
                          </td>
                          <td class="text-end">
                            <form method="post" class="d-inline" onsubmit="return confirm('Xóa biến thể này?');">
                              <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                              <input type="hidden" name="product_id" value="<?= (int)$pid ?>">
                              <input type="hidden" name="action" value="delete_variant">
                              <input type="hidden" name="variant_id" value="<?= (int)$v['id'] ?>">
                              <button class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash"></i>
                              </button>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php else: ?>
                <p class="text-muted">Chưa có biến thể nào cho sản phẩm này.</p>
              <?php endif; ?>

              <hr>
              <h6 class="mb-2">Thêm biến thể mới</h6>
              <form method="post" class="row g-2">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="product_id" value="<?= (int)$pid ?>">
                <input type="hidden" name="action" value="add_variant">

                <div class="col-md-4">
                  <label class="form-label small mb-1">SKU</label>
                  <input type="text" name="ma_sku" class="form-control form-control-sm">
                </div>
                <div class="col-md-4">
                  <label class="form-label small mb-1">Màu sắc</label>
                  <input type="text" name="mau_sac" class="form-control form-control-sm" placeholder="VD: Đen">
                </div>
                <div class="col-md-4">
                  <label class="form-label small mb-1">Kích thước</label>
                  <input type="text" name="kich_thuoc" class="form-control form-control-sm" placeholder="VD: M, L, XL">
                </div>
              <div class="col-md-4">
  <label class="form-label small mb-1">Giá (VNĐ)</label>
  <input type="number" name="gia" class="form-control form-control-sm" min="0" required>
</div>
<div class="col-md-4">
  <label class="form-label small mb-1">Số lượng tồn ban đầu</label>
  <input type="number" name="so_luong" class="form-control form-control-sm" min="0" value="0">
</div>
<div class="col-md-4 d-flex align-items-end">
  <div class="form-check">
    <input class="form-check-input" type="checkbox" name="trang_thai" id="v_active" checked>
    <label class="form-check-label small" for="v_active">
      Đang bán (hiển thị)
    </label>
  </div>
</div>

                <div class="col-12 mt-2">
                  <button class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-circle"></i> Thêm biến thể
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

      </div><!-- .row -->
    </div><!-- .p-4 -->
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

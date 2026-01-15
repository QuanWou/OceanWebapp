<?php
// admin/orders.php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho admin
if (empty($_SESSION['user_id']) || (int)($_SESSION['user_role'] ?? 0) !== 1) {
  header('Location: ../index.php?page=login&error=' . urlencode('Bạn không có quyền truy cập trang quản trị.'));
  exit;
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

// ====== INPUT LỌC / PHÂN TRANG ======
$status      = trim($_GET['status'] ?? ''); // '', cho_xu_ly, dang_giao, hoan_thanh, huy
$search      = trim($_GET['q'] ?? '');
$currentPage = max(1, (int)($_GET['p'] ?? 1));
$pageSize    = 15;
$offset      = ($currentPage - 1) * $pageSize;

// ====== BUILD WHERE ======
$where  = "WHERE 1=1";
$params = [];
$types  = "";

if ($status !== "") {
  $where   .= " AND dh.trang_thai = ?";
  $params[] = $status;
  $types   .= "s";
}
if ($search !== "") {
  $where   .= " AND (dh.ma_don_hang LIKE ? OR u.ho_ten LIKE ? OR u.email LIKE ?)";
  $kw       = "%$search%";
  $params[] = $kw; $params[] = $kw; $params[] = $kw;
  $types   .= "sss";
}

// ====== ĐẾM TỔNG ======
$sqlCount = "
  SELECT COUNT(*)
  FROM don_hang dh
  LEFT JOIN nguoi_dung u ON u.id = dh.nguoi_dung_id
  $where
";
$stmt = $conn->prepare($sqlCount);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$stmt->bind_result($totalRows);
$stmt->fetch();
$stmt->close();

$totalPages = max(1, (int)ceil($totalRows / $pageSize));

// ====== LẤY DATA ======
$sql = "
  SELECT dh.id, dh.ma_don_hang, dh.tong_tien, dh.trang_thai, dh.ngay_tao,
         dh.dia_chi_giao,
         u.ho_ten, u.email
  FROM don_hang dh
  LEFT JOIN nguoi_dung u ON u.id = dh.nguoi_dung_id
  $where
  ORDER BY dh.id DESC
  LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
if ($types) {
  $typesFull  = $types . "ii";
  $paramsFull = array_merge($params, [$pageSize, $offset]);
  $stmt->bind_param($typesFull, ...$paramsFull);
} else {
  $stmt->bind_param("ii", $pageSize, $offset);
}
$stmt->execute();
$res    = $stmt->get_result();
$orders = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// ====== Helper hiển thị ======
function fmtVND($n) {
  return number_format((float)$n, 0, ',', '.') . '₫';
}
function statusBadge($st) {
  switch ($st) {
    case 'cho_xu_ly':  return '<span class="badge bg-warning text-dark">Chờ xử lý</span>';
    case 'dang_giao':  return '<span class="badge bg-info text-dark">Đang giao</span>';
    case 'hoan_thanh': return '<span class="badge bg-success">Hoàn thành</span>';
    case 'huy':        return '<span class="badge bg-secondary">Đã hủy</span>';
    default:           return '<span class="badge bg-light text-dark">'.htmlspecialchars($st ?: 'N/A').'</span>';
  }
}
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <title>Đơn hàng - OCEAN Admin</title>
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
        <h5 class="mb-0">Quản lý đơn hàng</h5>
        <small class="text-muted">Tổng: <?= (int)$totalRows ?> đơn</small>
      </div>
    </header>

    <div class="p-4">
      <!-- Bộ lọc -->
      <form class="row g-2 mb-3" method="get">
        <div class="col-md-3">
          <input type="text" name="q" class="form-control" placeholder="Tìm mã đơn, tên, email..."
                 value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-3">
          <select name="status" class="form-select">
            <option value="">— Tất cả trạng thái —</option>
            <option value="cho_xu_ly"  <?= $status==='cho_xu_ly'?'selected':'' ?>>Chờ xử lý</option>
            <option value="dang_giao"  <?= $status==='dang_giao'?'selected':'' ?>>Đang giao</option>
            <option value="hoan_thanh" <?= $status==='hoan_thanh'?'selected':'' ?>>Hoàn thành</option>
            <option value="huy"        <?= $status==='huy'?'selected':'' ?>>Đã hủy</option>
          </select>
        </div>
        <div class="col-md-3">
          <button class="btn btn-primary">
            <i class="bi bi-funnel"></i> Lọc
          </button>
          <a href="orders.php" class="btn btn-outline-secondary ms-1">Reset</a>
        </div>
      </form>

      <!-- Bảng đơn hàng -->
      <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width:5%">ID</th>
                  <th style="width:15%">Mã đơn</th>
                  <th style="width:25%">Khách hàng</th>
                  <th style="width:15%" class="text-end">Tổng tiền</th>
                  <th style="width:15%">Trạng thái</th>
                  <th style="width:15%">Ngày tạo</th>
                  <th style="width:10%" class="text-end">Thao tác</th>
                </tr>
              </thead>
              <tbody>
              <?php if ($orders): ?>
                <?php foreach ($orders as $o): ?>
                  <tr>
                    <td>#<?= (int)$o['id'] ?></td>
                    <td class="fw-semibold"><?= htmlspecialchars($o['ma_don_hang']) ?></td>
                    <td>
                      <?php if (!empty($o['ho_ten']) || !empty($o['email'])): ?>
                        <div><?= htmlspecialchars($o['ho_ten'] ?: 'Khách vãng lai') ?></div>
                        <div class="small text-muted"><?= htmlspecialchars($o['email'] ?? '') ?></div>
                      <?php else: ?>
                        <span class="text-muted small">Khách chưa đăng nhập</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end"><?= fmtVND($o['tong_tien']) ?></td>
                    <td><?= statusBadge($o['trang_thai']) ?></td>
                    <td><?= htmlspecialchars($o['ngay_tao']) ?></td>
                    <td class="text-end">
                      <a href="order-view.php?id=<?= (int)$o['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="text-center py-4 text-muted">
                    Chưa có đơn hàng nào phù hợp bộ lọc.
                  </td>
                </tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Phân trang -->
      <?php if ($totalPages > 1): ?>
      <nav class="mt-3">
        <ul class="pagination justify-content-center mb-0">
          <?php
            $makeUrl = function($p) use ($status,$search) {
              $params = [];
              if ($status !== '') $params['status'] = $status;
              if ($search !== '') $params['q']      = $search;
              $params['p'] = max(1,(int)$p);
              return 'orders.php?' . http_build_query($params);
            };
          ?>
          <li class="page-item <?= $currentPage<=1?'disabled':'' ?>">
            <a class="page-link" href="<?= $makeUrl($currentPage-1) ?>">&laquo;</a>
          </li>
          <?php
            $start = max(1, $currentPage-2);
            $end   = min($totalPages, $currentPage+2);
            for ($i=$start; $i<=$end; $i++):
          ?>
          <li class="page-item <?= $i===$currentPage?'active':'' ?>">
            <a class="page-link" href="<?= $makeUrl($i) ?>"><?= $i ?></a>
          </li>
          <?php endfor; ?>
          <li class="page-item <?= $currentPage>=$totalPages?'disabled':'' ?>">
            <a class="page-link" href="<?= $makeUrl($currentPage+1) ?>">&raquo;</a>
          </li>
        </ul>
      </nav>
      <?php endif; ?>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

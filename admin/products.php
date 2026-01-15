<?php
// admin/products.php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

/* =========================================================
   1) AUTH / PERMISSION
   ========================================================= */
if (empty($_SESSION['user_id']) || (int)($_SESSION['user_role'] ?? 0) !== 1) {
    header('Location: ../index.php?page=login&error=' . urlencode('Bạn không có quyền truy cập trang quản trị.'));
    exit;
}
$adminName = $_SESSION['user_name'] ?? 'Admin';

/* =========================================================
   2) HANDLE QUICK ACTIONS (toggle / delete)
   - action=toggle&id=...
   - action=delete&id=...
   ========================================================= */
$act = $_GET['action'] ?? '';
$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0 && in_array($act, ['toggle', 'delete'], true)) {
    try {
        if ($act === 'toggle') {
            // Đảo trạng thái: 1 -> 0, 0 -> 1
            $conn->query("UPDATE san_pham SET trang_thai = 1 - trang_thai WHERE id = " . $id);
        }

        if ($act === 'delete') {
            $conn->begin_transaction();

            // 1) Xóa tồn kho theo biến thể của sản phẩm
            $sqlDelStock = "
                DELETE tk
                FROM ton_kho tk
                INNER JOIN bien_the_san_pham bt ON bt.id = tk.bien_the_id
                WHERE bt.san_pham_id = ?
            ";
            if ($stmt = $conn->prepare($sqlDelStock)) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();
            }

            // 2) Xóa ảnh sản phẩm
            $sqlDelImg = "DELETE FROM anh_san_pham WHERE san_pham_id = ?";
            if ($stmt = $conn->prepare($sqlDelImg)) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();
            }

            // 3) Xóa biến thể
            $sqlDelVariant = "DELETE FROM bien_the_san_pham WHERE san_pham_id = ?";
            if ($stmt = $conn->prepare($sqlDelVariant)) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();
            }

            // 4) Xóa sản phẩm
            $sqlDelProduct = "DELETE FROM san_pham WHERE id = ?";
            if ($stmt = $conn->prepare($sqlDelProduct)) {
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();
            }

            $conn->commit();
        }
    } catch (Throwable $e) {
        try { $conn->rollback(); } catch (Throwable $x) {}
        // error_log($e->getMessage());
    }

    // Redirect lại để tránh F5 gửi lại action
    $qs = $_GET;
    unset($qs['action'], $qs['id']);
    $back = 'products.php';
    if ($qs) $back .= '?' . http_build_query($qs);
    header('Location: ' . $back);
    exit;
}

/* =========================================================
   3) FILTERS + PAGINATION INPUT
   ========================================================= */
$q        = trim($_GET['q'] ?? '');
$status   = $_GET['status'] ?? 'all'; // all / 1 / 0

$page     = max(1, (int)($_GET['p'] ?? 1));
$pageSize = 10;
$offset   = ($page - 1) * $pageSize;

/* =========================================================
   4) BUILD WHERE + PARAMS (prepared)
   ========================================================= */
$where  = "WHERE 1=1";
$params = [];
$types  = "";

// search by name
if ($q !== '') {
    $where    .= " AND sp.ten_san_pham LIKE ?";
    $params[]  = '%' . $q . '%';
    $types    .= "s";
}

// filter status
if ($status === '1') {
    $where .= " AND sp.trang_thai = 1";
} elseif ($status === '0') {
    $where .= " AND sp.trang_thai = 0";
}

/* =========================================================
   5) COUNT TOTAL ROWS (for totalPages)
   ========================================================= */
$sqlCount = "
    SELECT COUNT(*)
    FROM san_pham sp
    $where
";
$stmt = $conn->prepare($sqlCount);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$stmt->bind_result($totalRows);
$stmt->fetch();
$stmt->close();

$totalPages = max(1, (int)ceil($totalRows / $pageSize));
if ($page > $totalPages) $page = $totalPages; // tránh page vượt quá
$offset = ($page - 1) * $pageSize;

/* =========================================================
   6) LIST DATA (current page)
   ========================================================= */
$sqlList = "
    SELECT
        sp.id,
        sp.ten_san_pham,
        sp.trang_thai,
        sp.ngay_tao,
        dm.ten_danh_muc,
        v.gia_thap_nhat,
        v.anh_dai_dien,
        COALESCE(stock.tong_ton, 0) AS tong_ton
    FROM san_pham sp
    LEFT JOIN danh_muc dm ON dm.id = sp.danh_muc_id
    LEFT JOIN v_san_pham_min_price_img v ON v.id = sp.id
    LEFT JOIN (
        SELECT bt.san_pham_id AS sp_id, SUM(tk.so_luong) AS tong_ton
        FROM bien_the_san_pham bt
        JOIN ton_kho tk ON tk.bien_the_id = bt.id
        GROUP BY bt.san_pham_id
    ) stock ON stock.sp_id = sp.id
    $where
    ORDER BY sp.id DESC
    LIMIT ? OFFSET ?
";

$params2 = $params;
$types2  = $types . "ii";
$params2[] = $pageSize; // LIMIT
$params2[] = $offset;   // OFFSET

$stmt = $conn->prepare($sqlList);
$stmt->bind_param($types2, ...$params2);
$stmt->execute();
$res  = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* =========================================================
   7) HELPERS
   ========================================================= */
function fmtVND($n) {
    return number_format((float)$n, 0, ',', '.') . '₫';
}
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <title>Quản lý sản phẩm - OCEAN Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">

  <style>
    body { min-height: 100vh; background:#f5f5f7; }
    .sidebar { min-height:100vh; background:#0f172a; color:#e5e7eb; }
    .sidebar a { color:#cbd5f5; text-decoration:none; }
    .sidebar a.active, .sidebar a:hover { background:rgba(148,163,184,.2); color:#fff; }
    .table td, .table th { vertical-align:middle; }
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
        <h5 class="mb-0">Quản lý sản phẩm</h5>
        <small class="text-muted">Tổng: <?= (int)$totalRows ?> sản phẩm</small>
      </div>
      <a href="product-edit.php" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Thêm sản phẩm
      </a>
    </header>

    <div class="p-4">

      <!-- FILTER -->
      <form class="row g-2 mb-3" method="get" action="products.php">
        <div class="col-md-4">
          <input type="text" class="form-control" name="q"
                 placeholder="Tìm theo tên sản phẩm..."
                 value="<?= htmlspecialchars($q) ?>">
        </div>

        <div class="col-md-3">
          <select name="status" class="form-select">
            <option value="all" <?= $status==='all'?'selected':'' ?>>Tất cả trạng thái</option>
            <option value="1"   <?= $status==='1'?'selected':'' ?>>Đang hiển thị</option>
            <option value="0"   <?= $status==='0'?'selected':'' ?>>Đã ẩn</option>
          </select>
        </div>

        <div class="col-md-5">
          <button class="btn btn-secondary"><i class="bi bi-search"></i> Lọc</button>
          <?php if ($q !== '' || $status !== 'all'): ?>
            <a href="products.php" class="btn btn-link">Xóa lọc</a>
          <?php endif; ?>
        </div>
      </form>

      <!-- TABLE -->
      <div class="table-responsive bg-white rounded shadow-sm">
        <table class="table align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th style="width:60px;">ID</th>
              <th style="width:70px;"></th>
              <th>Tên sản phẩm</th>
              <th>Danh mục</th>
              <th class="text-end" style="width:130px;">Giá thấp nhất</th>
              <th class="text-end" style="width:90px;">Tồn kho</th>
              <th style="width:110px;">Trạng thái</th>
              <th style="width:140px;">Ngày tạo</th>
              <th class="text-end" style="width:150px;">Thao tác</th>
            </tr>
          </thead>

          <tbody>
          <?php if ($rows): ?>
            <?php foreach ($rows as $r): ?>
              <?php
                $img = $r['anh_dai_dien'] ?: 'assets/img/default-product.jpg';
                if (!preg_match('~^(https?://|/)~', $img)) {
                    $img = '../' . ltrim($img, '/');
                }
              ?>
              <tr>
                <td><?= (int)$r['id'] ?></td>

                <td>
                  <img src="<?= htmlspecialchars($img) ?>" alt=""
                       class="rounded" style="width:48px;height:48px;object-fit:cover">
                </td>

                <td><?= htmlspecialchars($r['ten_san_pham'] ?? '') ?></td>

                <td><?= htmlspecialchars($r['ten_danh_muc'] ?? '—') ?></td>

                <td class="text-end">
                  <?= $r['gia_thap_nhat'] !== null ? fmtVND($r['gia_thap_nhat']) : '—' ?>
                </td>

                <td class="text-end"><?= (int)($r['tong_ton'] ?? 0) ?></td>

                <td>
                  <?php if ((int)$r['trang_thai'] === 1): ?>
                    <span class="badge bg-success-subtle text-success">Hiển thị</span>
                  <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary">Đã ẩn</span>
                  <?php endif; ?>
                </td>

                <td><?= htmlspecialchars($r['ngay_tao'] ?? '') ?></td>

                <td class="text-end">
                  <a href="product-edit.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil-square"></i>
                  </a>

                  <a href="products.php?action=toggle&id=<?= (int)$r['id'] ?>"
                     class="btn btn-sm btn-outline-secondary"
                     onclick="return confirm('Đổi trạng thái hiển thị của sản phẩm này?');">
                    <i class="bi bi-eye<?= (int)$r['trang_thai'] ? '-slash' : '' ?>"></i>
                  </a>

                  <a href="products.php?action=delete&id=<?= (int)$r['id'] ?>"
                     class="btn btn-sm btn-outline-danger"
                     onclick="return confirm('XÓA HẲN sản phẩm này cùng các biến thể và tồn kho? Thao tác không thể hoàn tác!');">
                    <i class="bi bi-trash"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="9" class="text-center py-4 text-muted">
                Không tìm thấy sản phẩm nào phù hợp.
              </td>
            </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- PAGINATION -->
      <?php if ($totalPages > 1): ?>
        <nav class="mt-3">
          <ul class="pagination justify-content-center">
            <?php
              $qsBase = $_GET;
              unset($qsBase['p']);
              $base = 'products.php?' . http_build_query($qsBase);
            ?>

            <li class="page-item <?= $page<=1?'disabled':'' ?>">
              <a class="page-link" href="<?= $page>1 ? $base.'&p='.($page-1) : '#' ?>">&laquo;</a>
            </li>

            <?php
              $start = max(1, $page - 2);
              $end   = min($totalPages, $page + 2);
              for ($i = $start; $i <= $end; $i++):
            ?>
              <li class="page-item <?= $i==$page?'active':'' ?>">
                <a class="page-link" href="<?= $base.'&p='.$i ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>

            <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
              <a class="page-link" href="<?= $page<$totalPages ? $base.'&p='.($page+1) : '#' ?>">&raquo;</a>
            </li>
          </ul>
        </nav>
      <?php endif; ?>

    </div>
  </main>
</div>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

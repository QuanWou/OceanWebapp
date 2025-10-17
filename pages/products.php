<?php
// pages/products.php

if (!defined('LAYOUT_INCLUDED')) {
  header('Location: ../index.php?page=products');
  exit;
}
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

$activePage = 'products';
$pageTitle  = 'Sản phẩm - OCEAN';

// --- Input ---
$q           = trim($_GET['q']   ?? '');
$sort        = trim($_GET['sort']?? '');   // '', 'new', 'price_asc', 'price_desc'
$currentPage = max(1, (int)($_GET['p'] ?? 1));
$pageSize    = 12;
$offset      = ($currentPage - 1) * $pageSize;

// --- Build WHERE ---
$where  = "WHERE sp.trang_thai = 1";
$params = [];
$types  = "";
if ($q !== "") {
  $where   .= " AND sp.ten_san_pham LIKE ?";
  $params[] = "%$q%";
  $types   .= "s";
}

// --- Build ORDER BY ---
switch ($sort) {
  case 'new':
    $orderBy = "ORDER BY sp.ngay_tao DESC, sp.id DESC";
    break;
  case 'price_asc':
    $orderBy = "ORDER BY v.gia_thap_nhat ASC, sp.id DESC";
    break;
  case 'price_desc':
    $orderBy = "ORDER BY v.gia_thap_nhat DESC, sp.id DESC";
    break;
  default:
    $orderBy = "ORDER BY sp.id DESC";
}

// --- Count total ---
$sqlCount = "
  SELECT COUNT(*)
  FROM san_pham sp
  JOIN v_san_pham_min_price_img v ON v.id = sp.id
  $where
";
$stmtCount = $conn->prepare($sqlCount);
if ($types) $stmtCount->bind_param($types, ...$params);
$stmtCount->execute();
$stmtCount->bind_result($totalRows);
$stmtCount->fetch();
$stmtCount->close();

$totalPages = max(1, (int)ceil($totalRows / $pageSize));

// --- Data query ---
$sql = "
  SELECT sp.id, sp.ten_san_pham, v.gia_thap_nhat, v.anh_dai_dien, sp.ngay_tao
  FROM san_pham sp
  JOIN v_san_pham_min_price_img v ON v.id = sp.id
  $where
  $orderBy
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
$res = $stmt->get_result();
$products = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Helper: chuẩn hoá đường dẫn ảnh
function img_url($p): string {
  $p = trim((string)$p);
  if ($p === '') return 'assets/img/default-product.jpg';
  // Nếu đã là URL tuyệt đối, hoặc bắt đầu bằng /, hoặc đã có prefix assets/ | uploads/
  if (preg_match('~^(https?://|/|assets/|uploads/)~i', $p)) return $p;
  // Nếu chỉ là tên file, thêm prefix thư mục ảnh của bạn
  return 'assets/img/' . ltrim($p, '/');
}

// Giữ param khi build link sort/pagination
function buildUrl(array $overrides = []): string {
  $params = $_GET;
  $params['page'] = 'products';
  foreach ($overrides as $k => $v) {
    if ($v === null) unset($params[$k]); else $params[$k] = $v;
  }
  return 'index.php?' . http_build_query($params);
}
?>

<section id="products" class="container pb-5 mt-4">
  <div class="d-flex align-items-end justify-content-between mb-3">
    <h3 class="section-title m-0">
      <?= $q ? 'Kết quả cho: “'.htmlspecialchars($q).'”' : 'Tất cả sản phẩm' ?>
    </h3>

    <div class="btn-group" role="group" aria-label="Sort">
      <a href="<?= buildUrl(['sort'=>'']) ?>"          class="btn btn-outline-secondary btn-sm <?= $sort==='' ? 'active' : '' ?>">Phổ biến</a>
      <a href="<?= buildUrl(['sort'=>'new']) ?>"       class="btn btn-outline-secondary btn-sm <?= $sort==='new' ? 'active' : '' ?>">Mới</a>
      <a href="<?= buildUrl(['sort'=>'price_asc']) ?>" class="btn btn-outline-secondary btn-sm <?= $sort==='price_asc' ? 'active' : '' ?>">Giá ↑</a>
      <a href="<?= buildUrl(['sort'=>'price_desc']) ?>"class="btn btn-outline-secondary btn-sm <?= $sort==='price_desc' ? 'active' : '' ?>">Giá ↓</a>
    </div>
  </div>

  <form class="input-group mb-3" method="get" action="index.php">
    <input type="hidden" name="page" value="products">
    <input type="text" class="form-control" name="q" placeholder="Tìm sản phẩm..." value="<?= htmlspecialchars($q) ?>">
    <button class="btn btn-dark">Tìm</button>
  </form>

  <div class="row g-3">
    <?php if ($products): ?>
      <?php foreach ($products as $p):
        $pid   = (int)$p['id'];
        $name  = $p['ten_san_pham'] ?? 'Sản phẩm';
        $price = (float)$p['gia_thap_nhat'];
        $img   = img_url($p['anh_dai_dien'] ?? '');
      ?>
      <div class="col-6 col-md-4 col-lg-3">
        <div class="card product-card h-100 rounded-4">
          <div class="ratio ratio-1x1 rounded-4 overflow-hidden">
            <a href="index.php?page=product-detail&id=<?= $pid ?>">
              <img src="<?= htmlspecialchars($img) ?>" class="object-cover" alt="<?= htmlspecialchars($name) ?>" loading="lazy">
            </a>
            <button class="wish-btn" aria-label="Yêu thích" title="Yêu thích">
              <i class="bi bi-heart"></i>
            </button>
          </div>
          <div class="card-body">
            <h6 class="card-title text-truncate"><?= htmlspecialchars($name) ?></h6>
            <p class="price mb-1"><?= number_format($price, 0, ',', '.') ?>₫</p>
          </div>
          <div class="card-footer bg-transparent border-0 pt-0 pb-3">
            <button type="button" class="btn btn-dark w-100 rounded-3"
                    data-add-to-cart="<?= $pid ?>"
                    data-name="<?= htmlspecialchars($name) ?>"
                    data-price="<?= (int)$price ?>"
                    data-image="<?= htmlspecialchars($img) ?>">
              Thêm vào giỏ
            </button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="col-12 text-center text-secondary py-5">Không tìm thấy sản phẩm phù hợp.</div>
    <?php endif; ?>
  </div>

  <?php if ($totalPages > 1): ?>
  <nav class="mt-4">
    <ul class="pagination justify-content-center">
      <li class="page-item <?= $currentPage<=1 ? 'disabled':'' ?>">
        <a class="page-link" href="<?= buildUrl(['p'=>max(1,$currentPage-1)]) ?>">&laquo;</a>
      </li>
      <?php
        $start = max(1, $currentPage-2);
        $end   = min($totalPages, $currentPage+2);
        for ($i=$start; $i<=$end; $i++):
      ?>
      <li class="page-item <?= $i==$currentPage ? 'active':'' ?>">
        <a class="page-link" href="<?= buildUrl(['p'=>$i]) ?>"><?= $i ?></a>
      </li>
      <?php endfor; ?>
      <li class="page-item <?= $currentPage>=$totalPages ? 'disabled':'' ?>">
        <a class="page-link" href="<?= buildUrl(['p'=>min($totalPages,$currentPage+1)]) ?>">&raquo;</a>
      </li>
    </ul>
  </nav>
  <?php endif; ?>
</section>

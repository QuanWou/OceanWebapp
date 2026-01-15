<?php
// pages/products.php


if (!defined('LAYOUT_INCLUDED')) {
    header('Location: ../index.php?page=products');
    exit;
}

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
$isLoggedIn = is_logged_in();
$loginUrl   = 'index.php?page=login';
$activePage = 'products';
$pageTitle  = 'Sản phẩm - OCEAN';

/* ========= 1. Đọc input ========= */
$q           = trim($_GET['q']   ?? '');
$sort        = trim($_GET['sort']?? '');
$currentPage = max(1, (int)($_GET['p'] ?? 1));
$pageSize    = 12;
$offset      = ($currentPage - 1) * $pageSize;

/* ========= 2. WHERE động ========= */
$where  = "WHERE sp.trang_thai = 1";
$params = [];
$types  = "";

if ($q !== '') {
    $where    .= " AND sp.ten_san_pham LIKE ?";
    $params[]  = "%{$q}%";
    $types    .= "s";
}

/* ========= 3. Sort ========= */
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

/* ========= 4. Đếm tổng ========= */
$sqlCount = "
  SELECT COUNT(*)
  FROM san_pham sp
  JOIN v_san_pham_min_price_img v ON v.id = sp.id
  $where
";
$stmtCount = $conn->prepare($sqlCount);
if ($types !== '') {
    $stmtCount->bind_param($types, ...$params);
}
$stmtCount->execute();
$stmtCount->bind_result($totalRows);
$stmtCount->fetch();
$stmtCount->close();

$totalRows   = (int)$totalRows;
$totalPages  = max(1, (int)ceil($totalRows / $pageSize));

/* ========= 5. Lấy danh sách sản phẩm ========= */
$sql = "
  SELECT sp.id,
         sp.ten_san_pham,
         v.gia_thap_nhat,
         v.anh_dai_dien,
         sp.ngay_tao
  FROM san_pham sp
  JOIN v_san_pham_min_price_img v ON v.id = sp.id
  $where
  $orderBy
  LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);

if ($types !== '') {
    $typesFull  = $types . "ii";
    $paramsFull = array_merge($params, [$pageSize, $offset]);
    $stmt->bind_param($typesFull, ...$paramsFull);
} else {
    $stmt->bind_param("ii", $pageSize, $offset);
}

$stmt->execute();
$res      = $stmt->get_result();
$products = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

/* ========= 6. Map tồn kho theo sản phẩm (để biết còn/hết) ========= */
$tonKhoMap = [];
if (!empty($products)) {
    $ids          = array_column($products, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $typesStock   = str_repeat('i', count($ids));

    $sqlStock = "
      SELECT bt.san_pham_id AS product_id,
             COALESCE(SUM(tk.so_luong), 0) AS ton
      FROM bien_the_san_pham bt
      LEFT JOIN ton_kho tk ON tk.bien_the_id = bt.id
      WHERE bt.trang_thai = 1
        AND bt.san_pham_id IN ($placeholders)
      GROUP BY bt.san_pham_id
    ";

    if ($stmtStock = $conn->prepare($sqlStock)) {
        $stmtStock->bind_param($typesStock, ...$ids);
        $stmtStock->execute();
        $rsStock = $stmtStock->get_result();
        while ($row = $rsStock->fetch_assoc()) {
            $tonKhoMap[(int)$row['product_id']] = (int)$row['ton'];
        }
        $stmtStock->close();
    }
}

/* ========= 7. Helpers ========= */
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function img_url(?string $p): string {
    $p = trim((string)$p);
    if ($p === '') return 'assets/img/default-product.jpg';
    if (preg_match('~^(https?://|/|assets/|uploads/)~i', $p)) return $p;
    return 'assets/img/' . ltrim($p, '/');
}

function buildUrl(array $overrides = []): string {
    $params         = $_GET;
    $params['page'] = 'products';
    foreach ($overrides as $k => $v) {
        if ($v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    return 'index.php?' . http_build_query($params);
}
?>

<!-- ========== BREADCRUMB ========== -->
<section class="bg-light py-3">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
        <li class="breadcrumb-item active" aria-current="page">Sản phẩm</li>
      </ol>
    </nav>
  </div>
</section>

<!-- ========== PRODUCTS SECTION ========== -->
<section id="products" class="container py-5">
  <!-- Header -->
  <div class="row align-items-center mb-4 g-3">
    <div class="col-lg-6">
      <h3 class="section-title m-0">
        <?php if ($q): ?>
          <span class="text-muted small d-block mb-1" style="font-size: 0.9rem; font-weight: 400;">Kết quả tìm kiếm</span>
          "<?= e($q) ?>"
        <?php else: ?>
          Tất cả sản phẩm
        <?php endif; ?>
      </h3>
      <div class="text-muted small mt-2">
        <i class="bi bi-box-seam me-1"></i>
        <?= number_format($totalRows, 0, ',', '.') ?> sản phẩm
      </div>
    </div>

    <div class="col-lg-6">
      <div class="d-flex justify-content-lg-end align-items-center gap-3 flex-wrap">
        <!-- Sort Buttons -->
        <div class="btn-group btn-group-sm" role="group" aria-label="Sắp xếp">
          <a href="<?= e(buildUrl(['sort' => '', 'p' => 1])) ?>"
             class="btn btn-outline-secondary <?= $sort==='' ? 'active' : '' ?>">
            <i class="bi bi-fire me-1"></i> Phổ biến
          </a>
          <a href="<?= e(buildUrl(['sort' => 'new', 'p' => 1])) ?>"
             class="btn btn-outline-secondary <?= $sort==='new' ? 'active' : '' ?>">
            <i class="bi bi-stars me-1"></i> Mới nhất
          </a>
          <a href="<?= e(buildUrl(['sort' => 'price_asc', 'p' => 1])) ?>"
             class="btn btn-outline-secondary <?= $sort==='price_asc' ? 'active' : '' ?>">
            Giá <i class="bi bi-arrow-up"></i>
          </a>
          <a href="<?= e(buildUrl(['sort' => 'price_desc', 'p' => 1])) ?>"
             class="btn btn-outline-secondary <?= $sort==='price_desc' ? 'active' : '' ?>">
            Giá <i class="bi bi-arrow-down"></i>
          </a>
        </div>
      </div>
    </div>
  </div>

  

  <!-- Products Grid -->
  <?php if (!empty($products)): ?>
    <div class="row g-3 g-md-4">
      <?php foreach ($products as $p):
        $pid   = (int)$p['id'];
        $name  = $p['ten_san_pham'] ?? 'Sản phẩm';
        $price = (float)($p['gia_thap_nhat'] ?? 0);
        $img   = img_url($p['anh_dai_dien'] ?? '');
        $ton   = (int)($tonKhoMap[$pid] ?? 0);
        $outOfStock = $ton <= 0;
      ?>
      <div class="col-6 col-sm-6 col-md-4 col-lg-3">
        <div class="product-card">
          <!-- Image Container -->
          <div class="img-wrapper position-relative">
            <?php if ($outOfStock): ?>
              <span class="badge bg-secondary position-absolute top-0 end-0 m-2 px-2 py-1" style="z-index:3;">
                Hết hàng
              </span>
            <?php endif; ?>

            <a href="index.php?page=product-detail&id=<?= $pid ?>" class="d-block">
              <img src="<?= e($img) ?>"
                   class="object-cover"
                   alt="<?= e($name) ?>"
                   loading="lazy">
            </a>

            <button class="wish-btn" 
                    type="button" 
                    aria-label="Yêu thích" 
                    title="Thêm vào yêu thích"
                    onclick="addToWishlist(event, <?= $pid ?>)">
              <i class="bi bi-heart"></i>
            </button>
          </div>

          <!-- Card Body -->
          <div class="card-body">
            <a href="index.php?page=product-detail&id=<?= $pid ?>" 
               class="text-decoration-none">
              <h6 class="card-title mb-2"><?= e($name) ?></h6>
            </a>

            <div class="d-flex align-items-center justify-content-between mb-3">
              <span class="price"><?= number_format($price, 0, ',', '.') ?>₫</span>
              <?php if (!$outOfStock && $ton > 0 && $ton <= 10): ?>
                <small class="text-danger">Còn <?= $ton ?></small>
              <?php elseif (!$outOfStock && $ton > 10): ?>
                <small class="text-muted">Còn hàng</small>
              <?php endif; ?>
            </div>

            <?php if (!$outOfStock): ?>
             <?php if ($isLoggedIn): ?>
  <button class="btn btn-dark w-100 rounded-pill btn-sm"
          type="button"
          data-add-to-cart="<?= $pid ?>"
          data-name="<?= e($name) ?>"
          data-price="<?= (int)$price ?>"
          data-image="<?= e($img) ?>">
    <i class="bi bi-cart-plus me-1"></i> Thêm vào giỏ
  </button>
<?php else: ?>
  <a class="btn btn-dark w-100 rounded-pill btn-sm"
     href="<?= e($loginUrl) ?>"
     title="Vui lòng đăng nhập để mua hàng">
    <i class="bi bi-lock me-1"></i> Đăng nhập để mua
  </a>
<?php endif; ?>

            <?php else: ?>
              <button class="btn btn-secondary w-100 rounded-pill btn-sm" type="button" disabled>
                <i class="bi bi-x-circle me-1"></i> Hết hàng
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
      <nav class="mt-5" aria-label="Phân trang sản phẩm">
        <ul class="pagination justify-content-center mb-0">
          <!-- Previous -->
          <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
            <a class="page-link rounded-pill me-1"
               href="<?= e(buildUrl(['p' => max(1, $currentPage - 1)])) ?>"
               aria-label="Trang trước">
              <i class="bi bi-chevron-left"></i>
            </a>
          </li>

          <?php
            $start = max(1, $currentPage - 2);
            $end   = min($totalPages, $currentPage + 2);
            
            // First page
            if ($start > 1):
          ?>
            <li class="page-item">
              <a class="page-link rounded-pill mx-1" href="<?= e(buildUrl(['p' => 1])) ?>">1</a>
            </li>
            <?php if ($start > 2): ?>
              <li class="page-item disabled">
                <span class="page-link border-0">...</span>
              </li>
            <?php endif; ?>
          <?php endif; ?>

          <?php for ($i = $start; $i <= $end; $i++): ?>
            <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
              <a class="page-link rounded-pill mx-1" 
                 href="<?= e(buildUrl(['p' => $i])) ?>">
                <?= $i ?>
              </a>
            </li>
          <?php endfor; ?>

          <?php
            // Last page
            if ($end < $totalPages):
          ?>
            <?php if ($end < $totalPages - 1): ?>
              <li class="page-item disabled">
                <span class="page-link border-0">...</span>
              </li>
            <?php endif; ?>
            <li class="page-item">
              <a class="page-link rounded-pill mx-1" 
                 href="<?= e(buildUrl(['p' => $totalPages])) ?>">
                <?= $totalPages ?>
              </a>
            </li>
          <?php endif; ?> e >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link rounded-pill ms-1"
               href="<?= e(buildUrl(['p' => min($totalPages, $currentPage + 1)])) ?>"
               aria-label="Trang sau">
              <i class="bi bi-chevron-right"></i>
            </a>
          </li>
        </ul>

        <!-- Page Info -->
        <div class="text-center text-muted small mt-3">
          Trang <?= $currentPage ?> / <?= $totalPages ?>
        </div>
      </nav>
    <?php endif; ?>

  <?php else: ?>
    <!-- Empty State -->
    <div class="text-center py-5">
      <div class="mb-4">
        <i class="bi bi-search text-muted" style="font-size: 4rem;"></i>
      </div>
      <h5 class="mb-3">Không tìm thấy sản phẩm</h5>
      <p class="text-muted mb-4">
        <?php if ($q): ?>
          Không có kết quả cho từ khóa "<strong><?= e($q) ?></strong>"
        <?php else: ?>
          Hiện tại chưa có sản phẩm nào trong danh mục này.
        <?php endif; ?>
      </p>
      
      <?php if ($q): ?>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
          <a href="index.php?page=products" class="btn btn-dark rounded-pill px-4">
            <i class="bi bi-arrow-left me-2"></i> Xem tất cả sản phẩm
          </a>
          <a href="index.php" class="btn btn-outline-dark rounded-pill px-4">
            <i class="bi bi-house me-2"></i> Về trang chủ
          </a>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>

<!-- JS & CSS riêng cho trang products -->
<link rel="stylesheet" href="assets/css/main.css">
<script src="assets/js/home.js"></script>

<?php
// pages/home.php
if (!defined('LAYOUT_INCLUDED')) {
    header('Location: ../index.php?page=home');
    exit;
}

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
$isLoggedIn = is_logged_in();
$loginUrl   = 'index.php?page=login';
$activePage = 'home';

// Helper: chuẩn hoá đường dẫn ảnh
function img_url($p): string {
    $p = trim((string)$p);
    if ($p === '') return 'assets/img/default-product.jpg';
    if (preg_match('~^(https?://|/|assets/|uploads/)~i', $p)) return $p;
    return 'assets/img/' . ltrim($p, '/');
}

// ===== 1) Lấy 8 sản phẩm gợi ý =====
$products = [];
$sql = "SELECT id, ten_san_pham, gia_thap_nhat, anh_dai_dien
        FROM v_san_pham_min_price_img
        ORDER BY id DESC
        LIMIT 8";
if ($res = $conn->query($sql)) {
    while ($row = $res->fetch_assoc()) {
        $products[] = $row;
    }
    $res->close();
}

// ===== 2) Map tồn kho theo sản phẩm (chỉ tính biến thể đang hoạt động) =====
$tonKhoMap = [];
if (!empty($products)) {
    $ids          = array_column($products, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types        = str_repeat('i', count($ids));

    $sqlStock = "
        SELECT bt.san_pham_id AS product_id,
               COALESCE(SUM(tk.so_luong), 0) AS ton
        FROM bien_the_san_pham bt
        LEFT JOIN ton_kho tk ON tk.bien_the_id = bt.id
        WHERE bt.trang_thai = 1
          AND bt.san_pham_id IN ($placeholders)
        GROUP BY bt.san_pham_id
    ";

    if ($stmt = $conn->prepare($sqlStock)) {
        $stmt->bind_param($types, ...$ids);
        $stmt->execute();
        $r = $stmt->get_result();
        while ($row = $r->fetch_assoc()) {
            $tonKhoMap[(int)$row['product_id']] = (int)$row['ton'];
        }
        $stmt->close();
    }
}
?>

<!-- ========== HERO CAROUSEL ========== -->
<section class="hero-fullwidth mb-5">
  <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000">
    <div class="carousel-indicators">
      <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
      <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
      <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
    </div>

    <div class="carousel-inner">
      <!-- Slide 1 -->
      <div class="carousel-item active">
        <img src="assets/img/anh02.jpg" class="d-block w-100 hero-img" alt="Bộ sưu tập mới" loading="eager">
        <div class="carousel-caption">
          <h2 class="animate-caption">Bộ sưu tập mới</h2>
          <p class="animate-caption" style="animation-delay: 0.1s;">Phong cách tối giản, chất liệu thoáng mát.</p>
          <a class="btn btn-light btn-lg rounded-pill px-4 animate-caption"
             style="animation-delay: 0.2s;"
             href="index.php?page=products">
            Khám phá ngay
          </a>
        </div>
      </div>

      <!-- Slide 2 -->
      <div class="carousel-item">
        <img src="assets/img/anh03.jpg" class="d-block w-100 hero-img" alt="Sale cuối tuần" loading="lazy">
        <div class="carousel-caption">
          <h2 class="animate-caption">Sale cuối tuần</h2>
          <p class="animate-caption" style="animation-delay: 0.1s;">Giảm đến 50% một số mặt hàng.</p>
          <a class="btn btn-light btn-lg rounded-pill px-4 animate-caption"
             style="animation-delay: 0.2s;"
             href="index.php?page=products">
            Mua ngay
          </a>
        </div>
      </div>

      <!-- Slide 3 -->
      <div class="carousel-item">
        <img src="assets/img/anh04.jpg" class="d-block w-100 hero-img" alt="Sản phẩm hot" loading="lazy">
        <div class="carousel-caption">
          <h2 class="animate-caption">Sản phẩm hot</h2>
          <p class="animate-caption" style="animation-delay: 0.1s;">Khám phá những mẫu đang được yêu thích nhất.</p>
          <a class="btn btn-light btn-lg rounded-pill px-4 animate-caption"
             style="animation-delay: 0.2s;"
             href="index.php?page=products">
            Xem thêm
          </a>
        </div>
      </div>
    </div>

    <!-- Custom Controls -->
    <button class="carousel-control-prev custom-control" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
      <span class="control-icon">‹</span>
      <span class="visually-hidden">Trước</span>
    </button>
    <button class="carousel-control-next custom-control" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
      <span class="control-icon">›</span>
      <span class="visually-hidden">Sau</span>
    </button>
  </div>
</section>

<!-- ========== DANH MỤC NỔI BẬT ========== -->
<section class="container my-5 py-4">
  <div class="text-center mb-5">
    <h3 class="section-title d-inline-block">Danh mục nổi bật</h3>
  </div>

  <div class="row g-4 justify-content-center">
    <!-- Collection 1 -->
    <div class="col-12 col-sm-10 col-md-6 col-lg-5">
      <a href="index.php?page=products&cat=thu-dong" class="text-decoration-none">
        <div class="collection-box">
          <img src="assets/img/anh05.jpg"
               class="img-fluid"
               alt="Bộ sưu tập Thu Đông"
               loading="lazy">
          <div class="collection-overlay">
            <h3>Thu Đông 2024</h3>
            <p class="mb-2 text-white-50 small">Bộ sưu tập mới nhất</p>
            <span class="btn btn-light btn-sm rounded-pill px-3">Xem ngay</span>
          </div>
        </div>
      </a>
    </div>

    <!-- Collection 2 -->
    <div class="col-12 col-sm-10 col-md-6 col-lg-5">
      <a href="index.php?page=products&cat=xuan-he" class="text-decoration-none">
        <div class="collection-box">
          <img src="assets/img/anh06.jpg"
               class="img-fluid"
               alt="Bộ sưu tập Xuân Hè"
               loading="lazy">
          <div class="collection-overlay">
            <h3>Xuân Hè 2025</h3>
            <p class="mb-2 text-white-50 small">Sắc màu tươi mới</p>
            <span class="btn btn-light btn-sm rounded-pill px-3">Khám phá</span>
          </div>
        </div>
      </a>
    </div>
  </div>
</section>

<!-- ========== GỢI Ý CHO BẠN ========== -->
<section id="products" class="container py-5">
  <!-- Header với Sort -->
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
    <h3 class="section-title m-0">Gợi ý cho bạn</h3>
    <div class="btn-group btn-group-sm" role="group" aria-label="Sắp xếp">
      <button class="btn btn-outline-secondary active" disabled>Phổ biến</button>
      <a class="btn btn-outline-secondary" href="index.php?page=products&sort=new">Mới nhất</a>
      <a class="btn btn-outline-secondary" href="index.php?page=products&sort=price_asc">Giá tăng</a>
      <a class="btn btn-outline-secondary" href="index.php?page=products&sort=price_desc">Giá giảm</a>
    </div>
  </div>

  <!-- Products Grid -->
  <div class="row g-3 g-md-4">
    <?php if (!empty($products)): ?>
      <?php foreach ($products as $p):
        $pid   = (int)$p['id'];
        $name  = $p['ten_san_pham'] ?? 'Sản phẩm';
        $price = (float)$p['gia_thap_nhat'];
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
                <img src="<?= htmlspecialchars($img) ?>"
                     class="object-cover"
                     alt="<?= htmlspecialchars($name) ?>"
                     loading="lazy">
              </a>

              <button class="wish-btn"
                      type="button"
                      title="Yêu thích"
                      onclick="addToWishlist(event, <?= $pid ?>)">
                <i class="bi bi-heart"></i>
              </button>
            </div>

            <!-- Card Body -->
            <div class="card-body">
              <a href="index.php?page=product-detail&id=<?= $pid ?>"
                 class="text-decoration-none">
                <h6 class="card-title mb-2"><?= htmlspecialchars($name) ?></h6>
              </a>

              <div class="d-flex align-items-center justify-content-between">
                <span class="price"><?= number_format($price, 0, ',', '.') ?>₫</span>
                <?php if (!$outOfStock && $ton > 0 && $ton <= 10): ?>
                  <small class="text-danger">Còn <?= $ton ?></small>
                <?php elseif (!$outOfStock && $ton > 10): ?>
                  <small class="text-muted">Còn hàng</small>
                <?php endif; ?>
              </div>

              <?php if (!$outOfStock): ?>
  <?php if ($isLoggedIn): ?>
    <button class="btn btn-dark w-100 mt-3 rounded-pill btn-sm"
            type="button"
            data-add-to-cart="<?= $pid ?>"
            data-name="<?= htmlspecialchars($name) ?>"
            data-price="<?= (int)$price ?>"
            data-image="<?= htmlspecialchars($img) ?>">
      <i class="bi bi-cart-plus me-1"></i> Thêm vào giỏ
    </button>
  <?php else: ?>
    <a class="btn btn-dark w-100 mt-3 rounded-pill btn-sm"
       href="<?= htmlspecialchars($loginUrl) ?>"
       title="Vui lòng đăng nhập để mua hàng">
      <i class="bi bi-lock me-1"></i> Đăng nhập để mua
    </a>
  <?php endif; ?>
<?php else: ?>

                <button class="btn btn-secondary w-100 mt-3 rounded-pill btn-sm" disabled>
                  <i class="bi bi-x-circle me-1"></i> Hết hàng
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="col-12">
        <div class="alert alert-info text-center py-4">
          <i class="bi bi-info-circle fs-4 d-block mb-2"></i>
          <p class="mb-0">Chưa có sản phẩm để hiển thị. Vui lòng quay lại sau.</p>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- View All Button -->
  <?php if (!empty($products)): ?>
    <div class="text-center mt-5">
      <a href="index.php?page=products"
         class="btn btn-outline-dark btn-lg rounded-pill px-5">
        Xem tất cả sản phẩm
        <i class="bi bi-arrow-right ms-2"></i>
      </a>
    </div>
  <?php endif; ?>
</section>

<!-- ========== FEATURES SECTION ========== -->
<section class="bg-light py-5 mt-5">
  <div class="container">
    <div class="row g-4 text-center">
      <div class="col-6 col-md-3">
        <div class="p-3">
          <i class="bi bi-truck fs-1 text-primary mb-3"></i>
          <h6 class="fw-bold mb-2">Miễn phí vận chuyển</h6>
          <p class="text-muted small mb-0">Đơn hàng từ 500.000₫</p>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="p-3">
          <i class="bi bi-shield-check fs-1 text-success mb-3"></i>
          <h6 class="fw-bold mb-2">Thanh toán an toàn</h6>
          <p class="text-muted small mb-0">Bảo mật tuyệt đối</p>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="p-3">
          <i class="bi bi-arrow-repeat fs-1 text-info mb-3"></i>
          <h6 class="fw-bold mb-2">Đổi trả dễ dàng</h6>
          <p class="text-muted small mb-0">Trong vòng 7 ngày</p>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="p-3">
          <i class="bi bi-headset fs-1 text-warning mb-3"></i>
          <h6 class="fw-bold mb-2">Hỗ trợ 24/7</h6>
          <p class="text-muted small mb-0">Luôn sẵn sàng hỗ trợ</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- JS riêng cho trang home -->
<script src="assets/js/home.js"></script>

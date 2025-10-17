<?php
// pages/home.php
if (!defined('LAYOUT_INCLUDED')) {
  header('Location: ../index.php?page=home');
  exit;
}

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

$activePage = 'home';

// Helper: chuẩn hoá đường dẫn ảnh
function img_url($p): string {
  $p = trim((string)$p);
  if ($p === '') return 'assets/img/default-product.jpg';
  // Nếu đã là URL tuyệt đối, hoặc bắt đầu bằng /, hoặc đã có prefix assets/ | uploads/
  if (preg_match('~^(https?://|/|assets/|uploads/)~i', $p)) return $p;
  // Nếu chỉ là tên file, thêm prefix thư mục ảnh của bạn
  return 'assets/img/' . ltrim($p, '/');
}

// Lấy 8 sản phẩm gợi ý (giá thấp nhất + ảnh đại diện) từ VIEW
$products = [];
$sql = "SELECT id, ten_san_pham, gia_thap_nhat, anh_dai_dien
        FROM v_san_pham_min_price_img
        ORDER BY id DESC
        LIMIT 8";
if ($res = $conn->query($sql)) {
  while ($row = $res->fetch_assoc()) { $products[] = $row; }
  $res->close();
}
?>
<!-- 🔹 Hero Carousel (ảnh tĩnh, giữ nguyên) -->
<section class="hero-fullwidth my-4">
  <div id="heroCarousel" class="carousel slide rounded-0 overflow-hidden shadow-sm" data-bs-ride="carousel">
    <div class="carousel-inner">
      <div class="carousel-item active">
        <img src="assets/img/anh02.jpg" class="d-block w-100 hero-img" alt="Bộ sưu tập mới" loading="lazy">
        <div class="carousel-caption text-start animate-caption">
          <h2 class="fw-bold">Bộ sưu tập mới</h2>
          <p>Phong cách tối giản, chất liệu thoáng mát.</p>
          <a class="btn btn-light btn-sm" href="index.php?page=products">Xem ngay</a>
        </div>
      </div>
      <div class="carousel-item">
        <img src="assets/img/anh03.jpg" class="d-block w-100 hero-img" alt="Sale cuối tuần" loading="lazy">
        <div class="carousel-caption text-start animate-caption">
          <h2 class="fw-bold">Sale cuối tuần</h2>
          <p>Giảm đến 50% một số mặt hàng.</p>
          <a class="btn btn-light btn-sm" href="index.php?page=products">Mua liền</a>
        </div>
      </div>
      <div class="carousel-item">
        <img src="assets/img/anh04.jpg" class="d-block w-100 hero-img" alt="Sản phẩm hot" loading="lazy">
        <div class="carousel-caption text-start animate-caption">
          <h2 class="fw-bold">Sản phẩm hot</h2>
          <p>Khám phá những mẫu đang được yêu thích nhất.</p>
          <a class="btn btn-light btn-sm" href="index.php?page=products">Khám phá</a>
        </div>
      </div>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
      <span class="carousel-control-prev-icon"></span>
      <span class="visually-hidden">Trước</span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
      <span class="carousel-control-next-icon"></span>
      <span class="visually-hidden">Sau</span>
    </button>
  </div>
</section>

<!-- 🔹 Danh mục nổi bật (ảnh tĩnh demo) -->
<section class="container my-5">
  <h3 class="mb-4 text-center fw-bold">Danh mục nổi bật</h3>
  <div class="row justify-content-center g-4">
    <div class="col-10 col-md-5 col-lg-4">
      <div class="collection-box position-relative overflow-hidden rounded shadow-sm">
        <img src="assets/img/anh05.jpg" class="img-fluid w-100 object-cover" alt="BST Thu Đông" loading="lazy">
        <div class="collection-overlay text-white">
          <h3 class="fw-bold text-uppercase mb-1">BST Bán Chạy Nhất Thu Đông</h3>
          <a href="index.php?page=products" class="btn btn-light btn-sm">Xem ngay</a>
        </div>
      </div>
    </div>
    <div class="col-10 col-md-5 col-lg-4">
      <div class="collection-box position-relative overflow-hidden rounded shadow-sm">
        <img src="assets/img/anh06.jpg" class="img-fluid w-100 object-cover" alt="BST Xuân Hè" loading="lazy">
        <div class="collection-overlay text-white">
          <h3 class="fw-bold text-uppercase mb-1">BST Bán Chạy Nhất Xuân Hè</h3>
          <a href="index.php?page=products" class="btn btn-light btn-sm">Xem ngay</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 🔹 Gợi ý cho bạn (DB) -->
<section id="products" class="container pb-5">
  <div class="d-flex align-items-end justify-content-between mb-3">
    <h3 class="section-title m-0">Gợi ý cho bạn</h3>
    <div class="btn-group" role="group" aria-label="Sort">
      <button class="btn btn-outline-secondary btn-sm active" disabled>Phổ biến</button>
      <a class="btn btn-outline-secondary btn-sm" href="index.php?page=products&sort=new">Mới</a>
      <a class="btn btn-outline-secondary btn-sm" href="index.php?page=products&sort=price_asc">Giá ↑</a>
      <a class="btn btn-outline-secondary btn-sm" href="index.php?page=products&sort=price_desc">Giá ↓</a>
    </div>
  </div>

  <div class="row g-3">
    <?php if (!empty($products)): ?>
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
                <img src="<?= htmlspecialchars($img) ?>"
                     class="object-cover"
                     alt="<?= htmlspecialchars($name) ?>"
                     loading="lazy">
              </a>
              <button class="wish-btn" title="Yêu thích"><i class="bi bi-heart"></i></button>
            </div>

            <div class="card-body">
              <h6 class="card-title text-truncate"><?= htmlspecialchars($name) ?></h6>
              <p class="price mb-1"><?= number_format($price, 0, ',', '.') ?>₫</p>
            </div>

            <div class="card-footer bg-transparent border-0 pt-0 pb-3">
              <button class="btn btn-dark w-100 rounded-3"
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
      <div class="col-12">
        <div class="alert alert-info mb-0">
          Chưa có sản phẩm để gợi ý. Kiểm tra VIEW <code>v_san_pham_min_price_img</code>.
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

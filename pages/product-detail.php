<?php
// pages/product-detail.php
if (!defined('LAYOUT_INCLUDED')) {
    header('Location: ../index.php?page=home');
    exit;
}

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
$isLoggedIn = is_logged_in();
$loginUrl   = 'index.php?page=login';


$activePage = 'products';
$pageTitle  = 'Chi tiết sản phẩm - OCEAN Store';

/* ---------- Input ---------- */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: ../index.php?page=products');
    exit;
}

/* ---------- Helper ---------- */
if (!function_exists('img_url')) {
    function img_url($p): string {
        $p = trim((string)$p);
        if ($p === '') return 'assets/img/default-product.jpg';
        if (preg_match('#^https?://#i', $p) || $p[0] === '/' || str_starts_with($p, 'assets/')) {
            return ltrim($p, '/');
        }
        return 'assets/img/' . ltrim($p, '/');
    }
}
function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/* ---------- 1) Lấy sản phẩm ---------- */
$stmt = $conn->prepare("
  SELECT sp.*, dm.ten_danh_muc
  FROM san_pham sp
  LEFT JOIN danh_muc dm ON dm.id = sp.danh_muc_id
  WHERE sp.id = ? AND sp.trang_thai = 1
  LIMIT 1
");
$stmt->bind_param("i", $id);
$stmt->execute();
$prod = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$prod) {
    echo '<main class="container py-5"><div class="alert alert-warning rounded-4">Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.</div></main>';
    return;
}

/* ---------- 2) Ảnh ---------- */
$images = [];
$stmt = $conn->prepare("
  SELECT duong_dan, mo_ta, anh_chinh
  FROM anh_san_pham
  WHERE san_pham_id = ?
  ORDER BY anh_chinh DESC, thu_tu ASC, id ASC
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $images[] = $row;
}
$stmt->close();

if (!$images) {
    $images[] = [
        'duong_dan' => 'default-product.jpg',
        'mo_ta'     => null,
        'anh_chinh' => 1
    ];
}
$defaultImgUrl = img_url($images[0]['duong_dan'] ?? 'default-product.jpg');

/* ---------- 3) Biến thể (màu/size/giá) ---------- */
$variants = [];
$colorSet = [];
$sizeSet  = [];

$stmt = $conn->prepare("
  SELECT id, ma_sku, mau_sac, kich_thuoc, gia
  FROM bien_the_san_pham
  WHERE san_pham_id = ? AND trang_thai = 1
  ORDER BY gia ASC, id ASC
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
while ($v = $res->fetch_assoc()) {
    $variants[] = $v;
    if ($v['mau_sac']   !== null && $v['mau_sac']   !== '') $colorSet[$v['mau_sac']]   = true;
    if ($v['kich_thuoc']!== null && $v['kich_thuoc']!== '') $sizeSet[$v['kich_thuoc']] = true;
}
$stmt->close();

$colors = array_keys($colorSet);
$sizes  = array_keys($sizeSet);

/* ---------- 4) Tồn kho theo biến thể ---------- */
$stockMap = []; // variant_id => qty
$stmt = $conn->prepare("
  SELECT bt.id, COALESCE(SUM(tk.so_luong),0) AS ton
  FROM bien_the_san_pham bt
  LEFT JOIN ton_kho tk ON tk.bien_the_id = bt.id
  WHERE bt.san_pham_id = ?
  GROUP BY bt.id
");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $stockMap[(int)$r['id']] = (int)$r['ton'];
}
$stmt->close();

$HAS_STOCK_DATA = count($stockMap) > 0;

/* ---------- 5) Biến thể mặc định ---------- */
$defaultVariant = $variants[0] ?? null;
$defaultPrice   = $defaultVariant ? (float)$defaultVariant['gia'] : 0;
?>

<!-- ========== BREADCRUMB ========== -->
<section class="bg-light py-3">
  <div class="container">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="index.php?page=products">Sản phẩm</a></li>
        <?php if (!empty($prod['ten_danh_muc'])): ?>
          <li class="breadcrumb-item"><?= e($prod['ten_danh_muc']) ?></li>
        <?php endif; ?>
        <li class="breadcrumb-item active" aria-current="page">
          <?= e(mb_substr($prod['ten_san_pham'], 0, 30)) ?><?= mb_strlen($prod['ten_san_pham']) > 30 ? '...' : '' ?>
        </li>
      </ol>
    </nav>
  </div>
</section>

<!-- ========== PRODUCT DETAIL ========== -->
<main class="container py-5">
  <div class="row g-4 g-lg-5">
    <!-- ========== GALLERY ========== -->
    <div class="col-lg-6">
      <!-- Main Image -->
      <div class="position-relative mb-3">
        <div class="rounded-lg-custom overflow-hidden shadow-lg bg-light" style="aspect-ratio: 1/1;">
          <img id="product-image"
               src="<?= e($defaultImgUrl) ?>"
               class="w-100 h-100 object-fit-cover"
               alt="<?= e($prod['ten_san_pham']) ?>"
               style="transition: transform 0.3s ease;">
        </div>
        
        <!-- Zoom Indicator -->
        <div class="position-absolute bottom-0 end-0 m-3 badge bg-dark bg-opacity-75">
          <i class="bi bi-zoom-in"></i> Click để phóng to
        </div>
      </div>

      <!-- Thumbnails -->
      <?php if (count($images) > 1): ?>
        <div class="d-flex gap-2 flex-wrap justify-content-center">
          <?php foreach ($images as $idx => $img):
            $thumb = img_url($img['duong_dan']);
          ?>
            <button type="button"
                    class="btn p-0 border rounded-4 overflow-hidden thumb-btn shadow-sm <?= $idx === 0 ? 'border-primary border-3' : 'border-secondary' ?>"
                    data-img="<?= e($thumb) ?>"
                    style="width:80px; height:80px; transition: var(--transition);"
                    title="<?= e($img['mo_ta'] ?? $prod['ten_san_pham']) ?>">
              <img src="<?= e($thumb) ?>" 
                   alt="Ảnh <?= $idx + 1 ?>" 
                   class="w-100 h-100 object-fit-cover">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- ========== PRODUCT INFO ========== -->
    <div class="col-lg-6">
      <div class="mb-2">
        <?php if (!empty($prod['ten_danh_muc'])): ?>
          <span class="badge bg-light text-dark border px-3 py-2 mb-2">
            <i class="bi bi-tag me-1"></i><?= e($prod['ten_danh_muc']) ?>
          </span>
        <?php endif; ?>
      </div>

      <h1 class="fw-bold mb-3" style="font-size: 2rem; letter-spacing: -0.02em;">
        <?= e($prod['ten_san_pham']) ?>
      </h1>

      <?php if (!empty($prod['mo_ta'])): ?>
        <p class="text-muted mb-4 fs-6" style="line-height: 1.7;">
          <?= nl2br(e($prod['mo_ta'])) ?>
        </p>
      <?php endif; ?>

      <!-- Price -->
      <div class="bg-light rounded-4 p-4 mb-4">
        <div class="d-flex align-items-center justify-content-between">
          <div>
            <div class="text-muted small mb-1">Giá bán</div>
            <h2 id="product-price" class="text-danger fw-bold mb-0" style="font-size: 2rem;">
              <?= number_format($defaultPrice, 0, ',', '.') ?>₫
            </h2>
          </div>
          <div class="text-end">
            <div class="text-muted small mb-1" id="sku-text">
              <?= $defaultVariant ? 'SKU: ' . e($defaultVariant['ma_sku']) : '' ?>
            </div>
            <div class="small" id="stock-text">
              <?php
                if ($defaultVariant) {
                    $ton = $stockMap[(int)$defaultVariant['id']] ?? null;
                    if ($HAS_STOCK_DATA) {
                        if ($ton > 10) {
                            echo '<span class="badge bg-success">Còn hàng</span>';
                        } elseif ($ton > 0) {
                            echo '<span class="badge bg-warning text-dark">Còn ' . $ton . ' sản phẩm</span>';
                        } else {
                            echo '<span class="badge bg-secondary">Hết hàng</span>';
                        }
                    } else {
                        echo '<span class="badge bg-success">Còn hàng</span>';
                    }
                }
              ?>
            </div>
          </div>
        </div>
      </div>

      <!-- Color Options -->
      <?php if (!empty($colors)): ?>
        <div class="mb-4">
          <label class="form-label fw-semibold mb-3">
            <i class="bi bi-palette me-2"></i>Màu sắc
          </label>
          <div class="d-flex flex-wrap gap-2" id="color-options">
            <?php foreach ($colors as $i => $c): ?>
              <button type="button"
                      class="btn btn-outline-dark rounded-pill color-option <?= $i === 0 ? 'active' : '' ?>"
                      data-color="<?= e($c) ?>"
                      style="min-width: 100px;">
                <?= e($c) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Size Options -->
      <?php if (!empty($sizes)): ?>
        <div class="mb-4">
          <label class="form-label fw-semibold mb-3">
            <i class="bi bi-rulers me-2"></i>Kích thước
          </label>
          <div class="d-flex flex-wrap gap-2" id="size-options">
            <?php foreach ($sizes as $i => $s): ?>
              <button type="button"
                      class="btn btn-outline-dark rounded-pill size-option <?= $i === 0 ? 'active' : '' ?>"
                      data-size="<?= e($s) ?>"
                      style="min-width: 80px;">
                <?= e($s) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Quantity -->
      <div class="mb-4">
        <label class="form-label fw-semibold mb-3">
          <i class="bi bi-box-seam me-2"></i>Số lượng
        </label>
        <div class="d-inline-flex align-items-center border rounded-pill overflow-hidden">
          <button type="button" 
                  class="btn btn-light px-3" 
                  id="qty-minus"
                  style="border-radius: 0;">
            <i class="bi bi-dash"></i>
          </button>
          <input id="product-quantity" 
                 type="number" 
                 min="1" 
                 value="1" 
                 class="form-control border-0 text-center fw-bold"
                 style="width: 80px;">
          <button type="button" 
                  class="btn btn-light px-3" 
                  id="qty-plus"
                  style="border-radius: 0;">
            <i class="bi bi-plus"></i>
          </button>
        </div>
      </div>

     <div class="d-flex gap-3 mb-4">
  <?php if ($isLoggedIn): ?>
    <button type="button" 
            class="btn btn-dark btn-lg rounded-pill flex-grow-1 shadow"
            id="add-to-cart"
            data-add-to-cart="<?= (int)$prod['id'] ?>"
            data-variant-id="<?= $defaultVariant ? (int)$defaultVariant['id'] : 0 ?>"
            data-name="<?= e($prod['ten_san_pham']) ?>"
            data-price="<?= $defaultVariant ? (int)$defaultVariant['gia'] : 0 ?>"
            data-image="<?= e($defaultImgUrl) ?>">
      <i class="bi bi-cart-plus me-2"></i>Thêm vào giỏ hàng
    </button>
  <?php else: ?>
    <a class="btn btn-dark btn-lg rounded-pill flex-grow-1 shadow"
       href="<?= e($loginUrl) ?>"
       title="Vui lòng đăng nhập để mua hàng">
      <i class="bi bi-lock me-2"></i>Đăng nhập để mua
    </a>
  <?php endif; ?>

  <button type="button" 
          class="btn btn-outline-danger btn-lg rounded-pill shadow-sm" 
          id="wishlist-btn"
          style="width: 60px;"
          title="Thêm vào yêu thích"
          onclick="toggleWishlist(<?= $id ?>)">
    <i class="bi bi-heart"></i>
  </button>
</div>


      <!-- Features -->
      <div class="row g-3 text-center">
        <div class="col-6 col-md-3">
          <div class="p-3 bg-light rounded-4">
            <i class="bi bi-truck text-primary fs-4 mb-2"></i>
            <div class="small fw-semibold">Miễn phí vận chuyển</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="p-3 bg-light rounded-4">
            <i class="bi bi-arrow-repeat text-success fs-4 mb-2"></i>
            <div class="small fw-semibold">Đổi trả 7 ngày</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="p-3 bg-light rounded-4">
            <i class="bi bi-shield-check text-info fs-4 mb-2"></i>
            <div class="small fw-semibold">Thanh toán an toàn</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="p-3 bg-light rounded-4">
            <i class="bi bi-headset text-warning fs-4 mb-2"></i>
            <div class="small fw-semibold">Hỗ trợ 24/7</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ========== PRODUCT DESCRIPTION ========== -->
  <div class="row mt-5">
    <div class="col-12">
      <div class="bg-light rounded-4 p-4 p-lg-5">
        <h3 class="fw-bold mb-4">
          <i class="bi bi-info-circle me-2"></i>Mô tả sản phẩm
        </h3>
        <div class="text-muted" style="line-height: 1.8;">
          <?= nl2br(e($prod['mo_ta'] ?? 'Đang cập nhật...')) ?>
        </div>
      </div>
    </div>
  </div>
</main>

<link rel="stylesheet" href="assets/css/main.css">

<script>
/* ===== Biến thể từ PHP sang JS ===== */
const VARIANTS = <?php
  $js = [];
  foreach ($variants as $v) {
      $js[] = [
          'id'    => (int)$v['id'],
          'sku'   => (string)$v['ma_sku'],
          'color' => (string)($v['mau_sac'] ?? ''),
          'size'  => (string)($v['kich_thuoc'] ?? ''),
          'price' => (float)$v['gia'],
          'stock' => (int)($stockMap[(int)$v['id']] ?? 0),
      ];
  }
  echo json_encode($js, JSON_UNESCAPED_UNICODE);
?>;
const HAS_STOCK_DATA = <?= $HAS_STOCK_DATA ? 'true' : 'false' ?>;
const VND = n => new Intl.NumberFormat('vi-VN').format(Number(n || 0)) + '₫';

function currentSelection() {
  const colorBtn = document.querySelector('#color-options .active');
  const sizeBtn  = document.querySelector('#size-options .active');
  return {
    color: colorBtn ? colorBtn.dataset.color : '',
    size:  sizeBtn ? sizeBtn.dataset.size  : ''
  };
}

function findVariant(sel) {
  if (!VARIANTS.length) return null;
  return VARIANTS.find(v =>
    (sel.color === '' || v.color === sel.color) &&
    (sel.size  === '' || v.size  === sel.size)
  ) || VARIANTS[0];
}

// Wishlist toggle
function toggleWishlist(productId) {
  const btn = document.getElementById('wishlist-btn');
  const icon = btn.querySelector('i');
  
  if (icon.classList.contains('bi-heart')) {
    icon.classList.remove('bi-heart');
    icon.classList.add('bi-heart-fill');
    btn.classList.add('active');
    
    if (typeof showToast === 'function') {
      showToast('Đã thêm vào yêu thích', 'success');
    }
  } else {
    icon.classList.remove('bi-heart-fill');
    icon.classList.add('bi-heart');
    btn.classList.remove('active');
    
    if (typeof showToast === 'function') {
      showToast('Đã xóa khỏi yêu thích', 'info');
    }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const mainImg = document.getElementById('product-image');
  const atcBtn  = document.getElementById('add-to-cart');
  const qtyInput = document.getElementById('product-quantity');
  const qtyMinus = document.getElementById('qty-minus');
  const qtyPlus  = document.getElementById('qty-plus');

  // Quantity controls
  if (qtyMinus) {
    qtyMinus.addEventListener('click', () => {
      const current = parseInt(qtyInput.value) || 1;
      if (current > 1) {
        qtyInput.value = current - 1;
      }
    });
  }

  if (qtyPlus) {
    qtyPlus.addEventListener('click', () => {
      const current = parseInt(qtyInput.value) || 1;
      qtyInput.value = current + 1;
    });
  }

  // Thumbnail click
  document.querySelectorAll('.thumb-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const url = btn.dataset.img;
      if (mainImg) mainImg.src = url;

      document.querySelectorAll('.thumb-btn').forEach(b => {
        b.classList.remove('border-primary', 'border-3');
        b.classList.add('border-secondary');
      });
      btn.classList.add('border-primary', 'border-3');
      btn.classList.remove('border-secondary');

      if (atcBtn) {
        atcBtn.dataset.image = url;
      }
    });
  });

  // Chọn màu
  document.querySelectorAll('.color-option').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.color-option').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      updateVariantUI();
    });
  });

  // Chọn size
  document.querySelectorAll('.size-option').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.size-option').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      updateVariantUI();
    });
  });

  function updateVariantUI() {
    const v = findVariant(currentSelection());
    if (!v) return;

    const priceEl = document.getElementById('product-price');
    const skuEl   = document.getElementById('sku-text');
    const stockEl = document.getElementById('stock-text');

    if (priceEl) priceEl.textContent = VND(v.price);
    if (skuEl)   skuEl.textContent   = v.sku ? ('SKU: ' + v.sku) : '';
    
    if (stockEl) {
      if (HAS_STOCK_DATA) {
        if (v.stock > 10) {
          stockEl.innerHTML = '<span class="badge bg-success">Còn hàng</span>';
        } else if (v.stock > 0) {
          stockEl.innerHTML = '<span class="badge bg-warning text-dark">Còn ' + v.stock + ' sản phẩm</span>';
        } else {
          stockEl.innerHTML = '<span class="badge bg-secondary">Hết hàng</span>';
        }
      } else {
        stockEl.innerHTML = '<span class="badge bg-success">Còn hàng</span>';
      }
    }

    if (atcBtn) {
      atcBtn.dataset.variantId = v.id;
      atcBtn.dataset.price     = Math.round(v.price);
      
      const disabled = HAS_STOCK_DATA && (v.stock <= 0);
      atcBtn.disabled = disabled;
      
      if (disabled) {
        atcBtn.innerHTML = '<i class="bi bi-x-circle me-2"></i>Hết hàng';
        atcBtn.classList.add('btn-secondary');
        atcBtn.classList.remove('btn-dark');
      } else {
        atcBtn.innerHTML = '<i class="bi bi-cart-plus me-2"></i>Thêm vào giỏ hàng';
        atcBtn.classList.add('btn-dark');
        atcBtn.classList.remove('btn-secondary');
      }
    }
  }

  // Image zoom on click
  if (mainImg) {
    mainImg.addEventListener('click', () => {
      // Simple zoom effect
      if (mainImg.style.transform === 'scale(1.5)') {
        mainImg.style.transform = 'scale(1)';
        mainImg.style.cursor = 'zoom-in';
      } else {
        mainImg.style.transform = 'scale(1.5)';
        mainImg.style.cursor = 'zoom-out';
      }
    });
  }

  // Initialize
  updateVariantUI();
});
</script>
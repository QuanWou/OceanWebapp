<?php
// pages/product-detail.php
if (!defined('LAYOUT_INCLUDED')) {
  header('Location: ../index.php?page=home'); exit;
}
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

$activePage = 'products';
$pageTitle  = 'Chi tiết sản phẩm - OCEAN Store';

/* ---------- Input ---------- */
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: ../index.php?page=products'); exit; }

/* ---------- Helper ảnh ---------- */
if (!function_exists('img_url')) {
  function img_url($p){
    $p = trim((string)$p);
    if ($p === '') return 'assets/img/default-product.jpg';
    if (preg_match('#^https?://#i',$p) || $p[0]==='/' || str_starts_with($p,'assets/')) return ltrim($p,'/');
    return 'assets/img/'.ltrim($p,'/');
  }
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
  echo '<main class="container py-5"><div class="alert alert-warning">Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.</div></main>';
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
while ($row = $res->fetch_assoc()) $images[] = $row;
$stmt->close();
if (!$images) $images[] = ['duong_dan' => 'default-product.jpg', 'mo_ta' => null, 'anh_chinh' => 1];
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
while ($r = $res->fetch_assoc()) $stockMap[(int)$r['id']] = (int)$r['ton'];
$stmt->close();
$HAS_STOCK_DATA = count($stockMap) > 0;

/* ---------- 5) Mặc định ---------- */
$defaultVariant = $variants[0] ?? null;
?>
<main class="flex-grow-1 py-5">
  <div class="container">
    <div class="row g-5 align-items-start">
      <!-- Ảnh -->
      <div class="col-md-6">
        <div class="ratio ratio-1x1 rounded shadow-sm mb-3 overflow-hidden">
          <img id="product-image"
               src="<?= htmlspecialchars($defaultImgUrl) ?>"
               class="w-100 h-100 object-fit-cover"
               alt="<?= htmlspecialchars($prod['ten_san_pham']) ?>">
        </div>

        <?php if (count($images) > 1): ?>
          <div class="d-flex gap-2 flex-wrap">
            <?php foreach ($images as $idx => $img):
              $thumb = img_url($img['duong_dan']);
            ?>
              <button type="button"
                      class="btn p-0 border <?= $idx===0 ? 'border-primary' : 'border-1' ?> rounded overflow-hidden thumb-btn"
                      data-img="<?= htmlspecialchars($thumb) ?>"
                      title="<?= htmlspecialchars($img['mo_ta'] ?? $prod['ten_san_pham']) ?>">
                <img src="<?= htmlspecialchars($thumb) ?>" alt="" style="width:72px;height:72px;object-fit:cover">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Thông tin -->
      <div class="col-md-6">
        <h2 class="fw-bold mb-2"><?= htmlspecialchars($prod['ten_san_pham']) ?></h2>
        <?php if (!empty($prod['ten_danh_muc'])): ?>
          <div class="text-muted small mb-2">Danh mục: <?= htmlspecialchars($prod['ten_danh_muc']) ?></div>
        <?php endif; ?>

        <p class="text-muted mb-3"><?= nl2br(htmlspecialchars($prod['mo_ta'] ?? '')) ?></p>

        <h4 id="product-price" class="text-primary fw-bold mb-3">
          <?= number_format($defaultVariant ? (float)$defaultVariant['gia'] : 0, 0, ',', '.') ?>₫
        </h4>

        <!-- Màu sắc -->
        <?php if (!empty($colors)): ?>
        <div class="mb-3">
          <label class="form-label fw-semibold">Màu sắc</label>
          <div class="d-flex flex-wrap gap-2" id="color-options">
            <?php foreach ($colors as $i => $c): ?>
              <button type="button"
                      class="btn btn-outline-secondary btn-sm color-option <?= $i===0?'active':'' ?>"
                      data-color="<?= htmlspecialchars($c) ?>">
                <?= htmlspecialchars($c) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Kích thước -->
        <?php if (!empty($sizes)): ?>
        <div class="mb-3">
          <label class="form-label fw-semibold">Kích thước</label>
          <div class="d-flex flex-wrap gap-2" id="size-options">
            <?php foreach ($sizes as $i => $s): ?>
              <button type="button"
                      class="btn btn-outline-secondary btn-sm size-option <?= $i===0?'active':'' ?>"
                      data-size="<?= htmlspecialchars($s) ?>">
                <?= htmlspecialchars($s) ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Số lượng -->
        <div class="d-flex align-items-center mb-3">
          <label class="me-2">Số lượng:</label>
          <input id="product-quantity" type="number" min="1" value="1" class="form-control w-auto">
        </div>

        <div class="mb-3 text-muted small">
          <span id="sku-text"><?= $defaultVariant ? 'SKU: '.htmlspecialchars($defaultVariant['ma_sku']) : '' ?></span>
          <span class="ms-3" id="stock-text">
            <?php
              if ($defaultVariant) {
                $ton = $stockMap[(int)$defaultVariant['id']] ?? null;
                echo $HAS_STOCK_DATA ? ('Tồn: '.(int)$ton) : 'Tồn: còn hàng';
              }
            ?>
          </span>
        </div>

        <div class="d-flex gap-3">
          <button type="button" id="add-to-cart" class="btn btn-primary"
            data-add-to-cart="<?= (int)$prod['id'] ?>"
            data-variant-id="<?= $defaultVariant ? (int)$defaultVariant['id'] : 0 ?>"
            data-name="<?= htmlspecialchars($prod['ten_san_pham']) ?>"
            data-price="<?= $defaultVariant ? (int)$defaultVariant['gia'] : 0 ?>"
            data-image="<?= htmlspecialchars($defaultImgUrl) ?>">
            <i class="bi bi-cart-plus"></i> Thêm vào giỏ hàng
          </button>

          <button type="button" class="btn btn-outline-danger" title="Thêm vào yêu thích">
            <i class="bi bi-heart"></i>
          </button>
        </div>
      </div>
    </div>

    <hr class="my-5">
    <h4 class="fw-semibold mb-3">Mô tả sản phẩm</h4>
    <p class="text-muted"><?= nl2br(htmlspecialchars($prod['mo_ta'] ?? '')) ?></p>
  </div>
</main>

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
const HAS_STOCK_DATA = <?= $HAS_STOCK_DATA ? 'true':'false' ?>;
const VND = n => new Intl.NumberFormat('vi-VN').format(Number(n||0)) + '₫';

function currentSelection(){
  const colorBtn = document.querySelector('#color-options .active');
  const sizeBtn  = document.querySelector('#size-options .active');
  return {
    color: colorBtn ? colorBtn.dataset.color : '',
    size:  sizeBtn ? sizeBtn.dataset.size  : ''
  };
}
function findVariant(sel){
  if (!VARIANTS.length) return null;
  return VARIANTS.find(v =>
    (sel.color === '' || v.color === sel.color) &&
    (sel.size  === '' || v.size  === sel.size)
  ) || VARIANTS[0];
}

document.addEventListener('DOMContentLoaded', () => {
  // Thumbnail click
  document.querySelectorAll('.thumb-btn').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const url = btn.dataset.img;
      document.getElementById('product-image').src = url;
      document.querySelectorAll('.thumb-btn').forEach(b=>b.classList.remove('border-primary'));
      btn.classList.add('border-primary');
      document.getElementById('add-to-cart').dataset.image = url;
    });
  });

  // Chọn màu/size
  document.querySelectorAll('.color-option').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      document.querySelectorAll('.color-option').forEach(b=>b.classList.remove('active'));
      btn.classList.add('active');
      updateVariantUI();
    });
  });
  document.querySelectorAll('.size-option').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      document.querySelectorAll('.size-option').forEach(b=>b.classList.remove('active'));
      btn.classList.add('active');
      updateVariantUI();
    });
  });

  function updateVariantUI(){
    const v = findVariant(currentSelection());
    if (!v) return;
    document.getElementById('product-price').textContent = VND(v.price);
    document.getElementById('sku-text').textContent     = v.sku ? ('SKU: ' + v.sku) : '';
    document.getElementById('stock-text').textContent   =
      HAS_STOCK_DATA ? ('Tồn: ' + (v.stock||0)) : 'Tồn: còn hàng';

    const atc = document.getElementById('add-to-cart');
    atc.dataset.variantId = v.id;
    atc.dataset.price     = Math.round(v.price);
    // Chỉ disable khi THỰC SỰ có dữ liệu tồn kho và = 0
    atc.disabled = HAS_STOCK_DATA && (v.stock <= 0);
    atc.classList.toggle('disabled', atc.disabled);
  }

  updateVariantUI(); // init
});
</script>

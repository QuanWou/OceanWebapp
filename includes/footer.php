<?php
// includes/footer.php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/session.php';

/* ===== Footer groups (giống products.html) ===== */
$groups = []; // id => ['tieu_de'=>..., 'links'=>[]]
$grRes = $conn->query("SELECT id, tieu_de FROM footer_nhom WHERE hoat_dong=1 ORDER BY thu_tu, id");
while ($g = $grRes->fetch_assoc()) {
  $groups[(int)$g['id']] = ['tieu_de' => $g['tieu_de'], 'links' => []];
}
$grRes->close();

$linkRes = $conn->query("
  SELECT nhom_footer_id, ten, url
  FROM dieu_huong
  WHERE vi_tri='footer' AND hoat_dong=1
  ORDER BY nhom_footer_id, thu_tu, id
");
while ($lk = $linkRes->fetch_assoc()) {
  $gid = (int)$lk['nhom_footer_id'];
  if ($gid && isset($groups[$gid])) {
    $groups[$gid]['links'][] = ['ten' => $lk['ten'], 'url' => $lk['url']];
  }
}
$linkRes->close();

/* ===== Social icons (giữ đúng khu FIND US ON như products) ===== */
$socials = [];
$sRes = $conn->query("
  SELECT ten, url, icon_duong_dan
  FROM mang_xa_hoi
  WHERE hoat_dong=1
  ORDER BY thu_tu, id
");
while ($s = $sRes->fetch_assoc()) $socials[] = $s;
$sRes->close();

/* ===== Payments (WE ACCEPT): dùng media_anh.loai='payment' để khớp products ===== */
$payments = [];
$pRes = $conn->query("
  SELECT ten_file, duong_dan, alt_text
  FROM media_anh
  WHERE loai='payment'
  ORDER BY id
");
while ($p = $pRes->fetch_assoc()) {
  $payments[] = [
    'src' => $p['duong_dan'],
    'alt' => $p['alt_text'] ?: pathinfo($p['ten_file'], PATHINFO_FILENAME),
  ];
}
$pRes->close();
?>
<footer class="site-footer bg-body-tertiary mt-5">
  <div class="container py-5">
    <div class="row g-4">
      <!-- COMPANY INFO -->
      <div class="col-6 col-lg-3">
        <h6 class="ft-title"><?= htmlspecialchars($groups[1]['tieu_de'] ?? 'COMPANY INFO') ?></h6>
        <ul class="ft-list">
          <?php if (!empty($groups[1]['links'])): ?>
            <?php foreach ($groups[1]['links'] as $lk): ?>
              <li><a href="<?= htmlspecialchars($lk['url']) ?>"><?= htmlspecialchars($lk['ten']) ?></a></li>
            <?php endforeach; ?>
          <?php else: ?>
            <li><a href="#">About OCEAN</a></li>
            <li><a href="#">Fashion Blogger</a></li>
            <li><a href="#">Careers</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- HELP & SUPPORT -->
      <div class="col-6 col-lg-3">
        <h6 class="ft-title"><?= htmlspecialchars($groups[2]['tieu_de'] ?? 'HELP & SUPPORT') ?></h6>
        <ul class="ft-list">
          <?php if (!empty($groups[2]['links'])): ?>
            <?php foreach ($groups[2]['links'] as $lk): ?>
              <li><a href="<?= htmlspecialchars($lk['url']) ?>"><?= htmlspecialchars($lk['ten']) ?></a></li>
            <?php endforeach; ?>
          <?php else: ?>
            <li><a href="#">Shipping Info</a></li>
            <li><a href="#">Returns</a></li>
            <li><a href="#">Refund</a></li>
            <li><a href="#">How To Order</a></li>
            <li><a href="#">How To Track</a></li>
            <li><a href="#">Size Guide</a></li>
            <li><a href="#">Social Responsibility</a></li>
            <li><a href="#">OCEAN VIP</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- CUSTOMER CARE -->
      <div class="col-6 col-lg-2">
        <h6 class="ft-title"><?= htmlspecialchars($groups[3]['tieu_de'] ?? 'CUSTOMER CARE') ?></h6>
        <ul class="ft-list">
          <?php if (!empty($groups[3]['links'])): ?>
            <?php foreach ($groups[3]['links'] as $lk): ?>
              <li><a href="<?= htmlspecialchars($lk['url']) ?>"><?= htmlspecialchars($lk['ten']) ?></a></li>
            <?php endforeach; ?>
          <?php else: ?>
            <li><a href="#">Contact us</a></li>
            <li><a href="#">Payment Method</a></li>
            <li><a href="#">Bonus Point</a></li>
            <li><a href="#">FAQ</a></li>
          <?php endif; ?>
        </ul>
      </div>

      <!-- FIND US + NEWS SIGNUP (giữ cấu trúc như products.html) -->
      <div class="col-12 col-lg-4">
        <h6 class="ft-title">FIND US ON</h6>
        <div class="d-flex gap-2 mb-3 ft-social">
          <?php if ($socials): ?>
            <?php foreach ($socials as $s): ?>
              <a href="<?= htmlspecialchars($s['url']) ?>" target="_blank" rel="noopener">
                <img src="<?= htmlspecialchars($s['icon_duong_dan']) ?>"
                     alt="<?= htmlspecialchars($s['ten']) ?>" width="32" height="32">
              </a>
            <?php endforeach; ?>
          <?php else: ?>
            <!-- Fallback giống products -->
            <a href="https://www.facebook.com/yourpage" target="_blank" rel="noopener">
              <img src="assets/img/facebook.svg" alt="Facebook" width="32" height="32">
            </a>
            <a href="https://www.instagram.com/yourpage" target="_blank" rel="noopener">
              <img src="assets/img/youtube.svg" alt="YouTube" width="32" height="32">
            </a>
            <a href="https://tiktok.com/@yourpage" target="_blank" rel="noopener">
              <img src="assets/img/tiktok.svg" alt="TikTok" width="32" height="32">
            </a>
          <?php endif; ?>
        </div>

        <h6 class="ft-title mt-3">Sign up for OCEAN Style News</h6>

        <!-- Email (giữ y hệt products: onsubmit=false) -->
        <form class="input-group mb-2" onsubmit="return false;">
          <input type="email" class="form-control" placeholder="Your Email Address" required>
          <button class="btn btn-dark" type="button">Subscribe</button>
        </form>

        <!-- SMS -->
        <div class="row g-2 mb-2">
          <div class="col-4">
            <select class="form-select">
              <option selected>VN + 84</option>
              <option>US + 1</option>
              <option>SG + 65</option>
            </select>
          </div>
          <div class="col-5">
            <input type="tel" class="form-control" placeholder="Your phone number for SMS">
          </div>
          <div class="col-3 d-grid">
            <button class="btn btn-dark" type="button">Subscribe</button>
          </div>
        </div>

        <!-- WhatsApp -->
        <div class="row g-2">
          <div class="col-4">
            <select class="form-select">
              <option selected>VN + 84</option>
              <option>US + 1</option>
              <option>SG + 65</option>
            </select>
          </div>
          <div class="col-5">
            <input type="text" class="form-control" placeholder="WhatsApp Account">
          </div>
          <div class="col-3 d-grid">
            <button class="btn btn-dark" type="button">Subscribe</button>
          </div>
        </div>
      </div>
    </div>

    <hr class="my-4">

    <!-- WE ACCEPT (giữ đúng thứ tự hiển thị như products) -->
    <div class="row g-4 align-items-start">
      <div class="col-lg-4">
        <h6 class="ft-title">WE ACCEPT</h6>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <?php if ($payments): ?>
            <?php foreach ($payments as $p): ?>
              <img src="<?= htmlspecialchars($p['src']) ?>"
                   class="pay-icon" alt="<?= htmlspecialchars($p['alt']) ?>">
            <?php endforeach; ?>
          <?php else: ?>
            <!-- Fallback như products.html -->
            <img src="assets/img/icon3.webp" class="pay-icon" alt="VISA" />
            <img src="assets/img/icon2.webp" class="pay-icon" alt="Mastercard" />
            <img src="assets/img/jcb.svg" class="pay-icon" alt="JCB" />
            <img src="assets/img/paypal.png" class="pay-icon" alt="PayPal" />
            <img src="assets/img/mb.png" class="pay-icon" alt="MB" />
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Bottom bar (y hệt products) -->
  <div class="bg-body py-3 border-top">
    <div class="container d-flex flex-column flex-lg-row justify-content-between gap-2 small">
      <div class="text-secondary">&copy;2009—<?= date('Y') ?> OCEAN All Rights Reserved</div>
      <ul class="list-inline m-0 ft-bottom-links">
        <li class="list-inline-item"><a href="#">Privacy Center</a></li>
        <li class="list-inline-item"><a href="#">Privacy & Cookie Policy</a></li>
        <li class="list-inline-item"><a href="#">Terms & Conditions</a></li>
        <li class="list-inline-item"><a href="#">Marketplace IP Rules</a></li>
        <li class="list-inline-item"><a href="#">IP Notice</a></li>
        <li class="list-inline-item"><a href="#">Imprint</a></li>
        <li class="list-inline-item"><a href="#">Ad Choice</a></li>
        <li class="list-inline-item"><a href="#">Vietnam</a></li>
      </ul>
    </div>
  </div>
</footer>

<!-- JS cuối trang (giữ như products) -->
<script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script defer src="/OCEANWEBAPP/assets/js/app.js"></script>
<script defer src="/OCEANWEBAPP/assets/js/cart-actions.js"></script>


<?php
if (!empty($extraScripts) && is_array($extraScripts)) {
  foreach ($extraScripts as $src) {
    echo '<script defer src="'.htmlspecialchars($src).'"></script>' . PHP_EOL;
  }
}
?>
</body>
</html>

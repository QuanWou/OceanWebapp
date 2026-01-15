<?php
// admin/order-view.php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho phép admin
if (empty($_SESSION['user_id']) || (int)($_SESSION['user_role'] ?? 0) !== 1) {
    header('Location: ../index.php?page=login&error=' . urlencode('Bạn không có quyền truy cập trang quản trị.'));
    exit;
}

$adminName  = $_SESSION['user_name'] ?? 'Admin';
$orderId    = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($orderId <= 0) {
    header('Location: orders.php');
    exit;
}

// ===== Lấy thông tin đơn hàng + user =====
$sqlOrder = "
    SELECT dh.*,
           u.email      AS user_email,
           u.ho_ten     AS user_name
    FROM don_hang dh
    LEFT JOIN nguoi_dung u ON u.id = dh.nguoi_dung_id
    WHERE dh.id = ?
    LIMIT 1
";
$stmt = $conn->prepare($sqlOrder);
$stmt->bind_param("i", $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    $pageTitle  = 'Đơn hàng không tồn tại';
    $activeMenu = 'orders';
    ?>
    <!DOCTYPE html>
    <html lang="vi" data-bs-theme="light">
    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars($pageTitle) ?></title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
        <link rel="stylesheet" href="../assets/css/main.css">
        <style>
            body { min-height:100vh; background:#f5f5f7; }
            .sidebar { min-height:100vh; background:#0f172a; color:#e5e7eb; }
            .sidebar a { color:#cbd5f5; text-decoration:none; }
            .sidebar a.active, .sidebar a:hover { background:rgba(148,163,184,.2); color:#fff; }
        </style>
    </head>
    <body>
    <div class="d-flex">
        <?php require_once __DIR__ . '/sidebar.php'; ?>
        <main class="flex-grow-1">
            <header class="border-bottom bg-white px-4 py-3">
                <h5 class="mb-0">Đơn hàng</h5>
            </header>
            <div class="p-4">
                <div class="alert alert-warning">Đơn hàng không tồn tại.</div>
                <a href="orders.php" class="btn btn-secondary">← Quay lại danh sách đơn</a>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
    exit;
}

// Parse JSON địa chỉ giao hàng
$shippingData = [
    'fullname' => '',
    'phone'    => '',
    'address'  => '',
    'payment'  => '',
];
if (!empty($order['dia_chi_giao'])) {
    $tmp = json_decode($order['dia_chi_giao'], true);
    if (is_array($tmp)) {
        $shippingData = array_merge($shippingData, $tmp);
    }
}

// ===== Lấy chi tiết đơn hàng =====
$sqlItems = "
    SELECT ct.*,
           sp.ten_san_pham         AS ten_sp_db,
           bt.ma_sku               AS sku,
           bt.mau_sac,
           bt.kich_thuoc
    FROM chi_tiet_don_hang ct
    LEFT JOIN san_pham sp          ON sp.id = ct.san_pham_id
    LEFT JOIN bien_the_san_pham bt ON bt.id = ct.bien_the_id
    WHERE ct.don_hang_id = ?
";
$stmt = $conn->prepare($sqlItems);
$stmt->bind_param("i", $orderId);
$stmt->execute();
$resItems = $stmt->get_result();
$items = $resItems->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Tính lại subtotal (không gồm ship) từ chi tiết
$subtotal = 0;
foreach ($items as $it) {
    $subtotal += (int)$it['thanh_tien'];
}
$total    = (int)$order['tong_tien'];
$shipping = max(0, $total - $subtotal);

// Helper format
function vnd($n) {
    return number_format((int)$n, 0, ',', '.') . '₫';
}
function status_label($st) {
    switch ($st) {
        case 'cho_xu_ly':  return ['Chờ xử lý', 'warning'];
        case 'dang_giao':  return ['Đang giao', 'primary'];
        case 'hoan_thanh': return ['Hoàn thành', 'success'];
        case 'huy':        return ['Đã hủy', 'secondary'];
        default:           return [$st, 'secondary'];
    }
}
list($statusText, $statusColor) = status_label($order['trang_thai'] ?? '');

$pageTitle  = 'Chi tiết đơn hàng ' . htmlspecialchars($order['ma_don_hang']);
$activeMenu = 'orders';
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title><?= $pageTitle ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/main.css">

    <style>
        body { min-height: 100vh; background-color: #f5f5f7; }
        .sidebar { min-height: 100vh; background: #0f172a; color: #e5e7eb; }
        .sidebar a { color: #cbd5f5; text-decoration: none; }
        .sidebar a.active,
        .sidebar a:hover { background: rgba(148,163,184,.2); color: #ffffff; }
    </style>
</head>
<body>
<div class="d-flex">
    <!-- SIDEBAR -->
    <aside class="sidebar p-3" style="width:240px;">
        <div class="mb-4">
            <h4 class="fw-bold mb-0">OCEAN</h4>
            <small class="text-secondary">Admin Panel</small>
        </div>

        <?php require_once __DIR__ . '/sidebar.php'; ?>

        <div class="border-top border-secondary pt-3 mt-3 small">
            <span><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($adminName) ?></span>
            <a href="../auth/logout.php" class="btn btn-sm btn-outline-light w-100 mt-2">
                <i class="bi bi-box-arrow-right"></i> Đăng xuất
            </a>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="flex-grow-1">
        <!-- Topbar -->
        <header class="border-bottom bg-white px-4 py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Chi tiết đơn hàng</h5>
                <small class="text-muted">Quản lý đơn hàng #<?= (int)$order['id'] ?></small>
            </div>
            <span class="text-muted small">Xin chào, <strong><?= htmlspecialchars($adminName) ?></strong></span>
        </header>

        <div class="p-4">
            <!-- === NỘI DUNG GỐC CỦA BẠN (đổi <main> thành <div>) === -->
            <div class="admin-main">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                      <h3 class="mb-1">Đơn hàng #<?= (int)$order['id'] ?></h3>
                      <div class="text-muted small">
                        Mã đơn: <strong><?= htmlspecialchars($order['ma_don_hang']) ?></strong> ·
                        Ngày tạo: <?= htmlspecialchars($order['ngay_tao']) ?>
                        <?php if (!empty($order['ngay_cap_nhat'])): ?>
                          · Cập nhật: <?= htmlspecialchars($order['ngay_cap_nhat']) ?>
                        <?php endif; ?>
                      </div>
                    </div>
                    <div>
                      <span class="badge bg-<?= $statusColor ?> me-2">
                        <?= htmlspecialchars($statusText) ?>
                      </span>

                      <!-- Form đổi trạng thái -->
                      <form class="d-inline-block" method="post" action="order-update-status.php">
                        <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                        <select name="status" class="form-select form-select-sm d-inline-block w-auto">
                          <option value="cho_xu_ly"  <?= $order['trang_thai']==='cho_xu_ly'  ? 'selected':'' ?>>Chờ xử lý</option>
                          <option value="dang_giao"  <?= $order['trang_thai']==='dang_giao'  ? 'selected':'' ?>>Đang giao</option>
                          <option value="hoan_thanh" <?= $order['trang_thai']==='hoan_thanh' ? 'selected':'' ?>>Hoàn thành</option>
                          <option value="huy"        <?= $order['trang_thai']==='huy'        ? 'selected':'' ?>>Hủy đơn</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-primary ms-1">
                          Cập nhật
                        </button>
                      </form>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- Thông tin khách & giao hàng -->
                    <div class="col-lg-4">
                      <div class="card shadow-sm border-0 mb-3">
                        <div class="card-header bg-light fw-semibold">Khách hàng</div>
                        <div class="card-body">
                          <p class="mb-1"><strong><?= htmlspecialchars($shippingData['fullname'] ?: ($order['user_name'] ?? 'N/A')) ?></strong></p>
                          <?php if (!empty($order['user_email'])): ?>
                            <p class="mb-1 small text-muted"><?= htmlspecialchars($order['user_email']) ?></p>
                          <?php endif; ?>
                          <p class="mb-1">SĐT: <?= htmlspecialchars($shippingData['phone']) ?></p>
                          <p class="mb-0">Địa chỉ: <?= nl2br(htmlspecialchars($shippingData['address'])) ?></p>
                        </div>
                      </div>

                      <div class="card shadow-sm border-0">
                        <div class="card-header bg-light fw-semibold">Thanh toán</div>
                        <div class="card-body">
                          <p class="mb-1">Phương thức:
                            <strong>
                              <?php
                                $pm = $shippingData['payment'] ?? 'COD';
                                echo ($pm === 'BankTransfer') ? 'Chuyển khoản / Thẻ' : 'Thanh toán khi nhận hàng';
                              ?>
                            </strong>
                          </p>
                          <p class="mb-1">Tạm tính: <?= vnd($subtotal) ?></p>
                          <p class="mb-1">Phí vận chuyển: <?= vnd($shipping) ?></p>
                          <hr>
                          <p class="mb-0 fw-bold fs-5">Tổng tiền: <span class="text-primary"><?= vnd($total) ?></span></p>
                        </div>
                      </div>
                    </div>

                    <!-- Danh sách sản phẩm -->
                    <div class="col-lg-8">
                      <div class="card shadow-sm border-0">
                        <div class="card-header bg-light fw-semibold">Sản phẩm trong đơn</div>
                        <div class="card-body p-0">
                          <div class="table-responsive">
                            <table class="table mb-0 align-middle">
                              <thead class="table-light">
                                <tr>
                                  <th>Sản phẩm</th>
                                  <th class="text-center">SL</th>
                                  <th class="text-end">Đơn giá</th>
                                  <th class="text-end">Thành tiền</th>
                                </tr>
                              </thead>
                              <tbody>
                              <?php if ($items): ?>
                                <?php foreach ($items as $it): ?>
                                  <?php
                                    // Chuẩn hoá đường dẫn ảnh từ DB
                                    $img = $it['anh'] ?: 'assets/img/default-product.jpg';
                                    $img = '../' . ltrim($img, '/');
                                  ?>
                                  <tr>
                                    <td>
                                      <div class="d-flex align-items-center">
                                        <img src="<?= htmlspecialchars($img) ?>"
                                             alt=""
                                             class="rounded me-3"
                                             style="width:56px;height:56px;object-fit:cover">
                                        <div>
                                          <div class="fw-semibold">
                                            <?= htmlspecialchars($it['ten_san_pham'] ?: ($it['ten_sp_db'] ?? 'Sản phẩm')) ?>
                                          </div>
                                          <div class="small text-muted">
                                            <?php if (!empty($it['sku'])): ?>SKU: <?= htmlspecialchars($it['sku']) ?><?php endif; ?>
                                            <?php if (!empty($it['mau_sac'])): ?> · Màu: <?= htmlspecialchars($it['mau_sac']) ?><?php endif; ?>
                                            <?php if (!empty($it['kich_thuoc'])): ?> · Size: <?= htmlspecialchars($it['kich_thuoc']) ?><?php endif; ?>
                                          </div>
                                        </div>
                                      </div>
                                    </td>
                                    <td class="text-center"><?= (int)$it['so_luong'] ?></td>
                                    <td class="text-end"><?= vnd($it['don_gia']) ?></td>
                                    <td class="text-end"><?= vnd($it['thanh_tien']) ?></td>
                                  </tr>
                                <?php endforeach; ?>
                              <?php else: ?>
                                <tr>
                                  <td colspan="4" class="text-center text-muted py-4">
                                    Không có sản phẩm nào trong đơn này.
                                  </td>
                                </tr>
                              <?php endif; ?>
                              </tbody>
                            </table>
                          </div>
                        </div>
                      </div>

                      <a href="orders.php" class="btn btn-secondary mt-3">← Quay lại danh sách đơn</a>
                    </div>
                </div>
            </div>
            <!-- === HẾT NỘI DUNG GỐC === -->
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

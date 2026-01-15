<?php
// pages/my-orders.php

if (!defined('LAYOUT_INCLUDED')) {
    // Bảo vệ: nếu truy cập trực tiếp thì đẩy về home
    header('Location: ../index.php?page=home');
    exit;
}

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Bắt buộc đăng nhập
require_login();

$userId = current_user_id();
if (!$userId) {
    // Phòng trường hợp require_login có vấn đề
    header('Location: ../index.php?page=login&error=' . urlencode('Vui lòng đăng nhập để xem đơn hàng.'));
    exit;
}

// Helper status
function my_status_label($st) {
    switch ($st) {
        case 'cho_xu_ly':  return ['Chờ xử lý',  'warning'];
        case 'dang_giao':  return ['Đang giao',  'primary'];
        case 'hoan_thanh': return ['Hoàn thành', 'success'];
        case 'huy':        return ['Đã hủy',     'secondary'];
        default:           return [$st ?: 'Không rõ', 'secondary'];
    }
}
function my_vnd($n) {
    return number_format((int)$n, 0, ',', '.') . '₫';
}

// ===== 1. Lấy các đơn hàng của user =====
$sql = "
  SELECT dh.id, dh.ma_don_hang, dh.trang_thai, dh.tong_tien,
         dh.dia_chi_giao, dh.ngay_tao
  FROM don_hang dh
  WHERE dh.nguoi_dung_id = ?
  ORDER BY dh.ngay_tao DESC, dh.id DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Chuẩn bị danh sách id để lấy chi tiết
$orderIds = array_column($orders, 'id');
$itemsByOrder = [];

if ($orderIds) {
    $in  = implode(',', array_fill(0, count($orderIds), '?'));
    $types = str_repeat('i', count($orderIds));

    $sqlItems = "
      SELECT ct.don_hang_id,
             ct.ten_san_pham,
             ct.so_luong,
             ct.don_gia,
             ct.thanh_tien,
             ct.anh
      FROM chi_tiet_don_hang ct
      WHERE ct.don_hang_id IN ($in)
      ORDER BY ct.don_hang_id, ct.id
    ";
    $stmt = $conn->prepare($sqlItems);
    $stmt->bind_param($types, ...$orderIds);
    $stmt->execute();
    $resItems = $stmt->get_result();
    while ($row = $resItems->fetch_assoc()) {
        $oid = (int)$row['don_hang_id'];
        if (!isset($itemsByOrder[$oid])) $itemsByOrder[$oid] = [];
        $itemsByOrder[$oid][] = $row;
    }
    $stmt->close();
}
?>

<main class="flex-grow-1 py-5">
  <div class="container">
    <h2 class="fw-semibold mb-4 text-center">Đơn hàng của tôi</h2>

    <?php if (!$orders): ?>
      <div class="alert alert-info text-center">
        Bạn chưa có đơn hàng nào.
        <br>
        <a href="index.php?page=products" class="btn btn-primary btn-sm mt-2">
          Bắt đầu mua sắm
        </a>
      </div>
    <?php else: ?>

      <div class="table-responsive mb-4">
        <table class="table align-middle">
          <thead class="table-light">
            <tr>
              <th style="width: 10%">#</th>
              <th style="width: 20%">Mã đơn</th>
              <th style="width: 20%">Ngày tạo</th>
              <th style="width: 15%" class="text-end">Tổng tiền</th>
              <th style="width: 20%">Trạng thái</th>
              <th style="width: 15%" class="text-end"></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($orders as $idx => $o):
              [$stText, $stColor] = my_status_label($o['trang_thai'] ?? '');
              $oid = (int)$o['id'];
          ?>
            <tr>
              <td>#<?= $oid ?></td>
              <td><?= htmlspecialchars($o['ma_don_hang']) ?></td>
              <td><?= htmlspecialchars($o['ngay_tao']) ?></td>
              <td class="text-end"><?= my_vnd($o['tong_tien']) ?></td>
              <td>
                <span class="badge bg-<?= $stColor ?>">
                  <?= htmlspecialchars($stText) ?>
                </span>
              </td>
              <td class="text-end">
                <button class="btn btn-sm btn-outline-secondary"
                        type="button"
                        data-bs-toggle="collapse"
                        data-bs-target="#order-detail-<?= $oid ?>">
                  Xem chi tiết
                </button>
              </td>
            </tr>

            <!-- Hàng chi tiết (collapse) -->
            <tr class="collapse bg-light" id="order-detail-<?= $oid ?>">
              <td colspan="6">
                <div class="p-3">
                  <?php
                    // địa chỉ giao hàng (JSON)
                    $ship = [
                      'fullname' => '', 'phone' => '', 'address' => '', 'payment' => ''
                    ];
                    if (!empty($o['dia_chi_giao'])) {
                        $tmp = json_decode($o['dia_chi_giao'], true);
                        if (is_array($tmp)) $ship = array_merge($ship, $tmp);
                    }
                  ?>
                  <div class="row g-3">
                    <div class="col-md-5">
                      <h6 class="fw-semibold mb-2">Thông tin giao hàng</h6>
                      <p class="mb-1"><strong><?= htmlspecialchars($ship['fullname']) ?></strong></p>
                      <p class="mb-1">SĐT: <?= htmlspecialchars($ship['phone']) ?></p>
                      <p class="mb-1 small">
                        Địa chỉ: <?= nl2br(htmlspecialchars($ship['address'])) ?>
                      </p>
                      <p class="mb-0 small text-muted">
                        Phương thức: 
                        <?php
                          $pm = $ship['payment'] ?? 'COD';
                          echo ($pm === 'BankTransfer')
                            ? 'Chuyển khoản / Thẻ'
                            : 'Thanh toán khi nhận hàng';
                        ?>
                      </p>
                    </div>

                    <div class="col-md-7">
                      <h6 class="fw-semibold mb-2">Sản phẩm trong đơn</h6>
                      <?php if (empty($itemsByOrder[$oid])): ?>
                        <p class="text-muted small mb-0">Không có sản phẩm nào (có lỗi dữ liệu).</p>
                      <?php else: ?>
                        <div class="table-responsive">
                          <table class="table table-sm mb-0">
                            <thead>
                              <tr>
                                <th>Sản phẩm</th>
                                <th class="text-center">SL</th>
                                <th class="text-end">Giá</th>
                                <th class="text-end">Thành tiền</th>
                              </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($itemsByOrder[$oid] as $it): 
                                $img = $it['anh'] ?: 'assets/img/default-product.jpg';
                            ?>
                              <tr>
                                <td>
                                  <div class="d-flex align-items-center">
                                    <img src="<?= htmlspecialchars($img) ?>"
                                         alt=""
                                         class="rounded me-2"
                                         style="width:40px;height:40px;object-fit:cover">
                                    <span class="small">
                                      <?= htmlspecialchars($it['ten_san_pham'] ?: 'Sản phẩm') ?>
                                    </span>
                                  </div>
                                </td>
                                <td class="text-center small"><?= (int)$it['so_luong'] ?></td>
                                <td class="text-end small"><?= my_vnd($it['don_gia']) ?></td>
                                <td class="text-end small"><?= my_vnd($it['thanh_tien']) ?></td>
                              </tr>
                            <?php endforeach; ?>
                            </tbody>
                          </table>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>

    <?php endif; ?>
  </div>
</main>

<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function logd($msg) {
  @file_put_contents(__DIR__.'/order_debug.log',
    '['.date('Y-m-d H:i:s').'] '.$msg.PHP_EOL, FILE_APPEND);
}

try {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
  logd('RAW: '.$raw);

  $customer = $data['customer'] ?? [];
  $items    = $data['items']    ?? [];
  $amounts  = $data['amounts']  ?? [];
  $payment  = $data['payment_method'] ?? 'COD';

  if (!is_array($items) || !count($items)) throw new Exception('Cart rỗng');

  $fullname = trim($customer['fullname'] ?? '');
  $phone    = trim($customer['phone'] ?? '');
  $address  = trim($customer['address'] ?? '');
  if ($fullname==='' || $phone==='' || $address==='') throw new Exception('Thiếu thông tin giao hàng');

  $subtotal = (int)($amounts['subtotal'] ?? 0);
  $shipping = (int)($amounts['shipping'] ?? 0);
  $total    = (int)($amounts['total'] ?? 0);
  if ($total<=0) throw new Exception('Tổng tiền không hợp lệ');

  $userId = $_SESSION['user_id'] ?? null;
  $orderCode = 'OD' . date('ymdHis') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

  $addrJson = json_encode([
    'fullname'=>$fullname,'phone'=>$phone,'address'=>$address,'payment'=>$payment
  ], JSON_UNESCAPED_UNICODE);

  $conn->begin_transaction();

  // don_hang: ma_don_hang, nguoi_dung_id, trang_thai, tong_tien, dia_chi_giao, dia_chi_thanh_toan, ngay_tao
  $sqlOrder = "INSERT INTO don_hang
    (ma_don_hang, nguoi_dung_id, trang_thai, tong_tien, dia_chi_giao, dia_chi_thanh_toan, ngay_tao)
    VALUES (?, ?, 'cho_xu_ly', ?, ?, ?, NOW())";
  $stmt = $conn->prepare($sqlOrder);
  $uid = $userId ? (int)$userId : null;
  $stmt->bind_param("siiss", $orderCode, $uid, $total, $addrJson, $addrJson);
  $stmt->execute();
  $orderId = $conn->insert_id;
  $stmt->close();
  logd("Inserted don_hang id=$orderId code=$orderCode total=$total");

  // chi_tiet_don_hang (điều chỉnh cột nếu DB của bạn khác)
  $sqlItem = "INSERT INTO chi_tiet_don_hang
    (don_hang_id, san_pham_id, bien_the_id, ten_san_pham, so_luong, don_gia, thanh_tien, anh)
    VALUES (?,?,?,?,?,?,?,?)";
  $stmtItem = $conn->prepare($sqlItem);

  foreach ($items as $it) {
    $pid   = (int)($it['product_id'] ?? 0);
    $vid   = (int)($it['variant_id'] ?? 0);
    $name  = trim($it['name'] ?? '');
    $price = (int)($it['price'] ?? 0);
    $qty   = max(1, (int)($it['qty'] ?? 1));
    $line  = $price * $qty;
    $image = trim($it['image'] ?? '');
    if ($pid<=0 || $price<=0) throw new Exception('Item không hợp lệ');

    $stmtItem->bind_param("iiisiiis", $orderId, $pid, $vid, $name, $qty, $price, $line, $image);
    $stmtItem->execute();
  }
  $stmtItem->close();

  $conn->commit();

  // XÁC NHẬN: đọc lại xem có đúng 1 record
  $chk = $conn->prepare("SELECT id, ma_don_hang, tong_tien FROM don_hang WHERE id=? LIMIT 1");
  $chk->bind_param("i", $orderId);
  $chk->execute();
  $row = $chk->get_result()->fetch_assoc();
  $chk->close();

  logd("VERIFY row: ".json_encode($row, JSON_UNESCAPED_UNICODE));

  echo json_encode([
    'ok' => true,
    'order_id' => (int)$orderId,
    'order_code' => $orderCode,
    'verify' => $row ?: null
  ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  try { $conn->rollback(); } catch (Throwable $x) {}
  logd("ERROR: ".$e->getMessage());
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}

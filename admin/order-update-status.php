<?php
// admin/order-update-status.php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
// require_once __DIR__ . '/_admin_guard.php'; // nếu có

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: orders.php');
    exit;
}

$orderId = (int)($_POST['order_id'] ?? 0);
$status  = trim($_POST['status'] ?? '');

$allow = ['cho_xu_ly','dang_giao','hoan_thanh','huy'];
if ($orderId <= 0 || !in_array($status, $allow, true)) {
    header('Location: orders.php');
    exit;
}

// Cập nhật trạng thái + ngày cập nhật
$stmt = $conn->prepare("
    UPDATE don_hang
    SET trang_thai = ?, ngay_cap_nhat = NOW()
    WHERE id = ?
");
$stmt->bind_param("si", $status, $orderId);
$stmt->execute();
$stmt->close();

header('Location: order-view.php?id=' . $orderId);
exit;

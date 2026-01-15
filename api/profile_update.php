<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
require_login();

$userId = current_user_id();

$ho   = trim($_POST['ho_ten'] ?? '');
$sdt  = trim($_POST['so_dien_thoai'] ?? '');
$dia  = trim($_POST['dia_chi'] ?? '');

if ($ho === '') {
    header("Location: ../index.php?page=profile&error=" . urlencode("Họ tên không được bỏ trống"));
    exit;
}

$stmt = $conn->prepare("UPDATE nguoi_dung SET ho_ten=?, so_dien_thoai=?, dia_chi_mac_dinh=? WHERE id=?");
$stmt->bind_param("sssi", $ho, $sdt, $dia, $userId);
$stmt->execute();
$stmt->close();

$_SESSION["user_name"] = $ho;

header("Location: ../index.php?page=profile&success=" . urlencode("Cập nhật thành công!"));
exit;

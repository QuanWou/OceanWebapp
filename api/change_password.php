<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
require_login();

$userId = current_user_id();

$current = $_POST['current_password'] ?? '';
$new     = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if ($new !== $confirm) {
    header("Location: ../index.php?page=profile&error=" . urlencode("Mật khẩu nhập lại không khớp"));
    exit;
}

if (strlen($new) < 6) {
    header("Location: ../index.php?page=profile&error=" . urlencode("Mật khẩu mới phải ít nhất 6 ký tự"));
    exit;
}

// Lấy hash
$stmt = $conn->prepare("SELECT mat_khau FROM nguoi_dung WHERE id=? LIMIT 1");
$stmt->bind_param("i", $userId);
$stmt->execute();
$hash = $stmt->get_result()->fetch_assoc()['mat_khau'] ?? '';
$stmt->close();

if (!password_verify($current, $hash)) {
    header("Location: ../index.php?page=profile&error=" . urlencode("Mật khẩu hiện tại không đúng!"));
    exit;
}

// Đổi mật khẩu
$newHash = password_hash($new, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE nguoi_dung SET mat_khau=? WHERE id=?");
$stmt->bind_param("si", $newHash, $userId);
$stmt->execute();
$stmt->close();

header("Location: ../index.php?page=profile&success=" . urlencode("Đổi mật khẩu thành công!"));
exit;

<?php
// auth/register.php

// Session & DB
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho phép POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/register.php');
    exit;
}

// Lấy dữ liệu
$name      = trim($_POST['name'] ?? '');
$email     = trim($_POST['email'] ?? '');
$password  = $_POST['password'] ?? '';
$confirm   = $_POST['confirm_password'] ?? '';

// Validate
if ($name === '' || $email === '' || $password === '' || $confirm === '') {
    die("<script>alert('Vui lòng nhập đủ thông tin.'); history.back();</script>");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("<script>alert('Email không hợp lệ.'); history.back();</script>");
}
if ($password !== $confirm) {
    die("<script>alert('Mật khẩu nhập lại không khớp.'); history.back();</script>");
}
if (mb_strlen($password) < 6) {
    die("<script>alert('Mật khẩu tối thiểu 6 ký tự.'); history.back();</script>");
}

// Kiểm tra trùng email (bảng nguoi_dung có UNIQUE(email))
$sql = "SELECT id FROM nguoi_dung WHERE email = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $email);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($exists) {
    $conn->close();
    die("<script>alert('Email đã tồn tại, vui lòng dùng email khác.'); history.back();</script>");
}

// Lấy vai trò customer (nếu có), mặc định 2
$roleId = 2;
$roleStmt = $conn->prepare("SELECT id FROM vai_tro WHERE ten_vai_tro = 'customer' LIMIT 1");
$roleStmt->execute();
$roleRes = $roleStmt->get_result();
if ($row = $roleRes->fetch_assoc()) {
    $roleId = (int)$row['id'];
}
$roleStmt->close();

// Hash mật khẩu
$hash = password_hash($password, PASSWORD_DEFAULT);

// Chèn người dùng mới vào bảng nguoi_dung
// Các cột phù hợp schema: vai_tro_id, email, mat_khau, ho_ten, so_dien_thoai (NULL), dia_chi_mac_dinh (NULL), trang_thai (1), ngay_tao (CURRENT_TIMESTAMP)
$insert = $conn->prepare("
    INSERT INTO nguoi_dung (vai_tro_id, email, mat_khau, ho_ten, so_dien_thoai, dia_chi_mac_dinh, trang_thai, ngay_tao)
    VALUES (?, ?, ?, ?, NULL, NULL, 1, NOW())
");
$insert->bind_param('isss', $roleId, $email, $hash, $name);

if ($insert->execute()) {
    $newUserId = $insert->insert_id;
    $insert->close();
    $conn->close();

    // Auto login
    session_regenerate_id(true);
    $_SESSION['user_id']    = (int)$newUserId;
    $_SESSION['user_name']  = $name;
    $_SESSION['user_email'] = $email;

    header("Location: ../index.php?page=home");

    exit;
} else {
    // Trường hợp lỗi khóa trùng (phòng khi chạy song song)
    $err = $conn->error;
    $insert->close();
    $conn->close();
    if (stripos($err, 'Duplicate') !== false) {
        die("<script>alert('Email đã tồn tại, vui lòng dùng email khác.'); history.back();</script>");
    }
    die("<script>alert('Đăng ký thất bại, vui lòng thử lại.'); history.back();</script>");
}

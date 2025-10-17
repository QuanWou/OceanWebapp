<?php
// auth/login.php

// Khởi tạo session an toàn
require_once __DIR__ . '/../includes/session.php';

// Kết nối DB
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho phép POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../pages/login.php');
    exit;
}

// Lấy dữ liệu
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    die("<script>alert('Vui lòng nhập email và mật khẩu.'); history.back();</script>");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("<script>alert('Email không hợp lệ.'); history.back();</script>");
}

// Tìm user theo email trong bảng nguoi_dung
$sql  = "SELECT id, ho_ten, email, mat_khau, trang_thai 
         FROM nguoi_dung 
         WHERE email = ? 
         LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $stmt->close();
    $conn->close();
    die("<script>alert('Email hoặc mật khẩu không đúng.'); history.back();</script>");
}

$user = $result->fetch_assoc();
$stmt->close();

// Kiểm tra trạng thái tài khoản (1 = hoạt động)
if ((int)$user['trang_thai'] !== 1) {
    $conn->close();
    die("<script>alert('Tài khoản đang bị khóa hoặc chưa kích hoạt.'); history.back();</script>");
}

// So khớp mật khẩu (cột mat_khau lưu password_hash / bcrypt)
if (!password_verify($password, $user['mat_khau'])) {
    $conn->close();
    die("<script>alert('Email hoặc mật khẩu không đúng.'); history.back();</script>");
}

// Đăng nhập OK → làm mới session ID để tránh fixation
session_regenerate_id(true);
$_SESSION['user_id']    = (int)$user['id'];
$_SESSION['user_name']  = $user['ho_ten'] ?: 'User';
$_SESSION['user_email'] = $user['email'];

$conn->close();

// Điều hướng: tùy bạn dùng router hay trang thẳng
// Nếu có index router: ../index.php?page=home
// Nếu vào trang thẳng:
header("Location: ../pages/home.php");
exit;

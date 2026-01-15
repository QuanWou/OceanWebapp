<?php
// auth/register.php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho phép POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=register');
    exit;
}

/* ===== 1. Kiểm tra CSRF ===== */
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    header('Location: ../index.php?page=register&error=' . urlencode('Phiên làm việc không hợp lệ, vui lòng thử lại.'));
    exit;
}

/* ===== 2. Lấy & làm sạch dữ liệu từ form ===== */
$name     = trim($_POST['name'] ?? '');
$emailRaw = trim($_POST['email'] ?? '');
$email    = mb_strtolower($emailRaw, 'UTF-8'); // chuẩn hóa email về lowercase
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';

/**
 * Hàm tiện ích để chuyển hướng khi có lỗi
 */
function redirectError(string $msg): void {
    header('Location: ../index.php?page=register&error=' . urlencode($msg));
    exit;
}

/* ===== 3. Kiểm tra hợp lệ cơ bản ===== */
if ($name === '' || $email === '' || $password === '' || $confirm === '') {
    redirectError('Vui lòng nhập đủ thông tin.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectError('Email không hợp lệ.');
}

// Giới hạn độ dài để tránh phá DB
if (mb_strlen($name) > 100) {
    redirectError('Họ tên quá dài (tối đa 100 ký tự).');
}

if (mb_strlen($email) > 191) { // an toàn với index VARCHAR(191)
    redirectError('Email quá dài, vui lòng dùng email ngắn hơn.');
}

if ($password !== $confirm) {
    redirectError('Mật khẩu nhập lại không khớp.');
}

if (mb_strlen($password) < 6) {
    redirectError('Mật khẩu phải có ít nhất 6 ký tự.');
}

// (Tùy chọn) Thêm rule phức tạp hơn cho mật khẩu:
// - Ít nhất 1 chữ cái và 1 chữ số
if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    redirectError('Mật khẩu phải chứa ít nhất 1 chữ cái và 1 chữ số.');
}

/* ===== 4. Kiểm tra trùng email ===== */
$stmt = $conn->prepare("SELECT id FROM nguoi_dung WHERE email = ? LIMIT 1");
$stmt->bind_param('s', $email);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;
$stmt->close();

if ($exists) {
    redirectError('Email đã tồn tại, vui lòng dùng email khác.');
}

/* ===== 5. Xác định vai trò (mặc định customer) ===== */
$roleId   = 2; // fallback nếu không tìm được
$roleStmt = $conn->prepare("SELECT id FROM vai_tro WHERE ten_vai_tro = 'customer' LIMIT 1");
$roleStmt->execute();
$roleRes = $roleStmt->get_result();
if ($row = $roleRes->fetch_assoc()) {
    $roleId = (int)$row['id'];
}
$roleStmt->close();

/* ===== 6. Hash mật khẩu ===== */
$hash = password_hash($password, PASSWORD_DEFAULT);

/* ===== 7. Thêm người dùng mới ===== */
$insert = $conn->prepare("
    INSERT INTO nguoi_dung (
        vai_tro_id, email, mat_khau, ho_ten,
        so_dien_thoai, dia_chi_mac_dinh, trang_thai, ngay_tao
    )
    VALUES (?, ?, ?, ?, NULL, NULL, 1, NOW())
");
$insert->bind_param('isss', $roleId, $email, $hash, $name);

try {
    if ($insert->execute()) {
        $insert->close();

        // (Tùy chọn) Auto-login sau khi đăng ký:
        // $_SESSION['user_id'] = $conn->insert_id;
        // $_SESSION['email']   = $email;
        // $_SESSION['hoten']   = $name;
        // $_SESSION['role']    = 'customer';
        // header('Location: ../index.php?page=home');
        // exit;

        header('Location: ../index.php?page=login&success=' . urlencode('Đăng ký thành công! Vui lòng đăng nhập.'));
        exit;
    } else {
        $insert->close();
        redirectError('Đăng ký thất bại, vui lòng thử lại.');
    }
} catch (mysqli_sql_exception $e) {
    $insert->close();

    // Nếu DB có unique index trên email, bắt lỗi duplicate luôn
    if ($e->getCode() === 1062) {
        redirectError('Email đã tồn tại, vui lòng dùng email khác.');
    }

    redirectError('Có lỗi hệ thống, vui lòng thử lại sau.');
}

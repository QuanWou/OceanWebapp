<?php
// auth/login.php

require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/session.php';

/* ===== 0. Chỉ cho phép POST ===== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=login');
    exit;
}

/* ===== 1. Kiểm tra CSRF ===== */
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    header('Location: ../index.php?page=login&error=' . urlencode('Phiên làm việc không hợp lệ, vui lòng thử lại.'));
    exit;
}

/* ===== Hàm tiện ích báo lỗi ===== */
function redirectLoginError(string $msg): void {
    header('Location: ../index.php?page=login&error=' . urlencode($msg));
    exit;
}

/* ===== 2. Lấy dữ liệu ===== */
$emailRaw = trim($_POST['email'] ?? '');
$email    = mb_strtolower($emailRaw, 'UTF-8'); // chuẩn hóa email
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    redirectLoginError('Vui lòng nhập đầy đủ thông tin.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirectLoginError('Email không hợp lệ.');
}

/* ===== 3. Chống brute-force: giới hạn số lần sai ===== */
$maxAttempts = 5;
$lockSeconds = 300; // 5 phút
$now         = time();

$attemptInfo = $_SESSION['login_attempts'] ?? ['count' => 0, 'first' => $now];

// Reset cửa sổ khi quá thời gian
if (($now - $attemptInfo['first']) > $lockSeconds) {
    $attemptInfo = ['count' => 0, 'first' => $now];
}

// Nếu đã vượt quá số lần cho phép trong cửa sổ thời gian
if ($attemptInfo['count'] >= $maxAttempts) {
    $remain = max(1, $lockSeconds - ($now - $attemptInfo['first']));
    $minutes = ceil($remain / 60);
    redirectLoginError('Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau khoảng ' . $minutes . ' phút.');
}

/* ===== 4. Lấy user + vai trò ===== */
$sql = "
    SELECT nd.*, vt.ten_vai_tro
    FROM nguoi_dung nd
    JOIN vai_tro vt ON vt.id = nd.vai_tro_id
    WHERE nd.email = ? AND nd.trang_thai = 1
    LIMIT 1
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* ===== 5. Kiểm tra mật khẩu (dùng thông báo chung) ===== */
if (!$user || !password_verify($password, $user['mat_khau'])) {
    // Tăng số lần sai trong session
    $attemptInfo['count']++;
    $_SESSION['login_attempts'] = $attemptInfo;

    redirectLoginError('Email hoặc mật khẩu không chính xác.');
}

// Đăng nhập thành công -> reset đếm
unset($_SESSION['login_attempts']);

/* ===== 6. Lưu session chuẩn ===== */
session_regenerate_id(true); // chống session fixation

$_SESSION['user_id']   = (int)$user['id'];
$_SESSION['user_name'] = $user['ho_ten'] ?: $user['email'];
// 1 = admin, 2 = customer (theo DB của bạn)
$_SESSION['user_role'] = (int)$user['vai_tro_id'];

/* ===== 7. Hợp nhất giỏ hàng guest → user ===== */
$oldCartId = $_SESSION['cart_id'] ?? null;

if ($oldCartId) {
    // Nếu guest đã có cart, gán cart đó cho user
    $stmt = $conn->prepare("UPDATE gio_hang SET nguoi_dung_id = ? WHERE id = ?");
    $stmt->bind_param("ii", $_SESSION['user_id'], $oldCartId);
    $stmt->execute();
    $stmt->close();
} else {
    // Kiểm tra xem user đã có cart chưa
    $stmt = $conn->prepare("SELECT id FROM gio_hang WHERE nguoi_dung_id = ? LIMIT 1");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();

    if ($row) {
        $_SESSION['cart_id'] = (int)$row['id'];
    } else {
        // Tạo giỏ mới cho user
        $stmt = $conn->prepare("INSERT INTO gio_hang (nguoi_dung_id) VALUES (?)");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $_SESSION['cart_id'] = (int)$conn->insert_id;
        $stmt->close();
    }
}

/* ===== 8. Redirect chuẩn theo vai trò ===== */
$redirect = $_SESSION['redirect_after_login'] ?? '';
unset($_SESSION['redirect_after_login']);

if ($_SESSION['user_role'] === 1) {
    // Admin
    header('Location: ../admin/dashboard.php');
} else {
    // Khách / customer
    if ($redirect !== '') {
        header('Location: ' . $redirect);
    } else {
        header('Location: ../index.php?page=home');
    }
}
exit;

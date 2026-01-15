<?php
// includes/session.php
$isLoggedIn = is_logged_in();
$loginUrl   = 'index.php?page=login';

// ---- Cookie & Session hardening ----
if (session_status() === PHP_SESSION_NONE) {
    // Cookie params (PHP >= 7.3 hỗ trợ mảng)
    $secure   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $sameSite = 'Lax'; // 'Strict' nếu bạn không cần cross-site (ví dụ cổng thanh toán)
    session_set_cookie_params([
        'lifetime' => 0,          // hết khi đóng trình duyệt
        'path'     => '/',
        'domain'   => '',         // để trống = host hiện tại
        'secure'   => $secure,    // chỉ gửi qua HTTPS nếu có
        'httponly' => true,       // JS không đọc được
        'samesite' => $sameSite,
    ]);

    ini_set('session.use_strict_mode', '1');      // ngăn session fixation/hijacking
    ini_set('session.gc_maxlifetime', '3600');    // 1h

    session_name('SHOP_SESSION');
    session_start();

    // Khởi tạo token CSRF nếu chưa có
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

// ==== Auth helpers ====
function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}

function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

function current_user_role(): ?int {
    return isset($_SESSION['user_role']) ? (int)$_SESSION['user_role'] : null; // 1 = admin, 2 = customer
}

function is_admin(): bool {
    return current_user_role() === 1;
}

function is_customer(): bool {
    return current_user_role() === 2;
}

/**
 * Ép đăng nhập (dùng ở trang cần login như checkout).
 * Gọi sớm trước khi render HTML.
 */
function require_login(): void {
    if (!is_logged_in()) {
        // Lưu URL hiện tại để redirect lại sau đăng nhập
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
        // Dùng router index.php?page=login cho đồng bộ
        header('Location: /index.php?page=login');
        exit;
    }
}

// ==== CSRF helpers ====
function csrf_token(): string {
    return $_SESSION['csrf_token'] ?? '';
}

/** Trả về true nếu hợp lệ, false nếu sai */
function verify_csrf(?string $token): bool {
    return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// ==== Cart helpers (dùng DB) ====
/**
 * Lấy hoặc tạo giỏ hàng gắn với session.
 * - Nếu user login: cố gắng tìm giỏ gắn user; nếu chưa có → tạo.
 * - Nếu guest: tạo giỏ với nguoi_dung_id = NULL.
 * Lưu ý: cần include 'includes/db_connect.php' trước khi dùng.
 */
function cart_id(): int {
    if (!isset($_SESSION['cart_id']) || !$_SESSION['cart_id']) {
        global $conn; // từ db_connect.php
        if (!$conn instanceof mysqli) {
            throw new RuntimeException('DB connection is not available.');
        }

        $userId = current_user_id();

        if ($userId) {
            // Thử tìm giỏ của user
            $stmt = $conn->prepare("SELECT id FROM gio_hang WHERE nguoi_dung_id = ? LIMIT 1");
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $stmt->bind_result($gid);
            if ($stmt->fetch()) {
                $_SESSION['cart_id'] = (int)$gid;
                $stmt->close();
                return (int)$gid;
            }
            $stmt->close();
        }

        // Tạo giỏ mới
        if ($userId) {
            $stmt = $conn->prepare("INSERT INTO gio_hang (nguoi_dung_id) VALUES (?)");
            $stmt->bind_param('i', $userId);
        } else {
            $stmt = $conn->prepare("INSERT INTO gio_hang (nguoi_dung_id) VALUES (NULL)");
        }
        $stmt->execute();
        $newId = (int)$conn->insert_id;
        $stmt->close();

        $_SESSION['cart_id'] = $newId;
    }
    return (int)$_SESSION['cart_id'];
}

/** Đếm tổng số lượng item trong giỏ hiện tại (sum so_luong) */
function cart_count(): int {
    global $conn;
    if (!$conn instanceof mysqli) return 0;

    $gid = cart_id();
    $stmt = $conn->prepare("SELECT COALESCE(SUM(so_luong), 0) FROM chi_tiet_gio_hang WHERE gio_hang_id = ?");
    $stmt->bind_param('i', $gid);
    $stmt->execute();
    $stmt->bind_result($cnt);
    $stmt->fetch();
    $stmt->close();
    return (int)$cnt;
}

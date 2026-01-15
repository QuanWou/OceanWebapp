<?php
// đây là sidebar dùng chung cho toàn bộ trang admin
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';
?>
<aside class="sidebar p-3 d-flex flex-column" style="width:240px;">
    <div class="mb-4">
        <h4 class="fw-bold mb-0">OCEAN</h4>
        <small class="text-secondary">Admin Panel</small>
    </div>

    <nav class="nav flex-column gap-1 mb-auto">
        <a href="dashboard.php" class="nav-link py-2 px-3 rounded">
            <i class="bi bi-speedometer2 me-2"></i> Dashboard
        </a>
        <a href="products.php" class="nav-link py-2 px-3 rounded">
            <i class="bi bi-bag me-2"></i> Sản phẩm
        </a>
        <a href="orders.php" class="nav-link py-2 px-3 rounded">
            <i class="bi bi-receipt me-2"></i> Đơn hàng
        </a>
        <a href="users.php" class="nav-link py-2 px-3 rounded">
            <i class="bi bi-people me-2"></i> Người dùng
        </a>
        <a href="settings.php" class="nav-link py-2 px-3 rounded">
            <i class="bi bi-gear me-2"></i> Cấu hình 
        </a>
    </nav>

    <div class="border-top border-secondary pt-3 mt-3 small">
        <div class="d-flex align-items-center justify-content-between">
            <span><i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($adminName ?? 'Admin'); ?></span>
        </div>
        <a href="../auth/logout.php" class="btn btn-sm btn-outline-light w-100 mt-2">
            <i class="bi bi-box-arrow-right"></i> Đăng xuất
        </a>
    </div>
</aside>

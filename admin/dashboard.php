<?php
// admin/dashboard.php

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho phép admin (vai_tro_id = 1)
if (empty($_SESSION['user_id']) || (int)($_SESSION['user_role'] ?? 0) !== 1) {
    header('Location: ../index.php?page=login&error=' . urlencode('Bạn không có quyền truy cập trang quản trị.'));
    exit;
}

$adminName = $_SESSION['user_name'] ?? 'Admin';

// ===== LẤY SỐ LIỆU THỐNG KÊ NHANH =====
$totalProducts = $totalOrders = $totalUsers = $totalRevenue = 0;

// Dữ liệu cho biểu đồ
$revLabels   = []; // ngày
$revData     = []; // doanh thu theo ngày
$statusLabels= [];// trạng thái đơn hàng
$statusData  = [];//Số lượng đơn theo trạng thái
$topProdLabels = [];//Tên sản phẩm
$topProdData   = [];//Doanh thu sản phẩm

try {
    // Tổng sản phẩm đang hoạt động
    $rs = $conn->query("SELECT COUNT(*) AS c FROM san_pham WHERE trang_thai = 1");
    $totalProducts = (int)($rs->fetch_assoc()['c'] ?? 0);
    $rs->close();

    // Tổng đơn hàng
    $rs = $conn->query("SELECT COUNT(*) AS c FROM don_hang");
    $totalOrders = (int)($rs->fetch_assoc()['c'] ?? 0);
    $rs->close();

    // Tổng người dùng
    $rs = $conn->query("SELECT COUNT(*) AS c FROM nguoi_dung");
    $totalUsers = (int)($rs->fetch_assoc()['c'] ?? 0);
    $rs->close();

    // Doanh thu (hoàn thành)
    $rs = $conn->query("
        SELECT COALESCE(SUM(tong_tien),0) AS sum
        FROM don_hang
        WHERE trang_thai IN ('hoan_thanh')
    ");
    $totalRevenue = (int)($rs->fetch_assoc()['sum'] ?? 0);
    $rs->close();

    // =====  Doanh thu 7 ngày gần nhất =====
    
function trangThaiHienThi(string $tt): string {
    return match ($tt) {
        'cho_xu_ly'  => 'Chờ xử lý',
        'dang_giao'  => 'Đang giao',
        'hoan_thanh' => 'Hoàn thành',
        default      => 'Khác',
    };
}

    $rs = $conn->query("
        SELECT DATE(ngay_tao) AS d, COALESCE(SUM(tong_tien),0) AS total
        FROM don_hang
        WHERE ngay_tao >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
          AND trang_thai IN ('hoan_thanh')
        GROUP BY DATE(ngay_tao)
        ORDER BY d ASC
    ");
    // Chuẩn hóa đủ 7 ngày (kể cả ngày không có đơn)
    $map = [];
    while ($row = $rs->fetch_assoc()) {
        $map[$row['d']] = (int)$row['total'];
    }
    $rs->close();

    for ($i = 6; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-{$i} day"));
        $revLabels[] = date('d/m', strtotime($day));
        $revData[]   = $map[$day] ?? 0;
    }

    // =====  Đơn hàng theo trạng thái =====
    $rs = $conn->query("
        SELECT trang_thai, COUNT(*) AS c
        FROM don_hang
        GROUP BY trang_thai
    ");
    while ($row = $rs->fetch_assoc()) {
    $statusLabels[] = trangThaiHienThi($row['trang_thai']);
    $statusData[]   = (int)$row['c'];
}
$rs->close();


    
    $rs = $conn->query("
      SELECT ct.ten_san_pham,
        COALESCE(SUM(ct.thanh_tien), 0) AS sum_revenue
        FROM chi_tiet_don_hang ct
        JOIN don_hang dh ON dh.id = ct.don_hang_id
        WHERE dh.trang_thai = 'hoan_thanh'
        GROUP BY ct.ten_san_pham
        ORDER BY sum_revenue DESC
        LIMIT 5;
    ");
    while ($row = $rs->fetch_assoc()) {
        $topProdLabels[] = $row['ten_san_pham'];
        $topProdData[]   = (int)$row['sum_revenue'];
    }
    $rs->close();

} catch (Throwable $e) {
    // error_log($e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - OCEAN Store</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <link rel="stylesheet" href="../assets/css/main.css">

    <style>
        body {
            min-height: 100vh;
            background-color: #f5f5f7;
        }
        .sidebar {
            min-height: 100vh;
            background: #0f172a;
            color: #e5e7eb;
        }
        .sidebar a {
            color: #cbd5f5;
            text-decoration: none;
        }
        .sidebar a.active,
        .sidebar a:hover {
            background: rgba(148, 163, 184, 0.2);
            color: #ffffff;
        }
        .stat-card {
            border-radius: 1rem;
        }
        .chart-card {
            border-radius: 1rem;
        }
        canvas {
            max-height: 320px;
        }
    </style>
</head>
<body>
<div class="d-flex">
    <!-- SIDEBAR -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <!-- MAIN CONTENT -->
    <main class="flex-grow-1">
        <!-- Topbar -->
        <header class="border-bottom bg-white px-4 py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Dashboard</h5>
                <small class="text-muted">Tổng quan hoạt động cửa hàng</small>
            </div>
            <span class="text-muted small">Xin chào, <strong><?= htmlspecialchars($adminName) ?></strong></span>
        </header>

        <div class="p-4">
            <!-- Cards tổng quan -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card stat-card shadow-sm border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small">Sản phẩm</div>
                                    <div class="fs-4 fw-semibold"><?= $totalProducts ?></div>
                                </div>
                                <span class="rounded-circle bg-primary-subtle p-2">
                                    <i class="bi bi-bag text-primary"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stat-card shadow-sm border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small">Đơn hàng</div>
                                    <div class="fs-4 fw-semibold"><?= $totalOrders ?></div>
                                </div>
                                <span class="rounded-circle bg-success-subtle p-2">
                                    <i class="bi bi-receipt text-success"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stat-card shadow-sm border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small">Người dùng</div>
                                    <div class="fs-4 fw-semibold"><?= $totalUsers ?></div>
                                </div>
                                <span class="rounded-circle bg-info-subtle p-2">
                                    <i class="bi bi-people text-info"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card stat-card shadow-sm border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="text-muted small">Doanh thu (ước tính)</div>
                                    <div class="fs-5 fw-semibold">
                                        <?= number_format($totalRevenue, 0, ',', '.') ?>₫
                                    </div>
                                </div>
                                <span class="rounded-circle bg-warning-subtle p-2">
                                    <i class="bi bi-cash-coin text-warning"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hàng biểu đồ -->
            <div class="row g-4">
                <!-- Doanh thu 7 ngày -->
                <div class="col-lg-6">
                    <div class="card chart-card shadow-sm border-0 h-100">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <i class="bi bi-graph-up-arrow me-1"></i>
                                Doanh thu 7 ngày gần nhất
                            </h6>
                        </div>
                        <div class="card-body">
                            <canvas id="chartRevenue7d"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Đơn hàng theo trạng thái -->
                <div class="col-lg-6">
                    <div class="card chart-card shadow-sm border-0 h-100">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <i class="bi bi-pie-chart me-1"></i>
                                Đơn hàng theo trạng thái
                            </h6>
                        </div>
                        <div class="card-body">
                            <canvas id="chartOrderStatus"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Top sản phẩm theo doanh thu -->
                <div class="col-12">
                    <div class="card chart-card shadow-sm border-0">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <i class="bi bi-bar-chart-line me-1"></i>
                                Top 5 sản phẩm theo doanh thu
                            </h6>
                        </div>
                        <div class="card-body">
                            <canvas id="chartTopProducts"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div> <!-- /.p-4 -->
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const revLabels   = <?= json_encode($revLabels, JSON_UNESCAPED_UNICODE) ?>;
const revData     = <?= json_encode($revData, JSON_UNESCAPED_UNICODE) ?>;
const statusLabels= <?= json_encode($statusLabels, JSON_UNESCAPED_UNICODE) ?>;
const statusData  = <?= json_encode($statusData, JSON_UNESCAPED_UNICODE) ?>;
const topProdLabels = <?= json_encode($topProdLabels, JSON_UNESCAPED_UNICODE) ?>;
const topProdData   = <?= json_encode($topProdData, JSON_UNESCAPED_UNICODE) ?>;

// Bảng màu chung
const COLORS = [
  '#4f46e5', '#22c55e', '#f59e0b', '#ef4444',
  '#06b6d4', '#a855f7', '#10b981', '#e11d48'
];

document.addEventListener('DOMContentLoaded', () => {

  /* ========= 1. DOANH THU 7 NGÀY ========= */
  new Chart(document.getElementById('chartRevenue7d'), {
    type: 'line',
    data: {
      labels: revLabels,
      datasets: [{
        label: 'Doanh thu',
        data: revData,
        borderColor: '#4f46e5',
        backgroundColor: 'rgba(79,70,229,0.25)',
        pointBackgroundColor: '#22c55e',
        pointRadius: 5,
        tension: 0.4,
        fill: true
      }]
    },
    options: {
      plugins: { legend: { display: false } },
      scales: {
        y: {
          ticks: {
            callback: v => v.toLocaleString('vi-VN') + '₫'
          }
        }
      }
    }
  });

  /* ========= 2. TRẠNG THÁI ĐƠN HÀNG ========= */
  new Chart(document.getElementById('chartOrderStatus'), {
    type: 'doughnut',
    data: {
      labels: statusLabels,
      datasets: [{
        data: statusData,
        backgroundColor: COLORS,
        borderWidth: 2
      }]
    },
    options: {
      plugins: { legend: { position: 'bottom' } },
      cutout: '65%'
    }
  });

  /* ========= 3. TOP SẢN PHẨM ========= */
  new Chart(document.getElementById('chartTopProducts'), {
    type: 'bar',
    data: {
      labels: topProdLabels,
      datasets: [{
        label: 'Doanh thu',
        data: topProdData,
        backgroundColor: topProdLabels.map((_, i) => COLORS[i % COLORS.length]),
        borderRadius: 10
      }]
    },
    options: {
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: ctx => ctx.parsed.y.toLocaleString('vi-VN') + '₫'
          }
        }
      },
      scales: {
        y: {
          ticks: {
            callback: v => v.toLocaleString('vi-VN') + '₫'
          }
        }
      }
    }
  });

});
</script>

</body>
</html>

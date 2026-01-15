<?php
// admin/users.php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Chỉ cho admin (vai_tro_id = 1)
if (empty($_SESSION['user_id']) || (int)($_SESSION['user_role'] ?? 0) !== 1) {
    header('Location: ../index.php?page=login&error=' . urlencode('Bạn không có quyền truy cập trang quản trị.'));
    exit;
}

$adminId   = (int)($_SESSION['user_id'] ?? 0);
$adminName = $_SESSION['user_name'] ?? 'Admin';

$msg   = $_GET['msg']   ?? '';
$error = $_GET['error'] ?? '';

// ====== XỬ LÝ POST: KHÓA/MỞ + XÓA TÀI KHOẢN ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $uid = (int)$_POST['user_id'];
    $tok = $_POST['csrf_token'] ?? '';

    if ($uid <= 0 || !verify_csrf($tok)) {
        header('Location: users.php?error=' . urlencode('Yêu cầu không hợp lệ, vui lòng thử lại.'));
        exit;
    }

    // Không cho thao tác trên chính mình khi xóa / khóa
    if ($uid === $adminId) {
        header('Location: users.php?error=' . urlencode('Bạn không thể thao tác trên tài khoản đang đăng nhập.'));
        exit;
    }

    // Lấy info user để check vai trò
    $stmt = $conn->prepare("SELECT vai_tro_id, trang_thai FROM nguoi_dung WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $stmt->bind_result($roleUser, $curStatus);
    if (!$stmt->fetch()) {
        $stmt->close();
        header('Location: users.php?error=' . urlencode('Không tìm thấy tài khoản.'));
        exit;
    }
    $stmt->close();

    // Không cho xóa/khóa admin khác (vai_tro_id = 1)
    if ((int)$roleUser === 1) {
        header('Location: users.php?error=' . urlencode('Không thể thao tác trên tài khoản quản trị.'));
        exit;
    }

    // Toggle trạng thái
    if (isset($_POST['toggle_status'])) {
        $newStatus = $curStatus ? 0 : 1;
        $stmt2 = $conn->prepare("UPDATE nguoi_dung SET trang_thai = ? WHERE id = ?");
        $stmt2->bind_param("ii", $newStatus, $uid);
        $stmt2->execute();
        $stmt2->close();

        $txt = $newStatus ? 'đã mở khóa tài khoản.' : 'đã khóa tài khoản.';
        header('Location: users.php?msg=' . urlencode($txt));
        exit;
    }

    // Xóa tài khoản
    if (isset($_POST['delete_user'])) {
        // Nếu có bảng con ràng buộc FK (don_hang, v.v.) thì hoặc:
        //  - ON DELETE CASCADE
        //  - hoặc cần xử lý xóa/ẩn dữ liệu con trước
        // Ở đây demo xóa trực tiếp
        $stmt2 = $conn->prepare("DELETE FROM nguoi_dung WHERE id = ?");
        $stmt2->bind_param("i", $uid);
        $stmt2->execute();
        $stmt2->close();

        header('Location: users.php?msg=' . urlencode('Đã xóa tài khoản.'));
        exit;
    }

    header('Location: users.php');
    exit;
}

// ====== FILTER & PHÂN TRANG ======
$q        = trim($_GET['q'] ?? '');
$roleId   = (int)($_GET['role'] ?? 0);
$status   = $_GET['status'] ?? ''; // '', '1', '0'
$page     = max(1, (int)($_GET['p'] ?? 1));
$pageSize = 20;
$offset   = ($page - 1) * $pageSize;

$where  = "WHERE 1=1";
$params = [];
$types  = "";

if ($q !== '') {
    $like = "%$q%";
    $where  .= " AND (u.email LIKE ? OR u.ho_ten LIKE ? OR u.so_dien_thoai LIKE ?)";
    $params = array_merge($params, [$like, $like, $like]);
    $types .= "sss";
}
if ($roleId > 0) {
    $where  .= " AND u.vai_tro_id = ?";
    $params[] = $roleId;
    $types   .= "i";
}
if ($status === '1' || $status === '0') {
    $where  .= " AND u.trang_thai = ?";
    $params[] = (int)$status;
    $types   .= "i";
}

// Lấy danh sách vai trò cho filter
$roles = [];
$rRes = $conn->query("SELECT id, ten_vai_tro FROM vai_tro ORDER BY id ASC");
while ($rRes && $row = $rRes->fetch_assoc()) {
    $roles[] = $row;
}
if ($rRes) $rRes->close();

// Đếm tổng
$sqlCount = "
  SELECT COUNT(*)
  FROM nguoi_dung u
  LEFT JOIN vai_tro v ON v.id = u.vai_tro_id
  $where
";
$stmtCount = $conn->prepare($sqlCount);
if ($types !== "") $stmtCount->bind_param($types, ...$params);
$stmtCount->execute();
$stmtCount->bind_result($totalRows);
$stmtCount->fetch();
$stmtCount->close();

$totalPages = max(1, (int)ceil($totalRows / $pageSize));

// Lấy data
$sql = "
  SELECT u.id, u.email, u.ho_ten, u.so_dien_thoai, u.trang_thai, u.ngay_tao,
         u.vai_tro_id, v.ten_vai_tro
  FROM nguoi_dung u
  LEFT JOIN vai_tro v ON v.id = u.vai_tro_id
  $where
  ORDER BY u.id DESC
  LIMIT ? OFFSET ?
";
$stmt = $conn->prepare($sql);
if ($types !== "") {
    $typesFull  = $types . "ii";
    $paramsFull = array_merge($params, [$pageSize, $offset]);
    $stmt->bind_param($typesFull, ...$paramsFull);
} else {
    $stmt->bind_param("ii", $pageSize, $offset);
}
$stmt->execute();
$res   = $stmt->get_result();
$users = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function badgeStatus($st) {
    return $st
        ? '<span class="badge bg-success">Hoạt động</span>'
        : '<span class="badge bg-secondary">Khóa</span>';
}

function buildUrlUsers(array $override = []): string {
    $params = $_GET;
    foreach ($override as $k => $v) {
        if ($v === null) unset($params[$k]); else $params[$k] = $v;
    }
    return 'users.php?' . http_build_query($params);
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
  <meta charset="UTF-8">
  <title>Người dùng - OCEAN Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/main.css">
  <style>
    body { min-height: 100vh; background:#f5f5f7; }
    .sidebar { min-height:100vh; background:#0f172a; color:#e5e7eb; }
    .sidebar a { color:#cbd5f5; text-decoration:none; }
    .sidebar a.active, .sidebar a:hover { background:rgba(148,163,184,.2); color:#fff; }
  </style>
</head>
<body>
<div class="d-flex">
  <!-- SIDEBAR -->
  <?php require_once __DIR__ . '/sidebar.php'; ?>
      

  <!-- MAIN -->
  <main class="flex-grow-1">
    <header class="border-bottom bg-white px-4 py-3 d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Người dùng</h5>
    </header>

    <div class="p-4">

      <?php if ($msg): ?>
        <div class="alert alert-success alert-dismissible fade show">
          <?= htmlspecialchars($msg) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
          <?= htmlspecialchars($error) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      <?php endif; ?>

      <!-- Bộ lọc -->
      <form class="row g-2 mb-3" method="get">
        <div class="col-md-4">
          <input type="text" class="form-control" name="q"
                 placeholder="Tìm theo tên, email, SĐT..."
                 value="<?= htmlspecialchars($q) ?>">
        </div>
        <div class="col-md-3">
          <select name="role" class="form-select">
            <option value="0">-- Tất cả vai trò --</option>
            <?php foreach ($roles as $r): ?>
              <option value="<?= (int)$r['id'] ?>" <?= $roleId===(int)$r['id'] ? 'selected':'' ?>>
                <?= htmlspecialchars($r['ten_vai_tro']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <select name="status" class="form-select">
            <option value="">-- Tất cả trạng thái --</option>
            <option value="1" <?= $status==='1'?'selected':'' ?>>Hoạt động</option>
            <option value="0" <?= $status==='0'?'selected':'' ?>>Khóa</option>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button class="btn btn-primary flex-grow-1"><i class="bi bi-search"></i></button>
          <a href="users.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-clockwise"></i>
          </a>
        </div>
      </form>

      <!-- Bảng -->
      <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th style="width:5%">ID</th>
                  <th style="width:22%">Họ tên</th>
                  <th style="width:23%">Email</th>
                  <th style="width:14%">Vai trò</th>
                  <th style="width:14%">SĐT</th>
                  <th style="width:10%">Trạng thái</th>
                  <th class="text-end" style="width:12%">Hành động</th>
                </tr>
              </thead>
              <tbody>
              <?php if ($users): ?>
                <?php foreach ($users as $u): 
                  $uid      = (int)$u['id'];
                  $isAdmin  = (int)($u['vai_tro_id'] ?? 0) === 1;
                  $isSelf   = $uid === $adminId;
                  $canEdit  = !$isSelf;
                  $canToggle= !$isSelf && !$isAdmin;
                  $canDelete= !$isSelf && !$isAdmin;
                ?>
                  <tr>
                    <td>#<?= $uid ?></td>
                    <td><?= htmlspecialchars($u['ho_ten'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['ten_vai_tro'] ?? '—') ?></td>
                    <td><?= htmlspecialchars($u['so_dien_thoai'] ?? '—') ?></td>
                    <td><?= badgeStatus((int)$u['trang_thai']) ?></td>
                    <td class="text-end">
  <div class="d-flex justify-content-end gap-2">
    <!-- Sửa -->
    <a href="users-edit.php?id=<?= $uid ?>"
       class="btn btn-sm btn-icon btn-icon-edit <?= $canEdit ? '' : 'disabled' ?>"
       <?= $canEdit ? '' : 'tabindex="-1" aria-disabled="true"' ?>
       title="Sửa tài khoản">
      <i class="bi bi-pencil"></i>
    </a>

    <!-- Khóa / Mở khóa -->
    <form method="post"
          class="d-inline"
          onsubmit="return confirm('Bạn chắc chắn muốn đổi trạng thái tài khoản này?');">
      <input type="hidden" name="user_id" value="<?= $uid ?>">
      <input type="hidden" name="toggle_status" value="1">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

      <?php $isActive = (int)$u['trang_thai']; ?>
      <button type="submit"
              class="btn btn-sm btn-icon <?= $isActive ? 'btn-icon-lock' : 'btn-icon-unlock' ?>"
              <?= $canToggle ? '' : 'disabled' ?>
              title="<?= $isActive ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?>">
        <i class="bi bi-<?= $isActive ? 'lock' : 'unlock' ?>"></i>
      </button>
    </form>

    <!-- Xóa -->
    <form method="post"
          class="d-inline"
          onsubmit="return confirm('Xóa vĩnh viễn tài khoản này? Hành động không thể hoàn tác!');">
      <input type="hidden" name="user_id" value="<?= $uid ?>">
      <input type="hidden" name="delete_user" value="1">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <button type="submit"
              class="btn btn-sm btn-icon btn-icon-trash"
              <?= $canDelete ? '' : 'disabled' ?>
              title="Xóa tài khoản">
        <i class="bi bi-trash"></i>
      </button>
    </form>
  </div>
</td>

                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="7" class="text-center text-muted py-4">
                    Không tìm thấy người dùng phù hợp.
                  </td>
                </tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <?php if ($totalPages > 1): ?>
          <div class="card-footer bg-white border-0">
            <nav>
              <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $page<=1?'disabled':'' ?>">
                  <a class="page-link" href="<?= buildUrlUsers(['p'=>max(1,$page-1)]) ?>">&laquo;</a>
                </li>
                <?php
                  $start = max(1, $page-2);
                  $end   = min($totalPages, $page+2);
                  for ($i=$start; $i<=$end; $i++):
                ?>
                  <li class="page-item <?= $i==$page?'active':'' ?>">
                    <a class="page-link" href="<?= buildUrlUsers(['p'=>$i]) ?>"><?= $i ?></a>
                  </li>
                <?php endfor; ?>
                <li class="page-item <?= $page>=$totalPages?'disabled':'' ?>">
                  <a class="page-link" href="<?= buildUrlUsers(['p'=>min($totalPages,$page+1)]) ?>">&raquo;</a>
                </li>
              </ul>
            </nav>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

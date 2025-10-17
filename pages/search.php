<?php
if (!defined('LAYOUT_INCLUDED')) {
  header('Location: ../index.php?page=home');
  exit;
}
include 'config.php';

$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';

$sql = "SELECT * FROM products WHERE name LIKE ? OR description LIKE ?";
$stmt = $conn->prepare($sql);
$searchTerm = "%$keyword%";
$stmt->bind_param("ss", $searchTerm, $searchTerm);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Kết quả tìm kiếm - OCEAN Store</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
  <!-- Header -->
  <nav class="navbar navbar-expand-lg bg-body sticky-top shadow-sm">
    <div class="container">
      <a class="navbar-brand fw-bold" href="index.html">OCEAN</a>
      <form class="d-flex ms-auto" action="search.php" method="GET">
        <input class="form-control me-2" type="search" placeholder="Tìm sản phẩm..." name="q" value="<?= htmlspecialchars($keyword) ?>">
        <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
      </form>
    </div>
  </nav>

  <!-- Kết quả -->
  <main class="container py-5">
    <h3 class="mb-4">Kết quả tìm kiếm cho: <span class="text-primary">"<?= htmlspecialchars($keyword) ?>"</span></h3>

    <div class="row g-4">
      <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <div class="col-6 col-md-4 col-lg-3">
            <div class="card h-100 rounded-4">
              <div class="ratio ratio-1x1 rounded-4 overflow-hidden">
                <img src="<?= $row['image'] ?>" class="object-cover" alt="<?= $row['name'] ?>">
              </div>
              <div class="card-body">
                <h6 class="card-title text-truncate"><?= $row['name'] ?></h6>
                <p class="price mb-1"><?= number_format($row['price'], 0, ',', '.') ?>₫</p>
              </div>
            </div>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <p>Không tìm thấy sản phẩm nào phù hợp.</p>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>

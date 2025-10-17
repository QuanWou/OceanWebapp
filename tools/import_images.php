<?php
// tools/import_images.php
// Mở: http://localhost/du-an/tools/import_images.php

ini_set('max_execution_time', 300);
ini_set('memory_limit', '512M');

require_once __DIR__ . '/../includes/db_connect.php';

$baseDir = realpath(__DIR__ . '/../assets/img');
if (!$baseDir || !is_dir($baseDir)) {
  http_response_code(500);
  exit('Không tìm thấy thư mục assets/img');
}

$allowExt = ['jpg','jpeg','png','webp','svg','gif'];

function guessType(string $fname): string {
  $f = strtolower($fname);

  // banner/hero/slide/cover + một số tên ảnh anh01~anh05
  if (preg_match('/(banner|hero|slide|cover|anh0?1|anh0?2|anh0?3|anh0?4|anh0?5)/i', $f)) {
    return 'banner';
  }
  // mạng xã hội
  if (preg_match('/(facebook|instagram|tiktok|youtube)/i', $f)) {
    return 'social';
  }
  // icon/thanh toán
  if (preg_match('/(icon|paypal|visa|master|jcb|mb|card|bank)/i', $f)) {
    return 'payment';
  }
  // còn lại: product nếu là pattern anhNN.jpg, v.v.
  if (preg_match('/anh\d+\.(jpg|jpeg|png|webp|gif)$/i', $f)) {
    return 'product';
  }
  return 'other';
}

function getImageMeta(string $path, string $ext): array {
  $w = $h = $size = null;
  if (is_file($path)) {
    $size = filesize($path);
    if ($size === false) $size = null;
    if ($ext !== 'svg') {
      $info = @getimagesize($path);
      if (is_array($info)) { $w = $info[0] ?? null; $h = $info[1] ?? null; }
    }
  }
  return [$w, $h, $size];
}

$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($baseDir));

$sql = "
  INSERT INTO media_anh
    (ten_file, duong_dan, loai, alt_text, kich_thuoc_w, kich_thuoc_h, dung_luong_b, checksum_md5)
  VALUES (?,?,?,?,?,?,?,?)
  ON DUPLICATE KEY UPDATE
    loai=VALUES(loai),
    alt_text=VALUES(alt_text),
    kich_thuoc_w=VALUES(kich_thuoc_w),
    kich_thuoc_h=VALUES(kich_thuoc_h),
    dung_luong_b=VALUES(dung_luong_b),
    checksum_md5=VALUES(checksum_md5)
";
$stmt = $conn->prepare($sql);

$ins = $upd = $skip = 0;

foreach ($rii as $file) {
  if ($file->isDir()) continue;
  $pathAbs = $file->getPathname();
  $ext = strtolower(pathinfo($pathAbs, PATHINFO_EXTENSION));
  if (!in_array($ext, $allowExt, true)) { $skip++; continue; }

  // tạo đường dẫn tương đối từ webroot: assets/img/...
  $rel = 'assets/img/' . ltrim(str_replace($baseDir, '', $pathAbs), DIRECTORY_SEPARATOR);
  $rel = str_replace(DIRECTORY_SEPARATOR, '/', $rel);

  $fname = basename($pathAbs);
  $loai  = guessType($fname);
  [$w,$h,$size] = getImageMeta($pathAbs, $ext);
  $md5   = @md5_file($pathAbs) ?: null;
  $alt   = pathinfo($fname, PATHINFO_FILENAME);

  $stmt->bind_param('ssssiiis', $fname, $rel, $loai, $alt, $w, $h, $size, $md5);
  if ($stmt->execute()) {
    // affected_rows: 1 = insert, 2 = update (ON DUPLICATE)
    if ($stmt->affected_rows === 1) $ins++;
    else $upd++;
  } else {
    $skip++;
  }
}
$stmt->close();

/* Seed 3 banner đầu (nếu có ảnh loại banner) */
function upsertBanner(mysqli $conn, int $order, string $title, string $desc) {
  $sql = "
    INSERT INTO carousel_banner (tieu_de, mo_ta, anh, nut_text, nut_url, thu_tu, hoat_dong)
    SELECT ?, ?, m.duong_dan, 'Xem ngay', 'index.php?page=products', ?, 1
    FROM media_anh m
    WHERE m.loai='banner'
    ORDER BY m.id ASC
    LIMIT 1 OFFSET ?
    ON DUPLICATE KEY UPDATE
      tieu_de=VALUES(tieu_de),
      mo_ta=VALUES(mo_ta),
      anh=VALUES(anh),
      nut_text=VALUES(nut_text),
      nut_url=VALUES(nut_url),
      hoat_dong=VALUES(hoat_dong)
  ";
  $st = $conn->prepare($sql);
  $st->bind_param('ssii', $title, $desc, $order, $order);
  $st->execute();
  $st->close();
}
upsertBanner($conn, 0, 'Bộ sưu tập mới', 'Phong cách tối giản, chất liệu thoáng mát.');
upsertBanner($conn, 1, 'Sale cuối tuần', 'Giảm đến 50% một số mặt hàng.');
upsertBanner($conn, 2, 'Sản phẩm hot', 'Khám phá những mẫu đang được yêu thích nhất.');

echo "<pre>Đã chèn: $ins | Cập nhật: $upd | Bỏ qua: $skip</pre>";

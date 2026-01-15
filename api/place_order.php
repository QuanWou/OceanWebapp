<?php
// api/place_order.php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db_connect.php';

// Bật STRICT: lỗi MySQL sẽ ném Exception
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/** Ghi log debug ra file (tuỳ chọn) */
function logd(string $msg): void {
    @file_put_contents(
        __DIR__ . '/order_debug.log',
        '[' . date('Y-m-d H:i:s') . '] ' . $msg . PHP_EOL,
        FILE_APPEND
    );
}

try {
    /* ================== 1. ĐỌC & KIỂM TRA PAYLOAD ================== */
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    logd('RAW: ' . $raw);

    $customer = $data['customer']       ?? [];
    $items    = $data['items']          ?? [];
    $amounts  = $data['amounts']        ?? []; // chỉ dùng để so sánh / log
    $payment  = $data['payment_method'] ?? 'COD';

    if (!is_array($items) || !count($items)) {
        throw new Exception('Giỏ hàng rỗng');
    }

    $fullname = trim($customer['fullname'] ?? '');
    $phone    = trim($customer['phone']    ?? '');
    $address  = trim($customer['address']  ?? '');
    $note     = trim($customer['note']     ?? '');

    if ($fullname === '' || $phone === '' || $address === '') {
        throw new Exception('Thiếu thông tin giao hàng');
    }

    /* ================== 2. TÍNH LẠI GIÁ Ở SERVER DỰA VÀO DB ================== */

    // Lấy giá theo biến thể
    $stmtVar = $conn->prepare("
        SELECT bt.id,
               bt.san_pham_id,
               bt.gia,
               bt.ma_sku,
               bt.mau_sac,
               bt.kich_thuoc,
               sp.ten_san_pham
        FROM bien_the_san_pham bt
        JOIN san_pham sp ON sp.id = bt.san_pham_id
        WHERE bt.id = ?
          AND sp.id = ?
          AND sp.trang_thai = 1
          AND bt.trang_thai = 1
        LIMIT 1
    ");

    // Không có variant_id: lấy giá thấp nhất từ view
    $stmtProd = $conn->prepare("
        SELECT sp.id,
               sp.ten_san_pham,
               v.gia_thap_nhat
        FROM san_pham sp
        JOIN v_san_pham_min_price_img v ON v.id = sp.id
        WHERE sp.id = ?
          AND sp.trang_thai = 1
        LIMIT 1
    ");

    // ====== Chuẩn bị xử lý tồn kho ======
    $WAREHOUSE_ID = 1;  // nếu sau này có nhiều kho thì đổi biến này

    // tồn theo biến thể
    $stmtStockVarSelect = $conn->prepare("
        SELECT so_luong
        FROM ton_kho
        WHERE kho_id = ? AND bien_the_id = ?
        LIMIT 1
    ");

    $stmtStockVarUpdate = $conn->prepare("
        UPDATE ton_kho
        SET so_luong = so_luong - ?
        WHERE kho_id = ? AND bien_the_id = ?
    ");

    // fallback: tìm một biến thể bất kỳ của sản phẩm trong kho này
    $stmtStockByProduct = $conn->prepare("
        SELECT tk.bien_the_id, tk.so_luong
        FROM bien_the_san_pham bt
        JOIN ton_kho tk ON tk.bien_the_id = bt.id
        WHERE bt.san_pham_id = ? AND tk.kho_id = ?
        ORDER BY tk.so_luong DESC
        LIMIT 1
    ");

    $computedSubtotal = 0;
    $serverItems      = []; // mảng sạch để insert chi_tiet_don_hang

    foreach ($items as $idx => $it) {
        $pid        = (int)($it['product_id'] ?? 0);
        $vid        = (int)($it['variant_id'] ?? 0);
        $qty        = max(1, (int)($it['qty'] ?? $it['quantity'] ?? 1));
        $imgInput   = trim((string)($it['image'] ?? ''));
        $clientPrice= (int)($it['price'] ?? 0); // chỉ để log

        if ($pid <= 0 || $qty <= 0) {
            throw new Exception("Item #{$idx} không hợp lệ (pid/qty)");
        }

        $unitPrice = 0;
        $name      = '';

        if ($vid > 0) {
            // Có biến thể: lấy giá theo biến thể
            $stmtVar->bind_param('ii', $vid, $pid);
            $stmtVar->execute();
            $row = $stmtVar->get_result()->fetch_assoc();
            if (!$row) {
                throw new Exception("Biến thể #{$vid} của sản phẩm #{$pid} không hợp lệ hoặc đã ngừng kinh doanh.");
            }
            $unitPrice = (int)$row['gia'];
            $name      = $row['ten_san_pham'] . ' - ' . trim(($row['mau_sac'] ?? '') . ' ' . ($row['kich_thuoc'] ?? ''));
        } else {
            // Không có biến thể: lấy giá thấp nhất của sản phẩm
            $stmtProd->bind_param('i', $pid);
            $stmtProd->execute();
            $row = $stmtProd->get_result()->fetch_assoc();
            if (!$row) {
                throw new Exception("Sản phẩm #{$pid} không tồn tại hoặc đã ngừng kinh doanh.");
            }
            $unitPrice = (int)$row['gia_thap_nhat'];
            $name      = $row['ten_san_pham'];
        }

        if ($unitPrice <= 0) {
            throw new Exception("Giá sản phẩm #{$pid} không hợp lệ trong CSDL.");
        }

        $lineTotal         = $unitPrice * $qty;
        $computedSubtotal += $lineTotal;

        // Chuẩn hoá ảnh
        $image = $imgInput !== '' ? preg_replace('#^/?assets/#', 'assets/', $imgInput) : '';

        $serverItems[] = [
            'product_id' => $pid,
            'variant_id' => $vid,
            'name'       => $name,
            'qty'        => $qty,
            'price'      => $unitPrice,
            'line'       => $lineTotal,
            'image'      => $image,
        ];

        if ($clientPrice && $clientPrice != $unitPrice) {
            logd("PRICE mismatch item#{$idx} pid={$pid} vid={$vid}: client={$clientPrice}, db={$unitPrice}");
        }
    }

    if ($computedSubtotal <= 0) {
        throw new Exception('Giá trị đơn hàng không hợp lệ');
    }

    // Rule ship: >= 500k free ship, dưới thì 30k
    $computedShipping = ($computedSubtotal >= 500000) ? 0 : 30000;
    $computedTotal    = $computedSubtotal + $computedShipping;

    // So sánh với client (chỉ để log)
    $clientTotal = (int)($amounts['total'] ?? 0);
    if ($clientTotal && $clientTotal !== $computedTotal) {
        logd("TOTAL mismatch: client={$clientTotal}, server={$computedTotal}");
    }

    /* ================== 3. CHUẨN BỊ THÔNG TIN ĐƠN HÀNG ================== */
    $userId    = $_SESSION['user_id'] ?? null; // có thể null
    $orderCode = 'OD' . date('ymdHis') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    $addrJson = json_encode([
        'fullname' => $fullname,
        'phone'    => $phone,
        'address'  => $address,
        'note'     => $note,
        'payment'  => $payment,
        'shipping' => $computedShipping,
    ], JSON_UNESCAPED_UNICODE);

    /* ================== 4. BẮT ĐẦU TRANSACTION ================== */
    $conn->begin_transaction();

    /* ================== 5. INSERT don_hang ================== */
    $sqlOrder = "
        INSERT INTO don_hang
            (ma_don_hang, nguoi_dung_id, trang_thai, tong_tien,
             dia_chi_giao, dia_chi_thanh_toan, ngay_tao)
        VALUES (?, ?, 'cho_xu_ly', ?, ?, ?, NOW())
    ";

    $stmtOrder = $conn->prepare($sqlOrder);
    $uid       = $userId ? (int)$userId : null;

    $stmtOrder->bind_param(
        'siiss',
        $orderCode,
        $uid,
        $computedTotal,
        $addrJson,
        $addrJson
    );
    $stmtOrder->execute();
    $orderId = $conn->insert_id;
    $stmtOrder->close();

    logd("Inserted don_hang id={$orderId} code={$orderCode} total={$computedTotal}");

    /* ================== 6. INSERT chi_tiet_don_hang + TRỪ TỒN KHO ================== */
    $sqlItem = "
        INSERT INTO chi_tiet_don_hang
            (don_hang_id, san_pham_id, bien_the_id,
             ten_san_pham, so_luong, don_gia, thanh_tien, anh)
        VALUES (?,?,?,?,?,?,?,?)
    ";
    $stmtItem = $conn->prepare($sqlItem);

    foreach ($serverItems as $i => $it) {
        $pid   = $it['product_id'];
        $vid   = $it['variant_id'];
        $name  = $it['name'];
        $price = $it['price'];
        $qty   = $it['qty'];
        $line  = $it['line'];
        $image = $it['image'];

        // ===== TRỪ TỒN KHO =====
        if ($qty > 0) {
            if ($vid > 0) {
                // Có variant_id: trừ theo biến thể
                $stmtStockVarSelect->bind_param('ii', $WAREHOUSE_ID, $vid);
                $stmtStockVarSelect->execute();
                $stmtStockVarSelect->bind_result($currentStock);
                if (!$stmtStockVarSelect->fetch()) {
                    throw new Exception("Không tìm thấy tồn kho cho biến thể #{$vid}");
                }
                $stmtStockVarSelect->free_result();

                if ((int)$currentStock < $qty) {
                    throw new Exception("Không đủ tồn kho cho biến thể #{$vid} (còn {$currentStock}, cần {$qty}).");
                }

                $stmtStockVarUpdate->bind_param('iii', $qty, $WAREHOUSE_ID, $vid);
                $stmtStockVarUpdate->execute();
            } else {
                // KHÔNG có variant_id: tìm 1 biến thể bất kỳ của sản phẩm này trong kho rồi trừ
                $stmtStockByProduct->bind_param('ii', $pid, $WAREHOUSE_ID);
                $stmtStockByProduct->execute();
                $stmtStockByProduct->bind_result($foundVariantId, $currentStock);

                if (!$stmtStockByProduct->fetch()) {
                    // Không có dòng tồn nào cho sản phẩm -> chỉ log, không huỷ đơn
                    logd("WARN: không tìm thấy tồn kho cho product {$pid}, bỏ qua trừ tồn.");
                } else {
                    $stmtStockByProduct->free_result();

                    if ((int)$currentStock < $qty) {
                        throw new Exception(
                            "Không đủ tồn kho cho product {$pid} (còn {$currentStock}, cần {$qty})."
                        );
                    }

                    // Trừ tồn theo biến thể tìm được
                    $stmtStockVarUpdate->bind_param('iii', $qty, $WAREHOUSE_ID, $foundVariantId);
                    $stmtStockVarUpdate->execute();

                    // Đồng bộ lại variant_id cho chi tiết đơn
                    $vid = $foundVariantId;
                }
            }
        }

        // ===== INSERT CHI TIẾT ĐƠN =====
        $stmtItem->bind_param(
            'iiisiiis',
            $orderId,
            $pid,
            $vid,
            $name,
            $qty,
            $price,
            $line,
            $image
        );
        $stmtItem->execute();
    }

    $stmtItem->close();
    $stmtVar->close();
    $stmtProd->close();
    $stmtStockVarSelect->close();
    $stmtStockVarUpdate->close();
    $stmtStockByProduct->close();

    /* ================== 7. COMMIT & TRẢ KẾT QUẢ ================== */
    $conn->commit();

    $stmtChk = $conn->prepare("
        SELECT id, ma_don_hang, tong_tien
        FROM don_hang
        WHERE id = ?
        LIMIT 1
    ");
    $stmtChk->bind_param('i', $orderId);
    $stmtChk->execute();
    $row = $stmtChk->get_result()->fetch_assoc();
    $stmtChk->close();

    logd('VERIFY: ' . json_encode($row, JSON_UNESCAPED_UNICODE));

    echo json_encode([
        'ok'         => true,
        'order_id'   => (int)$orderId,
        'order_code' => $orderCode,
        'verify'     => $row ?: null,
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    try { $conn->rollback(); } catch (Throwable $x) {}
    logd('ERROR: ' . $e->getMessage());

    echo json_encode([
        'ok'    => false,
        'error' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}

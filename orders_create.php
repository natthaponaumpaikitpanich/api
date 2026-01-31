<?php
require_once 'config/db.php';
require_once 'config/cors.php';

$data = json_decode(file_get_contents("php://input"), true);
$userId = 3; // TODO: ดึงจาก Session
$items = $data['items'] ?? [];
$paymentMethod = $data['payment_method'] ?? 'cod'; // default เป็น cod

if (empty($items)) {
    echo json_encode(['success' => false, 'error' => 'ตะกร้าสินค้าว่างเปล่า']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. คำนวณราคารวมจริงจาก Database
    $total = 0;
    foreach ($items as $i) {
        $st = $pdo->prepare("SELECT price FROM products WHERE id = ?");
        $st->execute([$i['product_id']]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) $total += $row['price'] * $i['qty'];
    }

    // 2. สร้าง Order
    $stmt = $pdo->prepare("INSERT INTO orders (customer_id, total_price, status, payment_status, pickup_date, address) VALUES (?, ?, 'pending', 'unpaid', NOW(), 'ที่อยู่ลูกค้า')");
    $stmt->execute([$userId, $total]);
    $orderId = $pdo->lastInsertId();

    // 3. เพิ่มรายการสินค้า
    foreach ($items as $i) {
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) SELECT ?, id, ?, price FROM products WHERE id = ?");
        $stmt->execute([$orderId, $i['qty'], $i['product_id']]);
    }

    // 4. สร้างบันทึกในตาราง payments รอไว้
    $stmt = $pdo->prepare("INSERT INTO payments (order_id, method, amount, status) VALUES (?, ?, ?, 'pending')");
    $stmt->execute([$orderId, $paymentMethod, $total]);

    $pdo->commit();
    echo json_encode(['success' => true, 'order_id' => $orderId]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
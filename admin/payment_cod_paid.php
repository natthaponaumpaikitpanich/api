<?php
require_once '../config/db.php';
require_once '../config/cors.php';

$data = json_decode(file_get_contents("php://input"), true);
$orderId = $data['order_id'] ?? null;

if (!$orderId) {
    echo json_encode(['success' => false, 'error' => 'Missing Order ID']);
    exit;
}

try {
    $pdo->beginTransaction();

    // อัปเดตทั้งสองตารางที่มีวิธีจ่ายเป็น cod
    $pdo->prepare("UPDATE payments SET status = 'paid' WHERE order_id = ? AND method = 'cod'")->execute([$orderId]);
    $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?")->execute([$orderId]);

    $pdo->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
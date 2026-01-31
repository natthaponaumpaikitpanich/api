<?php
require_once '../config/db.php';
require_once '../config/cors.php';

$data = json_decode(file_get_contents("php://input"), true);
$paymentId = $data['payment_id'] ?? null;

if (!$paymentId) {
    echo json_encode(['success' => false, 'error' => 'Missing Payment ID']);
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. ดึง order_id ออกมาก่อน
    $stmt = $pdo->prepare("SELECT order_id FROM payments WHERE id = ?");
    $stmt->execute([$paymentId]);
    $pay = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($pay) {
        // 2. อัปเดตสถานะการจ่ายเงิน
        $pdo->prepare("UPDATE payments SET status = 'paid' WHERE id = ?")->execute([$paymentId]);
        $pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?")->execute([$pay['order_id']]);
        
        $pdo->commit();
        echo json_encode(['success' => true]);
    } else {
        throw new Exception("ไม่พบข้อมูลการชำระเงิน");
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
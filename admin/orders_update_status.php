<?php
// ปิดการพ่น Error ออกหน้าจอชั่วคราวเพื่อให้ JSON ไม่พัง
ini_set('display_errors', 0); 
error_reporting(E_ALL);

require_once '../config/db.php';
require_once '../config/cors.php';

header("Content-Type: application/json; charset=UTF-8");

// --- จุดเช็คสำคัญ: เลือกตัวแปรที่ใช้เชื่อมต่อ DB ให้ถูกตัว ---
// ลองดูใน db.php ว่าคุณใช้ชื่อไหน ถ้าไม่แน่ใจ ใช้ Logic นี้เลือกครับ
$db = isset($pdo) ? $pdo : (isset($conn) ? $conn : null);

if (!$db) {
    echo json_encode(['success' => false, 'error' => 'Database connection variable not found ($pdo or $conn)']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$orderId = $data['order_id'] ?? null;

if (!$orderId) {
    echo json_encode(['success'=>false,'error'=>'ไม่พบ Order ID ในคำขอ']);
    exit;
}

try {
    // 1. ดึงสถานะปัจจุบัน
    $stmt = $db->prepare("SELECT status FROM orders WHERE id=?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo json_encode(['success'=>false,'error'=>'ไม่พบออเดอร์ ID: ' . $orderId]);
        exit;
    }

    $flow = [
        'pending'   => 'accepted',
        'accepted'  => 'picked_up',
        'picked_up' => 'washing',
        'washing'   => 'ready',
        'ready'     => 'delivered'
    ];

    $newStatus = $flow[$order['status']] ?? null;

    if (!$newStatus) {
        echo json_encode(['success'=>false,'error'=>'ออเดอร์นี้สิ้นสุดขั้นตอนแล้ว']);
        exit;
    }

    // 2. อัปเดตสถานะ
    $update = $db->prepare("UPDATE orders SET status=? WHERE id=?");
    $update->execute([$newStatus, $orderId]);

    echo json_encode([
        'success' => true,
        'new_status' => $newStatus
    ]);

} catch (PDOException $e) {
    echo json_encode(['success'=>false,'error' => 'Database error: ' . $e->getMessage()]);
}
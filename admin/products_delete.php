<?php
// 1. ปิดการรายงาน Error ออกหน้าจอเพื่อไม่ให้ JSON พัง
ini_set('display_errors', 0); 
error_reporting(0);

require_once '../config/db.php';
require_once '../config/cors.php';

header("Content-Type: application/json; charset=UTF-8");

try {
    // 2. ตรวจสอบตัวแปรเชื่อมต่อ DB (เช็คทั้ง $pdo และ $conn)
    $db = $pdo ?? $conn ?? null;

    if (!$db) {
        throw new Exception("ไม่พบตัวแปรการเชื่อมต่อฐานข้อมูล ($pdo หรือ $conn) ใน db.php");
    }

    // 3. รับค่า ID
    $id = $_REQUEST['id'] ?? null;
    if (!$id) {
        throw new Exception("ไม่ได้ระบุ ID ที่ต้องการลบ");
    }

    // 4. ดึงชื่อรูปภาพ (ใช้ $db ที่เราตั้งไว้)
    $stmt = $db->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        throw new Exception("ไม่พบสินค้า ID: $id ในระบบ");
    }

    // 5. ลบข้อมูล
    $del = $db->prepare("DELETE FROM products WHERE id = ?");
    if ($del->execute([$id])) {
        
        // ลบไฟล์รูปจริง
        if (!empty($product['image'])) {
            $path = dirname(__DIR__, 1) . "/uploads/products/" . $product['image'];
            if (file_exists($path)) {
                @unlink($path);
            }
        }

        echo json_encode(['success' => true, 'message' => 'ลบรายการสำเร็จแล้ว']);
    } else {
        throw new Exception("ลบข้อมูลจากฐานข้อมูลไม่สำเร็จ");
    }

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
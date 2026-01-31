<?php
// 1. แก้ไข CORS (ต้องมีเพื่อให้ Vue ดึงข้อมูลได้)
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php'; // ตรวจสอบ Path ไปหาไฟล์เชื่อม DB ให้ถูก

try {
    // 2. เปลี่ยนชื่อตารางจาก settings เป็น shop_settings ตาม SQL ที่คุณให้มา
    $sql = "SELECT account_no, qr_image FROM shop_settings WHERE id = 1 LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($data) {
        echo json_encode([
            "success" => true,
            "data" => $data
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "No data found"
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Database Error: " . $e->getMessage()
    ]);
}
?>
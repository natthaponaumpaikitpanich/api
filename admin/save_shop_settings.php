<?php
// 1. จัดการ CORS ทันทีที่บรรทัดแรก
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php'; // ตรวจสอบว่าในนี้ใช้ชื่อตัวแปร $pdo

$account_no = $_POST['account_no'] ?? '';
$qr_filename = null;

try {
    // 3. จัดการไฟล์ภาพ QR Code
    if (isset($_FILES['qr_img']) && $_FILES['qr_img']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "../uploads/settings/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $ext = pathinfo($_FILES["qr_img"]["name"], PATHINFO_EXTENSION);
        $qr_filename = "shop_qr_" . time() . "." . $ext;
        
        move_uploaded_file($_FILES["qr_img"]["tmp_name"], $target_dir . $qr_filename);
    }

    // 4. บันทึกลง Database ด้วย PDO ($conn)
    // ใช้ SQL แบบที่คุณต้องการ: ถ้ามี id 1 แล้วให้ Update ถ้าไม่มีให้ Insert
    $sql = "INSERT INTO shop_settings (id, account_no, qr_image) 
            VALUES (1, :acc, :img) 
            ON DUPLICATE KEY UPDATE 
                account_no = :acc_up, 
                qr_image = IFNULL(:img_up, qr_image)";
    
    $stmt = $conn->prepare($sql);
    
    // Bind ค่าตัวแปรเพื่อความปลอดภัย (PDO Style)
    $stmt->bindValue(':acc', $account_no);
    $stmt->bindValue(':img', $qr_filename);
    $stmt->bindValue(':acc_up', $account_no);
    $stmt->bindValue(':img_up', $qr_filename);

    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'บันทึกการตั้งค่าสำเร็จ']);
    } else {
        echo json_encode(['success' => false, 'message' => 'ไม่สามารถบันทึกข้อมูลได้']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => "Database Error: " . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => "System Error: " . $e->getMessage()]);
}
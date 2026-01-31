<?php
// ตั้งค่า Header สำหรับ CORS และ JSON
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once '../config/db.php';

try {
    // ตรวจสอบการเชื่อมต่อ Database
    if (!$conn) {
        throw new Exception("ไม่สามารถเชื่อมต่อฐานข้อมูลได้");
    }

    $conn->beginTransaction(); // เริ่มต้น Transaction

    // 1. รับค่าพื้นฐาน
    $customer_id = 3; // แนะนำ: เปลี่ยนเป็น $_SESSION['user_id'] ภายหลัง
    $total_price = $_POST['total_price'] ?? 0;
    $method      = $_POST['payment_method'] ?? 'cod';
    
    // รับที่อยู่และวันที่นัดรับ (รองรับทั้ง FormData และ JSON)
    $address     = isset($_POST['address']) ? trim($_POST['address']) : '';
    $pickup_date = isset($_POST['pickup_date']) ? trim($_POST['pickup_date']) : '';
    $items_raw   = $_POST['items'] ?? null;

    // Fallback: ถ้า $_POST ว่าง ให้ลองอ่านจาก php://input (เผื่อ Axios ส่งแบบ JSON Payload)
    if (empty($address) || empty($pickup_date) || empty($items_raw)) {
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input) {
            $address     = $address ?: ($input['address'] ?? '');
            $pickup_date = $pickup_date ?: ($input['pickup_date'] ?? '');
            $items_raw   = $items_raw ?: ($input['items'] ?? null);
            $total_price = $total_price ?: ($input['total_price'] ?? 0);
            $method      = $method ?: ($input['payment_method'] ?? 'cod');
        }
    }

    // 2. Validation: ตรวจสอบความครบถ้วน
    if (empty($address)) throw new Exception("กรุณากรอกข้อมูลที่อยู่");
    if (empty($pickup_date)) throw new Exception("กรุณาเลือกวันนัดรับ");
    
    // แปลง Items จาก JSON String เป็น Array
    $items = is_string($items_raw) ? json_decode($items_raw, true) : $items_raw;
    if (!is_array($items) || empty($items)) {
        throw new Exception("ไม่มีรายการสินค้าในตะกร้า");
    }

    // 3. บันทึกลงตาราง orders
    $sql_order = "INSERT INTO orders (customer_id, status, pickup_date, address, total_price, payment_status) 
                  VALUES (?, 'pending', ?, ?, ?, 'unpaid')";
    $stmt = $conn->prepare($sql_order);
    $stmt->execute([$customer_id, $pickup_date, $address, $total_price]);
    $order_id = $conn->lastInsertId();

    // 4. เตรียม Statement สำหรับ Item และ Stock
    $stmt_check = $conn->prepare("SELECT stock, name FROM products WHERE id = ?");
    $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt_update_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");

    // วนลูปบันทึกสินค้าและตัดสต็อก
    foreach ($items as $item) {
        $p_id  = $item['id'];
        $qty   = intval($item['qty']);
        $price = $item['price'];

        if ($qty <= 0) continue;

        // เช็คสต็อกก่อนตัด
        $stmt_check->execute([$p_id]);
        $product = $stmt_check->fetch(PDO::FETCH_ASSOC);

        if (!$product || $product['stock'] < $qty) {
            throw new Exception("สินค้า '" . ($product['name'] ?? 'ID: '.$p_id) . "' สต็อกไม่พอ (คงเหลือ: " . ($product['stock'] ?? 0) . ")");
        }

        // บันทึกรายการสินค้าลง order_items
        $stmt_item->execute([$order_id, $p_id, $qty, $price]);

        // ตัดสต็อกสินค้า
        $stmt_update_stock->execute([$qty, $p_id, $qty]);
        
        if ($stmt_update_stock->rowCount() === 0) {
            throw new Exception("ไม่สามารถตัดสต็อกสินค้า ID: " . $p_id);
        }
    }

    // 5. จัดการเรื่องการชำระเงิน (Payments)
    $slip_name = null;
    if ($method === 'transfer' && isset($_FILES['slip_img'])) {
        $target_dir = "../uploads/slips/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = pathinfo($_FILES["slip_img"]["name"], PATHINFO_EXTENSION);
        $slip_name = "slip_" . time() . "_" . uniqid() . "." . $file_ext;
        
        if (!move_uploaded_file($_FILES["slip_img"]["tmp_name"], $target_dir . $slip_name)) {
            throw new Exception("ไม่สามารถอัปโหลดไฟล์สลิปได้");
        }
    }

    $sql_pay = "INSERT INTO payments (order_id, method, amount, slip, status) VALUES (?, ?, ?, ?, 'pending')";
    $stmt_pay = $conn->prepare($sql_pay);
    $stmt_pay->execute([$order_id, $method, $total_price, $slip_name]);

    // ยืนยันข้อมูลทั้งหมด
    $conn->commit();
    echo json_encode(["success" => true, "message" => "สั่งซื้อสำเร็จ", "order_id" => $order_id]);

} catch (Exception $e) {
    // หากพัง ให้ถอยกลับทั้งหมด (Rollback)
    if (isset($conn) && $conn->inTransaction()) {
        $conn->rollBack();
    }
    
    echo json_encode([
        "success" => false, 
        "error" => $e->getMessage()
    ]);
}
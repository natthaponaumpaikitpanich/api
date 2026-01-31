<?php
require_once '../config/db.php';
require_once '../config/cors.php';

header("Content-Type: application/json; charset=UTF-8");

$db = $pdo ?? $conn ?? null;

try {
    // รับค่าจาก FormData ($_POST)
    $id = $_POST['id'] ?? null;
    $name = $_POST['name'] ?? '';
    $price = $_POST['price'] ?? 0;
    $type = $_POST['type'] ?? 'product';
    $stock = $_POST['stock'] ?? 0;

    if (!$id) throw new Exception("ID is missing");

    // 1. ตรวจสอบรูปภาพเก่าก่อน
    $stmt = $db->prepare("SELECT image FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $oldProduct = $stmt->fetch(PDO::FETCH_ASSOC);

    $imageName = $oldProduct['image']; // ใช้ชื่อรูปเดิมไว้ก่อน

    // 2. ถ้ามีการอัปโหลดรูปใหม่เข้ามา
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $newName = "prod_" . time() . "." . $ext;
        $target = dirname(__DIR__, 1) . "/uploads/products/" . $newName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            // ลบรูปเก่าทิ้งถ้ามี
            if (!empty($oldProduct['image'])) {
                $oldPath = dirname(__DIR__, 1) . "/uploads/products/" . $oldProduct['image'];
                if (file_exists($oldPath)) @unlink($oldPath);
            }
            $imageName = $newName; // ใช้ชื่อรูปใหม่
        }
    }

    // 3. Update Database
    $sql = "UPDATE products SET name = ?, price = ?, type = ?, stock = ?, image = ? WHERE id = ?";
    $update = $db->prepare($sql);
    $result = $update->execute([$name, $price, $type, $stock, $imageName, $id]);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'อัปเดตข้อมูลสำเร็จ']);
    } else {
        throw new Exception("Update Database Failed");
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
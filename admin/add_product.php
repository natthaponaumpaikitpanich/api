<?php
require_once "../config/db.php";
require_once "../config/cors.php";

$name = trim($_POST['name'] ?? '');
$price = $_POST['price'] ?? 0;
$stock = $_POST['stock'] ?? 0; // รับค่าสต็อก
$type = $_POST['type'] ?? '';
$description = trim($_POST['description'] ?? '');

if (!$name || !$price || !in_array($type, ['service','product'])) {
    echo json_encode(["status" => false, "message" => "ข้อมูลไม่ครบ"]);
    exit;
}

/* ===== Upload image ===== */
$imageName = null;
if (!empty($_FILES['image']['name'])) {
    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $imageName = uniqid("product_") . "." . $ext;
    move_uploaded_file($_FILES['image']['tmp_name'], "../uploads/products/" . $imageName);
}

/* ===== PDO prepare (เพิ่ม stock) ===== */
$sql = "
    INSERT INTO products (name, price, stock, type, description, image)
    VALUES (:name, :price, :stock, :type, :description, :image)
";

$stmt = $conn->prepare($sql);
$stmt->execute([
    ':name' => $name,
    ':price' => $price,
    ':stock' => $stock, // บันทึกสต็อก
    ':type' => $type,
    ':description' => $description,
    ':image' => $imageName
]);

echo json_encode(["status" => true]);
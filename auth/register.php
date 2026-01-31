<?php
require_once "../config/cors.php";
require_once "../config/db.php";

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? 'customer';

if (!$name || !$email || !$password) {
    echo json_encode(["status" => false, "message" => "กรอกข้อมูลให้ครบ"]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => false, "message" => "อีเมลไม่ถูกต้อง"]);
    exit;
}

if (!in_array($role, ['customer', 'staff'])) {
    echo json_encode(["status" => false, "message" => "role ไม่ถูกต้อง"]);
    exit;
}

/* ตรวจ email ซ้ำ */
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->rowCount() > 0) {
    echo json_encode(["status" => false, "message" => "อีเมลนี้ถูกใช้แล้ว"]);
    exit;
}

/* ====== จัดการรูปโปรไฟล์ ====== */
$profileImage = "default.png";

if (!empty($_FILES['profile_image']['name'])) {

    $file = $_FILES['profile_image'];
    $allowTypes = ['image/jpeg', 'image/png', 'image/jpg'];

    if (!in_array($file['type'], $allowTypes)) {
        echo json_encode(["status" => false, "message" => "ไฟล์รูปไม่ถูกต้อง"]);
        exit;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        echo json_encode(["status" => false, "message" => "รูปต้องไม่เกิน 2MB"]);
        exit;
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newName = uniqid("profile_") . "." . $ext;

    $uploadPath = "../uploads/profile/" . $newName;

    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        echo json_encode(["status" => false, "message" => "อัปโหลดรูปไม่สำเร็จ"]);
        exit;
    }

    $profileImage = $newName;
}

/* ====== บันทึกลง DB ====== */
$hashPassword = password_hash($password, PASSWORD_DEFAULT);
$status = ($role === 'staff') ? 'pending' : 'active';

$stmt = $conn->prepare("
    INSERT INTO users (name, email, password, role, status, profile_image)
    VALUES (?, ?, ?, ?, ?, ?)
");

$stmt->execute([
    $name,
    $email,
    $hashPassword,
    $role,
    $status,
    $profileImage
]);

echo json_encode([
    "status" => true,
    "message" => "สมัครสมาชิกสำเร็จ"
]);

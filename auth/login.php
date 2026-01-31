<?php
require_once "../config/cors.php";
require_once "../config/db.php";

/* ===== รับค่า ===== */
$data = json_decode(file_get_contents("php://input"), true);

$email    = trim($data['email'] ?? '');
$password = $data['password'] ?? '';

if (!$email || !$password) {
    echo json_encode([
        "success" => false,
        "message" => "กรอกอีเมลและรหัสผ่าน"
    ]);
    exit;
}

/* ===== หา user ===== */
$stmt = $conn->prepare("
    SELECT id, name, email, password, role, status, profile_image, auth_provider
    FROM users
    WHERE email = ?
    LIMIT 1
");
$stmt->execute([$email]);

$user = $stmt->fetch();

if (!$user) {
    echo json_encode([
        "success" => false,
        "message" => "อีเมลหรือรหัสผ่านไม่ถูกต้อง"
    ]);
    exit;
}

/* ===== ตรวจ provider ===== */
if ($user['auth_provider'] !== 'local') {
    echo json_encode([
        "success" => false,
        "message" => "บัญชีนี้เข้าสู่ระบบด้วย Google"
    ]);
    exit;
}

/* ===== ตรวจ password ===== */
if (!password_verify($password, $user['password'])) {
    echo json_encode([
        "success" => false,
        "message" => "อีเมลหรือรหัสผ่านไม่ถูกต้อง"
    ]);
    exit;
}

/* ===== ตรวจสถานะ ===== */
if ($user['status'] === 'pending') {
    echo json_encode([
        "success" => false,
        "message" => "บัญชีนี้ยังไม่ถูกอนุมัติ"
    ]);
    exit;
}

if ($user['status'] === 'disabled') {
    echo json_encode([
        "success" => false,
        "message" => "บัญชีถูกระงับ"
    ]);
    exit;
}

/* ===== Login ผ่าน ===== */
unset($user['password']); // ห้ามส่งกลับเด็ดขาด

echo json_encode([
    "success" => true,
    "message" => "เข้าสู่ระบบสำเร็จ",
    "user" => $user
]);

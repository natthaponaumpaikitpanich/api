<?php
require_once "../config/cors.php";
require_once "../config/db.php";

$data = json_decode(file_get_contents("php://input"), true);
$token = $data['token'] ?? '';

if (!$token) {
    echo json_encode(["status" => false, "message" => "Token หาย"]);
    exit;
}

/* ตรวจสอบ token กับ Google */
$googleApi = "https://oauth2.googleapis.com/tokeninfo?id_token=" . $token;
$response = file_get_contents($googleApi);
$googleUser = json_decode($response, true);

if (!isset($googleUser['email'])) {
    echo json_encode(["status" => false, "message" => "Token ไม่ถูกต้อง"]);
    exit;
}

$email = $googleUser['email'];
$name = $googleUser['name'] ?? '';
$picture = $googleUser['picture'] ?? '';
$googleId = $googleUser['sub'];

/* เช็ค user */
$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    // สมัครใหม่อัตโนมัติ
    $stmt = $conn->prepare("
        INSERT INTO users (name, email, role, status, google_id, profile_image)
        VALUES (?, ?, 'customer', 'active', ?, ?)
    ");
    $stmt->execute([
        $name,
        $email,
        $googleId,
        $picture
    ]);

    $userId = $conn->lastInsertId();

    $user = [
        "id" => $userId,
        "name" => $name,
        "email" => $email,
        "role" => "customer",
        "profile_image" => $picture
    ];
}

echo json_encode([
    "status" => true,
    "message" => "Login Google สำเร็จ",
    "user" => $user
]);

<?php
// staff_create.php
ini_set('display_errors', 0); 
header("Content-Type: application/json; charset=UTF-8");

require_once '../config/cors.php';
require_once '../config/db.php';

$data = json_decode(file_get_contents("php://input"), true);

$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? ''; // รับค่ารหัสผ่าน (จะเป็น 1 ตัวก็ได้)

// เช็คแค่ว่ามีข้อมูลส่งมาไหม
if ($name === '' || $email === '' || $password === '') {
    echo json_encode(['success' => false, 'error' => 'ห้ามเว้นว่างข้อมูล']);
    exit;
}

try {
    // เช็ค Email ซ้ำเหมือนเดิมเพื่อป้องกันระบบเอ๋อ
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'error' => 'อีเมลนี้มีคนใช้แล้ว']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'staff')");
    $stmt->execute([$name, $email, $hash]);

    echo json_encode(['success' => true]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'DB Error: ' . $e->getMessage()]);
}
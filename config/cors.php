<?php
// 1. กำหนดค่าที่อนุญาต
$allowed_origin = "http://localhost:3000";

// 2. ส่ง Header ออกไปเสมอ
header("Access-Control-Allow-Origin: $allowed_origin");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");

// 3. หัวใจสำคัญ: ตอบกลับ Preflight (OPTIONS) ทันที
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    // บอก Browser ว่า "โอเค ฉันอนุญาต" ด้วยรหัส 200
    http_response_code(200);
    exit; 
}
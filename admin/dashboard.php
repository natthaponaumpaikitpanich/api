<?php
require_once "../config/cors.php";
require_once "../config/db.php";
header("Content-Type: application/json");

/* ===== รายได้วันนี้ ===== */
$stmt = $conn->prepare("
  SELECT IFNULL(SUM(total_price),0) 
  FROM orders 
  WHERE DATE(created_at) = CURDATE()
");
$stmt->execute();
$todayRevenue = $stmt->fetchColumn();

/* ===== ออเดอร์วันนี้ ===== */
$stmt = $conn->prepare("
  SELECT COUNT(*) 
  FROM orders 
  WHERE DATE(created_at) = CURDATE()
");
$stmt->execute();
$todayOrders = $stmt->fetchColumn();

/* ===== ผ้ากำลังซัก ===== */
$stmt = $conn->prepare("
  SELECT COUNT(*) 
  FROM orders 
  WHERE status = 'washing'
");
$stmt->execute();
$washingOrders = $stmt->fetchColumn();

/* ===== พนักงาน ===== */
$stmt = $conn->prepare("
  SELECT COUNT(*) 
  FROM users 
  WHERE role = 'staff' AND status = 'active'
");
$stmt->execute();
$staffCount = $stmt->fetchColumn();

echo json_encode([
  "status" => true,
  "data" => [
    "revenue_today" => (int)$todayRevenue,
    "orders_today" => (int)$todayOrders,
    "washing" => (int)$washingOrders,
    "staff" => (int)$staffCount
  ]
]);

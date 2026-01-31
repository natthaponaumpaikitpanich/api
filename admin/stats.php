<?php
require_once "../config/cors.php";
require_once "../config/db.php";
header("Content-Type: application/json");

/* ===== รายได้ 7 วัน ===== */
$revenue = $conn->query("
  SELECT DATE(created_at) d, SUM(total_price) total
  FROM orders
  WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
  GROUP BY d
  ORDER BY d
")->fetchAll(PDO::FETCH_ASSOC);

/* ===== ออเดอร์ 7 วัน ===== */
$orders = $conn->query("
  SELECT DATE(created_at) d, COUNT(*) total
  FROM orders
  WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
  GROUP BY d
  ORDER BY d
")->fetchAll(PDO::FETCH_ASSOC);

/* ===== สถานะออเดอร์ ===== */
$status = $conn->query("
  SELECT status, COUNT(*) total
  FROM orders
  GROUP BY status
")->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
  "status" => true,
  "revenue" => $revenue,
  "orders" => $orders,
  "statusChart" => $status
]);

<?php
require_once '../config/db.php';
require_once '../config/cors.php';

$sql = "
SELECT 
  o.id,
  o.pickup_date,
  o.status,
  o.total_price,
  u.name AS customer_name
FROM orders o
JOIN users u ON o.customer_id = u.id
WHERE DATE(o.created_at) = CURDATE()
ORDER BY o.created_at DESC
";

$stmt = $conn->query($sql);

echo json_encode([
  'success' => true,
  'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)
]);

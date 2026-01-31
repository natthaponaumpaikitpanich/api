<?php
require_once '../config/db.php';
require_once '../config/cors.php';

header("Content-Type: application/json; charset=UTF-8");

// กันเหนียวเรื่องชื่อตัวแปรเชื่อมต่อ DB
$db = $pdo ?? $conn ?? null;
$id = $_GET['id'] ?? null;

if (!$id) {
  echo json_encode(['success' => false, 'error' => 'Missing ID']);
  exit;
}

try {
  $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
  $stmt->execute([$id]);
  $product = $stmt->fetch(PDO::FETCH_ASSOC);

  if (!$product) {
    echo json_encode(['success' => false, 'error' => 'Product not found']);
    exit;
  }

  echo json_encode([
    'success' => true,
    'data' => $product
  ]);
} catch (PDOException $e) {
  echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
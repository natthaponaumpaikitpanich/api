<?php
require_once "../config/db.php";
require_once "../config/cors.php";

$stmt = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
$data = $stmt->fetchAll();

echo json_encode($data);

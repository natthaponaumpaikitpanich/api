<?php
require_once '../config/cors.php';
require_once '../config/db.php';

try {
    $stmt = $conn->prepare("
        SELECT 
            id,
            name,
            price,
            stock,
            type,
            description,
            image
        FROM products
        ORDER BY created_at DESC
    ");
    $stmt->execute();

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $products
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

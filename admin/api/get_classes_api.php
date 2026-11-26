<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

require_once "../../db.php";

try {
    $sql = "SELECT c.id, c.class_name, c.created_at, cat.category_name 
            FROM classes c 
            LEFT JOIN class_categories cat ON c.category_id = cat.id 
            ORDER BY c.id DESC";
            
    $stmt = $pdo->query($sql);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'data' => $classes]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
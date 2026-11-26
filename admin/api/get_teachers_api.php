<?php
header('Content-Type: application/json');
session_start();

// Security Check
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}
require_once "../../db.php";



    $stmt = $pdo->query("SELECT id, full_name, username, profile_image, DATE_FORMAT(created_at, '%b %d, %Y') AS created_at FROM teachers ORDER BY id DESC");
    $teachers = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => $teachers
    ]);

?>
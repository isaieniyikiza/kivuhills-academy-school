<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

header('Content-Type: application/json');
require_once "../../db.php";


try {
    $stmt = $pdo->query("SELECT id, subject_name, subject_code, description, created_at FROM subjects ORDER BY subject_name ASC");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format dates
    foreach ($subjects as &$subject) {
        if ($subject['created_at']) {
            $date = new DateTime($subject['created_at']);
            $subject['created_at'] = $date->format('d M Y, h:i A');
        }
    }
    
    echo json_encode(['success' => true, 'data' => $subjects]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error fetching subjects']);
}
?>
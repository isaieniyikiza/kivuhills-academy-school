<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

require_once '../../db.php';

$input = json_decode(file_get_contents('php://input'), true);
$cat_id = (int)($input['cat_id'] ?? 0);
$password = trim($input['password'] ?? '');

if (!$cat_id || empty($password)) {
    echo json_encode(['success' => false, 'message' => 'CAT ID and teacher password are required.']);
    exit;
}

$teacher_id = (int)$_SESSION['teacher_id'];

try {
    // 1. Verify password against teachers table
    $stmt = $pdo->prepare("SELECT password FROM teachers WHERE id = ? LIMIT 1");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$teacher || !password_verify($password, $teacher['password'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid teacher password verification failed.']);
        exit;
    }

    // 2. Delete the assessment/CAT entry from database
    $deleteStmt = $pdo->prepare("DELETE FROM marks_categories WHERE id = ? LIMIT 1");
    $deleteStmt->execute([$cat_id]);

    echo json_encode(['success' => true, 'message' => 'CAT deleted successfully.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
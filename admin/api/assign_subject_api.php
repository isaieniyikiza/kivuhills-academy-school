<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['subject_id']) || !isset($data['teacher_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit();
}

// require_once '../config/database.php';
require_once "../../db.php";


try {
    // Check if assignment already exists
    $checkStmt = $pdo->prepare("SELECT id FROM subject_teachers WHERE subject_id = ? AND teacher_id = ?");
    $checkStmt->execute([$data['subject_id'], $data['teacher_id']]);
    
    if ($checkStmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'This teacher is already assigned to this subject']);
        exit();
    }

    // If this teacher is set as primary, remove primary status from others
    if (isset($data['is_primary']) && $data['is_primary'] == 1) {
        $updateStmt = $pdo->prepare("UPDATE subject_teachers SET is_primary = 0 WHERE subject_id = ?");
        $updateStmt->execute([$data['subject_id']]);
    }

    $stmt = $pdo->prepare("
        INSERT INTO subject_teachers (
            subject_id, 
            teacher_id, 
            is_primary, 
            schedule, 
            classroom, 
            semester, 
            academic_year
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $data['subject_id'],
        $data['teacher_id'],
        isset($data['is_primary']) ? $data['is_primary'] : 0,
        $data['schedule'] ?? null,
        $data['classroom'] ?? null,
        $data['semester'] ?? null,
        $data['academic_year'] ?? null
    ]);

    echo json_encode(['success' => true, 'message' => 'Teacher assigned to subject successfully']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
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


// Get the teacher ID from POST request
$data = json_decode(file_get_contents('php://input'), true);
$teacherId = isset($data['teacher_id']) ? intval($data['teacher_id']) : 0;

if ($teacherId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid teacher ID']);
    exit();
}

try {
    // Start transaction
    $pdo->beginTransaction();
    
    // First, get the profile image path to delete the file
    $stmt = $pdo->prepare("SELECT profile_image FROM teachers WHERE id = ?");
    $stmt->execute([$teacherId]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$teacher) {
        echo json_encode(['success' => false, 'message' => 'Teacher not found']);
        exit();
    }
    
    // Delete the teacher record
    $stmt = $pdo->prepare("DELETE FROM teachers WHERE id = ?");
    $stmt->execute([$teacherId]);
    
    // Delete the profile image file if it exists
    if ($teacher['profile_image'] && file_exists($teacher['profile_image'])) {
        unlink($teacher['profile_image']);
    }
    
    // Also delete any related records (if you have classes or assignments)
    // Uncomment if you have these tables
    // $stmt = $pdo->prepare("DELETE FROM teacher_classes WHERE teacher_id = ?");
    // $stmt->execute([$teacherId]);
    
    // $stmt = $pdo->prepare("DELETE FROM teacher_subjects WHERE teacher_id = ?");
    // $stmt->execute([$teacherId]);
    
    // Commit transaction
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Teacher deleted successfully']);
    
} catch (PDOException $e) {
    // Rollback transaction on error
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error deleting teacher: ' . $e->getMessage()]);
}
?>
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


// Get subject ID from POST request
$data = json_decode(file_get_contents('php://input'), true);
$subjectId = isset($data['subject_id']) ? intval($data['subject_id']) : 0;

if ($subjectId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid subject ID']);
    exit();
}

try {
    // Delete subject
    $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
    $stmt->execute([$subjectId]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Subject deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Subject not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error deleting subject: ' . $e->getMessage()]);
}
?>
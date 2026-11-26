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


// Get POST data
$subjectName = isset($_POST['subject_name']) ? trim($_POST['subject_name']) : '';
$subjectCode = isset($_POST['subject_code']) ? trim($_POST['subject_code']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';

// Validate
if (empty($subjectName)) {
    echo json_encode(['success' => false, 'message' => 'Subject name is required']);
    exit();
}

try {
    // Check if subject already exists
    $stmt = $pdo->prepare("SELECT id FROM subjects WHERE subject_name = ? OR (subject_code IS NOT NULL AND subject_code = ?)");
    $stmt->execute([$subjectName, $subjectCode]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'Subject name or code already exists']);
        exit();
    }

    // Insert subject
    $stmt = $pdo->prepare("INSERT INTO subjects (subject_name, subject_code, description) VALUES (?, ?, ?)");
    $stmt->execute([$subjectName, $subjectCode, $description]);

    echo json_encode(['success' => true, 'message' => 'Subject added successfully']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error adding subject: ' . $e->getMessage()]);
}
?>
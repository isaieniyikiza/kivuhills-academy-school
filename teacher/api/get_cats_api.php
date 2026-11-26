<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized session.']);
    exit;
}

require_once '../../db.php';

$teacher_id = (int) $_SESSION['teacher_id'];

try {
    $stmt = $pdo->prepare("
        SELECT id, category_name, total_marks, class_id, subject_id, academic_year, term 
        FROM marks_categories 
        WHERE teacher_id = ? 
        ORDER BY id DESC
    ");
    
    $stmt->execute([$teacher_id]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'cats' => $cats
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Database Query Error: ' . $e->getMessage()
    ]);
}
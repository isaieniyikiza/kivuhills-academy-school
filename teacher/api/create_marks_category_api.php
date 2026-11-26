<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['teacher_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Teacher login required.'
    ]);
    exit;
}

require_once '../../db.php';

$teacher_id = (int)$_SESSION['teacher_id'];

$data = json_decode(file_get_contents('php://input'), true);

$category_name = trim($data['category_name'] ?? '');
$total_marks = (float)($data['total_marks'] ?? 0);
$class_id = (int)($data['class_id'] ?? 0);
$subject_id = (int)($data['subject_id'] ?? 0);

$academic_year = date('Y');

$term = trim($data['term'] ?? '');

if ($term === '') {
    $term = 'Term 1';
}

if ($category_name === '') {
    echo json_encode([
        'success' => false,
        'message' => 'CAT name is required.'
    ]);
    exit;
}

if ($total_marks <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Total marks must be greater than zero.'
    ]);
    exit;
}

if ($class_id <= 0 || $subject_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Class and subject are required.'
    ]);
    exit;
}

try {

    /*
     * Check that the teacher is assigned
     * to the selected class and subject.
     *
     * This uses subject_teacher_assignments.
     */

    $check = $pdo->prepare("
        SELECT COUNT(*)
        FROM subject_teacher_assignments
        WHERE teacher_id = ?
        AND class_id = ?
        AND subject_id = ?
    ");

    $check->execute([
        $teacher_id,
        $class_id,
        $subject_id
    ]);

    $assigned = (int)$check->fetchColumn();

    if ($assigned < 1) {

        echo json_encode([
            'success' => false,
            'message' => 'You are not assigned to this class and subject.'
        ]);

        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO marks_categories
        (
            teacher_id,
            category_name,
            total_marks,
            class_id,
            subject_id,
            academic_year,
            term
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $teacher_id,
        $category_name,
        $total_marks,
        $class_id,
        $subject_id,
        $academic_year,
        $term
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'CAT created successfully.',
        'category_id' => $pdo->lastInsertId(),
        'academic_year' => $academic_year,
        'term' => $term
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
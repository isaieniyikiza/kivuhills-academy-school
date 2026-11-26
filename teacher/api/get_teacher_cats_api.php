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

try {

    $sql = "
        SELECT
            mc.id,
            mc.teacher_id,
            mc.category_name,
            mc.total_marks,
            mc.class_id,
            mc.subject_id,
            mc.academic_year,
            mc.term,
            mc.created_at,
            c.name AS class_name,
            s.name AS subject_name
        FROM marks_categories mc
        LEFT JOIN classes c ON c.id = mc.class_id
        LEFT JOIN subjects s ON s.id = mc.subject_id
        WHERE mc.teacher_id = ?
        ORDER BY mc.id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$teacher_id]);

    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'categories' => $cats
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
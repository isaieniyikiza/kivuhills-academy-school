<?php
header('Content-Type: application/json');
session_start();

// Security Check
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

require_once "../../db.php";

try {
    $admin_id = $_SESSION['admin_id'];
    $subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

    if ($subject_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid subject ID']);
        exit();
    }

    // Get all teachers with assignment status for this subject
    $stmt = $pdo->prepare("
        SELECT 
            t.id,
            t.full_name,
            t.username,
            t.profile_image,
            DATE_FORMAT(t.created_at, '%b %d, %Y') AS created_at,
            CASE 
                WHEN sta.subject_id IS NOT NULL THEN 1 
                ELSE 0 
            END AS is_assigned,
            sta.id AS assignment_id,
            sta.assigned_at
        FROM teachers t
        LEFT JOIN subject_teacher_assignments sta 
            ON t.id = sta.teacher_id 
            AND sta.subject_id = :subject_id 
            AND sta.is_active = 1
        ORDER BY t.full_name ASC
    ");
    
    $stmt->execute(['subject_id' => $subject_id]);
    $teachers = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'data' => $teachers
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
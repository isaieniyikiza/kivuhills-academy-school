<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

// Security check
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access'
    ]);
    exit();
}

try {
    require_once "../../db.php";
    
    $teacherId = $_SESSION['teacher_id'];
    
    // Get only subjects assigned to this teacher
    $stmt = $pdo->prepare("
        SELECT 
            s.id,
            s.subject_name,
            s.subject_code,
            s.class_id,
            c.class_name
        FROM subjects s
        INNER JOIN classes c ON c.id = s.class_id
        INNER JOIN subject_teacher_assignments sta ON sta.subject_id = s.id
        WHERE sta.teacher_id = ?
        AND sta.is_active = 1
        AND s.is_active = 1
        AND c.is_active = 1
        ORDER BY s.subject_name
    ");
    
    $stmt->execute([$teacherId]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $subjects,
        'count' => count($subjects)
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
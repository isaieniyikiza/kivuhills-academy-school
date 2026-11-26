    <?php
header('Content-Type: application/json');
session_start();

// Security Check
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

require_once "../../db.php";

$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

if ($subject_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid subject ID']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            sta.id AS assignment_id,
            t.id AS teacher_id,
            t.full_name,
            t.username,
            t.profile_image,
            DATE_FORMAT(sta.assigned_at, '%b %d, %Y %H:%i') AS assigned_at,
            a.username AS assigned_by_admin
        FROM subject_teacher_assignments sta
        INNER JOIN teachers t ON sta.teacher_id = t.id
        LEFT JOIN admins a ON sta.assigned_by = a.id
        WHERE sta.subject_id = :subject_id AND sta.is_active = 1
        ORDER BY sta.assigned_at DESC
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
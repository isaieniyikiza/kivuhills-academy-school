<?php
header('Content-Type: application/json');
session_start();

// Security Check
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

require_once "../../db.php";

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['subject_id']) || !isset($input['teacher_id']) || !isset($input['action'])) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit();
}

$subject_id = (int)$input['subject_id'];
$teacher_id = (int)$input['teacher_id'];
$action = $input['action'];
$admin_id = $_SESSION['admin_id'];

try {
    // Start transaction
    $pdo->beginTransaction();

    if ($action === 'assign') {
        // Check if teacher is already assigned to this subject (even if inactive)
        $checkStmt = $pdo->prepare("
            SELECT id, is_active FROM subject_teacher_assignments 
            WHERE subject_id = :subject_id AND teacher_id = :teacher_id
        ");
        $checkStmt->execute([
            'subject_id' => $subject_id,
            'teacher_id' => $teacher_id
        ]);
        $existing = $checkStmt->fetch();

        if ($existing) {
            // If exists but inactive, reactivate it
            if ($existing['is_active'] == 0) {
                $updateStmt = $pdo->prepare("
                    UPDATE subject_teacher_assignments 
                    SET is_active = 1, assigned_at = NOW(), assigned_by = :admin_id
                    WHERE id = :id
                ");
                $updateStmt->execute([
                    'admin_id' => $admin_id,
                    'id' => $existing['id']
                ]);
                echo json_encode(['success' => true, 'message' => 'Teacher re-assigned successfully']);
            } else {
                // Already active
                echo json_encode(['success' => false, 'message' => 'Teacher is already assigned to this subject']);
                $pdo->rollBack();
                exit();
            }
        } else {
            // Insert new assignment
            $insertStmt = $pdo->prepare("
                INSERT INTO subject_teacher_assignments 
                (subject_id, teacher_id, assigned_by, assigned_at, is_active) 
                VALUES (:subject_id, :teacher_id, :admin_id, NOW(), 1)
            ");
            $insertStmt->execute([
                'subject_id' => $subject_id,
                'teacher_id' => $teacher_id,
                'admin_id' => $admin_id
            ]);
            echo json_encode(['success' => true, 'message' => 'Teacher assigned successfully']);
        }

    } elseif ($action === 'remove') {
        // HARD DELETE - completely remove the record so it can be re-assigned
        $deleteStmt = $pdo->prepare("
            DELETE FROM subject_teacher_assignments 
            WHERE subject_id = :subject_id AND teacher_id = :teacher_id
        ");
        $deleteStmt->execute([
            'subject_id' => $subject_id,
            'teacher_id' => $teacher_id
        ]);
        
        echo json_encode(['success' => true, 'message' => 'Teacher removed successfully']);

    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        $pdo->rollBack();
        exit();
    }

    // Commit transaction
    $pdo->commit();

} catch (PDOException $e) {
    $pdo->rollBack();
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
<?php
// Prevent raw PHP notices or warnings from corrupting JSON output
error_reporting(0);
ini_set('display_errors', 0);

session_start();

header('Content-Type: application/json; charset=utf-8');

// Clear buffer to prevent unexpected whitespace
if (ob_get_length()) {
    ob_clean();
}

// Ensure teacher is logged in
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access. Please log in.'
    ]);
    exit;
}

// Database path (2 levels up from api/)
$db_path = __DIR__ . '/../../db.php';

if (!file_exists($db_path)) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection file (db.php) not found.'
    ]);
    exit;
}

require_once $db_path;

// Get the class_id passed from the clicked CAT card
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

if ($class_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or missing Class ID.'
    ]);
    exit;
}

try {
    // Query to get students with username and photo
    $sql = "
        SELECT 
            id, 
            student_name AS full_name,
            student_code AS reg_number,
            username,
            photo,
            class_id
        FROM students 
        WHERE class_id = ?
        ORDER BY student_name ASC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Process the photo path for each student
    foreach ($students as &$student) {
        // Build the full image URL with the correct path
        if (!empty($student['photo'])) {
            // Remove any leading slashes and prepend the base path
            $photoPath = ltrim($student['photo'], '/');
            $student['photo_url'] = '/nyacyina/admin/' . $photoPath;
        } else {
            // Default avatar if no photo exists
            $student['photo_url'] = 'https://ui-avatars.com/api/?name=' . urlencode($student['full_name']) . '&background=0b5394&color=ffffff&size=128';
        }
    }

    echo json_encode([
        'success' => true,
        'class_id' => $class_id,
        'students' => $students,
        'total_students' => count($students)
    ]);
    exit;

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database Query Error: ' . $e->getMessage()
    ]);
    exit;
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server Error: ' . $e->getMessage()
    ]);
    exit;
}
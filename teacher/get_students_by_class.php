<?php
// Prevent any raw PHP errors/warnings from breaking the JSON response
error_reporting(0);
ini_set('display_errors', 0);

session_start();

// Ensure output is clean JSON
header('Content-Type: application/json; charset=utf-8');

// Clear any accidental output buffers (whitespace, previous echos)
if (ob_get_length()) {
    ob_clean();
}

// Check session authentication
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized access. Please log in.'
    ]);
    exit;
}

// Include database configuration
$db_path = __DIR__ . '/../db.php';
if (!file_exists($db_path)) {
    echo json_encode([
        'success' => false,
        'message' => 'Database connection file (db.php) not found.'
    ]);
    exit;
}

require_once $db_path;

// Retrieve and validate class_id
$class_id = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

if ($class_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid or missing Class ID.'
    ]);
    exit;
}

try {
    /* 
     * Fetches students assigned to the given class_id using the class_students mapping table.
     * Fallback column matching handles different database column names for names/reg numbers.
     */
    $stmt = $pdo->prepare("
        SELECT 
            s.id, 
            COALESCE(s.full_name, s.name, 'N/A') AS full_name, 
            COALESCE(s.reg_number, s.email, s.student_code, 'N/A') AS reg_number 
        FROM students s
        INNER JOIN class_students cs ON s.id = cs.student_id
        WHERE cs.class_id = ?
        ORDER BY full_name ASC
    ");
    
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'students' => $students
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
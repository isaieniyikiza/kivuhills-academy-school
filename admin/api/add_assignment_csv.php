<?php
header('Content-Type: application/json');

require_once "../../db.php";

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['teacher_id']) || !isset($data['class_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required parameters'
    ]);
    exit;
}

$teacher_id = $data['teacher_id'];
$class_id = $data['class_id'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Get teacher name
    $stmt = $pdo->prepare("SELECT full_name FROM teachers WHERE id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get class name
    $stmt = $pdo->prepare("SELECT class_name FROM classes WHERE id = ?");
    $stmt->execute([$class_id]);
    $class = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$teacher || !$class) {
        echo json_encode([
            'success' => false,
            'message' => 'Teacher or class not found'
        ]);
        exit;
    }
    
    // CSV file path - create directory if it doesn't exist
    $csvDir = __DIR__ . '/../nyacyina/setting/';
    if (!is_dir($csvDir)) {
        mkdir($csvDir, 0777, true);
    }
    
    $csvFile = $csvDir . 'teacher_class_assignments.csv';
    
    // Generate new ID
    $newId = 1;
    $assignments = [];
    if (file_exists($csvFile)) {
        if (($handle = fopen($csvFile, 'r')) !== false) {
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) >= 5) {
                    $assignments[] = [
                        'id' => $row[0],
                        'teacher_id' => $row[1],
                        'teacher_name' => $row[2],
                        'class_id' => $row[3],
                        'class_name' => $row[4],
                        'assigned_at' => $row[5] ?? date('Y-m-d H:i:s')
                    ];
                    if ((int)$row[0] >= $newId) {
                        $newId = (int)$row[0] + 1;
                    }
                }
            }
            fclose($handle);
        }
    }
    
    // Check if assignment already exists
    foreach ($assignments as $assignment) {
        if ($assignment['teacher_id'] == $teacher_id && $assignment['class_id'] == $class_id) {
            echo json_encode([
                'success' => false,
                'message' => 'This teacher is already assigned to this class'
            ]);
            exit;
        }
    }
    
    // Add new assignment
    $assignments[] = [
        'id' => $newId,
        'teacher_id' => $teacher_id,
        'teacher_name' => $teacher['full_name'],
        'class_id' => $class_id,
        'class_name' => $class['class_name'],
        'assigned_at' => date('Y-m-d H:i:s')
    ];
    
    // Write back to CSV
    $handle = fopen($csvFile, 'w');
    foreach ($assignments as $assignment) {
        fputcsv($handle, [
            $assignment['id'],
            $assignment['teacher_id'],
            $assignment['teacher_name'],
            $assignment['class_id'],
            $assignment['class_name'],
            $assignment['assigned_at']
        ]);
    }
    fclose($handle);
    
    echo json_encode([
        'success' => true,
        'message' => 'Teacher assigned to class successfully',
        'data' => [
            'id' => $newId,
            'teacher_name' => $teacher['full_name'],
            'class_name' => $class['class_name']
        ]
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
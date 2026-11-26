<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Use POST to remove an assignment.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$rawAssignmentId = is_array($data) ? ($data['assignment_id'] ?? null) : null;
$assignmentId = is_scalar($rawAssignmentId) ? filter_var($rawAssignmentId, FILTER_VALIDATE_INT) : false;
if (!$assignmentId || $assignmentId < 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing or invalid assignment ID']);
    exit;
}

$csvFile = __DIR__ . '/../nyacyina/setting/teacher_class_assignments.csv';
if (!is_file($csvFile)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Assignment file not found']);
    exit;
}

$handle = fopen($csvFile, 'r');
if ($handle === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not read the assignment file']);
    exit;
}

$assignments = [];
$found = false;
while (($row = fgetcsv($handle)) !== false) {
    if (count($row) >= 5 && (int) $row[0] === $assignmentId) {
        $found = true;
        continue;
    }
    if (count($row) >= 5) {
        $assignments[] = $row;
    }
}
fclose($handle);

if (!$found) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Assignment not found']);
    exit;
}

$handle = fopen($csvFile, 'w');
if ($handle === false) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not update the assignment file']);
    exit;
}

foreach ($assignments as $assignment) {
    if (fputcsv($handle, $assignment) === false) {
        fclose($handle);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not update the assignment file']);
        exit;
    }
}
fclose($handle);

echo json_encode(['success' => true, 'message' => 'Assignment removed successfully']);

<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || empty($input['cat_name']) || !isset($input['marks'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data payload.']);
    exit;
}

$baseCatName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $input['cat_name']); // Sanitize file name
$marks = $input['marks'];

// Ensure target directory exists
$dir = __DIR__ . '/../allmarks';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}

// Generate unique file path if file already exists
$catName = $baseCatName;
$filePath = $dir . '/' . $catName . '.csv';
$counter = 1;

while (file_exists($filePath)) {
    $catName = $baseCatName . '_' . $counter;
    $filePath = $dir . '/' . $catName . '.csv';
    $counter++;
}

$file = fopen($filePath, 'w');
if (!$file) {
    echo json_encode(['success' => false, 'message' => 'Unable to open or create CSV file.']);
    exit;
}

// Write Header[cite: 2]
fputcsv($file, ['Registration Number', 'Full Name', 'Marks']);

// Write Student Data[cite: 2]
foreach ($marks as $row) {
    fputcsv($file, [
        $row['reg_number'] ?? '',
        $row['full_name'] ?? '',
        $row['marks'] ?? '0'
    ]);
}

fclose($file);

echo json_encode([
    'success' => true, 
    'message' => 'Marks successfully stored in CSV file.',
    'file_name' => $catName . '.csv'
]);
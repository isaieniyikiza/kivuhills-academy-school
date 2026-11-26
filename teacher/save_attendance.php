<?php
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['filename']) || !isset($data['content'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

$attendanceDir = __DIR__ . '/attendance';
if (!file_exists($attendanceDir)) {
    mkdir($attendanceDir, 0777, true);
}

$filePath = $attendanceDir . '/' . $data['filename'];
if (file_put_contents($filePath, $data['content'])) {
    echo json_encode(['success' => true, 'path' => $filePath]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to save file']);
}
?>
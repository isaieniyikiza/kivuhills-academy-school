<?php
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
if (!$data || !isset($data['filename'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit;
}

$filePath = __DIR__ . '/attendance/' . $data['filename'];
if (file_exists($filePath)) {
    unlink($filePath);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'File not found']);
}
?>
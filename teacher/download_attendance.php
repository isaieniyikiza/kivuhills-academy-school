<?php
$file = $_GET['file'] ?? '';
if (empty($file)) {
    header('HTTP/1.0 404 Not Found');
    exit;
}

$filePath = __DIR__ . '/attendance/' . $file;
if (file_exists($filePath)) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $file . '"');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
} else {
    header('HTTP/1.0 404 Not Found');
}
?>
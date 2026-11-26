<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if(!isset($_SESSION['teacher_id']) || empty($_SESSION['teacher_id'])){
    echo json_encode(['success'=>false,'message'=>'Unauthorized.']);
    exit;
}

// Look for active_term.txt in multiple locations
$possiblePaths = [
    __DIR__ . '/../../admin/data/active_term.txt',
    __DIR__ . '/../../data/active_term.txt',
    __DIR__ . '/../../../admin/data/active_term.txt',
    __DIR__ . '/../../../data/active_term.txt'
];

$termText = '';
$foundPath = null;

foreach($possiblePaths as $path){
    if(file_exists($path)){
        $termText = trim(file_get_contents($path));
        $foundPath = $path;
        break;
    }
}

if(empty($termText)){
    // Create default if not exists
    $defaultPath = __DIR__ . '/../../admin/data/active_term.txt';
    $dir = dirname($defaultPath);
    if(!is_dir($dir)){
        mkdir($dir, 0777, true);
    }
    file_put_contents($defaultPath, '2024 - Term 1');
    $termText = '2024 - Term 1';
}

$parts = explode(' - ', $termText);
$year = $parts[0] ?? '2024';
$term = $parts[1] ?? 'Term 1';

echo json_encode([
    'success' => true,
    'data' => $termText,
    'year' => $year,
    'term' => $term
]);
?>
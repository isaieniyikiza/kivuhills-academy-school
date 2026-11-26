
<?php
header('Content-Type: application/json; charset=utf-8');

// JSON file location:
// C:\server\htdocs\nyacyina\admin\data\academic_years.json

$yearsFile = __DIR__ . '/../admin/data/academic_years.json';

// Check if the JSON file exists
if (!file_exists($yearsFile)) {
    echo json_encode([
        'success' => false,
        'message' => 'academic_years.json file not found',
        'path' => $yearsFile
    ], JSON_PRETTY_PRINT);
    exit;
}

// Read the JSON file
$json = file_get_contents($yearsFile);

if ($json === false) {
    echo json_encode([
        'success' => false,
        'message' => 'Unable to read academic_years.json'
    ], JSON_PRETTY_PRINT);
    exit;
}

// Convert JSON to PHP array
$data = json_decode($json, true);

// Check JSON validity
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON file',
        'json_error' => json_last_error_msg()
    ], JSON_PRETTY_PRINT);
    exit;
}

// Make sure the data is an array
if (!is_array($data)) {
    echo json_encode([
        'success' => false,
        'message' => 'Academic year data is not valid'
    ], JSON_PRETTY_PRINT);
    exit;
}

$currentAcademicYear = null;
$currentTerm = null;
$currentTermId = null;

// Search for the active term
foreach ($data as $academicYear) {

    if (!isset($academicYear['terms']) || !is_array($academicYear['terms'])) {
        continue;
    }

    foreach ($academicYear['terms'] as $term) {

        if (
            isset($term['active']) &&
            $term['active'] === true
        ) {

            $currentAcademicYear = $academicYear['year'] ?? null;
            $currentTerm = $term['name'] ?? null;
            $currentTermId = $term['id'] ?? null;

            break 2;
        }
    }
}

// No active term
if ($currentTerm === null) {
    echo json_encode([
        'success' => false,
        'message' => 'No active term found'
    ], JSON_PRETTY_PRINT);
    exit;
}

// Return the current term
echo json_encode([
    'success' => true,
    'academic_year' => $currentAcademicYear,
    'term_id' => $currentTermId,
    'current_term' => $currentTerm
], JSON_PRETTY_PRINT);
?>

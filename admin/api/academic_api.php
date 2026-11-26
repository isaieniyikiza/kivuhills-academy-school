<?php
header('Content-Type: application/json');

$dataDir = __DIR__ . '/../data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

$yearsFile = $dataDir . '/academic_years.json';
$activeFile = $dataDir . '/active_term.txt';

if (!file_exists($yearsFile)) {
    file_put_contents($yearsFile, json_encode([]));
}
if (!file_exists($activeFile)) {
    file_put_contents($activeFile, '');
}

function loadYears() {
    global $yearsFile;
    $json = file_get_contents($yearsFile);
    return json_decode($json, true) ?: [];
}

function saveYears($years) {
    global $yearsFile;
    return file_put_contents($yearsFile, json_encode($years, JSON_PRETTY_PRINT));
}

function loadActiveTerm() {
    global $activeFile;
    return file_exists($activeFile) ? file_get_contents($activeFile) : '';
}

function saveActiveTerm($content) {
    global $activeFile;
    return file_put_contents($activeFile, $content);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($method === 'GET') {
    if ($action === 'get_years') {
        echo json_encode(['success' => true, 'data' => loadYears()]);
        exit;
    }
    if ($action === 'get_active_term') {
        echo json_encode(['success' => true, 'data' => loadActiveTerm()]);
        exit;
    }
    echo json_encode(['success' => false, 'message' => 'Invalid GET action.']);
    exit;
}

if ($method === 'POST') {
    if ($action === 'add_year') {
        $yearName = trim($_POST['year_name'] ?? '');
        $startDate = trim($_POST['start_date'] ?? '');
        $endDate = trim($_POST['end_date'] ?? '');
        if (empty($yearName) || empty($startDate) || empty($endDate)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required.']);
            exit;
        }
        $years = loadYears();
        $newId = count($years) > 0 ? max(array_column($years, 'id')) + 1 : 1;
        $terms = [
            ['id' => 'term1', 'name' => 'Term 1', 'active' => false],
            ['id' => 'term2', 'name' => 'Term 2', 'active' => false],
            ['id' => 'term3', 'name' => 'Term 3', 'active' => false]
        ];
        $newYear = [
            'id' => $newId,
            'year' => $yearName,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'terms' => $terms,
            'created_at' => date('Y-m-d H:i:s')
        ];
        $years[] = $newYear;
        if (saveYears($years)) {
            echo json_encode(['success' => true, 'message' => 'Academic year created.', 'data' => $newYear]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save.']);
        }
        exit;
    }

    if ($action === 'update_term') {
        $yearId = intval($_POST['year_id'] ?? 0);
        $termId = $_POST['term_id'] ?? '';
        if (!$yearId || empty($termId)) {
            echo json_encode(['success' => false, 'message' => 'Year ID and term ID required.']);
            exit;
        }

        // Load all years
        $years = loadYears();
        $targetYearFound = false;
        $activeYearName = null;
        $activeTermName = null;

        // First pass: deactivate all terms in all years
        foreach ($years as &$year) {
            foreach ($year['terms'] as &$term) {
                $term['active'] = false;
            }
        }

        // Second pass: activate the selected term
        foreach ($years as &$year) {
            if ($year['id'] === $yearId) {
                $targetYearFound = true;
                foreach ($year['terms'] as &$term) {
                    if ($term['id'] === $termId) {
                        $term['active'] = true;
                        $activeYearName = $year['year'];
                        $activeTermName = $term['name'];
                        break;
                    }
                }
                break;
            }
        }

        if (!$targetYearFound) {
            echo json_encode(['success' => false, 'message' => 'Year not found.']);
            exit;
        }

        // Save updated years
        if (saveYears($years)) {
            // Update active_term.txt
            if ($activeYearName && $activeTermName) {
                saveActiveTerm($activeYearName . ' - ' . $activeTermName);
            } else {
                saveActiveTerm(''); // Should not happen if we found the term, but just in case
            }
            echo json_encode(['success' => true, 'message' => 'Term activated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to save changes.']);
        }
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid POST action.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unsupported method.']);
?>
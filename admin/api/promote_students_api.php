<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Place this file at: admin/api/promote_students_api.php
// It expects db.php two levels up (same location used by the rest of the project: project_root/db.php)
require_once __DIR__ . '/../../db.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// ------------------------------------------------------------------
// Helper functions (same conventions used by full_report.php)
// ------------------------------------------------------------------

function marksBaseDir() {
    // admin/data/marks/  (this file lives in admin/api/, so go up one level to admin/)
    return __DIR__ . '/../data/marks/';
}

function sanitizeForFile($str) {
    $str = preg_replace('/[^a-zA-Z0-9\-_]/', '_', trim((string) $str));
    $str = preg_replace('/_+/', '_', $str);
    return trim($str, '_');
}

function getStudentRegistrationColumn($pdo) {
    $stmt = $pdo->query('SHOW COLUMNS FROM students');
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $columnsByName = [];
    foreach ($columns as $column) {
        $columnsByName[strtolower($column)] = $column;
    }
    foreach (['student_code', 'registration_number', 'reg_number', 'reg_no', 'student_reg', 'regnumber'] as $candidate) {
        if (isset($columnsByName[$candidate])) {
            return $columnsByName[$candidate];
        }
    }
    return 'student_code';
}

function getClassName($pdo, $classId) {
    $stmt = $pdo->prepare('SELECT class_name FROM classes WHERE id = ? LIMIT 1');
    $stmt->execute([$classId]);
    $className = $stmt->fetchColumn();
    return $className ?: ('Class_' . (int) $classId);
}

function getSubjectName($pdo, $subjectId) {
    $stmt = $pdo->prepare('SELECT subject_name FROM subjects WHERE id = ? LIMIT 1');
    $stmt->execute([$subjectId]);
    $subjectName = $stmt->fetchColumn();
    return $subjectName ?: ('Subject_' . (int) $subjectId);
}

function getYearList($pdo) {
    $dataDir = __DIR__ . '/../data';
    $activeTerm = '';
    $activeTermFile = $dataDir . '/active_term.txt';
    if (file_exists($activeTermFile)) {
        $activeTerm = trim((string) file_get_contents($activeTermFile));
    }

    $years = [];
    $yearsFile = $dataDir . '/academic_years.json';
    if (file_exists($yearsFile)) {
        $json = json_decode((string) file_get_contents($yearsFile), true);
        if (is_array($json)) {
            foreach ($json as $entry) {
                $year = trim((string) ($entry['year'] ?? ''));
                if ($year === '') continue;
                $isActive = !empty($entry['active']);
                if (!$isActive && $activeTerm !== '') {
                    $activeYearFromTerm = '';
                    if (strpos($activeTerm, ' - ') !== false) {
                        $parts = explode(' - ', $activeTerm);
                        $activeYearFromTerm = trim((string) ($parts[0] ?? ''));
                    }
                    if ($activeYearFromTerm !== '' && $year === $activeYearFromTerm) {
                        $isActive = true;
                    }
                }
                $years[] = ['year' => $year, 'active' => $isActive];
            }
        }
    }

    if (!$years) {
        $stmt = $pdo->query('SELECT DISTINCT year FROM cat_marks WHERE year IS NOT NULL AND year != "" ORDER BY year DESC');
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $year) {
            $isActive = ($year === trim((string) basename($activeTerm)) || $year === trim((string) preg_replace('/\s+-\s+.*$/', '', $activeTerm)));
            $years[] = ['year' => $year, 'active' => $isActive];
        }
    }

    if (!$years) {
        $years[] = ['year' => (string) date('Y'), 'active' => true];
    }

    $seen = [];
    $unique = [];
    foreach ($years as $entry) {
        if (!isset($seen[$entry['year']])) {
            $seen[$entry['year']] = true;
            $unique[] = $entry;
        }
    }

    usort($unique, function ($a, $b) {
        return (int) $b['year'] <=> (int) $a['year'];
    });

    return $unique;
}

function readMarksFromCSV($csvPath) {
    $marks = [];
    if ($csvPath && file_exists($csvPath) && ($handle = fopen($csvPath, 'r')) !== false) {
        fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) continue;
            $reg = trim((string) ($row[0] ?? ''));
            if ($reg === '') continue;
            $marks[$reg] = trim((string) ($row[2] ?? ''));
        }
        fclose($handle);
    }
    return $marks;
}

function findCatCsvPath($year, $term, $classId, $subjectId, $category, $pdo) {
    $folder = marksBaseDir() . sanitizeForFile($year) . '/' . sanitizeForFile($term) . '/' . sanitizeForFile(getClassName($pdo, $classId)) . '/' . sanitizeForFile(getSubjectName($pdo, $subjectId));
    if (!is_dir($folder)) return null;

    $safeCategory = sanitizeForFile($category);
    $candidates = glob($folder . '/' . $safeCategory . '_*.csv') ?: [];
    $legacyPath = $folder . '/' . $safeCategory . '.csv';
    if (file_exists($legacyPath)) $candidates[] = $legacyPath;
    if (empty($candidates)) return null;

    usort($candidates, function ($l, $r) { return filemtime($r) <=> filemtime($l); });
    return $candidates[0];
}

function getStudentsForClass($pdo, $classId) {
    $regColumn = getStudentRegistrationColumn($pdo);
    $stmt = $pdo->prepare("SELECT id, $regColumn AS reg_number, student_name, username, photo, gender FROM students WHERE class_id = ? ORDER BY student_name ASC");
    $stmt->execute([$classId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Aggregate marks for every student in a class for a given year (all terms combined)
function computeClassOverview($pdo, $classId, $year) {
    $students = getStudentsForClass($pdo, $classId);
    if (empty($students)) return [];

    $stmt = $pdo->prepare('SELECT category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ?');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totals = [];
    foreach ($students as $s) {
        $totals[$s['reg_number']] = ['obtained' => 0.0, 'possible' => 0.0];
    }

    foreach ($cats as $cat) {
        $csvPath = findCatCsvPath($cat['year'], $cat['term'], (int) $cat['class_id'], (int) $cat['subject_id'], $cat['category_name'], $pdo);
        if (!$csvPath) continue;
        $marks = readMarksFromCSV($csvPath);
        $max = (float) $cat['total_marks'];

        foreach ($students as $s) {
            $reg = $s['reg_number'];
            if (!isset($marks[$reg]) || $marks[$reg] === '') continue;
            $totals[$reg]['obtained'] += (float) $marks[$reg];
            $totals[$reg]['possible'] += $max;
        }
    }

    $rows = [];
    foreach ($students as $s) {
        $reg = $s['reg_number'];
        $obtained = round($totals[$reg]['obtained'], 1);
        $possible = round($totals[$reg]['possible'], 1);
        $percentage = $possible > 0 ? round(($obtained / $possible) * 100, 1) : 0.0;
        $rows[] = [
            'id' => (int) $s['id'],
            'student_code' => $reg,
            'student_name' => $s['student_name'],
            'username' => $s['username'],
            'photo' => $s['photo'],
            'gender' => $s['gender'],
            'obtained' => $obtained,
            'possible' => $possible,
            'percentage' => $percentage,
        ];
    }

    usort($rows, function ($a, $b) {
        if ($a['obtained'] != $b['obtained']) return $b['obtained'] <=> $a['obtained'];
        return $b['percentage'] <=> $a['percentage'];
    });

    $rank = 1;
    $prevScore = null;
    foreach ($rows as $idx => &$row) {
        if ($prevScore !== null && $row['obtained'] == $prevScore) {
            // keep same rank as previous (tie)
        } else {
            $rank = $idx + 1;
        }
        $row['rank'] = $rank;
        $prevScore = $row['obtained'];
    }
    unset($row);

    // Re-sort back to alphabetical for display, rank value is retained
    usort($rows, function ($a, $b) {
        return strcasecmp($a['student_name'], $b['student_name']);
    });

    return $rows;
}

function buildStudentFullReport($pdo, $year, $classId, $regNumber) {
    $stmt = $pdo->prepare('SELECT category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ? ORDER BY term ASC, category_name ASC');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $termGroups = [];
    $overall = ['obtained' => 0.0, 'possible' => 0.0, 'count' => 0];

    foreach ($cats as $cat) {
        $subjectName = getSubjectName($pdo, (int) $cat['subject_id']);
        $csvPath = findCatCsvPath($cat['year'], $cat['term'], (int) $cat['class_id'], (int) $cat['subject_id'], $cat['category_name'], $pdo);
        if (!$csvPath) continue;

        $marks = readMarksFromCSV($csvPath);
        $rawScore = $marks[$regNumber] ?? '';
        if ($rawScore === '') continue;

        $score = (float) $rawScore;
        $max = (float) $cat['total_marks'];
        $termKey = $cat['term'];

        if (!isset($termGroups[$termKey])) {
            $termGroups[$termKey] = ['term' => $termKey, 'subjects' => [], 'obtained' => 0.0, 'possible' => 0.0];
        }
        if (!isset($termGroups[$termKey]['subjects'][$subjectName])) {
            $termGroups[$termKey]['subjects'][$subjectName] = [
                'subject_name' => $subjectName, 'assessments' => [], 'obtained' => 0.0, 'possible' => 0.0
            ];
        }

        $termGroups[$termKey]['subjects'][$subjectName]['assessments'][] = [
            'cat_name' => $cat['category_name'],
            'score' => $score,
            'max' => $max,
            'percentage' => $max > 0 ? round(($score / $max) * 100, 1) : 0.0,
        ];
        $termGroups[$termKey]['subjects'][$subjectName]['obtained'] += $score;
        $termGroups[$termKey]['subjects'][$subjectName]['possible'] += $max;
        $termGroups[$termKey]['obtained'] += $score;
        $termGroups[$termKey]['possible'] += $max;
        $overall['obtained'] += $score;
        $overall['possible'] += $max;
        $overall['count'] += 1;
    }

    $termReport = [];
    foreach ($termGroups as $termKey => $group) {
        $termReport[] = [
            'term' => $termKey,
            'subjects' => array_values($group['subjects']),
            'obtained' => round($group['obtained'], 1),
            'possible' => round($group['possible'], 1),
            'percentage' => $group['possible'] > 0 ? round(($group['obtained'] / $group['possible']) * 100, 1) : 0.0,
            'rank' => null,
        ];
    }
    usort($termReport, function ($a, $b) {
        $order = ['Term 1' => 1, 'Term 2' => 2, 'Term 3' => 3];
        return ($order[$a['term']] ?? 99) <=> ($order[$b['term']] ?? 99);
    });

    $overallPercentage = $overall['possible'] > 0 ? round(($overall['obtained'] / $overall['possible']) * 100, 1) : 0.0;

    return [
        'summary' => [
            'obtained' => round($overall['obtained'], 1),
            'possible' => round($overall['possible'], 1),
            'percentage' => $overallPercentage,
            'count' => $overall['count'],
            'rank' => null,
        ],
        'terms' => $termReport,
    ];
}

function formatPhotoPath($photo) {
    if (!$photo) return '';
    $clean = ltrim($photo, '/');
    return $clean; // relative to admin/ (matches how students.php serves photos)
}

// ------------------------------------------------------------------
// Router
// ------------------------------------------------------------------

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';

    if ($action === 'get_years') {
        echo json_encode(['success' => true, 'years' => getYearList($pdo)]);
        exit;
    }

    if ($action === 'get_classes') {
        $stmt = $pdo->query('SELECT id, class_name FROM classes ORDER BY class_name ASC');
        echo json_encode(['success' => true, 'classes' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    if ($action === 'get_class_overview') {
        $classId = (int) ($_GET['class_id'] ?? 0);
        $year = trim((string) ($_GET['year'] ?? ''));
        if ($classId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Missing class_id.']);
            exit;
        }
        $rows = computeClassOverview($pdo, $classId, $year);
        foreach ($rows as &$r) {
            $r['photo'] = formatPhotoPath($r['photo']);
        }
        unset($r);
        echo json_encode(['success' => true, 'students' => $rows]);
        exit;
    }

    if ($action === 'get_student_report') {
        $classId = (int) ($_GET['class_id'] ?? 0);
        $year = trim((string) ($_GET['year'] ?? ''));
        $studentId = (int) ($_GET['student_id'] ?? 0);

        if ($classId <= 0 || $studentId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Missing required filters.']);
            exit;
        }

        $regColumn = getStudentRegistrationColumn($pdo);
        $stmt = $pdo->prepare("SELECT id, student_name, username, photo, $regColumn AS reg_number FROM students WHERE id = ? LIMIT 1");
        $stmt->execute([$studentId]);
        $studentRow = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$studentRow) {
            echo json_encode(['success' => false, 'message' => 'Student not found.']);
            exit;
        }

        $studentInfo = [
            'student_name' => $studentRow['student_name'],
            'username' => $studentRow['username'],
            'photo' => formatPhotoPath($studentRow['photo']),
            'student_code' => $studentRow['reg_number'],
            'class_name' => getClassName($pdo, $classId),
        ];

        echo json_encode([
            'success' => true,
            'student' => $studentInfo,
            'report' => buildStudentFullReport($pdo, $year, $classId, $studentRow['reg_number']),
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    exit;
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $action = $payload['action'] ?? '';

    if ($action === 'promote') {
        $studentIds = $payload['student_ids'] ?? [];
        $targetClassId = (int) ($payload['target_class_id'] ?? 0);

        if (!is_array($studentIds) || empty($studentIds)) {
            echo json_encode(['success' => false, 'message' => 'No students selected.']);
            exit;
        }
        if ($targetClassId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Please choose a target class.']);
            exit;
        }

        // Validate target class exists
        $stmt = $pdo->prepare('SELECT id, class_name FROM classes WHERE id = ? LIMIT 1');
        $stmt->execute([$targetClassId]);
        $targetClass = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$targetClass) {
            echo json_encode(['success' => false, 'message' => 'Target class does not exist.']);
            exit;
        }

        // Sanitize ids to integers only
        $ids = array_values(array_unique(array_filter(array_map('intval', $studentIds), function ($v) {
            return $v > 0;
        })));

        if (empty($ids)) {
            echo json_encode(['success' => false, 'message' => 'No valid students selected.']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $sql = "UPDATE students SET class_id = ? WHERE id IN ($placeholders)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_merge([$targetClassId], $ids));

            $promotedCount = $stmt->rowCount();

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => 'Students promoted successfully.',
                'promoted_count' => count($ids),
                'rows_changed' => $promotedCount,
                'target_class' => $targetClass['class_name'],
            ]);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Promotion failed: ' . $e->getMessage()]);
            exit;
        }
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unsupported method.']);
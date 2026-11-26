<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

require_once __DIR__ . '/../../db.php';

// Base Directory Helpers
function marksBaseDir() {
    return __DIR__ . '/../../admin/data/marks/';
}

function informationBaseDir() {
    $dir = __DIR__ . '/../../admin/data/information/';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    return $dir;
}

function sanitizeForFile($str) {
    $str = preg_replace('/[^a-zA-Z0-9\-_]/', '_', trim((string)$str));
    $str = preg_replace('/_+/', '_', $str);
    return trim($str, '_');
}

function getClassName($id, $pdo) {
    $stmt = $pdo->prepare("SELECT class_name FROM classes WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ?: "Class_$id";
}

function getSubjectName($id, $pdo) {
    $stmt = $pdo->prepare("SELECT subject_name FROM subjects WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ?: "Subject_$id";
}

function getStudentsFromCSV($year, $className) {
    $safeYear = sanitizeForFile($year);
    $safeClass = sanitizeForFile($className);
    $exportDir = informationBaseDir() . "{$safeYear}/{$safeClass}/";
    
    if (!is_dir($exportDir)) {
        mkdir($exportDir, 0777, true);
    }

    $csvPath = $exportDir . 'students.csv';
    $students = [];

    if (file_exists($csvPath)) {
        if (($handle = fopen($csvPath, 'r')) !== false) {
            fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) >= 9) {
                    $students[] = [
                        'id'           => $row[0],
                        'reg_number'   => $row[1],
                        'full_name'    => $row[2],
                        'gender'       => $row[3],
                        'dob'          => $row[4],
                        'father_name'  => $row[5],
                        'mother_name'  => $row[6],
                        'parent_phone' => $row[7],
                        'username'     => $row[8],
                        'photo'        => ''
                    ];
                }
            }
            fclose($handle);
        }
    }
    return $students;
}

function readMarksFromCSV($csvPath) {
    $marks = [];
    if ($csvPath && file_exists($csvPath)) {
        if (($handle = fopen($csvPath, 'r')) !== false) {
            fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) >= 3) {
                    $marks[trim($row[0])] = $row[2];
                }
            }
            fclose($handle);
        }
    }
    return $marks;
}

function findCatCsvPath($year, $term, $classId, $subjectId, $category, $pdo) {
    $folder = marksBaseDir() . sanitizeForFile($year) . '/' . sanitizeForFile($term) . '/' 
           . sanitizeForFile(getClassName($classId, $pdo)) . '/' . sanitizeForFile(getSubjectName($subjectId, $pdo));
    if (!is_dir($folder)) return null;
    
    $safeCategory = sanitizeForFile($category);
    $candidates = glob($folder . '/' . $safeCategory . '_*.csv') ?: [];
    $legacyPath = $folder . '/' . $safeCategory . '.csv';
    if (file_exists($legacyPath)) $candidates[] = $legacyPath;
    if (empty($candidates)) return null;
    
    usort($candidates, function ($left, $right) { return filemtime($right) <=> filemtime($left); });
    return $candidates[0];
}

$jsonInput = json_decode(file_get_contents('php://input'), true);
if (is_array($jsonInput)) $_POST = array_merge($_POST, $jsonInput);
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    if ($action === 'get_years') {
        $years = [];
        $baseDir = informationBaseDir();
        if (is_dir($baseDir)) {
            $dirs = glob($baseDir . '*', GLOB_ONLYDIR);
            foreach ($dirs as $d) {
                $years[] = basename($d);
            }
        }
        if (empty($years)) {
            $stmt = $pdo->query("SELECT DISTINCT year FROM cat_marks ORDER BY year DESC");
            $years = $stmt->fetchAll(PDO::FETCH_COLUMN);
        }
        if (empty($years)) $years = [date('Y')];
        
        echo json_encode(['success' => true, 'years' => array_values(array_unique($years))]);
        exit;
    }

    if ($action === 'get_classes_by_year') {
        $year = trim($_GET['year'] ?? '');
        $safeYear = sanitizeForFile($year);
        $classesFolder = informationBaseDir() . $safeYear . '/';
        $classes = [];

        if (is_dir($classesFolder)) {
            $dirs = glob($classesFolder . '*', GLOB_ONLYDIR);
            foreach ($dirs as $d) {
                $cName = basename($d);
                $stmt = $pdo->prepare("SELECT id FROM classes WHERE class_name = ?");
                $stmt->execute([$cName]);
                $cId = $stmt->fetchColumn() ?: 0;

                $classes[] = [
                    'id' => $cId,
                    'class_name' => $cName
                ];
            }
        }

        if (empty($classes)) {
            $stmt = $pdo->prepare("
                SELECT DISTINCT c.id, c.class_name 
                FROM cat_marks cm
                JOIN classes c ON cm.class_id = c.id
                WHERE cm.year = ?
                ORDER BY c.class_name ASC
            ");
            $stmt->execute([$year]);
            $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        echo json_encode(['success' => true, 'classes' => $classes]);
        exit;
    }

    if ($action === 'get_students_by_class') {
        $classId = (int)($_GET['class_id'] ?? 0);
        $className = trim($_GET['class_name'] ?? '');
        $year = trim($_GET['year'] ?? date('Y'));

        if (!$className && $classId > 0) {
            $className = getClassName($classId, $pdo);
        }

        if (empty($className)) throw new Exception("Class name or ID is required");

        $students = getStudentsFromCSV($year, $className);

        foreach ($students as &$s) {
            $s['photo_url'] = 'https://ui-avatars.com/api/?name=' . urlencode($s['full_name']) . '&background=3b82f6&color=ffffff&size=128';
        }

        echo json_encode(['success' => true, 'students' => $students]);
        exit;
    }

    // CALCULATE MARKS & RANK POSITIONS FOR EVERY STUDENT
    if ($action === 'get_student_marks') {
        $targetReg = trim($_GET['reg_number'] ?? '');
        $year = trim($_GET['year'] ?? '');
        $className = trim($_GET['class_name'] ?? '');
        $classId = (int)($_GET['class_id'] ?? 0);

        if (!$className && $classId > 0) {
            $className = getClassName($classId, $pdo);
        }

        if (!$targetReg || !$year) throw new Exception("Student Reg Number and Year required");

        $students = getStudentsFromCSV($year, $className);
        $studentInfo = null;
        foreach ($students as $s) {
            if ($s['reg_number'] === $targetReg) {
                $studentInfo = $s;
                break;
            }
        }

        $catsStmt = $pdo->prepare("SELECT id, category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? ORDER BY term ASC, id ASC");
        $catsStmt->execute([$year]);
        $allCats = $catsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Store overall totals for all students to compute rank per term
        $allStudentsTermTotals = []; 
        $report = [];

        foreach ($allCats as $cat) {
            $csvPath = findCatCsvPath($cat['year'], $cat['term'], $cat['class_id'], $cat['subject_id'], $cat['category_name'], $pdo);
            if (!$csvPath) continue;

            $marksMap = readMarksFromCSV($csvPath);
            $tm = $cat['term'];
            $subjName = getSubjectName($cat['subject_id'], $pdo);

            // Accumulate score for every student in the class for ranking
            foreach ($marksMap as $reg => $score) {
                if ($score !== '') {
                    if (!isset($allStudentsTermTotals[$tm][$reg])) {
                        $allStudentsTermTotals[$tm][$reg] = 0;
                    }
                    $allStudentsTermTotals[$tm][$reg] += (float)$score;
                }
            }

            // Report details for target student
            if (isset($marksMap[$targetReg]) && $marksMap[$targetReg] !== '') {
                $obtainedMark = (float)$marksMap[$targetReg];

                if (!isset($report[$tm])) $report[$tm] = [];
                if (!isset($report[$tm][$subjName])) {
                    $report[$tm][$subjName] = [
                        'subject_name'   => $subjName,
                        'assessments'    => [],
                        'total_obtained' => 0,
                        'total_possible' => 0
                    ];
                }

                $report[$tm][$subjName]['assessments'][] = [
                    'cat_name'  => $cat['category_name'],
                    'score'     => $obtainedMark,
                    'max_score' => (float)$cat['total_marks']
                ];
                $report[$tm][$subjName]['total_obtained'] += $obtainedMark;
                $report[$tm][$subjName]['total_possible'] += (float)$cat['total_marks'];
            }
        }

        // Calculate Rank/Position for target student per term
        $positions = [];
        foreach ($allStudentsTermTotals as $tm => $scores) {
            arsort($scores); // Sort high scores to low scores
            $rank = 1;
            $totalClassStudents = count($scores);
            foreach ($scores as $reg => $tot) {
                if ($reg === $targetReg) {
                    $positions[$tm] = [
                        'rank' => $rank,
                        'out_of' => $totalClassStudents
                    ];
                    break;
                }
                $rank++;
            }
        }

        echo json_encode([
            'success' => true,
            'student' => [
                'full_name'  => $studentInfo['full_name'] ?? 'N/A',
                'reg_number' => $targetReg,
                'class_name' => $className
            ],
            'year'      => $year,
            'report'    => $report,
            'positions' => $positions
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
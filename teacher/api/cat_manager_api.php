<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// --------------------------------------------------------------
// 1. AUTHENTICATION
// --------------------------------------------------------------
if (!isset($_SESSION['teacher_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
$teacher_id = (int) $_SESSION['teacher_id'];
require_once '../../db.php';

// --------------------------------------------------------------
// 2. HELPER FUNCTIONS & SECURITY CHECKS
// --------------------------------------------------------------

/** Base directory for marks storage */
function marksBaseDir() {
    return __DIR__ . '/../../admin/data/marks/';
}

/** Sanitize a string for folder/filename */
function sanitizeForFile($str) {
    $str = preg_replace('/[^a-zA-Z0-9\-_]/', '_', trim((string)$str));
    $str = preg_replace('/_+/', '_', $str);
    return trim($str, '_');
}

/** Ensure path stays within allowed base directory to prevent path traversal */
function validatePathWithinBase($path, $baseDir) {
    $realBase = realpath($baseDir);
    if ($realBase === false) {
        return false;
    }
    
    // Resolve absolute path (for non-existent files, check parent directory)
    $dirToCheck = file_exists($path) ? $path : dirname($path);
    $realPath = realpath($dirToCheck);
    
    if ($realPath === false || strpos($realPath, $realBase) !== 0) {
        return false;
    }
    return true;
}

/** Verify if current teacher is authorized to access the given class/subject */
function isTeacherAuthorizedForClassSubject($pdo, $teacherId, $classId, $subjectId) {
    $stmt = $pdo->prepare("
        SELECT 1 
        FROM subject_teacher_assignments 
        WHERE teacher_id = ? AND subject_id = ? AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$teacherId, $subjectId]);
    return (bool) $stmt->fetchColumn();
}

/** Build full path to subject folder */
function subjectFolder($year, $term, $className, $subjectName) {
    return marksBaseDir() . sanitizeForFile($year) . '/' . sanitizeForFile($term) . '/' 
           . sanitizeForFile($className) . '/' . sanitizeForFile($subjectName);
}

/** Ensure directory exists */
function ensureDir($path) {
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }
}

/** Find a CAT CSV using the file-backed marks folder convention. */
function findCatCsvPath($year, $term, $classId, $subjectId, $category, $pdo) {
    $folder = subjectFolder(
        $year,
        $term,
        getClassName($classId, $pdo),
        getSubjectName($subjectId, $pdo)
    );
    
    if (!is_dir($folder)) {
        return null;
    }

    $safeCategory = sanitizeForFile($category);
    $candidates = glob($folder . '/' . $safeCategory . '_*.csv') ?: [];
    $legacyPath = $folder . '/' . $safeCategory . '.csv';
    
    if (file_exists($legacyPath)) {
        $candidates[] = $legacyPath;
    }

    usort($candidates, function ($left, $right) {
        return filemtime($right) <=> filemtime($left);
    });

    $selected = $candidates[0] ?? null;
    
    // Verify file boundary security
    if ($selected && !validatePathWithinBase($selected, marksBaseDir())) {
        return null;
    }

    return $selected;
}

/** Get class name by ID */
function getClassName($id, $pdo) {
    $stmt = $pdo->prepare("SELECT class_name FROM classes WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ?: "Class_$id";
}

/** Get subject name by ID */
function getSubjectName($id, $pdo) {
    $stmt = $pdo->prepare("SELECT subject_name FROM subjects WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ?: "Subject_$id";
}

/** Detect the registration column from the students table schema. */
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

    throw new PDOException('The students table has no supported registration column.');
}

/** Get students of a class (correct columns) */
function getStudents($classId, $pdo) {
    $regCol = getStudentRegistrationColumn($pdo);
    $stmt = $pdo->prepare("
        SELECT $regCol AS reg_number, student_name AS full_name
        FROM students
        WHERE class_id = ?
        ORDER BY student_name
    ");
    $stmt->execute([$classId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Read marks from CSV into associative array [reg_number => mark] */
function readMarksFromCSV($csvPath) {
    $marks = [];
    if ($csvPath && file_exists($csvPath)) {
        if (($handle = fopen($csvPath, 'r')) !== false) {
            fgetcsv($handle); // skip header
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

// --------------------------------------------------------------
// 3. ACTION HANDLERS
// --------------------------------------------------------------

/**
 * ACTION: create_cat
 */
function handleCreateCat($pdo, $teacher_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        return ['success' => false, 'message' => 'Invalid JSON'];
    }

    $category  = trim($data['category_name'] ?? '');
    $total     = floatval($data['total_marks'] ?? 0);
    $classId   = intval($data['class_id'] ?? 0);
    $subjectId = intval($data['subject_id'] ?? 0);
    $year      = trim($data['year'] ?? '');
    $term      = trim($data['term'] ?? '');

    if (!$category || $total <= 0 || !$classId || !$subjectId || !$year || !$term) {
        return ['success' => false, 'message' => 'Missing or invalid input'];
    }

    if (!isTeacherAuthorizedForClassSubject($pdo, $teacher_id, $classId, $subjectId)) {
        return ['success' => false, 'message' => 'Unauthorized access for this class/subject'];
    }

    $className   = sanitizeForFile(getClassName($classId, $pdo));
    $subjectName = sanitizeForFile(getSubjectName($subjectId, $pdo));

    $folder = subjectFolder($year, $term, $className, $subjectName);
    ensureDir($folder);

    $timestamp = date('Y-m-d_H-i-s');
    $safeCat = sanitizeForFile($category);
    $baseName = $safeCat . '_' . $timestamp;
    $csvFile = $folder . '/' . $baseName . '.csv';
    $metaFile = $folder . '/' . $baseName . '.meta';

    if (!validatePathWithinBase($csvFile, marksBaseDir())) {
        return ['success' => false, 'message' => 'Invalid path specified'];
    }

    $students = getStudents($classId, $pdo);
    if (!$students) {
        return ['success' => false, 'message' => 'No students found for this class'];
    }

    $f = fopen($csvFile, 'w');
    fputcsv($f, ['reg_number', 'student_name', 'marks']);
    foreach ($students as $s) {
        fputcsv($f, [$s['reg_number'], $s['full_name'], '']);
    }
    fclose($f);

    $meta = [
        'category_name' => $category,
        'total_marks'   => $total,
        'class_id'      => $classId,
        'subject_id'    => $subjectId,
        'year'          => $year,
        'term'          => $term,
        'created_at'    => date('Y-m-d H:i:s'),
    ];
    file_put_contents($metaFile, json_encode($meta, JSON_PRETTY_PRINT));

    $stmt = $pdo->prepare("
        INSERT INTO cat_marks
        (category_name, total_marks, class_id, subject_id, year, term, teacher_id, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$category, $total, $classId, $subjectId, $year, $term, $teacher_id]);
    $catId = $pdo->lastInsertId();

    return ['success' => true, 'message' => 'CAT created successfully', 'cat_id' => $catId, 'base_name' => $baseName];
}

/**
 * ACTION: get_cats
 */
function handleGetCats($pdo, $teacher_id) {
    $classes = [];
    $csvFile = __DIR__ . '/../../admin/nyacyina/setting/teacher_class_assignments.csv';
    
    if (file_exists($csvFile)) {
        if (($handle = fopen($csvFile, 'r')) !== false) {
            while (($row = fgetcsv($handle)) !== false) {
                if (empty(array_filter($row)) || (isset($row[0]) && strtolower(trim($row[0])) === 'id')) continue;
                if (count($row) < 5) continue;
                $csvTeacherId = (int)trim($row[1]);
                $csvClassId   = (int)trim($row[3]);
                if ($csvTeacherId !== $teacher_id) continue;
                
                $found = false;
                foreach ($classes as $c) if ($c['class_id'] == $csvClassId) { $found = true; break; }
                if (!$found) {
                    $classes[] = ['class_id' => $csvClassId, 'class_name' => trim($row[4])];
                }
            }
            fclose($handle);
        }
    }
    
    if (empty($classes)) {
        return ['success' => true, 'cats' => []];
    }
    $classIds = array_column($classes, 'class_id');

    $stmt = $pdo->prepare("
        SELECT DISTINCT s.id AS subject_id, s.subject_name
        FROM subject_teacher_assignments sta
        JOIN subjects s ON sta.subject_id = s.id
        WHERE sta.teacher_id = ? AND sta.is_active = 1
    ");
    $stmt->execute([$teacher_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($subjects)) {
        return ['success' => true, 'cats' => []];
    }
    $subjectIds = array_column($subjects, 'subject_id');

    $placeholders1 = implode(',', array_fill(0, count($classIds), '?'));
    $placeholders2 = implode(',', array_fill(0, count($subjectIds), '?'));
    $sql = "
        SELECT id, category_name AS name, total_marks, class_id, subject_id, year, term
        FROM cat_marks
        WHERE class_id IN ($placeholders1) AND subject_id IN ($placeholders2)
        ORDER BY created_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $params = array_merge($classIds, $subjectIds);
    $stmt->execute($params);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cats as &$cat) {
        $cat['file_path'] = findCatCsvPath(
            $cat['year'], $cat['term'], $cat['class_id'], $cat['subject_id'],
            $cat['name'], $pdo
        );
    }
    unset($cat);

    return ['success' => true, 'cats' => $cats];
}

/**
 * ACTION: get_students_marks
 */
function handleGetStudentsMarks($pdo, $teacher_id) {
    $classId   = intval($_GET['class_id'] ?? 0);
    $catName   = trim($_GET['cat_name'] ?? '');
    $year      = trim($_GET['year'] ?? '');
    $term      = trim($_GET['term'] ?? '');
    $subjectId = intval($_GET['subject_id'] ?? 0);

    if (!$classId || !$catName || !$year || !$term || !$subjectId) {
        return ['success' => false, 'message' => 'Missing parameters'];
    }

    if (!isTeacherAuthorizedForClassSubject($pdo, $teacher_id, $classId, $subjectId)) {
        return ['success' => false, 'message' => 'Unauthorized access'];
    }

    $stmt = $pdo->prepare("
        SELECT category_name, year, term, class_id, subject_id
        FROM cat_marks
        WHERE class_id = ? AND subject_id = ? AND year = ? AND term = ?
          AND category_name = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$classId, $subjectId, $year, $term, $catName]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$cat) {
        return ['success' => false, 'message' => 'CAT not found in database'];
    }

    $csvPath = findCatCsvPath(
        $cat['year'], $cat['term'], $cat['class_id'], $cat['subject_id'],
        $cat['category_name'], $pdo
    );
    if (!$csvPath) {
        return ['success' => false, 'message' => 'CAT file not found'];
    }

    $students = getStudents($classId, $pdo);
    $marksMap = readMarksFromCSV($csvPath);

    $result = [];
    foreach ($students as $s) {
        $result[] = [
            'full_name'   => $s['full_name'],
            'reg_number'  => $s['reg_number'],
            'marks'       => isset($marksMap[$s['reg_number']]) ? (float)$marksMap[$s['reg_number']] : null,
            'photo_url'   => '',
        ];
    }
    return ['success' => true, 'students' => $result];
}

/**
 * ACTION: save_marks
 */
function handleSaveMarks($pdo, $teacher_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        return ['success' => false, 'message' => 'Invalid JSON'];
    }
    $catName   = trim($data['cat_name'] ?? '');
    $classId   = intval($data['class_id'] ?? 0);
    $subjectId = intval($data['subject_id'] ?? 0);
    $year      = trim($data['year'] ?? '');
    $term      = trim($data['term'] ?? '');
    $marksData = $data['marks'] ?? [];

    if (!$catName || !$classId || !$subjectId || !$year || !$term) {
        return ['success' => false, 'message' => 'Missing parameters'];
    }

    if (!isTeacherAuthorizedForClassSubject($pdo, $teacher_id, $classId, $subjectId)) {
        return ['success' => false, 'message' => 'Unauthorized access'];
    }

    $stmt = $pdo->prepare("
        SELECT category_name, year, term, class_id, subject_id
        FROM cat_marks
        WHERE class_id = ? AND subject_id = ? AND year = ? AND term = ?
          AND category_name = ?
        ORDER BY id DESC
        LIMIT 1
    ");
    $stmt->execute([$classId, $subjectId, $year, $term, $catName]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$cat) {
        return ['success' => false, 'message' => 'CAT not found in database'];
    }

    $csvPath = findCatCsvPath(
        $cat['year'], $cat['term'], $cat['class_id'], $cat['subject_id'],
        $cat['category_name'], $pdo
    );

    if (!$csvPath || !file_exists($csvPath)) {
        return ['success' => false, 'message' => 'CAT file not found'];
    }

    $f = fopen($csvPath, 'w');
    fputcsv($f, ['reg_number', 'student_name', 'marks']);
    foreach ($marksData as $row) {
        fputcsv($f, [
            sanitizeForFile($row['reg_number'] ?? ''),
            trim($row['full_name'] ?? ''),
            floatval($row['marks'] ?? 0)
        ]);
    }
    fclose($f);

    return ['success' => true, 'message' => 'Marks saved successfully'];
}

/**
 * ACTION: delete_cat
 */
function handleDeleteCat($pdo, $teacher_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data) {
        return ['success' => false, 'message' => 'Invalid JSON'];
    }
    $catId     = intval($data['cat_id'] ?? 0);
    $password  = trim($data['password'] ?? '');
    $year      = trim($data['year'] ?? '');
    $term      = trim($data['term'] ?? '');
    $classId   = intval($data['class_id'] ?? 0);
    $subjectId = intval($data['subject_id'] ?? 0);

    if (!$catId || !$password || !$year || !$term || !$classId || !$subjectId) {
        return ['success' => false, 'message' => 'Missing parameters'];
    }

    if (!isTeacherAuthorizedForClassSubject($pdo, $teacher_id, $classId, $subjectId)) {
        return ['success' => false, 'message' => 'Unauthorized access'];
    }

    // Verify teacher password securely using password_verify()
    $stmt = $pdo->prepare("SELECT password FROM teachers WHERE id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$teacher || !password_verify($password, $teacher['password'])) {
        return ['success' => false, 'message' => 'Invalid password'];
    }

    $stmt = $pdo->prepare("SELECT category_name, year, term, class_id, subject_id FROM cat_marks WHERE id = ?");
    $stmt->execute([$catId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['success' => false, 'message' => 'CAT not found in database'];
    }

    $csvFile = findCatCsvPath(
        $row['year'], $row['term'], $row['class_id'], $row['subject_id'],
        $row['category_name'], $pdo
    );

    if ($csvFile) {
        $metaFile = pathinfo($csvFile, PATHINFO_DIRNAME) . '/' . pathinfo($csvFile, PATHINFO_FILENAME) . '.meta';
        if (file_exists($csvFile) && validatePathWithinBase($csvFile, marksBaseDir())) {
            unlink($csvFile);
        }
        if (file_exists($metaFile) && validatePathWithinBase($metaFile, marksBaseDir())) {
            unlink($metaFile);
        }
    }

    $stmt = $pdo->prepare("DELETE FROM cat_marks WHERE id = ?");
    $stmt->execute([$catId]);

    return ['success' => true, 'message' => 'CAT deleted successfully'];
}

/**
 * ACTION: get_dashboard_data
 */
function handleGetDashboardData($pdo, $teacher_id) {
    $classId   = intval($_GET['class_id'] ?? 0);
    $subjectId = intval($_GET['subject_id'] ?? 0);
    $year      = trim($_GET['year'] ?? '');
    $term      = trim($_GET['term'] ?? '');

    if (!$classId || !$subjectId || !$year || !$term) {
        return ['success' => false, 'message' => 'Missing parameters'];
    }

    if (!isTeacherAuthorizedForClassSubject($pdo, $teacher_id, $classId, $subjectId)) {
        return ['success' => false, 'message' => 'Unauthorized access'];
    }

    $stmt = $pdo->prepare("
        SELECT id, category_name, total_marks
        FROM cat_marks
        WHERE class_id = ? AND subject_id = ? AND year = ? AND term = ?
        ORDER BY id
    ");
    $stmt->execute([$classId, $subjectId, $year, $term]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($cats)) {
        return ['success' => true, 'students' => [], 'cats' => []];
    }

    $students = getStudents($classId, $pdo);
    if (empty($students)) {
        return ['success' => true, 'students' => [], 'cats' => $cats];
    }

    $resultStudents = [];
    foreach ($students as $s) {
        $marks = [];
        foreach ($cats as $cat) {
            $csvPath = findCatCsvPath(
                $year,
                $term,
                $classId,
                $subjectId,
                $cat['category_name'],
                $pdo
            );
            $marksMap = readMarksFromCSV($csvPath);
            $marks[$cat['id']] = [
                'mark'       => isset($marksMap[$s['reg_number']]) ? (float)$marksMap[$s['reg_number']] : null,
                'max_marks'  => $cat['total_marks']
            ];
        }
        $resultStudents[] = [
            'full_name'   => $s['full_name'],
            'reg_number'  => $s['reg_number'],
            'marks'       => $marks
        ];
    }

    return ['success' => true, 'students' => $resultStudents, 'cats' => $cats];
}

// --------------------------------------------------------------
// 4. ROUTING
// --------------------------------------------------------------

$jsonInput = json_decode(file_get_contents('php://input'), true);
if (is_array($jsonInput)) {
    $_POST = array_merge($_POST, $jsonInput);
}

$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : '');
$response = ['success' => false, 'message' => 'Invalid action'];

try {
    switch ($action) {
        case 'create_cat':
            $response = handleCreateCat($pdo, $teacher_id);
            break;
        case 'get_cats':
            $response = handleGetCats($pdo, $teacher_id);
            break;
        case 'get_students_marks':
            $response = handleGetStudentsMarks($pdo, $teacher_id);
            break;
        case 'save_marks':
            $response = handleSaveMarks($pdo, $teacher_id);
            break;
        case 'delete_cat':
            $response = handleDeleteCat($pdo, $teacher_id);
            break;
        case 'get_dashboard_data':
            $response = handleGetDashboardData($pdo, $teacher_id);
            break;
        default:
            $response = ['success' => false, 'message' => 'Unknown action'];
    }
} catch (Exception $e) {
    $response = ['success' => false, 'message' => 'An error occurred while processing your request.'];
}

echo json_encode($response);
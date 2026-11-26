<?php
// ============================================================================
// student_report_api.php
// Backs the "get_years / get_classes_by_year / get_students_by_class /
// get_student_marks" AJAX calls used by student_marks.php, view_all_marks.php,
// and parent_student_marks.php.
//
// ASSUMED SCHEMA (adjust to match your real database if different):
//   students(id, student_name, student_code, class_id, photo)
//   classes(id, class_name)
//   subjects(id, subject_name, subject_code)
//   marks_categories(id, category_name, total_marks, class_id, subject_id)
//   marks(id, student_id, category_id, score, term, academic_year)
//
// This file NEVER prints raw HTML errors — every response is JSON, even on
// failure, so the frontend never chokes on "Unexpected token '<'".
// ============================================================================

session_start();

// Force JSON output no matter what happens below.
ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');

function fail(string $message, int $httpCode = 200): void {
    http_response_code($httpCode);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Convert PHP warnings/notices into a JSON failure instead of HTML output.
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    fail("PHP error: $errstr in $errfile on line $errline");
});

set_exception_handler(function ($e) {
    fail("Exception: " . $e->getMessage());
});

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        http_response_code(200);
        echo json_encode(['success' => false, 'message' => 'Fatal error: ' . $error['message']]);
    }
});

// ----------------------------------------------------------------------
// Basic auth guard: must be logged in as student, parent, or teacher.
// ----------------------------------------------------------------------
$isStudent = isset($_SESSION['student_id']);
$isParent  = isset($_SESSION['parent_id']) && isset($_SESSION['parent_student_id']);
$isTeacher = isset($_SESSION['teacher_id']);

if (!$isStudent && !$isParent && !$isTeacher) {
    fail('Not authenticated.', 401);
}

require_once '../db.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    fail('Database connection not available.');
}

$action = $_GET['action'] ?? '';

switch ($action) {

    // ------------------------------------------------------------------
    // get_years — list all academic years that have any marks recorded
    // ------------------------------------------------------------------
    case 'get_years': {
        $stmt = $pdo->query("
            SELECT DISTINCT academic_year
            FROM marks
            WHERE academic_year IS NOT NULL AND academic_year <> ''
            ORDER BY academic_year DESC
        ");
        $years = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo json_encode(['success' => true, 'years' => $years]);
        break;
    }

    // ------------------------------------------------------------------
    // get_classes_by_year — used by teacher's view_all_marks.php
    // ------------------------------------------------------------------
    case 'get_classes_by_year': {
        $year = $_GET['year'] ?? '';
        if ($year === '') fail('Missing year parameter.');

        $stmt = $pdo->prepare("
            SELECT DISTINCT c.id, c.class_name
            FROM classes c
            INNER JOIN marks_categories mc ON mc.class_id = c.id
            INNER JOIN marks m ON m.category_id = mc.id
            WHERE m.academic_year = :year
            ORDER BY c.class_name ASC
        ");
        $stmt->execute(['year' => $year]);
        $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'classes' => $classes]);
        break;
    }

    // ------------------------------------------------------------------
    // get_students_by_class — used by teacher's view_all_marks.php
    // ------------------------------------------------------------------
    case 'get_students_by_class': {
        $classId = (int) ($_GET['class_id'] ?? 0);
        if ($classId <= 0) fail('Missing or invalid class_id.');

        $stmt = $pdo->prepare("
            SELECT id, student_name AS full_name, student_code AS reg_number, photo
            FROM students
            WHERE class_id = :class_id
            ORDER BY student_name ASC
        ");
        $stmt->execute(['class_id' => $classId]);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($students as &$s) {
            $s['photo_url'] = !empty($s['photo'])
                ? '/nyacyina/admin/' . ltrim($s['photo'], '/')
                : '/nyacyina/admin/uploads/default.png';
            unset($s['photo']);
        }
        unset($s);

        echo json_encode(['success' => true, 'students' => $students]);
        break;
    }

    // ------------------------------------------------------------------
    // get_student_marks — the main report card + rank builder
    // ------------------------------------------------------------------
    case 'get_student_marks': {
        $regNumber = trim($_GET['reg_number'] ?? '');
        $year      = trim($_GET['year'] ?? '');
        $classId   = (int) ($_GET['class_id'] ?? 0);

        if ($regNumber === '') fail('Missing reg_number.');
        if ($year === '')      fail('Missing year.');

        // --- If the caller is a parent, verify this reg_number actually
        //     belongs to their linked child (prevents viewing other kids).
        if ($isParent) {
            $check = $pdo->prepare("SELECT student_code FROM students WHERE id = :id LIMIT 1");
            $check->execute(['id' => (int) $_SESSION['parent_student_id']]);
            $ownCode = $check->fetchColumn();
            if ($ownCode === false || trim($ownCode) !== $regNumber) {
                fail('You are not authorized to view this student.', 403);
            }
        }

        // --- Resolve the student record
        $stmt = $pdo->prepare("
            SELECT s.id, s.student_name AS full_name, s.student_code AS reg_number,
                   s.class_id, c.class_name
            FROM students s
            LEFT JOIN classes c ON c.id = s.class_id
            WHERE s.student_code = :reg
            LIMIT 1
        ");
        $stmt->execute(['reg' => $regNumber]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$student) fail('Student not found.');

        if ($classId <= 0) {
            $classId = (int) $student['class_id'];
        }

        // --- Pull every mark for this student in this year, joined to
        //     subject + category info, so we can group by term -> subject.
        $stmt = $pdo->prepare("
            SELECT m.term, m.score,
                   mc.category_name, mc.total_marks,
                   sub.id AS subject_id, sub.subject_name
            FROM marks m
            INNER JOIN marks_categories mc ON mc.id = m.category_id
            INNER JOIN subjects sub ON sub.id = mc.subject_id
            WHERE m.student_id = :student_id
              AND m.academic_year = :year
            ORDER BY m.term ASC, sub.subject_name ASC
        ");
        $stmt->execute([
            'student_id' => $student['id'],
            'year'       => $year,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // --- Build report[term][subject_id] = { subject_name, assessments[], total_obtained, total_possible }
        $report = [];
        foreach ($rows as $row) {
            $term = $row['term'];
            $sid  = $row['subject_id'];

            if (!isset($report[$term])) $report[$term] = [];
            if (!isset($report[$term][$sid])) {
                $report[$term][$sid] = [
                    'subject_name'   => $row['subject_name'],
                    'assessments'    => [],
                    'total_obtained' => 0,
                    'total_possible' => 0,
                ];
            }

            $report[$term][$sid]['assessments'][] = [
                'cat_name'  => $row['category_name'],
                'score'     => (float) $row['score'],
                'max_score' => (float) $row['total_marks'],
            ];
            $report[$term][$sid]['total_obtained'] += (float) $row['score'];
            $report[$term][$sid]['total_possible'] += (float) $row['total_marks'];
        }

        // --- Compute class position per term (rank by total obtained
        //     across all subjects, among students in the same class).
        $positions = [];
        foreach (array_keys($report) as $term) {
            $stmt = $pdo->prepare("
                SELECT m.student_id, SUM(m.score) AS total_score
                FROM marks m
                INNER JOIN marks_categories mc ON mc.id = m.category_id
                INNER JOIN students s ON s.id = m.student_id
                WHERE s.class_id = :class_id
                  AND m.academic_year = :year
                  AND m.term = :term
                GROUP BY m.student_id
                ORDER BY total_score DESC
            ");
            $stmt->execute([
                'class_id' => $classId,
                'year'     => $year,
                'term'     => $term,
            ]);
            $ranking = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $rank = 1;
            $outOf = count($ranking);
            foreach ($ranking as $i => $r) {
                if ($i > 0 && (float) $r['total_score'] < (float) $ranking[$i - 1]['total_score']) {
                    $rank = $i + 1;
                }
                if ((int) $r['student_id'] === (int) $student['id']) {
                    $positions[$term] = ['rank' => $rank, 'out_of' => $outOf];
                    break;
                }
            }
        }

        echo json_encode([
            'success'   => true,
            'student'   => $student,
            'report'    => $report,
            'positions' => $positions,
        ]);
        break;
    }

    default:
        fail('Unknown action: ' . $action);
}
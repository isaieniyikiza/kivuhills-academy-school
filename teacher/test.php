<?php
session_start();

if (!isset($_SESSION['teacher_id'])) {
    header('Location: teacher_login.php');
    exit;
}

require_once __DIR__ . '/../db.php';

// ------------------------------------------------------------------
// Helper functions
// ------------------------------------------------------------------

function marksBaseDir() {
    return __DIR__ . '/../admin/data/marks/';
}

function sanitizeForFile($str) {
    $str = preg_replace('/[^a-zA-Z0-9\-_]/', '_', trim((string)$str));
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
    return $className ?: 'Class_' . (int) $classId;
}

function getSubjectName($pdo, $subjectId) {
    $stmt = $pdo->prepare('SELECT subject_name FROM subjects WHERE id = ? LIMIT 1');
    $stmt->execute([$subjectId]);
    $subjectName = $stmt->fetchColumn();
    return $subjectName ?: 'Subject_' . (int) $subjectId;
}

function getYearList($pdo) {
    $dataDir = __DIR__ . '/../admin/data';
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
                if ($year === '') {
                    continue;
                }
                $isActive = !empty($entry['active']) ? true : false;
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
        $currentYear = (string) date('Y');
        $years[] = ['year' => $currentYear, 'active' => true];
    }

    $seen = [];
    $uniqueYears = [];
    foreach ($years as $entry) {
        $year = $entry['year'];
        if (!isset($seen[$year])) {
            $seen[$year] = true;
            $uniqueYears[] = $entry;
        }
    }

    usort($uniqueYears, function ($a, $b) {
        return (int) $b['year'] <=> (int) $a['year'];
    });

    return $uniqueYears;
}

function getClassesForYear($pdo, $year) {
    $stmt = $pdo->prepare('SELECT DISTINCT c.id, c.class_name FROM cat_marks cm JOIN classes c ON c.id = cm.class_id WHERE cm.year = ? ORDER BY c.class_name ASC');
    $stmt->execute([$year]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($classes) {
        return $classes;
    }

    $stmt = $pdo->query('SELECT id, class_name FROM classes ORDER BY class_name ASC');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStudentsForClass($pdo, $classId, $year) {
    $regColumn = getStudentRegistrationColumn($pdo);
    $stmt = $pdo->prepare("SELECT id, $regColumn AS reg_number, student_name AS full_name, username, photo FROM students WHERE class_id = ? ORDER BY student_name ASC");
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($students) {
        return $students;
    }

    $className = getClassName($pdo, $classId);
    $studentsDir = __DIR__ . '/../admin/data/information/' . sanitizeForFile($year) . '/' . sanitizeForFile($className) . '/';
    if (!is_dir($studentsDir) || !file_exists($studentsDir . 'students.csv')) {
        return [];
    }

    $rows = [];
    $handle = fopen($studentsDir . 'students.csv', 'r');
    if ($handle !== false) {
        fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) {
                continue;
            }
            $rows[] = [
                'id' => $row[0] ?? '',
                'reg_number' => trim((string) ($row[1] ?? '')),
                'full_name' => trim((string) ($row[2] ?? '')),
                'username' => '',
                'photo' => ''
            ];
        }
        fclose($handle);
    }
    return $rows;
}

function readMarksFromCSV($csvPath) {
    $marks = [];
    if ($csvPath && file_exists($csvPath) && ($handle = fopen($csvPath, 'r')) !== false) {
        $header = fgetcsv($handle);
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 3) {
                continue;
            }
            $reg = trim((string) ($row[0] ?? ''));
            if ($reg === '') {
                continue;
            }
            $marks[$reg] = trim((string) ($row[2] ?? ''));
        }
        fclose($handle);
    }
    return $marks;
}

function findCatCsvPath($year, $term, $classId, $subjectId, $category, $pdo) {
    $folder = marksBaseDir() . sanitizeForFile($year) . '/' . sanitizeForFile($term) . '/' . sanitizeForFile(getClassName($pdo, $classId)) . '/' . sanitizeForFile(getSubjectName($pdo, $subjectId));
    if (!is_dir($folder)) {
        return null;
    }

    $safeCategory = sanitizeForFile($category);
    $candidates = glob($folder . '/' . $safeCategory . '_*.csv') ?: [];
    $legacyPath = $folder . '/' . $safeCategory . '.csv';
    if (file_exists($legacyPath)) {
        $candidates[] = $legacyPath;
    }

    if (empty($candidates)) {
        return null;
    }

    usort($candidates, function ($left, $right) {
        return filemtime($right) <=> filemtime($left);
    });

    return $candidates[0];
}

function computeStudentRankings($pdo, $year, $classId) {
    $students = getStudentsForClass($pdo, $classId, $year);
    if (empty($students)) {
        return ['terms' => [], 'overall' => [], 'subject_averages' => []];
    }

    $stmt = $pdo->prepare('SELECT id, category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ? ORDER BY term ASC');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($cats)) {
        return ['terms' => [], 'overall' => [], 'subject_averages' => []];
    }

    $totals = [];
    $subjectTotals = [];

    foreach ($students as $s) {
        $reg = $s['reg_number'];
        $totals[$reg] = ['overall' => ['obtained' => 0.0, 'possible' => 0.0]];
    }

    foreach ($cats as $cat) {
        $csvPath = findCatCsvPath($cat['year'], $cat['term'], (int) $cat['class_id'], (int) $cat['subject_id'], $cat['category_name'], $pdo);
        if (!$csvPath) {
            continue;
        }
        $marks = readMarksFromCSV($csvPath);
        $term = $cat['term'];
        $max = (float) $cat['total_marks'];
        $subjName = getSubjectName($pdo, (int) $cat['subject_id']);

        if (!isset($subjectTotals[$term][$subjName])) {
            $subjectTotals[$term][$subjName] = ['obtained' => 0.0, 'possible' => 0.0];
        }

        foreach ($students as $s) {
            $reg = $s['reg_number'];
            if (!isset($marks[$reg]) || $marks[$reg] === '') {
                continue;
            }
            $score = (float) $marks[$reg];

            if (!isset($totals[$reg][$term])) {
                $totals[$reg][$term] = ['obtained' => 0.0, 'possible' => 0.0];
            }
            $totals[$reg][$term]['obtained'] += $score;
            $totals[$reg][$term]['possible'] += $max;

            $totals[$reg]['overall']['obtained'] += $score;
            $totals[$reg]['overall']['possible'] += $max;

            $subjectTotals[$term][$subjName]['obtained'] += $score;
            $subjectTotals[$term][$subjName]['possible'] += $max;
        }
    }

    $subjectAverages = [];
    foreach ($subjectTotals as $tName => $subjs) {
        foreach ($subjs as $sName => $vals) {
            $subjectAverages[$tName][$sName] = $vals['possible'] > 0
                ? round(($vals['obtained'] / $vals['possible']) * 100, 1)
                : 0.0;
        }
    }

    $termNames = array_unique(array_column($cats, 'term'));
    $termRankings = [];
    foreach ($termNames as $term) {
        $termData = [];
        foreach ($students as $s) {
            $reg = $s['reg_number'];
            $obtained = $totals[$reg][$term]['obtained'] ?? 0;
            $possible = $totals[$reg][$term]['possible'] ?? 0;
            $percentage = $possible > 0 ? round(($obtained / $possible) * 100, 1) : 0.0;
            $termData[] = [
                'reg' => $reg,
                'name' => $s['full_name'],
                'obtained' => round($obtained, 1),
                'possible' => round($possible, 1),
                'percentage' => $percentage,
            ];
        }
        usort($termData, function ($a, $b) {
            if ($a['obtained'] != $b['obtained']) {
                return $b['obtained'] <=> $a['obtained'];
            }
            return $b['percentage'] <=> $a['percentage'];
        });
        $rank = 1;
        $prevScore = null;
        foreach ($termData as $idx => &$item) {
            if ($prevScore !== null && $item['obtained'] == $prevScore) {
                // Keep rank
            } else {
                $rank = $idx + 1;
            }
            $item['rank'] = $rank;
            $prevScore = $item['obtained'];
        }
        $termRankings[$term] = $termData;
    }

    $overallData = [];
    foreach ($students as $s) {
        $reg = $s['reg_number'];
        $obtained = $totals[$reg]['overall']['obtained'] ?? 0;
        $possible = $totals[$reg]['overall']['possible'] ?? 0;
        $percentage = $possible > 0 ? round(($obtained / $possible) * 100, 1) : 0.0;
        $overallData[] = [
            'reg' => $reg,
            'name' => $s['full_name'],
            'obtained' => round($obtained, 1),
            'possible' => round($possible, 1),
            'percentage' => $percentage,
        ];
    }
    usort($overallData, function ($a, $b) {
        if ($a['obtained'] != $b['obtained']) {
            return $b['obtained'] <=> $a['obtained'];
        }
        return $b['percentage'] <=> $a['percentage'];
    });
    $rank = 1;
    $prevScore = null;
    foreach ($overallData as $idx => &$item) {
        if ($prevScore !== null && $item['obtained'] == $prevScore) {
            // Keep rank
        } else {
            $rank = $idx + 1;
        }
        $item['rank'] = $rank;
        $prevScore = $item['obtained'];
    }

    return [
        'terms' => $termRankings,
        'overall' => $overallData,
        'subject_averages' => $subjectAverages,
    ];
}

function buildStudentReport($pdo, $year, $classId, $regNumber) {
    $rankings = computeStudentRankings($pdo, $year, $classId);

    $stmt = $pdo->prepare('SELECT id, category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ? ORDER BY term ASC, id ASC');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $termGroups = [];
    $overall = ['obtained' => 0.0, 'possible' => 0.0, 'count' => 0];

    foreach ($cats as $cat) {
        $subjectName = getSubjectName($pdo, (int) $cat['subject_id']);
        $csvPath = findCatCsvPath($cat['year'], $cat['term'], (int) $cat['class_id'], (int) $cat['subject_id'], $cat['category_name'], $pdo);
        if (!$csvPath) {
            continue;
        }

        $marks = readMarksFromCSV($csvPath);
        $rawScore = $marks[$regNumber] ?? '';
        if ($rawScore === '') {
            continue;
        }

        $score = (float) $rawScore;
        $max = (float) $cat['total_marks'];

        $termKey = $cat['term'];
        if (!isset($termGroups[$termKey])) {
            $termGroups[$termKey] = [
                'term' => $termKey,
                'subjects' => [],
                'categories' => [],
                'obtained' => 0.0,
                'possible' => 0.0,
            ];
        }

        $catColKey = $cat['category_name'] . '|' . $max;
        if (!isset($termGroups[$termKey]['categories'][$catColKey])) {
            $termGroups[$termKey]['categories'][$catColKey] = [
                'name' => $cat['category_name'],
                'max' => $max
            ];
        }

        if (!isset($termGroups[$termKey]['subjects'][$subjectName])) {
            $termGroups[$termKey]['subjects'][$subjectName] = [
                'subject_name' => $subjectName,
                'assessments' => [],
                'assessments_map' => [],
                'obtained' => 0.0,
                'possible' => 0.0,
                'class_avg' => $rankings['subject_averages'][$termKey][$subjectName] ?? 0.0,
            ];
        }

        $termGroups[$termKey]['subjects'][$subjectName]['assessments'][] = [
            'cat_name' => $cat['category_name'],
            'score' => $score,
            'max' => $max,
            'percentage' => $max > 0 ? round(($score / $max) * 100, 1) : 0.0,
        ];
        $termGroups[$termKey]['subjects'][$subjectName]['assessments_map'][$cat['category_name']] = $score;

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
        $rankData = $rankings['terms'][$termKey] ?? [];
        $studentRank = null;
        $totalStudents = count($rankData);
        foreach ($rankData as $entry) {
            if ($entry['reg'] === $regNumber) {
                $studentRank = $entry['rank'];
                break;
            }
        }

        $termReport[] = [
            'term' => $termKey,
            'categories' => array_values($group['categories']),
            'subjects' => array_values($group['subjects']),
            'obtained' => round($group['obtained'], 1),
            'possible' => round($group['possible'], 1),
            'percentage' => $group['possible'] > 0 ? round(($group['obtained'] / $group['possible']) * 100, 1) : 0.0,
            'rank' => $studentRank,
            'total_students' => $totalStudents,
        ];
    }

    usort($termReport, function ($a, $b) {
        $order = ['Term 1' => 1, 'Term 2' => 2, 'Term 3' => 3, 'Term 4' => 4];
        return ($order[$a['term']] ?? 99) <=> ($order[$b['term']] ?? 99);
    });

    $overallPercentage = $overall['possible'] > 0 ? round(($overall['obtained'] / $overall['possible']) * 100, 1) : 0.0;

    $overallRankData = $rankings['overall'];
    $overallRank = null;
    $totalClassStudents = count($overallRankData);
    foreach ($overallRankData as $entry) {
        if ($entry['reg'] === $regNumber) {
            $overallRank = $entry['rank'];
            break;
        }
    }

    return [
        'summary' => [
            'obtained' => round($overall['obtained'], 1),
            'possible' => round($overall['possible'], 1),
            'percentage' => $overallPercentage,
            'count' => $overall['count'],
            'rank' => $overallRank,
            'total_students' => $totalClassStudents,
        ],
        'terms' => $termReport,
    ];
}

// ------------------------------------------------------------------
// AJAX handlers
// ------------------------------------------------------------------

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_SESSION['teacher_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    $action = $_GET['ajax'] ?? '';

    if ($action === 'get_years') {
        echo json_encode(['success' => true, 'years' => getYearList($pdo)]);
        exit;
    }

    if ($action === 'get_classes_by_year') {
        $year = trim((string) ($_GET['year'] ?? ''));
        echo json_encode(['success' => true, 'classes' => getClassesForYear($pdo, $year)]);
        exit;
    }

    if ($action === 'get_students_by_class') {
        $classId = (int) ($_GET['class_id'] ?? 0);
        $year = trim((string) ($_GET['year'] ?? ''));
        echo json_encode(['success' => true, 'students' => getStudentsForClass($pdo, $classId, $year)]);
        exit;
    }

    if ($action === 'get_student_report') {
        $year = trim((string) ($_GET['year'] ?? ''));
        $classId = (int) ($_GET['class_id'] ?? 0);
        $regNumber = trim((string) ($_GET['reg_number'] ?? ''));

        if ($year === '' || $classId <= 0 || $regNumber === '') {
            echo json_encode(['success' => false, 'message' => 'Missing required filter values.']);
            exit;
        }

        $studentInfo = [
            'full_name' => '',
            'reg_number' => $regNumber,
            'username' => '',
            'photo' => '',
            'class_name' => getClassName($pdo, $classId),
        ];

        $regColumn = getStudentRegistrationColumn($pdo);
        $stmt = $pdo->prepare("SELECT student_name AS full_name, username, photo FROM students WHERE class_id = ? AND $regColumn = ? LIMIT 1");
        $stmt->execute([$classId, $regNumber]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $studentInfo['full_name'] = $row['full_name'];
            $studentInfo['username'] = $row['username'];
            $studentInfo['photo'] = $row['photo'];
        }

        echo json_encode([
            'success' => true,
            'student' => $studentInfo,
            'report' => buildStudentReport($pdo, $year, $classId, $regNumber),
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown ajax action']);
    exit;
}

// ------------------------------------------------------------------
// Main page
// ------------------------------------------------------------------

$years = getYearList($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Full Report Card</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        body {
            background: linear-gradient(135deg, #e2e8f0 0%, #dbeafe 100%);
            color: #0f172a;
        }
        .report-shell {
            display: grid;
            grid-template-columns: 320px minmax(0, 1fr);
            gap: 20px;
        }
        .panel {
            background: rgba(255,255,255,0.98);
            border: 1px solid rgba(148, 163, 184, 0.25);
            border-radius: 20px;
            box-shadow: 0 18px 45px rgba(15,23,42,0.08);
        }
        .nav-card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .nav-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(59,130,246,0.12); }
        .nav-card.active {
            border-color: #60a5fa;
            background: linear-gradient(180deg, #eff6ff 0%, #dbeafe 100%);
            box-shadow: 0 8px 20px rgba(59,130,246,0.14);
        }
        .nav-card.disabled {
            cursor: not-allowed;
            opacity: 0.45;
            filter: grayscale(0.2);
        }
        .mini-tag {
            font-size: 10px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            font-weight: 800;
        }

        /* ============================================
           REPORT CARD
           ============================================ */

        .report-sheet {
            position: relative;
            background: #ffffff;
            border: 2px solid #1e293b;
            padding: 0;
            margin-bottom: 32px;
            overflow: hidden;
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            color: #111827;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .rc-corner {
            position: absolute;
            width: 42px;
            height: 42px;
            z-index: 5;
            pointer-events: none;
        }
        .rc-corner-tl {
            top: 6px; left: 6px;
            border-top: 3px solid #1e293b;
            border-left: 3px solid #1e293b;
            border-top-left-radius: 4px;
        }
        .rc-corner-tl::before {
            content: '';
            position: absolute;
            top: 6px; left: 6px;
            width: 24px; height: 24px;
            border-top: 2px solid #1e293b;
            border-left: 2px solid #1e293b;
            border-top-left-radius: 3px;
        }
        .rc-corner-tr {
            top: 6px; right: 6px;
            border-top: 3px solid #1e293b;
            border-right: 3px solid #1e293b;
            border-top-right-radius: 4px;
        }
        .rc-corner-tr::before {
            content: '';
            position: absolute;
            top: 6px; right: 6px;
            width: 24px; height: 24px;
            border-top: 2px solid #1e293b;
            border-right: 2px solid #1e293b;
            border-top-right-radius: 3px;
        }
        .rc-corner-bl {
            bottom: 6px; left: 6px;
            border-bottom: 3px solid #1e293b;
            border-left: 3px solid #1e293b;
            border-bottom-left-radius: 4px;
        }
        .rc-corner-br {
            bottom: 6px; right: 6px;
            border-bottom: 3px solid #1e293b;
            border-right: 3px solid #1e293b;
            border-bottom-right-radius: 4px;
        }

        .rc-side-banner {
            position: absolute;
            top: 0; bottom: 0;
            width: 22px;
            z-index: 1;
            pointer-events: none;
        }
        .rc-side-left {
            left: 0;
            background: linear-gradient(180deg, #a3c644 0%, #7ba32e 100%);
            clip-path: polygon(0 0, 100% 0, 60% 15%, 100% 30%, 40% 55%, 100% 75%, 50% 90%, 100% 100%, 0 100%);
            opacity: 0.85;
        }
        .rc-side-right {
            right: 0;
            background: linear-gradient(180deg, #1e3a5f 0%, #0f1f33 100%);
            clip-path: polygon(100% 0, 0 0, 40% 12%, 0 28%, 60% 50%, 0 72%, 45% 88%, 0 100%, 100% 100%);
            opacity: 0.9;
        }

        .rc-content {
            position: relative;
            z-index: 2;
            padding: 20px 34px 18px 32px;
        }

        /* Header with photo */
        .rc-header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #1e293b;
        }
        .rc-logo {
            width: 56px;
            height: 56px;
            object-fit: contain;
            border-radius: 6px;
            flex-shrink: 0;
        }
        .rc-header-text { flex: 1; }
        .rc-title {
            font-size: 24px;
            font-weight: 900;
            letter-spacing: 0.06em;
            color: #111827;
            line-height: 1.1;
            margin: 0;
        }
        .rc-subtitle {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-top: 2px;
        }
        .rc-student-photo-wrap {
            width: 68px;
            height: 68px;
            border: 2px solid #1e293b;
            border-radius: 6px;
            overflow: hidden;
            flex-shrink: 0;
            background: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .rc-student-photo {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .rc-student-photo-fallback {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            font-size: 26px;
        }

        /* Student info strip */
        .rc-student-strip {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #f1f5f9;
            border: 1.5px solid #1e293b;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 10px;
        }
        .rc-student-strip .rc-field {
            display: flex;
            align-items: baseline;
            gap: 6px;
            font-size: 12px;
            flex: 1;
        }
        .rc-student-strip .rc-label {
            font-weight: 800;
            color: #1e293b;
            white-space: nowrap;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.04em;
        }
        .rc-student-strip .rc-value {
            font-weight: 700;
            color: #0f172a;
            border-bottom: 1px dashed #64748b;
            flex: 1;
            min-height: 15px;
            padding-bottom: 1px;
        }

        /* Main grades table */
        .rc-table-main {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
            margin-bottom: 10px;
        }
        .rc-table-main th,
        .rc-table-main td {
            border: 1.5px solid #111827;
            padding: 4px 6px;
            text-align: center;
        }
        .rc-table-main th {
            background: #1e293b;
            color: #ffffff;
            font-weight: 800;
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 5px 4px;
        }
        .rc-table-main .rc-th-subj {
            text-align: left;
            min-width: 100px;
        }
        .rc-table-main td.rc-subj {
            text-align: left;
            font-weight: 700;
            background: #f8fafc;
            font-size: 10.5px;
        }
        .rc-table-main td.rc-num {
            text-align: center;
            font-weight: 600;
            font-size: 10px;
        }
        .rc-table-main td.rc-term-cell {
            text-align: center;
            font-size: 10px;
            line-height: 1.25;
        }
        .rc-table-main td.rc-term-cell .mark {
            font-weight: 800;
            color: #0f172a;
        }
        .rc-table-main td.rc-term-cell .mark-max {
            font-weight: 600;
            color: #64748b;
            font-size: 9px;
        }
        .rc-table-main td.rc-term-cell .grade-badge {
            display: inline-block;
            margin-top: 1px;
            font-size: 9px;
            font-weight: 900;
            color: #1e40af;
        }
        .rc-table-main td.rc-grade {
            font-weight: 900;
            color: #1e40af;
            font-size: 11px;
        }

        /* Terms based grades */
        .rc-terms-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 10px;
        }
        .rc-table-terms {
            width: 55%;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        .rc-table-terms th,
        .rc-table-terms td {
            border: 1.5px solid #111827;
            padding: 4px 8px;
            text-align: center;
        }
        .rc-table-terms th {
            background: #1e293b;
            color: #ffffff;
            font-weight: 800;
            font-size: 9.5px;
            text-transform: uppercase;
        }
        .rc-table-terms td.rc-th-label {
            background: #f8fafc;
            font-weight: 800;
            text-align: left;
            font-size: 10px;
        }

        /* Summary strip (rank, average, promotion) */
        .rc-summary-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 8px;
            margin-bottom: 10px;
        }
        .rc-summary-box {
            border: 1.5px solid #1e293b;
            border-radius: 6px;
            padding: 6px 8px;
            text-align: center;
            background: #f8fafc;
        }
        .rc-summary-box .lbl {
            font-size: 8.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #475569;
        }
        .rc-summary-box .val {
            font-size: 13px;
            font-weight: 900;
            color: #0f172a;
            margin-top: 2px;
        }
        .rc-promote-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .rc-promote-badge.promoted {
            background: #dcfce7;
            color: #166534;
            border: 1.5px solid #16a34a;
        }
        .rc-promote-badge.repeat {
            background: #fee2e2;
            color: #991b1b;
            border: 1.5px solid #dc2626;
        }
        .rc-promote-badge.pending {
            background: #fef3c7;
            color: #92400e;
            border: 1.5px solid #d97706;
        }

        /* Feedback */
        .rc-feedback {
            border: 1.5px solid #1e293b;
            border-radius: 6px;
            padding: 6px 10px;
            margin-bottom: 10px;
            background: #fffbeb;
        }
        .rc-feedback-title {
            font-size: 9.5px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #111827;
            margin-bottom: 3px;
        }
        .rc-feedback-text {
            font-size: 10.5px;
            color: #1f2937;
            font-style: italic;
            line-height: 1.4;
        }

        /* Attendance */
        .rc-attendance {
            display: flex;
            gap: 20px;
            font-size: 11px;
            align-items: baseline;
            padding: 6px 0;
            border-top: 1.5px solid #1e293b;
            border-bottom: 1.5px solid #1e293b;
            margin-bottom: 8px;
        }
        .rc-att-field {
            display: flex;
            align-items: baseline;
            gap: 6px;
            flex: 1;
        }
        .rc-att-label {
            font-weight: 800;
            color: #111827;
            white-space: nowrap;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .rc-att-value {
            flex: 1;
            border-bottom: 1px dashed #6b7280;
            min-height: 15px;
        }

        /* Signature row */
        .rc-signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-top: 8px;
            font-size: 9.5px;
            font-weight: 700;
            color: #111827;
        }
        .rc-sig-line {
            border-bottom: 1.5px solid #111827;
            height: 18px;
            margin-bottom: 2px;
        }
        .rc-sig-label {
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* Print */
        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm;
            }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print, #chatFloatingWidget { display: none !important; }
            .report-shell { display: block !important; }
            .panel {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
            .report-sheet {
                border: 2px solid #111827 !important;
                box-shadow: none !important;
                page-break-after: always;
                margin: 0 !important;
                width: 100% !important;
                max-height: 100vh !important;
                overflow: hidden !important;
            }
            .report-sheet:last-child { page-break-after: auto; }
            .rc-side-banner {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .rc-table-main th,
            .rc-table-terms th {
                background: #1e293b !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .rc-student-strip,
            .rc-summary-box,
            .rc-feedback,
            .rc-promote-badge {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        @media (max-width: 900px) {
            .report-shell { grid-template-columns: 1fr; }
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body class="min-h-screen p-3 sm:p-5">
    <div class="max-w-[1600px] mx-auto">
        <header class="no-print mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="inline-flex items-center gap-2 bg-white/80 px-3 py-1.5 rounded-full border border-slate-200 text-[10px] font-extrabold uppercase tracking-[0.14em] text-slate-600">
                    <i class="fa-solid fa-file-invoice text-blue-600"></i>
                    Official Student Report Card
                </div>
                <h1 class="mt-2 text-2xl sm:text-3xl font-black text-slate-900">Academic Marks & Report Sheet</h1>
            </div>
            <div class="flex items-center gap-2">
                <button id="printBtn" onclick="window.print()" class="hidden inline-flex items-center justify-center gap-2 bg-blue-600 text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-sm hover:bg-blue-700 transition">
                    <i class="fa-solid fa-print"></i>
                    Print Report Card
                </button>
                <a href="teacher_marks_class.php" class="inline-flex items-center justify-center gap-2 bg-slate-900 text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-sm hover:bg-slate-700 transition">
                    <i class="fa-solid fa-arrow-left"></i>
                    Back to CAT Manager
                </a>
            </div>
        </header>

        <div class="report-shell">
            <aside class="no-print panel p-3 sm:p-4 h-fit">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-[11px] font-extrabold uppercase tracking-[0.16em] text-slate-500">Navigation</h2>
                    <button id="resetBtn" class="text-[10px] uppercase font-bold text-blue-600 hover:text-blue-700">Reset</button>
                </div>

                <div class="mb-4">
                    <div class="mini-tag text-slate-500 mb-2">Academic year</div>
                    <div id="yearList" class="space-y-2"></div>
                </div>

                <div class="mb-4">
                    <div class="mini-tag text-slate-500 mb-2">Classes</div>
                    <div id="classList" class="space-y-2"></div>
                </div>

                <div class="mb-4">
                    <div class="mini-tag text-slate-500 mb-2">Search Student</div>
                    <div class="relative">
                        <input type="text" id="studentSearchInput" placeholder="Search name or code..." 
                               class="w-full pl-9 pr-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white" />
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    </div>
                </div>

                <div>
                    <div class="mini-tag text-slate-500 mb-2">Students</div>
                    <div id="studentList" class="space-y-2 max-h-[360px] overflow-y-auto pr-1"></div>
                </div>
            </aside>

            <main class="panel p-4 sm:p-6">
                <div id="reportContent" class="min-h-[480px] flex items-center justify-center text-center text-slate-400">
                    <div>
                        <i class="fa-solid fa-book-open text-4xl mb-3 block text-slate-300"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Select an active year</div>
                        <p class="mt-2 text-sm text-slate-500">Choose a year, class, and student to generate the official report card.</p>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        const state = {
            years: [],
            classes: [],
            students: [],
            selectedYear: '',
            selectedClassId: '',
            selectedClassName: '',
            selectedStudentReg: ''
        };

        const yearListEl = document.getElementById('yearList');
        const classListEl = document.getElementById('classList');
        const studentListEl = document.getElementById('studentList');
        const reportContentEl = document.getElementById('reportContent');
        const searchInputEl = document.getElementById('studentSearchInput');
        const printBtnEl = document.getElementById('printBtn');

        const DEFAULT_STUDENT_PHOTO = '/nyacyina/icon/image.png';

        function formatPhotoUrl(photoPath) {
            if (!photoPath) return DEFAULT_STUDENT_PHOTO;
            const cleanPath = photoPath.startsWith('/') ? photoPath.substring(1) : photoPath;
            return `/nyacyina/admin/${cleanPath}`;
        }

        function setLoading(target, text = 'Loading...') {
            printBtnEl.classList.add('hidden');
            target.innerHTML = `
                <div class="text-center py-12 text-slate-500 font-bold text-xs w-full">
                    <i class="fa-solid fa-spinner fa-spin text-2xl mb-2 block text-blue-600"></i>
                    ${text}
                </div>
            `;
        }

        function resetView() {
            state.selectedYear = '';
            state.selectedClassId = '';
            state.selectedClassName = '';
            state.selectedStudentReg = '';
            state.students = [];
            state.classes = [];
            searchInputEl.value = '';
            printBtnEl.classList.add('hidden');
            renderYearList();
            renderClassList();
            renderStudentList();
            reportContentEl.innerHTML = `
                <div>
                    <i class="fa-solid fa-book-open text-4xl mb-3 block text-slate-300"></i>
                    <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Select an active year</div>
                    <p class="mt-2 text-sm text-slate-500">Choose a year, class, and student to generate the official report card.</p>
                </div>
            `;
        }

        async function fetchJson(url) {
            const res = await fetch(url);
            const text = await res.text();
            try {
                return JSON.parse(text);
            } catch (err) {
                console.error('Invalid server response:', text);
                throw new Error('Invalid response format received from the server.');
            }
        }

        function renderYearList() {
            yearListEl.innerHTML = '';
            state.years.forEach(year => {
                const isSelected = year.year === state.selectedYear;
                const card = document.createElement('button');
                card.type = 'button';
                card.className = `nav-card flex items-center justify-between w-full text-left p-2.5 ${year.active ? 'active' : 'disabled'} ${isSelected ? 'border-blue-400 ring-2 ring-blue-100' : ''}`;
                if (!year.active) card.disabled = true;
                card.innerHTML = `
                    <div>
                        <div class="text-xs font-extrabold text-slate-800">${year.year}</div>
                        <div class="text-[10px] font-bold ${year.active ? 'text-emerald-600' : 'text-slate-400'}">
                            ${year.active ? 'Active year' : 'Inactive year'}
                        </div>
                    </div>
                    <div class="flex items-center justify-center w-7 h-7 rounded-lg ${year.active ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500'}">
                        <i class="fa-solid ${year.active ? 'fa-check' : 'fa-lock'} text-xs"></i>
                    </div>
                `;
                if (year.active) card.addEventListener('click', () => selectYear(year.year));
                yearListEl.appendChild(card);
            });
        }

        function renderClassList() {
            classListEl.innerHTML = '';
            if (!state.selectedYear) {
                classListEl.innerHTML = '<div class="text-xs text-slate-400">Select an active year to view classes.</div>';
                return;
            }
            if (!state.classes.length) {
                classListEl.innerHTML = '<div class="text-xs text-slate-400">No classes found for this year.</div>';
                return;
            }
            state.classes.forEach(item => {
                const isSelected = String(item.id) === String(state.selectedClassId);
                const row = document.createElement('button');
                row.type = 'button';
                row.className = `nav-card w-full flex items-center justify-between text-left p-2.5 ${isSelected ? 'active' : ''}`;
                row.innerHTML = `
                    <div>
                        <div class="text-xs font-extrabold text-slate-800">${item.class_name}</div>
                        <div class="text-[10px] font-bold text-slate-500">Class</div>
                    </div>
                    <div class="flex items-center justify-center w-7 h-7 rounded-lg bg-slate-100 text-slate-600">
                        <i class="fa-solid fa-chalkboard-user text-xs"></i>
                    </div>
                `;
                row.addEventListener('click', () => selectClass(item.id, item.class_name));
                classListEl.appendChild(row);
            });
        }

        searchInputEl.addEventListener('input', (e) => {
            renderStudentList(e.target.value.toLowerCase().trim());
        });

        function renderStudentList(filterQuery = searchInputEl.value.toLowerCase().trim()) {
            studentListEl.innerHTML = '';
            if (!state.selectedClassId) {
                studentListEl.innerHTML = '<div class="text-xs text-slate-400">Select a class to view students.</div>';
                return;
            }

            const filteredStudents = state.students.filter(student => {
                const nameMatch = (student.full_name || '').toLowerCase().includes(filterQuery);
                const userMatch = (student.username || '').toLowerCase().includes(filterQuery);
                const regMatch = (student.reg_number || '').toLowerCase().includes(filterQuery);
                return nameMatch || userMatch || regMatch;
            });

            if (!filteredStudents.length) {
                studentListEl.innerHTML = '<div class="text-xs text-slate-400">No matching students found.</div>';
                return;
            }

            filteredStudents.forEach((student) => {
                const isSelected = String(student.reg_number) === String(state.selectedStudentReg);
                const photoUrl = formatPhotoUrl(student.photo);

                const avatarHtml = `<img src="${photoUrl}" alt="${student.full_name}" class="w-8 h-8 rounded-lg object-cover border border-slate-200" onerror="this.onerror=null;this.src='${DEFAULT_STUDENT_PHOTO}';"/>`;

                const row = document.createElement('button');
                row.type = 'button';
                row.className = `nav-card w-full flex items-center justify-between text-left p-2.5 ${isSelected ? 'active' : ''}`;
                row.innerHTML = `
                    <div class="flex items-center gap-2.5 min-w-0">
                        ${avatarHtml}
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-slate-800 truncate">${student.full_name}</div>
                            <div class="text-[10px] font-bold text-slate-500">${student.reg_number || student.username}</div>
                        </div>
                    </div>
                `;
                row.addEventListener('click', () => selectStudent(student));
                studentListEl.appendChild(row);
            });
        }

        async function loadYears() {
            setLoading(reportContentEl, 'Loading academic years...');
            const data = await fetchJson('full_report.php?ajax=get_years');
            if (!data.success) throw new Error(data.message || 'Unable to load academic years.');
            state.years = data.years || [];
            renderYearList();
            const activeYear = state.years.find(y => y.active)?.year || state.years[0]?.year || '';
            if (activeYear) await selectYear(activeYear, false);
        }

        async function selectYear(year, shouldResetClass = true) {
            state.selectedYear = year;
            if (shouldResetClass) {
                state.selectedClassId = '';
                state.selectedClassName = '';
                state.selectedStudentReg = '';
                state.students = [];
                searchInputEl.value = '';
            }
            renderYearList();
            setLoading(reportContentEl, 'Loading classes for ' + year + '...');
            const data = await fetchJson(`full_report.php?ajax=get_classes_by_year&year=${encodeURIComponent(year)}`);
            if (!data.success) throw new Error(data.message || 'Unable to load classes.');
            state.classes = data.classes || [];
            renderClassList();
            renderStudentList();
            if (state.classes.length && state.selectedClassId) {
                await selectClass(state.selectedClassId, state.selectedClassName, false);
            } else if (state.classes.length) {
                reportContentEl.innerHTML = `
                    <div class="text-center py-12 text-slate-500">
                        <i class="fa-solid fa-layer-group text-4xl mb-3 block text-blue-500"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Classes loaded</div>
                        <p class="mt-2 text-sm text-slate-500">Select a class from the left panel to view students.</p>
                    </div>
                `;
            } else {
                reportContentEl.innerHTML = `
                    <div class="text-center py-12 text-slate-400">
                        <i class="fa-solid fa-circle-exclamation text-4xl mb-3 block"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">No classes found</div>
                        <p class="mt-2 text-sm text-slate-500">There are no class entries for this year yet.</p>
                    </div>
                `;
            }
        }

        async function selectClass(classId, className, shouldResetStudent = true) {
            state.selectedClassId = classId;
            state.selectedClassName = className;
            if (shouldResetStudent) {
                state.selectedStudentReg = '';
                searchInputEl.value = '';
            }
            renderClassList();
            setLoading(reportContentEl, 'Loading students in ' + className + '...');
            const data = await fetchJson(`full_report.php?ajax=get_students_by_class&year=${encodeURIComponent(state.selectedYear)}&class_id=${classId}`);
            if (!data.success) throw new Error(data.message || 'Unable to load students.');
            state.students = data.students || [];
            renderStudentList();
            if (state.students.length && state.selectedStudentReg) {
                const student = state.students.find(s => String(s.reg_number) === String(state.selectedStudentReg));
                if (student) {
                    await selectStudent(student, false);
                    return;
                }
            }
            if (state.students.length) {
                reportContentEl.innerHTML = `
                    <div class="text-center py-12 text-slate-500">
                        <i class="fa-solid fa-user-graduate text-4xl mb-3 block text-emerald-500"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Students ready</div>
                        <p class="mt-2 text-sm text-slate-500">Choose any student from the left panel to view their official report card.</p>
                    </div>
                `;
            } else {
                reportContentEl.innerHTML = `
                    <div class="text-center py-12 text-slate-400">
                        <i class="fa-solid fa-users-slash text-4xl mb-3 block"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">No students found</div>
                        <p class="mt-2 text-sm text-slate-500">This class does not contain any student registrations yet.</p>
                    </div>
                `;
            }
        }

        async function selectStudent(student, shouldSetSelected = true) {
            if (shouldSetSelected) state.selectedStudentReg = student.reg_number;
            renderStudentList();
            setLoading(reportContentEl, 'Generating report card for ' + student.full_name + '...');
            const data = await fetchJson(`full_report.php?ajax=get_student_report&year=${encodeURIComponent(state.selectedYear)}&class_id=${encodeURIComponent(state.selectedClassId)}&reg_number=${encodeURIComponent(student.reg_number)}`);
            if (!data.success) throw new Error(data.message || 'Unable to load marks report.');
            renderReport(data.student, data.report);
        }

        function computeGrade(percentage) {
            if (percentage >= 90) return 'A+';
            if (percentage >= 80) return 'A';
            if (percentage >= 70) return 'B';
            if (percentage >= 60) return 'C';
            if (percentage >= 50) return 'D';
            return 'F';
        }

        function shortTermLabel(termName) {
            // "2025-2026 - Term 1" -> "Term 1"
            const m = String(termName || '').match(/Term\s*\d+/i);
            return m ? m[0].replace(/\s+/g, ' ') : termName;
        }

        function getTeacherRemark(percentage, studentName) {
            const firstName = (studentName || 'Student').split(' ')[0].toUpperCase();
            if (percentage >= 80) return `Excellent performance. Keep up the great work, ${firstName}.`;
            if (percentage >= 65) return `Very good result. Continue pushing for excellence, ${firstName}.`;
            if (percentage >= 50) return `Average performance. More effort is needed next term.`;
            return `Below average. Requires extra academic attention and support.`;
        }

        function getPromotionStatus(percentage) {
            if (percentage >= 50) return { label: 'Promoted', cls: 'promoted', icon: 'fa-arrow-up' };
            if (percentage > 0) return { label: 'Repeat', cls: 'repeat', icon: 'fa-rotate-left' };
            return { label: 'Pending', cls: 'pending', icon: 'fa-hourglass-half' };
        }

        function renderReport(student, report) {
            const terms = report.terms || [];
            if (!terms.length) {
                printBtnEl.classList.add('hidden');
                reportContentEl.innerHTML = `
                    <div class="w-full py-16 text-center text-slate-400">
                        <i class="fa-solid fa-circle-info text-4xl mb-3 block"></i>
                        <div class="text-sm font-bold uppercase tracking-wider">No Report Card Data</div>
                        <p class="text-xs mt-1">No marks have been recorded for ${student.full_name} in ${state.selectedYear}.</p>
                    </div>
                `;
                return;
            }

            printBtnEl.classList.remove('hidden');
            reportContentEl.innerHTML = '';
            const wrapper = document.createElement('div');
            wrapper.className = 'w-full text-left';

            // Unique subjects across all terms
            const allSubjects = new Set();
            terms.forEach(t => (t.subjects || []).forEach(s => allSubjects.add(s.subject_name)));
            const subjectList = Array.from(allSubjects);

            // Map: subject -> term -> { obtained, possible }
            const subjectTermMap = {};
            subjectList.forEach(subj => {
                subjectTermMap[subj] = {};
                terms.forEach(t => {
                    const found = (t.subjects || []).find(s => s.subject_name === subj);
                    if (found) {
                        subjectTermMap[subj][t.term] = {
                            obtained: found.obtained,
                            possible: found.possible
                        };
                    }
                });
            });

            const termNames = terms.map(t => t.term);

            // Build subject rows
            const subjectRows = subjectList.map(subj => {
                const termCells = termNames.map(tn => {
                    const data = subjectTermMap[subj][tn];
                    if (!data) return `<td class="rc-term-cell">-</td>`;
                    const pct = data.possible > 0 ? (data.obtained / data.possible) * 100 : 0;
                    const grade = computeGrade(pct);
                    return `
                        <td class="rc-term-cell">
                            <div><span class="mark">${data.obtained}</span><span class="mark-max">/${data.possible}</span></div>
                            <div class="grade-badge">${grade}</div>
                        </td>
                    `;
                }).join('');

                let totalPossible = 0;
                let totalObtained = 0;
                termNames.forEach(tn => {
                    const data = subjectTermMap[subj][tn];
                    if (data) {
                        totalPossible += data.possible;
                        totalObtained += data.obtained;
                    }
                });
                const avgPct = totalPossible > 0 ? (totalObtained / totalPossible) * 100 : 0;

                return `
                    <tr>
                        <td class="rc-subj">${subj}</td>
                        ${termCells}
                        <td class="rc-num">${Math.round(totalPossible)}</td>
                        <td class="rc-num">${Math.round(totalObtained)}</td>
                        <td class="rc-num rc-grade">${computeGrade(avgPct)}</td>
                    </tr>
                `;
            }).join('');

            // Terms based grades
            const quarterlyCells = termNames.map(tn => {
                const termData = terms.find(t => t.term === tn);
                const pct = termData ? termData.percentage : 0;
                return `<td class="rc-num">${computeGrade(pct)}</td>`;
            }).join('');

            const avgCells = termNames.map(tn => {
                const termData = terms.find(t => t.term === tn);
                const pct = termData ? termData.percentage : 0;
                return `<td class="rc-num">${pct.toFixed(1)}%</td>`;
            }).join('');

            const overallPct = report.summary.percentage || 0;
            const feedbackText = getTeacherRemark(overallPct, student.full_name);
            const promo = getPromotionStatus(overallPct);

            const schoolYearDisplay = state.selectedYear || 'N/A';
            const className = student.class_name || 'N/A';
            const studentPhotoUrl = formatPhotoUrl(student.photo);

            const sheet = document.createElement('div');
            sheet.className = 'report-sheet';
            sheet.innerHTML = `
                <div class="rc-corner rc-corner-tl"></div>
                <div class="rc-corner rc-corner-tr"></div>
                <div class="rc-corner rc-corner-bl"></div>
                <div class="rc-corner rc-corner-br"></div>
                <div class="rc-side-banner rc-side-left"></div>
                <div class="rc-side-banner rc-side-right"></div>

                <div class="rc-content">
                    <!-- Header with logo + title + student photo -->
                    <div class="rc-header">
                        <img src="/nyacyina/logo.jpg" alt="School Logo" class="rc-logo" onerror="this.style.display='none'">
                        <div class="rc-header-text">
                            <h1 class="rc-title">REPORT CARD</h1>
                            <div class="rc-subtitle">School Name Goes Here</div>
                        </div>
                        <div class="rc-student-photo-wrap">
                            <img src="${studentPhotoUrl}" alt="${student.full_name}" class="rc-student-photo" 
                                 onerror="this.onerror=null;this.parentElement.innerHTML='<div class=\\'rc-student-photo-fallback\\'><i class=\\'fa-solid fa-user-graduate\\'></i></div>';">
                        </div>
                    </div>

                    <!-- Student info strip -->
                    <div class="rc-student-strip">
                        <div class="rc-field">
                            <span class="rc-label">Student:</span>
                            <span class="rc-value">${student.full_name || 'N/A'}</span>
                        </div>
                        <div class="rc-field">
                            <span class="rc-label">Code:</span>
                            <span class="rc-value">${student.reg_number || 'N/A'}</span>
                        </div>
                        <div class="rc-field">
                            <span class="rc-label">Class:</span>
                            <span class="rc-value">${className}</span>
                        </div>
                        <div class="rc-field">
                            <span class="rc-label">Year:</span>
                            <span class="rc-value">${schoolYearDisplay}</span>
                        </div>
                    </div>

                    <!-- Main grades table -->
                    <table class="rc-table-main">
                        <thead>
                            <tr>
                                <th class="rc-th-subj">Subject</th>
                                ${termNames.map(tn => `<th>${shortTermLabel(tn)}</th>`).join('')}
                                <th>Total</th>
                                <th>Obtained</th>
                                <th>Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${subjectRows}
                        </tbody>
                    </table>

                    <!-- Terms based grades -->
                    <div class="rc-terms-section">
                        <table class="rc-table-terms">
                            <thead>
                                <tr>
                                    <th class="rc-th-label">Terms Based Grades</th>
                                    ${termNames.map(tn => `<th>${shortTermLabel(tn).replace('Term ', '')}</th>`).join('')}
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="rc-th-label">Quarterly Grade</td>
                                    ${quarterlyCells}
                                </tr>
                                <tr>
                                    <td class="rc-th-label">Average Grade</td>
                                    ${avgCells}
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Summary strip: rank, average, promotion -->
                    <div class="rc-summary-strip">
                        <div class="rc-summary-box">
                            <div class="lbl">Position / Rank</div>
                            <div class="val">${report.summary.rank !== null ? `#${report.summary.rank}` : 'N/A'}</div>
                            <div style="font-size:9px;color:#64748b;font-weight:700;">of ${report.summary.total_students} students</div>
                        </div>
                        <div class="rc-summary-box">
                            <div class="lbl">Overall Average</div>
                            <div class="val">${overallPct.toFixed(1)}%</div>
                            <div style="font-size:9px;color:#64748b;font-weight:700;">${report.summary.obtained} / ${report.summary.possible}</div>
                        </div>
                        <div class="rc-summary-box">
                            <div class="lbl">Overall Grade</div>
                            <div class="val" style="color:#1e40af;">${computeGrade(overallPct)}</div>
                            <div style="font-size:9px;color:#64748b;font-weight:700;">${terms.length} term(s) assessed</div>
                        </div>
                        <div class="rc-summary-box">
                            <div class="lbl">Promotion Status</div>
                            <div class="val" style="margin-top:3px;">
                                <span class="rc-promote-badge ${promo.cls}">
                                    <i class="fa-solid ${promo.icon}" style="font-size:9px;"></i>
                                    ${promo.label}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Teacher's Feedback -->
                    <div class="rc-feedback">
                        <div class="rc-feedback-title"><i class="fa-solid fa-comment-dots" style="margin-right:4px;"></i>Teacher's Feedback</div>
                        <div class="rc-feedback-text">${feedbackText}</div>
                    </div>

                    <!-- Attendance -->
                    <div class="rc-attendance">
                        <div class="rc-att-field">
                            <span class="rc-att-label">Total School Days:</span>
                            <span class="rc-att-value"></span>
                        </div>
                        <div class="rc-att-field">
                            <span class="rc-att-label">Attended:</span>
                            <span class="rc-att-value"></span>
                        </div>
                        <div class="rc-att-field">
                            <span class="rc-att-label">Absent:</span>
                            <span class="rc-att-value"></span>
                        </div>
                    </div>

                    <!-- Signatures -->
                    <div class="rc-signatures">
                        <div>
                            <div class="rc-sig-line"></div>
                            <div class="rc-sig-label">Class Teacher's Signature</div>
                        </div>
                        <div>
                            <div class="rc-sig-line"></div>
                            <div class="rc-sig-label">Head Teacher's Signature & Seal</div>
                        </div>
                    </div>
                </div>
            `;

            wrapper.appendChild(sheet);
            reportContentEl.appendChild(wrapper);
        }

        document.getElementById('resetBtn').addEventListener('click', resetView);

        loadYears().catch(err => {
            reportContentEl.innerHTML = `
                <div class="text-center py-12 text-red-500">
                    <i class="fa-solid fa-triangle-exclamation text-4xl mb-3 block"></i>
                    <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Could not load report</div>
                    <p class="mt-2 text-sm">${err.message}</p>
                </div>
            `;
        });
    </script>

    <!-- Floating Notification Widget Container -->
    <div id="chatFloatingWidget" style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: system-ui, -apple-system, sans-serif;">
        <div id="chatToast" 
             onclick="openChatAndResetBadge()"
             style="
                display: none;
                align-items: center;
                gap: 12px;
                position: absolute;
                bottom: 75px;
                right: 0;
                width: 280px;
                background: #ffffff;
                padding: 12px 14px;
                border-radius: 12px;
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
                border: 1px solid #e5e7eb;
                cursor: pointer;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                animation: toastSlideUp 0.3s ease-out;
                z-index: 100000;
             ">
            <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 1px solid #e5e7eb;">
                <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <div style="flex: 1; overflow: hidden;">
                <div id="toastSender" style="font-weight: 700; font-size: 13px; color: #1f2937; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    Sender
                </div>
                <div id="toastMessage" style="font-size: 12px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">
                    Message preview...
                </div>
            </div>
        </div>

        <div style="position: relative; display: inline-block;">
            <span 
                id="unreadBadge"
                style="
                    display: none;
                    position: absolute;
                    top: -6px;
                    right: -6px;
                    background: #ef4444;
                    color: #ffffff;
                    font-size: 12px;
                    font-weight: 800;
                    border-radius: 999px;
                    padding: 0 6px;
                    min-width: 22px;
                    height: 22px;
                    align-items: center;
                    justify-content: center;
                    border: 2px solid #ffffff;
                    box-shadow: 0 3px 8px rgba(0,0,0,0.3);
                    z-index: 100001;
                    pointer-events: none;
                "
            >0</span>

            <button 
                id="openChatBtn" 
                onclick="openChatAndResetBadge()"
                style="
                    position: relative;
                    background: #ffffff;
                    border: 2px solid #e5e7eb;
                    border-radius: 50%;
                    width: 60px;
                    height: 60px;
                    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    transition: transform 0.2s ease, box-shadow 0.2s ease;
                    outline: none;
                    z-index: 99999;
                    overflow: hidden;
                    padding: 0;
                "
                onmouseover="this.style.transform='scale(1.08)'"
                onmouseout="this.style.transform='scale(1)'"
            >
                <img src="/nyacyina/logo.jpg" alt="Chat" style="width: 100%; height: 100%; object-fit: cover;">
            </button>
        </div>
    </div>

    <style>
    @keyframes toastSlideUp {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    </style>

    <script>
    let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0');
    let toastTimer = null;

    if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
        Notification.requestPermission();
    }

    function openChatAndResetBadge() {
        sessionStorage.setItem('chat_return_url', window.location.href);
        const badge = document.getElementById('unreadBadge');
        if (badge) {
            badge.innerText = '0';
            badge.style.display = 'none';
        }
        window.location.href = '/nyacyina/admin/ajax_chat.php';
    }

    function checkChatNotifications() {
        fetch('/nyacyina/admin/ajax_chat.php?action=fetch_messages')
            .then(response => response.json())
            .then(data => {
                if (data.status !== 'success' || !Array.isArray(data.data)) return;

                let latestId = notificationLastId;
                let unreadCount = 0;
                let latestNewMsg = null;

                data.data.forEach(msg => {
                    const msgId = parseInt(msg.id);
                    const isMyMessage = Number(msg.sender_id) === Number(data.current_user_id) && msg.sender_role === data.current_role;

                    if (msgId > notificationLastId && !isMyMessage) {
                        unreadCount++;
                        latestNewMsg = msg;
                    }

                    if (msgId > latestId) {
                        latestId = msgId;
                    }
                });

                const badge = document.getElementById('unreadBadge');
                if (badge && unreadCount > 0) {
                    badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                    badge.style.display = 'flex';
                }

                if (latestNewMsg) {
                    showToastNotification(latestNewMsg);
                    triggerBrowserNotification(latestNewMsg);
                }

                if (latestId > notificationLastId) {
                    notificationLastId = latestId;
                    localStorage.setItem('chat_notification_last_id', latestId);
                }
            })
            .catch(error => console.log('Notification fetch error:', error));
    }

    function showToastNotification(msg) {
        const toast = document.getElementById('chatToast');
        const toastSender = document.getElementById('toastSender');
        const toastMessage = document.getElementById('toastMessage');

        if (!toast || !toastSender || !toastMessage) return;

        toastSender.innerText = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
        let contentPreview = msg.message;
        if (!contentPreview && msg.media_type) {
            contentPreview = `Sent a ${msg.media_type}`;
        }
        toastMessage.innerText = contentPreview || 'New notification received';

        toast.style.display = 'flex';
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.style.display = 'none';
        }, 4000);
    }

    function triggerBrowserNotification(msg) {
        if ("Notification" in window && Notification.permission === "granted") {
            const sender = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
            let bodyText = msg.message;
            if (!bodyText && msg.media_type) {
                bodyText = `Sent a ${msg.media_type}`;
            }

            const notification = new Notification(sender, {
                body: bodyText || 'You received a new message',
                icon: '../nyacyina/logo.jpg'
            });

            notification.onclick = function() {
                window.focus();
                openChatAndResetBadge();
            };
        }
    }

    checkChatNotifications();
    setInterval(checkChatNotifications, 5000);
    </script>
</body>
</html>
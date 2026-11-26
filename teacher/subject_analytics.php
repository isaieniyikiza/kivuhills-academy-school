<?php
session_start();

if (!isset($_SESSION['teacher_id'])) {
    header('Location: teacher_login.php');
    exit;
}

require_once __DIR__ . '/../db.php';

$teacher_id = (int) $_SESSION['teacher_id'];

// ==================================================================
// HELPERS
// ==================================================================

function marksBaseDir() {
    return __DIR__ . '/../admin/data/marks/';
}

function sanitizeForFile($str) {
    $str = preg_replace('/[^a-zA-Z0-9\-_]/', '_', trim((string) $str));
    $str = preg_replace('/_+/', '_', $str);
    return trim($str, '_');
}

function getStudentRegistrationColumn($pdo) {
    static $cached = null;
    if ($cached !== null) return $cached;
    $stmt = $pdo->query('SHOW COLUMNS FROM students');
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $byName = [];
    foreach ($columns as $c) { $byName[strtolower($c)] = $c; }
    foreach (['student_code', 'registration_number', 'reg_number', 'reg_no', 'student_reg', 'regnumber'] as $cand) {
        if (isset($byName[$cand])) { $cached = $byName[$cand]; return $cached; }
    }
    $cached = 'student_code';
    return $cached;
}

function getClassNameById($pdo, $classId) {
    static $cache = [];
    if (isset($cache[$classId])) return $cache[$classId];
    $stmt = $pdo->prepare('SELECT class_name FROM classes WHERE id = ? LIMIT 1');
    $stmt->execute([$classId]);
    $name = $stmt->fetchColumn();
    $cache[$classId] = $name ?: ('Class_' . (int) $classId);
    return $cache[$classId];
}

function getSubjectNameById($pdo, $subjectId) {
    static $cache = [];
    if (isset($cache[$subjectId])) return $cache[$subjectId];
    $stmt = $pdo->prepare('SELECT subject_name FROM subjects WHERE id = ? LIMIT 1');
    $stmt->execute([$subjectId]);
    $name = $stmt->fetchColumn();
    $cache[$subjectId] = $name ?: ('Subject_' . (int) $subjectId);
    return $cache[$subjectId];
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
            $years[] = ['year' => $year, 'active' => true];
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
    usort($unique, function ($a, $b) { return (int) $b['year'] <=> (int) $a['year']; });
    return $unique;
}

function getTeacherClasses($teacherId) {
    $classes = [];
    $csvFile = __DIR__ . '/../admin/nyacyina/setting/teacher_class_assignments.csv';
    if (file_exists($csvFile)) {
        $handle = fopen($csvFile, 'r');
        if ($handle !== false) {
            while (($row = fgetcsv($handle)) !== false) {
                if (empty(array_filter($row))) continue;
                if (isset($row[0]) && strtolower(trim($row[0])) === 'id') continue;
                if (count($row) < 5) continue;
                $csvTeacherId = (int) trim($row[1]);
                $csvClassId = (int) trim($row[3]);
                if ($csvTeacherId !== $teacherId) continue;
                $exists = false;
                foreach ($classes as $c) {
                    if ((int) $c['class_id'] === $csvClassId) { $exists = true; break; }
                }
                if (!$exists) {
                    $classes[] = ['class_id' => $csvClassId, 'class_name' => trim($row[4])];
                }
            }
            fclose($handle);
        }
    }
    usort($classes, function ($a, $b) { return strcasecmp($a['class_name'], $b['class_name']); });
    return $classes;
}

function getTeacherSubjects($pdo, $teacherId) {
    $subjects = [];
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT s.id AS subject_id, s.subject_name
            FROM subject_teacher_assignments sta
            INNER JOIN subjects s ON sta.subject_id = s.id
            WHERE sta.teacher_id = ? AND sta.is_active = 1
            ORDER BY s.subject_name
        ");
        $stmt->execute([$teacherId]);
        $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $subjects = [];
    }
    return $subjects;
}

function getStudentsForClass($pdo, $classId) {
    static $cache = [];
    $key = $classId;
    if (isset($cache[$key])) return $cache[$key];
    $regColumn = getStudentRegistrationColumn($pdo);
    $stmt = $pdo->prepare("SELECT id, $regColumn AS reg_number, student_name AS full_name, username FROM students WHERE class_id = ? ORDER BY student_name ASC");
    $stmt->execute([$classId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $cache[$key] = $rows;
    return $rows;
}

function findCatCsvPath($year, $term, $classId, $subjectId, $category, $pdo) {
    $folder = marksBaseDir() . sanitizeForFile($year) . '/' . sanitizeForFile($term) . '/' . sanitizeForFile(getClassNameById($pdo, $classId)) . '/' . sanitizeForFile(getSubjectNameById($pdo, $subjectId));
    if (!is_dir($folder)) return null;

    $safeCategory = sanitizeForFile($category);
    $candidates = glob($folder . '/' . $safeCategory . '_*.csv') ?: [];
    $legacyPath = $folder . '/' . $safeCategory . '.csv';
    if (file_exists($legacyPath)) $candidates[] = $legacyPath;
    if (empty($candidates)) return null;

    usort($candidates, function ($l, $r) { return filemtime($r) <=> filemtime($l); });
    return $candidates[0];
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

// Modified: accept optional $classId to filter by class
function getCatsForTeacher($pdo, $classIds, $subjectIds, $year, $term = null, $classId = null) {
    // If $classId is provided, we ignore $classIds and use that single class
    if ($classId !== null) {
        $classIds = [(int) $classId];
    }
    if (empty($classIds) || empty($subjectIds)) return [];

    $ph1 = implode(',', array_fill(0, count($classIds), '?'));
    $ph2 = implode(',', array_fill(0, count($subjectIds), '?'));
    $sql = "SELECT id, category_name, total_marks, class_id, subject_id, year, term
            FROM cat_marks
            WHERE class_id IN ($ph1) AND subject_id IN ($ph2) AND year = ?";
    $params = array_merge($classIds, $subjectIds, [$year]);
    if ($term && $term !== 'All') {
        $sql .= " AND term = ?";
        $params[] = $term;
    }
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Modified: accept classId and only build for that class
function buildSubjectsOverview($pdo, $teacherId, $year, $term, $classId) {
    $classes = getTeacherClasses($teacherId);
    // Filter to the specific class
    $classIds = [];
    foreach ($classes as $c) {
        if ((int) $c['class_id'] === (int) $classId) {
            $classIds[] = $c['class_id'];
            break;
        }
    }
    if (empty($classIds)) return [];

    $subjects = getTeacherSubjects($pdo, $teacherId);
    $subjectIds = array_column($subjects, 'subject_id');

    $cats = getCatsForTeacher($pdo, $classIds, $subjectIds, $year, $term, $classId); // pass $classId to filter

    $bySubject = [];
    foreach ($subjects as $s) {
        $bySubject[$s['subject_id']] = [
            'subject_id' => (int) $s['subject_id'],
            'subject_name' => $s['subject_name'],
            'obtained' => 0.0,
            'possible' => 0.0,
            'cat_count' => 0,
            'students' => [],
            'terms' => [],
            'pass_count' => 0,
            'entry_count' => 0,
        ];
    }

    foreach ($cats as $cat) {
        $subjectId = (int) $cat['subject_id'];
        if (!isset($bySubject[$subjectId])) continue;

        $csvPath = findCatCsvPath($cat['year'], $cat['term'], (int) $cat['class_id'], $subjectId, $cat['category_name'], $pdo);
        if (!$csvPath) continue;

        $marks = readMarksFromCSV($csvPath);
        if (empty($marks)) continue;

        $max = (float) $cat['total_marks'];
        $bySubject[$subjectId]['cat_count']++;

        $termKey = $cat['term'];
        if (!isset($bySubject[$subjectId]['terms'][$termKey])) {
            $bySubject[$subjectId]['terms'][$termKey] = ['obtained' => 0.0, 'possible' => 0.0];
        }

        foreach ($marks as $reg => $rawScore) {
            if ($rawScore === '') continue;
            $score = (float) $rawScore;
            $studentKey = $cat['class_id'] . '|' . $reg;

            $bySubject[$subjectId]['obtained'] += $score;
            $bySubject[$subjectId]['possible'] += $max;
            $bySubject[$subjectId]['students'][$studentKey] = true;
            $bySubject[$subjectId]['entry_count']++;
            if ($max > 0 && ($score / $max) >= 0.5) {
                $bySubject[$subjectId]['pass_count']++;
            }

            $bySubject[$subjectId]['terms'][$termKey]['obtained'] += $score;
            $bySubject[$subjectId]['terms'][$termKey]['possible'] += $max;
        }
    }

    $result = [];
    foreach ($bySubject as $subjectId => $data) {
        $percentage = $data['possible'] > 0 ? round(($data['obtained'] / $data['possible']) * 100, 1) : null;
        $passRate = $data['entry_count'] > 0 ? round(($data['pass_count'] / $data['entry_count']) * 100, 1) : null;

        $termTrend = [];
        $termOrder = ['Term 1' => 1, 'Term 2' => 2, 'Term 3' => 3];
        $termKeys = array_keys($data['terms']);
        usort($termKeys, function ($a, $b) use ($termOrder) {
            return ($termOrder[$a] ?? 99) <=> ($termOrder[$b] ?? 99);
        });
        foreach ($termKeys as $tk) {
            $t = $data['terms'][$tk];
            $termTrend[] = [
                'term' => $tk,
                'percentage' => $t['possible'] > 0 ? round(($t['obtained'] / $t['possible']) * 100, 1) : 0,
            ];
        }

        $result[] = [
            'subject_id' => $data['subject_id'],
            'subject_name' => $data['subject_name'],
            'percentage' => $percentage,
            'pass_rate' => $passRate,
            'obtained' => round($data['obtained'], 1),
            'possible' => round($data['possible'], 1),
            'cat_count' => $data['cat_count'],
            'student_count' => count($data['students']),
            'entry_count' => $data['entry_count'],
            'term_trend' => $termTrend,
            'has_data' => $data['possible'] > 0,
        ];
    }

    usort($result, function ($a, $b) {
        $ap = $a['percentage'] ?? -1;
        $bp = $b['percentage'] ?? -1;
        return $bp <=> $ap;
    });

    return $result;
}

// Modified: accept classId
function buildSubjectDetail($pdo, $teacherId, $year, $term, $subjectId, $classId) {
    $classes = getTeacherClasses($teacherId);
    $classIds = [];
    foreach ($classes as $c) {
        if ((int) $c['class_id'] === (int) $classId) {
            $classIds[] = $c['class_id'];
            break;
        }
    }
    if (empty($classIds)) return null;

    $classNameById = [];
    foreach ($classes as $c) { $classNameById[$c['class_id']] = $c['class_name']; }

    $cats = getCatsForTeacher($pdo, $classIds, [$subjectId], $year, $term, $classId);
    $catsAllTerms = getCatsForTeacher($pdo, $classIds, [$subjectId], $year, null, $classId);

    $studentTotals = [];
    $catBreakdown = [];

    foreach ($cats as $cat) {
        $classIdCat = (int) $cat['class_id'];
        $csvPath = findCatCsvPath($cat['year'], $cat['term'], $classIdCat, $subjectId, $cat['category_name'], $pdo);
        $marks = $csvPath ? readMarksFromCSV($csvPath) : [];
        $max = (float) $cat['total_marks'];

        $studentsInClass = getStudentsForClass($pdo, $classIdCat);
        $nameByReg = [];
        foreach ($studentsInClass as $s) { $nameByReg[$s['reg_number']] = $s['full_name']; }

        $scores = [];
        foreach ($marks as $reg => $rawScore) {
            if ($rawScore === '') continue;
            $score = (float) $rawScore;
            $scores[] = $score;

            $key = $classIdCat . '|' . $reg;
            if (!isset($studentTotals[$key])) {
                $studentTotals[$key] = [
                    'reg' => $reg,
                    'name' => $nameByReg[$reg] ?? $reg,
                    'class_id' => $classIdCat,
                    'class_name' => $classNameById[$classIdCat] ?? getClassNameById($pdo, $classIdCat),
                    'obtained' => 0.0,
                    'possible' => 0.0,
                ];
            }
            $studentTotals[$key]['obtained'] += $score;
            $studentTotals[$key]['possible'] += $max;
        }

        $avg = count($scores) ? array_sum($scores) / count($scores) : 0;
        $catBreakdown[] = [
            'cat_name' => $cat['category_name'],
            'term' => $cat['term'],
            'class_name' => $classNameById[$classIdCat] ?? getClassNameById($pdo, $classIdCat),
            'max' => $max,
            'entries' => count($scores),
            'average' => round($avg, 1),
            'average_pct' => $max > 0 ? round(($avg / $max) * 100, 1) : 0,
            'highest' => count($scores) ? max($scores) : 0,
            'lowest' => count($scores) ? min($scores) : 0,
        ];
    }

    $studentList = [];
    foreach ($studentTotals as $row) {
        $pct = $row['possible'] > 0 ? round(($row['obtained'] / $row['possible']) * 100, 1) : 0;
        $studentList[] = [
            'reg' => $row['reg'],
            'name' => $row['name'],
            'class_name' => $row['class_name'],
            'obtained' => round($row['obtained'], 1),
            'possible' => round($row['possible'], 1),
            'percentage' => $pct,
        ];
    }
    usort($studentList, function ($a, $b) { return $b['percentage'] <=> $a['percentage']; });
    foreach ($studentList as $i => &$row) { $row['rank'] = $i + 1; }
    unset($row);

    $termAgg = [];
    foreach ($catsAllTerms as $cat) {
        $classIdCat = (int) $cat['class_id'];
        $csvPath = findCatCsvPath($cat['year'], $cat['term'], $classIdCat, $subjectId, $cat['category_name'], $pdo);
        $marks = $csvPath ? readMarksFromCSV($csvPath) : [];
        $max = (float) $cat['total_marks'];
        $termKey = $cat['term'];
        if (!isset($termAgg[$termKey])) $termAgg[$termKey] = ['obtained' => 0.0, 'possible' => 0.0];
        foreach ($marks as $reg => $rawScore) {
            if ($rawScore === '') continue;
            $termAgg[$termKey]['obtained'] += (float) $rawScore;
            $termAgg[$termKey]['possible'] += $max;
        }
    }
    $termOrder = ['Term 1' => 1, 'Term 2' => 2, 'Term 3' => 3];
    $termKeys = array_keys($termAgg);
    usort($termKeys, function ($a, $b) use ($termOrder) { return ($termOrder[$a] ?? 99) <=> ($termOrder[$b] ?? 99); });
    $trend = [];
    foreach ($termKeys as $tk) {
        $t = $termAgg[$tk];
        $trend[] = ['term' => $tk, 'percentage' => $t['possible'] > 0 ? round(($t['obtained'] / $t['possible']) * 100, 1) : 0];
    }

    $overallObtained = array_sum(array_column($studentTotals, 'obtained'));
    $overallPossible = array_sum(array_column($studentTotals, 'possible'));

    return [
        'subject_name' => getSubjectNameById($pdo, $subjectId),
        'summary' => [
            'percentage' => $overallPossible > 0 ? round(($overallObtained / $overallPossible) * 100, 1) : 0,
            'student_count' => count($studentList),
            'cat_count' => count($cats),
        ],
        'students' => $studentList,
        'cat_breakdown' => $catBreakdown,
        'term_trend' => $trend,
    ];
}

// ==================================================================
// AJAX ROUTER
// ==================================================================
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    if (!isset($_SESSION['teacher_id'])) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    }

    $action = $_GET['ajax'];

    if ($action === 'get_years') {
        echo json_encode(['success' => true, 'years' => getYearList($pdo)]);
        exit;
    }

    if ($action === 'get_classes') {
        $classes = getTeacherClasses($teacher_id);
        echo json_encode(['success' => true, 'classes' => $classes]);
        exit;
    }

    if ($action === 'get_overview') {
        $year = trim((string) ($_GET['year'] ?? ''));
        $term = trim((string) ($_GET['term'] ?? 'All'));
        $classId = (int) ($_GET['class_id'] ?? 0);
        if ($year === '' || $classId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Year and Class are required.']);
            exit;
        }
        $subjects = getTeacherSubjects($pdo, $teacher_id);
        if (empty($subjects)) {
            echo json_encode(['success' => true, 'overview' => [], 'has_assignments' => false]);
            exit;
        }
        $overview = buildSubjectsOverview($pdo, $teacher_id, $year, $term, $classId);
        echo json_encode(['success' => true, 'overview' => $overview, 'has_assignments' => true]);
        exit;
    }

    if ($action === 'get_subject_detail') {
        $year = trim((string) ($_GET['year'] ?? ''));
        $term = trim((string) ($_GET['term'] ?? 'All'));
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $classId = (int) ($_GET['class_id'] ?? 0);
        if ($year === '' || $subjectId <= 0 || $classId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Missing required filters.']);
            exit;
        }
        $detail = buildSubjectDetail($pdo, $teacher_id, $year, $term, $subjectId, $classId);
        if (!$detail) {
            echo json_encode(['success' => false, 'message' => 'No data for this subject in selected class.']);
            exit;
        }
        echo json_encode(['success' => true, 'detail' => $detail]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown ajax action']);
    exit;
}

// ==================================================================
// PAGE BOOTSTRAP DATA
// ==================================================================
$years = getYearList($pdo);
$defaultYear = '';
foreach ($years as $y) { if (!empty($y['active'])) { $defaultYear = $y['year']; break; } }
if ($defaultYear === '' && !empty($years)) { $defaultYear = $years[0]['year']; }

$classes = getTeacherClasses($teacher_id);
$defaultClass = !empty($classes) ? $classes[0]['class_id'] : 0;

$current_year_system = date('Y');
$teacher_name = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Subject Performance & Analytics Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');
* { box-sizing: border-box; font-family: 'Inter', sans-serif; }
body { background-color: #f8fafc; color: #0f172a; }

.card-shadow {
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
}

.subject-item {
    transition: all 0.2s ease-in-out;
}
.subject-item:hover {
    border-color: #3b82f6;
    transform: translateY(-1px);
}
.subject-item.active {
    border-color: #2563eb;
    background-color: #eff6ff;
}

.spin { animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

::-webkit-scrollbar { width: 6px; height: 6px; }
::-webkit-scrollbar-track { background: #f1f5f9; }
::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }

.hidden-panel {
    display: none !important;
}
</style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body class="p-3 sm:p-6 min-h-screen">

<div class="max-w-[1600px] mx-auto space-y-5">

    <!-- TOP NAV / HEADER -->
    <header class="bg-white rounded-2xl p-4 sm:p-6 card-shadow border border-slate-200/80 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100">
                    <i class="fa-solid fa-chart-line text-blue-600"></i> Subject Performance
                </span>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-100">
                    <i class="fa-solid fa-calendar-day"></i> Current Year: <?= $current_year_system ?>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-2 tracking-tight">Teacher Performance Analytics</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Welcome back, <span class="font-semibold text-slate-800"><?= $teacher_name ?></span>. Review grades, analyze distributions, and track progress.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 border-t md:border-t-0 pt-3 md:pt-0 border-slate-100">
            <!-- Class Selector -->
            <div class="flex flex-col text-left">
                <label class="text-[10px] font-bold uppercase text-slate-400 px-1">Class</label>
                <select id="classSelect" class="text-xs font-bold border border-slate-300 rounded-lg px-3 py-2 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['class_id'] ?>" <?= $c['class_id'] == $defaultClass ? 'selected' : '' ?>><?= htmlspecialchars($c['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex flex-col text-left">
                <label class="text-[10px] font-bold uppercase text-slate-400 px-1">Academic Year</label>
                <select id="yearSelect" class="text-xs font-bold border border-slate-300 rounded-lg px-3 py-2 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500"></select>
            </div>
            <div class="flex flex-col text-left">
                <label class="text-[10px] font-bold uppercase text-slate-400 px-1">Term</label>
                <select id="termSelect" class="text-xs font-bold border border-slate-300 rounded-lg px-3 py-2 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="All">All Terms</option>
                    <option value="Term 1">Term 1</option>
                    <option value="Term 2">Term 2</option>
                    <option value="Term 3">Term 3</option>
                </select>
            </div>
            <div class="flex items-end gap-2 mt-auto">
                <button id="analytics-btn" onclick="openAnalytics()" class="text-xs font-semibold bg-indigo-600 hover:bg-indigo-700 text-white border border-indigo-600 px-3 py-2 rounded-lg flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-chart-pie"></i> Detailed Analytics
                </button>
                <button id="reloadBtn" class="text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-300 px-3 py-2 rounded-lg flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-rotate" id="reloadIcon"></i> Refresh
                </button>
                <a href="teacher_marks_class.php" class="text-xs font-semibold bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-lg flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-arrow-left"></i> Back
                </a>
            </div>
        </div>
    </header>

    <!-- METRICS DISPLAY -->
    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 card-shadow">
            <div class="text-xs font-bold uppercase text-slate-400 tracking-wider">Total Subjects</div>
            <div class="text-2xl font-black text-slate-900 mt-1" id="mSubjects">–</div>
            <p class="text-[11px] text-slate-500 mt-1">Assigned subjects</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 card-shadow">
            <div class="text-xs font-bold uppercase text-slate-400 tracking-wider">Assessed Students</div>
            <div class="text-2xl font-black text-blue-600 mt-1" id="mStudents">–</div>
            <p class="text-[11px] text-slate-500 mt-1">Active student entries</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 card-shadow">
            <div class="text-xs font-bold uppercase text-slate-400 tracking-wider">Overall Average</div>
            <div class="text-2xl font-black text-emerald-600 mt-1" id="mAverage">–</div>
            <p class="text-[11px] text-slate-500 mt-1">Mean subject percentage</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 card-shadow">
            <div class="text-xs font-bold uppercase text-slate-400 tracking-wider">Top Performing Subject</div>
            <div class="text-lg font-black text-slate-900 mt-1 truncate" id="mTop">–</div>
            <p class="text-[11px] text-slate-500 mt-1">Highest recorded score</p>
        </div>
    </div>

    <!-- PODIUM GRID -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 card-shadow">
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
            <i class="fa-solid fa-trophy text-amber-500"></i> Top Rated Subjects
        </h2>
        <div id="podiumGrid" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <p class="text-xs text-slate-400 col-span-full text-center py-4">Loading top performers...</p>
        </div>
    </div>

    <!-- MAIN TWO COLUMN LAYOUT -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

        <!-- LEFT SIDEBAR: SUBJECT SELECTOR -->
        <aside class="lg:col-span-4 bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 card-shadow flex flex-col h-full max-h-[700px]">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500">Subject Overview</h2>
                <span class="text-[10px] font-bold bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full" id="subjectCountTag">0 Subjects</span>
            </div>
            <div class="relative mb-3">
                <input id="subjectSearch" type="text" placeholder="Search subject name..." class="w-full pl-9 pr-3 py-2 text-xs border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 transition">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
            </div>
            <div id="subjectList" class="space-y-2 overflow-y-auto flex-grow pr-1"></div>
        </aside>

        <!-- RIGHT PANEL: DETAILED METRICS -->
        <main class="lg:col-span-8 space-y-5">

            <!-- COMPARISON CHART -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 card-shadow">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-3 gap-2">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 flex items-center gap-1.5">
                        <i class="fa-solid fa-chart-column text-blue-600"></i> Subject Comparison Analysis
                    </h2>
                    <div class="flex gap-1 bg-slate-100 p-1 rounded-lg self-start sm:self-auto" id="comparisonTabs">
                        <button class="text-[11px] font-bold px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 transition active bg-white shadow-sm" data-metric="percentage">Average %</button>
                        <button class="text-[11px] font-bold px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 transition" data-metric="pass_rate">Pass Rate %</button>
                        <button class="text-[11px] font-bold px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 transition" data-metric="student_count">Student Count</button>
                    </div>
                </div>
                <div class="relative w-full h-[250px]">
                    <canvas id="comparisonChart"></canvas>
                </div>
            </div>

            <!-- DRILL-DOWN CONTAINER - HIDDEN INITIALLY -->
            <div class="bg-white p-4 sm:p-6 rounded-2xl border border-slate-200/80 card-shadow hidden-panel" id="detailPanel">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900" id="detailTitle">Select a Subject</h2>
                        <p class="text-xs text-slate-500" id="detailSubtitle">Click any subject from the sidebar to inspect complete records.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button id="exportCsvBtn" class="text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg flex items-center gap-1.5 transition" style="display:none;">
                            <i class="fa-solid fa-file-csv"></i> Export Data
                        </button>
                        <button id="printBtn" class="text-xs font-bold bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-2 rounded-lg flex items-center gap-1.5 transition" style="display:none;">
                            <i class="fa-solid fa-print"></i> Print
                        </button>
                    </div>
                </div>

                <div id="detailEmpty" class="text-center py-16 text-slate-400" style="display:none;">
                    <i class="fa-solid fa-arrow-pointer text-3xl mb-2 text-slate-300"></i>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-400">No Subject Selected</p>
                </div>

                <div id="detailBody" class="mt-4 space-y-5" style="display:none;">

                    <!-- DETAILED STATS -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/60">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Subject Avg</div>
                            <div class="text-lg font-black text-slate-800 mt-0.5" id="dAverage">–</div>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/60">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Total Students</div>
                            <div class="text-lg font-black text-slate-800 mt-0.5" id="dStudents">–</div>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/60">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Tests Recorded</div>
                            <div class="text-lg font-black text-slate-800 mt-0.5" id="dCats">–</div>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/60">
                            <div class="text-[10px] font-bold uppercase text-slate-400">Top Student</div>
                            <div class="text-xs font-black text-emerald-600 mt-1 truncate" id="dBest">–</div>
                        </div>
                    </div>

                    <!-- BAND ADJUSTMENT -->
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                <i class="fa-solid fa-sliders text-blue-500 mr-1"></i> Custom Grade Thresholds (%)
                            </span>
                            <button id="resetBandsBtn" class="text-[11px] font-bold text-blue-600 hover:underline">Reset Defaults</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 mt-2" id="bandEditor"></div>
                    </div>

                    <!-- CHARTS GRID -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-slate-200 rounded-xl p-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Grade Distribution</h3>
                            <div class="relative w-full h-[220px]"><canvas id="gradeDonut"></canvas></div>
                        </div>
                        <div class="border border-slate-200 rounded-xl p-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Term Trend Performance</h3>
                            <div class="relative w-full h-[220px]"><canvas id="trendChart"></canvas></div>
                        </div>
                    </div>

                    <!-- LEADERBOARD GRID -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="border border-slate-200 rounded-xl p-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-emerald-600 mb-2 flex items-center gap-1">
                                <i class="fa-solid fa-circle-up"></i> Top Performing Students
                            </h3>
                            <div id="topStudents" class="space-y-1.5"></div>
                        </div>
                        <div class="border border-slate-200 rounded-xl p-3">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-rose-600 mb-2 flex items-center gap-1">
                                <i class="fa-solid fa-circle-down"></i> Academic Support Needed
                            </h3>
                            <div id="bottomStudents" class="space-y-1.5"></div>
                        </div>
                    </div>

                    <!-- TEST SUMMARY TABLE -->
                    <div class="border border-slate-200 rounded-xl p-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Assessment Records</h3>
                        <div class="overflow-x-auto max-h-[220px] overflow-y-auto">
                            <table class="w-full text-left border-collapse" id="catTable">
                                <thead>
                                    <tr class="border-b border-slate-200 text-[10px] font-extrabold uppercase text-slate-400 bg-slate-50">
                                        <th class="p-2">Category</th>
                                        <th class="p-2">Term</th>
                                        <th class="p-2">Class</th>
                                        <th class="p-2">Max Marks</th>
                                        <th class="p-2">Avg</th>
                                        <th class="p-2">Avg %</th>
                                        <th class="p-2">High</th>
                                        <th class="p-2">Low</th>
                                        <th class="p-2">Entries</th>
                                    </tr>
                                </thead>
                                <tbody class="text-xs divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- FULL MARKS LIST TABLE -->
                    <div class="border border-slate-200 rounded-xl p-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-2 gap-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Complete Student Register</h3>
                            <input id="studentTableSearch" type="text" placeholder="Filter student name..." class="text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 bg-slate-50 focus:bg-white focus:outline-none w-full sm:w-48">
                        </div>
                        <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                            <table class="w-full text-left border-collapse" id="studentTable">
                                <thead>
                                    <tr class="border-b border-slate-200 text-[10px] font-extrabold uppercase text-slate-400 bg-slate-50">
                                        <th class="p-2">Rank</th>
                                        <th class="p-2">Student Name</th>
                                        <th class="p-2">Class</th>
                                        <th class="p-2">Obtained</th>
                                        <th class="p-2">Possible</th>
                                        <th class="p-2">Score %</th>
                                        <th class="p-2">Grade</th>
                                    </tr>
                                </thead>
                                <tbody class="text-xs divide-y divide-slate-100"></tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </main>
    </div>
</div>

<script>
const $ = (id) => document.getElementById(id);

let state = {
    years: [],
    year: '',
    term: 'All',
    classId: <?= json_encode($defaultClass) ?>,
    overview: [],
    selectedSubjectId: null,
    detail: null,
    comparisonMetric: 'percentage',
    bands: [90, 80, 70, 60, 50],
};

let comparisonChartInstance = null;
let donutChartInstance = null;
let trendChartInstance = null;

function openAnalytics() {
    if (state.selectedSubjectId) {
        window.location.href = `subject_analytics.php?year=${encodeURIComponent(state.year)}&term=${encodeURIComponent(state.term)}&subject_id=${state.selectedSubjectId}&class_id=${state.classId}`;
    } else {
        const detailPanel = $('detailPanel');
        if (detailPanel && !detailPanel.classList.contains('hidden-panel')) {
            detailPanel.scrollIntoView({ behavior: 'smooth' });
        } else {
            document.querySelector('.lg\\:col-span-8').scrollIntoView({ behavior: 'smooth' });
        }
    }
}

async function fetchJson(url) {
    const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
    const text = await res.text();
    try { return JSON.parse(text); } catch (e) {
        console.error('Bad response', text);
        throw new Error('Invalid response from server');
    }
}

function pct(n) { return (n === null || n === undefined) ? 'N/A' : n + '%'; }

function gradeForPercentage(p, bands) {
    const labels = ['A', 'B', 'C', 'D', 'E', 'F'];
    for (let i = 0; i < bands.length; i++) {
        if (p >= bands[i]) return labels[i];
    }
    return labels[labels.length - 1];
}

function bandLabelSet(bands) {
    const labels = [];
    labels.push(`${bands[0]}-100%`);
    for (let i = 0; i < bands.length - 1; i++) {
        labels.push(`${bands[i+1]}-${bands[i]-1}%`);
    }
    labels.push(`Below ${bands[bands.length-1]}%`);
    return labels;
}

function renderBandEditor() {
    const container = $('bandEditor');
    container.innerHTML = '';
    const labels = ['A ≥', 'B ≥', 'C ≥', 'D ≥', 'E ≥'];
    state.bands.forEach((val, idx) => {
        const wrap = document.createElement('div');
        wrap.className = 'flex items-center gap-1 border border-slate-200 bg-white px-2 py-1 rounded-lg';
        wrap.innerHTML = `<span class="text-[10px] font-bold text-slate-500">${labels[idx]}</span>
            <input type="number" class="w-10 text-xs font-bold text-center border-b border-slate-300 focus:outline-none" data-idx="${idx}" value="${val}" min="0" max="100">`;
        container.appendChild(wrap);
    });
    container.querySelectorAll('input').forEach(inp => {
        inp.addEventListener('change', () => {
            const idx = parseInt(inp.dataset.idx, 10);
            let val = parseFloat(inp.value);
            if (isNaN(val)) val = state.bands[idx];
            state.bands[idx] = val;
            renderDetail();
        });
    });
}

$('resetBandsBtn').addEventListener('click', () => {
    state.bands = [90, 80, 70, 60, 50];
    renderBandEditor();
    renderDetail();
});

async function loadYears() {
    const data = await fetchJson('subject_analytics.php?ajax=get_years');
    if (!data.success) throw new Error('Could not fetch years');
    state.years = data.years || [];
    const sel = $('yearSelect');
    sel.innerHTML = '';
    state.years.forEach(y => {
        const opt = document.createElement('option');
        opt.value = y.year;
        opt.textContent = y.year + (y.active ? ' (Active)' : '');
        sel.appendChild(opt);
    });
    const activeYear = state.years.find(y => y.active);
    state.year = activeYear ? activeYear.year : (state.years[0] ? state.years[0].year : '');
    sel.value = state.year;
}

async function loadOverview() {
    $('reloadIcon').classList.add('spin');
    try {
        const url = `subject_analytics.php?ajax=get_overview&year=${encodeURIComponent(state.year)}&term=${encodeURIComponent(state.term)}&class_id=${state.classId}`;
        const data = await fetchJson(url);
        if (!data.success) throw new Error(data.message || 'Failed to load analysis');
        state.overview = data.overview || [];
        if (data.has_assignments === false) {
            $('subjectList').innerHTML = '<div class="text-xs text-slate-400 text-center py-6">No assigned subjects found for this class.</div>';
        }
        renderMetricStrip();
        renderPodium();
        renderSubjectList();
        renderComparisonChart();
        if (state.selectedSubjectId) {
            const stillExists = state.overview.find(s => s.subject_id === state.selectedSubjectId);
            if (stillExists) { await loadSubjectDetail(state.selectedSubjectId); }
            else { state.selectedSubjectId = null; showEmptyDetail(); }
        }
    } catch (err) {
        $('subjectList').innerHTML = `<div class="text-xs text-rose-500 text-center py-6">${err.message}</div>`;
    } finally {
        $('reloadIcon').classList.remove('spin');
    }
}

function renderMetricStrip() {
    const withData = state.overview.filter(s => s.has_data);
    $('mSubjects').textContent = state.overview.length;
    let obtainedSum = 0, possibleSum = 0;
    withData.forEach(s => { obtainedSum += s.obtained; possibleSum += s.possible; });
    $('mStudents').textContent = withData.reduce((acc, s) => acc + s.student_count, 0);
    $('mAverage').textContent = possibleSum > 0 ? (Math.round((obtainedSum / possibleSum) * 1000) / 10) + '%' : 'N/A';
    $('mTop').textContent = withData.length ? withData[0].subject_name : 'N/A';
}

function renderPodium() {
    const grid = $('podiumGrid');
    const withData = state.overview.filter(s => s.has_data).slice(0, 3);
    if (!withData.length) {
        grid.innerHTML = '<p class="text-xs text-slate-400 col-span-full text-center py-4">No mark logs available for selected parameters.</p>';
        return;
    }
    const cardsStyle = [
        'bg-amber-50/60 border-amber-200 text-amber-900',
        'bg-slate-50 border-slate-200 text-slate-800',
        'bg-orange-50/60 border-orange-200 text-orange-900'
    ];
    const medalIcons = ['🥇', '🥈', '🥉'];
    grid.innerHTML = '';
    withData.forEach((s, i) => {
        const div = document.createElement('div');
        div.className = `rounded-xl p-3.5 border ${cardsStyle[i]} cursor-pointer transition hover:shadow-md`;
        div.onclick = () => selectSubject(s.subject_id);
        div.innerHTML = `
            <div class="flex items-center justify-between">
                <span class="text-xl">${medalIcons[i]}</span>
                <span class="text-xs font-black px-2 py-0.5 rounded-full bg-white/80 border">${pct(s.percentage)}</span>
            </div>
            <div class="text-xs font-bold mt-2 truncate">${s.subject_name}</div>
            <div class="text-[10px] opacity-75 mt-0.5">${s.student_count} Students Assessed</div>
        `;
        grid.appendChild(div);
    });
}

function renderSubjectList() {
    const list = $('subjectList');
    const query = ($('subjectSearch').value || '').toLowerCase().trim();
    const filtered = state.overview.filter(s => s.subject_name.toLowerCase().includes(query));
    $('subjectCountTag').textContent = `${filtered.length} Subjects`;

    if (!filtered.length) {
        list.innerHTML = '<div class="text-xs text-slate-400 text-center py-6">No subjects found.</div>';
        return;
    }

    list.innerHTML = '';
    filtered.forEach(s => {
        const isActive = s.subject_id === state.selectedSubjectId;
        const row = document.createElement('div');
        row.className = `subject-item p-3 rounded-xl border border-slate-200 bg-white cursor-pointer ${isActive ? 'active' : ''}`;
        row.onclick = () => selectSubject(s.subject_id);
        
        let badgeColor = 'bg-slate-100 text-slate-600';
        if (s.percentage !== null) {
            badgeColor = s.percentage >= 50 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200';
        }

        row.innerHTML = `
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="text-xs font-bold text-slate-800 truncate">${s.subject_name}</div>
                    <div class="text-[10px] text-slate-400 mt-0.5">${s.student_count} Students · ${s.cat_count} Tests</div>
                </div>
                <span class="text-xs font-black px-2 py-0.5 rounded-md border ${badgeColor}">${pct(s.percentage)}</span>
            </div>
        `;
        list.appendChild(row);
    });
}

$('subjectSearch').addEventListener('input', renderSubjectList);

function renderComparisonChart() {
    const withData = state.overview.filter(s => s.has_data);
    const labels = withData.map(s => s.subject_name);
    const metric = state.comparisonMetric;
    const values = withData.map(s => s[metric] ?? 0);

    const ctx = $('comparisonChart').getContext('2d');
    if (comparisonChartInstance) comparisonChartInstance.destroy();
    comparisonChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: metric === 'percentage' ? 'Average %' : (metric === 'pass_rate' ? 'Pass Rate %' : 'Students'),
                data: values,
                backgroundColor: values.map(v => metric === 'student_count' ? '#3b82f6' : (v >= 50 ? '#10b981' : '#f43f5e')),
                borderRadius: 4,
                maxBarThickness: 36,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            onClick: (evt, elements) => {
                if (elements.length) {
                    const idx = elements[0].index;
                    selectSubject(withData[idx].subject_id);
                }
            },
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });
}

document.querySelectorAll('#comparisonTabs button').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#comparisonTabs button').forEach(b => {
            b.classList.remove('bg-white', 'shadow-sm', 'text-slate-900');
            b.classList.add('text-slate-600');
        });
        btn.classList.add('bg-white', 'shadow-sm', 'text-slate-900');
        state.comparisonMetric = btn.dataset.metric;
        renderComparisonChart();
    });
});

async function selectSubject(subjectId) {
    state.selectedSubjectId = subjectId;
    const detailPanel = $('detailPanel');
    detailPanel.classList.remove('hidden-panel');
    renderSubjectList();
    await loadSubjectDetail(subjectId);
}

async function loadSubjectDetail(subjectId) {
    const detailPanel = $('detailPanel');
    detailPanel.classList.remove('hidden-panel');
    $('detailEmpty').style.display = 'none';
    $('detailBody').style.display = 'block';
    $('detailTitle').textContent = 'Loading Records...';
    try {
        const url = `subject_analytics.php?ajax=get_subject_detail&year=${encodeURIComponent(state.year)}&term=${encodeURIComponent(state.term)}&subject_id=${subjectId}&class_id=${state.classId}`;
        const data = await fetchJson(url);
        if (!data.success) throw new Error(data.message || 'Failed to fetch details');
        state.detail = data.detail;
        renderDetail();
    } catch (err) {
        $('detailTitle').textContent = 'Error Fetching Data';
        $('detailSubtitle').textContent = err.message;
    }
}

function showEmptyDetail() {
    const detailPanel = $('detailPanel');
    detailPanel.classList.add('hidden-panel');
    $('detailEmpty').style.display = 'block';
    $('detailBody').style.display = 'none';
    $('detailTitle').textContent = 'Select a Subject';
    $('detailSubtitle').textContent = 'Click any subject from the sidebar to inspect complete records.';
    $('exportCsvBtn').style.display = 'none';
    $('printBtn').style.display = 'none';
}

function renderDetail() {
    if (!state.detail) return;
    const d = state.detail;
    $('detailTitle').textContent = `${d.subject_name} — Academic Year ${state.year} (${state.term})`;
    $('detailSubtitle').textContent = `${d.summary.student_count} Total Students Assessed · ${d.summary.cat_count} Assessment Categories`;
    $('exportCsvBtn').style.display = 'inline-flex';
    $('printBtn').style.display = 'inline-flex';

    $('dAverage').textContent = pct(d.summary.percentage);
    $('dStudents').textContent = d.summary.student_count;
    $('dCats').textContent = d.summary.cat_count;
    $('dBest').textContent = d.students.length ? d.students[0].name : 'N/A';

    renderBandEditor();
    renderGradeDonut();
    renderTrendChart();
    renderTopBottomStudents();
    renderCatTable();
    renderStudentTable();
}

function renderGradeDonut() {
    const bands = [...state.bands].sort((a, b) => b - a);
    const labels = bandLabelSet(bands);
    const counts = new Array(labels.length).fill(0);

    state.detail.students.forEach(s => {
        const p = s.percentage;
        let placed = false;
        for (let i = 0; i < bands.length; i++) {
            if (p >= bands[i]) { counts[i]++; placed = true; break; }
        }
        if (!placed) counts[counts.length - 1]++;
    });

    const colors = ['#10b981', '#3b82f6', '#8b5cf6', '#f59e0b', '#f97316', '#ef4444'];
    const ctx = $('gradeDonut').getContext('2d');
    if (donutChartInstance) donutChartInstance.destroy();
    donutChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: { labels, datasets: [{ data: counts, backgroundColor: colors.slice(0, labels.length) }] },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } } }
        }
    });
}

function renderTrendChart() {
    const trend = state.detail.term_trend || [];
    const ctx = $('trendChart').getContext('2d');
    if (trendChartInstance) trendChartInstance.destroy();
    trendChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: trend.map(t => t.term),
            datasets: [{
                label: 'Average %',
                data: trend.map(t => t.percentage),
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                tension: 0.3,
                fill: true,
                pointRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, max: 100 } }
        }
    });
}

function renderTopBottomStudents() {
    const students = state.detail.students;
    const top = students.slice(0, 5);
    const bottom = students.slice(-5).reverse();

    const renderRow = (s) => `
        <div class="flex items-center justify-between bg-slate-50 border border-slate-200/60 rounded-lg px-2.5 py-1.5">
            <span class="text-xs font-medium text-slate-700 truncate">#${s.rank} ${s.name}</span>
            <span class="text-xs font-black ${s.percentage >= 50 ? 'text-emerald-600' : 'text-rose-600'}">${s.percentage}%</span>
        </div>
    `;
    $('topStudents').innerHTML = top.length ? top.map(renderRow).join('') : '<p class="text-xs text-slate-400">No data available</p>';
    $('bottomStudents').innerHTML = bottom.length ? bottom.map(renderRow).join('') : '<p class="text-xs text-slate-400">No data available</p>';
}

function renderCatTable() {
    const tbody = document.querySelector('#catTable tbody');
    tbody.innerHTML = '';
    (state.detail.cat_breakdown || []).forEach(c => {
        const tr = document.createElement('tr');
        tr.className = "hover:bg-slate-50 transition";
        tr.innerHTML = `
            <td class="p-2 font-semibold text-slate-800">${c.cat_name}</td>
            <td class="p-2 text-slate-500">${c.term}</td>
            <td class="p-2 text-slate-500">${c.class_name}</td>
            <td class="p-2 font-medium">${c.max}</td>
            <td class="p-2 font-medium">${c.average}</td>
            <td class="p-2 font-bold text-blue-600">${c.average_pct}%</td>
            <td class="p-2 text-emerald-600 font-medium">${c.highest}</td>
            <td class="p-2 text-rose-600 font-medium">${c.lowest}</td>
            <td class="p-2 text-slate-500">${c.entries}</td>
        `;
        tbody.appendChild(tr);
    });
}

function renderStudentTable(filterQuery = '') {
    const tbody = document.querySelector('#studentTable tbody');
    tbody.innerHTML = '';
    const bands = [...state.bands].sort((a, b) => b - a);
    const q = filterQuery.toLowerCase().trim();
    const filtered = state.detail.students.filter(s => s.name.toLowerCase().includes(q) || s.reg.toLowerCase().includes(q));
    filtered.forEach(s => {
        const grade = gradeForPercentage(s.percentage, bands);
        const tr = document.createElement('tr');
        tr.className = "hover:bg-slate-50 transition";
        
        let gradeBadge = s.percentage >= 50 ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200';

        tr.innerHTML = `
            <td class="p-2 text-slate-400 font-bold">${s.rank}</td>
            <td class="p-2 font-semibold text-slate-800">${s.name}</td>
            <td class="p-2 text-slate-500">${s.class_name}</td>
            <td class="p-2 font-medium">${s.obtained}</td>
            <td class="p-2 text-slate-400">${s.possible}</td>
            <td class="p-2 font-black ${s.percentage >= 50 ? 'text-emerald-600' : 'text-rose-600'}">${s.percentage}%</td>
            <td class="p-2"><span class="px-2 py-0.5 rounded text-[10px] font-extrabold border ${gradeBadge}">${grade}</span></td>
        `;
        tbody.appendChild(tr);
    });
}

$('studentTableSearch').addEventListener('input', (e) => renderStudentTable(e.target.value));

$('exportCsvBtn').addEventListener('click', () => {
    if (!state.detail) return;
    const rows = [['Rank', 'Student', 'Class', 'Obtained', 'Possible', 'Percentage', 'Reg Number']];
    state.detail.students.forEach(s => rows.push([s.rank, s.name, s.class_name, s.obtained, s.possible, s.percentage, s.reg]));
    const csv = rows.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `${state.detail.subject_name}_${state.year}_${state.term}_class${state.classId}.csv`.replace(/\s+/g, '_');
    link.click();
});

$('printBtn').addEventListener('click', () => window.print());

$('classSelect').addEventListener('change', (e) => {
    state.classId = parseInt(e.target.value);
    state.selectedSubjectId = null;
    showEmptyDetail();
    loadOverview();
});

$('yearSelect').addEventListener('change', (e) => {
    state.year = e.target.value;
    state.selectedSubjectId = null;
    showEmptyDetail();
    loadOverview();
});

$('termSelect').addEventListener('change', (e) => {
    state.term = e.target.value;
    state.selectedSubjectId = null;
    showEmptyDetail();
    loadOverview();
});

$('reloadBtn').addEventListener('click', loadOverview);

(async function init() {
    try {
        await loadYears();
        renderBandEditor();
        await loadOverview();
        showEmptyDetail(); // hides detail panel initially
    } catch (err) {
        $('subjectList').innerHTML = `<div class="text-xs text-rose-500 text-center py-6">${err.message}</div>`;
    }
})();
</script>
</body>
</html>
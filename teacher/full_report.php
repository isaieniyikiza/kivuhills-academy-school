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
        return ['terms' => [], 'overall' => []];
    }

    $stmt = $pdo->prepare('SELECT id, category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ? ORDER BY term ASC');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($cats)) {
        return ['terms' => [], 'overall' => []];
    }

    $totals = [];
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
    ];
}

function buildStudentReport($pdo, $year, $classId, $regNumber) {
    $rankings = computeStudentRankings($pdo, $year, $classId);

    $stmt = $pdo->prepare('SELECT id, category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ? ORDER BY term ASC, category_name ASC');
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
                'obtained' => 0.0,
                'possible' => 0.0,
            ];
        }

        if (!isset($termGroups[$termKey]['subjects'][$subjectName])) {
            $termGroups[$termKey]['subjects'][$subjectName] = [
                'subject_name' => $subjectName,
                'assessments' => [],
                'obtained' => 0.0,
                'possible' => 0.0,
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
        $rankData = $rankings['terms'][$termKey] ?? [];
        $studentRank = null;
        foreach ($rankData as $entry) {
            if ($entry['reg'] === $regNumber) {
                $studentRank = $entry['rank'];
                break;
            }
        }

        $termReport[] = [
            'term' => $termKey,
            'subjects' => array_values($group['subjects']),
            'obtained' => round($group['obtained'], 1),
            'possible' => round($group['possible'], 1),
            'percentage' => $group['possible'] > 0 ? round(($group['obtained'] / $group['possible']) * 100, 1) : 0.0,
            'rank' => $studentRank,
        ];
    }

    usort($termReport, function ($a, $b) {
        $order = ['Term 1' => 1, 'Term 2' => 2, 'Term 3' => 3];
        return ($order[$a['term']] ?? 99) <=> ($order[$b['term']] ?? 99);
    });

    $overallPercentage = $overall['possible'] > 0 ? round(($overall['obtained'] / $overall['possible']) * 100, 1) : 0.0;

    $overallRankData = $rankings['overall'];
    $overallRank = null;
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
$defaultActiveYear = '';
foreach ($years as $entry) {
    if (!empty($entry['active'])) {
        $defaultActiveYear = $entry['year'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Full Report</title>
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
            grid-template-columns: 330px minmax(0, 1fr);
            gap: 20px;
        }
        .panel {
            background: rgba(255,255,255,0.96);
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 24px;
            box-shadow: 0 18px 45px rgba(15,23,42,0.08);
            backdrop-filter: blur(14px);
        }
        .nav-card {
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .nav-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px rgba(59,130,246,0.12); }
        .nav-card.active {
            border-color: #60a5fa;
            background: linear-gradient(180deg, #eff6ff 0%, #dbeafe 100%);
            box-shadow: 0 12px 24px rgba(59,130,246,0.16);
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
        .metric-box {
            background: linear-gradient(180deg, #f8fafc 0%, #eef2ff 100%);
            border: 1px solid #dbeafe;
            border-radius: 16px;
        }
        .term-box {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 10px 20px rgba(15,23,42,0.04);
        }
        .subject-row {
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            border: 1px solid #e2e8f0;
            border-radius: 14px;
        }
        .mark-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 94px;
            padding: 7px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
        }
        .mark-chip.pass { background: #dcfce7; color: #166534; }
        .mark-chip.fail { background: #fee2e2; color: #991b1b; }
        .mark-chip.neutral { background: #f1f5f9; color: #475569; }
        .rank-badge {
            background: #fef9c3;
            color: #854d0e;
            border: 1px solid #fde68a;
            border-radius: 999px;
            padding: 2px 12px;
            font-size: 10px;
            font-weight: 800;
            display: inline-block;
        }
        @media (max-width: 900px) {
            .report-shell {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 640px) {
            .report-shell {
                gap: 12px;
            }
            .panel { border-radius: 18px; }
            .nav-card { border-radius: 16px; }
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body class="min-h-screen p-3 sm:p-5">
    <div class="max-w-[1600px] mx-auto">
        <header class="mb-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="inline-flex items-center gap-2 bg-white/80 px-3 py-1.5 rounded-full border border-slate-200 text-[10px] font-extrabold uppercase tracking-[0.14em] text-slate-600">
                    <i class="fa-solid fa-chart-column text-blue-600"></i>
                    Full Student Report
                </div>
                <h1 class="mt-3 text-2xl sm:text-3xl font-black text-slate-900">Academic marks and student performance</h1>
            </div>
            <a href="teacher_marks_class.php" class="inline-flex items-center justify-center gap-2 bg-slate-900 text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-sm hover:bg-slate-700 transition">
                <i class="fa-solid fa-arrow-left"></i>
                Back to CAT Manager
            </a>
        </header>

        <div class="report-shell">
            <aside class="panel p-3 sm:p-4">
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
                        <input type="text" id="studentSearchInput" placeholder="Search name or username..." 
                               class="w-full pl-9 pr-3 py-2 text-xs border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white" />
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    </div>
                </div>

                <div>
                    <div class="mini-tag text-slate-500 mb-2">Students</div>
                    <div id="studentList" class="space-y-2 max-h-[350px] overflow-y-auto pr-1"></div>
                </div>
            </aside>

            <main class="panel p-4 sm:p-6">
                <div id="reportContent" class="min-h-[420px] flex items-center justify-center text-center text-slate-400">
                    <div>
                        <i class="fa-solid fa-book-open text-4xl mb-3 block text-slate-300"></i>
                        <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Select an active year</div>
                        <p class="mt-2 text-sm text-slate-500">Choose a year, then a class, then a student to view the full marks card.</p>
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
            selectedStudentReg: '',
        };

        const yearListEl = document.getElementById('yearList');
        const classListEl = document.getElementById('classList');
        const studentListEl = document.getElementById('studentList');
        const reportContentEl = document.getElementById('reportContent');
        const searchInputEl = document.getElementById('studentSearchInput');

        function formatPhotoUrl(photoPath) {
            if (!photoPath) return '';
            const cleanPath = photoPath.startsWith('/') ? photoPath.substring(1) : photoPath;
            return `/nyacyina/admin/${cleanPath}`;
        }

        function setLoading(target, text = 'Loading...') {
            target.innerHTML = `
                <div class="text-center py-12 text-slate-500 font-bold text-xs">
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
            renderYearList();
            renderClassList();
            renderStudentList();
            reportContentEl.innerHTML = `
                <div>
                    <i class="fa-solid fa-book-open text-4xl mb-3 block text-slate-300"></i>
                    <div class="text-xs sm:text-sm font-bold uppercase tracking-[0.18em]">Select an active year</div>
                    <p class="mt-2 text-sm text-slate-500">Choose a year, then a class, then a student to view the full marks card.</p>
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
                card.className = `nav-card flex items-center justify-between w-full text-left p-3 ${year.active ? 'active' : 'disabled'} ${isSelected ? 'border-blue-300 ring-2 ring-blue-100' : ''}`;
                if (!year.active) {
                    card.disabled = true;
                }
                card.innerHTML = `
                    <div>
                        <div class="text-sm font-extrabold text-slate-800">${year.year}</div>
                        <div class="text-[10px] font-bold ${year.active ? 'text-emerald-600' : 'text-slate-400'}">
                            ${year.active ? 'Active year' : 'Inactive year'}
                        </div>
                    </div>
                    <div class="flex items-center justify-center w-9 h-9 rounded-xl ${year.active ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500'}">
                        <i class="fa-solid ${year.active ? 'fa-check' : 'fa-lock'}"></i>
                    </div>
                `;
                if (year.active) {
                    card.addEventListener('click', () => selectYear(year.year));
                }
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
                row.className = `nav-card w-full flex items-center justify-between text-left p-3 ${isSelected ? 'active' : ''}`;
                row.innerHTML = `
                    <div>
                        <div class="text-sm font-extrabold text-slate-800">${item.class_name}</div>
                        <div class="text-[10px] font-bold text-slate-500">Class</div>
                    </div>
                    <div class="flex items-center justify-center w-9 h-9 rounded-xl bg-slate-100 text-slate-600">
                        <i class="fa-solid fa-chalkboard-user"></i>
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

                const avatarHtml = photoUrl
                    ? `<img src="${photoUrl}" alt="${student.full_name}" class="w-9 h-9 rounded-xl object-cover border border-slate-200" onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'flex items-center justify-center w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700\'><i class=\'fa-solid fa-user-graduate\'></i></div>';"/>`
                    : `<div class="flex items-center justify-center w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700"><i class="fa-solid fa-user-graduate"></i></div>`;

                const row = document.createElement('button');
                row.type = 'button';
                row.className = `nav-card w-full flex items-center justify-between text-left p-3 ${isSelected ? 'active' : ''}`;
                row.innerHTML = `
                    <div class="flex items-center gap-3 min-w-0">
                        ${avatarHtml}
                        <div class="min-w-0">
                            <div class="text-sm font-extrabold text-slate-800 truncate">${student.full_name}</div>
                            <div class="text-[10px] font-bold text-slate-500">@${student.username || student.reg_number}</div>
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
            if (!data.success) {
                throw new Error(data.message || 'Unable to load academic years.');
            }
            state.years = data.years || [];
            renderYearList();
            const activeYear = state.years.find(y => y.active)?.year || state.years[0]?.year || '';
            if (activeYear) {
                await selectYear(activeYear, false);
            }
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
            if (!data.success) {
                throw new Error(data.message || 'Unable to load classes.');
            }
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
                        <p class="mt-2 text-sm text-slate-500">Select a class from the left panel to view the students and all their recorded marks.</p>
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
            if (!data.success) {
                throw new Error(data.message || 'Unable to load students.');
            }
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
                        <p class="mt-2 text-sm text-slate-500">Choose any student from the left panel to see their full report card with all CAT marks.</p>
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
            if (shouldSetSelected) {
                state.selectedStudentReg = student.reg_number;
            }
            renderStudentList();
            setLoading(reportContentEl, 'Loading report card for ' + student.full_name + '...');
            const data = await fetchJson(`full_report.php?ajax=get_student_report&year=${encodeURIComponent(state.selectedYear)}&class_id=${encodeURIComponent(state.selectedClassId)}&reg_number=${encodeURIComponent(student.reg_number)}`);
            if (!data.success) {
                throw new Error(data.message || 'Unable to load marks report.');
            }
            renderReport(data.student, data.report);
        }

        function renderReport(student, report) {
            const container = document.createElement('div');
            container.className = 'space-y-5';

            const summary = report.summary || { obtained: 0, possible: 0, percentage: 0, count: 0, rank: null };
            const rankDisplay = summary.rank !== null ? `<span class="rank-badge"><i class="fa-solid fa-medal mr-1"></i>Rank #${summary.rank}</span>` : '';
            const photoUrl = formatPhotoUrl(student.photo);

            const avatarHeaderHtml = photoUrl
                ? `<img src="${photoUrl}" alt="${student.full_name}" class="w-16 h-16 rounded-2xl object-cover border-2 border-white shadow-md" onerror="this.onerror=null; this.remove();"/>`
                : '';

            const cardHtml = `
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4">
                        ${avatarHeaderHtml}
                        <div>
                            <div class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-blue-600">Student report</div>
                            <h2 class="mt-0.5 text-2xl font-black text-slate-900">${student.full_name || 'Student'}</h2>
                            <p class="text-xs text-slate-500 mt-0.5">${student.class_name || 'Class'} · Username: <strong>@${student.username || 'N/A'}</strong> · Code: ${student.reg_number || 'N/A'} · Year: ${state.selectedYear}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        ${rankDisplay}
                        <div class="inline-flex items-center gap-2 bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-2 rounded-full text-xs font-extrabold">
                            <i class="fa-solid fa-award"></i>
                            Overall: ${summary.percentage || 0}%
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div class="metric-box p-4">
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-slate-500">Total score</div>
                        <div class="mt-2 text-2xl font-black text-slate-900">${summary.obtained || 0}</div>
                        <div class="text-[10px] text-slate-500">Out of ${summary.possible || 0}</div>
                    </div>
                    <div class="metric-box p-4">
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-slate-500">Average</div>
                        <div class="mt-2 text-2xl font-black text-slate-900">${summary.percentage || 0}%</div>
                        <div class="text-[10px] text-slate-500">Across all CATs</div>
                    </div>
                    <div class="metric-box p-4">
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-slate-500">CAT entries</div>
                        <div class="mt-2 text-2xl font-black text-slate-900">${summary.count || 0}</div>
                        <div class="text-[10px] text-slate-500">Assessment records</div>
                    </div>
                    <div class="metric-box p-4">
                        <div class="text-[10px] font-extrabold uppercase tracking-[0.18em] text-slate-500">Overall rank</div>
                        <div class="mt-2 text-2xl font-black text-slate-900">${summary.rank !== null ? '#' + summary.rank : 'N/A'}</div>
                        <div class="text-[10px] text-slate-500">In class</div>
                    </div>
                </div>
            `;

            const termHtml = (report.terms || []).length ? (report.terms || []).map(term => {
                const subjectCards = (term.subjects || []).map(subject => {
                    const rows = (subject.assessments || []).map(item => {
                        const statusClass = Number(item.score) >= Number(item.max) * 0.5 ? 'pass' : 'fail';
                        return `
                            <div class="flex items-center justify-between gap-3 border-t border-slate-200 py-2.5 last:border-b-0">
                                <div>
                                    <div class="text-xs font-extrabold text-slate-700">${item.cat_name}</div>
                                    <div class="text-[10px] font-bold text-slate-500">${subject.subject_name}</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="mark-chip ${statusClass}">${item.score} / ${item.max}</span>
                                    <span class="text-[10px] font-extrabold text-slate-600">${item.percentage}%</span>
                                </div>
                            </div>
                        `;
                    }).join('');

                    const subjectTotal = subject.possible > 0 ? ((subject.obtained / subject.possible) * 100) : 0;
                    return `
                        <div class="subject-row p-3">
                            <div class="flex items-center justify-between gap-2 pb-2">
                                <div class="text-sm font-extrabold text-slate-800">${subject.subject_name}</div>
                                <span class="text-[10px] font-bold text-slate-600">${subject.obtained} / ${subject.possible} (${subjectTotal.toFixed(1)}%)</span>
                            </div>
                            ${rows}
                        </div>
                    `;
                }).join('');

                const percent = term.possible > 0 ? ((term.obtained / term.possible) * 100) : 0;
                const rankBadge = term.rank !== null ? `<span class="rank-badge ml-2">Rank #${term.rank}</span>` : '';
                return `
                    <div class="term-box p-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                            <div class="flex items-center gap-2">
                                <div class="text-lg font-black text-slate-900">${term.term}</div>
                                ${rankBadge}
                            </div>
                            <div class="inline-flex items-center gap-2 bg-slate-100 text-slate-700 px-2.5 py-1.5 rounded-full text-[10px] font-extrabold uppercase tracking-[0.12em]">
                                ${term.obtained} / ${term.possible} · ${percent.toFixed(1)}%
                            </div>
                        </div>
                        <div class="space-y-3">${subjectCards}</div>
                    </div>
                `;
            }).join('') : `
                <div class="term-box p-6 text-center text-slate-400">
                    <i class="fa-solid fa-circle-info text-3xl mb-2 block"></i>
                    No marks available for this student in the selected year.
                </div>
            `;

            container.innerHTML = cardHtml + termHtml;
            reportContentEl.innerHTML = '';
            reportContentEl.appendChild(container);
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
</body>
</html>




























<!-- Floating Notification Widget Container -->
<div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: system-ui, -apple-system, sans-serif;">
    
    <!-- Animated Notification Toast Popup -->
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

    <!-- Main Floating Trigger Button Wrapper -->
    <div style="position: relative; display: inline-block;">
        
        <!-- Dynamic Unread Counter Badge -->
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

        <!-- Floating Chat Button -->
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
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<script>
let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0');
let toastTimer = null;

if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
    Notification.requestPermission();
}

function openChatAndResetBadge() {
    // Save current URL as previous page location
    sessionStorage.setItem('chat_return_url', window.location.href);

    // Reset unread counter UI
    const badge = document.getElementById('unreadBadge');
    if (badge) {
        badge.innerText = '0';
        badge.style.display = 'none';
    }

    // Redirect to chat page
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
            if (badge) {
                if (unreadCount > 0) {
                    badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                    badge.style.display = 'flex';
                }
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
        .catch(error => {
            console.log('Notification fetch error:', error);
        });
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
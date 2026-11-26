<?php
session_start();

// ============================================================================
// AUTHENTICATION & SECURITY
// ============================================================================
if (!isset($_SESSION['parent_id']) || !isset($_SESSION['parent_student_id'])) {
    header("Location: parent_login.php");
    exit();
}

require_once '../db.php';

$parent_id  = (int) $_SESSION['parent_id'];
$student_id = (int) $_SESSION['parent_student_id'];

// ============================================================================
// MARKS SOURCE HELPERS
// This mirrors the exact structure used by teacher/full_report.php:
//   admin/data/marks/{year}/{term}/{class}/{subject}/{category}_*.csv
// driven by the `cat_marks` table (category_name, total_marks, class_id,
// subject_id, year, term). This is the correct, live data source.
// ============================================================================

function marksBaseDir() {
    return __DIR__ . '/../admin/data/marks/';
}

function sanitizeForFile($str) {
    $str = preg_replace('/[^a-zA-Z0-9\-_]/', '_', trim((string) $str));
    $str = preg_replace('/_+/', '_', $str);
    return trim($str, '_');
}

function getClassName($pdo, $classId) {
    $stmt = $pdo->prepare('SELECT class_name FROM classes WHERE id = ? LIMIT 1');
    $stmt->execute([$classId]);
    return $stmt->fetchColumn() ?: ('Class_' . (int) $classId);
}

function getSubjectName($pdo, $subjectId) {
    $stmt = $pdo->prepare('SELECT subject_name FROM subjects WHERE id = ? LIMIT 1');
    $stmt->execute([$subjectId]);
    return $stmt->fetchColumn() ?: ('Subject_' . (int) $subjectId);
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
                $isActive = !empty($entry['active']);
                if (!$isActive && $activeTerm !== '' && strpos($activeTerm, ' - ') !== false) {
                    $activeYearFromTerm = trim(explode(' - ', $activeTerm)[0]);
                    if ($activeYearFromTerm === $year) {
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
            $isActive = ($year === trim((string) preg_replace('/\s+-\s+.*$/', '', $activeTerm)));
            $years[] = ['year' => $year, 'active' => $isActive];
        }
    }

    if (!$years) {
        $years[] = ['year' => date('Y'), 'active' => true];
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

// ============================================================================
// HISTORICAL CLASS RESOLUTION
// A student's `students.class_id` always reflects their CURRENT class. Once a
// student is promoted to a new class, marks recorded in a PAST academic year
// live under the class_id/class_name they had back then — not their current
// one. Without resolving this, past-year marks silently appear empty.
//
// Strategy: for the selected year, first check the child's current class (the
// common case — no promotion happened yet). If nothing is found there, search
// every other class that has any cat_marks rows for that year and use the
// first one where this student's registration code actually appears in the
// recorded marks. This never exposes any other student's data — it only ever
// looks for THIS parent's assigned child's own student_code.
// ============================================================================

function studentHasAnyMarksInClass($pdo, $year, $classId, $studentCode) {
    $stmt = $pdo->prepare('SELECT category_name, subject_id, term FROM cat_marks WHERE year = ? AND class_id = ?');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cats as $cat) {
        $csvPath = findCatCsvPath($year, $cat['term'], $classId, $cat['subject_id'], $cat['category_name'], $pdo);
        if (!$csvPath) {
            continue;
        }
        $marks = readMarksFromCSV($csvPath);
        if (isset($marks[$studentCode]) && $marks[$studentCode] !== '') {
            return true;
        }
    }
    return false;
}

function resolveStudentClassForYear($pdo, $year, $studentCode, $currentClassId, $currentClassName) {
    // Fast path: student is still in the same class this year's marks were recorded under.
    if (studentHasAnyMarksInClass($pdo, $year, $currentClassId, $studentCode)) {
        return ['class_id' => $currentClassId, 'class_name' => $currentClassName];
    }

    // Slow path: student was promoted since that year — search other classes
    // that have marks recorded for this year to find where their data lives.
    $stmt = $pdo->prepare('SELECT DISTINCT class_id FROM cat_marks WHERE year = ? AND class_id != ?');
    $stmt->execute([$year, $currentClassId]);
    $candidateClassIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($candidateClassIds as $cid) {
        $cid = (int) $cid;
        if (studentHasAnyMarksInClass($pdo, $year, $cid, $studentCode)) {
            return ['class_id' => $cid, 'class_name' => getClassName($pdo, $cid)];
        }
    }

    // No records found anywhere for this year — fall back to current class,
    // the report will correctly show "no marks recorded" for that year.
    return ['class_id' => $currentClassId, 'class_name' => $currentClassName];
}

// Ranks every student in the class for the given year (per term + overall).
function computeClassRankings($pdo, $year, $classId) {
    $stmt = $pdo->prepare('SELECT id, student_code, student_name FROM students WHERE class_id = ? ORDER BY student_name ASC');
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$students) {
        return ['terms' => [], 'overall' => []];
    }

    $stmt = $pdo->prepare('SELECT id, category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ? AND class_id = ? ORDER BY term ASC');
    $stmt->execute([$year, $classId]);
    $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totals = [];
    foreach ($students as $s) {
        $totals[$s['student_code']] = ['overall' => ['obtained' => 0.0, 'possible' => 0.0]];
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
            $code = $s['student_code'];
            if (!isset($marks[$code]) || $marks[$code] === '') {
                continue;
            }
            $score = (float) $marks[$code];

            if (!isset($totals[$code][$term])) {
                $totals[$code][$term] = ['obtained' => 0.0, 'possible' => 0.0];
            }
            $totals[$code][$term]['obtained'] += $score;
            $totals[$code][$term]['possible'] += $max;
            $totals[$code]['overall']['obtained'] += $score;
            $totals[$code]['overall']['possible'] += $max;
        }
    }

    $termNames = array_values(array_unique(array_column($cats, 'term')));
    $termRankings = [];
    foreach ($termNames as $term) {
        $rows = [];
        foreach ($students as $s) {
            $code = $s['student_code'];
            $o = $totals[$code][$term]['obtained'] ?? 0;
            $p = $totals[$code][$term]['possible'] ?? 0;
            $rows[] = [
                'code' => $code,
                'obtained' => round($o, 1),
                'possible' => round($p, 1),
                'percentage' => $p > 0 ? round(($o / $p) * 100, 1) : 0.0,
            ];
        }
        usort($rows, function ($a, $b) { return $b['obtained'] <=> $a['obtained']; });
        $rank = 1; $prev = null;
        foreach ($rows as $i => &$r) {
            if ($prev === null || $r['obtained'] != $prev) {
                $rank = $i + 1;
            }
            $r['rank'] = $rank;
            $prev = $r['obtained'];
        }
        unset($r);
        $termRankings[$term] = $rows;
    }

    $overall = [];
    foreach ($students as $s) {
        $code = $s['student_code'];
        $o = $totals[$code]['overall']['obtained'] ?? 0;
        $p = $totals[$code]['overall']['possible'] ?? 0;
        $overall[] = [
            'code' => $code,
            'obtained' => round($o, 1),
            'possible' => round($p, 1),
            'percentage' => $p > 0 ? round(($o / $p) * 100, 1) : 0.0,
        ];
    }
    usort($overall, function ($a, $b) { return $b['obtained'] <=> $a['obtained']; });
    $rank = 1; $prev = null;
    foreach ($overall as $i => &$r) {
        if ($prev === null || $r['obtained'] != $prev) {
            $rank = $i + 1;
        }
        $r['rank'] = $rank;
        $prev = $r['obtained'];
    }
    unset($r);

    return ['terms' => $termRankings, 'overall' => $overall];
}

function buildStudentReport($pdo, $year, $classId, $studentCode) {
    $rankings = computeClassRankings($pdo, $year, $classId);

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
        $rawScore = $marks[$studentCode] ?? '';
        if ($rawScore === '') {
            continue;
        }

        $score = (float) $rawScore;
        $max = (float) $cat['total_marks'];
        $termKey = $cat['term'];

        if (!isset($termGroups[$termKey])) {
            $termGroups[$termKey] = ['term' => $termKey, 'subjects' => [], 'obtained' => 0.0, 'possible' => 0.0];
        }
        if (!isset($termGroups[$termKey]['subjects'][$subjectName])) {
            $termGroups[$termKey]['subjects'][$subjectName] = ['subject_name' => $subjectName, 'assessments' => [], 'obtained' => 0.0, 'possible' => 0.0];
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
        $rankRow = null;
        foreach (($rankings['terms'][$termKey] ?? []) as $r) {
            if ($r['code'] === $studentCode) { $rankRow = $r; break; }
        }
        $termReport[] = [
            'term' => $termKey,
            'subjects' => array_values($group['subjects']),
            'obtained' => round($group['obtained'], 1),
            'possible' => round($group['possible'], 1),
            'percentage' => $group['possible'] > 0 ? round(($group['obtained'] / $group['possible']) * 100, 1) : 0.0,
            'rank' => $rankRow['rank'] ?? null,
            'class_size' => count($rankings['terms'][$termKey] ?? []),
        ];
    }
    usort($termReport, function ($a, $b) {
        $order = ['Term 1' => 1, 'Term 2' => 2, 'Term 3' => 3];
        return ($order[$a['term']] ?? 99) <=> ($order[$b['term']] ?? 99);
    });

    $overallRankRow = null;
    foreach ($rankings['overall'] as $r) {
        if ($r['code'] === $studentCode) { $overallRankRow = $r; break; }
    }

    $withData = array_filter($rankings['overall'], function ($r) { return $r['possible'] > 0; });
    $classAverage = count($withData) ? round(array_sum(array_column($withData, 'percentage')) / count($withData), 1) : 0.0;

    return [
        'summary' => [
            'obtained' => round($overall['obtained'], 1),
            'possible' => round($overall['possible'], 1),
            'percentage' => $overall['possible'] > 0 ? round(($overall['obtained'] / $overall['possible']) * 100, 1) : 0.0,
            'count' => $overall['count'],
            'rank' => $overallRankRow['rank'] ?? null,
            'class_size' => count($rankings['overall']),
            'class_average' => $classAverage,
        ],
        'terms' => $termReport,
    ];
}

function getGrade(float $percentage): string {
    if ($percentage >= 80) return 'A';
    if ($percentage >= 70) return 'B';
    if ($percentage >= 60) return 'C';
    if ($percentage >= 50) return 'D';
    return 'F';
}

function getGradeClass(string $grade): string {
    switch ($grade) {
        case 'A': return 'bg-emerald-100 text-emerald-800 border-emerald-300';
        case 'B': return 'bg-blue-100 text-blue-800 border-blue-300';
        case 'C': return 'bg-amber-100 text-amber-800 border-amber-300';
        case 'D': return 'bg-orange-100 text-orange-800 border-orange-300';
        default: return 'bg-rose-100 text-rose-800 border-rose-300';
    }
}

// ============================================================================
// FETCH LOGGED-IN PARENT DETAILS
// ============================================================================
$parent_name = 'Parent User';
try {
    $parentStmt = $pdo->prepare("SELECT username, full_name, email FROM parents WHERE id = ? LIMIT 1");
    $parentStmt->execute([$parent_id]);
    $parentData = $parentStmt->fetch(PDO::FETCH_ASSOC);
    if ($parentData) {
        if (!empty($parentData['full_name'])) $parent_name = $parentData['full_name'];
        elseif (!empty($parentData['username'])) $parent_name = $parentData['username'];
        elseif (!empty($parentData['email'])) $parent_name = $parentData['email'];
    }
} catch (Exception $e) {
    $parent_name = 'Parent User';
}

// ============================================================================
// FETCH ASSIGNED STUDENT
// (This is always scoped to $_SESSION['parent_student_id'] — the child this
// parent account is linked to. A parent can never view another child's marks.)
// ============================================================================
$stmt = $pdo->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ? LIMIT 1");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    session_destroy();
    die("Assigned student record was not found.");
}

$studentClassId = (int) $student['class_id'];
$studentCode = trim($student['student_code'] ?? '');
$currentClassName = $student['class_name'] ?? 'N/A';

// ============================================================================
// ACADEMIC YEAR SELECTION
// ============================================================================
$years = getYearList($pdo);
$activeYear = '';
foreach ($years as $y) {
    if ($y['active']) { $activeYear = $y['year']; break; }
}
if ($activeYear === '' && $years) $activeYear = $years[0]['year'];

$selectedYear = trim((string) ($_GET['year'] ?? ''));
$validYears = array_column($years, 'year');
if ($selectedYear === '' || !in_array($selectedYear, $validYears, true)) {
    $selectedYear = $activeYear;
}

// Resolve which class this child's marks live under for the selected year
// (handles promotions between academic years — see function docblock above).
$resolvedClass = resolveStudentClassForYear($pdo, $selectedYear, $studentCode, $studentClassId, $currentClassName);
$reportClassId = $resolvedClass['class_id'];
$reportClassName = $resolvedClass['class_name'];

$report = buildStudentReport($pdo, $selectedYear, $reportClassId, $studentCode);
$summary = $report['summary'];
$grade = getGrade($summary['percentage']);

$photo = !empty($student['photo'])
    ? '/nyacyina/admin/' . ltrim($student['photo'], '/')
    : '/nyacyina/admin/uploads/default.png';

$current_date = date('l, F j, Y');
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Portal - Academic Summary</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }

        .metric-box { background: linear-gradient(180deg, #f8fafc 0%, #eef2ff 100%); border: 1px solid #dbeafe; border-radius: 16px; }
        .term-box { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; box-shadow: 0 10px 20px rgba(15,23,42,0.04); }
        .subject-row { background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%); border: 1px solid #e2e8f0; border-radius: 14px; }
        .mark-chip { display: inline-flex; align-items: center; justify-content: center; min-width: 90px; padding: 6px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; }
        .mark-chip.pass { background: #dcfce7; color: #166534; }
        .mark-chip.fail { background: #fee2e2; color: #991b1b; }
        .rank-badge { background: #fef9c3; color: #854d0e; border: 1px solid #fde68a; border-radius: 999px; padding: 3px 12px; font-size: 10.5px; font-weight: 800; display:inline-block; }

        @media print {
            .no-print { display: none !important; }
            html, body { height: 100% !important; background: white !important; padding: 0 !important; margin: 0 !important; }
            .print-page { border: none !important; box-shadow: none !important; padding: 0 !important; width: 100% !important; }
            .term-box, .subject-row { break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen text-slate-800 antialiased p-2 sm:p-5 flex flex-col justify-between">

    <!-- TOP HEADER & NAVIGATION -->
    <header class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 no-print mb-3">
        <div class="flex flex-col md:flex-row items-center justify-between gap-4">

            <div class="flex items-center gap-3 w-full md:w-auto justify-between md:justify-start">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-sky-600 text-white flex items-center justify-center font-bold shadow-md shadow-sky-200">
                        <i class="fa-solid fa-user-tie text-base"></i>
                    </div>
                    <div>
                        <h1 class="font-extrabold text-slate-900 text-base leading-tight"><?= htmlspecialchars($parent_name) ?></h1>
                        <p class="text-[11px] text-slate-400 font-medium"><?= htmlspecialchars($current_date) ?></p>
                    </div>
                </div>
                <a href="parent_logout.php" class="p-2 text-rose-500 hover:bg-rose-50 rounded-xl transition text-xs font-bold md:hidden">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            </div>

            <nav class="flex items-center justify-center gap-4 sm:gap-6 text-xs font-bold text-slate-600 w-full md:w-auto border-t border-b md:border-none py-2 md:py-0 border-slate-100">
                <a href="/nyacyina/parent/parent_dashboard.php" class="hover:text-sky-600 transition pb-1">Overview</a>
                <a href="/nyacyina/parent/parent_student_marks.php" class="text-sky-600 border-b-2 border-sky-600 pb-1">Academic Summary</a>
                <a href="parent_student_attendance.php" class="hover:text-sky-600 transition pb-1">Attendance</a>

                <a href="/nyacyina/parent/parent_transactions.php" class="hover:text-sky-600 transition pb-1">Finances</a>
            </nav>

            <div class="hidden md:flex items-center gap-3">
                <button onclick="window.print()" class="px-3.5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl font-bold text-xs shadow-sm transition flex items-center gap-2">
                    <i class="fa-solid fa-print"></i>
                    <span>Print Report Card</span>
                </button>
                <a href="parent_logout.php" class="p-2 text-rose-500 hover:bg-rose-50 rounded-xl transition text-xs font-bold flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
    </header>

    <!-- MAIN REPORT CONTAINER -->
    <main class="print-page bg-white rounded-2xl border border-slate-200 shadow-sm p-3 sm:p-6 flex-1 flex flex-col gap-5">

        <!-- HEADER BLOCK -->
        <div class="flex flex-col sm:flex-row items-center justify-between border-b border-slate-100 pb-4 gap-4 text-center sm:text-left">
            <div class="flex flex-col sm:flex-row items-center gap-4">
                <img src="<?= htmlspecialchars($photo) ?>"
                     class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl object-cover border-2 border-sky-100 shadow-sm"
                     onerror="this.src='/nyacyina/admin/uploads/default.png'">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900"><?= htmlspecialchars($student['student_name']) ?></h2>
                    <p class="text-xs text-slate-500 font-mono">Student Code: <?= htmlspecialchars($student['student_code']) ?></p>
                    <p class="text-xs text-slate-500 font-semibold mt-0.5">Class (<?= htmlspecialchars($selectedYear) ?>): <?= htmlspecialchars($reportClassName) ?></p>
                </div>
            </div>

            <div class="flex flex-col items-center sm:items-end gap-2 w-full sm:w-auto">
                <?php if (count($years) > 1): ?>
                <form method="get" class="no-print">
                    <select name="year" onchange="this.form.submit()" class="text-xs font-bold border border-slate-200 rounded-xl px-3 py-1.5 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-sky-500/30">
                        <?php foreach ($years as $y): ?>
                            <option value="<?= htmlspecialchars($y['year']) ?>" <?= $y['year'] === $selectedYear ? 'selected' : '' ?>>
                                <?= htmlspecialchars($y['year']) ?><?= $y['active'] ? ' (Active)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
                <?php endif; ?>
                <span class="px-3 py-1 bg-sky-50 text-sky-700 text-xs font-bold rounded-full border border-sky-100">
                    Academic Year: <?= htmlspecialchars($selectedYear) ?>
                </span>
            </div>
        </div>

        <!-- PERFORMANCE METRICS ROW -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 sm:gap-3">
            <div class="metric-box p-3 text-center">
                <span class="text-[9px] sm:text-[10px] font-bold uppercase text-slate-400">Total Score</span>
                <p class="text-base sm:text-lg font-black text-slate-800 mt-0.5"><?= $summary['obtained'] ?> <span class="text-xs font-normal text-slate-400">/ <?= $summary['possible'] ?></span></p>
            </div>
            <div class="metric-box p-3 text-center">
                <span class="text-[9px] sm:text-[10px] font-bold uppercase text-slate-400">Percentage</span>
                <p class="text-base sm:text-lg font-black text-sky-600 mt-0.5"><?= $summary['percentage'] ?>% <span class="text-[10px] font-bold text-slate-400">(<?= $grade ?>)</span></p>
            </div>
            <div class="metric-box p-3 text-center">
                <span class="text-[9px] sm:text-[10px] font-bold uppercase text-slate-400">Class Rank</span>
                <p class="text-base sm:text-lg font-black text-amber-500 mt-0.5">
                    <?= $summary['rank'] !== null ? '#' . $summary['rank'] : 'N/A' ?>
                    <span class="text-[10px] text-slate-400 font-normal">/ <?= $summary['class_size'] ?></span>
                </p>
            </div>
            <div class="metric-box p-3 text-center">
                <span class="text-[9px] sm:text-[10px] font-bold uppercase text-slate-400">Class Avg</span>
                <p class="text-base sm:text-lg font-black text-emerald-600 mt-0.5"><?= $summary['class_average'] ?>%</p>
            </div>
        </div>

        <!-- PER-TERM SUBJECT BREAKDOWN -->
        <div class="space-y-4">
            <h3 class="font-bold text-slate-900 text-xs uppercase tracking-wider">Official Term-by-Term Report</h3>

            <?php if (empty($report['terms'])): ?>
                <div class="term-box p-8 text-center text-slate-400">
                    <i class="fa-solid fa-circle-info text-3xl mb-2 block"></i>
                    No marks are recorded for <?= htmlspecialchars($student['student_name']) ?> in <?= htmlspecialchars($selectedYear) ?> yet.
                </div>
            <?php else: ?>
                <?php foreach ($report['terms'] as $term): ?>
                    <div class="term-box p-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                            <div class="flex items-center gap-2">
                                <div class="text-base font-black text-slate-900"><?= htmlspecialchars($term['term']) ?></div>
                                <?php if ($term['rank'] !== null): ?>
                                    <span class="rank-badge"><i class="fa-solid fa-medal mr-1"></i>Rank #<?= $term['rank'] ?> / <?= $term['class_size'] ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="inline-flex items-center gap-2 bg-slate-100 text-slate-700 px-2.5 py-1.5 rounded-full text-[10px] font-extrabold uppercase tracking-[0.12em]">
                                <?= $term['obtained'] ?> / <?= $term['possible'] ?> &middot; <?= $term['percentage'] ?>%
                            </div>
                        </div>

                        <div class="space-y-3">
                            <?php foreach ($term['subjects'] as $subject):
                                $subjTotal = $subject['possible'] > 0 ? (($subject['obtained'] / $subject['possible']) * 100) : 0;
                            ?>
                                <div class="subject-row p-3">
                                    <div class="flex items-center justify-between gap-2 pb-2">
                                        <div class="text-sm font-extrabold text-slate-800"><?= htmlspecialchars($subject['subject_name']) ?></div>
                                        <span class="text-[10px] font-bold text-slate-600"><?= $subject['obtained'] ?> / <?= $subject['possible'] ?> (<?= number_format($subjTotal, 1) ?>%)</span>
                                    </div>
                                    <?php foreach ($subject['assessments'] as $item):
                                        $statusClass = $item['score'] >= $item['max'] * 0.5 ? 'pass' : 'fail';
                                    ?>
                                        <div class="flex items-center justify-between gap-3 border-t border-slate-200 py-2.5 last:border-b-0">
                                            <div>
                                                <div class="text-xs font-extrabold text-slate-700"><?= htmlspecialchars($item['cat_name']) ?></div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="mark-chip <?= $statusClass ?>"><?= $item['score'] ?> / <?= $item['max'] ?></span>
                                                <span class="text-[10px] font-extrabold text-slate-600"><?= $item['percentage'] ?>%</span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- PRINT FOOTER -->
        <div class="pt-2 border-t border-slate-100 flex justify-between items-end text-[10px] text-slate-400">
            <div>
                <p>Parent Account: <strong class="text-slate-600"><?= htmlspecialchars($parent_name) ?></strong></p>
                <p>Generated: <?= date('d M Y') ?></p>
            </div>
            <div class="text-right">
                <div class="h-6 border-b border-slate-300 w-28 sm:w-32 mb-1"></div>
                <p>Teacher Signature</p>
            </div>
        </div>

    </main>

    <footer class="text-center text-[10px] text-slate-400 no-print pt-2">
        Academic Portal &middot; Student Performance System
    </footer>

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
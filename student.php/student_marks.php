<?php
session_start();

// ============================================================================
// AUTHENTICATION
// ============================================================================
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit;
}

require_once '../db.php';

$student_id = (int) $_SESSION['student_id'];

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

    $stmt = $pdo->query('SELECT DISTINCT year FROM cat_marks WHERE year IS NOT NULL AND year != "" ORDER BY year DESC');
    $knownYears = array_column($years, 'year');
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $year) {
        $year = trim((string) $year);
        if ($year === '' || in_array($year, $knownYears, true)) {
            continue;
        }
        $isActive = ($year === trim((string) preg_replace('/\s+-\s+.*$/', '', $activeTerm)));
        $years[] = ['year' => $year, 'active' => $isActive];
        $knownYears[] = $year;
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
// Strategy: for the selected year, first check the student's current class
// (the common case — no promotion happened yet). If nothing is found there,
// search every other class that has any cat_marks rows for that year and use
// the first one where this student's registration code actually appears in
// the recorded marks.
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
    $notifications = [];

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

        $notifications[] = [
            'id' => (int) $cat['id'],
            'title' => 'New mark recorded',
            'message' => $subjectName . ' &middot; ' . $cat['category_name'] . ' (' . $termKey . ')',
            'created_at' => date('Y-m-d H:i:s', filemtime($csvPath)),
        ];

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

    usort($notifications, function ($a, $b) { return strtotime($b['created_at']) <=> strtotime($a['created_at']); });
    $notifications = array_slice($notifications, 0, 20);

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
        'notifications' => $notifications,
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
        case 'A': return 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20';
        case 'B': return 'bg-blue-500/10 text-blue-400 border-blue-500/20';
        case 'C': return 'bg-amber-500/10 text-amber-400 border-amber-500/20';
        case 'D': return 'bg-orange-500/10 text-orange-400 border-orange-500/20';
        default: return 'bg-rose-500/10 text-rose-400 border-rose-500/20';
    }
}

// ============================================================================
// FETCH STUDENT
// ============================================================================
$stmt = $pdo->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ? LIMIT 1");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    session_destroy();
    die("Student account was not found.");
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

// Resolve which class this student's marks live under for the selected year
// (handles promotions between academic years — see function docblock above).
$resolvedClass = resolveStudentClassForYear($pdo, $selectedYear, $studentCode, $studentClassId, $currentClassName);
$reportClassId = $resolvedClass['class_id'];
$reportClassName = $resolvedClass['class_name'];

$report = buildStudentReport($pdo, $selectedYear, $reportClassId, $studentCode);
$summary = $report['summary'];
$percentage = $summary['percentage'];
$grade = getGrade($percentage);
$notifications = $report['notifications'];
$unread_count = count($notifications);

// ============================================================================
// STUDENT PHOTO
// ============================================================================
$photo = 'https://ui-avatars.com/api/?name=' . urlencode($student['student_name']) . '&background=3b82f6&color=ffffff&bold=true&size=128';
if (!empty($student['photo'])) {
    $filename = basename($student['photo']);
    $photo = '/nyacyina/admin/uploads/students/' . $filename;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Academic Marks &middot; KIVUHILLS ACADEMY</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            background-color: #0f172a;
            background-image:
                radial-gradient(at 0% 0%, rgba(37, 99, 235, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(99, 102, 241, 0.15) 0px, transparent 50%);
            background-attachment: fixed;
            min-height: 100vh;
            color: #f8fafc;
        }
        .glass-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1.5rem;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
        }
        .term-box { background: rgba(30, 41, 59, .5); border: 1px solid rgba(255, 255, 255, .08); border-radius: 18px; }
        .subject-row { background: rgba(15, 23, 42, .4); border: 1px solid rgba(255, 255, 255, .06); border-radius: 14px; }
        .student-report-container { max-width: 56rem; }
        .academic-terms-report { min-width: 0; }
        .report-term-card { break-inside: avoid; }
        .report-subject-row { break-inside: avoid; }
        .report-assessment-row { break-inside: avoid; }
        .school-report-brand { border-bottom: 1px solid rgba(148, 163, 184, .35); }
        .school-report-brand img { width: 52px; height: 52px; object-fit: contain; }
        @page {
            size: A4 landscape;
            margin: 5mm;
        }
        .gradient-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .gradient-btn:hover { opacity: 0.95; box-shadow: 0 6px 20px rgba(59, 130, 246, 0.6); transform: translateY(-1px); }
        .bottom-nav { background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.1); }
        .nav-item { transition: all 0.2s ease; }
        .nav-item.active { color: #60a5fa; }
        .nav-item.active i { transform: translateY(-2px); filter: drop-shadow(0 4px 8px rgba(96, 165, 250, 0.5)); }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }

        .mark-chip { display:inline-flex; align-items:center; justify-content:center; min-width:88px; padding:6px 10px; border-radius:999px; font-size:11px; font-weight:800; }
        .mark-chip.pass { background: rgba(16,185,129,.15); color:#34d399; }
        .mark-chip.fail { background: rgba(244,63,94,.15); color:#fb7185; }
        .rank-badge { background: rgba(251,191,36,.12); color:#fbbf24; border:1px solid rgba(251,191,36,.25); border-radius:999px; padding:3px 12px; font-size:10.5px; font-weight:800; display:inline-block; }

        @media print {
            .no-print, .bottom-nav, #notifModal { display: none !important; }
            body { background: #fff !important; color: #0f172a !important; padding: 0 !important; font-size: 8px !important; }
            .student-report-container { width: 100% !important; max-width: none !important; margin: 0 !important; }
            .student-report-container.space-y-6 > :not([hidden]) ~ :not([hidden]) { margin-top: 5px !important; }
            .glass-card, .term-box, .subject-row { background: #fff !important; border: 1px solid #94a3b8 !important; box-shadow: none !important; color: #0f172a !important; }
            .text-slate-100, .text-slate-200, .text-slate-300, .text-slate-400, .text-slate-500 { color: #0f172a !important; }
            .school-report-brand { break-inside: avoid; border-color: #64748b !important; }
            .school-report-brand img { width: 34px !important; height: 34px !important; }
            .student-profile-card { padding: 8px !important; }
            .student-profile-card.space-y-4 > :not([hidden]) ~ :not([hidden]) { margin-top: 4px !important; }
            .student-metrics-grid { gap: 5px !important; }
            .student-metrics-grid > .glass-card { padding: 6px !important; }
            .student-metrics-grid .text-2xl { font-size: 14px !important; }
            .academic-terms-report { display: grid !important; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 5px !important; }
            .academic-terms-report.space-y-4 > :not([hidden]) ~ :not([hidden]) { margin-top: 0 !important; }
            .academic-terms-report > .glass-card:first-child { grid-column: 1 / -1; padding: 5px !important; }
            .academic-terms-report > .report-empty { grid-column: 1 / -1; padding: 8px !important; }
            .academic-terms-report > .report-term-card { padding: 7px !important; }
            .report-term-card .space-y-3 > :not([hidden]) ~ :not([hidden]) { margin-top: 3px !important; }
            .academic-terms-report .report-subject-row { padding: 4px !important; }
            .academic-terms-report .mark-chip { min-width: 0 !important; padding: 2px 4px !important; font-size: 7px !important; }
            .academic-terms-report .text-sm { font-size: 8px !important; }
            .academic-terms-report .text-xs { font-size: 7px !important; }
            .academic-terms-report .mark-chip,
            .academic-terms-report .rank-badge { font-size: 6.5px !important; }
            .report-assessment-row { padding-top: 2px !important; padding-bottom: 2px !important; }
            .max-w-4xl { max-width: 100% !important; }
            .student-report-container > * { break-inside: avoid; }
        }
    </style>
</head>
<body class="pb-28 pt-6 px-4 sm:px-6">

<!-- Notifications Modal -->
<div id="notifModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-md z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4 transition-all no-print">
    <div class="glass-card max-w-md w-full p-6 max-h-[85vh] flex flex-col rounded-t-3xl sm:rounded-2xl border border-slate-700/50">
        <div class="flex items-center justify-between pb-4 border-b border-slate-700/50">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-400 flex items-center justify-center">
                    <i class="fa-solid fa-bell"></i>
                </div>
                <h3 class="font-bold text-slate-100 text-base">Notifications</h3>
            </div>
            <button onclick="closeNotifModal()" class="text-slate-400 hover:text-slate-200 p-1 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>

        <div class="space-y-3 overflow-y-auto pt-4 pr-1" id="modalNotifList">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-12 text-slate-400 text-xs font-medium">
                    <i class="fa-solid fa-bell-slash text-4xl block mb-3 text-slate-600"></i>
                    No notifications available.
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <div class="p-4 bg-slate-800/50 hover:bg-slate-800/80 rounded-xl transition border border-slate-700/40 group">
                        <div class="flex justify-between items-start gap-2 mb-1">
                            <h4 class="font-bold text-slate-200 text-xs group-hover:text-blue-400 transition"><?php echo htmlspecialchars($n['title']); ?></h4>
                            <span class="text-[10px] text-slate-500 shrink-0"><?php echo date('M d, H:i', strtotime($n['created_at'])); ?></span>
                        </div>
                        <p class="text-[11px] text-slate-400 leading-normal"><?php echo $n['message']; ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Main App Container -->
<div class="student-report-container max-w-4xl mx-auto space-y-6">

    <!-- Top Navigation & Action Header -->
    <header class="glass-card p-4 sm:p-5 flex items-center justify-between no-print">
        <div class="flex items-center gap-3">
            <a href="student_dashboard.php" class="p-2.5 bg-slate-800/60 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl border border-slate-700/50 transition flex items-center justify-center">
                <i class="fa-solid fa-arrow-left text-base"></i>
            </a>
            <img src="/nyacyina/icon/image.png" alt="Kivuhills Academy logo" class="w-10 h-10 object-contain rounded-lg bg-white p-1 border border-slate-200">
            <div>
                <h1 class="text-base font-extrabold text-slate-100 leading-tight">Student Report Card</h1>
                <p class="text-xs font-medium text-slate-400">Official academic performance report</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button onclick="openNotifModal()" class="relative p-3 text-slate-300 hover:text-white hover:bg-slate-800/60 rounded-xl transition">
                <i class="fa-regular fa-bell text-lg"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="absolute top-2 right-2 bg-rose-500 text-white text-[9px] font-extrabold h-4 min-w-[16px] px-1 rounded-full flex items-center justify-center"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </button>
            <button onclick="window.print()" class="gradient-btn text-white text-xs font-bold py-2.5 px-4 rounded-xl flex items-center gap-2">
                <i class="fa-solid fa-print text-xs"></i>
                <span class="hidden sm:inline">Print / Save Report</span>
            </button>
        </div>
    </header>

    <!-- Student Profile Header Card -->
    <div class="student-profile-card glass-card p-5 sm:p-6 space-y-4">
        <div class="school-report-brand flex items-center justify-between gap-3 pb-4">
            <div class="flex items-center gap-3">
                <img src="/nyacyina/icon/image.png" alt="Kivuhills Academy logo">
                <div>
                    <div class="text-sm font-extrabold uppercase tracking-wide text-slate-100">Kivuhills Academy</div>
                    <div class="text-xs font-semibold text-slate-400">Official Student Report Card</div>
                </div>
            </div>
            <div class="text-right text-xs text-slate-400">
                <div class="font-bold text-slate-300">Academic year</div>
                <div><?php echo htmlspecialchars($selectedYear); ?></div>
            </div>
        </div>
        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 text-center sm:text-left">
            <div class="relative">
                <img src="<?php echo htmlspecialchars($photo); ?>" alt="Profile" class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl object-cover ring-2 ring-blue-500/30 shadow-md">
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-slate-900 rounded-full"></span>
            </div>

            <div class="flex-1 space-y-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-100"><?php echo htmlspecialchars($student['student_name']); ?></h2>
                        <p class="text-xs font-medium text-slate-400">Class: <span class="text-slate-200 font-semibold"><?php echo htmlspecialchars($reportClassName); ?></span></p>
                    </div>

                    <?php if (count($years) > 1): ?>
                    <form method="get" class="no-print">
                        <select name="year" onchange="this.form.submit()" class="text-xs font-bold border border-slate-700 rounded-xl px-3 py-1.5 bg-slate-800 text-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/30">
                            <?php foreach ($years as $y): ?>
                                <option value="<?= htmlspecialchars($y['year']) ?>" <?= $y['year'] === $selectedYear ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($y['year']) ?><?= $y['active'] ? ' (Active)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <?php else: ?>
                        <span class="inline-flex items-center justify-center px-3 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20 self-center sm:self-auto">
                            Year <?php echo htmlspecialchars($selectedYear); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-slate-700/50">
                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Student Code</span>
                        <span class="text-xs font-bold text-slate-200 font-mono"><?php echo htmlspecialchars($studentCode); ?></span>
                    </div>
                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Class Position</span>
                        <span class="text-xs font-bold text-amber-400">
                            <?php echo $summary['rank'] !== null ? '#' . $summary['rank'] . ' <span class="text-slate-400 text-[10px]">/ ' . $summary['class_size'] . '</span>' : 'N/A'; ?>
                        </span>
                    </div>
                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Percentage</span>
                        <span class="text-xs font-bold text-blue-400"><?php echo $percentage; ?>%</span>
                    </div>
                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Grade</span>
                        <span class="text-xs font-bold text-emerald-400"><?php echo htmlspecialchars($grade); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Key Performance Metrics Grid -->
    <div class="student-metrics-grid grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Obtained</span>
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm border border-blue-500/20"><i class="fa-solid fa-clipboard-check"></i></div>
            </div>
            <div class="space-y-0.5">
                <span class="text-2xl font-extrabold text-slate-100"><?php echo $summary['obtained']; ?></span>
                <span class="text-[10px] text-slate-400 block font-medium">Out of <?php echo $summary['possible']; ?> pts</span>
            </div>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Overall Average</span>
                <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-sm border border-indigo-500/20"><i class="fa-solid fa-percent"></i></div>
            </div>
            <div class="space-y-1">
                <span class="text-2xl font-extrabold text-slate-100"><?php echo $percentage; ?>%</span>
                <div class="w-full bg-slate-700/50 h-1.5 rounded-full overflow-hidden">
                    <div class="bg-blue-400 h-full rounded-full" style="width: <?php echo min(100, max(0, $percentage)); ?>%"></div>
                </div>
            </div>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Rank</span>
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-sm border border-amber-500/20"><i class="fa-solid fa-trophy"></i></div>
            </div>
            <div class="space-y-0.5">
                <span class="text-2xl font-extrabold text-amber-400"><?php echo $summary['rank'] !== null ? '#' . $summary['rank'] : 'N/A'; ?></span>
                <span class="text-[10px] text-slate-400 block font-medium">In class of <?php echo $summary['class_size']; ?></span>
            </div>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Class Avg</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm border border-emerald-500/20"><i class="fa-solid fa-users"></i></div>
            </div>
            <div class="space-y-0.5">
                <span class="text-2xl font-extrabold text-slate-100"><?php echo $summary['class_average']; ?>%</span>
                <span class="text-[10px] text-slate-400 block font-medium">Class Benchmark</span>
            </div>
        </div>
    </div>

    <!-- Term-by-term marks -->
    <section class="academic-terms-report space-y-4">
        <div class="glass-card p-5 sm:p-6 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm border border-blue-500/20"><i class="fa-solid fa-graduation-cap"></i></div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-100">Marks Report</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Term-by-term evaluation entries for <?php echo htmlspecialchars($selectedYear); ?></p>
                </div>
            </div>
            <span class="bg-slate-800/80 text-slate-300 text-[10px] font-bold px-3 py-1 rounded-full border border-slate-700/50"><?php echo $summary['count']; ?> Records</span>
        </div>

        <?php if (empty($report['terms'])): ?>
            <div class="report-empty glass-card p-12 text-center text-slate-400">
                <i class="fa-solid fa-folder-open text-4xl mb-3 block text-slate-600"></i>
                No evaluation marks are registered for you in <?php echo htmlspecialchars($selectedYear); ?> yet.
            </div>
        <?php else: ?>
            <?php foreach ($report['terms'] as $term): ?>
                <div class="report-term-card term-box p-4 sm:p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                        <div class="flex items-center gap-2">
                            <div class="text-base font-black text-slate-100"><?php echo htmlspecialchars($term['term']); ?></div>
                            <?php if ($term['rank'] !== null): ?>
                                <span class="rank-badge"><i class="fa-solid fa-medal mr-1"></i>Rank #<?php echo $term['rank']; ?> / <?php echo $term['class_size']; ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="inline-flex items-center gap-2 bg-slate-800/70 text-slate-300 px-2.5 py-1.5 rounded-full text-[10px] font-extrabold uppercase tracking-[0.12em]">
                            <?php echo $term['obtained']; ?> / <?php echo $term['possible']; ?> &middot; <?php echo $term['percentage']; ?>%
                        </div>
                    </div>

                    <div class="space-y-3">
                        <?php foreach ($term['subjects'] as $subject):
                            $subjTotal = $subject['possible'] > 0 ? (($subject['obtained'] / $subject['possible']) * 100) : 0;
                        ?>
                            <div class="report-subject-row subject-row p-3">
                                <div class="flex items-center justify-between gap-2 pb-2">
                                    <div class="text-sm font-extrabold text-slate-200"><?php echo htmlspecialchars($subject['subject_name']); ?></div>
                                    <span class="text-[10px] font-bold text-slate-400"><?php echo $subject['obtained']; ?> / <?php echo $subject['possible']; ?> (<?php echo number_format($subjTotal, 1); ?>%)</span>
                                </div>
                                <?php foreach ($subject['assessments'] as $item):
                                    $statusClass = $item['score'] >= $item['max'] * 0.5 ? 'pass' : 'fail';
                                    $itemGrade = getGrade($item['percentage']);
                                ?>
                                    <div class="report-assessment-row flex items-center justify-between gap-3 border-t border-slate-700/40 py-2.5 last:border-b-0">
                                        <div class="text-xs font-extrabold text-slate-300"><?php echo htmlspecialchars($item['cat_name']); ?></div>
                                        <div class="flex items-center gap-2">
                                            <span class="mark-chip <?php echo $statusClass; ?>"><?php echo $item['score']; ?> / <?php echo $item['max']; ?></span>
                                            <span class="text-[10px] font-extrabold text-slate-400"><?php echo $item['percentage']; ?>%</span>
                                            <span class="px-2 py-0.5 rounded-md border font-extrabold text-[10px] <?php echo getGradeClass($itemGrade); ?>"><?php echo $itemGrade; ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

</div>

<!-- Modern Bottom Floating Dock Navigation -->
<div class="fixed bottom-4 inset-x-0 z-40 flex justify-center px-4 no-print">
    <nav class="bottom-nav rounded-2xl p-2 max-w-md w-full flex items-center justify-around shadow-2xl">
        <a href="student_dashboard.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-chart-pie text-lg"></i>
            <span class="text-[10px] font-bold">Home</span>
        </a>
        <a href="#" class="nav-item active flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-graduation-cap text-lg"></i>
            <span class="text-[10px] font-bold">Marks</span>
        </a>
        <a href="student_assessment.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-file-pen text-lg"></i>
            <span class="text-[10px] font-bold">Tests</span>
        </a>
        <a href="finance.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-wallet text-lg"></i>
            <span class="text-[10px] font-bold">Finance</span>
        </a>
         <a href="student_attendance.php"
           class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-calendar-check text-lg"></i>
            <span class="text-[10px] font-bold">Attendance</span>
        </a>
         <a href="leadership.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
             <i class="fa-solid fa-people-group text-lg"></i>
             <span class="text-[10px] font-bold">Leadership</span>
         </a>
        <button onclick="openNotifModal()" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition relative">
            <i class="fa-solid fa-bell text-lg"></i>
            <span class="text-[10px] font-bold">Alerts</span>
            <?php if ($unread_count > 0): ?>
                <span class="absolute top-1 right-3 bg-rose-500 rounded-full w-2 h-2 ring-2 ring-slate-900"></span>
            <?php endif; ?>
        </button>
    </nav>
</div>

<footer class="text-center text-[10px] font-semibold text-slate-500 py-6 mb-16 no-print">
    KIVUHILLS ACADEMY &middot; Student Performance Monitoring System
</footer>

<script>
    function openNotifModal() { document.getElementById('notifModal').classList.remove('hidden'); }
    function closeNotifModal() { document.getElementById('notifModal').classList.add('hidden'); }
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
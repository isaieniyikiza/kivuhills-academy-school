<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header('Location: student_login.php');
    exit;
}

require_once '../db.php';
require_once 'leadership_helpers.php';

$studentId = (int) $_SESSION['student_id'];
$activeYear = leadershipActiveAcademicYear($pdo);
$roles = studentLeadershipRoles($pdo, $studentId, $activeYear);
$hasSchoolwideAccess = hasSchoolwideStudentLeadership($roles);
$roleLabels = [
    'head_boy' => 'Head Boy',
    'head_girl' => 'Head Girl',
    'class_captain' => 'Class Captain',
    'prefect' => 'Prefect',
];

function leadershipHtml($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function leadershipValidDate($value): string
{
    $value = trim((string) $value);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return '';
    }

    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $value : '';
}

function leadershipSafeSegment($value): string
{
    $value = preg_replace('/[^a-zA-Z0-9\-_]/', '_', trim((string) $value));
    return trim(preg_replace('/_+/', '_', $value), '_');
}

function leadershipAttendanceRows(array $classIdByName): array
{
    $rows = [];
    $attendanceDirectory = __DIR__ . '/../teacher/attendance';
    foreach (glob($attendanceDirectory . '/*.csv') ?: [] as $path) {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            continue;
        }

        $headers = fgetcsv($handle);
        if (!$headers) {
            fclose($handle);
            continue;
        }
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        while (($values = fgetcsv($handle)) !== false) {
            if (count($values) !== count($headers)) {
                continue;
            }
            $record = array_combine($headers, $values);
            if (!is_array($record)) {
                continue;
            }
            $studentId = trim((string) ($record['Student ID'] ?? ''));
            $date = leadershipValidDate($record['Date'] ?? '');
            $status = strtolower(trim((string) ($record['Status'] ?? '')));
            if ($studentId === '' || $date === '' || !in_array($status, ['present', 'absent', 'late', 'excused'], true)) {
                continue;
            }
            $className = trim((string) ($record['Class'] ?? ''));
            $rows[] = [
                'student_id' => $studentId,
                'student_name' => trim((string) ($record['Student Name'] ?? '')),
                'class_id' => $classIdByName[strtolower($className)] ?? 0,
                'class_name' => $className,
                'status' => $status,
                'date' => $date,
                'time' => trim((string) ($record['Time'] ?? '')),
                'academic_year' => trim((string) ($record['Academic Year'] ?? '')),
                'term' => trim((string) ($record['Term'] ?? '')),
                'file_time' => filemtime($path) ?: 0,
            ];
        }
        fclose($handle);
    }

    return $rows;
}

function leadershipReadMarksFile($path): array
{
    $marks = [];
    if (!is_file($path) || ($handle = fopen($path, 'r')) === false) {
        return $marks;
    }
    fgetcsv($handle);
    while (($row = fgetcsv($handle)) !== false) {
        if (count($row) < 3) {
            continue;
        }
        $code = trim((string) $row[0]);
        $score = trim((string) $row[2]);
        if ($code !== '' && $score !== '' && is_numeric($score)) {
            $marks[$code] = (float) $score;
        }
    }
    fclose($handle);
    return $marks;
}

function leadershipFindMarksFile($year, $term, $className, $subjectName, $category): ?string
{
    $folder = __DIR__ . '/../admin/data/marks/'
        . leadershipSafeSegment($year) . '/'
        . leadershipSafeSegment($term) . '/'
        . leadershipSafeSegment($className) . '/'
        . leadershipSafeSegment($subjectName);
    if (!is_dir($folder)) {
        return null;
    }

    $safeCategory = leadershipSafeSegment($category);
    $files = glob($folder . '/' . $safeCategory . '_*.csv') ?: [];
    $legacy = $folder . '/' . $safeCategory . '.csv';
    if (is_file($legacy)) {
        $files[] = $legacy;
    }
    if (!$files) {
        return null;
    }
    usort($files, function ($left, $right) {
        return (filemtime($right) ?: 0) <=> (filemtime($left) ?: 0);
    });
    return $files[0];
}

if ($hasSchoolwideAccess):
$classes = $pdo->query('SELECT id, class_name FROM classes ORDER BY class_name')->fetchAll();
$classIdByName = [];
$classNameById = [];
foreach ($classes as $class) {
    $classIdByName[strtolower($class['class_name'])] = (int) $class['id'];
    $classNameById[(int) $class['id']] = $class['class_name'];
}

$allStudents = $pdo->query(
    'SELECT s.id, s.student_name, s.student_code, s.class_id, c.class_name
     FROM students s INNER JOIN classes c ON c.id = s.class_id
     ORDER BY c.class_name, s.student_name'
)->fetchAll();

$studentClassFilter = filter_var($_GET['student_class'] ?? '', FILTER_VALIDATE_INT);
$studentSearch = trim((string) ($_GET['student_q'] ?? ''));
$visibleStudents = array_values(array_filter($allStudents, function ($student) use ($studentClassFilter, $studentSearch) {
    if ($studentClassFilter && (int) $student['class_id'] !== (int) $studentClassFilter) {
        return false;
    }
    return $studentSearch === ''
        || stripos($student['student_name'], $studentSearch) !== false
        || stripos($student['student_code'], $studentSearch) !== false;
}));

$attendanceRows = leadershipAttendanceRows($classIdByName);
$attendanceFrom = leadershipValidDate($_GET['attendance_from'] ?? '');
$attendanceTo = leadershipValidDate($_GET['attendance_to'] ?? '');
$attendanceClassFilter = filter_var($_GET['attendance_class'] ?? '', FILTER_VALIDATE_INT);
$attendanceYearFilter = trim((string) ($_GET['attendance_year'] ?? ''));
$attendanceTermFilter = trim((string) ($_GET['attendance_term'] ?? ''));
$attendanceYears = [];
$attendanceTerms = [];
$latestTodayRecords = [];
foreach ($attendanceRows as $record) {
    if ($record['academic_year'] !== '') {
        $attendanceYears[$record['academic_year']] = $record['academic_year'];
    }
    if ($record['term'] !== '') {
        $attendanceTerms[$record['term']] = $record['term'];
    }
    if ($record['date'] === date('Y-m-d')) {
        $key = $record['student_id'];
        $recordTime = strtotime($record['date'] . ' ' . $record['time']) ?: $record['file_time'];
        if (
            !isset($latestTodayRecords[$key])
            || $recordTime > $latestTodayRecords[$key]['sort_time']
            || ($recordTime === $latestTodayRecords[$key]['sort_time'] && $record['file_time'] >= $latestTodayRecords[$key]['file_time'])
        ) {
            $record['sort_time'] = $recordTime;
            $latestTodayRecords[$key] = $record;
        }
    }
}
$attendanceYears = array_values($attendanceYears);
$attendanceTerms = array_values($attendanceTerms);
sort($attendanceYears, SORT_STRING);
sort($attendanceTerms, SORT_STRING);

$filteredAttendance = array_values(array_filter($attendanceRows, function ($record) use ($attendanceFrom, $attendanceTo, $attendanceClassFilter, $attendanceYearFilter, $attendanceTermFilter) {
    if ($attendanceFrom !== '' && $record['date'] < $attendanceFrom) {
        return false;
    }
    if ($attendanceTo !== '' && $record['date'] > $attendanceTo) {
        return false;
    }
    if ($attendanceClassFilter && (int) $record['class_id'] !== (int) $attendanceClassFilter) {
        return false;
    }
    if ($attendanceYearFilter !== '' && $record['academic_year'] !== $attendanceYearFilter) {
        return false;
    }
    if ($attendanceTermFilter !== '' && $record['term'] !== $attendanceTermFilter) {
        return false;
    }
    return true;
}));
usort($filteredAttendance, function ($left, $right) {
    return [$right['date'], $right['time']] <=> [$left['date'], $left['time']];
});
$filteredAttendance = array_slice($filteredAttendance, 0, 250);

$todayCounts = ['present' => 0, 'absent' => 0, 'late' => 0, 'excused' => 0];
foreach ($latestTodayRecords as $record) {
    if (isset($todayCounts[$record['status']])) {
        $todayCounts[$record['status']]++;
    }
}
$studentCount = count($allStudents);
$todayRecordedCount = count($latestTodayRecords);
$attendancePercentage = $todayRecordedCount > 0
    ? round((($todayCounts['present'] + $todayCounts['late']) / $todayRecordedCount) * 100, 1)
    : 0;

$academicYears = leadershipAcademicYears($pdo);
$marksYear = trim((string) ($_GET['marks_year'] ?? $activeYear));
if (!in_array($marksYear, $academicYears, true)) {
    $marksYear = $activeYear;
}
$markTermsStmt = $pdo->prepare('SELECT DISTINCT term FROM cat_marks WHERE year = ? ORDER BY term');
$markTermsStmt->execute([$marksYear]);
$markTerms = $markTermsStmt->fetchAll(PDO::FETCH_COLUMN);
$marksTerm = trim((string) ($_GET['marks_term'] ?? ''));
$marksClassFilter = filter_var($_GET['marks_class'] ?? '', FILTER_VALIDATE_INT);
$marksSubjectFilter = filter_var($_GET['marks_subject'] ?? '', FILTER_VALIDATE_INT);
$subjects = $pdo->query('SELECT id, subject_name FROM subjects ORDER BY subject_name')->fetchAll();

$categorySql = 'SELECT category_name, total_marks, class_id, subject_id, year, term FROM cat_marks WHERE year = ?';
$categoryParams = [$marksYear];
if ($marksTerm !== '') {
    $categorySql .= ' AND term = ?';
    $categoryParams[] = $marksTerm;
}
if ($marksClassFilter) {
    $categorySql .= ' AND class_id = ?';
    $categoryParams[] = $marksClassFilter;
}
if ($marksSubjectFilter) {
    $categorySql .= ' AND subject_id = ?';
    $categoryParams[] = $marksSubjectFilter;
}
$categorySql .= ' ORDER BY class_id, subject_id, term, category_name';
$categoryStmt = $pdo->prepare($categorySql);
$categoryStmt->execute($categoryParams);
$categories = $categoryStmt->fetchAll();
$studentByCode = [];
foreach ($allStudents as $student) {
    $studentByCode[$student['student_code']] = $student;
}
$subjectNameById = [];
foreach ($subjects as $subject) {
    $subjectNameById[(int) $subject['id']] = $subject['subject_name'];
}
$marksSummary = [];
$marksFileCache = [];
foreach ($categories as $category) {
    $classId = (int) $category['class_id'];
    if (!isset($classNameById[$classId])) {
        continue;
    }
    $subjectId = (int) $category['subject_id'];
    $subjectName = $subjectNameById[$subjectId] ?? '';
    if ($subjectName === '') {
        continue;
    }
    $file = leadershipFindMarksFile($category['year'], $category['term'], $classNameById[$classId], $subjectName, $category['category_name']);
    if (!$file) {
        continue;
    }
    if (!array_key_exists($file, $marksFileCache)) {
        $marksFileCache[$file] = leadershipReadMarksFile($file);
    }
    foreach ($marksFileCache[$file] as $code => $score) {
        if (!isset($studentByCode[$code])) {
            continue;
        }
        $student = $studentByCode[$code];
        $key = $student['id'] . ':' . $subjectId . ':' . $category['term'];
        if (!isset($marksSummary[$key])) {
            $marksSummary[$key] = [
                'student_name' => $student['student_name'],
                'student_code' => $student['student_code'],
                'class_name' => $classNameById[$classId],
                'subject_name' => $subjectName,
                'term' => $category['term'],
                'obtained' => 0.0,
                'possible' => 0.0,
            ];
        }
        $marksSummary[$key]['obtained'] += $score;
        $marksSummary[$key]['possible'] += (float) $category['total_marks'];
    }
}
usort($marksSummary, function ($left, $right) {
    return [$left['class_name'], $left['student_name'], $left['subject_name'], $left['term']]
        <=> [$right['class_name'], $right['student_name'], $right['subject_name'], $right['term']];
});
$marksObtainedTotal = array_sum(array_column($marksSummary, 'obtained'));
$marksPossibleTotal = array_sum(array_column($marksSummary, 'possible'));
$marksAverage = $marksPossibleTotal > 0 ? round(($marksObtainedTotal / $marksPossibleTotal) * 100, 1) : null;

$classChartLabels = [];
$classChartValues = [];
foreach ($classes as $class) {
    $present = 0;
    $count = 0;
    foreach ($latestTodayRecords as $record) {
        if ((int) $record['class_id'] === (int) $class['id']) {
            $count++;
            if (in_array($record['status'], ['present', 'late'], true)) {
                $present++;
            }
        }
    }
    if ($count > 0) {
        $classChartLabels[] = $class['class_name'];
        $classChartValues[] = round(($present / $count) * 100, 1);
    }
}
endif;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Leadership Dashboard · KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #070b16; }
        .panel { border: 1px solid rgba(148,163,184,.16); background: rgba(15,23,42,.86); }
        .table-wrap { max-height: 430px; overflow: auto; }
        th { position: sticky; top: 0; z-index: 1; background: #111827; }
    </style>
</head>
<body class="min-h-screen text-slate-100">
<main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
    <header class="mb-7 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <img src="/nyacyina/icon/image.png" alt="Kivuhills Academy logo" class="h-14 w-14 rounded-full border border-white/20 object-cover">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.2em] text-sky-300">Kivuhills Academy · <?= leadershipHtml($activeYear) ?></p>
                <h1 class="text-2xl font-black sm:text-3xl">Leadership Dashboard</h1>
                <p class="mt-1 text-sm text-slate-400">Read-only student, attendance, and academic overview</p>
            </div>
        </div>
        <a href="student_dashboard.php" class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-bold text-slate-200 hover:bg-slate-800">
            <i class="fa-solid fa-arrow-left mr-2"></i>Student dashboard
        </a>
    </header>

    <?php if (!$roles): ?>
        <section class="panel rounded-2xl p-6">
            <div class="mb-3 flex items-center gap-3 text-slate-200">
                <i class="fa-solid fa-id-badge text-2xl text-sky-300"></i>
                <h2 class="text-xl font-extrabold">Your leadership appointment</h2>
            </div>
            <p class="text-slate-400">There is no leadership appointment for your account in the active academic year.</p>
        </section>
    <?php else: ?>
        <section class="panel mb-6 rounded-2xl p-5">
            <h2 class="mb-3 text-sm font-extrabold uppercase tracking-wider text-slate-400">Your role<?= count($roles) > 1 ? 's' : '' ?></h2>
            <div class="flex flex-wrap gap-3">
                <?php foreach ($roles as $role): ?>
                    <div class="rounded-xl border border-sky-400/20 bg-sky-400/10 px-4 py-3">
                        <p class="font-extrabold text-sky-200"><?= leadershipHtml($roleLabels[$role['role_code']] ?? $role['role_code']) ?></p>
                        <p class="mt-1 text-xs text-slate-400"><?= leadershipHtml($role['class_name'] ?? 'School-wide') ?> · <?= leadershipHtml($role['academic_year']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (!$hasSchoolwideAccess): ?>
                <p class="mt-4 text-sm text-slate-400">School-wide student records, attendance, and marks are available only to the appointed Head Boy and Head Girl.</p>
            <?php endif; ?>
        </section>

        <?php if ($hasSchoolwideAccess): ?>
            <section class="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <?php
                $stats = [
                    ['Students', $studentCount, 'fa-user-graduate', 'text-sky-300'],
                    ['Present today', $todayCounts['present'], 'fa-circle-check', 'text-emerald-300'],
                    ['Absent today', $todayCounts['absent'], 'fa-circle-xmark', 'text-rose-300'],
                    ['Late today', $todayCounts['late'], 'fa-clock', 'text-amber-300'],
                    ['Attendance rate (recorded)', $attendancePercentage . '%', 'fa-chart-line', 'text-violet-300'],
                ];
                foreach ($stats as $stat):
                ?>
                    <article class="panel rounded-2xl p-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-slate-400"><?= leadershipHtml($stat[0]) ?></span>
                            <i class="fa-solid <?= leadershipHtml($stat[2]) ?> <?= leadershipHtml($stat[3]) ?>"></i>
                        </div>
                        <p class="mt-3 text-3xl font-black"><?= leadershipHtml($stat[1]) ?></p>
                    </article>
                <?php endforeach; ?>
            </section>

            <section class="panel mb-6 rounded-2xl p-5">
                <div class="mb-3 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold">Today’s attendance by class</h2>
                        <p class="text-xs text-slate-400">Present and late students as a share of recorded attendance</p>
                    </div>
                    <span class="rounded-lg bg-slate-800 px-3 py-1 text-xs text-slate-300">Excused: <?= (int) $todayCounts['excused'] ?></span>
                </div>
                <?php if ($classChartLabels): ?>
                    <div class="h-56"><canvas id="attendanceChart" aria-label="Attendance percentage by class"></canvas></div>
                <?php else: ?>
                    <p class="rounded-xl bg-slate-900 p-4 text-sm text-slate-400">No attendance records are available for today.</p>
                <?php endif; ?>
            </section>

            <section class="panel mb-6 rounded-2xl p-5">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold">School student directory</h2>
                        <p class="text-xs text-slate-400">Names, admission codes, and classes only. No private contact details.</p>
                    </div>
                    <form method="get" class="flex flex-wrap gap-2">
                        <input type="hidden" name="attendance_from" value="<?= leadershipHtml($attendanceFrom) ?>">
                        <input type="hidden" name="attendance_to" value="<?= leadershipHtml($attendanceTo) ?>">
                        <input type="hidden" name="attendance_class" value="<?= (int) $attendanceClassFilter ?>">
                        <input type="hidden" name="attendance_year" value="<?= leadershipHtml($attendanceYearFilter) ?>">
                        <input type="hidden" name="attendance_term" value="<?= leadershipHtml($attendanceTermFilter) ?>">
                        <input type="hidden" name="marks_year" value="<?= leadershipHtml($marksYear) ?>">
                        <input type="hidden" name="marks_term" value="<?= leadershipHtml($marksTerm) ?>">
                        <input type="hidden" name="marks_class" value="<?= (int) $marksClassFilter ?>">
                        <input type="hidden" name="marks_subject" value="<?= (int) $marksSubjectFilter ?>">
                        <input name="student_q" value="<?= leadershipHtml($studentSearch) ?>" placeholder="Search name or code" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                        <select name="student_class" class="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-sm">
                            <option value="">All classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= (int) $class['id'] ?>" <?= (int) $studentClassFilter === (int) $class['id'] ? 'selected' : '' ?>><?= leadershipHtml($class['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="rounded-lg bg-sky-700 px-3 py-2 text-sm font-bold hover:bg-sky-600">Search</button>
                    </form>
                </div>
                <div class="table-wrap rounded-xl border border-slate-800">
                    <table class="w-full min-w-[560px] text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-3">Student</th><th class="px-4 py-3">Admission number</th><th class="px-4 py-3">Class</th></tr></thead>
                        <tbody class="divide-y divide-slate-800">
                        <?php foreach ($visibleStudents as $student): ?>
                            <tr class="hover:bg-slate-800/50">
                                <td class="px-4 py-3 font-semibold"><?= leadershipHtml($student['student_name']) ?></td>
                                <td class="px-4 py-3 text-slate-300"><?= leadershipHtml($student['student_code']) ?></td>
                                <td class="px-4 py-3 text-slate-300"><?= leadershipHtml($student['class_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$visibleStudents): ?><tr><td colspan="3" class="px-4 py-8 text-center text-slate-500">No students match those filters.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel mb-6 rounded-2xl p-5">
                <div class="mb-4">
                    <h2 class="text-lg font-extrabold">School-wide attendance records</h2>
                    <p class="text-xs text-slate-400">Read-only entries; legacy records without academic-year or term metadata remain marked as unrecorded.</p>
                </div>
                <form method="get" class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-6">
                    <input type="hidden" name="student_q" value="<?= leadershipHtml($studentSearch) ?>">
                    <input type="hidden" name="student_class" value="<?= (int) $studentClassFilter ?>">
                    <input type="hidden" name="marks_year" value="<?= leadershipHtml($marksYear) ?>">
                    <input type="hidden" name="marks_term" value="<?= leadershipHtml($marksTerm) ?>">
                    <input type="hidden" name="marks_class" value="<?= (int) $marksClassFilter ?>">
                    <input type="hidden" name="marks_subject" value="<?= (int) $marksSubjectFilter ?>">
                    <label class="text-xs text-slate-400">From<input type="date" name="attendance_from" value="<?= leadershipHtml($attendanceFrom) ?>" class="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-950 p-2 text-sm text-slate-100"></label>
                    <label class="text-xs text-slate-400">To<input type="date" name="attendance_to" value="<?= leadershipHtml($attendanceTo) ?>" class="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-950 p-2 text-sm text-slate-100"></label>
                    <label class="text-xs text-slate-400">Class<select name="attendance_class" class="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-950 p-2 text-sm text-slate-100"><option value="">All classes</option><?php foreach ($classes as $class): ?><option value="<?= (int) $class['id'] ?>" <?= (int) $attendanceClassFilter === (int) $class['id'] ? 'selected' : '' ?>><?= leadershipHtml($class['class_name']) ?></option><?php endforeach; ?></select></label>
                    <label class="text-xs text-slate-400">Academic year<select name="attendance_year" class="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-950 p-2 text-sm text-slate-100"><option value="">All / unrecorded</option><?php foreach ($attendanceYears as $year): ?><option value="<?= leadershipHtml($year) ?>" <?= $attendanceYearFilter === $year ? 'selected' : '' ?>><?= leadershipHtml($year) ?></option><?php endforeach; ?></select></label>
                    <label class="text-xs text-slate-400">Term<select name="attendance_term" class="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-950 p-2 text-sm text-slate-100"><option value="">All / unrecorded</option><?php foreach ($attendanceTerms as $term): ?><option value="<?= leadershipHtml($term) ?>" <?= $attendanceTermFilter === $term ? 'selected' : '' ?>><?= leadershipHtml($term) ?></option><?php endforeach; ?></select></label>
                    <button class="self-end rounded-lg bg-sky-700 px-4 py-2 font-bold hover:bg-sky-600">Filter</button>
                </form>
                <div class="table-wrap rounded-xl border border-slate-800">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-400"><tr><th class="px-3 py-3">Date</th><th class="px-3 py-3">Student</th><th class="px-3 py-3">Class</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Academic year</th><th class="px-3 py-3">Term</th></tr></thead>
                        <tbody class="divide-y divide-slate-800">
                        <?php foreach ($filteredAttendance as $record): ?>
                            <tr>
                                <td class="px-3 py-2"><?= leadershipHtml($record['date']) ?></td>
                                <td class="px-3 py-2 font-semibold"><?= leadershipHtml($record['student_name']) ?></td>
                                <td class="px-3 py-2"><?= leadershipHtml($record['class_name']) ?></td>
                                <td class="px-3 py-2 capitalize"><?= leadershipHtml($record['status']) ?></td>
                                <td class="px-3 py-2"><?= leadershipHtml($record['academic_year'] ?: 'Not recorded') ?></td>
                                <td class="px-3 py-2"><?= leadershipHtml($record['term'] ?: 'Not recorded') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$filteredAttendance): ?><tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No attendance records match those filters.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (count($filteredAttendance) === 250): ?><p class="mt-2 text-xs text-slate-500">Showing the latest 250 matching attendance entries. Narrow the date range to see a smaller set.</p><?php endif; ?>
            </section>

            <section class="panel rounded-2xl p-5">
                <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold">Academic performance summary</h2>
                        <p class="text-xs text-slate-400">Totals only; examination answers and confidential teacher comments are not included.</p>
                    </div>
                    <div class="rounded-xl bg-slate-900 px-4 py-2 text-sm">
                        <span class="text-slate-400">Recorded overall average</span>
                        <strong class="ml-2 text-lg text-sky-300"><?= $marksAverage === null ? '—' : leadershipHtml($marksAverage . '%') ?></strong>
                    </div>
                </div>
                <form method="get" class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
                    <input type="hidden" name="student_q" value="<?= leadershipHtml($studentSearch) ?>">
                    <input type="hidden" name="student_class" value="<?= (int) $studentClassFilter ?>">
                    <input type="hidden" name="attendance_from" value="<?= leadershipHtml($attendanceFrom) ?>">
                    <input type="hidden" name="attendance_to" value="<?= leadershipHtml($attendanceTo) ?>">
                    <input type="hidden" name="attendance_class" value="<?= (int) $attendanceClassFilter ?>">
                    <input type="hidden" name="attendance_year" value="<?= leadershipHtml($attendanceYearFilter) ?>">
                    <input type="hidden" name="attendance_term" value="<?= leadershipHtml($attendanceTermFilter) ?>">
                    <label class="text-xs text-slate-400">Academic year<select name="marks_year" class="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-950 p-2 text-sm text-slate-100"><?php foreach ($academicYears as $year): ?><option value="<?= leadershipHtml($year) ?>" <?= $marksYear === $year ? 'selected' : '' ?>><?= leadershipHtml($year) ?></option><?php endforeach; ?></select></label>
                    <label class="text-xs text-slate-400">Term<select name="marks_term" class="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-950 p-2 text-sm text-slate-100"><option value="">All terms</option><?php foreach ($markTerms as $term): ?><option value="<?= leadershipHtml($term) ?>" <?= $marksTerm === $term ? 'selected' : '' ?>><?= leadershipHtml($term) ?></option><?php endforeach; ?></select></label>
                    <label class="text-xs text-slate-400">Class<select name="marks_class" class="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-950 p-2 text-sm text-slate-100"><option value="">All classes</option><?php foreach ($classes as $class): ?><option value="<?= (int) $class['id'] ?>" <?= (int) $marksClassFilter === (int) $class['id'] ? 'selected' : '' ?>><?= leadershipHtml($class['class_name']) ?></option><?php endforeach; ?></select></label>
                    <label class="text-xs text-slate-400">Subject<select name="marks_subject" class="mt-1 block w-full rounded-lg border border-slate-700 bg-slate-950 p-2 text-sm text-slate-100"><option value="">All subjects</option><?php foreach ($subjects as $subject): ?><option value="<?= (int) $subject['id'] ?>" <?= (int) $marksSubjectFilter === (int) $subject['id'] ? 'selected' : '' ?>><?= leadershipHtml($subject['subject_name']) ?></option><?php endforeach; ?></select></label>
                    <button class="self-end rounded-lg bg-sky-700 px-4 py-2 font-bold hover:bg-sky-600">Filter</button>
                </form>
                <div class="table-wrap rounded-xl border border-slate-800">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="text-xs uppercase tracking-wide text-slate-400"><tr><th class="px-3 py-3">Student</th><th class="px-3 py-3">Class</th><th class="px-3 py-3">Subject</th><th class="px-3 py-3">Term</th><th class="px-3 py-3">Total marks</th><th class="px-3 py-3">Percentage</th></tr></thead>
                        <tbody class="divide-y divide-slate-800">
                        <?php foreach ($marksSummary as $mark): ?>
                            <tr>
                                <td class="px-3 py-2 font-semibold"><?= leadershipHtml($mark['student_name']) ?><span class="block text-xs text-slate-500"><?= leadershipHtml($mark['student_code']) ?></span></td>
                                <td class="px-3 py-2"><?= leadershipHtml($mark['class_name']) ?></td>
                                <td class="px-3 py-2"><?= leadershipHtml($mark['subject_name']) ?></td>
                                <td class="px-3 py-2"><?= leadershipHtml($mark['term']) ?></td>
                                <td class="px-3 py-2"><?= leadershipHtml(number_format($mark['obtained'], 1)) ?> / <?= leadershipHtml(number_format($mark['possible'], 1)) ?></td>
                                <td class="px-3 py-2"><?= $mark['possible'] > 0 ? leadershipHtml(number_format(($mark['obtained'] / $mark['possible']) * 100, 1) . '%') : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$marksSummary): ?><tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No marks are recorded for the selected filters.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
    <footer class="py-6 text-center text-xs text-slate-600">KIVUHILLS ACADEMY · Student Leadership</footer>
</main>
<?php if ($hasSchoolwideAccess && $classChartLabels): ?>
<script>
new Chart(document.getElementById('attendanceChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($classChartLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
        datasets: [{
            label: 'Attendance %',
            data: <?= json_encode($classChartValues) ?>,
            backgroundColor: 'rgba(56, 189, 248, .65)',
            borderColor: 'rgb(56, 189, 248)',
            borderWidth: 1,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: { beginAtZero: true, max: 100, ticks: { color: '#94a3b8' }, grid: { color: 'rgba(148,163,184,.12)' } },
            x: { ticks: { color: '#cbd5e1' }, grid: { display: false } }
        },
        plugins: { legend: { display: false } }
    }
});
</script>
<?php endif; ?>
</body>
</html>

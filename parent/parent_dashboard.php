<?php
session_start();

// ============================================================================
// AUTHENTICATION
// ============================================================================

if (!isset($_SESSION['parent_id']) || !isset($_SESSION['parent_student_id'])) {
    header("Location: parent_login.php");
    exit;
}

require_once '../db.php';
require_once __DIR__ . '/../teacher/discipline_storage.php';
ensureStudentDisciplineTables($pdo);

define('ALLMARKS_DIR', __DIR__ . '/../teacher/allmarks');

$parent_id  = (int) $_SESSION['parent_id'];
$student_id = (int) $_SESSION['parent_student_id'];

// ============================================================================
// CURRENT TERM
// ============================================================================

function getCurrentTerm(): string
{
    $paths = [
        __DIR__ . '/../admin/data/active_term.txt',
        __DIR__ . '/../data/active_term.txt',
        __DIR__ . '/../current_term.txt'
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            $term = trim(file_get_contents($path));
            if ($term !== '') {
                return $term;
            }
        }
    }

    return 'Term 1';
}

$currentTerm = getCurrentTerm();
$currentYear = date('Y');

// ============================================================================
// GRADE FUNCTION
// ============================================================================

function getGrade(float $percentage): string
{
    if ($percentage >= 80) return 'A';
    if ($percentage >= 70) return 'B';
    if ($percentage >= 60) return 'C';
    if ($percentage >= 50) return 'D';
    return 'F';
}

function getGradeClass(string $grade): string
{
    switch ($grade) {
        case 'A': return 'bg-emerald-100 text-emerald-800 border-emerald-300';
        case 'B': return 'bg-blue-100 text-blue-800 border-blue-300';
        case 'C': return 'bg-amber-100 text-amber-800 border-amber-300';
        case 'D': return 'bg-orange-100 text-orange-800 border-orange-300';
        default: return 'bg-rose-100 text-rose-800 border-rose-300';
    }
}

// ============================================================================
// GET PARENT DETAILS
// ============================================================================

$parent_name = 'Parent / Guardian';
try {
    $parentStmt = $pdo->prepare("SELECT parent_name, name, full_name FROM parents WHERE id = ? LIMIT 1");
    $parentStmt->execute([$parent_id]);
    $parentData = $parentStmt->fetch(PDO::FETCH_ASSOC);
    if ($parentData) {
        $parent_name = $parentData['parent_name'] ?? $parentData['full_name'] ?? $parentData['name'] ?? 'Parent / Guardian';
    }
} catch (Exception $e) {
    $parent_name = 'Parent / Guardian';
}

// ============================================================================
// GET STUDENT
// ============================================================================

$stmt = $pdo->prepare("
    SELECT s.*, c.class_name
    FROM students s
    LEFT JOIN classes c ON c.id = s.class_id
    WHERE s.id = ?
    LIMIT 1
");

$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    session_destroy();
    header("Location: parent_login.php");
    exit;
}

$studentClassId = (int) $student['class_id'];
$student_name = $student['student_name'] ?? 'Student';
$student_code = $student['student_code'] ?? '';
$class_name = $student['class_name'] ?? 'N/A';

$conductMarksStart = DISCIPLINE_STARTING_MARKS;
$conductMarksRemaining = $conductMarksStart;
$disciplineHistory = [];
$disciplineStmt = $pdo->prepare("
    SELECT COALESCE(SUM(deducted_marks), 0)
    FROM student_discipline_actions
    WHERE student_id = ?
");
$disciplineStmt->execute([$student_id]);
$conductMarksRemaining = max(0, $conductMarksStart - (int) $disciplineStmt->fetchColumn());

$disciplineStmt = $pdo->prepare("
    SELECT a.id, a.deducted_marks, a.balance_before, a.balance_after, a.notes, a.created_at,
           t.full_name AS teacher_name
    FROM student_discipline_actions a
    LEFT JOIN teachers t ON t.id = a.teacher_id
    WHERE a.student_id = ?
    ORDER BY a.id DESC
    LIMIT 3
");
$disciplineStmt->execute([$student_id]);
$disciplineHistory = $disciplineStmt->fetchAll(PDO::FETCH_ASSOC);
if ($disciplineHistory) {
    $actionIds = array_map('intval', array_column($disciplineHistory, 'id'));
    $placeholders = implode(',', array_fill(0, count($actionIds), '?'));
    $disciplineRulesStmt = $pdo->prepare("
        SELECT action_id, rule_name, deduction_marks
        FROM student_discipline_action_rules
        WHERE action_id IN ($placeholders)
        ORDER BY id ASC
    ");
    $disciplineRulesStmt->execute($actionIds);
    $rulesByAction = [];
    foreach ($disciplineRulesStmt->fetchAll(PDO::FETCH_ASSOC) as $rule) {
        $rulesByAction[(int) $rule['action_id']][] = $rule;
    }
    foreach ($disciplineHistory as &$incident) {
        $incident['rules'] = $rulesByAction[(int) $incident['id']] ?? [];
    }
    unset($incident);
}

// ============================================================================
// STUDENT PHOTO
// ============================================================================

$student_photo = !empty($student['photo'])
    ? '/nyacyina/admin/' . ltrim($student['photo'], '/')
    : '/nyacyina/admin/uploads/default.png';

// ============================================================================
// GET ALL STUDENTS IN SAME CLASS
// ============================================================================

$classStudentsStmt = $pdo->prepare("
    SELECT id, student_name, student_code
    FROM students
    WHERE class_id = ?
    ORDER BY student_name ASC
");

$classStudentsStmt->execute([$studentClassId]);
$classStudents = $classStudentsStmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================================================
// FIND SUBJECT AND CATEGORY FROM FILE NAME
// ============================================================================

function getSubjectAndCategoryInfo(string $filename, int $classId): ?array
{
    global $pdo;
    $cleanName = pathinfo($filename, PATHINFO_FILENAME);

    try {
        $stmt = $pdo->prepare("
            SELECT mc.id AS category_id, mc.category_name, mc.total_marks, mc.class_id, mc.subject_id,
                   s.subject_name, s.subject_code
            FROM marks_categories mc
            LEFT JOIN subjects s ON s.id = mc.subject_id
            WHERE mc.class_id = :class_id
            AND (mc.category_name LIKE :search OR :clean LIKE CONCAT('%', mc.category_name, '%'))
            LIMIT 1
        ");

        $stmt->execute([
            'class_id' => $classId,
            'search' => '%' . $cleanName . '%',
            'clean' => $cleanName
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            return $result;
        }

        $stmt = $pdo->prepare("
            SELECT id AS subject_id, subject_name, subject_code
            FROM subjects
            WHERE :clean LIKE CONCAT('%', subject_name, '%')
            OR :clean LIKE CONCAT('%', subject_code, '%')
            LIMIT 1
        ");

        $stmt->execute(['clean' => $cleanName]);
        $subject = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($subject) {
            return [
                'subject_id' => $subject['subject_id'],
                'subject_name' => $subject['subject_name'],
                'subject_code' => $subject['subject_code'],
                'category_name' => $cleanName,
                'total_marks' => 100,
                'class_id' => $classId
            ];
        }

    } catch (Exception $e) {
        return null;
    }

    return null;
}

// ============================================================================
// PREPARE CLASS STUDENT MARK DATA
// ============================================================================

$studentResults = [];

foreach ($classStudents as $classStudent) {
    $code = trim($classStudent['student_code']);
    if ($code === '') continue;

    $studentResults[$code] = [
        'id' => (int) $classStudent['id'],
        'student_name' => $classStudent['student_name'],
        'student_code' => $code,
        'total_obtained' => 0,
        'total_possible' => 0,
        'percentage' => 0,
        'position' => 0
    ];
}

// ============================================================================
// STUDENT MARKS
// ============================================================================

$marks = [];
$totalObtained = 0;
$totalPossible = 0;
$studentCode = trim($student['student_code'] ?? '');
$notifications = [];
$allFiles = glob(ALLMARKS_DIR . '/*.{csv,txt}', GLOB_BRACE) ?: [];

foreach ($allFiles as $file) {
    $fileName = basename($file);
    $assignmentData = getSubjectAndCategoryInfo($fileName, $studentClassId);

    if (!$assignmentData) continue;

    if (isset($assignmentData['class_id']) && (int) $assignmentData['class_id'] !== $studentClassId) {
        continue;
    }

    $notifications[] = [
        'title' => 'New assessment available',
        'message' => ($assignmentData['subject_name'] ?? 'Subject') . ' - ' . ($assignmentData['category_name'] ?? pathinfo($fileName, PATHINFO_FILENAME)),
        'time' => filemtime($file)
    ];

    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines || count($lines) < 2) continue;

    $delimiter = strpos($lines[0], ',') !== false ? ',' : '|';
    $header = array_map('trim', str_getcsv($lines[0], $delimiter));

    $codeColumn = 0;
    $marksColumn = count($header) - 1;

    foreach ($header as $index => $column) {
        $columnLower = strtolower($column);
        if (strpos($columnLower, 'code') !== false || strpos($columnLower, 'student_id') !== false) {
            $codeColumn = $index;
        }
        if (strpos($columnLower, 'mark') !== false || strpos($columnLower, 'score') !== false) {
            $marksColumn = $index;
        }
    }

    $maxMark = (float)($assignmentData['total_marks'] ?? 100);

    for ($i = 1; $i < count($lines); $i++) {
        $row = array_map('trim', str_getcsv($lines[$i], $delimiter));
        if (count($row) < 2) continue;

        $rowStudentCode = trim($row[$codeColumn] ?? '');
        $markValue = $row[$marksColumn] ?? '';

        if ($rowStudentCode === '' || !is_numeric($markValue)) continue;

        $score = (float) $markValue;

        if (isset($studentResults[$rowStudentCode])) {
            $studentResults[$rowStudentCode]['total_obtained'] += $score;
            $studentResults[$rowStudentCode]['total_possible'] += $maxMark;
        }

        if ($rowStudentCode !== $studentCode) continue;

        $markPercentage = $maxMark > 0 ? round(($score / $maxMark) * 100, 1) : 0;
        $markGrade = getGrade($markPercentage);

        $marks[] = [
            'subject_name' => $assignmentData['subject_name'] ?? 'General Subject',
            'subject_code' => $assignmentData['subject_code'] ?? '',
            'category_name' => $assignmentData['category_name'] ?? pathinfo($fileName, PATHINFO_FILENAME),
            'marks' => $score,
            'total_marks' => $maxMark,
            'percentage' => $markPercentage,
            'grade' => $markGrade
        ];

        $totalObtained += $score;
        $totalPossible += $maxMark;
    }
}

// ============================================================================
// CALCULATE ALL STUDENT PERCENTAGES
// ============================================================================

foreach ($studentResults as &$result) {
    $result['percentage'] = $result['total_possible'] > 0
        ? round(($result['total_obtained'] / $result['total_possible']) * 100, 1)
        : 0;
}
unset($result);

// ============================================================================
// SORT STUDENTS BY TOTAL SCORE
// ============================================================================

$ranking = array_values($studentResults);
usort($ranking, function ($a, $b) {
    return $b['total_obtained'] <=> $a['total_obtained'];
});

// ============================================================================
// ASSIGN POSITIONS
// ============================================================================

$rank = 1;
for ($i = 0; $i < count($ranking); $i++) {
    if ($i > 0 && $ranking[$i]['total_obtained'] < $ranking[$i - 1]['total_obtained']) {
        $rank = $i + 1;
    }
    $ranking[$i]['position'] = $rank;
}

// ============================================================================
// FIND CURRENT STUDENT POSITION
// ============================================================================

$studentPosition = null;
$totalStudentsInClass = count($ranking);

foreach ($ranking as $rankedStudent) {
    if ((int)$rankedStudent['id'] === $student_id) {
        $studentPosition = $rankedStudent['position'];
        break;
    }
}

// ============================================================================
// OVERALL RESULTS
// ============================================================================

$percentage = $totalPossible > 0 ? round(($totalObtained / $totalPossible) * 100, 1) : 0;
$grade = getGrade($percentage);

// ============================================================================
// CLASS AVERAGE
// ============================================================================

$classAverage = 0;
if ($totalStudentsInClass > 0) {
    $totalClassPercentage = 0;
    foreach ($ranking as $rankedStudent) {
        $totalClassPercentage += $rankedStudent['percentage'];
    }
    $classAverage = round($totalClassPercentage / $totalStudentsInClass, 1);
}

// ============================================================================
// GET TRANSACTIONS
// ============================================================================

$transactions = [];
$total_due = 0;
$total_paid = 0;

try {
    $stmt = $pdo->prepare("
        SELECT t.*, ta.id AS assignee_id, ta.amount_settled
        FROM transaction_assignees ta
        INNER JOIN transactions t ON ta.transaction_id = t.id
        WHERE ta.user_id = ? AND ta.user_type = 'student'
        ORDER BY t.created_at DESC
    ");

    $stmt->execute([$student_id]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($transactions as $transaction) {
        $total_due += (float) ($transaction['total_amount'] ?? 0);
        $total_paid += (float) ($transaction['amount_settled'] ?? 0);
    }
} catch (PDOException $e) {
    $transactions = [];
}

$total_remaining = max(0, $total_due - $total_paid);
$current_date = date('l, F j, Y');
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= htmlspecialchars($student_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f1f5f9;
        }

        .concentric-ring {
            background: conic-gradient(#0284c7 0% <?= $percentage ?>%, #e2e8f0 <?= $percentage ?>% 100%);
        }
    </style>
</head>
<body class="h-full overflow-hidden text-slate-800 flex flex-col justify-between p-3 sm:p-5">

    <!-- ======================================================================== -->
    <!-- HEADER & HORIZONTAL NAVIGATION MENU -->
    <!-- ======================================================================== -->
    <header class="bg-white rounded-2xl shadow-sm border border-slate-200/80 px-4 py-3 shrink-0">
        <div class="flex items-center justify-between">
            
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center font-bold shadow-md shadow-sky-200">
                    <i class="fa-solid fa-bolt text-sm"></i>
                </div>
                <div>
                    <h1 class="font-extrabold text-slate-900 text-sm leading-tight">Parent Portal</h1>
                    <p class="text-[10px] text-slate-400 font-medium"><?= htmlspecialchars($current_date) ?></p>
                </div>
            </div>

            <!-- HORIZONTAL MENU NAV -->
            <nav id="horizontalNav" class="hidden md:flex items-center gap-6 text-xs font-bold text-slate-600">
                <a href="parent_dashboard.php" class="text-sky-600 border-b-2 border-sky-600 pb-1">Overview</a>
                <a href="parent_student_marks.php" class="hover:text-sky-600 transition pb-1">Academic Summary</a>
                <a href="parent_discipline.php" class="hover:text-sky-600 transition pb-1">Conduct Updates</a>
                <a href="parent_student_attendance.php" class="hover:text-sky-600 transition pb-1">Attendance</a>
                <a href="parent_transactions.php" class="hover:text-sky-600 transition pb-1">Finances</a>
            </nav>

            <!-- MENU TOGGLE ENABLE/DISABLE -->
            <div class="flex items-center gap-3">
                <label class="inline-flex items-center cursor-pointer gap-2">
                    <span class="text-[11px] font-semibold text-slate-500">Menu</span>
                    <input type="checkbox" id="menuToggle" class="sr-only peer" checked onchange="toggleHorizontalMenu()">
                    <div class="relative w-9 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-sky-600"></div>
                </label>

                <div class="h-6 w-px bg-slate-200 hidden sm:block"></div>

                <a href="parent_logout.php" class="p-2 text-rose-500 hover:bg-rose-50 rounded-xl transition text-xs font-bold flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span class="hidden sm:inline">Logout</span>
                </a>
            </div>
        </div>
    </header>

    <!-- HORIZONTAL SEPARATOR LINE -->
    <hr id="navSeparator" class="border-t border-slate-300 my-2">

    <!-- ======================================================================== -->
    <!-- MAIN DASHBOARD CONTENT (STABLE 1-PAGE VIEW) -->
    <!-- ======================================================================== -->
    <main class="flex-1 grid grid-cols-1 lg:grid-cols-12 gap-4 overflow-hidden my-auto">

        <!-- LEFT COLUMN: MARKS RING & POSITION -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col justify-between items-center text-center">
            
            <div class="w-full text-left">
                <span class="text-[10px] font-bold uppercase tracking-wider text-sky-600 bg-sky-50 px-2.5 py-1 rounded-full">Academic Performance</span>
            </div>

            <!-- CIRCULAR MARKS WHEEL -->
            <div class="relative w-36 h-36 sm:w-44 sm:h-44 rounded-full concentric-ring flex items-center justify-center my-2 shadow-inner">
                <div class="w-28 h-28 sm:w-36 sm:h-36 bg-white rounded-full flex flex-col items-center justify-center p-2 shadow-md">
                    <span class="text-2xl sm:text-3xl font-extrabold text-slate-900"><?= $percentage ?>%</span>
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Overall Mark</span>
                </div>
            </div>

            <!-- STATS summary -->
            <div class="grid grid-cols-2 gap-2 w-full">
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Class Position</span>
                    <p class="text-base font-extrabold text-amber-500">
                        <?= $studentPosition !== null ? '#' . $studentPosition : 'N/A' ?>
                        <span class="text-[10px] text-slate-400 font-normal">/ <?= $totalStudentsInClass ?></span>
                    </p>
                </div>
                <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-100">
                    <span class="text-[10px] font-medium text-slate-400 block">Total Obtained</span>
                    <p class="text-base font-extrabold text-slate-800"><?= $totalObtained ?> <span class="text-[10px] text-slate-400 font-normal">/ <?= $totalPossible ?></span></p>
                </div>
            </div>

        </div>

        <!-- CENTER COLUMN: STUDENT PHOTO & PROFILE -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col justify-between items-center text-center">
            
            <div class="w-full flex items-center justify-between">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Student Profile</span>
                <span class="text-[10px] font-bold bg-emerald-50 text-emerald-600 px-2 py-0.5 rounded-full">Active</span>
            </div>

            <!-- STUDENT PHOTO -->
            <div class="relative my-2">
                <img src="<?= htmlspecialchars($student_photo) ?>" 
                     class="w-24 h-24 sm:w-28 sm:h-28 rounded-full object-cover border-4 border-sky-100 shadow-md mx-auto"
                     onerror="this.src='/nyacyina/admin/uploads/default.png'">
            </div>

            <div>
                <h2 class="text-lg font-extrabold text-slate-900"><?= htmlspecialchars($student_name) ?></h2>
                <p class="text-xs text-slate-400 font-mono">Code: <?= htmlspecialchars($student_code) ?></p>
            </div>

            <div class="flex items-center gap-2 text-xs font-semibold text-slate-600 w-full justify-center">
                <span class="bg-slate-100 px-3 py-1 rounded-xl"><?= htmlspecialchars($class_name) ?></span>
                <span class="bg-slate-100 px-3 py-1 rounded-xl"><?= htmlspecialchars($currentTerm) ?></span>
                <span class="bg-slate-100 px-3 py-1 rounded-xl"><?= htmlspecialchars($currentYear) ?></span>
            </div>

            <div class="w-full rounded-xl border border-sky-100 bg-sky-50/75 p-2.5 text-left">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-sky-900">
                        <i class="fa-solid fa-shield-heart mr-1"></i> Conduct marks
                    </span>
                    <span class="rounded-full bg-white px-2 py-0.5 text-[10px] font-extrabold text-sky-800">
                        <?= (int) $conductMarksRemaining ?> / <?= (int) $conductMarksStart ?>
                    </span>
                </div>
                <a href="parent_discipline.php" class="mt-1 inline-block text-[9px] font-extrabold text-sky-800 hover:underline">View all conduct updates</a>
                <?php if ($disciplineHistory): ?>
                    <?php foreach (array_slice($disciplineHistory, 0, 2) as $incident): ?>
                        <?php
                            $ruleNames = array_map(
                                static function (array $rule): string {
                                    return $rule['rule_name'];
                                },
                                $incident['rules']
                            );
                        ?>
                        <div class="mt-2 border-t border-sky-100 pt-1.5">
                            <p class="text-[10px] font-bold text-slate-800">
                                −<?= (int) $incident['deducted_marks'] ?> conduct marks ·
                                <?= htmlspecialchars(implode(', ', $ruleNames), ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <p class="mt-0.5 text-[9px] text-slate-500">
                                <?= htmlspecialchars(date('M j, Y', strtotime($incident['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                                · recorded by <?= htmlspecialchars($incident['teacher_name'] ?: 'Teacher', ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="mt-1 text-[10px] font-medium text-slate-600">No conduct deductions have been recorded.</p>
                <?php endif; ?>
            </div>

        </div>

        <!-- RIGHT COLUMN: PARENT DETAILS & FINANCIAL SUMMARY -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col justify-between">
            
            <!-- PARENT INFO -->
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-2">Parent / Guardian Information</span>
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-user-tie"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-900"><?= htmlspecialchars($parent_name) ?></p>
                        <p class="text-[10px] text-slate-400">Authorized Parent Account</p>
                    </div>
                </div>
            </div>

            <!-- FINANCIAL SUMMARY -->
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-2">Financial Status</span>
                <div class="space-y-2 text-xs">
                    <div class="flex justify-between p-2 rounded-lg bg-slate-50">
                        <span class="text-slate-500">Total Billed:</span>
                        <span class="font-bold text-slate-800"><?= number_format($total_due, 2) ?></span>
                    </div>
                    <div class="flex justify-between p-2 rounded-lg bg-slate-50">
                        <span class="text-slate-500">Total Paid:</span>
                        <span class="font-bold text-emerald-600"><?= number_format($total_paid, 2) ?></span>
                    </div>
                    <div class="flex justify-between p-2 rounded-lg bg-rose-50 border border-rose-100">
                        <span class="text-rose-600 font-bold">Remaining Balance:</span>
                        <span class="font-bold text-rose-600"><?= number_format($total_remaining, 2) ?></span>
                    </div>
                </div>
            </div>

            <div class="text-[10px] text-center text-slate-400">
                Class Benchmark Average: <span class="font-bold text-slate-600"><?= $classAverage ?>%</span>
            </div>

        </div>

    </main>

    <!-- FOOTER -->
    <footer class="bg-white rounded-xl border border-slate-200/80 px-4 py-2 text-center text-[10px] text-slate-400 shrink-0">
        Parent Student Performance Portal • <?= date('Y') ?>
    </footer>

    <!-- ======================================================================== -->
    <!-- JAVASCRIPT -->
    <!-- ======================================================================== -->
    <script>
        function toggleHorizontalMenu() {
            const nav = document.getElementById('horizontalNav');
            const toggle = document.getElementById('menuToggle');
            const separator = document.getElementById('navSeparator');

            if (toggle.checked) {
                nav.classList.remove('hidden');
                nav.classList.add('md:flex');
                separator.classList.remove('hidden');
            } else {
                nav.classList.add('hidden');
                nav.classList.remove('md:flex');
                separator.classList.add('hidden');
            }
        }
    </script>
    <?php require_once __DIR__ . '/../assistant_widget.php'; ?>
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
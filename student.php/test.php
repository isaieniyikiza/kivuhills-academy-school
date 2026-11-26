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

define('ALLMARKS_DIR', __DIR__ . '/../teacher/allmarks');

$student_id = (int) $_SESSION['student_id'];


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


// ============================================================================
// GRADE COLOR (DARK MODE TAILWIND STYLES)
// ============================================================================

function getGradeClass(string $grade): string
{
    switch ($grade) {
        case 'A':
            return 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20';
        case 'B':
            return 'bg-blue-500/10 text-blue-400 border-blue-500/20';
        case 'C':
            return 'bg-amber-500/10 text-amber-400 border-amber-500/20';
        case 'D':
            return 'bg-orange-500/10 text-orange-400 border-orange-500/20';
        default:
            return 'bg-rose-500/10 text-rose-400 border-rose-500/20';
    }
}


// ============================================================================
// GET STUDENT
// ============================================================================

$stmt = $pdo->prepare("
    SELECT
        s.*,
        c.class_name
    FROM students s
    LEFT JOIN classes c
        ON c.id = s.class_id
    WHERE s.id = ?
    LIMIT 1
");

$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    session_destroy();
    die("Student account was not found.");
}

$studentClassId = (int) $student['class_id'];
$studentCode = trim($student['student_code'] ?? '');


// ============================================================================
// GET ALL STUDENTS IN SAME CLASS
// ============================================================================

$classStudentsStmt = $pdo->prepare("
    SELECT
        id,
        student_name,
        student_code
    FROM students
    WHERE class_id = ?
    ORDER BY student_name ASC
");

$classStudentsStmt->execute([$studentClassId]);
$classStudents = $classStudentsStmt->fetchAll(PDO::FETCH_ASSOC);


// ============================================================================
// FIND SUBJECT AND CATEGORY FROM FILE NAME
// ============================================================================

function getSubjectAndCategoryInfo(
    string $filename,
    int $classId
): ?array {

    global $pdo;

    $cleanName = pathinfo($filename, PATHINFO_FILENAME);

    try {
        $stmt = $pdo->prepare("
            SELECT
                mc.id AS category_id,
                mc.category_name,
                mc.total_marks,
                mc.class_id,
                mc.subject_id,
                s.subject_name,
                s.subject_code
            FROM marks_categories mc
            LEFT JOIN subjects s
                ON s.id = mc.subject_id
            WHERE mc.class_id = :class_id
            AND (
                mc.category_name LIKE :search
                OR
                :clean LIKE CONCAT('%', mc.category_name, '%')
            )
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
            SELECT
                id AS subject_id,
                subject_name,
                subject_code
            FROM subjects
            WHERE
                :clean LIKE CONCAT('%', subject_name, '%')
                OR
                :clean LIKE CONCAT('%', subject_code, '%')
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
    if ($code === '') {
        continue;
    }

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


// ============================================================================
// GET ALL MARK FILES
// ============================================================================

$allFiles = glob(ALLMARKS_DIR . '/*.{csv,txt}', GLOB_BRACE) ?: [];


// ============================================================================
// NOTIFICATIONS
// ============================================================================

$notifications = [];


// ============================================================================
// LOOP THROUGH ALL MARK FILES
// ============================================================================

foreach ($allFiles as $file) {
    $fileName = basename($file);

    $assignmentData = getSubjectAndCategoryInfo($fileName, $studentClassId);

    if (!$assignmentData) {
        continue;
    }

    if (
        isset($assignmentData['class_id']) &&
        (int) $assignmentData['class_id'] !== $studentClassId
    ) {
        continue;
    }

    $notifications[] = [
        'id' => rand(1000, 9999),
        'title' => 'New assessment available',
        'message' => ($assignmentData['subject_name'] ?? 'Subject') . ' - ' . ($assignmentData['category_name'] ?? pathinfo($fileName, PATHINFO_FILENAME)),
        'created_at' => date('Y-m-d H:i:s', filemtime($file))
    ];

    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if (!$lines || count($lines) < 2) {
        continue;
    }

    $delimiter = strpos($lines[0], ',') !== false ? ',' : '|';
    $header = array_map('trim', str_getcsv($lines[0], $delimiter));

    $codeColumn = 0;
    $marksColumn = count($header) - 1;

    foreach ($header as $index => $column) {
        $columnLower = strtolower($column);
        if (
            strpos($columnLower, 'code') !== false ||
            strpos($columnLower, 'student_id') !== false ||
            strpos($columnLower, 'student id') !== false
        ) {
            $codeColumn = $index;
        }

        if (
            strpos($columnLower, 'mark') !== false ||
            strpos($columnLower, 'score') !== false
        ) {
            $marksColumn = $index;
        }
    }

    $maxMark = (float)($assignmentData['total_marks'] ?? 100);

    for ($i = 1; $i < count($lines); $i++) {
        $row = array_map('trim', str_getcsv($lines[$i], $delimiter));

        if (count($row) < 2) {
            continue;
        }

        $rowStudentCode = trim($row[$codeColumn] ?? '');
        $markValue = $row[$marksColumn] ?? '';

        if ($rowStudentCode === '' || !is_numeric($markValue)) {
            continue;
        }

        $score = (float) $markValue;

        if (isset($studentResults[$rowStudentCode])) {
            $studentResults[$rowStudentCode]['total_obtained'] += $score;
            $studentResults[$rowStudentCode]['total_possible'] += $maxMark;
        }

        if ($rowStudentCode !== $studentCode) {
            continue;
        }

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
// SORT STUDENT MARKS
// ============================================================================

usort($marks, function ($a, $b) {
    $subjectCompare = strcmp($a['subject_name'], $b['subject_name']);
    if ($subjectCompare !== 0) {
        return $subjectCompare;
    }
    return strcmp($a['category_name'], $b['category_name']);
});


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
// STUDENT PHOTO
// ============================================================================

$photo = 'https://ui-avatars.com/api/?name=' . urlencode($student['student_name']) . '&background=3b82f6&color=ffffff&bold=true&size=128';
if (!empty($student['photo'])) {
    $filename = basename($student['photo']);
    $photo = '/nyacyina/admin/uploads/students/' . $filename;
}


// ============================================================================
// SORT NOTIFICATIONS
// ============================================================================

usort($notifications, function ($a, $b) {
    return strtotime($b['created_at']) <=> strtotime($a['created_at']);
});

$unread_count = count($notifications);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Academic Marks · KIVUHILLS ACADEMY</title>
    
    <!-- Fonts & Icons -->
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
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .glass-card:hover {
            border-color: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        .gradient-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .gradient-btn:hover {
            opacity: 0.95;
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.6);
            transform: translateY(-1px);
        }
        .bottom-nav {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .nav-item {
            transition: all 0.2s ease;
        }
        .nav-item.active {
            color: #60a5fa;
        }
        .nav-item.active i {
            transform: translateY(-2px);
            filter: drop-shadow(0 4px 8px rgba(96, 165, 250, 0.5));
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }

        /* PRINT STYLES */
        @media print {
            .no-print, .bottom-nav, #notifModal { display: none !important; }
            body { background: white !important; color: #0f172a !important; padding: 0 !important; }
            .glass-card { background: white !important; border: 1px solid #e2e8f0 !important; box-shadow: none !important; color: #0f172a !important; }
            .text-slate-100, .text-slate-200, .text-slate-300, .text-slate-400 { color: #0f172a !important; }
            table th { background: #f8fafc !important; color: #475569 !important; }
            table td { color: #1e293b !important; border-bottom: 1px solid #e2e8f0 !important; }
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
            <div class="flex items-center gap-3">
                <button onclick="closeNotifModal()" class="text-slate-400 hover:text-slate-200 p-1 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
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
                        <p class="text-[11px] text-slate-400 leading-normal"><?php echo htmlspecialchars($n['message']); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Main App Container -->
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Top Navigation & Action Header -->
    <header class="glass-card p-4 sm:p-5 flex items-center justify-between no-print">
        <div class="flex items-center gap-3">
            <a href="student_dashboard.php" class="p-2.5 bg-slate-800/60 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl border border-slate-700/50 transition flex items-center justify-center">
                <i class="fa-solid fa-arrow-left text-base"></i>
            </a>
            <div>
                <h1 class="text-base font-extrabold text-slate-100 leading-tight">Academic Marks</h1>
                <p class="text-xs font-medium text-slate-400">Detailed Performance Breakdown</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button onclick="openNotifModal()" class="relative p-3 text-slate-300 hover:text-white hover:bg-slate-800/60 rounded-xl transition">
                <i class="fa-regular fa-bell text-lg"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="absolute top-2 right-2 bg-rose-500 text-white text-[9px] font-extrabold h-4 min-w-[16px] px-1 rounded-full flex items-center justify-center">
                        <?php echo $unread_count; ?>
                    </span>
                <?php endif; ?>
            </button>

            <button onclick="window.print()" class="gradient-btn text-white text-xs font-bold py-2.5 px-4 rounded-xl flex items-center gap-2">
                <i class="fa-solid fa-print text-xs"></i>
                <span class="hidden sm:inline">Print Report</span>
            </button>
        </div>
    </header>

    <!-- Student Profile Header Card -->
    <div class="glass-card p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 text-center sm:text-left">
            <div class="relative">
                <img src="<?php echo htmlspecialchars($photo); ?>" alt="Profile" class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl object-cover ring-2 ring-blue-500/30 shadow-md">
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-slate-900 rounded-full"></span>
            </div>
            
            <div class="flex-1 space-y-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-100"><?php echo htmlspecialchars($student['student_name']); ?></h2>
                        <p class="text-xs font-medium text-slate-400">
                            Class: <span class="text-slate-200 font-semibold"><?php echo htmlspecialchars($student['class_name'] ?? 'N/A'); ?></span>
                        </p>
                    </div>
                    <span class="inline-flex items-center justify-center px-3 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-400 border border-blue-500/20 self-center sm:self-auto">
                        Year <?php echo htmlspecialchars($currentYear); ?> • <?php echo htmlspecialchars($currentTerm); ?>
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-slate-700/50">
                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Student Code</span>
                        <span class="text-xs font-bold text-slate-200 font-mono"><?php echo htmlspecialchars($student['student_code']); ?></span>
                    </div>

                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Class Position</span>
                        <span class="text-xs font-bold text-amber-400">
                            <?php echo $studentPosition !== null ? '#' . $studentPosition . ' <span class="text-slate-400 text-[10px]">/ ' . $totalStudentsInClass . '</span>' : 'N/A'; ?>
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
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Obtained</span>
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm border border-blue-500/20">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
            </div>
            <div class="space-y-0.5">
                <span class="text-2xl font-extrabold text-slate-100"><?php echo $totalObtained; ?></span>
                <span class="text-[10px] text-slate-400 block font-medium">Out of <?php echo $totalPossible; ?> pts</span>
            </div>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Overall Average</span>
                <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-sm border border-indigo-500/20">
                    <i class="fa-solid fa-percent"></i>
                </div>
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
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-sm border border-amber-500/20">
                    <i class="fa-solid fa-trophy"></i>
                </div>
            </div>
            <div class="space-y-0.5">
                <span class="text-2xl font-extrabold text-amber-400">
                    <?php echo $studentPosition !== null ? '#' . $studentPosition : 'N/A'; ?>
                </span>
                <span class="text-[10px] text-slate-400 block font-medium">In class of <?php echo $totalStudentsInClass; ?></span>
            </div>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Class Avg</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm border border-emerald-500/20">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>
            <div class="space-y-0.5">
                <span class="text-2xl font-extrabold text-slate-100"><?php echo $classAverage; ?>%</span>
                <span class="text-[10px] text-slate-400 block font-medium">Class Benchmark</span>
            </div>
        </div>
    </div>

    <!-- Marks Table Section -->
    <section class="glass-card p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm border border-blue-500/20">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-100">Marks Report</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Individual evaluation entries</p>
                </div>
            </div>
            <span class="bg-slate-800/80 text-slate-300 text-[10px] font-bold px-3 py-1 rounded-full border border-slate-700/50">
                <?php echo count($marks); ?> Records
            </span>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-700/40">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-800/60 border-b border-slate-700/50 text-slate-400 uppercase tracking-wider font-semibold">
                        <th class="p-3.5">Subject</th>
                        <th class="p-3.5">Code</th>
                        <th class="p-3.5">Assessment Category</th>
                        <th class="p-3.5 text-center">Score</th>
                        <th class="p-3.5 text-center">Max Score</th>
                        <th class="p-3.5 text-center">Percentage</th>
                        <th class="p-3.5 text-center">Grade</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/50 font-medium">
                    <?php if (count($marks) > 0): ?>
                        <?php foreach ($marks as $mark): ?>
                            <tr class="hover:bg-slate-800/40 transition">
                                <td class="p-3.5 font-bold text-slate-200"><?php echo htmlspecialchars($mark['subject_name']); ?></td>
                                <td class="p-3.5 text-slate-400 font-mono text-[11px]"><?php echo htmlspecialchars($mark['subject_code']); ?></td>
                                <td class="p-3.5 text-slate-300"><?php echo htmlspecialchars($mark['category_name']); ?></td>
                                <td class="p-3.5 text-center font-bold text-blue-400"><?php echo $mark['marks']; ?></td>
                                <td class="p-3.5 text-center text-slate-400"><?php echo $mark['total_marks']; ?></td>
                                <td class="p-3.5 text-center font-bold text-slate-200"><?php echo $mark['percentage']; ?>%</td>
                                <td class="p-3.5 text-center">
                                    <span class="px-2.5 py-0.5 rounded-md border font-extrabold text-[10px] inline-block w-7 text-center <?php echo getGradeClass($mark['grade']); ?>">
                                        <?php echo $mark['grade']; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="p-12 text-center text-slate-400">
                                <i class="fa-solid fa-folder-open text-4xl mb-3 block text-slate-600"></i>
                                No evaluation marks are registered for you yet.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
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

        <a href="student_dashboard.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-wallet text-lg"></i>
            <span class="text-[10px] font-bold">Finance</span>
        </a>
 <a href="student_attendance.php"
           class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-calendar-check text-lg"></i>
            <span class="text-[10px] font-bold">Attendance</span>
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

<!-- Footer -->
<footer class="text-center text-[10px] font-semibold text-slate-500 py-6 mb-16 no-print">
    KIVUHILLS ACADEMY • Student Performance Monitoring System
</footer>

<script>
    function openNotifModal() {
        document.getElementById('notifModal').classList.remove('hidden');
    }

    function closeNotifModal() {
        document.getElementById('notifModal').classList.add('hidden');
    }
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
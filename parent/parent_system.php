<?php
session_start();

// Enable reporting for troubleshooting
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ============================================================================
// CONFIGURATION & DEPENDENCIES
// ============================================================================
define('DB_INCLUDE_PATH', __DIR__ . '/../db.php');
define('ALLMARKS_DIR', __DIR__ . '/allmarks');

require_once DB_INCLUDE_PATH;

// Academic Helper Functions
function getCurrentTerm(): string {
    $paths = [
        __DIR__ . '/../admin/data/active_term.txt',
        __DIR__ . '/admin/data/active_term.txt',
        __DIR__ . '/../data/active_term.txt'
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            $text = trim(file_get_contents($path));
            if ($text !== '') return $text;
        }
    }
    return 'Term 1';
}

function getLetterGrade(float $percentage): array {
    if ($percentage >= 80) return ['grade' => 'A', 'color' => 'text-emerald-700 bg-emerald-50 border-emerald-200'];
    if ($percentage >= 70) return ['grade' => 'B', 'color' => 'text-blue-700 bg-blue-50 border-blue-200'];
    if ($percentage >= 60) return ['grade' => 'C', 'color' => 'text-amber-700 bg-amber-50 border-amber-200'];
    if ($percentage >= 50) return ['grade' => 'D', 'color' => 'text-orange-700 bg-orange-50 border-orange-200'];
    return ['grade' => 'F', 'color' => 'text-rose-700 bg-rose-50 border-rose-200'];
}

function getTeacherRemarks(float $percentage): string {
    if ($percentage >= 80) return 'Exceptional performance. Demonstrates outstanding subject mastery.';
    if ($percentage >= 70) return 'Very good work. Shows consistent effort and solid subject understanding.';
    if ($percentage >= 60) return 'Satisfactory performance. Capable of higher achievements with focus.';
    if ($percentage >= 50) return 'Pass mark achieved. Targeted revision required in weaker areas.';
    return 'Below expected standard. Requires immediate intervention and academic support.';
}

function getSubjectAndCategoryInfo(string $filename): ?array {
    global $pdo;
    $cleanName = pathinfo($filename, PATHINFO_FILENAME);
    try {
        $stmt = $pdo->prepare("
            SELECT mc.id AS category_id, mc.category_name, mc.total_marks, mc.class_id, mc.subject_id, s.subject_name, s.subject_code
            FROM marks_categories mc
            LEFT JOIN subjects s ON mc.subject_id = s.id
            WHERE mc.category_name LIKE :search OR :clean LIKE CONCAT('%', mc.category_name, '%')
            LIMIT 1
        ");
        $stmt->execute(['search' => '%' . $cleanName . '%', 'clean'  => $cleanName]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && !empty($result['subject_name'])) return $result;

        $stmt = $pdo->prepare("SELECT id AS subject_id, subject_name, subject_code FROM subjects WHERE :clean LIKE CONCAT('%', subject_name, '%') OR :clean LIKE CONCAT('%', subject_code, '%') LIMIT 1");
        $stmt->execute(['clean' => $cleanName]);
        $subject = $stmt->fetch(PDO::FETCH_ASSOC);

        return $subject ? ['subject_id' => $subject['subject_id'], 'subject_name' => $subject['subject_name'], 'subject_code' => $subject['subject_code'], 'category_name' => $cleanName] : null;
    } catch (Exception $e) { return null; }
}

function getClassMarksData(int $classId): array {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id, student_name, student_code, username, photo FROM students WHERE class_id = ? ORDER BY student_name ASC");
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $studentMap = [];
    foreach ($students as $s) {
        $photoUrl = !empty($s['photo']) ? '/nyacyina/admin/' . ltrim($s['photo'], '/') : '/nyacyina/admin/uploads/default.png';
        $studentMap[$s['student_code']] = [
            'id' => $s['id'], 'student_name' => $s['student_name'], 'student_code' => $s['student_code'],
            'photo_url' => $photoUrl, 'subjects' => [], 'total_score' => 0, 'max_possible' => 0,
            'percentage' => 0, 'position' => 0, 'grade_info' => null, 'remarks' => ''
        ];
    }

    $allFiles = glob(ALLMARKS_DIR . '/*.{csv,txt}', GLOB_BRACE) ?: [];
    foreach ($allFiles as $file) {
        $assignmentData = getSubjectAndCategoryInfo(basename($file));
        if (isset($assignmentData['class_id']) && (int)$assignmentData['class_id'] !== $classId) continue;

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) continue;

        $delim = strpos($lines[0], ',') !== false ? ',' : '|';
        $header = array_map('trim', str_getcsv($lines[0], $delim));
        $codeCol = 0; $marksCol = count($header) - 1;

        foreach ($header as $idx => $col) {
            $colLower = strtolower($col);
            if (strpos($colLower, 'code') !== false || strpos($colLower, 'id') !== false) $codeCol = $idx;
            if (strpos($colLower, 'mark') !== false || strpos($colLower, 'score') !== false) $marksCol = $idx;
        }

        $maxMark  = (float)($assignmentData['total_marks'] ?? 100);
        $subjName = $assignmentData['subject_name'] ?? 'General Assessment';
        $subjCode = $assignmentData['subject_code'] ?? 'N/A';

        for ($i = 1; $i < count($lines); $i++) {
            $row = array_map('trim', str_getcsv($lines[$i], $delim));
            if (count($row) < 2) continue;
            $rowCode = $row[$codeCol] ?? '';
            $markValue = $row[$marksCol] ?? '';

            if (isset($studentMap[$rowCode]) && is_numeric($markValue)) {
                $score = (float)$markValue;
                $subjPct = $maxMark > 0 ? round(($score / $maxMark) * 100, 1) : 0;
                $studentMap[$rowCode]['subjects'][] = [
                    'category_name' => $assignmentData['category_name'] ?? 'CAT',
                    'subject_name'  => $subjName, 'subject_code'  => $subjCode,
                    'score' => $score, 'max_marks' => $maxMark, 'percentage' => $subjPct,
                    'grade' => getLetterGrade($subjPct)['grade']
                ];
                $studentMap[$rowCode]['total_score']  += $score;
                $studentMap[$rowCode]['max_possible'] += $maxMark;
            }
        }
    }

    $classTotalPct = 0;
    foreach ($studentMap as &$data) {
        $data['percentage'] = $data['max_possible'] > 0 ? round(($data['total_score'] / $data['max_possible']) * 100, 1) : 0;
        $data['grade_info'] = getLetterGrade($data['percentage']);
        $data['remarks']    = getTeacherRemarks($data['percentage']);
        $classTotalPct     += $data['percentage'];
    }
    unset($data);

    $studentList = array_values($studentMap);
    usort($studentList, fn($a, $b) => $b['total_score'] <=> $a['total_score']);

    $rank = 1;
    for ($i = 0; $i < count($studentList); $i++) {
        if ($i > 0 && $studentList[$i]['total_score'] < $studentList[$i - 1]['total_score']) $rank = $i + 1;
        $studentList[$i]['position'] = $rank;
    }

    $totalStudents = count($studentList);
    return ['students' => $studentList, 'total_students' => $totalStudents, 'class_average' => $totalStudents > 0 ? round($classTotalPct / $totalStudents, 1) : 0];
}

// ============================================================================
// STATE ACTIONS (Create Parent, Login, Logout)
// ============================================================================
$message = '';
$messageType = 'danger';

if (isset($_GET['logout'])) {
    unset($_SESSION['parent_id']);
    header("Location: ?page=login");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['form_action'] ?? '';

    // Action: Create Parent Account
    if ($action === 'create_parent') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $studentId = !empty($_POST['student_id']) ? (int)$_POST['student_id'] : null;

        if (!empty($username) && !empty($password)) {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO parents (username, password, student_id) VALUES (?, ?, ?)");
                $stmt->execute([$username, $hash, $studentId]);
                $message = "Parent account created successfully!";
                $messageType = "success";
            } catch (PDOException $e) {
                $message = "Error: Username might already exist.";
            }
        } else {
            $message = "Please fill in all required fields.";
        }
    }

    // Action: Parent Login
    if ($action === 'parent_login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM parents WHERE username = ?");
        $stmt->execute([$username]);
        $parent = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($parent && password_verify($password, $parent['password'])) {
            $_SESSION['parent_id'] = $parent['id'];
            header("Location: ?page=dashboard");
            exit;
        } else {
            $message = "Invalid username or password.";
        }
    }
}

$page = $_GET['page'] ?? ($_SESSION['parent_id'] ?? false ? 'dashboard' : 'login');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Portal System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 p-4 md:p-8 min-h-screen">

<div class="max-w-4xl mx-auto space-y-6">

    <!-- Global Navigation -->
    <header class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 flex justify-between items-center no-print">
        <h1 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <i class="fa-solid fa-user-shield text-blue-600"></i> Parent Portal Management
        </h1>
        <div class="flex gap-2">
            <a href="?page=create" class="px-3 py-1.5 text-xs font-semibold bg-slate-100 hover:bg-slate-200 rounded-lg transition">Create Account</a>
            <?php if (isset($_SESSION['parent_id'])): ?>
                <a href="?page=dashboard" class="px-3 py-1.5 text-xs font-semibold bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg transition">Dashboard</a>
                <a href="?logout=1" class="px-3 py-1.5 text-xs font-semibold bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg transition">Logout</a>
            <?php else: ?>
                <a href="?page=login" class="px-3 py-1.5 text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 rounded-lg transition">Login</a>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($message): ?>
        <div class="p-4 rounded-xl text-xs font-semibold <?= $messageType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- VIEW 1: CREATE PARENT ACCOUNT -->
    <?php if ($page === 'create'): ?>
        <?php
        $students = $pdo->query("SELECT s.id, s.student_name, s.student_code, c.class_name FROM students s LEFT JOIN classes c ON c.id = s.class_id ORDER BY s.student_name ASC")->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 max-w-md mx-auto">
            <h2 class="text-xl font-bold text-slate-900 mb-4">Create Parent Account</h2>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="form_action" value="create_parent">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Username</label>
                    <input type="text" name="username" required class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Password</label>
                    <input type="password" name="password" required class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Assign Student</label>
                    <select name="student_id" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-blue-500">
                        <option value="">-- Select Student --</option>
                        <?php foreach ($students as $st): ?>
                            <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['student_name']) ?> (<?= htmlspecialchars($st['student_code']) ?> - <?= htmlspecialchars($st['class_name'] ?? 'N/A') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="w-full py-2 bg-blue-600 text-white rounded-lg font-semibold text-xs hover:bg-blue-700 transition">Create Parent</button>
            </form>
        </div>

    <!-- VIEW 2: PARENT LOGIN -->
    <?php elseif ($page === 'login'): ?>
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 max-w-md mx-auto">
            <h2 class="text-xl font-bold text-slate-900 mb-4">Parent Login</h2>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="form_action" value="parent_login">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Username</label>
                    <input type="text" name="username" required class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Password</label>
                    <input type="password" name="password" required class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-blue-500">
                </div>
                <button type="submit" class="w-full py-2 bg-blue-600 text-white rounded-lg font-semibold text-xs hover:bg-blue-700 transition">Login</button>
            </form>
        </div>

    <!-- VIEW 3: PARENT DASHBOARD (MARKS DISPLAY) -->
    <?php elseif ($page === 'dashboard'): ?>
        <?php
        if (!isset($_SESSION['parent_id'])) {
            header("Location: ?page=login");
            exit;
        }

        $stmt = $pdo->prepare("SELECT p.*, s.id as sid, s.student_name, s.student_code, s.class_id, s.photo, c.class_name FROM parents p LEFT JOIN students s ON s.id = p.student_id LEFT JOIN classes c ON c.id = s.class_id WHERE p.id = ?");
        $stmt->execute([$_SESSION['parent_id']]);
        $parent = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$parent || !$parent['sid']) {
            echo '<div class="bg-white p-6 rounded-xl text-center text-slate-500">No student assigned to this parent account.</div>';
            exit;
        }

        $photoUrl = !empty($parent['photo']) ? '/nyacyina/admin/' . ltrim($parent['photo'], '/') : '/nyacyina/admin/uploads/default.png';
        $classData = getClassMarksData((int)$parent['class_id']);
        $studentData = current(array_filter($classData['students'], fn($s) => (int)$s['id'] === (int)$parent['sid']));
        $term = getCurrentTerm();
        $year = date('Y');
        ?>

        <div class="flex justify-end mb-4 no-print">
            <button onclick="window.print()" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-xs font-semibold shadow-sm hover:bg-blue-700 transition flex items-center gap-2">
                <i class="fa-solid fa-print"></i> Print Official Report Card
            </button>
        </div>

        <div class="border-2 border-slate-800 p-8 rounded-xl bg-white space-y-6">
            <div class="text-center border-b border-slate-200 pb-6">
                <h1 class="text-2xl font-black text-slate-900 tracking-wider uppercase">ACADEMIC PERFORMANCE REPORT</h1>
                <p class="text-xs font-semibold text-slate-500 uppercase mt-1"><?= htmlspecialchars($term) ?> · ACADEMIC YEAR <?= $year ?></p>
            </div>

            <div class="flex items-center gap-6 p-4 bg-slate-50 rounded-lg border border-slate-200 text-xs">
                <img src="<?= $photoUrl ?>" alt="Student Photo" class="w-20 h-20 rounded-lg object-cover border-2 border-slate-300 shadow-sm" onerror="this.src='/nyacyina/admin/uploads/default.png';">
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 w-full">
                    <div>
                        <span class="text-slate-400 font-bold uppercase">Student Name</span>
                        <p class="text-sm font-bold text-slate-800 mt-0.5"><?= htmlspecialchars($parent['student_name']) ?></p>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold uppercase">Student Code</span>
                        <p class="text-sm font-mono font-bold text-blue-600 mt-0.5"><?= htmlspecialchars($parent['student_code']) ?></p>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold uppercase">Class Name</span>
                        <p class="text-sm font-bold text-slate-800 mt-0.5"><?= htmlspecialchars($parent['class_name']) ?></p>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold uppercase">Class Rank</span>
                        <p class="text-sm font-black text-amber-600 mt-0.5">Rank <?= $studentData['position'] ?? '-' ?> of <?= $classData['total_students'] ?></p>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <h3 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Continuous Assessment Breakdown (CAT)</h3>
                <div class="overflow-x-auto border border-slate-200 rounded-lg shadow-sm">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 font-bold uppercase text-slate-500 tracking-wider">
                                <th class="p-3">Subject Name</th>
                                <th class="p-3">Code</th>
                                <th class="p-3">Assessment Type</th>
                                <th class="p-3 text-center">Score</th>
                                <th class="p-3 text-center">Max Marks</th>
                                <th class="p-3 text-center">Percentage</th>
                                <th class="p-3 text-center">Grade</th>
                                <th class="p-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php if (!empty($studentData['subjects'])): ?>
                                <?php foreach ($studentData['subjects'] as $sub): ?>
                                    <?php $isPass = $sub['score'] >= ($sub['max_marks'] / 2); ?>
                                    <tr class="hover:bg-slate-50/50 transition">
                                        <td class="p-3 font-semibold text-slate-800"><?= htmlspecialchars($sub['subject_name']) ?></td>
                                        <td class="p-3 font-mono text-slate-500"><?= htmlspecialchars($sub['subject_code']) ?></td>
                                        <td class="p-3">
                                            <span class="px-2 py-1 rounded-md bg-blue-50 text-blue-700 font-semibold border border-blue-100">
                                                <?= htmlspecialchars($sub['category_name']) ?>
                                            </span>
                                        </td>
                                        <td class="p-3 text-center font-bold <?= $isPass ? 'text-emerald-600' : 'text-rose-600' ?>"><?= $sub['score'] ?></td>
                                        <td class="p-3 text-center text-slate-500"><?= $sub['max_marks'] ?></td>
                                        <td class="p-3 text-center font-semibold text-slate-700"><?= $sub['percentage'] ?>%</td>
                                        <td class="p-3 text-center font-bold text-slate-800"><?= $sub['grade'] ?></td>
                                        <td class="p-3 text-center">
                                            <span class="px-2 py-0.5 text-[10px] font-bold rounded-full <?= $isPass ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                                                <?= $isPass ? 'Pass' : 'Fail' ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="p-6 text-center text-slate-400">No recorded assessment scores found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 border border-slate-200 p-4 rounded-lg bg-slate-50 text-center text-xs">
                <div>
                    <span class="font-bold text-slate-400 uppercase">Total Obtained</span>
                    <p class="text-base font-black text-slate-800 mt-1"><?= $studentData['total_score'] ?? 0 ?> / <?= $studentData['max_possible'] ?? 0 ?></p>
                </div>
                <div>
                    <span class="font-bold text-slate-400 uppercase">Overall Average</span>
                    <p class="text-base font-black <?= ($studentData['percentage'] ?? 0) >= 50 ? 'text-emerald-600' : 'text-rose-600' ?> mt-1"><?= $studentData['percentage'] ?? 0 ?>%</p>
                </div>
                <div>
                    <span class="font-bold text-slate-400 uppercase">Overall Grade</span>
                    <p class="text-base font-black text-blue-600 mt-1"><?= $studentData['grade_info']['grade'] ?? '-' ?></p>
                </div>
                <div>
                    <span class="font-bold text-slate-400 uppercase">Class Average</span>
                    <p class="text-base font-black text-slate-700 mt-1"><?= $classData['class_average'] ?>%</p>
                </div>
            </div>

            <div class="border border-slate-200 p-4 rounded-lg bg-slate-50 text-xs">
                <span class="font-bold text-slate-400 uppercase block mb-1">Teacher Remarks</span>
                <p class="font-medium text-slate-700 italic">"<?= htmlspecialchars($studentData['remarks'] ?? '') ?>"</p>
            </div>
        </div>
    <?php endif; ?>

</div>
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
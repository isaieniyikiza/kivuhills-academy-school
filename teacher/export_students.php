<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    die("Unauthorized access.");
}
require_once '../db.php';

$message = "";
$messageType = "";
$exportedStudents = [];
$exportedFilePath = "";
$exportSuccessful = false; // Flag to track successful export

// Group exported CSV files by Academic Year
function getGroupedCsvFiles() {
    $baseDir = __DIR__ . '/../admin/data/information/';
    $groupedFiles = [];
    if (is_dir($baseDir)) {
        $years = glob($baseDir . '*', GLOB_ONLYDIR);
        foreach ($years as $yDir) {
            $yearName = basename($yDir);
            $classes = glob($yDir . '/*', GLOB_ONLYDIR);
            foreach ($classes as $cDir) {
                $csv = $cDir . '/students.csv';
                if (file_exists($csv)) {
                    $className = basename($cDir);
                    $groupedFiles[$yearName][] = [
                        'class' => $className,
                        'path' => "admin/data/information/{$yearName}/{$className}/students.csv",
                        'full_path' => $csv
                    ];
                }
            }
        }
    }
    krsort($groupedFiles);
    return $groupedFiles;
}

// 1. HANDLE EXPORT ACTION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'export_students') {
    $selectedYear = trim($_POST['year'] ?? '');

    if (empty($selectedYear)) {
        $message = "Please select a valid Academic Year.";
        $messageType = "error";
    } else {
        try {
            $classesQuery = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name ASC");
            $allClasses = $classesQuery->fetchAll(PDO::FETCH_ASSOC);

            if (empty($allClasses)) {
                throw new Exception("No classes found in database.");
            }

            $safeYear = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $selectedYear);
            $totalSavedClasses = 0;
            $totalSavedStudents = 0;

            foreach ($allClasses as $c) {
                $classId = $c['id'];
                $className = $c['class_name'];
                $safeClassName = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $className);

                $targetDir = __DIR__ . "/../admin/data/information/{$safeYear}/{$safeClassName}/";
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0777, true);
                }

                $csvFilePath = $targetDir . "students.csv";

                $stmtStudents = $pdo->prepare("
                    SELECT id, student_code, student_name, gender, dob, father_name, mother_name, parent_phone, username 
                    FROM students 
                    WHERE class_id = ? 
                    ORDER BY student_name ASC
                ");
                $stmtStudents->execute([$classId]);
                $students = $stmtStudents->fetchAll(PDO::FETCH_ASSOC);

                $fileHandle = fopen($csvFilePath, 'w');
                fputcsv($fileHandle, ['ID', 'Code', 'Student Name', 'Gender', 'DOB', 'Father Name', 'Mother Name', 'Parent Phone', 'Username']);

                foreach ($students as $row) {
                    fputcsv($fileHandle, [
                        $row['id'],
                        $row['student_code'],
                        $row['student_name'],
                        $row['gender'],
                        $row['dob'],
                        $row['father_name'],
                        $row['mother_name'],
                        $row['parent_phone'],
                        $row['username']
                    ]);
                }
                fclose($fileHandle);

                $totalSavedClasses++;
                $totalSavedStudents += count($students);
            }

            $message = "Successfully exported <b>{$totalSavedStudents}</b> student records across <b>{$totalSavedClasses}</b> classes for Academic Year <b>{$selectedYear}</b>.";
            $messageType = "success";
            $exportSuccessful = true; // Set flag to true on success

        } catch (Exception $e) {
            $message = "Export failed: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// 2. HANDLE VIEW EXISTING CSV ACTION
$activeYear = $_GET['year'] ?? '';
$activePath = $_GET['view_csv'] ?? '';

if (!empty($activePath)) {
    $csvPath = realpath(__DIR__ . '/../' . $activePath);
    $basePath = realpath(__DIR__ . '/../admin/data/information/');

    if ($csvPath && $basePath && strpos($csvPath, $basePath) === 0 && file_exists($csvPath)) {
        if (($handle = fopen($csvPath, 'r')) !== false) {
            fgetcsv($handle); // Skip header line
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) >= 9) {
                    $exportedStudents[] = [
                        'id'           => $row[0],
                        'student_code' => $row[1],
                        'student_name' => $row[2],
                        'gender'       => $row[3],
                        'dob'          => $row[4],
                        'father_name'  => $row[5],
                        'mother_name'  => $row[6],
                        'parent_phone' => $row[7],
                        'username'     => $row[8]
                    ];
                }
            }
            fclose($handle);
            $exportedFilePath = htmlspecialchars($activePath);
        }
    }
}

// Fetch years for drop-down
$yearsQuery = $pdo->query("SELECT DISTINCT year FROM cat_marks ORDER BY year DESC");
$years = $yearsQuery->fetchAll(PDO::FETCH_COLUMN);
if (empty($years)) {
    $years = [date('Y')];
}

$groupedFiles = getGroupedCsvFiles();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Student Data · KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { font-family: 'Plus Jakarta Sans', sans-serif; }

        .progress-circle {
            transition: stroke-dashoffset 0.15s linear;
            transform: rotate(-90deg);
            transform-origin: 50% 50%;
        }

        @keyframes rotateArrow {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .spin-arrow {
            animation: rotateArrow 3s linear infinite;
            transform-origin: center;
        }

        @keyframes toastSlideUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Center the button on the page */
        .button-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            margin: 20px 0;
        }

        /* Button Styling */
        .export-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            max-width: 500px;
            padding: 12px 24px;
            
            background-color: #f59e0b;
            color: #0f172a;
            
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 15px;
            font-weight: 700;
            text-decoration: none;
            
            border-radius: 9999px;
            box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
            transition: all 0.2s ease-in-out;
        }

        /* Hover & Active Effects */
        .export-button:hover {
            background-color: #d97706;
            box-shadow: 0 6px 16px rgba(245, 158, 11, 0.45);
            transform: translateY(-1px);
        }

        .export-button:active {
            transform: translateY(0);
            box-shadow: 0 2px 6px rgba(245, 158, 11, 0.2);
        }

        .export-button i {
            font-size: 16px;
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen p-4 md:p-8 relative">

    <!-- FULLSCREEN CENTERED PERCENTAGE LOADING OVERLAY -->
    <div id="exportLoadingOverlay" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md hidden flex-col items-center justify-center z-[99999]">
        <div class="bg-white p-8 rounded-3xl max-w-sm w-full text-center space-y-6 shadow-2xl border border-slate-100 flex flex-col items-center">
            
            <!-- Sleek Circular Progress Ring -->
            <div class="relative w-40 h-40 flex items-center justify-center">
                <svg class="w-full h-full" viewBox="0 0 100 100">
                    <g class="spin-arrow">
                        <circle cx="50" cy="50" r="46" fill="none" stroke="#e2e8f0" stroke-width="1.5" stroke-dasharray="3 3" />
                        <polygon points="50,4 46,10 54,10" fill="#475569" />
                    </g>
                    <circle cx="50" cy="50" r="38" fill="#f8fafc" stroke="#f1f5f9" stroke-width="2" />
                    <circle id="progressArc" cx="50" cy="50" r="38" 
                            fill="transparent" 
                            stroke="#eab308" 
                            stroke-width="9" 
                            stroke-linecap="round"
                            stroke-dasharray="238.76" 
                            stroke-dashoffset="238.76" 
                            class="progress-circle" />
                </svg>

                <div class="absolute inset-0 flex items-center justify-center">
                    <span id="loadingPercentText" class="text-3xl font-extrabold text-slate-800 tracking-tight">0%</span>
                </div>
            </div>

            <div>
                <h3 class="text-base font-black text-slate-800">Exporting Class Reports</h3>
                <p class="text-xs text-slate-500 mt-1">Gathering student records & compiling CSV files...</p>
            </div>
            
            <div class="flex items-center justify-center gap-2 text-xs font-bold text-amber-600 bg-amber-50 py-2.5 px-4 rounded-xl w-full">
                <i class="fa-solid fa-spinner animate-spin"></i>
                <span>Please wait a moment...</span>
            </div>
        </div>
    </div>

    <div class="max-w-6xl mx-auto space-y-8">

        <!-- HEADER BANNER -->
        <div class="bg-white rounded-3xl p-6 md:p-8 shadow-sm border border-slate-200 relative overflow-hidden">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 relative z-10">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-amber-500 text-white rounded-2xl flex items-center justify-center font-bold text-2xl shadow-lg shadow-amber-500/20">
                        <i class="fa-solid fa-file-csv"></i>
                    </div>
                    <div>
                        <h1 class="text-xl md:text-2xl font-extrabold text-slate-900">Academic Data Export Center</h1>
                        <p class="text-xs md:text-sm text-slate-500 font-medium">This will help you save the all academic report of the every student in the system</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 self-start md:self-auto bg-slate-100 p-1.5 rounded-2xl border border-slate-200">
                    <span class="text-xs font-extrabold px-3 py-1.5 bg-white text-slate-700 rounded-xl shadow-sm">
                        <i class="fa-solid fa-school text-amber-500 mr-1.5"></i>KIVUHILLS ACADEMY
                    </span>
                </div>
            </div>
        </div>

        <!-- EXPORT FORM CARD -->
        <div class="bg-white max-w-xl mx-auto p-6 md:p-8 rounded-3xl shadow-sm border border-slate-200 relative">
            <div class="flex items-center gap-3 pb-4 border-b border-slate-100 mb-6">
                <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center font-bold text-base">
                    <i class="fa-solid fa-cloud-arrow-down"></i>
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Export All Classes to CSV</h2>
                    <p class="text-xs text-slate-500">Generates individual class spreadsheets for the selected year</p>
                </div>
            </div>

            <?php if (!empty($message)): ?>
                <div class="p-4 mb-6 rounded-2xl text-xs font-semibold flex items-center gap-3 <?= $messageType === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200' ?>">
                    <i class="fa-solid <?= $messageType === 'success' ? 'fa-circle-check text-emerald-600' : 'fa-triangle-exclamation text-rose-600' ?> text-lg"></i>
                    <div class="flex-1"><?= $message ?></div>
                </div>
            <?php endif; ?>

            <form id="exportForm" method="POST" action="" onsubmit="startLoadingAnimation(event)" class="space-y-5">
                <input type="hidden" name="action" value="export_students">

                <div>
                    <label class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 mb-2">
                        Select Academic Year
                    </label>
                    <div class="relative">
                        <select name="year" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3.5 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none transition-all appearance-none cursor-pointer">
                            <option value="">-- Choose Academic Year --</option>
                            <?php foreach ($years as $y): ?>
                                <option value="<?= htmlspecialchars($y) ?>"><?= htmlspecialchars($y) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-slate-900 font-extrabold py-3.5 rounded-xl text-xs transition-all flex items-center justify-center gap-2 shadow-lg shadow-amber-500/20 active:scale-[0.99]">
                    <i class="fa-solid fa-floppy-disk"></i> Generate & Export Reports
                </button>
            </form>
        </div>

        <!-- ENDING ACADEMIC YEAR BUTTON (Rendered only after successful export) -->
        <?php if ($exportSuccessful): ?>
        <div class="button-wrapper">
            <a href="/nyacyina/admin/Promote_students.php" class="export-button">
                <i class="fa-solid fa-calendar-check"></i> Promote Students in class & End Academic Year
            </a>
        </div>
        <?php endif; ?>

        <!-- ARCHIVE SECTION -->
        <?php if (!empty($groupedFiles)): ?>
        <div class="bg-white p-6 md:p-8 rounded-3xl shadow-sm border border-slate-200 space-y-5">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <h2 class="text-xs font-extrabold text-slate-500 uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-folder-tree text-amber-500 text-sm"></i> Exported Data Archives
                </h2>
                <span class="text-[11px] font-bold text-slate-400">
                    <?= count($groupedFiles) ?> Academic Year(s) Available
                </span>
            </div>

            <div class="space-y-4">
                <?php foreach ($groupedFiles as $year => $classList): 
                    $isYearOpen = ($activeYear === $year);
                ?>
                    <div class="border border-slate-200 rounded-2xl overflow-hidden bg-slate-50/50 shadow-sm">
                        <details class="group" <?= $isYearOpen ? 'open' : '' ?>>
                            <summary class="flex items-center justify-between p-4 cursor-pointer bg-slate-100/80 hover:bg-slate-200/60 transition-colors select-none">
                                <div class="flex items-center gap-3 font-extrabold text-xs text-slate-800">
                                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center">
                                        <i class="fa-solid fa-folder group-open:hidden"></i>
                                        <i class="fa-solid fa-folder-open hidden group-open:inline"></i>
                                    </div>
                                    <span>Academic Year: <?= htmlspecialchars($year) ?></span>
                                </div>
                                <span class="text-[11px] bg-slate-200 text-slate-700 px-3 py-1 rounded-full font-bold">
                                    <?= count($classList) ?> Class(es)
                                </span>
                            </summary>

                            <div class="p-4 bg-white grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 border-t border-slate-200">
                                <?php foreach ($classList as $cls): 
                                    $isSelected = ($activePath === $cls['path']);
                                ?>
                                    <a href="?year=<?= urlencode($year) ?>&view_csv=<?= urlencode($cls['path']) ?>" 
                                       class="p-3 rounded-xl border text-xs font-bold flex items-center gap-2.5 transition-all <?= $isSelected ? 'bg-amber-500 text-slate-900 border-amber-500 shadow-sm' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-amber-50 hover:border-amber-300 hover:text-amber-700' ?>">
                                        <i class="fa-solid fa-graduation-cap <?= $isSelected ? 'text-slate-900' : 'text-amber-500' ?>"></i>
                                        <span class="truncate"><?= htmlspecialchars($cls['class']) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </details>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- STUDENT PREVIEW TABLE -->
        <?php if (!empty($exportedStudents)): ?>
        <div class="bg-white p-6 md:p-8 rounded-3xl shadow-sm border border-slate-200 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                <div>
                    <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-users text-amber-500"></i> Class Records Preview
                    </h2>
                    <p class="text-xs text-slate-400 font-mono mt-0.5"><?= htmlspecialchars($exportedFilePath) ?></p>
                </div>
                <span class="bg-emerald-100 text-emerald-800 text-xs font-extrabold px-3.5 py-1.5 rounded-full border border-emerald-200 self-start sm:self-auto">
                    Total: <?= count($exportedStudents) ?> Student(s)
                </span>
            </div>

            <div class="overflow-x-auto rounded-2xl border border-slate-200">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-100 text-slate-600 uppercase text-[10px] font-extrabold border-b border-slate-200">
                            <th class="p-3">ID</th>
                            <th class="p-3">Code</th>
                            <th class="p-3">Student Name</th>
                            <th class="p-3">Gender</th>
                            <th class="p-3">DOB</th>
                            <th class="p-3">Father Name</th>
                            <th class="p-3">Mother Name</th>
                            <th class="p-3">Parent Phone</th>
                            <th class="p-3">Username</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        <?php foreach ($exportedStudents as $st): ?>
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="p-3 font-bold text-slate-400"><?= htmlspecialchars($st['id']) ?></td>
                                <td class="p-3 font-mono font-bold text-amber-600"><?= htmlspecialchars($st['student_code']) ?></td>
                                <td class="p-3 font-bold text-slate-800"><?= htmlspecialchars($st['student_name']) ?></td>
                                <td class="p-3">
                                    <span class="px-2.5 py-1 rounded-md text-[10px] font-extrabold <?= strtolower($st['gender']) === 'male' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700' ?>">
                                        <?= htmlspecialchars($st['gender']) ?>
                                    </span>
                                </td>
                                <td class="p-3 text-slate-600"><?= htmlspecialchars($st['dob']) ?></td>
                                <td class="p-3 text-slate-600"><?= htmlspecialchars($st['father_name']) ?></td>
                                <td class="p-3 text-slate-600"><?= htmlspecialchars($st['mother_name']) ?></td>
                                <td class="p-3 font-mono text-slate-600"><?= htmlspecialchars($st['parent_phone']) ?></td>
                                <td class="p-3 font-mono text-slate-500"><?= htmlspecialchars($st['username']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- FLOATING NOTIFICATION WIDGET -->
    <div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: system-ui, -apple-system, sans-serif;">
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
            <span id="unreadBadge" style="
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
            ">0</span>

            <button id="openChatBtn" onclick="openChatAndResetBadge()" style="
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
            onmouseout="this.style.transform='scale(1)'">
                <img src="/nyacyina/logo.jpg" alt="Chat" style="width: 100%; height: 100%; object-fit: cover;">
            </button>
        </div>
    </div>

    <script>
    function startLoadingAnimation(e) {
        e.preventDefault(); 
        const form = e.target;
        const overlay = document.getElementById('exportLoadingOverlay');
        const percentText = document.getElementById('loadingPercentText');
        const progressArc = document.getElementById('progressArc');

        overlay.classList.remove('hidden');
        overlay.classList.add('flex');

        let percent = 0;
        const circumference = 238.76;

        const interval = setInterval(() => {
            percent += Math.floor(Math.random() * 6) + 3;
            if (percent > 100) percent = 100;

            percentText.innerText = percent + '%';

            const offset = circumference - (percent / 100) * circumference;
            progressArc.style.strokeDashoffset = offset;

            if (percent >= 100) {
                clearInterval(interval);
                setTimeout(() => {
                    form.submit();
                }, 300);
            }
        }, 70);
    }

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
</body>
</html>
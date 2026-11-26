<?php
session_start();

if (!isset($_SESSION['parent_id']) || !isset($_SESSION['parent_student_id'])) {
    header("Location: parent_login.php");
    exit;
}

require_once '../db.php';

$parent_id  = (int) $_SESSION['parent_id'];
$student_id = (int) $_SESSION['parent_student_id'];

// Get Student details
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
    header("Location: parent_login.php");
    exit;
}

$student_name = $student['student_name'] ?? '';
$class_name   = $student['class_name'] ?? 'N/A';

// Read Attendance CSV Files
$attendanceDir = __DIR__ . '/../teacher/attendance';
$weeklyAttendance = [];

$totalSessions = 0;
$presentCount  = 0;
$absentCount   = 0;
$lateCount     = 0;

if (file_exists($attendanceDir)) {
    $files = glob($attendanceDir . '/*.csv');
    foreach ($files as $file) {
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (count($lines) < 2) continue;

        $delimiter = strpos($lines[0], ',') !== false ? ',' : '|';
        $headers   = array_map('trim', str_getcsv($lines[0], $delimiter));

        $filename = basename($file);
        $parts    = explode('_', $filename);
        $dateStr  = $parts[2] ?? date('Y-m-d', filemtime($file));
        $timeStr  = isset($parts[3]) ? str_replace('-', ':', str_replace('.csv', '', $parts[3])) : '';

        for ($i = 1; $i < count($lines); $i++) {
            $row = array_map('trim', str_getcsv($lines[$i], $delimiter));
            if (count($row) !== count($headers)) continue;

            $record = array_combine($headers, $row);
            $recordStudentName = $record['Student Name'] ?? $record['student_name'] ?? '';

            if (strcasecmp(trim($recordStudentName), trim($student_name)) === 0) {
                $status = strtolower($record['Status'] ?? $record['status'] ?? 'absent');
                $reason = $record['Reason'] ?? $record['reason'] ?? '';

                if ($status === 'present') $presentCount++;
                elseif ($status === 'absent') $absentCount++;
                else $lateCount++;

                $totalSessions++;

                $timestamp = strtotime($dateStr) ?: filemtime($file);
                $year = date('o', $timestamp);
                $weekNum = date('W', $timestamp);
                $weekKey = $year . '-W' . $weekNum;

                $dto = new DateTime();
                $dto->setISODate((int)$year, (int)$weekNum);
                $weekStart = $dto->format('M d, Y');
                $dto->modify('+4 days');
                $weekEnd = $dto->format('M d, Y');

                if (!isset($weeklyAttendance[$weekKey])) {
                    $weeklyAttendance[$weekKey] = [
                        'week_label' => "Week $weekNum ($weekStart - $weekEnd)",
                        'present' => 0,
                        'absent' => 0,
                        'late' => 0,
                        'total' => 0,
                        'records' => []
                    ];
                }

                if ($status === 'present') $weeklyAttendance[$weekKey]['present']++;
                elseif ($status === 'absent') $weeklyAttendance[$weekKey]['absent']++;
                else $weeklyAttendance[$weekKey]['late']++;

                $weeklyAttendance[$weekKey]['total']++;
                $weeklyAttendance[$weekKey]['records'][] = [
                    'date'   => $dateStr,
                    'time'   => $timeStr,
                    'status' => $status,
                    'reason' => $reason
                ];
            }
        }
    }
}

krsort($weeklyAttendance);
$attendancePercentage = $totalSessions > 0 ? round(($presentCount / $totalSessions) * 100, 1) : 0;
$current_date = date('l, F j, Y');
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - <?= htmlspecialchars($student_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f1f5f9;
        }
    </style>
</head>
<body class="h-full overflow-hidden text-slate-800 flex flex-col justify-between p-3 sm:p-5">

    <!-- HEADER & NAVIGATION -->
    <header class="bg-white rounded-2xl shadow-sm border border-slate-200/80 px-4 py-3 shrink-0">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center font-bold shadow-md shadow-sky-200">
                    <i class="fa-solid fa-clipboard-user text-sm"></i>
                </div>
                <div>
                    <h1 class="font-extrabold text-slate-900 text-sm leading-tight">Parent Portal</h1>
                    <p class="text-[10px] text-slate-400 font-medium"><?= htmlspecialchars($current_date) ?></p>
                </div>
            </div>

            <!-- NAVIGATION MENU -->
            <nav id="horizontalNav" class="hidden md:flex items-center gap-6 text-xs font-bold text-slate-600">
                <a href="parent_dashboard.php" class="hover:text-sky-600 transition pb-1">Overview</a>
                <a href="parent_student_marks.php" class="hover:text-sky-600 transition pb-1">Academic Summary</a>
                <a href="parent_student_attendance.php" class="text-sky-600 border-b-2 border-sky-600 pb-1">Attendance</a>
                <a href="parent_transactions.php" class="hover:text-sky-600 transition pb-1">Finances</a>
            </nav>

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

    <hr id="navSeparator" class="border-t border-slate-300 my-2">

    <!-- MAIN DASHBOARD CONTENT -->
    <main class="flex-1 flex flex-col gap-4 overflow-hidden my-auto">

        <!-- STATS OVERVIEW CARDS -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 shrink-0">
            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Attendance Rate</span>
                <p class="text-xl sm:text-2xl font-extrabold text-sky-600 mt-1"><?= $attendancePercentage ?>%</p>
            </div>
            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Present</span>
                <p class="text-xl sm:text-2xl font-extrabold text-emerald-600 mt-1"><?= $presentCount ?></p>
            </div>
            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Total Absent</span>
                <p class="text-xl sm:text-2xl font-extrabold text-rose-600 mt-1"><?= $absentCount ?></p>
            </div>
            <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm flex flex-col justify-between">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Late / Excused</span>
                <p class="text-xl sm:text-2xl font-extrabold text-amber-500 mt-1"><?= $lateCount ?></p>
            </div>
        </div>

        <!-- ACCORDION ATTENDANCE RECORD LIST -->
        <div class="flex-1 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 overflow-y-auto space-y-3">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Weekly Breakdown</span>
                <span class="text-xs text-slate-500">Student: <strong class="text-slate-800"><?= htmlspecialchars($student_name) ?></strong> (<?= htmlspecialchars($class_name) ?>)</span>
            </div>

            <?php if (empty($weeklyAttendance)): ?>
                <div class="p-8 text-center text-xs text-slate-400 font-medium">
                    No attendance records found for this student.
                </div>
            <?php else: ?>
                <?php foreach ($weeklyAttendance as $weekKey => $weekData): ?>
                    <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                        <div onclick="toggleWeek('<?= $weekKey ?>')" class="p-3 bg-slate-50/80 hover:bg-slate-100/80 cursor-pointer transition flex flex-col md:flex-row md:items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-600 flex items-center justify-center font-bold text-xs">
                                    <i class="fa-solid fa-calendar-week"></i>
                                </div>
                                <div>
                                    <h3 class="text-xs font-bold text-slate-800"><?= htmlspecialchars($weekData['week_label']) ?></h3>
                                    <p class="text-[10px] text-slate-400"><?= $weekData['total'] ?> Sessions Recorded</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 text-[11px] font-bold">
                                <span class="text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md"><i class="fa-solid fa-check mr-1"></i><?= $weekData['present'] ?></span>
                                <span class="text-rose-700 bg-rose-50 px-2 py-0.5 rounded-md"><i class="fa-solid fa-xmark mr-1"></i><?= $weekData['absent'] ?></span>
                                <?php if ($weekData['late'] > 0): ?>
                                    <span class="text-amber-700 bg-amber-50 px-2 py-0.5 rounded-md"><i class="fa-solid fa-clock mr-1"></i><?= $weekData['late'] ?></span>
                                <?php endif; ?>
                                <span class="text-slate-400 text-xs ml-2" id="icon-<?= $weekKey ?>"><i class="fa-solid fa-chevron-down"></i></span>
                            </div>
                        </div>

                        <div id="details-<?= $weekKey ?>" class="hidden border-t border-slate-200/60 bg-white p-3 space-y-2">
                            <?php foreach ($weekData['records'] as $record): 
                                $badgeClass = $record['status'] === 'present' 
                                    ? 'bg-emerald-100 text-emerald-800 border-emerald-200' 
                                    : ($record['status'] === 'absent' ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-amber-100 text-amber-800 border-amber-200');
                            ?>
                                <div class="flex items-center justify-between p-2.5 rounded-lg border border-slate-100 bg-slate-50/50 text-xs">
                                    <div>
                                        <p class="font-bold text-slate-800">
                                            <i class="fa-regular fa-calendar text-slate-400 mr-1"></i><?= htmlspecialchars($record['date']) ?>
                                            <span class="text-slate-400 font-normal">| <?= htmlspecialchars($record['time']) ?></span>
                                        </p>
                                        <?php if (!empty($record['reason'])): ?>
                                            <p class="text-[10px] text-slate-500 mt-0.5">Note: <?= htmlspecialchars($record['reason']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-[9px] font-extrabold uppercase px-2.5 py-0.5 rounded-full border <?= $badgeClass ?>">
                                        <?= htmlspecialchars($record['status']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>

    <!-- FOOTER -->
    <footer class="bg-white rounded-xl border border-slate-200/80 px-4 py-2 text-center text-[10px] text-slate-400 shrink-0 mt-3">
        Parent Student Performance Portal • <?= date('Y') ?>
    </footer>

    <!-- CHAT WIDGET -->
    <div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: system-ui, -apple-system, sans-serif;">
        <div id="chatToast" onclick="openChatAndResetBadge()" style="display: none; align-items: center; gap: 12px; position: absolute; bottom: 75px; right: 0; width: 280px; background: #ffffff; padding: 12px 14px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); border: 1px solid #e5e7eb; cursor: pointer; transition: all 0.3s ease; z-index: 100000;">
            <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 1px solid #e5e7eb;">
                <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <div style="flex: 1; overflow: hidden;">
                <div id="toastSender" style="font-weight: 700; font-size: 13px; color: #1f2937; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Sender</div>
                <div id="toastMessage" style="font-size: 12px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">Message...</div>
            </div>
        </div>

        <div style="position: relative; display: inline-block;">
            <span id="unreadBadge" style="display: none; position: absolute; top: -6px; right: -6px; background: #ef4444; color: #ffffff; font-size: 12px; font-weight: 800; border-radius: 999px; padding: 0 6px; min-width: 22px; height: 22px; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 3px 8px rgba(0,0,0,0.3); z-index: 100001; pointer-events: none;">0</span>
            <button id="openChatBtn" onclick="openChatAndResetBadge()" style="position: relative; background: #ffffff; border: 2px solid #e5e7eb; border-radius: 50%; width: 60px; height: 60px; box-shadow: 0 8px 20px rgba(0,0,0,0.2); cursor: pointer; display: flex; items-center; justify-content: center; transition: transform 0.2s ease; outline: none; z-index: 99999; overflow: hidden; padding: 0;" onmouseover="this.style.transform='scale(1.08)'" onmouseout="this.style.transform='scale(1)'">
                <img src="/nyacyina/logo.jpg" alt="Chat" style="width: 100%; height: 100%; object-fit: cover;">
            </button>
        </div>
    </div>

    <!-- JAVASCRIPT -->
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

        function toggleWeek(weekKey) {
            const details = document.getElementById('details-' + weekKey);
            const icon = document.getElementById('icon-' + weekKey);

            if (details.classList.contains('hidden')) {
                details.classList.remove('hidden');
                icon.innerHTML = '<i class="fa-solid fa-chevron-up"></i>';
            } else {
                details.classList.add('hidden');
                icon.innerHTML = '<i class="fa-solid fa-chevron-down"></i>';
            }
        }

        let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0');
        let toastTimer = null;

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
                    }

                    if (latestId > notificationLastId) {
                        notificationLastId = latestId;
                        localStorage.setItem('chat_notification_last_id', latestId);
                    }
                })
                .catch(() => {});
        }

        function showToastNotification(msg) {
            const toast = document.getElementById('chatToast');
            const toastSender = document.getElementById('toastSender');
            const toastMessage = document.getElementById('toastMessage');

            if (!toast || !toastSender || !toastMessage) return;

            toastSender.innerText = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
            toastMessage.innerText = msg.message || 'New notification received';
            toast.style.display = 'flex';

            if (toastTimer) clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toast.style.display = 'none';
            }, 4000);
        }

        checkChatNotifications();
        setInterval(checkChatNotifications, 5000);
    </script>
</body>
</html>
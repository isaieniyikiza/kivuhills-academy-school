<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

require_once '../db.php';

$studentId   = $_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';

// Fetch Fresh Student Info & Profile Photo Path
$fallbackAvatar = 'https://ui-avatars.com/api/?name=' . urlencode($studentName) . '&background=3b82f6&color=ffffff&bold=true&size=128';
$profileImage   = $fallbackAvatar;

try {
    $stmt = $pdo->prepare("SELECT student_name, photo FROM students WHERE id = ?");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($student) {
        if (!empty($student['student_name'])) {
            $studentName = $student['student_name'];
        }

        if (!empty($student['photo'])) {
            $photoPath = trim($student['photo']);
            $filename  = basename($photoPath);

            // Server path verification
            $serverPath = $_SERVER['DOCUMENT_ROOT'] . '/nyacyina/admin/uploads/students/' . $filename;

            if (file_exists($serverPath)) {
                // Cache-busting parameter ensures immediate image updates
                $profileImage = '/nyacyina/admin/uploads/students/' . $filename . '?v=' . filemtime($serverPath);
            } elseif (filter_var($photoPath, FILTER_VALIDATE_URL)) {
                $profileImage = $photoPath;
            }
        }
    }
} catch (PDOException $e) {}

// Fetch unread notification count
$unread_count = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'student' AND is_read = 0");
    $stmt->execute([$studentId]);
    $unread_count = (int)$stmt->fetchColumn();
} catch (PDOException $e) {}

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

            if (strcasecmp(trim($recordStudentName), trim($studentName)) === 0) {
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>My Attendance · KIVUHILLS ACADEMY</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            background-color: #0f172a;
            background-image: 
                radial-gradient(at 0% 0%, rgba(16, 185, 129, 0.12) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(37, 99, 235, 0.12) 0px, transparent 50%);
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
        .bottom-nav {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .nav-item { transition: all 0.2s ease; }
        .nav-item.active { color: #34d399; }
        .nav-item.active i {
            transform: translateY(-2px);
            filter: drop-shadow(0 4px 8px rgba(52, 211, 153, 0.5));
        }
    </style>
</head>
<body class="p-4 sm:p-6 pb-28">

<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header with Profile Photo -->
    <header class="glass-card p-5 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="relative">
                <img 
                    src="<?= htmlspecialchars($profileImage) ?>" 
                    alt="Profile Photo" 
                    onerror="this.onerror=null; this.src='<?= $fallbackAvatar ?>';" 
                    class="w-11 h-11 rounded-xl object-cover border border-blue-500/30 shadow-md ring-2 ring-blue-500/20"
                >
                <span class="absolute -bottom-1 -right-1 w-3.5 h-3.5 bg-emerald-500 border-2 border-slate-900 rounded-full"></span>
            </div>
            <div>
                <h1 class="text-base font-extrabold text-slate-100">My Weekly Attendance</h1>
                <p class="text-xs text-slate-400"><?= htmlspecialchars($studentName) ?></p>
            </div>
        </div>
        <a href="student_dashboard.php" class="p-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left"></i> Home
        </a>
    </header>

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="glass-card p-4">
            <span class="text-[10px] font-bold text-slate-400 uppercase">Rate</span>
            <p class="text-2xl font-extrabold text-blue-400 mt-1"><?= $attendancePercentage ?>%</p>
        </div>
        <div class="glass-card p-4">
            <span class="text-[10px] font-bold text-slate-400 uppercase">Present</span>
            <p class="text-2xl font-extrabold text-emerald-400 mt-1"><?= $presentCount ?></p>
        </div>
        <div class="glass-card p-4">
            <span class="text-[10px] font-bold text-slate-400 uppercase">Absent</span>
            <p class="text-2xl font-extrabold text-rose-400 mt-1"><?= $absentCount ?></p>
        </div>
        <div class="glass-card p-4">
            <span class="text-[10px] font-bold text-slate-400 uppercase">Late / Other</span>
            <p class="text-2xl font-extrabold text-amber-400 mt-1"><?= $lateCount ?></p>
        </div>
    </div>

    <!-- Weekly Attendance List -->
    <div class="space-y-3">
        <h2 class="text-xs font-extrabold text-slate-200 uppercase tracking-wider">Attendance by Week</h2>

        <?php if (empty($weeklyAttendance)): ?>
            <div class="glass-card p-8 text-center text-slate-400 text-xs font-medium">
                No attendance logs recorded.
            </div>
        <?php else: ?>
            <?php foreach ($weeklyAttendance as $weekKey => $weekData): ?>
                <div class="glass-card overflow-hidden">
                    <div onclick="toggleWeek('<?= $weekKey ?>')" class="p-4 cursor-pointer hover:bg-slate-800/50 transition flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center font-bold text-sm border border-blue-500/20">
                                <i class="fa-solid fa-calendar-week"></i>
                            </div>
                            <div>
                                <h3 class="text-xs font-extrabold text-slate-200"><?= htmlspecialchars($weekData['week_label']) ?></h3>
                                <p class="text-[10px] text-slate-400"><?= $weekData['total'] ?> Sessions Recorded</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 text-[11px] font-bold">
                            <span class="bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 px-2.5 py-1 rounded-lg"><i class="fa-solid fa-check mr-1"></i><?= $weekData['present'] ?></span>
                            <span class="bg-rose-500/10 text-rose-400 border border-rose-500/20 px-2.5 py-1 rounded-lg"><i class="fa-solid fa-xmark mr-1"></i><?= $weekData['absent'] ?></span>
                            <?php if ($weekData['late'] > 0): ?>
                                <span class="bg-amber-500/10 text-amber-400 border border-amber-500/20 px-2.5 py-1 rounded-lg"><i class="fa-solid fa-clock mr-1"></i><?= $weekData['late'] ?></span>
                            <?php endif; ?>
                            <span class="text-slate-400 ml-2" id="icon-<?= $weekKey ?>"><i class="fa-solid fa-chevron-down"></i></span>
                        </div>
                    </div>

                    <div id="details-<?= $weekKey ?>" class="hidden border-t border-slate-700/40 bg-slate-900/40 p-4 space-y-2">
                        <?php foreach ($weekData['records'] as $record): 
                            $statusColor = $record['status'] === 'present' 
                                ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' 
                                : ($record['status'] === 'absent' ? 'bg-rose-500/10 text-rose-400 border-rose-500/20' : 'bg-amber-500/10 text-amber-400 border-amber-500/20');
                        ?>
                            <div class="p-3 rounded-xl bg-slate-800/50 border border-slate-700/40 flex justify-between items-center">
                                <div>
                                    <p class="text-xs font-bold text-slate-200">
                                        <i class="fa-regular fa-calendar text-slate-400 mr-1.5"></i><?= htmlspecialchars($record['date']) ?>
                                        <span class="text-slate-400 font-normal">| <?= htmlspecialchars($record['time']) ?></span>
                                    </p>
                                    <?php if (!empty($record['reason'])): ?>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Reason: <?= htmlspecialchars($record['reason']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <span class="text-[10px] font-extrabold uppercase px-3 py-1 rounded-full border <?= $statusColor ?>">
                                    <?= htmlspecialchars($record['status']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

<!-- Bottom Navigation Dock -->
<div class="fixed bottom-4 inset-x-0 z-40 flex justify-center px-4 no-print">
    <nav class="bottom-nav rounded-2xl p-2 max-w-md w-full flex items-center justify-around shadow-2xl">
        <a href="student_dashboard.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-chart-pie text-lg"></i>
            <span class="text-[10px] font-bold">Home</span>
        </a>
        
        <a href="student_marks.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-graduation-cap text-lg"></i>
            <span class="text-[10px] font-bold">Marks</span>
        </a>

        <a href="student_assessment.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-file-pen text-lg"></i>
            <span class="text-[10px] font-bold">Tests</span>
        </a>

        <a href="student_finance.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-wallet text-lg"></i>
            <span class="text-[10px] font-bold">Finance</span>
        </a>

        <a href="student_attendance.php" class="nav-item !text-blue-500 hover:!text-blue-400 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-blue-500/10 transition">
            <i class="fa-solid fa-calendar-check text-lg"></i>
            <span class="text-[10px] font-bold">Attendance</span>
        </a>

        <a href="student_dashboard.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition relative">
            <i class="fa-solid fa-bell text-lg"></i>
            <span class="text-[10px] font-bold">Alerts</span>
            <?php if ($unread_count > 0): ?>
                <span class="absolute top-1 right-3 bg-rose-500 rounded-full w-2 h-2 ring-2 ring-slate-900"></span>
            <?php endif; ?>
        </a>
    </nav>
</div>

<!-- Floating Notification & Chat Widget -->
<div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: system-ui, -apple-system, sans-serif;">
    <div id="chatToast" 
         onclick="openChatAndResetBadge()"
         style="display: none; align-items: center; gap: 12px; position: absolute; bottom: 75px; right: 0; width: 280px; background: #ffffff; padding: 12px 14px; border-radius: 12px; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15); border: 1px solid #e5e7eb; cursor: pointer; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); animation: toastSlideUp 0.3s ease-out; z-index: 100000;">
        <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 1px solid #e5e7eb;">
            <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div style="flex: 1; overflow: hidden;">
            <div id="toastSender" style="font-weight: 700; font-size: 13px; color: #1f2937; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Sender</div>
            <div id="toastMessage" style="font-size: 12px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">Message preview...</div>
        </div>
    </div>

    <div style="position: relative; display: inline-block;">
        <span id="unreadBadge" style="display: none; position: absolute; top: -6px; right: -6px; background: #ef4444; color: #ffffff; font-size: 12px; font-weight: 800; border-radius: 999px; padding: 0 6px; min-width: 22px; height: 22px; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 3px 8px rgba(0,0,0,0.3); z-index: 100001; pointer-events: none;">0</span>
        <button id="openChatBtn" onclick="openChatAndResetBadge()" style="position: relative; background: #ffffff; border: 2px solid #e5e7eb; border-radius: 50%; width: 60px; height: 60px; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2); cursor: pointer; display: flex; align-items: center; justify-content: center; transition: transform 0.2s ease; outline: none; z-index: 99999; overflow: hidden; padding: 0;" onmouseover="this.style.transform='scale(1.08)'" onmouseout="this.style.transform='scale(1)'">
            <img src="/nyacyina/logo.jpg" alt="Chat" style="width: 100%; height: 100%; object-fit: cover;">
        </button>
    </div>
</div>

<script>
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
        if (badge) { badge.innerText = '0'; badge.style.display = 'none'; }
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
                    if (msgId > latestId) latestId = msgId;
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
            .catch(error => console.log('Notification fetch error:', error));
    }

    function showToastNotification(msg) {
        const toast = document.getElementById('chatToast');
        const toastSender = document.getElementById('toastSender');
        const toastMessage = document.getElementById('toastMessage');
        if (!toast || !toastSender || !toastMessage) return;

        toastSender.innerText = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
        toastMessage.innerText = msg.message || (msg.media_type ? `Sent a ${msg.media_type}` : 'New notification received');
        toast.style.display = 'flex';

        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.style.display = 'none'; }, 4000);
    }

    checkChatNotifications();
    setInterval(checkChatNotifications, 5000);
</script>
</body>
</html>
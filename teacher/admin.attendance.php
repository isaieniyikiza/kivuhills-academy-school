<?php
// ============================================================
// START SESSION & AUTHENTICATION
// ============================================================
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Ensure unlock list exists in session
if (!isset($_SESSION['unlocked_sessions'])) {
    $_SESSION['unlocked_sessions'] = [];
}

// Database connection
require_once '../db.php';

// Create attendance directory if missing
$attendanceDir = __DIR__ . '/attendance';
if (!file_exists($attendanceDir)) {
    mkdir($attendanceDir, 0777, true);
}

// ============================================================
// AJAX HANDLERS
// ============================================================
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    // ------------------------------------------
    // GET SESSIONS (list all CSV files)
    // ------------------------------------------
    if ($action === 'get_sessions') {
        $sessions = [];
        if (file_exists($attendanceDir)) {
            $files = glob($attendanceDir . '/*.csv');
            foreach ($files as $file) {
                $csvData = array_map('str_getcsv', file($file));
                if (count($csvData) > 1) {
                    $headers = array_shift($csvData);
                    $records = [];
                    foreach ($csvData as $row) {
                        if (count($row) === count($headers)) {
                            $records[] = array_combine($headers, $row);
                        }
                    }
                    $filename = basename($file);
                    $parts = explode('_', $filename);
                    $class_name = isset($parts[1]) ? str_replace('_', ' ', $parts[1]) : 'Unknown';
                    $date = isset($parts[2]) ? $parts[2] : '';
                    $time = isset($parts[3]) ? str_replace('-', ':', str_replace('.csv', '', $parts[3])) : '';
                    $teacher = isset($records[0]['Teacher']) ? $records[0]['Teacher'] : 'Teacher';

                    // Fetch student photos
                    $class_id = null;
                    $stmt = $pdo->prepare("SELECT id FROM classes WHERE class_name = ?");
                    $stmt->execute([$class_name]);
                    $classRow = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($classRow) {
                        $class_id = $classRow['id'];
                    }

                    foreach ($records as &$record) {
                        $record['photo'] = null;
                        if ($class_id && isset($record['Student Name'])) {
                            $stmt2 = $pdo->prepare("SELECT photo FROM students WHERE student_name = ? AND class_id = ? LIMIT 1");
                            $stmt2->execute([$record['Student Name'], $class_id]);
                            $student = $stmt2->fetch(PDO::FETCH_ASSOC);
                            if ($student && !empty($student['photo'])) {
                                $record['photo'] = '/nyacyina/admin/' . $student['photo'];
                            }
                        }
                    }
                    unset($record);

                    $unlocked = in_array($filename, $_SESSION['unlocked_sessions']);

                    $sessions[] = [
                        'id'          => crc32($filename),
                        'class_name'  => $class_name,
                        'date'        => $date,
                        'time'        => $time,
                        'teacher'     => $teacher,
                        'filename'    => $filename,
                        'records'     => $records,
                        'created_at'  => date('Y-m-d H:i:s', filemtime($file)),
                        'unlocked'    => $unlocked
                    ];
                }
            }
            usort($sessions, function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });
        }
        echo json_encode(['success' => true, 'sessions' => $sessions]);
        exit;
    }

    // ------------------------------------------
    // UNLOCK SESSION
    // ------------------------------------------
    if ($action === 'unlock_session') {
        $filename = $_POST['filename'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!$filename || !$password) {
            echo json_encode(['success' => false, 'message' => 'Missing filename or password.']);
            exit;
        }

        $adminId = $_SESSION['admin_id'];
        $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$admin) {
            echo json_encode(['success' => false, 'message' => 'Admin not found.']);
            exit;
        }

        if (password_verify($password, $admin['password'])) {
            if (!in_array($filename, $_SESSION['unlocked_sessions'])) {
                $_SESSION['unlocked_sessions'][] = $filename;
            }
            echo json_encode(['success' => true, 'message' => 'Session unlocked successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Incorrect password.']);
        }
        exit;
    }

    // ------------------------------------------
    // LOCK SESSION
    // ------------------------------------------
    if ($action === 'lock_session') {
        $filename = $_POST['filename'] ?? '';
        if (($key = array_search($filename, $_SESSION['unlocked_sessions'])) !== false) {
            unset($_SESSION['unlocked_sessions'][$key]);
            $_SESSION['unlocked_sessions'] = array_values($_SESSION['unlocked_sessions']);
        }
        echo json_encode(['success' => true, 'message' => 'Session locked successfully.']);
        exit;
    }

    // ------------------------------------------
    // UPDATE ATTENDANCE RECORD
    // ------------------------------------------
    if ($action === 'update_record') {
        $filename = $_POST['filename'] ?? '';
        $studentIndex = $_POST['studentIndex'] ?? '';
        $newStatus = $_POST['status'] ?? '';
        $newReason = $_POST['reason'] ?? '';

        if (!$filename || $studentIndex === '' || !$newStatus) {
            echo json_encode(['success' => false, 'message' => 'Missing parameters.']);
            exit;
        }

        $filePath = $attendanceDir . '/' . $filename;
        if (!file_exists($filePath)) {
            echo json_encode(['success' => false, 'message' => 'Session file not found.']);
            exit;
        }

        $isUnlocked = in_array($filename, $_SESSION['unlocked_sessions']);
        if (!$isUnlocked) {
            echo json_encode(['success' => false, 'message' => 'Session is locked. Unlock it first.']);
            exit;
        }

        $rows = array_map('str_getcsv', file($filePath));
        if (count($rows) < 2) {
            echo json_encode(['success' => false, 'message' => 'Invalid CSV format.']);
            exit;
        }
        $headers = array_shift($rows);
        $index = (int)$studentIndex;
        if ($index < 0 || $index >= count($rows)) {
            echo json_encode(['success' => false, 'message' => 'Student index out of range.']);
            exit;
        }

        $rows[$index][array_search('Status', $headers)] = $newStatus;
        if ($newReason !== '') {
            $reasonIdx = array_search('Reason', $headers);
            if ($reasonIdx !== false) {
                $rows[$index][$reasonIdx] = $newReason;
            }
        }

        $fp = fopen($filePath, 'w');
        fputcsv($fp, $headers);
        foreach ($rows as $row) {
            fputcsv($fp, $row);
        }
        fclose($fp);

        echo json_encode(['success' => true, 'message' => 'Record updated successfully.']);
        exit;
    }

    // ------------------------------------------
    // DELETE SESSION
    // ------------------------------------------
    if ($action === 'delete_session') {
        $filename = $_POST['filename'] ?? '';
        if (!$filename) {
            echo json_encode(['success' => false, 'message' => 'Filename missing.']);
            exit;
        }
        $filePath = $attendanceDir . '/' . $filename;
        if (!file_exists($filePath)) {
            echo json_encode(['success' => false, 'message' => 'File not found.']);
            exit;
        }

        $isUnlocked = in_array($filename, $_SESSION['unlocked_sessions']);
        if (!$isUnlocked) {
            echo json_encode(['success' => false, 'message' => 'Session is locked. Unlock it first.']);
            exit;
        }

        if (unlink($filePath)) {
            echo json_encode(['success' => true, 'message' => 'Session deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Could not delete file.']);
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin · Attendance Management</title>
    <!-- Tailwind + FontAwesome + Chart.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body {
            background: #e9eff5;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.70);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 1.5rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.06);
        }
        .history-card {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255,255,255,0.7);
            border-radius: 1rem;
            padding: 1rem;
            transition: all 0.2s ease;
            cursor: default;
        }
        .history-card:hover {
            background: rgba(255,255,255,0.9);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.05);
        }
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.35);
            backdrop-filter: blur(6px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }
        .modal-overlay.open {
            opacity: 1;
            pointer-events: auto;
        }
        .modal-box {
            background: rgba(255,255,255,0.96);
            border-radius: 1.5rem;
            max-width: 820px;
            width: 94%;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        .modal-box.wide {
            max-width: 1100px;
        }
        .modal-header {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(0,0,0,0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-body {
            padding: 1.25rem 1.5rem;
            overflow-y: auto;
            flex: 1;
        }
        .badge-locked {
            background: rgba(100, 116, 139, 0.12);
            color: #475569;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 9999px;
        }
        .badge-unlocked {
            background: rgba(59, 130, 246, 0.15);
            color: #2563eb;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 9999px;
        }
        .btn-icon {
            transition: all 0.15s ease;
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            border: none;
            background: transparent;
            cursor: pointer;
            color: #64748b;
        }
        .btn-icon:hover {
            background: rgba(0,0,0,0.04);
        }
        .btn-icon.danger:hover {
            background: #fee2e2;
            color: #b91c1c;
        }
        .btn-icon.edit:hover {
            background: #dbeafe;
            color: #1d4ed8;
        }
        .status-select {
            border: 1px solid #e2e8f0;
            border-radius: 0.5rem;
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            background: white;
        }
        .status-select:focus {
            outline: none;
            border-color: #3b82f6;
            ring: 2px solid #3b82f6;
        }
        .student-avatar {
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            object-fit: cover;
            border: 2px solid #e2e8f0;
            flex-shrink: 0;
        }
        .chart-container {
            position: relative;
            height: 200px;
            width: 100%;
        }
        .stat-card {
            background: linear-gradient(135deg, rgba(255,255,255,0.7), rgba(255,255,255,0.3));
            backdrop-filter: blur(8px);
            border-radius: 1rem;
            padding: 1rem;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.7);
            box-shadow: 0 4px 12px rgba(0,0,0,0.02);
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        .gradient-text {
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .btn-analytics {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            border: none;
            padding: 0.4rem 0.8rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 600;
            transition: all 0.2s;
            cursor: pointer;
        }
        .btn-analytics:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4);
        }
        .btn-analytics-sm {
            padding: 0.2rem 0.6rem;
            font-size: 0.6rem;
        }
        .gender-badge {
            display: inline-block;
            padding: 0.15rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .gender-male { background: #dbeafe; color: #1d4ed8; }
        .gender-female { background: #fce7f3; color: #be185d; }
        .status-present { background: #d1fae5; color: #065f46; }
        .status-absent { background: #fee2e2; color: #991b1b; }
        .status-late { background: #fef3c7; color: #92400e; }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body onload="loadSessions()">

<div class="w-full max-w-[1440px] p-4 h-screen flex flex-col gap-4">
    <!-- Header -->
    <header class="glass-card p-4 flex justify-between items-center flex-wrap gap-2">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">
                <i class="fa-solid fa-clipboard-list mr-2 text-blue-600"></i>Attendance Manager
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                <?php
                $adminName = $_SESSION['admin_name'] ?? 'Admin';
                echo htmlspecialchars($adminName) . ' · Full control over all attendance';
                ?>
            </p>
        </div>
        <div class="flex items-center gap-3 flex-wrap">
            <button onclick="openAnalytics()" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition flex items-center gap-2 shadow-md hover:shadow-lg">
                <i class="fa-solid fa-chart-pie"></i> Analytics
            </button>
            <a href="/nyacyina/admin/dashboard.php" class="bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold px-4 py-2 rounded-xl transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Dashboard
            </a>
            <a href="logout.php" class="text-slate-500 hover:text-slate-800 text-sm font-medium">
                <i class="fa-solid fa-sign-out-alt mr-1"></i> Logout
            </a>
        </div>
    </header>

    <!-- Sessions Grid -->
    <div class="glass-card p-4 flex-1 overflow-y-auto">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="sessionsGrid">
            <!-- Rendered by JS -->
        </div>
    </div>
</div>

<!-- ========== DETAIL MODAL (View/Edit) ========== -->
<div id="detailModal" class="modal-overlay" onclick="if(event.target===this) closeDetailModal()">
    <div class="modal-box">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-slate-800" id="detailModalTitle">Attendance Details</h3>
            <button onclick="closeDetailModal()" class="text-slate-400 hover:text-slate-700 text-2xl">&times;</button>
        </div>
        <div class="modal-body" id="detailModalBody"></div>
    </div>
</div>

<!-- ========== DELETE CONFIRMATION ========== -->
<div id="deleteModal" class="modal-overlay" onclick="if(event.target===this) closeDeleteModal()">
    <div class="modal-box max-w-md">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-rose-700"><i class="fa-solid fa-triangle-exclamation mr-2"></i>Confirm Deletion</h3>
            <button onclick="closeDeleteModal()" class="text-slate-400 hover:text-slate-700 text-2xl">&times;</button>
        </div>
        <div class="modal-body">
            <p class="text-slate-600">Are you sure you want to permanently delete this attendance session?</p>
            <p class="text-xs text-slate-400 mt-1">This action cannot be undone.</p>
            <div class="mt-4 flex justify-end gap-3">
                <button onclick="closeDeleteModal()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 rounded-lg text-sm font-medium">Cancel</button>
                <button id="confirmDeleteBtn" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-sm font-medium">Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- ========== UNLOCK PASSWORD MODAL ========== -->
<div id="unlockModal" class="modal-overlay" onclick="if(event.target===this) closeUnlockModal()">
    <div class="modal-box max-w-md">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-blue-700"><i class="fa-solid fa-unlock mr-2"></i>Unlock Attendance</h3>
            <button onclick="closeUnlockModal()" class="text-slate-400 hover:text-slate-700 text-2xl">&times;</button>
        </div>
        <div class="modal-body">
            <p class="text-slate-600 text-sm">Enter your admin password to unlock this attendance for <strong>10 seconds</strong>.</p>
            <div class="mt-3">
                <label class="block text-xs font-medium text-slate-500">Password</label>
                <input type="password" id="unlockPassword" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400" placeholder="Your password" />
            </div>
            <div id="unlockError" class="text-rose-600 text-xs mt-2 hidden"></div>
            <div class="mt-4 flex justify-end gap-3">
                <button onclick="closeUnlockModal()" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 rounded-lg text-sm font-medium">Cancel</button>
                <button id="confirmUnlockBtn" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium">Unlock</button>
            </div>
        </div>
    </div>
</div>

<!-- ========== MAIN ANALYTICS MODAL ========== -->
<div id="analyticsModal" class="modal-overlay" onclick="if(event.target===this) closeAnalytics()">
    <div class="modal-box wide">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-slate-800">
                <i class="fa-solid fa-chart-pie mr-2 text-indigo-600"></i>Attendance Analytics
            </h3>
            <button onclick="closeAnalytics()" class="text-slate-400 hover:text-slate-700 text-2xl">&times;</button>
        </div>
        <div class="modal-body" id="analyticsBody">
            <div id="analyticsContent">
                <!-- Stats summary -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6" id="statsCards"></div>
                <!-- Charts -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h4 class="text-sm font-semibold text-slate-600 mb-2">Overall Status Distribution</h4>
                        <div class="chart-container"><canvas id="overallPieChart"></canvas></div>
                    </div>
                    <div>
                        <h4 class="text-sm font-semibold text-slate-600 mb-2">Present vs Absent per Class</h4>
                        <div class="chart-container"><canvas id="classBarChart"></canvas></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========== SESSION ANALYTICS MODAL ========== -->
<div id="sessionAnalyticsModal" class="modal-overlay" onclick="if(event.target===this) closeSessionAnalytics()">
    <div class="modal-box wide">
        <div class="modal-header">
            <h3 class="text-lg font-bold text-slate-800" id="sessionAnalyticsTitle">
                <i class="fa-solid fa-chart-simple mr-2 text-indigo-600"></i>Attendance Analysis
            </h3>
            <button onclick="closeSessionAnalytics()" class="text-slate-400 hover:text-slate-700 text-2xl">&times;</button>
        </div>
        <div class="modal-body" id="sessionAnalyticsBody">
            <!-- Dynamic content -->
        </div>
    </div>
</div>

<script>
// --------------------------------------------------------------
// GLOBALS
// --------------------------------------------------------------
let allSessions = [];
let currentEditingSessionId = null;
let deleteTargetFilename = null;
let unlockTargetFilename = null;
let unlockTimers = {};
let overallChart = null, classChart = null;
let sessionPieChart = null, sessionGenderChart = null;

// --------------------------------------------------------------
// LOAD SESSIONS
// --------------------------------------------------------------
function loadSessions() {
    fetch(window.location.pathname + '?action=get_sessions')
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                allSessions = data.sessions;
                renderSessions();
            } else {
                showToast('Failed to load attendance.', 'error');
            }
        })
        .catch(() => showToast('Network error.', 'error'));
}

// ------------------------------------------
// UNLOCK TIMER – 10 seconds
// ------------------------------------------
function startUnlockTimer(filename, remainingSeconds = 10) {
    if (unlockTimers[filename]) {
        clearInterval(unlockTimers[filename]);
    }
    unlockTimers[filename] = setInterval(() => {
        remainingSeconds--;
        const timerElement = document.getElementById(`timer-${filename}`);
        if (timerElement) {
            timerElement.textContent = ` (${remainingSeconds}s)`;
        }
        if (remainingSeconds <= 0) {
            clearInterval(unlockTimers[filename]);
            lockSession(filename);
        }
    }, 1000);
}

function lockSession(filename) {
    const formData = new FormData();
    formData.append('filename', filename);
    fetch(window.location.pathname + '?action=lock_session', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        showToast('Unlock period expired. Attendance locked.', 'info');
        loadSessions();
    })
    .catch(() => showToast('Failed to lock automatically.', 'error'));
}

// --------------------------------------------------------------
// RENDER SESSIONS
// --------------------------------------------------------------
function renderSessions() {
    const grid = document.getElementById('sessionsGrid');
    grid.innerHTML = '';
    if (allSessions.length === 0) {
        grid.innerHTML = `<div class="col-span-full text-center py-12 text-slate-400 font-medium">No attendance sessions found.</div>`;
        return;
    }
    allSessions.forEach(session => {
        const isEditable = session.unlocked;
        let badgeHtml = '';
        if (session.unlocked) {
            badgeHtml = `<span class="badge-unlocked"><i class="fa-solid fa-unlock mr-1"></i>Unlocked<span id="timer-${session.filename}"></span></span>`;
            startUnlockTimer(session.filename, 10);
        } else {
            badgeHtml = `<span class="badge-locked"><i class="fa-solid fa-lock mr-1"></i>Locked</span>`;
        }
        const card = document.createElement('div');
        card.className = 'history-card';
        card.innerHTML = `
            <div class="flex justify-between items-start">
                <div>
                    <div class="font-bold text-slate-800 text-lg">${session.class_name}</div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        <i class="fa-regular fa-calendar mr-1"></i>${session.date} · <i class="fa-regular fa-clock mr-1"></i>${session.time}
                    </div>
                    <div class="text-xs text-slate-400 mt-1">Teacher: ${session.teacher}</div>
                </div>
                <div class="flex items-center gap-2">${badgeHtml}</div>
            </div>
            <div class="flex justify-between items-center mt-3 pt-3 border-t border-slate-200/60">
                <span class="text-sm font-semibold text-slate-600">${session.records.length} students</span>
                <div class="flex gap-2 flex-wrap">
                    <button onclick="openDetailModal('${session.id}')" class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                        <i class="fa-regular fa-eye mr-1"></i> View
                    </button>
                    ${isEditable ? `
                        <button onclick="openDetailModal('${session.id}')" class="text-emerald-600 hover:text-emerald-800 text-sm font-medium">
                            <i class="fa-regular fa-pen-to-square mr-1"></i> Edit
                        </button>
                        <button onclick="confirmDelete('${session.filename}')" class="text-rose-500 hover:text-rose-700 text-sm font-medium">
                            <i class="fa-regular fa-trash-can mr-1"></i> Delete
                        </button>
                    ` : `
                        <button onclick="openUnlockModal('${session.filename}')" class="text-amber-600 hover:text-amber-800 text-sm font-medium">
                            <i class="fa-solid fa-unlock mr-1"></i> Unlock
                        </button>
                    `}
                    <button onclick="openSessionAnalytics('${session.id}')" class="btn-analytics btn-analytics-sm">
                        <i class="fa-solid fa-chart-simple mr-1"></i> Analyze
                    </button>
                </div>
            </div>
        `;
        grid.appendChild(card);
    });
}

// --------------------------------------------------------------
// UNLOCK MODAL
// --------------------------------------------------------------
function openUnlockModal(filename) {
    unlockTargetFilename = filename;
    document.getElementById('unlockPassword').value = '';
    document.getElementById('unlockError').classList.add('hidden');
    document.getElementById('unlockModal').classList.add('open');
    document.getElementById('confirmUnlockBtn').onclick = function() {
        const password = document.getElementById('unlockPassword').value;
        if (!password) {
            document.getElementById('unlockError').textContent = 'Please enter your password.';
            document.getElementById('unlockError').classList.remove('hidden');
            return;
        }
        unlockSession(unlockTargetFilename, password);
    };
}

function closeUnlockModal() {
    document.getElementById('unlockModal').classList.remove('open');
    unlockTargetFilename = null;
}

function unlockSession(filename, password) {
    const formData = new FormData();
    formData.append('filename', filename);
    formData.append('password', password);
    fetch(window.location.pathname + '?action=unlock_session', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeUnlockModal();
            showToast('Attendance unlocked for 10 seconds!', 'success');
            loadSessions();
            startUnlockTimer(filename, 10 );
        } else {
            document.getElementById('unlockError').textContent = data.message || 'Unlock failed.';
            document.getElementById('unlockError').classList.remove('hidden');
        }
    })
    .catch(() => {
        document.getElementById('unlockError').textContent = 'Network error.';
        document.getElementById('unlockError').classList.remove('hidden');
    });
}

// --------------------------------------------------------------
// DETAIL MODAL (View/Edit with photos)
// --------------------------------------------------------------
function openDetailModal(sessionId) {
    const session = allSessions.find(s => s.id == sessionId);
    if (!session) return;
    currentEditingSessionId = sessionId;
    document.getElementById('detailModalTitle').innerHTML = `
        ${session.class_name} · ${session.date} ${session.time}
        <span class="text-xs font-normal text-slate-400 ml-2">${session.records.length} records</span>
    `;
    const body = document.getElementById('detailModalBody');
    body.innerHTML = '';
    const isEditable = session.unlocked;
    session.records.forEach((record, index) => {
        const statusColor = record.Status === 'present' ? 'emerald' : (record.Status === 'absent' ? 'rose' : 'amber');
        const row = document.createElement('div');
        row.className = 'flex flex-wrap items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200/70 mb-2';
        const infoDiv = document.createElement('div');
        infoDiv.className = 'flex items-center gap-3 flex-1 min-w-[140px]';
        const img = document.createElement('img');
        img.className = 'student-avatar';
        if (record.photo) {
            img.src = record.photo;
            img.alt = record['Student Name'];
        } else {
            img.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="%2394a3b8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"%3E%3Cpath d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/%3E%3Ccircle cx="12" cy="7" r="4"/%3E%3C/svg%3E';
            img.alt = 'No photo';
        }
        infoDiv.appendChild(img);
        const nameDiv = document.createElement('div');
        nameDiv.innerHTML = `
            <div class="font-semibold text-slate-800 text-sm">${record['Student Name']}</div>
            <div class="text-xs text-slate-400">${record.Gender || 'N/A'}</div>
        `;
        infoDiv.appendChild(nameDiv);
        const controlsDiv = document.createElement('div');
        controlsDiv.className = 'flex items-center gap-3 flex-wrap mt-1 sm:mt-0';
        if (isEditable) {
            const statusSelect = document.createElement('select');
            statusSelect.className = 'status-select';
            ['present', 'absent', 'late'].forEach(opt => {
                const option = document.createElement('option');
                option.value = opt;
                option.textContent = opt.charAt(0).toUpperCase() + opt.slice(1);
                if (opt === record.Status) option.selected = true;
                statusSelect.appendChild(option);
            });
            const reasonInput = document.createElement('input');
            reasonInput.type = 'text';
            reasonInput.placeholder = 'Reason';
            reasonInput.value = record.Reason || '';
            reasonInput.className = 'border border-slate-200 rounded-lg px-2 py-1 text-xs w-28 focus:outline-none focus:ring-1 focus:ring-blue-400';
            const saveBtn = document.createElement('button');
            saveBtn.className = 'bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3 py-1 rounded-lg transition';
            saveBtn.textContent = 'Save';
            saveBtn.onclick = () => {
                const newStatus = statusSelect.value;
                const newReason = reasonInput.value;
                updateRecord(session.filename, index, newStatus, newReason);
            };
            controlsDiv.appendChild(statusSelect);
            controlsDiv.appendChild(reasonInput);
            controlsDiv.appendChild(saveBtn);
        } else {
            const statusBadge = document.createElement('span');
            statusBadge.className = `text-xs font-extrabold uppercase px-3 py-1 rounded-full bg-${statusColor}-50 text-${statusColor}-600`;
            statusBadge.textContent = record.Status || '—';
            controlsDiv.appendChild(statusBadge);
            if (record.Reason) {
                const reasonSpan = document.createElement('span');
                reasonSpan.className = 'text-xs text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full';
                reasonSpan.textContent = record.Reason;
                controlsDiv.appendChild(reasonSpan);
            }
        }
        row.appendChild(infoDiv);
        row.appendChild(controlsDiv);
        body.appendChild(row);
    });
    if (!isEditable) {
        const lockMsg = document.createElement('p');
        lockMsg.className = 'text-xs text-slate-400 text-center mt-4';
        lockMsg.innerHTML = '<i class="fa-solid fa-lock mr-1"></i> This attendance is locked. Click "Unlock" below to edit.';
        body.appendChild(lockMsg);
        const unlockBtn = document.createElement('button');
        unlockBtn.className = 'mt-2 w-full bg-amber-500 hover:bg-amber-600 text-white text-sm font-bold py-2 rounded-lg transition';
        unlockBtn.innerHTML = '<i class="fa-solid fa-unlock mr-1"></i> Unlock Attendance';
        unlockBtn.onclick = () => {
            closeDetailModal();
            openUnlockModal(session.filename);
        };
        body.appendChild(unlockBtn);
    }
    document.getElementById('detailModal').classList.add('open');
}

function closeDetailModal() {
    document.getElementById('detailModal').classList.remove('open');
    loadSessions();
}

// --------------------------------------------------------------
// UPDATE RECORD
// --------------------------------------------------------------
function updateRecord(filename, studentIndex, status, reason) {
    const formData = new FormData();
    formData.append('filename', filename);
    formData.append('studentIndex', studentIndex);
    formData.append('status', status);
    formData.append('reason', reason);
    fetch(window.location.pathname + '?action=update_record', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showToast('Record updated!', 'success');
            loadSessions();
            closeDetailModal();
            setTimeout(() => openDetailModal(currentEditingSessionId), 300);
        } else {
            showToast(data.message || 'Update failed.', 'error');
        }
    })
    .catch(() => showToast('Network error.', 'error'));
}

// --------------------------------------------------------------
// DELETE SESSION
// --------------------------------------------------------------
function confirmDelete(filename) {
    deleteTargetFilename = filename;
    document.getElementById('deleteModal').classList.add('open');
    document.getElementById('confirmDeleteBtn').onclick = function() {
        deleteSession(deleteTargetFilename);
    };
}
function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('open');
    deleteTargetFilename = null;
}
function deleteSession(filename) {
    const formData = new FormData();
    formData.append('filename', filename);
    fetch(window.location.pathname + '?action=delete_session', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        closeDeleteModal();
        if (data.success) {
            showToast('Attendance deleted.', 'success');
            loadSessions();
        } else {
            showToast(data.message || 'Deletion failed.', 'error');
        }
    })
    .catch(() => {
        closeDeleteModal();
        showToast('Network error.', 'error');
    });
}

// ==============================================================
// MAIN ANALYTICS
// ==============================================================
function openAnalytics() {
    document.getElementById('analyticsModal').classList.add('open');
    // Compute data
    const classStats = {};
    let totalPresent = 0, totalAbsent = 0, totalLate = 0;
    allSessions.forEach(session => {
        const className = session.class_name;
        if (!classStats[className]) {
            classStats[className] = { present: 0, absent: 0, late: 0, total: 0 };
        }
        session.records.forEach(record => {
            const status = record.Status ? record.Status.toLowerCase() : '';
            if (status === 'present') {
                classStats[className].present++;
                totalPresent++;
            } else if (status === 'absent') {
                classStats[className].absent++;
                totalAbsent++;
            } else if (status === 'late') {
                classStats[className].late++;
                totalLate++;
            }
            classStats[className].total++;
        });
    });
    let maxPresent = 0, minPresent = Infinity, maxClass = '', minClass = '';
    for (const [cls, stats] of Object.entries(classStats)) {
        if (stats.present > maxPresent) { maxPresent = stats.present; maxClass = cls; }
        if (stats.present < minPresent) { minPresent = stats.present; minClass = cls; }
    }
    if (minPresent === Infinity) { minPresent = 0; minClass = 'N/A'; }
    document.getElementById('statsCards').innerHTML = `
        <div class="stat-card">
            <div class="text-xs text-slate-400"><i class="fa-regular fa-star mr-1"></i>Most Present</div>
            <div class="text-lg font-bold text-slate-800">${maxClass || 'N/A'}</div>
            <div class="text-sm text-emerald-600">${maxPresent} present</div>
        </div>
        <div class="stat-card">
            <div class="text-xs text-slate-400"><i class="fa-regular fa-circle-exclamation mr-1"></i>Least Present</div>
            <div class="text-lg font-bold text-slate-800">${minClass}</div>
            <div class="text-sm text-rose-600">${minPresent} present</div>
        </div>
        <div class="stat-card">
            <div class="text-xs text-slate-400"><i class="fa-regular fa-calendar mr-1"></i>Total Attendance</div>
            <div class="text-lg font-bold text-slate-800">${allSessions.length}</div>
            <div class="text-sm text-slate-500">${Object.keys(classStats).length} classes</div>
        </div>
    `;
    setTimeout(() => renderMainCharts(classStats, totalPresent, totalAbsent, totalLate), 200);
}

function renderMainCharts(classStats, totalPresent, totalAbsent, totalLate) {
    if (overallChart) { overallChart.destroy(); overallChart = null; }
    if (classChart) { classChart.destroy(); classChart = null; }
    // Pie
    const ctxPie = document.getElementById('overallPieChart').getContext('2d');
    overallChart = new Chart(ctxPie, {
        type: 'pie',
        data: {
            labels: ['Present', 'Absent', 'Late'],
            datasets: [{
                data: [totalPresent, totalAbsent, totalLate],
                backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } }
            }
        }
    });
    // Bar: Present vs Absent per class
    const classes = Object.keys(classStats);
    const presentCounts = classes.map(cls => classStats[cls].present);
    const absentCounts = classes.map(cls => classStats[cls].absent);
    const ctxBar = document.getElementById('classBarChart').getContext('2d');
    classChart = new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: classes,
            datasets: [
                {
                    label: 'Present',
                    data: presentCounts,
                    backgroundColor: '#3b82f6',
                    borderRadius: 4,
                },
                {
                    label: 'Absent',
                    data: absentCounts,
                    backgroundColor: '#ef4444',
                    borderRadius: 4,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } }
            },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 10 } } },
                x: { ticks: { font: { size: 10 } } }
            }
        }
    });
}

function closeAnalytics() {
    document.getElementById('analyticsModal').classList.remove('open');
    if (overallChart) { overallChart.destroy(); overallChart = null; }
    if (classChart) { classChart.destroy(); classChart = null; }
}

// ==============================================================
// SESSION ANALYTICS (per session)
// ==============================================================
function openSessionAnalytics(sessionId) {
    const session = allSessions.find(s => s.id == sessionId);
    if (!session) return;
    document.getElementById('sessionAnalyticsTitle').innerHTML = `
        <i class="fa-solid fa-chart-simple mr-2 text-indigo-600"></i>
        ${session.class_name} · ${session.date} ${session.time}
        <span class="text-xs font-normal text-slate-400 ml-2">Teacher: ${session.teacher}</span>
    `;
    const body = document.getElementById('sessionAnalyticsBody');
    body.innerHTML = '';

    // Compute stats
    let total = session.records.length;
    let present = 0, absent = 0, late = 0;
    let malePresent = 0, maleAbsent = 0, maleLate = 0;
    let femalePresent = 0, femaleAbsent = 0, femaleLate = 0;

    session.records.forEach(record => {
        const status = record.Status ? record.Status.toLowerCase() : '';
        const gender = record.Gender ? record.Gender.toLowerCase() : 'unknown';
        if (status === 'present') {
            present++;
            if (gender === 'male') malePresent++;
            else if (gender === 'female') femalePresent++;
        } else if (status === 'absent') {
            absent++;
            if (gender === 'male') maleAbsent++;
            else if (gender === 'female') femaleAbsent++;
        } else if (status === 'late') {
            late++;
            if (gender === 'male') maleLate++;
            else if (gender === 'female') femaleLate++;
        }
    });

    // Summary cards
    const summaryDiv = document.createElement('div');
    summaryDiv.className = 'grid grid-cols-2 md:grid-cols-4 gap-3 mb-6';
    summaryDiv.innerHTML = `
        <div class="stat-card"><div class="text-xs text-slate-400">Total Students</div><div class="text-2xl font-bold text-slate-800">${total}</div></div>
        <div class="stat-card"><div class="text-xs text-slate-400">Present</div><div class="text-2xl font-bold text-emerald-600">${present}</div></div>
        <div class="stat-card"><div class="text-xs text-slate-400">Absent</div><div class="text-2xl font-bold text-rose-600">${absent}</div></div>
        <div class="stat-card"><div class="text-xs text-slate-400">Late</div><div class="text-2xl font-bold text-amber-600">${late}</div></div>
    `;
    body.appendChild(summaryDiv);

    // Charts row
    const chartsRow = document.createElement('div');
    chartsRow.className = 'grid grid-cols-1 md:grid-cols-2 gap-6';
    chartsRow.innerHTML = `
        <div><h4 class="text-sm font-semibold text-slate-600 mb-2">Overall Status</h4><div class="chart-container"><canvas id="sessionPieChart"></canvas></div></div>
        <div><h4 class="text-sm font-semibold text-slate-600 mb-2">Gender Breakdown</h4><div class="chart-container"><canvas id="sessionGenderChart"></canvas></div></div>
    `;
    body.appendChild(chartsRow);

    // Gender stats table (below charts)
    const genderTable = document.createElement('div');
    genderTable.className = 'mt-6 p-4 bg-slate-50 rounded-xl border border-slate-200';
    genderTable.innerHTML = `
        <h4 class="text-sm font-semibold text-slate-600 mb-2"><i class="fa-regular fa-venus-mars mr-2"></i>Gender Details</h4>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
            <div><span class="gender-badge gender-male">Male</span> <span class="text-sm">Present: ${malePresent} | Absent: ${maleAbsent} | Late: ${maleLate}</span></div>
            <div><span class="gender-badge gender-female">Female</span> <span class="text-sm">Present: ${femalePresent} | Absent: ${femaleAbsent} | Late: ${femaleLate}</span></div>
            <div><span class="text-xs text-slate-400">Total present: ${malePresent+femalePresent} (M: ${malePresent}, F: ${femalePresent})</span></div>
        </div>
    `;
    body.appendChild(genderTable);

    document.getElementById('sessionAnalyticsModal').classList.add('open');

    // Render charts after modal is visible
    setTimeout(() => {
        renderSessionCharts(present, absent, late, malePresent, maleAbsent, maleLate, femalePresent, femaleAbsent, femaleLate);
    }, 200);
}

function renderSessionCharts(present, absent, late, maleP, maleA, maleL, femaleP, femaleA, femaleL) {
    if (sessionPieChart) { sessionPieChart.destroy(); sessionPieChart = null; }
    if (sessionGenderChart) { sessionGenderChart.destroy(); sessionGenderChart = null; }

    // Pie: overall status
    const ctxPie = document.getElementById('sessionPieChart').getContext('2d');
    sessionPieChart = new Chart(ctxPie, {
        type: 'pie',
        data: {
            labels: ['Present', 'Absent', 'Late'],
            datasets: [{
                data: [present, absent, late],
                backgroundColor: ['#10b981', '#ef4444', '#f59e0b'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } } }
        }
    });

    // Gender doughnut: we show 6 segments: Present Male, Present Female, Absent Male, Absent Female, Late Male, Late Female
    const ctxGender = document.getElementById('sessionGenderChart').getContext('2d');
    sessionGenderChart = new Chart(ctxGender, {
        type: 'doughnut',
        data: {
            labels: ['Present Male', 'Present Female', 'Absent Male', 'Absent Female', 'Late Male', 'Late Female'],
            datasets: [{
                data: [maleP, femaleP, maleA, femaleA, maleL, femaleL],
                backgroundColor: ['#3b82f6', '#93c5fd', '#ef4444', '#fca5a5', '#f59e0b', '#fcd34d'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 9 } } }
            }
        }
    });
}

function closeSessionAnalytics() {
    document.getElementById('sessionAnalyticsModal').classList.remove('open');
    if (sessionPieChart) { sessionPieChart.destroy(); sessionPieChart = null; }
    if (sessionGenderChart) { sessionGenderChart.destroy(); sessionGenderChart = null; }
}

// --------------------------------------------------------------
// TOAST
// --------------------------------------------------------------
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `fixed bottom-4 right-4 px-5 py-3 rounded-xl shadow-lg text-sm font-bold text-white z-50 transition-all duration-300 ${
        type === 'success' ? 'bg-emerald-600' :
        type === 'error' ? 'bg-rose-600' :
        'bg-slate-700'
    }`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}
</script>

</body>
</html>
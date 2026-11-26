<?php
// ============================================================
// START OUTPUT BUFFERING & SESSION
// ============================================================
ob_start();
session_start();

// Check teacher authentication
if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

// Database connection
try {
    require_once '../db.php';
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get teacher info
try {
    $stmt = $pdo->prepare("SELECT id, full_name, username, profile_image FROM teachers WHERE id = ?");
    $stmt->execute([$_SESSION['teacher_id']]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($teacher) {
        $teacherId = $teacher['id'];
        $teacherName = htmlspecialchars($teacher['full_name']);
        $teacherUsername = htmlspecialchars($teacher['username']);
        $dbImage = trim($teacher['profile_image']);
        if (!empty($dbImage)) {
            $cleanPath = ltrim(str_replace('admin/', '', $dbImage), '/');
            $teacherImage = '../admin/' . $cleanPath;
            $serverPath = __DIR__ . '/../admin/' . $cleanPath;
            if (!file_exists($serverPath)) {
                $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=3b82f6&color=ffffff&size=128';
            }
        } else {
            $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=3b82f6&color=ffffff&size=128';
        }
    } else {
        $teacherId = null;
        $teacherName = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher');
        $teacherUsername = htmlspecialchars($_SESSION['teacher_username'] ?? 'teacher');
        $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=3b82f6&color=ffffff&size=128';
    }
} catch (Exception $e) {
    $teacherId = null;
    $teacherName = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher');
    $teacherUsername = htmlspecialchars($_SESSION['teacher_username'] ?? 'teacher');
    $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=3b82f6&color=ffffff&size=128';
}

// Create attendance directory if missing
$attendanceDir = __DIR__ . '/attendance';
if (!file_exists($attendanceDir)) {
    mkdir($attendanceDir, 0777, true);
}

// Fetch all classes from database
try {
    $stmt = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name ASC");
    $allClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $allClasses = [];
}

// ============================================================
// AJAX ENDPOINT: Get all sessions from CSV files
// ============================================================
if (isset($_GET['action']) && $_GET['action'] === 'get_sessions') {
    header('Content-Type: application/json');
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
                $sessions[] = [
                    'id' => crc32($filename),
                    'class_name' => $class_name,
                    'date' => $date,
                    'time' => $time,
                    'teacher' => $teacher,
                    'teacher_image' => $teacherImage,
                    'filename' => $filename,
                    'records' => $records,
                    'created_at' => date('Y-m-d H:i:s', filemtime($file))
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Class Attendance Analytics · KIVUHILLS ACADEMY</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
    * { font-family: 'Plus Jakarta Sans', sans-serif; }
    
    body {
      background: radial-gradient(circle at 50% 20%, #f0f6ff 0%, #d8e6f6 50%, #bacbe3 100%);
      margin: 0;
      padding: 0;
      min-height: 100vh;
      color: #0f172a;
    }

    /* 3D Holographic Floating Glass Panel Theme */
    .glass-container {
      background: rgba(255, 255, 255, 0.78);
      backdrop-filter: blur(28px);
      -webkit-backdrop-filter: blur(28px);
      border: 1px solid rgba(255, 255, 255, 0.95);
      box-shadow: 0 25px 60px -15px rgba(15, 23, 42, 0.12), inset 0 1px 2px rgba(255, 255, 255, 1);
      border-radius: 1.75rem;
    }

    .widget-panel {
      background: rgba(255, 255, 255, 0.85);
      border: 1px solid rgba(226, 232, 240, 0.9);
      border-radius: 1.25rem;
      box-shadow: 0 6px 20px -4px rgba(15, 23, 42, 0.05);
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .widget-panel:hover {
      background: rgba(255, 255, 255, 0.98);
      transform: translateY(-3px);
      box-shadow: 0 16px 30px -8px rgba(37, 99, 235, 0.12);
      border-color: rgba(59, 130, 246, 0.3);
    }

    .history-card {
      background: rgba(255, 255, 255, 0.82);
      border: 1px solid rgba(226, 232, 240, 0.9);
      border-radius: 1.15rem;
      padding: 1.25rem;
      cursor: pointer;
      transition: all 0.25s ease;
    }

    .history-card:hover {
      background: #ffffff;
      border-color: #2563eb;
      transform: translateY(-3px);
      box-shadow: 0 12px 25px -6px rgba(37, 99, 235, 0.15);
    }

    .modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.5);
      backdrop-filter: blur(10px);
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
      background: rgba(255, 255, 255, 0.98);
      border: 1px solid rgba(255, 255, 255, 1);
      border-radius: 1.75rem;
      box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.3);
      max-width: 800px;
      width: 92%;
      max-height: 88vh;
      display: flex;
      flex-direction: column;
      transform: scale(0.95);
      transition: transform 0.25s ease;
    }

    .modal-overlay.open .modal-box {
      transform: scale(1);
    }

    .lock-badge {
      font-size: 0.68rem;
      font-weight: 700;
      padding: 3px 10px;
      border-radius: 9999px;
      background: #f1f5f9;
      color: #64748b;
      border: 1px solid #e2e8f0;
    }

    .editable-badge {
      font-size: 0.68rem;
      font-weight: 700;
      padding: 3px 10px;
      border-radius: 9999px;
      background: #ecfdf5;
      color: #059669;
      border: 1px solid #a7f3d0;
    }

    /* Custom Scrollbar */
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.4); border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: rgba(100, 116, 139, 0.6); }
  </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body onload="loadAttendanceSessionsFromServer()" class="p-3 md:p-6 flex justify-center items-start">

<!-- MAIN HOLOGRAPHIC 3D DASHBOARD CONTAINER -->
<div class="w-full max-w-[1440px] glass-container p-4 md:p-6 flex flex-col gap-5">

  <!-- HEADER BAR -->
  <header class="flex flex-wrap justify-between items-center gap-4 pb-4 border-b border-slate-200/80">
    <div class="flex items-center gap-3.5">
      <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-blue-600 via-sky-500 to-indigo-600 flex items-center justify-center text-white shadow-lg shadow-blue-500/30">
        <i class="fa-solid fa-cube text-xl"></i>
      </div>
      <div>
        <div class="flex items-center gap-2.5">
          <h1 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Attendance Analytics</h1>
          <span class="text-[11px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 border border-blue-200">Kivuhills Academy</span>
        </div>
        <p class="text-xs text-slate-500 font-medium">Real-time classroom tracking & 3D holographic metrics</p>
      </div>
    </div>

    <div class="flex items-center gap-3">
      <!-- Teacher Profile Badge -->
      <div class="hidden sm:flex items-center gap-2.5 bg-white/90 border border-slate-200 px-3.5 py-1.5 rounded-full shadow-sm">
        <img src="<?= $teacherImage ?>" alt="<?= $teacherName ?>" class="w-7 h-7 rounded-full object-cover border border-blue-200">
        <div class="text-left pr-1">
          <div class="text-xs font-bold text-slate-800 leading-none"><?= $teacherName ?></div>
          <div class="text-[10px] text-slate-400 font-medium">@<?= $teacherUsername ?></div>
        </div>
      </div>

      <a href="attendance.php" class="inline-flex items-center gap-2 bg-white text-slate-700 border border-slate-200 px-4 py-2.5 rounded-xl text-xs font-bold hover:bg-slate-50 hover:text-slate-900 transition-all shadow-sm">
        <i class="fa-solid fa-arrow-left text-slate-400"></i>
        <span>Back</span>
      </a>

      <button onclick="loadAttendanceSessionsFromServer()" class="inline-flex items-center gap-2 bg-slate-900 text-white px-4 py-2.5 rounded-xl text-xs font-bold hover:bg-blue-600 transition-all shadow-sm">
        <i class="fa-solid fa-rotate"></i>
        <span>Refresh</span>
      </button>
    </div>
  </header>

  <!-- 3D ANALYTICS CHARTS GRID -->
  <section class="grid grid-cols-1 md:grid-cols-12 gap-4">
    
    <!-- Widget 1: Overall Pie Chart -->
    <div class="md:col-span-4 widget-panel p-4.5 flex flex-col justify-between">
      <div class="flex justify-between items-center mb-2">
        <div>
          <h2 class="text-sm font-bold text-slate-800">Overall Attendance Status</h2>
          <p class="text-[11px] text-slate-400">Breakdown of all recorded logs</p>
        </div>
        <span class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-xs shadow-inner">
          <i class="fa-solid fa-chart-pie"></i>
        </span>
      </div>
      <div class="relative h-44 w-full flex items-center justify-center">
        <canvas id="overallPieChart"></canvas>
      </div>
      <div class="grid grid-cols-3 gap-2 mt-3 pt-2.5 border-t border-slate-100 text-center">
        <div>
          <div class="text-[10px] font-bold text-slate-400 uppercase">Present</div>
          <div id="statPresent" class="text-sm font-extrabold text-sky-600">0</div>
        </div>
        <div>
          <div class="text-[10px] font-bold text-slate-400 uppercase">Late / Exc.</div>
          <div id="statLate" class="text-sm font-extrabold text-amber-500">0</div>
        </div>
        <div>
          <div class="text-[10px] font-bold text-slate-400 uppercase">Absent</div>
          <div id="statAbsent" class="text-sm font-extrabold text-rose-500">0</div>
        </div>
      </div>
    </div>

    <!-- Widget 2: Class Bar Chart -->
    <div class="md:col-span-5 widget-panel p-4.5 flex flex-col justify-between">
      <div class="flex justify-between items-center mb-2">
        <div>
          <h2 class="text-sm font-bold text-slate-800">Class Comparison Volume</h2>
          <p class="text-[11px] text-slate-400">Present vs. Absent counts per class</p>
        </div>
        <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center text-xs shadow-inner">
          <i class="fa-solid fa-chart-column"></i>
        </span>
      </div>
      <div class="relative h-48 w-full">
        <canvas id="classBarChart"></canvas>
      </div>
    </div>

    <!-- Widget 3: Presence Rate Ring -->
    <div class="md:col-span-3 widget-panel p-4.5 flex flex-col justify-between">
      <div class="flex justify-between items-center mb-2">
        <div>
          <h2 class="text-sm font-bold text-slate-800">Presence Health</h2>
          <p class="text-[11px] text-slate-400">Overall success rate</p>
        </div>
        <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs shadow-inner">
          <i class="fa-solid fa-bullseye"></i>
        </span>
      </div>
      <div class="relative h-36 w-full flex items-center justify-center">
        <canvas id="rateDoughnutChart"></canvas>
        <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
          <span id="presenceRateText" class="text-2xl font-black text-slate-800">0%</span>
          <span class="text-[10px] font-bold text-slate-400 uppercase">Attendance</span>
        </div>
      </div>
      <div class="bg-slate-50/80 rounded-xl p-2.5 flex justify-between items-center mt-2 border border-slate-100">
        <span class="text-xs font-semibold text-slate-500">Total Sessions</span>
        <span id="totalSessionsCount" class="text-sm font-extrabold text-slate-800">0</span>
      </div>
    </div>

  </section>

  <!-- SEARCH & FILTER TOOLBAR -->
  <section class="flex flex-wrap justify-between items-center gap-3 bg-white/70 p-3.5 rounded-2xl border border-white shadow-sm">
    <div class="flex items-center gap-2">
      <h3 class="text-sm font-extrabold text-slate-800 px-1">Session Logs</h3>
      <span id="filteredBadge" class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-600 border border-blue-200">0 records</span>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
      <!-- Class Dropdown Filter -->
      <select id="classFilter" onchange="renderSessions()" class="bg-white border border-slate-200 text-slate-700 text-xs font-semibold rounded-xl px-3 py-2 focus:outline-none focus:border-blue-500 shadow-sm">
        <option value="">All Classes</option>
        <?php foreach ($allClasses as $cls): ?>
          <option value="<?= htmlspecialchars($cls['class_name']) ?>"><?= htmlspecialchars($cls['class_name']) ?></option>
        <?php endforeach; ?>
      </select>

      <!-- Search Input -->
      <div class="relative flex-1 sm:w-60">
        <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" id="searchInput" oninput="renderSessions()" placeholder="Search class, date, teacher..." class="w-full bg-white border border-slate-200 text-slate-700 text-xs font-medium rounded-xl pl-8 pr-3 py-2 focus:outline-none focus:border-blue-500 shadow-sm">
      </div>
    </div>
  </section>

  <!-- SESSIONS GRID -->
  <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="sessionsGrid">
    <!-- Dynamically injected session cards -->
  </section>

</div>

<!-- ATTENDANCE DETAIL MODAL -->
<div id="attendanceDetailModal" class="modal-overlay" onclick="if(event.target===this) closeDetailModal()">
  <div class="modal-box p-6">
    <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-200">
      <div>
        <h3 class="text-lg font-extrabold text-slate-800" id="detailModalTitle">Session Details</h3>
        <p class="text-xs text-slate-500 font-medium" id="detailModalSubtitle"></p>
      </div>
      <button onclick="closeDetailModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-rose-100 text-slate-500 hover:text-rose-600 flex items-center justify-center transition-colors font-bold">&times;</button>
    </div>
    <div id="detailModalBody" class="overflow-y-auto flex-1 space-y-2.5 pr-1"></div>
  </div>
</div>

<script>
let attendanceSessions = [];
const EDIT_WINDOW_MINUTES = 5;

let overallPieChartInstance = null;
let classBarChartInstance = null;
let rateDoughnutChartInstance = null;

function loadAttendanceSessionsFromServer() {
  fetch(window.location.pathname + '?action=get_sessions')
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        attendanceSessions = data.sessions;
        updateAnalyticsCharts();
        renderSessions();
      }
    })
    .catch(err => console.error("Error loading sessions:", err));
}

function updateAnalyticsCharts() {
  let totalPresent = 0;
  let totalAbsent = 0;
  let totalLate = 0;
  const classStats = {};

  attendanceSessions.forEach(session => {
    const cls = session.class_name || 'Unknown';
    if (!classStats[cls]) {
      classStats[cls] = { present: 0, absent: 0, late: 0 };
    }

    session.records.forEach(r => {
      const status = (r.Status || '').toLowerCase().trim();
      if (status === 'present') {
        totalPresent++;
        classStats[cls].present++;
      } else if (status === 'absent') {
        totalAbsent++;
        classStats[cls].absent++;
      } else {
        totalLate++;
        classStats[cls].late++;
      }
    });
  });

  const grandTotal = totalPresent + totalAbsent + totalLate;
  const presenceRate = grandTotal > 0 ? Math.round((totalPresent / grandTotal) * 100) : 0;

  // Update DOM KPI counters
  document.getElementById('statPresent').textContent = totalPresent;
  document.getElementById('statAbsent').textContent = totalAbsent;
  document.getElementById('statLate').textContent = totalLate;
  document.getElementById('presenceRateText').textContent = presenceRate + '%';
  document.getElementById('totalSessionsCount').textContent = attendanceSessions.length;

  // 1. Overall Pie Chart
  const pieCtx = document.getElementById('overallPieChart').getContext('2d');
  if (overallPieChartInstance) overallPieChartInstance.destroy();
  overallPieChartInstance = new Chart(pieCtx, {
    type: 'pie',
    data: {
      labels: ['Present', 'Late / Excused', 'Absent'],
      datasets: [{
        data: grandTotal > 0 ? [totalPresent, totalLate, totalAbsent] : [1, 0, 0],
        backgroundColor: ['#0284c7', '#f59e0b', '#f43f5e'],
        borderWidth: 2,
        borderColor: '#ffffff'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'right', labels: { boxWidth: 10, font: { size: 11, family: 'Plus Jakarta Sans' } } }
      }
    }
  });

  // 2. Class Bar Chart
  const classLabels = Object.keys(classStats).slice(0, 6);
  const presentData = classLabels.map(c => classStats[c].present);
  const absentData = classLabels.map(c => classStats[c].absent);
  const lateData = classLabels.map(c => classStats[c].late);

  const barCtx = document.getElementById('classBarChart').getContext('2d');
  if (classBarChartInstance) classBarChartInstance.destroy();
  classBarChartInstance = new Chart(barCtx, {
    type: 'bar',
    data: {
      labels: classLabels.length ? classLabels : ['No Data'],
      datasets: [
        { label: 'Present', data: presentData, backgroundColor: '#0284c7', borderRadius: 6 },
        { label: 'Late', data: lateData, backgroundColor: '#f59e0b', borderRadius: 6 },
        { label: 'Absent', data: absentData, backgroundColor: '#f43f5e', borderRadius: 6 }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        x: { grid: { display: false }, ticks: { font: { size: 11 } } },
        y: { beginAtZero: true, grid: { color: 'rgba(226, 232, 240, 0.6)' }, ticks: { font: { size: 10 } } }
      },
      plugins: {
        legend: { position: 'top', align: 'end', labels: { boxWidth: 10, font: { size: 11 } } }
      }
    }
  });

  // 3. Presence Rate Doughnut Ring
  const ringCtx = document.getElementById('rateDoughnutChart').getContext('2d');
  if (rateDoughnutChartInstance) rateDoughnutChartInstance.destroy();
  rateDoughnutChartInstance = new Chart(ringCtx, {
    type: 'doughnut',
    data: {
      labels: ['Present', 'Other'],
      datasets: [{
        data: grandTotal > 0 ? [totalPresent, totalAbsent + totalLate] : [0, 1],
        backgroundColor: ['#0ea5e9', '#e2e8f0'],
        borderWidth: 0,
        cutout: '76%'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip: { enabled: grandTotal > 0 } }
    }
  });
}

function renderSessions() {
  const grid = document.getElementById('sessionsGrid');
  const searchQuery = (document.getElementById('searchInput')?.value || '').toLowerCase();
  const classFilter = (document.getElementById('classFilter')?.value || '').toLowerCase();

  grid.innerHTML = '';

  const filtered = attendanceSessions.filter(session => {
    const matchesClass = !classFilter || session.class_name.toLowerCase() === classFilter;
    const matchesSearch = !searchQuery || 
      session.class_name.toLowerCase().includes(searchQuery) ||
      session.date.toLowerCase().includes(searchQuery) ||
      session.teacher.toLowerCase().includes(searchQuery);
    return matchesClass && matchesSearch;
  });

  document.getElementById('filteredBadge').textContent = `${filtered.length} session${filtered.length === 1 ? '' : 's'}`;

  if (filtered.length === 0) {
    grid.innerHTML = `
      <div class="col-span-full widget-panel py-12 text-center">
        <i class="fa-regular fa-folder-open text-3xl text-slate-300 mb-2"></i>
        <p class="text-slate-500 font-semibold text-sm">No matching attendance sessions found.</p>
      </div>`;
    return;
  }

  filtered.forEach(session => {
    const elapsedMinutes = (Date.now() - new Date(session.created_at).getTime()) / 60000;
    const isEditable = elapsedMinutes < EDIT_WINDOW_MINUTES;

    const statusBadge = isEditable 
      ? `<span class="editable-badge"><i class="fa-solid fa-pen mr-1"></i>Editable</span>`
      : `<span class="lock-badge"><i class="fa-solid fa-lock mr-1"></i>Locked</span>`;

    let presentCount = 0;
    let absentCount = 0;
    session.records.forEach(r => {
      const st = (r.Status || '').toLowerCase();
      if (st === 'present') presentCount++;
      else if (st === 'absent') absentCount++;
    });
    const total = session.records.length || 1;
    const presentPct = Math.round((presentCount / total) * 100);

    const card = document.createElement('div');
    card.className = 'history-card flex flex-col justify-between gap-3';
    card.onclick = () => viewAttendanceDetail(session.id);
    card.innerHTML = `
      <div>
        <div class="flex justify-between items-start gap-2 mb-2">
          <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
            <span class="font-extrabold text-slate-900 text-base">${session.class_name}</span>
          </div>
          ${statusBadge}
        </div>
        
        <div class="flex items-center gap-3 text-xs text-slate-500 font-medium mb-3">
          <span><i class="fa-regular fa-calendar mr-1 text-blue-500"></i>${session.date}</span>
          <span><i class="fa-regular fa-clock mr-1 text-amber-500"></i>${session.time}</span>
        </div>

        <!-- Progress Bar -->
        <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden mb-1.5">
          <div class="bg-gradient-to-r from-sky-500 to-blue-600 h-full rounded-full" style="width: ${presentPct}%"></div>
        </div>
        <div class="flex justify-between text-[11px] font-bold">
          <span class="text-sky-600">${presentCount} Present (${presentPct}%)</span>
          <span class="text-rose-500">${absentCount} Absent</span>
        </div>
      </div>

      <div class="pt-2.5 border-t border-slate-100 flex justify-between items-center text-xs">
        <span class="text-slate-400 font-medium truncate max-w-[160px]"><i class="fa-solid fa-user-tie mr-1"></i>${session.teacher}</span>
        <span class="text-blue-600 font-bold hover:underline">View Details <i class="fa-solid fa-chevron-right text-[10px] ml-0.5"></i></span>
      </div>
    `;
    grid.appendChild(card);
  });
}

function viewAttendanceDetail(sessionId) {
  const session = attendanceSessions.find(s => s.id === sessionId);
  if (!session) return;

  document.getElementById('detailModalTitle').textContent = `${session.class_name} · Attendance Sheet`;
  document.getElementById('detailModalSubtitle').textContent = `Recorded on ${session.date} at ${session.time} by ${session.teacher} (${session.records.length} students)`;
  
  const body = document.getElementById('detailModalBody');
  body.innerHTML = '';

  session.records.forEach((r, idx) => {
    const statusLower = (r.Status || '').toLowerCase();
    const statusColor = statusLower === 'present' 
      ? 'text-emerald-700 bg-emerald-50 border-emerald-200' 
      : (statusLower === 'absent' 
          ? 'text-rose-700 bg-rose-50 border-rose-200' 
          : 'text-amber-700 bg-amber-50 border-amber-200');

    const row = document.createElement('div');
    row.className = 'flex justify-between items-center p-3 rounded-xl bg-slate-50/80 hover:bg-white border border-slate-200/80 transition-colors';
    row.innerHTML = `
      <div class="flex items-center gap-3">
        <span class="w-6 h-6 rounded-full bg-slate-200 text-slate-700 text-xs font-bold flex items-center justify-center">${idx + 1}</span>
        <div>
          <div class="font-bold text-slate-800 text-sm">${r['Student Name']}</div>
          <div class="text-xs text-slate-400 font-medium">${r.Gender || 'N/A'} ${r.Reason ? '• <span class="text-slate-600">Reason: ' + r.Reason + '</span>' : ''}</div>
        </div>
      </div>
      <span class="text-[11px] font-extrabold uppercase px-3 py-1 rounded-full border ${statusColor}">${r.Status}</span>
    `;
    body.appendChild(row);
  });

  document.getElementById('attendanceDetailModal').classList.add('open');
}

function closeDetailModal() {
  document.getElementById('attendanceDetailModal').classList.remove('open');
}
</script>
</body>
</html>
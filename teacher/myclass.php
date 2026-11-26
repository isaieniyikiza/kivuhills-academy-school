<?php
// Session must be started BEFORE any HTML output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$teacher_id = $_SESSION['teacher_id'] ?? null;

// Handle Real-Time AJAX API Requests directly within the component
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['widget_action'])) {
    header('Content-Type: application/json');
    if (!$teacher_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    if (!isset($pdo)) {
        @include_once __DIR__ . "/../db.php";
    }

    if ($_POST['widget_action'] === 'fetch_unread') {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
            $stmt->execute([$teacher_id]);
            $unread_count = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = 'teacher' ORDER BY created_at DESC LIMIT 6");
            $stmt->execute([$teacher_id]);
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'unread_count' => $unread_count, 'notifications' => $notifications]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['widget_action'] === 'mark_read') {
        $nid = intval($_POST['notification_id']);
        try {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ? AND user_type = 'teacher'");
            $stmt->execute([$nid, $teacher_id]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false]);
        }
        exit;
    }
}

// Initial count for immediate rendering
$initial_unread = 0;
if ($teacher_id) {
    if (!isset($pdo)) {
        @include_once __DIR__ . "/../db.php";
    }
    if (isset($pdo)) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
            $stmt->execute([$teacher_id]);
            $initial_unread = (int)$stmt->fetchColumn();
        } catch (PDOException $e) {}
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
  <title>Students Directory · KIVUHILLS ACADEMY</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
    * { font-family: 'Plus Jakarta Sans', sans-serif; }
    body {
      background: #dce5ef;
      background-image: radial-gradient(at 10% 10%, rgba(184, 203, 227, 0.7) 0px, transparent 50%),
                        radial-gradient(at 90% 10%, rgba(200, 214, 233, 0.7) 0px, transparent 50%),
                        radial-gradient(at 50% 90%, rgba(220, 230, 242, 0.8) 0px, transparent 50%);
      background-attachment: fixed;
      margin: 0; padding: 0; min-height: 100vh;
      display: flex; align-items: center; justify-content: center;
    }
    .glass-card {
      background: rgba(255, 255, 255, 0.72);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.85);
      box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.03), 0 8px 10px -6px rgba(15, 23, 42, 0.02);
      border-radius: 1.25rem;
    }
    .glass-subtle {
      background: rgba(255, 255, 255, 0.55);
      border: 1px solid rgba(255, 255, 255, 0.7);
      border-radius: 1rem;
    }
    .glass-sidebar {
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(24px);
      -webkit-backdrop-filter: blur(24px);
      border: 1px solid rgba(255, 255, 255, 0.9);
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.08);
    }
    .nav-icon-btn {
      width: 40px; height: 40px; border-radius: 9999px;
      display: flex; align-items: center; justify-content: center;
      color: #64748b; transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
      background: transparent; border: none; cursor: pointer;
    }
    .nav-icon-btn:hover { color: #1e293b; background: rgba(255,255,255,0.8); transform: translateY(-1px); }
    .nav-icon-btn.active { background: #1e293b; color: #fff; box-shadow: 0 10px 20px -5px rgba(30,41,59,0.3); }
    ::-webkit-scrollbar { width: 4px; height: 4px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgba(148,163,184,0.4); border-radius: 10px; }
    ::-webkit-scrollbar-thumb:hover { background: rgba(148,163,184,0.6); }

    .student-row {
      background: rgba(255,255,255,0.5);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      border: 1px solid rgba(255,255,255,0.8);
      transition: all 0.2s ease;
    }
    .student-row:hover {
      background: rgba(255,255,255,0.85);
      transform: translateY(-1px);
      box-shadow: 0 8px 20px -5px rgba(0,0,0,0.05);
    }
    .badge-pill {
      background: rgba(30, 41, 59, 0.08);
      padding: 2px 10px;
      border-radius: 9999px;
      font-size: 0.65rem;
      font-weight: 700;
      color: #475569;
    }
    .spinner { animation: spin 0.8s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }
    .toast-msg {
      position: fixed; bottom: 24px; right: 24px;
      padding: 12px 20px; border-radius: 14px;
      background: rgba(0,0,0,0.8); backdrop-filter: blur(12px);
      color: #fff; font-size: 0.8rem; font-weight: 600;
      z-index: 999; display: none; box-shadow: 0 10px 30px -8px rgba(0,0,0,0.2);
    }
    .toast-msg.show { display: block; }

    /* FontAwesome CDN for Icons */
    .fa-solid, .fa-regular { font-family: 'Font Awesome 6 Free'; font-weight: 900; }

    /* Floating Notification Component Styles */
    #draggableNotifWidget {
        position: fixed;
        bottom: 28px;
        left: 28px;
        z-index: 99999;
        cursor: move;
        user-select: none;
        touch-action: none;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .bell-floating-btn-widget {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        border: 2px solid rgba(255, 255, 255, 0.8);
        box-shadow: 0 12px 28px -6px rgba(37, 99, 235, 0.45), 0 4px 10px rgba(0, 0, 0, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease;
        text-decoration: none;
        outline: none;
        cursor: pointer;
        position: relative;
    }
    .bell-floating-btn-widget:hover {
        transform: scale(1.1);
        box-shadow: 0 16px 32px -4px rgba(37, 99, 235, 0.6);
    }
    .bell-floating-btn-widget.pulse-ring::before {
        content: '';
        position: absolute;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: #3b82f6;
        animation: bellPulse 2s infinite;
        z-index: -1;
    }
    @keyframes bellPulse {
        0% { transform: scale(0.95); opacity: 0.8; }
        100% { transform: scale(1.6); opacity: 0; }
    }
    .floating-badge-widget {
        position: absolute;
        top: -3px;
        right: -3px;
        background: #ef4444;
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        min-width: 22px;
        height: 22px;
        padding: 0 4px;
        border-radius: 999px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.25);
    }
    
    /* Popover Menu */
    .notif-popover {
        position: absolute;
        bottom: 70px;
        left: 0;
        width: 340px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 16px;
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.18);
        display: none;
        flex-direction: column;
        overflow: hidden;
        z-index: 100000;
        animation: popUp 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .notif-popover.active { display: flex; }
    @keyframes popUp {
        from { opacity: 0; transform: translateY(12px) scale(0.95); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .notif-header {
        padding: 14px 16px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .notif-header h4 { margin: 0; font-size: 14px; font-weight: 700; color: #0f172a; }
    .notif-body { max-height: 280px; overflow-y: auto; padding: 8px; }
    .notif-item-card {
        padding: 10px 12px;
        border-radius: 10px;
        margin-bottom: 6px;
        background: #ffffff;
        border: 1px solid #f1f5f9;
        transition: background 0.2s;
        cursor: pointer;
    }
    .notif-item-card.unread { background: #eff6ff; border-color: #bfdbfe; }
    .notif-item-card:hover { background: #f1f5f9; }
    .notif-footer {
        padding: 10px;
        text-align: center;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }
    .notif-footer a {
        font-size: 12px;
        font-weight: 600;
        color: #2563eb;
        text-decoration: none;
    }

    /* Toast Notification Styles */
    .notification-toast-widget {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 100001;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        border-radius: 14px;
        padding: 14px 18px;
        box-shadow: 0 12px 32px -4px rgba(0,0,0,0.15);
        border-left: 5px solid #2563eb;
        transform: translateX(180%);
        transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        max-width: 340px;
    }
    .notification-toast-widget.show { transform: translateX(0); }
  </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body>

<div class="w-full max-w-[1400px] p-2 md:p-4 h-full md:h-screen flex items-center justify-center">
  <div class="w-full h-full glass-card p-2 md:p-4 shadow-2xl flex flex-col md:flex-row gap-3 relative overflow-y-auto md:overflow-hidden">

    <!-- Mobile Overlay -->
    <div id="mobileOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/40 z-40 hidden md:hidden backdrop-blur-sm"></div>

    <!-- SIDEBAR -->
    <aside id="sidebar" class="glass-sidebar fixed md:relative inset-y-0 left-0 z-50 w-20 md:w-16 rounded-2xl flex flex-col items-center justify-between py-5 shrink-0 -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out h-full">
      <div class="flex flex-col items-center gap-6 w-full">
        <div class="w-10 h-10 bg-slate-900 rounded-xl flex items-center justify-center text-white text-lg font-bold shadow-lg shadow-slate-900/20">
          <i class="fa-solid fa-graduation-cap"></i>
        </div>
             <nav class="flex flex-col items-center gap-3 w-full px-2">
    <a href="teacher_dashboard.php" class="nav-icon-btn" title="Dashboard"><i class="fa-solid fa-house text-sm"></i></a>
    <a href="asses.php" class="nav-icon-btn" title="Assessments"><i class="fa-solid fa-file-lines text-sm"></i></a>
    <a href="teacher_marks_class.php" class="nav-icon-btn" title="CAT & Marks"><i class="fa-solid fa-pen-to-square text-sm"></i></a>
    <a href="attendance.php" class="nav-icon-btn" title="Attendance"><i class="fa-solid fa-clipboard-user text-sm"></i></a>
    <a href="test.php" class="nav-icon-btn" title="Reports"><i class="fa-solid fa-chart-simple text-sm"></i></a>
    <a href="myclass.php" class="nav-icon-btn" title="Students"><i class="fa-solid fa-user-graduate text-sm"></i></a>
    <a href="view_all_marks.php" class="nav-icon-btn" title="All Marks"><i class="fa-solid fa-table text-sm"></i></a>
    <a href="computer_manager.php" class="nav-icon-btn active" title="Permissions"><i class="fa-solid fa-user-shield text-sm"></i></a>
    <a href="Teacher transactions.php" class="nav-icon-btn" title="Financial"><i class="fa-solid fa-coins text-sm"></i></a>
</nav>
      </div>
      <div class="flex flex-col items-center gap-3 w-full px-2">
        <button class="nav-icon-btn" title="Settings"><i class="fa-solid fa-gear text-sm"></i></button>
        <a href="#" class="nav-icon-btn text-rose-500 hover:text-rose-600 hover:bg-rose-50" title="Logout"><i class="fa-solid fa-right-from-bracket text-sm"></i></a>
      </div>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="flex-1 flex flex-col min-w-0 h-full gap-3 overflow-y-auto pr-0 md:pr-1">

      <!-- HEADER -->
      <header class="flex flex-wrap justify-between items-center gap-2 shrink-0">
        <div class="flex items-center gap-2 flex-1 min-w-[180px]">
          <button onclick="toggleSidebar()" class="md:hidden text-slate-700 p-2 rounded-xl bg-white/80 shadow-sm border border-white"><i class="fa-solid fa-bars text-sm"></i></button>
          <div class="relative w-full max-w-[220px] md:max-w-xs">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" id="searchInput" placeholder="Search students by name, code..." class="w-full bg-white/70 backdrop-blur-md border border-white/80 rounded-xl pl-9 pr-3 py-1.5 text-xs font-semibold placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-900/10 shadow-sm transition" onkeyup="filterStudents()">
          </div>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="loadStudents()" class="glass-subtle px-3 py-1.5 text-xs font-bold text-slate-700 hover:text-slate-900 flex items-center gap-2 transition shadow-sm">
            <i class="fa-solid fa-rotate text-xs" id="refreshIcon"></i>
            <span class="hidden sm:inline">Refresh</span>
          </button>
          <img src="https://ui-avatars.com/api/?name=Admin&background=3b82f6&color=ffffff&size=128" alt="Profile" class="w-8 h-8 rounded-full object-cover ring-2 ring-white shadow-md">
        </div>
      </header>

      <!-- TITLE SECTION -->
      <div class="flex flex-wrap justify-between items-center px-1 shrink-0">
        <div>
          <h2 class="text-lg md:text-xl font-black text-slate-900 tracking-tight">🎓 Students Directory</h2>
          <p class="text-[10px] md:text-[11px] font-medium text-slate-500">Manage and view all registered students from database table `students`.</p>
        </div>
        <div class="text-right hidden sm:block">
          <span class="block text-xs font-bold text-slate-800"><?php echo date('l'); ?></span>
          <span class="block text-[10px] text-slate-400 font-semibold"><?php echo date('M d, Y'); ?></span>
        </div>
      </div>

      <!-- STATS SUMMARY CARDS -->
      <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 shrink-0">
        <div class="glass-card p-3 flex flex-col justify-between">
          <div class="flex justify-between items-start">
            <div><span class="text-[10px] font-bold text-slate-400 tracking-wider uppercase">Total Students</span><h3 id="statTotal" class="text-xl font-black text-slate-900 mt-0.5">5</h3></div>
            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xs"><i class="fa-solid fa-user-graduate"></i></div>
          </div>
        </div>
        <div class="glass-card p-3 flex flex-col justify-between">
          <div class="flex justify-between items-start">
            <div><span class="text-[10px] font-bold text-slate-400 tracking-wider uppercase">Male Students</span><h3 id="statMale" class="text-xl font-black text-slate-900 mt-0.5">5</h3></div>
            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs"><i class="fa-solid fa-mars"></i></div>
          </div>
        </div>
        <div class="glass-card p-3 flex flex-col justify-between col-span-2 sm:col-span-1">
          <div class="flex justify-between items-start">
            <div><span class="text-[10px] font-bold text-slate-400 tracking-wider uppercase">Active Classes</span><h3 id="statClasses" class="text-xl font-black text-slate-900 mt-0.5">2</h3></div>
            <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs"><i class="fa-solid fa-school"></i></div>
          </div>
        </div>
      </div>

      <!-- STUDENTS TABLE CARD -->
      <div class="glass-card p-3 flex-1 flex flex-col min-h-0">
        <div class="flex justify-between items-center mb-3 shrink-0">
          <h3 class="text-xs font-extrabold text-slate-800"><i class="fa-solid fa-users mr-2 text-blue-600"></i>Student Records</h3>
          <span class="text-[10px] font-bold text-slate-400" id="studentCount">5 records</span>
        </div>

        <!-- Scrollable Table Container -->
        <div class="overflow-y-auto flex-1 rounded-xl border border-white/60">
          <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 bg-white/80 backdrop-blur-md text-[10px] font-extrabold text-slate-500 uppercase tracking-wider z-10 border-b border-slate-200/60">
              <tr>
                <th class="p-2.5">Student</th>
                <th class="p-2.5">Code</th>
                <th class="p-2.5">Class ID</th>
                <th class="p-2.5">Parents</th>
                <th class="p-2.5">Phone</th>
                <th class="p-2.5">DOB</th>
              </tr>
            </thead>
            <tbody id="studentsTableBody" class="text-xs text-slate-700 divide-y divide-white/40 font-medium">
              <!-- Static mock of your database rows for instant preview, can be hooked to API -->
              <tr class="student-row">
                <td class="p-2.5 flex items-center gap-2">
                  <img src="https://ui-avatars.com/api/?name=sally&background=3b82f6&color=fff" class="w-7 h-7 rounded-full object-cover">
                  <div><span class="font-bold text-slate-900 block">sally</span><span class="text-[10px] text-slate-400">Male</span></div>
                </td>
                <td class="p-2.5"><span class="badge-pill">NYCYN001</span></td>
                <td class="p-2.5 font-bold">Class 1</td>
                <td class="p-2.5 text-[11px]">Father: sally<br>Mother: sally</td>
                <td class="p-2.5 text-slate-600">07999999</td>
                <td class="p-2.5 text-slate-500 text-[11px]">2026-08-09</td>
              </tr>
              <tr class="student-row">
                <td class="p-2.5 flex items-center gap-2">
                  <img src="https://ui-avatars.com/api/?name=isaac&background=10b981&color=fff" class="w-7 h-7 rounded-full object-cover">
                  <div><span class="font-bold text-slate-900 block">isaac</span><span class="text-[10px] text-slate-400">Male</span></div>
                </td>
                <td class="p-2.5"><span class="badge-pill">NYCYN002</span></td>
                <td class="p-2.5 font-bold">Class 2</td>
                <td class="p-2.5 text-[11px]">Father: lagabo<br>Mother: jennette</td>
                <td class="p-2.5 text-slate-600">07999000000</td>
                <td class="p-2.5 text-slate-500 text-[11px]">2026-08-12</td>
              </tr>
              <tr class="student-row">
                <td class="p-2.5 flex items-center gap-2">
                  <img src="https://ui-avatars.com/api/?name=ihozo+kellen&background=f59e0b&color=fff" class="w-7 h-7 rounded-full object-cover">
                  <div><span class="font-bold text-slate-900 block">ihozo kellen</span><span class="text-[10px] text-slate-400">Male</span></div>
                </td>
                <td class="p-2.5"><span class="badge-pill">NYCYN003</span></td>
                <td class="p-2.5 font-bold">Class 2</td>
                <td class="p-2.5 text-[11px]">Father: kelly<br>Mother: kamai</td>
                <td class="p-2.5 text-slate-600">079000000</td>
                <td class="p-2.5 text-slate-500 text-[11px]">2026-08-12</td>
              </tr>
              <tr class="student-row">
                <td class="p-2.5 flex items-center gap-2">
                  <img src="https://ui-avatars.com/api/?name=emmy&background=8b5cf6&color=fff" class="w-7 h-7 rounded-full object-cover">
                  <div><span class="font-bold text-slate-900 block">emmy</span><span class="text-[10px] text-slate-400">Male</span></div>
                </td>
                <td class="p-2.5"><span class="badge-pill">NYCYN004</span></td>
                <td class="p-2.5 font-bold">Class 2</td>
                <td class="p-2.5 text-[11px]">Father: matayo ougidte<br>Mother: Isaie</td>
                <td class="p-2.5 text-slate-600">079000000</td>
                <td class="p-2.5 text-slate-500 text-[11px]">2026-08-12</td>
              </tr>
              <tr class="student-row">
                <td class="p-2.5 flex items-center gap-2">
                  <img src="https://ui-avatars.com/api/?name=kamali&background=ec4899&color=fff" class="w-7 h-7 rounded-full object-cover">
                  <div><span class="font-bold text-slate-900 block">kamali</span><span class="text-[10px] text-slate-400">Male</span></div>
                </td>
                <td class="p-2.5"><span class="badge-pill">NYCYN005</span></td>
                <td class="p-2.5 font-bold">Class 1</td>
                <td class="p-2.5 text-[11px]">Father: Isaac Mugisha<br>Mother: Isaie</td>
                <td class="p-2.5 text-slate-600">079000000</td>
                <td class="p-2.5 text-slate-500 text-[11px]">2026-08-12</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="toast-msg"></div>

<!-- Live Toast Component -->
<div id="notificationToastWidget" class="notification-toast-widget">
    <div style="display: flex; align-items: start; gap: 12px;">
        <div style="color: #2563eb; font-size: 20px; margin-top: 2px;">
            <i class="fa-solid fa-bell"></i>
        </div>
        <div>
            <p id="toastTitleWidget" style="margin:0; font-size: 14px; font-weight: 700; color: #0f172a;">New Notification</p>
            <p id="toastMessageWidget" style="margin: 3px 0 0 0; font-size: 12px; color: #475569; line-height: 1.4;"></p>
        </div>
    </div>
</div>

<!-- Floating Draggable Widget -->
<div id="draggableNotifWidget" title="Drag to move | Click to open notifications">
    
    <!-- Popover Notification List -->
    <div class="notif-popover" id="notifPopover">
        <div class="notif-header">
            <h4>Notifications</h4>
            <span style="font-size: 11px; color: #64748b;" id="popoverUnreadCount">0 unread</span>
        </div>
        <div class="notif-body" id="popoverNotifList">
            <div style="text-align: center; color: #94a3b8; font-size: 12px; padding: 20px;">Loading...</div>
        </div>
        <div class="notif-footer">
            <a href="/nyacyina/teacher/Teacher%20transactions.php"><i class="fa-solid fa-arrow-right"></i> Open Teacher Transactions Page</a>
        </div>
    </div>

    <!-- Floating Bell Button -->
    <div class="bell-floating-btn-widget <?php echo $initial_unread > 0 ? 'pulse-ring' : ''; ?>" id="notifWidgetBtn">
        <i class="fa-solid fa-bell" style="font-size: 22px;"></i>
        <span class="floating-badge-widget" id="floatBadgeWidget" style="<?php echo $initial_unread > 0 ? '' : 'display:none;'; ?>">
            <?php echo $initial_unread; ?>
        </span>
    </div>
</div>

<script>
  function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('-translate-x-full');
    document.getElementById('mobileOverlay').classList.toggle('hidden');
  }

  function showToast(msg) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast-msg show';
    setTimeout(() => t.className = 'toast-msg', 3000);
  }

  function filterStudents() {
    const q = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#studentsTableBody tr');
    let visibleCount = 0;
    
    rows.forEach(row => {
      const text = row.textContent.toLowerCase();
      if (text.includes(q)) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });
    document.getElementById('studentCount').textContent = visibleCount + ' records';
  }

  function loadStudents() {
    const icon = document.getElementById('refreshIcon');
    icon.classList.add('fa-spin');
    setTimeout(() => {
      icon.classList.remove('fa-spin');
      showToast('✅ Students list refreshed successfully!');
    }, 600);
  }

  // ============================================
  // NOTIFICATION WIDGET SCRIPT (self-contained)
  // ============================================
  (function() {
    let lastUnreadCountWidget = <?php echo $initial_unread; ?>;
    const dragElem = document.getElementById('draggableNotifWidget');
    const btnElem = document.getElementById('notifWidgetBtn');
    const popoverElem = document.getElementById('notifPopover');
    
    let isDragging = false, currentX, currentY, initialX, initialY, xOffset = 0, yOffset = 0;
    let hasDragged = false;

    // Toggle Popover on Click (only when not dragged)
    btnElem.addEventListener('click', function(e) {
        if (!hasDragged) {
            popoverElem.classList.toggle('active');
            fetchRealtimeNotifications();
        }
    });

    // Close Popover when clicking outside
    document.addEventListener('click', function(e) {
        if (!dragElem.contains(e.target)) {
            popoverElem.classList.remove('active');
        }
    });

    // Touch & Mouse Drag Logic
    dragElem.addEventListener('mousedown', dragStart);
    document.addEventListener('mouseup', dragEnd);
    document.addEventListener('mousemove', drag);

    dragElem.addEventListener('touchstart', dragStart, { passive: false });
    document.addEventListener('touchend', dragEnd);
    document.addEventListener('touchmove', drag, { passive: false });

    function dragStart(e) {
        hasDragged = false;
        if (e.type === "touchstart") {
            initialX = e.touches[0].clientX - xOffset;
            initialY = e.touches[0].clientY - yOffset;
        } else {
            initialX = e.clientX - xOffset;
            initialY = e.clientY - yOffset;
        }
        if (e.target.closest('#draggableNotifWidget')) {
            isDragging = true;
        }
    }

    function dragEnd() {
        initialX = currentX;
        initialY = currentY;
        isDragging = false;
    }

    function drag(e) {
        if (isDragging) {
            e.preventDefault();
            hasDragged = true;
            if (e.type === "touchmove") {
                currentX = e.touches[0].clientX - initialX;
                currentY = e.touches[0].clientY - initialY;
            } else {
                currentX = e.clientX - initialX;
                currentY = e.clientY - initialY;
            }
            xOffset = currentX;
            yOffset = currentY;
            dragElem.style.transform = `translate3d(${currentX}px, ${currentY}px, 0)`;
        }
    }

    function playAudioChime() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.2);
            gain.gain.setValueAtTime(0.1, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.3);
        } catch(e) {}
    }

    function showToastWidget(title, message) {
        const toast = document.getElementById('notificationToastWidget');
        document.getElementById('toastTitleWidget').textContent = title;
        document.getElementById('toastMessageWidget').textContent = message;
        toast.classList.add('show');
        playAudioChime();
        setTimeout(() => toast.classList.remove('show'), 4500);
    }

    // Real-Time AJAX Retrieval without Page Refresh
    function fetchRealtimeNotifications() {
        const formData = new FormData();
        formData.append('widget_action', 'fetch_unread');

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;

            const badge = document.getElementById('floatBadgeWidget');
            const popoverCount = document.getElementById('popoverUnreadCount');
            const notifList = document.getElementById('popoverNotifList');

            // Update Badge & Pulse Ring
            if (data.unread_count > 0) {
                badge.textContent = data.unread_count;
                badge.style.display = 'flex';
                btnElem.classList.add('pulse-ring');
            } else {
                badge.style.display = 'none';
                btnElem.classList.remove('pulse-ring');
            }
            if (popoverCount) popoverCount.textContent = data.unread_count + ' unread';

            // Show Toast if new notifications arrived
            if (data.unread_count > lastUnreadCountWidget) {
                if (data.notifications && data.notifications.length > 0) {
                    showToastWidget(data.notifications[0].title, data.notifications[0].message);
                }
            }
            lastUnreadCountWidget = data.unread_count;

            // Render items in popover
            if (data.notifications && data.notifications.length > 0) {
                notifList.innerHTML = data.notifications.map(n => `
                    <div class="notif-item-card ${n.is_read == 0 ? 'unread' : ''}" onclick="markNotificationRead(${n.id})">
                        <p style="margin: 0; font-size: 13px; font-weight: 700; color: #1e293b;">${escapeHtml(n.title)}</p>
                        <p style="margin: 2px 0 0 0; font-size: 11px; color: #64748b;">${escapeHtml(n.message)}</p>
                    </div>
                `).join('');
            } else {
                notifList.innerHTML = `<div style="text-align: center; color: #94a3b8; font-size: 12px; padding: 20px;">No notifications found</div>`;
            }
        })
        .catch(() => {});
    }

    window.markNotificationRead = function(id) {
        const formData = new FormData();
        formData.append('widget_action', 'mark_read');
        formData.append('notification_id', id);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        }).then(() => {
            fetchRealtimeNotifications();
            window.location.href = '/nyacyina/teacher/Teacher%20transactions.php';
        });
    };

    function escapeHtml(str) {
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Auto-poll notifications every 5 seconds for live updates
    setInterval(fetchRealtimeNotifications, 5000);
  })();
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



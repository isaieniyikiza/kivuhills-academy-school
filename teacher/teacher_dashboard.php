<?php
session_start();

// Check if teacher is authenticated
if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

try {
    require_once '../db.php';

    $stmt = $pdo->prepare("SELECT full_name, username, profile_image FROM teachers WHERE id = ?");
    $stmt->execute([$_SESSION['teacher_id']]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($teacher) {
        $teacherName = htmlspecialchars($teacher['full_name']);
        $teacherUsername = htmlspecialchars($teacher['username']);
        
        $dbImage = trim($teacher['profile_image']);
        if (!empty($dbImage)) {
            $cleanPath = ltrim(str_replace('admin/', '', $dbImage), '/');
            $teacherImage = '../admin/' . $cleanPath;
            $serverPath = __DIR__ . '/../admin/' . $cleanPath;
            
            if (!file_exists($serverPath)) {
                $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0ea5e9&color=ffffff&size=128';
            }
        } else {
            $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0ea5e9&color=ffffff&size=128';
        }
    } else {
        $teacherName = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher');
        $teacherUsername = htmlspecialchars($_SESSION['teacher_username'] ?? 'teacher');
        $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0ea5e9&color=ffffff&size=128';
    }
} catch (Exception $e) {
    $teacherName = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher');
    $teacherUsername = htmlspecialchars($_SESSION['teacher_username'] ?? 'teacher');
    $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0ea5e9&color=ffffff&size=128';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
  <title>Teacher Dashboard · KIVUHILLS ACADEMY</title>
  <!-- Tailwind + Fonts + Icons -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap');

    :root {
      --glass-border-light: rgba(255, 255, 255, 0.85);
      --glass-border-mid: rgba(255, 255, 255, 0.55);
      --glass-border-subtle: rgba(255, 255, 255, 0.35);
      --arctic-glow: rgba(125, 211, 252, 0.55);
      --deep-arctic-shadow: rgba(10, 30, 58, 0.25);
    }

    * {
      font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .arctic-heading {
      font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif;
      letter-spacing: 0.06em;
    }

    /* ============================================================
       ARCTIC LIQUID GLASS 2.0 ATMOSPHERIC BACKGROUND
       ============================================================ */
    body {
      background: #7da1c4;
      background-image: 
        radial-gradient(circle at 12% 14%, rgba(248, 252, 255, 0.95) 0%, transparent 42%),
        radial-gradient(circle at 86% 16%, rgba(186, 230, 253, 0.85) 0%, transparent 48%),
        radial-gradient(circle at 50% 48%, rgba(56, 102, 148, 0.88) 0%, transparent 68%),
        radial-gradient(circle at 85% 88%, rgba(235, 247, 255, 0.92) 0%, transparent 48%),
        radial-gradient(circle at 14% 86%, rgba(76, 124, 172, 0.85) 0%, transparent 52%);
      background-attachment: fixed;
      margin: 0;
      padding: 0;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #091526;
      overflow-x: hidden;
      position: relative;
    }

    /* Ambient Floating Light Orbs for Depth Refraction */
    body::before,
    body::after {
      content: '';
      position: fixed;
      border-radius: 50%;
      pointer-events: none;
      z-index: 0;
      filter: blur(75px);
      animation: ambientFloat 16s ease-in-out infinite alternate;
    }

    body::before {
      width: 440px;
      height: 440px;
      top: -8%;
      left: 18%;
      background: radial-gradient(circle, rgba(255, 255, 255, 0.72) 0%, rgba(186, 230, 253, 0.25) 70%, transparent 100%);
    }

    body::after {
      width: 480px;
      height: 480px;
      bottom: -10%;
      right: 12%;
      background: radial-gradient(circle, rgba(125, 211, 252, 0.55) 0%, rgba(255, 255, 255, 0.3) 65%, transparent 100%);
      animation-delay: -8s;
    }

    @keyframes ambientFloat {
      0% { transform: translate3d(0, 0, 0) scale(1); }
      100% { transform: translate3d(28px, -22px, 0) scale(1.06); }
    }

    /* ============================================================
       MAIN OUTER FROSTED SHELL (LIQUID GLASS 2.0)
       ============================================================ */
    .arctic-shell {
      position: relative;
      z-index: 1;
      background: linear-gradient(
        135deg,
        rgba(255, 255, 255, 0.28) 0%,
        rgba(232, 244, 255, 0.14) 50%,
        rgba(255, 255, 255, 0.24) 100%
      );
      backdrop-filter: blur(34px) saturate(165%);
      -webkit-backdrop-filter: blur(34px) saturate(165%);
      border: 1.5px solid var(--glass-border-light);
      box-shadow: 
        0 32px 72px -14px rgba(10, 28, 52, 0.34),
        0 0 0 1px rgba(255, 255, 255, 0.25),
        inset 0 1.5px 2px rgba(255, 255, 255, 0.9),
        inset 0 -1.5px 3px rgba(186, 230, 253, 0.35);
      border-radius: 2rem;
    }

    /* ============================================================
       TRANSLUCENT LIQUID GLASS CARDS & PANELS
       ============================================================ */
    .payno-card {
      position: relative;
      background: linear-gradient(
        145deg,
        rgba(255, 255, 255, 0.32) 0%,
        rgba(235, 246, 255, 0.16) 60%,
        rgba(255, 255, 255, 0.24) 100%
      );
      backdrop-filter: blur(28px) saturate(155%);
      -webkit-backdrop-filter: blur(28px) saturate(155%);
      border: 1px solid var(--glass-border-mid);
      box-shadow: 
        0 12px 32px -6px rgba(12, 34, 62, 0.16),
        0 2px 6px rgba(12, 34, 62, 0.06),
        inset 0 1.5px 1px rgba(255, 255, 255, 0.85),
        inset 0 -1px 1px rgba(255, 255, 255, 0.25);
      border-radius: 1.35rem;
      transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1),
                  box-shadow 0.32s cubic-bezier(0.22, 1, 0.36, 1),
                  border-color 0.32s ease,
                  background 0.32s ease;
    }

    /* Specular Glass Edge Highlight */
    .payno-card::before {
      content: '';
      position: absolute;
      inset: 0;
      border-radius: inherit;
      padding: 1px;
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.85), rgba(255, 255, 255, 0.1) 45%, rgba(186, 230, 253, 0.55));
      -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
      -webkit-mask-composite: xor;
      mask-composite: exclude;
      pointer-events: none;
    }

    .payno-card:hover {
      transform: translateY(-3px);
      background: linear-gradient(
        145deg,
        rgba(255, 255, 255, 0.44) 0%,
        rgba(235, 246, 255, 0.24) 60%,
        rgba(255, 255, 255, 0.34) 100%
      );
      border-color: rgba(255, 255, 255, 0.92);
      box-shadow: 
        0 20px 40px -8px rgba(14, 116, 144, 0.24),
        0 0 24px rgba(186, 230, 253, 0.35),
        inset 0 1.5px 1.5px rgba(255, 255, 255, 0.95);
    }

    .payno-card-subtle {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.36) 0%, rgba(235, 247, 255, 0.2) 100%);
      backdrop-filter: blur(26px) saturate(145%);
      -webkit-backdrop-filter: blur(26px) saturate(145%);
      border: 1px solid rgba(255, 255, 255, 0.68);
      border-radius: 1rem;
      box-shadow: 
        0 6px 18px -4px rgba(12, 34, 62, 0.1),
        inset 0 1px 0.5px rgba(255, 255, 255, 0.8);
      transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .payno-card-subtle:hover {
      background: rgba(255, 255, 255, 0.58);
      border-color: #ffffff;
      transform: translateY(-1px);
      box-shadow: 0 10px 22px -4px rgba(56, 189, 248, 0.22), inset 0 1px 1px #ffffff;
    }

    /* ============================================================
       FROSTED FLOATING SIDEBAR (ULTRA-TRANSPARENT)
       ============================================================ */
    .payno-sidebar {
      background: linear-gradient(
        180deg,
        rgba(255, 255, 255, 0.34) 0%,
        rgba(224, 242, 254, 0.16) 50%,
        rgba(255, 255, 255, 0.26) 100%
      );
      backdrop-filter: blur(32px) saturate(160%);
      -webkit-backdrop-filter: blur(32px) saturate(160%);
      border: 1.5px solid rgba(255, 255, 255, 0.72);
      box-shadow: 
        0 18px 40px -8px rgba(12, 34, 62, 0.2),
        inset 0 1.5px 1px rgba(255, 255, 255, 0.85);
    }

    /* Navigation Icon Buttons */
    .nav-icon-btn {
      width: 42px;
      height: 42px;
      border-radius: 13px;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #0f294a;
      transition: all 0.28s cubic-bezier(0.22, 1, 0.36, 1);
      background: rgba(255, 255, 255, 0.24);
      border: 1px solid rgba(255, 255, 255, 0.45);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.6);
      cursor: pointer;
    }

    .nav-icon-btn:hover {
      color: #0369a1;
      background: rgba(255, 255, 255, 0.72);
      border-color: #ffffff;
      transform: translateY(-2px) scale(1.04);
      box-shadow: 
        0 8px 20px rgba(56, 189, 248, 0.3),
        0 0 14px rgba(255, 255, 255, 0.75);
    }

    /* Glowing Liquid White Pill Active State */
    .nav-icon-btn.active {
      background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
      color: #0369a1;
      border-color: #ffffff;
      transform: translateY(-1px);
      box-shadow: 
        0 0 22px rgba(255, 255, 255, 0.9),
        0 10px 22px -4px rgba(14, 165, 233, 0.42),
        inset 0 1px 1px #ffffff;
    }

    /* ============================================================
       LUMINOUS ARCTIC TELEMETRY CARD (3D GLASS REFLECTION)
       ============================================================ */
    .credit-card-gradient {
      position: relative;
      background: linear-gradient(
        135deg,
        rgba(18, 52, 92, 0.72) 0%,
        rgba(38, 108, 168, 0.56) 52%,
        rgba(125, 211, 252, 0.48) 100%
      );
      backdrop-filter: blur(30px) saturate(165%);
      -webkit-backdrop-filter: blur(30px) saturate(165%);
      border: 1.5px solid rgba(255, 255, 255, 0.82);
      box-shadow: 
        0 20px 42px -10px rgba(12, 38, 72, 0.42),
        0 0 24px rgba(125, 211, 252, 0.25),
        inset 0 1.5px 1.5px rgba(255, 255, 255, 0.85);
      transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease;
    }

    /* Diagonal Specular Glass Glare Sweep */
    .credit-card-gradient::after {
      content: '';
      position: absolute;
      top: -60%;
      left: -30%;
      width: 160%;
      height: 120%;
      background: linear-gradient(
        115deg,
        rgba(255, 255, 255, 0.32) 0%,
        rgba(255, 255, 255, 0.08) 42%,
        transparent 43%
      );
      pointer-events: none;
    }

    .credit-card-gradient:hover {
      transform: translateY(-3px);
      box-shadow: 
        0 24px 48px -10px rgba(12, 38, 72, 0.48),
        0 0 30px rgba(186, 230, 253, 0.45),
        inset 0 1.5px 2px rgba(255, 255, 255, 0.95);
    }

    /* ============================================================
       TRANSLUCENT & GLOWING BUTTONS
       ============================================================ */
    .arctic-pill-btn {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.88) 0%, rgba(240, 249, 255, 0.78) 100%);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      color: #091526;
      border: 1px solid #ffffff;
      box-shadow: 
        0 0 20px rgba(255, 255, 255, 0.65),
        0 6px 16px -2px rgba(14, 116, 144, 0.18),
        inset 0 1px 0 #ffffff;
      transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
    }

    .arctic-pill-btn:hover {
      background: #ffffff;
      transform: translateY(-2px);
      box-shadow: 
        0 0 28px rgba(255, 255, 255, 0.95),
        0 10px 22px -2px rgba(14, 165, 233, 0.32);
    }

    /* Custom Glass Scrollbar */
    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
    ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.62); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.3); }
    ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.92); }

    /* CAT Buttons inside Subject Cards */
    .cat-btn {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.45) 0%, rgba(235, 247, 255, 0.28) 100%);
      backdrop-filter: blur(16px);
      border: 1px solid rgba(255, 255, 255, 0.75);
      border-radius: 0.75rem;
      padding: 0.5rem 0.8rem;
      font-size: 0.72rem;
      font-weight: 700;
      color: #091526;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
      transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1);
      width: 100%;
      text-align: left;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .cat-btn:hover {
      background: rgba(255, 255, 255, 0.88);
      border-color: #ffffff;
      transform: translateX(2px);
      box-shadow: 0 6px 16px rgba(56, 189, 248, 0.25);
    }
    .cat-btn i { color: #0284c7; }

    /* Marks Table (Liquid Glass 2.0) */
    .marks-table th {
      background: rgba(255, 255, 255, 0.55);
      backdrop-filter: blur(18px);
      font-size: 0.66rem;
      text-transform: uppercase;
      letter-spacing: 0.07em;
      color: #0f294a;
      font-weight: 800;
      padding: 0.75rem 0.65rem;
      border-bottom: 1.5px solid rgba(255, 255, 255, 0.85);
    }
    .marks-table td {
      padding: 0.65rem 0.65rem;
      font-size: 0.76rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.42);
      transition: background 0.18s ease;
    }
    .marks-table tr:hover td { background: rgba(255, 255, 255, 0.48); }

    /* Glowing Cyan Accent Badge */
    .cyan-glow-dot {
      box-shadow: 0 0 10px #38bdf8, 0 0 22px #7dd3fc;
    }

    @media (max-width: 640px) {
      .arctic-shell { border-radius: 1.35rem; }
      .payno-card { border-radius: 1.1rem; }
      .credit-card-gradient { height: 124px; }
    }

    /* Animations */
    .fade-in { animation: fadeIn 0.28s cubic-bezier(0.22, 1, 0.36, 1); }
    @keyframes fadeIn {
      from { opacity: 0; transform: scale(0.96); }
      to { opacity: 1; transform: scale(1); }
    }
    .slide-up { animation: slideUp 0.35s cubic-bezier(0.22, 1, 0.36, 1); }
    @keyframes slideUp {
      from { opacity: 0; transform: translateY(12px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .spinner { animation: spin 0.8s linear infinite; }
    @keyframes spin { to { transform: rotate(360deg); } }

    @media (min-width: 768px) and (max-height: 850px) {
      .teacher-dashboard-frame { padding: 0.5rem !important; }
      .teacher-dashboard-shell { padding: 0.75rem !important; gap: 0.75rem !important; }
      .teacher-dashboard-content { min-height: 0; gap: 0.5rem !important; }
      .teacher-dashboard-content > header { gap: 0.5rem !important; }
      .teacher-dashboard-content > header h1 { font-size: 1.125rem !important; }
      .teacher-dashboard-content > header > div:last-child { gap: 0.5rem !important; }
      #dashboardAnalyticsView { gap: 0.5rem !important; }
      .dashboard-stat-grid,
      .dashboard-chart-grid { gap: 0.5rem !important; }
      .dashboard-stat-card,
      .dashboard-chart-card { padding: 0.65rem !important; }
      .dashboard-chart-card { min-height: 0 !important; }
      .dashboard-chart-grid { min-height: 0 !important; }
      .dashboard-grade-chart { height: 5rem !important; }
      .dashboard-attendance-chart { height: 6rem !important; }
      .dashboard-telemetry { gap: 0.5rem !important; }
      .dashboard-status-card { height: 7rem !important; padding: 0.65rem !important; }
      .dashboard-status-card .text-lg { font-size: 1rem !important; }
      .dashboard-control-card { padding: 0.65rem !important; }
      .dashboard-control-card button { padding: 0.4rem !important; }
      .dashboard-activity-card { padding: 0.65rem !important; }
      .dashboard-activity-card #recentActivity > div { padding: 0.4rem !important; }
    }
  </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body>
<div class="teacher-dashboard-frame w-full max-w-[1540px] p-2.5 md:p-5 h-full md:h-screen flex items-center justify-center relative z-10">
  <!-- Main Frosted Arctic Station Container -->
  <div class="teacher-dashboard-shell w-full h-full arctic-shell p-3.5 md:p-5 flex flex-col md:flex-row gap-4 relative overflow-y-auto md:overflow-hidden">

    <!-- Mobile overlay -->
    <div id="mobileOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/35 z-40 hidden md:hidden backdrop-blur-md"></div>

    <!-- SIDEBAR -->
    <aside id="sidebar" class="payno-sidebar fixed md:relative inset-y-0 left-0 z-50 w-20 md:w-[68px] rounded-2xl flex flex-col items-center justify-between py-5 shrink-0 -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out h-full">
      <div class="flex flex-col items-center gap-5 w-full">
        <!-- Station Emblem -->
        <div class="w-11 h-11 bg-white/85 backdrop-blur-md rounded-2xl flex items-center justify-center text-sky-900 text-lg font-bold shadow-lg shadow-sky-900/15 border border-white">
          <i class="fa-solid fa-graduation-cap"></i>
        </div>

        <!-- Navigation Links -->
        <nav class="flex flex-col items-center gap-2.5 w-full px-2">
          <a href="teacher_dashboard.php" id="nav-dashboard" class="nav-icon-btn active" title="Dashboard"><i class="fa-solid fa-house text-sm"></i></a>
          <a href="asses.php" class="nav-icon-btn" title="Assessments"><i class="fa-solid fa-file-lines text-sm"></i></a>
          <a href="teacher_marks_class.php" class="nav-icon-btn" title="CAT & Marks"><i class="fa-solid fa-pen-to-square text-sm"></i></a>
          <a href="attendance.php" id="nav-attendance" class="nav-icon-btn" title="Attendance"><i class="fa-solid fa-clipboard-user text-sm"></i></a>
          <a href="test.php" class="nav-icon-btn" title="Reports"><i class="fa-solid fa-chart-simple text-sm"></i></a>
          <a href="myclass.php" id="nav-students" class="nav-icon-btn" title="Students"><i class="fa-solid fa-user-graduate text-sm"></i></a>
          <a href="view_all_marks.php" id="nav-subjects" class="nav-icon-btn" title="All Marks"><i class="fa-solid fa-table text-sm"></i></a>
          <a href="computer_manager.php" class="nav-icon-btn" title="Permissions"><i class="fa-solid fa-user-shield text-sm"></i></a>
          <a href="Teacher transactions.php" class="nav-icon-btn" title="Financial"><i class="fa-solid fa-coins text-sm"></i></a>
          <a href="discipline.php" id="nav-discipline" class="nav-icon-btn" title="Student discipline"><i class="fa-solid fa-scale-balanced text-sm"></i></a>
        </nav>
      </div>

      <div class="flex flex-col items-center gap-2.5 w-full px-2">
        <button class="nav-icon-btn" title="Settings" onclick="showToast('Settings page coming soon!', 'bg-sky-900')">
          <i class="fa-solid fa-gear text-sm"></i>
        </button>
        <a href="teacher_logout.php" class="nav-icon-btn text-rose-600 hover:text-rose-700 hover:bg-rose-100/85" title="Logout">
          <i class="fa-solid fa-right-from-bracket text-sm"></i>
        </a>
      </div>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <div class="teacher-dashboard-content flex-1 flex flex-col min-w-0 h-full gap-3.5 overflow-y-auto pr-0 md:pr-1">

      <!-- TOP HEADER BAR -->
      <header class="flex flex-wrap justify-between items-center gap-3 shrink-0 px-0.5">
        <div class="flex items-center gap-3 flex-1 min-w-[200px]">
          <button onclick="toggleSidebar()" class="md:hidden text-slate-900 p-2.5 rounded-xl bg-white/55 backdrop-blur-md shadow-sm border border-white/80">
            <i class="fa-solid fa-bars text-sm"></i>
          </button>
          <div>
            <h1 class="arctic-heading text-lg md:text-2xl font-bold text-white tracking-wider uppercase drop-shadow-[0_2px_10px_rgba(12,38,72,0.28)]">
              KIVUHILLS RESEARCH &amp; ACADEMY
            </h1>
          </div>
        </div>

        <div class="flex items-center gap-2.5">
          <!-- Frosted Search Input -->
          <div class="relative hidden sm:block w-48 md:w-60">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-700 text-xs"></i>
            <input type="text" id="searchInput" placeholder="Search subjects..." class="w-full bg-white/38 backdrop-blur-2xl border border-white/75 rounded-xl pl-9 pr-3 py-1.5 text-xs font-semibold text-slate-900 placeholder-slate-700 shadow-inner focus:outline-none focus:bg-white/75 focus:ring-2 focus:ring-white transition" onkeyup="filterSubjects()">
          </div>

          <button onclick="refreshData()" class="payno-card-subtle px-3.5 py-1.5 text-xs font-bold text-slate-900 flex items-center gap-2">
            <i class="fa-solid fa-rotate text-xs text-sky-700" id="refreshIcon"></i>
            <span class="hidden sm:inline">Sync</span>
          </button>

          <button class="relative payno-card-subtle p-2 text-slate-900">
            <i class="fa-regular fa-bell text-xs"></i>
            <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-sky-400 rounded-full cyan-glow-dot"></span>
          </button>

          <div class="flex items-center gap-2 pl-1">
            <img src="<?php echo $teacherImage; ?>" alt="Profile" class="w-9 h-9 rounded-full object-cover ring-2 ring-white/90 shadow-lg shadow-sky-950/20">
          </div>
        </div>
      </header>

      <!-- SUB-HEADER / VIEW SWITCHER BAR -->
      <div class="flex flex-wrap justify-between items-center px-1 shrink-0 gap-2">
        <div>
          <h2 id="pageTitle" class="arctic-heading text-sm md:text-base font-bold text-slate-950 uppercase tracking-wider">Teacher Overview</h2>
          <p id="pageSubtitle" class="text-[11px] font-semibold text-slate-800/90">Live telemetry, academic analytics, and subject modules.</p>
        </div>

        <!-- Quick View Pill Tabs -->
        <div class="flex items-center gap-1.5 bg-white/25 backdrop-blur-2xl p-1 rounded-xl border border-white/65 shadow-sm">
          <button onclick="switchView('dashboard')" class="arctic-pill-btn px-3.5 py-1 rounded-lg text-[10px] font-extrabold uppercase tracking-wider">
            Overview
          </button>
          <button onclick="switchView('subjects')" class="px-3.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider text-slate-900 hover:bg-white/55 transition">
            Subjects
          </button>
          <button onclick="switchView('create-cat')" class="px-3.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider text-slate-900 hover:bg-white/55 transition">
            + New CAT
          </button>
        </div>
      </div>

      <!-- DASHBOARD VIEW -->
      <div id="dashboardAnalyticsView" class="flex-1 flex flex-col gap-3.5 min-h-0">
        <!-- Telemetry Stat Panels -->
        <div class="dashboard-stat-grid grid grid-cols-2 sm:grid-cols-4 gap-3.5 shrink-0">
          <div class="dashboard-stat-card payno-card p-4 flex flex-col justify-between relative overflow-hidden">
            <div class="flex justify-between items-start">
              <div>
                <span class="arctic-heading text-[10px] font-bold text-slate-800 tracking-wider uppercase">Total Subjects</span>
                <h3 id="statSubjects" class="text-2xl font-black text-slate-950 mt-0.5">-</h3>
              </div>
              <div class="w-9 h-9 rounded-xl bg-white/55 backdrop-blur-md border border-white/85 text-sky-800 flex items-center justify-center text-xs shadow-sm">
                <i class="fa-solid fa-book"></i>
              </div>
            </div>
            <div class="mt-2.5 h-1.5 w-full bg-white/35 rounded-full overflow-hidden border border-white/40">
              <div class="h-full bg-gradient-to-r from-sky-400 to-white w-3/4 rounded-full cyan-glow-dot"></div>
            </div>
          </div>

          <div class="dashboard-stat-card payno-card p-4 flex flex-col justify-between relative overflow-hidden">
            <div class="flex justify-between items-start">
              <div>
                <span class="arctic-heading text-[10px] font-bold text-slate-800 tracking-wider uppercase">Total Classes</span>
                <h3 id="statClasses" class="text-2xl font-black text-slate-950 mt-0.5">-</h3>
              </div>
              <div class="w-9 h-9 rounded-xl bg-white/55 backdrop-blur-md border border-white/85 text-sky-800 flex items-center justify-center text-xs shadow-sm">
                <i class="fa-solid fa-chalkboard-user"></i>
              </div>
            </div>
            <div class="mt-2.5 h-1.5 w-full bg-white/35 rounded-full overflow-hidden border border-white/40">
              <div class="h-full bg-gradient-to-r from-cyan-400 to-white w-2/3 rounded-full cyan-glow-dot"></div>
            </div>
          </div>

          <div class="dashboard-stat-card payno-card p-4 flex flex-col justify-between relative overflow-hidden">
            <div class="flex justify-between items-start">
              <div>
                <span class="arctic-heading text-[10px] font-bold text-slate-800 tracking-wider uppercase">Total Students</span>
                <h3 id="statStudents" class="text-2xl font-black text-slate-950 mt-0.5">-</h3>
              </div>
              <div class="w-9 h-9 rounded-xl bg-white/55 backdrop-blur-md border border-white/85 text-sky-800 flex items-center justify-center text-xs shadow-sm">
                <i class="fa-solid fa-user-graduate"></i>
              </div>
            </div>
            <div class="mt-2.5 h-1.5 w-full bg-white/35 rounded-full overflow-hidden border border-white/40">
              <div class="h-full bg-gradient-to-r from-sky-300 to-white w-4/5 rounded-full cyan-glow-dot"></div>
            </div>
          </div>

          <div class="dashboard-stat-card payno-card p-4 flex flex-col justify-between relative overflow-hidden">
            <div class="flex justify-between items-start">
              <div>
                <span class="arctic-heading text-[10px] font-bold text-slate-800 tracking-wider uppercase">Total CATs</span>
                <h3 id="statCats" class="text-2xl font-black text-slate-950 mt-0.5">-</h3>
              </div>
              <div class="w-9 h-9 rounded-xl bg-white/55 backdrop-blur-md border border-white/85 text-sky-800 flex items-center justify-center text-xs shadow-sm">
                <i class="fa-solid fa-file-pen"></i>
              </div>
            </div>
            <div class="mt-2.5 h-1.5 w-full bg-white/35 rounded-full overflow-hidden border border-white/40">
              <div class="h-full bg-white w-1/2 rounded-full cyan-glow-dot"></div>
            </div>
          </div>
        </div>

        <!-- Luminous Charts Row -->
        <div class="dashboard-chart-grid grid grid-cols-1 lg:grid-cols-3 gap-3.5 flex-1 min-h-[215px]">
          <!-- Donut Chart Panel -->
          <div class="dashboard-chart-card payno-card p-4 flex flex-col justify-between h-full min-h-[195px]">
            <div class="flex justify-between items-start">
              <div>
                <h3 class="arctic-heading text-xs font-bold text-slate-950 uppercase tracking-wider">Grade Observation</h3>
                <p class="text-[10px] text-slate-800 font-semibold">Student performance index</p>
              </div>
              <span class="w-2.5 h-2.5 rounded-full bg-sky-300 border border-white cyan-glow-dot"></span>
            </div>
            <div class="dashboard-grade-chart relative h-28 my-auto"><canvas id="gradeCircleChart"></canvas></div>
            <div class="pt-2.5 border-t border-white/55 grid grid-cols-3 text-center text-[10px]">
              <div><span class="block font-black text-slate-950">65%</span><span class="text-slate-800 font-bold">Pass</span></div>
              <div><span class="block font-black text-sky-900">25%</span><span class="text-slate-800 font-bold">Avg</span></div>
              <div><span class="block font-black text-rose-800">10%</span><span class="text-slate-800 font-bold">Help</span></div>
            </div>
          </div>

          <!-- Luminous Wave/Bar Analytics Panel -->
          <div class="dashboard-chart-card payno-card p-4 lg:col-span-2 flex flex-col justify-between h-full min-h-[195px]">
            <div class="flex justify-between items-center flex-wrap">
              <div>
                <h3 class="arctic-heading text-xs font-bold text-slate-950 uppercase tracking-wider">Attendance Analytics</h3>
                <p class="text-[10px] text-slate-800 font-semibold">Weekly presence wave telemetry (%)</p>
              </div>
              <span class="text-[10px] font-extrabold text-sky-950 bg-white/75 backdrop-blur-md border border-white px-3 py-0.5 rounded-full shadow-sm flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-ping"></span>
                LIVE STREAM
              </span>
            </div>
            <div class="dashboard-attendance-chart h-36 w-full my-auto"><canvas id="attendanceBarChart"></canvas></div>
          </div>
        </div>
      </div>

      <!-- SUBJECTS CONTAINER -->
      <div id="subjectsContainer" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 overflow-y-auto hidden"></div>

      <!-- CREATE CAT VIEW -->
      <div id="createCatView" class="flex-1 flex flex-col gap-3 hidden">
        <div class="payno-card p-5 max-w-2xl mx-auto w-full">
          <h3 class="arctic-heading text-sm font-bold text-slate-950 uppercase tracking-wider mb-4">
            <i class="fa-solid fa-plus-circle mr-2 text-sky-800"></i>Create New CAT Module
          </h3>
          <form id="createCatForm" onsubmit="submitCreateCat(event)" class="space-y-4">
            <div>
              <label class="text-xs font-bold text-slate-900 block mb-1">CAT Name *</label>
              <input type="text" id="catNameInput" required placeholder="e.g. CAT 1 Algebra" class="w-full bg-white/45 backdrop-blur-md border border-white/80 rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-950 placeholder-slate-600 focus:outline-none focus:bg-white/85 focus:ring-2 focus:ring-sky-400 transition">
            </div>
            <div>
              <label class="text-xs font-bold text-slate-900 block mb-1">Subject *</label>
              <select id="catSubjectSelect" required class="w-full bg-white/45 backdrop-blur-md border border-white/80 rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-950 focus:outline-none focus:bg-white/85 focus:ring-2 focus:ring-sky-400 transition">
                <option value="">Select Subject</option>
              </select>
            </div>
            <div>
              <label class="text-xs font-bold text-slate-900 block mb-1">Class *</label>
              <select id="catClassSelect" required class="w-full bg-white/45 backdrop-blur-md border border-white/80 rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-950 focus:outline-none focus:bg-white/85 focus:ring-2 focus:ring-sky-400 transition">
                <option value="">Select Class</option>
              </select>
            </div>
            <div>
              <label class="text-xs font-bold text-slate-900 block mb-1">Total Marks *</label>
              <input type="number" id="catTotalMarks" required min="1" value="20" class="w-full bg-white/45 backdrop-blur-md border border-white/80 rounded-xl px-3.5 py-2 text-sm font-semibold text-slate-950 focus:outline-none focus:bg-white/85 focus:ring-2 focus:ring-sky-400 transition">
            </div>
            <button type="submit" class="w-full arctic-pill-btn font-extrabold py-2.5 rounded-xl flex items-center justify-center gap-2 text-xs uppercase tracking-wider">
              <i class="fa-solid fa-plus text-sky-700"></i> Create CAT
            </button>
          </form>
          <div id="createCatResult" class="mt-3 hidden"></div>
        </div>
      </div>

      <!-- STUDENTS VIEW -->
      <div id="studentsView" class="flex-1 flex flex-col gap-3 hidden">
        <div class="payno-card p-4">
          <h3 class="arctic-heading text-sm font-bold text-slate-950 uppercase tracking-wider mb-3">
            <i class="fa-solid fa-user-group mr-2 text-sky-800"></i>My Students
          </h3>
          <div id="studentsList" class="space-y-2.5 max-h-[400px] overflow-y-auto">
            <p class="text-xs font-semibold text-slate-800">Select a subject and class to view students.</p>
          </div>
        </div>
      </div>

      <!-- ATTENDANCE VIEW -->
      <div id="attendanceView" class="flex-1 flex flex-col gap-3 hidden">
        <div class="payno-card p-4">
          <h3 class="arctic-heading text-sm font-bold text-slate-950 uppercase tracking-wider mb-3">
            <i class="fa-solid fa-clipboard-user mr-2 text-sky-800"></i>Attendance
          </h3>
          <p class="text-xs font-semibold text-slate-800">Attendance features coming soon.</p>
        </div>
      </div>

    </div> <!-- END MAIN CONTENT -->

    <!-- RIGHT TELEMETRY SIDEBAR -->
    <div class="dashboard-telemetry w-full md:w-64 lg:w-72 flex flex-col gap-3.5 shrink-0 h-auto lg:h-full justify-between">

      <!-- Academic Status Beacon Card -->
      <div class="dashboard-status-card credit-card-gradient text-white p-4 rounded-2xl flex flex-col justify-between h-36 relative overflow-hidden shrink-0">
        <div class="flex justify-between items-center relative z-10">
          <span class="arctic-heading text-[10px] font-bold tracking-widest text-sky-100 uppercase">KIVUHILLS STATION</span>
          <i class="fa-solid fa-satellite-dish text-lg text-white drop-shadow"></i>
        </div>
        <div class="my-1 relative z-10">
          <span class="text-[9px] text-sky-100 uppercase tracking-wider block font-bold">Active Academic Period</span>
          <p class="arctic-heading text-lg font-bold tracking-tight text-white drop-shadow-sm">Term 1 (2026)</p>
        </div>
        <div class="flex justify-between items-end text-[10px] text-sky-100 relative z-10 font-semibold">
          <span class="flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-emerald-300 cyan-glow-dot"></span>
            Status: <strong class="text-white font-extrabold">Online</strong>
          </span>
          <span class="font-extrabold text-white bg-white/20 backdrop-blur-md px-2.5 py-0.5 rounded-lg border border-white/45">
            <?php echo date('M d, Y'); ?>
          </span>
        </div>
      </div>

      <!-- Quick Control Panel -->
      <div class="dashboard-control-card payno-card p-3.5 space-y-2.5 shrink-0">
        <h3 class="arctic-heading text-[11px] font-bold text-slate-950 uppercase tracking-wider">
          Control Modules
        </h3>

        <div class="grid grid-cols-5 gap-1.5">
          <!-- Computer Manager -->
          <button 
            onclick="window.location.href='/nyacyina/teacher/computer_manager.php'"
            class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-white/32 hover:bg-white/75 backdrop-blur-md border border-white/65 text-slate-900 transition duration-200 hover:-translate-y-0.5 shadow-sm"
            title="Computer Manager"
          >
            <div class="w-7 h-7 rounded-full bg-white/90 text-sky-800 flex items-center justify-center text-[11px] shadow-sm border border-white">
              <i class="fa-solid fa-user-gear"></i>
            </div>
            <span class="text-[9px] font-extrabold">Permissions</span>
          </button>

          <!-- All Marks -->
          <button 
            onclick="window.location.href='/nyacyina/teacher/full_report.php'"
            class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-white/32 hover:bg-white/75 backdrop-blur-md border border-white/65 text-slate-900 transition duration-200 hover:-translate-y-0.5 shadow-sm"
            title="All Marks"
          >
            <div class="w-7 h-7 rounded-full bg-white/90 text-sky-700 flex items-center justify-center text-[11px] shadow-sm border border-white">
              <i class="fa-solid fa-chart-column"></i>
            </div>
            <span class="text-[9px] font-extrabold">All Marks</span>
          </button>

          <!-- Attendance -->
          <button 
            onclick="window.location.href='/nyacyina/teacher/attendance.php'"
            class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-white/32 hover:bg-white/75 backdrop-blur-md border border-white/65 text-slate-900 transition duration-200 hover:-translate-y-0.5 shadow-sm"
            title="Attendance"
          >
            <div class="w-7 h-7 rounded-full bg-white/90 text-sky-700 flex items-center justify-center text-[11px] shadow-sm border border-white">
              <i class="fa-solid fa-calendar-check"></i>
            </div>
            <span class="text-[9px] font-extrabold">Attendance</span>
          </button>

          <!-- Transactions -->
          <button 
            onclick="window.location.href='/nyacyina/teacher/Teacher%20transactions.php'"
            class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-white/32 hover:bg-white/75 backdrop-blur-md border border-white/65 text-slate-900 transition duration-200 hover:-translate-y-0.5 shadow-sm"
            title="Transactions"
          >
            <div class="w-7 h-7 rounded-full bg-white/90 text-sky-700 flex items-center justify-center text-[11px] shadow-sm border border-white">
              <i class="fa-solid fa-database"></i>
            </div>
            <span class="text-[9px] font-extrabold">Logs</span>
          </button>

          <!-- Student Conduct -->
          <button 
            onclick="window.location.href='/nyacyina/teacher/discipline.php'"
            class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-white/32 hover:bg-white/75 backdrop-blur-md border border-white/65 text-slate-900 transition duration-200 hover:-translate-y-0.5 shadow-sm"
            title="Student Conduct"
          >
            <div class="w-7 h-7 rounded-full bg-white/90 text-rose-700 flex items-center justify-center text-[11px] shadow-sm border border-white">
              <i class="fa-solid fa-scale-balanced"></i>
            </div>
            <span class="text-[9px] font-extrabold">Conduct</span>
          </button>
        </div>
      </div>

      <!-- Recent Activity Log Panel -->
      <div class="dashboard-activity-card payno-card p-3.5 flex-1 flex flex-col justify-between overflow-hidden min-h-0">
        <div class="flex justify-between items-center mb-2">
          <h3 class="arctic-heading text-[11px] font-bold text-slate-950 uppercase tracking-wider">Telemetry Log</h3>
          <a href="#" class="text-[10px] font-extrabold text-sky-900 hover:underline">View All</a>
        </div>
        <div id="recentActivity" class="space-y-2 overflow-y-auto pr-1">
          <div class="flex items-center justify-between p-2.5 rounded-xl bg-white/28 backdrop-blur-md border border-white/55 hover:bg-white/62 transition">
            <div class="flex items-center gap-2.5">
              <div class="w-7 h-7 rounded-full bg-white/90 text-sky-700 flex items-center justify-center text-[10px] shadow-sm border border-white">
                <i class="fa-solid fa-pen"></i>
              </div>
              <div>
                <h4 class="text-[11px] font-extrabold text-slate-950">Math Grade</h4>
                <p class="text-[9px] font-semibold text-slate-700">Class 4A • 10:30</p>
              </div>
            </div>
            <span class="text-[10px] font-extrabold text-sky-900 bg-white/75 border border-white px-2 py-0.5 rounded-full shadow-sm">+Synced</span>
          </div>

          <div class="flex items-center justify-between p-2.5 rounded-xl bg-white/28 backdrop-blur-md border border-white/55 hover:bg-white/62 transition">
            <div class="flex items-center gap-2.5">
              <div class="w-7 h-7 rounded-full bg-white/90 text-sky-700 flex items-center justify-center text-[10px] shadow-sm border border-white">
                <i class="fa-solid fa-check"></i>
              </div>
              <div>
                <h4 class="text-[11px] font-extrabold text-slate-950">Physics Attend.</h4>
                <p class="text-[9px] font-semibold text-slate-700">Class 5B • Yest.</p>
              </div>
            </div>
            <span class="text-[10px] font-bold text-slate-800">Verified</span>
          </div>
        </div>
      </div>

    </div> <!-- END RIGHT SIDEBAR -->

  </div> <!-- END MAIN ARCTIC CONTAINER -->
</div> <!-- END OUTER WRAPPER -->

<!-- ===== CAT MARKS MODAL (ARCTIC LIQUID GLASS 2.0) ===== -->
<div id="catMarksModal" class="fixed inset-0 bg-slate-950/35 backdrop-blur-lg z-50 hidden flex items-center justify-center p-3">
  <div class="arctic-shell w-full max-w-4xl max-h-[85vh] bg-gradient-to-br from-white/65 via-sky-50/45 to-white/55 backdrop-blur-3xl shadow-2xl flex flex-col overflow-hidden fade-in">
    <div class="flex items-center justify-between p-4 border-b border-white/70 bg-white/25 shrink-0">
      <div>
        <h3 id="modalCatTitle" class="arctic-heading text-base font-bold text-slate-950 uppercase">CAT Name</h3>
        <p id="modalCatMeta" class="text-[11px] font-bold text-slate-800">Class · Subject</p>
      </div>
      <button onclick="closeCatMarksModal()" class="text-slate-800 hover:text-slate-950 p-2 rounded-xl bg-white/55 hover:bg-white border border-white/80 transition shadow-sm">
        <i class="fa-solid fa-xmark text-base"></i>
      </button>
    </div>
    <div class="flex-1 overflow-y-auto p-4">
      <div class="flex justify-between items-center mb-3">
        <span class="text-xs font-bold text-slate-800"><i class="fa-regular fa-users mr-1 text-sky-800"></i> <span id="studentCount">0</span> students</span>
        <span class="text-xs font-bold text-slate-800 bg-white/50 px-2.5 py-1 rounded-lg border border-white/75">Max Marks: <span id="modalMaxMarks" class="font-extrabold text-sky-950">20</span></span>
      </div>
      <div id="modalLoading" class="text-center py-8">
        <i class="fa-solid fa-spinner spinner text-sky-800 text-xl"></i>
        <p class="text-xs text-slate-800 mt-2 font-bold">Loading marks...</p>
      </div>
      <div class="rounded-2xl overflow-hidden border border-white/70 bg-white/25 backdrop-blur-md">
        <table class="w-full text-left marks-table hidden" id="marksTable">
          <thead>
            <tr><th>Reg Code</th><th>Student Name</th><th>Marks</th><th>Max</th></tr>
          </thead>
          <tbody id="modalMarksBody"></tbody>
        </table>
      </div>
    </div>
    <div class="p-3.5 border-t border-white/70 bg-white/25 flex justify-end gap-2.5 shrink-0">
      <button onclick="closeCatMarksModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-800 bg-white/55 hover:bg-white/85 border border-white/80 transition">Close</button>
      <button onclick="saveMarksFromModal()" class="arctic-pill-btn px-4 py-2 rounded-xl text-xs font-extrabold flex items-center gap-2">
        <i class="fa-solid fa-floppy-disk text-sky-700"></i> Save Marks
      </button>
    </div>
  </div>
</div>

<!-- Toast -->
<div id="toastNotification" class="hidden fixed bottom-4 right-4 z-50 px-4 py-2.5 rounded-xl shadow-2xl text-white text-xs font-bold flex items-center gap-2 transition-all backdrop-blur-2xl border border-white/55"></div>

<script>
  // ============================================================
  // GLOBALS
  // ============================================================
  let isRefreshing = false;
  let circleChartInstance = null, barChartInstance = null;
  let currentModalCat = null;
  let allSubjects = [];
  let allClasses = [];
  let allCats = [];

  // ============================================================
  // API BASE URL
  // ============================================================
  const API_BASE = '/nyacyina/teacher/api/';

  // ============================================================
  // SIDEBAR TOGGLE
  // ============================================================
  function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('mobileOverlay');
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
  }

  // ============================================================
  // SET ACTIVE NAV ITEM
  // ============================================================
  function setActiveNav(pageName) {
    document.querySelectorAll('.nav-icon-btn').forEach(btn => btn.classList.remove('active'));
    const navMap = {
      'teacher_dashboard': 0,
      'asses': 1,
      'teacher_marks_class': 2,
      'attendance': 3,
      'test': 4,
      'myclass': 5,
      'view_all_marks': 6,
      'computer_manager': 7,
      'Teacher transactions': 8,
      'discipline': 9
    };
    const navBtns = document.querySelectorAll('.nav-icon-btn');
    const index = navMap[pageName];
    if (index !== undefined && navBtns[index]) {
      navBtns[index].classList.add('active');
    } else if (navBtns[0]) {
      navBtns[0].classList.add('active');
    }
  }

  // ============================================================
  // SWITCH VIEW
  // ============================================================
  function switchView(viewName) {
    document.querySelectorAll('.nav-icon-btn').forEach(el => el.classList.remove('active'));
    
    const analyticsView = document.getElementById('dashboardAnalyticsView');
    const subjectsContainer = document.getElementById('subjectsContainer');
    const createCatView = document.getElementById('createCatView');
    const studentsView = document.getElementById('studentsView');
    const attendanceView = document.getElementById('attendanceView');

    // Hide all views
    analyticsView.classList.add('hidden');
    subjectsContainer.classList.add('hidden');
    createCatView.classList.add('hidden');
    studentsView.classList.add('hidden');
    attendanceView.classList.add('hidden');

    const titles = {
      'dashboard': { title: 'Teacher Overview', subtitle: 'Live telemetry, academic analytics, and subject modules.', el: analyticsView },
      'subjects': { title: 'My Assigned Subjects', subtitle: 'View and manage all your teaching modules.', el: subjectsContainer },
      'create-cat': { title: 'Create CAT', subtitle: 'Create a new Continuous Assessment Test.', el: createCatView },
      'students': { title: 'My Students', subtitle: 'View students across your classes.', el: studentsView },
      'attendance': { title: 'Attendance', subtitle: 'Track and manage student attendance.', el: attendanceView }
    };

    if (titles[viewName]) {
      const t = titles[viewName];
      document.getElementById('pageTitle').textContent = t.title;
      document.getElementById('pageSubtitle').textContent = t.subtitle;
      t.el.classList.remove('hidden');
      
      const navMap = {
        'dashboard': 'nav-dashboard',
        'subjects': 'nav-subjects',
        'create-cat': 'nav-create-cat',
        'students': 'nav-students',
        'attendance': 'nav-attendance'
      };
      if (navMap[viewName] && document.getElementById(navMap[viewName])) {
        document.getElementById(navMap[viewName]).classList.add('active');
      }
    }

    if (viewName === 'subjects') {
      loadTeacherData();
    } else if (viewName === 'create-cat') {
      populateCatForm();
    } else if (viewName === 'students') {
      loadStudents();
    }

    if (window.innerWidth < 768) {
      const sidebar = document.getElementById('sidebar');
      if (!sidebar.classList.contains('-translate-x-full')) toggleSidebar();
    }
  }

  // ============================================================
  // INIT CHARTS (Luminous Arctic Liquid Glass 2.0 Styling)
  // ============================================================
  function initCharts() {
    const ctxCircle = document.getElementById('gradeCircleChart').getContext('2d');
    if (circleChartInstance) circleChartInstance.destroy();
    circleChartInstance = new Chart(ctxCircle, {
      type: 'doughnut',
      data: {
        labels: ['Pass', 'Average', 'Needs Improvement'],
        datasets: [{
          data: [65, 25, 10],
          backgroundColor: ['rgba(255, 255, 255, 0.94)', 'rgba(56, 189, 248, 0.88)', 'rgba(12, 74, 110, 0.78)'],
          borderWidth: 2,
          borderColor: 'rgba(255, 255, 255, 0.75)',
          hoverOffset: 5
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: 'rgba(15, 23, 42, 0.82)',
            titleFont: { family: 'Plus Jakarta Sans', size: 11, weight: 'bold' },
            bodyFont: { family: 'Plus Jakarta Sans', size: 11 },
            padding: 10,
            cornerRadius: 10
          }
        },
        cutout: '76%'
      }
    });

    const ctxBar = document.getElementById('attendanceBarChart').getContext('2d');
    if (barChartInstance) barChartInstance.destroy();

    const waveGradient = ctxBar.createLinearGradient(0, 0, 0, 155);
    waveGradient.addColorStop(0, 'rgba(255, 255, 255, 0.88)');
    waveGradient.addColorStop(0.55, 'rgba(125, 211, 252, 0.52)');
    waveGradient.addColorStop(1, 'rgba(56, 189, 248, 0.04)');

    barChartInstance = new Chart(ctxBar, {
      type: 'line',
      data: {
        labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
        datasets: [{
          label: 'Attendance %',
          data: [92, 88, 95, 91, 86],
          borderColor: '#ffffff',
          borderWidth: 3,
          backgroundColor: waveGradient,
          fill: true,
          tension: 0.44,
          pointBackgroundColor: '#ffffff',
          pointBorderColor: '#0284c7',
          pointBorderWidth: 2.5,
          pointRadius: 4.5,
          pointHoverRadius: 6.5
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: {
            beginAtZero: true,
            max: 100,
            grid: { color: 'rgba(255, 255, 255, 0.35)' },
            ticks: { font: { size: 9, weight: 'bold' }, color: '#091526' }
          },
          x: {
            grid: { display: false },
            ticks: { font: { size: 9, weight: 'bold' }, color: '#091526' }
          }
        },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: 'rgba(15, 23, 42, 0.82)',
            titleFont: { family: 'Plus Jakarta Sans', size: 11, weight: 'bold' },
            bodyFont: { family: 'Plus Jakarta Sans', size: 11 },
            padding: 10,
            cornerRadius: 10
          }
        }
      }
    });
  }

  // ============================================================
  // LOAD TEACHER DATA (Subjects, Classes, CATs)
  // ============================================================
  async function loadTeacherData() {
    const container = document.getElementById('subjectsContainer');
    container.classList.remove('hidden');

    try {
      const response = await fetch(API_BASE + 'get_teacher_data_api.php');
      const data = await response.json();

      if (!data.success) {
        throw new Error(data.message || 'Failed to load teacher data');
      }

      allSubjects = data.subjects || [];
      allClasses = data.classes || [];

      document.getElementById('statSubjects').textContent = data.total_subjects || 0;
      document.getElementById('statClasses').textContent = data.total_classes || 0;
      document.getElementById('statStudents').textContent =
        data.total_students !== undefined ? data.total_students : 0;

      await loadCats();
      renderSubjects(data.subjects || []);
      populateCatForm();

    } catch (err) {
      console.error('Error loading teacher data:', err);
      container.innerHTML = `
        <div class="col-span-full payno-card border-rose-200 p-6 text-center">
          <i class="fa-solid fa-triangle-exclamation text-xl text-rose-600 mb-1"></i>
          <h4 class="text-xs font-bold text-slate-950">Failed to load data</h4>
          <p class="text-[10px] text-slate-800 mt-0.5">${err.message}</p>
          <button onclick="loadTeacherData()" class="mt-3 arctic-pill-btn px-4 py-1.5 text-xs font-bold rounded-lg">Retry</button>
        </div>
      `;
    }
  }

  // ============================================================
  // LOAD CATs
  // ============================================================
  async function loadCats() {
    try {
      const response = await fetch(API_BASE + 'get_cats_api.php');
      const data = await response.json();

      if (data.success) {
        allCats = data.cats || [];
        document.getElementById('statCats').textContent = allCats.length;
      } else {
        throw new Error(data.message || 'Failed to load CATs');
      }
    } catch (err) {
      console.error('Error loading CATs:', err);
    }
  }

  // ============================================================
  // RENDER SUBJECTS
  // ============================================================
  function renderSubjects(subjects) {
    const container = document.getElementById('subjectsContainer');
    
    if (!subjects || subjects.length === 0) {
      container.innerHTML = `
        <div class="col-span-full payno-card p-6 text-center">
          <i class="fa-solid fa-folder-open text-2xl text-slate-700 mb-1"></i>
          <h4 class="text-xs font-bold text-slate-950">No Subjects Assigned</h4>
          <p class="text-[10px] text-slate-800 mt-0.5">There are currently no active subject assignments under your teacher account.</p>
        </div>
      `;
      return;
    }

    container.innerHTML = '';
    
    subjects.forEach(item => {
      const subjectCats = allCats.filter(c => 
        c.subject_name && c.subject_name.toLowerCase() === item.subject_name.toLowerCase()
      );

      const catsHtml = (subjectCats && subjectCats.length > 0) 
        ? subjectCats.map(c => `
            <button onclick="openCatMarksModal('${encodeURIComponent(JSON.stringify({
              ...c, 
              subject: item.subject_name, 
              class: c.class_name || item.class_name || 'Class',
              file_path: c.file_path || ''
            }))}')" class="cat-btn mt-1 text-xs">
              <span><i class="fa-regular fa-file-lines mr-1.5"></i>${c.cat_name || 'CAT'}</span>
              <i class="fa-solid fa-chevron-right text-[8px]"></i>
            </button>
          `).join('')
        : '<span class="text-[10px] text-slate-700 italic">No CATs assigned</span>';

      const card = document.createElement('div');
      card.className = 'payno-card p-4 flex flex-col justify-between transition duration-200 slide-up';
      card.innerHTML = `
        <div class="flex items-start justify-between">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-white/65 backdrop-blur-md border border-white text-sky-800 flex items-center justify-center font-bold text-sm shadow-sm">
              <i class="fa-solid fa-book-bookmark"></i>
            </div>
            <div>
              <h3 class="text-xs font-extrabold text-slate-950">${item.subject_name || 'Unknown Subject'}</h3>
              <p class="text-[10px] font-semibold text-slate-700">Code: ${item.subject_code || 'N/A'}</p>
            </div>
          </div>
          <span class="text-[9px] font-extrabold text-sky-950 bg-white/75 backdrop-blur-md border border-white px-2.5 py-0.5 rounded-full shadow-sm">${subjectCats.length} CATs</span>
        </div>
        <div class="mt-2.5 space-y-1">
          ${catsHtml}
        </div>
        <div class="mt-3 pt-2.5 border-t border-white/55 flex items-center justify-between">
          <span class="text-[10px] font-semibold text-slate-800">
            <i class="fa-regular fa-clock mr-1"></i>${item.assigned_at || 'Recently assigned'}
          </span>
          <button onclick="showToast('Opening marks for ${item.subject_name}...', 'bg-sky-900')" class="arctic-pill-btn text-[11px] font-extrabold px-3 py-1 rounded-lg flex items-center gap-1">
            <i class="fa-solid fa-pen-to-square text-sky-700"></i> Marks
          </button>
        </div>
      `;
      container.appendChild(card);
    });
  }

  // ============================================================
  // POPULATE CAT FORM DROPDOWNS
  // ============================================================
  function populateCatForm() {
    const subjectSelect = document.getElementById('catSubjectSelect');
    const classSelect = document.getElementById('catClassSelect');

    if (allSubjects.length > 0) {
      subjectSelect.innerHTML = '<option value="">Select Subject</option>' + 
        allSubjects.map(s => `<option value="${s.subject_name}">${s.subject_name} (${s.subject_code || ''})</option>`).join('');
    }

    if (allClasses.length > 0) {
      classSelect.innerHTML = '<option value="">Select Class</option>' + 
        allClasses.map(c => `<option value="${c.class_id}">${c.class_name}</option>`).join('');
    }
  }

  // ============================================================
  // CREATE CAT SUBMISSION
  // ============================================================
  async function submitCreateCat(event) {
    event.preventDefault();
    
    const catName = document.getElementById('catNameInput').value.trim();
    const subjectName = document.getElementById('catSubjectSelect').value;
    const classId = document.getElementById('catClassSelect').value;
    const totalMarks = document.getElementById('catTotalMarks').value;

    const resultDiv = document.getElementById('createCatResult');
    resultDiv.className = 'mt-3 hidden';

    if (!catName || !subjectName || !classId || !totalMarks) {
      showToast('Please fill in all required fields.', 'bg-rose-600');
      return;
    }

    try {
      const response = await fetch(API_BASE + 'save_cat_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          cat_name: catName,
          subject_name: subjectName,
          class_id: parseInt(classId),
          total_marks: parseFloat(totalMarks)
        })
      });

      const data = await response.json();

      if (data.success) {
        showToast('CAT created successfully!', 'bg-emerald-600');
        document.getElementById('createCatForm').reset();
        resultDiv.className = 'mt-3 p-3 rounded-xl bg-emerald-100/85 backdrop-blur-md border border-emerald-300 text-emerald-950 text-xs font-bold';
        resultDiv.innerHTML = `<i class="fa-regular fa-circle-check mr-2"></i> ${data.message}`;
        resultDiv.classList.remove('hidden');
        
        await loadCats();
        if (!document.getElementById('subjectsContainer').classList.contains('hidden')) {
          await loadTeacherData();
        }
      } else {
        showToast(data.message || 'Failed to create CAT', 'bg-rose-600');
        resultDiv.className = 'mt-3 p-3 rounded-xl bg-rose-100/85 backdrop-blur-md border border-rose-300 text-rose-950 text-xs font-bold';
        resultDiv.innerHTML = `<i class="fa-regular fa-circle-xmark mr-2"></i> ${data.message}`;
        resultDiv.classList.remove('hidden');
      }
    } catch (err) {
      showToast('Error: ' + err.message, 'bg-rose-600');
    }
  }

  // ============================================================
  // LOAD STUDENTS
  // ============================================================
  async function loadStudents() {
    const container = document.getElementById('studentsList');
    
    try {
      const response = await fetch(API_BASE + 'get_teacher_data_api.php');
      const data = await response.json();

      if (!data.success) {
        container.innerHTML = `<p class="text-xs text-rose-700 font-bold">${data.message}</p>`;
        return;
      }

      const classes = data.classes || [];
      if (classes.length === 0) {
        container.innerHTML = `<p class="text-xs text-slate-800 font-semibold">No classes assigned yet.</p>`;
        return;
      }

      let allStudents = [];
      for (const cls of classes) {
        allStudents.push({
          class_name: cls.class_name,
          students: [
            { id: 1, name: 'Student 1', code: 'S001' },
            { id: 2, name: 'Student 2', code: 'S002' },
            { id: 3, name: 'Student 3', code: 'S003' }
          ]
        });
      }

      container.innerHTML = allStudents.map(group => `
        <div class="payno-card-subtle p-3">
          <h4 class="text-xs font-extrabold text-slate-950 mb-2">${group.class_name}</h4>
          <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5">
            ${group.students.map(s => `
              <div class="flex items-center gap-2 bg-white/60 backdrop-blur-md border border-white rounded-lg px-2.5 py-1.5 shadow-sm">
                <div class="w-5 h-5 rounded-full bg-sky-100 text-sky-900 flex items-center justify-center text-[8px] font-extrabold">${s.code}</div>
                <span class="text-[10px] font-bold text-slate-900">${s.name}</span>
              </div>
            `).join('')}
          </div>
        </div>
      `).join('');

    } catch (err) {
      container.innerHTML = `<p class="text-xs text-rose-700 font-bold">Error loading students: ${err.message}</p>`;
    }
  }

  // ============================================================
  // CAT MARKS MODAL
  // ============================================================
  function openCatMarksModal(encodedCat) {
    const cat = JSON.parse(decodeURIComponent(encodedCat));
    currentModalCat = cat;
    
    document.getElementById('catMarksModal').classList.remove('hidden');
    document.getElementById('modalCatTitle').textContent = cat.cat_name || 'CAT';
    document.getElementById('modalCatMeta').textContent = `${cat.class_name || 'Class'} · ${cat.subject || cat.subject_name || 'Subject'}`;
    document.getElementById('modalMaxMarks').textContent = cat.total_marks || 20;
    
    document.getElementById('modalLoading').classList.remove('hidden');
    document.getElementById('marksTable').classList.add('hidden');
    document.getElementById('modalMarksBody').innerHTML = '';

    loadMarksFromFile(cat.file_path);
  }

  async function loadMarksFromFile(filePath) {
    try {
      if (!filePath) {
        setTimeout(() => renderMockMarks(), 500);
        return;
      }

      const response = await fetch(`${API_BASE}save_marks_api.php?file_path=${encodeURIComponent(filePath)}`);
      const data = await response.json();

      document.getElementById('modalLoading').classList.add('hidden');
      document.getElementById('marksTable').classList.remove('hidden');

      if (data.success && data.students && data.students.length > 0) {
        renderMarksTable(data.students, data.total_marks || 20);
      } else {
        renderMockMarks();
      }
    } catch (err) {
      console.error('Error loading marks:', err);
      document.getElementById('modalLoading').classList.add('hidden');
      document.getElementById('marksTable').classList.remove('hidden');
      renderMockMarks();
    }
  }

  function renderMarksTable(students, totalMarks) {
    const tbody = document.getElementById('modalMarksBody');
    document.getElementById('studentCount').textContent = students.length;
    document.getElementById('modalMaxMarks').textContent = totalMarks;

    tbody.innerHTML = students.map(s => `
      <tr>
        <td class="font-mono text-slate-800 text-[10px] font-bold">${s.code || s.student_code || 'N/A'}</td>
        <td class="font-bold text-slate-950">${s.name || s.student_name || 'Student'}</td>
        <td>
          <input type="number" data-id="${s.id}" value="${s.score || 0}" min="0" max="${totalMarks || 20}" 
            class="w-16 bg-white/80 backdrop-blur-md border border-white rounded-lg px-2 py-1 text-xs font-extrabold text-slate-950 shadow-sm focus:outline-none focus:ring-2 focus:ring-sky-400">
        </td>
        <td class="text-[10px] font-bold text-slate-700">/ ${totalMarks || 20}</td>
      </tr>
    `).join('');
  }

  function renderMockMarks() {
    const mockStudents = [
      { id: 1, code: 'S001', name: 'Alice Johnson', score: 18 },
      { id: 2, code: 'S002', name: 'Bob Smith', score: 15 },
      { id: 3, code: 'S003', name: 'Carla Martinez', score: 20 },
      { id: 4, code: 'S004', name: 'Daniel Lee', score: 12 },
      { id: 5, code: 'S005', name: 'Eva White', score: 19 },
      { id: 6, code: 'S006', name: 'Frank Brown', score: 14 },
      { id: 7, code: 'S007', name: 'Grace Kim', score: 17 },
      { id: 8, code: 'S008', name: 'Henry Adams', score: 10 }
    ];
    const totalMarks = currentModalCat?.total_marks || 20;
    renderMarksTable(mockStudents, totalMarks);
  }

  function closeCatMarksModal() {
    document.getElementById('catMarksModal').classList.add('hidden');
    currentModalCat = null;
  }

  async function saveMarksFromModal() {
    if (!currentModalCat) {
      showToast('No CAT selected', 'bg-rose-600');
      return;
    }

    const inputs = document.querySelectorAll('#modalMarksBody input[type="number"]');
    const rows = document.querySelectorAll('#modalMarksBody tr');
    const students = Array.from(rows).map((row, index) => {
      const cells = row.querySelectorAll('td');
      return {
        id: inputs[index]?.dataset.id || index,
        code: cells[0]?.textContent.trim() || `S${String(index+1).padStart(3, '0')}`,
        name: cells[1]?.textContent.trim() || `Student ${index+1}`,
        score: parseFloat(inputs[index]?.value) || 0
      };
    });

    const totalMarks = parseInt(document.getElementById('modalMaxMarks').textContent) || 20;

    try {
      const response = await fetch(API_BASE + 'save_marks_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          file_path: currentModalCat.file_path || '',
          students: students,
          total_marks: totalMarks
        })
      });

      const data = await response.json();

      if (data.success) {
        showToast(`Marks for "${currentModalCat.cat_name || 'CAT'}" saved successfully!`, 'bg-emerald-600');
        closeCatMarksModal();
      } else {
        showToast(data.message || 'Failed to save marks', 'bg-rose-600');
      }
    } catch (err) {
      showToast('Error saving marks: ' + err.message, 'bg-rose-600');
    }
  }

  async function refreshData() {
    if (isRefreshing) return;
    isRefreshing = true;
    const icon = document.getElementById('refreshIcon');
    icon.classList.add('fa-spin');

    try {
      await loadTeacherData();
      initCharts();
      showToast('Data synchronized successfully', 'bg-sky-700');
    } catch (err) {
      showToast('Error syncing data: ' + err.message, 'bg-rose-600');
    }

    icon.classList.remove('fa-spin');
    isRefreshing = false;
  }

  function filterSubjects() {
    const query = document.getElementById('searchInput').value.toLowerCase();
    const cards = document.querySelectorAll('#subjectsContainer .payno-card');
    cards.forEach(card => {
      const title = card.querySelector('h3')?.textContent.toLowerCase() || '';
      card.style.display = title.includes(query) ? 'block' : 'none';
    });
  }

  function showToast(msg, bgClass) {
    const toast = document.getElementById('toastNotification');
    toast.className = `fixed bottom-4 right-4 z-50 px-4 py-2.5 rounded-xl shadow-2xl text-white text-xs font-bold flex items-center gap-2 transition-all backdrop-blur-2xl border border-white/55 ${bgClass}`;
    toast.textContent = msg;
    toast.classList.remove('hidden');
    clearTimeout(toast._timeout);
    toast._timeout = setTimeout(() => toast.classList.add('hidden'), 3500);
  }

  window.addEventListener('DOMContentLoaded', () => {
    const currentPage = window.location.pathname.split('/').pop().replace('.php', '');
    setActiveNav(currentPage);
    initCharts();
    loadTeacherData();
    document.getElementById('subjectsContainer').classList.add('hidden');
    document.getElementById('dashboardAnalyticsView').classList.remove('hidden');
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeCatMarksModal();
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('mobileOverlay');
      if (sidebar && !sidebar.classList.contains('-translate-x-full') && window.innerWidth < 768) {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
      }
    }
  });

  document.getElementById('catMarksModal').addEventListener('click', (e) => {
    if (e.target === e.currentTarget) {
      closeCatMarksModal();
    }
  });
</script>
<?php require_once __DIR__ . '/../assistant_widget.php'; ?>
</body>
</html>


<?php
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

<!-- Floating Notification Component Styles (Arctic Liquid Glass 2.0) -->
<style>
    #draggableNotifWidget {
        position: fixed;
        bottom: 28px;
        left: 28px;
        z-index: 99999;
        cursor: move;
        user-select: none;
        touch-action: none;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .bell-floating-btn-widget {
        width: 58px;
        height: 58px;
        border-radius: 50%;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.65) 0%, rgba(186, 230, 253, 0.42) 100%);
        backdrop-filter: blur(28px) saturate(160%);
        -webkit-backdrop-filter: blur(28px) saturate(160%);
        border: 1.5px solid rgba(255, 255, 255, 0.92);
        box-shadow: 
            0 16px 34px -6px rgba(12, 38, 72, 0.32),
            0 0 18px rgba(186, 230, 253, 0.45),
            inset 0 1.5px 1.5px rgba(255, 255, 255, 0.95);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #091526;
        transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.28s ease;
        text-decoration: none;
        outline: none;
        cursor: pointer;
    }
    .bell-floating-btn-widget:hover {
        transform: scale(1.1) translateY(-2px);
        box-shadow: 
            0 0 28px rgba(125, 211, 252, 0.85),
            0 20px 38px -4px rgba(14, 116, 144, 0.45),
            inset 0 1.5px 2px #ffffff;
    }
    .bell-floating-btn-widget.pulse-ring::before {
        content: '';
        position: absolute;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: #7dd3fc;
        animation: bellPulse 2s infinite;
        z-index: -1;
    }
    @keyframes bellPulse {
        0% { transform: scale(0.95); opacity: 0.85; }
        100% { transform: scale(1.65); opacity: 0; }
    }
    .floating-badge-widget {
        position: absolute;
        top: -3px;
        right: -3px;
        background: linear-gradient(135deg, #0284c7, #0369a1);
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        min-width: 22px;
        height: 22px;
        padding: 0 5px;
        border-radius: 999px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
        box-shadow: 0 0 14px rgba(56, 189, 248, 0.8);
    }
    
    /* Frosted Popover Menu (Arctic Liquid Glass 2.0) */
    .notif-popover {
        position: absolute;
        bottom: 72px;
        left: 0;
        width: 345px;
        background: linear-gradient(145deg, rgba(255, 255, 255, 0.56) 0%, rgba(224, 242, 254, 0.36) 100%);
        backdrop-filter: blur(32px) saturate(165%);
        -webkit-backdrop-filter: blur(32px) saturate(165%);
        border: 1.5px solid rgba(255, 255, 255, 0.88);
        border-radius: 20px;
        box-shadow: 
            0 24px 48px -10px rgba(12, 34, 62, 0.28),
            inset 0 1.5px 1.5px rgba(255, 255, 255, 0.92);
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
        background: rgba(255, 255, 255, 0.38);
        border-bottom: 1px solid rgba(255, 255, 255, 0.72);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .notif-header h4 { margin: 0; font-size: 13px; font-weight: 800; color: #091526; text-transform: uppercase; letter-spacing: 0.06em; }
    .notif-body { max-height: 280px; overflow-y: auto; padding: 10px; }
    .notif-item-card {
        padding: 10px 12px;
        border-radius: 13px;
        margin-bottom: 6px;
        background: rgba(255, 255, 255, 0.42);
        backdrop-filter: blur(16px);
        border: 1px solid rgba(255, 255, 255, 0.75);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .notif-item-card.unread { background: rgba(255, 255, 255, 0.82); border-color: #38bdf8; }
    .notif-item-card:hover { background: rgba(255, 255, 255, 0.94); transform: translateY(-1px); }
    .notif-footer {
        padding: 10px;
        text-align: center;
        background: rgba(255, 255, 255, 0.38);
        border-top: 1px solid rgba(255, 255, 255, 0.72);
    }
    .notif-footer a {
        font-size: 12px;
        font-weight: 800;
        color: #0369a1;
        text-decoration: none;
    }

    /* Toast Notification Styles */
    .notification-toast-widget {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 100001;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.72) 0%, rgba(235, 247, 255, 0.52) 100%);
        backdrop-filter: blur(30px) saturate(160%);
        -webkit-backdrop-filter: blur(30px) saturate(160%);
        border-radius: 16px;
        padding: 14px 18px;
        box-shadow: 0 16px 36px -4px rgba(12, 34, 62, 0.24), inset 0 1px 1px rgba(255, 255, 255, 0.9);
        border: 1.5px solid rgba(255, 255, 255, 0.9);
        border-left: 5px solid #0284c7;
        transform: translateX(180%);
        transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        max-width: 345px;
    }
    .notification-toast-widget.show { transform: translateX(0); }
</style>

<!-- Live Toast Component -->
<div id="notificationToastWidget" class="notification-toast-widget">
    <div style="display: flex; align-items: start; gap: 12px;">
        <div style="color: #0284c7; font-size: 20px; margin-top: 2px;">
            <i class="fa-solid fa-bell"></i>
        </div>
        <div>
            <p id="toastTitleWidget" style="margin:0; font-size: 14px; font-weight: 800; color: #091526;">New Notification</p>
            <p id="toastMessageWidget" style="margin: 3px 0 0 0; font-size: 12px; font-weight: 600; color: #1e293b; line-height: 1.4;"></p>
        </div>
    </div>
</div>

<!-- Floating Draggable Widget -->
<div id="draggableNotifWidget" title="Drag to move | Click to open notifications">
    
    <!-- Popover Notification List -->
    <div class="notif-popover" id="notifPopover">
        <div class="notif-header">
            <h4>Station Alerts</h4>
            <span style="font-size: 11px; font-weight: 800; color: #0369a1;" id="popoverUnreadCount">0 unread</span>
        </div>
        <div class="notif-body" id="popoverNotifList">
            <div style="text-align: center; color: #334155; font-size: 12px; font-weight: 600; padding: 20px;">Loading...</div>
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
(function() {
    let lastUnreadCountWidget = <?php echo $initial_unread; ?>;
    const dragElem = document.getElementById('draggableNotifWidget');
    const btnElem = document.getElementById('notifWidgetBtn');
    const popoverElem = document.getElementById('notifPopover');
    
    let isDragging = false, currentX, currentY, initialX, initialY, xOffset = 0, yOffset = 0;
    let hasDragged = false;

    btnElem.addEventListener('click', function(e) {
        if (!hasDragged) {
            popoverElem.classList.toggle('active');
            fetchRealtimeNotifications();
        }
    });

    document.addEventListener('click', function(e) {
        if (!dragElem.contains(e.target)) {
            popoverElem.classList.remove('active');
        }
    });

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

            if (data.unread_count > 0) {
                badge.textContent = data.unread_count;
                badge.style.display = 'flex';
                btnElem.classList.add('pulse-ring');
            } else {
                badge.style.display = 'none';
                btnElem.classList.remove('pulse-ring');
            }
            if (popoverCount) popoverCount.textContent = data.unread_count + ' unread';

            if (data.unread_count > lastUnreadCountWidget) {
                if (data.notifications && data.notifications.length > 0) {
                    showToastWidget(data.notifications[0].title, data.notifications[0].message);
                }
            }
            lastUnreadCountWidget = data.unread_count;

            if (data.notifications && data.notifications.length > 0) {
                notifList.innerHTML = data.notifications.map(n => `
                    <div class="notif-item-card ${n.is_read == 0 ? 'unread' : ''}" onclick="markNotificationRead(${n.id})">
                        <p style="margin: 0; font-size: 13px; font-weight: 800; color: #091526;">${escapeHtml(n.title)}</p>
                        <p style="margin: 2px 0 0 0; font-size: 11px; font-weight: 600; color: #1e293b;">${escapeHtml(n.message)}</p>
                    </div>
                `).join('');
            } else {
                notifList.innerHTML = `<div style="text-align: center; color: #334155; font-size: 12px; font-weight: 600; padding: 20px;">No notifications found</div>`;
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

    setInterval(fetchRealtimeNotifications, 3000);
})();
</script>


<!-- Floating Chat Widget Container (Arctic Liquid Glass 2.0) -->
<div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: 'Plus Jakarta Sans', sans-serif;">
    
    <!-- Animated Notification Toast Popup -->
    <div id="chatToast" 
         onclick="openChatAndResetBadge()"
         style="
            display: none;
            align-items: center;
            gap: 12px;
            position: absolute;
            bottom: 76px;
            right: 0;
            width: 290px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.72) 0%, rgba(235, 247, 255, 0.52) 100%);
            backdrop-filter: blur(30px) saturate(160%);
            -webkit-backdrop-filter: blur(30px) saturate(160%);
            padding: 12px 15px;
            border-radius: 16px;
            box-shadow: 0 16px 36px rgba(12, 34, 62, 0.24), inset 0 1px 1px rgba(255, 255, 255, 0.9);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            animation: toastSlideUp 0.3s ease-out;
            z-index: 100000;
         ">
        <div style="width: 40px; height: 40px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 2px solid #ffffff; box-shadow: 0 4px 10px rgba(12, 34, 62, 0.15);">
            <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div style="flex: 1; overflow: hidden;">
            <div id="toastSender" style="font-weight: 800; font-size: 13px; color: #091526; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                Sender
            </div>
            <div id="toastMessage" style="font-size: 12px; font-weight: 600; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">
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
                top: -5px;
                right: -5px;
                background: linear-gradient(135deg, #0284c7, #0369a1);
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
                box-shadow: 0 0 14px rgba(56, 189, 248, 0.8);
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
                background: rgba(255, 255, 255, 0.65);
                backdrop-filter: blur(28px) saturate(160%);
                -webkit-backdrop-filter: blur(28px) saturate(160%);
                border: 2px solid rgba(255, 255, 255, 0.95);
                border-radius: 50%;
                width: 62px;
                height: 62px;
                box-shadow: 0 14px 32px rgba(12, 38, 72, 0.32), 0 0 18px rgba(186, 230, 253, 0.45), inset 0 1px 1px #ffffff;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease;
                outline: none;
                z-index: 99999;
                overflow: hidden;
                padding: 0;
            "
            onmouseover="this.style.transform='scale(1.09) translateY(-2px)'"
            onmouseout="this.style.transform='scale(1) translateY(0)'"
        >
            <img src="/nyacyina/logo.jpg" alt="Chat" style="width: 100%; height: 100%; object-fit: cover;">
        </button>
    </div>

</div>

<style>
@keyframes toastSlideUp {
    from { opacity: 0; transform: translateY(12px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>

<script>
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
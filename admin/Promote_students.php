<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name'], ENT_QUOTES, 'UTF-8') : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promote Students — KIVUHILLS ACADEMY</title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
        }

        html, body {
            width: 100vw;
            height: 100vh;
            overflow: hidden;
        }

        body {
            background: #94a3b8 url('https://images.unsplash.com/photo-1518837695005-2083093ee35b?auto=format&fit=crop&w=2000&q=80') center/cover no-repeat fixed;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #0f172a;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.35); border-radius: 10px; }

        .glass-wrapper {
            width: 100%;
            max-width: 1500px;
            height: calc(100vh - 40px);
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(35px);
            -webkit-backdrop-filter: blur(35px);
            border-radius: 32px;
            border: 1px solid rgba(255, 255, 255, 0.45);
            box-shadow: 0 30px 60px -12px rgba(15, 23, 42, 0.25);
            display: flex;
            overflow: hidden;
        }

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            padding: 24px 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: rgba(255, 255, 255, 0.15);
            border-right: 1px solid rgba(255, 255, 255, 0.3);
            flex-shrink: 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 24px;
        }

        .brand-icon {
            width: 40px;
            height: 40px;
            background: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.8);
            flex-shrink: 0;
        }

        .brand-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .nav-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 6px;
            max-height: calc(100vh - 230px);
            overflow-y: auto;
            padding-right: 4px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 16px;
            border-radius: 16px;
            color: #334155;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.25s ease;
        }

        .nav-item:hover {
            background: rgba(255, 255, 255, 0.35);
            color: #0f172a;
        }

        .nav-item.active {
            background: #0284c7;
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.35);
        }

        .user-profile {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255, 255, 255, 0.3);
            padding: 10px 14px;
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.4);
            margin-top: 10px;
        }

        .avatar {
            width: 34px;
            height: 34px;
            background: #0284c7;
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
            flex-shrink: 0;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            padding: 28px 36px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            overflow-y: auto;
            min-width: 0;
        }

        .top-bar {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
        }

        .page-title h1 {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
        }

        .page-title p {
            font-size: 12px;
            color: #475569;
            font-weight: 500;
            margin-top: 2px;
        }

        .notif-btn {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0f172a;
            cursor: pointer;
            position: relative;
            flex-shrink: 0;
        }

        .notif-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #ef4444;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        .glass-box {
            background: rgba(255, 255, 255, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(20px);
            border-radius: 22px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .box-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding-bottom: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.45);
        }

        .box-title {
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
        }

        .box-subtitle {
            font-size: 11px;
            color: #64748b;
            margin-top: 2px;
        }

        .class-card {
            background: rgba(255, 255, 255, 0.38);
            border: 1px solid rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(16px);
            border-radius: 20px;
            padding: 18px;
            cursor: pointer;
            transition: all 0.22s ease;
        }

        .class-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.56);
            border-color: rgba(2, 132, 199, 0.45);
            box-shadow: 0 12px 24px -10px rgba(15, 23, 42, 0.18);
        }

        .glass-table-wrap {
            background: rgba(255, 255, 255, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 18px;
            overflow-x: auto;
        }

        .row-selected {
            background: rgba(224, 242, 254, 0.72) !important;
        }

        .promo-arrow {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            border-radius: 9999px;
            background: rgba(2, 132, 199, 0.14);
            color: #0284c7;
        }

        .step-dot {
            width: 28px;
            height: 28px;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 800;
            background: #e2e8f0;
            color: #64748b;
            transition: all 0.25s ease;
        }

        .step-dot.active {
            background: #0284c7;
            color: #ffffff;
            transform: scale(1.08);
        }

        .step-dot.done {
            background: #10b981;
            color: #ffffff;
        }

        .glass-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(8px);
            z-index: 99999;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-y: auto;
        }

        .glass-modal-card {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            width: 100%;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.85);
            animation: modalPopIn 0.2s ease-out;
        }

        #selectionBar {
            backdrop-filter: blur(16px);
            background: rgba(15, 23, 42, 0.88);
            border: 1px solid rgba(255, 255, 255, 0.14);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.3);
        }

        @keyframes modalPopIn {
            from { opacity: 0; transform: translateY(10px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        @keyframes toastSlideUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 760px) {
            html, body {
                height: auto;
                min-height: 100%;
                overflow-x: hidden;
                overflow-y: auto;
            }

            body {
                align-items: flex-start;
                padding: 16px;
            }

            .glass-wrapper {
                height: auto;
                min-height: calc(100vh - 32px);
                flex-direction: column;
                border-radius: 24px;
            }

            .sidebar {
                width: 100%;
                padding: 16px;
                border-right: 0;
                border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            }

            .brand {
                margin-bottom: 14px;
            }

            .nav-menu {
                flex-direction: row;
                max-height: none;
                overflow-x: auto;
                overflow-y: hidden;
                padding: 0 0 8px;
            }

            .nav-menu li {
                flex: 0 0 auto;
            }

            .nav-item {
                white-space: nowrap;
            }

            .user-profile {
                max-width: 260px;
                align-self: flex-end;
            }

            .main-content {
                min-width: 0;
                padding: 22px;
                overflow: visible;
            }
        }

        @media (max-width: 520px) {
            body {
                padding: 10px;
            }

            .glass-wrapper {
                min-height: calc(100vh - 20px);
                border-radius: 20px;
            }

            .sidebar {
                padding: 14px;
            }

            .brand {
                font-size: 14px;
            }

            .main-content {
                padding: 16px;
                gap: 16px;
            }

            .page-title h1 {
                font-size: 19px;
            }

            .glass-box {
                padding: 16px;
                border-radius: 18px;
            }

            .box-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>

    <!-- Toast Notification -->
    <div id="toastNotification" role="status" aria-live="polite" class="hidden fixed top-5 right-5 z-[100000] px-4 py-3 rounded-2xl shadow-xl text-white text-xs sm:text-sm font-semibold flex items-center gap-2.5 transition-all"></div>

    <div class="glass-wrapper">

        <!-- LEFT SIDEBAR -->
        <aside class="sidebar">
            <div>
                <div class="brand">
                    <div class="brand-icon">
                        <img src="/nyacyina/icon/image.png" alt="Logo" onerror="this.onerror=null; this.src='../icon/icon.jpg';">
                    </div>
                    <span>KIVUHILLS ACADEMY</span>
                </div>

                <ul class="nav-menu">
                    <li>
                        <a href="dashboard.php" class="nav-item <?php echo ($currentPage == 'dashboard.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-gauge-high w-4"></i> Overview
                        </a>
                    </li>
                    <li>
                        <a href="dashboard.php#categories" class="nav-item">
                            <i class="fa-solid fa-folder-tree w-4"></i> Class Categories
                        </a>
                    </li>
                    <li>
                        <a href="add_class.php" class="nav-item <?php echo ($currentPage == 'add_class.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-school w-4"></i> Add Class
                        </a>
                    </li>
                    <li>
                        <a href="add_student.php" class="nav-item <?php echo ($currentPage == 'add_student.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-user-graduate w-4"></i> Students Management
                        </a>
                    </li>
                    <li>
                        <a href="promote_students.php" class="nav-item <?php echo ($currentPage == 'promote_students.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-angles-up w-4"></i> Promote Students
                        </a>
                    </li>
                    <li>
                        <a href="admin_teachers.php" class="nav-item <?php echo ($currentPage == 'admin_teachers.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-chalkboard-user w-4"></i> Teacher Management
                        </a>
                    </li>
                    <li>
                        <a href="/nyacyina/admin/assing_teacher_class.php" class="nav-item">
                            <i class="fa-solid fa-people-arrows w-4"></i> Assign Class to Teacher
                        </a>
                    </li>
                    <li>
                        <a href="add_subject.php" class="nav-item <?php echo ($currentPage == 'add_subject.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-book w-4"></i> Subject Management
                        </a>
                    </li>
                    <li>
                        <a href="discipline.php" class="nav-item <?php echo ($currentPage == 'discipline.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-scale-balanced w-4"></i> Discipline System
                        </a>
                    </li>
                    <li>
                        <a href="add_accountant.php" class="nav-item <?php echo ($currentPage == 'add_accountant.php' || $currentPage == 'accountants.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-calculator w-4"></i> Accountants
                        </a>
                    </li>
                    <li>
                        <a href="parent_control.php" class="nav-item <?php echo ($currentPage == 'parent_control.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-people-roof w-4"></i> Parent Management
                        </a>
                    </li>
                    <li>
                        <a href="/nyacyina/teacher/admin.attendance.php" class="nav-item">
                            <i class="fa-solid fa-clipboard-user w-4"></i> Attendance
                        </a>
                    </li>
                    <li>
                        <a href="teacher_permissions.php" class="nav-item <?php echo ($currentPage == 'teacher_permissions.php') ? 'active' : ''; ?>">
                            <i class="fa-solid fa-shield-halved w-4"></i> Teacher Permissions
                        </a>
                    </li>
                    <li>
                        <a href="/nyacyina/teacher/admin_full_report.php" class="nav-item">
                            <i class="fa-solid fa-file-lines w-4"></i> Report Cards
                        </a>
                    </li>
                    <li>
                        <a href="/nyacyina/admin/term_admin.php" class="nav-item">
                            <i class="fa-solid fa-calendar-check w-4"></i> Academic Year
                        </a>
                    </li>
                </ul>
            </div>

            <div class="user-profile">
                <div class="avatar"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
                <div style="display:flex; flex-direction:column; overflow:hidden; width: 110px;">
                    <span style="font-size:12px; font-weight:700; color:#0f172a; white-space:nowrap; text-overflow:ellipsis; overflow:hidden;"><?php echo $adminName; ?></span>
                    <span style="font-size:10px; color:#475569; white-space:nowrap; text-overflow:ellipsis; overflow:hidden;">Administrator</span>
                </div>
                <a href="logout.php" style="color:#ef4444;" title="Logout">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- TOP BAR -->
            <div class="top-bar">
                <div class="page-title">
                    <h1>Promote Students Module</h1>
                    <p>Review academic performance and promote students to the next class</p>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <a href="/nyacyina/admin/term_admin.php" class="hidden sm:inline-flex items-center gap-2 bg-white/55 hover:bg-white/75 border border-white/75 text-slate-900 text-xs font-bold px-3.5 py-2.5 rounded-xl transition">
                        <i class="fa-solid fa-calendar-check text-sky-700"></i>
                        <span>Academic Terms</span>
                    </a>
                    <div class="notif-btn" onclick="openChatAndResetBadge()" title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span id="unreadBadge" class="notif-badge" style="display:none;">0</span>
                    </div>
                </div>
            </div>

            <!-- MAIN GLASS WORKSPACE -->
            <div class="glass-box flex-1">
                <div>
                    <div class="box-header">
                        <div>
                            <div id="viewTitle" class="box-title">Select Class</div>
                            <div id="viewSubtitle" class="box-subtitle">Choose a class to view marks and promote students to the next grade</div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
                            <select id="yearSelect" onchange="onYearChange()" class="hidden bg-white/70 border border-white/80 text-slate-800 rounded-xl px-3.5 py-2 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-sky-500/30 transition w-full sm:w-auto">
                            </select>

                            <div id="searchWrapper" class="hidden relative w-full sm:w-56">
                                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
                                <input type="text" id="searchInput" oninput="filterStudents()" placeholder="Search name or code..." class="w-full bg-white/70 border border-white/80 text-slate-800 rounded-xl pl-8 pr-3 py-2 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/90 transition">
                            </div>

                            <button type="button" id="btnSelectMode" onclick="toggleSelectMode()" class="hidden bg-white/60 hover:bg-white/85 border border-white/80 text-slate-800 text-xs font-bold px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-regular fa-square-check"></i> Select
                            </button>

                            <button type="button" id="btnBackToGrid" onclick="showClassesGrid()" class="hidden bg-white/60 hover:bg-white/85 border border-white/80 text-slate-800 text-xs font-bold px-3.5 py-2 rounded-xl transition flex items-center gap-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrow-left"></i> Classes Grid
                            </button>
                        </div>
                    </div>

                    <!-- Class Selection Grid -->
                    <div id="classGridSection" class="mt-5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                        <div class="col-span-full py-12 text-center text-slate-600 text-xs font-semibold flex flex-col items-center gap-2">
                            <i class="fa-solid fa-spinner fa-spin text-2xl text-sky-700"></i>
                            <span>Loading classes...</span>
                        </div>
                    </div>

                    <!-- Students List Table -->
                    <div id="studentsTableSection" class="hidden mt-5 glass-table-wrap">
                        <table class="w-full text-left text-sm min-w-[700px]">
                            <thead class="bg-white/45 border-b border-white/60 text-slate-700 text-[11px] font-extrabold uppercase tracking-wider">
                                <tr>
                                    <th id="thCheck" class="hidden px-3 py-3 w-8 text-center">
                                        <input type="checkbox" id="checkAll" onclick="toggleCheckAll(this)" class="w-4 h-4 accent-sky-600 cursor-pointer">
                                    </th>
                                    <th class="px-3 py-3 w-10 text-center">#</th>
                                    <th class="px-3 py-3 w-12 text-center">Photo</th>
                                    <th class="px-4 py-3">Code</th>
                                    <th class="px-4 py-3">Name</th>
                                    <th class="px-4 py-3 text-center">Gender</th>
                                    <th class="px-4 py-3 text-center">Total Marks</th>
                                    <th class="px-4 py-3 text-center">Avg %</th>
                                    <th class="px-4 py-3 text-center">Rank</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="studentsTableBody" class="divide-y divide-white/40 text-slate-800">
                                <tr><td colspan="10" class="px-4 py-8 text-center text-slate-600 text-xs">Select a class first</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-4 mt-6 border-t border-white/45 flex justify-between items-center text-[11px] font-medium text-slate-600">
                    <span>KIVUHILLS ACADEMY · Academic System</span>
                    <span id="totalStudentsBadge" class="font-bold text-slate-800"></span>
                </div>
            </div>

        </main>
    </div>

    <!-- Floating Selection Bar -->
    <div id="selectionBar" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-[99990] text-white rounded-2xl px-5 py-3 flex items-center gap-4">
        <span id="selectionCount" class="text-xs sm:text-sm font-extrabold">0 students selected</span>
        <button type="button" onclick="openPromoteModal()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-extrabold px-4 py-2 rounded-xl flex items-center gap-2 transition shadow-md cursor-pointer">
            <i class="fa-solid fa-angles-up"></i> Promote Selected
        </button>
        <button type="button" onclick="clearSelection()" class="text-slate-300 hover:text-white text-xs font-bold px-2 py-1 cursor-pointer">Clear</button>
    </div>

    <!-- Student Detail Modal -->
    <div id="studentDetailModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-2xl my-auto">
            <div class="flex justify-between items-center px-5 py-4 bg-slate-900 text-white">
                <h3 class="text-sm font-bold flex items-center gap-2">
                    <i class="fa-solid fa-chart-column text-sky-400"></i> Marks Overview
                </h3>
                <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-white text-base cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div id="studentDetailBody" class="p-5 max-h-[70vh] overflow-y-auto"></div>
        </div>
    </div>

    <!-- Promote Modal -->
    <div id="promoteModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-lg my-auto">
            <div class="flex justify-between items-center px-5 py-4 bg-slate-900 text-white">
                <h3 class="text-sm font-bold flex items-center gap-2">
                    <i class="fa-solid fa-angles-up text-sky-400"></i> Promote Students
                </h3>
                <button type="button" onclick="closePromoteModal()" class="text-slate-400 hover:text-white text-base cursor-pointer"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <div class="px-5 pt-4 flex items-center gap-2">
                <div class="flex items-center gap-2">
                    <span id="dotStep1" class="step-dot active">1</span>
                    <span class="text-xs font-bold text-slate-700">Target Class</span>
                </div>
                <div class="flex-1 h-px bg-slate-200"></div>
                <div class="flex items-center gap-2">
                    <span id="dotStep2" class="step-dot">2</span>
                    <span class="text-xs font-bold text-slate-700">Review</span>
                </div>
            </div>

            <!-- Step 1 -->
            <div id="promoteStep1" class="p-5 space-y-4">
                <p class="text-xs text-slate-600"><span id="step1Count" class="font-extrabold text-slate-900"></span> student(s) selected for promotion. Select target class:</p>
                <div>
                    <label for="targetClassSelect" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Promote To Class *</label>
                    <select id="targetClassSelect" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-bold focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500 transition">
                        <option value="">-- Choose Target Class --</option>
                    </select>
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closePromoteModal()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition cursor-pointer">Cancel</button>
                    <button type="button" onclick="goToReview()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl flex items-center gap-2 shadow-sm transition cursor-pointer">
                        Next Step <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>
            </div>

            <!-- Step 2 -->
            <div id="promoteStep2" class="hidden p-5 space-y-4">
                <div class="bg-sky-50 border border-sky-200 rounded-2xl px-4 py-3 flex items-center gap-3 text-xs text-sky-900 font-bold">
                    <i class="fa-solid fa-circle-info text-sky-600 text-sm"></i>
                    <span>Review the selected list before finalizing promotion.</span>
                </div>

                <div class="border border-slate-200 rounded-2xl overflow-hidden max-h-52 overflow-y-auto divide-y divide-slate-100 bg-white/70" id="reviewList"></div>

                <div class="flex items-center justify-between bg-slate-100/90 border border-slate-200 rounded-2xl px-4 py-3">
                    <span class="text-[11px] font-extrabold text-slate-500 uppercase tracking-wider">Target Destination</span>
                    <span id="reviewTargetClass" class="text-xs sm:text-sm font-extrabold text-sky-700"></span>
                </div>

                <div class="flex items-center justify-between gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="backToStep1()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition cursor-pointer">
                        <i class="fa-solid fa-arrow-left"></i> Back
                    </button>
                    <button type="button" onclick="openConfirmationPrompt()" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl flex items-center gap-2 shadow-sm transition cursor-pointer">
                        <i class="fa-solid fa-check"></i> Confirm &amp; Promote
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmPromptModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-sm p-6 text-center space-y-4">
            <div class="w-14 h-14 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center mx-auto text-xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Are you sure?</h3>
                <p class="text-xs text-slate-600 mt-1.5 leading-relaxed">
                    You are about to promote <strong id="confirmStudentCount" class="text-slate-900"></strong> student(s) to <strong id="confirmTargetName" class="text-sky-700"></strong>. This updates their class records.
                </p>
            </div>
            <div class="flex items-center gap-2.5 pt-2">
                <button type="button" onclick="closeConfirmationPrompt()" class="w-1/2 bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold py-2.5 rounded-xl transition cursor-pointer">
                    Cancel
                </button>
                <button type="button" id="confirmPromoteBtn" onclick="confirmPromote()" class="w-1/2 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold py-2.5 rounded-xl shadow-sm transition flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fa-solid fa-check"></i> Yes, Proceed
                </button>
            </div>
        </div>
    </div>

    <!-- Floating Notification Widget -->
    <div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;">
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
                background: rgba(255, 255, 255, 0.92);
                backdrop-filter: blur(16px);
                padding: 12px 14px;
                border-radius: 16px;
                box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18);
                border: 1px solid rgba(255, 255, 255, 0.8);
                cursor: pointer;
                animation: toastSlideUp 0.3s ease-out;
                z-index: 100000;
             ">
            <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 1px solid #e5e7eb;">
                <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.onerror=null; this.src='/nyacyina/icon/image.png';">
            </div>
            <div style="flex: 1; overflow: hidden;">
                <div id="toastSender" style="font-weight: 700; font-size: 13px; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                    Sender
                </div>
                <div id="toastMessage" style="font-size: 12px; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">
                    Message preview...
                </div>
            </div>
        </div>

        <div style="position: relative; display: inline-block;">
            <span id="floatingUnreadBadge"
                style="
                    display: none;
                    position: absolute;
                    top: -6px;
                    right: -6px;
                    background: #ef4444;
                    color: #ffffff;
                    font-size: 11px;
                    font-weight: 800;
                    border-radius: 999px;
                    padding: 0 6px;
                    min-width: 21px;
                    height: 21px;
                    align-items: center;
                    justify-content: center;
                    border: 2px solid #ffffff;
                    box-shadow: 0 3px 8px rgba(0,0,0,0.25);
                    z-index: 100001;
                    pointer-events: none;
                "
            >0</span>

            <button type="button" id="openChatBtn" onclick="openChatAndResetBadge()" aria-label="Open messages"
                style="
                    position: relative;
                    background: linear-gradient(135deg, #0284c7, #0369a1);
                    color: #ffffff;
                    border: 2px solid rgba(255,255,255,0.65);
                    border-radius: 50%;
                    width: 58px;
                    height: 58px;
                    box-shadow: 0 10px 24px rgba(2, 132, 199, 0.4);
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    transition: transform 0.2s ease, box-shadow 0.2s ease;
                    outline: none;
                    z-index: 99999;
                "
                onmouseover="this.style.transform='scale(1.06)'"
                onmouseout="this.style.transform='scale(1)'"
            >
                <i class="fa-regular fa-comments text-xl"></i>
            </button>
        </div>
    </div>

    <script>
        const API_URL = 'api/promote_students_api.php';

        let allClasses = [];
        let years = [];
        let selectedYear = '';
        let currentClassId = '';
        let currentClassName = '';
        let currentClassStudents = [];
        let selectMode = false;
        let selectedStudents = {};
        let targetClassId = '';
        let targetClassName = '';

        function escapeHtml(text) {
            if (text === null || text === undefined) return '';
            const div = document.createElement('div');
            div.textContent = String(text);
            return div.innerHTML;
        }

        function escapeJsSingleQuote(text) {
            return String(text ?? '')
                .replace(/\\/g, '\\\\')
                .replace(/'/g, "\\'");
        }

        let toastTimer = null;
        function showToast(message, bgColor) {
            const toast = document.getElementById('toastNotification');
            toast.className = `fixed top-5 right-5 z-[100000] px-4 py-3 rounded-2xl shadow-xl text-white text-xs sm:text-sm font-semibold flex items-center gap-2.5 transition-all ${bgColor}`;
            toast.innerHTML = `<i class="fa-solid fa-circle-info"></i> <span>${escapeHtml(message)}</span>`;
            toast.classList.remove('hidden');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => toast.classList.add('hidden'), 3800);
        }

        async function fetchJson(url, options) {
            const res = await fetch(url, options);
            const text = await res.text();
            try { return JSON.parse(text); }
            catch (e) { console.error('Bad JSON:', text); throw new Error('Invalid server response'); }
        }

        async function init() {
            try {
                const yearData = await fetchJson(`${API_URL}?action=get_years`);
                if (yearData.success) {
                    years = yearData.years || [];
                    const sel = document.getElementById('yearSelect');
                    sel.innerHTML = '';
                    years.forEach(y => {
                        sel.innerHTML += `<option value="${escapeHtml(y.year)}" ${y.active ? 'selected' : ''}>${escapeHtml(y.year)}${y.active ? ' (Active)' : ''}</option>`;
                    });
                    selectedYear = (years.find(y => y.active) || years[0] || {}).year || '';
                    if (years.length > 0) sel.classList.remove('hidden');
                }

                const classData = await fetchJson(`${API_URL}?action=get_classes`);
                if (classData.success) {
                    allClasses = classData.classes || [];
                    renderClassGrid();
                    populateTargetClassSelect();
                } else {
                    showToast(classData.message || 'Failed to load classes.', 'bg-rose-600');
                }
            } catch (err) {
                console.error(err);
                showToast('Server connection error while loading data.', 'bg-rose-600');
            }
        }

        function onYearChange() {
            selectedYear = document.getElementById('yearSelect').value;
            if (currentClassId) selectClass(currentClassId, currentClassName);
        }

        function renderClassGrid() {
            const container = document.getElementById('classGridSection');
            container.innerHTML = '';
            if (!allClasses.length) {
                container.innerHTML = `<div class="col-span-full py-12 text-center text-slate-600 text-xs font-semibold">No classes found.</div>`;
                return;
            }
            allClasses.forEach(c => {
                const safeId = escapeHtml(c.id);
                const safeName = escapeHtml(c.class_name);
                const safeJsName = escapeJsSingleQuote(c.class_name);
                const card = `
                    <div onclick="selectClass('${safeId}', '${safeJsName}')" class="class-card flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between">
                                <span class="bg-sky-500/15 text-sky-800 border border-sky-500/20 text-[10px] font-extrabold px-2.5 py-1 rounded-full">View Students</span>
                                <i class="fa-solid fa-chevron-right text-slate-500 text-xs"></i>
                            </div>
                            <h3 class="text-lg font-extrabold text-slate-900 mt-3.5 tracking-tight truncate">${safeName}</h3>
                        </div>
                        <div class="mt-4 pt-3 border-t border-white/50 flex items-center justify-between text-[11px] font-bold text-slate-600">
                            <span>Promote Class</span>
                            <i class="fa-solid fa-angles-up text-sky-700"></i>
                        </div>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', card);
            });
        }

        function populateTargetClassSelect() {
            const sel = document.getElementById('targetClassSelect');
            sel.innerHTML = '<option value="">-- Select Class --</option>';
            allClasses.forEach(c => {
                sel.innerHTML += `<option value="${escapeHtml(c.id)}">${escapeHtml(c.class_name)}</option>`;
            });
        }

        async function selectClass(classId, className) {
            currentClassId = classId;
            currentClassName = className;
            selectMode = false;
            clearSelection(true);

            document.getElementById('classGridSection').classList.add('hidden');
            document.getElementById('studentsTableSection').classList.remove('hidden');
            document.getElementById('btnBackToGrid').classList.remove('hidden');
            document.getElementById('searchWrapper').classList.remove('hidden');
            document.getElementById('btnSelectMode').classList.remove('hidden');
            document.getElementById('thCheck').classList.add('hidden');

            const btn = document.getElementById('btnSelectMode');
            btn.innerHTML = '<i class="fa-regular fa-square-check"></i> Select';

            document.getElementById('viewTitle').textContent = `Class: ${className}`;
            document.getElementById('viewSubtitle').textContent = `Manage students in ${className}. Select students to promote to another class.`;

            const tbody = document.getElementById('studentsTableBody');
            tbody.innerHTML = `<tr><td colspan="10" class="px-4 py-8 text-center text-slate-600 text-xs"><i class="fa-solid fa-spinner fa-spin mr-2 text-sky-700"></i> Loading students...</td></tr>`;

            try {
                const data = await fetchJson(`${API_URL}?action=get_class_overview&class_id=${encodeURIComponent(classId)}&year=${encodeURIComponent(selectedYear)}`);
                if (!data.success) {
                    showToast(data.message || 'Failed to load class overview.', 'bg-rose-600');
                    return;
                }
                currentClassStudents = data.students || [];
                document.getElementById('totalStudentsBadge').textContent = `Total: ${currentClassStudents.length}`;
                renderStudentsTable(currentClassStudents);
            } catch (err) {
                console.error(err);
                showToast('Server error while loading students.', 'bg-rose-600');
            }
        }

        function renderStudentsTable(list) {
            const tbody = document.getElementById('studentsTableBody');
            tbody.innerHTML = '';
            if (!list.length) {
                tbody.innerHTML = `<tr><td colspan="10" class="px-4 py-8 text-center text-slate-600 text-xs">No students found in this class.</td></tr>`;
                return;
            }
            list.forEach((s, idx) => {
                const safeId = Number(s.id);
                const safeName = escapeHtml(s.student_name || 'N/A');
                const safeJsName = escapeJsSingleQuote(s.student_name || '');
                const safeCode = escapeHtml(s.student_code || 'N/A');
                const safeJsCode = escapeJsSingleQuote(s.student_code || '');
                const safeGender = escapeHtml(s.gender || '-');
                const photoSrc = escapeHtml(s.photo && s.photo.trim() !== '' ? s.photo : 'https://via.placeholder.com/150');
                const checked = selectedStudents[safeId] ? 'checked' : '';
                const rowSel = selectedStudents[safeId] ? 'row-selected' : '';
                const pct = Number(s.percentage) || 0;

                const row = `
                    <tr class="hover:bg-white/40 transition ${rowSel}" id="row_${safeId}">
                        <td class="check-cell ${selectMode ? '' : 'hidden'} px-3 py-2.5 text-center">
                            <input type="checkbox" onclick="toggleStudent(${safeId}, '${safeJsName}', '${safeJsCode}')" ${checked} class="w-4 h-4 accent-sky-600 cursor-pointer">
                        </td>
                        <td class="px-3 py-2.5 text-center text-xs font-bold text-slate-600">${idx + 1}</td>
                        <td class="px-3 py-2.5 text-center">
                            <img src="${photoSrc}" class="w-9 h-9 rounded-full mx-auto object-cover border border-white/80 shadow-2xs" alt="${safeName}">
                        </td>
                        <td class="px-4 py-2.5 font-mono text-xs font-bold text-sky-800">${safeCode}</td>
                        <td class="px-4 py-2.5 font-bold text-slate-900 text-xs sm:text-sm">${safeName}</td>
                        <td class="px-4 py-2.5 text-center text-xs text-slate-600 font-medium">${safeGender}</td>
                        <td class="px-4 py-2.5 text-center text-xs font-bold text-slate-800">${escapeHtml(s.obtained ?? 0)} / ${escapeHtml(s.possible ?? 0)}</td>
                        <td class="px-4 py-2.5 text-center text-xs font-extrabold ${pct >= 50 ? 'text-emerald-700' : 'text-rose-600'}">${escapeHtml(pct)}%</td>
                        <td class="px-4 py-2.5 text-center text-xs font-bold text-slate-700">${s.rank !== null && s.rank !== undefined ? '#' + escapeHtml(s.rank) : '-'}</td>
                        <td class="px-4 py-2.5 text-right">
                            <button type="button" onclick="openStudentDetail(${safeId})" class="bg-white/65 hover:bg-slate-900 hover:text-white border border-white/80 text-slate-800 text-[11px] font-bold px-3 py-1.5 rounded-xl transition cursor-pointer">
                                Full Marks
                            </button>
                        </td>
                    </tr>
                `;
                tbody.insertAdjacentHTML('beforeend', row);
            });
            updateCheckAllState();
        }

        function filterStudents() {
            const q = document.getElementById('searchInput').value.toLowerCase().trim();
            const filtered = currentClassStudents.filter(s =>
                (s.student_name || '').toLowerCase().includes(q) ||
                (s.student_code || '').toLowerCase().includes(q)
            );
            renderStudentsTable(filtered);
        }

        function showClassesGrid() {
            document.getElementById('studentsTableSection').classList.add('hidden');
            document.getElementById('classGridSection').classList.remove('hidden');
            document.getElementById('btnBackToGrid').classList.add('hidden');
            document.getElementById('searchWrapper').classList.add('hidden');
            document.getElementById('btnSelectMode').classList.add('hidden');
            document.getElementById('searchInput').value = '';
            document.getElementById('totalStudentsBadge').textContent = '';
            document.getElementById('viewTitle').textContent = 'Select Class';
            document.getElementById('viewSubtitle').textContent = 'Choose a class to view marks and promote students to the next grade';
            currentClassId = '';
            currentClassName = '';
            clearSelection(true);
        }

        function toggleSelectMode() {
            selectMode = !selectMode;
            document.getElementById('thCheck').classList.toggle('hidden', !selectMode);
            document.querySelectorAll('.check-cell').forEach(el => el.classList.toggle('hidden', !selectMode));
            const btn = document.getElementById('btnSelectMode');
            if (selectMode) {
                btn.innerHTML = '<i class="fa-solid fa-xmark"></i> Cancel';
            } else {
                btn.innerHTML = '<i class="fa-regular fa-square-check"></i> Select';
                clearSelection(true);
            }
        }

        function toggleStudent(id, name, code) {
            const row = document.getElementById(`row_${id}`);
            if (selectedStudents[id]) {
                delete selectedStudents[id];
                if (row) row.classList.remove('row-selected');
            } else {
                selectedStudents[id] = { id, name, code };
                if (row) row.classList.add('row-selected');
            }
            updateSelectionBar();
            updateCheckAllState();
        }

        function toggleCheckAll(checkbox) {
            currentClassStudents.forEach(s => {
                const row = document.getElementById(`row_${s.id}`);
                if (!row) return;
                const cb = row.querySelector('input[type=checkbox]');
                if (checkbox.checked) {
                    selectedStudents[s.id] = { id: s.id, name: s.student_name, code: s.student_code };
                    if (cb) cb.checked = true;
                    row.classList.add('row-selected');
                } else {
                    delete selectedStudents[s.id];
                    if (cb) cb.checked = false;
                    row.classList.remove('row-selected');
                }
            });
            updateSelectionBar();
        }

        function updateCheckAllState() {
            const checkAll = document.getElementById('checkAll');
            if (!checkAll || !currentClassStudents.length) return;
            checkAll.checked = currentClassStudents.every(s => Boolean(selectedStudents[s.id]));
        }

        function updateSelectionBar() {
            const count = Object.keys(selectedStudents).length;
            const bar = document.getElementById('selectionBar');
            document.getElementById('selectionCount').textContent = `${count} student${count === 1 ? '' : 's'} selected`;
            bar.classList.toggle('hidden', count === 0);
        }

        function clearSelection(silent) {
            selectedStudents = {};
            document.querySelectorAll('#studentsTableBody tr').forEach(r => r.classList.remove('row-selected'));
            document.querySelectorAll('#studentsTableBody input[type=checkbox]').forEach(cb => cb.checked = false);
            if (!silent) updateSelectionBar();
            document.getElementById('selectionBar').classList.add('hidden');
        }

        async function openStudentDetail(studentId) {
            const modal = document.getElementById('studentDetailModal');
            const body = document.getElementById('studentDetailBody');
            body.innerHTML = `<div class="text-center py-10 text-slate-500 text-xs"><i class="fa-solid fa-spinner fa-spin text-xl text-sky-700"></i></div>`;
            modal.style.display = 'flex';

            try {
                const data = await fetchJson(`${API_URL}?action=get_student_report&class_id=${encodeURIComponent(currentClassId)}&year=${encodeURIComponent(selectedYear)}&student_id=${encodeURIComponent(studentId)}`);
                if (!data.success) {
                    body.innerHTML = `<div class="text-center py-10 text-rose-600 text-xs font-semibold">${escapeHtml(data.message || 'Unable to load report.')}</div>`;
                    return;
                }
                renderStudentReport(data.student, data.report);
            } catch (err) {
                body.innerHTML = `<div class="text-center py-10 text-rose-600 text-xs font-semibold">Server error loading report.</div>`;
            }
        }

        function renderStudentReport(student, report) {
            const body = document.getElementById('studentDetailBody');
            const summary = report.summary || { obtained: 0, possible: 0, percentage: 0, count: 0, rank: null };

            let html = `
                <div class="flex items-center justify-between gap-3 flex-wrap mb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">${escapeHtml(student.student_name || 'Student')}</h2>
                        <p class="text-xs text-slate-500">${escapeHtml(student.class_name || '')} · Code: ${escapeHtml(student.student_code || 'N/A')}</p>
                    </div>
                    <div class="inline-flex items-center gap-2 bg-emerald-50 text-emerald-700 border border-emerald-200 px-3 py-1.5 rounded-full text-xs font-extrabold">
                        Overall: ${escapeHtml(summary.percentage ?? 0)}% ${summary.rank !== null && summary.rank !== undefined ? '· Rank #' + escapeHtml(summary.rank) : ''}
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3 mb-5">
                    <div class="bg-slate-100 border border-slate-200 rounded-2xl p-3 text-center">
                        <div class="text-[10px] font-bold uppercase text-slate-500">Total</div>
                        <div class="text-base font-extrabold text-slate-900">${escapeHtml(summary.obtained ?? 0)}/${escapeHtml(summary.possible ?? 0)}</div>
                    </div>
                    <div class="bg-slate-100 border border-slate-200 rounded-2xl p-3 text-center">
                        <div class="text-[10px] font-bold uppercase text-slate-500">Average</div>
                        <div class="text-base font-extrabold text-slate-900">${escapeHtml(summary.percentage ?? 0)}%</div>
                    </div>
                    <div class="bg-slate-100 border border-slate-200 rounded-2xl p-3 text-center">
                        <div class="text-[10px] font-bold uppercase text-slate-500">CATs</div>
                        <div class="text-base font-extrabold text-slate-900">${escapeHtml(summary.count ?? 0)}</div>
                    </div>
                </div>
            `;

            if (!report.terms || !report.terms.length) {
                html += `<div class="text-center py-8 text-slate-400 text-xs"><i class="fa-regular fa-circle-info text-xl mb-2 block"></i>No marks recorded yet.</div>`;
            } else {
                report.terms.forEach(term => {
                    html += `<div class="border border-slate-200 rounded-2xl p-4 mb-3 bg-white">
                        <div class="flex items-center justify-between mb-3 gap-2">
                            <span class="font-extrabold text-sm text-slate-900">${escapeHtml(term.term)}</span>
                            <span class="text-xs font-bold text-slate-500">${escapeHtml(term.obtained)}/${escapeHtml(term.possible)} · ${escapeHtml(term.percentage)}% ${term.rank !== null && term.rank !== undefined ? '· Rank #' + escapeHtml(term.rank) : ''}</span>
                        </div>
                        <div class="space-y-2">`;
                    (term.subjects || []).forEach(subj => {
                        html += `<div class="flex items-center justify-between bg-slate-50 border border-slate-100 rounded-xl px-3 py-2 text-xs">
                            <span class="font-bold text-slate-700">${escapeHtml(subj.subject_name)}</span>
                            <span class="font-extrabold text-slate-700">${escapeHtml(subj.obtained)}/${escapeHtml(subj.possible)}</span>
                        </div>`;
                    });
                    html += `</div></div>`;
                });
            }

            body.innerHTML = html;
        }

        function closeDetailModal() {
            document.getElementById('studentDetailModal').style.display = 'none';
        }

        function openPromoteModal() {
            const count = Object.keys(selectedStudents).length;
            if (count === 0) {
                showToast('Select at least one student first.', 'bg-rose-600');
                return;
            }
            document.getElementById('step1Count').textContent = count;
            document.getElementById('targetClassSelect').value = '';
            backToStep1();
            document.getElementById('promoteModal').style.display = 'flex';
        }

        function closePromoteModal() {
            document.getElementById('promoteModal').style.display = 'none';
        }

        function backToStep1() {
            document.getElementById('promoteStep1').classList.remove('hidden');
            document.getElementById('promoteStep2').classList.add('hidden');
            document.getElementById('dotStep1').classList.add('active');
            document.getElementById('dotStep1').classList.remove('done');
            document.getElementById('dotStep2').classList.remove('active', 'done');
        }

        function goToReview() {
            const sel = document.getElementById('targetClassSelect');
            const classId = sel.value;
            if (!classId) {
                showToast('Please select a target class.', 'bg-rose-600');
                return;
            }
            targetClassId = classId;
            targetClassName = sel.options[sel.selectedIndex].text;

            if (String(targetClassId) === String(currentClassId)) {
                showToast('That is already this class. Choose a different class.', 'bg-rose-600');
                return;
            }

            const listEl = document.getElementById('reviewList');
            listEl.innerHTML = '';
            Object.values(selectedStudents).forEach(s => {
                listEl.insertAdjacentHTML('beforeend', `
                    <div class="flex items-center justify-between px-4 py-2.5 text-xs sm:text-sm gap-2">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 truncate">${escapeHtml(s.name)}</div>
                            <div class="text-[10px] text-slate-500 font-mono truncate">${escapeHtml(s.code || '')}</div>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-slate-600 shrink-0">
                            <span>${escapeHtml(currentClassName)}</span>
                            <span class="promo-arrow"><i class="fa-solid fa-arrow-right text-[11px]"></i></span>
                            <span class="font-bold text-sky-700">${escapeHtml(targetClassName)}</span>
                        </div>
                    </div>
                `);
            });
            document.getElementById('reviewTargetClass').textContent = targetClassName;

            document.getElementById('promoteStep1').classList.add('hidden');
            document.getElementById('promoteStep2').classList.remove('hidden');
            document.getElementById('dotStep1').classList.add('done');
            document.getElementById('dotStep1').classList.remove('active');
            document.getElementById('dotStep2').classList.add('active');
        }

        function openConfirmationPrompt() {
            const count = Object.keys(selectedStudents).length;
            document.getElementById('confirmStudentCount').textContent = count;
            document.getElementById('confirmTargetName').textContent = targetClassName;
            document.getElementById('confirmPromptModal').style.display = 'flex';
        }

        function closeConfirmationPrompt() {
            document.getElementById('confirmPromptModal').style.display = 'none';
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDetailModal();
                closePromoteModal();
                closeConfirmationPrompt();
            }
        });

        async function confirmPromote() {
            const btn = document.getElementById('confirmPromoteBtn');
            const original = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Promoting...';

            try {
                const ids = Object.keys(selectedStudents);
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'promote',
                        student_ids: ids,
                        target_class_id: targetClassId
                    })
                });
                const data = await res.json();

                if (data.success) {
                    showToast(`${data.promoted_count || ids.length} student(s) promoted to ${targetClassName}.`, 'bg-emerald-600');
                    closeConfirmationPrompt();
                    closePromoteModal();
                    clearSelection();
                    if (selectMode) toggleSelectMode();
                    await selectClass(currentClassId, currentClassName);
                } else {
                    showToast(data.message || 'Failed to promote students.', 'bg-rose-600');
                }
            } catch (err) {
                console.error(err);
                showToast('Server error while promoting students.', 'bg-rose-600');
            } finally {
                btn.disabled = false;
                btn.innerHTML = original;
            }
        }

        // Chat Notifications polling
        let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0', 10) || 0;
        let chatToastTimer = null;

        function setUnreadBadges(count) {
            const topBadge = document.getElementById('unreadBadge');
            const floatingBadge = document.getElementById('floatingUnreadBadge');
            const displayText = count > 99 ? '99+' : String(count);

            [topBadge, floatingBadge].forEach(badge => {
                if (!badge) return;
                if (count > 0) {
                    badge.innerText = displayText;
                    badge.style.display = 'flex';
                } else {
                    badge.innerText = '0';
                    badge.style.display = 'none';
                }
            });
        }

        function openChatAndResetBadge() {
            setUnreadBadges(0);
            const toast = document.getElementById('chatToast');
            if (toast) toast.style.display = 'none';
            window.location.href = '/nyacyina/admin/ajax_chat.php';
        }

        function showChatToastNotification(msg) {
            const toast = document.getElementById('chatToast');
            const toastSender = document.getElementById('toastSender');
            const toastMessage = document.getElementById('toastMessage');
            if (!toast || !toastSender || !toastMessage) return;

            toastSender.innerText = msg.sender_name ? `${msg.sender_name} (${msg.sender_role || 'User'})` : 'New Message';
            let contentPreview = msg.message;
            if (!contentPreview && msg.media_type) {
                contentPreview = `Sent a ${msg.media_type}`;
            }
            toastMessage.innerText = contentPreview || 'New notification received';
            toast.style.display = 'flex';

            clearTimeout(chatToastTimer);
            chatToastTimer = setTimeout(() => {
                toast.style.display = 'none';
            }, 4000);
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
                        const msgId = parseInt(msg.id, 10) || 0;
                        const isMyMessage = Number(msg.sender_id) === Number(data.current_user_id) && msg.sender_role === data.current_role;

                        if (msgId > notificationLastId && !isMyMessage) {
                            unreadCount++;
                            latestNewMsg = msg;
                        }

                        if (msgId > latestId) {
                            latestId = msgId;
                        }
                    });

                    if (unreadCount > 0) {
                        setUnreadBadges(unreadCount);
                    }

                    if (latestNewMsg) {
                        showChatToastNotification(latestNewMsg);
                    }

                    if (latestId > notificationLastId) {
                        notificationLastId = latestId;
                        localStorage.setItem('chat_notification_last_id', String(latestId));
                    }
                })
                .catch(() => {});
        }

        document.addEventListener('DOMContentLoaded', () => {
            init();
            checkChatNotifications();
            setInterval(checkChatNotifications, 5000);
        });
    </script>
</body>
</html>
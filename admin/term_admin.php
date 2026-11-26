<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name'], ENT_QUOTES, 'UTF-8') : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);

$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) mkdir($dataDir, 0777, true);
$yearsFile = $dataDir . '/academic_years.json';
if (!file_exists($yearsFile)) file_put_contents($yearsFile, json_encode([]));
$activeTermFile = $dataDir . '/active_term.txt';
if (!file_exists($activeTermFile)) file_put_contents($activeTermFile, '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Year Management — KIVUHILLS ACADEMY</title>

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
            background: transparent;
            border: 0;
            cursor: pointer;
            width: 100%;
            text-align: left;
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

        .year-card {
            background: rgba(255, 255, 255, 0.38);
            border: 1px solid rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(16px);
            border-radius: 20px;
            padding: 18px;
            transition: all 0.22s ease;
        }

        .year-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.56);
            border-color: rgba(2, 132, 199, 0.45);
            box-shadow: 0 12px 24px -10px rgba(15, 23, 42, 0.18);
        }

        .term-btn {
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .term-btn.active-term {
            background: #10b981;
            color: #ffffff;
            border-color: #10b981;
            box-shadow: 0 6px 14px rgba(16, 185, 129, 0.3);
        }

        .term-btn.inactive-term {
            background: rgba(255, 255, 255, 0.65);
            color: #475569;
            border-color: rgba(255, 255, 255, 0.85);
        }

        .term-btn.inactive-term:hover {
            background: rgba(255, 255, 255, 0.9);
            color: #0f172a;
        }

        .glass-table-wrap {
            background: rgba(255, 255, 255, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 18px;
            overflow-x: auto;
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
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            width: 100%;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.25);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.85);
            animation: modalPopIn 0.2s ease-out;
        }

        .btn-academic-year {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            font-size: 12px;
            font-weight: 700;
            color: #ffffff;
            background: linear-gradient(135deg, #0284c7, #0369a1);
            border: 1px solid rgba(255, 255, 255, 0.45);
            border-radius: 12px;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.28);
            transition: all 0.2s ease;
        }

        .btn-academic-year:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(2, 132, 199, 0.36);
        }

        .btn-academic-year .icon-pointer {
            color: #facc15;
            animation: tap-hand 1.2s infinite ease-in-out;
        }

        @keyframes tap-hand {
            0%, 100% { transform: scale(1) rotate(0deg); }
            50% { transform: scale(0.85) rotate(-15deg); }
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
                width: auto;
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

    <div id="toastNotification" class="hidden fixed top-5 right-5 z-[100000] px-4 py-3 rounded-2xl shadow-xl text-white text-xs sm:text-sm font-semibold flex items-center gap-2 transition-all"></div>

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
                        <button type="button" id="navAcademicBtn" onclick="showView('academic')" class="nav-item active">
                            <i class="fa-solid fa-calendar-check w-4"></i> Academic Year
                        </button>
                    </li>
                    <li>
                        <button type="button" id="navCategoriesBtn" onclick="showView('categories')" class="nav-item">
                            <i class="fa-solid fa-folder-plus w-4"></i> Class Categories Tab
                        </button>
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
                    <h1 id="headerTitle">Academic Year Management</h1>
                    <p id="headerSubtitle">Create academic years, manage terms, and set the active term</p>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <div class="notif-btn" onclick="openChatAndResetBadge()" title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span id="unreadBadge" class="notif-badge" style="display:none;">0</span>
                    </div>
                </div>
            </div>

            <!-- Overview -->
            <div id="overviewSection" class="hidden flex-col gap-6 flex-1">
                <div class="glass-box flex-1 items-center justify-center text-center py-12">
                    <div class="max-w-md mx-auto">
                        <div class="w-14 h-14 rounded-2xl bg-sky-500/15 text-sky-700 flex items-center justify-center text-2xl mx-auto mb-4">
                            <i class="fa-solid fa-school"></i>
                        </div>
                        <h2 class="text-lg font-extrabold text-slate-900">Welcome to the Admin Workspace</h2>
                        <p class="text-slate-600 text-xs sm:text-sm mt-2">Use the sidebar or quick actions to manage academic years, active terms, class categories, and records.</p>
                        <button type="button" onclick="showView('academic')" class="mt-5 bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition shadow-sm cursor-pointer">
                            Return to Academic Year
                        </button>
                    </div>
                </div>
            </div>

            <!-- Categories -->
            <div id="categorySection" class="hidden glass-box flex-1">
                <div>
                    <div class="box-header">
                        <div>
                            <div class="box-title">Class Categories</div>
                            <div class="box-subtitle">Manage all registered school class classifications</div>
                        </div>
                        <div class="flex gap-2.5 flex-wrap">
                            <button type="button" onclick="showView('academic')" class="bg-white/65 hover:bg-white/90 text-slate-800 text-xs font-bold px-3.5 py-2 rounded-xl transition flex items-center gap-2 border border-white/80 cursor-pointer">
                                <i class="fa-solid fa-arrow-left"></i> Academic Year
                            </button>
                            <button type="button" onclick="openModal()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-4 py-2 rounded-xl transition flex items-center gap-2 shadow-sm cursor-pointer">
                                <i class="fa-solid fa-plus"></i> New Category
                            </button>
                        </div>
                    </div>
                    <div class="mt-5 glass-table-wrap">
                        <table class="w-full text-left text-sm border-collapse min-w-[540px]">
                            <thead>
                                <tr class="bg-white/45 border-b border-white/60 text-[11px] text-slate-700 uppercase font-extrabold tracking-wider">
                                    <th class="py-3 px-4"># ID</th>
                                    <th class="py-3 px-4">Category Name</th>
                                    <th class="py-3 px-4">Created Date</th>
                                    <th class="py-3 px-4 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody id="categoryTableBody" class="divide-y divide-white/40 text-xs text-slate-800">
                                <tr><td colspan="4" class="py-6 text-center text-slate-600 text-xs font-semibold"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="pt-4 mt-6 border-t border-white/45 flex justify-between items-center text-[11px] font-medium text-slate-600">
                    <span>Showing registered categories</span>
                    <span id="categoryCount" class="font-bold text-slate-800">Total: 0 Categories</span>
                </div>
            </div>

            <!-- Academic Year (default) -->
            <div id="academicSection" class="glass-box flex-1">
                <div>
                    <div class="box-header">
                        <div>
                            <div class="box-title flex items-center gap-2">
                                <i class="fa-solid fa-calendar-check text-sky-700"></i> Academic Year Management
                            </div>
                            <div class="box-subtitle">Create academic years, manage terms, and set the active term</div>
                        </div>
                        <div class="flex gap-2.5 flex-wrap">
                            <button type="button" onclick="showView('overview')" class="bg-white/65 hover:bg-white/90 text-slate-800 text-xs font-bold px-3.5 py-2.5 rounded-xl transition flex items-center gap-2 border border-white/80 cursor-pointer">
                                <i class="fa-solid fa-arrow-left"></i> Back
                            </button>
                            <button type="button" onclick="openAcademicModal()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-sm cursor-pointer">
                                <i class="fa-solid fa-plus"></i>
                                <span>New Academic Year</span>
                            </button>
                        </div>
                    </div>

                    <div id="activeTermDisplay" class="mt-4 bg-white/45 border border-white/70 rounded-2xl p-3.5 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                            <span class="text-xs font-bold text-slate-700">Currently Active Term:</span>
                            <span id="activeTermText" class="text-xs font-extrabold text-slate-900">None set</span>
                        </div>
                        <span class="text-[11px] font-medium text-slate-500">Stored in active_term.txt</span>
                    </div>

                    <div id="academicYearsList" class="mt-5 space-y-3.5">
                        <div class="text-center text-slate-600 text-xs font-semibold py-8"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading...</div>
                    </div>

                    <div class="mt-5 pt-4 border-t border-white/45 flex flex-wrap items-center justify-between gap-3">
                        <button type="button" class="btn-academic-year" onclick="window.location.href='/nyacyina/teacher/export_students.php';">
                            <i class="fa-solid fa-graduation-cap text-sm"></i>
                            <span>Ending the Academic Year</span>
                            <i class="fa-solid fa-hand-pointer icon-pointer"></i>
                        </button>
                    </div>
                </div>

                <div class="pt-4 mt-6 border-t border-white/45 flex justify-between items-center text-[11px] font-medium text-slate-600">
                    <span>KIVUHILLS ACADEMY · Academic Year &amp; Term Control</span>
                    <span id="academicYearCount" class="font-bold text-slate-800">Total: 0 Years</span>
                </div>
            </div>

        </main>
    </div>

    <!-- Category Modal -->
    <div id="categoryModal" class="glass-modal-backdrop" role="dialog" aria-modal="true" onclick="if(event.target===this) closeModal()">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="bg-slate-900 px-5 py-4 flex justify-between items-center text-white">
                <h3 class="font-bold text-sm flex items-center gap-2"><i class="fa-solid fa-folder-plus text-sky-400"></i> Add Class Category</h3>
                <button type="button" onclick="closeModal()" class="text-slate-400 hover:text-white transition cursor-pointer"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <form id="categoryForm" class="p-5 space-y-4">
                <div>
                    <label for="category_name" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Category Name</label>
                    <input type="text" id="category_name" name="category_name" required placeholder="e.g. Primary 1" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>
                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeModal()" class="px-4 py-2.5 bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2.5 bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer"><i class="fa-solid fa-check"></i> Save</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Academic Year Modal -->
    <div id="academicModal" class="glass-modal-backdrop" role="dialog" aria-modal="true" onclick="if(event.target===this) closeAcademicModal()">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="bg-slate-900 px-5 py-4 flex justify-between items-center text-white">
                <h3 class="font-bold text-sm flex items-center gap-2"><i class="fa-solid fa-calendar-plus text-sky-400"></i> Add Academic Year</h3>
                <button type="button" onclick="closeAcademicModal()" class="text-slate-400 hover:text-white transition cursor-pointer"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <form id="academicForm" class="p-5 space-y-4">
                <div>
                    <label for="academic_year_name" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Year Name</label>
                    <input type="text" id="academic_year_name" name="year_name" required placeholder="e.g. 2026-2027" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>
                <div>
                    <label for="academic_start_date" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Start Date</label>
                    <input type="date" id="academic_start_date" name="start_date" required class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>
                <div>
                    <label for="academic_end_date" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">End Date</label>
                    <input type="date" id="academic_end_date" name="end_date" required class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>
                <div class="bg-slate-100/90 rounded-xl p-3 border border-slate-200">
                    <p class="text-xs text-slate-600 flex items-center gap-2"><i class="fa-solid fa-circle-info text-sky-600"></i> Three terms will be created automatically.</p>
                </div>
                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeAcademicModal()" class="px-4 py-2.5 bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">Cancel</button>
                    <button type="submit" class="px-4 py-2.5 bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer"><i class="fa-solid fa-check"></i> Create</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmModal" class="glass-modal-backdrop" role="dialog" aria-modal="true" onclick="if(event.target===this) closeConfirmModal()">
        <div class="glass-modal-card max-w-sm my-auto">
            <div class="bg-slate-900 px-5 py-4 flex justify-between items-center text-white">
                <h3 class="font-bold text-sm flex items-center gap-2"><i class="fa-solid fa-triangle-exclamation text-amber-400"></i> Confirm Activation</h3>
                <button type="button" onclick="closeConfirmModal()" class="text-slate-400 hover:text-white transition cursor-pointer"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <div class="p-5 space-y-4">
                <p class="text-sm font-semibold text-slate-800">Are you sure you want to activate <strong id="confirmTermName"></strong>?</p>
                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeConfirmModal()" class="px-4 py-2.5 bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">Cancel</button>
                    <button type="button" id="confirmActivateBtn" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer"><i class="fa-solid fa-check"></i> Confirm</button>
                </div>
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

        function showView(viewName) {
            const overview = document.getElementById('overviewSection');
            const categories = document.getElementById('categorySection');
            const academic = document.getElementById('academicSection');
            const navCategories = document.getElementById('navCategoriesBtn');
            const navAcademic = document.getElementById('navAcademicBtn');
            const headerTitle = document.getElementById('headerTitle');
            const headerSubtitle = document.getElementById('headerSubtitle');

            overview.classList.add('hidden');
            overview.classList.remove('flex');
            categories.classList.add('hidden');
            academic.classList.add('hidden');

            [navCategories, navAcademic].forEach(btn => {
                if (btn) btn.classList.remove('active');
            });

            if (viewName === 'categories') {
                categories.classList.remove('hidden');
                if (navCategories) navCategories.classList.add('active');
                headerTitle.textContent = "Class Category Management";
                headerSubtitle.textContent = "Manage registered class categories";
                fetchCategories();
            } else if (viewName === 'academic') {
                academic.classList.remove('hidden');
                if (navAcademic) navAcademic.classList.add('active');
                headerTitle.textContent = "Academic Year Management";
                headerSubtitle.textContent = "Create academic years, manage terms, and set the active term";
                fetchAcademicYears();
            } else {
                overview.classList.remove('hidden');
                overview.classList.add('flex');
                headerTitle.textContent = "KIVUHILLS ACADEMY Workspace";
                headerSubtitle.textContent = "Navigate modules from the sidebar or return to Academic Year";
            }
        }

        function showToast(message, bgColor) {
            const toast = document.getElementById('toastNotification');
            toast.className = `fixed top-5 right-5 z-[100000] px-4 py-3 rounded-2xl shadow-xl text-white text-xs sm:text-sm font-semibold flex items-center gap-2 transition-all ${bgColor}`;
            toast.innerHTML = `<i class="fa-solid fa-circle-info"></i> <span>${escapeHtml(message)}</span>`;
            toast.classList.remove('hidden');
            setTimeout(() => toast.classList.add('hidden'), 4000);
        }

        // Categories
        async function fetchCategories() {
            const tableBody = document.getElementById('categoryTableBody');
            const countLabel = document.getElementById('categoryCount');
            try {
                const response = await fetch('api/get_categories.php');
                const result = await response.json();
                if (result.success) {
                    tableBody.innerHTML = '';
                    if (!Array.isArray(result.data) || result.data.length === 0) {
                        tableBody.innerHTML = `<tr><td colspan="4" class="py-6 text-center text-slate-600 text-xs font-semibold">No categories found.</td></tr>`;
                        countLabel.textContent = 'Total: 0 Categories';
                        return;
                    }
                    result.data.forEach(cat => {
                        const row = document.createElement('tr');
                        row.className = 'hover:bg-white/40 transition';
                        row.innerHTML = `
                            <td class="py-3.5 px-4 font-mono text-xs font-bold text-slate-600">${escapeHtml(cat.id)}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-900">${escapeHtml(cat.category_name)}</td>
                            <td class="py-3.5 px-4 text-xs text-slate-600">${escapeHtml(cat.created_at || 'N/A')}</td>
                            <td class="py-3.5 px-4 text-right"><span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">Active</span></td>
                        `;
                        tableBody.appendChild(row);
                    });
                    countLabel.textContent = `Total: ${result.data.length} Categories`;
                } else {
                    showToast(result.message || 'Failed to fetch categories.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Database connection error.', 'bg-rose-600');
            }
        }

        function openModal() {
            document.getElementById('categoryModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('categoryModal').style.display = 'none';
            document.getElementById('categoryForm').reset();
        }

        document.getElementById('categoryForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const name = document.getElementById('category_name').value.trim();
            if (!name) return;
            try {
                const response = await fetch('api/add_category.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ category_name: name })
                });
                const result = await response.json();
                if (result.success) {
                    showToast(result.message, 'bg-emerald-600');
                    closeModal();
                    await fetchCategories();
                    showView('categories');
                } else {
                    showToast(result.message || 'Error adding category.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        });

        // Academic
        function openAcademicModal() {
            document.getElementById('academicModal').style.display = 'flex';
        }

        function closeAcademicModal() {
            document.getElementById('academicModal').style.display = 'none';
            document.getElementById('academicForm').reset();
        }

        document.getElementById('academicForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const yearName = document.getElementById('academic_year_name').value.trim();
            const startDate = document.getElementById('academic_start_date').value;
            const endDate = document.getElementById('academic_end_date').value;
            if (!yearName || !startDate || !endDate) return;
            try {
                const response = await fetch('api/academic_api.php?action=add_year', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ year_name: yearName, start_date: startDate, end_date: endDate })
                });
                const result = await response.json();
                if (result.success) {
                    showToast(result.message, 'bg-emerald-600');
                    closeAcademicModal();
                    await fetchAcademicYears();
                    showView('academic');
                } else {
                    showToast(result.message || 'Error creating academic year.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        });

        async function fetchAcademicYears() {
            const container = document.getElementById('academicYearsList');
            const countLabel = document.getElementById('academicYearCount');
            try {
                const response = await fetch('api/academic_api.php?action=get_years');
                const result = await response.json();
                if (result.success) {
                    const years = result.data || [];
                    container.innerHTML = '';
                    if (years.length === 0) {
                        container.innerHTML = `
                            <div class="text-center text-slate-600 text-xs sm:text-sm py-12 border-2 border-dashed border-white/70 bg-white/25 rounded-2xl">
                                <i class="fa-solid fa-calendar-plus text-3xl block mb-3 text-slate-500"></i>
                                No academic years created yet.
                                <button type="button" onclick="openAcademicModal()" class="block mx-auto mt-3 text-sky-700 hover:text-sky-900 font-bold text-xs sm:text-sm cursor-pointer">
                                    <i class="fa-solid fa-plus"></i> Create your first academic year
                                </button>
                            </div>
                        `;
                        countLabel.textContent = 'Total: 0 Years';
                        updateActiveTermDisplay();
                        return;
                    }

                    const activeResp = await fetch('api/academic_api.php?action=get_active_term');
                    const activeResult = await activeResp.json();
                    let activeTermText = 'None set';
                    if (activeResult.success && activeResult.data) {
                        activeTermText = activeResult.data;
                    }
                    document.getElementById('activeTermText').textContent = activeTermText;

                    years.forEach((year) => {
                        const card = document.createElement('div');
                        card.className = 'year-card';
                        let termsHtml = '';
                        const termNames = ['Term 1', 'Term 2', 'Term 3'];
                        const termIds = ['term1', 'term2', 'term3'];
                        if (!year.terms || year.terms.length === 0) {
                            year.terms = termIds.map((id, i) => ({ id, name: termNames[i], active: false }));
                        }
                        year.terms.forEach((term) => {
                            const isActive = term.active === true;
                            const btnClass = isActive ? 'active-term' : 'inactive-term';
                            termsHtml += `
                                <button type="button" onclick="askConfirmActivate(${Number(year.id)}, '${escapeJsSingleQuote(term.id)}', '${escapeJsSingleQuote(term.name)}')"
                                        class="term-btn ${btnClass} px-3.5 py-2 rounded-xl text-xs font-bold border flex items-center gap-1.5">
                                    ${isActive ? '<i class="fa-solid fa-circle-check"></i>' : '<i class="fa-regular fa-circle"></i>'}
                                    <span>${escapeHtml(term.name)}</span>
                                    ${isActive ? '<span class="ml-0.5 text-[10px]">✓</span>' : ''}
                                </button>
                            `;
                        });
                        card.innerHTML = `
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2.5 flex-wrap">
                                        <span class="text-sm font-extrabold text-slate-900">${escapeHtml(year.year)}</span>
                                        <span class="text-xs font-medium text-slate-600"><i class="fa-regular fa-calendar mr-1"></i>${escapeHtml(year.start_date)} → ${escapeHtml(year.end_date)}</span>
                                        <span class="text-[10px] font-bold bg-white/70 text-slate-700 border border-white/80 px-2 py-0.5 rounded-full">ID: ${escapeHtml(year.id)}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-1">Created: ${escapeHtml(year.created_at || 'N/A')}</div>
                                </div>
                                <div class="flex flex-wrap gap-2">${termsHtml}</div>
                            </div>
                        `;
                        container.appendChild(card);
                    });
                    countLabel.textContent = `Total: ${years.length} Years`;
                } else {
                    showToast(result.message || 'Failed to fetch academic years.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Error loading academic years.', 'bg-rose-600');
                container.innerHTML = `<div class="text-center text-rose-700 text-xs font-semibold py-8">Failed to load data. Please refresh.</div>`;
            }
        }

        async function updateActiveTermDisplay() {
            try {
                const response = await fetch('api/academic_api.php?action=get_active_term');
                const result = await response.json();
                if (result.success && result.data) {
                    document.getElementById('activeTermText').textContent = result.data;
                } else {
                    document.getElementById('activeTermText').textContent = 'None set';
                }
            } catch (e) {}
        }

        // Confirmation
        let pendingActivation = null;
        function askConfirmActivate(yearId, termId, termName) {
            document.getElementById('confirmTermName').textContent = termName;
            document.getElementById('confirmModal').style.display = 'flex';
            pendingActivation = { yearId, termId };
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
            pendingActivation = null;
        }

        document.getElementById('confirmActivateBtn').addEventListener('click', async function() {
            if (!pendingActivation) return;
            const { yearId, termId } = pendingActivation;
            closeConfirmModal();
            try {
                const response = await fetch('api/academic_api.php?action=update_term', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ year_id: yearId, term_id: termId })
                });
                const result = await response.json();
                if (result.success) {
                    showToast(result.message, 'bg-emerald-600');
                    await fetchAcademicYears();
                } else {
                    showToast(result.message || 'Failed to update term status.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeModal();
                closeAcademicModal();
                closeConfirmModal();
            }
        });

        // Chat Notifications polling
        let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0', 10) || 0;
        let chatToastTimer = null;

        if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
            Notification.requestPermission();
        }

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

        function triggerBrowserNotification(msg) {
            if ("Notification" in window && Notification.permission === "granted") {
                const sender = msg.sender_name ? `${msg.sender_name} (${msg.sender_role || 'User'})` : 'New Message';
                let bodyText = msg.message;
                if (!bodyText && msg.media_type) {
                    bodyText = `Sent a ${msg.media_type}`;
                }

                const notification = new Notification(sender, {
                    body: bodyText || 'You received a new message',
                    icon: '/nyacyina/logo.jpg'
                });

                notification.onclick = function() {
                    window.focus();
                    openChatAndResetBadge();
                };
            }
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
                        triggerBrowserNotification(latestNewMsg);
                    }

                    if (latestId > notificationLastId) {
                        notificationLastId = latestId;
                        localStorage.setItem('chat_notification_last_id', String(latestId));
                    }
                })
                .catch(() => {});
        }

        window.addEventListener('DOMContentLoaded', function() {
            showView('academic');
            checkChatNotifications();
            setInterval(checkChatNotifications, 5000);
        });
    </script>
</body>
</html>
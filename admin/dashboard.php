<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Fallback user display name if not set in session
$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kivuhills Academy — Admin Dashboard</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.3); border-radius: 10px; }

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
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            padding: 28px 36px;
            display: flex;
            flex-direction: column;
            gap: 20px;
            overflow-y: auto;
        }

        .top-bar {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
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

        /* STAT CARDS / OVERVIEW METRICS */
        .stats-row {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 16px;
        }

        .glass-box {
            background: rgba(255, 255, 255, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(20px);
            border-radius: 22px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .stat-card-inner {
            background: rgba(255, 255, 255, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 18px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .box-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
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

        .btn-view-all {
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.8);
            padding: 6px 14px;
            border-radius: 18px;
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* DASHBOARD GRID */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 16px;
        }

        /* SVG CHART STYLES */
        .chart-container {
            width: 100%;
            height: 160px;
            position: relative;
        }

        .chart-svg {
            width: 100%;
            height: 100%;
            overflow: visible;
        }

        /* CATEGORIES & CLASSES SECTION */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 12px;
            margin-top: 10px;
        }

        .category-card {
            background: rgba(255, 255, 255, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 16px;
            padding: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .category-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.55);
            border-color: #0284c7;
        }
        .category-card.active {
            background: rgba(224, 242, 254, 0.85);
            border-color: #0284c7;
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.15);
        }

        @media (max-width: 1100px) {
            .stats-row { grid-template-columns: repeat(3, 1fr); }
            .dashboard-grid { grid-template-columns: 1fr; }
        }

        .category-details-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 16px;
        }

        .students-roster-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px;
            max-height: 180px;
            overflow-y: auto;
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

            .top-bar {
                gap: 12px;
            }

            .page-title h1 {
                font-size: 19px;
            }

            .stats-row {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .stat-card-inner {
                padding: 12px;
            }

            .stat-card-inner > div:first-child > div:last-child {
                font-size: 18px !important;
            }

            .glass-box {
                padding: 16px;
                border-radius: 18px;
            }

            .box-header {
                align-items: flex-start;
                gap: 10px;
            }

            .category-details-grid {
                grid-template-columns: minmax(0, 1fr);
            }

            .students-roster-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }
    </style>
</head>
<body>

<div class="glass-wrapper">

    <!-- LEFT SIDEBAR -->
    <div class="sidebar">
        <div>
            <div class="brand">
                <div class="brand-icon">
                    <img src="/nyacyina/icon/image.png" alt="Logo" onerror="this.onerror=null; this.src='../icon/icon.jpg';">
                </div>
                <span>KIVUHILLS ACADEMY</span>
            </div>

            <ul class="nav-menu">
                <li>
                    <button id="navOverviewBtn" onclick="showView('overview')" class="nav-item active w-full text-left">
                        <i class="fa-solid fa-gauge-high w-4"></i> Overview
                    </button>
                </li>
                <li>
                    <button id="navCategoriesBtn" onclick="showView('categories')" class="nav-item w-full text-left">
                        <i class="fa-solid fa-folder-tree w-4"></i> Class Categories
                    </button>
                </li>
                <li>
                    <a href="add_class.php" class="nav-item">
                        <i class="fa-solid fa-school w-4"></i> Add Class
                    </a>
                </li>
                <li>
                    <a href="add_student.php" class="nav-item">
                        <i class="fa-solid fa-user-graduate w-4"></i> Students Management
                    </a>
                </li>
                <li>
                    <a href="admin_teachers.php" class="nav-item">
                        <i class="fa-solid fa-chalkboard-user w-4"></i> Teacher Management
                    </a>
                </li>
                <li>
                    <a href="/nyacyina/admin/assing_teacher_class.php" class="nav-item">
                        <i class="fa-solid fa-people-arrows w-4"></i> Assign Class to Teacher
                    </a>
                </li>
                <li>
                    <a href="add_subject.php" class="nav-item">
                        <i class="fa-solid fa-book w-4"></i> Subject Management
                    </a>
                </li>
                <li>
                    <a href="discipline.php" class="nav-item">
                        <i class="fa-solid fa-scale-balanced w-4"></i> Discipline System
                    </a>
                </li>
                <li>
                    <a href="add_accountant.php" class="nav-item">
                        <i class="fa-solid fa-calculator w-4"></i> Accountants
                    </a>
                </li>
                <li>
                    <a href="parent_control.php" class="nav-item">
                        <i class="fa-solid fa-people-roof w-4"></i> Parent Management
                    </a>
                </li>
                <li>
                    <a href="/nyacyina/teacher/admin.attendance.php" class="nav-item">
                        <i class="fa-solid fa-clipboard-user w-4"></i> Attendance
                    </a>
                </li>
                <li>
                    <a href="teacher_permissions.php" class="nav-item">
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
                <li>
                    <a href="student_leadership.php" class="nav-item">
                        <i class="fa-solid fa-people-group w-4"></i> Student Leadership
                    </a>
                </li>
                <li>
                    <button id="navDeputiesBtn" onclick="showView('deputies')" class="nav-item w-full text-left">
                        <i class="fa-solid fa-user-tie w-4"></i> Deputy Accounts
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
    </div>

    <!-- MAIN DASHBOARD CONTENT -->
    <div class="main-content">

        <!-- TOP BAR -->
        <div class="top-bar">
            <div class="page-title">
                <h1 id="headerTitle">School Management Portal</h1>
                <p id="headerSubtitle">Real-time performance analytics, class categories, and student records</p>
            </div>
            
            <div class="notif-btn" onclick="openChatAndResetBadge()" title="Notifications">
                <i class="fa-regular fa-bell"></i>
                <span id="unreadBadge" class="notif-badge" style="display:none;">0</span>
            </div>
        </div>

        <!-- OVERVIEW SECTION -->
        <div id="overviewSection" style="display: flex; flex-direction: column; gap: 16px;">
            
            <!-- STAT CARDS ROW -->
            <div class="stats-row">
                <div class="stat-card-inner">
                    <div>
                        <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Students</div>
                        <div style="font-size:22px; font-weight:800; color:#0f172a; margin-top:2px;" id="totalStudents">0</div>
                    </div>
                    <i class="fa-solid fa-users" style="font-size:20px; color:#0284c7;"></i>
                </div>
                <div class="stat-card-inner">
                    <div>
                        <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Classes</div>
                        <div style="font-size:22px; font-weight:800; color:#0f172a; margin-top:2px;" id="totalClasses">0</div>
                    </div>
                    <i class="fa-solid fa-school" style="font-size:20px; color:#4f46e5;"></i>
                </div>
                <div class="stat-card-inner">
                    <div>
                        <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Categories</div>
                        <div style="font-size:22px; font-weight:800; color:#10b981; margin-top:2px;" id="totalCategories">0</div>
                    </div>
                    <i class="fa-solid fa-layer-group" style="font-size:20px; color:#10b981;"></i>
                </div>
                <div class="stat-card-inner">
                    <div>
                        <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Fee Paid</div>
                        <div style="font-size:22px; font-weight:800; color:#10b981; margin-top:2px;">$157.88K</div>
                    </div>
                    <i class="fa-solid fa-wallet" style="font-size:20px; color:#10b981;"></i>
                </div>
                <div class="stat-card-inner">
                    <div>
                        <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Rating</div>
                        <div style="font-size:22px; font-weight:800; color:#0f172a; margin-top:2px;">3.5<span style="font-size:11px; color:#64748b;">/5</span></div>
                    </div>
                    <i class="fa-solid fa-star" style="font-size:20px; color:#f59e0b;"></i>
                </div>
            </div>

            <!-- CHARTS & OVERVIEW GRids -->
            <div class="dashboard-grid">
                
                <!-- ACTIVITY TREND CARD -->
                <div class="glass-box">
                    <div class="box-header">
                        <div>
                            <div class="box-title">Fee & Enrollment Trend</div>
                            <div class="box-subtitle">Monthly financial and student growth</div>
                        </div>
                        <a href="#" onclick="showView('categories')" class="btn-view-all">Categories <i class="fa-solid fa-arrow-right"></i></a>
                    </div>

                    <div class="chart-container">
                        <svg class="chart-svg" viewBox="0 0 500 130" preserveAspectRatio="none">
                            <defs>
                                <linearGradient id="chartGradient" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#0284c7" stop-opacity="0.4"/>
                                    <stop offset="100%" stop-color="#0284c7" stop-opacity="0.0"/>
                                </linearGradient>
                            </defs>
                            <path d="M 0,90 C 120,110 220,40 310,70 C 390,95 440,20 500,30 L 500,130 L 0,130 Z" fill="url(#chartGradient)"/>
                            <path d="M 0,90 C 120,110 220,40 310,70 C 390,95 440,20 500,30" fill="none" stroke="#0284c7" stroke-width="3.5" stroke-linecap="round"/>
                        </svg>
                    </div>
                </div>

                <!-- SYSTEM METRICS CARD -->
                <div class="glass-box">
                    <div class="box-header">
                        <div class="box-title">System Status</div>
                        <span style="font-size:11px; font-weight:700; color:#10b981; background:rgba(16,185,129,0.1); padding:3px 8px; border-radius:10px;">Operational</span>
                    </div>
                    <div style="display:flex; flex-direction:column; gap:10px; font-size:13px; color:#334155;">
                        <div style="display:flex; justify-content:between; align-items:center; background:rgba(255,255,255,0.3); padding:8px 12px; border-radius:12px;">
                            <span>Database Connection</span>
                            <strong style="color:#10b981;"><i class="fa-solid fa-check-circle"></i> Connected</strong>
                        </div>
                        <div style="display:flex; justify-content:between; align-items:center; background:rgba(255,255,255,0.3); padding:8px 12px; border-radius:12px;">
                            <span>Active Academic Term</span>
                            <strong style="color:#0284c7;">Term 2, 2026</strong>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- CATEGORIES & CLASSES SECTION -->
        <div id="categorySection" style="display: none; flex-direction: column; gap: 16px;">
            <div class="glass-box">
                <div class="box-header" style="margin-bottom: 12px;">
                    <div>
                        <div class="box-title">Class Categories Management</div>
                        <div class="box-subtitle">Click a category card to inspect its classes and students</div>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <button onclick="showView('overview')" class="btn-view-all"><i class="fa-solid fa-arrow-left"></i> Overview</button>
                        <button onclick="openModal()" class="btn-view-all" style="background:#10b981; color:#fff; border-color:#059669;"><i class="fa-solid fa-plus"></i> New Category</button>
                    </div>
                </div>

                <div id="categoriesGrid" class="categories-grid">
                    <div style="text-align:center; color:#64748b; font-size:13px; padding:20px;" class="col-span-full">
                        <i class="fa-solid fa-spinner fa-spin"></i> Loading categories...
                    </div>
                </div>
            </div>

            <!-- CLASSES & STUDENTS DETAILS CONTAINER -->
            <div id="classStudentsContainer" class="glass-box" style="display: none;">
                <div class="box-header" style="margin-bottom: 10px;">
                    <div>
                        <div class="box-title" id="selectedCategoryTitle">Category Details</div>
                        <div class="box-subtitle" id="selectedCategoryInfo">Select a class to view students</div>
                    </div>
                    <button onclick="clearSelection()" class="btn-view-all"><i class="fa-solid fa-xmark"></i> Close</button>
                </div>

                <div class="category-details-grid">
                    <div>
                        <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">Classes (<span id="classCount">0</span>)</div>
                        <div id="classesList" style="display:flex; flex-direction:column; gap:6px; max-height: 180px; overflow-y:auto;"></div>
                    </div>
                    <div>
                        <div style="font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">Students Roster (<span id="studentCount">0</span>)</div>
                        <div id="studentsList" class="students-roster-grid"></div>
                    </div>
                </div>
            </div>
        </div>

        <div id="deputySection" style="display: none; flex-direction: column; gap: 16px;">
            <div class="glass-box">
                <div class="box-header">
                    <div>
                        <div class="box-title">Deputy account management</div>
                        <div class="box-subtitle">Create accounts, assign class categories, and manage existing deputies.</div>
                    </div>
                </div>
                <iframe
                    id="deputyAccountFrame"
                    title="Deputy account management"
                    data-src="../deputy/add_deputy.php?embedded=1"
                    style="display:block;width:100%;height:900px;border:0;border-radius:12px;background:transparent"
                ></iframe>
            </div>
        </div>

    </div>

</div>

<!-- ADD CATEGORY MODAL -->
<div id="categoryModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); backdrop-filter: blur(8px); z-index: 99999; align-items: center; justify-content: center; padding: 20px;">
    <div style="background: rgba(255,255,255,0.9); backdrop-filter: blur(20px); border-radius: 24px; width: 100%; max-width: 400px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid rgba(255,255,255,0.8);">
        <div style="background: #0f172a; color: #fff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 14px; font-weight: 700;"><i class="fa-solid fa-folder-plus" style="color: #10b981;"></i> Add Class Category</h3>
            <button onclick="closeModal()" style="background:none; border:none; color:#94a3b8; cursor:pointer; font-size:16px;"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="categoryForm" style="padding: 20px; display: flex; flex-direction: column; gap: 14px;">
            <div>
                <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Category Name</label>
                <input type="text" id="category_name" name="category_name" required placeholder="e.g. Primary 1, Nursery, Grade A" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #e2e8f0; padding-top: 12px;">
                <button type="button" onclick="closeModal()" style="padding: 8px 16px; background: #e2e8f0; border: none; border-radius: 10px; font-size: 12px; font-weight: 600; cursor: pointer;">Cancel</button>
                <button type="submit" style="padding: 8px 16px; background: #10b981; color: #fff; border: none; border-radius: 10px; font-size: 12px; font-weight: 600; cursor: pointer;">Save Category</button>
            </div>
        </form>
    </div>
</div>

<script>
let selectedCategoryId = null;
let selectedClassId = null;

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showView(viewName) {
    const overviewSection = document.getElementById('overviewSection');
    const categorySection = document.getElementById('categorySection');
    const deputySection = document.getElementById('deputySection');
    const navOverviewBtn = document.getElementById('navOverviewBtn');
    const navCategoriesBtn = document.getElementById('navCategoriesBtn');
    const navDeputiesBtn = document.getElementById('navDeputiesBtn');
    const headerTitle = document.getElementById('headerTitle');
    const headerSubtitle = document.getElementById('headerSubtitle');
    const isCategories = viewName === 'categories';
    const isDeputies = viewName === 'deputies';

    overviewSection.style.display = isCategories || isDeputies ? 'none' : 'flex';
    categorySection.style.display = isCategories ? 'flex' : 'none';
    deputySection.style.display = isDeputies ? 'flex' : 'none';
    navOverviewBtn.classList.toggle('active', !isCategories && !isDeputies);
    navCategoriesBtn.classList.toggle('active', isCategories);
    navDeputiesBtn.classList.toggle('active', isDeputies);

    if (isCategories) {
        headerTitle.textContent = "Class Categories Management";
        headerSubtitle.textContent = "Review class categories, classes, and student rosters";
        fetchCategories();
        fetchOverviewStats();
    } else if (isDeputies) {
        headerTitle.textContent = "Deputy Account Management";
        headerSubtitle.textContent = "Create deputy accounts and assign their academic access";
        const accountFrame = document.getElementById('deputyAccountFrame');
        if (accountFrame.dataset.loaded !== 'true') {
            accountFrame.src = accountFrame.dataset.src;
            accountFrame.dataset.loaded = 'true';
        }
    } else {
        headerTitle.textContent = "School Management Portal";
        headerSubtitle.textContent = "Real-time performance analytics, class categories, and student records";
        fetchOverviewStats();
    }
}

window.addEventListener('message', function(event) {
    if (event.origin !== window.location.origin || !event.data || event.data.type !== 'deputy-account-height') {
        return;
    }

    const height = Number(event.data.height);
    if (Number.isFinite(height)) {
        document.getElementById('deputyAccountFrame').style.height = Math.min(Math.max(height, 500), 5000) + 'px';
    }
});

async function fetchOverviewStats() {
    try {
        const response = await fetch('api/get_overview_stats.php');
        const result = await response.json();
        if (result.success) {
            document.getElementById('totalStudents').textContent = result.data.total_students || 0;
            document.getElementById('totalClasses').textContent = result.data.total_classes || 0;
            document.getElementById('totalCategories').textContent = result.data.total_categories || 0;
        }
    } catch (err) {
        console.error('Error fetching overview stats:', err);
    }
}

async function fetchCategories() {
    const container = document.getElementById('categoriesGrid');
    try {
        const response = await fetch('api/get_categories.php');
        const result = await response.json();
        if (result.success) {
            container.innerHTML = '';
            if (result.data.length === 0) {
                container.innerHTML = `<div style="text-align:center; color:#64748b; font-size:13px; padding:20px;" class="col-span-full">No categories found. Click "New Category" to add one.</div>`;
                return;
            }
            result.data.forEach(cat => {
                const card = document.createElement('div');
                card.className = `category-card ${selectedCategoryId == cat.id ? 'active' : ''}`;
                card.dataset.id = cat.id;
                card.innerHTML = `
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <span style="font-size:13px; font-weight:800; color:#0f172a;">${escapeHtml(cat.category_name)}</span>
                        <span style="font-size:10px; background:rgba(2,132,199,0.1); color:#0284c7; padding:2px 8px; border-radius:10px; font-weight:700;">${cat.class_count || 0} classes</span>
                    </div>
                    <div style="font-size:11px; color:#64748b;"><i class="fa-solid fa-users"></i> ${cat.student_count || 0} students</div>
                `;
                card.onclick = () => selectCategory(cat.id);
                container.appendChild(card);
            });
        } else {
            container.innerHTML = `<div style="text-align:center; color:#ef4444; font-size:13px; padding:20px;" class="col-span-full">${escapeHtml(result.message || 'Failed to load categories.')}</div>`;
        }
    } catch (err) {
        container.innerHTML = `<div style="text-align:center; color:#ef4444; font-size:13px; padding:20px;" class="col-span-full">Connection error loading categories.</div>`;
    }
}

async function selectCategory(categoryId) {
    selectedCategoryId = categoryId;
    selectedClassId = null;
    document.querySelectorAll('.category-card').forEach(card => {
        card.classList.toggle('active', card.dataset.id == categoryId);
    });
    document.getElementById('classStudentsContainer').style.display = 'block';
    await fetchClasses(categoryId);
    document.getElementById('studentsList').innerHTML = '<div style="font-size:11px; color:#64748b; text-align:center; padding:15px;" class="col-span-full">Select a class to view students</div>';
    document.getElementById('studentCount').textContent = '0';
}

async function fetchClasses(categoryId) {
    const classesList = document.getElementById('classesList');
    const categoryTitle = document.getElementById('selectedCategoryTitle');
    const classCount = document.getElementById('classCount');

    try {
        const response = await fetch(`api/get_classes_by_category.php?category_id=${categoryId}`);
        const result = await response.json();
        if (result.success) {
            const category = result.category || { category_name: 'Category' };
            categoryTitle.textContent = category.category_name || 'Category';
            if (result.data.length === 0) {
                classesList.innerHTML = '<div style="font-size:11px; color:#64748b; text-align:center; padding:15px;">No classes found</div>';
                classCount.textContent = '0';
                return;
            }
            classesList.innerHTML = '';
            result.data.forEach(cls => {
                const div = document.createElement('div');
                div.dataset.id = cls.id;
                div.style.cssText = `background:rgba(255,255,255,0.5); padding:8px 12px; border-radius:10px; cursor:pointer; display:flex; justify-content:space-between; align-items:center; border:1px solid rgba(255,255,255,0.8); font-size:12px; font-weight:600;`;
                div.innerHTML = `<span>${escapeHtml(cls.class_name)}</span><span style="font-size:10px; background:#0284c7; color:#fff; padding:2px 6px; border-radius:8px;">${cls.student_count || 0}</span>`;
                div.onclick = () => selectClass(cls.id, cls.class_name);
                classesList.appendChild(div);
            });
            classCount.textContent = result.data.length;
        }
    } catch (err) {
        classesList.innerHTML = '<div style="font-size:11px; color:#ef4444; text-align:center; padding:15px;">Error loading classes</div>';
    }
}

async function selectClass(classId, className) {
    selectedClassId = classId;
    await fetchStudents(classId);
}

async function fetchStudents(classId) {
    const studentsList = document.getElementById('studentsList');
    const studentCount = document.getElementById('studentCount');
    try {
        const response = await fetch(`api/get_students_by_class.php?class_id=${classId}`);
        const result = await response.json();
        if (result.success) {
            if (result.data.length === 0) {
                studentsList.innerHTML = '<div style="font-size:11px; color:#64748b; text-align:center; padding:15px;" class="col-span-full">No students found</div>';
                studentCount.textContent = '0';
                return;
            }
            studentsList.innerHTML = '';
            result.data.forEach(student => {
                const div = document.createElement('div');
                div.style.cssText = `background:rgba(255,255,255,0.6); padding:8px; border-radius:10px; border:1px solid rgba(255,255,255,0.8); font-size:11px;`;
                div.innerHTML = `<div style="font-weight:700; color:#0f172a;">${escapeHtml(student.student_name || 'Unknown')}</div><div style="color:#64748b; font-size:10px;">ID: ${escapeHtml(student.student_code || 'N/A')}</div>`;
                studentsList.appendChild(div);
            });
            studentCount.textContent = result.data.length;
        }
    } catch (err) {
        studentsList.innerHTML = '<div style="font-size:11px; color:#ef4444; text-align:center; padding:15px;" class="col-span-full">Error loading students</div>';
    }
}

function clearSelection() {
    selectedCategoryId = null;
    selectedClassId = null;
    document.getElementById('classStudentsContainer').style.display = 'none';
    document.querySelectorAll('.category-card').forEach(card => card.classList.remove('active'));
}

function openModal() { document.getElementById('categoryModal').style.display = 'flex'; }
function closeModal() { document.getElementById('categoryModal').style.display = 'none'; document.getElementById('categoryForm').reset(); }

document.getElementById('categoryForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const categoryName = document.getElementById('category_name').value.trim();
    if (!categoryName) return;
    try {
        const response = await fetch('api/add_category.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ category_name: categoryName })
        });
        const result = await response.json();
        if (result.success) {
            closeModal();
            fetchCategories();
            fetchOverviewStats();
        } else {
            alert(result.message || 'Error adding category.');
        }
    } catch (err) {
        alert('Server error. Please try again.');
    }
});

// Chat Notifications polling
let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0');
function openChatAndResetBadge() {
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
            data.data.forEach(msg => {
                const msgId = parseInt(msg.id);
                const isMyMessage = Number(msg.sender_id) === Number(data.current_user_id) && msg.sender_role === data.current_role;
                if (msgId > notificationLastId && !isMyMessage) unreadCount++;
                if (msgId > latestId) latestId = msgId;
            });
            const badge = document.getElementById('unreadBadge');
            if (badge && unreadCount > 0) {
                badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                badge.style.display = 'flex';
            }
            if (latestId > notificationLastId) {
                notificationLastId = latestId;
                localStorage.setItem('chat_notification_last_id', latestId);
            }
        }).catch(error => {});
}

fetchOverviewStats();
checkChatNotifications();
setInterval(checkChatNotifications, 5000);
</script>
<?php require_once __DIR__ . '/../assistant_widget.php'; ?>

</body>
</html>
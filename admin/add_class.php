<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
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
    <title>Manage Classes & Students — Kivuhills Academy</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS & Font Awesome -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Cropper.js -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css"/>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>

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

        .avatar-badge {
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
            gap: 16px;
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

        /* GLASS BOXES & CARDS */
        .glass-box {
            background: rgba(255, 255, 255, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(20px);
            border-radius: 22px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex: 1;
        }

        .class-card-hover {
            transition: all 0.25s ease;
            cursor: pointer;
        }
        .class-card-hover:hover {
            transform: translateY(-3px);
            background: rgba(255, 255, 255, 0.5);
            box-shadow: 0 12px 24px -8px rgba(2, 132, 199, 0.2);
            border-color: #0284c7;
        }

        .img-container img {
            max-width: 100%;
            max-height: 250px;
        }
    </style>
</head>
<body>

    <div id="toastNotification" class="hidden fixed top-5 right-5 z-[70] px-4 py-3 rounded-xl shadow-2xl text-white text-sm flex items-center gap-2 transition-all"></div>

    <div class="glass-wrapper">

        <!-- LEFT SIDEBAR -->
        <div class="sidebar">
            <div>
                <div class="brand">
                    <div class="brand-icon">
                        <img src="nyacyina/icon/image.png" alt="Logo" onerror="this.onerror=null; this.src='../icon/icon.jpg';">
                    </div>
                    <span>KIVUHILLS ACADEMY</span>
                </div>

                <ul class="nav-menu">
                    <li>
                        <a href="dashboard.php" class="nav-item">
                            <i class="fa-solid fa-gauge-high w-4"></i> Overview
                        </a>
                    </li>
                    <li>
                        <a href="dashboard.php" onclick="showView('categories')" class="nav-item">
                            <i class="fa-solid fa-folder-tree w-4"></i> Class Categories
                        </a>
                    </li>
                    <li>
                        <a href="add_class.php" class="nav-item">
                            <i class="fa-solid fa-school w-4"></i> Add Class
                        </a>
                    </li>
                    <li>
                        <a href="add_student.php" class="nav-item active">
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
                </ul>
            </div>

            <div class="user-profile">
                <div class="avatar-badge"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
                <div style="display:flex; flex-direction:column; overflow:hidden; width: 110px;">
                    <span style="font-size:12px; font-weight:700; color:#0f172a; white-space:nowrap; text-overflow:ellipsis; overflow:hidden;"><?php echo $adminName; ?></span>
                    <span style="font-size:10px; color:#475569; white-space:nowrap; text-overflow:ellipsis; overflow:hidden;">Administrator</span>
                </div>
                <a href="logout.php" style="color:#ef4444;" title="Logout">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">

            <!-- TOP BAR -->
            <div class="top-bar">
                <div class="page-title">
                    <h1 id="viewTitle">Class & Student Directory</h1>
                    <p id="viewSubtitle">Click on any class card to view enrolled students.</p>
                </div>
                
                <div class="flex items-center gap-3">
                    <div id="searchWrapper" class="hidden relative">
                        <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                        <input type="text" id="searchInput" oninput="filterStudents()" placeholder="Search student name..." class="bg-white/60 border border-white/80 rounded-xl pl-9 pr-3 py-2 text-xs focus:outline-none focus:bg-white transition-all w-48">
                    </div>

                    <button id="btnBackToGrid" onclick="showClassesGrid()" class="hidden bg-white/60 hover:bg-white text-slate-700 text-xs font-semibold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 border border-white">
                        <i class="fa-solid fa-arrow-left"></i> Classes
                    </button>
                    
                    <button id="btnAddNewClass" onclick="openClassModal()" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-plus"></i> New Class
                    </button>
                    
                    <button onclick="openAddStudentModal()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-user-plus"></i> Add Student
                    </button>

                    <div class="notif-btn" onclick="openChatAndResetBadge()" title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span id="unreadBadge" class="notif-badge" style="display:none;">0</span>
                    </div>
                </div>
            </div>

            <!-- GLASS BOX CONTENT AREA -->
            <div class="glass-box">
                <div>
                    <!-- Class Grid View -->
                    <div id="classGridSection" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 overflow-y-auto max-h-[calc(100vh-220px)] pr-1">
                        <div class="col-span-full py-12 text-center text-slate-400 flex flex-col items-center gap-2">
                            <i class="fa-solid fa-spinner fa-spin text-2xl text-sky-600"></i>
                            <span>Loading classes...</span>
                        </div>
                    </div>

                    <!-- Students Table View -->
                    <div id="studentsTableSection" class="hidden overflow-hidden border border-white/80 rounded-2xl bg-white/40 shadow-sm">
                        <div class="overflow-x-auto max-h-[calc(100vh-230px)]">
                            <table class="w-full text-left text-xs min-w-[700px]">
                                <thead class="bg-white/70 border-b border-white/80 text-slate-600 font-bold uppercase tracking-wider sticky top-0 z-10 backdrop-blur-md">
                                    <tr>
                                        <th class="px-4 py-3 w-12 text-center">#</th>
                                        <th class="px-4 py-3 w-16 text-center">Photo</th>
                                        <th class="px-5 py-3">Student Code</th>
                                        <th class="px-5 py-3">Full Name</th>
                                        <th class="px-5 py-3">Username</th>
                                        <th class="px-5 py-3">Gender</th>
                                        <th class="px-5 py-3 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="studentsTableBody" class="divide-y divide-white/50 text-slate-700">
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-slate-400">Select a class first</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-white/50 flex justify-between items-center text-[11px] text-slate-500 mt-4">
                    <span>Kivuhills Academy Database</span>
                    <span id="totalStudentsBadge" class="font-bold"></span>
                </div>
            </div>

        </div>

    </div>

    <!-- Add Class Modal -->
    <div id="classModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); backdrop-filter: blur(8px); z-index: 99999; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: rgba(255,255,255,0.92); backdrop-filter: blur(25px); border-radius: 24px; width: 100%; max-width: 420px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid rgba(255,255,255,0.8);">
            <div style="background: #0f172a; color: #fff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 14px; font-weight: 700;"><i class="fa-solid fa-school" style="color: #10b981;"></i> Add New Class</h3>
                <button onclick="closeClassModal()" style="background:none; border:none; color:#94a3b8; cursor:pointer; font-size:16px;"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form id="addClassForm" style="padding: 24px; display: flex; flex-direction: column; gap: 16px;">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Class Name *</label>
                    <input type="text" id="class_name" name="class_name" required placeholder="e.g. Senior 1A, S4 MEG" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                </div>

                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Belongs to Category *</label>
                    <select id="category_id" name="category_id" required style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                        <option value="">Loading categories...</option>
                    </select>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #e2e8f0; padding-top: 14px;">
                    <button type="button" onclick="closeClassModal()" style="padding: 9px 18px; background: #e2e8f0; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;">Cancel</button>
                    <button type="submit" style="padding: 9px 18px; background: #10b981; color: #fff; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;"><i class="fa-solid fa-check"></i> Save Class</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Student Modal -->
    <div id="addStudentModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); backdrop-filter: blur(8px); z-index: 99999; align-items: center; justify-content: center; padding: 20px; overflow-y: auto;">
        <div style="background: rgba(255,255,255,0.95); backdrop-filter: blur(25px); border-radius: 24px; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.8);">
            <div style="background: #0f172a; color: #fff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 10;">
                <h3 style="font-size: 14px; font-weight: 700;"><i class="fa-solid fa-user-plus" style="color: #38bdf8;"></i> Add New Student</h3>
                <button onclick="closeAddStudentModal()" style="background:none; border:none; color:#94a3b8; cursor:pointer; font-size:16px;"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form id="addStudentForm" style="padding: 24px; display: flex; flex-direction: column; gap: 14px;" enctype="multipart/form-data">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Student Code *</label>
                    <div style="display: flex; gap: 8px;">
                        <input type="text" id="studentCode" name="student_code" readonly style="flex: 1; min-width: 0; background: #e2e8f0; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                        <button type="button" id="generateStudentCodeButton" onclick="generateStudentCode()" style="white-space: nowrap; padding: 0 12px; background: #0284c7; color: #fff; border: none; border-radius: 12px; font-size: 11px; font-weight: 700; cursor: pointer;">Generate New Code</button>
                    </div>
                    <span style="font-size: 10px; color: #64748b; margin-top: 2px; display: block;">Automatically generated KHA code</span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Full Name *</label>
                        <input type="text" name="student_name" required placeholder="e.g. NIYIKIZA Isaie" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Username *</label>
                        <input type="text" name="username" required placeholder="e.g. niyikiza_isaie" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Date of Birth *</label>
                        <input type="date" name="dob" required style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Class *</label>
                        <select id="modal_class_select" name="class_id" required style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                            <option value="">Loading classes...</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Gender *</label>
                        <select name="gender" required style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Parent Phone *</label>
                        <input type="tel" name="parent_phone" required placeholder="0788000000" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Father's Name</label>
                        <input type="text" name="father_name" placeholder="HABIMANA Jean" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Mother's Name</label>
                        <input type="text" name="mother_name" placeholder="MUKAMANA Alice" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                    </div>
                </div>

                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Profile Photo</label>
                    <input type="file" id="studentPhotoInput" name="photo" accept="image/*" style="font-size: 12px;">
                    
                    <div id="cropperWrapper" class="hidden mt-3 p-2 border border-slate-200 rounded-xl bg-slate-50">
                        <div class="img-container">
                            <img id="imageToCrop" src="" alt="Crop Preview">
                        </div>
                        <div class="mt-2 text-right">
                            <button type="button" onclick="cropImage()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs px-3 py-1.5 rounded-lg font-semibold">Crop & Confirm</button>
                        </div>
                    </div>

                    <input type="hidden" id="cropped_photo_data" name="photo_base64">
                    <div id="croppedPreviewBadge" class="hidden mt-2 text-xs text-emerald-600 font-bold"><i class="fa-solid fa-circle-check"></i> Photo Cropped Successfully!</div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #e2e8f0; padding-top: 14px;">
                    <button type="button" onclick="closeAddStudentModal()" style="padding: 9px 18px; background: #e2e8f0; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;">Cancel</button>
                    <button type="submit" style="padding: 9px 18px; background: #10b981; color: #fff; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;"><i class="fa-solid fa-check"></i> Save Student</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Student Detail Modal -->
    <div id="studentDetailModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); backdrop-filter: blur(8px); z-index: 99999; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: rgba(255,255,255,0.95); backdrop-filter: blur(25px); border-radius: 24px; width: 100%; max-width: 420px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid rgba(255,255,255,0.8);">
            <div style="background: #0f172a; color: #fff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 14px; font-weight: 700;"><i class="fa-solid fa-address-card" style="color: #38bdf8;"></i> Student Record</h3>
                <button onclick="closeDetailModal()" style="background:none; border:none; color:#94a3b8; cursor:pointer; font-size:16px;"><i class="fa-solid fa-xmark"></i></button>
            </div>
            
            <div style="padding: 24px; text-align: center;">
                <div style="position: relative; display: inline-block;">
                    <img id="detailPhoto" src="" alt="Photo" style="width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid #0284c7; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                    <span id="detailGenderBadge" style="position: absolute; bottom: 0; right: 0; background: #0284c7; color: #fff; width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 10px; border: 2px solid #fff;"></span>
                </div>
                <h3 id="detailName" style="font-size: 18px; font-weight: 800; color: #0f172a; margin-top: 10px;"></h3>
                <div style="display: flex; gap: 6px; justify-content: center; margin-top: 4px;">
                    <span id="detailClass" style="font-size: 11px; font-weight: 700; background: #e0f2fe; color: #0369a1; padding: 2px 10px; border-radius: 10px;"></span>
                    <span id="detailCode" style="font-size: 11px; font-weight: 700; background: #dcfce7; color: #166534; padding: 2px 10px; border-radius: 10px;"></span>
                </div>

                <div style="margin-top: 16px; border-top: 1px solid #e2e8f0; padding-top: 12px; text-align: left; font-size: 12px; display: flex; flex-direction: column; gap: 8px;">
                    <div style="display: flex; justify-content: space-between;"><span style="color: #64748b; font-weight: 600;">Username:</span> <strong id="detailUsername" style="color: #0f172a;"></strong></div>
                    <div style="display: flex; justify-content: space-between;"><span style="color: #64748b; font-weight: 600;">Gender:</span> <strong id="detailGender" style="color: #0f172a;"></strong></div>
                    <div style="display: flex; justify-content: space-between;"><span style="color: #64748b; font-weight: 600;">Date of Birth:</span> <strong id="detailDob" style="color: #0f172a;"></strong></div>
                    <div style="display: flex; justify-content: space-between;"><span style="color: #64748b; font-weight: 600;">Father:</span> <strong id="detailFather" style="color: #0f172a;"></strong></div>
                    <div style="display: flex; justify-content: space-between;"><span style="color: #64748b; font-weight: 600;">Mother:</span> <strong id="detailMother" style="color: #0f172a;"></strong></div>
                    <div style="display: flex; justify-content: space-between;"><span style="color: #64748b; font-weight: 600;">Parent Phone:</span> <a id="detailPhoneLink" href="#" style="color: #0284c7; font-weight: 700; text-decoration: underline;"><span id="detailPhone"></span></a></div>
                </div>
            </div>

            <div style="background: #f8fafc; padding: 14px 20px; border-top: 1px solid #e2e8f0; text-align: right;">
                <button onclick="closeDetailModal()" style="padding: 8px 16px; background: #0f172a; color: #fff; border: none; border-radius: 10px; font-size: 12px; font-weight: 600; cursor: pointer;">Close</button>
            </div>
        </div>
    </div>

    <script>
        let allStudentsData = [];
        let allClassesData = [];
        let currentClassStudents = [];
        let currentSelectedClass = '';
        let currentSelectedClassId = '';
        let cropper = null;

        async function generateStudentCode() {
            const button = document.getElementById('generateStudentCodeButton');
            const codeInput = document.getElementById('studentCode');
            if (!button || button.disabled) return;

            button.disabled = true;
            const originalText = button.textContent;
            button.textContent = 'Generating...';
            try {
                const response = await fetch('api/manage_students_api.php?action=generate_student_code', { cache: 'no-store' });
                const result = await response.json();
                if (!response.ok || !result.success || !result.student_code) {
                    throw new Error(result.message || 'Could not generate a student code.');
                }
                codeInput.value = result.student_code;
            } catch (error) {
                showToast(error.message || 'Could not generate a student code.', 'bg-rose-600');
            } finally {
                button.disabled = false;
                button.textContent = originalText;
            }
        }

        async function loadInitialData() {
            try {
                const [classesResponse, studentsResponse] = await Promise.all([
                    fetch('api/get_classes_api.php'),
                    fetch('api/manage_students_api.php')
                ]);
                
                const classesResult = await classesResponse.json();
                const studentsResult = await studentsResponse.json();

                allClassesData = classesResult.success && classesResult.data ? classesResult.data : [];
                allStudentsData = studentsResult.success ? (studentsResult.data || []) : [];

                renderClassGrid();
                populateClassSelect(allClassesData);
                document.getElementById('totalStudentsBadge').textContent = `Total Students: ${allStudentsData.length}`;
                
                await generateStudentCode();
            } catch (err) {
                console.error('Error loading data:', err);
                showToast('Server connection error while loading data.', 'bg-rose-600');
            }
        }

        function renderClassGrid() {
            const container = document.getElementById('classGridSection');
            container.innerHTML = '';

            if (allClassesData.length === 0) {
                container.innerHTML = `
                    <div class="col-span-full py-12 text-center text-slate-400 flex flex-col items-center gap-3">
                        <i class="fa-solid fa-school text-4xl text-slate-300"></i>
                        <span>No classes found. Click "New Class" to create one.</span>
                    </div>
                `;
                return;
            }

            const classStudentMap = {};
            allStudentsData.forEach(s => {
                const className = s.class_name || s.class || 'Unassigned';
                if (!classStudentMap[className]) classStudentMap[className] = [];
                classStudentMap[className].push(s);
            });

            allClassesData.forEach(cls => {
                const className = cls.class_name;
                const studentsInClass = classStudentMap[className] || [];
                const count = studentsInClass.length;
                
                const card = `
                    <div onclick="selectClass('${className.replace(/'/g, "\\'")}', ${cls.id})" 
                         class="class-card-hover bg-white/40 border border-white/80 rounded-2xl p-5 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between">
                                <span class="bg-sky-100 text-sky-700 text-[11px] font-bold px-3 py-1 rounded-full">
                                    ${count} ${count === 1 ? 'Student' : 'Students'}
                                </span>
                                <i class="fa-solid fa-chevron-right text-slate-400 text-xs"></i>
                            </div>
                            <h3 class="text-base font-bold text-slate-900 mt-3 tracking-tight">${className}</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Click to view enrolled roster</p>
                        </div>
                        <div class="mt-4 pt-2.5 border-t border-white/60 flex items-center justify-between text-[11px] text-slate-500">
                            <span>Directory</span>
                            <i class="fa-solid fa-users text-sky-600"></i>
                        </div>
                    </div>
                `;
                container.innerHTML += card;
            });
        }

        function selectClass(className, classId) {
            currentSelectedClass = className;
            currentSelectedClassId = classId;
            
            document.getElementById('classGridSection').classList.add('hidden');
            document.getElementById('studentsTableSection').classList.remove('hidden');
            document.getElementById('btnBackToGrid').classList.remove('hidden');
            document.getElementById('searchWrapper').classList.remove('hidden');
            document.getElementById('btnAddNewClass').classList.add('hidden');

            document.getElementById('viewTitle').textContent = `Class: ${className}`;
            document.getElementById('viewSubtitle').textContent = `Showing all students enrolled in ${className}`;

            currentClassStudents = allStudentsData
                .filter(s => (s.class_name || s.class) === className)
                .sort((a, b) => {
                    const nameA = (a.student_name || a.full_name || a.name || '').toLowerCase();
                    const nameB = (b.student_name || b.full_name || b.name || '').toLowerCase();
                    return nameA.localeCompare(nameB);
                });

            renderStudentsTable(currentClassStudents);
        }

        function renderStudentsTable(studentsList) {
            const tbody = document.getElementById('studentsTableBody');
            tbody.innerHTML = '';

            if (studentsList.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                            No students enrolled in this class yet.
                        </td>
                    </tr>
                `;
                return;
            }

            studentsList.forEach((s, index) => {
                const photoSrc = s.photo && s.photo.trim() !== '' ? s.photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(s.student_name || s.full_name || s.name || 'S') + '&background=0ea5e9&color=fff&size=40';
                const fullName = s.student_name || s.full_name || s.name || 'N/A';
                const studentCode = s.student_code || 'N/A';
                const username = s.username || 'N/A';
                const gender = s.gender || '—';

                const row = `
                    <tr onclick='openStudentDetail(${JSON.stringify(s)})' class="hover:bg-white/60 transition-colors cursor-pointer border-b border-white/40">
                        <td class="px-4 py-2.5 text-center font-bold text-slate-400">${index + 1}</td>
                        <td class="px-4 py-2.5 text-center">
                            <img src="${photoSrc}" class="w-8 h-8 rounded-full mx-auto object-cover border border-slate-200" alt="${fullName}">
                        </td>
                        <td class="px-5 py-2.5 font-mono font-bold text-sky-600">${studentCode}</td>
                        <td class="px-5 py-2.5 font-bold text-slate-900">${fullName}</td>
                        <td class="px-5 py-2.5 text-slate-600">${username}</td>
                        <td class="px-5 py-2.5 text-slate-600">${gender}</td>
                        <td class="px-5 py-2.5 text-right">
                            <span class="bg-white/80 text-slate-700 text-[11px] font-semibold px-2.5 py-1 rounded-lg border border-slate-200">View</span>
                        </td>
                    </tr>
                `;
                tbody.innerHTML += row;
            });
        }

        function filterStudents() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const filtered = currentClassStudents.filter(s => {
                const fullName = (s.student_name || s.full_name || s.name || '').toLowerCase();
                return fullName.includes(query);
            });
            renderStudentsTable(filtered);
        }

        function showClassesGrid() {
            document.getElementById('studentsTableSection').classList.add('hidden');
            document.getElementById('classGridSection').classList.remove('hidden');
            document.getElementById('btnBackToGrid').classList.add('hidden');
            document.getElementById('searchWrapper').classList.add('hidden');
            document.getElementById('btnAddNewClass').classList.remove('hidden');
            document.getElementById('searchInput').value = '';

            document.getElementById('viewTitle').textContent = 'Class & Student Directory';
            document.getElementById('viewSubtitle').textContent = 'Click on any class card to view enrolled students.';
            renderClassGrid();
        }

        function openStudentDetail(student) {
            const fullName = student.student_name || student.full_name || student.name || 'N/A';
            const gender = student.gender || 'Not Specified';
            const parentPhone = student.parent_phone || student.phone || 'N/A';

            document.getElementById('detailPhoto').src = student.photo && student.photo.trim() !== '' ? student.photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(fullName) + '&background=0ea5e9&color=fff&size=150';
            document.getElementById('detailName').textContent = fullName;
            document.getElementById('detailClass').textContent = `Class: ${student.class_name || student.class || 'N/A'}`;
            document.getElementById('detailCode').textContent = `Code: ${student.student_code || 'N/A'}`;
            document.getElementById('detailUsername').textContent = student.username || 'N/A';
            document.getElementById('detailGender').textContent = gender;
            document.getElementById('detailDob').textContent = student.dob || 'N/A';
            document.getElementById('detailFather').textContent = student.father_name || 'N/A';
            document.getElementById('detailMother').textContent = student.mother_name || 'N/A';
            document.getElementById('detailPhone').textContent = parentPhone;
            document.getElementById('detailPhoneLink').href = parentPhone !== 'N/A' ? `tel:${parentPhone}` : '#';

            const genderBadge = document.getElementById('detailGenderBadge');
            if (gender.toLowerCase() === 'female') {
                genderBadge.innerHTML = '<i class="fa-solid fa-venus"></i>';
                genderBadge.style.background = '#ec4899';
            } else {
                genderBadge.innerHTML = '<i class="fa-solid fa-mars"></i>';
                genderBadge.style.background = '#0284c7';
            }

            document.getElementById('studentDetailModal').style.display = 'flex';
        }

        function closeDetailModal() {
            document.getElementById('studentDetailModal').style.display = 'none';
        }

        function openClassModal() {
            document.getElementById('classModal').style.display = 'flex';
            loadClassCategories();
        }

        function closeClassModal() {
            document.getElementById('classModal').style.display = 'none';
            document.getElementById('addClassForm').reset();
        }

        async function loadClassCategories() {
            const selectElem = document.getElementById('category_id');
            try {
                const response = await fetch('api/get_categories.php');
                const result = await response.json();
                if (result.success && result.data.length > 0) {
                    selectElem.innerHTML = '<option value="">-- Choose Category --</option>';
                    result.data.forEach(cat => {
                        selectElem.innerHTML += `<option value="${cat.id}">${cat.category_name}</option>`;
                    });
                } else {
                    selectElem.innerHTML = '<option value="">No categories available</option>';
                }
            } catch (err) {
                selectElem.innerHTML = '<option value="">Failed to load categories</option>';
            }
        }

        document.getElementById('addClassForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            try {
                const response = await fetch('api/add_class_api.php', { method: 'POST', body: formData });
                const result = await response.json();
                if (result.success) {
                    showToast(result.message || 'Class added successfully!', 'bg-emerald-600');
                    closeClassModal();
                    await loadInitialData();
                } else {
                    showToast(result.message || 'Error adding class.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server connection error.', 'bg-rose-600');
            }
        });

        document.getElementById('studentPhotoInput').addEventListener('change', function(e) {
            const files = e.target.files;
            if (files && files.length > 0) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    const img = document.getElementById('imageToCrop');
                    img.src = event.target.result;
                    document.getElementById('cropperWrapper').classList.remove('hidden');

                    if (cropper) cropper.destroy();
                    cropper = new Cropper(img, { aspectRatio: 1, viewMode: 1 });
                };
                reader.readAsDataURL(files[0]);
            }
        });

        function cropImage() {
            if (!cropper) return;
            const canvas = cropper.getCroppedCanvas({ width: 300, height: 300 });
            document.getElementById('cropped_photo_data').value = canvas.toDataURL('image/jpeg');
            document.getElementById('cropperWrapper').classList.add('hidden');
            document.getElementById('croppedPreviewBadge').classList.remove('hidden');
        }

        function openAddStudentModal() {
            document.getElementById('addStudentModal').style.display = 'flex';
            generateStudentCode();
            populateClassSelectForModal(allClassesData);
            if (currentSelectedClassId) {
                const select = document.getElementById('modal_class_select');
                for (let option of select.options) {
                    if (option.value == currentSelectedClassId) {
                        option.selected = true;
                        break;
                    }
                }
            }
        }

        function closeAddStudentModal() {
            document.getElementById('addStudentModal').style.display = 'none';
            document.getElementById('addStudentForm').reset();
            document.getElementById('croppedPreviewBadge').classList.add('hidden');
            document.getElementById('cropped_photo_data').value = '';
            if (cropper) { cropper.destroy(); cropper = null; }
        }

        function populateClassSelect(classes) {
            const select = document.getElementById('modal_class_select');
            select.innerHTML = '<option value="">-- Select Class --</option>';
            classes.forEach(c => {
                select.innerHTML += `<option value="${c.id}">${c.class_name || c.name}</option>`;
            });
        }

        function populateClassSelectForModal(classes) {
            const select = document.getElementById('modal_class_select');
            select.innerHTML = '<option value="">-- Select Class --</option>';
            classes.forEach(c => {
                select.innerHTML += `<option value="${c.id}">${c.class_name || c.name}</option>`;
            });
        }

        document.getElementById('addStudentForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            try {
                const formData = new FormData(this);
                const response = await fetch('api/manage_students_api.php', { method: 'POST', body: formData });
                const result = await response.json();

                if (result.success) {
                    showToast('Student added successfully!', 'bg-emerald-600');
                    closeAddStudentModal();
                    await loadInitialData();
                    if (currentSelectedClass) {
                        selectClass(currentSelectedClass, currentSelectedClassId);
                    }
                } else {
                    showToast(result.message || 'Error saving student record.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error encountered while saving.', 'bg-rose-600');
            }
        });

        function showToast(message, bgColor) {
            const toast = document.getElementById('toastNotification');
            toast.className = `fixed top-5 right-5 z-[70] px-4 py-3 rounded-xl shadow-2xl text-white text-sm flex items-center gap-2 transition-all ${bgColor}`;
            toast.innerHTML = `<i class="fa-solid fa-circle-info"></i> ${message}`;
            toast.classList.remove('hidden');
            setTimeout(() => toast.classList.add('hidden'), 3500);
        }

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

        document.addEventListener('DOMContentLoaded', loadInitialData);
        checkChatNotifications();
        setInterval(checkChatNotifications, 5000);
    </script>
</body>
</html>
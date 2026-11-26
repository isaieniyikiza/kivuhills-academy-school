<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Fallback user display name if not set in session
$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name'], ENT_QUOTES, 'UTF-8') : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subjects — KIVUHILLS ACADEMY</title>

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

        .subject-card {
            background: rgba(255, 255, 255, 0.38);
            border: 1px solid rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(16px);
            border-radius: 20px;
            padding: 18px;
            transition: all 0.22s ease;
        }

        .subject-card:hover {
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

        .teacher-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: rgba(2, 132, 199, 0.14);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            color: #0369a1;
            flex-shrink: 0;
        }

        .teacher-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .teacher-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.72);
            padding: 3px 10px 3px 4px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            color: #0f172a;
            border: 1px solid rgba(255, 255, 255, 0.85);
            transition: all 0.2s ease;
        }

        .teacher-pill .remove-btn {
            cursor: pointer;
            color: #ef4444;
            margin-left: 2px;
            font-size: 10px;
        }

        .teacher-pill .remove-btn:hover {
            color: #dc2626;
        }

        .teacher-list-item {
            transition: background 0.2s ease;
        }

        .teacher-list-item:hover {
            background: rgba(241, 245, 249, 0.85);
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
                        <a href="add_subject.php" class="nav-item <?php echo ($currentPage == 'add_subject.php' || $currentPage == 'teacher.php') ? 'active' : ''; ?>">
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
                    <h1>Subject Directory</h1>
                    <p>Manage subjects and assign teaching staff at KIVUHILLS ACADEMY</p>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <button type="button" onclick="openSubjectModal()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-plus"></i>
                        <span>Add Subject</span>
                    </button>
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
                            <div class="box-title">Subjects &amp; Teacher Assignments</div>
                            <div class="box-subtitle">Switch between grid and table view or assign teachers to any subject</div>
                        </div>

                        <div class="flex items-center gap-2">
                            <div class="bg-white/55 p-1 rounded-xl border border-white/70 flex items-center gap-1">
                                <button type="button" id="btnGridView" onclick="switchView('grid')" class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition bg-sky-600 text-white shadow-2xs cursor-pointer">
                                    <i class="fa-solid fa-border-all"></i>
                                    <span class="hidden sm:inline">Grid</span>
                                </button>
                                <button type="button" id="btnListView" onclick="switchView('list')" class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition text-slate-700 hover:bg-white/60 cursor-pointer">
                                    <i class="fa-solid fa-list"></i>
                                    <span class="hidden sm:inline">List</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Grid View -->
                    <div id="gridViewContainer" class="mt-5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                        <div class="col-span-full py-10 text-center text-slate-600 text-xs font-semibold">Loading subjects...</div>
                    </div>

                    <!-- List View -->
                    <div id="listViewContainer" class="hidden mt-5 glass-table-wrap">
                        <table class="w-full text-left text-sm min-w-[800px]">
                            <thead class="bg-white/45 border-b border-white/60 text-slate-700 text-[11px] font-extrabold uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3">#ID</th>
                                    <th class="px-4 py-3">Subject Name</th>
                                    <th class="px-4 py-3">Subject Code</th>
                                    <th class="px-4 py-3">Description</th>
                                    <th class="px-4 py-3">Assigned Teachers</th>
                                    <th class="px-4 py-3">Created</th>
                                    <th class="px-4 py-3 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="subjectsTableBody" class="divide-y divide-white/40 text-slate-800">
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-600 text-xs">Loading subjects...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-4 mt-6 border-t border-white/45 flex justify-between items-center text-[11px] font-medium text-slate-600">
                    <span>KIVUHILLS ACADEMY · Academic System</span>
                    <span id="subjectCountBadge" class="font-bold text-slate-800"></span>
                </div>
            </div>

        </main>
    </div>

    <!-- Add Subject Modal -->
    <div id="subjectModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="flex justify-between items-center px-5 py-4 bg-slate-900 text-white">
                <h3 class="text-sm font-bold flex items-center gap-2">
                    <i class="fa-solid fa-book-medical text-sky-400"></i> Add New Subject
                </h3>
                <button type="button" onclick="closeSubjectModal()" class="text-slate-400 hover:text-white text-base cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="addSubjectForm" class="p-5 space-y-4">
                <div>
                    <label for="subject_name" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Subject Name *</label>
                    <input type="text" id="subject_name" name="subject_name" required placeholder="e.g. Mathematics, English" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div>
                    <label for="subject_code" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Subject Code</label>
                    <input type="text" id="subject_code" name="subject_code" placeholder="e.g. MATH101, ENG101" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div>
                    <label for="description" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Description</label>
                    <textarea id="description" name="description" rows="3" placeholder="Brief description of the subject" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeSubjectModal()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-check"></i> Save Subject
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Teacher Assignment Modal -->
    <div id="teacherAssignmentModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-2xl max-h-[90vh] flex flex-col my-auto">
            <div class="flex justify-between items-center px-5 py-4 bg-slate-900 text-white shrink-0">
                <div>
                    <h3 class="text-sm font-bold">Assign Teachers to Subject</h3>
                    <p class="text-[11px] text-slate-300 mt-0.5" id="assignmentSubjectName">Loading...</p>
                </div>
                <button type="button" onclick="closeTeacherAssignmentModal()" class="text-slate-400 hover:text-white text-base cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                <div class="mb-6">
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-3">Currently Assigned Teachers</h4>
                    <div id="assignedTeachersList" class="flex flex-wrap gap-2 min-h-[38px] bg-slate-100/80 border border-slate-200 rounded-2xl p-3">
                        <span class="text-xs text-slate-400">No teachers assigned yet</span>
                    </div>
                </div>

                <div>
                    <h4 class="text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-3">Available Teachers</h4>
                    <div class="border border-slate-200 rounded-2xl overflow-hidden bg-white">
                        <div class="bg-slate-50 px-3.5 py-2.5 border-b border-slate-200">
                            <input type="text" id="teacherSearchInput" placeholder="Search teachers by name or username..." class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                        </div>
                        <div id="teachersListContainer" class="max-h-60 overflow-y-auto divide-y divide-slate-100">
                            <div class="px-4 py-6 text-center text-slate-400 text-xs">Loading teachers...</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2.5 px-5 py-4 border-t border-slate-200 bg-slate-50 shrink-0">
                <button type="button" onclick="closeTeacherAssignmentModal()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition cursor-pointer">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="flex justify-between items-center px-5 py-4 bg-slate-900 text-white">
                <h3 class="text-sm font-bold flex items-center gap-2 text-rose-400">
                    <i class="fa-solid fa-triangle-exclamation"></i> Delete Subject
                </h3>
                <button type="button" onclick="closeDeleteModal()" class="text-slate-400 hover:text-white text-base cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-5">
                <div class="flex items-center gap-4 mb-5">
                    <div class="w-12 h-12 bg-rose-100 rounded-full flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation text-rose-600 text-xl"></i>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-slate-900">Are you sure you want to delete this subject?</p>
                        <p class="text-xs text-slate-500 mt-1">This action cannot be undone and will remove the subject record.</p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeDeleteModal()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" id="confirmDeleteBtn" class="bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-trash-can"></i> Delete Subject
                    </button>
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
        let currentDeleteSubjectId = null;
        let currentAssignmentSubjectId = null;
        let currentAssignmentSubjectName = '';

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

        function switchView(view) {
            const listContainer = document.getElementById('listViewContainer');
            const gridContainer = document.getElementById('gridViewContainer');
            const btnList = document.getElementById('btnListView');
            const btnGrid = document.getElementById('btnGridView');

            if (view === 'grid') {
                listContainer.classList.add('hidden');
                gridContainer.classList.remove('hidden');
                btnGrid.className = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition bg-sky-600 text-white shadow-2xs cursor-pointer";
                btnList.className = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition text-slate-700 hover:bg-white/60 cursor-pointer";
            } else {
                gridContainer.classList.add('hidden');
                listContainer.classList.remove('hidden');
                btnList.className = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition bg-sky-600 text-white shadow-2xs cursor-pointer";
                btnGrid.className = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition text-slate-700 hover:bg-white/60 cursor-pointer";
            }
        }

        function openSubjectModal() {
            document.getElementById('subjectModal').style.display = 'flex';
        }

        function closeSubjectModal() {
            document.getElementById('subjectModal').style.display = 'none';
            document.getElementById('addSubjectForm').reset();
        }

        function openDeleteModal(subjectId, subjectName) {
            currentDeleteSubjectId = subjectId;
            document.getElementById('deleteModal').style.display = 'flex';
            document.getElementById('confirmDeleteBtn').innerHTML = `<i class="fa-solid fa-trash-can"></i> Delete ${escapeHtml(subjectName)}`;
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
            currentDeleteSubjectId = null;
        }

        function openTeacherAssignmentModal(subjectId, subjectName) {
            currentAssignmentSubjectId = subjectId;
            currentAssignmentSubjectName = subjectName;
            document.getElementById('assignmentSubjectName').textContent = `Subject: ${subjectName}`;
            document.getElementById('teacherAssignmentModal').style.display = 'flex';

            loadAssignedTeachers(subjectId);
            loadAvailableTeachers(subjectId);
        }

        function closeTeacherAssignmentModal() {
            document.getElementById('teacherAssignmentModal').style.display = 'none';
            currentAssignmentSubjectId = null;
            currentAssignmentSubjectName = '';
            document.getElementById('teacherSearchInput').value = '';
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeSubjectModal();
                closeTeacherAssignmentModal();
                closeDeleteModal();
            }
        });

        async function loadAssignedTeachers(subjectId) {
            const container = document.getElementById('assignedTeachersList');
            container.innerHTML = '<span class="text-xs text-slate-400">Loading...</span>';

            try {
                const response = await fetch(`api/get_assigned_teachers_api.php?subject_id=${encodeURIComponent(subjectId)}`);
                const result = await response.json();

                if (result.success && Array.isArray(result.data) && result.data.length > 0) {
                    container.innerHTML = '';
                    result.data.forEach(teacher => {
                        const safeName = escapeHtml(teacher.full_name || '');
                        const safeJsName = escapeJsSingleQuote(teacher.full_name || '');
                        const initial = escapeHtml((teacher.full_name || 'T').charAt(0).toUpperCase());
                        const avatarContent = teacher.profile_image
                            ? `<img src="${escapeHtml(teacher.profile_image)}" alt="${safeName}">`
                            : initial;

                        const pill = document.createElement('span');
                        pill.className = 'teacher-pill';
                        pill.innerHTML = `
                            <span class="teacher-avatar">${avatarContent}</span>
                            <span>${safeName}</span>
                            <span class="remove-btn" title="Remove teacher" onclick="removeTeacherFromSubject(${Number(teacher.teacher_id)}, '${safeJsName}')">
                                <i class="fa-solid fa-xmark"></i>
                            </span>
                        `;
                        container.appendChild(pill);
                    });
                } else {
                    container.innerHTML = '<span class="text-xs text-slate-400">No teachers assigned yet</span>';
                }
            } catch (err) {
                container.innerHTML = '<span class="text-xs text-rose-600">Failed to load assigned teachers</span>';
            }
        }

        async function loadAvailableTeachers(subjectId) {
            const container = document.getElementById('teachersListContainer');
            container.innerHTML = '<div class="px-4 py-6 text-center text-slate-400 text-xs">Loading teachers...</div>';

            try {
                const response = await fetch(`api/get_teachers_for_assignment.php?subject_id=${encodeURIComponent(subjectId)}`);
                const result = await response.json();

                if (result.success && Array.isArray(result.data) && result.data.length > 0) {
                    container.innerHTML = '';
                    result.data.forEach(teacher => {
                        const safeName = escapeHtml(teacher.full_name || '');
                        const safeJsName = escapeJsSingleQuote(teacher.full_name || '');
                        const safeUsername = escapeHtml(teacher.username || 'No username');
                        const initial = escapeHtml((teacher.full_name || 'T').charAt(0).toUpperCase());
                        const profileImg = teacher.profile_image
                            ? `<img src="${escapeHtml(teacher.profile_image)}" alt="${safeName}" class="w-8 h-8 rounded-full object-cover">`
                            : `<div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-600 font-bold text-xs">${initial}</div>`;

                        const actionHtml = teacher.is_assigned
                            ? `<span class="text-xs text-emerald-700 font-bold"><i class="fa-solid fa-check-circle"></i> Assigned</span>`
                            : `<button type="button" onclick="assignTeacherToSubject(${Number(teacher.id)}, '${safeJsName}')" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-3 py-1.5 rounded-xl transition cursor-pointer">
                                <i class="fa-solid fa-user-plus"></i> Assign
                            </button>`;

                        const item = document.createElement('div');
                        item.className = `teacher-list-item px-4 py-3 flex items-center justify-between gap-3 ${teacher.is_assigned ? 'opacity-65' : ''}`;
                        item.innerHTML = `
                            <div class="flex items-center gap-3 min-w-0">
                                ${profileImg}
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-bold text-slate-900 truncate">${safeName}</p>
                                    <p class="text-[11px] text-slate-500 truncate">${safeUsername}</p>
                                </div>
                            </div>
                            ${actionHtml}
                        `;
                        container.appendChild(item);
                    });
                } else {
                    container.innerHTML = '<div class="px-4 py-6 text-center text-slate-400 text-xs">No teachers available</div>';
                }
            } catch (err) {
                container.innerHTML = '<div class="px-4 py-6 text-center text-rose-600 text-xs">Failed to load teachers</div>';
            }
        }

        async function assignTeacherToSubject(teacherId, teacherName) {
            if (!currentAssignmentSubjectId) return;

            try {
                const response = await fetch('api/assign_teacher_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        subject_id: currentAssignmentSubjectId,
                        teacher_id: teacherId,
                        action: 'assign'
                    })
                });
                const result = await response.json();

                if (result.success) {
                    showToast(`${teacherName} assigned successfully!`, 'bg-emerald-600');
                    await loadAssignedTeachers(currentAssignmentSubjectId);
                    await loadAvailableTeachers(currentAssignmentSubjectId);
                    await loadSubjects();
                } else {
                    showToast(result.message || 'Failed to assign teacher', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        }

        async function removeTeacherFromSubject(teacherId, teacherName) {
            if (!currentAssignmentSubjectId) return;
            if (!confirm(`Remove ${teacherName} from this subject?`)) return;

            try {
                const response = await fetch('api/assign_teacher_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        subject_id: currentAssignmentSubjectId,
                        teacher_id: teacherId,
                        action: 'remove'
                    })
                });
                const result = await response.json();

                if (result.success) {
                    showToast(`${teacherName} removed successfully!`, 'bg-emerald-600');
                    await loadAssignedTeachers(currentAssignmentSubjectId);
                    await loadAvailableTeachers(currentAssignmentSubjectId);
                    await loadSubjects();
                } else {
                    showToast(result.message || 'Failed to remove teacher', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        }

        document.getElementById('teacherSearchInput').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const items = document.querySelectorAll('#teachersListContainer .teacher-list-item');
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(searchTerm) ? 'flex' : 'none';
            });
        });

        function buildTeacherPillsHtml(assignedTeachers, maxVisible) {
            if (!Array.isArray(assignedTeachers) || assignedTeachers.length === 0) {
                return `<span class="text-xs text-slate-500">No teachers</span>`;
            }
            const visible = assignedTeachers.slice(0, maxVisible);
            let html = visible.map(t => {
                const safeName = escapeHtml(t.full_name || '');
                const initial = escapeHtml((t.full_name || 'T').charAt(0).toUpperCase());
                const avatar = t.profile_image
                    ? `<img src="${escapeHtml(t.profile_image)}" alt="${safeName}" class="w-5 h-5 rounded-full object-cover">`
                    : initial;
                return `<span class="teacher-pill text-xs">
                    <span class="teacher-avatar w-5 h-5 text-[10px]">${avatar}</span>
                    <span>${safeName}</span>
                </span>`;
            }).join(' ');

            if (assignedTeachers.length > maxVisible) {
                html += `<span class="text-xs font-semibold text-slate-600 ml-1">+${assignedTeachers.length - maxVisible} more</span>`;
            }
            return html;
        }

        async function loadSubjects() {
            const tableBody = document.getElementById('subjectsTableBody');
            const gridContainer = document.getElementById('gridViewContainer');
            const countBadge = document.getElementById('subjectCountBadge');

            try {
                const response = await fetch('api/get_subjects_api.php');
                const result = await response.json();

                if (result.success && Array.isArray(result.data) && result.data.length > 0) {
                    tableBody.innerHTML = '';
                    gridContainer.innerHTML = '';
                    countBadge.textContent = `Total: ${result.data.length} Subject${result.data.length === 1 ? '' : 's'}`;

                    const teacherResults = await Promise.all(
                        result.data.map(subject =>
                            fetch(`api/get_assigned_teachers_api.php?subject_id=${encodeURIComponent(subject.id)}`)
                                .then(r => r.json())
                                .catch(() => ({ success: false, data: [] }))
                        )
                    );

                    result.data.forEach((subject, idx) => {
                        const assignedTeachers = teacherResults[idx]?.success ? (teacherResults[idx].data || []) : [];
                        const safeId = Number(subject.id);
                        const safeName = escapeHtml(subject.subject_name || '');
                        const safeJsName = escapeJsSingleQuote(subject.subject_name || '');
                        const safeCode = escapeHtml(subject.subject_code || 'N/A');
                        const safeDesc = escapeHtml(subject.description || '—');
                        const safeCreated = escapeHtml(subject.created_at || '—');

                        const tableRow = `
                            <tr class="hover:bg-white/40 transition">
                                <td class="px-4 py-3 font-mono text-xs font-bold text-slate-600">#${safeId}</td>
                                <td class="px-4 py-3 font-bold text-slate-900">${safeName}</td>
                                <td class="px-4 py-3">
                                    <span class="bg-sky-500/15 text-sky-800 border border-sky-500/20 text-[11px] font-mono font-bold px-2.5 py-1 rounded-lg">
                                        ${safeCode}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs sm:text-sm text-slate-700 max-w-xs truncate">${safeDesc}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1.5 items-center">
                                        ${buildTeacherPillsHtml(assignedTeachers, 3)}
                                        <button type="button" onclick="openTeacherAssignmentModal(${safeId}, '${safeJsName}')" title="Assign Teachers"
                                                class="text-sky-700 hover:text-sky-900 text-xs ml-1 p-1.5 rounded-lg hover:bg-white/60 transition cursor-pointer">
                                            <i class="fa-solid fa-user-plus"></i>
                                        </button>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600">${safeCreated}</td>
                                <td class="px-4 py-3 text-center">
                                    <button type="button" onclick="openDeleteModal(${safeId}, '${safeJsName}')" title="Delete Subject"
                                            class="text-rose-600 hover:text-rose-800 transition text-sm p-1.5 rounded-lg hover:bg-rose-50/80 cursor-pointer">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                        tableBody.insertAdjacentHTML('beforeend', tableRow);

                        const gridCard = `
                            <div class="subject-card flex flex-col justify-between">
                                <div>
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center gap-2 mb-1.5">
                                                <span class="text-xs font-bold text-slate-500">#${safeId}</span>
                                                <span class="bg-sky-500/15 text-sky-800 border border-sky-500/20 text-[10px] font-mono font-bold px-2 py-0.5 rounded-full">
                                                    ${safeCode}
                                                </span>
                                            </div>
                                            <h3 class="text-base font-extrabold text-slate-900 truncate">${safeName}</h3>
                                            ${subject.description ? `<p class="text-xs text-slate-600 mt-1 line-clamp-2">${escapeHtml(subject.description)}</p>` : ''}
                                        </div>
                                        <button type="button" onclick="openDeleteModal(${safeId}, '${safeJsName}')" title="Delete Subject"
                                                class="text-rose-600 hover:text-rose-800 transition text-sm p-1.5 rounded-lg hover:bg-rose-50/80 shrink-0 cursor-pointer">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <div class="pt-3 mt-3 border-t border-white/50 flex items-center justify-between gap-2">
                                        <div class="flex flex-wrap gap-1 items-center min-w-0">
                                            ${buildTeacherPillsHtml(assignedTeachers, 2)}
                                        </div>
                                        <button type="button" onclick="openTeacherAssignmentModal(${safeId}, '${safeJsName}')" title="Assign Teachers"
                                                class="text-sky-700 hover:text-sky-900 text-xs p-1.5 rounded-lg hover:bg-white/60 transition shrink-0 cursor-pointer">
                                            <i class="fa-solid fa-user-plus"></i>
                                        </button>
                                    </div>
                                    <div class="pt-2 mt-2 border-t border-white/40 flex items-center justify-between text-[11px] font-semibold text-slate-600">
                                        <span class="flex items-center gap-1"><i class="fa-regular fa-calendar"></i> ${safeCreated}</span>
                                        <i class="fa-solid fa-book text-sky-700"></i>
                                    </div>
                                </div>
                            </div>
                        `;
                        gridContainer.insertAdjacentHTML('beforeend', gridCard);
                    });
                } else {
                    countBadge.textContent = 'Total: 0 Subjects';
                    const emptyState = `No subjects found. Click "Add Subject" to add one.`;
                    tableBody.innerHTML = `<tr><td colspan="7" class="px-4 py-8 text-center text-slate-600 text-xs">${emptyState}</td></tr>`;
                    gridContainer.innerHTML = `<div class="col-span-full py-10 text-center text-slate-600 text-xs font-semibold">${emptyState}</div>`;
                }
            } catch (err) {
                countBadge.textContent = '';
                tableBody.innerHTML = `<tr><td colspan="7" class="px-4 py-8 text-center text-rose-600 text-xs font-semibold">Failed to load subjects.</td></tr>`;
                gridContainer.innerHTML = `<div class="col-span-full py-10 text-center text-rose-600 text-xs font-semibold">Failed to load subjects.</div>`;
            }
        }

        async function deleteSubject(subjectId) {
            try {
                const response = await fetch('api/delete_subject_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ subject_id: subjectId })
                });
                const result = await response.json();

                if (result.success) {
                    showToast(result.message, 'bg-emerald-600');
                    closeDeleteModal();
                    loadSubjects();
                } else {
                    showToast(result.message || 'Error deleting subject.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (currentDeleteSubjectId) {
                deleteSubject(currentDeleteSubjectId);
            }
        });

        document.getElementById('addSubjectForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            try {
                const response = await fetch('api/add_subject_api.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    showToast(result.message, 'bg-emerald-600');
                    closeSubjectModal();
                    loadSubjects();
                } else {
                    showToast(result.message || 'Error adding subject.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server connection error. Please try again.', 'bg-rose-600');
            }
        });

        let toastTimer = null;
        function showToast(message, bgColor) {
            const toast = document.getElementById('toastNotification');
            toast.className = `fixed top-5 right-5 z-[100000] px-4 py-3 rounded-2xl shadow-xl text-white text-xs sm:text-sm font-semibold flex items-center gap-2.5 transition-all ${bgColor}`;
            toast.innerHTML = `<i class="fa-solid fa-circle-info"></i> <span>${escapeHtml(message)}</span>`;
            toast.classList.remove('hidden');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toast.classList.add('hidden');
            }, 3500);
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
            switchView('grid');
            loadSubjects();
            checkChatNotifications();
            setInterval(checkChatNotifications, 5000);
        });
    </script>
</body>
</html>
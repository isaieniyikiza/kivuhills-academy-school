<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['teacher_password_reset_csrf'])) {
    $_SESSION['teacher_password_reset_csrf'] = bin2hex(random_bytes(32));
}
$teacherPasswordResetCsrf = $_SESSION['teacher_password_reset_csrf'];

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
    <title>Manage Teachers — KIVUHILLS ACADEMYA</title>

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

        /* TEACHER CARDS & TABLE */
        .teacher-card {
            background: rgba(255, 255, 255, 0.38);
            border: 1px solid rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(16px);
            border-radius: 18px;
            padding: 16px;
            transition: all 0.22s ease;
            position: relative;
        }

        .teacher-card:hover {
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

        /* GLASS MODALS */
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
        }

        .glass-modal-card {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            width: 100%;
            max-width: 440px;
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
                    <h1>Teacher Management Portal</h1>
                    <p>Manage all registered teacher accounts, usernames, and profile photos</p>
                </div>

                <div class="notif-btn" onclick="openChatAndResetBadge()" title="Notifications">
                    <i class="fa-regular fa-bell"></i>
                    <span id="unreadBadge" class="notif-badge" style="display:none;">0</span>
                </div>
            </div>

            <!-- TEACHING STAFF GLASS PANEL -->
            <div class="glass-box flex-1">
                <div>
                    <div class="box-header">
                        <div>
                            <div class="box-title">Teaching Staff (<span id="teacherTotalCount">0</span>)</div>
                            <div class="box-subtitle">Switch between grid cards and table list or add a new teacher</div>
                        </div>

                        <div class="flex items-center gap-2.5 w-full sm:w-auto justify-between sm:justify-end">
                            <div class="bg-white/40 p-1 rounded-xl border border-white/60 flex items-center gap-1">
                                <button type="button" id="btnGridView" onclick="switchView('grid')" class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all bg-white text-slate-900 shadow-xs">
                                    <i class="fa-solid fa-border-all"></i>
                                    <span class="hidden sm:inline">Grid</span>
                                </button>
                                <button type="button" id="btnListView" onclick="switchView('list')" class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all text-slate-600 hover:text-slate-900">
                                    <i class="fa-solid fa-list"></i>
                                    <span class="hidden sm:inline">List</span>
                                </button>
                            </div>

                            <button type="button" onclick="openTeacherModal()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-all flex items-center gap-2 shadow-md shadow-sky-600/25 shrink-0 cursor-pointer">
                                <i class="fa-solid fa-plus"></i>
                                <span>Add Teacher</span>
                            </button>
                        </div>
                    </div>

                    <!-- GRID VIEW -->
                    <div id="gridViewContainer" class="mt-5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                        <div class="col-span-full py-10 text-center text-slate-600 text-xs font-medium">
                            <i class="fa-solid fa-spinner fa-spin mr-1.5 text-sky-600"></i> Loading teachers...
                        </div>
                    </div>

                    <!-- LIST VIEW -->
                    <div id="listViewContainer" class="hidden mt-5 glass-table-wrap">
                        <table class="w-full text-left text-sm min-w-[600px]">
                            <thead class="bg-white/45 border-b border-white/60 text-slate-700 text-[11px] font-extrabold uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3">Photo</th>
                                    <th class="px-4 py-3">Full Name</th>
                                    <th class="px-4 py-3">Username</th>
                                    <th class="px-4 py-3">Joined Date</th>
                                    <th class="px-4 py-3 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody id="teachersTableBody" class="divide-y divide-white/40 text-slate-800">
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-600 text-xs">Loading teachers...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="pt-4 mt-6 border-t border-white/45 flex justify-between items-center text-[11px] font-medium text-slate-600">
                    <span>KIVUHILLS ACADEMYA Teacher Directory</span>
                    <span>Glass UI v2.6</span>
                </div>
            </div>

        </main>
    </div>

    <!-- ADD TEACHER MODAL -->
    <div id="teacherModal" class="glass-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="addTeacherModalTitle">
        <div class="glass-modal-card">
            <div class="flex justify-between items-center px-5 py-4 bg-slate-900 text-white">
                <h3 id="addTeacherModalTitle" class="text-sm font-bold flex items-center gap-2">
                    <i class="fa-solid fa-user-plus text-sky-400"></i> Add New Teacher
                </h3>
                <button type="button" onclick="closeTeacherModal()" class="text-slate-400 hover:text-white text-base cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="addTeacherForm" class="p-5 space-y-4" enctype="multipart/form-data">
                <div>
                    <label for="full_name" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required placeholder="e.g. John Doe" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div>
                    <label for="username" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Username *</label>
                    <input type="text" id="username" name="username" required placeholder="e.g. jdoe_teacher" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div>
                    <label for="password" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Password *</label>
                    <input type="password" id="password" name="password" required placeholder="Set account password" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div>
                    <label for="profile_image" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Profile Photo</label>
                    <input type="file" id="profile_image" name="profile_image" accept="image/*" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 cursor-pointer">
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeTeacherModal()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-check"></i> Save Teacher
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- RESET TEACHER PASSWORD MODAL -->
    <div id="resetTeacherPasswordModal" class="glass-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="resetTeacherPasswordTitle">
        <div class="glass-modal-card">
            <div class="flex justify-between items-center px-5 py-4 bg-sky-700 text-white">
                <h3 id="resetTeacherPasswordTitle" class="text-sm font-bold flex items-center gap-2">
                    <i class="fa-solid fa-key text-sky-200"></i> Reset Teacher Password
                </h3>
                <button type="button" onclick="closeResetTeacherPasswordModal()" class="text-sky-100 hover:text-white text-base cursor-pointer" aria-label="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <form id="resetTeacherPasswordForm" class="p-5 space-y-4">
                <p class="text-xs text-slate-600">Set a new password for <strong id="resetTeacherPasswordName" class="text-slate-900"></strong>.</p>
                <div>
                    <label for="newTeacherPassword" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">New Password</label>
                    <input type="password" id="newTeacherPassword" minlength="8" maxlength="72" autocomplete="new-password" required class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                    <small class="mt-1 block text-[10px] text-slate-500">Use 8–72 characters (maximum 72 bytes).</small>
                </div>
                <div>
                    <label for="confirmTeacherPassword" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Confirm New Password</label>
                    <input type="password" id="confirmTeacherPassword" minlength="8" maxlength="72" autocomplete="new-password" required class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeResetTeacherPasswordModal()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl">Cancel</button>
                    <button type="submit" class="bg-sky-700 hover:bg-sky-600 text-white text-xs font-bold px-4 py-2.5 rounded-xl">
                        <i class="fa-solid fa-key mr-1"></i> Save New Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- DELETE CONFIRMATION MODAL -->
    <div id="deleteModal" class="glass-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
        <div class="glass-modal-card">
            <div class="flex justify-between items-center px-5 py-4 bg-rose-600 text-white">
                <h3 id="deleteModalTitle" class="text-sm font-bold flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i> Delete Teacher
                </h3>
                <button type="button" onclick="closeDeleteModal()" class="text-rose-100 hover:text-white text-base cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-5">
                <div class="flex items-center gap-3.5 mb-5">
                    <div class="w-11 h-11 bg-rose-100 rounded-full flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-trash-can text-rose-600 text-lg"></i>
                    </div>
                    <div>
                        <p class="text-xs sm:text-sm font-bold text-slate-900">Remove <span id="deleteTargetName" class="text-rose-600">this teacher</span>?</p>
                        <p class="text-xs text-slate-500 mt-1">This action cannot be undone and will permanently delete the account.</p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeDeleteModal()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition-colors cursor-pointer">
                        Cancel
                    </button>
                    <button type="button" id="confirmDeleteBtn" class="bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition-colors flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-trash-can"></i> Confirm Delete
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
        let currentDeleteTeacherId = null;
        let currentResetTeacherId = null;
        const TEACHER_PASSWORD_RESET_CSRF = <?= json_encode($teacherPasswordResetCsrf) ?>;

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

        // Layout Switcher: Grid vs List
        function switchView(view) {
            const listContainer = document.getElementById('listViewContainer');
            const gridContainer = document.getElementById('gridViewContainer');
            const btnList = document.getElementById('btnListView');
            const btnGrid = document.getElementById('btnGridView');

            if (view === 'grid') {
                listContainer.classList.add('hidden');
                gridContainer.classList.remove('hidden');
                btnGrid.className = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all bg-white text-slate-900 shadow-xs";
                btnList.className = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all text-slate-600 hover:text-slate-900";
            } else {
                gridContainer.classList.add('hidden');
                listContainer.classList.remove('hidden');
                btnList.className = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all bg-white text-slate-900 shadow-xs";
                btnGrid.className = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition-all text-slate-600 hover:text-slate-900";
            }
        }

        // Modal Handlers
        function openTeacherModal() {
            const modal = document.getElementById('teacherModal');
            modal.style.display = 'flex';
            document.getElementById('full_name')?.focus();
        }

        function closeTeacherModal() {
            document.getElementById('teacherModal').style.display = 'none';
            document.getElementById('addTeacherForm').reset();
        }

        function openDeleteModal(teacherId, teacherName) {
            currentDeleteTeacherId = teacherId;
            document.getElementById('deleteTargetName').textContent = teacherName || 'this teacher';
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
            currentDeleteTeacherId = null;
        }

        function openResetTeacherPasswordModal(teacherId, teacherName) {
            currentResetTeacherId = teacherId;
            document.getElementById('resetTeacherPasswordName').textContent = teacherName || 'this teacher';
            document.getElementById('resetTeacherPasswordForm').reset();
            document.getElementById('resetTeacherPasswordModal').style.display = 'flex';
            document.getElementById('newTeacherPassword').focus();
        }

        function closeResetTeacherPasswordModal() {
            document.getElementById('resetTeacherPasswordModal').style.display = 'none';
            document.getElementById('resetTeacherPasswordForm').reset();
            currentResetTeacherId = null;
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeTeacherModal();
                closeDeleteModal();
                closeResetTeacherPasswordModal();
            }
        });

        document.getElementById('resetTeacherPasswordForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const password = document.getElementById('newTeacherPassword').value;
            const confirmation = document.getElementById('confirmTeacherPassword').value;
            const submitButton = this.querySelector('button[type="submit"]');

            if (password !== confirmation) {
                showToast('The passwords do not match.', 'bg-rose-600');
                return;
            }
            if (!currentResetTeacherId) {
                showToast('Select a teacher before resetting the password.', 'bg-rose-600');
                return;
            }

            submitButton.disabled = true;
            try {
                const response = await fetch('api/reset_teacher_password_api.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': TEACHER_PASSWORD_RESET_CSRF
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ teacher_id: currentResetTeacherId, password })
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Could not reset the teacher password.');
                }
                showToast(result.message || 'Teacher password reset successfully.', 'bg-emerald-600');
                closeResetTeacherPasswordModal();
            } catch (error) {
                showToast(error.message || 'Could not reset the teacher password.', 'bg-rose-600');
            } finally {
                submitButton.disabled = false;
            }
        });

        // Delete Teacher Function
        async function deleteTeacher(teacherId) {
            try {
                const response = await fetch('api/delete_teacher_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ teacher_id: teacherId })
                });

                const result = await response.json();

                if (result.success) {
                    showToast(result.message || 'Teacher deleted.', 'bg-emerald-600');
                    closeDeleteModal();
                    loadTeachers();
                } else {
                    showToast(result.message || 'Error deleting teacher.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
            if (currentDeleteTeacherId) {
                deleteTeacher(currentDeleteTeacherId);
            }
        });

        // Fetch & Render Teachers
        async function loadTeachers() {
            const tableBody = document.getElementById('teachersTableBody');
            const gridContainer = document.getElementById('gridViewContainer');
            const totalCountEl = document.getElementById('teacherTotalCount');

            try {
                const response = await fetch('api/get_teachers_api.php');
                const result = await response.json();

                if (result.success && Array.isArray(result.data) && result.data.length > 0) {
                    if (totalCountEl) totalCountEl.textContent = result.data.length;
                    tableBody.innerHTML = '';
                    gridContainer.innerHTML = '';

                    result.data.forEach(teacher => {
                        const safeName = escapeHtml(teacher.full_name);
                        const safeUsername = escapeHtml(teacher.username);
                        const safeJsName = escapeJsSingleQuote(teacher.full_name);
                        const safeAvatar = escapeHtml(teacher.profile_image || 'https://via.placeholder.com/150');
                        const safeId = Number(teacher.id);

                        const formattedDate = teacher.created_at
                            ? new Date(teacher.created_at).toLocaleDateString('en-US', {
                                year: 'numeric',
                                month: 'short',
                                day: 'numeric'
                            })
                            : '—';

                        const tableRow = `
                            <tr class="hover:bg-white/40 transition">
                                <td class="px-4 py-3">
                                    <img src="${safeAvatar}" alt="${safeName}" class="w-9 h-9 rounded-full object-cover border border-white/80 shadow-2xs">
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-900">${safeName}</td>
                                <td class="px-4 py-3 text-slate-700 font-mono text-xs">@${safeUsername}</td>
                                <td class="px-4 py-3 text-xs text-slate-600">${escapeHtml(formattedDate)}</td>
                                <td class="px-4 py-3 text-center">
                                    <button type="button" onclick="openResetTeacherPasswordModal(${safeId}, '${safeJsName}')"
                                            class="text-sky-700 hover:text-sky-800 transition text-sm px-2.5 py-1.5 rounded-lg hover:bg-sky-500/10 cursor-pointer" title="Reset password for ${safeName}" aria-label="Reset password for ${safeName}">
                                        <i class="fa-solid fa-key"></i>
                                    </button>
                                    <button type="button" onclick="openDeleteModal(${safeId}, '${safeJsName}')"
                                            class="text-rose-600 hover:text-rose-700 transition text-sm px-2.5 py-1.5 rounded-lg hover:bg-rose-500/10 cursor-pointer" title="Delete ${safeName}">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </td>
                            </tr>
                        `;
                        tableBody.insertAdjacentHTML('beforeend', tableRow);

                        const gridCard = `
                            <div class="teacher-card">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img src="${safeAvatar}" alt="${safeName}" class="w-12 h-12 rounded-full object-cover border-2 border-white/80 shadow-xs shrink-0">
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-extrabold text-slate-900 truncate">${safeName}</h3>
                                            <span class="text-xs text-sky-700 font-semibold block truncate">@${safeUsername}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <button type="button" onclick="openResetTeacherPasswordModal(${safeId}, '${safeJsName}')"
                                                class="text-sky-700 hover:text-sky-800 transition text-sm p-1.5 rounded-xl hover:bg-sky-500/10 cursor-pointer" title="Reset password for ${safeName}" aria-label="Reset password for ${safeName}">
                                            <i class="fa-solid fa-key"></i>
                                        </button>
                                        <button type="button" onclick="openDeleteModal(${safeId}, '${safeJsName}')"
                                                class="text-rose-600 hover:text-rose-700 transition text-sm p-1.5 rounded-xl hover:bg-rose-500/10 cursor-pointer" title="Delete ${safeName}">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="pt-3 mt-3 border-t border-white/50 flex items-center justify-between text-[11px] font-medium text-slate-600">
                                    <span class="flex items-center gap-1.5"><i class="fa-regular fa-calendar"></i> ${escapeHtml(formattedDate)}</span>
                                    <i class="fa-solid fa-chalkboard-user text-sky-700/70"></i>
                                </div>
                            </div>
                        `;
                        gridContainer.insertAdjacentHTML('beforeend', gridCard);
                    });
                } else {
                    if (totalCountEl) totalCountEl.textContent = '0';
                    const emptyMsg = `No teachers found. Click "Add Teacher" to add one.`;
                    tableBody.innerHTML = `<tr><td colspan="5" class="px-4 py-8 text-center text-slate-600 text-xs">${escapeHtml(emptyMsg)}</td></tr>`;
                    gridContainer.innerHTML = `<div class="col-span-full py-10 text-center text-slate-600 text-xs">${escapeHtml(emptyMsg)}</div>`;
                }
            } catch (err) {
                if (totalCountEl) totalCountEl.textContent = '0';
                tableBody.innerHTML = `<tr><td colspan="5" class="px-4 py-8 text-center text-rose-600 text-xs font-semibold">Failed to load teachers.</td></tr>`;
                gridContainer.innerHTML = `<div class="col-span-full py-10 text-center text-rose-600 text-xs font-semibold">Failed to load teachers.</div>`;
            }
        }

        // AJAX Form Submission
        document.getElementById('addTeacherForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const formData = new FormData(this);

            try {
                const response = await fetch('api/add_teacher_api.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showToast(result.message || 'Teacher added successfully.', 'bg-emerald-600');
                    closeTeacherModal();
                    loadTeachers();
                } else {
                    showToast(result.message || 'Error adding teacher.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        });

        // Toast Helper
        let toastTimeout = null;
        function showToast(message, bgColor) {
            const toast = document.getElementById('toastNotification');
            toast.className = `fixed top-5 right-5 z-[100000] px-4 py-3 rounded-2xl shadow-xl text-white text-xs sm:text-sm font-semibold flex items-center gap-2.5 transition-all ${bgColor}`;
            toast.innerHTML = `<i class="fa-solid fa-circle-info"></i> <span>${escapeHtml(message)}</span>`;
            toast.classList.remove('hidden');

            clearTimeout(toastTimeout);
            toastTimeout = setTimeout(() => {
                toast.classList.add('hidden');
            }, 3500);
        }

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

        // Initialize Page
        document.addEventListener('DOMContentLoaded', () => {
            switchView('grid');
            loadTeachers();
            checkChatNotifications();
            setInterval(checkChatNotifications, 5000);
        });
    </script>
</body>
</html>
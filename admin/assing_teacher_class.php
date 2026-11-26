<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Class to Teacher — Kivuhills Academy</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS & Font Awesome -->
    <script src="https://cdn.tailwindcss.com"></script>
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

        .class-card {
            transition: all 0.25s ease;
            background: rgba(255, 255, 255, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 18px;
            padding: 16px;
        }
        .class-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.55);
            box-shadow: 0 12px 24px -8px rgba(2, 132, 199, 0.2);
            border-color: #0284c7;
        }

        .teacher-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            color: #0284c7;
            flex-shrink: 0;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.8);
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
            gap: 8px;
            background: rgba(255, 255, 255, 0.6);
            padding: 4px 10px 4px 4px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            color: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.8);
            transition: all 0.2s;
        }
        .teacher-pill:hover {
            background: rgba(255, 255, 255, 0.9);
        }

        .loading-spinner {
            border: 3px solid rgba(255,255,255,0.3);
            border-top: 3px solid #0284c7;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
                        <a href="/nyacyina/admin/assing_teacher_class.php" class="nav-item active">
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
                    <h1>Class ⇄ Teacher Assignment</h1>
                    <p>View classes and assign instructors with profile avatars</p>
                </div>
                
                <div class="flex items-center gap-3">
                    <div class="bg-white/50 p-1 rounded-xl border border-white/80 flex items-center gap-1 shadow-sm">
                        <button id="btnGridView" onclick="switchView('grid')" class="px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-colors bg-white text-slate-800 shadow-sm">
                            <i class="fa-solid fa-border-all"></i>
                            <span class="hidden sm:inline">Grid</span>
                        </button>
                        <button id="btnListView" onclick="switchView('list')" class="px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-colors text-slate-600 hover:text-slate-900">
                            <i class="fa-solid fa-list"></i>
                            <span class="hidden sm:inline">List</span>
                        </button>
                    </div>

                    <button onclick="openAssignModal()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-colors flex items-center gap-2 shadow-sm">
                        <i class="fa-solid fa-plus"></i>
                        <span>New Assignment</span>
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
                    <!-- Grid View -->
                    <div id="gridViewContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 overflow-y-auto max-h-[calc(100vh-230px)] pr-1">
                        <div class="col-span-full py-12 text-center text-slate-500">
                            <div class="flex justify-center"><div class="loading-spinner"></div></div>
                            <span class="mt-3 block text-xs font-semibold">Loading assignments...</span>
                        </div>
                    </div>

                    <!-- List View -->
                    <div id="listViewContainer" class="hidden overflow-hidden border border-white/80 rounded-2xl bg-white/40 shadow-sm">
                        <div class="overflow-x-auto max-h-[calc(100vh-230px)]">
                            <table class="w-full text-left text-xs min-w-[700px]">
                                <thead class="bg-white/70 border-b border-white/80 text-slate-600 font-bold uppercase tracking-wider sticky top-0 z-10 backdrop-blur-md">
                                    <tr>
                                        <th class="px-4 py-3">#ID</th>
                                        <th class="px-4 py-3">Class Name</th>
                                        <th class="px-4 py-3">Assigned Teacher</th>
                                        <th class="px-4 py-3">Assigned At</th>
                                        <th class="px-4 py-3 text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="assignmentTableBody" class="divide-y divide-white/50 text-slate-700">
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-slate-500">Loading assignments...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-white/50 flex justify-between items-center text-[11px] text-slate-500 mt-4">
                    <span>All active assignments</span>
                    <span id="assignmentCount" class="font-bold">Total: 0</span>
                </div>
            </div>

        </div>

    </div>

    <!-- Assign Modal -->
    <div id="assignModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); backdrop-filter: blur(8px); z-index: 99999; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: rgba(255,255,255,0.95); backdrop-filter: blur(25px); border-radius: 24px; width: 100%; max-width: 480px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid rgba(255,255,255,0.8);">
            <div style="background: #0f172a; color: #fff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 14px; font-weight: 700;"><i class="fa-solid fa-people-arrows" style="color: #38bdf8;"></i> Assign Teacher to Class</h3>
                <button onclick="closeAssignModal()" style="background:none; border:none; color:#94a3b8; cursor:pointer; font-size:16px;"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <form id="assignForm" style="padding: 24px; display: flex; flex-direction: column; gap: 16px;">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Select Class *</label>
                    <select id="assign_class_id" name="class_id" required style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                        <option value="">— Select class —</option>
                    </select>
                </div>

                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Select Teacher *</label>
                    <select id="assign_teacher_id" name="teacher_id" required style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                        <option value="">— Select teacher —</option>
                    </select>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #e2e8f0; padding-top: 14px;">
                    <button type="button" onclick="closeAssignModal()" style="padding: 9px 18px; background: #e2e8f0; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;">Cancel</button>
                    <button type="submit" style="padding: 9px 18px; background: #0284c7; color: #fff; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;"><i class="fa-solid fa-check"></i> Assign Teacher</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
    <div id="deleteModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); backdrop-filter: blur(8px); z-index: 99999; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: rgba(255,255,255,0.95); backdrop-filter: blur(25px); border-radius: 24px; width: 100%; max-width: 400px; box-shadow: 0 25px 50px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid rgba(255,255,255,0.8);">
            <div style="background: #ef4444; color: #fff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 14px; font-weight: 700;"><i class="fa-solid fa-triangle-exclamation"></i> Remove Assignment</h3>
                <button onclick="closeDeleteModal()" style="background:none; border:none; color:#fee2e2; cursor:pointer; font-size:16px;"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div style="padding: 24px; display: flex; flex-direction: column; gap: 16px;">
                <p style="font-size: 13px; color: #334155;">Are you sure you want to remove this teacher assignment?</p>
                <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #e2e8f0; padding-top: 14px;">
                    <button onclick="closeDeleteModal()" style="padding: 9px 18px; background: #e2e8f0; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;">Cancel</button>
                    <button id="confirmDeleteBtn" onclick="executeDelete()" style="padding: 9px 18px; background: #ef4444; color: #fff; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;">Remove</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let allAssignments = [];
        let pendingDeleteId = null;

        function switchView(view) {
            const gridContainer = document.getElementById('gridViewContainer');
            const listContainer = document.getElementById('listViewContainer');
            const btnGrid = document.getElementById('btnGridView');
            const btnList = document.getElementById('btnListView');

            if (view === 'grid') {
                gridContainer.classList.remove('hidden');
                listContainer.classList.add('hidden');
                btnGrid.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-colors bg-white text-slate-800 shadow-sm';
                btnList.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-colors text-slate-600 hover:text-slate-900';
            } else {
                gridContainer.classList.add('hidden');
                listContainer.classList.remove('hidden');
                btnList.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-colors bg-white text-slate-800 shadow-sm';
                btnGrid.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition-colors text-slate-600 hover:text-slate-900';
            }
        }

        async function loadAssignments() {
            try {
                const resp = await fetch('api/get_assignments_csv.php');
                const res = await resp.json();

                if (res.success) {
                    allAssignments = res.data || [];
                    document.getElementById('assignmentCount').innerText = `Total: ${allAssignments.length}`;
                    renderGridView(allAssignments);
                    renderListView(allAssignments);
                } else {
                    showToast('Failed to load assignments.', 'bg-rose-600');
                }
            } catch (err) {
                showToast('Error connecting to server.', 'bg-rose-600');
            }
        }

        function getTeacherPhotoHtml(item) {
            const photo = item.profile_photo || item.teacher_photo || item.photo || item.image || item.avatar;
            const initials = getInitials(item.teacher_name);

            if (photo && photo.trim() !== '') {
                return `<img src="${escapeHtml(photo)}" alt="${escapeHtml(item.teacher_name)}" onerror="this.onerror=null; this.parentNode.innerHTML='${initials}';">`;
            }
            return initials;
        }

        function renderGridView(assignments) {
            const container = document.getElementById('gridViewContainer');
            if (!assignments || assignments.length === 0) {
                container.innerHTML = `
                    <div class="col-span-full py-12 text-center text-slate-400 bg-white/40 rounded-2xl border border-dashed border-white/80">
                        <i class="fa-solid fa-chalkboard-user text-3xl mb-2 block text-slate-400"></i>
                        <p class="font-medium text-xs text-slate-600">No assignments found</p>
                    </div>`;
                return;
            }

            const classGroups = {};
            assignments.forEach(item => {
                const key = item.class_id + '||' + item.class_name;
                if (!classGroups[key]) {
                    classGroups[key] = {
                        class_id: item.class_id,
                        class_name: item.class_name,
                        teachers: []
                    };
                }
                classGroups[key].teachers.push(item);
            });

            let html = '';
            Object.values(classGroups).forEach(group => {
                html += `
                <div class="class-card flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-start pb-3 border-b border-white/50">
                            <div>
                                <span class="text-[10px] uppercase font-bold tracking-wider text-sky-700 bg-sky-100 px-2 py-0.5 rounded-full">Class</span>
                                <h3 class="text-sm font-bold text-slate-900 mt-1">${escapeHtml(group.class_name)}</h3>
                            </div>
                            <span class="text-[11px] bg-white/60 text-slate-700 px-2.5 py-0.5 rounded-full font-bold border border-white/80">
                                ${group.teachers.length} Teacher${group.teachers.length > 1 ? 's' : ''}
                            </span>
                        </div>

                        <div class="mt-3">
                            <h4 class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">Assigned Teachers</h4>
                            <div class="flex flex-wrap gap-2 min-h-[40px]">
                `;

                group.teachers.forEach(t => {
                    html += `
                        <div class="teacher-pill">
                            <div class="teacher-avatar">
                                ${getTeacherPhotoHtml(t)}
                            </div>
                            <span>${escapeHtml(t.teacher_name)}</span>
                            <button onclick="confirmDelete('${t.id}')" title="Remove" class="text-rose-500 hover:text-rose-700 ml-1">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </button>
                        </div>
                    `;
                });

                html += `
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-2.5 border-t border-white/50 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500">ID: #${group.class_id}</span>
                        <button onclick="openAssignModal('${group.class_id}')" class="font-bold text-sky-600 hover:text-sky-700 flex items-center gap-1">
                            <i class="fa-solid fa-plus text-[10px]"></i> Add Teacher
                        </button>
                    </div>
                </div>`;
            });

            container.innerHTML = html;
        }

        function renderListView(assignments) {
            const tbody = document.getElementById('assignmentTableBody');
            if (!assignments || assignments.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">No assignments found</td></tr>`;
                return;
            }

            let html = '';
            assignments.forEach(item => {
                html += `
                <tr class="hover:bg-white/60 transition">
                    <td class="px-4 py-2.5 font-mono font-bold text-slate-500">#${item.id}</td>
                    <td class="px-4 py-2.5 font-bold text-slate-900">${escapeHtml(item.class_name)}</td>
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <div class="teacher-avatar">
                                ${getTeacherPhotoHtml(item)}
                            </div>
                            <span class="font-bold text-slate-800">${escapeHtml(item.teacher_name)}</span>
                        </div>
                    </td>
                    <td class="px-4 py-2.5 text-slate-600">${item.assigned_at || 'N/A'}</td>
                    <td class="px-4 py-2.5 text-center">
                        <button onclick="confirmDelete('${item.id}')" class="text-[11px] bg-rose-50 text-rose-600 hover:bg-rose-100 px-2.5 py-1 rounded-lg font-bold transition">
                            <i class="fa-solid fa-trash-can mr-1"></i> Remove
                        </button>
                    </td>
                </tr>`;
            });

            tbody.innerHTML = html;
        }

        async function loadDropdowns() {
            try {
                const teacherResp = await fetch('api/get_teachers_api.php');
                const teacherRes = await teacherResp.json();
                const teacherSelect = document.getElementById('assign_teacher_id');
                
                if (teacherRes.success && teacherRes.data) {
                    teacherSelect.innerHTML = '<option value="">— Select teacher —</option>' +
                        teacherRes.data.map(t => `<option value="${t.id}">${escapeHtml(t.name || t.full_name || t.teacher_name)}</option>`).join('');
                }

                const classResp = await fetch('api/get_classes_api.php');
                const classRes = await classResp.json();
                const classSelect = document.getElementById('assign_class_id');

                if (classRes.success && classRes.data) {
                    classSelect.innerHTML = '<option value="">— Select class —</option>' +
                        classRes.data.map(c => `<option value="${c.id}">${escapeHtml(c.class_name || c.name)}</option>`).join('');
                }
            } catch (e) {
                console.error("Dropdown error:", e);
            }
        }

        function openAssignModal(preselectClassId = '') {
            if (preselectClassId) {
                document.getElementById('assign_class_id').value = preselectClassId;
            }
            document.getElementById('assignModal').style.display = 'flex';
        }

        function closeAssignModal() {
            document.getElementById('assignModal').style.display = 'none';
            document.getElementById('assignForm').reset();
        }

        function confirmDelete(id) {
            pendingDeleteId = id;
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeDeleteModal() {
            pendingDeleteId = null;
            document.getElementById('deleteModal').style.display = 'none';
        }

        async function executeDelete() {
            if (!pendingDeleteId) return;

            try {
                const resp = await fetch('api/delete_assignment_csv.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ assignment_id: pendingDeleteId })
                });
                const result = await resp.json();

                if (result.success) {
                    showToast('Assignment removed successfully.', 'bg-emerald-600');
                    closeDeleteModal();
                    loadAssignments();
                } else {
                    showToast(result.message || 'Failed to remove assignment.', 'bg-rose-600');
                }
            } catch (e) {
                showToast('Server error while deleting.', 'bg-rose-600');
            }
        }

        document.getElementById('assignForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const teacher_id = formData.get('teacher_id');
            const class_id = formData.get('class_id');

            if (!teacher_id || !class_id) {
                showToast('Please select both teacher and class.', 'bg-amber-600');
                return;
            }

            try {
                const resp = await fetch('api/add_assignment_csv.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ teacher_id, class_id })
                });
                const result = await resp.json();

                if (result.success) {
                    showToast(result.message || 'Assignment created successfully.', 'bg-emerald-600');
                    closeAssignModal();
                    loadAssignments();
                } else {
                    showToast(result.message || 'Error creating assignment.', 'bg-rose-600');
                }
            } catch (e) {
                showToast('Server error. Please try again.', 'bg-rose-600');
            }
        });

        function getInitials(name) {
            if (!name) return '?';
            const parts = name.trim().split(' ');
            if (parts.length >= 2) {
                return (parts[0][0] + parts[1][0]).toUpperCase();
            }
            return name.substring(0, 2).toUpperCase();
        }

        function escapeHtml(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function showToast(message, bgColor) {
            const toast = document.getElementById('toastNotification');
            toast.className = `fixed top-5 right-5 z-[70] px-4 py-3 rounded-xl shadow-2xl text-white text-sm flex items-center gap-2 transition-all ${bgColor}`;
            toast.innerHTML = `<i class="fa-solid fa-circle-info"></i> ${message}`;
            toast.classList.remove('hidden');

            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3500);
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

        document.addEventListener('DOMContentLoaded', () => {
            switchView('grid');
            loadAssignments();
            loadDropdowns();
            checkChatNotifications();
            setInterval(checkChatNotifications, 5000);
        });
    </script>
</body>
</html>
<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name'], ENT_QUOTES, 'UTF-8') : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);
$csvFile = __DIR__ . '/teacher_permissions.csv';

include "../db.php";

// Predefined available permissions
$availablePermissions = [
    'lab_manager'      => ['label' => 'Lab Manager', 'badge' => 'bg-emerald-100 text-emerald-700 border-emerald-200', 'icon' => 'fa-flask'],
    'exam_coordinator' => ['label' => 'Exam Coordinator', 'badge' => 'bg-purple-100 text-purple-700 border-purple-200', 'icon' => 'fa-file-signature'],
    'discipline_head'  => ['label' => 'Discipline Head', 'badge' => 'bg-amber-100 text-amber-700 border-amber-200', 'icon' => 'fa-shield-halved'],
    'sports_director'  => ['label' => 'Sports Director', 'badge' => 'bg-indigo-100 text-indigo-700 border-indigo-200', 'icon' => 'fa-volleyball'],
    'hod'              => ['label' => 'HOD', 'badge' => 'bg-sky-100 text-sky-700 border-sky-200', 'icon' => 'fa-user-tie']
];

// Helper to read CSV safely
function readPermissionsCsv($filePath) {
    $permissions = [];
    if (!file_exists($filePath)) {
        return $permissions;
    }
    if (($handle = fopen($filePath, 'r')) !== FALSE) {
        fgetcsv($handle); // Skip header row
        while (($data = fgetcsv($handle)) !== FALSE) {
            if (count($data) >= 2) {
                $teacherId = trim($data[0]);
                $permList = array_filter(explode('|', trim($data[1])));
                $permissions[$teacherId] = $permList;
            }
        }
        fclose($handle);
    }
    return $permissions;
}

// Helper to write CSV
function savePermissionsCsv($filePath, $permissionsData) {
    if (($handle = fopen($filePath, 'w')) !== FALSE) {
        fputcsv($handle, ['teacher_id', 'permissions', 'updated_at']);
        foreach ($permissionsData as $teacherId => $perms) {
            fputcsv($handle, [$teacherId, implode('|', $perms), date('Y-m-d H:i:s')]);
        }
        fclose($handle);
        return true;
    }
    return false;
}

// Handle Form Submission (POST)
$flashMessage = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_permissions') {
    $teacherId = trim($_POST['teacher_id'] ?? '');
    $selectedPerms = $_POST['permissions'] ?? [];

    if (!empty($teacherId)) {
        $currentData = readPermissionsCsv($csvFile);
        $currentData[$teacherId] = array_values(array_intersect(array_keys($availablePermissions), $selectedPerms));

        if (savePermissionsCsv($csvFile, $currentData)) {
            $flashMessage = ['type' => 'success', 'text' => 'Teacher permissions updated successfully.'];
        } else {
            $flashMessage = ['type' => 'error', 'text' => 'Failed to write permission changes to CSV file.'];
        }
    }
}

// Load current permission records from CSV
$savedPermissions = readPermissionsCsv($csvFile);

// Fetch dynamic teachers list from the 'teachers' database table
$stmt = $pdo->query("SELECT id, full_name, username, profile_image FROM teachers ORDER BY id ASC");
$teachersList = $stmt->fetchAll();

$totalTeachers = count($teachersList);
$totalAssignedTeachers = 0;
foreach ($teachersList as $t) {
    if (!empty($savedPermissions[(string) $t['id']] ?? $savedPermissions[$t['id']] ?? [])) {
        $totalAssignedTeachers++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Permissions &amp; Roles — KIVUHILLS ACADEMY</title>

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

        .teacher-card {
            background: rgba(255, 255, 255, 0.38);
            border: 1px solid rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(16px);
            border-radius: 20px;
            padding: 18px;
            transition: all 0.22s ease;
        }

        .teacher-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.56);
            border-color: rgba(2, 132, 199, 0.45);
            box-shadow: 0 12px 24px -10px rgba(15, 23, 42, 0.18);
        }

        .teacher-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: rgba(2, 132, 199, 0.14);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 800;
            color: #0369a1;
            flex-shrink: 0;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
        }

        .teacher-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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
                    <h1>Teacher Permissions &amp; Roles</h1>
                    <p>Assign special responsibilities and access roles to teachers</p>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <div class="notif-btn" onclick="openChatAndResetBadge()" title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span id="unreadBadge" class="notif-badge" style="display:none;">0</span>
                    </div>
                </div>
            </div>

            <!-- Flash Message -->
            <?php if ($flashMessage): ?>
                <?php
                    $isSuccess = $flashMessage['type'] === 'success';
                    $bannerClass = $isSuccess
                        ? 'bg-emerald-600 text-white'
                        : 'bg-rose-600 text-white';
                    $iconClass = $isSuccess ? 'fa-circle-check' : 'fa-triangle-exclamation';
                ?>
                <div class="px-4 py-3 rounded-2xl text-xs sm:text-sm font-semibold flex items-center gap-2.5 <?php echo $bannerClass; ?> shadow-md">
                    <i class="fa-solid <?php echo $iconClass; ?>"></i>
                    <span><?php echo htmlspecialchars($flashMessage['text'], ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <!-- MAIN GLASS WORKSPACE -->
            <div class="glass-box flex-1">
                <div>
                    <div class="box-header">
                        <div>
                            <div class="box-title">Teacher Permission &amp; Access Management</div>
                            <div class="box-subtitle">View teachers and assign responsibilities such as Lab Manager (saved to CSV)</div>
                        </div>

                        <div class="relative w-full sm:w-64">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
                            <input type="text" id="searchInput" onkeyup="filterTeachers()" placeholder="Search teacher..." class="w-full bg-white/70 border border-white/80 text-slate-800 rounded-xl pl-8 pr-3 py-2 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/90 transition">
                        </div>
                    </div>

                    <!-- Teacher Permissions Cards -->
                    <div class="mt-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4" id="teacherGrid">
                        <?php foreach ($teachersList as $teacher):
                            $tId = (int) $teacher['id'];
                            $teacherName = (string) $teacher['full_name'];
                            $teacherNameHtml = htmlspecialchars($teacherName, ENT_QUOTES, 'UTF-8');
                            $teacherUsernameHtml = htmlspecialchars((string) $teacher['username'], ENT_QUOTES, 'UTF-8');
                            $teacherNameJs = htmlspecialchars(json_encode($teacherName), ENT_QUOTES, 'UTF-8');
                            $assignedPerms = $savedPermissions[(string) $tId] ?? ($savedPermissions[$tId] ?? []);
                            $assignedPermsJson = htmlspecialchars(json_encode(array_values($assignedPerms)), ENT_QUOTES, 'UTF-8');
                            $isLabManager = in_array('lab_manager', $assignedPerms, true);
                            $initials = htmlspecialchars(strtoupper(substr($teacherName, 0, 2)), ENT_QUOTES, 'UTF-8');
                            $imageSrc = !empty($teacher['profile_image']) ? '/nyacyina/admin/' . ltrim((string) $teacher['profile_image'], '/') : '';
                            $imageSrcHtml = htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8');
                            $searchName = htmlspecialchars(strtolower($teacherName . ' ' . (string) $teacher['username']), ENT_QUOTES, 'UTF-8');
                        ?>
                        <div class="teacher-card flex flex-col justify-between relative" data-name="<?php echo $searchName; ?>">
                            <?php if ($isLabManager): ?>
                                <span class="absolute top-4 right-4 text-[10px] font-extrabold px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center gap-1 shadow-2xs">
                                    <i class="fa-solid fa-flask"></i> Lab Manager
                                </span>
                            <?php endif; ?>

                            <div>
                                <div class="flex items-center gap-3 pb-4 border-b border-white/50 pr-20">
                                    <div class="teacher-avatar">
                                        <?php if (!empty($imageSrc)): ?>
                                            <img src="<?php echo $imageSrcHtml; ?>" alt="<?php echo $teacherNameHtml; ?>" onerror="this.onerror=null; this.parentNode.textContent='<?php echo $initials; ?>';">
                                        <?php else: ?>
                                            <?php echo $initials; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-extrabold text-slate-900 truncate"><?php echo $teacherNameHtml; ?></h3>
                                        <span class="text-xs text-slate-600 font-medium block truncate">@<?php echo $teacherUsernameHtml; ?></span>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <h4 class="text-[11px] font-extrabold text-slate-600 uppercase tracking-wider mb-2">Assigned Permissions</h4>
                                    <div class="flex flex-wrap gap-1.5 min-h-[34px] items-center">
                                        <?php if (empty($assignedPerms)): ?>
                                            <span class="text-xs text-slate-500 italic">No special permissions</span>
                                        <?php else: ?>
                                            <?php foreach ($assignedPerms as $permKey): ?>
                                                <?php if (isset($availablePermissions[$permKey])):
                                                    $pConfig = $availablePermissions[$permKey];
                                                ?>
                                                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full border <?php echo htmlspecialchars($pConfig['badge'], ENT_QUOTES, 'UTF-8'); ?> inline-flex items-center gap-1">
                                                        <i class="fa-solid <?php echo htmlspecialchars($pConfig['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                                        <?php echo htmlspecialchars($pConfig['label'], ENT_QUOTES, 'UTF-8'); ?>
                                                    </span>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 pt-3 border-t border-white/50 flex items-center justify-between gap-2">
                                <span class="text-[11px] text-slate-600 font-mono font-bold">ID: #<?php echo $tId; ?></span>
                                <button type="button" onclick="openPermissionModal(<?php echo $tId; ?>, <?php echo $teacherNameJs; ?>, <?php echo $assignedPermsJson; ?>)" class="text-xs font-bold text-sky-700 hover:text-sky-900 flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/60 hover:bg-white/85 border border-white/80 transition cursor-pointer">
                                    <i class="fa-solid fa-sliders"></i> Edit Permissions
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-4 mt-6 border-t border-white/45 flex justify-between items-center text-[11px] font-medium text-slate-600">
                    <span>KIVUHILLS ACADEMY · Role &amp; Access System</span>
                    <span class="font-bold text-slate-800"><?php echo $totalAssignedTeachers; ?> / <?php echo $totalTeachers; ?> Teachers Assigned</span>
                </div>
            </div>

        </main>
    </div>

    <!-- Edit Permissions Modal -->
    <div id="permissionModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="flex justify-between items-center px-5 py-4 bg-slate-900 text-white">
                <h3 class="text-sm font-bold flex items-center gap-2">
                    <i class="fa-solid fa-user-gear text-sky-400"></i> Edit Permissions
                </h3>
                <button type="button" onclick="closePermissionModal()" class="text-slate-400 hover:text-white text-lg cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST" action="teacher_permissions.php" class="p-5 space-y-4">
                <input type="hidden" name="action" value="update_permissions">
                <input type="hidden" name="teacher_id" id="modalTeacherId">

                <div>
                    <span class="text-[11px] text-slate-500 uppercase tracking-wider font-bold">Teacher</span>
                    <h4 id="modalTeacherName" class="text-base font-extrabold text-slate-900 mt-0.5"></h4>
                </div>

                <div class="space-y-2 pt-1">
                    <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider">Select Roles</label>

                    <?php foreach ($availablePermissions as $key => $perm): ?>
                        <label class="flex items-center justify-between p-3 rounded-xl border border-slate-200 bg-white/80 hover:bg-white cursor-pointer transition">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid <?php echo htmlspecialchars($perm['icon'], ENT_QUOTES, 'UTF-8'); ?> text-sky-700"></i>
                                <span class="text-xs sm:text-sm font-semibold text-slate-800"><?php echo htmlspecialchars($perm['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </div>
                            <input type="checkbox" name="permissions[]" value="<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" id="perm_<?php echo htmlspecialchars($key, ENT_QUOTES, 'UTF-8'); ?>" class="w-4 h-4 text-sky-600 rounded border-slate-300 focus:ring-sky-500">
                        </label>
                    <?php endforeach; ?>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closePermissionModal()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-check"></i> Save Changes
                    </button>
                </div>
            </form>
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
        function filterTeachers() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const cards = document.querySelectorAll('.teacher-card');
            cards.forEach(card => {
                const name = (card.getAttribute('data-name') || '').toLowerCase();
                card.style.display = name.includes(query) ? 'flex' : 'none';
            });
        }

        function openPermissionModal(id, name, currentPerms) {
            document.getElementById('modalTeacherId').value = id;
            document.getElementById('modalTeacherName').innerText = name;

            document.querySelectorAll('#permissionModal input[type="checkbox"]').forEach(cb => {
                cb.checked = false;
            });

            if (Array.isArray(currentPerms)) {
                currentPerms.forEach(pKey => {
                    const cb = document.getElementById('perm_' + pKey);
                    if (cb) cb.checked = true;
                });
            }

            document.getElementById('permissionModal').style.display = 'flex';
        }

        function closePermissionModal() {
            document.getElementById('permissionModal').style.display = 'none';
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closePermissionModal();
            }
        });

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
            checkChatNotifications();
            setInterval(checkChatNotifications, 5000);
        });
    </script>
</body>
</html>
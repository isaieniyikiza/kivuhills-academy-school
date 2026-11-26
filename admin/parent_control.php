<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../db.php';

// Fallback user display name if not set in session
$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name'], ENT_QUOTES, 'UTF-8') : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);

$message = '';
$messageType = '';

/*
|--------------------------------------------------------------------------
| DELETE PARENT ACCOUNT
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete_parent']) && is_numeric($_GET['delete_parent'])) {
    $parentId = (int) $_GET['delete_parent'];
    try {
        $stmt = $pdo->prepare("DELETE FROM parents WHERE id = ?");
        if ($stmt->execute([$parentId]) && $stmt->rowCount() > 0) {
            header("Location: parent_control.php?msg=parent_deleted");
            exit();
        } else {
            header("Location: parent_control.php?msg=delete_failed");
            exit();
        }
    } catch (PDOException $e) {
        header("Location: parent_control.php?msg=delete_failed");
        exit();
    }
}

/*
|--------------------------------------------------------------------------
| CREATE PARENT ACCOUNT
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $student_id = (int) ($_POST['student_id'] ?? 0);

    if ($username === '' || $password === '' || $student_id <= 0) {
        $message = 'Please enter username, password and select a student.';
        $messageType = 'error';
    } else {
        try {
            $check = $pdo->prepare("SELECT id FROM parents WHERE username = ? LIMIT 1");
            $check->execute([$username]);

            if ($check->fetch()) {
                $message = 'This username already exists.';
                $messageType = 'error';
            } else {
                $studentCheck = $pdo->prepare("SELECT id FROM students WHERE id = ? LIMIT 1");
                $studentCheck->execute([$student_id]);

                if (!$studentCheck->fetch()) {
                    $message = 'Selected student was not found.';
                    $messageType = 'error';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                    $insert = $pdo->prepare("
                        INSERT INTO parents (username, password, student_id, status)
                        VALUES (?, ?, ?, 'active')
                    ");
                    $insert->execute([$username, $passwordHash, $student_id]);

                    $message = 'Parent account created successfully.';
                    $messageType = 'success';
                }
            }
        } catch (PDOException $e) {
            $message = 'Database error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Handle feedback messages from GET
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'parent_deleted':
            $message = 'Parent account deleted successfully.';
            $messageType = 'success';
            break;
        case 'delete_failed':
            $message = 'Failed to delete parent account. Please try again.';
            $messageType = 'error';
            break;
    }
}

/*
|--------------------------------------------------------------------------
| GET STUDENTS & PARENTS (WITH PHOTO FETCHING)
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT s.id, s.student_name, s.student_code, s.photo, c.class_name
    FROM students s
    LEFT JOIN classes c ON c.id = s.class_id
    ORDER BY s.student_name ASC
");
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$parentStmt = $pdo->query("
    SELECT
        p.id,
        p.username,
        p.status,
        p.created_at,
        s.student_name,
        s.student_code,
        s.photo AS student_photo,
        c.class_name
    FROM parents p
    LEFT JOIN students s ON s.id = p.student_id
    LEFT JOIN classes c ON c.id = s.class_id
    ORDER BY p.id DESC
");
$parents = $parentStmt->fetchAll(PDO::FETCH_ASSOC);

$totalParents = count($parents);
$activeParents = count(array_filter($parents, fn($p) => ($p['status'] ?? '') === 'active'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Account Management — KIVUHILLS ACADEMY</title>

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

        .parent-card {
            background: rgba(255, 255, 255, 0.38);
            border: 1px solid rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(16px);
            border-radius: 20px;
            padding: 18px;
            transition: all 0.22s ease;
        }

        .parent-card:hover {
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
    <?php if ($message !== ''): ?>
        <div id="toastNotification" role="status" aria-live="polite" class="fixed top-5 right-5 z-[100000] px-4 py-3 rounded-2xl shadow-xl text-white text-xs sm:text-sm font-semibold flex items-center gap-2.5 transition-all <?php echo $messageType === 'success' ? 'bg-emerald-600' : 'bg-rose-600'; ?>">
            <i class="fa-solid <?php echo $messageType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
            <span><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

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
                    <h1>Parent Account Management</h1>
                    <p>Manage parent portal credentials and linked student profiles</p>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <button type="button" onclick="openParentModal()" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-4 py-2.5 rounded-xl transition flex items-center gap-2 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>Create Parent Account</span>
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
                            <div class="box-title">Parent Directory</div>
                            <div class="box-subtitle">Switch between list and grid view or create a new linked parent account</div>
                        </div>

                        <div class="bg-white/55 p-1 rounded-xl border border-white/70 flex items-center gap-1">
                            <button type="button" id="btnListView" onclick="switchView('list')" class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition bg-sky-600 text-white shadow-2xs cursor-pointer">
                                <i class="fa-solid fa-list"></i>
                                <span class="hidden sm:inline">List</span>
                            </button>
                            <button type="button" id="btnGridView" onclick="switchView('grid')" class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 transition text-slate-700 hover:bg-white/60 cursor-pointer">
                                <i class="fa-solid fa-border-all"></i>
                                <span class="hidden sm:inline">Grid</span>
                            </button>
                        </div>
                    </div>

                    <!-- List View Table -->
                    <div id="listViewContainer" class="mt-5 glass-table-wrap">
                        <table class="w-full text-left text-sm min-w-[760px]">
                            <thead class="bg-white/45 border-b border-white/60 text-slate-700 text-[11px] font-extrabold uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3">#ID</th>
                                    <th class="px-4 py-3">Parent Username</th>
                                    <th class="px-4 py-3">Assigned Student</th>
                                    <th class="px-4 py-3">Student Code</th>
                                    <th class="px-4 py-3">Class</th>
                                    <th class="px-4 py-3">Created</th>
                                    <th class="px-4 py-3 text-center">Status</th>
                                    <th class="px-4 py-3 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/40 text-xs text-slate-800">
                                <?php if (count($parents) > 0): ?>
                                    <?php foreach ($parents as $parent):
                                        $pId = (int) $parent['id'];
                                        $usernameRaw = (string) $parent['username'];
                                        $usernameHtml = htmlspecialchars($usernameRaw, ENT_QUOTES, 'UTF-8');
                                        $usernameJs = htmlspecialchars(json_encode($usernameRaw), ENT_QUOTES, 'UTF-8');
                                        $studentNameRaw = (string) ($parent['student_name'] ?? 'No Student');
                                        $studentNameHtml = htmlspecialchars($studentNameRaw, ENT_QUOTES, 'UTF-8');
                                        $studentInitial = htmlspecialchars(strtoupper(substr($studentNameRaw !== '' ? $studentNameRaw : 'S', 0, 1)), ENT_QUOTES, 'UTF-8');
                                        $fallbackAvatar = htmlspecialchars('https://ui-avatars.com/api/?name=' . urlencode($studentNameRaw) . '&background=0284c7&color=fff', ENT_QUOTES, 'UTF-8');
                                        $photoPath = !empty($parent['student_photo']) ? '/nyacyina/admin/' . ltrim((string) $parent['student_photo'], '/') : null;
                                        $statusVal = (string) ($parent['status'] ?? 'inactive');
                                    ?>
                                        <tr class="hover:bg-white/40 transition">
                                            <td class="px-4 py-3 font-mono font-bold text-slate-600">#<?php echo $pId; ?></td>
                                            <td class="px-4 py-3 font-bold text-slate-900">
                                                <i class="fa-solid fa-user-shield text-sky-700 mr-1.5"></i>
                                                <?php echo $usernameHtml; ?>
                                            </td>
                                            <td class="px-4 py-3">
                                                <div class="flex items-center gap-2.5">
                                                    <?php if ($photoPath): ?>
                                                        <img src="<?php echo htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8'); ?>" alt="Student Photo" class="w-8 h-8 rounded-full object-cover border border-white/80 shadow-2xs shrink-0" onerror="this.onerror=null; this.src='<?php echo $fallbackAvatar; ?>';">
                                                    <?php else: ?>
                                                        <div class="w-8 h-8 rounded-full bg-sky-500/15 text-sky-800 border border-sky-500/20 font-extrabold text-xs flex items-center justify-center shrink-0">
                                                            <?php echo $studentInitial; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <span class="font-bold text-slate-900"><?php echo $studentNameHtml; ?></span>
                                                </div>
                                            </td>
                                            <td class="px-4 py-3 font-mono text-slate-700"><?php echo htmlspecialchars((string) ($parent['student_code'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="px-4 py-3 font-medium text-slate-700"><?php echo htmlspecialchars((string) ($parent['class_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="px-4 py-3 text-slate-600"><?php echo htmlspecialchars((string) ($parent['created_at'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="px-4 py-3 text-center">
                                                <?php if ($statusVal === 'active'): ?>
                                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-extrabold">Active</span>
                                                <?php else: ?>
                                                    <span class="px-2.5 py-1 rounded-full bg-white/70 text-slate-600 border border-white/80 text-[11px] font-extrabold">Inactive</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <button type="button" onclick="confirmDelete(<?php echo $pId; ?>, <?php echo $usernameJs; ?>)" title="Delete Parent Account"
                                                        class="text-rose-600 hover:text-rose-800 transition text-sm p-1.5 rounded-xl hover:bg-rose-50/80 cursor-pointer">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="px-4 py-8 text-center text-slate-600 text-xs font-semibold">No parent accounts created yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Grid View -->
                    <div id="gridViewContainer" class="hidden mt-5 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                        <?php if (count($parents) > 0): ?>
                            <?php foreach ($parents as $parent):
                                $pId = (int) $parent['id'];
                                $usernameRaw = (string) $parent['username'];
                                $usernameHtml = htmlspecialchars($usernameRaw, ENT_QUOTES, 'UTF-8');
                                $usernameJs = htmlspecialchars(json_encode($usernameRaw), ENT_QUOTES, 'UTF-8');
                                $studentNameRaw = (string) ($parent['student_name'] ?? 'No Student Assigned');
                                $studentNameHtml = htmlspecialchars($studentNameRaw, ENT_QUOTES, 'UTF-8');
                                $studentInitial = htmlspecialchars(strtoupper(substr($studentNameRaw !== '' ? $studentNameRaw : 'S', 0, 1)), ENT_QUOTES, 'UTF-8');
                                $fallbackAvatar = htmlspecialchars('https://ui-avatars.com/api/?name=' . urlencode($studentNameRaw) . '&background=0284c7&color=fff', ENT_QUOTES, 'UTF-8');
                                $photoPath = !empty($parent['student_photo']) ? '/nyacyina/admin/' . ltrim((string) $parent['student_photo'], '/') : null;
                                $statusVal = (string) ($parent['status'] ?? 'inactive');
                            ?>
                                <div class="parent-card flex flex-col justify-between relative">
                                    <div>
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-2 mb-1.5">
                                                    <span class="text-xs font-bold text-slate-500">#<?php echo $pId; ?></span>
                                                    <?php if ($statusVal === 'active'): ?>
                                                        <span class="bg-emerald-100 text-emerald-700 border border-emerald-200 text-[10px] font-extrabold px-2 py-0.5 rounded-full">Active</span>
                                                    <?php else: ?>
                                                        <span class="bg-white/75 text-slate-600 border border-white/80 text-[10px] font-extrabold px-2 py-0.5 rounded-full">Inactive</span>
                                                    <?php endif; ?>
                                                </div>
                                                <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2 truncate">
                                                    <i class="fa-solid fa-user-shield text-sky-700 text-xs shrink-0"></i>
                                                    <span class="truncate"><?php echo $usernameHtml; ?></span>
                                                </h3>
                                            </div>
                                            <button type="button" onclick="confirmDelete(<?php echo $pId; ?>, <?php echo $usernameJs; ?>)" title="Delete Parent Account"
                                                    class="text-rose-600 hover:text-rose-800 transition text-sm p-1.5 rounded-xl hover:bg-rose-50/80 shrink-0 cursor-pointer">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </div>

                                        <div class="pt-3 mt-3 border-t border-white/50 flex items-center gap-3">
                                            <?php if ($photoPath): ?>
                                                <img src="<?php echo htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8'); ?>" alt="Student Photo" class="w-11 h-11 rounded-full object-cover border border-white/85 shadow-2xs shrink-0" onerror="this.onerror=null; this.src='<?php echo $fallbackAvatar; ?>';">
                                            <?php else: ?>
                                                <div class="w-11 h-11 rounded-full bg-sky-500/15 text-sky-800 border border-sky-500/20 font-extrabold flex items-center justify-center text-xs shrink-0">
                                                    <?php echo $studentInitial; ?>
                                                </div>
                                            <?php endif; ?>

                                            <div class="min-w-0">
                                                <p class="text-xs font-extrabold text-slate-900 truncate"><?php echo $studentNameHtml; ?></p>
                                                <p class="text-[11px] text-slate-600 truncate">
                                                    Code: <span class="font-mono font-semibold text-slate-800"><?php echo htmlspecialchars((string) ($parent['student_code'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?></span>
                                                </p>
                                                <p class="text-[11px] text-slate-600 truncate">
                                                    Class: <?php echo htmlspecialchars((string) ($parent['class_name'] ?? 'N/A'), ENT_QUOTES, 'UTF-8'); ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="pt-2.5 mt-3 border-t border-white/40 flex items-center justify-between text-[11px] font-semibold text-slate-600">
                                        <span class="flex items-center gap-1"><i class="fa-regular fa-calendar"></i> <?php echo htmlspecialchars((string) ($parent['created_at'] ?? '—'), ENT_QUOTES, 'UTF-8'); ?></span>
                                        <i class="fa-solid fa-people-roof text-sky-700"></i>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-span-full py-10 text-center text-slate-600 text-xs font-semibold">No parent accounts created yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-4 mt-6 border-t border-white/45 flex justify-between items-center text-[11px] font-medium text-slate-600">
                    <span>KIVUHILLS ACADEMY · Parent Portal</span>
                    <span class="font-bold text-slate-800"><?php echo $activeParents; ?> Active / <?php echo $totalParents; ?> Total Accounts</span>
                </div>
            </div>

        </main>
    </div>

    <!-- Create Parent Modal -->
    <div id="parentModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="flex justify-between items-center px-5 py-4 bg-slate-900 text-white">
                <h3 class="text-sm font-bold flex items-center gap-2">
                    <i class="fa-solid fa-user-plus text-sky-400"></i> Create Parent Account
                </h3>
                <button type="button" onclick="closeParentModal()" class="text-slate-400 hover:text-white text-lg cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST" class="p-5 space-y-4">
                <div>
                    <label for="parent_username" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Username *</label>
                    <input type="text" id="parent_username" name="username" required placeholder="Enter parent username" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div>
                    <label for="parent_password" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Password *</label>
                    <input type="password" id="parent_password" name="password" required placeholder="Enter password" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div>
                    <label for="parent_student_id" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Select Student *</label>
                    <select id="parent_student_id" name="student_id" required class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                        <option value="">-- Select Student --</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo (int) $student['id']; ?>">
                                <?php echo htmlspecialchars((string) $student['student_name'], ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars((string) ($student['student_code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                                <?php if (!empty($student['class_name'])): ?> (<?php echo htmlspecialchars((string) $student['class_name'], ENT_QUOTES, 'UTF-8'); ?>) <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeParentModal()" class="bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold px-4 py-2.5 rounded-xl transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-5 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-user-plus"></i> Save Parent
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="bg-slate-900 px-5 py-4 flex justify-between items-center text-white">
                <h3 class="font-bold text-sm text-rose-400 flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i> Confirm Delete
                </h3>
                <button type="button" onclick="closeDeleteModal()" class="text-slate-400 hover:text-white text-lg cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-5 space-y-4">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 bg-rose-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-trash-can text-rose-600"></i>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-slate-900" id="deleteMessage">Are you sure you want to delete this parent account?</p>
                        <p class="text-xs text-slate-500 mt-1">This action cannot be undone.</p>
                    </div>
                </div>
                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeDeleteModal()" class="px-4 py-2.5 bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                        Cancel
                    </button>
                    <a href="#" id="confirmDeleteLink" class="px-4 py-2.5 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-2 shadow-sm">
                        <i class="fa-solid fa-check"></i> Confirm Delete
                    </a>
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

        function openParentModal() {
            document.getElementById('parentModal').style.display = 'flex';
        }

        function closeParentModal() {
            document.getElementById('parentModal').style.display = 'none';
        }

        function openDeleteModal(message, deleteUrl) {
            document.getElementById('deleteMessage').textContent = message;
            document.getElementById('confirmDeleteLink').href = deleteUrl;
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeParentModal();
                closeDeleteModal();
            }
        });

        function confirmDelete(parentId, username) {
            const message = `Are you sure you want to delete the parent account "${username}"?`;
            const url = `?delete_parent=${parentId}`;
            openDeleteModal(message, url);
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
            const toast = document.getElementById('toastNotification');
            if (toast) {
                setTimeout(() => {
                    toast.classList.add('hidden');
                }, 3500);
            }

            checkChatNotifications();
            setInterval(checkChatNotifications, 5000);
        });
    </script>
</body>
</html>
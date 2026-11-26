<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name'], ENT_QUOTES, 'UTF-8') : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);

include "../db.php";

$message = "";
$messageType = "";

// --- Handle DELETE actions (GET) ---
if (isset($_GET['delete_category']) && is_numeric($_GET['delete_category'])) {
    $catId = intval($_GET['delete_category']);
    $stmt = $pdo->prepare("DELETE FROM discipline_row WHERE law_category_id = ?");
    $stmt->execute([$catId]);
    $stmt = $pdo->prepare("DELETE FROM law_category WHERE id = ?");
    if ($stmt->execute([$catId])) {
        header("Location: discipline.php?msg=category_deleted");
        exit();
    } else {
        header("Location: discipline.php?msg=delete_failed");
        exit();
    }
}

if (isset($_GET['delete_law']) && is_numeric($_GET['delete_law'])) {
    $lawId = intval($_GET['delete_law']);
    $stmt = $pdo->prepare("DELETE FROM discipline_row WHERE id = ?");
    if ($stmt->execute([$lawId])) {
        header("Location: discipline.php?msg=law_deleted");
        exit();
    } else {
        header("Location: discipline.php?msg=delete_failed");
        exit();
    }
}

// --- Handle POST (Insert) actions with redirect ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add_category') {
        $category_name = trim($_POST['category_name'] ?? '');
        if (!empty($category_name)) {
            $stmt = $pdo->prepare("INSERT INTO law_category (row_category) VALUES (?)");
            if ($stmt->execute([$category_name])) {
                header("Location: discipline.php?msg=category_added");
                exit();
            }
        }
        header("Location: discipline.php?msg=add_failed");
        exit();
    }

    if (isset($_POST['action']) && $_POST['action'] === 'add_law') {
        $category_id = intval($_POST['category_id'] ?? 0);
        $law_name    = trim($_POST['law_name'] ?? '');
        $marks       = intval($_POST['discipline_marks'] ?? 0);

        if ($category_id > 0 && !empty($law_name) && $marks > 0) {
            $stmt = $pdo->prepare("INSERT INTO discipline_row (law_category_id, discipline_row, discipline_marks) VALUES (?, ?, ?)");
            if ($stmt->execute([$category_id, $law_name, $marks])) {
                header("Location: discipline.php?msg=law_added");
                exit();
            }
        }
        header("Location: discipline.php?msg=add_failed");
        exit();
    }
}

// --- Display feedback from GET parameter ---
if (isset($_GET['msg'])) {
    switch ($_GET['msg']) {
        case 'category_added':
            $message = "Category created successfully!";
            $messageType = "bg-emerald-600";
            break;
        case 'law_added':
            $message = "Discipline rule added successfully!";
            $messageType = "bg-emerald-600";
            break;
        case 'category_deleted':
            $message = "Category and its laws deleted successfully!";
            $messageType = "bg-rose-600";
            break;
        case 'law_deleted':
            $message = "Discipline rule deleted successfully!";
            $messageType = "bg-rose-600";
            break;
        case 'delete_failed':
            $message = "Deletion failed. Please try again.";
            $messageType = "bg-amber-600";
            break;
        case 'add_failed':
            $message = "Failed to add. Please check your input.";
            $messageType = "bg-amber-600";
            break;
        default:
            $message = "";
    }
}

// Fetch Categories with rule count
$categories = $pdo->query("
    SELECT c.*, COUNT(d.id) as total_rules
    FROM law_category c
    LEFT JOIN discipline_row d ON c.id = d.law_category_id
    GROUP BY c.id
    ORDER BY c.id DESC
")->fetchAll();

// Fetch All Laws/Rules
$laws_query = "
    SELECT
        d.id,
        d.law_category_id,
        d.discipline_row,
        d.discipline_marks,
        d.created_at,
        c.row_category
    FROM discipline_row d
    JOIN law_category c ON d.law_category_id = c.id
    ORDER BY d.id DESC
";
$laws = $pdo->query($laws_query)->fetchAll();

$totalCategories = count($categories);
$totalLaws = count($laws);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Discipline Management — KIVUHILLS ACADEMY</title>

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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .stat-card {
            position: relative;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.25);
            border: 1px solid rgba(255, 255, 255, 0.45);
            backdrop-filter: blur(20px);
            border-radius: 22px;
            padding: 20px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: transform 0.25s ease, background 0.25s ease;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            width: 110px;
            height: 110px;
            right: -34px;
            top: -50px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.34);
            pointer-events: none;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.35);
        }

        .stat-info span {
            position: relative;
            z-index: 1;
            font-size: 11px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-info h2 {
            position: relative;
            z-index: 1;
            font-size: 28px;
            font-weight: 800;
            color: #0f172a;
            margin-top: 4px;
            line-height: 1.1;
        }

        .stat-icon {
            position: relative;
            z-index: 1;
            width: 48px;
            height: 48px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.45);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #0284c7;
            flex-shrink: 0;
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

        .category-card {
            background: rgba(255, 255, 255, 0.38);
            border: 1px solid rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(16px);
            border-radius: 20px;
            padding: 16px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .category-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.56);
        }

        .category-card.active {
            background: rgba(255, 255, 255, 0.72);
            border-color: #0284c7;
            box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.22);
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

        @media (max-width: 1050px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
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

            .stats-grid {
                grid-template-columns: 1fr;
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
                    <h1>Discipline Management</h1>
                    <p>Manage school conduct rules and the separate 40-mark student conduct score</p>
                </div>

                <div class="flex items-center gap-2.5 shrink-0">
                    <button type="button" onclick="openModal('categoryModal')" class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold px-3.5 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-folder-plus"></i> <span class="hidden sm:inline">New Category</span>
                    </button>
                    <button type="button" onclick="openModal('lawModal')" class="bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-3.5 py-2.5 rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-plus"></i> <span class="hidden sm:inline">New Law</span>
                    </button>
                    <div class="notif-btn" onclick="openChatAndResetBadge()" title="Notifications">
                        <i class="fa-regular fa-bell"></i>
                        <span id="unreadBadge" class="notif-badge" style="display:none;">0</span>
                    </div>
                </div>
            </div>

            <!-- System Feedback Notification -->
            <?php if (!empty($message)): ?>
                <div class="px-4 py-3 rounded-2xl text-white text-xs sm:text-sm font-semibold flex items-center gap-2.5 <?php echo htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8'); ?> shadow-md">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            <?php endif; ?>

            <div class="rounded-2xl border border-sky-100/80 bg-gradient-to-r from-white/75 via-sky-50/75 to-white/55 px-4 py-3.5 shadow-sm">
                <div class="flex items-start gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-800">
                        <i class="fa-solid fa-shield-heart"></i>
                    </div>
                    <div>
                        <h2 class="text-xs font-extrabold text-slate-900">Conduct points are separate from academic marks</h2>
                        <p class="mt-1 text-[11px] leading-relaxed text-slate-600">Each student starts with 40 conduct marks. Teachers may apply these rule deductions in their dashboard; academic assessment scores are not changed, and parents can see the recorded updates in their portal.</p>
                    </div>
                </div>
            </div>

            <!-- STATS GRID -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <span>Total Categories</span>
                        <h2><?php echo (int) $totalCategories; ?></h2>
                    </div>
                    <div class="stat-icon">
                        <i class="fa-solid fa-tags"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <span>Discipline Rules</span>
                        <h2><?php echo (int) $totalLaws; ?></h2>
                    </div>
                    <div class="stat-icon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <span>Starting Conduct Score</span>
                        <h2>40</h2>
                    </div>
                    <div class="stat-icon">
                        <i class="fa-solid fa-star"></i>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-info">
                        <span>Rule Setup</span>
                        <h2><?php echo $totalLaws > 0 ? 'Ready' : 'Add rules'; ?></h2>
                    </div>
                    <div class="stat-icon">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                </div>
            </div>

            <!-- CATEGORIES & RULES WORKSPACE -->
            <div class="glass-box flex-1 gap-5">
                <div>
                    <div class="box-header">
                        <div>
                            <div class="box-title">Law Categories &amp; Rules Registry</div>
                            <div class="box-subtitle">Click a category to filter; click a rule to view full details</div>
                        </div>

                        <div class="flex items-center gap-2.5 w-full sm:w-auto">
                            <div class="relative flex-1 sm:w-64">
                                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-500 text-xs"></i>
                                <input type="text" id="searchInput" onkeyup="filterData()" placeholder="Search laws or categories..." class="w-full bg-white/70 border border-white/80 text-slate-800 rounded-xl pl-8 pr-3 py-2 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:bg-white/90 transition">
                            </div>
                            <button type="button" onclick="filterByCategory('all', 'All Law Categories')" class="bg-white/60 hover:bg-white/85 border border-white/80 text-slate-800 text-xs font-bold px-3 py-2 rounded-xl transition shrink-0 cursor-pointer">
                                Show All
                            </button>
                        </div>
                    </div>

                    <!-- Category Grid -->
                    <div class="mt-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3.5" id="categoryGrid">
                            <div onclick="filterByCategory('all', 'All Law Categories')" class="category-card active" data-category-id="all">
                                <div class="flex items-center justify-between mb-1 gap-2">
                                    <span class="text-sm font-extrabold text-slate-900">All</span>
                                    <span class="text-[11px] bg-sky-500/15 text-sky-800 border border-sky-500/20 font-bold px-2.5 py-0.5 rounded-full"><?php echo (int) $totalLaws; ?> laws</span>
                                </div>
                                <p class="text-[11px] text-slate-600 font-medium">View all discipline rules</p>
                            </div>

                            <?php foreach ($categories as $cat): ?>
                                <?php
                                    $catId = (int) $cat['id'];
                                    $catNameRaw = (string) $cat['row_category'];
                                    $catNameHtml = htmlspecialchars($catNameRaw, ENT_QUOTES, 'UTF-8');
                                    $catNameAttr = htmlspecialchars(strtolower($catNameRaw), ENT_QUOTES, 'UTF-8');
                                    $catNameJs = htmlspecialchars(json_encode($catNameRaw), ENT_QUOTES, 'UTF-8');
                                    $createdDate = !empty($cat['created_at']) ? date('Y-m-d', strtotime($cat['created_at'])) : '—';
                                ?>
                                <div class="category-card relative" data-category-id="<?php echo $catId; ?>" data-category-name="<?php echo $catNameAttr; ?>">
                                    <div onclick="filterByCategory('<?php echo $catId; ?>', <?php echo $catNameJs; ?>)" class="pr-7">
                                        <div class="flex items-center justify-between mb-1 gap-2">
                                            <span class="text-sm font-extrabold text-slate-900 truncate"><?php echo $catNameHtml; ?></span>
                                            <span class="text-[11px] bg-white/75 text-slate-700 border border-white/80 px-2 py-0.5 rounded-full font-bold shrink-0"><?php echo (int) $cat['total_rules']; ?> laws</span>
                                        </div>
                                        <span class="text-[11px] text-slate-600 font-medium">Created: <?php echo htmlspecialchars($createdDate, ENT_QUOTES, 'UTF-8'); ?></span>
                                    </div>
                                    <button type="button" onclick="event.stopPropagation(); confirmDelete('category', <?php echo $catId; ?>, <?php echo $catNameJs; ?>)" class="absolute top-2.5 right-2.5 text-slate-500 hover:text-rose-600 transition text-xs bg-white/80 rounded-full w-6 h-6 flex items-center justify-center border border-white/80 cursor-pointer" title="Delete category">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Laws Table -->
                    <div class="mt-6">
                        <div class="flex justify-between items-center mb-2.5 px-1">
                            <h3 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider" id="activeCategoryTitle">All Law Rules</h3>
                            <span class="text-xs font-bold text-slate-600" id="ruleCountDisplay"><?php echo count($laws); ?> entries</span>
                        </div>

                        <div class="glass-table-wrap">
                            <table class="w-full text-left border-collapse min-w-[700px]" id="lawsTable">
                                <thead class="bg-white/45 border-b border-white/60 text-[11px] font-extrabold text-slate-700 uppercase tracking-wider">
                                    <tr>
                                        <th class="py-3.5 px-4 sm:px-5">ID</th>
                                        <th class="py-3.5 px-4 sm:px-5">Category</th>
                                        <th class="py-3.5 px-4 sm:px-5">Offense / Rule</th>
                                        <th class="py-3.5 px-4 sm:px-5">Conduct points</th>
                                        <th class="py-3.5 px-4 sm:px-5 text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/40 text-xs text-slate-800">
                                    <?php if (count($laws) > 0): ?>
                                        <?php foreach ($laws as $law): ?>
                                            <?php
                                                $lawId = (int) $law['id'];
                                                $lawCatId = (int) $law['law_category_id'];
                                                $lawCatRaw = (string) $law['row_category'];
                                                $lawTextRaw = (string) $law['discipline_row'];
                                                $lawMarksRaw = (string) $law['discipline_marks'];
                                                $lawDateRaw = (string) ($law['created_at'] ?? '');
                                                $searchBlob = htmlspecialchars(strtolower($lawCatRaw . ' ' . $lawTextRaw), ENT_QUOTES, 'UTF-8');
                                                $lawCatJs = htmlspecialchars(json_encode($lawCatRaw), ENT_QUOTES, 'UTF-8');
                                                $lawTextJs = htmlspecialchars(json_encode($lawTextRaw), ENT_QUOTES, 'UTF-8');
                                                $lawMarksJs = htmlspecialchars(json_encode($lawMarksRaw), ENT_QUOTES, 'UTF-8');
                                                $lawDateJs = htmlspecialchars(json_encode($lawDateRaw), ENT_QUOTES, 'UTF-8');
                                            ?>
                                            <tr class="law-row hover:bg-white/40 transition-colors"
                                                data-category-id="<?php echo $lawCatId; ?>"
                                                data-search-text="<?php echo $searchBlob; ?>">

                                                <td class="py-3.5 px-4 sm:px-5 font-mono font-bold text-slate-600">#<?php echo $lawId; ?></td>
                                                <td class="py-3.5 px-4 sm:px-5">
                                                    <span class="bg-sky-500/15 text-sky-800 border border-sky-500/20 px-2.5 py-1 rounded-lg font-bold text-[11px]">
                                                        <?php echo htmlspecialchars($lawCatRaw, ENT_QUOTES, 'UTF-8'); ?>
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-4 sm:px-5 font-bold text-slate-900 max-w-xs truncate cursor-pointer" onclick="showLawDetail(<?php echo $lawId; ?>, <?php echo $lawCatJs; ?>, <?php echo $lawTextJs; ?>, <?php echo $lawMarksJs; ?>, <?php echo $lawDateJs; ?>)">
                                                    <?php echo htmlspecialchars($lawTextRaw, ENT_QUOTES, 'UTF-8'); ?>
                                                </td>
                                                <td class="py-3.5 px-4 sm:px-5">
                                                    <span class="bg-rose-100 text-rose-700 border border-rose-200 font-extrabold px-2.5 py-1 rounded-full text-[11px] inline-flex items-center gap-1">
                                                        <i class="fa-solid fa-minus text-[9px]"></i> <?php echo htmlspecialchars($lawMarksRaw, ENT_QUOTES, 'UTF-8'); ?>
                                                    </span>
                                                </td>
                                                <td class="py-3.5 px-4 sm:px-5">
                                                    <div class="flex items-center justify-center gap-2">
                                                        <button type="button" onclick="showLawDetail(<?php echo $lawId; ?>, <?php echo $lawCatJs; ?>, <?php echo $lawTextJs; ?>, <?php echo $lawMarksJs; ?>, <?php echo $lawDateJs; ?>)" class="bg-white/65 hover:bg-white/90 border border-white/80 text-slate-800 text-[11px] font-bold px-2.5 py-1.5 rounded-xl transition flex items-center gap-1 cursor-pointer" title="View details">
                                                            <i class="fa-solid fa-eye text-sky-700"></i>
                                                        </button>
                                                        <button type="button" onclick="confirmDelete('law', <?php echo $lawId; ?>, <?php echo $lawTextJs; ?>)" class="text-rose-600 hover:text-rose-800 transition text-sm p-1.5 rounded-xl hover:bg-rose-50/80 cursor-pointer" title="Delete rule">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr id="noDataRow">
                                            <td colspan="5" class="py-12 text-center text-slate-600 text-xs font-semibold">
                                                <i class="fa-solid fa-scale-unbalanced text-3xl block mb-2 text-slate-500"></i>
                                                No discipline laws found.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="pt-4 mt-4 border-t border-white/45 flex justify-between items-center text-[11px] font-medium text-slate-600">
                    <span>KIVUHILLS ACADEMY · Discipline System</span>
                    <span><?php echo (int) $totalCategories; ?> Categories · <?php echo (int) $totalLaws; ?> Rules</span>
                </div>
            </div>

        </main>
    </div>

    <!-- Modal: Add Category -->
    <div id="categoryModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="bg-slate-900 px-5 py-4 flex justify-between items-center text-white">
                <h3 class="font-bold text-sm flex items-center gap-2">
                    <i class="fa-solid fa-folder-plus text-sky-400"></i> Create Category
                </h3>
                <button type="button" onclick="closeModal('categoryModal')" class="text-slate-400 hover:text-white transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" class="p-5 space-y-4">
                <input type="hidden" name="action" value="add_category">
                <div>
                    <label for="category_name_input" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Category Name *</label>
                    <input type="text" id="category_name_input" name="category_name" required placeholder="e.g. Attendance, Behavioral" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeModal('categoryModal')" class="px-4 py-2.5 bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2.5 bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-2 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-check"></i> Save
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add Law -->
    <div id="lawModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="bg-slate-900 px-5 py-4 flex justify-between items-center text-white">
                <h3 class="font-bold text-sm flex items-center gap-2">
                    <i class="fa-solid fa-plus text-emerald-400"></i> Add Discipline Law
                </h3>
                <button type="button" onclick="closeModal('lawModal')" class="text-slate-400 hover:text-white transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form method="POST" class="p-5 space-y-4">
                <input type="hidden" name="action" value="add_law">
                <div>
                    <label for="law_category_select" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Category *</label>
                    <select id="law_category_select" name="category_id" required class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                        <option value="">-- Choose --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int) $cat['id']; ?>"><?php echo htmlspecialchars($cat['row_category'], ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="law_name_input" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Law / Offense *</label>
                    <textarea id="law_name_input" name="law_name" rows="3" required placeholder="Describe the offense..." class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500"></textarea>
                </div>

                <div>
                    <label for="discipline_marks_input" class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1.5">Conduct points deducted *</label>
                    <input type="number" id="discipline_marks_input" name="discipline_marks" min="1" required placeholder="e.g. 5" class="w-full bg-white/80 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30 focus:border-sky-500">
                </div>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-200/80">
                    <button type="button" onclick="closeModal('lawModal')" class="px-4 py-2.5 bg-slate-200/80 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-2 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-check"></i> Save Law
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Law Details -->
    <div id="detailModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-lg my-auto">
            <div class="bg-slate-900 px-5 py-4 flex justify-between items-center text-white">
                <h3 class="font-bold text-sm flex items-center gap-2">
                    <i class="fa-solid fa-scale-balanced text-sky-400"></i> Law Details
                </h3>
                <button type="button" onclick="closeModal('detailModal')" class="text-slate-400 hover:text-white transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between pb-3 border-b border-slate-200/80 gap-2">
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Rule ID</span>
                        <p class="text-sm font-extrabold text-slate-900" id="detailId"></p>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Category</span>
                        <p class="text-sm font-bold text-sky-700" id="detailCategory"></p>
                    </div>
                    <div>
                        <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Conduct points</span>
                        <p id="detailMarks"></p>
                    </div>
                </div>

                <div>
                    <span class="text-[11px] uppercase font-bold text-slate-400 tracking-wider block mb-1">Full Text</span>
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-slate-800 text-sm leading-relaxed whitespace-pre-wrap font-medium" id="detailText"></div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <span class="text-xs text-slate-400" id="detailDate"></span>
                    <button type="button" onclick="closeModal('detailModal')" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition cursor-pointer">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Delete Confirmation -->
    <div id="deleteModal" class="glass-modal-backdrop" role="dialog" aria-modal="true">
        <div class="glass-modal-card max-w-md my-auto">
            <div class="bg-slate-900 px-5 py-4 flex justify-between items-center text-white">
                <h3 class="font-bold text-sm text-rose-400 flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation"></i> Confirm Delete
                </h3>
                <button type="button" onclick="closeDeleteModal()" class="text-slate-400 hover:text-white transition cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="p-5 space-y-4">
                <div class="flex items-start gap-4">
                    <div class="w-10 h-10 bg-rose-100 rounded-full flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-trash-can text-rose-600"></i>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-slate-900" id="deleteMessage">Are you sure you want to delete this item?</p>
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
        let currentSelectedCategoryId = 'all';

        function escapeHtml(text) {
            if (text === null || text === undefined) return '';
            const div = document.createElement('div');
            div.textContent = String(text);
            return div.innerHTML;
        }

        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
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
                closeModal('categoryModal');
                closeModal('lawModal');
                closeModal('detailModal');
                closeDeleteModal();
            }
        });

        function confirmDelete(type, id, name) {
            let message = '';
            let url = '';
            if (type === 'category') {
                message = `Are you sure you want to delete the category "${name}" and ALL its laws?`;
                url = `?delete_category=${id}`;
            } else if (type === 'law') {
                message = `Are you sure you want to delete the law "${name}"?`;
                url = `?delete_law=${id}`;
            }
            openDeleteModal(message, url);
        }

        function showLawDetail(id, category, lawText, marks, date) {
            document.getElementById('detailId').textContent = '#' + id;
            document.getElementById('detailCategory').textContent = category;
            document.getElementById('detailMarks').innerHTML = `<span class="bg-rose-100 text-rose-700 border border-rose-200 font-extrabold px-2.5 py-1 rounded-full text-xs inline-flex items-center gap-1"><i class="fa-solid fa-minus text-[9px]"></i> ${escapeHtml(marks)} Points</span>`;
            document.getElementById('detailText').textContent = lawText;
            document.getElementById('detailDate').textContent = date ? 'Created: ' + date : '';
            openModal('detailModal');
        }

        function filterByCategory(catId, catTitle) {
            currentSelectedCategoryId = catId;
            document.querySelectorAll('.category-card').forEach(card => {
                if (card.dataset.categoryId === String(catId)) {
                    card.classList.add('active');
                } else {
                    card.classList.remove('active');
                }
            });
            document.getElementById('activeCategoryTitle').textContent = catTitle;
            filterData();
        }

        function filterData() {
            const query = document.getElementById('searchInput').value.toLowerCase().trim();
            const rows = document.querySelectorAll('.law-row');
            let visible = 0;
            rows.forEach(row => {
                const matchesCategory = (currentSelectedCategoryId === 'all' || row.dataset.categoryId === String(currentSelectedCategoryId));
                const matchesSearch = (row.dataset.searchText || '').includes(query);
                if (matchesCategory && matchesSearch) {
                    row.style.display = '';
                    visible++;
                } else {
                    row.style.display = 'none';
                }
            });
            document.getElementById('ruleCountDisplay').textContent = visible + ' entries';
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
            filterData();
            checkChatNotifications();
            setInterval(checkChatNotifications, 5000);
        });
    </script>
</body>
</html>
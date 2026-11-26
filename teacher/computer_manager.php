<?php
session_start();

// Security check: Ensure teacher is logged in
if (!isset($_SESSION['teacher_id'])) {
    header("Location: login.php");
    exit();
}

$teacherId   = $_SESSION['teacher_id'];
$teacherName = isset($_SESSION['teacher_name']) ? htmlspecialchars($_SESSION['teacher_name']) : 'Teacher';
$username    = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : '';

// Get teacher details and profile image from database
try {
    require_once '../db.php';
    $stmt = $pdo->prepare("SELECT full_name, username, profile_image FROM teachers WHERE id = ?");
    $stmt->execute([$_SESSION['teacher_id']]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($teacher) {
        $teacherName = htmlspecialchars($teacher['full_name']);
        $username    = htmlspecialchars($teacher['username']);

        $dbImage = trim($teacher['profile_image']);
        if (!empty($dbImage)) {
            $cleanPath = ltrim(str_replace('admin/', '', $dbImage), '/');
            $teacherImage = '../admin/' . $cleanPath;
            $serverPath = __DIR__ . '/../admin/' . $cleanPath;

            if (!file_exists($serverPath)) {
                $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0284c7&color=ffffff&size=128';
            }
        } else {
            $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0284c7&color=ffffff&size=128';
        }
    } else {
        $teacherName = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher');
        $username    = htmlspecialchars($_SESSION['username'] ?? 'teacher');
        $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0284c7&color=ffffff&size=128';
    }
} catch (Exception $e) {
    $teacherName = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher');
    $username    = htmlspecialchars($_SESSION['username'] ?? 'teacher');
    $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0284c7&color=ffffff&size=128';
}

// Absolute path to the CSV file as specified
$csvFile = $_SERVER['DOCUMENT_ROOT'] . '/nyacyina/admin/teacher_permissions.csv';

// Predefined available permissions and UI badge configurations
$availablePermissions = [
    'lab_manager'      => [
        'label'        => 'Lab Manager',
        'badge'        => 'bg-emerald-100/85 text-emerald-950 border-white/85',
        'icon'         => 'fa-flask',
        'description'  => 'Access and manage science and computer laboratory facilities, resources, and bookings.',
        'action_url'   => 'https://dmsystem.netlify.app/teacher',
        'action_label' => 'Manage Lab'
    ],
    'exam_coordinator' => [
        'label'        => 'Exam Coordinator',
        'badge'        => 'bg-purple-100/85 text-purple-950 border-white/85',
        'icon'         => 'fa-file-signature',
        'description'  => 'Oversee examination scheduling, paper printing, and grading sheet approvals.',
        'action_url'   => 'view_all_marks.php',
        'action_label' => 'Manage Exams'
    ],
    'discipline_head'  => [
        'label'        => 'Discipline Head',
        'badge'        => 'bg-amber-100/85 text-amber-950 border-white/85',
        'icon'         => 'fa-shield-halved',
        'description'  => 'Manage student disciplinary records, conduct reports, and parent notifications.',
        'action_url'   => 'discipline.php',
        'action_label' => 'Manage Discipline'
    ],
    'sports_director'  => [
        'label'        => 'Sports Director',
        'badge'        => 'bg-indigo-100/85 text-indigo-950 border-white/85',
        'icon'         => 'fa-volleyball',
        'description'  => 'Coordinate extracurricular sports, team rosters, and inter-school games.',
        'action_url'   => 'sports.php',
        'action_label' => 'Manage Sports'
    ],
    'finance_officer'  => [
        'label'        => 'Finance Officer',
        'badge'        => 'bg-emerald-100/85 text-emerald-950 border-white/85',
        'icon'         => 'fa-coins',
        'description'  => 'Oversee school financial transactions, fee collections, and budget management.',
        'action_url'   => 'finance.php',
        'action_label' => 'Manage Finance'
    ],
    'librarian'        => [
        'label'        => 'Librarian',
        'badge'        => 'bg-cyan-100/85 text-cyan-950 border-white/85',
        'icon'         => 'fa-book-open',
        'description'  => 'Manage library resources, book loans, and reading programs.',
        'action_url'   => 'library.php',
        'action_label' => 'Manage Library'
    ],
    'it_admin'         => [
        'label'        => 'IT Administrator',
        'badge'        => 'bg-sky-100/85 text-sky-950 border-white/85',
        'icon'         => 'fa-server',
        'description'  => 'Manage IT infrastructure, system configurations, and technical support.',
        'action_url'   => 'it_admin.php',
        'action_label' => 'IT Dashboard'
    ],
    'guidance_counselor' => [
        'label'        => 'Guidance Counselor',
        'badge'        => 'bg-rose-100/85 text-rose-950 border-white/85',
        'icon'         => 'fa-heart',
        'description'  => 'Provide student counseling, mental health support, and career guidance.',
        'action_url'   => 'guidance.php',
        'action_label' => 'Counseling'
    ],
    'hod' => [
        'label'        => 'HOD',
        'badge'        => 'bg-sky-100/85 text-sky-950 border-white/85',
        'icon'         => 'fa-user-tie',
        'description'  => 'View active, voluntarily shared computer screens and create recordings saved only on this device.',
        'action_url'   => 'computer_system.php',
        'action_label' => 'Open Screen Monitor'
    ]
];

// Helper function to fetch permissions assigned to this specific teacher ID
function getTeacherPermissions($filePath, $targetTeacherId) {
    $assignedPermissions = [];

    if (file_exists($filePath) && ($handle = fopen($filePath, 'r')) !== FALSE) {
        fgetcsv($handle); // Skip header row [teacher_id, permissions, updated_at]

        while (($data = fgetcsv($handle)) !== FALSE) {
            if (count($data) >= 2) {
                $fileTeacherId = trim($data[0]);
                if ($fileTeacherId == $targetTeacherId) {
                    $assignedPermissions = array_filter(explode('|', trim($data[1])));
                    break;
                }
            }
        }
        fclose($handle);
    }

    return $assignedPermissions;
}

// Retrieve permissions for the logged-in teacher
$myPermissions = getTeacherPermissions($csvFile, $teacherId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Dashboard & Permissions · KIVUHILLS ACADEMY</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --glass-border-light: rgba(255, 255, 255, 0.85);
            --glass-border-mid: rgba(255, 255, 255, 0.55);
            --glass-border-subtle: rgba(255, 255, 255, 0.35);
            --arctic-glow: rgba(125, 211, 252, 0.55);
            --deep-arctic-shadow: rgba(10, 30, 58, 0.25);
        }

        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; }

        .arctic-heading {
            font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif;
            letter-spacing: 0.06em;
        }

        /* ============================================================
           ARCTIC LIQUID GLASS 2.0 ATMOSPHERIC BACKGROUND
           ============================================================ */
        body {
            background: #7da1c4;
            background-image:
                radial-gradient(circle at 12% 14%, rgba(248, 252, 255, 0.95) 0%, transparent 42%),
                radial-gradient(circle at 86% 16%, rgba(186, 230, 253, 0.85) 0%, transparent 48%),
                radial-gradient(circle at 50% 48%, rgba(56, 102, 148, 0.88) 0%, transparent 68%),
                radial-gradient(circle at 85% 88%, rgba(235, 247, 255, 0.92) 0%, transparent 48%),
                radial-gradient(circle at 14% 86%, rgba(76, 124, 172, 0.85) 0%, transparent 52%);
            background-attachment: fixed;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            color: #091526;
            position: relative;
            overflow-x: hidden;
        }

        body::before,
        body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            filter: blur(75px);
            animation: ambientFloat 16s ease-in-out infinite alternate;
        }

        body::before {
            width: 440px;
            height: 440px;
            top: -8%;
            left: 18%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.72) 0%, rgba(186, 230, 253, 0.25) 70%, transparent 100%);
        }

        body::after {
            width: 480px;
            height: 480px;
            bottom: -10%;
            right: 12%;
            background: radial-gradient(circle, rgba(125, 211, 252, 0.55) 0%, rgba(255, 255, 255, 0.3) 65%, transparent 100%);
            animation-delay: -8s;
        }

        @keyframes ambientFloat {
            0% { transform: translate3d(0, 0, 0) scale(1); }
            100% { transform: translate3d(28px, -22px, 0) scale(1.06); }
        }

        /* ============================================================
           FROSTED SHELL, GLASS CARDS & SIDEBAR
           ============================================================ */
        .arctic-shell {
            position: relative;
            z-index: 1;
            background: linear-gradient(
                135deg,
                rgba(255, 255, 255, 0.28) 0%,
                rgba(232, 244, 255, 0.14) 50%,
                rgba(255, 255, 255, 0.24) 100%
            );
            backdrop-filter: blur(34px) saturate(165%);
            -webkit-backdrop-filter: blur(34px) saturate(165%);
            border: 1.5px solid var(--glass-border-light);
            box-shadow:
                0 32px 72px -14px rgba(10, 28, 52, 0.34),
                0 0 0 1px rgba(255, 255, 255, 0.25),
                inset 0 1.5px 2px rgba(255, 255, 255, 0.9),
                inset 0 -1.5px 3px rgba(186, 230, 253, 0.35);
            border-radius: 2rem;
        }

        .glass-card {
            position: relative;
            background: linear-gradient(
                145deg,
                rgba(255, 255, 255, 0.34) 0%,
                rgba(235, 246, 255, 0.18) 60%,
                rgba(255, 255, 255, 0.25) 100%
            );
            backdrop-filter: blur(28px) saturate(155%);
            -webkit-backdrop-filter: blur(28px) saturate(155%);
            border: 1px solid var(--glass-border-mid);
            box-shadow:
                0 12px 32px -6px rgba(12, 34, 62, 0.16),
                0 2px 6px rgba(12, 34, 62, 0.06),
                inset 0 1.5px 1px rgba(255, 255, 255, 0.85),
                inset 0 -1px 1px rgba(255, 255, 255, 0.25);
            border-radius: 1.45rem;
        }

        .glass-card::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.85), rgba(255, 255, 255, 0.1) 45%, rgba(186, 230, 253, 0.55));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
        }

        .glass-sidebar {
            background: linear-gradient(165deg, rgba(255, 255, 255, 0.52) 0%, rgba(224, 242, 254, 0.32) 100%);
            backdrop-filter: blur(32px) saturate(160%);
            -webkit-backdrop-filter: blur(32px) saturate(160%);
            border: 1.5px solid var(--glass-border-light);
            box-shadow: 0 24px 48px -12px rgba(10, 28, 52, 0.28), inset 0 1.5px 1.5px rgba(255, 255, 255, 0.92);
            border-radius: 1.5rem;
        }

        .dark-card {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, rgba(20, 52, 86, 0.88) 0%, rgba(15, 38, 64, 0.92) 55%, rgba(27, 68, 108, 0.88) 100%);
            backdrop-filter: blur(24px);
            border: 1.5px solid rgba(255, 255, 255, 0.72);
            box-shadow: 0 20px 40px -12px rgba(10, 28, 52, 0.36), inset 0 1px 1px rgba(255, 255, 255, 0.55);
            border-radius: 1.45rem;
        }

        .nav-icon-btn {
            width: 40px; height: 40px;
            border-radius: 9999px;
            display: flex; align-items: center; justify-content: center;
            color: #0f2942;
            transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1);
            background: rgba(255, 255, 255, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.5);
            cursor: pointer;
        }

        .nav-icon-btn:hover {
            color: #061322;
            background: rgba(255, 255, 255, 0.78);
            border-color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(12, 34, 62, 0.14);
        }

        .nav-icon-btn.active {
            background: rgba(255, 255, 255, 0.94);
            color: #0369a1;
            border-color: #ffffff;
            box-shadow: 0 8px 20px -4px rgba(12, 34, 62, 0.24), 0 0 16px rgba(255, 255, 255, 0.8);
        }

        /* Scrollable container for permissions */
        .permissions-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            max-height: 500px;
            overflow-y: auto;
            padding-right: 0.5rem;
        }

        @media (max-width: 768px) {
            .permissions-grid {
                grid-template-columns: 1fr;
                max-height: 400px;
            }
        }

        .slide-up {
            animation: slideUp 0.3s ease-out;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Mobile overlay */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(9, 21, 38, 0.35);
            backdrop-filter: blur(6px);
            z-index: 40;
        }
        .sidebar-overlay.open { display: block; }

        @media (max-width: 768px) {
            .glass-sidebar {
                position: fixed;
                top: 0;
                left: 0;
                bottom: 0;
                z-index: 50;
                width: 72px;
                border-radius: 0 1.5rem 1.5rem 0;
                transform: translateX(-100%);
                transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            .glass-sidebar.open { transform: translateX(0); }
        }

        /* Permission card */
        .permission-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.44) 0%, rgba(235, 247, 255, 0.24) 100%);
            backdrop-filter: blur(22px) saturate(150%);
            -webkit-backdrop-filter: blur(22px) saturate(150%);
            transition: all 0.24s cubic-bezier(0.22, 1, 0.36, 1);
            border: 1px solid rgba(255, 255, 255, 0.78);
            box-shadow: 0 8px 22px -6px rgba(12, 34, 62, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.85);
        }

        .permission-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.68);
            box-shadow: 0 14px 28px -6px rgba(14, 116, 144, 0.22), inset 0 1px 1px #ffffff;
            border-color: #ffffff;
        }

        .action-btn {
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.86);
            color: #091526;
            border: 1px solid #ffffff;
        }

        .action-btn:hover {
            background: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 10px 22px -6px rgba(12, 34, 62, 0.22);
        }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.62); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.3); }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.92); }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body class="min-h-screen text-slate-950 antialiased p-2 sm:p-4 md:p-6 flex flex-col md:flex-row gap-4">

<!-- Mobile Sidebar Overlay -->
<div id="sidebarOverlay" class="sidebar-overlay" onclick="toggleSidebar()"></div>

<!-- Left Navigation Sidebar -->
<aside id="sidebar" class="glass-sidebar flex flex-col items-center justify-between py-5 shrink-0 w-16 fixed md:relative h-[calc(100vh-2rem)] z-50">
    <div class="flex flex-col items-center gap-6 w-full">
        <div class="w-10 h-10 bg-white/85 text-sky-900 border border-white rounded-xl flex items-center justify-center text-lg font-bold shadow-md">
            <i class="fa-solid fa-graduation-cap"></i>
        </div>

        <nav class="flex flex-col items-center gap-3 w-full px-2">
            <a href="teacher_dashboard.php" class="nav-icon-btn" title="Dashboard"><i class="fa-solid fa-house text-sm"></i></a>
            <a href="asses.php" class="nav-icon-btn" title="Assessments"><i class="fa-solid fa-file-lines text-sm"></i></a>
            <a href="teacher_marks_class.php" class="nav-icon-btn" title="CAT & Marks"><i class="fa-solid fa-pen-to-square text-sm"></i></a>
            <a href="attendance.php" class="nav-icon-btn" title="Attendance"><i class="fa-solid fa-clipboard-user text-sm"></i></a>
            <a href="test.php" class="nav-icon-btn" title="Reports"><i class="fa-solid fa-chart-simple text-sm"></i></a>
            <a href="myclass.php" class="nav-icon-btn" title="Students"><i class="fa-solid fa-user-graduate text-sm"></i></a>
            <a href="view_all_marks.php" class="nav-icon-btn" title="All Marks"><i class="fa-solid fa-table text-sm"></i></a>
            <a href="computer_manager.php" class="nav-icon-btn active" title="Permissions"><i class="fa-solid fa-user-shield text-sm"></i></a>
            <a href="Teacher transactions.php" class="nav-icon-btn" title="Financial"><i class="fa-solid fa-coins text-sm"></i></a>
        </nav>
    </div>

    <div class="flex flex-col items-center gap-3 w-full px-2">
        <button class="nav-icon-btn" title="Settings" onclick="showToast('Settings page coming soon!', 'bg-slate-900')">
            <i class="fa-solid fa-gear text-sm"></i>
        </button>
        <a href="logout.php" class="nav-icon-btn text-rose-700 hover:text-rose-900 hover:bg-rose-100/80" title="Logout">
            <i class="fa-solid fa-right-from-bracket text-sm"></i>
        </a>
    </div>
</aside>

<!-- Main Container Area -->
<div class="flex-1 flex flex-col md:flex-row gap-4 min-w-0 w-full relative z-10">

    <!-- Main Content Arctic Glass Wrapper -->
    <div class="arctic-shell p-3 sm:p-5 md:p-6 flex-1 flex flex-col gap-4 overflow-y-auto">

        <!-- Top Header Navigation -->
        <header class="glass-card px-4 sm:px-5 py-3.5 flex flex-wrap justify-between items-center gap-2 shrink-0">
            <div class="flex items-center gap-2.5 flex-1 min-w-[180px]">
                <button onclick="toggleSidebar()" class="md:hidden text-slate-950 p-2 rounded-xl bg-white/75 shadow-sm border border-white">
                    <i class="fa-solid fa-bars text-sm"></i>
                </button>
                <div>
                    <h2 class="arctic-heading text-lg sm:text-xl font-bold text-white uppercase tracking-wider drop-shadow-[0_2px_10px_rgba(12,38,72,0.28)]">Permissions & Roles</h2>
                    <p class="text-[11px] font-bold text-slate-900">Manage your administrative access and responsibilities.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="refreshData()" class="px-3 py-1.5 text-xs font-extrabold text-slate-950 flex items-center gap-2 transition shadow-sm bg-white/65 hover:bg-white border border-white/85 rounded-xl">
                    <i class="fa-solid fa-rotate text-xs text-sky-900" id="refreshIcon"></i>
                    <span class="hidden sm:inline">Sync</span>
                </button>
                <button class="relative p-2 text-slate-950 transition shadow-sm bg-white/65 hover:bg-white border border-white/85 rounded-xl">
                    <i class="fa-regular fa-bell text-xs text-sky-900"></i>
                    <span class="absolute top-1.5 right-1.5 w-1.5 h-1.5 bg-rose-500 rounded-full"></span>
                </button>
                <div class="flex items-center gap-2 pl-1">
                    <img src="<?php echo $teacherImage; ?>" alt="Profile" class="w-8 h-8 rounded-full object-cover ring-2 ring-white shadow-md">
                </div>
            </div>
        </header>

        <!-- Dynamic Summary Metric Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 shrink-0">
            <div class="glass-card p-3.5 flex flex-col justify-between">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[10px] font-extrabold text-slate-800 tracking-wider uppercase">Total Roles</span>
                        <h3 class="text-xl font-black text-slate-950 mt-0.5"><?php echo count($myPermissions); ?></h3>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-sky-100/85 text-sky-900 border border-white flex items-center justify-center text-xs"><i class="fa-solid fa-user-shield"></i></div>
                </div>
            </div>

            <div class="glass-card p-3.5 flex flex-col justify-between">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[10px] font-extrabold text-slate-800 tracking-wider uppercase">Lab Manager</span>
                        <h3 class="text-xl font-black text-slate-950 mt-0.5"><?php echo in_array('lab_manager', $myPermissions) ? '✓' : '✗'; ?></h3>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-emerald-100/85 text-emerald-900 border border-white flex items-center justify-center text-xs"><i class="fa-solid fa-flask"></i></div>
                </div>
            </div>

            <div class="glass-card p-3.5 flex flex-col justify-between">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[10px] font-extrabold text-slate-800 tracking-wider uppercase">Exam Coordinator</span>
                        <h3 class="text-xl font-black text-slate-950 mt-0.5"><?php echo in_array('exam_coordinator', $myPermissions) ? '✓' : '✗'; ?></h3>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-purple-100/85 text-purple-900 border border-white flex items-center justify-center text-xs"><i class="fa-solid fa-file-signature"></i></div>
                </div>
            </div>

            <div class="glass-card p-3.5 flex flex-col justify-between">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[10px] font-extrabold text-slate-800 tracking-wider uppercase">Status</span>
                        <h3 class="text-xl font-black text-emerald-800 mt-0.5">Active</h3>
                    </div>
                    <div class="w-8 h-8 rounded-xl bg-emerald-100/85 text-emerald-900 border border-white flex items-center justify-center text-xs"><i class="fa-solid fa-circle-check"></i></div>
                </div>
            </div>
        </div>

        <!-- Assigned Permissions Section -->
        <div class="glass-card rounded-2xl p-5 md:p-6 flex-1 flex flex-col min-h-[300px]">
            <div class="flex items-center justify-between mb-5 pb-3 border-b border-white/55 shrink-0">
                <div>
                    <h3 class="arctic-heading text-sm font-bold text-slate-950 uppercase tracking-wider">Your Assigned Modules & Roles</h3>
                    <p class="text-[11px] font-semibold text-slate-800 mt-0.5">Administrative responsibilities configured for your account.</p>
                </div>
                <span class="text-[10px] font-extrabold px-3 py-1 bg-white/80 text-sky-950 rounded-full border border-white shrink-0">
                    <?php echo count($myPermissions); ?> Granted
                </span>
            </div>

            <?php if (empty($myPermissions)): ?>
                <div class="flex-1 flex items-center justify-center">
                    <div class="p-8 text-center bg-white/45 backdrop-blur-md rounded-2xl border border-white/80 max-w-md mx-auto">
                        <div class="w-12 h-12 bg-white/80 text-sky-900 border border-white rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fa-solid fa-user-lock text-xl"></i>
                        </div>
                        <h4 class="text-sm font-extrabold text-slate-950">No Special Permissions Assigned</h4>
                        <p class="text-xs font-semibold text-slate-800 mt-1 max-w-xs mx-auto">You currently have standard teaching access. Contact administrator if you require special role access.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="permissions-grid flex-1">
                    <?php foreach ($myPermissions as $permKey): ?>
                        <?php if (isset($availablePermissions[$permKey])):
                            $perm = $availablePermissions[$permKey];
                        ?>
                            <div class="permission-card rounded-2xl p-5 flex flex-col slide-up">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between mb-3">
                                        <span class="text-[10px] font-extrabold px-3 py-1 rounded-full border <?php echo $perm['badge']; ?> inline-flex items-center gap-1.5 shadow-sm">
                                            <i class="fa-solid <?php echo $perm['icon']; ?>"></i>
                                            <?php echo $perm['label']; ?>
                                        </span>
                                        <span class="text-[10px] uppercase font-extrabold text-emerald-950 bg-emerald-100/85 px-2.5 py-0.5 rounded-full border border-white/80 shrink-0">
                                            Active
                                        </span>
                                    </div>
                                    <p class="text-xs font-semibold text-slate-800 leading-relaxed mt-2">
                                        <?php echo $perm['description']; ?>
                                    </p>
                                </div>

                                <div class="mt-4 pt-4 border-t border-white/55 flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-bold text-slate-700 font-mono">
                                        <?php echo htmlspecialchars($permKey); ?>
                                    </span>

                                    <?php if (isset($perm['action_url'])): ?>
                                        <a href="<?php echo $perm['action_url']; ?>"
                                           <?php echo ($permKey === 'lab_manager') ? 'target="_blank"' : ''; ?>
                                           class="action-btn px-4 py-2 rounded-xl text-xs font-extrabold transition-all shadow-sm flex items-center gap-2">
                                            <i class="fa-solid <?php echo $perm['icon']; ?> text-xs text-sky-900"></i>
                                            <?php echo $perm['action_label'] ?? 'Access'; ?>
                                            <i class="fa-solid fa-arrow-right text-[10px] text-slate-800"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-emerald-900 font-extrabold text-xs flex items-center gap-1">
                                            <i class="fa-solid fa-circle-check"></i> Granted
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Right Sidebar Side Panel -->
    <div class="w-full md:w-72 flex flex-col gap-3 shrink-0">

        <!-- School Credentials Glass Card -->
        <div class="dark-card p-6 text-white shrink-0">
            <div class="relative z-10">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider bg-white/15 px-2.5 py-1 rounded-full text-sky-100 border border-white/30">
                        PORTAL INFO
                    </span>
                    <i class="fa-solid fa-shield-halved text-sky-200 text-lg"></i>
                </div>
                <h4 class="arctic-heading text-lg font-bold tracking-wider">KIVUHILLS ACADEMY</h4>
                <p class="text-xs text-sky-100/90 mt-1">Secondary School Academic Management System</p>

                <div class="mt-6 pt-4 border-t border-white/20 flex flex-col gap-2 text-xs text-sky-100">
                    <div class="flex justify-between">
                        <span class="text-sky-200/80">Teacher ID</span>
                        <span class="font-mono text-white font-bold">#<?php echo htmlspecialchars($teacherId); ?></span>
                    </div>
                    <?php if ($username): ?>
                    <div class="flex justify-between">
                        <span class="text-sky-200/80">Username</span>
                        <span class="text-white font-bold">@<?php echo $username; ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions Panel -->
        <div class="glass-card p-4 space-y-2.5 shrink-0">
            <h3 class="arctic-heading text-[11px] font-bold text-slate-950 uppercase tracking-wider">Quick Actions</h3>
            <div class="grid grid-cols-4 gap-2">
                <a href="teacher_dashboard.php" class="flex flex-col items-center gap-1 p-2 rounded-xl bg-white/55 hover:bg-white/85 text-slate-950 transition shadow-sm border border-white/80">
                    <div class="w-7 h-7 rounded-full bg-sky-100/90 text-sky-900 border border-white flex items-center justify-center text-xs"><i class="fa-solid fa-house"></i></div>
                    <span class="text-[9px] font-extrabold">Home</span>
                </a>
                <a href="teacher_marks_class.php" class="flex flex-col items-center gap-1 p-2 rounded-xl bg-white/55 hover:bg-white/85 text-slate-950 transition shadow-sm border border-white/80">
                    <div class="w-7 h-7 rounded-full bg-emerald-100/90 text-emerald-900 border border-white flex items-center justify-center text-xs"><i class="fa-solid fa-pen-to-square"></i></div>
                    <span class="text-[9px] font-extrabold">Marks</span>
                </a>
                <a href="attendance.php" class="flex flex-col items-center gap-1 p-2 rounded-xl bg-white/55 hover:bg-white/85 text-slate-950 transition shadow-sm border border-white/80">
                    <div class="w-7 h-7 rounded-full bg-indigo-100/90 text-indigo-900 border border-white flex items-center justify-center text-xs"><i class="fa-solid fa-clipboard-user"></i></div>
                    <span class="text-[9px] font-extrabold">Attend</span>
                </a>
                <a href="test.php" class="flex flex-col items-center gap-1 p-2 rounded-xl bg-white/55 hover:bg-white/85 text-slate-950 transition shadow-sm border border-white/80">
                    <div class="w-7 h-7 rounded-full bg-purple-100/90 text-purple-900 border border-white flex items-center justify-center text-xs"><i class="fa-solid fa-chart-simple"></i></div>
                    <span class="text-[9px] font-extrabold">Reports</span>
                </a>
            </div>
        </div>

        <!-- Quick Portal Access Panel -->
        <div class="glass-card rounded-2xl p-5 flex-1 flex flex-col justify-between min-h-0">
            <div>
                <h4 class="arctic-heading text-xs font-bold uppercase tracking-wider text-slate-900 mb-3">Quick Portal Access</h4>
                <div class="flex flex-col gap-2.5">
                    <a href="teacher_dashboard.php" class="w-full py-2.5 px-3.5 rounded-xl bg-white/55 hover:bg-white/85 text-slate-950 text-xs font-extrabold border border-white/80 shadow-sm flex items-center justify-between transition-all">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-calendar-check text-sky-900"></i>
                            View Teaching Timetable
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-800"></i>
                    </a>
                    <a href="teacher_marks_class.php" class="w-full py-2.5 px-3.5 rounded-xl bg-white/55 hover:bg-white/85 text-slate-950 text-xs font-extrabold border border-white/80 shadow-sm flex items-center justify-between transition-all">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-file-pen text-purple-900"></i>
                            Enter Term Marks
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-800"></i>
                    </a>
                </div>
            </div>
        </div>

    </div>

</div>

<!-- Toast Notification -->
<div id="toastNotification" class="hidden fixed bottom-4 right-4 z-50 px-4 py-2.5 rounded-xl shadow-2xl bg-white/90 backdrop-blur-xl border border-white text-slate-950 text-xs font-extrabold flex items-center gap-2 transition-all"></div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('open');
}

function showToast(msg, bgClass) {
    let toast = document.getElementById('toastNotification');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toastNotification';
        toast.className = 'hidden fixed bottom-4 right-4 z-50 px-4 py-2.5 rounded-xl shadow-2xl bg-white/90 backdrop-blur-xl border border-white text-slate-950 text-xs font-extrabold flex items-center gap-2 transition-all';
        document.body.appendChild(toast);
    }
    toast.className = `fixed bottom-4 right-4 z-50 px-4 py-2.5 rounded-xl shadow-2xl bg-white/90 backdrop-blur-xl border border-white text-slate-950 text-xs font-extrabold flex items-center gap-2 transition-all`;
    toast.textContent = msg;
    toast.classList.remove('hidden');
    clearTimeout(toast._timeout);
    toast._timeout = setTimeout(() => toast.classList.add('hidden'), 3000);
}

function refreshData() {
    const icon = document.getElementById('refreshIcon');
    icon.classList.add('fa-spin');
    showToast('Refreshing permissions...');
    setTimeout(() => {
        icon.classList.remove('fa-spin');
        showToast('Permissions updated successfully');
        location.reload();
    }, 800);
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.getElementById('sidebar')?.classList.remove('open');
        document.getElementById('sidebarOverlay')?.classList.remove('open');
    }
});
</script>

<!-- Floating Notification Widget Container -->
<div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: system-ui, -apple-system, sans-serif;">

    <!-- Animated Notification Toast Popup -->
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
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            padding: 12px 14px;
            border-radius: 14px;
            box-shadow: 0 14px 32px rgba(10, 28, 52, 0.24), inset 0 1px 1px #ffffff;
            border: 1px solid #ffffff;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            animation: toastSlideUp 0.3s ease-out;
            z-index: 100000;
         ">
        <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 1.5px solid #ffffff;">
            <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div style="flex: 1; overflow: hidden;">
            <div id="toastSender" style="font-weight: 800; font-size: 13px; color: #091526; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                Sender
            </div>
            <div id="toastMessage" style="font-size: 12px; font-weight: 600; color: #334155; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">
                Message preview...
            </div>
        </div>
    </div>

    <!-- Main Floating Trigger Button Wrapper -->
    <div style="position: relative; display: inline-block;">

        <!-- Dynamic Unread Counter Badge -->
        <span
            id="unreadBadge"
            style="
                display: none;
                position: absolute;
                top: -6px;
                right: -6px;
                background: #ef4444;
                color: #ffffff;
                font-size: 12px;
                font-weight: 800;
                border-radius: 999px;
                padding: 0 6px;
                min-width: 22px;
                height: 22px;
                align-items: center;
                justify-content: center;
                border: 2px solid #ffffff;
                box-shadow: 0 3px 8px rgba(0,0,0,0.28);
                z-index: 100001;
                pointer-events: none;
            "
        >0</span>

        <!-- Floating Chat Button -->
        <button
            id="openChatBtn"
            onclick="openChatAndResetBadge()"
            style="
                position: relative;
                background: rgba(255, 255, 255, 0.92);
                backdrop-filter: blur(18px);
                border: 2px solid #ffffff;
                border-radius: 50%;
                width: 60px;
                height: 60px;
                box-shadow: 0 12px 26px rgba(10, 28, 52, 0.24), 0 0 18px rgba(255, 255, 255, 0.7);
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.2s ease, box-shadow 0.2s ease;
                outline: none;
                z-index: 99999;
                overflow: hidden;
                padding: 0;
            "
            onmouseover="this.style.transform='scale(1.08)'"
            onmouseout="this.style.transform='scale(1)'"
        >
            <img src="/nyacyina/logo.jpg" alt="Chat" style="width: 100%; height: 100%; object-fit: cover;">
        </button>
    </div>

</div>

<style>
@keyframes toastSlideUp {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<script>
let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0');
let toastTimer = null;

if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
    Notification.requestPermission();
}

function openChatAndResetBadge() {
    sessionStorage.setItem('chat_return_url', window.location.href);

    const badge = document.getElementById('unreadBadge');
    if (badge) {
        badge.innerText = '0';
        badge.style.display = 'none';
    }

    window.location.href = '/nyacyina/admin/ajax_chat.php';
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
                const msgId = parseInt(msg.id);
                const isMyMessage = Number(msg.sender_id) === Number(data.current_user_id) && msg.sender_role === data.current_role;

                if (msgId > notificationLastId && !isMyMessage) {
                    unreadCount++;
                    latestNewMsg = msg;
                }

                if (msgId > latestId) {
                    latestId = msgId;
                }
            });

            const badge = document.getElementById('unreadBadge');
            if (badge) {
                if (unreadCount > 0) {
                    badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                    badge.style.display = 'flex';
                }
            }

            if (latestNewMsg) {
                showToastNotification(latestNewMsg);
                triggerBrowserNotification(latestNewMsg);
            }

            if (latestId > notificationLastId) {
                notificationLastId = latestId;
                localStorage.setItem('chat_notification_last_id', latestId);
            }
        })
        .catch(error => {
            console.log('Notification fetch error:', error);
        });
}

function showToastNotification(msg) {
    const toast = document.getElementById('chatToast');
    const toastSender = document.getElementById('toastSender');
    const toastMessage = document.getElementById('toastMessage');

    if (!toast || !toastSender || !toastMessage) return;

    toastSender.innerText = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';

    let contentPreview = msg.message;
    if (!contentPreview && msg.media_type) {
        contentPreview = `Sent a ${msg.media_type}`;
    }
    toastMessage.innerText = contentPreview || 'New notification received';

    toast.style.display = 'flex';

    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.style.display = 'none';
    }, 4000);
}

function triggerBrowserNotification(msg) {
    if ("Notification" in window && Notification.permission === "granted") {
        const sender = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
        let bodyText = msg.message;
        if (!bodyText && msg.media_type) {
            bodyText = `Sent a ${msg.media_type}`;
        }

        const notification = new Notification(sender, {
            body: bodyText || 'You received a new message',
            icon: '../nyacyina/logo.jpg'
        });

        notification.onclick = function() {
            window.focus();
            openChatAndResetBadge();
        };
    }
}

checkChatNotifications();
setInterval(checkChatNotifications, 5000);
</script>

</body>
</html>
<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

require_once __DIR__ . '/../db.php';

/*
 * Database compatibility:
 * This page uses PDO. If db.php stores the PDO connection in $conn or $db,
 * use it as $pdo. Otherwise show a clear configuration error.
 */
if (!isset($pdo)) {
    if (isset($conn) && $conn instanceof PDO) {
        $pdo = $conn;
    } elseif (isset($db) && $db instanceof PDO) {
        $pdo = $db;
    } else {
        die(
            '<div style="font-family:Arial;padding:25px;color:#b91c1c;">' .
            '<h2>Database connection error</h2>' .
            '<p>Your <b>db.php</b> file did not create a PDO variable named <b>$pdo</b>.</p>' .
            '<p>Define your connection as <code>$pdo = new PDO(...);</code> or send me your db.php file.</p>' .
            '</div>'
        );
    }
}

$studentId = (int)$_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
$studentCode = $_SESSION['student_code'] ?? '';
$className = $_SESSION['class_name'] ?? '';

/* =========================================================
   AJAX Notification Handlers (Delete & Reset Count)
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'delete_notification') {
        $nid = intval($_POST['notification_id']);
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ? AND user_type = 'student'");
        $stmt->execute([$nid, $studentId]);
        
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'student' AND is_read = 0");
        $stmtCount->execute([$studentId]);
        $remainingUnread = (int)$stmtCount->fetchColumn();

        echo json_encode(['success' => true, 'unread_count' => $remainingUnread]);
        exit;
    }

    if ($_POST['action'] === 'clear_all_notifications') {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND user_type = 'student'");
        $stmt->execute([$studentId]);
        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false]);
    exit;
}

// Fetch Fresh Student Info & Photo Path
$profileImage = 'https://ui-avatars.com/api/?name=' . urlencode($studentName) . '&background=3b82f6&color=ffffff&size=128';
try {
    $stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($student) {
        $studentName = $student['student_name'] ?? $studentName;
        if (!empty($student['photo'])) {
            $filename = basename($student['photo']);
            $profileImage = '/nyacyina/admin/uploads/students/' . $filename;
        }
    }
} catch (Exception $e) {}

// Fetch Assessments
$assessments = [];
$availableCount = 0;
$completedCount = 0;
$inProgressCount = 0;

try {
    $stmt = $pdo->prepare("
        SELECT a.*, 
               (SELECT COUNT(*) FROM questions WHERE assessment_id = a.id) AS question_count,
               (SELECT COUNT(*) FROM student_answers WHERE assessment_id = a.id AND student_id = ?) AS answered_count,
               (SELECT score_percentage FROM student_results WHERE assessment_id = a.id AND student_id = ?) AS score,
               (SELECT status FROM student_sessions WHERE assessment_id = a.id AND student_id = ? ORDER BY id DESC LIMIT 1) AS session_status
        FROM assessments a
        WHERE a.status = 'published'
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([$studentId, $studentId, $studentId]);
    $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($assessments as $a) {
        $qCount = (int)$a['question_count'];
        $ansCount = (int)$a['answered_count'];
        $sessStatus = $a['session_status'] ?? '';

        if ($ansCount >= $qCount && $qCount > 0) {
            $completedCount++;
        } elseif ($sessStatus === 'active' || $sessStatus === 'in_progress' || $ansCount > 0) {
            $inProgressCount++;
        } else {
            $availableCount++;
        }
    }
} catch (PDOException $e) {}

// Fetch Notifications & Unread Count
$notifications = [];
$unread_count = 0;
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = 'student' ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$studentId]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'student' AND is_read = 0");
    $stmt->execute([$studentId]);
    $unread_count = (int)$stmt->fetchColumn();
} catch (PDOException $e) {}

// Fetch Transactions
$transactions = [];
$total_due = 0;
$total_paid = 0;
try {
    $stmt = $pdo->prepare("
        SELECT t.*, ta.id as assignee_id, ta.amount_settled
        FROM transaction_assignees ta
        JOIN transactions t ON ta.transaction_id = t.id
        WHERE ta.user_id = ? AND ta.user_type = 'student'
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$studentId]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($transactions as $t) {
        $total_due += (float)$t['total_amount'];
        $total_paid += (float)$t['amount_settled'];
    }
} catch (PDOException $e) {}

// Handle Logout
if (isset($_GET['logout'])) {
    try {
        $stmt = $pdo->prepare("UPDATE student_sessions SET status = 'abandoned' WHERE student_id = ? AND status IN ('active', 'in_progress')");
        $stmt->execute([$studentId]);
    } catch (Exception $e) {}
    session_destroy();
    header("Location: student_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>My Dashboard · KIVUHILLS ACADEMY</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            background-color: #f8fafc;
            background-image: 
                radial-gradient(at 0% 0%, rgba(59, 130, 246, 0.08) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(99, 102, 241, 0.08) 0px, transparent 50%);
            min-height: 100vh;
            color: #0f172a;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 1.25rem;
            box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.03);
        }
        .gradient-btn {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .gradient-btn:active {
            transform: scale(0.97);
        }
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="pb-24 md:pb-8 pt-4 px-4 sm:px-6">

<!-- Slide-Out Sidebar / Mobile Menu -->
<div id="drawerOverlay" onclick="toggleDrawer()" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-40 hidden transition-opacity duration-300"></div>
<aside id="drawer" class="fixed inset-y-0 left-0 w-72 bg-white z-50 transform -translate-x-full transition-transform duration-300 ease-in-out p-5 flex flex-col justify-between shadow-2xl">
    <div>
        <div class="flex items-center justify-between pb-5 mb-5 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-tr from-blue-600 to-indigo-600 rounded-xl flex items-center justify-center text-white text-base shadow-md shadow-blue-500/20">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h2 class="font-extrabold text-slate-900 text-sm leading-tight">KIVUHILLS ACADEMY</h2>
                    <span class="text-[10px] text-slate-400 font-bold uppercase tracking-wider">Student Portal</span>
                </div>
            </div>
            <button onclick="toggleDrawer()" class="p-2 text-slate-400 hover:text-slate-600 rounded-lg"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>

        <nav class="space-y-1.5">
            <a href="#" class="flex items-center gap-3 px-4 py-3 rounded-xl bg-blue-50 text-blue-600 font-bold text-xs">
                <i class="fa-solid fa-chart-pie text-sm"></i> Dashboard
            </a>
            <a href="student_assessment.php" class="flex items-center gap-3 px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-50 font-semibold text-xs transition">
                <i class="fa-solid fa-file-pen text-sm"></i> Assessments
            </a>
            <button onclick="toggleDrawer(); openAccountantModal();" class="w-full flex items-center gap-3 px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-50 font-semibold text-xs transition text-left">
                <i class="fa-solid fa-wallet text-sm"></i> Financials
            </button>
            <button onclick="toggleDrawer(); openNotifModal();" class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-slate-600 hover:bg-slate-50 font-semibold text-xs transition">
                <span class="flex items-center gap-3"><i class="fa-solid fa-bell text-sm"></i> Notifications</span>
                <?php if ($unread_count > 0): ?>
                    <span class="bg-rose-500 text-white text-[10px] font-extrabold px-2 py-0.5 rounded-full"><?php echo $unread_count; ?></span>
                <?php endif; ?>
            </button>
        </nav>
    </div>

    <div class="pt-4 border-t border-slate-100">
        <a href="?logout=1" class="flex items-center gap-3 px-4 py-3 rounded-xl text-rose-600 hover:bg-rose-50 font-bold text-xs transition">
            <i class="fa-solid fa-arrow-right-from-bracket text-sm"></i> Sign Out
        </a>
    </div>
</aside>

<!-- Notifications Modal -->
<div id="notifModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-md w-full p-5 shadow-2xl max-h-[85vh] flex flex-col">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-bell text-blue-600"></i>
                <h3 class="font-bold text-slate-900 text-sm">Notifications</h3>
            </div>
            <div class="flex items-center gap-3">
                <?php if (!empty($notifications)): ?>
                    <button onclick="clearAllNotifications()" class="text-[11px] font-bold text-rose-500 hover:text-rose-700">Clear All</button>
                <?php endif; ?>
                <button onclick="closeNotifModal()" class="text-slate-400 hover:text-slate-600 p-1"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
        </div>

        <div class="space-y-2 overflow-y-auto pt-3 pr-1" id="modalNotifList">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-10 text-slate-400 text-xs font-medium" id="emptyNotifMsg">
                    <i class="fa-regular fa-bell-slash text-3xl block mb-2 text-slate-300"></i>
                    No notifications available.
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <div class="p-3 bg-slate-50 hover:bg-rose-50/40 rounded-xl transition cursor-pointer border border-slate-100 group" 
                         id="notif_item_<?php echo $n['id']; ?>" 
                         onclick="deleteNotification(<?php echo $n['id']; ?>)">
                        <div class="flex justify-between items-start gap-2 mb-1">
                            <h4 class="font-bold text-slate-800 text-xs group-hover:text-rose-600 transition"><?php echo htmlspecialchars($n['title']); ?></h4>
                            <span class="text-[10px] text-slate-400 shrink-0"><?php echo date('M d, H:i', strtotime($n['created_at'])); ?></span>
                        </div>
                        <p class="text-[11px] text-slate-600 leading-normal"><?php echo htmlspecialchars($n['message']); ?></p>
                        <p class="text-[10px] text-rose-500 mt-1 font-semibold opacity-0 group-hover:opacity-100 transition flex items-center gap-1">
                            <i class="fa-solid fa-trash-can"></i> Tap to clear
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Transactions / Financial Modal -->
<div id="accountantModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4">
    <div class="bg-white rounded-t-3xl sm:rounded-2xl max-w-lg w-full p-5 shadow-2xl max-h-[85vh] flex flex-col">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-receipt text-emerald-600"></i>
                <h3 class="font-bold text-slate-900 text-sm">Financial Statements</h3>
            </div>
            <div class="flex items-center gap-2">
                <span class="bg-emerald-50 text-emerald-600 text-[10px] font-bold px-2.5 py-1 rounded-full"><?php echo count($transactions); ?> Records</span>
                <button onclick="closeAccountantModal()" class="text-slate-400 hover:text-slate-600 p-1"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
        </div>

        <div class="space-y-3 overflow-y-auto pt-3 pr-1">
            <?php if (empty($transactions)): ?>
                <div class="text-center py-10 text-slate-400 text-xs font-medium">
                    <i class="fa-solid fa-receipt text-3xl block mb-2 text-slate-300"></i>
                    No financial records found.
                </div>
            <?php else: ?>
                <?php foreach ($transactions as $t): 
                    $total = (float)($t['total_amount'] ?? 0);
                    $settled = (float)($t['amount_settled'] ?? 0);
                    $pct = $total > 0 ? round(($settled / $total) * 100) : 0;
                ?>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 space-y-2">
                        <div class="flex justify-between items-center">
                            <h4 class="font-bold text-slate-800 text-xs capitalize"><?php echo htmlspecialchars($t['title'] ?? $t['description'] ?? 'Transaction'); ?></h4>
                            <span class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded-full">Active Fee</span>
                        </div>
                        <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                            <div class="bg-emerald-500 h-full rounded-full transition-all duration-300" style="width: <?php echo min($pct, 100); ?>%"></div>
                        </div>
                        <div class="flex justify-between items-center text-[11px] font-medium text-slate-500">
                            <span>$<?php echo number_format($settled, 2); ?> / $<?php echo number_format($total, 2); ?></span>
                            <span class="text-slate-700 font-bold"><?php echo $pct; ?>% Settled</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Main App Container -->
<div class="max-w-5xl mx-auto space-y-5">

    <!-- Top App Bar / Header -->
    <header class="glass-card p-3.5 px-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <button onclick="toggleDrawer()" class="p-2 text-slate-600 hover:bg-slate-100 rounded-xl transition">
                <i class="fa-solid fa-bars-staggered text-base"></i>
            </button>
            <div class="flex items-center gap-3">
                <img src="<?php echo $profileImage; ?>" alt="Profile" class="w-9 h-9 rounded-full object-cover ring-2 ring-blue-500/20" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($studentName); ?>&background=3b82f6&color=ffffff&size=128'">
                <div>
                    <h1 class="text-sm font-extrabold text-slate-900 leading-tight"><?php echo htmlspecialchars($studentName); ?></h1>
                    <p class="text-[11px] font-medium text-slate-400">
                        <?php echo $className ? htmlspecialchars($className) : 'Student'; ?>
                        <?php if ($studentCode): ?> • <span class="font-mono"><?php echo htmlspecialchars($studentCode); ?></span><?php endif; ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button onclick="openNotifModal()" class="relative p-2.5 text-slate-600 hover:bg-slate-100 rounded-xl transition">
                <i class="fa-regular fa-bell text-base"></i>
                <span id="unreadBadge" class="<?php echo $unread_count > 0 ? '' : 'hidden'; ?> absolute top-1.5 right-1.5 bg-rose-500 text-white text-[9px] font-extrabold h-4 min-w-[16px] px-1 rounded-full flex items-center justify-center">
                    <?php echo $unread_count; ?>
                </span>
            </button>
        </div>
    </header>

    <!-- Key Metrics Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Available</span>
                <div class="w-7 h-7 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-slate-900"><?php echo $availableCount; ?></span>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Completed</span>
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-slate-900"><?php echo $completedCount; ?></span>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">In Progress</span>
                <div class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-spinner"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-slate-900"><?php echo $inProgressCount; ?></span>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wide">Avg Score</span>
                <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-slate-900"><?php
                $scores = array_filter(array_column($assessments, 'score'), function($s) { return $s !== null; });
                echo count($scores) > 0 ? round(array_sum($scores) / count($scores)) . '%' : '--';
            ?></span>
        </div>
    </div>

    <!-- Active Assessments Section -->
    <section class="glass-card p-4 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900">Available Assessments</h2>
                <p class="text-[11px] text-slate-400 font-medium">Tests and quizzes assigned to your class</p>
            </div>
            <a href="student_assessment.php" class="gradient-btn text-white text-xs font-bold py-2 px-3.5 rounded-xl shadow-md shadow-blue-500/20 flex items-center gap-1.5">
                <i class="fa-solid fa-key"></i> Code
            </a>
        </div>

        <?php if (count($assessments) === 0): ?>
            <div class="flex flex-col items-center justify-center py-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 mb-2 text-lg">
                    <i class="fa-solid fa-inbox"></i>
                </div>
                <p class="text-xs font-semibold text-slate-400">No assessments found.</p>
            </div>
        <?php else: ?>
            <div class="space-y-2.5">
                <?php foreach ($assessments as $a): 
                    $qCount = (int)$a['question_count'];
                    $ansCount = (int)$a['answered_count'];
                    $isCompleted = $ansCount >= $qCount && $qCount > 0;
                ?>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-slate-200 transition">
                        <div class="space-y-0.5">
                            <h3 class="text-xs font-extrabold text-slate-800"><?php echo htmlspecialchars($a['name']); ?></h3>
                            <p class="text-[11px] text-slate-400">
                                Teacher: <span class="font-semibold text-slate-600"><?php echo htmlspecialchars($a['teacher']); ?></span> • Code: <span class="font-mono font-bold text-blue-600"><?php echo $a['access_code']; ?></span>
                            </p>
                        </div>
                        <a href="student_assessment.php" class="self-end sm:self-center gradient-btn text-white text-[11px] font-bold py-1.5 px-4 rounded-lg shadow-sm">
                            <?php echo $isCompleted ? 'Review' : 'Start Assessment'; ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Financial Summary Card -->
    <section class="glass-card p-4 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <h2 class="text-sm font-extrabold text-slate-900">Financial Overview</h2>
            </div>
            <button onclick="openAccountantModal()" class="text-[11px] font-bold text-blue-600 hover:text-blue-700">View All</button>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="text-center py-6 text-slate-400 text-xs font-medium">
                No financial records available.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <?php foreach (array_slice($transactions, 0, 2) as $t): 
                    $total = (float)($t['total_amount'] ?? 0);
                    $settled = (float)($t['amount_settled'] ?? 0);
                    $pct = $total > 0 ? round(($settled / $total) * 100) : 0;
                ?>
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 space-y-2">
                        <div class="flex justify-between items-center">
                            <h3 class="font-extrabold text-slate-800 text-xs capitalize"><?php echo htmlspecialchars($t['title'] ?? $t['description'] ?? 'Transaction'); ?></h3>
                            <span class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2 py-0.5 rounded-full">Due</span>
                        </div>
                        <div class="w-full bg-slate-200 h-1.5 rounded-full overflow-hidden">
                            <div class="bg-emerald-500 h-full rounded-full" style="width: <?php echo min($pct, 100); ?>%"></div>
                        </div>
                        <div class="flex justify-between items-center text-[10px] font-semibold text-slate-500">
                            <span>$<?php echo number_format($settled, 2); ?> / $<?php echo number_format($total, 2); ?></span>
                            <span class="text-slate-800 font-extrabold"><?php echo $pct; ?>%</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>

<!-- Mobile Bottom Navigation Bar -->
<div class="fixed bottom-0 inset-x-0 bg-white/90 backdrop-blur-md border-t border-slate-200/80 px-6 py-2 flex justify-around items-center md:hidden z-30 shadow-lg">
    <a href="#" class="flex flex-col items-center gap-1 text-blue-600">
        <i class="fa-solid fa-chart-pie text-base"></i>
        <span class="text-[10px] font-bold">Home</span>
    </a>
    <a href="student_assessment.php" class="flex flex-col items-center gap-1 text-slate-400 hover:text-slate-600">
        <i class="fa-solid fa-file-pen text-base"></i>
        <span class="text-[10px] font-bold">Assess</span>
    </a>
    <button onclick="openAccountantModal()" class="flex flex-col items-center gap-1 text-slate-400 hover:text-slate-600">
        <i class="fa-solid fa-wallet text-base"></i>
        <span class="text-[10px] font-bold">Finance</span>
    </button>
    <button onclick="openNotifModal()" class="flex flex-col items-center gap-1 text-slate-400 hover:text-slate-600 relative">
        <i class="fa-solid fa-bell text-base"></i>
        <span class="text-[10px] font-bold">Alerts</span>
        <?php if ($unread_count > 0): ?>
            <span class="absolute -top-1 right-2 bg-rose-500 rounded-full w-2 h-2"></span>
        <?php endif; ?>
    </button>
</div>

<!-- Footer -->
<footer class="text-center text-[10px] font-semibold text-slate-400 py-6 mb-12 md:mb-0">
    KIVUHILLS ACADEMY • Student Assessment System
</footer>

<script>
    function toggleDrawer() {
        const drawer = document.getElementById('drawer');
        const overlay = document.getElementById('drawerOverlay');
        drawer.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    }

    function openNotifModal() {
        document.getElementById('notifModal').classList.remove('hidden');
        resetUnreadBadge();
    }

    function closeNotifModal() {
        document.getElementById('notifModal').classList.add('hidden');
    }

    function openAccountantModal() {
        document.getElementById('accountantModal').classList.remove('hidden');
    }

    function closeAccountantModal() {
        document.getElementById('accountantModal').classList.add('hidden');
    }

    function resetUnreadBadge() {
        const badge = document.getElementById('unreadBadge');
        if (badge) {
            badge.textContent = '0';
            badge.classList.add('hidden');
        }
    }

    function deleteNotification(id) {
        const item = document.getElementById('notif_item_' + id);
        if (item) item.remove();

        const list = document.getElementById('modalNotifList');
        if (list && list.children.length === 0) {
            list.innerHTML = `<div class="text-center py-10 text-slate-400 text-xs font-medium" id="emptyNotifMsg">
                <i class="fa-regular fa-bell-slash text-3xl block mb-2 text-slate-300"></i>
                No notifications available.
            </div>`;
        }

        const formData = new FormData();
        formData.append('action', 'delete_notification');
        formData.append('notification_id', id);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        });
    }

    function clearAllNotifications() {
        const list = document.getElementById('modalNotifList');
        if (list) {
            list.innerHTML = `<div class="text-center py-10 text-slate-400 text-xs font-medium" id="emptyNotifMsg">
                <i class="fa-regular fa-bell-slash text-3xl block mb-2 text-slate-300"></i>
                No notifications available.
            </div>`;
        }

        resetUnreadBadge();

        const formData = new FormData();
        formData.append('action', 'clear_all_notifications');

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        });
    }
</script>
</body>
</html>





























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
            background: #ffffff;
            padding: 12px 14px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border: 1px solid #e5e7eb;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            animation: toastSlideUp 0.3s ease-out;
            z-index: 100000;
         ">
        <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 1px solid #e5e7eb;">
            <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div style="flex: 1; overflow: hidden;">
            <div id="toastSender" style="font-weight: 700; font-size: 13px; color: #1f2937; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                Sender
            </div>
            <div id="toastMessage" style="font-size: 12px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">
                Message preview...
            </div>
        </div>
    </div>

    <!-- Main Floating Trigger Button Wrapper -->
    <div style="position: relative; display: inline-block;">
        
        <!-- Dynamic Unread Counter Badge -->
        <span 
            id="chatUnreadBadge"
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
                box-shadow: 0 3px 8px rgba(0,0,0,0.3);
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
                background: #ffffff;
                border: 2px solid #e5e7eb;
                border-radius: 50%;
                width: 60px;
                height: 60px;
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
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
    // Save current URL as previous page location
    sessionStorage.setItem('chat_return_url', window.location.href);

    // Reset unread counter UI
    const badge = document.getElementById('chatUnreadBadge');
    if (badge) {
        badge.innerText = '0';
        badge.style.display = 'none';
    }

    // Redirect to chat page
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

            const badge = document.getElementById('chatUnreadBadge');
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
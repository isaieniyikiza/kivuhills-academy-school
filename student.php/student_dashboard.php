<?php
session_start();

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

require_once '../db.php';

$studentId   = $_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
$studentCode = $_SESSION['student_code'] ?? '';
$className   = $_SESSION['class_name'] ?? '';

/* AJAX Notification Handlers */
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
$profileImage = 'https://ui-avatars.com/api/?name=' . urlencode($studentName) . '&background=3b82f6&color=ffffff&bold=true&size=128';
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
               (SELECT COUNT(*) FROM questions WHERE assessment_id = a.id) as question_count,
               (SELECT COUNT(*) FROM student_answers WHERE assessment_id = a.id AND student_id = :student_id) as answered_count,
               (SELECT score_percentage FROM student_results WHERE assessment_id = a.id AND student_id = :student_id) as score,
               (SELECT status FROM student_sessions WHERE assessment_id = a.id AND student_id = :student_id ORDER BY id DESC LIMIT 1) as session_status
        FROM assessments a
        WHERE a.status = 'published'
        ORDER BY a.created_at DESC
    ");
    $stmt->execute([':student_id' => $studentId]);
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
    <title>Dashboard · KIVUHILLS ACADEMY</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            background-color: #0f172a;
            background-image: 
                radial-gradient(at 0% 0%, rgba(37, 99, 235, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(99, 102, 241, 0.15) 0px, transparent 50%);
            background-attachment: fixed;
            min-height: 100vh;
            color: #f8fafc;
        }
        .glass-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1.5rem;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .glass-card:hover {
            border-color: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        .gradient-btn {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .gradient-btn:hover {
            opacity: 0.95;
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.6);
            transform: translateY(-1px);
        }
        .bottom-nav {
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .nav-item {
            transition: all 0.2s ease;
        }
        .nav-item.active {
            color: #60a5fa;
        }
        .nav-item.active i {
            transform: translateY(-2px);
            filter: drop-shadow(0 4px 8px rgba(96, 165, 250, 0.5));
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
    </style>
</head>
<body class="pb-28 pt-6 px-4 sm:px-6">

<!-- Notifications Modal -->
<div id="notifModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-md z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4 transition-all">
    <div class="glass-card max-w-md w-full p-6 max-h-[85vh] flex flex-col rounded-t-3xl sm:rounded-2xl border border-slate-700/50">
        <div class="flex items-center justify-between pb-4 border-b border-slate-700/50">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-400 flex items-center justify-center">
                    <i class="fa-solid fa-bell"></i>
                </div>
                <h3 class="font-bold text-slate-100 text-base">Notifications</h3>
            </div>
            <div class="flex items-center gap-3">
                <?php if (!empty($notifications)): ?>
                    <button onclick="clearAllNotifications()" class="text-xs font-bold text-rose-400 hover:text-rose-300 transition">Clear All</button>
                <?php endif; ?>
                <button onclick="closeNotifModal()" class="text-slate-400 hover:text-slate-200 p-1 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
        </div>

        <div class="space-y-3 overflow-y-auto pt-4 pr-1" id="modalNotifList">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-12 text-slate-400 text-xs font-medium" id="emptyNotifMsg">
                    <i class="fa-solid fa-bell-slash text-4xl block mb-3 text-slate-600"></i>
                    No notifications available.
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <div class="p-4 bg-slate-800/50 hover:bg-slate-800/80 rounded-xl transition cursor-pointer border border-slate-700/40 group" 
                         id="notif_item_<?php echo $n['id']; ?>" 
                         onclick="deleteNotification(<?php echo $n['id']; ?>)">
                        <div class="flex justify-between items-start gap-2 mb-1">
                            <h4 class="font-bold text-slate-200 text-xs group-hover:text-blue-400 transition"><?php echo htmlspecialchars($n['title']); ?></h4>
                            <span class="text-[10px] text-slate-500 shrink-0"><?php echo date('M d, H:i', strtotime($n['created_at'])); ?></span>
                        </div>
                        <p class="text-[11px] text-slate-400 leading-normal"><?php echo htmlspecialchars($n['message']); ?></p>
                        <p class="text-[10px] text-rose-400 mt-2 font-semibold opacity-0 group-hover:opacity-100 transition flex items-center gap-1">
                            <i class="fa-solid fa-trash-can"></i> Tap to clear
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Financial Statements Modal -->
<div id="accountantModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-md z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4 transition-all">
    <div class="glass-card max-w-lg w-full p-6 max-h-[85vh] flex flex-col rounded-t-3xl sm:rounded-2xl border border-slate-700/50">
        <div class="flex items-center justify-between pb-4 border-b border-slate-700/50">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <h3 class="font-bold text-slate-100 text-base">Financial Overview</h3>
            </div>
            <div class="flex items-center gap-2">
                <span class="bg-emerald-500/10 text-emerald-400 text-xs font-bold px-3 py-1 rounded-full border border-emerald-500/20"><?php echo count($transactions); ?> Records</span>
                <button onclick="closeAccountantModal()" class="text-slate-400 hover:text-slate-200 p-1 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
        </div>

        <div class="space-y-3 overflow-y-auto pt-4 pr-1">
            <?php if (empty($transactions)): ?>
                <div class="text-center py-12 text-slate-400 text-xs font-medium">
                    <i class="fa-solid fa-receipt text-4xl block mb-3 text-slate-600"></i>
                    No financial records found.
                </div>
            <?php else: ?>
                <?php foreach ($transactions as $t): 
                    $total = (float)($t['total_amount'] ?? 0);
                    $settled = (float)($t['amount_settled'] ?? 0);
                    $pct = $total > 0 ? round(($settled / $total) * 100) : 0;
                    $transactionName = !empty($t['transaction_name']) ? $t['transaction_name'] : 
                                       (!empty($t['title']) ? $t['title'] : 
                                       (!empty($t['description']) ? $t['description'] : 'Fee Structure'));
                ?>
                    <div class="p-4 rounded-xl bg-slate-800/50 border border-slate-700/40 space-y-3">
                        <div class="flex justify-between items-center">
                            <h4 class="font-bold text-slate-200 text-xs capitalize"><?php echo htmlspecialchars($transactionName); ?></h4>
                            <span class="bg-emerald-500/10 text-emerald-400 text-[10px] font-bold px-2.5 py-1 rounded-full border border-emerald-500/20">Active Fee</span>
                        </div>
                        <div class="w-full bg-slate-700/50 h-2 rounded-full overflow-hidden">
                            <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full transition-all duration-500" style="width: <?php echo min($pct, 100); ?>%"></div>
                        </div>
                        <div class="flex justify-between items-center text-[11px] font-medium text-slate-400">
                            <span>$<?php echo number_format($settled, 2); ?> / $<?php echo number_format($total, 2); ?></span>
                            <span class="text-slate-200 font-bold"><?php echo $pct; ?>% Settled</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Main App Container -->
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header Section -->
    <header class="glass-card p-4 sm:p-5 flex items-center justify-between">
        <div class="flex items-center gap-4">
            <div class="relative">
                <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Profile" class="w-12 h-12 rounded-2xl object-cover ring-2 ring-blue-500/30 shadow-md">
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-slate-900 rounded-full"></span>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-base font-extrabold text-slate-100 leading-tight"><?php echo htmlspecialchars($studentName); ?></h1>
                    <span class="text-[10px] bg-blue-500/10 text-blue-400 font-bold px-2 py-0.5 rounded-md border border-blue-500/20">KIVUHILLS ACADEMY</span>
                </div>
                <p class="text-xs font-medium text-slate-400 mt-0.5">
                    <?php echo $className ? htmlspecialchars($className) : 'Student Portal'; ?>
                    <?php if ($studentCode): ?> • <span class="font-mono text-slate-300"><?php echo htmlspecialchars($studentCode); ?></span><?php endif; ?>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button onclick="openNotifModal()" class="relative p-3 text-slate-300 hover:text-white hover:bg-slate-800/60 rounded-xl transition">
                <i class="fa-regular fa-bell text-lg"></i>
                <span id="unreadBadge" class="<?php echo $unread_count > 0 ? '' : 'hidden'; ?> absolute top-2 right-2 bg-rose-500 text-white text-[9px] font-extrabold h-4 min-w-[16px] px-1 rounded-full flex items-center justify-center">
                    <?php echo $unread_count; ?>
                </span>
            </button>
            <a href="?logout=1" title="Sign Out" class="p-3 text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 rounded-xl transition">
                <i class="fa-solid fa-arrow-right-from-bracket text-base"></i>
            </a>
        </div>
    </header>

    <!-- Key Metrics Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Available</span>
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm border border-blue-500/20">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-slate-100"><?php echo $availableCount; ?></span>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Completed</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm border border-emerald-500/20">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-slate-100"><?php echo $completedCount; ?></span>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">In Progress</span>
                <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center text-sm border border-amber-500/20">
                    <i class="fa-solid fa-spinner"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-slate-100"><?php echo $inProgressCount; ?></span>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Avg Score</span>
                <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-sm border border-indigo-500/20">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-slate-100"><?php
                $scores = array_filter(array_column($assessments, 'score'), function($s) { return $s !== null; });
                echo count($scores) > 0 ? round(array_sum($scores) / count($scores)) . '%' : '--';
            ?></span>
        </div>
    </div>

    <!-- Active Assessments Section -->
    <section class="glass-card p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm border border-blue-500/20">
                    <i class="fa-solid fa-file-pen"></i>
                </div>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-100">Assessments</h2>
                    <p class="text-[11px] text-slate-400 font-medium">Available tests and assigned tasks</p>
                </div>
            </div>
            <a href="student_assessment.php" class="gradient-btn text-white text-xs font-bold py-2 px-4 rounded-xl flex items-center gap-2">
                <i class="fa-solid fa-key text-xs"></i> Enter Code
            </a>
        </div>

        <?php if (count($assessments) === 0): ?>
            <div class="flex flex-col items-center justify-center py-10 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-800/50 flex items-center justify-center text-slate-500 mb-3 border border-slate-700/40">
                    <i class="fa-solid fa-inbox text-lg"></i>
                </div>
                <p class="text-xs font-semibold text-slate-400">No assessments found.</p>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($assessments as $a): 
                    $qCount = (int)$a['question_count'];
                    $ansCount = (int)$a['answered_count'];
                    $isCompleted = $ansCount >= $qCount && $qCount > 0;
                ?>
                    <div class="p-4 rounded-xl bg-slate-800/40 border border-slate-700/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:border-slate-600/50 transition">
                        <div class="space-y-1">
                            <h3 class="text-xs font-extrabold text-slate-200"><?php echo htmlspecialchars($a['name']); ?></h3>
                            <p class="text-[11px] text-slate-400">
                                Teacher: <span class="font-semibold text-slate-300"><?php echo htmlspecialchars($a['teacher'] ?? 'N/A'); ?></span> • Code: <span class="font-mono font-bold text-blue-400"><?php echo htmlspecialchars($a['access_code'] ?? ''); ?></span>
                            </p>
                        </div>
                        <a href="student_assessment.php" class="self-end sm:self-center gradient-btn text-white text-[11px] font-bold py-1.5 px-4 rounded-lg">
                            <?php echo $isCompleted ? 'Review' : 'Start Assessment'; ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Financial Overview Section -->
    <section class="glass-card p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm border border-emerald-500/20">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-100">Financial Overview</h2>
                    <p class="text-[11px] text-slate-400 font-medium">Summary of tuition & fee payments</p>
                </div>
            </div>
            <button onclick="openAccountantModal()" class="text-xs font-bold text-blue-400 hover:text-blue-300 transition">View All</button>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="text-center py-8 text-slate-400 text-xs font-medium">
                No financial records available.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <?php foreach (array_slice($transactions, 0, 2) as $t): 
                    $total = (float)($t['total_amount'] ?? 0);
                    $settled = (float)($t['amount_settled'] ?? 0);
                    $pct = $total > 0 ? round(($settled / $total) * 100) : 0;
                    $transactionName = !empty($t['transaction_name']) ? $t['transaction_name'] : 
                                       (!empty($t['title']) ? $t['title'] : 
                                       (!empty($t['description']) ? $t['description'] : 'Fee Item'));
                ?>
                    <div class="p-4 rounded-xl bg-slate-800/40 border border-slate-700/40 space-y-2.5">
                        <div class="flex justify-between items-center">
                            <h3 class="font-extrabold text-slate-200 text-xs capitalize"><?php echo htmlspecialchars($transactionName); ?></h3>
                            <span class="bg-amber-500/10 text-amber-400 text-[10px] font-bold px-2 py-0.5 rounded-full border border-amber-500/20"><?php echo $pct >= 100 ? 'Paid' : 'Due'; ?></span>
                        </div>
                        <div class="w-full bg-slate-700/50 h-1.5 rounded-full overflow-hidden">
                            <div class="bg-emerald-400 h-full rounded-full transition-all duration-300" style="width: <?php echo min($pct, 100); ?>%"></div>
                        </div>
                        <div class="flex justify-between items-center text-[10px] font-semibold text-slate-400">
                            <span>$<?php echo number_format($settled, 2); ?> / $<?php echo number_format($total, 2); ?></span>
                            <span class="text-slate-200 font-extrabold"><?php echo $pct; ?>%</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>

<!-- Modern Bottom Floating Dock Navigation -->
<div class="fixed bottom-4 inset-x-0 z-40 flex justify-center px-4">
    <nav class="bottom-nav rounded-2xl p-2 max-w-md w-full flex items-center justify-around shadow-2xl">
        <a href="#" class="nav-item active flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-chart-pie text-lg"></i>
            <span class="text-[10px] font-bold">Home</span>
        </a>
        
        <a href="student_marks.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-graduation-cap text-lg"></i>
            <span class="text-[10px] font-bold">Marks</span>
        </a>

        <a href="student_assessment.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-file-pen text-lg"></i>
            <span class="text-[10px] font-bold">Tests</span>
        </a>
        <a href="finance.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-wallet text-lg"></i>
            <span class="text-[10px] font-bold">Finance</span>
        </a>

        <a href="student_attendance.php"
           class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-calendar-check text-lg"></i>
            <span class="text-[10px] font-bold">Attendance</span>
        </a>

        <a href="leadership.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-people-group text-lg"></i>
            <span class="text-[10px] font-bold">Leadership</span>
        </a>
        <button onclick="openNotifModal()" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition relative">
            <i class="fa-solid fa-bell text-lg"></i>
            <span class="text-[10px] font-bold">Alerts</span>
            <?php if ($unread_count > 0): ?>
                <span class="absolute top-1 right-3 bg-rose-500 rounded-full w-2 h-2 ring-2 ring-slate-900"></span>
            <?php endif; ?>
        </button>
    </nav>
</div>

<!-- Footer -->
<footer class="text-center text-[10px] font-semibold text-slate-500 py-6 mb-16">
    KIVUHILLS ACADEMY • Student Assessment Portal
</footer>

<script>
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
            list.innerHTML = `<div class="text-center py-12 text-slate-400 text-xs font-medium" id="emptyNotifMsg">
                <i class="fa-solid fa-bell-slash text-4xl block mb-3 text-slate-600"></i>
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
            list.innerHTML = `<div class="text-center py-12 text-slate-400 text-xs font-medium" id="emptyNotifMsg">
                <i class="fa-solid fa-bell-slash text-4xl block mb-3 text-slate-600"></i>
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
<?php require_once __DIR__ . '/../assistant_widget.php'; ?>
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
    const badge = document.getElementById('unreadBadge');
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
<?php
session_start();

// ============================================================================
// AUTHENTICATION
// ============================================================================

if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

require_once '../db.php';

$studentId   = (int) $_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
$studentCode = $_SESSION['student_code'] ?? '';
$className   = $_SESSION['class_name'] ?? '';

// ============================================================================
// FETCH STUDENT INFO & PHOTO
// ============================================================================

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

// ============================================================================
// FETCH FINANCIAL TRANSACTIONS
// ============================================================================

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
        $total_due += (float)($t['total_amount'] ?? 0);
        $total_paid += (float)($t['amount_settled'] ?? 0);
    }
} catch (PDOException $e) {}

$balance_remaining = max(0, $total_due - $total_paid);
$overall_percentage = $total_due > 0 ? round(($total_paid / $total_due) * 100) : 0;

// ============================================================================
// FETCH NOTIFICATIONS
// ============================================================================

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

// ============================================================================
// LOGOUT HANDLER
// ============================================================================

if (isset($_GET['logout'])) {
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
    <title>Financial Overview · KIVUHILLS ACADEMY</title>
    
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js Engine -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body {
            background-color: #0f172a;
            background-image: 
                radial-gradient(at 0% 0%, rgba(16, 185, 129, 0.12) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(37, 99, 235, 0.12) 0px, transparent 50%);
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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.35);
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .gradient-btn:hover {
            opacity: 0.95;
            box-shadow: 0 6px 20px rgba(16, 185, 129, 0.5);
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
            color: #34d399;
        }
        .nav-item.active i {
            transform: translateY(-2px);
            filter: drop-shadow(0 4px 8px rgba(52, 211, 153, 0.5));
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }

        @media print {
            .no-print, .bottom-nav, #notifModal { display: none !important; }
            body { background: white !important; color: #0f172a !important; padding: 0 !important; }
            .glass-card { background: white !important; border: 1px solid #e2e8f0 !important; box-shadow: none !important; color: #0f172a !important; }
            .text-slate-100, .text-slate-200, .text-slate-300, .text-slate-400 { color: #0f172a !important; }
        }
    </style>
</head>
<body class="pb-28 pt-6 px-4 sm:px-6">

<!-- Notifications Modal -->
<div id="notifModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-md z-50 hidden flex items-end sm:items-center justify-center p-0 sm:p-4 transition-all no-print">
    <div class="glass-card max-w-md w-full p-6 max-h-[85vh] flex flex-col rounded-t-3xl sm:rounded-2xl border border-slate-700/50">
        <div class="flex items-center justify-between pb-4 border-b border-slate-700/50">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center">
                    <i class="fa-solid fa-bell"></i>
                </div>
                <h3 class="font-bold text-slate-100 text-base">Notifications</h3>
            </div>
            <button onclick="closeNotifModal()" class="text-slate-400 hover:text-slate-200 p-1 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
        </div>

        <div class="space-y-3 overflow-y-auto pt-4 pr-1">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-12 text-slate-400 text-xs font-medium">
                    <i class="fa-solid fa-bell-slash text-4xl block mb-3 text-slate-600"></i>
                    No notifications available.
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $n): ?>
                    <div class="p-4 bg-slate-800/50 rounded-xl border border-slate-700/40">
                        <div class="flex justify-between items-start gap-2 mb-1">
                            <h4 class="font-bold text-slate-200 text-xs"><?php echo htmlspecialchars($n['title']); ?></h4>
                            <span class="text-[10px] text-slate-500 shrink-0"><?php echo date('M d, H:i', strtotime($n['created_at'])); ?></span>
                        </div>
                        <p class="text-[11px] text-slate-400 leading-normal"><?php echo htmlspecialchars($n['message']); ?></p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Main Container -->
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header Navbar -->
    <header class="glass-card p-4 sm:p-5 flex items-center justify-between no-print">
        <div class="flex items-center gap-3">
            <a href="student_dashboard.php" class="p-2.5 bg-slate-800/60 hover:bg-slate-800 text-slate-300 hover:text-white rounded-xl border border-slate-700/50 transition flex items-center justify-center">
                <i class="fa-solid fa-arrow-left text-base"></i>
            </a>
            <div>
                <h1 class="text-base font-extrabold text-slate-100 leading-tight">Financial Portal</h1>
                <p class="text-xs font-medium text-slate-400">Fee Accounts & Payment Analytics</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button onclick="openNotifModal()" class="relative p-3 text-slate-300 hover:text-white hover:bg-slate-800/60 rounded-xl transition">
                <i class="fa-regular fa-bell text-lg"></i>
                <?php if ($unread_count > 0): ?>
                    <span class="absolute top-2 right-2 bg-rose-500 text-white text-[9px] font-extrabold h-4 min-w-[16px] px-1 rounded-full flex items-center justify-center">
                        <?php echo $unread_count; ?>
                    </span>
                <?php endif; ?>
            </button>

            <button onclick="window.print()" class="gradient-btn text-white text-xs font-bold py-2.5 px-4 rounded-xl flex items-center gap-2">
                <i class="fa-solid fa-print text-xs"></i>
                <span class="hidden sm:inline">Print Statement</span>
            </button>
        </div>
    </header>

    <!-- Account Owner Summary Card -->
    <div class="glass-card p-5 sm:p-6 space-y-4">
        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 text-center sm:text-left">
            <div class="relative">
                <img src="<?php echo htmlspecialchars($profileImage); ?>" alt="Profile" class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl object-cover ring-2 ring-emerald-500/30 shadow-md">
                <span class="absolute -bottom-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-slate-900 rounded-full"></span>
            </div>
            
            <div class="flex-1 space-y-2">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-100"><?php echo htmlspecialchars($studentName); ?></h2>
                        <p class="text-xs font-medium text-slate-400">
                            Class: <span class="text-slate-200 font-semibold"><?php echo htmlspecialchars($className ? $className : 'Student'); ?></span>
                        </p>
                    </div>
                    <span class="inline-flex items-center justify-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 self-center sm:self-auto">
                        Status: <?php echo $balance_remaining == 0 && $total_due > 0 ? 'Fully Cleared' : 'Active Account'; ?>
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-slate-700/50">
                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Student ID</span>
                        <span class="text-xs font-bold text-slate-200 font-mono"><?php echo htmlspecialchars($studentCode ? $studentCode : 'N/A'); ?></span>
                    </div>

                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Total Invoiced</span>
                        <span class="text-xs font-bold text-slate-100">$<?php echo number_format($total_due, 2); ?></span>
                    </div>

                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Total Paid</span>
                        <span class="text-xs font-bold text-emerald-400">$<?php echo number_format($total_paid, 2); ?></span>
                    </div>

                    <div class="bg-slate-800/40 p-2.5 rounded-xl border border-slate-700/30">
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 font-bold block">Outstanding</span>
                        <span class="text-xs font-bold text-rose-400">$<?php echo number_format($balance_remaining, 2); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Financial Analytics Graph Card -->
    <div class="glass-card p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-700/50 pb-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm border border-emerald-500/20">
                    <i class="fa-solid fa-chart-pie"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-100">Fee Distribution Analytics</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Visual proportion of paid vs remaining balance</p>
                </div>
            </div>
            <span class="text-xs font-bold text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-full">
                <?php echo $overall_percentage; ?>% Settled
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center pt-2">
            <!-- Donut Chart Container -->
            <div class="relative flex items-center justify-center h-52">
                <canvas id="financeChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                    <span class="text-2xl font-extrabold text-slate-100"><?php echo $overall_percentage; ?>%</span>
                    <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Paid Ratio</span>
                </div>
            </div>
<!-- C:\server\htdocs\nyacyina\student.php\finance.php -->
            <!-- Graph Legend & Breakdown -->
            <div class="space-y-3">
                <div class="p-3 bg-slate-800/50 rounded-xl border border-slate-700/40 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-3.5 h-3.5 rounded-full bg-emerald-500 shadow-lg shadow-emerald-500/30"></div>
                        <span class="text-xs font-bold text-slate-200">Amount Settled</span>
                    </div>
                    <span class="text-xs font-extrabold text-emerald-400">$<?php echo number_format($total_paid, 2); ?></span>
                </div>

                <div class="p-3 bg-slate-800/50 rounded-xl border border-slate-700/40 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-3.5 h-3.5 rounded-full bg-rose-500 shadow-lg shadow-rose-500/30"></div>
                        <span class="text-xs font-bold text-slate-200">Outstanding Balance</span>
                    </div>
                    <span class="text-xs font-extrabold text-rose-400">$<?php echo number_format($balance_remaining, 2); ?></span>
                </div>

                <div class="p-3 bg-slate-800/30 rounded-xl border border-slate-700/30 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-3.5 h-3.5 rounded-full bg-slate-600"></div>
                        <span class="text-xs font-bold text-slate-400">Total Account Invoiced</span>
                    </div>
                    <span class="text-xs font-extrabold text-slate-200">$<?php echo number_format($total_due, 2); ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Key Metrics Grid -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total Billed</span>
                <div class="w-8 h-8 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-sm border border-blue-500/20">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-slate-100">$<?php echo number_format($total_due, 2); ?></span>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Amount Settled</span>
                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm border border-emerald-500/20">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-emerald-400">$<?php echo number_format($total_paid, 2); ?></span>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Balance Due</span>
                <div class="w-8 h-8 rounded-xl bg-rose-500/10 text-rose-400 flex items-center justify-center text-sm border border-rose-500/20">
                    <i class="fa-solid fa-hourglass-half"></i>
                </div>
            </div>
            <span class="text-2xl font-extrabold text-rose-400">$<?php echo number_format($balance_remaining, 2); ?></span>
        </div>

        <div class="glass-card p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Settlement Rate</span>
                <div class="w-8 h-8 rounded-xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-sm border border-indigo-500/20">
                    <i class="fa-solid fa-percent"></i>
                </div>
            </div>
            <div class="space-y-1">
                <span class="text-2xl font-extrabold text-slate-100"><?php echo $overall_percentage; ?>%</span>
                <div class="w-full bg-slate-700/50 h-1.5 rounded-full overflow-hidden">
                    <div class="bg-emerald-400 h-full rounded-full" style="width: <?php echo min(100, $overall_percentage); ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Transactions & Invoices Section -->
    <section class="glass-card p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center text-sm border border-emerald-500/20">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-slate-100">Fee Statement</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Assigned transactions and payment records</p>
                </div>
            </div>
            <span class="bg-slate-800/80 text-slate-300 text-[10px] font-bold px-3 py-1 rounded-full border border-slate-700/50">
                <?php echo count($transactions); ?> Invoices
            </span>
        </div>

        <?php if (empty($transactions)): ?>
            <div class="flex flex-col items-center justify-center py-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-slate-800/50 flex items-center justify-center text-slate-500 mb-3 border border-slate-700/40">
                    <i class="fa-solid fa-folder-open text-xl"></i>
                </div>
                <p class="text-xs font-semibold text-slate-400">No financial invoices found for your account.</p>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($transactions as $t): 
                    $total = (float)($t['total_amount'] ?? 0);
                    $settled = (float)($t['amount_settled'] ?? 0);
                    $rem = max(0, $total - $settled);
                    $pct = $total > 0 ? round(($settled / $total) * 100) : 0;
                    $transactionName = !empty($t['transaction_name']) ? $t['transaction_name'] : 
                                       (!empty($t['title']) ? $t['title'] : 
                                       (!empty($t['description']) ? $t['description'] : 'School Fee'));
                ?>
                    <div class="p-4 rounded-xl bg-slate-800/40 border border-slate-700/40 space-y-3 hover:border-slate-600/50 transition">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h4 class="font-extrabold text-slate-200 text-xs capitalize"><?php echo htmlspecialchars($transactionName); ?></h4>
                                <span class="text-[10px] text-slate-400">Issue Date: <?php echo date('M d, Y', strtotime($t['created_at'] ?? 'now')); ?></span>
                            </div>
                            <span class="self-start sm:self-auto text-[10px] font-extrabold px-2.5 py-1 rounded-full border <?php echo $pct >= 100 ? 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20' : 'bg-amber-500/10 text-amber-400 border-amber-500/20'; ?>">
                                <?php echo $pct >= 100 ? 'Paid in Full' : 'Pending Settlement'; ?>
                            </span>
                        </div>

                        <div class="w-full bg-slate-700/50 h-2 rounded-full overflow-hidden">
                            <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full transition-all duration-500" style="width: <?php echo min(100, $pct); ?>%"></div>
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-[11px] font-medium pt-1">
                            <div>
                                <span class="text-slate-400 block text-[10px]">Total Fee</span>
                                <span class="text-slate-200 font-bold">$<?php echo number_format($total, 2); ?></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">Paid</span>
                                <span class="text-emerald-400 font-bold">$<?php echo number_format($settled, 2); ?></span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-[10px]">Remaining</span>
                                <span class="text-rose-400 font-bold">$<?php echo number_format($rem, 2); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>

<!-- Bottom Navigation Dock -->
<div class="fixed bottom-4 inset-x-0 z-40 flex justify-center px-4 no-print">
    <nav class="bottom-nav rounded-2xl p-2 max-w-md w-full flex items-center justify-around shadow-2xl">
        <a href="student_dashboard.php" class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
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

        <a href="finance.php" class="nav-item active flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-wallet text-lg"></i>
            <span class="text-[10px] font-bold">Finance</span>
        </a>
         <a href="student_attendance.php"
           class="nav-item text-slate-400 hover:text-slate-200 flex flex-col items-center gap-1 py-1.5 px-3 rounded-xl hover:bg-slate-800/50 transition">
            <i class="fa-solid fa-calendar-check text-lg"></i>
            <span class="text-[10px] font-bold">Attendance</span>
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
<footer class="text-center text-[10px] font-semibold text-slate-500 py-6 mb-16 no-print">
    KIVUHILLS ACADEMY • Student Financial Management
</footer>

<script>
    function openNotifModal() {
        document.getElementById('notifModal').classList.remove('hidden');
    }

    function closeNotifModal() {
        document.getElementById('notifModal').classList.add('hidden');
    }

    // Chart.js Donut Graph Initializer
    document.addEventListener('DOMContentLoaded', function () {
        const ctx = document.getElementById('financeChart').getContext('2d');
        const paidAmount = <?php echo $total_paid; ?>;
        const remainingAmount = <?php echo $balance_remaining; ?>;
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Settled', 'Remaining'],
                datasets: [{
                    data: [
                        paidAmount > 0 || remainingAmount > 0 ? paidAmount : 1,
                        paidAmount > 0 || remainingAmount > 0 ? remainingAmount : 0
                    ],
                    backgroundColor: ['#10b981', '#f43f5e'],
                    borderColor: '#1e293b',
                    borderWidth: 4,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '78%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.label + ': $' + context.raw.toFixed(2);
                            }
                        }
                    }
                }
            }
        });
    });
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

<?php
session_start();

// ============================================================================
// AUTHENTICATION & SECURITY
// ============================================================================
if (!isset($_SESSION['parent_id']) || !isset($_SESSION['parent_student_id'])) {
    header("Location: parent_login.php");
    exit();
}

require_once '../db.php';

$parent_id  = (int) $_SESSION['parent_id'];
$student_id = (int) $_SESSION['parent_student_id'];

// ============================================================================
// FETCH LOGGED-IN PARENT DETAILS FROM DATABASE
// ============================================================================
$parent_name = 'Parent User';
try {
    $parentStmt = $pdo->prepare("SELECT username, full_name, email FROM parents WHERE id = ? LIMIT 1");
    $parentStmt->execute([$parent_id]);
    $parentData = $parentStmt->fetch(PDO::FETCH_ASSOC);

    if ($parentData) {
        if (!empty($parentData['full_name'])) {
            $parent_name = $parentData['full_name'];
        } elseif (!empty($parentData['username'])) {
            $parent_name = $parentData['username'];
        } elseif (!empty($parentData['email'])) {
            $parent_name = $parentData['email'];
        }
    }
} catch (Exception $e) {
    $parent_name = 'Parent User';
}

// ============================================================================
// FETCH ASSIGNED STUDENT
// ============================================================================
$stmt = $pdo->prepare("
    SELECT s.*, c.class_name
    FROM students s
    LEFT JOIN classes c ON c.id = s.class_id
    WHERE s.id = ?
    LIMIT 1
");

$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    session_destroy();
    die("Assigned student record was not found.");
}

// ============================================================================
// GET TRANSACTIONS ASSIGNED TO THIS CHILD
// ============================================================================
$transactions = [];
$total_due = 0;
$total_paid = 0;
$total_remaining = 0;

try {
    $stmt = $pdo->prepare("
        SELECT t.*, ta.id AS assignee_id, ta.amount_settled
        FROM transaction_assignees ta
        INNER JOIN transactions t ON ta.transaction_id = t.id
        WHERE ta.user_id = ? AND ta.user_type = 'student'
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$student_id]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($transactions as $transaction) {
        $total_amount = (float) ($transaction['total_amount'] ?? 0);
        $amount_settled = (float) ($transaction['amount_settled'] ?? 0);

        $total_due += $total_amount;
        $total_paid += $amount_settled;
    }

    $total_remaining = max(0, $total_due - $total_paid);
} catch (PDOException $e) {
    $transactions = [];
}

// Overall Payment Percentage Calculation
$overall_percentage = $total_due > 0 ? min(100, round(($total_paid / $total_due) * 100)) : 0;

$photo = !empty($student['photo'])
    ? '/nyacyina/admin/' . ltrim($student['photo'], '/')
    : '/nyacyina/admin/uploads/default.png';

$current_date = date('l, F j, Y');
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Portal - Finances</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade-in {
            animation: fadeIn 0.4s ease-out forwards;
        }

        @media print {
            .no-print { display: none !important; }
            html, body {
                height: 100% !important;
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .print-page {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                width: 100% !important;
            }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen text-slate-800 antialiased p-2 sm:p-5 flex flex-col justify-between">

    <!-- TOP HEADER & NAVIGATION LINKS -->
    <header class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 no-print mb-3">
        <div class="flex flex-col md:flex-row items-center justify-between gap-4">
            
            <div class="flex items-center gap-3 w-full md:w-auto justify-between md:justify-start">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-sky-600 text-white flex items-center justify-center font-bold shadow-md shadow-sky-200">
                        <i class="fa-solid fa-user-tie text-base"></i>
                    </div>
                    <div>
                        <h1 class="font-extrabold text-slate-900 text-base leading-tight"><?= htmlspecialchars($parent_name) ?></h1>
                        <p class="text-[11px] text-slate-400 font-medium"><?= htmlspecialchars($current_date) ?></p>
                    </div>
                </div>

                <a href="parent_logout.php" class="p-2 text-rose-500 hover:bg-rose-50 rounded-xl transition text-xs font-bold md:hidden">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                </a>
            </div>

            <!-- MENU LINKS (Finances Highlighted) -->
            <nav id="horizontalNav" class="flex items-center justify-center gap-4 sm:gap-6 text-xs font-bold text-slate-600 w-full md:w-auto border-t border-b md:border-none py-2 md:py-0 border-slate-100">
                <a href="/nyacyina/parent/parent_dashboard.php" class="hover:text-sky-600 transition pb-1">Overview</a>
                <a href="/nyacyina/parent/parent_student_marks.php" class="hover:text-sky-600 transition pb-1">Academic Summary</a>
                <a href="parent_student_attendance.php" class="hover:text-sky-600 transition pb-1">Attendance</a>

                <a href="/nyacyina/parent/parent_transactions.php" class="text-sky-600 border-b-2 border-sky-600 pb-1">Finances</a>
            </nav>

            <div class="hidden md:flex items-center gap-3">
                <button onclick="window.print()" class="px-3.5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl font-bold text-xs shadow-sm transition flex items-center gap-2">
                    <i class="fa-solid fa-print"></i>
                    <span>Print Statement</span>
                </button>

                <a href="parent_logout.php" class="p-2 text-rose-500 hover:bg-rose-50 rounded-xl transition text-xs font-bold flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span>Logout</span>
                </a>
            </div>

        </div>
    </header>

    <!-- MAIN CONTAINER -->
    <main class="print-page bg-white rounded-2xl border border-slate-200 shadow-sm p-3 sm:p-6 flex-1 flex flex-col justify-between gap-4 animate-fade-in">
        
        <!-- HEADER BLOCK -->
        <div class="flex flex-col sm:flex-row items-center justify-between border-b border-slate-100 pb-4 gap-4 text-center sm:text-left">
            <div class="flex flex-col sm:flex-row items-center gap-4">
                <img src="<?= htmlspecialchars($photo) ?>" 
                     class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl object-cover border-2 border-sky-100 shadow-sm" 
                     onerror="this.src='/nyacyina/admin/uploads/default.png'">
                <div>
                    <h2 class="text-lg sm:text-xl font-extrabold text-slate-900"><?= htmlspecialchars($student['student_name']) ?></h2>
                    <p class="text-xs text-slate-500 font-mono">Student Code: <?= htmlspecialchars($student['student_code']) ?></p>
                    <p class="text-xs text-slate-500 font-semibold mt-0.5">Class: <?= htmlspecialchars($student['class_name'] ?? 'N/A') ?></p>
                </div>
            </div>

            <div class="flex sm:flex-col items-center sm:items-end justify-between w-full sm:w-auto gap-2">
                <span class="px-3 py-1 bg-sky-50 text-sky-700 text-xs font-bold rounded-full border border-sky-100">
                    Financial Statement
                </span>
                <span class="text-xs text-slate-400 font-medium">Parent: <strong class="text-slate-700"><?= htmlspecialchars($parent_name) ?></strong></span>
            </div>
        </div>

        <!-- CIRCULAR PROGRESS DASHBOARD SECTION -->
        <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 flex flex-col md:flex-row items-center justify-around gap-6">
            
            <!-- CIRCULAR PROGRESS BAR (From Image) -->
            <div class="flex flex-col items-center">
                <div class="relative w-28 h-28 flex items-center justify-center rounded-full" 
                     style="background: conic-gradient(#f97316 0% <?= $overall_percentage ?>%, #e2e8f0 <?= $overall_percentage ?>% 100%);">
                    <div class="w-20 h-20 bg-white rounded-full flex items-center justify-center shadow-inner">
                        <span class="text-xl font-extrabold text-slate-900"><?= $overall_percentage ?>%</span>
                    </div>
                </div>
                <span class="text-xs font-bold uppercase text-slate-500 mt-2">Overall Paid Progress</span>
            </div>

            <!-- METRIC CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 w-full md:w-3/4">
                <div class="bg-white p-3 rounded-xl border border-slate-200 text-center shadow-sm">
                    <span class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Total Billed</span>
                    <p class="text-lg font-black text-slate-800 mt-0.5"><?= number_format($total_due, 2) ?></p>
                </div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 text-center shadow-sm">
                    <span class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Total Paid</span>
                    <p class="text-lg font-black text-emerald-600 mt-0.5"><?= number_format($total_paid, 2) ?></p>
                </div>
                <div class="bg-white p-3 rounded-xl border border-slate-200 text-center shadow-sm">
                    <span class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Remaining Balance</span>
                    <p class="text-lg font-black text-rose-600 mt-0.5"><?= number_format($total_remaining, 2) ?></p>
                </div>
            </div>

        </div>

        <!-- TRANSACTIONS LIST CONTAINER -->
        <div class="flex-1 flex flex-col">
            <h3 class="font-bold text-slate-900 text-xs uppercase tracking-wider mb-2">Child Fee & Payment Ledger</h3>
            
            <div class="border border-slate-200 rounded-xl overflow-x-auto flex-1">
                <table class="w-full text-left text-xs min-w-[550px]">
                    <thead>
                        <tr class="bg-slate-100 border-b border-slate-200 text-slate-600 uppercase text-[10px] font-bold">
                            <th class="p-2.5">Transaction Title</th>
                            <th class="p-2.5">Date</th>
                            <th class="p-2.5 text-center">Billed</th>
                            <th class="p-2.5 text-center">Paid</th>
                            <th class="p-2.5 text-center">Remaining</th>
                            <th class="p-2.5 text-center">Progress</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        <?php if (count($transactions) > 0): ?>
                            <?php foreach ($transactions as $t): 
                                $total = (float)($t['total_amount'] ?? 0);
                                $settled = (float)($t['amount_settled'] ?? 0);
                                $remaining = max(0, $total - $settled);
                                $percentage = $total > 0 ? min(100, round(($settled / $total) * 100)) : 0;
                            ?>
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="p-2.5 font-bold text-slate-800">
                                        <?= htmlspecialchars($t['transaction_name']) ?>
                                    </td>
                                    <td class="p-2.5 text-slate-500">
                                        <?= date('M d, Y', strtotime($t['created_at'])) ?>
                                    </td>
                                    <td class="p-2.5 text-center font-bold text-slate-800">
                                        <?= number_format($total, 2) ?>
                                    </td>
                                    <td class="p-2.5 text-center font-bold text-emerald-600">
                                        <?= number_format($settled, 2) ?>
                                    </td>
                                    <td class="p-2.5 text-center font-bold text-rose-600">
                                        <?= number_format($remaining, 2) ?>
                                    </td>
                                    <td class="p-2.5 text-center w-44">
                                        <!-- ITEM PROGRESS BAR -->
                                        <div class="flex items-center gap-2">
                                            <div class="w-full bg-slate-200 rounded-full h-3 overflow-hidden">
                                                <div class="h-3 bg-orange-500 rounded-full transition-all duration-500" style="width: <?= $percentage ?>%;"></div>
                                            </div>
                                            <span class="text-[10px] font-bold text-slate-600 min-w-[32px]"><?= $percentage ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="p-6 text-center text-slate-400">No financial transactions assigned yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- FOOTER FOR PRINTING -->
        <div class="pt-2 border-t border-slate-100 flex justify-between items-end text-[10px] text-slate-400">
            <div>
                <p>Parent Account: <strong class="text-slate-600"><?= htmlspecialchars($parent_name) ?></strong></p>
                <p>Generated: <?= date('d M Y') ?></p>
            </div>
            <div class="text-right">
                <div class="h-6 border-b border-slate-300 w-28 sm:w-32 mb-1"></div>
                <p>Bursar Signature</p>
            </div>
        </div>

    </main>

    <!-- FOOTER -->
    <footer class="text-center text-[10px] text-slate-400 no-print pt-2">
        Financial Portal • Student Performance System
    </footer>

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
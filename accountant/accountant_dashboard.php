<?php
session_start();

// Security check - Only accountants can access
if (!isset($_SESSION['accountant_id'])) {
    header("Location: accountant_login.php");
    exit();
}

// Include database connection
include "../db.php";

$accountant_id = $_SESSION['accountant_id'];
$accountant_name = $_SESSION['accountant_name'] ?? 'Accountant';
$accountant_username = $_SESSION['accountant_username'] ?? '';
$accountant_image = $_SESSION['accountant_image'] ?? 'default.png';

// Get accountant's full data
try {
    $stmt = $pdo->prepare("SELECT * FROM accountants WHERE id = ?");
    $stmt->execute([$accountant_id]);
    $accountant = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($accountant && !empty($accountant['full_name'])) {
        $accountant_name = $accountant['full_name'];
    }
} catch (PDOException $e) {
    // Keep session default if query fails
}

/* =========================================================
   DATABASE INITIALIZATION & MIGRATION
   ========================================================= */
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_name VARCHAR(255) NOT NULL,
        total_amount DECIMAL(12,2) NOT NULL,
        transaction_type ENUM('in','out') NOT NULL,
        related_to ENUM('student','teacher') NOT NULL,
        class_id INT NULL,
        all_classes TINYINT(1) DEFAULT 0,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS transaction_assignees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_id INT NOT NULL,
        user_id INT NOT NULL,
        user_type ENUM('student','teacher') NOT NULL,
        amount_settled DECIMAL(12,2) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $checkCol = $pdo->query("SHOW COLUMNS FROM transaction_assignees LIKE 'amount_settled'");
    if ($checkCol && $checkCol->rowCount() === 0) {
        $pdo->exec("ALTER TABLE transaction_assignees ADD COLUMN amount_settled DECIMAL(12,2) DEFAULT 0 AFTER user_type");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        user_type ENUM('student','teacher') NOT NULL,
        transaction_id INT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Migration handled
}

/* =========================================================
   HELPERS
   ========================================================= */
function formatImagePath($path) {
    if (empty($path)) return '/nyacyina/admin/uploads/default.png';
    if (strpos($path, '/nyacyina/admin/') === 0) {
        return $path;
    }
    return '/nyacyina/admin/' . ltrim($path, '/');
}

function getAssigneesDetail($pdo, $transaction_id) {
    $stmt = $pdo->prepare("SELECT * FROM transaction_assignees WHERE transaction_id = ? ORDER BY id ASC");
    $stmt->execute([$transaction_id]);
    $assignees = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $result = [];
    foreach ($assignees as $a) {
        $name = 'Unknown';
        $image = '';
        if ($a['user_type'] === 'student') {
            $s = $pdo->prepare("SELECT student_name, photo FROM students WHERE id = ?");
            $s->execute([$a['user_id']]);
            $u = $s->fetch(PDO::FETCH_ASSOC);
            if ($u) { 
                $name = $u['student_name']; 
                $image = formatImagePath($u['photo'] ?? ''); 
            }
        } else {
            $s = $pdo->prepare("SELECT full_name, profile_image FROM teachers WHERE id = ?");
            $s->execute([$a['user_id']]);
            $u = $s->fetch(PDO::FETCH_ASSOC);
            if ($u) { 
                $name = $u['full_name']; 
                $image = formatImagePath($u['profile_image'] ?? ''); 
            }
        }
        $result[] = [
            'assignee_id'    => $a['id'],
            'user_id'        => $a['user_id'],
            'user_type'      => $a['user_type'],
            'name'           => $name,
            'image'          => $image,
            'amount_settled' => (float)($a['amount_settled'] ?? 0),
        ];
    }
    return $result;
}

/* =========================================================
   TRANSACTION DELETION
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_transaction'])) {
    $delete_id = intval($_POST['transaction_id']);
    try {
        $pdo->beginTransaction();
        
        $stmt1 = $pdo->prepare("DELETE FROM transaction_assignees WHERE transaction_id = ?");
        $stmt1->execute([$delete_id]);

        $stmt2 = $pdo->prepare("DELETE FROM notifications WHERE transaction_id = ?");
        $stmt2->execute([$delete_id]);

        $stmt3 = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
        $stmt3->execute([$delete_id]);

        $pdo->commit();
        $_SESSION['success_message'] = "Transaction deleted successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = "Failed to delete transaction: " . $e->getMessage();
    }
    header("Location: accountant_dashboard.php");
    exit();
}

/* =========================================================
   AJAX ENDPOINTS
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'get_transaction') {
        $tid = intval($_POST['transaction_id']);
        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ?");
        $stmt->execute([$tid]);
        $t = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$t) {
            echo json_encode(['success' => false, 'message' => 'Transaction not found']);
            exit;
        }
        $assignees = getAssigneesDetail($pdo, $tid);
        echo json_encode(['success' => true, 'transaction' => $t, 'assignees' => $assignees]);
        exit;
    }

    if ($_POST['action'] === 'batch_update_payments') {
        $updates = json_decode($_POST['payments'] ?? '[]', true);
        if (!is_array($updates) || empty($updates)) {
            echo json_encode(['success' => false, 'message' => 'No payment changes to save']);
            exit;
        }

        try {
            $pdo->beginTransaction();
            $upd = $pdo->prepare("UPDATE transaction_assignees SET amount_settled = ? WHERE id = ?");
            $n = $pdo->prepare("INSERT INTO notifications (user_id, user_type, transaction_id, title, message) VALUES (?, ?, ?, ?, ?)");
            $getAssignee = $pdo->prepare("
                SELECT ta.*, t.transaction_name, t.total_amount, t.transaction_type 
                FROM transaction_assignees ta 
                JOIN transactions t ON ta.transaction_id = t.id 
                WHERE ta.id = ?
            ");

            foreach ($updates as $item) {
                $assignee_id = intval($item['assignee_id']);
                $amount = floatval($item['amount']);

                $getAssignee->execute([$assignee_id]);
                $row = $getAssignee->fetch(PDO::FETCH_ASSOC);

                if ($row) {
                    $upd->execute([$amount, $assignee_id]);
                    $verb = $row['transaction_type'] === 'in' ? 'paid' : 'received';
                    $msg = "Updated transaction status: $" . number_format($amount, 2) . " out of $" . number_format($row['total_amount'], 2) . " " . $verb . " for \"" . $row['transaction_name'] . "\".";
                    $n->execute([$row['user_id'], $row['user_type'], $row['transaction_id'], 'Transaction Update', $msg]);
                }
            }

            $pdo->commit();
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['action'] === 'undo_payment') {
        $assignee_id = intval($_POST['assignee_id']);

        $stmt = $pdo->prepare("
            SELECT ta.*, t.transaction_name, t.total_amount
            FROM transaction_assignees ta
            JOIN transactions t ON ta.transaction_id = t.id
            WHERE ta.id = ?
        ");
        $stmt->execute([$assignee_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Assignment not found']);
            exit;
        }

        $upd = $pdo->prepare("UPDATE transaction_assignees SET amount_settled = 0 WHERE id = ?");
        $upd->execute([$assignee_id]);

        $msg = "Payment for \"" . $row['transaction_name'] . "\" was reset to $0.00.";
        $n = $pdo->prepare("INSERT INTO notifications (user_id, user_type, transaction_id, title, message) VALUES (?, ?, ?, ?, ?)");
        $n->execute([$row['user_id'], $row['user_type'], $row['transaction_id'], 'Transaction Payment Reset', $msg]);

        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);
    exit;
}

/* =========================================================
   CREATE TRANSACTION
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_transaction'])) {
    try {
        $transaction_name = trim($_POST['transaction_name']);
        $total_amount = floatval($_POST['total_amount']);
        $transaction_type = $_POST['transaction_type'];      
        $related_to = $_POST['related_to'];                  
        $class_id = !empty($_POST['class_id']) ? intval($_POST['class_id']) : null;
        $all_classes = isset($_POST['all_classes']) ? 1 : 0;

        if ($transaction_name === '' || $total_amount <= 0) {
            throw new Exception("Please fill in a valid transaction name and amount.");
        }

        $stmt = $pdo->prepare("INSERT INTO transactions (transaction_name, total_amount, transaction_type, related_to, class_id, all_classes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$transaction_name, $total_amount, $transaction_type, $related_to, $related_to === 'student' ? $class_id : null, $related_to === 'student' ? $all_classes : 0, $accountant_id]);
        $transaction_id = $pdo->lastInsertId();

        $assignee_ids = [];
        if ($related_to === 'student') {
            if ($all_classes) {
                $assignee_ids = $pdo->query("SELECT id FROM students")->fetchAll(PDO::FETCH_COLUMN);
            } elseif ($class_id) {
                $s = $pdo->prepare("SELECT id FROM students WHERE class_id = ?");
                $s->execute([$class_id]);
                $assignee_ids = $s->fetchAll(PDO::FETCH_COLUMN);
            }
        } else {
            $assignee_ids = $pdo->query("SELECT id FROM teachers")->fetchAll(PDO::FETCH_COLUMN);
        }

        if (!empty($assignee_ids)) {
            $assignee_stmt = $pdo->prepare("INSERT INTO transaction_assignees (transaction_id, user_id, user_type, amount_settled) VALUES (?, ?, ?, 0)");
            $notif_stmt = $pdo->prepare("INSERT INTO notifications (user_id, user_type, transaction_id, title, message) VALUES (?, ?, ?, ?, ?)");

            $verb = $transaction_type === 'in' ? 'pay' : 'receive';
            $notif_msg = "A new transaction \"$transaction_name\" was created for you. You need to $verb $" . number_format($total_amount, 2) . ".";

            foreach ($assignee_ids as $uid) {
                $assignee_stmt->execute([$transaction_id, $uid, $related_to]);
                $notif_stmt->execute([$uid, $related_to, $transaction_id, 'New Transaction Assigned', $notif_msg]);
            }
        }

        $_SESSION['success_message'] = "Transaction created successfully! Assigned to " . count($assignee_ids) . " " . $related_to . "(s).";
        header("Location: accountant_dashboard.php");
        exit();
    } catch (Exception $e) {
        $error_message = "Error creating transaction: " . $e->getMessage();
    }
}

// Fetch dashboard stats
$stats = ['students' => 0, 'teachers' => 0, 'transactions' => 0, 'total_volume' => 0];
try {
    $stats['students'] = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $stats['teachers'] = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
    $stats['transactions'] = $pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
    $stats['total_volume'] = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM transactions")->fetchColumn();
} catch (PDOException $e) {}

// Fetch transactions
$transactions = [];
try {
    $stmt = $pdo->query("
        SELECT t.*,
               a.full_name as accountant_name,
               COUNT(ta.id) as assignee_count,
               COALESCE(SUM(ta.amount_settled),0) as total_settled
        FROM transactions t
        LEFT JOIN accountants a ON t.created_by = a.id
        LEFT JOIN transaction_assignees ta ON t.id = ta.transaction_id
        GROUP BY t.id
        ORDER BY t.created_at DESC
        LIMIT 30
    ");
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch entities
$students = [];
$teachers = [];
$classes = [];
try {
    $students_raw = $pdo->query("SELECT id, student_name, class_id, photo FROM students ORDER BY student_name")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($students_raw as $s) {
        $s['photo'] = formatImagePath($s['photo'] ?? '');
        $students[] = $s;
    }

    $teachers_raw = $pdo->query("SELECT id, full_name, profile_image FROM teachers ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($teachers_raw as $t) {
        $t['profile_image'] = formatImagePath($t['profile_image'] ?? '');
        $teachers[] = $t;
    }

    $classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// Fetch recent activity notifications
$recent_activities = [];
try {
    $act_stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 6");
    $recent_activities = $act_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $error_message ?? $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);

$accountant_avatar_src = formatImagePath("uploads/accountants/" . $accountant_image);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Accountant Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
      min-height: 100vh;
      color: #0f172a;
    }

    /* Ambient soft background blur bubbles */
    .bg-shape-1 {
      position: fixed;
      width: 400px;
      height: 400px;
      border-radius: 50%;
      background: rgba(14, 165, 233, 0.12);
      filter: blur(90px);
      top: -50px;
      right: 5%;
      z-index: 0;
      pointer-events: none;
    }

    .bg-shape-2 {
      position: fixed;
      width: 450px;
      height: 450px;
      border-radius: 50%;
      background: rgba(99, 102, 241, 0.1);
      filter: blur(100px);
      bottom: -100px;
      left: 5%;
      z-index: 0;
      pointer-events: none;
    }

    .glass-overlay {
      position: relative;
      z-index: 1;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    
    /* Top Header Bar */
    .top-header {
      background: rgba(255, 255, 255, 0.75);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border-bottom: 1px solid rgba(255, 255, 255, 0.8);
      position: sticky;
      top: 0;
      z-index: 1000;
      height: 64px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 1.5rem;
      box-shadow: 0 4px 20px -10px rgba(0, 0, 0, 0.03);
    }

    /* Navigation Drawer */
    .nav-drawer {
      position: fixed;
      top: 0;
      left: 0;
      height: 100vh;
      width: 260px;
      background: rgba(255, 255, 255, 0.85);
      backdrop-filter: blur(24px);
      -webkit-backdrop-filter: blur(24px);
      border-right: 1px solid rgba(255, 255, 255, 0.8);
      box-shadow: 10px 0 30px rgba(0, 0, 0, 0.05);
      transform: translateX(-100%);
      transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      z-index: 1500;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 1.25rem 1rem;
    }

    .nav-drawer.open {
      transform: translateX(0);
    }

    .drawer-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.2);
      backdrop-filter: blur(4px);
      z-index: 1400;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.3s ease;
    }

    .drawer-backdrop.active {
      opacity: 1;
      pointer-events: auto;
    }

    /* Translucent White Cards */
    .glass-card {
      background: rgba(255, 255, 255, 0.75);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.8);
      box-shadow: 0 15px 35px -10px rgba(0, 0, 0, 0.03);
      border-radius: 18px;
    }

    .nav-item {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 10px 14px;
      border-radius: 12px;
      font-size: 13.5px;
      font-weight: 600;
      color: #475569;
      transition: all 0.2s ease;
      text-decoration: none;
    }

    .nav-item i { width: 18px; color: #64748b; }

    .nav-item:hover {
      background: rgba(2, 132, 199, 0.08);
      color: #0284c7;
    }

    .nav-item:hover i {
      color: #0284c7;
    }

    .nav-item.active {
      background: linear-gradient(135deg, #0284c7, #2563eb);
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
    }

    .nav-item.active i {
      color: #ffffff;
    }

    .nav-item.logout { color: #dc2626; }
    .nav-item.logout i { color: #dc2626; }
    .nav-item.logout:hover { background: #fef2f2; }

    /* Widgets */
    .widget-card {
      padding: 1.25rem 1.5rem;
      border-radius: 18px;
      background: rgba(255, 255, 255, 0.75);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.8);
      box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.03);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .widget-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 15px 30px -5px rgba(0, 0, 0, 0.06);
    }

    .form-input, .form-select {
      background: rgba(255, 255, 255, 0.9);
      border: 1.5px solid #e2e8f0;
      border-radius: 10px;
      padding: 9px 12px;
      color: #0f172a;
      font-size: 13.5px;
      width: 100%;
      transition: all 0.2s ease;
    }

    .form-input:focus, .form-select:focus {
      border-color: #0284c7;
      box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
      outline: none;
      background: #ffffff;
    }

    .btn-action {
      background: rgba(255, 255, 255, 0.9);
      border: 1px solid #e2e8f0;
      padding: 8px 16px;
      border-radius: 10px;
      font-weight: 600;
      font-size: 13px;
      color: #334155;
      transition: all 0.2s ease;
      cursor: pointer;
    }

    .btn-action:hover {
      background: #ffffff;
      border-color: #cbd5e1;
      color: #0f172a;
    }

    .btn-primary {
      background: linear-gradient(135deg, #0284c7, #2563eb);
      border: none;
      color: white;
      box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
    }

    .btn-primary:hover {
      box-shadow: 0 6px 16px rgba(2, 132, 199, 0.35);
      transform: translateY(-1px);
    }

    .transaction-card {
      transition: all 0.2s ease;
      cursor: pointer;
      border-radius: 14px;
    }

    .transaction-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 12px 24px -6px rgba(0, 0, 0, 0.06);
      border-color: #0284c7;
    }

    .modal-overlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.25);
      backdrop-filter: blur(8px);
      z-index: 2000;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }

    .modal-overlay.active { display: flex; }

    .modal-content {
      max-width: 520px;
      width: 100%;
      max-height: 88vh;
      overflow-y: auto;
      border-radius: 20px;
      background: rgba(255, 255, 255, 0.9);
      backdrop-filter: blur(28px);
      border: 1px solid rgba(255, 255, 255, 0.9);
      padding: 1.5rem;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
    }

    .hamburger-btn {
      background: rgba(255, 255, 255, 0.8);
      border: 1px solid #e2e8f0;
      font-size: 1rem;
      color: #0f172a;
      cursor: pointer;
      padding: 7px 11px;
      border-radius: 10px;
      transition: all 0.2s;
    }

    .hamburger-btn:hover { 
      background: #ffffff;
      border-color: #cbd5e1;
    }

    .saving-overlay {
      display: none;
      position: absolute;
      inset: 0;
      background: rgba(255, 255, 255, 0.8);
      backdrop-filter: blur(6px);
      z-index: 50;
      border-radius: 20px;
      flex-direction: column;
      align-items: center;
      justify-content: center;
    }

    .saving-overlay.active { display: flex; }

    .spinner {
      width: 32px;
      height: 32px;
      border: 3px solid rgba(2, 132, 199, 0.15);
      border-top-color: #0284c7;
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
    }

    @keyframes spin { to { transform: rotate(360deg); } }

    ::-webkit-scrollbar { width: 5px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
  </style>
</head>
<body>

<div class="bg-shape-1"></div>
<div class="bg-shape-2"></div>

<div class="glass-overlay">

  <!-- TOP NAVIGATION HEADER -->
  <header class="top-header">
    <div class="flex items-center gap-3">
      <button onclick="toggleNavDrawer()" class="hamburger-btn" title="Toggle Navigation Menu">
        <i class="fa-solid fa-bars"></i>
      </button>
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-sky-600 to-blue-600 flex items-center justify-center text-white text-sm shadow-sm">
          <i class="fa-solid fa-calculator"></i>
        </div>
        <h1 class="text-base font-bold text-[#0f172a] tracking-tight">Accountant Portal</h1>
      </div>
    </div>

    <!-- PROFILE DISPLAY ON TOP BAR -->
    <div class="flex items-center gap-3">
      <div class="text-right hidden sm:block">
        <p class="text-xs font-bold text-[#0f172a] leading-tight"><?php echo htmlspecialchars($accountant_name); ?></p>
        <p class="text-[11px] text-[#64748b]">Finance Manager</p>
      </div>
      <img src="<?php echo $accountant_avatar_src; ?>" class="w-8 h-8 rounded-lg object-cover border border-white shadow-sm" onerror="this.src='/nyacyina/admin/uploads/default.png'">
    </div>
  </header>

  <!-- BACKDROP FOR OFF-CANVAS DRAWER -->
  <div id="drawerBackdrop" class="drawer-backdrop" onclick="toggleNavDrawer()"></div>

  <!-- OFF-CANVAS MENU DRAWER -->
  <aside id="navDrawer" class="nav-drawer">
    <div>
      <div class="flex items-center justify-between pb-4 border-b border-slate-200/80 mb-4">
        <div class="flex items-center gap-2.5">
          <img src="<?php echo $accountant_avatar_src; ?>" class="w-9 h-9 rounded-lg object-cover border border-white shadow-sm" onerror="this.src='/nyacyina/admin/uploads/default.png'">
          <div>
            <h2 class="text-xs font-bold text-[#0f172a]"><?php echo htmlspecialchars($accountant_name); ?></h2>
            <p class="text-[10px] text-[#64748b]">Accountant</p>
          </div>
        </div>
        <button onclick="toggleNavDrawer()" class="text-slate-400 hover:text-slate-700 p-1">
          <i class="fa-solid fa-xmark text-base"></i>
        </button>
      </div>

      <p class="text-[10px] font-bold uppercase tracking-wider text-[#94a3b8] mb-2 px-2">Navigation</p>
      <nav class="space-y-1">
        <a href="accountant_dashboard.php" class="nav-item active"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        <a href="#analytics" class="nav-item"><i class="fa-solid fa-chart-pie"></i> Analytics</a>
        <a href="javascript:void(0)" onclick="openModal(); toggleNavDrawer();" class="nav-item"><i class="fa-solid fa-circle-plus"></i> Create Transaction</a>
        <a href="#transactions-section" onclick="toggleNavDrawer()" class="nav-item"><i class="fa-solid fa-list-check"></i> View Transactions</a>
        <a href="#reports" class="nav-item"><i class="fa-solid fa-file-invoice-dollar"></i> Reports</a>
        <a href="#settings" class="nav-item"><i class="fa-solid fa-gear"></i> Settings</a>
      </nav>
    </div>

    <div class="pt-3 border-t border-slate-200/80">
      <a href="accountant_logout.php" class="nav-item logout"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <main class="flex-1 p-4 md:p-6 max-w-7xl mx-auto w-full">

    <div class="flex items-center justify-between mb-5">
      <div>
        <h2 class="text-xl font-bold text-[#0f172a] tracking-tight">Financial Overview</h2>
        <p class="text-xs text-[#64748b]">Track transactions and payment settlement status</p>
      </div>
      <button onclick="openModal()" class="btn-action btn-primary flex items-center gap-1.5">
        <i class="fa-solid fa-plus text-xs"></i> <span>New Transaction</span>
      </button>
    </div>

    <!-- Flash messages -->
    <?php if ($success_message): ?>
      <div class="bg-emerald-50/90 backdrop-blur-md border border-emerald-200 text-emerald-800 px-3.5 py-2.5 rounded-xl mb-4 text-xs flex items-center gap-2 shadow-sm">
        <i class="fa-solid fa-circle-check text-emerald-600"></i> <?php echo htmlspecialchars($success_message); ?>
      </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
      <div class="bg-rose-50/90 backdrop-blur-md border border-rose-200 text-rose-800 px-3.5 py-2.5 rounded-xl mb-4 text-xs flex items-center gap-2 shadow-sm">
        <i class="fa-solid fa-circle-exclamation text-rose-600"></i> <?php echo htmlspecialchars($error_message); ?>
      </div>
    <?php endif; ?>

    <!-- STATS WIDGETS -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 mb-6">
      <div class="widget-card flex justify-between items-center">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-[#64748b]">Students</span>
          <h3 class="text-xl font-bold text-[#0f172a] mt-0.5"><?php echo number_format($stats['students']); ?></h3>
        </div>
        <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center text-lg">
          <i class="fa-solid fa-user-graduate"></i>
        </div>
      </div>

      <div class="widget-card flex justify-between items-center">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-[#64748b]">Teachers</span>
          <h3 class="text-xl font-bold text-[#0f172a] mt-0.5"><?php echo number_format($stats['teachers']); ?></h3>
        </div>
        <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 flex items-center justify-center text-lg">
          <i class="fa-solid fa-chalkboard-user"></i>
        </div>
      </div>

      <div class="widget-card flex justify-between items-center">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-[#64748b]">Transactions</span>
          <h3 class="text-xl font-bold text-[#0f172a] mt-0.5"><?php echo number_format($stats['transactions']); ?></h3>
        </div>
        <div class="w-10 h-10 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center text-lg">
          <i class="fa-solid fa-layer-group"></i>
        </div>
      </div>

      <div class="widget-card flex justify-between items-center">
        <div>
          <span class="text-[10px] font-bold uppercase tracking-wider text-[#64748b]">Total Volume</span>
          <h3 class="text-xl font-bold text-[#0f172a] mt-0.5">$<?php echo number_format($stats['total_volume'], 2); ?></h3>
        </div>
        <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center text-lg">
          <i class="fa-solid fa-wallet"></i>
        </div>
      </div>
    </div>

    <!-- TRANSACTIONS SECTION -->
    <div id="transactions-section" class="space-y-5">
      <div class="glass-card p-5">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-200/80">
          <div>
            <h3 class="text-base font-bold text-[#0f172a]">Active Transactions</h3>
            <p class="text-xs text-[#64748b]">Click any card to inspect or update payment status</p>
          </div>
          <span class="text-xs bg-slate-100 text-[#334155] px-2.5 py-1 rounded-lg font-medium border border-slate-200"><?php echo count($transactions); ?> Modules</span>
        </div>

        <?php if (empty($transactions)): ?>
          <div class="text-center py-10 text-slate-400">
              <i class="fa-solid fa-folder-open text-2xl mb-2"></i>
              <p class="text-xs">No active transactions found.</p>
          </div>
        <?php else: ?>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <?php foreach ($transactions as $transaction):
                $count = (int)$transaction['assignee_count'];
                $target = $count > 0 ? $count * $transaction['total_amount'] : 0;
                $pct = $target > 0 ? min(100, round(($transaction['total_settled'] / $target) * 100)) : 0;
                $isIn = $transaction['transaction_type'] === 'in';
            ?>
              <div onclick="openTransactionDetail(<?php echo $transaction['id']; ?>)" class="transaction-card p-4 bg-white/80 backdrop-blur-md border border-slate-200/80 flex flex-col justify-between">
                <div>
                  <div class="flex items-start justify-between mb-2.5 gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                      <span class="w-2 h-2 rounded-full flex-shrink-0 <?php echo $isIn ? 'bg-emerald-500' : 'bg-rose-500'; ?>"></span>
                      <h4 class="text-xs font-bold text-[#0f172a] truncate"><?php echo htmlspecialchars($transaction['transaction_name']); ?></h4>
                    </div>
                    
                    <form method="POST" onsubmit="return confirm('Delete this transaction?');" class="inline flex-shrink-0" onclick="event.stopPropagation();">
                        <input type="hidden" name="transaction_id" value="<?php echo $transaction['id']; ?>">
                        <button type="submit" name="delete_transaction" class="text-slate-400 hover:text-rose-600 transition p-1">
                            <i class="fa-solid fa-trash-can text-xs"></i>
                        </button>
                    </form>
                  </div>

                  <div class="flex items-center justify-between mb-2.5">
                    <span class="text-[11px] px-2 py-0.5 rounded-md bg-slate-100 font-medium text-slate-600 capitalize">
                      <?php echo htmlspecialchars($transaction['related_to']); ?>s (<?php echo $count; ?>)
                    </span>
                    <span class="text-xs font-semibold <?php echo $isIn ? 'text-emerald-600' : 'text-rose-600'; ?>">
                      <?php echo $isIn ? '+' : '-'; ?>$<?php echo number_format($transaction['total_amount'], 2); ?>
                    </span>
                  </div>
                </div>

                <div class="pt-2.5 border-t border-slate-100 mt-1">
                  <div class="flex items-center justify-between text-[11px] text-[#64748b] mb-1">
                    <span>Settled: <strong class="text-[#0f172a]">$<?php echo number_format($transaction['total_settled'], 2); ?></strong></span>
                    <span class="font-semibold text-[#0f172a]"><?php echo $pct; ?>%</span>
                  </div>
                  
                  <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden mb-2.5">
                    <div class="h-full rounded-full <?php echo $isIn ? 'bg-emerald-500' : 'bg-rose-500'; ?>" style="width:<?php echo $pct; ?>%"></div>
                  </div>

                  <div class="flex justify-end">
                    <button onclick="event.stopPropagation(); openTransactionDetail(<?php echo $transaction['id']; ?>)" class="btn-action btn-primary text-xs w-full py-1.5 flex items-center justify-center gap-1">
                      <i class="fa-solid fa-users text-[10px]"></i> Manage Assignees
                    </button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- SYSTEM NOTIFICATIONS -->
      <div class="glass-card p-5">
        <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-200/80">
          <h3 class="text-sm font-bold text-[#0f172a]">Recent Activity Log</h3>
          <i class="fa-regular fa-bell text-[#64748b] text-xs"></i>
        </div>
        <?php if (empty($recent_activities)): ?>
          <div class="text-center py-4 text-slate-400 text-xs">No recent activity.</div>
        <?php else: ?>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2.5">
            <?php foreach ($recent_activities as $activity): ?>
              <div class="p-2.5 rounded-xl bg-white/70 border border-slate-200/70">
                <div class="flex justify-between items-center mb-0.5">
                  <span class="text-xs font-semibold text-[#0f172a]"><?php echo htmlspecialchars($activity['title']); ?></span>
                  <span class="text-[10px] text-slate-400"><?php echo date('H:i', strtotime($activity['created_at'])); ?></span>
                </div>
                <p class="text-[11px] text-[#64748b] leading-tight"><?php echo htmlspecialchars($activity['message']); ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="mt-6 text-center text-xs text-[#94a3b8]">© 2026 NextGen Tech · Accountant Portal</div>

  </main>
</div>

<!-- CREATE TRANSACTION MODAL -->
<div id="transactionModal" class="modal-overlay">
  <div class="modal-content">
    <div class="flex justify-between items-center mb-4 pb-2.5 border-b border-slate-200">
      <h2 class="text-base font-bold text-[#0f172a] flex items-center gap-2">
        <i class="fa-solid fa-circle-plus text-sky-600"></i>
        <span>Create Transaction</span>
      </h2>
      <button onclick="closeModal()" class="text-slate-400 hover:text-slate-700 text-lg"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <form method="POST" action="" id="transactionForm">
      <div class="space-y-3">
        <div>
          <label class="block text-xs font-semibold text-[#334155] mb-1">Title</label>
          <input type="text" id="transaction_name" name="transaction_name" class="form-input" placeholder="e.g. Tuition Fee" required>
        </div>
        <div>
          <label class="block text-xs font-semibold text-[#334155] mb-1">Amount ($)</label>
          <input type="number" id="total_amount" name="total_amount" step="0.01" min="0" class="form-input" placeholder="0.00" required oninput="updatePreview()">
        </div>
        <div>
          <label class="block text-xs font-semibold text-[#334155] mb-1">Flow</label>
          <div class="flex gap-4">
            <label class="flex items-center gap-1.5 text-xs text-[#0f172a] cursor-pointer">
              <input type="radio" name="transaction_type" value="in" checked class="accent-sky-600" onchange="updatePreview()"> Incoming
            </label>
            <label class="flex items-center gap-1.5 text-xs text-[#0f172a] cursor-pointer">
              <input type="radio" name="transaction_type" value="out" class="accent-sky-600" onchange="updatePreview()"> Outgoing
            </label>
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-[#334155] mb-1">Target Group</label>
          <select id="related_to" name="related_to" class="form-select" onchange="toggleRelatedTo()">
            <option value="student">Students</option>
            <option value="teacher">Teachers</option>
          </select>
        </div>
        
        <div id="classSection">
          <label class="block text-xs font-semibold text-[#334155] mb-1">Class Sector</label>
          <select id="class_id" name="class_id" class="form-select" onchange="updatePreview()">
            <option value="">Select a class...</option>
            <?php foreach ($classes as $class): ?>
                <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
            <?php endforeach; ?>
          </select>
          <label class="flex items-center gap-1.5 mt-1.5 cursor-pointer text-xs text-[#64748b]">
            <input type="checkbox" id="all_classes" name="all_classes" value="1" onchange="toggleAllClasses()" class="accent-sky-600"> Target all registered students
          </label>
        </div>

        <div id="teacherInfo" class="hidden">
          <div class="p-2.5 rounded-lg bg-sky-50/60 border border-sky-100 text-xs text-sky-800">
            This transaction will apply globally to all faculty members.
          </div>
        </div>

        <div>
          <label class="block text-xs font-semibold text-[#334155] mb-1">Target Preview <span id="assignCount" class="text-xs font-bold text-sky-600"></span></label>
          <div id="userSelection" class="grid grid-cols-2 gap-1.5 max-h-28 overflow-y-auto p-2 bg-white/80 rounded-xl border border-slate-200">
            <div class="text-[#94a3b8] text-xs col-span-2 text-center py-3">Select target parameters above</div>
          </div>
        </div>
      </div>

      <input type="hidden" name="create_transaction" value="1">

      <div class="flex gap-2.5 mt-5 pt-3 border-t border-slate-200">
        <button type="submit" class="btn-action btn-primary flex-1 py-2">Create</button>
        <button type="button" onclick="closeModal()" class="btn-action py-2">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- DETAIL / MANAGE TRANSACTION MODAL -->
<div id="detailModal" class="modal-overlay">
  <div class="modal-content relative">
    <div id="savingOverlay" class="saving-overlay">
      <div class="spinner"></div>
      <p class="text-xs font-semibold text-[#0f172a] mt-2.5">Saving Changes...</p>
    </div>
    <div class="flex justify-between items-center mb-3 pb-2.5 border-b border-slate-200">
      <h2 id="detailTitle" class="text-base font-bold text-[#0f172a]">Transaction Details</h2>
      <button onclick="closeDetailModal()" class="text-slate-400 hover:text-slate-700 text-lg"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div id="detailBody"><p class="text-center text-[#64748b] py-6 text-xs">Loading details…</p></div>
  </div>
</div>

<script>
  const studentsData = <?php echo json_encode($students); ?>;
  const teachersData = <?php echo json_encode($teachers); ?>;

  function toggleNavDrawer() {
    const drawer = document.getElementById('navDrawer');
    const backdrop = document.getElementById('drawerBackdrop');
    drawer.classList.toggle('open');
    backdrop.classList.toggle('active');
  }

  function openModal() {
    document.getElementById('transactionModal').classList.add('active');
    toggleRelatedTo();
  }

  function closeModal() {
    document.getElementById('transactionModal').classList.remove('active');
    document.getElementById('transactionForm').reset();
    updatePreview();
  }

  function toggleRelatedTo() {
    const relatedTo = document.getElementById('related_to').value;
    document.getElementById('classSection').classList.toggle('hidden', relatedTo !== 'student');
    document.getElementById('teacherInfo').classList.toggle('hidden', relatedTo !== 'teacher');
    updatePreview();
  }

  function toggleAllClasses() {
    const allClasses = document.getElementById('all_classes');
    const classSelect = document.getElementById('class_id');
    classSelect.disabled = allClasses.checked;
    if (allClasses.checked) classSelect.value = '';
    updatePreview();
  }

  function fallbackAvatar(name) {
    return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='32' height='32'%3E%3Crect width='32' height='32' fill='%23e2e8f0'/%3E%3Ctext x='16' y='20' text-anchor='middle' fill='%2364748b' font-size='12' font-family='sans-serif'%3E" + encodeURIComponent((name || 'U').charAt(0).toUpperCase()) + "%3C/text%3E%3C/svg%3E";
  }

  function updatePreview() {
    const relatedTo = document.getElementById('related_to').value;
    const container = document.getElementById('userSelection');
    const countLabel = document.getElementById('assignCount');
    let users = [];

    if (relatedTo === 'student') {
      const classId = document.getElementById('class_id').value;
      const allClasses = document.getElementById('all_classes').checked;
      if (!allClasses && !classId) {
        container.innerHTML = '<div class="text-[#94a3b8] text-xs col-span-2 text-center py-3">Select class sector or check all students.</div>';
        countLabel.textContent = '';
        return;
      }
      users = allClasses ? studentsData : studentsData.filter(u => u.class_id == classId);
    } else {
      users = teachersData;
    }

    if (users.length === 0) {
      container.innerHTML = '<div class="text-[#94a3b8] text-xs col-span-2 text-center py-3">No targets found.</div>';
      countLabel.textContent = '';
      return;
    }

    let html = '';
    users.forEach(user => {
      const name = user.student_name || user.full_name;
      const imgSrc = user.photo || user.profile_image || '';
      html += `<div class="flex items-center gap-2 p-1 rounded-lg bg-slate-50/80 border border-slate-200/60">
        <img src="${imgSrc}" class="w-5 h-5 rounded-md object-cover" onerror="this.src='${fallbackAvatar(name)}'">
        <span class="text-[11px] text-[#0f172a] truncate">${name}</span>
      </div>`;
    });
    container.innerHTML = html;
    countLabel.textContent = '(' + users.length + ' target' + (users.length === 1 ? '' : 's') + ')';
  }

  function openTransactionDetail(id) {
    document.getElementById('detailModal').classList.add('active');
    document.getElementById('savingOverlay').classList.remove('active');
    document.getElementById('detailBody').innerHTML = '<p class="text-center text-[#64748b] py-6 text-xs">Loading transaction details...</p>';

    fetch('accountant_dashboard.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'action=get_transaction&transaction_id=' + encodeURIComponent(id)
    })
    .then(r => r.json())
    .then(data => {
      if (!data.success) {
        document.getElementById('detailBody').innerHTML = '<p class="text-rose-600 text-center py-6 text-xs">Failed to fetch details.</p>';
        return;
      }
      renderDetail(data.transaction, data.assignees);
    })
    .catch(() => {
      document.getElementById('detailBody').innerHTML = '<p class="text-rose-600 text-center py-6 text-xs">An error occurred.</p>';
    });
  }

  function closeDetailModal() {
    document.getElementById('detailModal').classList.remove('active');
    location.reload();
  }

  function renderDetail(t, assignees) {
    document.getElementById('detailTitle').textContent = t.transaction_name;

    let rows = '';
    assignees.forEach(a => {
      const currentSettled = parseFloat(a.amount_settled);
      rows += `
      <div class="p-2.5 rounded-xl bg-white/80 border border-slate-200/70 mb-2 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2.5 min-w-0 flex-1">
          <img src="${a.image}" class="w-7 h-7 rounded-lg object-cover border border-slate-200" onerror="this.src='${fallbackAvatar(a.name)}'">
          <div class="min-w-0">
            <p class="text-xs font-bold text-[#0f172a] truncate">${a.name}</p>
            <p class="text-[10px] text-[#64748b] capitalize">${a.user_type}</p>
          </div>
        </div>
        <div class="flex items-center gap-1.5">
          <input type="number" step="0.01" min="0" value="${currentSettled > 0 ? currentSettled : ''}" placeholder="0.00" class="form-input text-xs py-1 px-2 w-20" id="amt_${a.assignee_id}" data-assignee-id="${a.assignee_id}">
          <button onclick="undoPayment(${a.assignee_id})" class="text-xs text-slate-400 hover:text-rose-600 transition p-1" title="Reset"><i class="fa-solid fa-rotate-left"></i></button>
        </div>
      </div>`;
    });

    document.getElementById('detailBody').innerHTML = `
      <div class="max-h-60 overflow-y-auto mb-3 pr-1">${rows || '<p class="text-[#64748b] text-center py-4 text-xs">No assignees found.</p>'}</div>
      <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
        <button onclick="saveAllPayments()" class="btn-action btn-primary py-1.5">Save Changes</button>
        <button onclick="closeDetailModal()" class="btn-action py-1.5">Close</button>
      </div>
    `;
  }

  function saveAllPayments() {
    const inputs = document.querySelectorAll('[data-assignee-id]');
    const payments = [];

    inputs.forEach(input => {
      payments.push({
        assignee_id: input.getAttribute('data-assignee-id'),
        amount: parseFloat(input.value) || 0
      });
    });

    document.getElementById('savingOverlay').classList.add('active');

    fetch('accountant_dashboard.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'action=batch_update_payments&payments=' + encodeURIComponent(JSON.stringify(payments))
    })
    .then(r => r.json())
    .then(data => {
      setTimeout(() => {
        document.getElementById('savingOverlay').classList.remove('active');
        if (data.success) {
          closeDetailModal();
        } else {
          alert(data.message || 'Save failed.');
        }
      }, 400);
    });
  }

  function undoPayment(assigneeId) {
    if (!confirm('Reset payment amount to $0?')) return;

    fetch('accountant_dashboard.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'action=undo_payment&assignee_id=' + encodeURIComponent(assigneeId)
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        const input = document.getElementById('amt_' + assigneeId);
        if (input) input.value = '';
      } else {
        alert(data.message || 'Reset failed.');
      }
    });
  }

  document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', function(e) {
      if (e.target === this) { this.classList.remove('active'); }
    });
  });
</script>

</body>
</html>
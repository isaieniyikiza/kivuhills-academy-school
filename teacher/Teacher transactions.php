<?php
session_start();

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

include "../db.php";

$teacher_id = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'] ?? '';
$teacher_image = $_SESSION['teacher_profile_image'] ?? 'default.png';

// Fetch fresh teacher record
$stmt = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
$stmt->execute([$teacher_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);
if ($teacher) {
    $teacher_name = $teacher['full_name'];
    $teacher_image = $teacher['profile_image'] ?: 'default.png';
}

// Helper function to format image path
function formatImagePath($path) {
    if (empty($path)) {
        return '/nyacyina/admin/uploads/teachers/default.png';
    }
    if (strpos($path, '/nyacyina/admin/') === 0) {
        return $path;
    }
    if (strpos($path, 'uploads/') === 0 || strpos($path, 'teacher_profile/') === 0) {
        return '/nyacyina/admin/' . $path;
    }
    return '/nyacyina/admin/uploads/teachers/' . ltrim($path, '/');
}

/* =========================================================
   AJAX HANDLERS
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'mark_read') {
        $nid = intval($_POST['notification_id']);
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ? AND user_type = 'teacher'");
        $stmt->execute([$nid, $teacher_id]);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
        $stmt->execute([$teacher_id]);
        $unread_count = (int)$stmt->fetchColumn();

        echo json_encode(['success' => true, 'unread_count' => $unread_count]);
        exit;
    }

    if ($_POST['action'] === 'mark_all_read') {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_type = 'teacher'");
        $stmt->execute([$teacher_id]);

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
        $stmt->execute([$teacher_id]);
        $unread_count = (int)$stmt->fetchColumn();

        echo json_encode(['success' => true, 'unread_count' => $unread_count]);
        exit;
    }

    if ($_POST['action'] === 'get_latest') {
        $response = [];

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
        $stmt->execute([$teacher_id]);
        $response['unread_count'] = (int)$stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = 'teacher' ORDER BY created_at DESC LIMIT 10");
        $stmt->execute([$teacher_id]);
        $response['notifications'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("
            SELECT t.*, ta.id as assignee_id, ta.amount_settled,
                   COALESCE(ta.amount_settled, 0) as settled_amount,
                   t.total_amount,
                   CASE
                       WHEN t.total_amount > 0 THEN LEAST(100, ROUND((COALESCE(ta.amount_settled, 0) / t.total_amount) * 100))
                       ELSE 0
                   END as progress_percent,
                   CASE
                       WHEN COALESCE(ta.amount_settled, 0) >= t.total_amount THEN 'completed'
                       WHEN COALESCE(ta.amount_settled, 0) > 0 THEN 'partial'
                       ELSE 'pending'
                   END as status
            FROM transaction_assignees ta
            JOIN transactions t ON ta.transaction_id = t.id
            WHERE ta.user_id = ? AND ta.user_type = 'teacher'
            ORDER BY t.created_at DESC
        ");
        $stmt->execute([$teacher_id]);
        $response['transactions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $response]);
        exit;
    }

    echo json_encode(['success' => false]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['widget_action'])) {
    header('Content-Type: application/json');
    if (!$teacher_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    if ($_POST['widget_action'] === 'fetch_unread') {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
            $stmt->execute([$teacher_id]);
            $unread_count = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = 'teacher' ORDER BY created_at DESC LIMIT 6");
            $stmt->execute([$teacher_id]);
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'unread_count' => $unread_count, 'notifications' => $notifications]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['widget_action'] === 'mark_read') {
        $nid = intval($_POST['notification_id']);
        try {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ? AND user_type = 'teacher'");
            $stmt->execute([$nid, $teacher_id]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false]);
        }
        exit;
    }
}

/* =========================================================
   INITIAL DATA FETCH
   ========================================================= */
$notifications = [];
$unread_count = 0;
try {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = 'teacher' ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$teacher_id]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
    $stmt->execute([$teacher_id]);
    $unread_count = (int)$stmt->fetchColumn();
} catch (PDOException $e) {}

$transactions = [];
$total_owed = 0;
$total_paid = 0;
$completed_count = 0;
$pending_count = 0;
try {
    $stmt = $pdo->prepare("
        SELECT t.*, ta.id as assignee_id, ta.amount_settled,
               COALESCE(ta.amount_settled, 0) as settled_amount,
               t.total_amount,
               CASE
                   WHEN t.total_amount > 0 THEN LEAST(100, ROUND((COALESCE(ta.amount_settled, 0) / t.total_amount) * 100))
                   ELSE 0
               END as progress_percent,
               CASE
                   WHEN COALESCE(ta.amount_settled, 0) >= t.total_amount THEN 'completed'
                   WHEN COALESCE(ta.amount_settled, 0) > 0 THEN 'partial'
                   ELSE 'pending'
               END as status
        FROM transaction_assignees ta
        JOIN transactions t ON ta.transaction_id = t.id
        WHERE ta.user_id = ? AND ta.user_type = 'teacher'
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$teacher_id]);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($transactions as $t) {
        $total_owed += (float)$t['total_amount'];
        $total_paid += (float)$t['amount_settled'];
        if ($t['status'] === 'completed') {
            $completed_count++;
        } elseif ($t['status'] === 'pending') {
            $pending_count++;
        }
    }
} catch (PDOException $e) {}

function getStatusBadge($status) {
    switch($status) {
        case 'completed':
            return '<span class="badge-completed"><i class="fa-solid fa-check-circle"></i> Completed</span>';
        case 'partial':
            return '<span class="badge-partial"><i class="fa-solid fa-clock"></i> Partial</span>';
        default:
            return '<span class="badge-pending"><i class="fa-solid fa-hourglass-half"></i> Pending</span>';
    }
}

$teacher_image_path = formatImagePath($teacher_image);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Transactions - Teacher Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --glass-border-light: rgba(255, 255, 255, 0.85);
            --glass-border-mid: rgba(255, 255, 255, 0.55);
            --glass-border-subtle: rgba(255, 255, 255, 0.35);
            --arctic-glow: rgba(125, 211, 252, 0.55);
            --deep-arctic-shadow: rgba(10, 30, 58, 0.25);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        .arctic-heading {
            font-family: 'Space Grotesk', 'Inter', sans-serif;
            letter-spacing: 0.06em;
        }

        /* ============================================================
           ARCTIC LIQUID GLASS 2.0 ATMOSPHERIC BACKGROUND
           ============================================================ */
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #7da1c4;
            background-image:
                radial-gradient(circle at 12% 14%, rgba(248, 252, 255, 0.95) 0%, transparent 42%),
                radial-gradient(circle at 86% 16%, rgba(186, 230, 253, 0.85) 0%, transparent 48%),
                radial-gradient(circle at 50% 48%, rgba(56, 102, 148, 0.88) 0%, transparent 68%),
                radial-gradient(circle at 85% 88%, rgba(235, 247, 255, 0.92) 0%, transparent 48%),
                radial-gradient(circle at 14% 86%, rgba(76, 124, 172, 0.85) 0%, transparent 52%);
            background-attachment: fixed;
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
           FROSTED SHELL, GLASS CARDS & STAT CARDS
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

        .teacher-dashboard-frame {
            width: 100%;
            max-width: 1540px;
            height: 100vh;
            margin: 0 auto;
            padding: 10px;
            position: relative;
            z-index: 1;
            overflow: hidden;
        }

        .teacher-dashboard-shell {
            height: 100%;
            display: flex;
            gap: 16px;
            padding: 14px;
            overflow: hidden;
        }

        .teacher-dashboard-content {
            flex: 1;
            min-width: 0;
            min-height: 0;
            height: 100%;
            overflow: hidden;
        }

        .transactions-dashboard-header {
            flex-shrink: 0;
            margin-bottom: 0 !important;
            padding-top: 12px !important;
            padding-bottom: 12px !important;
        }

        .transactions-stats {
            flex-shrink: 0;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px !important;
            margin-bottom: 0 !important;
        }

        .transactions-stats .stat-card {
            padding: 10px 12px;
        }

        .transactions-stats .stat-icon {
            width: 38px;
            height: 38px;
            font-size: 16px;
        }

        .transactions-content-grid {
            flex: 1;
            min-height: 0;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, .95fr);
            gap: 12px;
        }

        .transactions-panel {
            min-width: 0;
            min-height: 0;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            padding: 14px !important;
            margin-bottom: 0 !important;
        }

        .transactions-panel-heading {
            flex-shrink: 0;
            margin-bottom: 10px !important;
            padding-bottom: 8px !important;
        }

        .transactions-panel-list {
            flex: 1;
            min-height: 0;
            max-height: none !important;
            overflow-y: auto;
            padding-right: 4px;
        }

        .transactions-panel-list .transaction-item,
        .transactions-panel-list .notif-item {
            padding: 10px 12px;
        }

        .transactions-footer {
            flex-shrink: 0;
            margin-top: 0 !important;
            padding-top: 6px !important;
            font-size: 10px !important;
        }

        .payno-sidebar {
            background: linear-gradient(180deg, rgba(255,255,255,.34), rgba(224,242,254,.16) 50%, rgba(255,255,255,.26));
            backdrop-filter: blur(32px) saturate(160%);
            -webkit-backdrop-filter: blur(32px) saturate(160%);
            border: 1.5px solid rgba(255,255,255,.72);
            box-shadow: 0 18px 40px -8px rgba(12,34,62,.2), inset 0 1.5px 1px rgba(255,255,255,.85);
        }

        .nav-icon-btn {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            color: #0f294a;
            background: rgba(255,255,255,.24);
            border: 1px solid rgba(255,255,255,.45);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.6);
            transition: all .28s cubic-bezier(.22,1,.36,1);
        }

        .nav-icon-btn:hover {
            color: #0369a1;
            background: rgba(255,255,255,.72);
            border-color: #fff;
            transform: translateY(-2px) scale(1.04);
            box-shadow: 0 8px 20px rgba(56,189,248,.3), 0 0 14px rgba(255,255,255,.75);
        }

        .nav-icon-btn.active {
            color: #0369a1;
            background: linear-gradient(135deg,#fff,#f0f9ff);
            border-color: #fff;
            box-shadow: 0 0 22px rgba(255,255,255,.9), 0 10px 22px -4px rgba(14,165,233,.42), inset 0 1px 1px #fff;
        }

        .mobile-sidebar-overlay {
            display: none;
        }

        .card {
            position: relative;
            background: linear-gradient(
                145deg,
                rgba(255, 255, 255, 0.34) 0%,
                rgba(235, 246, 255, 0.18) 60%,
                rgba(255, 255, 255, 0.25) 100%
            );
            backdrop-filter: blur(28px) saturate(155%);
            -webkit-backdrop-filter: blur(28px) saturate(155%);
            border-radius: 1.45rem;
            border: 1px solid var(--glass-border-mid);
            box-shadow:
                0 12px 32px -6px rgba(12, 34, 62, 0.16),
                0 2px 6px rgba(12, 34, 62, 0.06),
                inset 0 1.5px 1px rgba(255, 255, 255, 0.85),
                inset 0 -1px 1px rgba(255, 255, 255, 0.25);
            transition: all 0.28s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .card::before {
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

        .card:hover {
            box-shadow:
                0 18px 40px -8px rgba(12, 34, 62, 0.22),
                inset 0 1.5px 1.2px rgba(255, 255, 255, 0.92);
        }

        .stat-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.38) 0%, rgba(235, 247, 255, 0.2) 100%);
            backdrop-filter: blur(24px) saturate(150%);
            -webkit-backdrop-filter: blur(24px) saturate(150%);
            border-radius: 1.25rem;
            padding: 18px;
            border: 1px solid rgba(255, 255, 255, 0.72);
            box-shadow: 0 8px 24px -6px rgba(12, 34, 62, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.85);
            transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .stat-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.56);
            border-color: #ffffff;
            box-shadow: 0 14px 28px -6px rgba(14, 116, 144, 0.2), inset 0 1px 1px #ffffff;
        }

        .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 4px 12px rgba(12, 34, 62, 0.08);
        }

        /* ============================================================
           PROGRESS BARS, BADGES & TRANSACTION / NOTIFICATION ITEMS
           ============================================================ */
        .progress-track {
            width: 100%;
            background: rgba(255, 255, 255, 0.48);
            border: 1px solid rgba(255, 255, 255, 0.75);
            border-radius: 100px;
            height: 9px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 100px;
            transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .notif-item {
            border-left: 4px solid transparent;
            border-top: 1px solid rgba(255, 255, 255, 0.65);
            border-right: 1px solid rgba(255, 255, 255, 0.65);
            border-bottom: 1px solid rgba(255, 255, 255, 0.65);
            background: rgba(255, 255, 255, 0.36);
            backdrop-filter: blur(12px);
            transition: all 0.25s ease;
            cursor: pointer;
            border-radius: 14px;
        }

        .notif-item.unread {
            border-left: 4px solid #0284c7;
            background: rgba(224, 242, 254, 0.62);
        }

        .notif-item.read {
            opacity: 0.78;
        }

        .notif-item:hover {
            background: rgba(255, 255, 255, 0.68);
            border-color: #ffffff;
        }

        .badge-completed {
            background: rgba(209, 250, 229, 0.88);
            border: 1px solid rgba(255, 255, 255, 0.85);
            color: #064e3b;
            padding: 4px 13px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-partial {
            background: rgba(254, 243, 199, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.85);
            color: #78350f;
            padding: 4px 13px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-pending {
            background: rgba(255, 255, 255, 0.68);
            border: 1px solid rgba(255, 255, 255, 0.88);
            color: #1e293b;
            padding: 4px 13px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .transaction-item {
            transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
            background: rgba(255, 255, 255, 0.38);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.72);
            border-radius: 1.15rem;
            box-shadow: 0 6px 18px -4px rgba(12, 34, 62, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }

        .transaction-item:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.62);
            border-color: #ffffff;
            box-shadow: 0 12px 26px -6px rgba(14, 116, 144, 0.2), inset 0 1px 1px #ffffff;
        }

        .profile-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #ffffff;
            box-shadow: 0 6px 16px rgba(12, 34, 62, 0.16);
        }

        /* ============================================================
           FLOATING BELL, POPOVER & TOASTS
           ============================================================ */
        #draggableNotifWidget {
            position: fixed;
            bottom: 28px;
            left: 28px;
            z-index: 99999;
            cursor: move;
            user-select: none;
            touch-action: none;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        .bell-floating-btn-widget {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.92) 0%, rgba(224, 242, 254, 0.82) 100%);
            backdrop-filter: blur(20px);
            border: 2px solid #ffffff;
            box-shadow: 0 14px 32px -6px rgba(12, 34, 62, 0.28), 0 0 20px rgba(255, 255, 255, 0.75);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0369a1;
            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease;
            text-decoration: none;
            outline: none;
            cursor: pointer;
            position: relative;
        }

        .bell-floating-btn-widget:hover {
            transform: scale(1.08);
            background: #ffffff;
            box-shadow: 0 18px 36px -6px rgba(14, 165, 233, 0.4), 0 0 24px rgba(255, 255, 255, 0.95);
        }

        .bell-floating-btn-widget.pulse-ring::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: rgba(125, 211, 252, 0.75);
            animation: bellPulse 2s infinite;
            z-index: -1;
        }

        @keyframes bellPulse {
            0% { transform: scale(0.95); opacity: 0.85; }
            100% { transform: scale(1.6); opacity: 0; }
        }

        .floating-badge-widget {
            position: absolute;
            top: -4px;
            right: -4px;
            background: #ef4444;
            color: #ffffff;
            font-size: 11px;
            font-weight: 800;
            min-width: 22px;
            height: 22px;
            padding: 0 4px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
            box-shadow: 0 3px 8px rgba(239, 68, 68, 0.4);
        }

        .notif-popover {
            position: absolute;
            bottom: 70px;
            left: 0;
            width: 340px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.86) 0%, rgba(224, 242, 254, 0.72) 100%);
            backdrop-filter: blur(30px) saturate(160%);
            -webkit-backdrop-filter: blur(30px) saturate(160%);
            border: 1.5px solid #ffffff;
            border-radius: 1.25rem;
            box-shadow: 0 24px 48px -10px rgba(10, 28, 52, 0.3), inset 0 1px 1px #ffffff;
            display: none;
            flex-direction: column;
            overflow: hidden;
            z-index: 100000;
            animation: popUp 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .notif-popover.active { display: flex; }

        @keyframes popUp {
            from { opacity: 0; transform: translateY(12px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .notif-header {
            padding: 13px 16px;
            background: rgba(255, 255, 255, 0.45);
            border-bottom: 1px solid rgba(255, 255, 255, 0.75);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .notif-header h4 { margin: 0; font-size: 13px; font-weight: 800; color: #091526; }
        .notif-body { max-height: 280px; overflow-y: auto; padding: 8px; }

        .notif-item-card {
            padding: 10px 12px;
            border-radius: 12px;
            margin-bottom: 6px;
            background: rgba(255, 255, 255, 0.58);
            border: 1px solid rgba(255, 255, 255, 0.85);
            transition: background 0.2s;
            cursor: pointer;
        }

        .notif-item-card.unread { background: rgba(224, 242, 254, 0.82); border-color: #7dd3fc; }
        .notif-item-card:hover { background: rgba(255, 255, 255, 0.9); }

        .notif-footer {
            padding: 10px;
            text-align: center;
            background: rgba(255, 255, 255, 0.45);
            border-top: 1px solid rgba(255, 255, 255, 0.75);
        }

        .notif-footer a { font-size: 12px; font-weight: 800; color: #0369a1; text-decoration: none; }

        .notification-toast,
        .notification-toast-widget {
            position: fixed;
            top: 22px;
            right: 22px;
            z-index: 100001;
            background: rgba(255, 255, 255, 0.84);
            backdrop-filter: blur(24px) saturate(155%);
            -webkit-backdrop-filter: blur(24px) saturate(155%);
            border: 1px solid #ffffff;
            border-radius: 1rem;
            padding: 15px 18px;
            box-shadow: 0 18px 40px -8px rgba(10, 28, 52, 0.24), inset 0 1px 1px #ffffff;
            border-left: 5px solid #0284c7;
            transform: translateX(180%);
            transition: transform 0.45s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            max-width: 360px;
            min-width: 280px;
        }

        .notification-toast.show,
        .notification-toast-widget.show { transform: translateX(0); }

        .notification-toast.success { border-left-color: #10b981; }
        .notification-toast.warning { border-left-color: #f59e0b; }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.62); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.3); }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.92); }

        @media (max-width: 767px) {
            .teacher-dashboard-frame { padding: 8px; }
            .teacher-dashboard-frame { height: auto; min-height: 100vh; overflow: visible; }
            .teacher-dashboard-shell { height: auto; min-height: calc(100vh - 16px); padding: 10px; overflow: visible; }
            .teacher-dashboard-content { height: auto; overflow: visible; }
            .transactions-content-grid { grid-template-columns: minmax(0, 1fr); flex: none; }
            .transactions-panel { min-height: 280px; }
            .transactions-panel-list { max-height: 340px !important; }
            .payno-sidebar { height: calc(100vh - 16px); }
            .mobile-sidebar-overlay:not(.hidden) {
                display: block;
                position: fixed;
                inset: 0;
                z-index: 40;
                background: rgba(15,23,42,.35);
                backdrop-filter: blur(4px);
            }
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body>

    <!-- Notification Toast -->
    <div id="notificationToast" class="notification-toast">
        <div class="flex items-start gap-3">
            <div id="toastIcon" class="text-sky-800 text-xl mt-0.5"><i class="fa-solid fa-bell"></i></div>
            <div class="flex-1">
                <p id="toastTitle" class="text-sm font-extrabold text-slate-950">Notification</p>
                <p id="toastMessage" class="text-xs font-semibold text-slate-700 mt-0.5 leading-relaxed"></p>
            </div>
            <button onclick="this.closest('.notification-toast').classList.remove('show')" class="text-slate-700 hover:text-slate-950 transition">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
    </div>

    <!-- Live Widget Toast -->
    <div id="notificationToastWidget" class="notification-toast-widget">
        <div style="display: flex; align-items: start; gap: 12px;">
            <div style="color: #0369a1; font-size: 20px; margin-top: 2px;">
                <i class="fa-solid fa-bell"></i>
            </div>
            <div>
                <p id="toastTitleWidget" style="margin:0; font-size: 13px; font-weight: 800; color: #091526;">New Notification</p>
                <p id="toastMessageWidget" style="margin: 3px 0 0 0; font-size: 12px; font-weight: 600; color: #334155; line-height: 1.4;"></p>
            </div>
        </div>
    </div>

    <!-- Floating Draggable Widget -->
    <div id="draggableNotifWidget" title="Drag to move | Click to open notifications">
        <div class="notif-popover" id="notifPopover">
            <div class="notif-header">
                <h4>Notifications</h4>
                <span style="font-size: 11px; font-weight: 700; color: #334155;" id="popoverUnreadCount"><?php echo $unread_count; ?> unread</span>
            </div>
            <div class="notif-body" id="popoverNotifList">
                <div style="text-align: center; color: #475569; font-size: 12px; font-weight: 600; padding: 20px;">Loading...</div>
            </div>
            <div class="notif-footer">
                <a href="/nyacyina/teacher/Teacher%20transactions.php"><i class="fa-solid fa-arrow-right"></i> Open Teacher Transactions Page</a>
            </div>
        </div>

        <div class="bell-floating-btn-widget <?php echo $unread_count > 0 ? 'pulse-ring' : ''; ?>" id="notifWidgetBtn" onclick="scrollToNotifications()">
            <i class="fa-solid fa-bell" style="font-size: 20px;"></i>
            <span class="floating-badge-widget" id="floatBadgeWidget" style="<?php echo $unread_count > 0 ? '' : 'display:none;'; ?>">
                <?php echo $unread_count; ?>
            </span>
        </div>
    </div>

    <!-- Main Content -->
    <div class="teacher-dashboard-frame">
        <div class="teacher-dashboard-shell arctic-shell">
            <div id="mobileOverlay" onclick="toggleSidebar()" class="mobile-sidebar-overlay hidden md:hidden"></div>
            <aside id="sidebar" class="payno-sidebar fixed md:relative inset-y-0 left-0 z-50 w-20 rounded-2xl flex flex-col items-center justify-between py-5 shrink-0 -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out">
                <div class="flex flex-col items-center gap-5 w-full">
                    <div class="w-11 h-11 bg-white/85 backdrop-blur-md rounded-2xl flex items-center justify-center text-sky-900 text-lg font-bold shadow-lg shadow-sky-900/15 border border-white" title="Kivuhills Academy">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <nav class="flex flex-col items-center gap-2.5 w-full px-2" aria-label="Teacher navigation">
                        <a href="teacher_dashboard.php" class="nav-icon-btn" title="Dashboard" aria-label="Dashboard"><i class="fa-solid fa-house text-sm"></i></a>
                        <a href="asses.php" class="nav-icon-btn" title="Assessments" aria-label="Assessments"><i class="fa-solid fa-file-lines text-sm"></i></a>
                        <a href="teacher_marks_class.php" class="nav-icon-btn" title="CAT & Marks" aria-label="CAT and marks"><i class="fa-solid fa-pen-to-square text-sm"></i></a>
                        <a href="attendance.php" class="nav-icon-btn" title="Attendance" aria-label="Attendance"><i class="fa-solid fa-clipboard-user text-sm"></i></a>
                        <a href="test.php" class="nav-icon-btn" title="Reports" aria-label="Reports"><i class="fa-solid fa-chart-simple text-sm"></i></a>
                        <a href="myclass.php" class="nav-icon-btn" title="Students" aria-label="Students"><i class="fa-solid fa-user-graduate text-sm"></i></a>
                        <a href="view_all_marks.php" class="nav-icon-btn" title="All Marks" aria-label="All marks"><i class="fa-solid fa-table text-sm"></i></a>
                        <a href="computer_manager.php" class="nav-icon-btn" title="Permissions" aria-label="Permissions"><i class="fa-solid fa-user-shield text-sm"></i></a>
                        <a href="Teacher transactions.php" class="nav-icon-btn active" title="Financial" aria-label="Financial transactions" aria-current="page"><i class="fa-solid fa-coins text-sm"></i></a>
                    </nav>
                </div>
                <div class="flex flex-col items-center gap-2.5 w-full px-2">
                    <a href="teacher_logout.php" class="nav-icon-btn text-rose-600 hover:text-rose-700 hover:bg-rose-100/85" title="Logout" aria-label="Logout">
                        <i class="fa-solid fa-right-from-bracket text-sm"></i>
                    </a>
                </div>
            </aside>
            <main class="teacher-dashboard-content min-w-0 flex flex-col gap-3.5">

            <!-- Header -->
            <header class="transactions-dashboard-header card px-5 sm:px-6 py-4 sm:py-5 mb-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleSidebar()" class="md:hidden text-slate-900 p-2.5 rounded-xl bg-white/55 backdrop-blur-md shadow-sm border border-white/80" aria-label="Open navigation menu">
                        <i class="fa-solid fa-bars text-sm"></i>
                    </button>
                    <div>
                    <h1 class="arctic-heading text-xl sm:text-2xl font-bold text-white uppercase tracking-wider drop-shadow-[0_2px_10px_rgba(12,38,72,0.28)]">My Financial Dashboard</h1>
                    <p class="text-xs sm:text-sm font-bold text-slate-900 mt-0.5">
                        <i class="fa-regular fa-calendar mr-1.5 text-sky-900"></i>
                        <?php echo date('l, F j, Y'); ?>
                    </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button onclick="refreshData()" class="p-2.5 rounded-xl bg-white/55 hover:bg-white/85 text-slate-950 border border-white/85 transition shadow-sm" title="Refresh">
                        <i class="fa-solid fa-rotate text-sm text-sky-900" id="refreshIcon"></i>
                    </button>
                    <a href="/nyacyina/teacher/teacher_dashboard.php"
                       class="px-4 py-2.5 rounded-xl bg-white/88 hover:bg-white text-slate-950 font-extrabold text-xs border border-white transition duration-200 shadow-md inline-flex items-center gap-2">
                        <i class="fa-solid fa-house text-sm text-sky-800"></i>
                        <span>Go to Dashboard</span>
                    </a>
                    <div class="flex items-center gap-3 pl-3 sm:pl-4 border-l border-white/65">
                        <img src="<?php echo $teacher_image_path; ?>" class="profile-avatar" onerror="this.src='/nyacyina/admin/uploads/teachers/default.png'">
                        <div>
                            <p class="text-sm font-extrabold text-slate-950"><?php echo htmlspecialchars($teacher_name); ?></p>
                            <p class="text-xs font-bold text-slate-800">Teacher Account</p>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Statistics -->
            <div class="transactions-stats grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <div class="stat-card">
                    <div class="flex items-center gap-3.5">
                        <div class="stat-icon bg-sky-100/85 text-sky-800"><i class="fa-solid fa-receipt"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Total</p>
                            <p class="text-xl font-extrabold text-slate-950"><?php echo count($transactions); ?></p>
                        </div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="flex items-center gap-3.5">
                        <div class="stat-icon bg-emerald-100/85 text-emerald-800"><i class="fa-solid fa-circle-check"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Completed</p>
                            <p class="text-xl font-extrabold text-emerald-800"><?php echo $completed_count; ?></p>
                        </div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="flex items-center gap-3.5">
                        <div class="stat-icon bg-amber-100/88 text-amber-800"><i class="fa-solid fa-clock"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Pending</p>
                            <p class="text-xl font-extrabold text-amber-800"><?php echo $pending_count; ?></p>
                        </div>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="flex items-center gap-3.5">
                        <div class="stat-icon bg-purple-100/85 text-purple-800"><i class="fa-solid fa-wallet"></i></div>
                        <div>
                            <p class="text-xs font-bold text-slate-800">Balance</p>
                            <p class="text-xl font-extrabold text-purple-900">$<?php echo number_format($total_owed - $total_paid, 2); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transactions Section -->
            <div class="transactions-content-grid">
            <section class="transactions-panel card p-5 sm:p-6 mb-6">
                <div class="transactions-panel-heading flex items-center justify-between mb-5 pb-2.5 border-b border-white/55">
                    <h3 class="arctic-heading text-sm sm:text-base font-bold text-slate-950 uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-sky-900"></i>
                        Assigned Transactions
                    </h3>
                    <span class="text-xs font-extrabold text-sky-950 bg-white/75 border border-white px-3 py-1 rounded-full">
                        <?php echo count($transactions); ?> total
                    </span>
                </div>

                <div class="transactions-panel-list space-y-3" id="transactionList">
                    <?php if (empty($transactions)): ?>
                        <div class="text-center py-12">
                            <i class="fa-solid fa-inbox text-5xl text-sky-900/70 mb-4"></i>
                            <p class="text-slate-950 font-extrabold">No transactions assigned yet</p>
                            <p class="text-slate-800 font-semibold text-sm mt-1">Transactions will appear here when assigned by the accountant</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($transactions as $t):
                            $total = (float)$t['total_amount'];
                            $settled = (float)$t['amount_settled'];
                            $pct = $t['progress_percent'] ?? 0;
                            $status = $t['status'] ?? 'pending';
                            $isCompleted = $status === 'completed';
                            $isIncome = $t['transaction_type'] === 'in';
                        ?>
                            <div class="transaction-item p-4" data-transaction-id="<?php echo $t['id']; ?>">
                                <div class="flex flex-wrap items-start justify-between mb-3 gap-2">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-extrabold text-slate-950 truncate"><?php echo htmlspecialchars($t['transaction_name']); ?></p>
                                        <p class="text-xs font-bold text-slate-800 flex items-center gap-1.5 mt-0.5">
                                            <i class="fa-regular fa-calendar text-sky-900"></i>
                                            <?php echo date('M d, Y', strtotime($t['created_at'])); ?>
                                            <span class="w-1 h-1 bg-slate-700 rounded-full"></span>
                                            <span class="capitalize"><?php echo $isIncome ? 'Payment' : 'Receiving'; ?></span>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <?php echo getStatusBadge($status); ?>
                                    </div>
                                </div>

                                <div class="progress-track mb-2.5">
                                    <div class="progress-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $isCompleted ? '#10b981' : '#0284c7'; ?>;"></div>
                                </div>

                                <div class="flex items-center justify-between text-xs font-bold">
                                    <span class="text-slate-800 amount-text">
                                        <span class="font-extrabold text-slate-950">$<?php echo number_format($settled, 2); ?></span>
                                        <span class="text-slate-700">of</span>
                                        <span class="font-extrabold text-slate-950">$<?php echo number_format($total, 2); ?></span>
                                        <?php if ($isCompleted): ?>
                                            <span class="text-emerald-800 font-extrabold ml-1.5"><i class="fa-solid fa-check-circle"></i> Complete</span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="font-extrabold text-slate-950 pct-text"><?php echo $pct; ?>%</span>
                                </div>

                                <?php if ($isCompleted): ?>
                                    <div class="mt-3 text-xs font-bold text-emerald-950 bg-emerald-100/80 p-2.5 rounded-xl flex items-center gap-2 border border-white/85">
                                        <i class="fa-solid fa-check-circle text-emerald-700"></i>
                                        <span>This transaction has been fully settled. Thank you!</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Notifications Section -->
            <section id="notificationsSection" class="transactions-panel card p-5 sm:p-6">
                <div class="transactions-panel-heading flex flex-wrap items-center justify-between mb-4 pb-2.5 border-b border-white/55 gap-2">
                    <h3 class="arctic-heading text-sm sm:text-base font-bold text-slate-950 uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-regular fa-bell text-sky-900"></i>
                        Notifications
                        <span id="notifBadge" class="text-xs bg-white/85 text-sky-950 border border-white px-3 py-0.5 rounded-full font-extrabold <?php echo $unread_count > 0 ? '' : 'hidden'; ?>">
                            <?php echo $unread_count; ?> unread
                        </span>
                    </h3>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-bold text-slate-800" id="notifCountText"><?php echo $unread_count; ?> unread</span>
                        <button onclick="markAllRead()" id="markAllBtn" class="text-xs font-extrabold text-sky-950 bg-white/65 hover:bg-white border border-white/85 px-3 py-1 rounded-full transition <?php echo $unread_count > 0 ? '' : 'hidden'; ?>">
                            <i class="fa-regular fa-circle-check mr-1"></i> Mark all read
                        </button>
                    </div>
                </div>

                <div class="transactions-panel-list space-y-2 max-h-[320px] overflow-y-auto pr-1" id="notifList">
                    <?php if (empty($notifications)): ?>
                        <div class="text-center py-10">
                            <i class="fa-regular fa-bell-slash text-4xl text-sky-900/60 mb-3"></i>
                            <p class="text-slate-900 text-sm font-extrabold">No notifications yet</p>
                            <p class="text-slate-800 text-xs font-semibold mt-1">Notifications will appear here when assigned</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($notifications as $n): $isUnread = !$n['is_read']; ?>
                            <div class="notif-item <?php echo $isUnread ? 'unread' : 'read'; ?> p-4" id="notif_<?php echo $n['id']; ?>" onclick="markRead(<?php echo $n['id']; ?>)">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <p class="text-sm font-extrabold text-slate-950"><?php echo htmlspecialchars($n['title']); ?></p>
                                            <?php if ($isUnread): ?>
                                                <span class="text-[10px] bg-white/90 text-sky-950 border border-white px-2 py-0.5 rounded-full font-extrabold">New</span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-xs font-semibold text-slate-800 mt-1 leading-relaxed"><?php echo htmlspecialchars($n['message']); ?></p>
                                    </div>
                                    <span class="text-[10px] font-bold text-slate-700 whitespace-nowrap flex-shrink-0"><?php echo date('M d, h:i A', strtotime($n['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
            </div>

            <!-- Footer -->
            <footer class="transactions-footer mt-7 text-center text-xs font-bold text-slate-900 border-t border-white/55 pt-5">
                <p>© <?php echo date('Y'); ?> NextGen Tech. All rights reserved.</p>
            </footer>
            </main>
        </div>
    </div>

    <!-- Floating Chat Notification Widget Container -->
    <div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: system-ui, -apple-system, sans-serif;">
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

        <div style="position: relative; display: inline-block;">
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
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }
    </style>

    <script>
        let lastUnreadCount = <?php echo $unread_count; ?>;
        let lastUnreadCountWidget = <?php echo $unread_count; ?>;
        let autoRefreshInterval = null;

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobileOverlay');
            if (!sidebar || !overlay) return;
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }

        function scrollToNotifications() {
            document.getElementById('notificationsSection').scrollIntoView({ behavior: 'smooth', block: 'start' });
            const btn = document.querySelector('.bell-floating-btn-widget');
            if (btn) {
                btn.style.transform = 'scale(0.92)';
                setTimeout(() => btn.style.transform = '', 200);
            }
        }

        function showToast(title, message, type = 'info') {
            const toast = document.getElementById('notificationToast');
            const toastTitle = document.getElementById('toastTitle');
            const toastMessage = document.getElementById('toastMessage');
            const toastIcon = document.getElementById('toastIcon');

            toast.className = 'notification-toast';
            if (type === 'success') {
                toast.classList.add('success');
                toastIcon.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-700"></i>';
            } else if (type === 'warning') {
                toast.classList.add('warning');
                toastIcon.innerHTML = '<i class="fa-solid fa-triangle-exclamation text-amber-700"></i>';
            } else {
                toastIcon.innerHTML = '<i class="fa-solid fa-bell text-sky-800"></i>';
            }

            toastTitle.textContent = title;
            toastMessage.textContent = message;
            toast.classList.add('show');

            clearTimeout(toast.timeout);
            toast.timeout = setTimeout(() => toast.classList.remove('show'), 5000);
        }

        function updateUnreadCountDisplay(count) {
            const floatBadge = document.getElementById('floatBadgeWidget');
            const btnElem = document.getElementById('notifWidgetBtn');
            if (floatBadge) {
                if (count > 0) {
                    floatBadge.style.display = 'flex';
                    floatBadge.textContent = count;
                    if (btnElem) btnElem.classList.add('pulse-ring');
                } else {
                    floatBadge.style.display = 'none';
                    if (btnElem) btnElem.classList.remove('pulse-ring');
                }
            }

            const notifBadge = document.getElementById('notifBadge');
            if (notifBadge) {
                if (count > 0) {
                    notifBadge.classList.remove('hidden');
                    notifBadge.textContent = count + ' unread';
                } else {
                    notifBadge.classList.add('hidden');
                }
            }

            const countText = document.getElementById('notifCountText');
            if (countText) {
                countText.textContent = count + ' unread';
            }

            const popoverCount = document.getElementById('popoverUnreadCount');
            if (popoverCount) {
                popoverCount.textContent = count + ' unread';
            }

            const markAllBtn = document.getElementById('markAllBtn');
            if (markAllBtn) {
                if (count > 0) {
                    markAllBtn.classList.remove('hidden');
                } else {
                    markAllBtn.classList.add('hidden');
                }
            }

            lastUnreadCount = count;
            lastUnreadCountWidget = count;
        }

        function markRead(id) {
            const el = document.getElementById('notif_' + id);
            if (!el || !el.classList.contains('unread')) return;

            el.classList.remove('unread');
            el.classList.add('read');

            fetch('Teacher transactions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=mark_read&notification_id=' + encodeURIComponent(id)
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    updateUnreadCountDisplay(data.unread_count);
                    if (data.unread_count === 0) {
                        showToast('All Clear', 'All notifications have been read', 'success');
                    }
                }
            })
            .catch(() => {
                el.classList.remove('read');
                el.classList.add('unread');
            });
        }

        function markAllRead() {
            const unreadItems = document.querySelectorAll('.notif-item.unread');
            if (unreadItems.length === 0) return;

            unreadItems.forEach(el => {
                el.classList.remove('unread');
                el.classList.add('read');
            });

            fetch('Teacher transactions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=mark_all_read'
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    updateUnreadCountDisplay(0);
                    showToast('All Read', 'All notifications have been marked as read', 'success');
                }
            })
            .catch(() => {
                unreadItems.forEach(el => {
                    el.classList.remove('read');
                    el.classList.add('unread');
                });
            });
        }

        function refreshData() {
            const icon = document.getElementById('refreshIcon');
            if (icon) icon.classList.add('fa-spin');

            fetch('Teacher transactions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get_latest'
            })
            .then(r => r.json())
            .then(res => {
                if (icon) icon.classList.remove('fa-spin');
                if (!res.success) return;

                const data = res.data;

                if (data.unread_count !== undefined) {
                    const oldCount = lastUnreadCount;
                    updateUnreadCountDisplay(data.unread_count);

                    if (data.unread_count > oldCount && data.notifications && data.notifications.length > 0) {
                        const latest = data.notifications[0];
                        showToast(latest.title || 'New Notification', latest.message || 'You have a new notification', 'info');
                    }
                }

                if (data.notifications) {
                    const list = document.getElementById('notifList');
                    let html = '';
                    data.notifications.forEach(n => {
                        const isUnread = n.is_read == 0;
                        html += `
                            <div class="notif-item ${isUnread ? 'unread' : 'read'} p-4" id="notif_${n.id}" onclick="markRead(${n.id})">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <p class="text-sm font-extrabold text-slate-950">${escapeHtml(n.title)}</p>
                                            ${isUnread ? '<span class="text-[10px] bg-white/90 text-sky-950 border border-white px-2 py-0.5 rounded-full font-extrabold">New</span>' : ''}
                                        </div>
                                        <p class="text-xs font-semibold text-slate-800 mt-1 leading-relaxed">${escapeHtml(n.message)}</p>
                                    </div>
                                    <span class="text-[10px] font-bold text-slate-700 whitespace-nowrap flex-shrink-0">${formatDate(n.created_at)}</span>
                                </div>
                            </div>
                        `;
                    });
                    list.innerHTML = html || '<div class="text-center py-10"><i class="fa-regular fa-bell-slash text-4xl text-sky-900/60 mb-3"></i><p class="text-slate-900 text-sm font-extrabold">No notifications yet</p></div>';
                }

                if (data.transactions) {
                    data.transactions.forEach(t => {
                        const item = document.querySelector(`.transaction-item[data-transaction-id="${t.id}"]`);
                        if (item) {
                            const fill = item.querySelector('.progress-fill');
                            const pctText = item.querySelector('.pct-text');
                            const amountText = item.querySelector('.amount-text');
                            const badgeContainer = item.querySelector('.flex.items-center.gap-2.flex-shrink-0');

                            if (fill) {
                                fill.style.width = t.progress_percent + '%';
                                fill.style.background = t.status === 'completed' ? '#10b981' : '#0284c7';
                            }
                            if (pctText) pctText.textContent = t.progress_percent + '%';
                            if (amountText) {
                                const settled = parseFloat(t.settled_amount || 0);
                                const total = parseFloat(t.total_amount || 0);
                                const isCompleted = t.status === 'completed';
                                amountText.innerHTML = `
                                    <span class="font-extrabold text-slate-950">$${settled.toFixed(2)}</span>
                                    <span class="text-slate-700">of</span>
                                    <span class="font-extrabold text-slate-950">$${total.toFixed(2)}</span>
                                    ${isCompleted ? '<span class="text-emerald-800 font-extrabold ml-1.5"><i class="fa-solid fa-check-circle"></i> Complete</span>' : ''}
                                `;
                            }
                            if (badgeContainer) {
                                if (t.status === 'completed') {
                                    badgeContainer.innerHTML = '<span class="badge-completed"><i class="fa-solid fa-check-circle"></i> Completed</span>';
                                } else if (t.status === 'partial') {
                                    badgeContainer.innerHTML = '<span class="badge-partial"><i class="fa-solid fa-clock"></i> Partial</span>';
                                } else {
                                    badgeContainer.innerHTML = '<span class="badge-pending"><i class="fa-solid fa-hourglass-half"></i> Pending</span>';
                                }
                            }
                        }
                    });
                }
            })
            .catch(() => {
                if (icon) icon.classList.remove('fa-spin');
            });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateStr) {
            const d = new Date(dateStr);
            return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) + ', ' +
                   d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
        }

        function startAutoRefresh() {
            if (autoRefreshInterval) clearInterval(autoRefreshInterval);
            autoRefreshInterval = setInterval(refreshData, 10000);
        }
        startAutoRefresh();

        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                refreshData();
            }
        });

        // Drag functionality for floating notification widget
        const dragElem = document.getElementById('draggableNotifWidget');
        let isDragging = false, currentX = 0, currentY = 0, initialX = 0, initialY = 0, xOffset = 0, yOffset = 0;

        dragElem.addEventListener('mousedown', dragStart);
        document.addEventListener('mouseup', dragEnd);
        document.addEventListener('mousemove', drag);

        dragElem.addEventListener('touchstart', dragStart, { passive: false });
        document.addEventListener('touchend', dragEnd);
        document.addEventListener('touchmove', drag, { passive: false });

        function dragStart(e) {
            if (e.type === "touchstart") {
                initialX = e.touches[0].clientX - xOffset;
                initialY = e.touches[0].clientY - yOffset;
            } else {
                initialX = e.clientX - xOffset;
                initialY = e.clientY - yOffset;
            }
            if (e.target.closest('#draggableNotifWidget')) {
                isDragging = true;
                dragElem.style.cursor = 'grabbing';
            }
        }

        function dragEnd() {
            initialX = currentX;
            initialY = currentY;
            isDragging = false;
            dragElem.style.cursor = 'move';
        }

        function drag(e) {
            if (isDragging) {
                e.preventDefault();
                if (e.type === "touchmove") {
                    currentX = e.touches[0].clientX - initialX;
                    currentY = e.touches[0].clientY - initialY;
                } else {
                    currentX = e.clientX - initialX;
                    currentY = e.clientY - initialY;
                }
                xOffset = currentX;
                yOffset = currentY;
                dragElem.style.transform = `translate3d(${currentX}px, ${currentY}px, 0)`;
            }
        }

        // Chat notification polling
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
                    icon: '/nyacyina/logo.jpg'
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
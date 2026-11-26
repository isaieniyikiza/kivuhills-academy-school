<?php
session_start();

// Check if teacher is authenticated
if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

// ============================================================
// DATABASE CONNECTION - using your existing db.php
// ============================================================
require_once '../db.php';

// Get teacher info from session
$teacherId = $_SESSION['teacher_id'];
$teacherName = $_SESSION['teacher_name'] ?? 'Teacher';
$teacherUsername = $_SESSION['teacher_username'] ?? 'teacher';

// Get teacher profile image
try {
    $stmt = $pdo->prepare("SELECT full_name, username, profile_image FROM teachers WHERE id = ?");
    $stmt->execute([$teacherId]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($teacher) {
        $teacherName = htmlspecialchars($teacher['full_name']);
        $teacherUsername = htmlspecialchars($teacher['username']);
        
        $dbImage = trim($teacher['profile_image']);
        if (!empty($dbImage)) {
            $cleanPath = ltrim(str_replace('admin/', '', $dbImage), '/');
            $teacherImage = '../admin/' . $cleanPath;
            $serverPath = __DIR__ . '/../admin/' . $cleanPath;
            
            if (!file_exists($serverPath)) {
                $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0ea5e9&color=ffffff&size=128';
            }
        } else {
            $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0ea5e9&color=ffffff&size=128';
        }
    }
} catch (Exception $e) {
    $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0ea5e9&color=ffffff&size=128';
}

// ============================================================
// HANDLE AJAX REQUESTS
// ============================================================
$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    // ---------- CREATE ASSESSMENT ----------
    if ($action === 'create_assessment') {
        $name = trim($_POST['name'] ?? '');
        $teacher = trim($_POST['teacher'] ?? $teacherName);
        
        if (empty($name)) {
            $response['message'] = 'Assessment name is required.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO assessments (name, teacher, teacher_id) VALUES (?, ?, ?)");
                $stmt->execute([$name, $teacher, $teacherId]);
                $newId = $pdo->lastInsertId();
                $response['success'] = true;
                $response['message'] = 'Assessment created successfully.';
                $response['assessment'] = [
                    'id' => (int)$newId,
                    'name' => $name,
                    'teacher' => $teacher,
                    'created_at' => date('M d, Y H:i'),
                    'questions' => []
                ];
            } catch (PDOException $e) {
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        }
        echo json_encode($response);
        exit;
    }

    // ---------- ADD QUESTION ----------
    if ($action === 'add_question') {
        $assessment_id = (int)($_POST['assessment_id'] ?? 0);
        $question_text = trim($_POST['question_text'] ?? '');
        $options = $_POST['options'] ?? [];
        $correct_answers = $_POST['correct_answers'] ?? [];
        $time_limit = (int)($_POST['time_limit'] ?? 30);

        if ($assessment_id <= 0 || empty($question_text) || count($options) < 2) {
            $response['message'] = 'Invalid question data.';
        } else {
            try {
                while (count($options) < 6) {
                    $options[] = '';
                }
                $correct_json = json_encode($correct_answers);
                
                $stmt = $pdo->prepare("
                    INSERT INTO questions 
                    (assessment_id, question_text, option_a, option_b, option_c, option_d, option_e, option_f, correct_answers, time_limit)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $assessment_id,
                    $question_text,
                    $options[0] ?? '',
                    $options[1] ?? '',
                    $options[2] ?? '',
                    $options[3] ?? '',
                    $options[4] ?? '',
                    $options[5] ?? '',
                    $correct_json,
                    $time_limit
                ]);
                $newQId = $pdo->lastInsertId();
                $response['success'] = true;
                $response['message'] = 'Question added.';
                $response['question'] = [
                    'id' => (int)$newQId,
                    'text' => $question_text,
                    'options' => array_values(array_filter($options, fn($o) => $o !== '')),
                    'correct_answers' => array_map('intval', $correct_answers),
                    'time' => $time_limit
                ];
            } catch (PDOException $e) {
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        }
        echo json_encode($response);
        exit;
    }

    // ---------- DELETE ASSESSMENT ----------
    if ($action === 'delete_assessment') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $response['message'] = 'Invalid ID.';
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM assessments WHERE id = ? AND teacher_id = ?");
                $stmt->execute([$id, $teacherId]);
                $response['success'] = true;
                $response['message'] = 'Assessment deleted.';
            } catch (PDOException $e) {
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        }
        echo json_encode($response);
        exit;
    }

    // ---------- DELETE QUESTION ----------
    if ($action === 'delete_question') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $response['message'] = 'Invalid ID.';
        } else {
            try {
                $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
                $stmt->execute([$id]);
                $response['success'] = true;
                $response['message'] = 'Question deleted.';
            } catch (PDOException $e) {
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        }
        echo json_encode($response);
        exit;
    }
}

// Handle Real-Time Notification Widget AJAX API Requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['widget_action'])) {
    header('Content-Type: application/json');
    if (!$teacherId) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    if ($_POST['widget_action'] === 'fetch_unread') {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
            $stmt->execute([$teacherId]);
            $unread_count = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = 'teacher' ORDER BY created_at DESC LIMIT 6");
            $stmt->execute([$teacherId]);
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
            $stmt->execute([$nid, $teacherId]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false]);
        }
        exit;
    }
}

// ============================================================
// FETCH DATA FOR PAGE LOAD
// ============================================================
$assessments = [];
try {
    if (isset($pdo) && $pdo instanceof PDO) {
        $stmt = $pdo->prepare("SELECT * FROM assessments WHERE teacher_id = ? ORDER BY created_at DESC");
        $stmt->execute([$teacherId]);
        $assessments = $stmt->fetchAll();
        
        foreach ($assessments as &$a) {
            $qStmt = $pdo->prepare("SELECT * FROM questions WHERE assessment_id = ? ORDER BY id");
            $qStmt->execute([$a['id']]);
            $questions = $qStmt->fetchAll();
            $a['questions'] = array_map(function($q) {
                $opts = [];
                for ($i = 0; $i < 6; $i++) {
                    $key = 'option_' . chr(97 + $i);
                    if (!empty($q[$key])) {
                        $opts[] = $q[$key];
                    }
                }
                $correct_answers = json_decode($q['correct_answers'], true) ?? [];
                return [
                    'id' => (int)$q['id'],
                    'text' => $q['question_text'],
                    'options' => $opts,
                    'correct_answers' => $correct_answers,
                    'time' => (int)$q['time_limit']
                ];
            }, $questions);
        }
    }
} catch (PDOException $e) {
    $dbError = "Database error: " . $e->getMessage();
}

// Initial notification count
$initial_unread = 0;
if ($teacherId && isset($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
        $stmt->execute([$teacherId]);
        $initial_unread = (int)$stmt->fetchColumn();
    } catch (PDOException $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Assessment Builder · KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap');

        :root {
            --glass-border-light: rgba(255, 255, 255, 0.85);
            --glass-border-mid: rgba(255, 255, 255, 0.55);
            --glass-border-subtle: rgba(255, 255, 255, 0.35);
            --arctic-glow: rgba(125, 211, 252, 0.55);
            --deep-arctic-shadow: rgba(10, 30, 58, 0.25);
        }

        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
            box-sizing: border-box;
        }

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
            display: flex;
            align-items: center;
            justify-content: center;
            color: #091526;
            overflow-x: hidden;
            position: relative;
        }

        /* Ambient Floating Light Orbs for Depth Refraction */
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
           MAIN OUTER FROSTED SHELL (LIQUID GLASS 2.0)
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

        /* ============================================================
           TRANSLUCENT LIQUID GLASS CARDS & PANELS
           ============================================================ */
        .payno-card {
            position: relative;
            background: linear-gradient(
                145deg,
                rgba(255, 255, 255, 0.32) 0%,
                rgba(235, 246, 255, 0.16) 60%,
                rgba(255, 255, 255, 0.24) 100%
            );
            backdrop-filter: blur(28px) saturate(155%);
            -webkit-backdrop-filter: blur(28px) saturate(155%);
            border: 1px solid var(--glass-border-mid);
            box-shadow: 
                0 12px 32px -6px rgba(12, 34, 62, 0.16),
                0 2px 6px rgba(12, 34, 62, 0.06),
                inset 0 1.5px 1px rgba(255, 255, 255, 0.85),
                inset 0 -1px 1px rgba(255, 255, 255, 0.25);
            border-radius: 1.35rem;
            transition: transform 0.32s cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 0.32s cubic-bezier(0.22, 1, 0.36, 1),
                        border-color 0.32s ease,
                        background 0.32s ease;
        }

        .payno-card::before {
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

        .payno-card-subtle {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.36) 0%, rgba(235, 247, 255, 0.2) 100%);
            backdrop-filter: blur(26px) saturate(145%);
            -webkit-backdrop-filter: blur(26px) saturate(145%);
            border: 1px solid rgba(255, 255, 255, 0.68);
            border-radius: 1rem;
            box-shadow: 
                0 6px 18px -4px rgba(12, 34, 62, 0.1),
                inset 0 1px 0.5px rgba(255, 255, 255, 0.8);
            transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .stat-card {
            position: relative;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.36) 0%, rgba(235, 247, 255, 0.2) 100%);
            backdrop-filter: blur(26px) saturate(150%);
            -webkit-backdrop-filter: blur(26px) saturate(150%);
            border: 1px solid rgba(255, 255, 255, 0.72);
            border-radius: 1.15rem;
            padding: 0.85rem 1rem;
            box-shadow: 
                0 10px 24px -6px rgba(12, 34, 62, 0.14),
                inset 0 1.5px 1px rgba(255, 255, 255, 0.85);
            transition: all 0.25s ease;
        }
        .stat-card:hover {
            background: rgba(255, 255, 255, 0.52);
            transform: translateY(-2px);
            border-color: #ffffff;
        }

        /* ============================================================
           FROSTED FLOATING SIDEBAR
           ============================================================ */
        .payno-sidebar {
            background: linear-gradient(
                180deg,
                rgba(255, 255, 255, 0.34) 0%,
                rgba(224, 242, 254, 0.16) 50%,
                rgba(255, 255, 255, 0.26) 100%
            );
            backdrop-filter: blur(32px) saturate(160%);
            -webkit-backdrop-filter: blur(32px) saturate(160%);
            border: 1.5px solid rgba(255, 255, 255, 0.72);
            box-shadow: 
                0 18px 40px -8px rgba(12, 34, 62, 0.2),
                inset 0 1.5px 1px rgba(255, 255, 255, 0.85);
        }

        .nav-icon-btn {
            width: 42px;
            height: 42px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0f294a;
            transition: all 0.28s cubic-bezier(0.22, 1, 0.36, 1);
            background: rgba(255, 255, 255, 0.24);
            border: 1px solid rgba(255, 255, 255, 0.45);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.6);
            cursor: pointer;
        }

        .nav-icon-btn:hover {
            color: #0369a1;
            background: rgba(255, 255, 255, 0.72);
            border-color: #ffffff;
            transform: translateY(-2px) scale(1.04);
            box-shadow: 
                0 8px 20px rgba(56, 189, 248, 0.3),
                0 0 14px rgba(255, 255, 255, 0.75);
        }

        .nav-icon-btn.active {
            background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
            color: #0369a1;
            border-color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 
                0 0 22px rgba(255, 255, 255, 0.9),
                0 10px 22px -4px rgba(14, 165, 233, 0.42),
                inset 0 1px 1px #ffffff;
        }

        /* ============================================================
           LUMINOUS ARCTIC TELEMETRY CARD (3D GLASS REFLECTION)
           ============================================================ */
        .credit-card-gradient {
            position: relative;
            background: linear-gradient(
                135deg,
                rgba(18, 52, 92, 0.72) 0%,
                rgba(38, 108, 168, 0.56) 52%,
                rgba(125, 211, 252, 0.48) 100%
            );
            backdrop-filter: blur(30px) saturate(165%);
            -webkit-backdrop-filter: blur(30px) saturate(165%);
            border: 1.5px solid rgba(255, 255, 255, 0.82);
            box-shadow: 
                0 20px 42px -10px rgba(12, 38, 72, 0.42),
                0 0 24px rgba(125, 211, 252, 0.25),
                inset 0 1.5px 1.5px rgba(255, 255, 255, 0.85);
            transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease;
        }

        .credit-card-gradient::after {
            content: '';
            position: absolute;
            top: -60%;
            left: -30%;
            width: 160%;
            height: 120%;
            background: linear-gradient(
                115deg,
                rgba(255, 255, 255, 0.32) 0%,
                rgba(255, 255, 255, 0.08) 42%,
                transparent 43%
            );
            pointer-events: none;
        }

        .credit-card-gradient:hover {
            transform: translateY(-3px);
            box-shadow: 
                0 24px 48px -10px rgba(12, 38, 72, 0.48),
                0 0 30px rgba(186, 230, 253, 0.45),
                inset 0 1.5px 2px rgba(255, 255, 255, 0.95);
        }

        /* ============================================================
           FROSTED INPUTS & BUTTONS
           ============================================================ */
        input[type="text"], input[type="number"], select, textarea {
            background: rgba(255, 255, 255, 0.45);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 0.75rem;
            padding: 0.5rem 0.85rem;
            font-size: 0.8rem;
            font-weight: 600;
            color: #091526;
            transition: all 0.2s;
            width: 100%;
        }
        input::placeholder, textarea::placeholder { color: #475569; }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.3);
            background: rgba(255, 255, 255, 0.85);
        }

        .btn-primary {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.92) 0%, rgba(240, 249, 255, 0.82) 100%);
            backdrop-filter: blur(16px);
            color: #091526;
            font-weight: 800;
            padding: 0.55rem 1.35rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
            border: 1px solid #ffffff;
            cursor: pointer;
            box-shadow: 
                0 0 18px rgba(255, 255, 255, 0.6),
                0 6px 16px -2px rgba(14, 116, 144, 0.2),
                inset 0 1px 0 #ffffff;
        }
        .btn-primary:hover {
            background: #ffffff;
            transform: translateY(-1.5px);
            box-shadow: 
                0 0 26px rgba(255, 255, 255, 0.95),
                0 10px 22px -2px rgba(14, 165, 233, 0.32);
        }

        .btn-outline {
            background: rgba(255, 255, 255, 0.32);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.75);
            font-weight: 700;
            padding: 0.5rem 1.15rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            color: #0f294a;
            transition: all 0.2s;
            cursor: pointer;
        }
        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.78);
            border-color: #ffffff;
        }

        .configure-glow-btn {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            font-size: 12px;
            font-weight: 800;
            padding: 8px 18px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 9999px;
            cursor: pointer;
            box-shadow: 0 6px 18px rgba(2, 132, 199, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.6);
            transition: all 0.25s ease;
            letter-spacing: 0.03em;
        }
        .configure-glow-btn:hover {
            transform: translateY(-1.5px) scale(1.03);
            box-shadow: 0 10px 24px rgba(56, 189, 248, 0.6), 0 0 14px rgba(255, 255, 255, 0.7);
        }

        /* ============================================================
           ASSESSMENT & QUESTION ITEMS
           ============================================================ */
        .option-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.3rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.45);
        }
        .option-row:last-child { border-bottom: none; }
        .option-row input[type="text"] { flex: 1; }
        .option-row input[type="checkbox"] { 
            width: 1.15rem; height: 1.15rem; accent-color: #0284c7; cursor: pointer;
        }

        .badge {
            font-size: 0.62rem;
            font-weight: 800;
            padding: 0.15rem 0.6rem;
            border-radius: 9999px;
            border: 1px solid rgba(255, 255, 255, 0.75);
        }

        .assessment-item {
            transition: all 0.2s ease;
            cursor: pointer;
            border-radius: 0.9rem;
            padding: 0.65rem 0.75rem;
            background: rgba(255, 255, 255, 0.26);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }
        .assessment-item:hover {
            background: rgba(255, 255, 255, 0.58);
            border-color: #ffffff;
            transform: translateX(2px);
        }
        .assessment-item.active {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.85) 0%, rgba(224, 242, 254, 0.72) 100%);
            border: 1.5px solid #ffffff;
            box-shadow: 0 8px 20px -4px rgba(14, 165, 233, 0.28), inset 0 1px 1px #ffffff;
        }

        .question-item {
            transition: all 0.22s ease;
            border-radius: 0.95rem;
            padding: 0.8rem;
            background: rgba(255, 255, 255, 0.36);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.68);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }
        .question-item:hover {
            background: rgba(255, 255, 255, 0.68);
            border-color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 10px 22px -6px rgba(14, 116, 144, 0.2);
        }

        .question-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: white;
            font-size: 0.7rem;
            font-weight: 800;
            flex-shrink: 0;
            border: 1px solid rgba(255, 255, 255, 0.85);
            box-shadow: 0 2px 8px rgba(2, 132, 199, 0.35);
        }

        .cyan-glow-dot {
            box-shadow: 0 0 10px #38bdf8, 0 0 22px #7dd3fc;
        }

        /* ============================================================
           QUESTION VIEWER MODAL (ARCTIC LIQUID GLASS 2.0)
           ============================================================ */
        .question-viewer-overlay {
            position: fixed;
            inset: 0;
            background: rgba(9, 21, 38, 0.38);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 999;
            padding: 1rem;
        }
        .question-viewer-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.78) 0%, rgba(224, 242, 254, 0.58) 100%);
            backdrop-filter: blur(34px) saturate(165%);
            -webkit-backdrop-filter: blur(34px) saturate(165%);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            max-width: 600px;
            width: 100%;
            border-radius: 1.75rem;
            padding: 2rem 1.65rem 1.65rem;
            box-shadow: 0 32px 64px -12px rgba(10, 28, 52, 0.38), inset 0 1.5px 1.5px #ffffff;
            position: relative;
            animation: slideIn 0.25s ease-out;
        }
        .viewer-option {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 1rem;
            border-radius: 0.85rem;
            background: rgba(255, 255, 255, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.85);
            margin-bottom: 0.5rem;
            font-weight: 700;
            font-size: 0.88rem;
            color: #091526;
        }
        .viewer-option.correct {
            background: rgba(209, 250, 229, 0.85);
            border-color: #34d399;
            color: #064e3b;
        }
        .viewer-option .check {
            color: #059669;
            font-weight: 800;
            margin-left: auto;
        }
        .viewer-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
        }
        .viewer-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255, 255, 255, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 9999px;
            width: 34px;
            height: 34px;
            font-size: 1rem;
            color: #091526;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .viewer-close:hover { background: #ffffff; transform: scale(1.05); }
        .viewer-counter {
            font-size: 0.8rem;
            font-weight: 800;
            color: #0f294a;
        }

        /* Custom Glass Scrollbar */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.62); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.3); }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.92); }

        .hidden { display: none !important; }
        .slide-in { animation: slideIn 0.3s cubic-bezier(0.22, 1, 0.36, 1); }
        @keyframes slideIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes pointFinger {
            0%   { transform: translateY(0) rotate(0deg); }
            50%  { transform: translateY(6px) rotate(8deg); }
            100% { transform: translateY(0) rotate(0deg); }
        }

        .lg\:col-span-3 { grid-column: span 3 / span 3; }
        @media (max-width: 1024px) {
            .lg\:col-span-3 { grid-column: span 1 / span 1; }
            .lg\:grid-cols-5 { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .arctic-shell { border-radius: 1.35rem; }
            .option-row { flex-wrap: wrap; gap: 0.25rem; }
            .right-panel-mobile-hide { display: none !important; }
        }

        /* ============================================================
           FLOATING NOTIFICATION & CHAT WIDGETS (ARCTIC LIQUID GLASS 2.0)
           ============================================================ */
        #draggableNotifWidget {
            position: fixed;
            bottom: 28px;
            left: 28px;
            z-index: 99999;
            cursor: move;
            user-select: none;
            touch-action: none;
        }
        .bell-floating-btn-widget {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.65) 0%, rgba(186, 230, 253, 0.42) 100%);
            backdrop-filter: blur(28px) saturate(160%);
            -webkit-backdrop-filter: blur(28px) saturate(160%);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            box-shadow: 
                0 16px 34px -6px rgba(12, 38, 72, 0.32),
                0 0 18px rgba(186, 230, 253, 0.45),
                inset 0 1.5px 1.5px rgba(255, 255, 255, 0.95);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #091526;
            transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.28s ease;
            cursor: pointer;
        }
        .bell-floating-btn-widget:hover {
            transform: scale(1.1) translateY(-2px);
            box-shadow: 
                0 0 28px rgba(125, 211, 252, 0.85),
                0 20px 38px -4px rgba(14, 116, 144, 0.45),
                inset 0 1.5px 2px #ffffff;
        }
        .bell-floating-btn-widget.pulse-ring::before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: #7dd3fc;
            animation: bellPulse 2s infinite;
            z-index: -1;
        }
        @keyframes bellPulse {
            0% { transform: scale(0.95); opacity: 0.85; }
            100% { transform: scale(1.65); opacity: 0; }
        }
        .floating-badge-widget {
            position: absolute;
            top: -3px;
            right: -3px;
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: #ffffff;
            font-size: 11px;
            font-weight: 800;
            min-width: 22px;
            height: 22px;
            padding: 0 5px;
            border-radius: 999px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
            box-shadow: 0 0 14px rgba(56, 189, 248, 0.8);
        }
        .notif-popover {
            position: absolute;
            bottom: 72px;
            left: 0;
            width: 345px;
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.56) 0%, rgba(224, 242, 254, 0.36) 100%);
            backdrop-filter: blur(32px) saturate(165%);
            -webkit-backdrop-filter: blur(32px) saturate(165%);
            border: 1.5px solid rgba(255, 255, 255, 0.88);
            border-radius: 20px;
            box-shadow: 0 24px 48px -10px rgba(12, 34, 62, 0.28), inset 0 1.5px 1.5px rgba(255, 255, 255, 0.92);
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
            padding: 14px 16px;
            background: rgba(255, 255, 255, 0.38);
            border-bottom: 1px solid rgba(255, 255, 255, 0.72);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notif-header h4 { margin: 0; font-size: 13px; font-weight: 800; color: #091526; text-transform: uppercase; letter-spacing: 0.06em; }
        .notif-body { max-height: 280px; overflow-y: auto; padding: 10px; }
        .notif-item-card {
            padding: 10px 12px;
            border-radius: 13px;
            margin-bottom: 6px;
            background: rgba(255, 255, 255, 0.42);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.75);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .notif-item-card.unread { background: rgba(255, 255, 255, 0.82); border-color: #38bdf8; }
        .notif-item-card:hover { background: rgba(255, 255, 255, 0.94); transform: translateY(-1px); }
        .notif-footer {
            padding: 10px;
            text-align: center;
            background: rgba(255, 255, 255, 0.38);
            border-top: 1px solid rgba(255, 255, 255, 0.72);
        }
        .notif-footer a { font-size: 12px; font-weight: 800; color: #0369a1; text-decoration: none; }
        .notification-toast-widget {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 100001;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.72) 0%, rgba(235, 247, 255, 0.52) 100%);
            backdrop-filter: blur(30px) saturate(160%);
            -webkit-backdrop-filter: blur(30px) saturate(160%);
            border-radius: 16px;
            padding: 14px 18px;
            box-shadow: 0 16px 36px -4px rgba(12, 34, 62, 0.24), inset 0 1px 1px rgba(255, 255, 255, 0.9);
            border: 1.5px solid rgba(255, 255, 255, 0.9);
            border-left: 5px solid #0284c7;
            transform: translateX(180%);
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            max-width: 345px;
        }
        .notification-toast-widget.show { transform: translateX(0); }
        @keyframes toastSlideUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body>

<div class="w-full max-w-[1540px] p-2.5 md:p-5 h-full md:h-screen flex items-center justify-center relative z-10">
    <!-- Main Frosted Arctic Station Container -->
    <div class="w-full h-full arctic-shell p-3.5 md:p-5 flex flex-col lg:flex-row gap-4 relative overflow-y-auto lg:overflow-hidden">

        <!-- Mobile Overlay -->
        <div id="mobileOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/35 z-40 hidden md:hidden backdrop-blur-md"></div>

        <!-- SIDEBAR -->
        <aside id="sidebar" class="payno-sidebar fixed md:relative inset-y-0 left-0 z-50 w-20 md:w-[68px] rounded-2xl flex flex-col items-center justify-between py-5 shrink-0 -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out h-full">
            <div class="flex flex-col items-center gap-5 w-full">
                <!-- Station Emblem -->
                <div class="w-11 h-11 bg-white/85 backdrop-blur-md rounded-2xl flex items-center justify-center text-sky-900 text-lg font-bold shadow-lg shadow-sky-900/15 border border-white">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>

                <!-- Navigation Links -->
                <nav class="flex flex-col items-center gap-2.5 w-full px-2">
                    <a href="teacher_dashboard.php" class="nav-icon-btn" title="Dashboard"><i class="fa-solid fa-house text-sm"></i></a>
                    <a href="asses.php" class="nav-icon-btn active" title="Assessments"><i class="fa-solid fa-file-lines text-sm"></i></a>
                    <a href="teacher_marks_class.php" class="nav-icon-btn" title="CAT & Marks"><i class="fa-solid fa-pen-to-square text-sm"></i></a>
                    <a href="attendance.php" class="nav-icon-btn" title="Attendance"><i class="fa-solid fa-clipboard-user text-sm"></i></a>
                    <a href="test.php" class="nav-icon-btn" title="Reports"><i class="fa-solid fa-chart-simple text-sm"></i></a>
                    <a href="myclass.php" class="nav-icon-btn" title="Students"><i class="fa-solid fa-user-graduate text-sm"></i></a>
                    <a href="view_all_marks.php" class="nav-icon-btn" title="All Marks"><i class="fa-solid fa-table text-sm"></i></a>
                    <a href="computer_manager.php" class="nav-icon-btn" title="Permissions"><i class="fa-solid fa-user-shield text-sm"></i></a>
                    <a href="Teacher transactions.php" class="nav-icon-btn" title="Financial"><i class="fa-solid fa-coins text-sm"></i></a>
                </nav>
            </div>

            <div class="flex flex-col items-center gap-2.5 w-full px-2">
                <button class="nav-icon-btn" title="Settings" onclick="showToast('Settings page coming soon!', 'bg-sky-900')">
                    <i class="fa-solid fa-gear text-sm"></i>
                </button>
                <a href="teacher_logout.php" class="nav-icon-btn text-rose-600 hover:text-rose-700 hover:bg-rose-100/85" title="Logout">
                    <i class="fa-solid fa-right-from-bracket text-sm"></i>
                </a>
            </div>
        </aside>

        <!-- MAIN CONTENT -->
        <div class="flex-1 flex flex-col min-w-0 h-full gap-3.5 overflow-y-auto pr-0 md:pr-1">

            <!-- TOP HEADER BAR -->
            <header class="flex flex-wrap justify-between items-center gap-3 shrink-0 px-0.5">
                <div class="flex items-center gap-3">
                    <button onclick="toggleSidebar()" class="md:hidden text-slate-900 p-2.5 rounded-xl bg-white/55 backdrop-blur-md shadow-sm border border-white/80">
                        <i class="fa-solid fa-bars text-sm"></i>
                    </button>
                    <div>
                        <h1 class="arctic-heading text-lg md:text-2xl font-bold text-white tracking-wider uppercase drop-shadow-[0_2px_10px_rgba(12,38,72,0.28)]">
                            ASSESSMENT BUILDER
                        </h1>
                        <p class="text-[11px] font-semibold text-slate-900/90">Create and manage your interactive assessments</p>
                    </div>
                </div>
                <div class="flex items-center gap-2.5">
                    <div class="payno-card-subtle px-3.5 py-1.5 text-xs font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-regular fa-calendar text-sky-800"></i>
                        <span id="todayDate"></span>
                    </div>
                    <img src="<?php echo $teacherImage; ?>" alt="Profile" class="w-9 h-9 rounded-full object-cover ring-2 ring-white/90 shadow-lg shadow-sky-950/20">
                </div>
            </header>

            <!-- TELEMETRY STATS -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3.5 shrink-0">
                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <span class="arctic-heading text-[10px] font-bold text-slate-800 uppercase tracking-wider">Total</span>
                        <div class="w-7 h-7 rounded-xl bg-white/65 border border-white text-sky-800 flex items-center justify-center text-[11px] shadow-sm">
                            <i class="fa-solid fa-file-lines"></i>
                        </div>
                    </div>
                    <p class="text-xl font-black text-slate-950 mt-1" id="statTotal">0</p>
                </div>
                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <span class="arctic-heading text-[10px] font-bold text-slate-800 uppercase tracking-wider">Questions</span>
                        <div class="w-7 h-7 rounded-xl bg-white/65 border border-white text-emerald-700 flex items-center justify-center text-[11px] shadow-sm">
                            <i class="fa-solid fa-question"></i>
                        </div>
                    </div>
                    <p class="text-xl font-black text-slate-950 mt-1" id="statQuestions">0</p>
                </div>
                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <span class="arctic-heading text-[10px] font-bold text-slate-800 uppercase tracking-wider">Active</span>
                        <div class="w-7 h-7 rounded-xl bg-white/65 border border-white text-sky-700 flex items-center justify-center text-[11px] shadow-sm">
                            <i class="fa-solid fa-check-circle"></i>
                        </div>
                    </div>
                    <p class="text-xl font-black text-slate-950 mt-1" id="statActive">0</p>
                </div>
                <div class="stat-card">
                    <div class="flex items-center justify-between">
                        <span class="arctic-heading text-[10px] font-bold text-slate-800 uppercase tracking-wider">Avg Time</span>
                        <div class="w-7 h-7 rounded-xl bg-white/65 border border-white text-indigo-700 flex items-center justify-center text-[11px] shadow-sm">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                    </div>
                    <p class="text-xl font-black text-slate-950 mt-1" id="statAvgTime">0s</p>
                </div>
            </div>

            <!-- ACTION BAR -->
            <div class="flex flex-wrap items-center justify-between gap-2 shrink-0 px-0.5">
                <button id="showCreateAssessmentBtn" class="btn-primary text-xs uppercase tracking-wider flex items-center gap-2">
                    <i class="fa-solid fa-plus text-sky-700"></i> Create Assessment
                </button>
                <span class="text-[10px] font-extrabold text-sky-950 bg-white/65 backdrop-blur-md border border-white px-3 py-1 rounded-full shadow-sm flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 cyan-glow-dot"></span>
                    Database Connected
                </span>
            </div>

            <!-- CREATE ASSESSMENT FORM -->
            <div id="createAssessmentForm" class="payno-card p-4 hidden transition-all slide-in shrink-0">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="arctic-heading text-xs font-bold text-slate-950 uppercase tracking-wider">
                        <i class="fa-regular fa-file-lines mr-2 text-sky-800"></i> New Assessment
                    </h3>
                    <button id="closeCreateForm" class="text-slate-700 hover:text-slate-950 p-1 rounded-lg bg-white/50 hover:bg-white transition">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block mb-1 text-[10px] font-bold text-slate-800 uppercase tracking-wider">Assessment Name *</label>
                        <input type="text" id="assessmentNameInput" placeholder="e.g. Mathematics Quiz 1">
                    </div>
                    <div>
                        <label class="block mb-1 text-[10px] font-bold text-slate-800 uppercase tracking-wider">Teacher (Creator)</label>
                        <input type="text" id="teacherNameInput" value="<?php echo $teacherName; ?>" readonly class="opacity-75 cursor-not-allowed">
                    </div>
                    <div class="sm:col-span-2 flex flex-wrap justify-end gap-2 pt-1">
                        <button id="cancelAssessmentBtn" class="btn-outline">Cancel</button>
                        <button id="saveAssessmentBtn" class="btn-primary"><i class="fa-regular fa-floppy-disk mr-1.5 text-sky-700"></i> Create &amp; Save</button>
                    </div>
                </div>
            </div>

            <!-- MAIN BUILDER GRID -->
            <div class="grid grid-cols-1 lg:grid-cols-5 gap-3.5 flex-1 min-h-0">

                <!-- ASSESSMENT LIST -->
                <div class="lg:col-span-2 payno-card p-3.5 flex flex-col overflow-hidden h-full">
                    <div class="flex justify-between items-center mb-3 gap-1.5">
                        <h4 class="arctic-heading text-xs font-bold text-slate-950 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fa-solid fa-list-ul text-sky-800"></i> My Assessments
                        </h4>
                        <div class="flex items-center gap-1.5">
                            <button onclick="window.location.href='/nyacyina/teacher/send_assesment.php'" class="text-[10px] font-extrabold text-sky-950 bg-white/75 hover:bg-white border border-white px-2.5 py-0.5 rounded-full shadow-sm transition">
                                Configure
                            </button>
                            <span class="text-[10px] font-extrabold text-sky-950 bg-white/75 border border-white px-2.5 py-0.5 rounded-full" id="assessmentCount">0</span>
                        </div>
                    </div>
                    <div id="assessmentList" class="space-y-2 overflow-y-auto pr-1 flex-1"></div>
                </div>

                <!-- QUESTION BUILDER -->
                <div class="lg:col-span-3 payno-card p-3.5 flex flex-col overflow-hidden h-full">
                    <div class="flex flex-wrap items-center justify-between border-b border-white/60 pb-2.5 mb-3 gap-1">
                        <div>
                            <h4 class="arctic-heading text-xs font-bold text-slate-950 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-question text-sky-800"></i> Questions
                            </h4>
                            <p id="selectedAssessmentDisplay" class="text-[10px] font-bold text-slate-800">Select an assessment to add questions</p>
                        </div>
                        <span class="text-[10px] font-extrabold text-sky-950 bg-white/75 border border-white px-2.5 py-0.5 rounded-full" id="questionCount">0</span>
                    </div>

                    <!-- Add Question Form -->
                    <div class="payno-card-subtle p-3 mb-3 shrink-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="text" id="questionText" placeholder="Type your question here..." class="flex-1 min-w-[160px]">
                            <div class="flex items-center gap-1.5">
                                <label class="text-[10px] font-bold text-slate-800">Options</label>
                                <input type="number" id="optionCount" value="4" min="2" max="6" class="w-14 text-center">
                                <button id="generateOptionsBtn" class="btn-outline text-[10px] py-1.5 px-2.5">Generate</button>
                            </div>
                        </div>
                        <div id="optionsContainer" class="mt-2.5 space-y-1"></div>
                        <div class="flex flex-wrap items-center gap-2.5 mt-2.5 pt-2 border-t border-white/45">
                            <div class="flex items-center gap-1.5">
                                <label class="text-[10px] font-bold text-slate-800">Time (sec)</label>
                                <input type="number" id="timePerQuestion" value="30" class="w-16 text-center">
                            </div>
                            <button id="addQuestionBtn" class="btn-primary text-[10px] py-1.5 px-4">
                                <i class="fa-solid fa-plus mr-1 text-sky-700"></i> Add Question
                            </button>
                            <button id="clearQuestionFormBtn" class="btn-outline text-[10px] py-1.5 px-3">Clear</button>
                        </div>
                    </div>

                    <!-- Question List -->
                    <div id="questionList" class="flex-1 overflow-y-auto space-y-2 pr-1">
                        <div class="text-center text-slate-800 text-xs font-bold py-8">
                            <i class="fa-regular fa-inbox text-2xl block mb-2 text-slate-700"></i>No questions added yet
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT TELEMETRY SIDEBAR -->
        <div class="right-panel-mobile-hide w-full lg:w-72 shrink-0 flex flex-col gap-3.5 h-full justify-between">
            <!-- Academic Status Beacon Card -->
            <div class="credit-card-gradient text-white p-4 rounded-2xl flex flex-col justify-between h-36 relative overflow-hidden shrink-0">
                <div class="flex justify-between items-center relative z-10">
                    <span class="arctic-heading text-[10px] font-bold tracking-widest text-sky-100 uppercase">KIVUHILLS STATION</span>
                    <i class="fa-solid fa-id-card text-lg text-white drop-shadow"></i>
                </div>
                <div class="my-1 relative z-10">
                    <span class="text-[9px] text-sky-100 uppercase tracking-wider block font-bold">Active Academic Period</span>
                    <p class="arctic-heading text-lg font-bold tracking-tight text-white drop-shadow-sm">Term 1 (2026)</p>
                </div>
                <div class="flex justify-between items-end text-[10px] text-sky-100 relative z-10 font-semibold">
                    <span class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-300 cyan-glow-dot"></span>
                        Status: <strong class="text-white font-extrabold">Active</strong>
                    </span>
                    <span class="font-extrabold text-white bg-white/20 backdrop-blur-md px-2.5 py-0.5 rounded-lg border border-white/45">
                        ID #<?php echo $teacherId; ?>
                    </span>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="payno-card p-3.5 space-y-2.5 shrink-0">
                <h3 class="arctic-heading text-[11px] font-bold text-slate-950 uppercase tracking-wider">Quick Actions</h3>
                <div class="grid grid-cols-4 gap-1.5">
                    <button class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-white/32 hover:bg-white/75 backdrop-blur-md border border-white/65 text-slate-900 transition duration-200 hover:-translate-y-0.5 shadow-sm">
                        <div class="w-7 h-7 rounded-full bg-white/90 text-sky-800 flex items-center justify-center text-[11px] shadow-sm border border-white"><i class="fa-regular fa-copy"></i></div>
                        <span class="text-[9px] font-extrabold">Copy</span>
                    </button>
                    <button class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-white/32 hover:bg-white/75 backdrop-blur-md border border-white/65 text-slate-900 transition duration-200 hover:-translate-y-0.5 shadow-sm">
                        <div class="w-7 h-7 rounded-full bg-white/90 text-emerald-700 flex items-center justify-center text-[11px] shadow-sm border border-white"><i class="fa-solid fa-upload"></i></div>
                        <span class="text-[9px] font-extrabold">Import</span>
                    </button>
                    <button onclick="if(typeof openViewer === 'function') openViewer(0)" class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-white/32 hover:bg-white/75 backdrop-blur-md border border-white/65 text-slate-900 transition duration-200 hover:-translate-y-0.5 shadow-sm">
                        <div class="w-7 h-7 rounded-full bg-white/90 text-sky-700 flex items-center justify-center text-[11px] shadow-sm border border-white"><i class="fa-regular fa-eye"></i></div>
                        <span class="text-[9px] font-extrabold">Preview</span>
                    </button>
                    <button class="flex flex-col items-center gap-1.5 p-2 rounded-xl bg-white/32 hover:bg-white/75 backdrop-blur-md border border-white/65 text-slate-900 transition duration-200 hover:-translate-y-0.5 shadow-sm">
                        <div class="w-7 h-7 rounded-full bg-white/90 text-indigo-700 flex items-center justify-center text-[11px] shadow-sm border border-white"><i class="fa-regular fa-share-from-square"></i></div>
                        <span class="text-[9px] font-extrabold">Share</span>
                    </button>
                </div>
            </div>

            <!-- Guidelines & Configure CTA -->
            <div class="payno-card p-3.5 flex-1 flex flex-col justify-between min-h-0">
                <div>
                    <h3 class="arctic-heading text-[11px] font-bold text-slate-950 uppercase tracking-wider">Guidelines</h3>
                    <ul class="text-[10px] text-slate-800 space-y-1.5 mt-2 list-disc list-inside font-semibold">
                        <li>Multiple correct answers allowed</li>
                        <li>Set time limit per question</li>
                        <li>View only your assessments</li>
                        <li>Auto-saved to database</li>
                    </ul>
                </div>
                <div class="mt-3 pt-2.5 border-t border-white/55 flex flex-col gap-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[9px] font-bold text-slate-700">v.2.1.0</span>
                        <span class="text-[9px] font-extrabold text-emerald-900 bg-white/65 px-2 py-0.5 rounded-full border border-white">
                            <i class="fa-regular fa-circle-check mr-1 text-emerald-600"></i>Ready
                        </span>
                    </div>
                    <div class="flex items-center justify-center gap-1.5">
                        <span style="font-size: 22px; display: inline-block; animation: pointFinger 1.2s ease-in-out infinite; line-height: 1;">
                            👇
                        </span>
                        <button onclick="window.location.href='/nyacyina/teacher/send_assesment.php'" class="configure-glow-btn w-full">
                            Configure Assessment
                        </button>
                    </div>
                </div>
            </div>
        </div>

    </div> <!-- END MAIN ARCTIC CONTAINER -->
</div> <!-- END OUTER WRAPPER -->

<!-- ========== QUESTION VIEWER MODAL ========== -->
<div id="questionViewerOverlay" class="question-viewer-overlay hidden">
    <div class="question-viewer-card">
        <button id="viewerCloseBtn" class="viewer-close"><i class="fa-solid fa-xmark"></i></button>
        <h3 id="viewerTitle" class="arctic-heading text-xs font-bold text-sky-900 uppercase tracking-wider mb-1.5">Question 1 of 5</h3>
        <p id="viewerQuestionText" class="text-base font-extrabold text-slate-950 mb-4">Question text goes here</p>
        <div id="viewerOptionsContainer" class="space-y-2"></div>
        <div class="viewer-nav">
            <button id="viewerPrevBtn" class="btn-outline text-xs py-1.5 px-4"><i class="fa-solid fa-arrow-left mr-1"></i> Prev</button>
            <span id="viewerCounter" class="viewer-counter">1 / 5</span>
            <button id="viewerNextBtn" class="btn-primary text-xs py-1.5 px-4">Next <i class="fa-solid fa-arrow-right ml-1"></i></button>
        </div>
    </div>
</div>

<!-- Live Toast Component (Notifications) -->
<div id="notificationToastWidget" class="notification-toast-widget">
    <div style="display: flex; align-items: start; gap: 12px;">
        <div style="color: #0284c7; font-size: 20px; margin-top: 2px;">
            <i class="fa-solid fa-bell"></i>
        </div>
        <div>
            <p id="toastTitleWidget" style="margin:0; font-size: 14px; font-weight: 800; color: #091526;">New Notification</p>
            <p id="toastMessageWidget" style="margin: 3px 0 0 0; font-size: 12px; font-weight: 600; color: #1e293b; line-height: 1.4;"></p>
        </div>
    </div>
</div>

<!-- Floating Draggable Notification Widget -->
<div id="draggableNotifWidget" title="Drag to move | Click to open notifications">
    <div class="notif-popover" id="notifPopover">
        <div class="notif-header">
            <h4>Station Alerts</h4>
            <span style="font-size: 11px; font-weight: 800; color: #0369a1;" id="popoverUnreadCount">0 unread</span>
        </div>
        <div class="notif-body" id="popoverNotifList">
            <div style="text-align: center; color: #334155; font-size: 12px; font-weight: 600; padding: 20px;">Loading...</div>
        </div>
        <div class="notif-footer">
            <a href="/nyacyina/teacher/Teacher%20transactions.php"><i class="fa-solid fa-arrow-right"></i> Open Teacher Transactions Page</a>
        </div>
    </div>

    <div class="bell-floating-btn-widget <?php echo $initial_unread > 0 ? 'pulse-ring' : ''; ?>" id="notifWidgetBtn">
        <i class="fa-solid fa-bell" style="font-size: 22px;"></i>
        <span class="floating-badge-widget" id="floatBadgeWidget" style="<?php echo $initial_unread > 0 ? '' : 'display:none;'; ?>">
            <?php echo $initial_unread; ?>
        </span>
    </div>
</div>

<!-- Floating Chat Widget Container -->
<div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: 'Plus Jakarta Sans', sans-serif;">
    <div id="chatToast" 
         onclick="openChatAndResetBadge()"
         style="
            display: none;
            align-items: center;
            gap: 12px;
            position: absolute;
            bottom: 76px;
            right: 0;
            width: 290px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.72) 0%, rgba(235, 247, 255, 0.52) 100%);
            backdrop-filter: blur(30px) saturate(160%);
            -webkit-backdrop-filter: blur(30px) saturate(160%);
            padding: 12px 15px;
            border-radius: 16px;
            box-shadow: 0 16px 36px rgba(12, 34, 62, 0.24), inset 0 1px 1px rgba(255, 255, 255, 0.9);
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            animation: toastSlideUp 0.3s ease-out;
            z-index: 100000;
         ">
        <div style="width: 40px; height: 40px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 2px solid #ffffff; box-shadow: 0 4px 10px rgba(12, 34, 62, 0.15);">
            <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div style="flex: 1; overflow: hidden;">
            <div id="toastSender" style="font-weight: 800; font-size: 13px; color: #091526; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                Sender
            </div>
            <div id="toastMessage" style="font-size: 12px; font-weight: 600; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">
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
                top: -5px;
                right: -5px;
                background: linear-gradient(135deg, #0284c7, #0369a1);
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
                box-shadow: 0 0 14px rgba(56, 189, 248, 0.8);
                z-index: 100001;
                pointer-events: none;
            "
        >0</span>

        <button 
            id="openChatBtn" 
            onclick="openChatAndResetBadge()"
            style="
                position: relative;
                background: rgba(255, 255, 255, 0.65);
                backdrop-filter: blur(28px) saturate(160%);
                -webkit-backdrop-filter: blur(28px) saturate(160%);
                border: 2px solid rgba(255, 255, 255, 0.95);
                border-radius: 50%;
                width: 62px;
                height: 62px;
                box-shadow: 0 14px 32px rgba(12, 38, 72, 0.32), 0 0 18px rgba(186, 230, 253, 0.45), inset 0 1px 1px #ffffff;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease;
                outline: none;
                z-index: 99999;
                overflow: hidden;
                padding: 0;
            "
            onmouseover="this.style.transform='scale(1.09) translateY(-2px)'"
            onmouseout="this.style.transform='scale(1) translateY(0)'"
        >
            <img src="/nyacyina/logo.jpg" alt="Chat" style="width: 100%; height: 100%; object-fit: cover;">
        </button>
    </div>
</div>

<script>
    // ---------- Mobile sidebar toggle ----------
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    }

    // ---------- Toast ----------
    function showToast(msg, bg='bg-sky-900') {
        const t = document.getElementById('toast') || (() => {
            const el = document.createElement('div');
            el.id = 'toast';
            el.className = 'fixed bottom-6 right-6 z-50 hidden px-5 py-3 rounded-xl shadow-2xl text-white text-xs font-bold backdrop-blur-2xl border border-white/55 transition-all';
            document.body.appendChild(el);
            return el;
        })();
        t.textContent = msg;
        t.className = `fixed bottom-6 right-6 z-50 px-5 py-3 rounded-xl shadow-2xl text-white text-xs font-bold backdrop-blur-2xl border border-white/55 ${bg} transition-all`;
        t.classList.remove('hidden');
        clearTimeout(t._timer);
        t._timer = setTimeout(() => t.classList.add('hidden'), 3000);
    }

    (function(){
        // ---------- DATA ----------
        let assessments = <?php echo json_encode($assessments); ?>;
        let selectedAssessmentId = null;
        let currentQuestions = [];

        // DOM refs
        const assessmentListEl = document.getElementById('assessmentList');
        const assessmentCount = document.getElementById('assessmentCount');
        const questionListEl = document.getElementById('questionList');
        const questionCount = document.getElementById('questionCount');
        const selectedDisplay = document.getElementById('selectedAssessmentDisplay');

        const createForm = document.getElementById('createAssessmentForm');
        const showBtn = document.getElementById('showCreateAssessmentBtn');
        const closeCreate = document.getElementById('closeCreateForm');
        const cancelCreate = document.getElementById('cancelAssessmentBtn');
        const saveAssessmentBtn = document.getElementById('saveAssessmentBtn');
        const assessmentNameInput = document.getElementById('assessmentNameInput');
        const teacherNameInput = document.getElementById('teacherNameInput');

        const questionText = document.getElementById('questionText');
        const optionCountInput = document.getElementById('optionCount');
        const generateOptionsBtn = document.getElementById('generateOptionsBtn');
        const optionsContainer = document.getElementById('optionsContainer');
        const timePerQuestion = document.getElementById('timePerQuestion');
        const addQuestionBtn = document.getElementById('addQuestionBtn');
        const clearQuestionFormBtn = document.getElementById('clearQuestionFormBtn');

        const statTotal = document.getElementById('statTotal');
        const statQuestions = document.getElementById('statQuestions');
        const statActive = document.getElementById('statActive');
        const statAvgTime = document.getElementById('statAvgTime');

        // Viewer elements
        const viewerOverlay = document.getElementById('questionViewerOverlay');
        const viewerTitle = document.getElementById('viewerTitle');
        const viewerQuestionText = document.getElementById('viewerQuestionText');
        const viewerOptionsContainer = document.getElementById('viewerOptionsContainer');
        const viewerCounter = document.getElementById('viewerCounter');
        const viewerPrevBtn = document.getElementById('viewerPrevBtn');
        const viewerNextBtn = document.getElementById('viewerNextBtn');
        const viewerCloseBtn = document.getElementById('viewerCloseBtn');

        let viewerQuestions = [];
        let viewerCurrentIndex = 0;
        let viewerAssessmentName = '';

        document.getElementById('todayDate').textContent = new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

        // ---------- Update Stats ----------
        function updateStats() {
            const total = assessments.length;
            let totalQuestions = 0;
            let totalTime = 0;
            let activeCount = 0;
            assessments.forEach(a => {
                const qCount = a.questions ? a.questions.length : 0;
                totalQuestions += qCount;
                if (qCount > 0) activeCount++;
                if (qCount > 0) a.questions.forEach(q => { totalTime += q.time || 30; });
            });
            statTotal.textContent = total;
            statQuestions.textContent = totalQuestions;
            statActive.textContent = activeCount;
            statAvgTime.textContent = totalQuestions > 0 ? Math.round(totalTime / totalQuestions) + 's' : '0s';
        }

        // ---------- Render Assessments ----------
        function renderAssessments() {
            if (assessments.length === 0) {
                assessmentListEl.innerHTML = `<div class="text-center text-slate-800 text-xs font-bold py-8"><i class="fa-regular fa-folder-open text-3xl block mb-2 text-slate-700"></i>No assessments yet.<br>Click "Create Assessment"</div>`;
                assessmentCount.textContent = '0';
                updateStats();
                return;
            }
            let html = '';
            assessments.forEach((a) => {
                const active = (selectedAssessmentId === a.id) ? 'active' : '';
                const qCount = a.questions ? a.questions.length : 0;
                const statusColor = qCount > 0 ? 'text-emerald-950 bg-emerald-100/80' : 'text-slate-800 bg-white/60';
                const statusText = qCount > 0 ? 'Ready' : 'Empty';
                html += `
                    <div class="assessment-item ${active}" data-id="${a.id}">
                        <div class="flex items-center justify-between">
                            <div class="flex-1 min-w-0 cursor-pointer view-assessment" data-id="${a.id}">
                                <p class="text-xs font-extrabold text-slate-950 truncate">${a.name}</p>
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-semibold text-slate-700 mt-0.5">
                                    <span><i class="fa-regular fa-user mr-1"></i>${a.teacher}</span>
                                    <span><i class="fa-regular fa-clock mr-1"></i>${a.created_at || 'Just now'}</span>
                                    <span class="badge ${statusColor}">${qCount} Q · ${statusText}</span>
                                </div>
                            </div>
                            <button class="text-slate-600 hover:text-rose-600 text-xs ml-2 p-1.5 rounded-lg hover:bg-white/60 delete-assessment flex-shrink-0 transition" data-id="${a.id}">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            assessmentListEl.innerHTML = html;
            assessmentCount.textContent = assessments.length;
            updateStats();

            document.querySelectorAll('.view-assessment').forEach(el => {
                el.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const id = parseInt(this.dataset.id);
                    selectAssessment(id);
                });
            });

            document.querySelectorAll('.delete-assessment').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const id = parseInt(this.dataset.id);
                    if (confirm('Delete this assessment and all its questions?')) deleteAssessment(id);
                });
            });
        }

        // ---------- Select Assessment ----------
        function selectAssessment(id) {
            const found = assessments.find(a => a.id === id);
            if (!found) return;
            selectedAssessmentId = id;
            currentQuestions = found.questions ? [...found.questions] : [];
            renderQuestions();
            selectedDisplay.textContent = `📌 ${found.name} (${found.teacher}) · ${currentQuestions.length} questions`;
            renderAssessments();
        }

        // ---------- Render Questions ----------
        function renderQuestions() {
            if (!selectedAssessmentId || currentQuestions.length === 0) {
                questionListEl.innerHTML = `<div class="text-center text-slate-800 text-xs font-bold py-8"><i class="fa-regular fa-inbox text-2xl block mb-2 text-slate-700"></i>No questions added yet</div>`;
                questionCount.textContent = '0';
                updateStats();
                return;
            }
            let html = '';
            currentQuestions.forEach((q, idx) => {
                const optionsHtml = q.options.map((opt, oi) => {
                    const isCorrect = q.correct_answers && q.correct_answers.includes(oi);
                    return `<span class="inline-flex items-center gap-1 text-[10px] font-bold ${isCorrect ? 'text-emerald-900' : 'text-slate-800'}"><i class="fa-regular ${isCorrect ? 'fa-circle-check text-emerald-600' : 'fa-circle text-slate-500'}"></i> ${opt}</span>`;
                }).join(' · ');
                const correctCount = q.correct_answers ? q.correct_answers.length : 0;
                html += `
                    <div class="question-item slide-in cursor-pointer view-question" data-index="${idx}">
                        <div class="flex items-start gap-2.5">
                            <span class="question-number mt-0.5">${idx+1}</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-extrabold text-slate-950">${q.text}</p>
                                <div class="flex flex-wrap items-center gap-1.5 text-[10px] mt-1">${optionsHtml}</div>
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <span class="badge bg-white/75 text-sky-950">⏱ ${q.time || 30}s</span>
                                    <span class="badge bg-emerald-100/85 text-emerald-950">${correctCount} correct answer${correctCount > 1 ? 's' : ''}</span>
                                </div>
                            </div>
                            <button class="text-slate-600 hover:text-rose-600 text-xs p-1.5 rounded-lg hover:bg-white/60 delete-question flex-shrink-0 transition" data-id="${q.id}" data-index="${idx}">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </div>
                    </div>
                `;
            });
            questionListEl.innerHTML = html;
            questionCount.textContent = currentQuestions.length;
            updateStats();

            document.querySelectorAll('.view-question').forEach(el => {
                el.addEventListener('click', function(e) {
                    if (e.target.closest('.delete-question')) return;
                    const idx = parseInt(this.dataset.index);
                    openViewer(idx);
                });
            });

            document.querySelectorAll('.delete-question').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const id = parseInt(this.dataset.id);
                    const idx = parseInt(this.dataset.index);
                    if (confirm('Remove this question?')) deleteQuestion(id, idx);
                });
            });
        }

        // ---------- OPEN VIEWER ----------
        window.openViewer = function(startIndex) {
            const found = assessments.find(a => a.id === selectedAssessmentId);
            if (!found || !found.questions || found.questions.length === 0) {
                showToast('No questions to preview yet', 'bg-amber-600');
                return;
            }
            viewerQuestions = found.questions;
            viewerAssessmentName = found.name;
            viewerCurrentIndex = Math.min(startIndex, viewerQuestions.length - 1);
            renderViewer();
            viewerOverlay.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        };

        function renderViewer() {
            const q = viewerQuestions[viewerCurrentIndex];
            if (!q) return;
            viewerTitle.textContent = `${viewerAssessmentName} · Question ${viewerCurrentIndex+1} of ${viewerQuestions.length}`;
            viewerQuestionText.textContent = q.text;
            viewerCounter.textContent = `${viewerCurrentIndex+1} / ${viewerQuestions.length}`;
            let optsHtml = '';
            q.options.forEach((opt, i) => {
                const isCorrect = q.correct_answers && q.correct_answers.includes(i);
                const correctClass = isCorrect ? 'correct' : '';
                const checkMark = isCorrect ? '<span class="check"><i class="fa-regular fa-circle-check"></i></span>' : '';
                optsHtml += `<div class="viewer-option ${correctClass}"><span class="font-extrabold text-sky-900 w-5">${String.fromCharCode(65+i)}.</span> ${opt} ${checkMark}</div>`;
            });
            viewerOptionsContainer.innerHTML = optsHtml;
            viewerPrevBtn.disabled = (viewerCurrentIndex === 0);
            viewerPrevBtn.style.opacity = viewerCurrentIndex === 0 ? '0.4' : '1';
            viewerNextBtn.innerHTML = viewerCurrentIndex === viewerQuestions.length - 1
                ? 'Finish <i class="fa-solid fa-check ml-1 text-emerald-700"></i>'
                : 'Next <i class="fa-solid fa-arrow-right ml-1 text-sky-700"></i>';
        }

        function closeViewer() {
            viewerOverlay.classList.add('hidden');
            document.body.style.overflow = '';
        }

        viewerCloseBtn.addEventListener('click', closeViewer);
        viewerOverlay.addEventListener('click', function(e) {
            if (e.target === this) closeViewer();
        });

        viewerPrevBtn.addEventListener('click', function() {
            if (viewerCurrentIndex > 0) {
                viewerCurrentIndex--;
                renderViewer();
            }
        });

        viewerNextBtn.addEventListener('click', function() {
            if (viewerCurrentIndex < viewerQuestions.length - 1) {
                viewerCurrentIndex++;
                renderViewer();
            } else {
                closeViewer();
                showToast('🎉 You viewed all questions!', 'bg-emerald-600');
            }
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (!viewerOverlay.classList.contains('hidden')) {
                if (e.key === 'ArrowLeft') { e.preventDefault(); viewerPrevBtn.click(); }
                else if (e.key === 'ArrowRight') { e.preventDefault(); viewerNextBtn.click(); }
                else if (e.key === 'Escape') { closeViewer(); }
            }
        });

        // ---------- API Calls ----------
        function apiCall(action, data, callback) {
            const formData = new FormData();
            formData.append('action', action);
            for (let key in data) {
                if (data.hasOwnProperty(key)) {
                    if (Array.isArray(data[key])) data[key].forEach((val) => formData.append(`${key}[]`, val));
                    else formData.append(key, data[key]);
                }
            }
            fetch(window.location.href, { method: 'POST', body: formData })
                .then(res => res.json())
                .then(result => { if (result.success) callback(result); else showToast(result.message || 'Error', 'bg-rose-600'); })
                .catch(err => showToast('Network error: ' + err.message, 'bg-rose-600'));
        }

        function deleteAssessment(id) {
            apiCall('delete_assessment', { id: id }, function() {
                assessments = assessments.filter(a => a.id !== id);
                if (selectedAssessmentId === id) {
                    selectedAssessmentId = null;
                    currentQuestions = [];
                    renderQuestions();
                    selectedDisplay.textContent = 'Select an assessment to add questions';
                }
                renderAssessments();
                showToast('Assessment deleted', 'bg-emerald-600');
            });
        }

        function deleteQuestion(id, idx) {
            apiCall('delete_question', { id: id }, function() {
                currentQuestions.splice(idx, 1);
                const ass = assessments.find(a => a.id === selectedAssessmentId);
                if (ass) ass.questions = [...currentQuestions];
                renderQuestions();
                renderAssessments();
                showToast('Question removed', 'bg-emerald-600');
            });
        }

        function generateOptionsUI(count) {
            count = parseInt(count) || 4;
            if (count < 2) count = 2;
            if (count > 6) count = 6;
            let html = '';
            for (let i = 0; i < count; i++) {
                const letter = String.fromCharCode(65 + i);
                html += `<div class="option-row"><span class="text-[10px] font-extrabold text-slate-900 w-5">${letter}</span><input type="text" class="option-text" placeholder="Option ${letter}" value="Option ${letter}"><input type="checkbox" class="correct-checkbox" value="${i}"><span class="text-[10px] text-slate-800 font-bold">correct</span></div>`;
            }
            optionsContainer.innerHTML = html;
        }

        generateOptionsUI(4);
        generateOptionsBtn.addEventListener('click', function() { generateOptionsUI(parseInt(optionCountInput.value) || 4); });

        addQuestionBtn.addEventListener('click', function() {
            if (!selectedAssessmentId) { showToast('Please select an assessment first', 'bg-amber-600'); return; }
            const text = questionText.value.trim();
            if (!text) { showToast('Please enter question text', 'bg-amber-600'); return; }
            const optionInputs = document.querySelectorAll('.option-text');
            const options = [];
            optionInputs.forEach(inp => { const val = inp.value.trim(); if (val) options.push(val); });
            if (options.length < 2) { showToast('Need at least 2 options', 'bg-amber-600'); return; }
            const checkboxes = document.querySelectorAll('.correct-checkbox');
            const correct_answers = [];
            checkboxes.forEach((cb, idx) => { if (cb.checked) correct_answers.push(idx); });
            if (correct_answers.length === 0) { showToast('Please select at least one correct answer', 'bg-amber-600'); return; }
            const time = parseInt(timePerQuestion.value) || 30;
            apiCall('add_question', {
                assessment_id: selectedAssessmentId,
                question_text: text,
                options: options,
                correct_answers: correct_answers,
                time_limit: time
            }, function(result) {
                const newQ = result.question;
                currentQuestions.push(newQ);
                const ass = assessments.find(a => a.id === selectedAssessmentId);
                if (ass) ass.questions = [...currentQuestions];
                renderQuestions();
                renderAssessments();
                showToast('Question added ✅', 'bg-emerald-600');
                questionText.value = '';
                generateOptionsUI(parseInt(optionCountInput.value) || 4);
            });
        });

        clearQuestionFormBtn.addEventListener('click', function() {
            questionText.value = '';
            generateOptionsUI(parseInt(optionCountInput.value) || 4);
        });

        function saveAssessment() {
            const name = assessmentNameInput.value.trim();
            const teacher = teacherNameInput.value.trim() || '<?php echo $teacherName; ?>';
            if (!name) { showToast('Please enter assessment name', 'bg-amber-600'); return; }
            apiCall('create_assessment', { name: name, teacher: teacher }, function(result) {
                const newAss = result.assessment;
                newAss.questions = [];
                assessments.unshift(newAss);
                renderAssessments();
                selectAssessment(newAss.id);
                createForm.classList.add('hidden');
                showToast(`Assessment "${name}" created!`, 'bg-emerald-600');
                assessmentNameInput.value = '';
            });
        }

        saveAssessmentBtn.addEventListener('click', saveAssessment);
        cancelCreate.addEventListener('click', function() { createForm.classList.add('hidden'); });
        closeCreate.addEventListener('click', function() { createForm.classList.add('hidden'); });
        showBtn.addEventListener('click', function() { createForm.classList.remove('hidden'); assessmentNameInput.focus(); });

        if (assessments.length > 0) selectAssessment(assessments[0].id);
        else renderAssessments();
    })();

    // ============================================================
    // FLOATING NOTIFICATION WIDGET SCRIPT
    // ============================================================
    (function() {
        let lastUnreadCountWidget = <?php echo $initial_unread; ?>;
        const dragElem = document.getElementById('draggableNotifWidget');
        const btnElem = document.getElementById('notifWidgetBtn');
        const popoverElem = document.getElementById('notifPopover');
        
        let isDragging = false, currentX, currentY, initialX, initialY, xOffset = 0, yOffset = 0;
        let hasDragged = false;

        btnElem.addEventListener('click', function() {
            if (!hasDragged) {
                popoverElem.classList.toggle('active');
                fetchRealtimeNotifications();
            }
        });

        document.addEventListener('click', function(e) {
            if (!dragElem.contains(e.target)) {
                popoverElem.classList.remove('active');
            }
        });

        dragElem.addEventListener('mousedown', dragStart);
        document.addEventListener('mouseup', dragEnd);
        document.addEventListener('mousemove', drag);

        dragElem.addEventListener('touchstart', dragStart, { passive: false });
        document.addEventListener('touchend', dragEnd);
        document.addEventListener('touchmove', drag, { passive: false });

        function dragStart(e) {
            hasDragged = false;
            if (e.type === "touchstart") {
                initialX = e.touches[0].clientX - xOffset;
                initialY = e.touches[0].clientY - yOffset;
            } else {
                initialX = e.clientX - xOffset;
                initialY = e.clientY - yOffset;
            }
            if (e.target.closest('#draggableNotifWidget')) {
                isDragging = true;
            }
        }

        function dragEnd() {
            initialX = currentX;
            initialY = currentY;
            isDragging = false;
        }

        function drag(e) {
            if (isDragging) {
                e.preventDefault();
                hasDragged = true;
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

        function playAudioChime() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.2);
                gain.gain.setValueAtTime(0.1, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.3);
            } catch(e) {}
        }

        function showToastWidget(title, message) {
            const toast = document.getElementById('notificationToastWidget');
            document.getElementById('toastTitleWidget').textContent = title;
            document.getElementById('toastMessageWidget').textContent = message;
            toast.classList.add('show');
            playAudioChime();
            setTimeout(() => toast.classList.remove('show'), 4500);
        }

        function fetchRealtimeNotifications() {
            const formData = new FormData();
            formData.append('widget_action', 'fetch_unread');

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) return;

                const badge = document.getElementById('floatBadgeWidget');
                const popoverCount = document.getElementById('popoverUnreadCount');
                const notifList = document.getElementById('popoverNotifList');

                if (data.unread_count > 0) {
                    badge.textContent = data.unread_count;
                    badge.style.display = 'flex';
                    btnElem.classList.add('pulse-ring');
                } else {
                    badge.style.display = 'none';
                    btnElem.classList.remove('pulse-ring');
                }
                if (popoverCount) popoverCount.textContent = data.unread_count + ' unread';

                if (data.unread_count > lastUnreadCountWidget) {
                    if (data.notifications && data.notifications.length > 0) {
                        showToastWidget(data.notifications[0].title, data.notifications[0].message);
                    }
                }
                lastUnreadCountWidget = data.unread_count;

                if (data.notifications && data.notifications.length > 0) {
                    notifList.innerHTML = data.notifications.map(n => `
                        <div class="notif-item-card ${n.is_read == 0 ? 'unread' : ''}" onclick="markNotificationRead(${n.id})">
                            <p style="margin: 0; font-size: 13px; font-weight: 800; color: #091526;">${escapeHtml(n.title)}</p>
                            <p style="margin: 2px 0 0 0; font-size: 11px; font-weight: 600; color: #1e293b;">${escapeHtml(n.message)}</p>
                        </div>
                    `).join('');
                } else {
                    notifList.innerHTML = `<div style="text-align: center; color: #334155; font-size: 12px; font-weight: 600; padding: 20px;">No notifications found</div>`;
                }
            })
            .catch(() => {});
        }

        window.markNotificationRead = function(id) {
            const formData = new FormData();
            formData.append('widget_action', 'mark_read');
            formData.append('notification_id', id);

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            }).then(() => {
                fetchRealtimeNotifications();
                window.location.href = '/nyacyina/teacher/Teacher%20transactions.php';
            });
        };

        function escapeHtml(str) {
            return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        setInterval(fetchRealtimeNotifications, 3000);
    })();

    // ============================================================
    // FLOATING CHAT WIDGET SCRIPT
    // ============================================================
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
                if (badge && unreadCount > 0) {
                    badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                    badge.style.display = 'flex';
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
            .catch(() => {});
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
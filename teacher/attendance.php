<?php
// ============================================================
// START OUTPUT BUFFERING & SESSION
// ============================================================
ob_start();
session_start();

// Check teacher authentication
if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

// Database connection
try {
    require_once '../db.php';
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Get current teacher info
try {
    $stmt = $pdo->prepare("SELECT id, full_name, username, profile_image FROM teachers WHERE id = ?");
    $stmt->execute([$_SESSION['teacher_id']]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($teacher) {
        $teacherId = $teacher['id'];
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
    } else {
        $teacherId = null;
        $teacherName = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher');
        $teacherUsername = htmlspecialchars($_SESSION['teacher_username'] ?? 'teacher');
        $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0ea5e9&color=ffffff&size=128';
    }
} catch (Exception $e) {
    $teacherId = null;
    $teacherName = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher');
    $teacherUsername = htmlspecialchars($_SESSION['teacher_username'] ?? 'teacher');
    $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=0ea5e9&color=ffffff&size=128';
}

// Create attendance directory if missing
$attendanceDir = __DIR__ . '/attendance';
if (!file_exists($attendanceDir)) {
    mkdir($attendanceDir, 0777, true);
}

$attendanceAcademicYear = '';
$attendanceTerm = '';
$activeTermPath = __DIR__ . '/../admin/data/active_term.txt';
if (is_file($activeTermPath)) {
    $activeTermValue = trim((string) file_get_contents($activeTermPath));
    if (strpos($activeTermValue, ' - ') !== false) {
        list($attendanceAcademicYear, $attendanceTerm) = array_map('trim', explode(' - ', $activeTermValue, 2));
    }
}

// Fetch all classes from database
try {
    $stmt = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name ASC");
    $allClasses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $allClasses = [];
}

// ============================================================
// AJAX ENDPOINT: Get all sessions from CSV files
// ============================================================
if (isset($_GET['action']) && $_GET['action'] === 'get_sessions') {
    header('Content-Type: application/json');
    $sessions = [];
    if (file_exists($attendanceDir)) {
        $files = glob($attendanceDir . '/*.csv');
        foreach ($files as $file) {
            $csvData = array_map('str_getcsv', file($file));
            if (count($csvData) > 1) {
                $headers = array_shift($csvData);
                $records = [];
                foreach ($csvData as $row) {
                    if (count($row) === count($headers)) {
                        $records[] = array_combine($headers, $row);
                    }
                }
                $filename = basename($file);
                $parts = explode('_', $filename);
                $class_name = isset($parts[1]) ? str_replace('_', ' ', $parts[1]) : 'Unknown';
                $date = isset($parts[2]) ? $parts[2] : '';
                $time = isset($parts[3]) ? str_replace('-', ':', str_replace('.csv', '', $parts[3])) : '';

                $teacher_name = isset($records[0]['Teacher']) ? $records[0]['Teacher'] : 'Teacher';

                $teacher_image = $teacherImage;
                if ($teacher_name && $teacher_name !== 'Teacher') {
                    try {
                        $stmt2 = $pdo->prepare("SELECT profile_image FROM teachers WHERE full_name = ?");
                        $stmt2->execute([$teacher_name]);
                        $teacherRow = $stmt2->fetch(PDO::FETCH_ASSOC);
                        if ($teacherRow && !empty($teacherRow['profile_image'])) {
                            $dbImg = trim($teacherRow['profile_image']);
                            $cleanPath = ltrim(str_replace('admin/', '', $dbImg), '/');
                            $imgPath = '../admin/' . $cleanPath;
                            $serverPath = __DIR__ . '/../admin/' . $cleanPath;
                            if (file_exists($serverPath)) {
                                $teacher_image = $imgPath;
                            } else {
                                $teacher_image = 'https://ui-avatars.com/api/?name=' . urlencode($teacher_name) . '&background=0ea5e9&color=ffffff&size=128';
                            }
                        } else {
                            $teacher_image = 'https://ui-avatars.com/api/?name=' . urlencode($teacher_name) . '&background=0ea5e9&color=ffffff&size=128';
                        }
                    } catch (Exception $e) {
                        $teacher_image = 'https://ui-avatars.com/api/?name=' . urlencode($teacher_name) . '&background=0ea5e9&color=ffffff&size=128';
                    }
                } else {
                    $teacher_image = 'https://ui-avatars.com/api/?name=' . urlencode($teacher_name) . '&background=0ea5e9&color=ffffff&size=128';
                }

                $sessions[] = [
                    'id' => crc32($filename),
                    'class_name' => $class_name,
                    'date' => $date,
                    'time' => $time,
                    'teacher' => $teacher_name,
                    'teacher_image' => $teacher_image,
                    'filename' => $filename,
                    'records' => $records,
                    'academic_year' => isset($records[0]['Academic Year']) ? $records[0]['Academic Year'] : '',
                    'term' => isset($records[0]['Term']) ? $records[0]['Term'] : '',
                    'created_at' => date('Y-m-d H:i:s', filemtime($file))
                ];
            }
        }
        usort($sessions, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
    }
    echo json_encode(['success' => true, 'sessions' => $sessions]);
    exit;
}

// ============================================================
// NEW AJAX ENDPOINT: Get students for a given class
// ============================================================
if (isset($_GET['action']) && $_GET['action'] === 'get_students') {
    header('Content-Type: application/json');
    $classId = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
    if ($classId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT id, student_name, gender, photo FROM students WHERE class_id = ? ORDER BY student_name ASC");
            $stmt->execute([$classId]);
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'students' => $students]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid class ID']);
    }
    exit;
}

// ============================================================
// END PHP - HTML OUTPUT
// ============================================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
  <title>Class Attendance · KIVUHILLS ACADEMY</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
       FROSTED SHELL, GLASS CARDS & FLOATING SIDEBAR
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

    .glass-subtle {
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

    .glass-sidebar {
      background: linear-gradient(
        180deg,
        rgba(255, 255, 255, 0.38) 0%,
        rgba(224, 242, 254, 0.22) 50%,
        rgba(255, 255, 255, 0.3) 100%
      );
      backdrop-filter: blur(32px) saturate(160%);
      -webkit-backdrop-filter: blur(32px) saturate(160%);
      border: 1.5px solid rgba(255, 255, 255, 0.75);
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
      position: relative;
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

    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
    ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.62); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.3); }
    ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.92); }

    .toast-msg {
      position: fixed;
      bottom: 24px;
      right: 24px;
      padding: 12px 20px;
      border-radius: 16px;
      background: rgba(9, 21, 38, 0.82);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.55);
      color: #fff;
      font-size: 0.8rem;
      font-weight: 700;
      z-index: 9999;
      display: none;
      box-shadow: 0 16px 36px rgba(10, 28, 52, 0.32);
      animation: slideUp 0.3s ease forwards;
    }
    .toast-msg.show { display: block; }

    .badge-pill {
      background: rgba(255, 255, 255, 0.65);
      border: 1px solid rgba(255, 255, 255, 0.85);
      padding: 2px 10px;
      border-radius: 9999px;
      font-size: 0.65rem;
      font-weight: 800;
      color: #091526;
    }

    .reason-badge {
      display: inline-flex;
      align-items: center;
      background: rgba(254, 243, 199, 0.88);
      border: 1px solid #fcd34d;
      color: #78350f;
      padding: 2px 8px;
      border-radius: 9999px;
      font-size: 0.65rem;
      font-weight: 700;
    }

    /* ============================================================
       MODALS & STUDENT ITEMS
       ============================================================ */
    .modal-overlay {
      position: fixed;
      inset: 0;
      background: rgba(9, 21, 38, 0.42);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 1000;
      padding: 1rem;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.25s ease;
    }
    .modal-overlay.open {
      opacity: 1;
      pointer-events: auto;
    }
    .modal-box {
      background: linear-gradient(145deg, rgba(255, 255, 255, 0.78) 0%, rgba(224, 242, 254, 0.58) 100%);
      backdrop-filter: blur(34px) saturate(165%);
      -webkit-backdrop-filter: blur(34px) saturate(165%);
      border-radius: 1.75rem;
      max-width: 900px;
      width: 100%;
      max-height: 95vh;
      box-shadow: 0 32px 64px -12px rgba(10, 28, 52, 0.38), inset 0 1.5px 1.5px #ffffff;
      display: flex;
      flex-direction: column;
      border: 1.5px solid rgba(255, 255, 255, 0.92);
      transform: scale(0.96) translateY(12px);
      transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.2s ease;
      opacity: 0;
      overflow: hidden;
    }
    .modal-overlay.open .modal-box {
      transform: scale(1) translateY(0);
      opacity: 1;
    }
    .modal-header {
      padding: 1.15rem 1.5rem 0.9rem 1.5rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1px solid rgba(255, 255, 255, 0.72);
      background: rgba(255, 255, 255, 0.35);
      flex-shrink: 0;
    }
    .modal-body {
      padding: 1.35rem 1.5rem;
      overflow-y: auto;
      flex: 1;
    }
    .modal-body .student-item {
      background: rgba(255, 255, 255, 0.55);
      backdrop-filter: blur(12px);
      border-radius: 1rem;
      padding: 0.75rem 1rem;
      margin-bottom: 0.5rem;
      border: 1px solid rgba(255, 255, 255, 0.85);
      display: flex;
      align-items: center;
      gap: 0.75rem;
      transition: all 0.2s ease;
      position: relative;
    }
    .modal-body .student-item:hover {
      background: rgba(255, 255, 255, 0.82);
      box-shadow: 0 6px 16px rgba(12, 34, 62, 0.08);
    }
    .student-avatar-sm {
      width: 38px;
      height: 38px;
      border-radius: 12px;
      background: rgba(255, 255, 255, 0.8);
      border: 1px solid #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      color: #091526;
      font-size: 0.85rem;
      flex-shrink: 0;
      overflow: hidden;
      box-shadow: 0 3px 8px rgba(12, 34, 62, 0.1);
    }
    .student-avatar-sm img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .close-modal-btn {
      background: rgba(255, 255, 255, 0.6);
      border: 1px solid rgba(255, 255, 255, 0.9);
      width: 34px;
      height: 34px;
      border-radius: 9999px;
      font-size: 1rem;
      color: #0f294a;
      cursor: pointer;
      transition: 0.15s;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .close-modal-btn:hover {
      background: #ffffff;
      color: #091526;
    }
    .modal-title {
      font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif;
      font-weight: 700;
      font-size: 1.1rem;
      color: #091526;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      letter-spacing: 0.04em;
    }
    .empty-state {
      text-align: center;
      padding: 2rem 0;
      color: #0f294a;
      font-weight: 700;
    }

    /* ============================================================
       SESSION HISTORY CARDS, BUTTONS & CONTROLS
       ============================================================ */
    .history-card {
      background: linear-gradient(145deg, rgba(255, 255, 255, 0.38) 0%, rgba(235, 247, 255, 0.2) 100%);
      backdrop-filter: blur(22px) saturate(150%);
      -webkit-backdrop-filter: blur(22px) saturate(150%);
      border: 1px solid rgba(255, 255, 255, 0.74);
      box-shadow: 0 8px 24px -6px rgba(12, 34, 62, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.85);
      border-radius: 1.15rem;
      padding: 1rem;
      transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
      cursor: pointer;
      position: relative;
      overflow: hidden;
    }
    .history-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: linear-gradient(90deg, #38bdf8, #ffffff, #10b981);
      opacity: 0;
      transition: opacity 0.3s ease;
    }
    .history-card:hover::before { opacity: 1; }
    .history-card:hover {
      background: rgba(255, 255, 255, 0.62);
      border-color: #ffffff;
      transform: translateY(-2px);
      box-shadow: 0 14px 28px -6px rgba(14, 116, 144, 0.24), inset 0 1px 1px #ffffff;
    }
    .history-card .class-name {
      font-weight: 800;
      font-size: 1rem;
      color: #091526;
    }
    .history-card .meta-text {
      font-size: 0.68rem;
      color: #1e293b;
      font-weight: 700;
    }
    .history-card .stats {
      display: flex;
      gap: 0.45rem;
      flex-wrap: wrap;
    }
    .history-card .stats span {
      font-size: 0.62rem;
      font-weight: 800;
      padding: 2px 9px;
      border-radius: 9999px;
      border: 1px solid rgba(255, 255, 255, 0.75);
    }
    .stat-present { background: rgba(209, 250, 229, 0.85); color: #064e3b; }
    .stat-absent { background: rgba(254, 226, 226, 0.88); color: #881337; }
    .stat-late { background: rgba(254, 243, 199, 0.88); color: #78350f; }

    .btn-new {
      background: linear-gradient(135deg, rgba(255, 255, 255, 0.92) 0%, rgba(240, 249, 255, 0.82) 100%);
      backdrop-filter: blur(16px);
      color: #091526;
      padding: 8px 18px;
      border-radius: 9999px;
      font-size: 0.75rem;
      font-weight: 800;
      border: 1px solid #ffffff;
      cursor: pointer;
      transition: all 0.2s ease;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      box-shadow: 0 0 18px rgba(255, 255, 255, 0.6), 0 6px 14px -2px rgba(14, 116, 144, 0.2);
    }
    .btn-new:hover {
      background: #ffffff;
      transform: translateY(-1px) scale(1.02);
      box-shadow: 0 0 24px rgba(255, 255, 255, 0.9), 0 8px 18px -2px rgba(14, 165, 233, 0.3);
    }
    .btn-danger-sm {
      background: rgba(254, 226, 226, 0.88);
      color: #be123c;
      border: 1px solid rgba(255, 255, 255, 0.8);
      padding: 4px 11px;
      border-radius: 9999px;
      font-size: 0.62rem;
      font-weight: 800;
      cursor: pointer;
      transition: 0.15s;
    }
    .btn-danger-sm:hover { background: #fee2e2; }
    .btn-danger-sm:disabled { opacity: 0.4; cursor: not-allowed; }
    .btn-edit-sm {
      background: rgba(224, 242, 254, 0.88);
      color: #0369a1;
      border: 1px solid rgba(255, 255, 255, 0.8);
      padding: 4px 11px;
      border-radius: 9999px;
      font-size: 0.62rem;
      font-weight: 800;
      cursor: pointer;
      transition: 0.15s;
    }
    .btn-edit-sm:hover { background: #bae6fd; }
    .btn-download-sm {
      background: rgba(255, 255, 255, 0.78);
      color: #091526;
      border: 1px solid #ffffff;
      padding: 4px 11px;
      border-radius: 9999px;
      font-size: 0.62rem;
      font-weight: 800;
      cursor: pointer;
      transition: 0.15s;
    }
    .btn-download-sm:hover { background: #ffffff; }

    .class-select {
      background: rgba(255, 255, 255, 0.65);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255, 255, 255, 0.88);
      border-radius: 14px;
      padding: 9px 16px;
      font-size: 0.8rem;
      font-weight: 700;
      color: #091526;
      outline: none;
      cursor: pointer;
      width: 100%;
      transition: all 0.25s ease;
    }
    .class-select:focus {
      border-color: #ffffff;
      background: rgba(255, 255, 255, 0.92);
      box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.3);
    }

    .status-btn {
      padding: 6px 14px;
      border-radius: 9999px;
      font-size: 0.7rem;
      font-weight: 800;
      border: 2px solid transparent;
      cursor: pointer;
      transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
      min-width: 42px;
      text-align: center;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 4px;
    }
    .status-btn .key-hint { font-size: 0.5rem; opacity: 0.5; font-weight: 600; }
    .status-btn.present { background: rgba(209, 250, 229, 0.85); color: #064e3b; border-color: #10b981; }
    .status-btn.present:hover, .status-btn.present.active { background: #10b981; color: white; box-shadow: 0 4px 16px rgba(16, 185, 129, 0.35); transform: scale(1.04); }
    .status-btn.absent { background: rgba(254, 226, 226, 0.88); color: #881337; border-color: #ef4444; }
    .status-btn.absent:hover, .status-btn.absent.active { background: #ef4444; color: white; box-shadow: 0 4px 16px rgba(239, 68, 68, 0.35); transform: scale(1.04); }
    .status-btn.late { background: rgba(254, 243, 199, 0.88); color: #78350f; border-color: #f59e0b; }
    .status-btn.late:hover, .status-btn.late.active { background: #f59e0b; color: white; box-shadow: 0 4px 16px rgba(245, 158, 11, 0.35); transform: scale(1.04); }

    .reason-btn {
      background: rgba(255, 255, 255, 0.55);
      border: 1px solid rgba(255, 255, 255, 0.85);
      color: #0f294a;
      cursor: pointer;
      font-size: 0.72rem;
      padding: 5px 10px;
      border-radius: 9999px;
      transition: 0.15s;
    }
    .reason-btn:hover { background: rgba(254, 243, 199, 0.9); color: #78350f; transform: scale(1.08); }
    .reason-btn.has-reason { background: rgba(254, 243, 199, 0.9); color: #78350f; border-color: #f59e0b; }

    .attendance-search { margin-bottom: 1rem; position: relative; }
    .attendance-search input {
      width: 100%;
      padding: 0.65rem 1rem 0.65rem 2.8rem;
      border-radius: 9999px;
      border: 1px solid rgba(255, 255, 255, 0.88);
      background: rgba(255, 255, 255, 0.62);
      backdrop-filter: blur(12px);
      font-size: 0.8rem;
      font-weight: 600;
      outline: none;
      transition: all 0.25s ease;
      color: #091526;
    }
    .attendance-search input:focus {
      border-color: #ffffff;
      box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.3);
      background: rgba(255, 255, 255, 0.92);
    }
    .attendance-search .search-icon { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #0f294a; font-size: 0.85rem; }
    .attendance-search .search-clear { position: absolute; right: 1rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: #475569; cursor: pointer; display: none; font-size: 0.85rem; padding: 0.25rem; }
    .attendance-search .search-clear.show { display: block; }
    .attendance-search .search-clear:hover { color: #e11d48; }

    /* ============================================================
       LIVE ATTENDANCE MODE
       ============================================================ */
    .live-card {
      background: linear-gradient(145deg, rgba(255, 255, 255, 0.82) 0%, rgba(224, 242, 254, 0.64) 100%);
      backdrop-filter: blur(34px) saturate(165%);
      -webkit-backdrop-filter: blur(34px) saturate(165%);
      border: 1.5px solid rgba(255, 255, 255, 0.95);
      border-radius: 2rem;
      padding: 2rem 1.5rem;
      max-width: 420px;
      width: 100%;
      margin: 0 auto;
      box-shadow: 0 32px 64px rgba(10, 28, 52, 0.32), inset 0 1.5px 1.5px #ffffff;
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }
    .live-avatar {
      width: 136px;
      height: 136px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.75);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 3.4rem;
      font-weight: 800;
      color: #091526;
      margin: 0 auto 1rem;
      overflow: hidden;
      border: 4px solid #ffffff;
      box-shadow: 0 14px 32px rgba(12, 34, 62, 0.16);
      transition: all 0.3s ease;
      position: relative;
      z-index: 1;
    }
    .live-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .live-name { font-size: 1.45rem; font-weight: 800; color: #091526; text-align: center; margin-bottom: 0.25rem; position: relative; z-index: 1; }
    .live-gender { text-align: center; font-size: 0.75rem; font-weight: 700; color: #1e293b; margin-bottom: 1.35rem; position: relative; z-index: 1; }
    .live-progress { display: flex; justify-content: center; gap: 0.45rem; margin-bottom: 1.35rem; flex-wrap: wrap; position: relative; z-index: 1; }
    .live-dot { width: 9px; height: 9px; border-radius: 50%; background: rgba(255, 255, 255, 0.6); transition: all 0.3s ease; }
    .live-dot.done { background: #10b981; }
    .live-dot.current { background: #0284c7; transform: scale(1.35); box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.35); }
    .live-actions { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 0.65rem; margin-bottom: 1rem; position: relative; z-index: 1; }
    .live-btn {
      padding: 0.7rem 0.5rem;
      border-radius: 1rem;
      font-weight: 800;
      font-size: 0.78rem;
      border: 1.5px solid rgba(255, 255, 255, 0.85);
      cursor: pointer;
      transition: all 0.2s ease;
      text-align: center;
      background: rgba(255, 255, 255, 0.6);
      color: #091526;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.25rem;
      position: relative;
      overflow: hidden;
    }
    .live-btn .key-hint { font-size: 0.52rem; opacity: 0.65; font-weight: 700; }
    .live-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(12, 34, 62, 0.12); }
    .live-btn:active { transform: scale(0.96); }
    .live-btn.present { background: rgba(209, 250, 229, 0.88); color: #064e3b; border-color: #10b981; }
    .live-btn.present:hover { background: #10b981; color: white; border-color: #10b981; }
    .live-btn.absent { background: rgba(254, 226, 226, 0.9); color: #881337; border-color: #ef4444; }
    .live-btn.absent:hover { background: #ef4444; color: white; border-color: #ef4444; }
    .live-btn.late { background: rgba(254, 243, 199, 0.9); color: #78350f; border-color: #f59e0b; }
    .live-btn.late:hover { background: #f59e0b; color: white; border-color: #f59e0b; }
    .live-btn.reason { background: rgba(255, 255, 255, 0.68); color: #0f294a; border-color: rgba(255, 255, 255, 0.9); }
    .live-btn.reason:hover { background: #ffffff; }
    .live-btn.reason.has-reason { background: rgba(254, 243, 199, 0.92); border-color: #f59e0b; color: #78350f; }
    .live-footer { display: flex; gap: 0.75rem; margin-top: 0.5rem; position: relative; z-index: 1; }
    .live-footer .live-btn {
      flex: 1;
      background: #ffffff;
      color: #091526;
      border-color: #ffffff;
      flex-direction: row;
      justify-content: center;
      padding: 0.65rem;
      font-size: 0.75rem;
      border-radius: 0.85rem;
      box-shadow: 0 6px 16px rgba(12, 34, 62, 0.12);
    }
    .live-footer .live-btn.secondary { background: rgba(255, 255, 255, 0.52); color: #0f294a; border-color: rgba(255, 255, 255, 0.85); box-shadow: none; }
    .live-footer .live-btn.secondary:hover { background: rgba(255, 255, 255, 0.85); }

    .live-status-badge {
      position: absolute;
      top: 1.35rem;
      right: 1.35rem;
      padding: 0.25rem 0.75rem;
      border-radius: 9999px;
      font-size: 0.62rem;
      font-weight: 800;
      color: white;
      border: 1px solid rgba(255, 255, 255, 0.8);
      z-index: 2;
      display: none;
      animation: slideUp 0.3s ease forwards;
    }
    .live-status-badge.present { background: #10b981; display: block; }
    .live-status-badge.absent { background: #ef4444; display: block; }
    .live-status-badge.late { background: #f59e0b; display: block; }

    .live-search { margin-bottom: 1rem; position: relative; z-index: 1; }
    .live-search input {
      width: 100%;
      padding: 0.55rem 1rem 0.55rem 2.5rem;
      border-radius: 9999px;
      border: 1px solid rgba(255, 255, 255, 0.9);
      background: rgba(255, 255, 255, 0.7);
      font-size: 0.75rem;
      font-weight: 600;
      outline: none;
      transition: all 0.25s ease;
      color: #091526;
    }
    .live-search input:focus { border-color: #ffffff; box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.3); background: #ffffff; }
    .live-search .search-icon { position: absolute; left: 0.8rem; top: 50%; transform: translateY(-50%); color: #0f294a; font-size: 0.8rem; }
    .live-search .search-clear { position: absolute; right: 0.8rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: #475569; cursor: pointer; display: none; font-size: 0.8rem; padding: 0.25rem; }
    .live-search .search-clear.show { display: block; }
    .live-search-results {
      background: rgba(255, 255, 255, 0.92);
      backdrop-filter: blur(24px);
      border-radius: 1rem;
      max-height: 190px;
      overflow-y: auto;
      margin-top: 0.5rem;
      border: 1px solid #ffffff;
      display: none;
    }
    .live-search-results.show { display: block; }
    .live-search-results .result-item {
      padding: 0.5rem 0.9rem;
      display: flex;
      align-items: center;
      gap: 0.75rem;
      cursor: pointer;
      transition: all 0.2s ease;
      border-bottom: 1px solid rgba(15, 23, 42, 0.06);
    }
    .live-search-results .result-item:hover { background: rgba(186, 230, 253, 0.45); }
    .live-search-results .result-item .result-avatar {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      overflow: hidden;
      background: #e0f2fe;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 0.7rem;
      color: #091526;
      flex-shrink: 0;
    }
    .live-search-results .result-item .result-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .live-search-results .result-item .result-name { font-size: 0.75rem; font-weight: 700; color: #091526; }
    .live-search-results .result-item .result-status { margin-left: auto; font-size: 0.6rem; font-weight: 800; padding: 2px 8px; border-radius: 9999px; }
    .live-search-results .result-item .result-status.done { background: #d1fae5; color: #064e3b; }
    .live-search-results .result-item .result-status.pending { background: #f1f5f9; color: #475569; }

    /* ============================================================
       CHARTS, STATS & BADGES
       ============================================================ */
    .chart-container {
      background: rgba(255, 255, 255, 0.42);
      backdrop-filter: blur(18px);
      border-radius: 1.25rem;
      padding: 1rem;
      border: 1px solid rgba(255, 255, 255, 0.8);
    }
    .chart-container canvas { max-height: 190px; max-width: 100%; }
    .chart-legend-row { display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap; margin-top: 0.5rem; }
    .chart-legend-chip { display: flex; align-items: center; gap: 4px; font-size: 0.62rem; font-weight: 800; color: #091526; }
    .chart-legend-dot { width: 8px; height: 8px; border-radius: 9999px; flex-shrink: 0; }

    .attendance-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap: 0.5rem; margin-bottom: 1rem; }
    .stat-chip {
      background: rgba(255, 255, 255, 0.58);
      backdrop-filter: blur(12px);
      border-radius: 0.9rem;
      padding: 0.55rem 0.75rem;
      text-align: center;
      border: 1px solid rgba(255, 255, 255, 0.85);
      transition: all 0.25s ease;
    }
    .stat-chip:hover { transform: scale(1.02); background: rgba(255, 255, 255, 0.82); }
    .stat-chip .number { font-size: 1.2rem; font-weight: 800; display: block; }
    .stat-chip .label { font-size: 0.55rem; font-weight: 800; color: #1e293b; text-transform: uppercase; letter-spacing: 0.04em; }

    .lock-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 0.58rem;
      font-weight: 800;
      padding: 2px 9px;
      border-radius: 9999px;
      background: rgba(255, 255, 255, 0.55);
      border: 1px solid rgba(255, 255, 255, 0.8);
      color: #334155;
    }
    .editable-badge {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 0.58rem;
      font-weight: 800;
      padding: 2px 9px;
      border-radius: 9999px;
      background: rgba(209, 250, 229, 0.88);
      border: 1px solid rgba(255, 255, 255, 0.85);
      color: #064e3b;
      animation: pulseGlow 2s ease-in-out infinite;
    }

    .teacher-mini-card {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.25rem 0.75rem 0.25rem 0.25rem;
      background: rgba(255, 255, 255, 0.52);
      backdrop-filter: blur(14px);
      border-radius: 9999px;
      border: 1px solid rgba(255, 255, 255, 0.82);
    }
    .teacher-mini-card img { width: 26px; height: 26px; border-radius: 50%; object-fit: cover; border: 1.5px solid #ffffff; }
    .teacher-mini-card span { font-size: 0.65rem; font-weight: 800; color: #091526; }

    @keyframes pulseGlow {
      0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.25); }
      70% { box-shadow: 0 0 0 7px rgba(16, 185, 129, 0); }
      100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
    }
    @keyframes slideUp {
      from { opacity: 0; transform: translateY(16px) scale(0.97); }
      to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .live-card { animation: slideUp 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) forwards; }
    @keyframes statusFlash {
      0% { transform: scale(1); }
      50% { transform: scale(1.03); }
      100% { transform: scale(1); }
    }
    .status-flash { animation: statusFlash 0.25s ease; }
    @keyframes float {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-5px); }
    }
    .float-animation { animation: float 3s ease-in-out infinite; }

    .key-indicator {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      font-size: 7.5rem;
      font-weight: 900;
      color: rgba(255, 255, 255, 0.95);
      text-shadow: 0 12px 40px rgba(10, 28, 52, 0.35);
      pointer-events: none;
      z-index: 9999;
      opacity: 0;
      transition: all 0.2s ease;
    }
    .key-indicator.show { opacity: 1; animation: keyPop 0.6s ease forwards; }
    @keyframes keyPop {
      0% { transform: translate(-50%, -50%) scale(0.5); opacity: 0; }
      30% { transform: translate(-50%, -50%) scale(1.18); opacity: 1; }
      70% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
      100% { transform: translate(-50%, -50%) scale(1); opacity: 0; }
    }
    .key-indicator.present { color: #34d399; }
    .key-indicator.absent { color: #fb7185; }
    .key-indicator.late { color: #fbbf24; }

    .attendance-stats { display: flex; gap: 0.65rem; flex-wrap: wrap; padding: 0.25rem 0; }
    .attendance-stats .stat-item { font-size: 0.7rem; font-weight: 800; padding: 4px 12px; border-radius: 9999px; border: 1px solid rgba(255, 255, 255, 0.8); }
    .attendance-stats .stat-item .count { font-weight: 900; font-size: 0.85rem; }

    .kb-shortcut {
      display: inline-flex;
      align-items: center;
      gap: 0.25rem;
      font-size: 0.6rem;
      font-weight: 800;
      color: #0f294a;
      background: rgba(255, 255, 255, 0.55);
      border: 1px solid rgba(255, 255, 255, 0.8);
      padding: 2px 8px;
      border-radius: 9999px;
    }
    .kb-shortcut kbd {
      background: #ffffff;
      padding: 1px 6px;
      border-radius: 5px;
      font-size: 0.55rem;
      font-weight: 800;
      color: #091526;
      border: 1px solid rgba(15, 23, 42, 0.12);
    }

    @media (max-width: 640px) {
      .arctic-shell { border-radius: 1.35rem; }
      .modal-box { max-width: 98%; border-radius: 1.5rem; }
      .modal-header { padding: 1rem 1rem 0.75rem 1rem; }
      .modal-body { padding: 1rem; }
      .live-card { padding: 1.5rem 1rem; border-radius: 1.5rem; max-width: 100%; }
      .live-avatar { width: 100px; height: 100px; font-size: 2.5rem; }
      .live-name { font-size: 1.2rem; }
      .live-actions { gap: 0.5rem; }
      .live-btn { font-size: 0.65rem; padding: 0.55rem 0.35rem; }
      .live-btn .key-hint { font-size: 0.5rem; }
      .attendance-summary { grid-template-columns: repeat(2, 1fr); }
      .live-status-badge { top: 1rem; right: 1rem; font-size: 0.55rem; padding: 0.15rem 0.55rem; }
      .key-indicator { font-size: 5rem; }
      .status-btn { padding: 4px 10px; font-size: 0.6rem; min-width: 32px; }
      .attendance-search input { font-size: 0.7rem; padding: 0.5rem 0.8rem 0.5rem 2.2rem; }
      .attendance-stats .stat-item { font-size: 0.6rem; padding: 2px 8px; }
    }
  </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body>

<!-- Floating Key Indicator -->
<div id="keyIndicator" class="key-indicator"></div>

<div class="w-full max-w-[1440px] p-2.5 md:p-5 min-h-screen md:h-screen flex items-center justify-center relative z-10">
  <div class="w-full h-full arctic-shell p-3 md:p-5 flex flex-col md:flex-row gap-4 relative overflow-y-auto md:overflow-hidden">

    <!-- Mobile Overlay -->
    <div id="mobileOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-950/35 z-40 hidden md:hidden backdrop-blur-sm"></div>

    <!-- SIDEBAR -->
    <aside id="sidebar" class="glass-sidebar fixed md:relative inset-y-0 left-0 z-50 w-20 md:w-[68px] rounded-2xl flex flex-col items-center justify-between py-5 shrink-0 -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out h-full">
      <div class="flex flex-col items-center gap-5 w-full">
        <div class="w-11 h-11 bg-white/85 backdrop-blur-md rounded-2xl flex items-center justify-center text-sky-900 text-lg font-bold shadow-lg shadow-sky-900/15 border border-white">
          <i class="fa-solid fa-building-columns"></i>
        </div>
        <nav class="flex flex-col items-center gap-2.5 w-full px-2">
          <a href="teacher_dashboard.php" class="nav-icon-btn" title="Dashboard"><i class="fa-solid fa-house text-sm"></i></a>
          <a href="asses.php" class="nav-icon-btn" title="Assessments"><i class="fa-solid fa-file-lines text-sm"></i></a>
          <a href="teacher_marks_class.php" class="nav-icon-btn" title="CAT & Marks"><i class="fa-solid fa-pen-to-square text-sm"></i></a>
          <a href="attendance.php" class="nav-icon-btn active" title="Attendance"><i class="fa-solid fa-clipboard-user text-sm"></i></a>
          <a href="test.php" class="nav-icon-btn" title="Reports"><i class="fa-solid fa-chart-simple text-sm"></i></a>
          <a href="myclass.php" class="nav-icon-btn" title="Students"><i class="fa-solid fa-user-graduate text-sm"></i></a>
          <a href="view_all_marks.php" class="nav-icon-btn" title="All Marks"><i class="fa-solid fa-table text-sm"></i></a>
          <a href="computer_manager.php" class="nav-icon-btn" title="Permissions"><i class="fa-solid fa-user-shield text-sm"></i></a>
          <a href="Teacher transactions.php" class="nav-icon-btn" title="Financial"><i class="fa-solid fa-coins text-sm"></i></a>
        </nav>
      </div>
      <div class="flex flex-col items-center gap-2.5 w-full px-2">
        <button class="nav-icon-btn" title="Settings"><i class="fa-solid fa-gear text-sm"></i></button>
        <a href="teacher_logout.php" class="nav-icon-btn text-rose-600 hover:text-rose-700 hover:bg-rose-100/85" title="Logout"><i class="fa-solid fa-right-from-bracket text-sm"></i></a>
      </div>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="flex-1 flex flex-col min-w-0 h-full gap-3.5 overflow-y-auto pr-0 md:pr-1">

      <!-- HEADER -->
      <header class="flex flex-wrap justify-between items-center gap-2.5 shrink-0">
        <div class="flex items-center gap-2.5 flex-1 min-w-[180px]">
          <button onclick="toggleSidebar()" class="md:hidden text-slate-900 p-2 rounded-xl bg-white/60 backdrop-blur-md shadow-sm border border-white/85"><i class="fa-solid fa-bars text-sm"></i></button>
          <h1 class="arctic-heading text-lg md:text-2xl font-bold text-white tracking-wider uppercase drop-shadow-[0_2px_10px_rgba(12,38,72,0.28)]" id="pageTitle">📋 ATTENDANCE SESSIONS</h1>
        </div>
        <div class="flex items-center gap-2">
          <button onclick="refreshSessions()" class="glass-subtle px-3 py-1.5 text-xs font-extrabold text-slate-900 hover:bg-white/75 flex items-center gap-2 transition">
            <i class="fa-solid fa-rotate text-xs text-sky-800" id="refreshIcon"></i>
            <span class="hidden sm:inline">Refresh</span>
          </button>
          <button onclick="openNewAttendanceModal()" class="btn-new">
            <i class="fa-solid fa-plus text-xs text-sky-700"></i>
            <span class="hidden sm:inline">New Attendance</span>
          </button>
          <div class="teacher-mini-card">
            <img src="<?php echo $teacherImage; ?>" alt="<?php echo $teacherName; ?>">
            <span><?php echo $teacherName; ?></span>
          </div>
        </div>
      </header>

      <div class="glass-card p-3.5 sm:p-4 flex-1 flex flex-col min-h-0">
        <div class="flex justify-between items-center mb-3 pb-2 border-b border-white/55 shrink-0">
          <h3 class="arctic-heading text-xs sm:text-sm font-bold text-slate-950 uppercase tracking-wider"><i class="fa-solid fa-list mr-2 text-sky-800"></i>All Attendance Sessions</h3>
          <span class="text-[10px] font-extrabold text-sky-950 bg-white/75 border border-white px-2.5 py-0.5 rounded-full" id="sessionCount">0 sessions</span>
        </div>
        <div class="overflow-y-auto flex-1 space-y-3" id="sessionsContainer">
          <div class="empty-state" id="emptySessions">
            <i class="fa-regular fa-calendar-circle-plus text-4xl block mb-2 text-sky-900 float-animation"></i>
            No attendance sessions found. Click "New Attendance" to create one.
          </div>
          <a href="view_all_attendance.php"
             class="flex items-center justify-center gap-3 w-full px-6 py-3.5 bg-white/75 hover:bg-white text-slate-950 font-extrabold border border-white rounded-2xl text-sm transition duration-200 shadow-lg hover:shadow-xl">
            <i class="fa-solid fa-calendar-check text-lg text-sky-800"></i>
            <span>View All Attendance</span>
            <i class="fa-solid fa-arrow-right ml-1 text-sky-800"></i>
          </a>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3" id="sessionsGrid"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ============================================================ -->
<!-- MODALS -->
<!-- ============================================================ -->

<!-- NEW ATTENDANCE MODAL -->
<div id="newAttendanceModal" class="modal-overlay" onclick="if(event.target===this) closeNewAttendanceModal()">
  <div class="modal-box max-w-md">
    <div class="modal-header">
      <span class="modal-title"><i class="fa-solid fa-plus text-sky-800"></i> New Attendance Session</span>
      <button class="close-modal-btn" onclick="closeNewAttendanceModal()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <div class="space-y-4">
        <div>
          <label class="block text-xs font-extrabold text-slate-900 uppercase tracking-wide mb-1.5">Select Class</label>
          <select id="newClassSelect" class="class-select">
            <option value="">Choose a class...</option>
            <?php foreach ($allClasses as $class): ?>
              <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['class_name']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-extrabold text-slate-900 uppercase tracking-wide mb-1.5">Date</label>
          <input type="date" id="newDateInput" class="class-select" value="<?php echo date('Y-m-d'); ?>">
        </div>
        <div>
          <label class="block text-xs font-extrabold text-slate-900 uppercase tracking-wide mb-1.5">Time</label>
          <input type="time" id="newTimeInput" class="class-select" value="<?php echo date('H:i'); ?>">
        </div>
        <button onclick="loadStudentsForAttendance()" class="btn-new w-full justify-center py-2.5">
          <i class="fa-solid fa-users text-sky-700"></i> Load Students &amp; Take Attendance
        </button>
        <button onclick="loadStudentsForLiveAttendance()" class="btn-new w-full justify-center py-2.5" style="background: linear-gradient(135deg, #0284c7, #0369a1); color: #ffffff;">
          <i class="fa-solid fa-play"></i> Live Mode <span class="text-[0.62rem] opacity-85">(One by One)</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- TAKE ATTENDANCE MODAL -->
<div id="takeAttendanceModal" class="modal-overlay" onclick="if(event.target===this) closeTakeAttendanceModal()">
  <div class="modal-box">
    <div class="modal-header">
      <div>
        <span class="modal-title" id="takeAttModalTitle"><i class="fa-solid fa-clipboard-user text-sky-800"></i> Take Attendance</span>
        <p class="text-[10px] text-slate-800 font-bold mt-0.5" id="takeAttModalMeta">Loading students...</p>
      </div>
      <button class="close-modal-btn" onclick="closeTakeAttendanceModal()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body" id="takeAttModalBody">
      <div class="empty-state"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading students...</div>
    </div>
    <div class="p-3 border-t border-white/75 flex flex-wrap justify-between items-center gap-2 shrink-0 bg-white/40 backdrop-blur-md">
      <div class="attendance-stats" id="attendanceStats">
        <span class="stat-item bg-emerald-100/85 text-emerald-950">✓ Present: <strong class="count" id="presentCount">0</strong></span>
        <span class="stat-item bg-rose-100/88 text-rose-950">✗ Absent: <strong class="count" id="absentCount">0</strong></span>
        <span class="stat-item bg-amber-100/88 text-amber-950">⏰ Late: <strong class="count" id="lateCount">0</strong></span>
      </div>
      <div class="flex gap-2">
        <button onclick="closeTakeAttendanceModal()" class="px-4 py-2 rounded-xl text-xs font-extrabold text-slate-900 bg-white/55 border border-white/85 hover:bg-white transition">Cancel</button>
        <button onclick="saveAttendanceSession()" class="px-4 py-2 rounded-xl text-xs font-extrabold bg-white text-slate-950 border border-white hover:bg-sky-50 shadow-md flex items-center gap-2 transition">
          <i class="fa-solid fa-floppy-disk text-sky-800"></i> <span id="saveSessionBtnLabel">Save Session</span>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- LIVE ATTENDANCE MODAL -->
<div id="liveAttendanceModal" class="modal-overlay" onclick="if(event.target===this) closeLiveAttendanceModal()">
  <div class="modal-box" style="max-width: 480px; background: transparent; box-shadow: none; border: none; backdrop-filter: none; overflow: visible;">
    <div class="live-card" id="liveCard">
      <div class="live-status-badge" id="liveStatusBadge"></div>
      <div class="flex justify-between items-center mb-4" style="position:relative; z-index:1;">
        <span class="text-xs font-extrabold text-slate-900" id="liveClassInfo">Loading...</span>
        <span class="text-xs font-extrabold text-sky-900 bg-white/75 border border-white px-2.5 py-0.5 rounded-full" id="liveProgressText">0 / 0</span>
      </div>
      <div class="live-progress" id="liveProgressDots"></div>
      <div class="live-search">
        <i class="fas fa-search search-icon"></i>
        <input type="text" id="liveSearchInput" placeholder="Search student..." oninput="liveSearchStudent(this.value)">
        <button class="search-clear" id="liveSearchClear" onclick="liveClearSearch()">
          <i class="fas fa-times"></i>
        </button>
        <div class="live-search-results" id="liveSearchResults"></div>
      </div>
      <div class="live-avatar" id="liveAvatar"><span id="liveAvatarInitial">?</span></div>
      <div class="live-name" id="liveName">Loading...</div>
      <div class="live-gender" id="liveGender">—</div>
      <div class="live-actions" id="liveActions">
        <button class="live-btn present" onclick="liveSetStatus('present')">
          <i class="fa-solid fa-check-circle text-lg"></i> Present <span class="key-hint">Press P</span>
        </button>
        <button class="live-btn absent" onclick="liveSetStatus('absent')">
          <i class="fa-solid fa-times-circle text-lg"></i> Absent <span class="key-hint">Press A</span>
        </button>
        <button class="live-btn late" onclick="liveSetStatus('late')">
          <i class="fa-solid fa-clock text-lg"></i> Late <span class="key-hint">Press L</span>
        </button>
        <button class="live-btn reason" id="liveReasonBtn" onclick="liveOpenReason()">
          <i class="fa-solid fa-pen"></i> Reason
        </button>
      </div>
      <div class="live-footer" id="liveFooter">
        <button class="live-btn secondary" onclick="livePrevious()"><i class="fa-solid fa-chevron-left"></i> Back</button>
        <button class="live-btn" onclick="liveDone()" id="liveDoneBtn"><i class="fa-solid fa-check"></i> Done</button>
      </div>
    </div>
  </div>
</div>

<!-- REASON MODAL (Live) -->
<div id="liveReasonModal" class="modal-overlay" onclick="if(event.target===this) closeLiveReasonModal()">
  <div class="modal-box max-w-md">
    <div class="modal-header">
      <span class="modal-title text-sm"><i class="fa-solid fa-pen text-amber-600"></i> Reason for Absence / Late</span>
      <button class="close-modal-btn" onclick="closeLiveReasonModal()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <p class="text-xs font-bold text-slate-900 mb-3" id="liveReasonStudentName">Student: <span class="font-extrabold">Name</span></p>
      <textarea id="liveReasonInput" rows="3" placeholder="Enter reason..." class="w-full bg-white/65 backdrop-blur-md border border-white/85 rounded-xl px-3 py-2 text-sm font-semibold text-slate-950 focus:outline-none focus:ring-2 focus:ring-sky-400 resize-none"></textarea>
      <div class="flex justify-end gap-2 mt-3">
        <button onclick="closeLiveReasonModal()" class="px-3.5 py-1.5 rounded-xl text-xs font-bold text-slate-900 bg-white/55 border border-white/85 hover:bg-white">Cancel</button>
        <button onclick="liveSaveReason()" class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-amber-500 text-white hover:bg-amber-600 shadow-sm">Save Reason</button>
      </div>
    </div>
  </div>
</div>

<!-- REASON MODAL (Legacy) -->
<div id="reasonModal" class="modal-overlay" onclick="if(event.target===this) closeReasonModal()">
  <div class="modal-box max-w-md">
    <div class="modal-header">
      <span class="modal-title text-sm"><i class="fa-solid fa-pen text-amber-600"></i> Reason for Absence</span>
      <button class="close-modal-btn" onclick="closeReasonModal()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <p class="text-xs font-bold text-slate-900 mb-3" id="reasonStudentName">Student: <span class="font-extrabold">Name</span></p>
      <textarea id="reasonInput" rows="3" placeholder="Enter reason for absence..." class="w-full bg-white/65 backdrop-blur-md border border-white/85 rounded-xl px-3 py-2 text-sm font-semibold text-slate-950 focus:outline-none focus:ring-2 focus:ring-sky-400 resize-none"></textarea>
      <div class="flex justify-end gap-2 mt-3">
        <button onclick="closeReasonModal()" class="px-3.5 py-1.5 rounded-xl text-xs font-bold text-slate-900 bg-white/55 border border-white/85 hover:bg-white">Cancel</button>
        <button onclick="saveReason()" class="px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-amber-500 text-white hover:bg-amber-600 shadow-sm">Save Reason</button>
      </div>
    </div>
  </div>
</div>

<!-- ATTENDANCE DETAIL MODAL -->
<div id="attendanceDetailModal" class="modal-overlay" onclick="if(event.target===this) closeAttendanceDetailModal()">
  <div class="modal-box">
    <div class="modal-header">
      <div>
        <span class="modal-title" id="detailModalTitle"><i class="fa-solid fa-clipboard-user text-sky-800"></i> Attendance Details</span>
        <p class="text-[10px] text-slate-800 font-bold mt-0.5" id="detailModalMeta">Loading...</p>
      </div>
      <button class="close-modal-btn" onclick="closeAttendanceDetailModal()"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body" id="detailModalBody">
      <div class="empty-state"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Loading students...</div>
    </div>
  </div>
</div>

<!-- Toast -->
<div id="toast" class="toast-msg"></div>

<script>
// ============================================================
// GLOBALS & HELPERS
// ============================================================
let attendanceSessions = [];
let currentStudents = [];
let currentSessionData = null;
let selectedClassId = null;
let selectedClassName = '';
let editingSessionId = null;
let sessionTimerInterval = null;
let chartInstances = {};

let liveStudents = [];
let liveCurrentIndex = 0;
let liveModeActive = false;

const EDIT_WINDOW_MINUTES = 5;
const STATUS_COLORS = { present: '#10b981', absent: '#ef4444', late: '#f59e0b' };
const GENDER_COLORS = { Male: '#0284c7', Female: '#ec4899', Other: '#8b5cf6' };

// ============================================================
// SIDEBAR TOGGLE
// ============================================================
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('-translate-x-full');
  document.getElementById('mobileOverlay').classList.toggle('hidden');
}

function showToast(msg) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast-msg show';
  clearTimeout(t._timeout);
  t._timeout = setTimeout(() => t.className = 'toast-msg', 3500);
}

function showKeyIndicator(key, status) {
  const indicator = document.getElementById('keyIndicator');
  const letter = key.toUpperCase();
  indicator.textContent = letter;
  indicator.className = 'key-indicator ' + status + ' show';
  setTimeout(() => { indicator.className = 'key-indicator'; }, 600);
}

// ============================================================
// LOAD SESSIONS FROM SERVER (CSV files)
// ============================================================
function loadAttendanceSessionsFromServer() {
  fetch(window.location.href + '?action=get_sessions')
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        attendanceSessions = data.sessions;
        localStorage.setItem('attendanceSessions', JSON.stringify(attendanceSessions));
        renderSessions();
        updateStats();
        updateGlobalAnalytics();
      } else {
        const saved = localStorage.getItem('attendanceSessions');
        if (saved) {
          try { attendanceSessions = JSON.parse(saved); } catch(e) { attendanceSessions = []; }
        } else {
          attendanceSessions = [];
        }
        renderSessions();
        updateStats();
        updateGlobalAnalytics();
      }
    })
    .catch(() => {
      const saved = localStorage.getItem('attendanceSessions');
      if (saved) {
        try { attendanceSessions = JSON.parse(saved); } catch(e) { attendanceSessions = []; }
      } else {
        attendanceSessions = [];
      }
      renderSessions();
      updateStats();
      updateGlobalAnalytics();
    });
}

// ============================================================
// RENDER SESSIONS
// ============================================================
function renderSessions() {
  const grid = document.getElementById('sessionsGrid');
  const empty = document.getElementById('emptySessions');
  const count = document.getElementById('sessionCount');

  if (!attendanceSessions || attendanceSessions.length === 0) {
    grid.innerHTML = '';
    empty.style.display = 'block';
    count.textContent = '0 sessions';
    ensureTimerRunning();
    return;
  }

  empty.style.display = 'none';
  count.textContent = attendanceSessions.length + ' sessions';

  let html = '';
  attendanceSessions.forEach(session => {
    const present = session.records.filter(r => r.status === 'present').length;
    const absent = session.records.filter(r => r.status === 'absent').length;
    const late = session.records.filter(r => r.status === 'late').length;
    const total = session.records.length;
    const presentPercent = total > 0 ? Math.round((present / total) * 100) : 0;

    const editable = isEditable(session);
    const windowBadge = editable
      ? `<span class="editable-badge"><i class="fa-solid fa-pen"></i> ${remainingWindowLabel(session)}</span>`
      : `<span class="lock-badge"><i class="fa-solid fa-lock"></i> Locked</span>`;

    const actionButtons = editable
      ? `<button onclick="event.stopPropagation(); editSession(${session.id})" class="btn-edit-sm" title="Edit (within 5 min of creation)">
           <i class="fa-solid fa-pen"></i>
         </button>
         <button onclick="event.stopPropagation(); downloadSessionCSV(${session.id})" class="btn-download-sm">
           <i class="fa-solid fa-download"></i>
         </button>
         <button onclick="event.stopPropagation(); deleteSession(${session.id})" class="btn-danger-sm">
           <i class="fa-regular fa-trash-can"></i>
         </button>`
      : `<button onclick="event.stopPropagation(); downloadSessionCSV(${session.id})" class="btn-download-sm">
           <i class="fa-solid fa-download"></i>
         </button>
         <button class="btn-danger-sm" disabled title="Editing window closed (5 minutes after creation)">
           <i class="fa-regular fa-trash-can"></i>
         </button>`;

    const teacherImg = session.teacher_image || '<?php echo $teacherImage; ?>';
    const teacherNameDisplay = session.teacher || 'Teacher';

    html += `
      <div class="history-card" onclick="viewAttendanceDetail(${session.id})">
        <div class="flex justify-between items-start mb-1">
          <span class="class-name">${session.class_name}</span>
          <div class="flex gap-1">${actionButtons}</div>
        </div>
        <div class="meta-text">
          <i class="fa-regular fa-calendar mr-1 text-sky-800"></i>${session.date} ·
          <i class="fa-regular fa-clock mr-1 text-sky-800"></i>${session.time}
        </div>
        <div class="flex items-center gap-2 mt-1.5">
          <img src="${teacherImg}" alt="${teacherNameDisplay}" style="width:20px;height:20px;border-radius:50%;object-fit:cover;border:1px solid #ffffff;">
          <span class="text-[0.62rem] font-bold text-slate-800">${teacherNameDisplay}</span>
        </div>
        <div class="stats mt-2.5">
          <span class="stat-present">✓ ${present} Present</span>
          <span class="stat-absent">✗ ${absent} Absent</span>
          ${late > 0 ? `<span class="stat-late">⏰ ${late} Late</span>` : ''}
          <span class="badge-pill">${total} students</span>
          <span class="badge-pill bg-sky-100/85 text-sky-950">${presentPercent}%</span>
        </div>
        <div class="mt-2.5">${windowBadge}</div>
      </div>
    `;
  });

  grid.innerHTML = html;
  ensureTimerRunning();
}

function updateStats() {
  const totalSessions = attendanceSessions.length;
  let totalStudents = 0, totalPresent = 0, totalRecords = 0, weekSessions = 0;
  const today = new Date();
  const weekStart = new Date(today);
  weekStart.setDate(today.getDate() - today.getDay());

  attendanceSessions.forEach(session => {
    totalStudents += session.records.length;
    session.records.forEach(r => {
      totalRecords++;
      if (r.status === 'present') totalPresent++;
    });
    const sessionDate = new Date(session.date);
    if (sessionDate >= weekStart) weekSessions++;
  });

  if (document.getElementById('statTotal')) document.getElementById('statTotal').textContent = totalSessions;
  if (document.getElementById('statStudents')) document.getElementById('statStudents').textContent = totalStudents;
  if (document.getElementById('statAvg')) document.getElementById('statAvg').textContent = totalRecords > 0 ? Math.round((totalPresent / totalRecords) * 100) + '%' : '0%';
  if (document.getElementById('statWeek')) document.getElementById('statWeek').textContent = weekSessions;
}

// ============================================================
// CHARTS
// ============================================================
function destroyChart(key) {
  if (chartInstances[key]) { chartInstances[key].destroy(); delete chartInstances[key]; }
}

function makeDoughnut(canvasId, key, labels, data, colors) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return;
  destroyChart(key);
  chartInstances[key] = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data,
        backgroundColor: colors,
        borderColor: 'rgba(255,255,255,0.9)',
        borderWidth: 2,
        hoverOffset: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      cutout: '62%',
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: (item) => {
              const total = item.dataset.data.reduce((a, b) => a + b, 0);
              const pct = total > 0 ? Math.round((item.raw / total) * 100) : 0;
              return `${item.label}: ${item.raw} (${pct}%)`;
            }
          }
        }
      }
    }
  });
}

function updateGlobalAnalytics() {
  let present = 0, absent = 0, late = 0;
  let male = 0, female = 0, other = 0;

  attendanceSessions.forEach(session => {
    session.records.forEach(r => {
      if (r.status === 'present') present++;
      else if (r.status === 'absent') absent++;
      else if (r.status === 'late') late++;
      const g = (r.gender || '').toLowerCase();
      if (g === 'male') male++;
      else if (g === 'female') female++;
      else other++;
    });
  });

  makeDoughnut('globalStatusChart', 'globalStatus',
    ['Present', 'Absent', 'Late'], [present, absent, late],
    [STATUS_COLORS.present, STATUS_COLORS.absent, STATUS_COLORS.late]);

  makeDoughnut('globalGenderChart', 'globalGender',
    ['Male', 'Female', 'Other'], [male, female, other],
    [GENDER_COLORS.Male, GENDER_COLORS.Female, GENDER_COLORS.Other]);
}

// ============================================================
// EDIT / DELETE WINDOW HELPERS
// ============================================================
function minutesSinceCreated(session) {
  const created = new Date(session.created_at).getTime();
  if (isNaN(created)) return 999;
  return (Date.now() - created) / 60000;
}

function isEditable(session) {
  return minutesSinceCreated(session) < EDIT_WINDOW_MINUTES;
}

function remainingWindowLabel(session) {
  const elapsedSeconds = Math.max(0, (Date.now() - new Date(session.created_at).getTime()) / 1000);
  const remaining = Math.max(0, Math.round(EDIT_WINDOW_MINUTES * 60 - elapsedSeconds));
  const m = Math.floor(remaining / 60);
  const s = remaining % 60;
  return `${m}m ${s.toString().padStart(2, '0')}s left`;
}

function ensureTimerRunning() {
  const anyEditable = attendanceSessions.some(isEditable);
  if (anyEditable && !sessionTimerInterval) {
    sessionTimerInterval = setInterval(() => { renderSessions(); }, 1000);
  } else if (!anyEditable && sessionTimerInterval) {
    clearInterval(sessionTimerInterval);
    sessionTimerInterval = null;
  }
}

// ============================================================
// NEW ATTENDANCE
// ============================================================
function openNewAttendanceModal() {
  editingSessionId = null;
  document.getElementById('newAttendanceModal').classList.add('open');
}

function closeNewAttendanceModal() {
  document.getElementById('newAttendanceModal').classList.remove('open');
}

// ============================================================
// FETCH STUDENTS FROM DATABASE via AJAX
// ============================================================
function fetchStudentsFromDatabase(classId, date, time) {
  fetch(window.location.href + '?action=get_students&class_id=' + classId)
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        let students = data.students.map((s, index) => ({
          student_id: s.id,
          student_name: s.student_name,
          gender: s.gender,
          photo: s.photo,
          status: 'present',
          reason: '',
          index: index
        }));
        currentStudents = students;
        currentFocusIndex = 0;
        closeNewAttendanceModal();
        openTakeAttendanceModal(date, time);
      } else {
        showToast('⚠️ Failed to fetch students: ' + (data.error || 'Unknown error'));
      }
    })
    .catch(error => {
      showToast('⚠️ Error fetching students: ' + error);
    });
}

function loadStudentsForAttendance() {
  const classSelect = document.getElementById('newClassSelect');
  const dateInput = document.getElementById('newDateInput');
  const timeInput = document.getElementById('newTimeInput');

  const classId = classSelect.value;
  const date = dateInput.value;
  const time = timeInput.value;

  if (!classId) { showToast('⚠️ Please select a class'); return; }
  if (!date || !time) { showToast('⚠️ Please select date and time'); return; }

  selectedClassId = classId;
  selectedClassName = classSelect.options[classSelect.selectedIndex].text;

  fetchStudentsFromDatabase(classId, date, time);
}

// ============================================================
// TAKE ATTENDANCE MODAL
// ============================================================
let currentFocusIndex = 0;

function openTakeAttendanceModal(date, time) {
  const titlePrefix = editingSessionId ? 'Editing' : 'Take Attendance ·';
  document.getElementById('takeAttModalTitle').innerHTML = `<i class="fa-solid fa-clipboard-user text-sky-800"></i> ${selectedClassName} - ${titlePrefix}`;
  document.getElementById('takeAttModalMeta').textContent = `${date} ${time} · ${currentStudents.length} students · Press 'P' for Present, 'A' for Absent, 'L' for Late`;
  document.getElementById('saveSessionBtnLabel').textContent = editingSessionId ? 'Update Session' : 'Save Session';

  renderAttendanceUI();
  document.getElementById('takeAttendanceModal').classList.add('open');

  setTimeout(() => {
    const items = document.querySelectorAll('#takeAttModalBody .student-item');
    if (items.length > 0) {
      items[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
      items[0].classList.add('status-changed');
    }
  }, 300);
}

function closeTakeAttendanceModal() {
  document.getElementById('takeAttendanceModal').classList.remove('open');
  currentStudents = [];
  currentFocusIndex = 0;
  editingSessionId = null;
}

function renderAttendanceUI() {
  const body = document.getElementById('takeAttModalBody');
  if (!currentStudents || currentStudents.length === 0) {
    body.innerHTML = `<div class="empty-state"><i class="fa-regular fa-face-frown mr-2"></i> No students in this class</div>`;
    return;
  }

  let html = `
    <div class="attendance-search">
      <i class="fas fa-search search-icon"></i>
      <input type="text" id="attendanceSearchInput" placeholder="Search student by name..." oninput="filterAttendanceStudents(this.value)">
      <button class="search-clear" id="attendanceSearchClear" onclick="clearAttendanceSearch()">
        <i class="fas fa-times"></i>
      </button>
    </div>
    <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
      <span class="text-[10px] font-bold text-slate-800 flex flex-wrap items-center gap-1">
        <i class="fa-regular fa-keyboard mr-0.5 text-sky-800"></i> Shortcuts:
        <span class="kb-shortcut"><kbd>P</kbd> Present</span>
        <span class="kb-shortcut"><kbd>A</kbd> Absent</span>
        <span class="kb-shortcut"><kbd>L</kbd> Late</span>
        <span class="kb-shortcut"><kbd>Ctrl+F</kbd> Search</span>
      </span>
      <button onclick="markAllPresent()" class="text-[10px] font-extrabold text-emerald-950 hover:bg-emerald-100 bg-emerald-100/80 border border-white px-3 py-1 rounded-full transition hover:scale-105">
        Mark All Present
      </button>
    </div>
    <div class="space-y-1.5" id="studentList">
  `;

  const searchTerm = document.getElementById('attendanceSearchInput')?.value?.toLowerCase() || '';
  const filteredStudents = searchTerm
    ? currentStudents.filter(s => s.student_name.toLowerCase().includes(searchTerm))
    : currentStudents;

  if (filteredStudents.length === 0) {
    html += `<div class="empty-state text-xs">No students found matching "${searchTerm}"</div>`;
  }

  filteredStudents.forEach((st) => {
    const isPresent = st.status === 'present';
    const isAbsent = st.status === 'absent';
    const isLate = st.status === 'late';
    const hasReason = st.reason && st.reason.trim() !== '';
    const initial = (st.student_name || '?').charAt(0).toUpperCase();
    let imgSrc = '';
    if (st.photo) {
      let cleanPath = st.photo.replace(/^\/+/, '').replace(/^admin\//, '');
      imgSrc = '/nyacyina/admin/' + cleanPath;
    }
    const imgTag = imgSrc
      ? `<img src="${imgSrc}" alt="${st.student_name}" onerror="this.onerror=null; this.parentElement.style.background='#0284c7'; this.parentElement.style.color='#ffffff'; this.parentElement.textContent='${initial}'; this.style.display='none';">`
      : `<span>${initial}</span>`;

    const statusColor = isPresent ? 'bg-emerald-100/75 border-emerald-300' : (isAbsent ? 'bg-rose-100/75 border-rose-300' : 'bg-amber-100/75 border-amber-300');
    const actualIndex = currentStudents.indexOf(st);

    html += `
      <div class="student-item ${statusColor} border" data-student-id="${st.student_id}" data-index="${actualIndex}">
        <div class="student-avatar-sm">
          ${imgTag}
        </div>
        <div class="flex-1 min-w-0">
          <span class="font-extrabold text-slate-950 text-sm">${st.student_name}</span>
          <span class="text-[10px] font-bold text-slate-700 ml-2">${st.gender || '—'}</span>
          ${hasReason ? `<span class="reason-badge ml-2"><i class="fa-regular fa-comment mr-1"></i>${st.reason}</span>` : ''}
        </div>
        <div class="flex items-center gap-1 flex-shrink-0">
          <button onclick="setStudentStatus(${actualIndex}, 'present')" class="status-btn present ${isPresent ? 'active' : ''}" data-status="present">
            P <span class="key-hint"></span>
          </button>
          <button onclick="setStudentStatus(${actualIndex}, 'absent')" class="status-btn absent ${isAbsent ? 'active' : ''}" data-status="absent">
            A <span class="key-hint"></span>
          </button>
          <button onclick="setStudentStatus(${actualIndex}, 'late')" class="status-btn late ${isLate ? 'active' : ''}" data-status="late">
            L <span class="key-hint"></span>
          </button>
          <button onclick="openReasonModalForStudent(${actualIndex})" class="reason-btn ${hasReason ? 'has-reason' : ''}" title="Add reason">
            <i class="fa-regular fa-pen-to-square"></i>
          </button>
        </div>
      </div>
    `;
  });

  html += '</div>';
  body.innerHTML = html;
  updateAttendanceStats();
  highlightCurrentStudent();
}

function filterAttendanceStudents(query) {
  const clearBtn = document.getElementById('attendanceSearchClear');
  if (query && query.trim() !== '') {
    clearBtn.classList.add('show');
  } else {
    clearBtn.classList.remove('show');
  }
  renderAttendanceUI();
}

function clearAttendanceSearch() {
  document.getElementById('attendanceSearchInput').value = '';
  document.getElementById('attendanceSearchClear').classList.remove('show');
  renderAttendanceUI();
}

function highlightCurrentStudent() {
  const items = document.querySelectorAll('#takeAttModalBody .student-item');
  items.forEach((item, index) => {
    item.style.borderWidth = '2px';
    if (index === currentFocusIndex) {
      item.style.borderColor = '#0284c7';
      item.style.boxShadow = '0 0 0 3px rgba(56, 189, 248, 0.35)';
    } else {
      item.style.borderColor = 'rgba(255,255,255,0.85)';
      item.style.boxShadow = 'none';
    }
  });
}

function setStudentStatus(index, status) {
  if (index >= 0 && index < currentStudents.length) {
    currentStudents[index].status = status;
    if (status === 'present') currentStudents[index].reason = '';
    renderAttendanceUI();
    updateAttendanceStats();
    const items = document.querySelectorAll('#takeAttModalBody .student-item');
    if (items[index]) {
      items[index].classList.add('status-changed');
      setTimeout(() => items[index].classList.remove('status-changed'), 500);
    }
    moveToNextStudent();
  }
}

function moveToNextStudent() {
  const nextIndex = currentFocusIndex + 1;
  if (nextIndex < currentStudents.length) {
    currentFocusIndex = nextIndex;
    setTimeout(() => {
      highlightCurrentStudent();
      const items = document.querySelectorAll('#takeAttModalBody .student-item');
      if (items[nextIndex]) items[nextIndex].scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, 150);
  } else {
    showToast('✅ All students have been marked! Click "Save Session" to save.');
  }
}

function markAllPresent() {
  currentStudents.forEach(st => { st.status = 'present'; st.reason = ''; });
  renderAttendanceUI();
  updateAttendanceStats();
  currentFocusIndex = 0;
  highlightCurrentStudent();
  showToast('✅ All students marked present');
}

function updateAttendanceStats() {
  const present = currentStudents.filter(s => s.status === 'present').length;
  const absent = currentStudents.filter(s => s.status === 'absent').length;
  const late = currentStudents.filter(s => s.status === 'late').length;
  document.getElementById('presentCount').textContent = present;
  document.getElementById('absentCount').textContent = absent;
  document.getElementById('lateCount').textContent = late;
}

// ============================================================
// KEYBOARD SHORTCUTS
// ============================================================
document.addEventListener('keydown', function(e) {
  if (document.getElementById('liveAttendanceModal').classList.contains('open')) {
    if (document.activeElement && document.activeElement.id === 'liveSearchInput') {
      if (e.key === 'Escape') {
        liveClearSearch();
        e.preventDefault();
      }
      return;
    }
    const key = e.key.toLowerCase();
    if (key === 'p' || key === 'a' || key === 'l') {
      e.preventDefault();
      const statusMap = { p: 'present', a: 'absent', l: 'late' };
      const status = statusMap[key];
      const colorMap = { present: 'present', absent: 'absent', late: 'late' };
      showKeyIndicator(key, colorMap[status]);
      liveSetStatus(status);
      return;
    }
    if (key === 'arrowleft') {
      e.preventDefault();
      livePrevious();
      return;
    }
    if (key === 'arrowright' || key === 'enter') {
      e.preventDefault();
      liveDone();
      return;
    }
    if (key === 'r') {
      e.preventDefault();
      liveOpenReason();
      return;
    }
    if ((e.ctrlKey || e.metaKey) && key === 'f') {
      e.preventDefault();
      document.getElementById('liveSearchInput').focus();
      return;
    }
    if (key === 'escape') {
      liveClearSearch();
      return;
    }
  }

  if (!document.getElementById('takeAttendanceModal').classList.contains('open')) return;
  const key = e.key.toLowerCase();
  if (key === 'p' || key === 'a' || key === 'l') {
    e.preventDefault();
    const items = document.querySelectorAll('#takeAttModalBody .student-item');
    if (items.length === 0) return;

    let targetIndex = -1;
    for (let i = 0; i < items.length; i++) {
      if (i === currentFocusIndex) { targetIndex = i; break; }
    }
    if (targetIndex === -1) { targetIndex = 0; currentFocusIndex = 0; }

    let status = 'present', colorClass = 'present';
    if (key === 'a') { status = 'absent'; colorClass = 'absent'; }
    else if (key === 'l') { status = 'late'; colorClass = 'late'; }

    showKeyIndicator(key, colorClass);
    setStudentStatus(targetIndex, status);

    const buttons = items[targetIndex].querySelectorAll('.status-btn');
    buttons.forEach(btn => {
      if (btn.dataset.status === status) {
        btn.classList.add('active', 'key-flash');
        setTimeout(() => btn.classList.remove('key-flash'), 300);
      } else {
        btn.classList.remove('active');
      }
    });
  }
});

// ============================================================
// REASON MODAL (Legacy)
// ============================================================
let reasonTargetId = null;

function openReasonModalForStudent(index) {
  if (index < 0 || index >= currentStudents.length) return;
  const student = currentStudents[index];
  reasonTargetId = index;
  document.getElementById('reasonStudentName').innerHTML = `Student: <span class="font-extrabold">${student.student_name}</span>`;
  document.getElementById('reasonInput').value = student.reason || '';
  document.getElementById('reasonModal').classList.add('open');
}

function closeReasonModal() {
  document.getElementById('reasonModal').classList.remove('open');
  reasonTargetId = null;
}

function saveReason() {
  const reason = document.getElementById('reasonInput').value.trim();
  if (reasonTargetId === null || reasonTargetId >= currentStudents.length) return;
  currentStudents[reasonTargetId].reason = reason;
  if (reason && currentStudents[reasonTargetId].status === 'present') {
    currentStudents[reasonTargetId].status = 'absent';
  }
  renderAttendanceUI();
  updateAttendanceStats();
  closeReasonModal();
  showToast('✅ Reason saved');
}

// ============================================================
// EDIT SESSION
// ============================================================
function editSession(sessionId) {
  const session = attendanceSessions.find(s => s.id === sessionId);
  if (!session) { showToast('⚠️ Session not found'); return; }
  if (!isEditable(session)) {
    showToast('⚠️ This session can no longer be edited (5 minute window passed)');
    renderSessions();
    return;
  }

  editingSessionId = session.id;
  selectedClassId = session.class_id || 0;
  selectedClassName = session.class_name;
  currentStudents = session.records.map(r => ({ ...r }));
  currentFocusIndex = 0;

  document.getElementById('newDateInput').value = session.date;
  document.getElementById('newTimeInput').value = (session.time || '00:00:00').slice(0, 5);

  openTakeAttendanceModal(session.date, session.time);
}

// ============================================================
// SAVE SESSION (to server CSV and localStorage)
// ============================================================
function saveAttendanceSession() {
  if (!selectedClassId || !currentStudents.length) {
    showToast('⚠️ No attendance data to save');
    return;
  }

  const dateInput = document.getElementById('newDateInput');
  const timeInput = document.getElementById('newTimeInput');
  const date = dateInput.value;
  const time = timeInput.value + ':00';

  if (editingSessionId) {
    const idx = attendanceSessions.findIndex(s => s.id === editingSessionId);
    if (idx === -1) { showToast('⚠️ Session not found'); closeTakeAttendanceModal(); return; }
    const original = attendanceSessions[idx];
    if (!isEditable(original)) {
      showToast('⚠️ Editing window closed — changes not saved');
      closeTakeAttendanceModal();
      renderSessions();
      return;
    }

    const updatedSession = {
      ...original,
      date, time,
      records: currentStudents.map(s => ({ ...s })),
      updated_at: new Date().toISOString()
    };

    attendanceSessions[idx] = updatedSession;
    localStorage.setItem('attendanceSessions', JSON.stringify(attendanceSessions));
    saveCSVToServer(updatedSession);

    closeTakeAttendanceModal();
    renderSessions();
    updateStats();
    updateGlobalAnalytics();
    showToast(`✅ Attendance for ${updatedSession.class_name} updated!`);
    return;
  }

  const newSession = {
    id: Date.now(),
    class_id: parseInt(selectedClassId),
    class_name: selectedClassName,
    date: date,
    time: time,
    academic_year: <?php echo json_encode($attendanceAcademicYear); ?>,
    term: <?php echo json_encode($attendanceTerm); ?>,
    teacher: '<?php echo $teacherName; ?>',
    teacher_image: '<?php echo $teacherImage; ?>',
    filename: `attendance_${selectedClassName.replace(/\s+/g, '_')}_${date}_${time.replace(/:/g, '-')}.csv`,
    records: currentStudents.map(s => ({...s})),
    created_at: new Date().toISOString()
  };

  attendanceSessions.unshift(newSession);
  localStorage.setItem('attendanceSessions', JSON.stringify(attendanceSessions));
  saveCSVToServer(newSession);

  closeTakeAttendanceModal();
  renderSessions();
  updateStats();
  updateGlobalAnalytics();
  showToast(`✅ Attendance for ${selectedClassName} saved!`);
}

// ============================================================
// SAVE CSV TO SERVER
// ============================================================
function attendanceCsvCell(value) {
  return '"' + String(value == null ? '' : value).replace(/"/g, '""') + '"';
}

function saveCSVToServer(session) {
  const csvRows = ['Student ID,Student Name,Gender,Status,Reason,Date,Time,Class,Teacher,Academic Year,Term'];
  session.records.forEach(record => {
    csvRows.push([
      record.student_id, record.student_name, record.gender || 'N/A', record.status,
      record.reason || '', session.date, session.time, session.class_name, session.teacher,
      session.academic_year || '', session.term || ''
    ].map(attendanceCsvCell).join(','));
  });
  const csvContent = csvRows.join('\n');

  fetch('save_attendance.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ filename: session.filename, content: csvContent, session_data: session })
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) console.log('CSV saved to server:', data.path);
    else console.error('Failed to save CSV:', data.error);
  })
  .catch(error => console.error('Error saving CSV:', error));
}

// ============================================================
// VIEW ATTENDANCE DETAIL
// ============================================================
function viewAttendanceDetail(sessionId) {
  const session = attendanceSessions.find(s => s.id === sessionId);
  if (!session) { showToast('⚠️ Session not found'); return; }

  currentSessionData = session;
  document.getElementById('detailModalTitle').innerHTML = `<i class="fa-solid fa-clipboard-user text-sky-800"></i> ${session.class_name} - Attendance`;
  document.getElementById('detailModalMeta').textContent = `${session.date} · ${session.time} · ${session.records.length} students · ${session.teacher}`;

  const body = document.getElementById('detailModalBody');
  const present = session.records.filter(r => r.status === 'present').length;
  const absent = session.records.filter(r => r.status === 'absent').length;
  const late = session.records.filter(r => r.status === 'late').length;
  const total = session.records.length;
  const male = session.records.filter(r => (r.gender || '').toLowerCase() === 'male').length;
  const female = session.records.filter(r => (r.gender || '').toLowerCase() === 'female').length;
  const other = total - male - female;

  let html = `
    <div class="attendance-summary">
      <div class="stat-chip"><span class="number text-emerald-800">${present}</span><span class="label">Present</span></div>
      <div class="stat-chip"><span class="number text-rose-700">${absent}</span><span class="label">Absent</span></div>
      <div class="stat-chip"><span class="number text-amber-700">${late}</span><span class="label">Late</span></div>
      <div class="stat-chip"><span class="number text-slate-950">${total}</span><span class="label">Total</span></div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
      <div class="chart-container">
        <h4 class="text-[10px] font-extrabold text-slate-900 uppercase tracking-wider mb-1"><i class="fa-solid fa-chart-pie mr-1 text-sky-800"></i> Present vs Absent (This Class)</h4>
        <canvas id="detailStatusChart"></canvas>
        <div class="chart-legend-row">
          <span class="chart-legend-chip"><span class="chart-legend-dot" style="background:#10b981"></span> Present ${present}</span>
          <span class="chart-legend-chip"><span class="chart-legend-dot" style="background:#ef4444"></span> Absent ${absent}</span>
          <span class="chart-legend-chip"><span class="chart-legend-dot" style="background:#f59e0b"></span> Late ${late}</span>
        </div>
      </div>
      <div class="chart-container">
        <h4 class="text-[10px] font-extrabold text-slate-900 uppercase tracking-wider mb-1"><i class="fa-solid fa-venus-mars mr-1 text-sky-800"></i> Male vs Female (This Class)</h4>
        <canvas id="detailGenderChart"></canvas>
        <div class="chart-legend-row">
          <span class="chart-legend-chip"><span class="chart-legend-dot" style="background:#0284c7"></span> Male ${male}</span>
          <span class="chart-legend-chip"><span class="chart-legend-dot" style="background:#ec4899"></span> Female ${female}</span>
          ${other > 0 ? `<span class="chart-legend-chip"><span class="chart-legend-dot" style="background:#8b5cf6"></span> Other ${other}</span>` : ''}
        </div>
      </div>
    </div>
    <div class="space-y-1.5 mt-3">
  `;

  session.records.forEach(st => {
    const isPresent = st.status === 'present';
    const isAbsent = st.status === 'absent';
    const isLate = st.status === 'late';
    const hasReason = st.reason && st.reason.trim() !== '';
    const initial = (st.student_name || '?').charAt(0).toUpperCase();
    const statusColor = isPresent ? 'bg-emerald-100/75 border-emerald-300' : (isAbsent ? 'bg-rose-100/75 border-rose-300' : 'bg-amber-100/75 border-amber-300');
    let imgSrc = '';
    if (st.photo) {
      let cleanPath = st.photo.replace(/^\/+/, '').replace(/^admin\//, '');
      imgSrc = '/nyacyina/admin/' + cleanPath;
    }
    const imgTag = imgSrc
      ? `<img src="${imgSrc}" alt="${st.student_name}" onerror="this.onerror=null; this.parentElement.style.background='#0284c7'; this.parentElement.style.color='#ffffff'; this.parentElement.textContent='${initial}'; this.style.display='none';">`
      : `<span>${initial}</span>`;

    html += `
      <div class="student-item ${statusColor} border">
        <div class="student-avatar-sm">
          ${imgTag}
        </div>
        <div class="flex-1 min-w-0">
          <span class="font-extrabold text-slate-950 text-sm">${st.student_name}</span>
          <span class="text-[10px] font-bold text-slate-700 ml-2">${st.gender || '—'}</span>
          ${hasReason ? `<span class="reason-badge ml-2"><i class="fa-regular fa-comment mr-1"></i>${st.reason}</span>` : ''}
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
          <span class="text-[10px] font-extrabold ${isPresent ? 'text-emerald-800' : (isAbsent ? 'text-rose-700' : 'text-amber-800')}">
            ${isPresent ? '✓ Present' : (isAbsent ? '✗ Absent' : '⏰ Late')}
          </span>
        </div>
      </div>
    `;
  });

  html += '</div>';
  body.innerHTML = html;
  document.getElementById('attendanceDetailModal').classList.add('open');

  setTimeout(() => {
    makeDoughnut('detailStatusChart', 'detailStatus',
      ['Present', 'Absent', 'Late'], [present, absent, late],
      [STATUS_COLORS.present, STATUS_COLORS.absent, STATUS_COLORS.late]);
    makeDoughnut('detailGenderChart', 'detailGender',
      ['Male', 'Female', 'Other'], [male, female, other],
      [GENDER_COLORS.Male, GENDER_COLORS.Female, GENDER_COLORS.Other]);
  }, 60);
}

function closeAttendanceDetailModal() {
  document.getElementById('attendanceDetailModal').classList.remove('open');
  destroyChart('detailStatus');
  destroyChart('detailGender');
  currentSessionData = null;
}

// ============================================================
// DOWNLOAD SESSION CSV
// ============================================================
function downloadSessionCSV(sessionId) {
  const session = attendanceSessions.find(s => s.id === sessionId);
  if (!session) { showToast('⚠️ Session not found'); return; }

  fetch(`download_attendance.php?file=${encodeURIComponent(session.filename)}`)
    .then(response => {
      if (!response.ok) { generateAndDownloadCSV(session); return; }
      return response.blob();
    })
    .then(blob => {
      if (blob) {
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = session.filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        window.URL.revokeObjectURL(url);
        showToast('📥 Downloaded: ' + session.filename);
      }
    })
    .catch(() => generateAndDownloadCSV(session));
}

function generateAndDownloadCSV(session) {
  const csvRows = ['Student ID,Student Name,Gender,Status,Reason,Date,Time,Class,Teacher,Academic Year,Term'];
  session.records.forEach(record => {
    csvRows.push([
      record.student_id, record.student_name, record.gender || 'N/A', record.status,
      record.reason || '', session.date, session.time, session.class_name, session.teacher,
      session.academic_year || '', session.term || ''
    ].map(attendanceCsvCell).join(','));
  });
  const csvContent = csvRows.join('\n');
  const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
  const url = window.URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = session.filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  window.URL.revokeObjectURL(url);
  showToast('📥 Downloaded: ' + session.filename);
}

// ============================================================
// DELETE SESSION
// ============================================================
function deleteSession(sessionId) {
  const session = attendanceSessions.find(s => s.id === sessionId);
  if (!session) { showToast('⚠️ Session not found'); return; }
  if (!isEditable(session)) {
    showToast('⚠️ This session can no longer be deleted (5 minute window passed)');
    renderSessions();
    return;
  }
  if (!confirm('Are you sure you want to delete this attendance session?')) return;

  attendanceSessions = attendanceSessions.filter(s => s.id !== sessionId);
  localStorage.setItem('attendanceSessions', JSON.stringify(attendanceSessions));

  fetch('delete_attendance.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ filename: session.filename })
  }).catch(() => {});

  renderSessions();
  updateStats();
  updateGlobalAnalytics();
  showToast('🗑️ Session deleted');
}

// ============================================================
// LIVE ATTENDANCE MODE
// ============================================================
function loadStudentsForLiveAttendance() {
  const classSelect = document.getElementById('newClassSelect');
  const dateInput = document.getElementById('newDateInput');
  const timeInput = document.getElementById('newTimeInput');

  const classId = classSelect.value;
  const date = dateInput.value;
  const time = timeInput.value;

  if (!classId) { showToast('⚠️ Please select a class'); return; }
  if (!date || !time) { showToast('⚠️ Please select date and time'); return; }

  selectedClassId = classId;
  selectedClassName = classSelect.options[classSelect.selectedIndex].text;

  fetch(window.location.href + '?action=get_students&class_id=' + classId)
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        liveStudents = data.students.map((s, index) => ({
          student_id: s.id,
          student_name: s.student_name,
          gender: s.gender,
          photo: s.photo,
          status: null,
          reason: '',
          index: index
        }));
        liveCurrentIndex = 0;
        liveModeActive = true;
        closeNewAttendanceModal();
        openLiveAttendanceModal(date, time);
      } else {
        showToast('⚠️ Failed to fetch students: ' + (data.error || 'Unknown error'));
      }
    })
    .catch(error => {
      showToast('⚠️ Error fetching students: ' + error);
    });
}

function openLiveAttendanceModal(date, time) {
  document.getElementById('liveClassInfo').textContent = `${selectedClassName} · ${date}`;
  document.getElementById('liveProgressText').textContent = `0 / ${liveStudents.length}`;
  document.getElementById('liveActions').style.display = 'grid';
  document.getElementById('liveFooter').style.display = 'flex';
  document.querySelector('.live-status-badge').style.display = 'none';
  document.getElementById('liveSearchInput').value = '';
  document.getElementById('liveSearchResults').classList.remove('show');
  document.getElementById('liveSearchClear').classList.remove('show');
  document.querySelector('.live-search').style.display = 'block';
  renderLiveStudent();
  document.getElementById('liveAttendanceModal').classList.add('open');
}

function closeLiveAttendanceModal() {
  document.getElementById('liveAttendanceModal').classList.remove('open');
  liveModeActive = false;
  liveStudents = [];
  liveCurrentIndex = 0;
}

function liveSearchStudent(query) {
  const resultsContainer = document.getElementById('liveSearchResults');
  const clearBtn = document.getElementById('liveSearchClear');

  if (!query || query.trim() === '') {
    resultsContainer.classList.remove('show');
    clearBtn.classList.remove('show');
    return;
  }

  clearBtn.classList.add('show');
  const searchTerm = query.toLowerCase().trim();

  const results = liveStudents.filter(s =>
    s.student_name.toLowerCase().includes(searchTerm)
  );

  if (results.length === 0) {
    resultsContainer.innerHTML = `
      <div class="result-item" style="justify-content:center;color:#475569;font-size:0.7rem;">
        No students found matching "${searchTerm}"
      </div>
    `;
    resultsContainer.classList.add('show');
    return;
  }

  let html = '';
  results.forEach(s => {
    const initial = (s.student_name || '?').charAt(0).toUpperCase();
    let imgSrc = '';
    if (s.photo) {
      let cleanPath = s.photo.replace(/^\/+/, '').replace(/^admin\//, '');
      imgSrc = '/nyacyina/admin/' + cleanPath;
    }
    const imgTag = imgSrc
      ? `<img src="${imgSrc}" alt="${s.student_name}" onerror="this.parentElement.textContent='${initial}';">`
      : `<span>${initial}</span>`;

    const statusText = s.status ? (s.status === 'present' ? '✓ Done' : s.status === 'absent' ? '✗ Done' : '⏰ Done') : '⏳ Pending';
    const statusClass = s.status ? 'done' : 'pending';

    html += `
      <div class="result-item" onclick="liveGoToStudent(${s.index})">
        <div class="result-avatar">${imgTag}</div>
        <span class="result-name">${s.student_name}</span>
        <span class="result-status ${statusClass}">${statusText}</span>
      </div>
    `;
  });

  resultsContainer.innerHTML = html;
  resultsContainer.classList.add('show');
}

function liveClearSearch() {
  document.getElementById('liveSearchInput').value = '';
  document.getElementById('liveSearchResults').classList.remove('show');
  document.getElementById('liveSearchClear').classList.remove('show');
}

function liveGoToStudent(index) {
  if (index >= 0 && index < liveStudents.length) {
    liveCurrentIndex = index;
    renderLiveStudent();
    document.getElementById('liveSearchResults').classList.remove('show');
    document.getElementById('liveSearchInput').value = '';
    document.getElementById('liveSearchClear').classList.remove('show');
  }
}

function renderLiveStudent() {
  if (liveStudents.length === 0 || liveCurrentIndex >= liveStudents.length) {
    document.getElementById('liveAvatar').innerHTML = `<span style="font-size:3.5rem;">🎉</span>`;
    document.getElementById('liveName').textContent = 'All Done!';
    document.getElementById('liveGender').textContent = `${liveStudents.length} students processed`;
    document.getElementById('liveProgressText').textContent = `${liveStudents.length} / ${liveStudents.length}`;
    document.getElementById('liveActions').style.display = 'none';
    document.getElementById('liveFooter').innerHTML = `
      <button class="live-btn" onclick="liveFinishAndSave()" style="flex:1; background:#10b981; border-color:#ffffff; color:#ffffff;">
        <i class="fa-solid fa-check"></i> Save Attendance
      </button>
    `;
    document.querySelector('.live-status-badge').style.display = 'none';
    document.querySelector('.live-search').style.display = 'none';
    updateLiveDots();
    return;
  }

  document.querySelector('.live-search').style.display = 'block';
  document.getElementById('liveActions').style.display = 'grid';
  document.getElementById('liveFooter').innerHTML = `
    <button class="live-btn secondary" onclick="livePrevious()">
      <i class="fa-solid fa-chevron-left"></i> Back
    </button>
    <button class="live-btn" onclick="liveDone()" id="liveDoneBtn">
      <i class="fa-solid fa-check"></i> Done
    </button>
  `;

  const student = liveStudents[liveCurrentIndex];
  const initial = (student.student_name || '?').charAt(0).toUpperCase();

  document.getElementById('liveProgressText').textContent = `${liveCurrentIndex + 1} / ${liveStudents.length}`;

  const avatarEl = document.getElementById('liveAvatar');
  let imgSrc = '';
  if (student.photo) {
    let cleanPath = student.photo.replace(/^\/+/, '').replace(/^admin\//, '');
    imgSrc = '/nyacyina/admin/' + cleanPath;
  }
  if (imgSrc) {
    avatarEl.innerHTML = `<img src="${imgSrc}" alt="${student.student_name}" onerror="this.parentElement.innerHTML='<span>${initial}</span>';">`;
  } else {
    avatarEl.innerHTML = `<span>${initial}</span>`;
  }

  document.getElementById('liveName').textContent = student.student_name;
  document.getElementById('liveGender').textContent = student.gender || '—';

  const badge = document.querySelector('.live-status-badge');
  if (student.status) {
    const statusLabels = { present: '✓ Present', absent: '✗ Absent', late: '⏰ Late' };
    badge.textContent = statusLabels[student.status] || '';
    badge.className = `live-status-badge ${student.status}`;
    badge.style.display = 'block';
  } else {
    badge.style.display = 'none';
  }

  const reasonBtn = document.getElementById('liveReasonBtn');
  if (student.reason && student.reason.trim() !== '') {
    reasonBtn.classList.add('has-reason');
    reasonBtn.innerHTML = `<i class="fa-solid fa-pen"></i> ${student.reason.substring(0, 15)}${student.reason.length > 15 ? '...' : ''}`;
  } else {
    reasonBtn.classList.remove('has-reason');
    reasonBtn.innerHTML = `<i class="fa-solid fa-pen"></i> Reason`;
  }

  const card = document.getElementById('liveCard');
  card.classList.remove('status-flash');
  setTimeout(() => { card.classList.add('status-flash'); }, 10);

  updateLiveDots();
}

function updateLiveDots() {
  const container = document.getElementById('liveProgressDots');
  let html = '';
  liveStudents.forEach((s, i) => {
    let cls = 'live-dot';
    if (s.status !== null) cls += ' done';
    if (i === liveCurrentIndex) cls += ' current';
    html += `<span class="${cls}"></span>`;
  });
  container.innerHTML = html;
}

function liveSetStatus(status) {
  if (liveCurrentIndex >= liveStudents.length) return;

  const student = liveStudents[liveCurrentIndex];
  student.status = status;
  if (status === 'present') student.reason = '';

  const badge = document.querySelector('.live-status-badge');
  const statusLabels = { present: '✓ Present', absent: '✗ Absent', late: '⏰ Late' };
  badge.textContent = statusLabels[status] || '';
  badge.className = `live-status-badge ${status}`;
  badge.style.display = 'block';

  setTimeout(() => {
    liveCurrentIndex++;
    renderLiveStudent();
  }, 300);

  const keyMap = { present: 'P', absent: 'A', late: 'L' };
  showKeyIndicator(keyMap[status], status);
}

function liveOpenReason() {
  if (liveCurrentIndex >= liveStudents.length) return;
  const student = liveStudents[liveCurrentIndex];
  document.getElementById('liveReasonStudentName').innerHTML = `Student: <span class="font-extrabold">${student.student_name}</span>`;
  document.getElementById('liveReasonInput').value = student.reason || '';
  document.getElementById('liveReasonModal').classList.add('open');
}

function closeLiveReasonModal() {
  document.getElementById('liveReasonModal').classList.remove('open');
}

function liveSaveReason() {
  if (liveCurrentIndex >= liveStudents.length) return;
  const reason = document.getElementById('liveReasonInput').value.trim();
  liveStudents[liveCurrentIndex].reason = reason;
  if (reason && liveStudents[liveCurrentIndex].status === 'present') {
    liveStudents[liveCurrentIndex].status = 'absent';
    const badge = document.querySelector('.live-status-badge');
    badge.textContent = '✗ Absent';
    badge.className = 'live-status-badge absent';
    badge.style.display = 'block';
  }
  closeLiveReasonModal();
  renderLiveStudent();
  showToast('✅ Reason saved');
}

function livePrevious() {
  if (liveCurrentIndex > 0) {
    liveCurrentIndex--;
    renderLiveStudent();
  }
}

function liveDone() {
  if (liveCurrentIndex < liveStudents.length) {
    const student = liveStudents[liveCurrentIndex];
    if (student.status === null) {
      student.status = 'present';
      student.reason = '';
    }
    liveCurrentIndex++;
    renderLiveStudent();
  }
}

function liveFinishAndSave() {
  const allMarked = liveStudents.every(s => s.status !== null);
  if (!allMarked) {
    const unmarked = liveStudents.filter(s => s.status === null).length;
    if (!confirm(`${unmarked} student(s) not marked. Continue and save anyway?`)) return;
    liveStudents.forEach(s => {
      if (s.status === null) s.status = 'absent';
    });
  }

  currentStudents = liveStudents.map(s => ({
    student_id: s.student_id,
    student_name: s.student_name,
    gender: s.gender,
    photo: s.photo,
    status: s.status || 'absent',
    reason: s.reason || ''
  }));

  const dateInput = document.getElementById('newDateInput');
  const timeInput = document.getElementById('newTimeInput');
  const date = dateInput.value;
  const time = timeInput.value + ':00';

  const newSession = {
    id: Date.now(),
    class_id: parseInt(selectedClassId),
    class_name: selectedClassName,
    date: date,
    time: time,
    academic_year: <?php echo json_encode($attendanceAcademicYear); ?>,
    term: <?php echo json_encode($attendanceTerm); ?>,
    teacher: '<?php echo $teacherName; ?>',
    teacher_image: '<?php echo $teacherImage; ?>',
    filename: `attendance_${selectedClassName.replace(/\s+/g, '_')}_${date}_${time.replace(/:/g, '-')}.csv`,
    records: currentStudents.map(s => ({...s})),
    created_at: new Date().toISOString()
  };

  attendanceSessions.unshift(newSession);
  localStorage.setItem('attendanceSessions', JSON.stringify(attendanceSessions));
  saveCSVToServer(newSession);

  closeLiveAttendanceModal();
  renderSessions();
  updateStats();
  updateGlobalAnalytics();
  showToast(`✅ Attendance for ${selectedClassName} saved successfully! (${currentStudents.length} students)`);
}

// ============================================================
// REFRESH & NAVIGATION
// ============================================================
function refreshSessions() {
  const icon = document.getElementById('refreshIcon');
  icon.classList.add('fa-spin');
  setTimeout(() => {
    loadAttendanceSessionsFromServer();
    icon.classList.remove('fa-spin');
    showToast('✅ Sessions refreshed');
  }, 500);
}

// ============================================================
// INIT
// ============================================================
document.addEventListener('DOMContentLoaded', function() {
  loadAttendanceSessionsFromServer();

  document.querySelectorAll('.nav-icon-btn').forEach(btn => btn.classList.remove('active'));
  const navMap = {
    'dashboard': 0,
    'asses': 1,
    'teacher_marks_class': 2,
    'attendance': 3,
    'test': 4,
    'myclass': 5,
    'view_all_marks': 6
  };
  const currentPage = window.location.pathname.split('/').pop().replace('.php', '');
  const navBtns = document.querySelectorAll('.nav-icon-btn');
  const index = navMap[currentPage];
  if (index !== undefined && navBtns[index]) {
    navBtns[index].classList.add('active');
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeNewAttendanceModal();
      closeTakeAttendanceModal();
      closeReasonModal();
      closeAttendanceDetailModal();
      closeLiveAttendanceModal();
      closeLiveReasonModal();
    }
  });
});
</script>

<?php
ob_end_flush();
?>
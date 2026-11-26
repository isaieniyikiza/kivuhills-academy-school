<?php
session_start();

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit;
}

require_once '../db.php';

$teacher_id = (int) $_SESSION['teacher_id'];

$teacher_name = htmlspecialchars(
    $_SESSION['teacher_name'] ?? 'Teacher',
    ENT_QUOTES,
    'UTF-8'
);

$teacherImage =
    'https://ui-avatars.com/api/?name=' .
    urlencode($teacher_name) .
    '&background=0ea5e9&color=ffffff&size=128';

try {
    $stmt = $pdo->prepare("
        SELECT full_name, profile_image
        FROM teachers
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($teacher) {
        if (!empty($teacher['full_name'])) {
            $teacher_name = htmlspecialchars(
                $teacher['full_name'],
                ENT_QUOTES,
                'UTF-8'
            );
        }

        if (!empty(trim($teacher['profile_image'] ?? ''))) {
            $dbImage = trim($teacher['profile_image']);
            $cleanPath = ltrim(str_replace('admin/', '', $dbImage), '/');
            $teacherImage = '/nyacyina/admin/' . $cleanPath;
            $serverPath = __DIR__ . '/../admin/' . $cleanPath;

            if (!file_exists($serverPath)) {
                $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacher_name) . '&background=0ea5e9&color=ffffff&size=128';
            }
        } else {
            $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacher_name) . '&background=0ea5e9&color=ffffff&size=128';
        }
    }
} catch (Exception $e) {
    // Keep default teacher information if database lookup fails.
}

// ---- Get active term & year from admin files ----
$dataDir = __DIR__ . '/../admin/data';
$activeTerm = '';
$activeTermFile = $dataDir . '/active_term.txt';
if (file_exists($activeTermFile)) {
    $activeTerm = trim(file_get_contents($activeTermFile));
}

// ---- Parse active year from active term ----
$activeYearFromTerm = '';
if (!empty($activeTerm) && strpos($activeTerm, ' - ') !== false) {
    $parts = explode(' - ', $activeTerm);
    $activeYearFromTerm = trim($parts[0]);
}

$activeYear = date('Y');
$yearsFile = $dataDir . '/academic_years.json';
$years = [];
if (file_exists($yearsFile)) {
    $yearsData = json_decode(file_get_contents($yearsFile), true);
    if (!empty($yearsData)) {
        foreach ($yearsData as $y) {
            $yearId = $y['year'];
            $isActive = isset($y['active']) && $y['active'] === true;
            if (!$isActive && $yearId === $activeYearFromTerm) {
                $isActive = true;
            }

            // Extract terms and retain their specific activation statuses
            $rawTerms = isset($y['terms']) ? $y['terms'] : [
                ['name' => 'Term 1', 'active' => true],
                ['name' => 'Term 2', 'active' => false],
                ['name' => 'Term 3', 'active' => false]
            ];
            
            $formattedTerms = array_map(function($t) {
                if (is_array($t)) {
                    return [
                        'name' => $t['name'] ?? 'Term',
                        'active' => isset($t['active']) ? (bool)$t['active'] : false
                    ];
                }
                return ['name' => (string)$t, 'active' => true];
            }, $rawTerms);

            $years[] = [
                'id'   => $yearId,
                'year' => $yearId,
                'active' => $isActive,
                'terms' => $formattedTerms
            ];
            if ($isActive) {
                $activeYear = $yearId;
            }
        }
    }
}

if ($activeYearFromTerm && !array_filter($years, function($y) { return $y['active']; })) {
    foreach ($years as &$y) {
        if ($y['year'] === $activeYearFromTerm) {
            $y['active'] = true;
            $activeYear = $activeYearFromTerm;
            break;
        }
    }
}

// ---- Fetch teacher's assigned classes from CSV ----
$classes = [];
$csvFile = __DIR__ . '/../admin/nyacyina/setting/teacher_class_assignments.csv';
if (file_exists($csvFile)) {
    $handle = fopen($csvFile, 'r');
    if ($handle !== false) {
        while (($row = fgetcsv($handle)) !== false) {
            if (empty(array_filter($row))) continue;
            if (isset($row[0]) && strtolower(trim($row[0])) === 'id') continue;
            if (count($row) < 5) continue;
            $csvTeacherId = (int)trim($row[1]);
            $csvClassId   = (int)trim($row[3]);
            if ($csvTeacherId !== $teacher_id) continue;
            $exists = false;
            foreach ($classes as $c) {
                if ((int)$c['class_id'] === $csvClassId) { $exists = true; break; }
            }
            if (!$exists) {
                $classes[] = [
                    'class_id' => $csvClassId,
                    'class_name' => trim($row[4])
                ];
            }
        }
        fclose($handle);
    }
}
usort($classes, function($a, $b) {
    return strcasecmp($a['class_name'], $b['class_name']);
});

// ---- Fetch teacher's assigned subjects from database ----
$subjects = [];
try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT s.id as subject_id, s.subject_name
        FROM subject_teacher_assignments sta
        INNER JOIN subjects s ON sta.subject_id = s.id
        WHERE sta.teacher_id = ? AND sta.is_active = 1
        ORDER BY s.subject_name
    ");
    $stmt->execute([$teacher_id]);
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table may not exist
}

// ---- Fetch all CATs for teacher's classes/subjects ----
$cats = [];
if (!empty($classes) && !empty($subjects)) {
    $classIds = array_column($classes, 'class_id');
    $subjectIds = array_column($subjects, 'subject_id');
    if (!empty($classIds) && !empty($subjectIds)) {
        $placeholders1 = implode(',', array_fill(0, count($classIds), '?'));
        $placeholders2 = implode(',', array_fill(0, count($subjectIds), '?'));
        $sql = "SELECT id, category_name as name, total_marks, class_id, subject_id, year, term 
                FROM cat_marks 
                WHERE class_id IN ($placeholders1) AND subject_id IN ($placeholders2)";
        try {
            $stmt = $pdo->prepare($sql);
            $params = array_merge($classIds, $subjectIds);
            $stmt->execute($params);
            $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $cats = [];
        }
    }
}

$hasAssignments = !empty($classes) && !empty($subjects);

$activeYearId = null;
foreach ($years as $y) {
    if ($y['active']) {
        $activeYearId = $y['id'];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>CAT Management · KIVUHILLS ACADEMY</title>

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
        html, body {
            min-height: 100%;
            width: 100%;
            margin: 0;
            padding: 0;
            overflow-x: hidden;
            background: #7da1c4;
            background-image: 
                radial-gradient(circle at 12% 14%, rgba(248, 252, 255, 0.95) 0%, transparent 42%),
                radial-gradient(circle at 86% 16%, rgba(186, 230, 253, 0.85) 0%, transparent 48%),
                radial-gradient(circle at 50% 48%, rgba(56, 102, 148, 0.88) 0%, transparent 68%),
                radial-gradient(circle at 85% 88%, rgba(235, 247, 255, 0.92) 0%, transparent 48%),
                radial-gradient(circle at 14% 86%, rgba(76, 124, 172, 0.85) 0%, transparent 52%);
            background-attachment: fixed;
            color: #091526;
            position: relative;
        }

        .main-wrapper-container {
            height: 100vh;
            min-height: 0;
            overflow: hidden;
            align-items: stretch;
        }

        .cat-management-shell {
            height: 100%;
            min-height: 0 !important;
        }

        .cat-management-content {
            height: 100%;
            min-height: 0;
            overflow: hidden;
        }

        .cat-management-panel {
            min-height: 0 !important;
            overflow: hidden;
        }

        #catManagementView,
        #dashboardView,
        #catsCardGrid,
        #dashboardContent {
            min-height: 0;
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
           MAIN OUTER FROSTED SHELL & GLASS CARDS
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

        /* ============================================================
           FROSTED FLOATING SIDEBAR & NAV BUTTONS
           ============================================================ */
        .payno-sidebar {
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
           CAT CARDS, INPUTS & BUTTONS
           ============================================================ */
        .student-photo {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #ffffff;
            transition: all 0.2s ease;
            box-shadow: 0 4px 12px rgba(12, 34, 62, 0.18);
            cursor: pointer;
        }

        .student-photo:hover {
            transform: scale(1.08);
            box-shadow: 0 0 14px rgba(125, 211, 252, 0.85);
        }

        .mark-input {
            width: 85px;
            padding: 6px 8px;
            border: 1.5px solid rgba(255, 255, 255, 0.85);
            border-radius: 10px;
            font-size: 13px;
            font-weight: 800;
            text-align: center;
            transition: all 0.2s ease;
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(10px);
            color: #091526;
        }

        .mark-input:focus {
            border-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.35);
            outline: none;
            background: rgba(255, 255, 255, 0.95);
        }

        .mark-input.has-mark {
            border-color: #34d399;
            background: rgba(209, 250, 229, 0.85);
            color: #064e3b;
        }

        .cat-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.38) 0%, rgba(235, 247, 255, 0.2) 100%);
            backdrop-filter: blur(22px) saturate(150%);
            -webkit-backdrop-filter: blur(22px) saturate(150%);
            border: 1px solid rgba(255, 255, 255, 0.72);
            box-shadow: 0 8px 24px -6px rgba(12, 34, 62, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.85);
            border-radius: 1rem;
            padding: 13px 15px;
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
            position: relative;
        }

        .cat-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.62);
            box-shadow: 0 14px 28px -6px rgba(14, 116, 144, 0.24), inset 0 1px 1px #ffffff;
            border-color: #ffffff;
        }

        .cat-card.disabled-term {
            opacity: 0.55;
            cursor: not-allowed;
            background: rgba(255, 255, 255, 0.16);
        }

        .btn-primary {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.92) 0%, rgba(240, 249, 255, 0.82) 100%);
            backdrop-filter: blur(16px);
            color: #091526;
            padding: 8px 16px;
            border-radius: 0.75rem;
            font-weight: 800;
            font-size: 12px;
            border: 1px solid #ffffff;
            cursor: pointer;
            transition: all 0.22s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 0 18px rgba(255, 255, 255, 0.6), 0 6px 14px -2px rgba(14, 116, 144, 0.2);
        }

        .btn-primary:hover {
            background: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 0 24px rgba(255, 255, 255, 0.9), 0 8px 18px -2px rgba(14, 165, 233, 0.3);
        }

        .btn-danger {
            background: linear-gradient(135deg, #f43f5e, #e11d48);
            color: white;
            padding: 5px 10px;
            border-radius: 0.55rem;
            font-weight: 800;
            font-size: 10px;
            border: 1px solid rgba(255, 255, 255, 0.6);
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            box-shadow: 0 4px 12px rgba(225, 29, 72, 0.25);
        }

        .btn-danger:hover { background: #be123c; transform: translateY(-1px); }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.42);
            backdrop-filter: blur(12px);
            color: #0f294a;
            padding: 8px 16px;
            border-radius: 0.75rem;
            font-weight: 700;
            font-size: 12px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-secondary:hover { background: rgba(255, 255, 255, 0.8); border-color: #ffffff; }

        .btn-success {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 8px 16px;
            border-radius: 0.75rem;
            font-weight: 800;
            font-size: 12px;
            border: 1px solid rgba(255, 255, 255, 0.7);
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.3);
        }

        .btn-success:hover { background: #047857; transform: translateY(-1px); }

        .btn-outline {
            background: rgba(255, 255, 255, 0.32);
            backdrop-filter: blur(12px);
            color: #091526;
            padding: 8px 16px;
            border-radius: 0.75rem;
            font-weight: 800;
            font-size: 12px;
            border: 1px solid rgba(255, 255, 255, 0.78);
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-outline:hover { background: rgba(255, 255, 255, 0.78); border-color: #ffffff; }
        .btn-outline.active {
            background: #ffffff;
            color: #0369a1;
            border-color: #ffffff;
            box-shadow: 0 0 18px rgba(255, 255, 255, 0.85);
        }

        /* ============================================================
           FROSTED MODALS, TABLES & FILTERS
           ============================================================ */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(9, 21, 38, 0.42);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            align-items: center;
            justify-content: center;
            padding: 12px;
        }

        .modal-content {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.78) 0%, rgba(224, 242, 254, 0.58) 100%);
            backdrop-filter: blur(34px) saturate(165%);
            -webkit-backdrop-filter: blur(34px) saturate(165%);
            border-radius: 1.5rem;
            width: 100%;
            max-width: 850px;
            max-height: 92vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 32px 64px -12px rgba(10, 28, 52, 0.38), inset 0 1.5px 1.5px #ffffff;
            border: 1.5px solid rgba(255, 255, 255, 0.92);
            overflow: hidden;
        }

        .modal-header {
            padding: 14px 18px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.72);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.35);
        }

        .modal-header h3 {
            color: #091526;
            font-size: 15px;
            font-weight: 800;
        }

        .close-btn {
            font-size: 20px;
            font-weight: 600;
            color: #0f294a;
            cursor: pointer;
            transition: all 0.2s ease;
            line-height: 1;
            width: 30px;
            height: 30px;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.55);
            border: 1px solid rgba(255, 255, 255, 0.85);
        }

        .close-btn:hover { color: #091526; background: #ffffff; }

        .modal-body {
            padding: 16px;
            overflow-y: auto;
            flex: 1;
        }

        .search-container {
            position: relative;
            margin-bottom: 12px;
        }

        .search-container input {
            width: 100%;
            padding: 10px 14px 10px 38px;
            border: 1px solid rgba(255, 255, 255, 0.85);
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.55);
            backdrop-filter: blur(12px);
            transition: all 0.2s ease;
            color: #091526;
        }

        .search-container input:focus {
            border-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.3);
            outline: none;
            background: rgba(255, 255, 255, 0.9);
        }

        .search-container .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #0f294a;
            font-size: 14px;
            pointer-events: none;
        }

        .search-container .clear-search {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #475569;
            cursor: pointer;
            font-size: 14px;
            padding: 4px;
            display: none;
        }

        .search-container .clear-search.visible { display: block; }

        .cats-table {
            width: 100%;
            border-collapse: collapse;
        }

        .cats-table th {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(14px);
            text-align: left;
            padding: 10px 12px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #091526;
            font-weight: 800;
            border-bottom: 1.5px solid rgba(255, 255, 255, 0.85);
            position: sticky;
            top: 0;
            z-index: 5;
        }

        .cats-table td {
            padding: 10px 12px;
            font-size: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.45);
            vertical-align: middle;
        }

        .cats-table tr.student-row-clickable {
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .cats-table tr.student-row-clickable:hover {
            background-color: rgba(255, 255, 255, 0.55);
        }

        .cats-table tr.hidden-row { display: none; }

        .error, .success {
            padding: 10px 14px;
            border-radius: 0.75rem;
            margin-bottom: 12px;
            font-size: 12px;
            font-weight: 700;
            display: none;
            backdrop-filter: blur(12px);
        }

        .error { background: rgba(254, 226, 226, 0.85); color: #991b1b; border: 1px solid #fca5a5; }
        .success { background: rgba(209, 250, 229, 0.85); color: #065f46; border: 1px solid #6ee7b7; }

        .dash-table th {
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(14px);
            text-align: center;
            padding: 9px 6px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #091526;
            font-weight: 800;
            border-bottom: 1.5px solid rgba(255, 255, 255, 0.85);
            position: sticky;
            top: 0;
            z-index: 5;
            white-space: nowrap;
        }

        .dash-table td {
            text-align: center;
            padding: 7px 5px;
            font-size: 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.45);
            vertical-align: middle;
        }

        .dash-table .student-cell { text-align: left; font-weight: 700; color: #091526; }
        .dash-table .mark-cell { font-weight: 800; }
        .mark-cell.pass { color: #047857; }
        .mark-cell.fail { color: #be123c; }
        .mark-cell.null { color: #64748b; }
        .dash-table .total-cell { font-weight: 900; color: #091526; background: rgba(255, 255, 255, 0.42); }
        .dash-table .percent-cell { font-weight: 800; color: #0369a1; }

        .dash-filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; margin-bottom: 16px; }
        .dash-filters .filter-group { display: flex; flex-direction: column; gap: 3px; flex: 1 1 160px; }
        .dash-filters .filter-group label { font-size: 10px; font-weight: 800; text-transform: uppercase; color: #0f294a; }
        .dash-filters select, .dash-filters input {
            padding: 7px 10px;
            border: 1px solid rgba(255, 255, 255, 0.85);
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
            background: rgba(255, 255, 255, 0.55);
            backdrop-filter: blur(12px);
            color: #091526;
            transition: all 0.2s ease;
        }
        .dash-filters select:focus, .dash-filters input:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.9);
            border-color: #ffffff;
        }

        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.62); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.3); }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.92); }

        .fade-in { animation: fadeIn 0.25s ease-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.97); }
            to { opacity: 1; transform: scale(1); }
        }

        .slide-up { animation: slideUp 0.25s ease-out; }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .spinner { animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        @media (max-width: 768px) {
            body { height: 100vh; min-height: 0; padding-bottom: 58px; overflow: hidden; }
            .arctic-shell { border-radius: 1.35rem; }
            .main-wrapper-container {
                height: calc(100vh - 58px);
                min-height: 0;
                padding: 0.4rem !important;
            }
            .cat-management-shell { height: 100%; min-height: 0 !important; }
            .cat-management-content { height: 100%; min-height: 0; }
            .cat-management-panel { min-height: 0 !important; padding: 0.65rem !important; }
            #catsCardGrid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.5rem; }
            .payno-sidebar {
                position: fixed;
                inset-y: 0;
                left: 0;
                z-index: 50;
                width: 220px;
                border-radius: 0 1.25rem 1.25rem 0;
                transform: translateX(-100%);
                transition: transform 0.3s ease-in-out;
            }
            .payno-sidebar.open { transform: translateX(0); }
            .sidebar-overlay {
                position: fixed;
                inset: 0;
                background: rgba(9, 21, 38, 0.4);
                z-index: 40;
                backdrop-filter: blur(6px);
                display: none;
            }
            .sidebar-overlay.open { display: block; }

            .mobile-bottom-nav {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                height: 58px;
                background: linear-gradient(135deg, rgba(255, 255, 255, 0.72) 0%, rgba(224, 242, 254, 0.56) 100%);
                backdrop-filter: blur(28px) saturate(160%);
                -webkit-backdrop-filter: blur(28px) saturate(160%);
                border-top: 1.5px solid rgba(255, 255, 255, 0.88);
                box-shadow: 0 -8px 24px rgba(12, 34, 62, 0.16);
                display: flex;
                align-items: center;
                justify-content: space-around;
                z-index: 30;
                padding: 0 10px;
            }

            .modal-content { max-height: 94vh; border-radius: 1.5rem 1.5rem 0 0; margin-top: auto; }
            .modal { padding: 0; align-items: flex-end; }
            .dash-filters { flex-direction: column; gap: 8px; }
            .dash-table { font-size: 10px; }
            .dash-table th, .dash-table td { padding: 5px 3px; }
        }

        @keyframes toastSlideUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body>

    <div id="sidebarOverlay" class="sidebar-overlay" onclick="toggleSidebar()"></div>

    <div class="w-full max-w-[1540px] p-2.5 md:p-5 min-h-screen flex items-center justify-center mx-auto main-wrapper-container relative z-10">
        <div class="cat-management-shell w-full min-h-[88vh] arctic-shell p-3.5 md:p-5 flex flex-col md:flex-row gap-4 relative overflow-hidden">

            <!-- SIDEBAR -->
            <aside id="sidebar" class="payno-sidebar fixed md:relative inset-y-0 left-0 z-50 w-56 md:w-[68px] rounded-2xl flex flex-col items-center justify-between py-5 shrink-0 -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out">
                <div class="flex flex-col items-center gap-5 w-full">
                    <div class="w-11 h-11 bg-white/85 backdrop-blur-md rounded-2xl flex items-center justify-center text-sky-900 text-lg font-bold shadow-lg shadow-sky-900/15 border border-white">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <nav class="flex flex-col items-center gap-2.5 w-full px-2">
                        <a href="teacher_dashboard.php" class="nav-icon-btn" title="Dashboard"><i class="fa-solid fa-house text-sm"></i></a>
                        <a href="asses.php" class="nav-icon-btn" title="Assessments"><i class="fa-solid fa-file-lines text-sm"></i></a>
                        <a href="teacher_marks_class.php" class="nav-icon-btn active" title="CAT & Marks"><i class="fa-solid fa-pen-to-square text-sm"></i></a>
                        <a href="attendance.php" class="nav-icon-btn" title="Attendance"><i class="fa-solid fa-clipboard-user text-sm"></i></a>
                        <a href="test.php" class="nav-icon-btn" title="Reports"><i class="fa-solid fa-chart-simple text-sm"></i></a>
                        <a href="myclass.php" class="nav-icon-btn" title="Students"><i class="fa-solid fa-user-graduate text-sm"></i></a>
                        <a href="view_all_marks.php" class="nav-icon-btn" title="All Marks"><i class="fa-solid fa-table text-sm"></i></a>
                        <a href="computer_manager.php" class="nav-icon-btn" title="Permissions"><i class="fa-solid fa-user-shield text-sm"></i></a>
                        <a href="Teacher transactions.php" class="nav-icon-btn" title="Financial"><i class="fa-solid fa-coins text-sm"></i></a>
                    </nav>
                </div>
                <div class="flex flex-col items-center gap-2.5 w-full px-2">
                    <button class="nav-icon-btn" title="Settings" onclick="showToast('Settings feature coming soon!', 'bg-sky-900')"><i class="fa-solid fa-gear text-sm"></i></button>
                    <a href="teacher_logout.php" class="nav-icon-btn text-rose-600 hover:text-rose-700 hover:bg-rose-100/85" title="Logout"><i class="fa-solid fa-right-from-bracket text-sm"></i></a>
                </div>
            </aside>

            <!-- MAIN CONTENT -->
            <div class="cat-management-content flex-1 flex flex-col min-w-0 gap-3.5 pr-0 md:pr-1">

                <!-- HEADER -->
                <header class="flex flex-wrap justify-between items-center gap-2.5 shrink-0 px-0.5">
                    <div class="flex items-center gap-2.5 flex-1 min-w-[180px]">
                        <button onclick="toggleSidebar()" class="md:hidden text-slate-900 p-2 rounded-xl bg-white/55 backdrop-blur-md shadow-sm border border-white/80">
                            <i class="fa-solid fa-bars text-xs"></i>
                        </button>
                        <div>
                            <h1 class="arctic-heading text-lg md:text-2xl font-bold text-white tracking-wider uppercase drop-shadow-[0_2px_10px_rgba(12,38,72,0.28)] leading-tight">
                                📝 CAT MANAGEMENT
                            </h1>
                            <p class="text-[11px] font-semibold text-slate-900/90 hidden sm:block" id="headerSubtitle">Select academic year to browse terms, classes, subjects and CAT assessments</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button id="toggleViewBtn" class="btn-outline text-xs py-1.5 px-3" onclick="toggleView()">
                            <i class="fa-solid fa-chart-pie text-xs text-sky-800"></i> <span id="toggleViewLabel">Dashboard</span>
                        </button>
                        <button onclick="openCreateCatModal()" class="btn-primary text-xs py-1.5 px-3.5" id="newCatBtn">
                            <i class="fa-solid fa-plus-circle text-xs text-sky-700"></i> <span class="hidden xs:inline">New CAT</span>
                        </button>
                        <button onclick="refreshData()" class="payno-card-subtle px-3 py-1.5 text-xs font-extrabold text-slate-900 hover:bg-white/75 flex items-center gap-1.5 transition">
                            <i class="fa-solid fa-rotate text-xs text-sky-800" id="refreshIcon"></i>
                            <span class="hidden sm:inline">Refresh</span>
                        </button>
                        <div class="flex items-center gap-2 pl-1">
                            <img src="<?= $teacherImage ?>" alt="Profile" class="w-9 h-9 rounded-full object-cover ring-2 ring-white/90 shadow-lg shadow-sky-950/20">
                            <div class="hidden md:block">
                                <span class="block text-xs font-extrabold text-slate-950 leading-none"><?= $teacher_name ?></span>
                                <span class="block text-[10px] font-bold text-slate-800 mt-0.5" id="termDisplay"><?= htmlspecialchars($activeYear) . ' | ' . htmlspecialchars($activeTerm) ?></span>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- MAIN CONTENT AREA -->
                <div class="cat-management-panel payno-card p-3.5 sm:p-5 flex-1 flex flex-col min-h-[440px]">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-3.5 pb-2.5 border-b border-white/60 shrink-0">
                        <div>
                            <!-- Dynamic Breadcrumbs supporting Year -> Term -> Class -> Subject -->
                            <div id="breadcrumbs" class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold text-slate-800">
                                <span class="text-sky-950 font-extrabold cursor-pointer hover:underline" onclick="renderYearsView()">📅 Academic Years</span>
                                <span id="crumbYear" class="hidden"><i class="fa-solid fa-chevron-right text-[9px] text-slate-600"></i> <span id="crumbYearText" class="text-sky-950 font-extrabold cursor-pointer hover:underline"></span></span>
                                <span id="crumbTerm" class="hidden"><i class="fa-solid fa-chevron-right text-[9px] text-slate-600"></i> <span id="crumbTermText" class="text-sky-950 font-extrabold cursor-pointer hover:underline"></span></span>
                                <span id="crumbClass" class="hidden"><i class="fa-solid fa-chevron-right text-[9px] text-slate-600"></i> <span id="crumbClassText" class="text-sky-950 font-extrabold cursor-pointer hover:underline"></span></span>
                                <span id="crumbSubject" class="hidden"><i class="fa-solid fa-chevron-right text-[9px] text-slate-600"></i> <span id="crumbSubjectText" class="text-slate-950 font-extrabold"></span></span>
                            </div>
                            <h2 class="arctic-heading text-sm font-bold text-slate-950 uppercase tracking-wider mt-1" id="viewTitle">Academic Years</h2>
                        </div>
                        <span class="text-[10px] font-extrabold text-sky-950 bg-white/75 backdrop-blur-md border border-white px-3 py-1 rounded-full shadow-sm" id="catCount">Loading...</span>
                    </div>

                    <!-- CAT MANAGEMENT VIEW -->
                    <div id="catManagementView" class="flex-1 flex flex-col">
                        <div id="catsCardGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 overflow-y-auto pr-0.5 flex-1 content-start">
                            <p style="text-align: center; color: #0f294a; grid-column: 1/-1; padding: 24px 0;" class="text-xs font-bold">
                                <i class="fa-solid fa-spinner spinner mr-1 text-sky-800"></i> Loading...
                            </p>
                        </div>
                    </div>

                    <!-- DASHBOARD VIEW -->
                    <div id="dashboardView" style="display:none;" class="flex-1 flex flex-col">
                        <div class="dash-filters">
                            <div class="filter-group">
                                <label for="dashClass">Class</label>
                                <select id="dashClass">
                                    <option value="">Select Class</option>
                                    <?php foreach ($classes as $cls): ?>
                                        <option value="<?= $cls['class_id'] ?>"><?= htmlspecialchars($cls['class_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="dashSubject">Subject</label>
                                <select id="dashSubject">
                                    <option value="">Select Subject</option>
                                    <?php foreach ($subjects as $sub): ?>
                                        <option value="<?= $sub['subject_id'] ?>"><?= htmlspecialchars($sub['subject_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="dashYear">Year</label>
                                <select id="dashYear">
                                    <option value="">Select Year</option>
                                    <?php foreach ($years as $y): ?>
                                        <option value="<?= $y['year'] ?>" <?= $y['active'] ? 'selected' : '' ?>><?= $y['year'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="dashTerm">Term</label>
                                <select id="dashTerm">
                                    <option value="">Select Term</option>
                                    <option value="Term 1">Term 1</option>
                                    <option value="Term 2">Term 2</option>
                                    <option value="Term 3">Term 3</option>
                                </select>
                            </div>
                            <button class="btn-primary text-xs py-2 px-4" onclick="loadDashboard()">
                                <i class="fa-solid fa-magnifying-glass text-sky-700"></i> Load
                            </button>
                        </div>

                        <div id="dashboardContent" class="flex-1 overflow-y-auto rounded-xl border border-white/60 bg-white/25 backdrop-blur-md p-2">
                            <div style="text-align: center; color: #1e293b; padding: 30px 0;">
                                <i class="fa-regular fa-chart-bar text-2xl mb-2 text-sky-800"></i>
                                <p class="text-xs font-bold">Select filters and click <strong>Load</strong> to view the marks dashboard.</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- MOBILE BOTTOM NAV -->
    <div class="mobile-bottom-nav md:hidden">
        <a href="teacher_dashboard.php" class="flex flex-col items-center gap-0.5 text-slate-900 hover:text-sky-800">
            <i class="fa-solid fa-house text-sm"></i>
            <span class="text-[9px] font-extrabold">Home</span>
        </a>
        <a href="teacher_dashboard.php?view=subjects" class="flex flex-col items-center gap-0.5 text-slate-900 hover:text-sky-800">
            <i class="fa-solid fa-book-open text-sm"></i>
            <span class="text-[9px] font-extrabold">Subjects</span>
        </a>
        <button onclick="openCreateCatModal()" class="flex flex-col items-center gap-0.5 text-sky-900">
            <i class="fa-solid fa-circle-plus text-lg"></i>
            <span class="text-[9px] font-extrabold">New CAT</span>
        </button>
        <a href="teacher_dashboard.php?view=students" class="flex flex-col items-center gap-0.5 text-slate-900 hover:text-sky-800">
            <i class="fa-solid fa-user-group text-sm"></i>
            <span class="text-[9px] font-extrabold">Students</span>
        </a>
        <a href="attendance.php" class="flex flex-col items-center gap-0.5 text-slate-900 hover:text-sky-800">
            <i class="fa-solid fa-clipboard-user text-sm"></i>
            <span class="text-[9px] font-extrabold">Attendance</span>
        </a>
    </div>

    <!-- CREATE CAT MODAL -->
    <div id="createCatModal" class="modal">
        <div class="modal-content fade-in max-w-md">
            <div class="modal-header">
                <h3 class="arctic-heading flex items-center gap-1.5 text-xs sm:text-sm font-bold text-slate-950 uppercase">
                    <i class="fa-solid fa-plus-circle text-sky-800"></i> Create New CAT Assessment
                </h3>
                <span class="close-btn" onclick="closeCreateCatModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="errorBox" class="error"></div>
                <div id="successBox" class="success"></div>

                <div class="payno-card-subtle p-3 mb-3">
                    <div class="flex justify-between text-xs">
                        <span class="font-bold text-slate-800">📅 Academic Year:</span>
                        <span class="font-extrabold text-slate-950" id="infoYear"><?= $activeYear ?></span>
                    </div>
                    <div class="flex justify-between text-xs mt-1">
                        <span class="font-bold text-slate-800">📆 Current Term:</span>
                        <span class="font-extrabold text-slate-950" id="infoTerm"><?= htmlspecialchars($activeTerm) ?></span>
                    </div>
                </div>

                <form id="catForm" class="space-y-3">
                    <div>
                        <label class="text-[11px] font-extrabold text-slate-900 block mb-1">📝 CAT Name *</label>
                        <input type="text" id="categoryName" placeholder="e.g. CAT 1, Quiz 2" maxlength="100" required
                        class="w-full bg-white/65 backdrop-blur-md border border-white/85 rounded-xl px-3 py-2 text-xs font-bold text-slate-950 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white/90 transition">
                    </div>

                    <div>
                        <label class="text-[11px] font-extrabold text-slate-900 block mb-1">📊 Total Marks *</label>
                        <input type="number" id="totalMarks" placeholder="e.g. 20" min="1" step="0.01" required
                        class="w-full bg-white/65 backdrop-blur-md border border-white/85 rounded-xl px-3 py-2 text-xs font-bold text-slate-950 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white/90 transition">
                    </div>

                    <div>
                        <label class="text-[11px] font-extrabold text-slate-900 block mb-1">🏫 Class *</label>
                        <select id="classSelect" required
                        class="w-full bg-white/65 backdrop-blur-md border border-white/85 rounded-xl px-3 py-2 text-xs font-bold text-slate-950 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white/90 transition">
                        <option value="">Loading classes...</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-[11px] font-extrabold text-slate-900 block mb-1">📖 Subject *</label>
                        <select id="subjectSelect" required
                        class="w-full bg-white/65 backdrop-blur-md border border-white/85 rounded-xl px-3 py-2 text-xs font-bold text-slate-950 focus:outline-none focus:ring-2 focus:ring-sky-400 focus:bg-white/90 transition">
                        <option value="">Loading subjects...</option>
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-2.5 border-t border-white/65">
                        <button type="button" class="btn-secondary text-xs" onclick="closeCreateCatModal()">Cancel</button>
                        <button type="submit" class="btn-primary text-xs" id="createButton">
                            <i class="fa-solid fa-plus text-xs text-sky-700"></i> Create CAT
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- STUDENTS AND MARKS MODAL -->
    <div id="studentsModal" class="modal">
        <div class="modal-content fade-in">
            <div class="modal-header">
                <h3 id="modalTitle" class="text-xs sm:text-sm font-extrabold text-slate-950 truncate pr-2">Class Students &amp; Marks</h3>
                <span class="close-btn" onclick="closeStudentsModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="modalLoading" style="text-align: center; padding: 30px 10px; color: #0f294a;">
                    <i class="fa-solid fa-spinner spinner text-xl text-sky-800"></i>
                    <p class="text-xs font-bold mt-2">Loading students and marks...</p>
                </div>
                <div id="modalError" class="error" style="display:none;"></div>

                <div id="studentsTableContainer" style="display:none;">
                    <div class="search-container">
                        <i class="fa-solid fa-magnifying-glass search-icon"></i>
                        <input type="text" id="studentSearchInput" placeholder="Filter by student name or reg number..." onkeyup="filterStudents()">
                        <i class="fa-solid fa-xmark clear-search" id="clearSearchBtn" onclick="clearSearch()"></i>
                    </div>
                    <div class="text-[10px] font-bold text-slate-800 mb-2 text-right" id="searchStats">Showing all students</div>

                    <form id="saveMarksForm">
                        <input type="hidden" id="currentCatName">
                        <input type="hidden" id="currentMaxMarks">
                        <input type="hidden" id="currentClassId">
                        <input type="hidden" id="currentSubjectId">
                        <input type="hidden" id="currentYear">
                        <input type="hidden" id="currentTerm">
                        <div class="overflow-x-auto max-h-[380px] overflow-y-auto border border-white/75 rounded-xl bg-white/25 backdrop-blur-md">
                            <table class="cats-table">
                                <thead>
                                    <tr>
                                        <th style="width: 60px; text-align: center;">Photo</th>
                                        <th>Student Details</th>
                                        <th class="hidden sm:table-cell">Reg Number</th>
                                        <th style="width: 100px; text-align: center;">Marks</th>
                                    </tr>
                                </thead>
                                <tbody id="studentsTableBody"></tbody>
                            </table>
                        </div>
                        <div id="noResultsMessage" class="text-center py-6 text-slate-800 font-bold text-xs" style="display:none;">
                            <i class="fa-regular fa-user text-lg mb-1 block"></i>
                            <p>No students match your search filter</p>
                        </div>
                        <div class="flex flex-wrap justify-end gap-2 mt-3 pt-3 border-t border-white/65">
                            <button type="button" class="btn-secondary text-xs" onclick="closeStudentsModal()">
                                <i class="fa-solid fa-xmark text-xs"></i> Cancel
                            </button>
                            <button type="submit" class="btn-success text-xs" id="saveMarksBtn">
                                <i class="fa-solid fa-floppy-disk text-xs"></i> Save Marks
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- STUDENT PROFILE PREVIEW MODAL -->
    <div id="studentProfileModal" class="modal">
        <div class="modal-content fade-in max-w-sm">
            <div class="modal-header">
                <h3 class="arctic-heading text-xs sm:text-sm font-bold text-slate-950 uppercase flex items-center gap-1.5">
                    <i class="fa-solid fa-user-graduate text-sky-800"></i> Student Profile
                </h3>
                <span class="close-btn" onclick="closeStudentProfileModal()">&times;</span>
            </div>
            <div class="modal-body text-center py-4">
                <img id="profileModalImg" src="" alt="Student Image" class="w-24 h-24 rounded-full object-cover mx-auto ring-4 ring-white/90 shadow-lg mb-3">
                <h4 id="profileModalName" class="text-sm font-extrabold text-slate-950"></h4>
                <p id="profileModalReg" class="text-xs font-mono font-bold text-slate-800 mt-1"></p>
                <p id="profileModalUser" class="text-xs font-semibold text-slate-700 mt-0.5"></p>
                <div class="mt-4 pt-3 border-t border-white/65 flex justify-center">
                    <button type="button" class="btn-secondary text-xs" onclick="closeStudentProfileModal()">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- DELETE CAT MODAL -->
    <div id="deleteCatModal" class="modal">
        <div class="modal-content fade-in max-w-sm">
            <div class="modal-header">
                <h3 class="arctic-heading flex items-center gap-1.5 text-xs sm:text-sm font-bold text-rose-700 uppercase">
                    <i class="fa-solid fa-triangle-exclamation"></i> Delete Assessment
                </h3>
                <span class="close-btn" onclick="closeDeleteModal()">&times;</span>
            </div>
            <div class="modal-body">
                <p class="text-xs font-bold text-slate-900 mb-3 leading-relaxed">
                    Enter your password to verify deleting <span id="deleteTargetCatName" class="font-black text-slate-950"></span>.
                </p>
                <div class="mb-3">
                    <label class="text-[10px] font-extrabold text-slate-900 uppercase block mb-1">Teacher Account Password</label>
                    <input type="password" id="confirmTeacherPassword" placeholder="Enter password..."
                    class="w-full bg-white/65 backdrop-blur-md border border-white/85 rounded-xl px-3 py-2 text-xs font-bold text-slate-950 focus:outline-none focus:ring-2 focus:ring-rose-400">
                    <input type="hidden" id="deleteTargetCatId">
                    <input type="hidden" id="deleteTargetYear">
                    <input type="hidden" id="deleteTargetTerm">
                    <input type="hidden" id="deleteTargetClass">
                    <input type="hidden" id="deleteTargetSubject">
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-white/65">
                    <button type="button" class="btn-secondary text-xs" onclick="closeDeleteModal()">Cancel</button>
                    <button type="button" class="btn-danger text-xs" id="confirmDeleteBtn" onclick="executeDeleteCat()">
                        <i class="fa-solid fa-trash text-xs"></i> Confirm Delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="toastNotification" class="hidden fixed bottom-16 md:bottom-4 right-4 z-50 px-4 py-2.5 rounded-xl shadow-2xl text-white text-xs font-bold flex items-center gap-2 backdrop-blur-2xl border border-white/55 transition-all"></div>

    <!-- Floating Chat Widget Container (Arctic Liquid Glass 2.0) -->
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

    <!-- EMBEDDED DATA -->
    <script>
        const embeddedData = {
            classes: <?= json_encode($classes) ?>,
            subjects: <?= json_encode($subjects) ?>,
            years: <?= json_encode($years) ?>,
            cats: <?= json_encode($cats) ?>,
            activeYear: <?= json_encode($activeYear) ?>,
            hasAssignments: <?= json_encode($hasAssignments) ?>
        };
    </script>

    <script>
        const $ = id => document.getElementById(id);

        const API = {
            ASSIGNMENT: "api/teacher_assignments_api.php",
            CAT_MANAGER: "api/cat_manager_api.php"
        };

        let assignments = {
            classes: embeddedData.classes || [],
            subjects: embeddedData.subjects || [],
            years: embeddedData.years || []
        };
        let rawCatsData = embeddedData.cats || [];
        let currentView = 'years';
        
        let selectedYear = null;
        let selectedTerm = null;
        let selectedClassId = null;
        let selectedSubjectId = null;
        
        let activeYearId = embeddedData.activeYear || null;
        let hasAssignments = embeddedData.hasAssignments || false;
        let isDashboardMode = false;

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
        }

        function showToast(msg, bgClass = 'bg-sky-900') {
            const toast = document.getElementById('toastNotification');
            if (!toast) return;
            toast.className = `fixed bottom-16 md:bottom-4 right-4 z-50 px-4 py-2.5 rounded-xl shadow-2xl text-white text-xs font-bold flex items-center gap-2 backdrop-blur-2xl border border-white/55 transition-all ${bgClass}`;
            toast.textContent = msg;
            toast.classList.remove('hidden');
            clearTimeout(toast._timeout);
            toast._timeout = setTimeout(() => toast.classList.add('hidden'), 4000);
        }

        function openCreateCatModal() {
            if (isDashboardMode) toggleView();
            clearMessages();
            $("createCatModal").style.display = "flex";
            loadClassesDropdown();
            loadSubjectsDropdown();
        }

        function closeCreateCatModal() {
            $("createCatModal").style.display = "none";
            $("categoryName").value = "";
            $("totalMarks").value = "";
            $("classSelect").value = "";
            $("subjectSelect").value = "";
            clearMessages();
        }

        function closeDeleteModal() {
            $("deleteCatModal").style.display = "none";
            $("confirmTeacherPassword").value = "";
            $("deleteTargetCatId").value = "";
        }

        function closeStudentsModal() {
            $("studentsModal").style.display = "none";
            const searchInput = document.getElementById('studentSearchInput');
            if (searchInput) searchInput.value = '';
            document.getElementById('clearSearchBtn')?.classList.remove('visible');
        }

        function openStudentProfile(name, photo, reg, username) {
            $("profileModalName").textContent = name;
            $("profileModalImg").src = photo;
            $("profileModalImg").onerror = function() {
                this.src = `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=0ea5e9&color=ffffff&size=96`;
            };
            $("profileModalReg").textContent = reg ? `Reg No: ${reg}` : '';
            $("profileModalUser").textContent = username ? `@${username}` : '';
            $("studentProfileModal").style.display = "flex";
        }

        function closeStudentProfileModal() {
            $("studentProfileModal").style.display = "none";
        }

        function showError(message) {
            const box = $("errorBox");
            if (box) {
                box.textContent = "❌ " + message;
                box.style.display = "block";
            }
            const successBox = $("successBox");
            if (successBox) successBox.style.display = "none";
        }

        function showSuccess(message) {
            const box = $("successBox");
            if (box) {
                box.textContent = "✅ " + message;
                box.style.display = "block";
            }
            const errorBox = $("errorBox");
            if (errorBox) errorBox.style.display = "none";
        }

        function clearMessages() {
            const errorBox = $("errorBox");
            if (errorBox) errorBox.style.display = "none";
            const successBox = $("successBox");
            if (successBox) successBox.style.display = "none";
        }

        function getYearName(yearId) {
            if (!assignments.years) return yearId;
            const found = assignments.years.find(y => String(y.id) === String(yearId));
            return found ? found.year : yearId;
        }

        function getClassName(classId) {
            if (!assignments.classes) return `Class ${classId}`;
            const found = assignments.classes.find(c => String(c.class_id ?? c.id) === String(classId));
            return found ? (found.class_name ?? found.name) : `Class ${classId}`;
        }

        function getSubjectName(subjectId) {
            if (!assignments.subjects) return `Subject ${subjectId}`;
            const found = assignments.subjects.find(s => String(s.subject_id ?? s.id) === String(subjectId));
            return found ? (found.subject_name ?? found.name) : `Subject ${subjectId}`;
        }

        function toggleView() {
            isDashboardMode = !isDashboardMode;
            const btn = document.getElementById('toggleViewBtn');
            const label = document.getElementById('toggleViewLabel');
            const catView = document.getElementById('catManagementView');
            const dashView = document.getElementById('dashboardView');
            const newCatBtn = document.getElementById('newCatBtn');
            const breadcrumbs = document.getElementById('breadcrumbs');
            const viewTitle = document.getElementById('viewTitle');
            const catCount = document.getElementById('catCount');

            if (isDashboardMode) {
                label.textContent = 'CAT Management';
                btn.classList.add('active');
                catView.style.display = 'none';
                dashView.style.display = 'flex';
                newCatBtn.style.display = 'none';
                breadcrumbs.style.display = 'none';
                viewTitle.textContent = '📊 Marks Dashboard';
                catCount.textContent = 'Dashboard';
                document.getElementById('headerSubtitle').textContent = 'View all marks across CATs for a class and subject';
                loadDashboard();
            } else {
                label.textContent = 'Dashboard';
                btn.classList.remove('active');
                catView.style.display = 'flex';
                dashView.style.display = 'none';
                newCatBtn.style.display = 'inline-flex';
                breadcrumbs.style.display = 'flex';
                renderCurrentView();
                document.getElementById('headerSubtitle').textContent = 'Select academic year to browse terms, classes, subjects and CAT assessments';
            }
        }

        function renderCurrentView() {
            switch (currentView) {
                case 'years': renderYearsView(); break;
                case 'terms': if (selectedYear) renderTermsView(selectedYear); else renderYearsView(); break;
                case 'classes': if (selectedYear && selectedTerm) renderClassesView(selectedYear, selectedTerm); else renderYearsView(); break;
                case 'subjects': if (selectedYear && selectedTerm && selectedClassId) renderSubjectsView(selectedYear, selectedTerm, selectedClassId); else renderYearsView(); break;
                case 'cats': if (selectedYear && selectedTerm && selectedClassId && selectedSubjectId) renderCatsView(selectedYear, selectedTerm, selectedClassId, selectedSubjectId); else renderYearsView(); break;
                default: renderYearsView();
            }
        }

        function promptDeleteCat(e, catData) {
            e.stopPropagation();
            $("deleteTargetCatId").value = catData.id;
            $("deleteTargetCatName").textContent = `"${catData.name}"`;
            $("deleteTargetYear").value = catData.year;
            $("deleteTargetTerm").value = catData.term;
            $("deleteTargetClass").value = catData.class_id;
            $("deleteTargetSubject").value = catData.subject_id;
            $("deleteCatModal").style.display = "flex";
            $("confirmTeacherPassword").value = "";
            $("confirmTeacherPassword").focus();
        }

        async function executeDeleteCat() {
            const catId = $("deleteTargetCatId").value;
            const password = $("confirmTeacherPassword").value;

            if (!password) {
                showToast("⚠️ Password required for verification!", "bg-rose-600");
                return;
            }

            const btn = $("confirmDeleteBtn");
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner spinner"></i> Deleting...';

            try {
                const res = await fetch(API.CAT_MANAGER, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        action: 'delete_cat',
                        cat_id: catId,
                        password: password,
                        year: $("deleteTargetYear").value,
                        term: $("deleteTargetTerm").value,
                        class_id: $("deleteTargetClass").value,
                        subject_id: $("deleteTargetSubject").value
                    })
                });

                if (!res.ok) throw new Error('Network error');
                const data = await res.json();
                if (!data.success) throw new Error(data.message || "Delete failed");

                showToast("✅ CAT deleted successfully!", "bg-emerald-600");
                closeDeleteModal();
                await refreshData();
            } catch (err) {
                showToast("❌ " + err.message, "bg-rose-600");
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-trash text-xs"></i> Confirm Delete';
            }
        }

        // 1. STAGE: YEARS
        function renderYearsView() {
            currentView = 'years';
            selectedYear = null;
            selectedTerm = null;
            selectedClassId = null;
            selectedSubjectId = null;

            $("crumbYear").classList.add("hidden");
            $("crumbTerm").classList.add("hidden");
            $("crumbClass").classList.add("hidden");
            $("crumbSubject").classList.add("hidden");
            $("viewTitle").textContent = "Academic Years";

            const grid = $("catsCardGrid");
            const years = assignments.years || [];
            $("catCount").textContent = `${years.length} Years`;

            if (years.length === 0) {
                grid.innerHTML = `
                    <div class="col-span-full text-center py-6">
                        <i class="fa-regular fa-calendar text-3xl text-slate-700 mb-1"></i>
                        <p class="text-xs font-bold text-slate-800">No academic years found.</p>
                    </div>`;
                return;
            }

            grid.innerHTML = "";
            years.forEach(year => {
                const id = year.id;
                const name = year.year;
                const isActive = year.active === true;

                const card = document.createElement("div");
                card.className = `cat-card slide-up flex items-center justify-between ${isActive ? 'border-white bg-white/48' : 'border-white/45 opacity-60'}`;
                card.onclick = () => {
                    if (isActive) {
                        renderTermsView(id);
                    } else {
                        showToast('⛔ This academic year is not active.', 'bg-rose-600');
                    }
                };

                const catsInYear = rawCatsData.filter(c => String(c.year) === String(id));

                card.innerHTML = `
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl ${isActive ? 'bg-white/85 text-sky-900 border border-white shadow-sm' : 'bg-white/35 text-slate-700 border border-white/50'} flex items-center justify-center font-bold text-xs shrink-0">
                            <i class="fa-solid fa-calendar"></i>
                        </div>
                        <div>
                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-950 leading-tight">${name} ${isActive ? '⭐' : '🚫'}</h3>
                            <p class="text-[10px] text-slate-800 font-bold mt-0.5">
                                ${isActive ? '✅ ACTIVE YEAR' : '⛔ DEACTIVATED'} &nbsp;|&nbsp; ${catsInYear.length} CAT(s)
                            </p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-800"></i>
                `;
                grid.appendChild(card);
            });
        }

        // 2. STAGE: TERMS
        function renderTermsView(yearId) {
            currentView = 'terms';
            selectedYear = yearId;
            selectedTerm = null;
            selectedClassId = null;
            selectedSubjectId = null;

            const yearName = getYearName(yearId);

            $("crumbYearText").textContent = yearName;
            $("crumbYear").classList.remove("hidden");
            $("crumbYearText").onclick = () => renderYearsView();
            $("crumbTerm").classList.add("hidden");
            $("crumbClass").classList.add("hidden");
            $("crumbSubject").classList.add("hidden");
            $("viewTitle").textContent = `Terms in ${yearName}`;

            const grid = $("catsCardGrid");
            
            const currentYearObj = assignments.years.find(y => String(y.id) === String(yearId));
            let termList = [];
            if (currentYearObj && currentYearObj.terms) {
                termList = currentYearObj.terms;
            } else {
                termList = [
                    { name: "Term 1", active: true },
                    { name: "Term 2", active: false },
                    { name: "Term 3", active: false }
                ];
            }

            $("catCount").textContent = `${termList.length} Terms`;

            grid.innerHTML = "";
            termList.forEach(tObj => {
                const tName = typeof tObj === 'object' ? tObj.name : tObj;
                const isTermActive = typeof tObj === 'object' ? tObj.active : true;

                const catsInTerm = rawCatsData.filter(c => String(c.year) === String(yearId) && (c.term === tName || c.term.includes(tName)));

                const card = document.createElement("div");
                card.className = `cat-card slide-up flex items-center justify-between ${!isTermActive ? 'disabled-term' : ''}`;
                
                card.onclick = () => {
                    if (isTermActive) {
                        renderClassesView(yearId, tName);
                    } else {
                        showToast(`⛔ ${tName} is currently deactivated. Access is restricted.`, 'bg-amber-600');
                    }
                };

                card.innerHTML = `
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl ${isTermActive ? 'bg-white/80 text-sky-900 border border-white shadow-sm' : 'bg-white/30 text-slate-600 border border-white/50'} flex items-center justify-center font-bold text-xs shrink-0">
                            <i class="fa-solid fa-clock text-xs"></i>
                        </div>
                        <div>
                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-950 leading-tight">
                                ${tName} ${isTermActive ? '<span class="text-[9px] bg-emerald-100/85 text-emerald-950 border border-emerald-300 px-1.5 py-0.5 rounded-full ml-1">ACTIVE</span>' : '<span class="text-[9px] bg-white/60 text-slate-700 border border-white px-1.5 py-0.5 rounded-full ml-1">INACTIVE</span>'}
                            </h3>
                            <p class="text-[10px] text-slate-800 font-semibold mt-0.5">${catsInTerm.length} CAT(s) registered</p>
                        </div>
                    </div>
                    <i class="fa-solid ${isTermActive ? 'fa-chevron-right text-slate-800' : 'fa-lock text-slate-600'} text-[10px]"></i>
                `;
                grid.appendChild(card);
            });
        }

        // 3. STAGE: CLASSES
        function renderClassesView(yearId, termName) {
            if (!hasAssignments) {
                const grid = $("catsCardGrid");
                grid.innerHTML = `
                    <div class="col-span-full text-center py-6">
                        <i class="fa-solid fa-triangle-exclamation text-3xl text-amber-600 mb-2"></i>
                        <p class="text-sm font-extrabold text-slate-950">You are not assigned to any classes.</p>
                    </div>
                `;
                $("catCount").textContent = "0 Classes";
                return;
            }

            currentView = 'classes';
            selectedYear = yearId;
            selectedTerm = termName;
            selectedClassId = null;
            selectedSubjectId = null;

            const yearName = getYearName(yearId);

            $("crumbYearText").textContent = yearName;
            $("crumbYear").classList.remove("hidden");
            $("crumbYearText").onclick = () => renderYearsView();
            
            $("crumbTermText").textContent = termName;
            $("crumbTerm").classList.remove("hidden");
            $("crumbTermText").onclick = () => renderTermsView(yearId);

            $("crumbClass").classList.add("hidden");
            $("crumbSubject").classList.add("hidden");
            $("viewTitle").textContent = `Classes in ${termName} (${yearName})`;

            const grid = $("catsCardGrid");
            const classList = assignments.classes || [];

            $("catCount").textContent = `${classList.length} Assigned Classes`;

            grid.innerHTML = "";
            classList.forEach(cls => {
                const id = cls.class_id ?? cls.id;
                const name = cls.class_name ?? cls.name ?? "Class " + id;
                
                const catsInClass = rawCatsData.filter(c => 
                    String(c.year) === String(yearId) && 
                    (c.term === termName || c.term.includes(termName)) && 
                    String(c.class_id) === String(id)
                );

                const card = document.createElement("div");
                card.className = "cat-card slide-up flex items-center justify-between";
                card.onclick = () => renderSubjectsView(yearId, termName, id);

                card.innerHTML = `
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/80 text-emerald-800 border border-white shadow-sm flex items-center justify-center font-bold text-xs shrink-0">
                            <i class="fa-solid fa-chalkboard-user"></i>
                        </div>
                        <div>
                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-950 leading-tight">${name}</h3>
                            <p class="text-[10px] text-slate-800 font-semibold mt-0.5">${catsInClass.length} CAT(s)</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-800"></i>
                `;
                grid.appendChild(card);
            });
        }

        // 4. STAGE: SUBJECTS
        function renderSubjectsView(yearId, termName, classId) {
            currentView = 'subjects';
            selectedYear = yearId;
            selectedTerm = termName;
            selectedClassId = classId;
            selectedSubjectId = null;

            const yearName = getYearName(yearId);
            const className = getClassName(classId);

            $("crumbYearText").textContent = yearName;
            $("crumbYear").classList.remove("hidden");
            $("crumbTermText").textContent = termName;
            $("crumbTerm").classList.remove("hidden");
            $("crumbClassText").textContent = className;
            $("crumbClass").classList.remove("hidden");
            $("crumbClassText").onclick = () => renderClassesView(yearId, termName);
            $("crumbSubject").classList.add("hidden");
            
            $("viewTitle").textContent = `Subjects in ${className}`;

            const grid = $("catsCardGrid");
            const subjectList = assignments.subjects || [];

            $("catCount").textContent = `${subjectList.length} Subjects`;

            grid.innerHTML = "";
            subjectList.forEach(sbj => {
                const id = sbj.subject_id ?? sbj.id;
                const name = sbj.subject_name ?? sbj.name ?? "Subject " + id;
                
                const catsInSubject = rawCatsData.filter(c =>
                    String(c.year) === String(yearId) &&
                    (c.term === termName || c.term.includes(termName)) &&
                    String(c.class_id) === String(classId) &&
                    String(c.subject_id) === String(id)
                );

                const card = document.createElement("div");
                card.className = "cat-card slide-up flex items-center justify-between";
                card.onclick = () => renderCatsView(yearId, termName, classId, id);

                card.innerHTML = `
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-white/80 text-sky-900 border border-white shadow-sm flex items-center justify-center font-bold text-xs shrink-0">
                            <i class="fa-solid fa-book-open"></i>
                        </div>
                        <div>
                            <h3 class="text-xs sm:text-sm font-extrabold text-slate-950 leading-tight">${name}</h3>
                            <p class="text-[10px] text-slate-800 font-semibold mt-0.5">${catsInSubject.length} CAT(s)</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-800"></i>
                `;
                grid.appendChild(card);
            });
        }

        // 5. STAGE: CATS
        function renderCatsView(yearId, termName, classId, subjectId) {
            currentView = 'cats';
            selectedYear = yearId;
            selectedTerm = termName;
            selectedClassId = classId;
            selectedSubjectId = subjectId;

            const yearName = getYearName(yearId);
            const className = getClassName(classId);
            const subjectName = getSubjectName(subjectId);

            $("crumbYearText").textContent = yearName;
            $("crumbYear").classList.remove("hidden");
            $("crumbTermText").textContent = termName;
            $("crumbTerm").classList.remove("hidden");
            $("crumbClassText").textContent = className;
            $("crumbClass").classList.remove("hidden");
            $("crumbSubjectText").textContent = subjectName;
            $("crumbSubject").classList.remove("hidden");
            
            $("viewTitle").textContent = `${className} — ${subjectName} (${termName})`;

            const grid = $("catsCardGrid");
            
            const filteredCats = rawCatsData.filter(c =>
                String(c.year) === String(yearId) &&
                (c.term === termName || c.term.includes(termName)) &&
                String(c.class_id) === String(classId) &&
                String(c.subject_id) === String(subjectId)
            );

            $("catCount").textContent = `${filteredCats.length} CATs`;

            if (filteredCats.length === 0) {
                grid.innerHTML = `
                    <div class="col-span-full text-center py-6">
                        <i class="fa-regular fa-folder-open text-3xl text-slate-700 mb-1"></i>
                        <p class="text-xs font-bold text-slate-800">No CATs created yet for this ${termName}.</p>
                        <button onclick="openCreateCatModal()" class="btn-primary text-xs mt-2.5 py-1.5 px-3.5">
                            <i class="fa-solid fa-plus text-xs text-sky-700"></i> Create First CAT
                        </button>
                    </div>`;
                return;
            }

            grid.innerHTML = "";
            filteredCats.forEach(cat => {
                const maxMarks = parseFloat(cat.total_marks);
                const card = document.createElement("div");
                card.className = "cat-card slide-up flex flex-col justify-between";

                const catData = {
                    id: cat.id,
                    name: cat.name,
                    year: yearId,
                    term: cat.term,
                    class_id: classId,
                    subject_id: subjectId
                };

                card.onclick = () => fetchStudentsAndMarks(
                    cat.id,
                    cat.name,
                    maxMarks,
                    classId,
                    subjectId,
                    cat.term,
                    yearId
                );

                card.innerHTML = `
                    <div>
                        <div class="flex justify-between items-start gap-1 mb-1.5">
                            <span class="text-[9px] font-extrabold bg-white/80 text-sky-950 border border-white px-2 py-0.5 rounded-full uppercase tracking-wide">
                                ${className}
                            </span>
                            <span class="text-[11px] font-black text-emerald-950 bg-emerald-100/85 border border-white px-2.5 py-0.5 rounded-full shrink-0">
                                ${maxMarks.toFixed(0)} pts
                            </span>
                        </div>
                        <h3 class="text-xs sm:text-sm font-extrabold text-slate-950 leading-tight truncate mt-1">📝 ${cat.name}</h3>
                    </div>

                    <div class="text-[10px] text-slate-800 flex items-center justify-between mt-3 pt-2 border-t border-white/55">
                        <span class="font-bold text-slate-800 truncate"><i class="fa-regular fa-calendar-check mr-1 text-sky-800"></i> ${cat.term}</span>
                        <button onclick="promptDeleteCat(event, ${JSON.stringify(catData).replace(/"/g, '&quot;')})" class="btn-danger ml-1 shrink-0">
                            <i class="fa-solid fa-trash text-[9px]"></i> Delete
                        </button>
                    </div>
                `;
                grid.appendChild(card);
            });
        }

        function filterStudents() {
            const input = document.getElementById('studentSearchInput');
            const searchTerm = input.value.toLowerCase().trim();
            const rows = document.querySelectorAll('#studentsTableBody tr');
            const noResults = document.getElementById('noResultsMessage');
            const stats = document.getElementById('searchStats');
            const clearBtn = document.getElementById('clearSearchBtn');
            let visibleCount = 0;

            if (searchTerm.length > 0) clearBtn.classList.add('visible');
            else clearBtn.classList.remove('visible');

            rows.forEach(row => {
                const name = row.dataset.studentName?.toLowerCase() || '';
                const reg = row.dataset.studentReg?.toLowerCase() || '';
                const username = row.dataset.studentUsername?.toLowerCase() || '';

                const matches = searchTerm === '' || name.includes(searchTerm) || reg.includes(searchTerm) || username.includes(searchTerm);

                if (matches) {
                    row.classList.remove('hidden-row');
                    visibleCount++;
                } else {
                    row.classList.add('hidden-row');
                }
            });

            const totalStudents = rows.length;
            if (searchTerm === '') stats.textContent = `Showing all ${totalStudents} students`;
            else stats.textContent = `Found ${visibleCount} student${visibleCount !== 1 ? 's' : ''} matching "${searchTerm}"`;

            noResults.style.display = (visibleCount === 0 && searchTerm !== '') ? 'block' : 'none';
        }

        function clearSearch() {
            const input = document.getElementById('studentSearchInput');
            input.value = '';
            filterStudents();
            input.focus();
        }

        async function fetchStudentsAndMarks(catId, catName, maxMarks, classId, subjectId, term, year) {
            const modal = $("studentsModal");
            const modalTitle = $("modalTitle");
            const loading = $("modalLoading");
            const errorBox = $("modalError");
            const tableContainer = $("studentsTableContainer");
            const tbody = $("studentsTableBody");
            const searchInput = $("studentSearchInput");

            const className = getClassName(classId);

            $("currentCatName").value = catName;
            $("currentMaxMarks").value = maxMarks;
            $("currentClassId").value = classId;
            $("currentSubjectId").value = subjectId;
            $("currentYear").value = year;
            $("currentTerm").value = term;

            modalTitle.textContent = `📝 ${catName} (${className}) — Max: ${maxMarks} pts`;
            modal.style.display = "flex";
            loading.style.display = "block";
            errorBox.style.display = "none";
            tableContainer.style.display = "none";
            tbody.innerHTML = "";
            searchInput.value = "";
            document.getElementById('searchStats').textContent = 'Loading students...';
            document.getElementById('noResultsMessage').style.display = 'none';
            document.getElementById('clearSearchBtn').classList.remove('visible');

            try {
                const response = await fetch(API.CAT_MANAGER +
                    '?action=get_students_marks&class_id=' + classId + '&subject_id=' + subjectId + '&cat_name=' + encodeURIComponent(catName) +
                    '&year=' + encodeURIComponent(year) + '&term=' + encodeURIComponent(term), {
                        credentials: "include",
                        cache: "no-store"
                    });

                if (!response.ok) throw new Error('Network error');
                const data = await response.json();

                if (!data.success) throw new Error(data.message || "Could not retrieve data.");

                if (!data.students || data.students.length === 0) {
                    loading.style.display = "none";
                    errorBox.textContent = `No students found for ${className}.`;
                    errorBox.style.display = "block";
                    return;
                }

                data.students.forEach((student) => {
                    const row = document.createElement("tr");
                    row.className = "student-row-clickable";
                    
                    let photoUrl = student.profile_image || student.photo_url || student.photo || '';
                    if (photoUrl) {
                        let cleanPhoto = photoUrl.replace(/^(\.\.\/)+/, '').replace(/^\/+/, '');
                        if (cleanPhoto.startsWith('nyacyina/admin/')) {
                            photoUrl = '/' + cleanPhoto;
                        } else if (cleanPhoto.startsWith('admin/')) {
                            photoUrl = '/nyacyina/' + cleanPhoto;
                        } else if (!cleanPhoto.startsWith('http')) {
                            photoUrl = '/nyacyina/admin/' + cleanPhoto;
                        }
                    } else {
                        photoUrl = `https://ui-avatars.com/api/?name=${encodeURIComponent(student.full_name)}&background=0ea5e9&color=ffffff&size=40`;
                    }

                    const currentMark = student.marks !== null && student.marks !== undefined ? student.marks : "";

                    row.dataset.studentName = student.full_name;
                    row.dataset.studentReg = student.reg_number;
                    row.dataset.studentUsername = student.username || '';

                    const safeName = student.full_name.replace(/'/g, "\\'");
                    const safeReg = (student.reg_number || '').replace(/'/g, "\\'");
                    const safeUser = (student.username || '').replace(/'/g, "\\'");

                    row.innerHTML = `
                        <td style="text-align: center;">
                            <img src="${photoUrl}" alt="${student.full_name}" class="student-photo mx-auto" 
                                onclick="openStudentProfile('${safeName}', '${photoUrl}', '${safeReg}', '${safeUser}')"
                                onerror="this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(student.full_name)}&background=0ea5e9&color=ffffff&size=40'">
                        </td>
                        <td onclick="openStudentProfile('${safeName}', '${photoUrl}', '${safeReg}', '${safeUser}')">
                            <div class="student-info">
                                <span class="student-name font-extrabold text-slate-950 text-xs block hover:text-sky-800 transition">${student.full_name}</span>
                                <span class="text-[10px] text-slate-700 block sm:hidden font-mono font-bold">${student.reg_number}</span>
                                <span class="student-username text-[10px] text-slate-700 font-semibold hidden sm:block">@${student.username || 'N/A'}</span>
                            </div>
                        </td>
                        <td class="font-mono text-xs font-bold text-slate-800 hidden sm:table-cell" onclick="openStudentProfile('${safeName}', '${photoUrl}', '${safeReg}', '${safeUser}')">${student.reg_number}</td>
                        <td style="text-align: center;" onclick="event.stopPropagation();">
                            <input type="number" 
                                   class="mark-input student-mark-item ${currentMark !== '' ? 'has-mark' : ''}" 
                                   data-reg="${student.reg_number}" 
                                   data-name="${student.full_name}" 
                                   value="${currentMark}" 
                                   min="0" 
                                   max="${maxMarks}" 
                                   step="0.01" 
                                   placeholder="0" 
                                   oninput="this.classList.toggle('has-mark', this.value !== '')">
                        </td>
                    `;
                    tbody.appendChild(row);
                });

                loading.style.display = "none";
                tableContainer.style.display = "block";
                document.getElementById('searchStats').textContent = `Showing all ${data.students.length} students`;

            } catch (err) {
                loading.style.display = "none";
                errorBox.textContent = "❌ " + err.message;
                errorBox.style.display = "block";
            }
        }

        document.getElementById("saveMarksForm").addEventListener("submit", async function(e) {
            e.preventDefault();
            const catName = $("currentCatName").value;
            const classId = $("currentClassId").value;
            const year = $("currentYear").value;
            const term = $("currentTerm").value;
            const maxMarks = parseFloat($("currentMaxMarks").value);
            const markInputs = document.querySelectorAll(".student-mark-item");
            const marksData = [];

            markInputs.forEach(input => {
                const value = input.value.trim();
                marksData.push({
                    reg_number: input.dataset.reg,
                    full_name: input.dataset.name,
                    marks: value === '' ? null : parseFloat(value)
                });
            });

            const btn = $("saveMarksBtn");
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner spinner"></i> Saving...';

            try {
                const response = await fetch(API.CAT_MANAGER, {
                    method: "POST",
                    credentials: "include",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        action: 'save_marks',
                        cat_name: catName,
                        class_id: classId,
                        year: year,
                        term: term,
                        max_marks: maxMarks,
                        subject_id: $("currentSubjectId").value,
                        marks: marksData
                    })
                });

                if (!response.ok) throw new Error('Network error');
                const result = await response.json();
                if (!result.success) throw new Error(result.message || "Failed to save marks.");

                showToast('✅ Marks saved successfully!', 'bg-emerald-600');

                await fetchStudentsAndMarks(
                    0,
                    catName,
                    maxMarks,
                    classId,
                    $("currentSubjectId").value,
                    term,
                    year
                );

            } catch (err) {
                showToast('❌ Error: ' + err.message, 'bg-rose-600');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-floppy-disk text-xs"></i> Save Marks';
            }
        });

        function loadClassesDropdown() {
            const select = $("classSelect");
            if (!hasAssignments) {
                select.innerHTML = `<option value="">You have no assigned classes</option>`;
                return;
            }
            if (!assignments.classes.length) {
                select.innerHTML = `<option value="">No assigned classes</option>`;
                return;
            }

            select.innerHTML = `<option value="">Select Class</option>`;
            assignments.classes.forEach(classItem => {
                const id = classItem.class_id ?? classItem.id;
                const name = classItem.class_name ?? classItem.name ?? "Unknown Class";
                if (id) {
                    const option = document.createElement("option");
                    option.value = id;
                    option.textContent = name;
                    select.appendChild(option);
                }
            });
        }

        function loadSubjectsDropdown() {
            const select = $("subjectSelect");
            if (!hasAssignments) {
                select.innerHTML = `<option value="">You have no assigned subjects</option>`;
                return;
            }
            if (!assignments.subjects.length) {
                select.innerHTML = `<option value="">No assigned subjects</option>`;
                return;
            }

            select.innerHTML = `<option value="">Select Subject</option>`;
            assignments.subjects.forEach(subjectItem => {
                const id = subjectItem.subject_id ?? subjectItem.id;
                const name = subjectItem.subject_name ?? subjectItem.name ?? "Unknown Subject";
                if (id) {
                    const option = document.createElement("option");
                    option.value = id;
                    option.textContent = name;
                    select.appendChild(option);
                }
            });
        }

        async function loadDashboard() {
            const classId = document.getElementById('dashClass').value;
            const subjectId = document.getElementById('dashSubject').value;
            const year = document.getElementById('dashYear').value;
            const term = document.getElementById('dashTerm').value;

            if (!classId || !subjectId || !year || !term) {
                showToast('⚠️ Please select Class, Subject, Year, and Term.', 'bg-amber-600');
                return;
            }

            const container = document.getElementById('dashboardContent');
            container.innerHTML = `
                <div style="text-align: center; padding: 30px 0; color: #0f294a;">
                    <i class="fa-solid fa-spinner spinner text-xl text-sky-800"></i>
                    <p class="text-xs font-bold mt-2">Loading dashboard data...</p>
                </div>
            `;

            try {
                const url = API.CAT_MANAGER +
                    `?action=get_dashboard_data&class_id=${classId}&subject_id=${subjectId}&year=${encodeURIComponent(year)}&term=${encodeURIComponent(term)}`;
                const res = await fetch(url, { credentials: 'include', cache: 'no-store' });
                if (!res.ok) throw new Error('Network error');
                const data = await res.json();
                if (!data.success) throw new Error(data.message || 'Failed to load data');

                const cats = data.cats || [];
                const students = data.students || [];

                if (cats.length === 0) {
                    container.innerHTML = `
                        <div style="text-align: center; padding: 30px 0; color: #1e293b;">
                            <i class="fa-regular fa-folder-open text-2xl mb-2 text-sky-800"></i>
                            <p class="text-xs font-bold">No CATs found for this class/subject in the selected term.</p>
                        </div>
                    `;
                    return;
                }

                if (students.length === 0) {
                    container.innerHTML = `
                        <div style="text-align: center; padding: 30px 0; color: #1e293b;">
                            <i class="fa-regular fa-user text-2xl mb-2 text-sky-800"></i>
                            <p class="text-xs font-bold">No students found for this class.</p>
                        </div>
                    `;
                    return;
                }

                let html = `
                    <div class="overflow-x-auto">
                        <table class="dash-table w-full border-collapse">
                            <thead>
                                <tr>
                                    <th style="min-width:150px; text-align:left;">Student</th>
                                    <th style="min-width:80px;">Reg No.</th>
                                    ${cats.map(c => `<th title="${c.category_name} (${c.total_marks} pts)">${c.category_name}</th>`).join('')}
                                    <th style="min-width:70px;">Total</th>
                                    <th style="min-width:70px;">%</th>
                                </tr>
                            </thead>
                            <tbody>
                `;

                students.forEach(student => {
                    const marks = student.marks || {};
                    let total = 0;
                    let maxTotal = 0;
                    let rowCells = cats.map(cat => {
                        const m = marks[cat.id] || null;
                        const markVal = m?.mark !== undefined && m?.mark !== null ? m.mark : null;
                        const maxVal = m?.max_marks !== undefined ? m.max_marks : cat.total_marks;
                        maxTotal += parseFloat(maxVal);
                        if (markVal !== null) {
                            total += parseFloat(markVal);
                            const cls = markVal >= (maxVal * 0.5) ? 'pass' : 'fail';
                            return `<td class="mark-cell ${cls}">${markVal.toFixed(1)}</td>`;
                        } else {
                            return `<td class="mark-cell null">—</td>`;
                        }
                    }).join('');

                    const percent = maxTotal > 0 ? ((total / maxTotal) * 100).toFixed(1) : '0.0';

                    html += `
                        <tr>
                            <td class="student-cell">${student.full_name}</td>
                            <td class="text-slate-800 font-mono font-bold text-xs">${student.reg_number}</td>
                            ${rowCells}
                            <td class="total-cell">${total.toFixed(1)}</td>
                            <td class="percent-cell">${percent}%</td>
                        </tr>
                    `;
                });

                html += `
                            </tbody>
                        </table>
                    </div>
                    <div class="text-[10px] font-bold text-slate-800 mt-2 text-right">
                        ${students.length} students · ${cats.length} CATs
                    </div>
                `;

                container.innerHTML = html;

            } catch (err) {
                container.innerHTML = `
                    <div style="text-align: center; padding: 30px 0; color: #be123c;">
                        <i class="fa-solid fa-circle-exclamation text-2xl mb-2"></i>
                        <p class="text-xs font-bold">Error: ${err.message}</p>
                    </div>
                `;
            }
        }

        async function refreshData() {
            const icon = document.getElementById('refreshIcon');
            if (icon) icon.classList.add('fa-spin');

            try {
                const [assignRes, catsRes] = await Promise.all([
                    fetch(API.ASSIGNMENT, { credentials: "include", cache: "no-store" }),
                    fetch(API.CAT_MANAGER + '?action=get_cats', { credentials: "include", cache: "no-store" })
                ]);

                if (!assignRes.ok || !catsRes.ok) throw new Error('Network error');

                const assignData = await assignRes.json();
                const catsData = await catsRes.json();

                if (!assignData.success) throw new Error(assignData.message || "Failed to load assignments.");
                if (!catsData.success) throw new Error(catsData.message || "Failed to load CATs.");

                const newYears = assignData.years || [];
                if (newYears.length === 0) {
                    assignments.years = embeddedData.years || [];
                } else {
                    assignments.years = newYears;
                }
                assignments.classes = assignData.classes || [];
                assignments.subjects = assignData.subjects || [];
                rawCatsData = catsData.cats || [];
                hasAssignments = !!(assignments.classes.length && assignments.subjects.length);

                const dashClass = document.getElementById('dashClass');
                dashClass.innerHTML = '<option value="">Select Class</option>';
                assignments.classes.forEach(c => {
                    dashClass.innerHTML += `<option value="${c.class_id}">${c.class_name}</option>`;
                });

                const dashSubject = document.getElementById('dashSubject');
                dashSubject.innerHTML = '<option value="">Select Subject</option>';
                assignments.subjects.forEach(s => {
                    dashSubject.innerHTML += `<option value="${s.subject_id}">${s.subject_name}</option>`;
                });

                if (!isDashboardMode) {
                    renderCurrentView();
                } else {
                    loadDashboard();
                }

                showToast('Data refreshed successfully', 'bg-emerald-600');
            } catch (error) {
                showToast('⚠️ Refresh failed: ' + error.message, 'bg-rose-600');
                if (!isDashboardMode) renderYearsView();
            } finally {
                if (icon) icon.classList.remove('fa-spin');
            }
        }

        document.getElementById("catForm").addEventListener("submit", async function(event) {
            event.preventDefault();
            clearMessages();

            const categoryName = $("categoryName").value.trim();
            const totalMarks = parseFloat($("totalMarks").value);
            const classId = parseInt($("classSelect").value, 10);
            const subjectId = parseInt($("subjectSelect").value, 10);
            const year = document.getElementById('infoYear').textContent;
            const term = document.getElementById('infoTerm').textContent;

            if (!categoryName || !Number.isFinite(totalMarks) || totalMarks <= 0 || !classId || !subjectId) {
                showError("Please complete all form fields with valid information.");
                return;
            }

            const button = $("createButton");
            button.disabled = true;
            button.innerHTML = '<i class="fa-solid fa-spinner spinner"></i> Creating...';

            try {
                const payload = {
                    action: 'create_cat',
                    category_name: categoryName,
                    total_marks: totalMarks,
                    class_id: classId,
                    subject_id: subjectId,
                    year: year,
                    term: term
                };

                const response = await fetch(API.CAT_MANAGER, {
                    method: "POST",
                    credentials: "include",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(payload)
                });

                if (!response.ok) throw new Error('Network error');
                const data = await response.json();
                if (!data.success) throw new Error(data.message || data.error || "Unable to create CAT.");

                showSuccess(data.message || "CAT created successfully.");
                $("categoryName").value = "";
                $("totalMarks").value = "";
                $("classSelect").value = "";
                $("subjectSelect").value = "";

                await refreshData();
                setTimeout(() => closeCreateCatModal(), 1000);
            } catch (error) {
                showError(error.message || "Unable to create CAT.");
            } finally {
                button.disabled = false;
                button.innerHTML = '<i class="fa-solid fa-plus text-xs"></i> Create CAT';
            }
        });

        window.onclick = function(event) {
            if (event.target === $("studentsModal")) closeStudentsModal();
            if (event.target === $("createCatModal")) closeCreateCatModal();
            if (event.target === $("deleteCatModal")) closeDeleteModal();
            if (event.target === $("studentProfileModal")) closeStudentProfileModal();
        };

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeStudentsModal();
                closeCreateCatModal();
                closeDeleteModal();
                closeStudentProfileModal();
                const sidebar = document.getElementById('sidebar');
                const overlay = document.getElementById('sidebarOverlay');
                if (sidebar.classList.contains('open')) {
                    sidebar.classList.remove('open');
                    overlay.classList.remove('open');
                }
            }
        });

        function setActiveNav(pageName) {
            document.querySelectorAll('.nav-icon-btn').forEach(btn => btn.classList.remove('active'));
            const navMap = {
                'dashboard': 0,
                'asses': 1,
                'teacher_marks_class': 2,
                'attendance': 3,
                'test': 4,
                'myclass': 5,
                'view_all_marks': 6,
                'computer_manager': 7,
                'Teacher transactions': 8
            };
            const navBtns = document.querySelectorAll('.nav-icon-btn');
            const index = navMap[pageName];
            if (index !== undefined && navBtns[index]) {
                navBtns[index].classList.add('active');
            }
        }

        document.addEventListener("DOMContentLoaded", async function() {
            const currentPage = window.location.pathname.split('/').pop().replace('.php', '');
            setActiveNav(currentPage);

            const dashClass = document.getElementById('dashClass');
            dashClass.innerHTML = '<option value="">Select Class</option>';
            assignments.classes.forEach(c => {
                dashClass.innerHTML += `<option value="${c.class_id}">${c.class_name}</option>`;
            });

            const dashSubject = document.getElementById('dashSubject');
            dashSubject.innerHTML = '<option value="">Select Subject</option>';
            assignments.subjects.forEach(s => {
                dashSubject.innerHTML += `<option value="${s.subject_id}">${s.subject_name}</option>`;
            });

            const dashYear = document.getElementById('dashYear');
            assignments.years.forEach(y => {
                dashYear.innerHTML += `<option value="${y.year}" ${y.active ? 'selected' : ''}>${y.year}</option>`;
            });

            renderYearsView();

            if (activeYearId && hasAssignments) {
                renderTermsView(activeYearId);
            } else if (!hasAssignments) {
                showToast('⚠️ You have no class/subject assignments. Please contact admin.', 'bg-amber-600');
            }

            loadClassesDropdown();
            loadSubjectsDropdown();
        });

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
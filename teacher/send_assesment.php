<?php
// ============================================================
// TEACHER DASHBOARD WITH PUBLISH & UNPUBLISH & SESSION MONITORING
// ============================================================
session_start();

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit();
}

require_once '../db.php';

$teacherId = $_SESSION['teacher_id'];
$teacherName = $_SESSION['teacher_name'] ?? 'Teacher';

// Get teacher profile image
$teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=3b82f6&color=ffffff&size=128';
try {
    $stmt = $pdo->prepare("SELECT full_name, profile_image FROM teachers WHERE id = ?");
    $stmt->execute([$teacherId]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($teacher) {
        $teacherName = htmlspecialchars($teacher['full_name']);
        if (!empty($teacher['profile_image'])) {
            $cleanPath = ltrim(str_replace('admin/', '', $teacher['profile_image']), '/');
            $teacherImage = '/nyacyina/admin/' . $cleanPath;
            if (!file_exists($_SERVER['DOCUMENT_ROOT'] . $teacherImage)) {
                $teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacherName) . '&background=3b82f6&color=ffffff&size=128';
            }
        }
    }
} catch (Exception $e) {}

// ---------- HANDLE AJAX REQUESTS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $response = ['success' => false, 'message' => ''];

    // ---------- CREATE ASSESSMENT ----------
    if ($action === 'create_assessment') {
        $name = trim($_POST['name'] ?? '');
        $teacher = trim($_POST['teacher'] ?? $teacherName);
        if (empty($name)) {
            $response['message'] = 'Assessment name is required.';
        } else {
            try {
                $access_code = strtoupper(substr(md5(uniqid() . time() . rand(1000, 9999)), 0, 8));
                $stmt = $pdo->prepare("INSERT INTO assessments (name, teacher, teacher_id, access_code, status) VALUES (?, ?, ?, ?, 'draft')");
                $stmt->execute([$name, $teacher, $teacherId, $access_code]);
                $newId = $pdo->lastInsertId();
                $response['success'] = true;
                $response['message'] = 'Assessment created successfully!';
                $response['assessment'] = [
                    'id' => (int)$newId,
                    'name' => $name,
                    'teacher' => $teacher,
                    'access_code' => $access_code,
                    'status' => 'draft',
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
                while (count($options) < 6) $options[] = '';
                $correct_json = json_encode($correct_answers);
                $stmt = $pdo->prepare("
                    INSERT INTO questions 
                    (assessment_id, question_text, option_a, option_b, option_c, option_d, option_e, option_f, correct_answers, time_limit)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $assessment_id, $question_text,
                    $options[0] ?? '', $options[1] ?? '', $options[2] ?? '',
                    $options[3] ?? '', $options[4] ?? '', $options[5] ?? '',
                    $correct_json, $time_limit
                ]);
                $newQId = $pdo->lastInsertId();
                $response['success'] = true;
                $response['message'] = 'Question added.';
                $response['question'] = [
                    'id' => (int)$newQId,
                    'text' => $question_text,
                    'options' => array_filter($options, fn($o) => $o !== ''),
                    'correct_answers' => $correct_answers,
                    'time' => $time_limit
                ];
            } catch (PDOException $e) {
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        }
        echo json_encode($response);
        exit;
    }

    // ---------- PUBLISH ASSESSMENT ----------
    if ($action === 'publish_assessment') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $code = strtoupper(substr(md5(uniqid() . time() . rand(1000, 9999)), 0, 8));
            $stmt = $pdo->prepare("UPDATE assessments SET status = 'published', access_code = ?, published_at = NOW() WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$code, $id, $teacherId]);
            $response['success'] = true;
            $response['message'] = 'Assessment published successfully!';
            $response['code'] = $code;
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }

    // ---------- UNPUBLISH ASSESSMENT ----------
    if ($action === 'unpublish_assessment') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("UPDATE assessments SET status = 'draft', published_at = NULL WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$id, $teacherId]);
            $response['success'] = true;
            $response['message'] = 'Assessment unpublished successfully!';
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }

    // ---------- DELETE ASSESSMENT ----------
    if ($action === 'delete_assessment') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM assessments WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$id, $teacherId]);
            $response['success'] = true;
            $response['message'] = 'Assessment deleted.';
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }

    // ---------- DELETE QUESTION ----------
    if ($action === 'delete_question') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
            $stmt->execute([$id]);
            $response['success'] = true;
            $response['message'] = 'Question deleted.';
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }

    // ---------- GENERATE NEW ACCESS CODE ----------
    if ($action === 'generate_access_code') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $newCode = strtoupper(substr(md5(uniqid() . time() . rand(1000, 9999)), 0, 8));
            $stmt = $pdo->prepare("UPDATE assessments SET access_code = ? WHERE id = ? AND teacher_id = ?");
            $stmt->execute([$newCode, $id, $teacherId]);
            $response['success'] = true;
            $response['code'] = $newCode;
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }

    // ---------- GET ACTIVE SESSIONS ----------
    if ($action === 'get_active_sessions') {
        try {
            $stmt = $pdo->prepare("
                SELECT s.*, a.name as assessment_name, a.access_code,
                       TIMESTAMPDIFF(MINUTE, s.started_at, NOW()) as minutes_active,
                       s.status as session_status,
                       st.student_name
                FROM student_sessions s
                JOIN assessments a ON s.assessment_id = a.id
                JOIN students st ON s.student_id = st.id
                WHERE a.teacher_id = ? AND s.status IN ('active', 'in_progress')
                ORDER BY s.started_at DESC
            ");
            $stmt->execute([$teacherId]);
            $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['data'] = $sessions;
        } catch (PDOException $e) {
            $response['message'] = $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }

    // ---------- GET STUDENT SESSIONS ----------
    if ($action === 'get_student_sessions') {
        try {
            $assessment_id = (int)($_POST['assessment_id'] ?? 0);
            $stmt = $pdo->prepare("
                SELECT s.*, st.student_name, st.student_code,
                       s.status as session_status,
                       TIMESTAMPDIFF(MINUTE, s.started_at, NOW()) as minutes_active
                FROM student_sessions s
                JOIN students st ON s.student_id = st.id
                WHERE s.assessment_id = ?
                ORDER BY s.started_at DESC
            ");
            $stmt->execute([$assessment_id]);
            $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $sessionData = [];
            foreach ($sessions as $s) {
                $sessionData[] = [
                    'student_name' => $s['student_name'],
                    'student_code' => $s['student_code'],
                    'status' => $s['session_status'],
                    'minutes_active' => $s['minutes_active'],
                    'started_at' => $s['started_at']
                ];
            }
            @file_put_contents('sessions_data.txt', json_encode($sessionData));
            
            $response['success'] = true;
            $response['data'] = $sessions;
        } catch (PDOException $e) {
            $response['message'] = $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }

    // ---------- EXPORT RESULTS TO CSV ----------
    if ($action === 'export_csv') {
        $assessment_id = (int)($_POST['assessment_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("
                SELECT st.student_name, st.student_code, st.class_name,
                       COUNT(sa.id) as total_answers,
                       SUM(sa.is_correct) as correct_answers,
                       sr.score_percentage,
                       sa.submitted_at,
                       s.status as session_status,
                       TIMESTAMPDIFF(MINUTE, s.started_at, s.completed_at) as time_spent
                FROM student_sessions s
                JOIN students st ON s.student_id = st.id
                LEFT JOIN student_answers sa ON s.student_id = sa.student_id AND s.assessment_id = sa.assessment_id
                LEFT JOIN student_results sr ON s.student_id = sr.student_id AND s.assessment_id = sr.assessment_id
                WHERE s.assessment_id = ?
                GROUP BY st.id
                ORDER BY st.student_name
            ");
            $stmt->execute([$assessment_id]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $assStmt = $pdo->prepare("SELECT name FROM assessments WHERE id = ?");
            $assStmt->execute([$assessment_id]);
            $ass = $assStmt->fetch(PDO::FETCH_ASSOC);
            
            $response['success'] = true;
            $response['data'] = $results;
            $response['assessment_name'] = $ass['name'] ?? 'Assessment';
        } catch (PDOException $e) {
            $response['message'] = $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }

    // ---------- MONITOR STUDENT ACTIVITY ----------
    if ($action === 'monitor_student') {
        $session_id = (int)($_POST['session_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("
                SELECT s.*, st.student_name, a.name as assessment_name,
                       TIMESTAMPDIFF(SECOND, s.last_activity, NOW()) as seconds_inactive,
                       (SELECT COUNT(*) FROM student_answers WHERE student_id = s.student_id AND assessment_id = s.assessment_id) as answers_count
                FROM student_sessions s
                JOIN students st ON s.student_id = st.id
                JOIN assessments a ON s.assessment_id = a.id
                WHERE s.id = ?
            ");
            $stmt->execute([$session_id]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
            $response['success'] = true;
            $response['data'] = $data;
        } catch (PDOException $e) {
            $response['message'] = $e->getMessage();
        }
        echo json_encode($response);
        exit;
    }
}

// ---------- FETCH DATA ----------
$assessments = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM assessments WHERE teacher_id = ? ORDER BY created_at DESC");
    $stmt->execute([$teacherId]);
    $assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($assessments as &$a) {
        $qStmt = $pdo->prepare("SELECT * FROM questions WHERE assessment_id = ? ORDER BY id");
        $qStmt->execute([$a['id']]);
        $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);
        $a['questions'] = array_map(function($q) {
            $opts = [];
            for ($i = 0; $i < 6; $i++) {
                $key = 'option_' . chr(97 + $i);
                if (!empty($q[$key])) $opts[] = $q[$key];
            }
            return [
                'id' => (int)$q['id'],
                'text' => $q['question_text'],
                'options' => $opts,
                'correct_answers' => json_decode($q['correct_answers'], true) ?? [],
                'time' => (int)$q['time_limit']
            ];
        }, $questions);
    }
} catch (PDOException $e) {}

// ---------- HANDLE LOGOUT ----------
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: teacher_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Teacher Dashboard · KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; }
        body {
            background: #f1f5f9;
            min-height: 100vh;
            padding: 1rem;
            background-image: 
                radial-gradient(ellipse at 10% 20%, rgba(59, 130, 246, 0.08) 0%, transparent 50%),
                radial-gradient(ellipse at 90% 80%, rgba(16, 185, 129, 0.05) 0%, transparent 50%);
        }
        .glass-card { background: rgba(255,255,255,0.75); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 8px 32px rgba(31,38,135,0.06); border-radius: 1.25rem; }
        .glass-card-strong { background: rgba(255,255,255,0.9); backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,1); box-shadow: 0 8px 32px rgba(31,38,135,0.08); border-radius: 1.25rem; }
        .sidebar-glass { background: rgba(255,255,255,0.85); backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 8px 32px rgba(31,38,135,0.06); border-radius: 1.25rem; }
        .nav-icon-btn { width: 42px; height: 42px; border-radius: 9999px; display: flex; align-items: center; justify-content: center; color: #64748b; transition: all 0.2s; background: rgba(255,255,255,0.6); border: 1px solid rgba(226,232,240,0.8); }
        .nav-icon-btn:hover { color: #1e293b; background: rgba(255,255,255,1); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(59,130,246,0.12); }
        .nav-icon-btn.active { background: #1e293b; color: #ffffff; border-color: #1e293b; box-shadow: 0 4px 16px rgba(30,41,59,0.2); }
        .btn-primary { background: #1e293b; color: white; font-weight: 700; padding: 0.6rem 1.5rem; border-radius: 9999px; font-size: 0.75rem; transition: all 0.2s; border: none; cursor: pointer; box-shadow: 0 4px 16px rgba(30,41,59,0.15); }
        .btn-primary:hover { background: #0f172a; transform: scale(0.98); }
        .btn-success { background: #10b981; color: white; font-weight: 700; padding: 0.6rem 1.5rem; border-radius: 9999px; font-size: 0.75rem; transition: all 0.2s; border: none; cursor: pointer; box-shadow: 0 4px 16px rgba(16,185,129,0.2); }
        .btn-success:hover { background: #059669; transform: scale(0.98); }
        .btn-warning { background: #f59e0b; color: white; font-weight: 700; padding: 0.6rem 1.5rem; border-radius: 9999px; font-size: 0.75rem; transition: all 0.2s; border: none; cursor: pointer; box-shadow: 0 4px 16px rgba(245,158,11,0.2); }
        .btn-warning:hover { background: #d97706; transform: scale(0.98); }
        .btn-outline { background: rgba(255,255,255,0.8); border: 1px solid rgba(226,232,240,1); font-weight: 600; padding: 0.5rem 1.2rem; border-radius: 9999px; font-size: 0.75rem; color: #334155; transition: all 0.2s; cursor: pointer; backdrop-filter: blur(4px); }
        .btn-outline:hover { background: rgba(255,255,255,1); border-color: #94a3b8; }
        .stat-card { background: rgba(255,255,255,0.8); backdrop-filter: blur(12px); border-radius: 1rem; padding: 1rem; border: 1px solid rgba(255,255,255,0.9); transition: all 0.2s; }
        .stat-card:hover { background: rgba(255,255,255,1); transform: translateY(-2px); box-shadow: 0 4px 16px rgba(59,130,246,0.08); }
        .assessment-item { transition: all 0.2s; border-radius: 0.85rem; padding: 0.85rem 1rem; background: rgba(255,255,255,0.6); border: 1px solid rgba(226,232,240,0.8); margin-bottom: 0.6rem; }
        .assessment-item:hover { background: rgba(255,255,255,0.95); transform: translateY(-1px); box-shadow: 0 4px 16px rgba(59,130,246,0.08); }
        .badge { font-size: 0.65rem; font-weight: 700; padding: 0.25rem 0.75rem; border-radius: 9999px; }
        .profile-image { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,0.9); box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .logo-icon { width: 48px; height: 48px; background: linear-gradient(135deg, #1e293b, #334155); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem; box-shadow: 0 4px 16px rgba(30,41,59,0.15); }
        .session-card { background: rgba(255,255,255,0.7); border: 1px solid rgba(226,232,240,0.9); border-radius: 0.75rem; padding: 0.75rem; margin-bottom: 0.5rem; }
        .session-card.active { border-left: 4px solid #10b981; }
        .session-card.in_progress { border-left: 4px solid #f59e0b; }
        .blink { animation: blink 1.5s infinite; }
        @keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: 0.3; } }
        .code-popup { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem 3rem; border-radius: 1.5rem; box-shadow: 0 30px 60px rgba(0,0,0,0.3); z-index: 1000; text-align: center; }
        .code-popup .code { font-size: 3rem; font-weight: 900; letter-spacing: 0.5rem; color: #1e293b; font-family: monospace; background: #f1f5f9; padding: 0.5rem 2rem; border-radius: 1rem; margin: 1rem 0; }
        .code-popup-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.4); backdrop-filter: blur(4px); z-index: 999; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgba(148,163,184,0.4); border-radius: 10px; }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body>

<div class="max-w-[1400px] mx-auto relative flex flex-col lg:flex-row gap-4">

    <!-- Mobile Menu Toggle Button -->
    <button id="mobileMenuToggle" class="lg:hidden fixed bottom-4 right-4 z-50 nav-icon-btn active shadow-lg">
        <i class="fa-solid fa-bars"></i>
    </button>
    <div id="mobileOverlay" class="fixed inset-0 bg-black/20 backdrop-blur-sm z-40 hidden lg:hidden"></div>


    <!-- Main Content Panel -->
    <div class="flex-1 flex flex-col gap-4 min-w-0">
        
        <!-- Header Section -->
        <header class="glass-card p-4 flex flex-wrap justify-between items-center gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-gradient-to-br from-blue-600 to-indigo-700 rounded-2xl flex items-center justify-center text-white text-base font-bold shadow-lg shadow-blue-500/20">
                    <i class="fa-solid fa-school"></i>
                </div>
                <div>
                    <h1 class="text-lg font-black text-slate-900 tracking-tight">KIVUHILLS ACADEMY CONFIGURE ASSESMENT </h1>
                    <p class="text-xs font-semibold text-slate-500">
                        <i class="fa-regular fa-user mr-1 text-blue-600"></i><?php echo htmlspecialchars($teacherName); ?>
                    </p>
                </div>
            </div>
            <a href="asses.php">
             <button id="" class="btn-primary text-xs py-2 px-4">
                        <i class="fa-regular fa-plus mr-1.5"></i> back in dashbo
                    </button>
</a>
            <div class="flex items-center gap-3">
                <div class="glass-card px-3 py-1.5 text-xs font-bold text-slate-700 flex items-center gap-2">
                    <i class="fa-regular fa-circle-check text-emerald-500 blink"></i>
                    <span>System Active</span>
                </div>
                <img src="<?php echo $teacherImage; ?>" alt="Profile" class="profile-image" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($teacherName); ?>&background=3b82f6&color=ffffff&size=128'">
            </div>
        </header>

        <!-- Stats Overview Cards -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Assessments</span>
                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xs"><i class="fa-solid fa-file-lines"></i></div>
                </div>
                <p class="text-2xl font-black text-slate-900 mt-2" id="statTotal">0</p>
            </div>
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Published</span>
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs"><i class="fa-solid fa-check-circle"></i></div>
                </div>
                <p class="text-2xl font-black text-slate-900 mt-2" id="statPublished">0</p>
            </div>
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Active Students</span>
                    <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xs"><i class="fa-solid fa-users"></i></div>
                </div>
                <p class="text-2xl font-black text-slate-900 mt-2" id="statActive">0</p>
            </div>
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Questions</span>
                    <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xs"><i class="fa-solid fa-question"></i></div>
                </div>
                <p class="text-2xl font-black text-slate-900 mt-2" id="statQuestions">0</p>
            </div>
        </div>

        <!-- Live Sessions Monitor Component -->
        <div class="glass-card-strong p-5">
            <div class="flex justify-between items-center mb-3">
                <h3 class="text-sm font-extrabold text-slate-800 flex items-center">
                    <i class="fa-regular fa-users text-emerald-600 mr-2"></i>Live Student Sessions
                    <span class="text-xs font-semibold text-slate-400 ml-2 bg-slate-100 px-2 py-0.5 rounded-full" id="sessionCount">(0 active)</span>
                </h3>
                <div class="flex gap-2">
                    <button onclick="refreshSessions()" class="btn-outline text-xs py-1.5 px-3">
                        <i class="fa-regular fa-rotate mr-1"></i> Refresh
                    </button>
                    <button onclick="toggleAutoRefresh()" class="btn-outline text-xs py-1.5 px-3" id="autoRefreshBtn">
                        <i class="fa-regular fa-play mr-1"></i> Auto
                    </button>
                </div>
            </div>
            <div id="sessionsContainer" class="max-h-[220px] overflow-y-auto pr-1">
                <div class="text-center text-slate-400 text-xs py-6 font-medium">No active student sessions found.</div>
            </div>
        </div>

        <!-- Assessment Management Section -->
        <div class="glass-card-strong p-5 flex-1">
            <div class="flex flex-wrap justify-between items-center mb-4 gap-2">
                <h3 class="text-sm font-extrabold text-slate-800 flex items-center">
                    <i class="fa-regular fa-list-check text-blue-600 mr-2"></i>My Assessments
                </h3>
                <div class="flex flex-wrap gap-2">
                    <button id="showCreateAssessmentBtn" class="btn-primary text-xs py-2 px-4">
                        <i class="fa-regular fa-plus mr-1.5"></i> New Assessment
                    </button>
                    <button onclick="loadAssessments()" class="btn-outline text-xs py-2 px-3" title="Reload List">
                        <i class="fa-regular fa-rotate"></i>
                    </button>
                </div>
            </div>
            <div id="assessmentList" class="space-y-2.5 max-h-[350px] overflow-y-auto pr-1">
                <div class="text-center text-slate-400 text-sm font-semibold py-10">
                    <i class="fa-regular fa-spinner-third fa-spin text-2xl block mb-2 text-blue-500"></i>
                    Loading assessments...
                </div>
            </div>
        </div>

        <!-- Footer Info -->
        <div class="text-center text-xs text-slate-400 font-semibold py-3">
            KIVUHILLS ACADEMY · Secure Online Assessment System v3.0
        </div>
    </div>
</div>

<!-- ========== CREATE ASSESSMENT MODAL ========== -->
<div id="createModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border border-slate-100">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-bold text-slate-800"><i class="fa-regular fa-file-lines text-blue-600 mr-2"></i>Create New Assessment</h3>
            <button onclick="closeCreateModal()" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
        </div>
        <form id="createAssessmentForm">
            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Assessment Name *</label>
                <input type="text" id="assessmentNameInput" placeholder="e.g. Advanced Networking Quiz" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500/30" required>
            </div>
            <div class="mb-4">
                <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-1">Teacher</label>
                <input type="text" id="teacherNameInput" value="<?php echo htmlspecialchars($teacherName); ?>" readonly class="w-full bg-slate-100 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm text-slate-500 cursor-not-allowed">
            </div>
            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeCreateModal()" class="btn-outline text-xs">Cancel</button>
                <button type="submit" class="btn-primary text-xs"><i class="fa-regular fa-floppy-disk mr-1.5"></i> Save Assessment</button>
            </div>
        </form>
    </div>
</div>

<!-- ========== PUBLISH CONFIRM MODAL ========== -->
<div id="publishModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border border-slate-100">
        <div class="text-center mb-4">
            <div class="w-16 h-16 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-3 text-emerald-600 text-2xl font-bold">
                <i class="fa-regular fa-rocket"></i>
            </div>
            <h3 class="text-lg font-bold text-slate-800">Publish Assessment</h3>
            <p class="text-sm text-slate-500 mt-1">Students can immediately log in and take this test using the unique access code below.</p>
        </div>
        <div class="bg-slate-50 rounded-xl p-4 text-center mb-4 border border-slate-200">
            <span class="text-xs text-slate-400 font-semibold uppercase tracking-wider">Access Code</span>
            <div class="text-3xl font-black text-slate-900 tracking-widest font-mono my-2" id="publishCode">------</div>
            <button onclick="copyCode()" class="text-xs text-blue-600 hover:text-blue-700 font-bold">
                <i class="fa-regular fa-copy mr-1"></i> Copy Code
            </button>
        </div>
        <div class="flex justify-end gap-3">
            <button onclick="closePublishModal()" class="btn-outline text-xs">Cancel</button>
            <button onclick="confirmPublish()" class="btn-success text-xs"><i class="fa-regular fa-check mr-1.5"></i> Publish Now</button>
        </div>
        <input type="hidden" id="publishAssessmentId" value="">
    </div>
</div>

<!-- ========== STUDENT SESSIONS MODAL ========== -->
<div id="sessionsModal" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full p-6 border border-slate-100 max-h-[90vh] overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-base font-bold text-slate-800"><i class="fa-regular fa-users text-blue-600 mr-2"></i>Student Assessment Sessions</h3>
            <button onclick="closeSessionsModal()" class="text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
        </div>
        <div id="sessionsList" class="space-y-2.5">
            <div class="text-center text-slate-400 text-sm py-6">Loading sessions...</div>
        </div>
    </div>
</div>

<!-- ========== NEW CODE POPUP ========== -->
<div id="codePopupOverlay" class="code-popup-overlay hidden"></div>
<div id="codePopup" class="code-popup hidden">
    <button onclick="closeCodePopup()" class="absolute top-3 right-4 text-slate-400 hover:text-slate-600 text-xl font-bold">&times;</button>
    <div class="text-emerald-600 text-4xl mb-2"><i class="fa-regular fa-key"></i></div>
    <h3 class="text-lg font-bold text-slate-800">New Access Code Generated</h3>
    <p class="text-sm text-slate-500 mb-2">Share this code securely with your students.</p>
    <div class="code" id="popupCode">------</div>
    <button onclick="copyPopupCode()" class="btn-primary text-xs px-6 py-2.5">
        <i class="fa-regular fa-copy mr-1"></i> Copy Code
    </button>
</div>

<!-- Global Notification Toast -->
<div id="toast" class="fixed bottom-6 right-6 z-[1000] hidden px-5 py-3 rounded-xl shadow-2xl text-white text-xs font-bold bg-slate-800 transition-all"></div>

<script>
// ============================================================
// TEACHER DASHBOARD CLIENT SCRIPT
// ============================================================

let assessments = [];
let autoRefresh = false;
let refreshInterval = null;

const assessmentListEl = document.getElementById('assessmentList');
const sessionsContainer = document.getElementById('sessionsContainer');
const statTotal = document.getElementById('statTotal');
const statPublished = document.getElementById('statPublished');
const statActive = document.getElementById('statActive');
const statQuestions = document.getElementById('statQuestions');
const sessionCount = document.getElementById('sessionCount');

// Mobile navigation handling
const mobileToggle = document.getElementById('mobileMenuToggle');
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('mobileOverlay');

mobileToggle.addEventListener('click', () => {
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
});

overlay.addEventListener('click', () => {
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden');
});

// Toast notification helper
function showToast(msg, bg = 'bg-slate-800') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = `fixed bottom-6 right-6 z-[1000] px-5 py-3 rounded-xl shadow-2xl text-white text-xs font-bold ${bg} transition-all`;
    t.classList.remove('hidden');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.add('hidden'), 4000);
}

// Universal AJAX Request Caller
function apiCall(action, data, callback) {
    const formData = new FormData();
    formData.append('action', action);
    for (let key in data) {
        if (data.hasOwnProperty(key)) {
            if (Array.isArray(data[key])) {
                data[key].forEach((val) => formData.append(`${key}[]`, val));
            } else {
                formData.append(key, data[key]);
            }
        }
    }
    fetch(window.location.href, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(result => {
            if (result.success) callback(result);
            else showToast(result.message || 'Action failed', 'bg-rose-600');
        })
        .catch(err => showToast('Network connection error: ' + err.message, 'bg-rose-600'));
}

// Initializing data from PHP
function loadAssessments() {
    assessments = <?php echo json_encode($assessments); ?>;
    renderAssessments();
    updateStats();
    refreshSessions();
}

function renderAssessments() {
    if (assessments.length === 0) {
        assessmentListEl.innerHTML = `
            <div class="text-center text-slate-400 text-sm font-semibold py-10">
                <i class="fa-regular fa-folder-open text-4xl block mb-2 text-slate-300"></i>
                No assessments available. Click "New Assessment" to begin.
            </div>
        `;
        return;
    }

    let html = '';
    assessments.forEach(a => {
        const qCount = a.questions ? a.questions.length : 0;
        const isPublished = a.status === 'published';
        const statusColor = isPublished ? 'text-emerald-700 bg-emerald-50 border border-emerald-200' : 'text-amber-700 bg-amber-50 border border-amber-200';
        const statusText = isPublished ? 'Published' : 'Draft';
        
        html += `
            <div class="assessment-item" data-id="${a.id}">
                <div class="flex flex-wrap justify-between items-start gap-3">
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-slate-900 truncate">${a.name}</p>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1">
                            <span><i class="fa-regular fa-user mr-1"></i>${a.teacher}</span>
                            <span><i class="fa-regular fa-clock mr-1"></i>${a.created_at || 'Just now'}</span>
                            <span class="badge ${statusColor}">${statusText}</span>
                            <span class="badge bg-slate-100 text-slate-600 border border-slate-200">${qCount} Questions</span>
                            ${a.access_code ? `<span class="badge bg-blue-50 text-blue-700 font-mono border border-blue-200 cursor-pointer copy-code-badge" data-code="${a.access_code}" title="Click to copy code">${a.access_code}</span>` : ''}
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-1.5 items-center">
                        ${!isPublished ? `
                            <button class="btn-success text-xs py-1.5 px-3 publish-assessment" data-id="${a.id}">
                                <i class="fa-regular fa-rocket mr-1"></i> Publish
                            </button>
                        ` : `
                            <button class="btn-warning text-xs py-1.5 px-3 unpublish-assessment" data-id="${a.id}">
                                <i class="fa-regular fa-circle-pause mr-1"></i> Unpublish
                            </button>
                            <button class="btn-outline text-xs py-1.5 px-3 view-sessions" data-id="${a.id}">
                                <i class="fa-regular fa-users mr-1"></i> Sessions
                            </button>
                            <button class="btn-outline text-xs py-1.5 px-3 export-csv" data-id="${a.id}">
                                <i class="fa-regular fa-file-csv mr-1"></i> CSV
                            </button>
                            <button class="btn-outline text-xs py-1.5 px-3 generate-code-btn" data-id="${a.id}">
                                <i class="fa-regular fa-key mr-1"></i> Code
                            </button>
                        `}
                        <button class="text-slate-400 hover:text-rose-600 text-xs delete-assessment p-2" data-id="${a.id}" title="Delete assessment">
                            <i class="fa-regular fa-trash-can"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });

    assessmentListEl.innerHTML = html;

    // Attach listeners
    document.querySelectorAll('.publish-assessment').forEach(btn => {
        btn.addEventListener('click', (e) => { e.stopPropagation(); openPublishModal(parseInt(btn.dataset.id)); });
    });
    document.querySelectorAll('.unpublish-assessment').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (confirm('Unpublish this assessment? Students will lose access immediately.')) unpublishAssessment(parseInt(btn.dataset.id));
        });
    });
    document.querySelectorAll('.delete-assessment').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (confirm('Delete this assessment and its corresponding questions?')) deleteAssessment(parseInt(btn.dataset.id));
        });
    });
    document.querySelectorAll('.export-csv').forEach(btn => {
        btn.addEventListener('click', (e) => { e.stopPropagation(); exportCSV(parseInt(btn.dataset.id)); });
    });
    document.querySelectorAll('.generate-code-btn').forEach(btn => {
        btn.addEventListener('click', (e) => { e.stopPropagation(); generateNewCode(parseInt(btn.dataset.id)); });
    });
    document.querySelectorAll('.view-sessions').forEach(btn => {
        btn.addEventListener('click', (e) => { e.stopPropagation(); viewStudentSessions(parseInt(btn.dataset.id)); });
    });
    document.querySelectorAll('.copy-code-badge').forEach(el => {
        el.addEventListener('click', (e) => {
            e.stopPropagation();
            navigator.clipboard.writeText(el.dataset.code).then(() => showToast('Access code copied: ' + el.dataset.code, 'bg-emerald-600'));
        });
    });
}

function updateStats() {
    statTotal.textContent = assessments.length;
    statPublished.textContent = assessments.filter(a => a.status === 'published').length;
    let totalQuestions = 0;
    assessments.forEach(a => { if (a.questions) totalQuestions += a.questions.length; });
    statQuestions.textContent = totalQuestions;
}

function refreshSessions() {
    apiCall('get_active_sessions', {}, (result) => {
        const sessions = result.data || [];
        const activeCount = sessions.filter(s => s.session_status === 'active').length;
        sessionCount.textContent = `(${activeCount} active)`;
        statActive.textContent = sessions.length;
        
        if (sessions.length === 0) {
            sessionsContainer.innerHTML = '<div class="text-center text-slate-400 text-xs py-6 font-medium">No active student sessions found.</div>';
            return;
        }
        
        let html = '';
        sessions.forEach(s => {
            const statusClass = s.session_status === 'active' ? 'active' : 'in_progress';
            const statusColor = s.session_status === 'active' ? 'text-emerald-600' : 'text-amber-600';
            
            html += `
                <div class="session-card ${statusClass}">
                    <div class="flex justify-between items-start">
                        <div>
                            <p class="text-xs font-bold text-slate-900">${s.student_name || 'Student'}</p>
                            <p class="text-xs text-slate-500">${s.assessment_name} · Code: <code class="font-mono text-blue-600">${s.access_code}</code></p>
                        </div>
                        <div class="text-right">
                            <span class="text-xs font-bold ${statusColor}">
                                <i class="fa-regular fa-circle blink"></i> ${s.session_status}
                            </span>
                            <p class="text-xs text-slate-400 mt-0.5">${s.minutes_active || 0} min active</p>
                        </div>
                    </div>
                </div>
            `;
        });
        sessionsContainer.innerHTML = html;
    });
}

function viewStudentSessions(assessmentId) {
    document.getElementById('sessionsModal').classList.remove('hidden');
    document.getElementById('sessionsList').innerHTML = '<div class="text-center text-slate-400 text-sm py-6"><i class="fa-regular fa-spinner-third fa-spin mr-2"></i>Loading student sessions...</div>';
    
    apiCall('get_student_sessions', { assessment_id: assessmentId }, (result) => {
        const sessions = result.data || [];
        if (sessions.length === 0) {
            document.getElementById('sessionsList').innerHTML = '<div class="text-center text-slate-400 text-sm py-6">No sessions recorded for this assessment.</div>';
            return;
        }
        
        let html = '<div class="space-y-2">';
        sessions.forEach(s => {
            const statusColor = s.session_status === 'completed' ? 'text-emerald-700 bg-emerald-50' : 'text-amber-700 bg-amber-50';
            html += `
                <div class="session-card ${s.session_status}">
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-xs font-bold text-slate-900">${s.student_name} <span class="text-slate-400 font-normal">(${s.student_code})</span></p>
                            <p class="text-xs text-slate-500">Started: ${s.started_at}</p>
                        </div>
                        <div class="text-right">
                            <span class="badge ${statusColor}">${s.session_status}</span>
                            <p class="text-xs text-slate-400 mt-1">Duration: ${s.minutes_active || 0}m</p>
                        </div>
                    </div>
                </div>
            `;
        });
        html += '</div>';
        document.getElementById('sessionsList').innerHTML = html;
    });
}

function closeSessionsModal() {
    document.getElementById('sessionsModal').classList.add('hidden');
}

function openCreateModal() {
    document.getElementById('createModal').classList.remove('hidden');
    document.getElementById('assessmentNameInput').focus();
}

function closeCreateModal() {
    document.getElementById('createModal').classList.add('hidden');
    document.getElementById('createAssessmentForm').reset();
}

document.getElementById('createAssessmentForm').addEventListener('submit', (e) => {
    e.preventDefault();
    const name = document.getElementById('assessmentNameInput').value.trim();
    const teacher = document.getElementById('teacherNameInput').value.trim();
    if (!name) return;
    
    apiCall('create_assessment', { name, teacher }, (result) => {
        assessments.unshift(result.assessment);
        renderAssessments();
        updateStats();
        closeCreateModal();
        showToast('Assessment created successfully!', 'bg-emerald-600');
    });
});

document.getElementById('showCreateAssessmentBtn').addEventListener('click', openCreateModal);

function openPublishModal(id) {
    const assessment = assessments.find(a => a.id === id);
    if (!assessment) return;
    document.getElementById('publishCode').textContent = assessment.access_code || '------';
    document.getElementById('publishAssessmentId').value = id;
    document.getElementById('publishModal').classList.remove('hidden');
}

function closePublishModal() {
    document.getElementById('publishModal').classList.add('hidden');
}

function confirmPublish() {
    const id = parseInt(document.getElementById('publishAssessmentId').value);
    if (!id) return;
    apiCall('publish_assessment', { id }, () => {
        closePublishModal();
        showToast('Assessment published successfully!', 'bg-emerald-600');
        location.reload();
    });
}

function copyCode() {
    const code = document.getElementById('publishCode').textContent;
    navigator.clipboard.writeText(code).then(() => showToast('Access code copied!', 'bg-emerald-600'));
}

function unpublishAssessment(id) {
    apiCall('unpublish_assessment', { id }, () => {
        showToast('Assessment unpublished successfully!', 'bg-amber-600');
        location.reload();
    });
}

function generateNewCode(id) {
    apiCall('generate_access_code', { id }, (result) => {
        document.getElementById('popupCode').textContent = result.code;
        document.getElementById('codePopup').classList.remove('hidden');
        document.getElementById('codePopupOverlay').classList.remove('hidden');
        showToast('New access code generated!', 'bg-emerald-600');
    });
}

function closeCodePopup() {
    document.getElementById('codePopup').classList.add('hidden');
    document.getElementById('codePopupOverlay').classList.add('hidden');
    location.reload();
}

function copyPopupCode() {
    const code = document.getElementById('popupCode').textContent;
    navigator.clipboard.writeText(code).then(() => showToast('Code copied: ' + code, 'bg-emerald-600'));
}

document.getElementById('codePopupOverlay').addEventListener('click', closeCodePopup);

function deleteAssessment(id) {
    apiCall('delete_assessment', { id }, () => {
        assessments = assessments.filter(a => a.id !== id);
        renderAssessments();
        updateStats();
        showToast('Assessment deleted.', 'bg-emerald-600');
    });
}

function exportCSV(id) {
    apiCall('export_csv', { assessment_id: id }, (result) => {
        if (!result.data || result.data.length === 0) {
            showToast('No result records available to export', 'bg-amber-600');
            return;
        }
        
        let csv = 'Student Name,Student Code,Class,Total Answers,Correct Answers,Score (%),Status,Time Spent (min),Submitted At\n';
        result.data.forEach(row => {
            csv += `"${row.student_name}","${row.student_code}","${row.class_name || 'N/A'}",${row.total_answers || 0},${row.correct_answers || 0},${row.score_percentage || 0},"${row.session_status || 'N/A'}",${row.time_spent || 0},"${row.submitted_at || 'N/A'}"\n`;
        });
        
        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `${result.assessment_name.replace(/[^a-z0-9]/gi, '_').toLowerCase()}_results.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
        
        showToast('CSV export successful!', 'bg-emerald-600');
    });
}

function toggleAutoRefresh() {
    autoRefresh = !autoRefresh;
    const btn = document.getElementById('autoRefreshBtn');
    if (autoRefresh) {
        btn.innerHTML = '<i class="fa-regular fa-pause mr-1"></i> Auto';
        btn.classList.add('bg-emerald-100', 'text-emerald-700', 'border-emerald-300');
        refreshInterval = setInterval(refreshSessions, 10000);
        showToast('Live session auto-refresh enabled', 'bg-emerald-600');
    } else {
        btn.innerHTML = '<i class="fa-regular fa-play mr-1"></i> Auto';
        btn.classList.remove('bg-emerald-100', 'text-emerald-700', 'border-emerald-300');
        clearInterval(refreshInterval);
        showToast('Auto-refresh disabled', 'bg-slate-600');
    }
}

document.addEventListener('DOMContentLoaded', loadAssessments);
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
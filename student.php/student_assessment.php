<?php
// ============================================================
// STUDENT ASSESSMENT SYSTEM - FIXED & FULLY WORKING
// ============================================================
session_start();
error_reporting(0);
ini_set('display_errors', 0);

require_once '../db.php';

// ---------- CHECK STUDENT LOGIN ----------
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

$studentId = $_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
$studentCode = $_SESSION['student_code'] ?? '';

// Get student profile image
$profileImage = 'https://ui-avatars.com/api/?name=' . urlencode($studentName) . '&background=3b82f6&color=ffffff&size=128';
try {
    $stmt = $pdo->prepare("SELECT photo FROM students WHERE id = ?");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($student && !empty($student['photo'])) {
        $photoPath = ltrim(str_replace(['../', 'admin/', 'uploads/'], '', $student['photo']), './');
        $profileImage = '/nyacyina/admin/' . $photoPath;
        if (!file_exists($_SERVER['DOCUMENT_ROOT'] . $profileImage)) {
            $profileImage = 'https://ui-avatars.com/api/?name=' . urlencode($studentName) . '&background=3b82f6&color=ffffff&size=128';
        }
    }
} catch (Exception $e) {}

// ---------- FUNCTION TO SAVE MARKS TO TXT FILE ----------
function saveMarksToFile($studentId, $studentName, $assessmentId, $assessmentName, $score, $correct, $total, $earnedMarks, $maxMarks, $answers) {
    $logDir = __DIR__ . '/marks_logs/';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $date = date('Y-m-d H:i:s');
    $filename = $logDir . 'student_marks_' . date('Y-m-d') . '.txt';
    
    $entry = "========================================\n";
    $entry .= "DATE: " . $date . "\n";
    $entry .= "STUDENT ID: " . $studentId . "\n";
    $entry .= "STUDENT NAME: " . $studentName . "\n";
    $entry .= "STUDENT CODE: " . ($_SESSION['student_code'] ?? 'N/A') . "\n";
    $entry .= "ASSESSMENT ID: " . $assessmentId . "\n";
    $entry .= "ASSESSMENT NAME: " . $assessmentName . "\n";
    $entry .= "TOTAL MARKS: " . $earnedMarks . " / " . $maxMarks . " (" . $score . "%)\n";
    $entry .= "CORRECT ANSWERS: " . $correct . "/" . $total . " (5 Marks per question)\n";
    $entry .= "----------------------------------------\n";
    $entry .= "DETAILED ANSWERS:\n";
    
    foreach ($answers as $qId => $answer) {
        $entry .= "  Question " . $qId . ": Selected Option " . ($answer + 1) . "\n";
    }
    
    $entry .= "========================================\n\n";
    
    file_put_contents($filename, $entry, FILE_APPEND | LOCK_EX);
    
    $studentFile = $logDir . 'student_' . $studentId . '_marks.txt';
    $studentEntry = "[" . $date . "] Assessment: " . $assessmentName . " | Marks: " . $earnedMarks . "/" . $maxMarks . " (" . $score . "%) | " . $correct . "/" . $total . " correct\n";
    file_put_contents($studentFile, $studentEntry, FILE_APPEND | LOCK_EX);
}

// ---------- HANDLE AJAX REQUESTS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    
    $action = $_POST['action'] ?? '';
    $response = ['success' => false, 'message' => ''];

    // ---------- VERIFY ACCESS CODE ----------
    if ($action === 'verify_code') {
        $access_code = trim(strtoupper($_POST['access_code'] ?? ''));
        if (empty($access_code)) {
            $response['message'] = 'Please enter an access code.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    SELECT a.*, 
                           (SELECT COUNT(*) FROM questions WHERE assessment_id = a.id) as question_count,
                           (SELECT COUNT(*) FROM student_answers WHERE assessment_id = a.id AND student_id = :student_id) as answered_count,
                           (SELECT score_percentage FROM student_results WHERE assessment_id = a.id AND student_id = :student_id) as score
                    FROM assessments a
                    WHERE a.access_code = :code AND a.status = 'published'
                ");
                $stmt->execute([':code' => $access_code, ':student_id' => $studentId]);
                $assessment = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($assessment) {
                    $answered = (int)$assessment['answered_count'];
                    $questionCount = (int)$assessment['question_count'];
                    $isCompleted = $answered >= $questionCount && $questionCount > 0;
                    
                    if ($isCompleted) {
                        $response['message'] = 'You have already completed this assessment.';
                        $response['completed'] = true;
                        $response['score'] = $assessment['score'];
                        $response['earned_marks'] = ($assessment['score'] / 100) * ($questionCount * 5);
                        $response['max_marks'] = $questionCount * 5;
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO student_sessions (student_id, assessment_id, access_code, status, ip_address, user_agent)
                            VALUES (?, ?, ?, 'active', ?, ?)
                            ON DUPLICATE KEY UPDATE status = 'active', last_activity = NOW()
                        ");
                        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
                        $stmt->execute([$studentId, $assessment['id'], $access_code, $ip, $ua]);
                        
                        $response['success'] = true;
                        $response['assessment'] = $assessment;
                        $response['message'] = 'Code verified successfully!';
                    }
                } else {
                    $response['message'] = 'Invalid access code. Please check and try again.';
                }
            } catch (PDOException $e) {
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        }
        echo json_encode($response);
        exit;
    }

    // ---------- FETCH ASSESSMENT QUESTIONS ----------
    if ($action === 'fetch_questions') {
        $assessment_id = (int)($_POST['assessment_id'] ?? 0);
        try {
            $stmt = $pdo->prepare("SELECT * FROM questions WHERE assessment_id = ? ORDER BY id");
            $stmt->execute([$assessment_id]);
            $questions = $stmt->fetchAll();
            
            $assStmt = $pdo->prepare("SELECT name FROM assessments WHERE id = ?");
            $assStmt->execute([$assessment_id]);
            $assessment = $assStmt->fetch();
            
            $stmt = $pdo->prepare("UPDATE student_sessions SET status = 'in_progress', last_activity = NOW() WHERE student_id = ? AND assessment_id = ? AND status IN ('active', 'in_progress')");
            $stmt->execute([$studentId, $assessment_id]);
            
            echo json_encode([
                'success' => true,
                'questions' => $questions,
                'assessment_name' => $assessment['name'] ?? 'Assessment'
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }

    // ---------- SUBMIT ANSWERS, GRADE & RETURN FULL REVIEW DATA ----------
    if ($action === 'submit_answers') {
        $assessment_id = (int)($_POST['assessment_id'] ?? 0);
        $answers = $_POST['answers'] ?? [];

        if ($assessment_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid assessment data.']);
            exit();
        }

        try {
            $correct_count = 0;
            $detailedAnswers = [];
            $reviewData = [];

            $pdo->beginTransaction();

            $assStmt = $pdo->prepare("SELECT name FROM assessments WHERE id = ?");
            $assStmt->execute([$assessment_id]);
            $assessment = $assStmt->fetch();
            $assessmentName = $assessment['name'] ?? 'Unknown Assessment';

            $delStmt = $pdo->prepare("DELETE FROM student_answers WHERE assessment_id = ? AND student_id = ?");
            $delStmt->execute([$assessment_id, $studentId]);

            // FIXED: Removed non-existent session_id column to prevent database crash
            $insertStmt = $pdo->prepare("
                INSERT INTO student_answers (student_id, assessment_id, question_id, selected_option, is_correct)
                VALUES (?, ?, ?, ?, ?)
            ");

            // Look inside the questions table to fetch correct answers and options
            $qStmt = $pdo->prepare("SELECT * FROM questions WHERE assessment_id = ? ORDER BY id");
            $qStmt->execute([$assessment_id]);
            $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($questions as $q) {
                $qId = (int)$q['id'];
                $cAns = [];
                if (!empty($q['correct_answers'])) {
                    $decoded = json_decode($q['correct_answers'], true);
                    if (is_array($decoded)) {
                        $cAns = array_map('intval', $decoded);
                    } else {
                        $cAns = [(int)$q['correct_answers']];
                    }
                } else {
                    $cAns = [(int)$q['correct_answer']];
                }

                $selectedOpt = isset($answers[$qId]) ? (int)$answers[$qId] : -1;
                $is_correct = ($selectedOpt !== -1 && in_array($selectedOpt, $cAns)) ? 1 : 0;
                
                if ($is_correct) {
                    $correct_count++;
                }
                
                $detailedAnswers[$qId] = $selectedOpt;

                $insertStmt->execute([$studentId, $assessment_id, $qId, $selectedOpt, $is_correct]);

                // Prepare review payload for client view
                $reviewData[] = [
                    'id' => $qId,
                    'question_text' => $q['question_text'],
                    'option_a' => $q['option_a'],
                    'option_b' => $q['option_b'],
                    'option_c' => $q['option_c'],
                    'option_d' => $q['option_d'],
                    'option_e' => $q['option_e'],
                    'option_f' => $q['option_f'],
                    'selected_option' => $selectedOpt,
                    'correct_answers' => $cAns,
                    'is_correct' => $is_correct
                ];
            }

            // Calculate Marks (5 marks per question)
            $totalQuestionsCount = count($questions);
            $earned_marks = $correct_count * 5;
            $max_marks = $totalQuestionsCount * 5;
            $score_percentage = $max_marks > 0 ? round(($earned_marks / $max_marks) * 100) : 0;

            $resultStmt = $pdo->prepare("
                INSERT INTO student_results (student_id, assessment_id, total_questions, correct_answers, score_percentage)
                VALUES (?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                total_questions = ?, correct_answers = ?, score_percentage = ?
            ");
            $resultStmt->execute([
                $studentId, $assessment_id, $max_marks, $earned_marks, $score_percentage,
                $max_marks, $earned_marks, $score_percentage
            ]);

            $updStmt = $pdo->prepare("UPDATE student_sessions SET status = 'completed', completed_at = NOW() WHERE student_id = ? AND assessment_id = ? AND status IN ('active', 'in_progress')");
            $updStmt->execute([$studentId, $assessment_id]);

            $pdo->commit();

            saveMarksToFile(
                $studentId,
                $studentName,
                $assessment_id,
                $assessmentName,
                $score_percentage,
                $correct_count,
                $totalQuestionsCount,
                $earned_marks,
                $max_marks,
                $detailedAnswers
            );

            echo json_encode([
                'success' => true,
                'message' => 'Answers submitted and graded successfully!',
                'score' => $score_percentage,
                'correct' => $correct_count,
                'total' => $totalQuestionsCount,
                'earned_marks' => $earned_marks,
                'max_marks' => $max_marks,
                'review_data' => $reviewData
            ]);
        } catch (PDOException $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Student Assessment · KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #e8f0fe;
            min-height: 100vh;
            padding: 1rem;
            background-image: 
                radial-gradient(ellipse at 10% 20%, rgba(59, 130, 246, 0.05) 0%, transparent 50%),
                radial-gradient(ellipse at 90% 80%, rgba(59, 130, 246, 0.05) 0%, transparent 50%);
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.06);
            border-radius: 1.25rem;
        }
        .glass-card-strong {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(24px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            box-shadow: 0 8px 32px rgba(31, 38, 135, 0.08);
            border-radius: 1.25rem;
        }
        .btn-primary {
            background: #1e293b;
            color: white;
            font-weight: 700;
            padding: 0.6rem 1.5rem;
            border-radius: 9999px;
            font-size: 0.85rem;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(30,41,59,0.15);
        }
        .btn-primary:hover { background: #0f172a; transform: scale(0.97); }
        .btn-success {
            background: #10b981;
            color: white;
            font-weight: 700;
            padding: 0.6rem 1.5rem;
            border-radius: 9999px;
            font-size: 0.85rem;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(16,185,129,0.2);
        }
        .btn-success:hover { background: #059669; transform: scale(0.97); }
        .btn-outline {
            background: rgba(255,255,255,0.7);
            border: 1px solid rgba(226,232,240,0.8);
            font-weight: 600;
            padding: 0.5rem 1.2rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            color: #334155;
            transition: all 0.2s;
            cursor: pointer;
            backdrop-filter: blur(4px);
        }
        .btn-outline:hover { background: rgba(255,255,255,0.9); border-color: #94a3b8; }
        .profile-image { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; border: 2px solid rgba(255,255,255,0.9); box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .hidden { display: none !important; }
        .option-btn {
            display: block;
            width: 100%;
            text-align: left;
            padding: 0.7rem 1rem;
            border-radius: 0.75rem;
            background: rgba(248, 250, 252, 0.8);
            border: 1.5px solid rgba(233, 237, 242, 0.8);
            margin-bottom: 0.5rem;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.15s;
        }
        .option-btn:hover { background: rgba(241, 245, 249, 0.9); border-color: #cbd5e1; }
        .option-btn.selected { background: #1e293b; color: white; border-color: #1e293b; box-shadow: 0 4px 12px rgba(30,41,59,0.15); }
        
        /* Review styling */
        .review-option {
            display: block;
            width: 100%;
            text-align: left;
            padding: 0.65rem 0.9rem;
            border-radius: 0.75rem;
            margin-bottom: 0.4rem;
            font-weight: 600;
            font-size: 0.82rem;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            color: #334155;
        }
        .review-option.student-correct { background: #dcfce7; border-color: #22c55e; color: #166534; }
        .review-option.student-incorrect { background: #fee2e2; border-color: #ef4444; color: #991b1b; }
        .review-option.missed-correct { background: #f0fdf4; border-color: #86efac; color: #15803d; border-style: dashed; }

        @keyframes slideIn { from { opacity: 0; transform: translateY(20px) scale(0.96); } to { opacity: 1; transform: translateY(0) scale(1); } }
        .slide-in { animation: slideIn 0.3s ease-out; }
        .code-input {
            font-size: 2rem;
            letter-spacing: 0.5rem;
            text-transform: uppercase;
            text-align: center;
            font-weight: 800;
            background: rgba(255,255,255,0.8);
            border: 2px solid rgba(226,232,240,0.8);
            border-radius: 1rem;
            padding: 0.75rem 1rem;
            width: 100%;
            max-width: 280px;
            transition: all 0.2s;
        }
        .code-input:focus {
            outline: none;
            border-color: #1e293b;
            box-shadow: 0 0 0 4px rgba(30,41,59,0.1);
            background: rgba(255,255,255,0.95);
        }
        .timer-display { font-size: 1.5rem; font-weight: 800; color: #1e293b; font-variant-numeric: tabular-nums; }
        @media (max-width: 640px) {
            body { padding: 0.5rem; }
            .profile-image { width: 36px; height: 36px; }
            .code-input { font-size: 1.5rem; max-width: 200px; }
            .timer-display { font-size: 1.2rem; }
        }
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-thumb { background: rgba(148,163,184,0.3); border-radius: 10px; }
    </style>
</head>
<body>

<div class="max-w-[650px] mx-auto relative">

    <!-- Header -->
    <header class="glass-card p-4 flex flex-wrap justify-between items-center gap-3 mb-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-gradient-to-br from-blue-600 to-blue-700 rounded-xl flex items-center justify-center text-white text-sm font-bold shadow-lg shadow-blue-500/20">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div>
                <h1 class="text-base font-black text-slate-900 tracking-tight">Assessment System</h1>
                <p class="text-[10px] font-medium text-slate-500">
                    <i class="fa-regular fa-user mr-1"></i><?php echo htmlspecialchars($studentName); ?>
                </p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="glass-card px-3 py-1.5 text-[10px] font-bold text-slate-600 flex items-center gap-2">
                <i class="fa-regular fa-id-card text-blue-500"></i>
                <span><?php echo htmlspecialchars($studentCode); ?></span>
            </div>
            <img src="<?php echo $profileImage; ?>" alt="Profile" class="profile-image" onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($studentName); ?>&background=3b82f6&color=ffffff&size=128'">
        </div>
    </header>

    <!-- ========== CODE ENTRY SECTION ========== -->
    <div id="codeEntrySection" class="glass-card-strong p-6 text-center slide-in">
        <div class="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fa-solid fa-key text-blue-600 text-3xl"></i>
        </div>
        <h2 class="text-xl font-black text-slate-900">Enter Access Code</h2>
        <p class="text-sm text-slate-500 mt-1">Each question carries 5 marks</p>
        
        <div class="mt-6">
            <input type="text" id="accessCodeInput" class="code-input" placeholder="------" maxlength="8" autofocus>
            <div id="codeError" class="hidden text-rose-600 text-xs font-semibold mt-2">
                <i class="fa-regular fa-circle-exclamation mr-1"></i> Invalid code. Please try again.
            </div>
            <button id="verifyCodeBtn" class="btn-primary mt-4 w-full max-w-xs">
                <i class="fa-regular fa-check mr-2"></i> Verify Code
            </button>
        </div>
    </div>

    <!-- ========== ASSESSMENT VIEWER ========== -->
    <div id="assessmentViewer" class="hidden">
        <div class="glass-card-strong p-4 slide-in">
            <div class="flex justify-between items-center mb-3">
                <div>
                    <h3 id="assessmentTitle" class="text-sm font-extrabold text-slate-800">Assessment</h3>
                    <p id="assessmentProgress" class="text-[10px] font-medium text-slate-400">Question 1 of 1</p>
                </div>
                <div class="flex items-center gap-3">
                    <div id="timerDisplay" class="timer-display font-bold text-slate-700">
                        <i class="fa-regular fa-clock mr-1 text-slate-400"></i>
                        <span id="timerSeconds">00</span>:<span id="timerMinutes">00</span>
                    </div>
                    <button id="exitAssessmentBtn" class="text-rose-500 hover:text-rose-600 text-sm font-bold">
                        <i class="fa-regular fa-right-from-bracket"></i>
                    </button>
                </div>
            </div>

            <div id="questionArea">
                <p id="questionText" class="text-base font-bold text-slate-900 mb-4">Loading question...</p>
                <div id="optionsContainer" class="space-y-2"></div>
            </div>

            <!-- Detailed Results & Review Area -->
            <div id="resultArea" class="hidden py-2">
                <div class="text-center p-4 bg-slate-50 rounded-xl mb-4">
                    <div class="text-4xl mb-2" id="resultEmoji">🎉</div>
                    <h4 class="text-xl font-black text-slate-900" id="resultMarks">0 / 0 Marks</h4>
                    <p class="text-xs text-slate-500 font-medium mt-1" id="resultDetails">0 / 0 correct</p>
                </div>
                
                <h5 class="text-sm font-bold text-slate-800 mb-3 px-1"><i class="fa-regular fa-list-check mr-2 text-blue-600"></i> Question Review & Correct Answers:</h5>
                <div id="reviewListContainer" class="space-y-4 max-h-[500px] overflow-y-auto pr-1"></div>
                
                <button id="closeResultBtn" class="btn-primary mt-6 w-full">Back to Dashboard</button>
            </div>

            <div id="navigationControls" class="flex justify-between items-center mt-4 pt-3 border-t border-slate-200/60">
                <button id="prevBtn" class="btn-outline text-xs py-1.5 px-4"><i class="fa-regular fa-arrow-left mr-1"></i> Prev</button>
                <span id="questionCounter" class="text-xs font-bold text-slate-400">1 / 1</span>
                <button id="nextBtn" class="btn-primary text-xs py-1.5 px-4">Next <i class="fa-regular fa-arrow-right ml-1"></i></button>
            </div>
            <button id="submitBtn" class="btn-success w-full mt-3 text-sm hidden">
                <i class="fa-regular fa-check mr-2"></i> Submit & Grade Answers
            </button>
        </div>
    </div>

    <!-- ========== COMPLETED VIEW ========== -->
    <div id="completedView" class="hidden glass-card-strong p-6 text-center slide-in">
        <div class="w-20 h-20 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <i class="fa-solid fa-check-circle text-emerald-600 text-3xl"></i>
        </div>
        <h2 class="text-xl font-black text-slate-900">Assessment Already Completed!</h2>
        <div class="mt-6 p-4 bg-slate-50 rounded-xl">
            <p class="text-sm font-bold text-slate-700">Your Total Marks</p>
            <p class="text-3xl font-black text-slate-900" id="completedMarks">0 / 0 Marks</p>
        </div>
        <button onclick="window.location.href='student_dashboard.php'" class="btn-primary mt-4">
            <i class="fa-regular fa-arrow-left mr-2"></i> Back to Dashboard
        </button>
    </div>

    <!-- Footer -->
    <div class="text-center text-[10px] text-slate-400 font-medium py-4 mt-4">
        KIVUHILLS ACADEMY · Student Assessment System (5 Marks per Question)
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="fixed bottom-6 right-6 z-[1000] hidden px-5 py-3 rounded-xl shadow-2xl text-white text-xs font-bold bg-slate-800 transition-all"></div>

<script>
let currentQuestions = [];
let currentIndex = 0;
let selectedAnswers = {};
let hasSubmitted = false;
let currentAssessmentId = null;
let timerInterval = null;
let autoAdvanceTimers = [];
let isSubmitting = false;

// DOM elements
const codeEntrySection = document.getElementById('codeEntrySection');
const assessmentViewer = document.getElementById('assessmentViewer');
const completedView = document.getElementById('completedView');
const accessCodeInput = document.getElementById('accessCodeInput');
const verifyCodeBtn = document.getElementById('verifyCodeBtn');
const codeError = document.getElementById('codeError');
const assessmentTitle = document.getElementById('assessmentTitle');
const assessmentProgress = document.getElementById('assessmentProgress');
const questionText = document.getElementById('questionText');
const optionsContainer = document.getElementById('optionsContainer');
const questionCounter = document.getElementById('questionCounter');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const submitBtn = document.getElementById('submitBtn');
const timerSeconds = document.getElementById('timerSeconds');
const timerMinutes = document.getElementById('timerMinutes');
const resultArea = document.getElementById('resultArea');
const questionArea = document.getElementById('questionArea');
const resultEmoji = document.getElementById('resultEmoji');
const resultMarks = document.getElementById('resultMarks');
const resultDetails = document.getElementById('resultDetails');
const reviewListContainer = document.getElementById('reviewListContainer');
const navigationControls = document.getElementById('navigationControls');
const closeResultBtn = document.getElementById('closeResultBtn');
const exitBtn = document.getElementById('exitAssessmentBtn');
const completedMarks = document.getElementById('completedMarks');

function showToast(msg, bg = 'bg-slate-800') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = `fixed bottom-6 right-6 z-[1000] px-5 py-3 rounded-xl shadow-2xl text-white text-xs font-bold ${bg} transition-all`;
    t.classList.remove('hidden');
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.add('hidden'), 4000);
}

function apiCall(action, data, callback) {
    const formData = new FormData();
    formData.append('action', action);
    for (let key in data) {
        if (data.hasOwnProperty(key)) {
            if (Array.isArray(data[key])) {
                data[key].forEach((val, i) => formData.append(`${key}[]`, val));
            } else {
                formData.append(key, data[key]);
            }
        }
    }
    fetch(window.location.href, { method: 'POST', body: formData })
        .then(res => res.json())
        .then(result => {
            if (result.success) callback(result);
            else showToast(result.message || 'Error', 'bg-rose-600');
        })
        .catch(err => {
            console.error('API Error:', err);
            showToast('Network error: ' + err.message, 'bg-rose-600');
        });
}

function verifyCode() {
    const code = accessCodeInput.value.trim().toUpperCase();
    if (code.length < 4) {
        codeError.classList.remove('hidden');
        codeError.textContent = 'Please enter a valid access code';
        return;
    }
    
    codeError.classList.add('hidden');
    verifyCodeBtn.disabled = true;
    verifyCodeBtn.innerHTML = '<i class="fa-regular fa-spinner fa-spin mr-2"></i> Verifying...';
    
    apiCall('verify_code', { access_code: code }, function(result) {
        verifyCodeBtn.disabled = false;
        verifyCodeBtn.innerHTML = '<i class="fa-regular fa-check mr-2"></i> Verify Code';
        
        if (result.completed) {
            codeEntrySection.classList.add('hidden');
            completedView.classList.remove('hidden');
            completedMarks.textContent = `${result.earned_marks} / ${result.max_marks} Marks (${result.score}%)`;
            return;
        }
        
        if (result.success) {
            const assessment = result.assessment;
            currentAssessmentId = assessment.id;
            codeEntrySection.classList.add('hidden');
            assessmentViewer.classList.remove('hidden');
            assessmentTitle.textContent = assessment.name;
            loadQuestions(assessment.id);
            showToast('Access granted! Each question is 5 marks.', 'bg-emerald-600');
        } else {
            codeError.classList.remove('hidden');
            codeError.textContent = result.message || 'Invalid access code.';
            accessCodeInput.value = '';
            accessCodeInput.focus();
        }
    });
}

function loadQuestions(assessmentId) {
    apiCall('fetch_questions', { assessment_id: assessmentId }, function(result) {
        currentQuestions = result.questions || [];
        if (currentQuestions.length === 0) {
            showToast('This assessment has no questions.', 'bg-amber-600');
            return;
        }
        
        const savedKey = `assessment_answers_${assessmentId}`;
        const localSaved = localStorage.getItem(savedKey);
        if (localSaved) {
            try {
                selectedAnswers = JSON.parse(localSaved) || {};
            } catch(e) {
                selectedAnswers = {};
            }
        } else {
            selectedAnswers = {};
        }

        currentIndex = 0;
        hasSubmitted = false;
        isSubmitting = false;
        resultArea.classList.add('hidden');
        questionArea.classList.remove('hidden');
        navigationControls.classList.remove('hidden');
        submitBtn.classList.add('hidden');
        startTimer();
        renderQuestion();
        startAutoAdvance();
    });
}

function renderQuestion() {
    if (!currentQuestions.length || currentIndex >= currentQuestions.length) return;

    const q = currentQuestions[currentIndex];
    questionText.textContent = q.question_text;
    assessmentProgress.textContent = `Question ${currentIndex+1} of ${currentQuestions.length} (5 Marks)`;
    questionCounter.textContent = `${currentIndex+1} / ${currentQuestions.length}`;

    const optionKeys = ['option_a', 'option_b', 'option_c', 'option_d', 'option_e', 'option_f'];
    let optionsHtml = '';
    let optIndex = 0;

    optionKeys.forEach((key, idx) => {
        const val = q[key];
        if (val && val.trim() !== '' && val !== 'NULL') {
            const letter = String.fromCharCode(65 + idx);
            const isSelected = selectedAnswers[q.id] === optIndex;
            optionsHtml += `
                <button class="option-btn ${isSelected ? 'selected' : ''}" data-qid="${q.id}" data-opt="${optIndex}">
                    <span class="font-bold text-slate-400 mr-2">${letter}.</span> ${val}
                    ${isSelected ? ' <i class="fa-regular fa-check float-right mt-0.5"></i>' : ''}
                </button>
            `;
            optIndex++;
        }
    });

    optionsContainer.innerHTML = optionsHtml;

    document.querySelectorAll('.option-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if (hasSubmitted || isSubmitting) return;
            const qid = parseInt(this.dataset.qid);
            const opt = parseInt(this.dataset.opt);
            
            if (selectedAnswers[qid] === opt) {
                delete selectedAnswers[qid];
            } else {
                selectedAnswers[qid] = opt;
            }
            
            if (currentAssessmentId) {
                localStorage.setItem(`assessment_answers_${currentAssessmentId}`, JSON.stringify(selectedAnswers));
            }
            
            renderQuestion();
        });
    });

    prevBtn.disabled = (currentIndex === 0);
    prevBtn.style.opacity = currentIndex === 0 ? '0.4' : '1';
    nextBtn.textContent = currentIndex === currentQuestions.length - 1 ? 'Finish' : 'Next';
    nextBtn.style.display = 'block';
    submitBtn.classList.add('hidden');
}

prevBtn.addEventListener('click', function() {
    if (currentIndex > 0 && !hasSubmitted) { currentIndex--; renderQuestion(); }
});

nextBtn.addEventListener('click', function() {
    if (hasSubmitted || isSubmitting) return;
    if (currentIndex < currentQuestions.length - 1) {
        currentIndex++;
        renderQuestion();
    } else {
        const answered = Object.keys(selectedAnswers).length;
        if (answered > 0) {
            submitBtn.classList.remove('hidden');
            submitBtn.style.display = 'block';
            nextBtn.style.display = 'none';
        } else {
            showToast('Please select at least one answer.', 'bg-amber-600');
        }
    }
});

submitBtn.addEventListener('click', function() {
    if (isSubmitting || hasSubmitted) return;
    
    const totalQuestions = currentQuestions.length;
    const answered = Object.keys(selectedAnswers).length;

    if (answered < totalQuestions) {
        if (!confirm(`You have answered ${answered} of ${totalQuestions} questions. Submit anyway?`)) return;
    }

    isSubmitting = true;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fa-regular fa-spinner fa-spin mr-2"></i> Grading & Submitting...';

    const answers = {};
    for (let qid in selectedAnswers) answers[qid] = selectedAnswers[qid];

    apiCall('submit_answers', {
        assessment_id: currentAssessmentId,
        answers: answers
    }, function(result) {
        hasSubmitted = true;
        isSubmitting = false;
        submitBtn.classList.add('hidden');
        stopTimer();
        clearAutoAdvance();
        
        if (currentAssessmentId) {
            localStorage.removeItem(`assessment_answers_${currentAssessmentId}`);
        }
        
        questionArea.classList.add('hidden');
        navigationControls.classList.add('hidden');
        resultArea.classList.remove('hidden');
        
        if (result.score >= 80) resultEmoji.textContent = '🎉';
        else if (result.score >= 50) resultEmoji.textContent = '😊';
        else resultEmoji.textContent = '📚';

        resultMarks.textContent = `${result.earned_marks} / ${result.max_marks} Marks (${result.score}%)`;
        resultDetails.textContent = `${result.correct} / ${result.total} questions correct (5 Marks each)`;
        
        renderReviewList(result.review_data);
        
        showToast('Assessment submitted and graded successfully!', 'bg-emerald-600');
    });
});

function renderReviewList(reviewData) {
    let html = '';
    reviewData.forEach((q, idx) => {
        const optionKeys = ['option_a', 'option_b', 'option_c', 'option_d', 'option_e', 'option_f'];
        let optionsReviewHtml = '';
        let optIdx = 0;

        optionKeys.forEach(key => {
            const val = q[key];
            if (val && val.trim() !== '' && val !== 'NULL') {
                const letter = String.fromCharCode(65 + optIdx);
                const isChosen = (q.selected_option === optIdx);
                const isCorrectAns = q.correct_answers.includes(optIdx);

                let optionClass = 'review-option';
                let badge = '';

                if (isChosen && isCorrectAns) {
                    optionClass += ' student-correct';
                    badge = '<span class="float-right text-emerald-600 font-bold"><i class="fa-regular fa-check-circle mr-1"></i> Your Choice (Correct)</span>';
                } else if (isChosen && !isCorrectAns) {
                    optionClass += ' student-incorrect';
                    badge = '<span class="float-right text-rose-600 font-bold"><i class="fa-regular fa-xmark-circle mr-1"></i> Your Choice (Incorrect)</span>';
                } else if (!isChosen && isCorrectAns) {
                    optionClass += ' missed-correct';
                    badge = '<span class="float-right text-emerald-700 font-bold"><i class="fa-regular fa-check mr-1"></i> Correct Answer</span>';
                }

                optionsReviewHtml += `
                    <div class="${optionClass}">
                        <span class="font-bold mr-2">${letter}.</span> ${val} ${badge}
                    </div>
                `;
                optIdx++;
            }
        });

        const statusBadge = q.is_correct 
            ? '<span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded-full text-[10px] font-bold"><i class="fa-regular fa-check mr-1"></i> +5 Marks</span>'
            : '<span class="px-2 py-0.5 bg-rose-100 text-rose-700 rounded-full text-[10px] font-bold"><i class="fa-regular fa-xmark mr-1"></i> 0 Marks</span>';

        html += `
            <div class="p-4 bg-white rounded-xl border border-slate-200 shadow-sm">
                <div class="flex justify-between items-start gap-2 mb-2">
                    <p class="text-xs font-extrabold text-slate-800">Q${idx+1}. ${q.question_text}</p>
                    ${statusBadge}
                </div>
                <div class="space-y-1 mt-2">${optionsReviewHtml}</div>
            </div>
        `;
    });
    reviewListContainer.innerHTML = html;
}

closeResultBtn.addEventListener('click', function() {
    window.location.href = 'student_dashboard.php';
});

function startTimer() {
    let seconds = 0;
    timerInterval = setInterval(function() {
        seconds++;
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        timerMinutes.textContent = String(mins).padStart(2, '0');
        timerSeconds.textContent = String(secs).padStart(2, '0');
    }, 1000);
}

function stopTimer() {
    if (timerInterval) clearInterval(timerInterval);
}

function startAutoAdvance() {
    clearAutoAdvance();
    currentQuestions.forEach((q, idx) => {
        const timeLimit = parseInt(q.time_limit) || 0;
        if (timeLimit > 0) {
            const timer = setTimeout(function() {
                if (currentIndex === idx && !hasSubmitted && !isSubmitting) {
                    if (currentIndex < currentQuestions.length - 1) {
                        currentIndex++;
                        renderQuestion();
                        showToast('⏱ Time limit reached for this question!', 'bg-amber-600');
                    } else {
                        if (!hasSubmitted) submitBtn.click();
                    }
                }
            }, timeLimit * 1000);
            autoAdvanceTimers.push(timer);
        }
    });
}

function clearAutoAdvance() {
    autoAdvanceTimers.forEach(timer => clearTimeout(timer));
    autoAdvanceTimers = [];
}

exitBtn.addEventListener('click', function() {
    if (hasSubmitted || confirm('Are you sure you want to exit?')) {
        window.location.href = 'student_dashboard.php';
    }
});

accessCodeInput.focus();
verifyCodeBtn.addEventListener('click', verifyCode);
accessCodeInput.addEventListener('input', function() { this.value = this.value.toUpperCase(); });
accessCodeInput.addEventListener('keydown', function(e) { if (e.key === 'Enter') { e.preventDefault(); verifyCode(); } });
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
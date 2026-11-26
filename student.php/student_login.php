<?php
header('Location: /nyacyina/login.php');
exit;

session_start();

// ============================================================
// SIMPLIFIED STUDENT LOGIN PAGE
// ============================================================

require_once '../db.php';

$error = '';

// ---------- HANDLE LOGIN ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $school_code = trim($_POST['school_code'] ?? '');

    if (empty($username) || empty($school_code)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT s.*, c.class_name 
                FROM students s
                LEFT JOIN classes c ON s.class_id = c.id
                WHERE s.username = :username AND s.student_code = :school_code
            ");
            $stmt->execute([':username' => $username, ':school_code' => $school_code]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student) {
                // Login successful - no password needed
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['student_name'] = $student['student_name'];
                $_SESSION['student_username'] = $student['username'];
                $_SESSION['student_code'] = $student['student_code'];
                $_SESSION['class_id'] = $student['class_id'];
                $_SESSION['class_name'] = $student['class_name'] ?? '';
                
                header("Location: student_dashboard.php");
                exit();
            } else {
                $error = 'Invalid username or school code. Please try again.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Student Login · KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #e8f0fe;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background-image: 
                radial-gradient(ellipse at 10% 20%, rgba(59, 130, 246, 0.08) 0%, transparent 50%),
                radial-gradient(ellipse at 90% 80%, rgba(59, 130, 246, 0.08) 0%, transparent 50%);
        }
        .auth-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 1.5rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.08);
            max-width: 420px;
            width: 100%;
            padding: 2rem;
        }
        .logo-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #1e293b, #334155);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
            margin: 0 auto 1rem;
            box-shadow: 0 8px 24px rgba(30,41,59,0.15);
        }
        input {
            background: rgba(255,255,255,0.8);
            border: 1px solid rgba(226, 232, 240, 0.8);
            border-radius: 0.75rem;
            padding: 0.7rem 1rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: #0f172a;
            transition: all 0.2s;
            width: 100%;
        }
        input:focus {
            outline: none;
            border-color: #1e293b;
            box-shadow: 0 0 0 3px rgba(30,41,59,0.1);
            background: rgba(255,255,255,0.95);
        }
        .btn-primary {
            background: #1e293b;
            color: white;
            font-weight: 700;
            padding: 0.7rem 1.8rem;
            border-radius: 9999px;
            font-size: 0.85rem;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            width: 100%;
            box-shadow: 0 8px 20px rgba(30,41,59,0.15);
        }
        .btn-primary:hover { background: #0f172a; transform: scale(0.98); }
        .error-msg {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #991b1b;
            padding: 0.5rem 1rem;
            border-radius: 0.75rem;
            font-size: 0.8rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="logo-icon">
            <i class="fa-solid fa-graduation-cap"></i>
        </div>
        <h1 class="text-xl font-black text-slate-900 text-center">Student Login</h1>
        <p class="text-sm text-slate-500 text-center font-medium mb-6">Enter your credentials to access assessments</p>

        <?php if ($error): ?>
            <div class="error-msg mb-4 flex items-center gap-2">
                <i class="fa-regular fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="space-y-4">
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Username</label>
                    <input type="text" name="username" placeholder="Enter your username" required autofocus>
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">School Code</label>
                    <input type="text" name="school_code" placeholder="Enter your student code" required>
                    <p class="text-[10px] text-slate-400 mt-1.5 font-medium">Your school code was provided by your teacher</p>
                </div>
                <button type="submit" class="btn-primary">
                    <i class="fa-regular fa-arrow-right-to-bracket mr-2"></i> Sign In
                </button>
            </div>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-200/50 text-center">
            <p class="text-[10px] text-slate-400 font-medium">KIVUHILLS ACADEMY · Student Assessment Portal</p>
        </div>
    </div>
</body>
</html>
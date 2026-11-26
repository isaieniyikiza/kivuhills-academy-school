<?php
session_start();

require_once __DIR__ . '/db.php';

$roleSessions = [
    'admin' => ['admin_id'],
    'deputy' => ['deputy_id'],
    'teacher' => ['teacher_id'],
    'parent' => ['parent_id'],
    'accountant' => ['accountant_id'],
    'student' => ['student_id']
];

$dashboardByRole = [
    'admin' => 'admin/dashboard.php',
    'deputy' => 'deputy/deputy_dashboard.php',
    'teacher' => 'teacher/teacher_dashboard.php',
    'parent' => 'parent/parent_dashboard.php',
    'accountant' => 'accountant/accountant_dashboard.php',
    'student' => 'student.php/student_dashboard.php'
];

$activeRoles = [];
foreach ($roleSessions as $role => $sessionKeys) {
    foreach ($sessionKeys as $sessionKey) {
        if (!empty($_SESSION[$sessionKey])) {
            $activeRoles[] = $role;
            break;
        }
    }
}

if (count($activeRoles) === 1) {
    header('Location: ' . $dashboardByRole[$activeRoles[0]]);
    exit;
}

$message = '';
if (empty($_SESSION['unified_login_csrf'])) {
    $_SESSION['unified_login_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['unified_login_csrf'], $csrfToken)) {
        $message = 'Your sign-in session expired. Reload the page and try again.';
    } elseif ($username === '' || $password === '') {
        $message = 'Enter your username and password.';
    } else {
        try {
            $matches = [];

            $accountLookups = [
                'admin' => 'SELECT id, full_name, username, password FROM admins WHERE username = ?',
                'deputy' => 'SELECT d.id, d.full_name, d.username, d.password, d.category_id,
                                    d.profile_image, cc.category_name
                             FROM deputies d
                             LEFT JOIN class_categories cc ON cc.id = d.category_id
                             WHERE d.username = ?',
                'teacher' => 'SELECT id, full_name, username, password, profile_image
                              FROM teachers WHERE username = ?',
                'parent' => "SELECT id, username, password, student_id
                             FROM parents WHERE username = ? AND status = 'active'",
                'accountant' => "SELECT id, username, password, full_name, email, phone, profile_image
                                 FROM accountants WHERE username = ? AND status = 'active'"
            ];

            foreach ($accountLookups as $role => $lookup) {
                $statement = $pdo->prepare($lookup);
                $statement->execute([$username]);
                foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $account) {
                    if (isset($account['password']) && password_verify($password, $account['password'])) {
                        $matches[] = ['role' => $role, 'account' => $account];
                    }
                }
            }

            $studentStatement = $pdo->prepare(
                'SELECT s.id, s.student_name, s.username, s.student_code, s.class_id, c.class_name
                 FROM students s
                 LEFT JOIN classes c ON c.id = s.class_id
                 WHERE s.username = ?'
            );
            $studentStatement->execute([$username]);
            foreach ($studentStatement->fetchAll(PDO::FETCH_ASSOC) as $student) {
                if (hash_equals((string) $student['student_code'], $password)) {
                    $matches[] = ['role' => 'student', 'account' => $student];
                }
            }

            if (count($matches) === 1) {
                $role = $matches[0]['role'];
                $account = $matches[0]['account'];

                session_regenerate_id(true);
                foreach ([
                    'admin_id', 'admin_name', 'username',
                    'deputy_id', 'deputy_name', 'deputy_username', 'deputy_profile_image', 'deputy_category_name',
                    'teacher_id', 'teacher_name', 'teacher_username', 'teacher_image',
                    'parent_id', 'parent_username', 'parent_student_id',
                    'accountant_id', 'accountant_username', 'accountant_name', 'accountant_email', 'accountant_phone', 'accountant_image', 'accountant_logged_in',
                    'student_id', 'student_name', 'student_username', 'student_code', 'class_id', 'class_name'
                ] as $key) {
                    unset($_SESSION[$key]);
                }

                if ($role === 'admin') {
                    $_SESSION['admin_id'] = (int) $account['id'];
                    $_SESSION['admin_name'] = $account['full_name'];
                    $_SESSION['username'] = $account['username'];
                } elseif ($role === 'deputy') {
                    $_SESSION['deputy_id'] = (int) $account['id'];
                    $_SESSION['deputy_name'] = $account['full_name'];
                    $_SESSION['deputy_username'] = $account['username'];
                    $_SESSION['deputy_profile_image'] = $account['profile_image'];
                    $_SESSION['deputy_category_name'] = $account['category_name'];
                } elseif ($role === 'teacher') {
                    $_SESSION['teacher_id'] = (int) $account['id'];
                    $_SESSION['teacher_name'] = $account['full_name'];
                    $_SESSION['teacher_username'] = $account['username'];
                    $_SESSION['teacher_image'] = $account['profile_image'];
                } elseif ($role === 'parent') {
                    $_SESSION['parent_id'] = (int) $account['id'];
                    $_SESSION['parent_username'] = $account['username'];
                    $_SESSION['parent_student_id'] = $account['student_id'];
                } elseif ($role === 'accountant') {
                    $_SESSION['accountant_id'] = (int) $account['id'];
                    $_SESSION['accountant_username'] = $account['username'];
                    $_SESSION['accountant_name'] = $account['full_name'];
                    $_SESSION['accountant_email'] = $account['email'];
                    $_SESSION['accountant_phone'] = $account['phone'];
                    $_SESSION['accountant_image'] = $account['profile_image'] ?? 'default.png';
                    $_SESSION['accountant_logged_in'] = true;
                    $updateLoginTime = $pdo->prepare('UPDATE accountants SET updated_at = NOW() WHERE id = ?');
                    $updateLoginTime->execute([(int) $account['id']]);
                } else {
                    $_SESSION['student_id'] = (int) $account['id'];
                    $_SESSION['student_name'] = $account['student_name'];
                    $_SESSION['student_username'] = $account['username'];
                    $_SESSION['student_code'] = $account['student_code'];
                    $_SESSION['class_id'] = $account['class_id'];
                    $_SESSION['class_name'] = $account['class_name'] ?? '';
                }

                unset($_SESSION['unified_login_csrf']);
                header('Location: ' . $dashboardByRole[$role]);
                exit;
            }

            if (count($matches) > 1) {
                $message = 'These credentials match more than one account. Please contact the school administrator.';
            } else {
                $message = 'The username or password is incorrect.';
            }
        } catch (Throwable $error) {
            error_log('Unified sign-in failed: ' . $error->getMessage());
            $message = 'Sign-in is temporarily unavailable. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · KIVUHILLS ACADEMY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; }

        body {
            width: 100%;
            min-height: 100vh;
            margin: 0;
            display: flex;
            color: #0f172a;
            background: #fff;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .brand-section {
            position: relative;
            display: flex;
            flex: 1 1 48%;
            min-height: 100vh;
            align-items: center;
            overflow: hidden;
            padding: clamp(42px, 8vw, 112px);
            color: #fff;
            background:
                radial-gradient(circle at 18% 18%, rgba(56,189,248,.18), transparent 34%),
                linear-gradient(135deg, #0b1e36 0%, #0d2847 58%, #123e62 100%);
        }

        .brand-section::before,
        .brand-section::after {
            content: '';
            position: absolute;
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 50%;
            pointer-events: none;
        }

        .brand-section::before { width: 580px; height: 580px; top: -260px; left: -180px; }
        .brand-section::after { width: 760px; height: 760px; right: -400px; bottom: -450px; }

        .brand-content { position: relative; z-index: 1; width: min(100%, 560px); }
        .school-mark {
            display: inline-flex;
            width: 58px;
            height: 58px;
            align-items: center;
            justify-content: center;
            margin-bottom: 30px;
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 18px;
            color: #fff;
            background: linear-gradient(135deg, #1496e8, #075da7);
            box-shadow: 0 14px 32px rgba(0,132,255,.25), inset 0 1px rgba(255,255,255,.3);
            font-size: 25px;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0 0 18px;
            color: #9bd9ff;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .19em;
            text-transform: uppercase;
        }

        .brand-title {
            max-width: 600px;
            margin: 0;
            color: #fff;
            font-size: clamp(2.35rem, 4.7vw, 4.35rem);
            font-weight: 800;
            letter-spacing: -.055em;
            line-height: 1.04;
        }

        .brand-title span { color: #49b7ff; }
        .brand-description { max-width: 490px; margin: 22px 0 30px; color: #b6c8dc; font-size: 14px; line-height: 1.85; }

        .role-list { display: flex; flex-wrap: wrap; gap: 9px; max-width: 500px; }
        .role-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 12px;
            border: 1px solid rgba(255,255,255,.13);
            border-radius: 999px;
            color: #dceaf8;
            background: rgba(255,255,255,.06);
            font-size: 10px;
            font-weight: 700;
            backdrop-filter: blur(12px);
        }
        .role-chip i { color: #69c5ff; }
        .brand-footer { position: absolute; z-index: 1; bottom: 30px; left: clamp(42px, 8vw, 112px); color: #8ea6be; font-size: 10px; font-weight: 600; letter-spacing: .04em; }

        .form-section {
            display: flex;
            flex: 1 1 52%;
            min-height: 100vh;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
            padding: 48px;
            background:
                radial-gradient(circle at 92% 8%, rgba(0,132,255,.055), transparent 28%),
                #fff;
        }

        .login-wrapper { width: min(100%, 430px); padding: 12px 0; }
        .logo-box { display: flex; align-items: center; gap: 11px; margin-bottom: 44px; }
        .logo-icon {
            display: grid;
            width: 43px;
            height: 43px;
            flex: 0 0 auto;
            place-items: center;
            border-radius: 14px;
            color: #fff;
            background: linear-gradient(135deg, #0b1e36, #0879c7);
            box-shadow: 0 8px 18px rgba(8,121,199,.2);
        }
        .logo-box span { color: #0b1e36; font-size: 14px; font-weight: 800; letter-spacing: .015em; }
        .form-header .eyebrow { margin-bottom: 10px; color: #0284c7; }
        .form-header h2 { margin: 0; color: #14283f; font-size: 30px; font-weight: 800; letter-spacing: -.04em; }
        .form-header p { margin: 8px 0 26px; color: #64748b; font-size: 13px; line-height: 1.65; }

        .alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 0 0 20px;
            padding: 13px 14px;
            border: 1px solid #fecaca;
            border-radius: 11px;
            color: #b42332;
            background: #fff5f5;
            font-size: 12px;
            font-weight: 700;
            line-height: 1.5;
        }
        .alert i { margin-top: 2px; }

        .input-group { margin-bottom: 19px; }
        .input-group label { display: block; margin-bottom: 8px; color: #334155; font-size: 11px; font-weight: 800; letter-spacing: .035em; }
        .input-wrap { position: relative; }
        .input-icon { position: absolute; top: 50%; left: 15px; color: #94a3b8; font-size: 13px; transform: translateY(-50%); pointer-events: none; }
        .input-group input {
            width: 100%;
            height: 49px;
            padding: 0 44px;
            border: 1px solid #d6e0ea;
            border-radius: 10px;
            outline: none;
            color: #10243b;
            background: #fff;
            font-family: inherit;
            font-size: 13px;
            transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
        }
        .input-group input::placeholder { color: #a0adbb; }
        .input-group input:focus { border-color: #168de0; background: #fff; box-shadow: 0 0 0 4px rgba(0,132,255,.12); }
        .password-toggle {
            position: absolute;
            top: 50%;
            right: 12px;
            display: grid;
            width: 30px;
            height: 30px;
            place-items: center;
            border: 0;
            border-radius: 8px;
            color: #7b8b9b;
            background: transparent;
            cursor: pointer;
            transform: translateY(-50%);
        }
        .password-toggle:hover { color: #0879c7; background: #eff8ff; }

        .form-note {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin: 5px 0 22px;
            padding: 11px 12px;
            border: 1px solid #e6f1f8;
            border-radius: 10px;
            color: #64748b;
            background: #f7fbfe;
            font-size: 10px;
            line-height: 1.6;
        }
        .form-note i { margin-top: 2px; color: #168de0; }

        .btn-group { display: flex; gap: 11px; }
        .submit-btn,
        .back-btn {
            display: inline-flex;
            min-height: 48px;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 0 18px;
            border: 1px solid transparent;
            border-radius: 10px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 800;
            text-decoration: none;
            transition: transform .18s ease, background .18s ease, box-shadow .18s ease;
        }
        .submit-btn { flex: 1; color: #fff; background: #087ed0; box-shadow: 0 8px 18px rgba(0,132,255,.2); cursor: pointer; }
        .submit-btn:hover { background: #006bc2; box-shadow: 0 11px 22px rgba(0,132,255,.27); transform: translateY(-1px); }
        .submit-btn:disabled { opacity: .75; cursor: wait; transform: none; }
        .back-btn { color: #475569; background: #fff; border-color: #d8e1e9; }
        .back-btn:hover { color: #0b1e36; background: #f4f8fb; transform: translateY(-1px); }
        .footer-text { margin-top: 30px; color: #94a3b8; font-size: 10px; text-align: center; }
        .footer-text a { color: #0879c7; font-weight: 800; text-decoration: none; }
        .footer-text a:hover { text-decoration: underline; }

        @media (max-width: 900px) {
            body { min-height: 100vh; flex-direction: column; background: #f8fafc; }
            .brand-section { flex: 0 0 auto; min-height: 245px; padding: 30px 7vw 34px; }
            .school-mark { width: 44px; height: 44px; margin-bottom: 17px; border-radius: 14px; font-size: 19px; }
            .eyebrow { margin-bottom: 8px; font-size: 9px; }
            .brand-title { font-size: clamp(1.8rem, 7vw, 2.65rem); }
            .brand-description { margin: 12px 0 0; font-size: 12px; line-height: 1.65; }
            .role-list, .brand-footer { display: none; }
            .form-section { flex: 1 0 auto; min-height: auto; padding: 38px 24px 28px; }
            .login-wrapper { max-width: 460px; }
            .logo-box { margin-bottom: 32px; }
        }

        @media (max-width: 480px) {
            .brand-section { min-height: 225px; padding: 25px 22px 29px; }
            .brand-title { font-size: 1.95rem; }
            .form-section { padding: 30px 22px 24px; }
            .logo-box { margin-bottom: 27px; }
            .form-header h2 { font-size: 27px; }
            .submit-btn, .back-btn { padding: 0 13px; font-size: 11px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition-duration: .01ms !important; scroll-behavior: auto !important; }
        }
    </style>
</head>
<body>
    <section class="brand-section" aria-label="Kivuhills Academy introduction">
        <div class="brand-content">
            <div class="school-mark"><i class="fa-solid fa-graduation-cap"></i></div>
            <p class="eyebrow"><i class="fa-solid fa-sparkles"></i> One school · One secure portal</p>
            <h1 class="brand-title">Welcome to<br><span>KIVUHILLS</span><br>ACADEMY</h1>
            <p class="brand-description">A connected school community for learning, family updates, academic insights, and school administration.</p>
            <div class="role-list" aria-label="Available school portals">
                <span class="role-chip"><i class="fa-solid fa-user-graduate"></i> Students</span>
                <span class="role-chip"><i class="fa-solid fa-people-roof"></i> Parents</span>
                <span class="role-chip"><i class="fa-solid fa-chalkboard-user"></i> Teachers</span>
                <span class="role-chip"><i class="fa-solid fa-user-shield"></i> School staff</span>
            </div>
        </div>
        <div class="brand-footer">LEARN · GROW · ACHIEVE</div>
    </section>

    <main class="form-section">
        <div class="login-wrapper">
            <div class="logo-box">
                <div class="logo-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                <span>KIVUHILLS ACADEMY</span>
            </div>

            <div class="form-header">
                <p class="eyebrow"><i class="fa-solid fa-lock"></i> Secure access</p>
                <h2>Sign in</h2>
                <p>Enter your school account details. We’ll take you directly to the right dashboard.</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert" role="alert"><i class="fa-solid fa-circle-exclamation"></i><span><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span></div>
            <?php endif; ?>

            <form id="loginForm" method="post" action="login.php" autocomplete="on">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['unified_login_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="input-group">
                    <label for="username">Username</label>
                    <div class="input-wrap">
                        <i class="input-icon fa-solid fa-user"></i>
                        <input id="username" name="username" type="text" placeholder="Enter your username" required autocomplete="username">
                    </div>
                </div>
                <div class="input-group">
                    <label for="password">Password or student school code</label>
                    <div class="input-wrap">
                        <i class="input-icon fa-solid fa-lock"></i>
                        <input id="password" name="password" type="password" placeholder="Enter your password or school code" required autocomplete="current-password">
                        <button class="password-toggle" id="passwordToggle" type="button" aria-label="Show password" aria-pressed="false">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-note"><i class="fa-solid fa-circle-info"></i><span>Students enter their school code here. Parents and staff enter their account password.</span></div>
                <div class="btn-group">
                    <a class="back-btn" href="index.php"><i class="fa-solid fa-arrow-left"></i> Back to home</a>
                    <button class="submit-btn" id="submitButton" type="submit"><i class="fa-solid fa-right-to-bracket"></i> Sign in</button>
                </div>
            </form>

            <div class="footer-text">&copy; <?= date('Y') ?> KIVUHILLS ACADEMY · <a href="index.php">School home</a></div>
        </div>
    </main>
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('passwordToggle');
        const loginForm = document.getElementById('loginForm');
        const submitButton = document.getElementById('submitButton');

        passwordToggle.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            passwordToggle.setAttribute('aria-pressed', String(showPassword));
            passwordToggle.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            passwordToggle.innerHTML = `<i class="fa-regular ${showPassword ? 'fa-eye-slash' : 'fa-eye'}"></i>`;
        });

        loginForm.addEventListener('submit', () => {
            if (!loginForm.reportValidity()) return;
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Signing in...';
        });
    </script>
</body>
</html>

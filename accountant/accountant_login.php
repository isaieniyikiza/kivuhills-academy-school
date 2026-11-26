<?php
header('Location: /nyacyina/login.php');
exit;

session_start();

// If already logged in, redirect to dashboard
if (isset($_SESSION['accountant_id'])) {
    header("Location: accountant_dashboard.php");
    exit();
}

// Include database connection
include "../db.php";

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error_message = "Please enter both username and password.";
    } else {
        // Get accountant from database
        $stmt = $pdo->prepare("SELECT * FROM accountants WHERE username = ?");
        $stmt->execute([$username]);
        $accountant = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($accountant) {
            // Check if account is active
            if ($accountant['status'] !== 'active') {
                $error_message = "Your account is inactive. Please contact the administrator.";
            } else {
                // Verify password
                if (password_verify($password, $accountant['password'])) {
                    // Set session variables
                    $_SESSION['accountant_id'] = $accountant['id'];
                    $_SESSION['accountant_username'] = $accountant['username'];
                    $_SESSION['accountant_name'] = $accountant['full_name'];
                    $_SESSION['accountant_email'] = $accountant['email'];
                    $_SESSION['accountant_phone'] = $accountant['phone'];
                    $_SESSION['accountant_image'] = $accountant['profile_image'] ?? 'default.png';
                    $_SESSION['accountant_logged_in'] = true;
                    
                    // Update timestamp upon login (using existing updated_at column)
                    $stmt = $pdo->prepare("UPDATE accountants SET updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$accountant['id']]);
                    
                    header("Location: accountant_dashboard.php");
                    exit();
                } else {
                    $error_message = "Invalid password. Please try again.";
                }
            }
        } else {
            $error_message = "Username not found. Please check your credentials.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accountant Portal - NextGen Tech</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            position: relative;
            overflow-x: hidden;
        }

        /* Ambient subtle background blur bubbles */
        .bg-shape-1 {
            position: absolute;
            width: 350px;
            height: 350px;
            border-radius: 50%;
            background: rgba(14, 165, 233, 0.15);
            filter: blur(80px);
            top: 10%;
            left: 15%;
            z-index: 0;
        }

        .bg-shape-2 {
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: rgba(99, 102, 241, 0.12);
            filter: blur(80px);
            bottom: 10%;
            right: 15%;
            z-index: 0;
        }

        .login-wrapper {
            width: 100%;
            max-width: 380px; /* Reduced card width for a compact, clean look */
            position: relative;
            z-index: 1;
        }

        /* White translucent glassmorphism card */
        .login-card {
            background: rgba(255, 255, 255, 0.75);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.8);
            border-radius: 24px;
            padding: 32px 28px 24px;
            box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.05),
                        0 0 15px rgba(255, 255, 255, 0.5) inset;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .logo-section {
            text-align: center;
            margin-bottom: 24px;
        }

        .logo-icon {
            width: 56px;
            height: 56px;
            background: linear-gradient(135deg, #0284c7, #2563eb);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 12px;
            font-size: 24px;
            color: white;
            box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.3);
        }

        .logo-section h1 {
            color: #0f172a;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.3px;
        }

        .logo-section p {
            color: #64748b;
            font-size: 13px;
            margin-top: 2px;
        }

        .message {
            padding: 10px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message.error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }

        .message.success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #16a34a;
        }

        /* Reduced size form inputs */
        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            color: #334155;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper .input-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 14px;
            transition: color 0.2s ease;
            pointer-events: none;
        }

        .form-group input {
            width: 100%;
            padding: 10px 14px 10px 40px; /* Compact padding */
            background: rgba(255, 255, 255, 0.8);
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            color: #0f172a;
            font-size: 13.5px;
            transition: all 0.2s ease;
            outline: none;
        }

        .form-group input::placeholder {
            color: #94a3b8;
            font-size: 13px;
        }

        .form-group input:focus {
            border-color: #0284c7;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(2, 132, 199, 0.12);
        }

        .form-group input:focus ~ .input-icon,
        .input-wrapper:focus-within .input-icon {
            color: #0284c7;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            cursor: pointer;
            background: none;
            border: none;
            padding: 4px;
            font-size: 13px;
            transition: color 0.2s ease;
        }

        .toggle-password:hover {
            color: #475569;
        }

        .form-options {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            margin-bottom: 20px;
        }

        .forgot-link {
            color: #0284c7;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .forgot-link:hover {
            color: #0369a1;
            text-decoration: underline;
        }

        .login-btn {
            width: 100%;
            padding: 11px;
            background: linear-gradient(135deg, #0284c7, #2563eb);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
        }

        .login-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(2, 132, 199, 0.35);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .login-btn .spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .login-btn.loading .spinner {
            display: block;
        }

        .login-btn.loading .btn-text,
        .login-btn.loading i {
            display: none;
        }

        .footer-text {
            text-align: center;
            color: #64748b;
            font-size: 12px;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid rgba(226, 232, 240, 0.6);
        }

        .footer-text a {
            color: #475569;
            text-decoration: none;
            font-weight: 500;
        }

        .footer-text a:hover {
            color: #0284c7;
        }

        .footer-text .divider {
            color: #cbd5e1;
            margin: 0 6px;
        }
    </style>
</head>
<body>

    <div class="bg-shape-1"></div>
    <div class="bg-shape-2"></div>

    <div class="login-wrapper">
        <div class="login-card">

            <div class="logo-section">
                <div class="logo-icon">
                    <i class="fa-solid fa-user-tie"></i>
                </div>
                <h1>Accountant Portal</h1>
                <p>Welcome back! Please sign in</p>
            </div>

            <?php if ($error_message): ?>
                <div class="message error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="message success">
                    <i class="fa-solid fa-circle-check"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm" autocomplete="off">
                <div class="form-group">
                    <label for="username">Username</label>
                    <div class="input-wrapper">
                        <input 
                            type="text" 
                            id="username" 
                            name="username" 
                            placeholder="Enter username" 
                            required 
                            value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                            autocomplete="username"
                        >
                        <i class="fa-regular fa-user input-icon"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Enter password" 
                            required
                            autocomplete="current-password"
                        >
                        <i class="fa-solid fa-lock input-icon"></i>
                        <button type="button" class="toggle-password" onclick="togglePassword()" aria-label="Toggle password visibility">
                            <i class="fa-regular fa-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="form-options">
                    <a href="#" class="forgot-link">Forgot password?</a>
                </div>

                <button type="submit" class="login-btn" id="loginBtn">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i>
                    <span class="btn-text">Sign In</span>
                    <span class="spinner"></span>
                </button>
            </form>

            <div class="footer-text">
                &copy; 2026 NextGen Tech
                <span class="divider">•</span>
                <a href="#">Privacy</a>
                <span class="divider">•</span>
                <a href="#">Terms</a>
            </div>

        </div>
    </div>

    <script>
        function togglePassword() {
            const password = document.getElementById('password');
            const icon = document.getElementById('toggleIcon');
            
            if (password.type === 'password') {
                password.type = 'text';
                icon.className = 'fa-regular fa-eye-slash';
            } else {
                password.type = 'password';
                icon.className = 'fa-regular fa-eye';
            }
        }

        document.getElementById('loginForm').addEventListener('submit', function() {
            const btn = document.getElementById('loginBtn');
            btn.classList.add('loading');
            btn.disabled = true;
        });

        setTimeout(() => {
            const messages = document.querySelectorAll('.message');
            messages.forEach(msg => {
                msg.style.transition = 'all 0.4s ease';
                msg.style.opacity = '0';
                msg.style.transform = 'translateY(-6px)';
                setTimeout(() => {
                    if (msg.parentNode) {
                        msg.style.display = 'none';
                    }
                }, 400);
            });
        }, 5000);

        document.addEventListener('DOMContentLoaded', function() {
            const usernameField = document.getElementById('username');
            if (usernameField && !usernameField.value) {
                usernameField.focus();
            }
        });
    </script>
</body>
</html>
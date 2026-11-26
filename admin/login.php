<?php
header('Location: /nyacyina/login.php');
exit;

session_start();
require '../db.php';

$message = "";

if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {

        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);

        if ($stmt->rowCount() == 1) {

            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if (password_verify($password, $admin['password'])) {

                // Regenerate session ID for security
                session_regenerate_id(true);

                unset($_SESSION['deputy_id'], $_SESSION['deputy_name'], $_SESSION['deputy_username']);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['username'] = $admin['username'];

                header("Location: dashboard.php");
                exit();

            } else {

                $message = "<div class='alert alert-danger'>Incorrect password.</div>";

            }

        } else {

            $message = "<div class='alert alert-danger'>Username not found.</div>";

        }

    } else {

        $message = "<div class='alert alert-danger'>Please fill in all fields.</div>";

    }

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | ESKIVUHILLS ACADEMY</title>
    <!-- Google Fonts & FontAwesome Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        body {
            height: 100vh;
            width: 100vw;
            display: flex;
            background-color: #ffffff;
            overflow: hidden;
        }

        /* --- Left Side (Hero Section) --- */
        .brand-section {
            flex: 1;
            background: linear-gradient(135deg, #0b1e36 0%, #0d2847 100%);
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 10% 8%;
            position: relative;
            overflow: hidden;
        }

        .brand-section::before {
            content: '';
            position: absolute;
            top: -20%;
            left: -20%;
            width: 500px;
            height: 500px;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 50%;
            pointer-events: none;
        }

        .decorative-shapes {
            position: absolute;
            bottom: -50px;
            right: -50px;
            display: flex;
            gap: 15px;
            opacity: 0.15;
            transform: rotate(-15deg);
        }

        .shape {
            width: 70px;
            height: 220px;
            background: #206bc4;
            border-radius: 40px;
        }

        .brand-content {
            position: relative;
            z-index: 2;
            max-width: 500px;
        }

        .brand-title {
            font-size: 2.8rem;
            font-weight: 700;
            line-height: 1.2;
            margin-bottom: 20px;
            color: #ffffff;
        }

        .brand-description {
            font-size: 1rem;
            color: #94a3b8;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .learn-more-btn {
            display: inline-block;
            padding: 12px 28px;
            background-color: #0084ff;
            color: #ffffff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            width: fit-content;
        }

        .learn-more-btn:hover {
            background-color: #006bcf;
            box-shadow: 0 4px 12px rgba(0, 132, 255, 0.3);
        }

        /* --- Right Side (Login Form Section) --- */
        .form-section {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            background-color: #ffffff;
            overflow-y: auto;
        }

        .login-wrapper {
            width: 100%;
            max-width: 420px;
        }

        .logo-box {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 24px;
        }

        .logo-box i {
            font-size: 2rem;
            color: #0084ff;
        }

        .logo-box span {
            font-size: 1.4rem;
            font-weight: 700;
            color: #0b1e36;
        }

        .form-header h2 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 6px;
        }

        .form-header p {
            color: #64748b;
            font-size: 0.9rem;
            margin-bottom: 24px;
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            font-size: 0.875rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 8px;
        }

        .input-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            color: #0f172a;
            outline: none;
            transition: all 0.2s ease;
        }

        .input-group input:focus {
            border-color: #0084ff;
            box-shadow: 0 0 0 3px rgba(0, 132, 255, 0.15);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            font-size: 0.875rem;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #475569;
            cursor: pointer;
        }

        .remember-me input {
            accent-color: #0084ff;
            width: 16px;
            height: 16px;
        }

        .forgot-pass {
            color: #0084ff;
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-pass:hover {
            text-decoration: underline;
        }

        /* --- Button Action Group --- */
        .btn-group {
            display: flex;
            gap: 12px;
            width: 100%;
        }

        .submit-btn {
            flex: 1;
            padding: 12px;
            background-color: #0084ff;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .submit-btn:hover {
            background-color: #006bcf;
        }

        .back-btn {
            flex: 1;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 12px;
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
        }

        .back-btn:hover {
            background-color: #e2e8f0;
            color: #1e293b;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 0.875rem;
            margin-bottom: 20px;
        }

        .alert-danger {
            background-color: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        .footer-text {
            margin-top: 32px;
            text-align: center;
            font-size: 0.85rem;
            color: #94a3b8;
        }

        @media (max-width: 900px) {
            body {
                flex-direction: column;
                overflow-y: auto;
            }

            .brand-section {
                display: none;
            }

            .form-section {
                height: 100vh;
                width: 100%;
            }
        }
    </style>
</head>
<body>

    <!-- Left Hero Section -->
    <div class="brand-section">
        <div class="brand-content">
            <h1 class="brand-title">Welcome to<br>ESKIVUHILLS ACADEMY</h1>
            <p class="brand-description">
                Manage academic records, track performance, and organize administrative workflows smoothly in one dedicated portal.
            </p>
            <a href="#" class="learn-more-btn">Learn More</a>
        </div>

        <div class="decorative-shapes">
            <div class="shape"></div>
            <div class="shape"></div>
            <div class="shape"></div>
        </div>
    </div>

    <!-- Right Login Section -->
    <div class="form-section">
        <div class="login-wrapper">
            
            <div class="logo-box">
                <i class="fa-solid fa-graduation-cap"></i>
                <span>ESKIVUHILLS ACADEMY</span>
            </div>

            <div class="form-header">
                <h2>Sign In</h2>
                <p>Your Admin Dashboard</p>
            </div>

            <?php echo $message; ?>

            <form method="POST" action="">
                <div class="input-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="Enter your username" 
                        required 
                        autocomplete="off"
                    >
                </div>

                <div class="input-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Enter your password" 
                        required
                    >
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember">
                        Remember this Device
                    </label>
                    <a href="#" class="forgot-pass">Forgot Password?</a>
                </div>

                <div class="btn-group">
                    <a href="/nyacyina/index.php" class="back-btn">
                        <i class="fa-solid fa-arrow-left"></i> Back
                    </a>
                    <button type="submit" name="login" class="submit-btn">
                        Sign In
                    </button>
                </div>
            </form>

            <p class="footer-text" style="margin-top:16px;">
                Deputy? <a href="../deputy/deputy_login.php" class="forgot-pass">Sign in to analytics</a>
            </p>

            <div class="footer-text">
                &copy; <?php echo date('Y'); ?> ESKIVUHILLS ACADEMY. All rights reserved.
            </div>

        </div>
    </div>

</body>
</html>
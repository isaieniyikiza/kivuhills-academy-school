<?php
header('Location: /nyacyina/login.php');
exit;

session_start();
require_once __DIR__ . '/../db.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $message = 'Your sign-in session expired. Reload the page and try again.';
    } elseif ($username === '' || $password === '') {
        $message = 'Enter your username and password.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'SELECT d.id, d.full_name, d.username, d.password, d.category_id,
                        d.profile_image, cc.category_name
                 FROM deputies d
                 LEFT JOIN class_categories cc ON cc.id = d.category_id
                 WHERE d.username = ?
                 LIMIT 1'
            );
            $stmt->execute([$username]);
            $deputy = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Deputy sign-in lookup failed: ' . $e->getMessage());
            $deputy = false;
            $message = 'Deputy sign-in is not configured. Please contact an administrator.';
        }

        if ($deputy && password_verify($password, $deputy['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['username']);
            $_SESSION['deputy_id'] = (int) $deputy['id'];
            $_SESSION['deputy_name'] = $deputy['full_name'];
            $_SESSION['deputy_username'] = $deputy['username'];
            $_SESSION['deputy_profile_image'] = $deputy['profile_image'];
            $_SESSION['deputy_category_name'] = $deputy['category_name'];
            header('Location: deputy_dashboard.php');
            exit();
        }
        if ($message === '') {
            $message = 'Invalid username or password.';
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
    <title>Deputy Sign In | Kivuhills Academy</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:linear-gradient(135deg,#0f172a,#075985);font-family:"Plus Jakarta Sans",sans-serif;padding:18px}
        main{width:100%;max-width:430px;background:#fff;border-radius:22px;padding:34px;box-shadow:0 24px 70px #02061755}
        h1{font-size:24px;margin:0 0 8px;color:#0f172a}p{color:#64748b;font-size:13px;line-height:1.6;margin:0 0 22px}
        label{display:block;font-size:12px;font-weight:700;color:#334155;margin:16px 0 6px}input{width:100%;padding:12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit}
        button{width:100%;padding:12px;margin-top:22px;background:#0284c7;color:#fff;border:0;border-radius:10px;font:inherit;font-weight:700;cursor:pointer}
        .error{background:#fee2e2;color:#991b1b;padding:11px;border-radius:9px;font-size:13px;margin-bottom:14px}
        a{display:block;text-align:center;margin-top:18px;color:#0369a1;text-decoration:none;font-size:13px;font-weight:700}
    </style>
</head>
<body><main>
    <h1>Deputy analytics</h1>
    <p>Sign in to review school performance, class comparisons, subject results, and student mark summaries.</p>
    <?php if ($message !== ''): ?><div class="error"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <label for="username">Username</label><input id="username" name="username" required autocomplete="username">
        <label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password">
        <button type="submit">Sign in</button>
    </form>
    <a href="../admin/admin_login.php">Administrator sign in</a>
</main></body>
</html>

<?php
header('Location: /nyacyina/login.php');
exit;

session_start();

require_once '../db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = 'Please enter username and password.';

    } else {

        $stmt = $pdo->prepare("
            SELECT *
            FROM parents
            WHERE username = ?
            AND status = 'active'
            LIMIT 1
        ");

        $stmt->execute([$username]);

        $parent = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $parent &&
            password_verify(
                $password,
                $parent['password']
            )
        ) {

            $_SESSION['parent_id'] = $parent['id'];

            $_SESSION['parent_username'] = $parent['username'];

            $_SESSION['parent_student_id'] = $parent['student_id'];

            header("Location: parent_dashboard.php");

            exit;

        } else {

            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Parent Login</title>

<script src="https://cdn.tailwindcss.com"></script>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
>

</head>

<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200 p-8">

    <div class="text-center mb-8">

        <div class="w-16 h-16 mx-auto bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center text-2xl">

            <i class="fa-solid fa-people-roof"></i>

        </div>

        <h1 class="text-2xl font-bold text-slate-800 mt-4">

            Parent Portal

        </h1>

        <p class="text-sm text-slate-500 mt-1">

            Login to view your student's academic report.

        </p>

    </div>


    <?php if ($error !== ''): ?>

        <div class="mb-5 p-3 bg-rose-50 border border-rose-200 text-rose-600 rounded-lg text-sm">

            <?= htmlspecialchars($error) ?>

        </div>

    <?php endif; ?>


    <form method="POST" class="space-y-5">


        <div>

            <label class="block text-sm font-semibold text-slate-700 mb-2">

                Username

            </label>

            <input
                type="text"
                name="username"
                required
                class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
            >

        </div>


        <div>

            <label class="block text-sm font-semibold text-slate-700 mb-2">

                Password

            </label>

            <input
                type="password"
                name="password"
                required
                class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
            >

        </div>


        <button
            type="submit"
            class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold"
        >

            <i class="fa-solid fa-right-to-bracket mr-2"></i>

            Login

        </button>


    </form>

</div>

</body>

</html>
<?php
session_start();

require_once '../db.php';

$message = '';
$messageType = '';

/*
|--------------------------------------------------------------------------
| CREATE PARENT ACCOUNT
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $student_id = (int)($_POST['student_id'] ?? 0);

    if ($username === '' || $password === '' || $student_id <= 0) {

        $message = 'Please enter username, password and select a student.';
        $messageType = 'error';

    } else {

        try {

            /*
            | Check if username already exists
            */
            $check = $pdo->prepare("
                SELECT id
                FROM parents
                WHERE username = ?
                LIMIT 1
            ");

            $check->execute([$username]);

            if ($check->fetch()) {

                $message = 'This username already exists.';
                $messageType = 'error';

            } else {

                /*
                | Check student exists
                */
                $studentCheck = $pdo->prepare("
                    SELECT id
                    FROM students
                    WHERE id = ?
                    LIMIT 1
                ");

                $studentCheck->execute([$student_id]);

                if (!$studentCheck->fetch()) {

                    $message = 'Selected student was not found.';
                    $messageType = 'error';

                } else {

                    /*
                    | Secure password hash
                    */
                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    /*
                    | Create account
                    */
                    $insert = $pdo->prepare("
                        INSERT INTO parents
                        (
                            username,
                            password,
                            student_id,
                            status
                        )
                        VALUES
                        (
                            ?,
                            ?,
                            ?,
                            'active'
                        )
                    ");

                    $insert->execute([
                        $username,
                        $passwordHash,
                        $student_id
                    ]);

                    $message = 'Parent account created successfully.';
                    $messageType = 'success';
                }
            }

        } catch (PDOException $e) {

            $message = 'Database error: ' . $e->getMessage();
            $messageType = 'error';

        }
    }
}

/*
|--------------------------------------------------------------------------
| GET STUDENTS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT
        s.id,
        s.student_name,
        s.student_code,
        c.class_name
    FROM students s
    LEFT JOIN classes c
        ON c.id = s.class_id
    ORDER BY s.student_name ASC
");

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| GET CREATED PARENT ACCOUNTS
|--------------------------------------------------------------------------
*/

$parentStmt = $pdo->query("
    SELECT
        p.id,
        p.username,
        p.status,
        p.created_at,
        s.student_name,
        s.student_code,
        c.class_name
    FROM parents p
    LEFT JOIN students s
        ON s.id = p.student_id
    LEFT JOIN classes c
        ON c.id = s.class_id
    ORDER BY p.id DESC
");

$parents = $parentStmt->fetchAll(PDO::FETCH_ASSOC);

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

<title>Create Parent Account</title>

<script src="https://cdn.tailwindcss.com"></script>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
>

    <link rel="stylesheet" href="teacher_page_height.css">
</head>

<body class="bg-slate-100 min-h-screen p-4 md:p-8">

<div class="max-w-6xl mx-auto">

    <!-- HEADER -->

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 mb-6">

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">

            <div>

                <h1 class="text-2xl font-bold text-slate-800">

                    <i class="fa-solid fa-people-roof text-blue-600 mr-2"></i>

                    Parent Account Management

                </h1>

                <p class="text-sm text-slate-500 mt-1">

                    Create a parent account and assign a student.

                </p>

            </div>

            <a
                href="dashboard.php"
                class="inline-flex items-center justify-center px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg font-semibold text-sm"
            >

                <i class="fa-solid fa-arrow-left mr-2"></i>

                Back

            </a>

        </div>

    </div>


    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">


        <!-- CREATE FORM -->

        <div class="lg:col-span-1">

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6">

                <h2 class="font-bold text-lg text-slate-800 mb-5">

                    <i class="fa-solid fa-user-plus text-blue-600 mr-2"></i>

                    Create Parent Account

                </h2>


                <?php if ($message !== ''): ?>

                    <?php if ($messageType === 'success'): ?>

                        <div class="mb-5 p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">

                            <i class="fa-solid fa-circle-check mr-1"></i>

                            <?= htmlspecialchars($message) ?>

                        </div>

                    <?php else: ?>

                        <div class="mb-5 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">

                            <i class="fa-solid fa-circle-exclamation mr-1"></i>

                            <?= htmlspecialchars($message) ?>

                        </div>

                    <?php endif; ?>

                <?php endif; ?>


                <form method="POST" class="space-y-5">


                    <!-- USERNAME -->

                    <div>

                        <label class="block text-sm font-semibold text-slate-700 mb-2">

                            Username

                        </label>

                        <input
                            type="text"
                            name="username"
                            required
                            placeholder="Enter parent username"
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >

                    </div>


                    <!-- PASSWORD -->

                    <div>

                        <label class="block text-sm font-semibold text-slate-700 mb-2">

                            Password

                        </label>

                        <input
                            type="password"
                            name="password"
                            required
                            placeholder="Enter password"
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >

                    </div>


                    <!-- STUDENT -->

                    <div>

                        <label class="block text-sm font-semibold text-slate-700 mb-2">

                            Select Student

                        </label>

                        <select
                            name="student_id"
                            required
                            class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white"
                        >

                            <option value="">

                                -- Select Student --

                            </option>

                            <?php foreach ($students as $student): ?>

                                <option value="<?= (int)$student['id'] ?>">

                                    <?= htmlspecialchars($student['student_name']) ?>

                                    -

                                    <?= htmlspecialchars($student['student_code'] ?? '') ?>

                                    <?php if (!empty($student['class_name'])): ?>

                                        (

                                        <?= htmlspecialchars($student['class_name']) ?>

                                        )

                                    <?php endif; ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- BUTTON -->

                    <button
                        type="submit"
                        class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-bold transition"
                    >

                        <i class="fa-solid fa-user-plus mr-2"></i>

                        Create Parent Account

                    </button>


                </form>

            </div>

        </div>


        <!-- PARENT LIST -->

        <div class="lg:col-span-2">

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

                <div class="p-6 border-b border-slate-200">

                    <h2 class="font-bold text-lg text-slate-800">

                        <i class="fa-solid fa-users text-blue-600 mr-2"></i>

                        Created Parent Accounts

                    </h2>

                </div>


                <div class="overflow-x-auto">

                    <table class="w-full text-sm">

                        <thead>

                            <tr class="bg-slate-50 text-slate-500 text-xs uppercase">

                                <th class="p-4 text-left">

                                    ID

                                </th>

                                <th class="p-4 text-left">

                                    Username

                                </th>

                                <th class="p-4 text-left">

                                    Assigned Student

                                </th>

                                <th class="p-4 text-left">

                                    Class

                                </th>

                                <th class="p-4 text-center">

                                    Status

                                </th>

                            </tr>

                        </thead>


                        <tbody class="divide-y divide-slate-100">


                            <?php if (count($parents) > 0): ?>


                                <?php foreach ($parents as $parent): ?>


                                    <tr class="hover:bg-slate-50">


                                        <td class="p-4 font-semibold">

                                            <?= (int)$parent['id'] ?>

                                        </td>


                                        <td class="p-4">

                                            <i class="fa-solid fa-user text-blue-500 mr-1"></i>

                                            <?= htmlspecialchars($parent['username']) ?>

                                        </td>


                                        <td class="p-4">

                                            <?= htmlspecialchars($parent['student_name'] ?? 'No Student') ?>

                                            <span class="text-slate-400 text-xs">

                                                <?= htmlspecialchars($parent['student_code'] ?? '') ?>

                                            </span>

                                        </td>


                                        <td class="p-4">

                                            <?= htmlspecialchars($parent['class_name'] ?? '-') ?>

                                        </td>


                                        <td class="p-4 text-center">

                                            <?php if ($parent['status'] === 'active'): ?>

                                                <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold">

                                                    Active

                                                </span>

                                            <?php else: ?>

                                                <span class="px-3 py-1 rounded-full bg-slate-200 text-slate-600 text-xs font-bold">

                                                    Inactive

                                                </span>

                                            <?php endif; ?>

                                        </td>


                                    </tr>


                                <?php endforeach; ?>


                            <?php else: ?>


                                <tr>

                                    <td
                                        colspan="5"
                                        class="p-10 text-center text-slate-400"
                                    >

                                        <i class="fa-solid fa-users text-3xl mb-3 block"></i>

                                        No parent accounts created yet.

                                    </td>

                                </tr>


                            <?php endif; ?>


                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>

</body>

</html>
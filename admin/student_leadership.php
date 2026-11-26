<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require_once '../db.php';
require_once '../student.php/leadership_helpers.php';

if (empty($_SESSION['leadership_csrf'])) {
    $_SESSION['leadership_csrf'] = bin2hex(random_bytes(32));
}

$years = leadershipAcademicYears($pdo);
$activeYear = leadershipActiveAcademicYear($pdo);
$requestedYear = trim((string) ($_GET['year'] ?? $_POST['academic_year'] ?? $activeYear));
$selectedYearIsValid = in_array($requestedYear, $years, true);
$selectedYear = $selectedYearIsValid ? $requestedYear : $activeYear;

$classes = $pdo->query('SELECT id, class_name FROM classes ORDER BY class_name')->fetchAll();
$students = $pdo->query(
    'SELECT s.id, s.student_name, s.student_code, s.class_id, c.class_name
     FROM students s
     INNER JOIN classes c ON c.id = s.class_id
     ORDER BY c.class_name, s.student_name'
)->fetchAll();

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['leadership_csrf'], $postedToken)) {
        http_response_code(400);
        $message = 'Your form session expired. Reload the page and try again.';
        $messageType = 'error';
    } elseif (isset($_POST['remove_role_id'])) {
        $removeId = filter_var($_POST['remove_role_id'], FILTER_VALIDATE_INT);
        if (!$removeId) {
            http_response_code(400);
            $message = 'The selected appointment is invalid.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare('DELETE FROM student_leadership_roles WHERE id = ?');
            $stmt->execute([$removeId]);
            $message = $stmt->rowCount() ? 'Leadership appointment removed.' : 'That appointment no longer exists.';
            $messageType = $stmt->rowCount() ? 'success' : 'error';
        }
    } else {
        $studentId = filter_var($_POST['student_id'] ?? null, FILTER_VALIDATE_INT);
        $classId = filter_var($_POST['class_id'] ?? null, FILTER_VALIDATE_INT);
        $roleCode = (string) ($_POST['role_code'] ?? '');
        $validRoles = ['head_boy', 'head_girl', 'class_captain', 'prefect'];

        if (!$studentId || !$classId || !in_array($roleCode, $validRoles, true) || !$selectedYearIsValid) {
            http_response_code(400);
            $message = 'Choose a valid student, class, role, and academic year.';
            $messageType = 'error';
        } else {
            $studentStmt = $pdo->prepare('SELECT id FROM students WHERE id = ? AND class_id = ?');
            $studentStmt->execute([$studentId, $classId]);
            if (!$studentStmt->fetchColumn()) {
                http_response_code(400);
                $message = 'The selected student does not belong to that class.';
                $messageType = 'error';
            } else {
                $scopeKey = $roleCode . ':' . $selectedYear;
                if ($roleCode === 'class_captain') {
                    $scopeKey = $roleCode . ':' . $classId . ':' . $selectedYear;
                } elseif ($roleCode === 'prefect') {
                    $scopeKey = $roleCode . ':' . $studentId . ':' . $selectedYear;
                } else {
                    $conflictStmt = $pdo->prepare(
                        'SELECT COUNT(*) FROM student_leadership_roles
                         WHERE student_id = ? AND academic_year = ? AND role_code IN ("head_boy", "head_girl")'
                    );
                    $conflictStmt->execute([$studentId, $selectedYear]);
                    if ((int) $conflictStmt->fetchColumn() > 0) {
                        $message = 'A student already appointed Head Boy or Head Girl cannot hold the other school-wide title in the same year.';
                        $messageType = 'error';
                    }
                }

                if ($message === '') {
                    try {
                        $stmt = $pdo->prepare(
                            'INSERT INTO student_leadership_roles
                             (student_id, class_id, role_code, academic_year, scope_key, assigned_by)
                             VALUES (?, ?, ?, ?, ?, ?)'
                        );
                        $stmt->execute([
                            $studentId,
                            $classId,
                            $roleCode,
                            $selectedYear,
                            $scopeKey,
                            (int) $_SESSION['admin_id'],
                        ]);
                        $message = 'Leadership appointment saved.';
                    } catch (PDOException $exception) {
                        if ($exception->getCode() === '23000') {
                            $message = 'That role is already assigned for this student, class, or academic year.';
                            $messageType = 'error';
                        } else {
                            throw $exception;
                        }
                    }
                }
            }
        }
    }
}

$rolesStmt = $pdo->prepare(
    'SELECT slr.id, slr.role_code, slr.academic_year, s.student_name, s.student_code, c.class_name
     FROM student_leadership_roles slr
     INNER JOIN students s ON s.id = slr.student_id
     INNER JOIN classes c ON c.id = slr.class_id
     WHERE slr.academic_year = ?
     ORDER BY FIELD(slr.role_code, "head_boy", "head_girl", "class_captain", "prefect"), c.class_name, s.student_name'
);
$rolesStmt->execute([$selectedYear]);
$assignedRoles = $rolesStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Leadership · KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *,*::before,*::after{box-sizing:border-box}
        html,body{min-height:100%;margin:0}
        body{padding:20px!important;color:#0f172a!important;font-family:"Plus Jakarta Sans","Segoe UI",sans-serif!important;background:#94a3b8 url('https://images.unsplash.com/photo-1518837695005-2083093ee35b?auto=format&fit=crop&w=2000&q=80') center/cover fixed!important}
        .leadership-shell{width:100%;max-width:1500px;min-height:calc(100vh - 40px);margin:0 auto;padding:26px;background:rgba(255,255,255,.22);backdrop-filter:blur(35px);-webkit-backdrop-filter:blur(35px);border:1px solid rgba(255,255,255,.45);border-radius:32px;box-shadow:0 30px 60px -12px rgba(15,23,42,.25)}
        .leadership-header{padding:14px 18px!important;border:1px solid rgba(255,255,255,.3);border-radius:18px;background:rgba(255,255,255,.15);backdrop-filter:blur(20px)}
        .leadership-header h1{color:#0f172a;letter-spacing:-.04em}
        .leadership-panel{min-width:0;padding:20px!important;border:1px solid rgba(255,255,255,.35);border-radius:20px;background:rgba(255,255,255,.24);backdrop-filter:blur(20px);box-shadow:0 14px 34px rgba(15,23,42,.12)}
        .leadership-panel h2{color:#0f172a;letter-spacing:-.025em}
        .leadership-panel label{color:#334155}
        .leadership-panel input,.leadership-panel select{min-height:42px;border-color:rgba(148,163,184,.48)!important;border-radius:11px!important;background:rgba(255,255,255,.72)!important;color:#17233f}
        .leadership-panel button[type=submit]{min-height:42px;border:0;border-radius:12px;background:#0284c7;box-shadow:0 8px 20px rgba(2,132,199,.25);transition:transform .18s ease,filter .18s ease}
        .leadership-panel button[type=submit]:hover{filter:brightness(1.05);transform:translateY(-1px)}
        .appointment-table{border-collapse:separate;border-spacing:0;overflow:hidden;border:1px solid rgba(148,163,184,.3);border-radius:14px;background:rgba(255,255,255,.34)}
        .appointment-table thead{background:rgba(255,255,255,.45)}
        .appointment-table th{color:#475569}
        .appointment-table tbody tr:hover{background:rgba(255,255,255,.4)}
        @media(max-width:760px){body{padding:10px!important}.leadership-shell{min-height:calc(100vh - 20px);padding:14px;border-radius:22px}.leadership-panel{padding:16px!important}}
    </style>
</head>
<body class="min-h-screen bg-slate-100 p-4 text-slate-800 sm:p-8">
<main class="leadership-shell">
    <header class="leadership-header mb-5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <img src="/nyacyina/icon/image.png" alt="Kivuhills Academy logo" class="h-12 w-12 rounded-full object-cover shadow">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-sky-700">Kivuhills Academy</p>
                <h1 class="text-2xl font-black">Student Leadership</h1>
            </div>
        </div>
        <a href="dashboard.php" class="rounded-xl border border-white/70 bg-white/40 px-4 py-2 font-bold shadow-sm backdrop-blur hover:bg-white/70">
            <i class="fa-solid fa-arrow-left mr-2"></i>Admin dashboard
        </a>
    </header>

    <?php if ($message !== ''): ?>
        <div class="mb-5 rounded-xl border px-4 py-3 font-semibold <?= $messageType === 'error' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' ?>" role="status">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <section class="grid gap-5 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
        <form method="post" class="leadership-panel">
            <h2 class="mb-1 text-lg font-extrabold">Appoint a student</h2>
            <p class="mb-5 text-sm text-slate-500">Only the current Head Boy or Head Girl receives school-wide, read-only access.</p>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['leadership_csrf'], ENT_QUOTES, 'UTF-8') ?>">

            <label class="mb-2 block text-sm font-bold" for="academic_year">Academic year</label>
            <select id="academic_year" name="academic_year" class="mb-4 w-full rounded-lg border border-slate-300 p-3" required>
                <?php foreach ($years as $year): ?>
                    <option value="<?= htmlspecialchars($year, ENT_QUOTES, 'UTF-8') ?>" <?= $year === $selectedYear ? 'selected' : '' ?>>
                        <?= htmlspecialchars($year, ENT_QUOTES, 'UTF-8') ?><?= $year === $activeYear ? ' (Active)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="mb-2 block text-sm font-bold" for="role_code">Leadership role</label>
            <select id="role_code" name="role_code" class="mb-4 w-full rounded-lg border border-slate-300 p-3" required>
                <option value="head_boy">Head Boy — school-wide read-only access</option>
                <option value="head_girl">Head Girl — school-wide read-only access</option>
                <option value="class_captain">Class Captain — title only</option>
                <option value="prefect">Prefect — title only</option>
            </select>

            <label class="mb-2 block text-sm font-bold" for="class_id">Class</label>
            <select id="class_id" name="class_id" class="mb-4 w-full rounded-lg border border-slate-300 p-3" required>
                <option value="">Select class</option>
                <?php foreach ($classes as $class): ?>
                    <option value="<?= (int) $class['id'] ?>"><?= htmlspecialchars($class['class_name'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>

            <label class="mb-2 block text-sm font-bold" for="student_id">Student</label>
            <select id="student_id" name="student_id" class="mb-5 w-full rounded-lg border border-slate-300 p-3" required>
                <option value="">Select student</option>
                <?php foreach ($students as $student): ?>
                    <option value="<?= (int) $student['id'] ?>" data-class-id="<?= (int) $student['class_id'] ?>">
                        <?= htmlspecialchars($student['student_name'] . ' · ' . $student['student_code'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="w-full rounded-xl bg-sky-700 px-4 py-3 font-extrabold text-white hover:bg-sky-800">
                <i class="fa-solid fa-user-check mr-2"></i>Save appointment
            </button>
        </form>

        <section class="leadership-panel">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold">Appointments</h2>
                    <p class="text-sm text-slate-500">Roles assigned for <?= htmlspecialchars($selectedYear, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <form method="get">
                    <label class="sr-only" for="filter_year">Filter year</label>
                    <select id="filter_year" name="year" onchange="this.form.submit()" class="rounded-lg border border-slate-300 p-2">
                        <?php foreach ($years as $year): ?>
                            <option value="<?= htmlspecialchars($year, ENT_QUOTES, 'UTF-8') ?>" <?= $year === $selectedYear ? 'selected' : '' ?>>
                                <?= htmlspecialchars($year, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <?php if (!$assignedRoles): ?>
                <p class="rounded-xl bg-slate-50 p-5 text-center text-slate-500">No leadership roles are assigned for this year.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="appointment-table w-full min-w-[560px] text-left text-sm">
                        <thead class="border-b text-xs uppercase text-slate-500">
                        <tr><th class="py-3 pr-3">Student</th><th class="py-3 pr-3">Class</th><th class="py-3 pr-3">Role</th><th class="py-3">Action</th></tr>
                        </thead>
                        <tbody class="divide-y">
                        <?php foreach ($assignedRoles as $role): ?>
                            <tr>
                                <td class="py-3 pr-3 font-bold"><?= htmlspecialchars($role['student_name'], ENT_QUOTES, 'UTF-8') ?><span class="block text-xs font-medium text-slate-500"><?= htmlspecialchars($role['student_code'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td class="py-3 pr-3"><?= htmlspecialchars($role['class_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="py-3 pr-3"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $role['role_code'])), ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="py-3">
                                    <form method="post" onsubmit="return confirm('Remove this leadership appointment?')">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['leadership_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="academic_year" value="<?= htmlspecialchars($selectedYear, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="remove_role_id" value="<?= (int) $role['id'] ?>">
                                        <button class="rounded-lg border border-rose-200 px-3 py-1.5 font-bold text-rose-700 hover:bg-rose-50" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </section>
</main>
<script>
const classSelect = document.getElementById('class_id');
const studentSelect = document.getElementById('student_id');
const studentOptions = Array.from(studentSelect.options).slice(1);
classSelect.addEventListener('change', () => {
    studentSelect.value = '';
    studentOptions.forEach(option => {
        const wrongClass = option.dataset.classId !== classSelect.value;
        option.hidden = wrongClass;
        option.disabled = wrongClass;
    });
});
classSelect.dispatchEvent(new Event('change'));
</script>
</body>
</html>

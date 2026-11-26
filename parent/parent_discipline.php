<?php
session_start();

if (empty($_SESSION['parent_id']) || empty($_SESSION['parent_student_id'])) {
    header('Location: parent_login.php');
    exit;
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../teacher/discipline_storage.php';

ensureStudentDisciplineTables($pdo);

$parentId = (int) $_SESSION['parent_id'];
$studentId = (int) $_SESSION['parent_student_id'];

$studentStmt = $pdo->prepare("
    SELECT s.id, s.student_name, s.student_code, c.class_name
    FROM parents p
    INNER JOIN students s ON s.id = p.student_id
    LEFT JOIN classes c ON c.id = s.class_id
    WHERE p.id = ? AND p.student_id = ? AND p.status = 'active'
    LIMIT 1
");
$studentStmt->execute([$parentId, $studentId]);
$student = $studentStmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    session_destroy();
    header('Location: parent_login.php');
    exit;
}

$summaryStmt = $pdo->prepare("
    SELECT COUNT(*) AS incident_count, COALESCE(SUM(deducted_marks), 0) AS total_deducted
    FROM student_discipline_actions
    WHERE student_id = ?
");
$summaryStmt->execute([$studentId]);
$summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);
$totalDeducted = (int) ($summary['total_deducted'] ?? 0);
$conductBalance = max(0, DISCIPLINE_STARTING_MARKS - $totalDeducted);

$actionsStmt = $pdo->prepare("
    SELECT a.id, a.deducted_marks, a.balance_before, a.balance_after, a.notes, a.created_at,
           t.full_name AS teacher_name
    FROM student_discipline_actions a
    LEFT JOIN teachers t ON t.id = a.teacher_id
    WHERE a.student_id = ?
    ORDER BY a.id DESC
");
$actionsStmt->execute([$studentId]);
$actions = $actionsStmt->fetchAll(PDO::FETCH_ASSOC);

if ($actions) {
    $actionIds = array_map('intval', array_column($actions, 'id'));
    $placeholders = implode(',', array_fill(0, count($actionIds), '?'));
    $rulesStmt = $pdo->prepare("
        SELECT action_id, category_name, rule_name, deduction_marks
        FROM student_discipline_action_rules
        WHERE action_id IN ($placeholders)
        ORDER BY id ASC
    ");
    $rulesStmt->execute($actionIds);
    $rulesByAction = [];
    foreach ($rulesStmt->fetchAll(PDO::FETCH_ASSOC) as $rule) {
        $rulesByAction[(int) $rule['action_id']][] = $rule;
    }
    foreach ($actions as &$incident) {
        $incident['rules'] = $rulesByAction[(int) $incident['id']] ?? [];
    }
    unset($incident);
}

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conduct Updates · Parent Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at 8% 8%, rgba(255,255,255,.95), transparent 34%),
                radial-gradient(circle at 95% 10%, rgba(186,230,253,.7), transparent 36%),
                #e8eef5;
        }
        .glass-panel {
            background: rgba(255,255,255,.74);
            border: 1px solid rgba(255,255,255,.95);
            box-shadow: 0 16px 38px rgba(15,35,60,.08), inset 0 1px rgba(255,255,255,.9);
            backdrop-filter: blur(18px);
        }
    </style>
</head>
<body class="p-3 sm:p-6">
    <main class="mx-auto max-w-5xl">
        <header class="glass-panel mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl px-4 py-3.5 sm:px-5">
            <div class="flex items-center gap-3">
                <a href="parent_dashboard.php" aria-label="Back to parent dashboard" class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-100 text-sky-800 transition hover:bg-sky-200">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <div>
                    <p class="text-[9px] font-extrabold uppercase tracking-[.17em] text-sky-700">Kivuhills Academy · Parent portal</p>
                    <h1 class="text-lg font-extrabold text-slate-950 sm:text-xl">Conduct updates</h1>
                </div>
            </div>
            <nav class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                <a href="parent_dashboard.php" class="rounded-lg px-3 py-2 text-slate-600 transition hover:bg-white hover:text-sky-800">Overview</a>
                <a href="parent_student_marks.php" class="rounded-lg px-3 py-2 text-slate-600 transition hover:bg-white hover:text-sky-800">Academic summary</a>
                <a href="parent_logout.php" class="rounded-lg px-3 py-2 text-rose-700 transition hover:bg-rose-50">Sign out</a>
            </nav>
        </header>

        <section class="grid gap-4 md:grid-cols-[minmax(0,1fr)_250px]">
            <div class="glass-panel rounded-2xl p-4 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200/80 pb-4">
                    <div>
                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Student conduct record</p>
                        <h2 class="mt-1 text-lg font-extrabold text-slate-950"><?= $escape($student['student_name']) ?></h2>
                        <p class="mt-1 text-xs font-medium text-slate-600">
                            <?= $escape($student['class_name'] ?? 'Class not set') ?>
                            <?php if (!empty($student['student_code'])): ?> · <?= $escape($student['student_code']) ?><?php endif; ?>
                        </p>
                    </div>
                    <span class="rounded-full border border-sky-100 bg-sky-50 px-3 py-1.5 text-[10px] font-extrabold text-sky-800">
                        <?= (int) ($summary['incident_count'] ?? 0) ?> recorded <?= (int) ($summary['incident_count'] ?? 0) === 1 ? 'incident' : 'incidents' ?>
                    </span>
                </div>

                <div class="mt-4 space-y-3">
                    <?php if (!$actions): ?>
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-white/55 px-5 py-12 text-center">
                            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700"><i class="fa-solid fa-shield-heart text-lg"></i></span>
                            <h3 class="mt-3 text-sm font-extrabold text-slate-900">No conduct deductions recorded</h3>
                            <p class="mt-1 text-xs text-slate-600">School conduct updates will appear here if a teacher records a rule-based deduction.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($actions as $incident): ?>
                            <article class="rounded-2xl border border-white bg-white/70 p-4 shadow-sm">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                                            <?= $escape(date('F j, Y · g:i a', strtotime($incident['created_at']))) ?>
                                        </p>
                                        <h3 class="mt-1 text-sm font-extrabold text-slate-900">
                                            Conduct deduction recorded by <?= $escape($incident['teacher_name'] ?: 'Teacher') ?>
                                        </h3>
                                    </div>
                                    <span class="rounded-full bg-rose-50 px-3 py-1.5 text-xs font-extrabold text-rose-700">
                                        −<?= (int) $incident['deducted_marks'] ?> conduct <?= (int) $incident['deducted_marks'] === 1 ? 'mark' : 'marks' ?>
                                    </span>
                                </div>

                                <?php if (!empty($incident['rules'])): ?>
                                    <ul class="mt-3 space-y-1.5">
                                        <?php foreach ($incident['rules'] as $rule): ?>
                                            <li class="flex items-start justify-between gap-3 rounded-xl bg-slate-50/90 px-3 py-2 text-xs">
                                                <span class="min-w-0">
                                                    <span class="block text-[9px] font-extrabold uppercase tracking-wider text-slate-500"><?= $escape($rule['category_name']) ?></span>
                                                    <span class="mt-0.5 block font-semibold text-slate-800"><?= $escape($rule['rule_name']) ?></span>
                                                </span>
                                                <span class="shrink-0 font-extrabold text-rose-700">−<?= (int) $rule['deduction_marks'] ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <?php if (!empty($incident['notes'])): ?>
                                    <p class="mt-3 rounded-xl border-l-2 border-sky-400 bg-sky-50/70 px-3 py-2 text-xs leading-relaxed text-slate-700"><?= $escape($incident['notes']) ?></p>
                                <?php endif; ?>

                                <p class="mt-3 text-[10px] font-semibold text-slate-600">
                                    Conduct balance: <?= (int) $incident['balance_before'] ?> → <?= (int) $incident['balance_after'] ?> / <?= (int) DISCIPLINE_STARTING_MARKS ?>
                                </p>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <aside class="glass-panel h-fit rounded-2xl p-4 sm:p-5">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Current conduct score</p>
                <div class="mt-3 flex items-end gap-2">
                    <strong class="text-4xl font-extrabold tracking-tight text-sky-800"><?= (int) $conductBalance ?></strong>
                    <span class="pb-1 text-sm font-bold text-slate-500">/ <?= (int) DISCIPLINE_STARTING_MARKS ?></span>
                </div>
                <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-200">
                    <div class="h-full rounded-full bg-gradient-to-r from-sky-600 to-cyan-400" style="width: <?= (int) round(($conductBalance / DISCIPLINE_STARTING_MARKS) * 100) ?>%"></div>
                </div>
                <div class="mt-4 space-y-2 border-t border-slate-200/80 pt-4 text-xs">
                    <div class="flex justify-between gap-2"><span class="text-slate-600">Starting score</span><strong class="text-slate-900"><?= (int) DISCIPLINE_STARTING_MARKS ?></strong></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-600">Conduct points deducted</span><strong class="text-rose-700"><?= (int) $totalDeducted ?></strong></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-600">Remaining conduct marks</span><strong class="text-sky-800"><?= (int) $conductBalance ?></strong></div>
                </div>
                <p class="mt-4 rounded-xl border border-amber-100 bg-amber-50/80 p-3 text-[10px] leading-relaxed text-amber-900">
                    <i class="fa-solid fa-circle-info mr-1"></i>
                    These are conduct marks only. Academic assessment results are not reduced by discipline actions.
                </p>
            </aside>
        </section>
    </main>
</body>
</html>

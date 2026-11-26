<?php
session_start();

if (empty($_SESSION['teacher_id'])) {
    header('Location: teacher_login.php');
    exit;
}

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/discipline_storage.php';

ensureStudentDisciplineTables($pdo);

if (empty($_SESSION['discipline_csrf_token'])) {
    $_SESSION['discipline_csrf_token'] = bin2hex(random_bytes(32));
}

$teacherName = htmlspecialchars(
    $_SESSION['teacher_name'] ?? 'Teacher',
    ENT_QUOTES,
    'UTF-8'
);
$csrfToken = $_SESSION['discipline_csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Conduct · KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap');

        :root {
            --glass-border-light: rgba(255, 255, 255, .85);
            --glass-border-mid: rgba(255, 255, 255, .55);
        }

        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        .arctic-heading { font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif; letter-spacing: .06em; }
        body {
            min-height: 100vh;
            margin: 0;
            color: #091526;
            background: #7da1c4;
            background-image:
                radial-gradient(circle at 12% 14%, rgba(248,252,255,.95) 0%, transparent 42%),
                radial-gradient(circle at 86% 16%, rgba(186,230,253,.85) 0%, transparent 48%),
                radial-gradient(circle at 50% 48%, rgba(56,102,148,.88) 0%, transparent 68%),
                radial-gradient(circle at 85% 88%, rgba(235,247,255,.92) 0%, transparent 48%),
                radial-gradient(circle at 14% 86%, rgba(76,124,172,.85) 0%, transparent 52%);
            background-attachment: fixed;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            position: relative;
        }
        body::before, body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            filter: blur(75px);
            animation: ambientFloat 16s ease-in-out infinite alternate;
        }
        body::before {
            width: 440px; height: 440px; top: -8%; left: 18%;
            background: radial-gradient(circle, rgba(255,255,255,.72) 0%, rgba(186,230,253,.25) 70%, transparent 100%);
        }
        body::after {
            width: 480px; height: 480px; bottom: -10%; right: 12%;
            background: radial-gradient(circle, rgba(125,211,252,.55) 0%, rgba(255,255,255,.3) 65%, transparent 100%);
            animation-delay: -8s;
        }
        @keyframes ambientFloat {
            0% { transform: translate3d(0,0,0) scale(1); }
            100% { transform: translate3d(28px,-22px,0) scale(1.06); }
        }
        .arctic-shell {
            position: relative; z-index: 1;
            background: linear-gradient(135deg, rgba(255,255,255,.28), rgba(232,244,255,.14) 50%, rgba(255,255,255,.24));
            backdrop-filter: blur(34px) saturate(165%); -webkit-backdrop-filter: blur(34px) saturate(165%);
            border: 1.5px solid var(--glass-border-light);
            box-shadow: 0 32px 72px -14px rgba(10,28,52,.34), 0 0 0 1px rgba(255,255,255,.25), inset 0 1.5px 2px rgba(255,255,255,.9), inset 0 -1.5px 3px rgba(186,230,253,.35);
            border-radius: 2rem;
        }
        .payno-card {
            position: relative;
            background: linear-gradient(145deg, rgba(255,255,255,.32), rgba(235,246,255,.16) 60%, rgba(255,255,255,.24));
            backdrop-filter: blur(28px) saturate(155%); -webkit-backdrop-filter: blur(28px) saturate(155%);
            border: 1px solid var(--glass-border-mid);
            box-shadow: 0 12px 32px -6px rgba(12,34,62,.16), 0 2px 6px rgba(12,34,62,.06), inset 0 1.5px 1px rgba(255,255,255,.85), inset 0 -1px 1px rgba(255,255,255,.25);
            border-radius: 1.35rem;
        }
        .payno-card-subtle {
            background: linear-gradient(135deg, rgba(255,255,255,.36), rgba(235,247,255,.2));
            backdrop-filter: blur(26px) saturate(145%); -webkit-backdrop-filter: blur(26px) saturate(145%);
            border: 1px solid rgba(255,255,255,.68); border-radius: 1rem;
            box-shadow: 0 6px 18px -4px rgba(12,34,62,.1), inset 0 1px .5px rgba(255,255,255,.8);
        }
        .payno-sidebar {
            background: linear-gradient(180deg, rgba(255,255,255,.34), rgba(224,242,254,.16) 50%, rgba(255,255,255,.26));
            backdrop-filter: blur(32px) saturate(160%); -webkit-backdrop-filter: blur(32px) saturate(160%);
            border: 1.5px solid rgba(255,255,255,.72);
            box-shadow: 0 18px 40px -8px rgba(12,34,62,.2), inset 0 1.5px 1px rgba(255,255,255,.85);
        }
        .nav-icon-btn {
            width: 42px; height: 42px; border-radius: 13px;
            display: flex; align-items: center; justify-content: center;
            color: #0f294a; background: rgba(255,255,255,.24);
            border: 1px solid rgba(255,255,255,.45);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.6);
            transition: all .28s cubic-bezier(.22,1,.36,1);
        }
        .nav-icon-btn:hover { color: #0369a1; background: rgba(255,255,255,.72); border-color: #fff; transform: translateY(-2px) scale(1.04); }
        .nav-icon-btn.active { background: linear-gradient(135deg,#fff,#f0f9ff); color: #0369a1; border-color: #fff; box-shadow: 0 0 22px rgba(255,255,255,.9), 0 10px 22px -4px rgba(14,165,233,.42), inset 0 1px 1px #fff; }
        .arctic-pill-btn { background: linear-gradient(135deg,rgba(255,255,255,.88),rgba(240,249,255,.78)); backdrop-filter: blur(16px); color: #091526; border: 1px solid #fff; box-shadow: 0 0 20px rgba(255,255,255,.65), 0 6px 16px -2px rgba(14,116,144,.18), inset 0 1px 0 #fff; transition: all .25s cubic-bezier(.22,1,.36,1); }
        .credit-card-gradient { background: linear-gradient(135deg,rgba(18,52,92,.72),rgba(38,108,168,.56) 52%,rgba(125,211,252,.48)); border: 1.5px solid rgba(255,255,255,.82); box-shadow: 0 20px 42px -10px rgba(12,38,72,.42), inset 0 1.5px 1.5px rgba(255,255,255,.85); }
        .student-card { transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease; }
        .student-card:hover { transform: translateY(-2px); box-shadow: 0 12px 24px rgba(14,116,144,.12); }
        .student-card.active { border-color: #7dd3fc; background: rgba(240,249,255,.48); box-shadow: 0 0 0 2px rgba(125,211,252,.28); }
        .rule-choice:has(input:checked) { border-color: #7dd3fc; background: rgba(240,249,255,.48); }
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255,255,255,.62); border-radius: 10px; }
        @media (max-width: 767px) {
            body { align-items: flex-start; }
            .arctic-shell { border-radius: 1.35rem; }
            .payno-card { border-radius: 1.1rem; }
        }
        @media (min-width: 768px) and (max-height: 850px) {
            .teacher-dashboard-frame { padding: .5rem !important; }
            .teacher-dashboard-shell { padding: .75rem !important; gap: .75rem !important; }
            .teacher-dashboard-content { min-height: 0; gap: .5rem !important; }
            .teacher-dashboard-content > header { gap: .5rem !important; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .01ms !important; transition-duration: .01ms !important; }
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body>
<div class="teacher-dashboard-frame relative z-10 flex h-full w-full max-w-[1540px] items-center justify-center p-2.5 md:h-screen md:p-5">
    <div class="teacher-dashboard-shell arctic-shell relative flex h-full w-full flex-col gap-4 overflow-y-auto p-3.5 md:flex-row md:overflow-hidden md:p-5">
        <div id="mobileOverlay" onclick="toggleDisciplineSidebar()" class="fixed inset-0 z-40 hidden bg-slate-900/35 backdrop-blur-md md:hidden"></div>
        <aside id="sidebar" class="payno-sidebar fixed inset-y-0 left-0 z-50 flex h-full w-20 shrink-0 -translate-x-full flex-col items-center justify-between rounded-2xl py-5 transition-transform duration-300 ease-in-out md:relative md:w-[68px] md:translate-x-0">
            <div class="flex w-full flex-col items-center gap-5">
                <a href="teacher_dashboard.php" aria-label="Teacher dashboard" class="flex h-11 w-11 items-center justify-center rounded-2xl border border-white bg-white/85 text-lg font-bold text-sky-900 shadow-lg shadow-sky-900/15">
                    <i class="fa-solid fa-graduation-cap"></i>
                </a>
                <nav aria-label="Teacher navigation" class="flex w-full flex-col items-center gap-2.5 px-2">
                    <a href="teacher_dashboard.php" class="nav-icon-btn" title="Dashboard"><i class="fa-solid fa-house text-sm"></i></a>
                    <a href="asses.php" class="nav-icon-btn" title="Assessments"><i class="fa-solid fa-file-lines text-sm"></i></a>
                    <a href="teacher_marks_class.php" class="nav-icon-btn" title="CAT & Marks"><i class="fa-solid fa-pen-to-square text-sm"></i></a>
                    <a href="attendance.php" class="nav-icon-btn" title="Attendance"><i class="fa-solid fa-clipboard-user text-sm"></i></a>
                    <a href="test.php" class="nav-icon-btn" title="Reports"><i class="fa-solid fa-chart-simple text-sm"></i></a>
                    <a href="myclass.php" class="nav-icon-btn" title="Students"><i class="fa-solid fa-user-graduate text-sm"></i></a>
                    <a href="view_all_marks.php" class="nav-icon-btn" title="All marks"><i class="fa-solid fa-table text-sm"></i></a>
                    <a href="computer_manager.php" class="nav-icon-btn" title="Permissions"><i class="fa-solid fa-user-shield text-sm"></i></a>
                    <a href="Teacher transactions.php" class="nav-icon-btn" title="Financial"><i class="fa-solid fa-coins text-sm"></i></a>
                    <a href="discipline.php" class="nav-icon-btn active" aria-current="page" title="Student discipline"><i class="fa-solid fa-scale-balanced text-sm"></i></a>
                </nav>
            </div>
            <a href="teacher_logout.php" class="nav-icon-btn text-rose-600 hover:bg-rose-100/85 hover:text-rose-700" title="Sign out"><i class="fa-solid fa-right-from-bracket text-sm"></i></a>
        </aside>

        <div class="teacher-dashboard-content flex h-full min-w-0 flex-1 flex-col gap-3.5 overflow-y-auto pr-0 md:pr-1">
        <header class="flex shrink-0 flex-wrap items-center justify-between gap-3 px-0.5">
            <div class="flex min-w-[200px] flex-1 items-center gap-3">
                <button type="button" onclick="toggleDisciplineSidebar()" aria-label="Open navigation" class="rounded-xl border border-white/80 bg-white/55 p-2.5 text-slate-900 shadow-sm md:hidden"><i class="fa-solid fa-bars text-sm"></i></button>
                <div>
                    <h1 class="arctic-heading text-lg font-bold uppercase tracking-wider text-white drop-shadow-[0_2px_10px_rgba(12,38,72,0.28)] md:text-2xl">KIVUHILLS RESEARCH &amp; ACADEMY</h1>
                    <p class="text-[10px] font-semibold text-slate-900/80">Signed in as <?= $teacherName ?></p>
                </div>
            </div>
            <a href="teacher_dashboard.php" class="payno-card-subtle flex items-center gap-2 px-3.5 py-2 text-xs font-bold text-slate-900"><i class="fa-solid fa-house text-sky-700"></i><span>Teacher dashboard</span></a>
        </header>

        <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 px-1">
            <div>
                <h2 class="arctic-heading text-sm font-bold uppercase tracking-wider text-slate-950 md:text-base">Student conduct</h2>
                <p class="text-[11px] font-semibold text-slate-800/90">School-wide class access · separate from academic marks</p>
            </div>
            <span class="payno-card-subtle px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-900"><i class="fa-solid fa-shield-heart mr-1 text-sky-700"></i> Conduct record</span>
        </div>

        <section class="payno-card grid shrink-0 gap-3 p-4 sm:grid-cols-[1fr_auto] sm:items-center">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-white bg-white/65 text-sky-800 shadow-sm"><i class="fa-solid fa-circle-info"></i></span>
                <div>
                    <h2 class="text-sm font-extrabold text-slate-950">Conduct score starts at 40 marks</h2>
                    <p class="mt-0.5 text-xs leading-relaxed text-slate-800">Choose from every school class and student. Rule deductions change conduct marks only; academic assessment marks are never changed. Parents can see each recorded update in their portal.</p>
                </div>
            </div>
            <div class="credit-card-gradient relative overflow-hidden rounded-2xl px-5 py-2.5 text-center text-white">
                <span class="relative z-10 block text-[9px] font-extrabold uppercase tracking-wider text-sky-100">Starting conduct score</span>
                <span class="arctic-heading relative z-10 text-xl font-bold">40 <span class="text-xs font-semibold">marks</span></span>
            </div>
        </section>

        <div id="statusMessage" role="status" aria-live="polite" class="hidden shrink-0 rounded-xl border px-4 py-3 text-xs font-bold"></div>

        <section class="grid flex-1 items-start gap-4 xl:grid-cols-2">
            <div class="payno-card p-4 sm:p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-950"><span class="mr-2 text-sky-700">01</span>Choose a class and student</h2>
                        <p class="mt-1 text-[11px] text-slate-700">Browse all school categories, classes, and students.</p>
                    </div>
                    <span id="studentCount" class="payno-card-subtle px-2.5 py-1 text-[10px] font-extrabold text-slate-800">0 students</span>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Class category</span>
                        <select id="categorySelect" class="w-full rounded-xl border border-white bg-white/80 px-3 py-2.5 text-xs font-semibold text-slate-800 outline-none transition focus:border-sky-400 focus:ring-2 focus:ring-sky-200">
                            <option value="">Loading categories…</option>
                        </select>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Class</span>
                        <select id="classSelect" disabled class="w-full rounded-xl border border-white bg-white/80 px-3 py-2.5 text-xs font-semibold text-slate-800 outline-none transition focus:border-sky-400 focus:ring-2 focus:ring-sky-200 disabled:cursor-not-allowed disabled:opacity-60">
                            <option value="">Choose a category first</option>
                        </select>
                    </label>
                </div>

                <div id="studentGrid" class="mt-4 grid max-h-[440px] gap-2 overflow-y-auto pr-1 sm:grid-cols-2" aria-live="polite">
                    <div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white/35 px-4 py-8 text-center text-xs font-semibold text-slate-600">
                        Select a category and class to see students.
                    </div>
                </div>
            </div>

            <div class="payno-card p-4 sm:p-5">
                <div class="mb-4">
                    <h2 class="text-sm font-extrabold text-slate-950"><span class="mr-2 text-sky-700">02</span>Record a rule</h2>
                    <p class="mt-1 text-[11px] text-slate-600">Choose one or more school rules. Their configured points are deducted together.</p>
                </div>

                <div id="selectedStudentPanel" class="mb-4 rounded-xl border border-dashed border-slate-300 bg-white/40 p-3.5">
                    <p class="text-xs font-semibold text-slate-600">Select a student to review their conduct score and available rules.</p>
                </div>

                <div id="ruleList" class="max-h-[290px] space-y-2 overflow-y-auto pr-1">
                    <div class="rounded-xl border border-dashed border-slate-300 bg-white/35 px-4 py-6 text-center text-xs font-semibold text-slate-600">Discipline rules will appear here.</div>
                </div>

                <div class="mt-3 flex items-center justify-between rounded-xl bg-slate-900/[.06] px-3 py-2 text-xs">
                    <span class="font-bold text-slate-600">Selected deduction</span>
                    <strong id="selectedDeduction" class="text-base font-extrabold text-rose-700">0 marks</strong>
                </div>
                <p id="deductionWarning" class="mt-1 hidden text-[10px] font-bold text-rose-700">The selected rules exceed this student’s remaining conduct marks.</p>

                <label class="mt-3 block">
                    <span class="mb-1.5 block text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Optional note for the record</span>
                    <textarea id="incidentNotes" rows="2" maxlength="500" placeholder="Add brief context for the parent and school record…" class="w-full resize-y rounded-xl border border-white bg-white/80 px-3 py-2.5 text-xs font-medium text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-sky-400 focus:ring-2 focus:ring-sky-200"></textarea>
                </label>

                <button id="applyButton" type="button" disabled class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl bg-sky-700 px-4 py-3 text-xs font-extrabold text-white shadow-lg shadow-sky-900/15 transition hover:-translate-y-0.5 hover:bg-sky-800 disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:translate-y-0">
                    <i class="fa-solid fa-shield-halved"></i> Record conduct deduction
                </button>
                <p class="mt-2 text-center text-[10px] font-medium text-slate-600">If the deduction is greater than the remaining score, the request is blocked without changing anything.</p>
            </div>
        </section>

        <section class="payno-card shrink-0 p-4 sm:p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-950"><i class="fa-solid fa-clock-rotate-left mr-2 text-sky-700"></i>Recent conduct history</h2>
                    <p class="mt-1 text-[11px] text-slate-600">Incident history for the selected student, including the teacher and points recorded.</p>
                </div>
                <span id="historyBalance" class="rounded-full border border-white bg-white/70 px-3 py-1.5 text-[10px] font-extrabold text-slate-700">No student selected</span>
            </div>
            <div id="incidentHistory" class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                <div class="rounded-xl border border-dashed border-slate-300 bg-white/35 px-4 py-5 text-center text-xs font-semibold text-slate-600">Select a student to view their history.</div>
            </div>
        </section>
        </div>
    </div>
</div>

    <script>
    function toggleDisciplineSidebar() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');
        if (!sidebar || !overlay) return;
        sidebar.classList.toggle('-translate-x-full');
        overlay.classList.toggle('hidden');
    }

    (() => {
        const apiUrl = '/nyacyina/teacher/api/discipline_api.php';
        const csrfToken = <?= json_encode($csrfToken) ?>;
        const categorySelect = document.getElementById('categorySelect');
        const classSelect = document.getElementById('classSelect');
        const studentGrid = document.getElementById('studentGrid');
        const ruleList = document.getElementById('ruleList');
        const selectedStudentPanel = document.getElementById('selectedStudentPanel');
        const selectedDeduction = document.getElementById('selectedDeduction');
        const deductionWarning = document.getElementById('deductionWarning');
        const incidentHistory = document.getElementById('incidentHistory');
        const historyBalance = document.getElementById('historyBalance');
        const applyButton = document.getElementById('applyButton');
        const statusMessage = document.getElementById('statusMessage');
        const state = { classes: [], rules: [], students: [], selectedClassId: 0, selectedStudent: null };

        function escapeHtml(value) {
            return String(value ?? '').replace(/[&<>"']/g, char => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
            })[char]);
        }

        async function request(url, options = {}) {
            const response = await fetch(url, options);
            let data;
            try {
                data = await response.json();
            } catch (error) {
                throw new Error('The server returned an unexpected response. Refresh the page and try again.');
            }
            if (!response.ok || !data.success) {
                throw new Error(data.message || 'The request could not be completed.');
            }
            return data;
        }

        function showStatus(message, kind = 'error') {
            statusMessage.textContent = message;
            statusMessage.className = 'rounded-xl border px-4 py-3 text-xs font-bold ' +
                (kind === 'success'
                    ? 'border-emerald-200 bg-emerald-50/90 text-emerald-800'
                    : 'border-rose-200 bg-rose-50/90 text-rose-800');
            statusMessage.classList.remove('hidden');
        }

        function clearStatus() {
            statusMessage.classList.add('hidden');
            statusMessage.textContent = '';
        }

        function renderCategoryOptions() {
            const categories = [...new Set(state.classes.map(item => item.category_name || 'Other'))];
            categorySelect.innerHTML = '<option value="">Choose a category</option>' +
                categories.map(category => `<option value="${escapeHtml(category)}">${escapeHtml(category)}</option>`).join('');
            classSelect.innerHTML = '<option value="">Choose a class</option>';
            classSelect.disabled = true;
            if (!state.classes.length) {
                categorySelect.innerHTML = '<option value="">No school classes found</option>';
                studentGrid.innerHTML = '<div class="col-span-full rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-6 text-center text-xs font-semibold text-amber-800">No classes are currently registered in the school. Ask an administrator to add the school classes.</div>';
            }
        }

        function renderClassOptions() {
            const category = categorySelect.value;
            const classes = state.classes.filter(item => (item.category_name || 'Other') === category);
            classSelect.innerHTML = '<option value="">Choose a class</option>' + classes
                .map(item => `<option value="${Number(item.id)}">${escapeHtml(item.class_name)}</option>`).join('');
            classSelect.disabled = !category;
            state.selectedClassId = 0;
            state.students = [];
            state.selectedStudent = null;
            document.getElementById('studentCount').textContent = '0 students';
            renderStudents();
            resetStudentDetail();
        }

        function resetStudentDetail() {
            selectedStudentPanel.innerHTML = '<p class="text-xs font-semibold text-slate-600">Select a student to review their conduct score and available rules.</p>';
            ruleList.innerHTML = '<div class="rounded-xl border border-dashed border-slate-300 bg-white/35 px-4 py-6 text-center text-xs font-semibold text-slate-600">Choose a student first.</div>';
            selectedDeduction.textContent = '0 marks';
            incidentHistory.innerHTML = '<div class="rounded-xl border border-dashed border-slate-300 bg-white/35 px-4 py-5 text-center text-xs font-semibold text-slate-600">Select a student to view their history.</div>';
            historyBalance.textContent = 'No student selected';
            applyButton.disabled = true;
        }

        function renderStudents() {
            if (!state.selectedClassId) {
                if (!state.classes.length) return;
                studentGrid.innerHTML = '<div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white/35 px-4 py-8 text-center text-xs font-semibold text-slate-600">Select a category and class to see students.</div>';
                return;
            }
            if (!state.students.length) {
                studentGrid.innerHTML = '<div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white/35 px-4 py-8 text-center text-xs font-semibold text-slate-600">No students are listed in this class.</div>';
                return;
            }
            studentGrid.innerHTML = state.students.map(student => {
                const active = state.selectedStudent && Number(state.selectedStudent.id) === Number(student.id);
                const score = Number(student.discipline_balance);
                return `<button type="button" data-student-id="${Number(student.id)}" class="student-card ${active ? 'active' : ''} rounded-xl border border-white/90 bg-white/65 p-3 text-left">
                    <span class="flex items-start justify-between gap-2">
                        <span class="min-w-0">
                            <strong class="block truncate text-xs font-extrabold text-slate-900">${escapeHtml(student.student_name)}</strong>
                            <span class="mt-1 block text-[10px] font-semibold text-slate-500">${escapeHtml(student.student_code || 'No student code')} · ${Number(student.incident_count)} incident(s)</span>
                        </span>
                        <span class="shrink-0 rounded-full px-2 py-1 text-[10px] font-extrabold ${score <= 10 ? 'bg-rose-100 text-rose-700' : 'bg-sky-100 text-sky-800'}">${score}/40</span>
                    </span>
                </button>`;
            }).join('');
        }

        function renderRules() {
            if (!state.selectedStudent) {
                ruleList.innerHTML = '<div class="rounded-xl border border-dashed border-slate-300 bg-white/35 px-4 py-6 text-center text-xs font-semibold text-slate-600">Choose a student first.</div>';
                return;
            }
            if (!state.rules.length) {
                ruleList.innerHTML = '<div class="rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-6 text-center text-xs font-semibold text-amber-800">No discipline rules are available. Ask an administrator to add the school rules first.</div>';
                return;
            }
            const groups = new Map();
            state.rules.forEach(rule => {
                const category = rule.row_category || 'Other';
                if (!groups.has(category)) groups.set(category, []);
                groups.get(category).push(rule);
            });
            ruleList.innerHTML = [...groups.entries()].map(([category, rules]) => `
                <div class="space-y-1.5">
                    <h3 class="sticky top-0 rounded-lg bg-white/90 px-2 py-1 text-[9px] font-extrabold uppercase tracking-wider text-slate-600 backdrop-blur">${escapeHtml(category)}</h3>
                    ${rules.map(rule => `<label class="rule-choice flex cursor-pointer items-start gap-2.5 rounded-xl border border-white/90 bg-white/55 p-2.5 transition hover:bg-white/85">
                        <input type="checkbox" name="rule_ids" value="${Number(rule.id)}" data-points="${Number(rule.discipline_marks)}" class="mt-0.5 h-4 w-4 accent-sky-700">
                        <span class="min-w-0 flex-1">
                            <span class="block text-[11px] font-bold leading-relaxed text-slate-800">${escapeHtml(rule.discipline_row)}</span>
                        </span>
                        <span class="shrink-0 rounded-full bg-rose-50 px-2 py-1 text-[10px] font-extrabold text-rose-700">−${Number(rule.discipline_marks)}</span>
                    </label>`).join('')}
                </div>`).join('');
            ruleList.querySelectorAll('input[name="rule_ids"]').forEach(input => input.addEventListener('change', updateDeduction));
            updateDeduction();
        }

        function updateDeduction() {
            const checked = [...ruleList.querySelectorAll('input[name="rule_ids"]:checked')];
            const total = checked.reduce((sum, item) => sum + Number(item.dataset.points || 0), 0);
            selectedDeduction.textContent = `${total} ${total === 1 ? 'mark' : 'marks'}`;
            const remaining = state.selectedStudent ? Number(state.selectedStudent.discipline_balance) : 0;
            deductionWarning.classList.toggle('hidden', !state.selectedStudent || total <= remaining);
            applyButton.disabled = !state.selectedStudent || total < 1 || total > remaining;
            applyButton.title = total > remaining ? `Only ${remaining} conduct marks remain.` : '';
        }

        async function loadStudents() {
            clearStatus();
            state.selectedClassId = Number(classSelect.value || 0);
            state.students = [];
            state.selectedStudent = null;
            document.getElementById('studentCount').textContent = '0 students';
            renderStudents();
            resetStudentDetail();
            if (!state.selectedClassId) return;
            studentGrid.innerHTML = '<div class="col-span-full rounded-xl bg-white/50 px-4 py-8 text-center text-xs font-semibold text-slate-600"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Loading students…</div>';
            try {
                const data = await request(`${apiUrl}?action=students&class_id=${state.selectedClassId}`);
                state.students = data.students || [];
                document.getElementById('studentCount').textContent = `${state.students.length} students`;
                renderStudents();
            } catch (error) {
                studentGrid.innerHTML = '<div class="col-span-full rounded-xl border border-rose-200 bg-rose-50/80 px-4 py-6 text-center text-xs font-semibold text-rose-700">Students could not be loaded.</div>';
                showStatus(error.message);
            }
        }

        async function selectStudent(studentId) {
            clearStatus();
            state.selectedStudent = state.students.find(student => Number(student.id) === Number(studentId)) || null;
            if (!state.selectedStudent) return;
            renderStudents();
            document.getElementById('incidentNotes').value = '';
            ruleList.querySelectorAll('input[name="rule_ids"]').forEach(input => { input.checked = false; });
            selectedStudentPanel.innerHTML = `<div class="flex items-center justify-between gap-3">
                <div class="min-w-0"><span class="text-[9px] font-extrabold uppercase tracking-wider text-slate-500">Selected student</span>
                    <h3 class="truncate text-sm font-extrabold text-slate-950">${escapeHtml(state.selectedStudent.student_name)}</h3>
                    <p class="text-[10px] font-semibold text-slate-500">${escapeHtml(state.selectedStudent.student_code || '')}</p>
                </div>
                <div class="text-right"><span class="block text-[9px] font-extrabold uppercase tracking-wider text-slate-500">Conduct balance</span>
                    <strong class="text-xl font-extrabold text-sky-800">${Number(state.selectedStudent.discipline_balance)}<span class="text-xs text-slate-500"> / 40</span></strong>
                </div>
            </div>`;
            renderRules();
            await loadHistory();
        }

        async function loadHistory() {
            if (!state.selectedStudent) return;
            incidentHistory.innerHTML = '<div class="col-span-full rounded-xl bg-white/50 px-4 py-5 text-center text-xs font-semibold text-slate-600"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Loading history…</div>';
            try {
                const data = await request(`${apiUrl}?action=history&class_id=${state.selectedClassId}&student_id=${Number(state.selectedStudent.id)}`);
                state.selectedStudent.discipline_balance = Number(data.balance);
                selectedStudentPanel.querySelector('strong').innerHTML = `${Number(data.balance)}<span class="text-xs text-slate-500"> / 40</span>`;
                historyBalance.textContent = `${Number(data.balance)} / 40 conduct marks remaining`;
                renderStudents();
                if (!data.incidents.length) {
                    incidentHistory.innerHTML = '<div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white/35 px-4 py-5 text-center text-xs font-semibold text-slate-600">No deductions have been recorded for this student.</div>';
                    return;
                }
                incidentHistory.innerHTML = data.incidents.map(incident => {
                    const ruleNames = (incident.rules || []).map(rule => `${escapeHtml(rule.rule_name)} (−${Number(rule.deduction_marks)})`).join(', ');
                    const date = new Date(String(incident.created_at).replace(' ', 'T')).toLocaleString();
                    return `<article class="rounded-xl border border-white/90 bg-white/60 p-3">
                        <div class="flex items-start justify-between gap-2">
                            <div><p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">${escapeHtml(date)}</p>
                                <p class="mt-1 text-[11px] font-bold leading-relaxed text-slate-800">${ruleNames}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-rose-50 px-2 py-1 text-[10px] font-extrabold text-rose-700">−${Number(incident.deducted_marks)}</span>
                        </div>
                        <p class="mt-2 text-[10px] text-slate-600">${escapeHtml(incident.teacher_name || 'Teacher')} · balance ${Number(incident.balance_before)} → ${Number(incident.balance_after)}</p>
                        ${incident.notes ? `<p class="mt-1 border-t border-slate-200/80 pt-1.5 text-[10px] leading-relaxed text-slate-600">${escapeHtml(incident.notes)}</p>` : ''}
                    </article>`;
                }).join('');
            } catch (error) {
                incidentHistory.innerHTML = '<div class="col-span-full rounded-xl border border-rose-200 bg-rose-50/80 px-4 py-5 text-center text-xs font-semibold text-rose-700">Conduct history could not be loaded.</div>';
                showStatus(error.message);
            }
            updateDeduction();
        }

        async function applyDeduction() {
            if (!state.selectedStudent) return;
            const selectedRules = [...ruleList.querySelectorAll('input[name="rule_ids"]:checked')].map(input => Number(input.value));
            const total = selectedRules.reduce((sum, id) => {
                const input = ruleList.querySelector(`input[name="rule_ids"][value="${id}"]`);
                return sum + Number(input ? input.dataset.points : 0);
            }, 0);
            if (!selectedRules.length || total > Number(state.selectedStudent.discipline_balance)) return;

            const newBalance = Number(state.selectedStudent.discipline_balance) - total;
            if (!window.confirm(`Deduct ${total} conduct marks from ${state.selectedStudent.student_name}? Their conduct balance will be ${newBalance}/40. Academic marks will not change.`)) return;

            const selectedStudentId = Number(state.selectedStudent.id);
            applyButton.disabled = true;
            applyButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Saving record…';
            clearStatus();
            try {
                const data = await request(`${apiUrl}?action=apply`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        csrf_token: csrfToken,
                        class_id: state.selectedClassId,
                        student_id: Number(state.selectedStudent.id),
                        rule_ids: selectedRules,
                        notes: document.getElementById('incidentNotes').value.trim()
                    })
                });
                state.selectedStudent.discipline_balance = Number(data.balance_after);
                state.selectedStudent.incident_count = Number(state.selectedStudent.incident_count) + 1;
                ruleList.querySelectorAll('input[name="rule_ids"]').forEach(input => { input.checked = false; });
                document.getElementById('incidentNotes').value = '';
                renderStudents();
                await selectStudent(selectedStudentId);
                showStatus(`${data.message} ${data.balance_before} → ${data.balance_after} conduct marks.`, 'success');
            } catch (error) {
                showStatus(error.message);
            } finally {
                applyButton.innerHTML = '<i class="fa-solid fa-shield-halved"></i> Record conduct deduction';
                updateDeduction();
            }
        }

        categorySelect.addEventListener('change', renderClassOptions);
        classSelect.addEventListener('change', loadStudents);
        studentGrid.addEventListener('click', event => {
            const button = event.target.closest('[data-student-id]');
            if (button) selectStudent(Number(button.dataset.studentId));
        });
        applyButton.addEventListener('click', applyDeduction);

        async function initialize() {
            try {
                const data = await request(`${apiUrl}?action=bootstrap`);
                state.classes = data.classes || [];
                state.rules = data.rules || [];
                renderCategoryOptions();
            } catch (error) {
                categorySelect.innerHTML = '<option value="">Could not load categories</option>';
                classSelect.innerHTML = '<option value="">Unavailable</option>';
                classSelect.disabled = true;
                studentGrid.innerHTML = '<div class="col-span-full rounded-xl border border-rose-200 bg-rose-50/80 px-4 py-6 text-center text-xs font-semibold text-rose-700">Class information could not be loaded.</div>';
                showStatus(error.message);
            }
        }

        initialize();
    })();
    </script>
</body>
</html>

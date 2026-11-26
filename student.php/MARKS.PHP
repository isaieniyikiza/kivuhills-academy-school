student_marks.php<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit();
}

require_once '../db.php';

$studentId   = $_SESSION['student_id'];
$studentName = $_SESSION['student_name'] ?? 'Student';
$studentCode = $_SESSION['student_code'] ?? '';
$className   = $_SESSION['class_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Report Cards · KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; }
        body { background-color: #0f172a; color: #f8fafc; min-height: 100vh; }
        .glass-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1.5rem;
        }
        .interactive-card {
            background: rgba(30, 41, 59, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 1rem;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .interactive-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            background: rgba(30, 41, 59, 0.8);
        }
        @media print {
            body { background: #ffffff !important; color: #000000 !important; }
            .no-print { display: none !important; }
            .glass-card { border: none !important; background: none !important; box-shadow: none !important; }
        }
    </style>
</head>
<body class="pb-28 pt-6 px-4 sm:px-6">

<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header -->
    <header class="glass-card p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 no-print">
        <div class="flex items-center gap-3">
            <a href="student_dashboard.php" class="p-2.5 text-slate-400 hover:text-white bg-slate-800/60 rounded-xl transition">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-lg font-extrabold text-slate-100">Academic Report Cards</h1>
                <p class="text-xs text-slate-400">View performance breakdown by term and year</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button id="btnPrint" onclick="window.print()" class="hidden px-4 py-2 text-xs font-bold bg-blue-600 text-white rounded-xl hover:bg-blue-500 transition flex items-center gap-2 shadow-lg shadow-blue-500/20">
                <i class="fa-solid fa-print"></i> Print Report
            </button>
            <button onclick="loadYearsView()" class="px-4 py-2 text-xs font-bold bg-slate-800 text-slate-300 hover:bg-slate-700 rounded-xl transition flex items-center gap-2">
                <i class="fa-solid fa-rotate-left"></i> Reset
            </button>
        </div>
    </header>

    <!-- Main Container -->
    <main class="glass-card p-5 sm:p-6 space-y-4">
        
        <!-- Navigation Breadcrumbs -->
        <div id="breadcrumbNav" class="flex items-center gap-2 text-xs font-bold text-slate-400 pb-2 border-b border-slate-700/50 no-print">
            <span class="text-blue-400 cursor-pointer hover:underline flex items-center gap-1" onclick="loadYearsView()">
                <i class="fa-solid fa-folder"></i> Academic Years
            </span>
            <span id="bcYear" class="hidden flex items-center gap-2">
                <i class="fa-solid fa-chevron-right text-[8px] text-slate-500"></i> 
                <span id="bcYearText" class="text-slate-200"></span>
            </span>
        </div>

        <!-- Dynamic Content Area -->
        <div id="contentGrid" class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
            <div class="col-span-full text-center py-12 text-slate-400 font-semibold text-xs">
                <i class="fa-solid fa-circle-notch fa-spin text-2xl text-blue-500 block mb-3"></i> Loading Academic Years...
            </div>
        </div>
    </main>

</div>

<script>
    const API_ENDPOINT = "api/student_report_api.php";
    const studentRegNumber = "<?= htmlspecialchars($studentCode) ?>";
    const studentClassId = "<?= htmlspecialchars($_SESSION['class_id'] ?? 0) ?>";
    const studentClassName = "<?= htmlspecialchars($className) ?>";
    let selectedYear = "";

    // Load available years
    async function loadYearsView() {
        document.getElementById('btnPrint').classList.add('hidden');
        document.getElementById('bcYear').classList.add('hidden');
        
        const grid = document.getElementById('contentGrid');
        grid.className = "grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2";
        grid.innerHTML = `<div class="col-span-full text-center py-12 text-slate-400 text-xs font-semibold"><i class="fa-solid fa-circle-notch fa-spin text-2xl text-blue-500 block mb-3"></i> Fetching academic years...</div>`;

        try {
            const res = await fetch(`${API_ENDPOINT}?action=get_years`);
            const data = await res.json();
            if(!data.success) throw new Error(data.message);

            if (data.years.length === 0) {
                grid.innerHTML = `<div class="col-span-full text-center py-10 text-slate-400 text-xs font-bold">No academic years recorded.</div>`;
                return;
            }

            grid.innerHTML = data.years.map(y => `
                <div class="interactive-card flex items-center justify-between" onclick="loadStudentMarks('${y}')">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-xl bg-blue-500/10 text-blue-400 flex items-center justify-center font-bold text-base border border-blue-500/20">
                            <i class="fa-solid fa-calendar-days"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-100">Academic Year ${y}</h3>
                            <p class="text-[11px] font-medium text-slate-400">Click to view report cards</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-angle-right text-sm text-slate-500"></i>
                </div>
            `).join('');
        } catch(e) {
            grid.innerHTML = `<div class="col-span-full text-center py-10 text-rose-400 font-bold text-xs"><i class="fa-solid fa-triangle-exclamation text-lg block mb-1"></i> Error: ${e.message}</div>`;
        }
    }

    // Generate Report Card
    async function loadStudentMarks(year) {
        selectedYear = year;
        document.getElementById('bcYearText').textContent = `Year ${year}`;
        document.getElementById('bcYear').classList.remove('hidden');

        const grid = document.getElementById('contentGrid');
        grid.className = "flex flex-col gap-5 pt-2";
        grid.innerHTML = `<div class="text-center py-12 text-slate-400 font-semibold text-xs"><i class="fa-solid fa-circle-notch fa-spin text-2xl text-blue-500 block mb-3"></i> Compiling report card...</div>`;

        try {
            const res = await fetch(`${API_ENDPOINT}?action=get_student_marks&reg_number=${encodeURIComponent(studentRegNumber)}&year=${encodeURIComponent(year)}&class_name=${encodeURIComponent(studentClassName)}&class_id=${studentClassId}`);
            const data = await res.json();
            if(!data.success) throw new Error(data.message);

            document.getElementById('btnPrint').classList.remove('hidden');
            const positions = data.positions || {};
            const terms = Object.keys(data.report);

            if(terms.length === 0) {
                grid.innerHTML = `
                    <div class="p-8 text-center bg-slate-800/40 rounded-xl border border-slate-700/40">
                        <i class="fa-regular fa-folder-open text-3xl text-slate-500 mb-2"></i>
                        <p class="text-xs font-bold text-slate-400">No marks entries found for Academic Year ${year}.</p>
                    </div>`;
                return;
            }

            let reportHtml = '';

            terms.forEach(term => {
                const pos = positions[term];
                const rankBadge = pos 
                    ? `<span class="bg-amber-500/10 text-amber-400 border border-amber-500/20 px-3 py-1 rounded-full font-extrabold text-[11px]"><i class="fa-solid fa-trophy text-amber-400 mr-1"></i> Position: ${pos.rank} / ${pos.out_of}</span>`
                    : '';

                reportHtml += `
                    <div class="p-5 bg-slate-800/40 rounded-xl border border-slate-700/50 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-700/50">
                            <h3 class="text-xs font-black text-slate-200 uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-bookmark text-blue-400"></i> ${term}
                            </h3>
                            ${rankBadge}
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-700/60 text-[10px] uppercase text-slate-400 font-extrabold">
                                        <th class="py-2.5 px-3">Subject Name</th>
                                        <th class="py-2.5 px-3">Assessments</th>
                                        <th class="py-2.5 px-3 text-center">Score</th>
                                        <th class="py-2.5 px-3 text-right">Percentage</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-700/40">
                `;

                const subjects = data.report[term];
                Object.values(subjects).forEach(sub => {
                    const pct = sub.total_possible > 0 ? ((sub.total_obtained / sub.total_possible) * 100).toFixed(1) : '0.0';
                    const catsSummary = sub.assessments.map(a => `<span class="inline-block bg-slate-900/60 px-2 py-0.5 rounded text-[10px] font-medium text-slate-300 border border-slate-700/40">${a.cat_name}: <strong class="text-blue-400">${a.score}/${a.max_score}</strong></span>`).join(' ');

                    reportHtml += `
                        <tr class="hover:bg-slate-800/60 transition">
                            <td class="py-3 px-3 font-bold text-slate-200">${sub.subject_name}</td>
                            <td class="py-3 px-3">
                                <div class="flex flex-wrap gap-1">${catsSummary}</div>
                            </td>
                            <td class="py-3 px-3 text-center font-extrabold text-slate-200">${sub.total_obtained} / ${sub.total_possible}</td>
                            <td class="py-3 px-3 text-right">
                                <span class="inline-block px-2.5 py-0.5 rounded-md font-black text-[11px] ${pct >= 50 ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20'}">
                                    ${pct}%
                                </span>
                            </td>
                        </tr>
                    `;
                });

                reportHtml += `
                                </tbody>
                            </table>
                        </div>
                    </div>
                `;
            });

            grid.innerHTML = reportHtml;

        } catch(e) {
            grid.innerHTML = `<div class="col-span-full text-center py-10 text-rose-400 font-bold text-xs"><i class="fa-solid fa-triangle-exclamation text-lg block mb-1"></i> Error: ${e.message}</div>`;
        }
    }

    document.addEventListener('DOMContentLoaded', loadYearsView);
</script>
</body>
</html>
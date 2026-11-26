<?php
session_start();
if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit;
}
require_once '../db.php';

$teacher_id = (int) $_SESSION['teacher_id'];
$teacher_name = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher', ENT_QUOTES, 'UTF-8');
$teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacher_name) . '&background=0284c7&color=ffffff&size=128';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Explorer • KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --glass-border-light: rgba(255, 255, 255, 0.85);
            --glass-border-mid: rgba(255, 255, 255, 0.55);
            --glass-border-subtle: rgba(255, 255, 255, 0.35);
            --arctic-glow: rgba(125, 211, 252, 0.55);
            --deep-arctic-shadow: rgba(10, 30, 58, 0.25);
        }

        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; }

        .arctic-heading {
            font-family: 'Space Grotesk', 'Plus Jakarta Sans', sans-serif;
            letter-spacing: 0.06em;
        }

        /* ============================================================
           ARCTIC LIQUID GLASS 2.0 ATMOSPHERIC BACKGROUND
           ============================================================ */
        body {
            background: #7da1c4;
            background-image:
                radial-gradient(circle at 12% 14%, rgba(248, 252, 255, 0.95) 0%, transparent 42%),
                radial-gradient(circle at 86% 16%, rgba(186, 230, 253, 0.85) 0%, transparent 48%),
                radial-gradient(circle at 50% 48%, rgba(56, 102, 148, 0.88) 0%, transparent 68%),
                radial-gradient(circle at 85% 88%, rgba(235, 247, 255, 0.92) 0%, transparent 48%),
                radial-gradient(circle at 14% 86%, rgba(76, 124, 172, 0.85) 0%, transparent 52%);
            background-attachment: fixed;
            color: #091526;
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before,
        body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
            filter: blur(75px);
            animation: ambientFloat 16s ease-in-out infinite alternate;
        }

        body::before {
            width: 440px;
            height: 440px;
            top: -8%;
            left: 18%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.72) 0%, rgba(186, 230, 253, 0.25) 70%, transparent 100%);
        }

        body::after {
            width: 480px;
            height: 480px;
            bottom: -10%;
            right: 12%;
            background: radial-gradient(circle, rgba(125, 211, 252, 0.55) 0%, rgba(255, 255, 255, 0.3) 65%, transparent 100%);
            animation-delay: -8s;
        }

        @keyframes ambientFloat {
            0% { transform: translate3d(0, 0, 0) scale(1); }
            100% { transform: translate3d(28px, -22px, 0) scale(1.06); }
        }

        /* ============================================================
           FROSTED SHELL, GLASS CARDS & INTERACTIVE TILES
           ============================================================ */
        .arctic-shell {
            position: relative;
            z-index: 1;
            background: linear-gradient(
                135deg,
                rgba(255, 255, 255, 0.28) 0%,
                rgba(232, 244, 255, 0.14) 50%,
                rgba(255, 255, 255, 0.24) 100%
            );
            backdrop-filter: blur(34px) saturate(165%);
            -webkit-backdrop-filter: blur(34px) saturate(165%);
            border: 1.5px solid var(--glass-border-light);
            box-shadow:
                0 32px 72px -14px rgba(10, 28, 52, 0.34),
                0 0 0 1px rgba(255, 255, 255, 0.25),
                inset 0 1.5px 2px rgba(255, 255, 255, 0.9),
                inset 0 -1.5px 3px rgba(186, 230, 253, 0.35);
            border-radius: 2rem;
        }

        .glass-card {
            position: relative;
            background: linear-gradient(
                145deg,
                rgba(255, 255, 255, 0.34) 0%,
                rgba(235, 246, 255, 0.18) 60%,
                rgba(255, 255, 255, 0.25) 100%
            );
            backdrop-filter: blur(28px) saturate(155%);
            -webkit-backdrop-filter: blur(28px) saturate(155%);
            border-radius: 1.45rem;
            border: 1px solid var(--glass-border-mid);
            box-shadow:
                0 12px 32px -6px rgba(12, 34, 62, 0.16),
                0 2px 6px rgba(12, 34, 62, 0.06),
                inset 0 1.5px 1px rgba(255, 255, 255, 0.85),
                inset 0 -1px 1px rgba(255, 255, 255, 0.25);
        }

        .glass-card::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.85), rgba(255, 255, 255, 0.1) 45%, rgba(186, 230, 253, 0.55));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
        }

        .glass-subtle {
            background: rgba(255, 255, 255, 0.44);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(255, 255, 255, 0.78);
            border-radius: 1rem;
            box-shadow: 0 6px 18px -4px rgba(12, 34, 62, 0.1), inset 0 1px 0 rgba(255, 255, 255, 0.85);
        }

        .interactive-card {
            background: linear-gradient(145deg, rgba(255, 255, 255, 0.42) 0%, rgba(235, 247, 255, 0.22) 100%);
            backdrop-filter: blur(22px) saturate(150%);
            -webkit-backdrop-filter: blur(22px) saturate(150%);
            border: 1px solid rgba(255, 255, 255, 0.76);
            border-radius: 1.15rem;
            padding: 1rem;
            cursor: pointer;
            box-shadow: 0 8px 22px -6px rgba(12, 34, 62, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.85);
            transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .interactive-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.68);
            border-color: #ffffff;
            box-shadow: 0 14px 28px -6px rgba(14, 116, 144, 0.22), inset 0 1px 1px #ffffff;
        }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.62); border-radius: 10px; border: 1px solid rgba(255, 255, 255, 0.3); }
        ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.92); }

        @media print {
            body { background: #ffffff !important; color: #000000 !important; padding: 0 !important; }
            body::before, body::after { display: none !important; }
            .no-print { display: none !important; }
            .arctic-shell, .glass-card, .glass-subtle, .interactive-card {
                background: #ffffff !important;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
                border: 1px solid #cbd5e1 !important;
                box-shadow: none !important;
                padding: 0.75rem !important;
            }
            .report-container { width: 100% !important; max-width: 100% !important; }
        }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body class="p-3 sm:p-5 md:p-8">

    <div class="max-w-[1400px] mx-auto arctic-shell p-4 sm:p-6 md:p-7">
        <div class="glass-card p-4 sm:p-6 flex flex-col md:flex-row gap-6 min-h-[86vh]">

            <!-- SIDEBAR -->
            <aside class="w-full md:w-16 flex md:flex-col items-center justify-between pb-3 md:pb-0 border-b md:border-b-0 md:border-r border-white/55 no-print">
                <div class="flex md:flex-col items-center gap-4">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-white/95 to-sky-100/80 text-sky-900 border border-white flex items-center justify-center font-black text-lg shadow-md">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                </div>
                <img src="<?= $teacherImage ?>" class="w-10 h-10 rounded-full border-2 border-white object-cover shadow-md">
            </aside>

            <!-- MAIN CONTENT AREA -->
            <main class="flex-1 flex flex-col min-w-0 report-container relative z-10">

                <!-- TOP NAVBAR -->
                <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-white/55 mb-5 no-print">
                    <div>
                        <div id="breadcrumbNav" class="flex flex-wrap items-center gap-2 text-xs font-extrabold text-slate-800 mb-1">
                            <span class="text-sky-950 cursor-pointer hover:underline flex items-center gap-1" onclick="loadYearsView()">
                                <i class="fa-solid fa-folder text-sky-800"></i> Academic Years
                            </span>
                            <span id="bcYear" class="hidden flex items-center gap-2"><i class="fa-solid fa-chevron-right text-[8px] text-slate-600"></i> <span id="bcYearText" class="text-sky-950 cursor-pointer hover:underline"></span></span>
                            <span id="bcClass" class="hidden flex items-center gap-2"><i class="fa-solid fa-chevron-right text-[8px] text-slate-600"></i> <span id="bcClassText" class="text-sky-950 cursor-pointer hover:underline"></span></span>
                            <span id="bcStudent" class="hidden flex items-center gap-2"><i class="fa-solid fa-chevron-right text-[8px] text-slate-600"></i> <span id="bcStudentText" class="text-slate-950"></span></span>
                        </div>
                        <h1 class="arctic-heading text-xl sm:text-2xl font-bold text-white uppercase tracking-wider drop-shadow-[0_2px_10px_rgba(12,38,72,0.28)]" id="pageTitle">Select Academic Year</h1>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button id="btnPrint" onclick="window.print()" class="hidden px-4 py-2 text-xs font-extrabold bg-white/88 hover:bg-white text-slate-950 border border-white rounded-xl transition flex items-center gap-2 shadow-md">
                            <i class="fa-solid fa-print text-sky-800"></i> Print Report Card
                        </button>
                        <button onclick="goBack()" class="glass-subtle px-4 py-2 text-xs font-extrabold text-slate-950 hover:bg-white/75 transition flex items-center gap-2">
                            <i class="fa-solid fa-arrow-left text-sky-900"></i> Back
                        </button>
                    </div>
                </header>

                <!-- DYNAMIC DISPLAY CONTAINER -->
                <div id="contentGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 overflow-y-auto flex-1 pr-1">
                    <div class="col-span-full text-center py-12 text-slate-900 font-bold text-xs">
                        <i class="fa-solid fa-circle-notch fa-spin text-2xl text-sky-900 block mb-3"></i> Loading Academic Years...
                    </div>
                </div>

            </main>
        </div>
    </div>

<script>
    const API_ENDPOINT = "api/student_report_api.php";
    let selectedYear = "";
    let selectedClassId = 0;
    let selectedClassName = "";
    let previousPageUrl = "";

    document.addEventListener('DOMContentLoaded', function() {
        if (document.referrer) {
            previousPageUrl = document.referrer;
            sessionStorage.setItem('previous_page_url', previousPageUrl);
        } else {
            previousPageUrl = sessionStorage.getItem('previous_page_url') || 'teacher_dashboard.php';
        }
        loadYearsView();
    });

    function goBack() {
        if (document.referrer || window.history.length > 1) {
            window.history.back();
        } else {
            const storedUrl = sessionStorage.getItem('previous_page_url') || 'teacher_dashboard.php';
            window.location.href = storedUrl;
        }
    }

    // 1. VIEW: LOAD ACADEMIC YEARS
    async function loadYearsView() {
        document.getElementById('btnPrint').classList.add('hidden');
        document.getElementById('pageTitle').textContent = "Select Academic Year";
        document.getElementById('bcYear').classList.add('hidden');
        document.getElementById('bcClass').classList.add('hidden');
        document.getElementById('bcStudent').classList.add('hidden');

        const grid = document.getElementById('contentGrid');
        grid.className = "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 overflow-y-auto flex-1 pr-1";

        try {
            const res = await fetch(`${API_ENDPOINT}?action=get_years`);
            const data = await res.json();
            if(!data.success) throw new Error(data.message);

            grid.innerHTML = data.years.map(y => `
                <div class="interactive-card flex items-center justify-between" onclick="loadClassesView('${y}')">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-xl bg-sky-100/85 text-sky-900 border border-white flex items-center justify-center font-bold text-base shadow-sm"><i class="fa-solid fa-calendar-days"></i></div>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-950">Academic Year ${y}</h3>
                            <p class="text-[11px] font-semibold text-slate-800">Select to explore classes</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-angle-right text-sm text-slate-800"></i>
                </div>
            `).join('');
        } catch(e) {
            grid.innerHTML = `<div class="col-span-full text-center py-10 text-rose-900 font-extrabold text-xs bg-rose-100/75 border border-white rounded-2xl"><i class="fa-solid fa-triangle-exclamation text-lg block mb-1"></i> Error: ${e.message}</div>`;
        }
    }

    // 2. VIEW: LOAD CLASSES
    async function loadClassesView(year) {
        selectedYear = year;
        document.getElementById('btnPrint').classList.add('hidden');
        document.getElementById('pageTitle').textContent = `Classes in Year ${year}`;
        document.getElementById('bcYearText').textContent = `Year ${year}`;
        document.getElementById('bcYearText').onclick = () => loadClassesView(year);
        document.getElementById('bcYear').classList.remove('hidden');
        document.getElementById('bcClass').classList.add('hidden');
        document.getElementById('bcStudent').classList.add('hidden');

        const grid = document.getElementById('contentGrid');
        grid.className = "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 overflow-y-auto flex-1 pr-1";
        grid.innerHTML = `<div class="col-span-full text-center py-12 text-slate-900 font-bold text-xs"><i class="fa-solid fa-circle-notch fa-spin text-2xl text-sky-900 block mb-3"></i> Fetching classes...</div>`;

        try {
            const res = await fetch(`${API_ENDPOINT}?action=get_classes_by_year&year=${encodeURIComponent(year)}`);
            const data = await res.json();
            if(!data.success) throw new Error(data.message);

            if(data.classes.length === 0) {
                grid.innerHTML = `<div class="col-span-full text-center py-10 text-slate-900 text-xs font-extrabold glass-subtle">No records found for Academic Year ${year}.</div>`;
                return;
            }

            grid.innerHTML = data.classes.map(c => `
                <div class="interactive-card flex items-center justify-between" onclick="loadStudentsView(${c.id}, '${c.class_name}')">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-xl bg-indigo-100/85 text-indigo-900 border border-white flex items-center justify-center font-bold text-base shadow-sm"><i class="fa-solid fa-users"></i></div>
                        <div>
                            <h3 class="text-sm font-extrabold text-slate-950">${c.class_name}</h3>
                            <p class="text-[11px] font-semibold text-slate-800">View student directory</p>
                        </div>
                    </div>
                    <i class="fa-solid fa-angle-right text-sm text-slate-800"></i>
                </div>
            `).join('');
        } catch(e) {
            grid.innerHTML = `<div class="col-span-full text-center py-10 text-rose-900 font-extrabold text-xs bg-rose-100/75 border border-white rounded-2xl"><i class="fa-solid fa-triangle-exclamation text-lg block mb-1"></i> Error: ${e.message}</div>`;
        }
    }

    // 3. VIEW: LOAD STUDENTS
    async function loadStudentsView(classId, className) {
        selectedClassId = classId;
        selectedClassName = className;
        document.getElementById('btnPrint').classList.add('hidden');
        document.getElementById('pageTitle').textContent = `Students in ${className}`;
        document.getElementById('bcClassText').textContent = className;
        document.getElementById('bcClassText').onclick = () => loadStudentsView(classId, className);
        document.getElementById('bcClass').classList.remove('hidden');
        document.getElementById('bcStudent').classList.add('hidden');

        const grid = document.getElementById('contentGrid');
        grid.className = "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 overflow-y-auto flex-1 pr-1";
        grid.innerHTML = `<div class="col-span-full text-center py-12 text-slate-900 font-bold text-xs"><i class="fa-solid fa-circle-notch fa-spin text-2xl text-sky-900 block mb-3"></i> Loading student records...</div>`;

        try {
            const res = await fetch(`${API_ENDPOINT}?action=get_students_by_class&class_id=${classId}&class_name=${encodeURIComponent(className)}&year=${encodeURIComponent(selectedYear)}`);
            const data = await res.json();
            if(!data.success) throw new Error(data.message);

            if(data.students.length === 0) {
                grid.innerHTML = `<div class="col-span-full text-center py-10 text-slate-900 text-xs font-extrabold glass-subtle">No students registered under ${className}.</div>`;
                return;
            }

            grid.innerHTML = data.students.map(s => `
                <div class="interactive-card flex items-center justify-between" onclick="loadStudentMarks('${s.reg_number}')">
                    <div class="flex items-center gap-3">
                        <img src="${s.photo_url}" class="w-10 h-10 rounded-full border-2 border-white object-cover shadow-sm">
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-950">${s.full_name}</h3>
                            <p class="text-[10px] font-mono font-bold text-slate-800">ID: ${s.reg_number}</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-extrabold bg-white/85 text-sky-950 px-2.5 py-1 rounded-lg border border-white">View Card</span>
                </div>
            `).join('');
        } catch(e) {
            grid.innerHTML = `<div class="col-span-full text-center py-10 text-rose-900 font-extrabold text-xs bg-rose-100/75 border border-white rounded-2xl"><i class="fa-solid fa-triangle-exclamation text-lg block mb-1"></i> Error: ${e.message}</div>`;
        }
    }

    // 4. VIEW: GENERATE REPORT CARD WITH RANK / POSITION
    async function loadStudentMarks(regNumber) {
        const grid = document.getElementById('contentGrid');
        grid.className = "flex flex-col gap-5 overflow-y-auto flex-1 pr-1";
        grid.innerHTML = `<div class="text-center py-12 text-slate-900 font-bold text-xs"><i class="fa-solid fa-circle-notch fa-spin text-2xl text-sky-900 block mb-3"></i> Compiling report card and position...</div>`;

        try {
            const res = await fetch(`${API_ENDPOINT}?action=get_student_marks&reg_number=${encodeURIComponent(regNumber)}&year=${encodeURIComponent(selectedYear)}&class_name=${encodeURIComponent(selectedClassName)}&class_id=${selectedClassId}`);
            const data = await res.json();
            if(!data.success) throw new Error(data.message);

            const st = data.student;
            const positions = data.positions || {};
            document.getElementById('pageTitle').textContent = `Student Report Card`;
            document.getElementById('bcStudentText').textContent = st.full_name;
            document.getElementById('bcStudent').classList.remove('hidden');
            document.getElementById('btnPrint').classList.remove('hidden');

            const terms = Object.keys(data.report);

            if(terms.length === 0) {
                grid.innerHTML = `
                    <div class="glass-subtle p-8 text-center">
                        <i class="fa-regular fa-folder-open text-3xl text-sky-900/70 mb-2"></i>
                        <p class="text-xs font-extrabold text-slate-900">No marks entries recorded for ${st.full_name} in ${selectedYear}.</p>
                    </div>`;
                return;
            }

            let reportHtml = `
                <div class="glass-subtle p-5 bg-gradient-to-r from-sky-950/85 to-slate-900/85 text-white rounded-2xl shadow-md border border-white/80 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-white/15 border border-white/40 rounded-xl flex items-center justify-center font-black text-xl text-sky-200">
                            <i class="fa-solid fa-id-card"></i>
                        </div>
                        <div>
                            <h2 class="text-base font-extrabold tracking-wide text-white">${st.full_name}</h2>
                            <p class="text-xs text-sky-100 font-mono mt-0.5">Reg Code: ${st.reg_number} | Class: ${st.class_name}</p>
                        </div>
                    </div>
                    <div class="bg-white/20 border border-white/50 text-white text-xs px-3.5 py-1.5 rounded-full font-extrabold">
                        Academic Year ${selectedYear}
                    </div>
                </div>
            `;

            terms.forEach(term => {
                const pos = positions[term];
                const rankBadge = pos
                    ? `<span class="bg-amber-100/90 text-amber-950 border border-white px-3 py-1 rounded-full font-extrabold text-[11px] shadow-sm"><i class="fa-solid fa-trophy text-amber-600 mr-1"></i> Position: ${pos.rank} / ${pos.out_of}</span>`
                    : '';

                reportHtml += `
                    <div class="glass-subtle p-5 border border-white/80 shadow-sm">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4 pb-3 border-b border-white/60">
                            <h3 class="text-xs font-black text-slate-950 uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-bookmark text-sky-800"></i> ${term}
                            </h3>
                            ${rankBadge}
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead>
                                    <tr class="border-b border-white/75 text-[10px] uppercase text-slate-900 font-extrabold bg-white/45">
                                        <th class="py-2.5 px-3">Subject Name</th>
                                        <th class="py-2.5 px-3">Assessments Breakdown</th>
                                        <th class="py-2.5 px-3 text-center">Score</th>
                                        <th class="py-2.5 px-3 text-right">Percentage</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-white/45">
                `;

                const subjects = data.report[term];
                Object.values(subjects).forEach(sub => {
                    const pct = sub.total_possible > 0 ? ((sub.total_obtained / sub.total_possible) * 100).toFixed(1) : '0.0';
                    const catsSummary = sub.assessments.map(a => `<span class="inline-block bg-white/75 border border-white/85 px-2 py-0.5 rounded text-[10px] font-bold text-slate-900">${a.cat_name}: <strong class="text-slate-950">${a.score}/${a.max_score}</strong></span>`).join(' ');

                    reportHtml += `
                        <tr class="hover:bg-white/45 transition">
                            <td class="py-3 px-3 font-extrabold text-slate-950">${sub.subject_name}</td>
                            <td class="py-3 px-3">
                                <div class="flex flex-wrap gap-1">${catsSummary}</div>
                            </td>
                            <td class="py-3 px-3 text-center font-extrabold text-slate-950">${sub.total_obtained} / ${sub.total_possible}</td>
                            <td class="py-3 px-3 text-right">
                                <span class="inline-block px-2.5 py-0.5 rounded-md font-black text-[11px] border border-white/80 ${pct >= 50 ? 'bg-emerald-100/85 text-emerald-950' : 'bg-rose-100/85 text-rose-950'}">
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
            grid.innerHTML = `<div class="col-span-full text-center py-10 text-rose-900 font-extrabold text-xs bg-rose-100/75 border border-white rounded-2xl"><i class="fa-solid fa-triangle-exclamation text-lg block mb-1"></i> Error: ${e.message}</div>`;
        }
    }

    function updatePreviousPage(url) {
        previousPageUrl = url;
        sessionStorage.setItem('previous_page_url', url);
    }

    document.addEventListener('click', function(e) {
        const link = e.target.closest('a');
        if (link && link.href) {
            updatePreviousPage(window.location.href);
        }
    });
</script>
</body>
</html>
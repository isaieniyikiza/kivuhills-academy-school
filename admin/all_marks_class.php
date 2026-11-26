<?php
session_start();

// Security check
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin User';

// ============================================================================
// ACADEMIC & MARKS REPORT HELPER FUNCTIONS
// ============================================================================
define('ALLMARKS_DIR', __DIR__ . '/../teacher/allmarks');

function getCurrentTerm(): string {
    $paths = [
        __DIR__ . '/data/active_term.txt',
        __DIR__ . '/../data/active_term.txt',
        __DIR__ . '/../admin/data/active_term.txt'
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            $text = trim(file_get_contents($path));
            if ($text !== '') return $text;
        }
    }
    return 'Term 1';
}

function getLetterGrade(float $percentage): array {
    if ($percentage >= 80) return ['grade' => 'A', 'color' => 'text-emerald-700 bg-emerald-50 border-emerald-200'];
    if ($percentage >= 70) return ['grade' => 'B', 'color' => 'text-blue-700 bg-blue-50 border-blue-200'];
    if ($percentage >= 60) return ['grade' => 'C', 'color' => 'text-amber-700 bg-amber-50 border-amber-200'];
    if ($percentage >= 50) return ['grade' => 'D', 'color' => 'text-orange-700 bg-orange-50 border-orange-200'];
    return ['grade' => 'F', 'color' => 'text-rose-700 bg-rose-50 border-rose-200'];
}

function getTeacherRemarks(float $percentage): string {
    if ($percentage >= 80) return 'Exceptional performance. Demonstrates outstanding subject mastery.';
    if ($percentage >= 70) return 'Very good work. Shows consistent effort and solid subject understanding.';
    if ($percentage >= 60) return 'Satisfactory performance. Capable of higher achievements with focus.';
    if ($percentage >= 50) return 'Pass mark achieved. Targeted revision required in weaker areas.';
    return 'Below expected standard. Requires immediate intervention and academic support.';
}

function getSubjectAndCategoryInfo(string $filename, PDO $pdo): ?array {
    $cleanName = pathinfo($filename, PATHINFO_FILENAME);
    try {
        $stmt = $pdo->prepare("
            SELECT mc.id AS category_id, mc.category_name, mc.total_marks, mc.class_id, mc.subject_id, s.subject_name, s.subject_code
            FROM marks_categories mc
            LEFT JOIN subjects s ON mc.subject_id = s.id
            WHERE mc.category_name LIKE :search OR :clean LIKE CONCAT('%', mc.category_name, '%')
            LIMIT 1
        ");
        $stmt->execute(['search' => '%' . $cleanName . '%', 'clean'  => $cleanName]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result && !empty($result['subject_name'])) return $result;

        $stmt = $pdo->prepare("
            SELECT id AS subject_id, subject_name, subject_code
            FROM subjects 
            WHERE :clean LIKE CONCAT('%', subject_name, '%') OR :clean LIKE CONCAT('%', subject_code, '%')
            LIMIT 1
        ");
        $stmt->execute(['clean' => $cleanName]);
        $subject = $stmt->fetch(PDO::FETCH_ASSOC);

        return $subject ? [
            'subject_id'    => $subject['subject_id'],
            'subject_name'  => $subject['subject_name'],
            'subject_code'  => $subject['subject_code'],
            'category_name' => $cleanName
        ] : null;
    } catch (Exception $e) {
        return null;
    }
}

function getClassMarksData(int $classId, PDO $pdo): array {
    $stmt = $pdo->prepare("SELECT id, student_name, student_code, photo FROM students WHERE class_id = ? ORDER BY student_name ASC");
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $studentMap = [];
    foreach ($students as $s) {
        $photoUrl = !empty($s['photo']) ? '/nyacyina/admin/' . ltrim($s['photo'], '/') : '/nyacyina/admin/uploads/default.png';
        $studentMap[$s['student_code']] = [
            'id'           => $s['id'],
            'student_name' => $s['student_name'],
            'student_code' => $s['student_code'],
            'photo_url'    => $photoUrl,
            'subjects'     => [],
            'total_score'  => 0,
            'max_possible' => 0,
            'percentage'   => 0,
            'position'     => 0,
            'grade_info'   => null,
            'remarks'      => ''
        ];
    }

    $allFiles = glob(ALLMARKS_DIR . '/*.{csv,txt}', GLOB_BRACE) ?: [];
    foreach ($allFiles as $file) {
        $fileName = basename($file);
        $assignmentData = getSubjectAndCategoryInfo($fileName, $pdo);
        if (isset($assignmentData['class_id']) && (int)$assignmentData['class_id'] !== $classId) continue;

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!$lines) continue;

        $delim = strpos($lines[0], ',') !== false ? ',' : '|';
        $header = array_map('trim', str_getcsv($lines[0], $delim));
        $codeCol = 0; 
        $marksCol = count($header) - 1;

        foreach ($header as $idx => $col) {
            $colLower = strtolower($col);
            if (strpos($colLower, 'code') !== false || strpos($colLower, 'id') !== false) $codeCol = $idx;
            if (strpos($colLower, 'mark') !== false || strpos($colLower, 'score') !== false) $marksCol = $idx;
        }

        $maxMark  = (float)($assignmentData['total_marks'] ?? 100);
        $subjName = $assignmentData['subject_name'] ?? 'General Assessment';
        $subjCode = $assignmentData['subject_code'] ?? 'N/A';

        for ($i = 1; $i < count($lines); $i++) {
            $row = array_map('trim', str_getcsv($lines[$i], $delim));
            if (count($row) < 2) continue;

            $rowCode   = $row[$codeCol] ?? '';
            $markValue = $row[$marksCol] ?? '';

            if (isset($studentMap[$rowCode]) && is_numeric($markValue)) {
                $score = (float)$markValue;
                $subjPct = $maxMark > 0 ? round(($score / $maxMark) * 100, 1) : 0;
                
                $studentMap[$rowCode]['subjects'][] = [
                    'category_name' => $assignmentData['category_name'] ?? 'CAT',
                    'subject_name'  => $subjName,
                    'subject_code'  => $subjCode,
                    'score'         => $score,
                    'max_marks'     => $maxMark,
                    'percentage'    => $subjPct,
                    'grade'         => getLetterGrade($subjPct)['grade']
                ];
                $studentMap[$rowCode]['total_score']  += $score;
                $studentMap[$rowCode]['max_possible'] += $maxMark;
            }
        }
    }

    $classTotalPct = 0;
    foreach ($studentMap as &$data) {
        $data['percentage'] = $data['max_possible'] > 0 ? round(($data['total_score'] / $data['max_possible']) * 100, 1) : 0;
        $data['grade_info'] = getLetterGrade($data['percentage']);
        $data['remarks']    = getTeacherRemarks($data['percentage']);
        $classTotalPct     += $data['percentage'];
    }
    unset($data);

    $studentList = array_values($studentMap);
    usort($studentList, fn($a, $b) => $b['total_score'] <=> $a['total_score']);

    $rank = 1;
    for ($i = 0; $i < count($studentList); $i++) {
        if ($i > 0 && $studentList[$i]['total_score'] < $studentList[$i - 1]['total_score']) {
            $rank = $i + 1;
        }
        $studentList[$i]['position'] = $rank;
    }

    $totalStudents = count($studentList);
    $classAverage  = $totalStudents > 0 ? round($classTotalPct / $totalStudents, 1) : 0;

    return [
        'students'       => $studentList, 
        'total_students' => $totalStudents,
        'class_average'  => $classAverage
    ];
}

// ============================================================================
// ADMIN MARKS REPORT API
// ============================================================================
if (isset($_GET['action']) && $_GET['action'] === 'get_admin_student_report') {
    header('Content-Type: application/json');
    try {
        require_once '../db.php';
        $studentId = (int)($_GET['student_id'] ?? 0);
        
        $stmt = $pdo->prepare("SELECT s.*, c.class_name FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?");
        $stmt->execute([$studentId]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$student) throw new Exception("Student record not found.");

        $student['photo_url'] = !empty($student['photo']) ? '/nyacyina/admin/' . ltrim($student['photo'], '/') : '/nyacyina/admin/uploads/default.png';
        $classData   = getClassMarksData((int)$student['class_id'], $pdo);
        $studentData = current(array_filter($classData['students'], fn($s) => (int)$s['id'] === $studentId));

        echo json_encode([
            'success'       => true,
            'student'       => $student,
            'current_term'  => getCurrentTerm(),
            'current_year'  => date('Y'),
            'report_card'   => $studentData,
            'class_summary' => [
                'total_students' => $classData['total_students'],
                'class_average'  => $classData['class_average']
            ]
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Classes & Students - KIVUHILLS ACADEMY</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css"/>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>
    <style>
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 3px; }
        .img-container img { max-width: 100%; max-height: 300px; }
        .class-card-hover:hover { transform: translateY(-4px); box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
        @media print {
            body * { visibility: hidden; }
            #reportPrintArea, #reportPrintArea * { visibility: visible; }
            #reportPrintArea { position: absolute; left: 0; top: 0; width: 100%; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 font-sans antialiased min-h-screen flex flex-col">

    <div id="toastNotification" class="hidden fixed top-5 right-5 z-50 px-4 py-3 rounded-xl shadow-2xl text-white text-sm flex items-center gap-2 transition-all"></div>

    <header class="bg-white/80 backdrop-blur-md border-b border-slate-200 px-4 sm:px-6 py-3.5 flex justify-between items-center shadow-sm sticky top-0 z-40">
        <div class="flex items-center gap-3">
            <button onclick="toggleMobileMenu()" class="lg:hidden text-slate-700 text-xl p-1.5"><i class="fa-solid fa-bars"></i></button>
            <div class="bg-gradient-to-tr from-sky-600 to-sky-400 text-white p-2.5 rounded-xl hidden sm:flex items-center justify-center">
                <i class="fa-solid fa-graduation-cap text-xl"></i>
            </div>
            <div>
                <h1 class="text-base sm:text-lg font-bold text-slate-900 leading-tight">KIVUHILLS ACADEMY</h1>
                <p class="text-[11px] text-slate-500 hidden sm:block">Class & Student Management</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-2 border-r border-slate-200 pr-3 text-xs sm:text-sm text-slate-600">
                <i class="fa-solid fa-circle-user text-slate-400 text-lg"></i>
                <span class="hidden sm:inline">Welcome, <strong class="text-slate-900"><?php echo $adminName; ?></strong></span>
            </div>
            <a href="logout.php" class="bg-slate-900 text-white text-xs font-semibold px-3 py-2 rounded-xl flex items-center gap-2">
                <i class="fa-solid fa-right-from-bracket"></i><span class="hidden sm:inline">Logout</span>
            </a>
        </div>
    </header>

    <div id="mobileBackdrop" onclick="toggleMobileMenu()" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 lg:hidden"></div>

    <div class="flex flex-1 p-4 sm:p-6 gap-6 relative">
        <aside id="sidebarNav" class="fixed lg:static top-0 left-0 h-full lg:h-auto w-64 bg-slate-900 text-white rounded-2xl flex flex-col justify-between p-5 shadow-2xl shrink-0 z-50 transform -translate-x-full lg:translate-x-0 transition-transform duration-300">
            <div class="space-y-6">
                <div class="flex items-center justify-between pb-5 border-b border-slate-800">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-sky-600 text-white rounded-lg flex items-center justify-center font-bold text-sm">ESN</div>
                        <div>
                            <h2 class="text-sm font-semibold">KIVUHILLS ACADEMY</h2>
                            <span class="text-[11px] text-slate-400 block">Admin Portal</span>
                        </div>
                    </div>
                </div>
                <nav class="space-y-1">
<a href="dashboard.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-gauge-high w-4"></i> Overview
                    </a>
                    <a href="dashboard.php#categories" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-folder-plus w-4"></i> Add Class Category
                    </a>
                    <a href="add_class.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-school w-4"></i> Add class
                    </a>
                    <a href="add_student.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-book-open w-4"></i> Students Management
                    </a>
                    <a href="discipline.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
    <i class="fa-solid fa-scale-balanced w-4"></i> Discipline System
</a>
                    <a href="admin_teachers.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-file-pen w-4"></i> Teacher Management
                    </a>
                  
                    <a href="add_subject.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-calendar-days w-4"></i> Subject Management
                    </a>
                    <a href="add_accountant.php" class="sidebar-link group flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition-all duration-200">
                        <i class="fa-solid fa-calculator w-4 text-slate-400 group-hover:text-white"></i>
                        Accountants
                    </a>
                    <a href="/nyacyina/admin/assing_teacher_class.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-people-arrows w-4"></i> Assign Class to Teacher
                    </a>
                    <a href="/nyacyina/admin/term_admin.php">
                        <button id="navAcademicBtn" class="w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                            <i class="fa-solid fa-calendar-check w-4"></i> Academic Year
                        </button>
                    </a>
                    <a href="parent_control.php" class="flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                        <i class="fa-solid fa-people-roof w-4"></i> Parent Management
                    </a>
                    <a href="/nyacyina/teacher/admin.attendance.php">
                        <button class="w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
                            <i class="fa-solid fa-calendar-check w-4"></i> Attendance
                        </button>
                    </a>
                    
                    
<a href="teacher_permissions.php">
    <button class="w-full text-left flex items-center gap-3 px-3.5 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg text-sm font-medium transition">
        <i class="fa-solid fa-flask w-4"></i> Teacher Permissions
    </button>
</a>




                    <a href="students.php" class="flex items-center gap-3 px-3.5 py-2.5 bg-sky-600 text-white font-medium rounded-lg text-sm"><i class="fa-solid fa-book-open w-4"></i> Report cads</a>
               
                </nav>
            </div>
        </aside>

        <main class="flex-1 flex flex-col gap-6 overflow-hidden w-full">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-6 flex flex-col justify-between flex-1">
                <div>
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center pb-5 border-b border-slate-100 gap-4">
                        <div>
                            <h2 id="viewTitle" class="text-lg sm:text-xl font-bold text-slate-900">Class Categories</h2>
                            <p id="viewSubtitle" class="text-xs text-slate-500 mt-0.5">Click on any class card to view enrolled students.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                            <div id="searchWrapper" class="hidden relative w-full sm:w-64">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                <input type="text" id="searchInput" oninput="filterStudents()" placeholder="Search student..." class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl pl-9 pr-3 py-2 text-xs focus:outline-none">
                            </div>
                            <button id="btnBackToGrid" onclick="showClassesGrid()" class="hidden bg-slate-100 text-slate-700 text-xs font-semibold px-3.5 py-2.5 rounded-xl"><i class="fa-solid fa-arrow-left"></i> Back to Classes</button>
                        </div>
                    </div>

                    <!-- Class Grid View -->
                    <div id="classGridSection" class="mt-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4"></div>

                    <!-- Students Table View -->
                    <div id="studentsTableSection" class="hidden mt-6 overflow-hidden border border-slate-200 rounded-xl shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm min-w-[700px]">
                                <thead class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs font-semibold uppercase">
                                    <tr>
                                        <th class="px-4 py-3.5 text-center">#</th>
                                        <th class="px-4 py-3.5 text-center">Photo</th>
                                        <th class="px-6 py-3.5">Student Code</th>
                                        <th class="px-6 py-3.5">Full Name</th>
                                        <th class="px-6 py-3.5">Gender</th>
                                        <th class="px-6 py-3.5 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="studentsTableBody" class="divide-y divide-slate-100 bg-white"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Student Marks Report Modal (Admin View) -->
    <div id="adminReportModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-y-auto border border-slate-200 p-6 relative">
            <div class="flex justify-between items-center pb-4 border-b border-slate-200 no-print">
                <h3 class="text-base font-bold text-slate-800">📊 Academic Report Card</h3>
                <div class="flex items-center gap-2">
                    <button onclick="window.print()" class="px-3 py-1.5 bg-blue-600 text-white text-xs font-bold rounded-lg"><i class="fa-solid fa-print"></i> Print Report</button>
                    <button onclick="closeAdminReportModal()" class="text-slate-400 hover:text-slate-600 text-lg"><i class="fa-solid fa-xmark"></i></button>
                </div>
            </div>
            <div id="reportPrintArea" class="mt-4 space-y-4"></div>
        </div>
    </div>

    <script>
        let allStudentsData = [];
        let allClassesData = [];
        let currentClassStudents = [];

        function toggleMobileMenu() {
            document.getElementById('sidebarNav').classList.toggle('-translate-x-full');
            document.getElementById('mobileBackdrop').classList.toggle('hidden');
        }

        async function loadInitialData() {
            try {
                const [classesResponse, studentsResponse] = await Promise.all([
                    fetch('api/get_classes_api.php'),
                    fetch('api/manage_students_api.php')
                ]);
                const classesResult = await classesResponse.json();
                const studentsResult = await studentsResponse.json();

                allClassesData = classesResult.success ? (classesResult.data || []) : [];
                allStudentsData = studentsResult.success ? (studentsResult.data || []) : [];

                renderClassGrid();
            } catch (err) {
                showToast('Error connecting to backend database.', 'bg-rose-600');
            }
        }

        function renderClassGrid() {
            const container = document.getElementById('classGridSection');
            container.innerHTML = '';

            const classStudentMap = {};
            allStudentsData.forEach(s => {
                const cName = s.class_name || s.class || 'Unassigned';
                if (!classStudentMap[cName]) classStudentMap[cName] = [];
                classStudentMap[cName].push(s);
            });

            allClassesData.forEach(cls => {
                const cName = cls.class_name;
                const count = (classStudentMap[cName] || []).length;
                
                container.innerHTML += `
                    <div onclick="selectClass('${cName.replace(/'/g, "\\'")}', ${cls.id})" 
                         class="class-card-hover bg-slate-50 border border-slate-200 cursor-pointer rounded-2xl p-5 shadow-sm transition-all duration-300 group">
                        <div class="flex items-center justify-between">
                            <span class="bg-sky-100 text-sky-700 text-xs font-bold px-3 py-1 rounded-full">${count} Students</span>
                            <i class="fa-solid fa-chevron-right text-slate-300 group-hover:text-sky-600"></i>
                        </div>
                        <h3 class="text-xl font-bold text-slate-800 mt-4">${cName}</h3>
                        <p class="text-xs text-slate-400 mt-1">View Student Marks & Reports</p>
                    </div>`;
            });
        }

        function selectClass(className, classId) {
            document.getElementById('classGridSection').classList.add('hidden');
            document.getElementById('studentsTableSection').classList.remove('hidden');
            document.getElementById('btnBackToGrid').classList.remove('hidden');
            document.getElementById('searchWrapper').classList.remove('hidden');

            document.getElementById('viewTitle').textContent = `Class: ${className}`;
            document.getElementById('viewSubtitle').textContent = `View marks and detailed academic reports for ${className}`;

            currentClassStudents = allStudentsData.filter(s => (s.class_name || s.class) === className);
            renderStudentsTable(currentClassStudents);
        }

        function renderStudentsTable(studentsList) {
            const tbody = document.getElementById('studentsTableBody');
            tbody.innerHTML = '';

            if (studentsList.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No students enrolled.</td></tr>`;
                return;
            }

            studentsList.forEach((s, index) => {
                const photoSrc = s.photo && s.photo.trim() !== '' ? s.photo : 'https://ui-avatars.com/api/?name=' + encodeURIComponent(s.student_name || s.full_name || 'S') + '&background=0ea5e9&color=fff';
                const fullName = s.student_name || s.full_name || 'N/A';

                tbody.innerHTML += `
                    <tr class="hover:bg-sky-50/60 border-b border-slate-100">
                        <td class="px-4 py-3 text-center text-xs font-bold text-slate-400">${index + 1}</td>
                        <td class="px-4 py-3 text-center">
                            <img src="${photoSrc}" class="w-10 h-10 rounded-full mx-auto object-cover border" alt="${fullName}">
                        </td>
                        <td class="px-6 py-3 font-mono text-xs font-bold text-sky-600">${s.student_code || 'N/A'}</td>
                        <td class="px-6 py-3 font-bold text-slate-800 text-sm">${fullName}</td>
                        <td class="px-6 py-3 text-xs text-slate-500">${s.gender || '—'}</td>
                        <td class="px-6 py-3 text-right">
                            <button onclick="openAdminReportModal(${s.id})" class="bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold px-3 py-1.5 rounded-lg shadow-sm">
                                <i class="fa-solid fa-file-invoice"></i> View Marks Report
                            </button>
                        </td>
                    </tr>`;
            });
        }

        function showClassesGrid() {
            document.getElementById('studentsTableSection').classList.add('hidden');
            document.getElementById('classGridSection').classList.remove('hidden');
            document.getElementById('btnBackToGrid').classList.add('hidden');
            document.getElementById('searchWrapper').classList.add('hidden');
            renderClassGrid();
        }

        async function openAdminReportModal(studentId) {
            const container = document.getElementById('reportPrintArea');
            container.innerHTML = `<div class="py-12 text-center text-slate-500"><i class="fa-solid fa-spinner fa-spin text-2xl"></i><p class="mt-2 text-xs">Generating report card...</p></div>`;
            document.getElementById('adminReportModal').classList.remove('hidden');

            try {
                const res = await fetch(`?action=get_admin_student_report&student_id=${studentId}`);
                const data = await res.json();

                if (!data.success) {
                    container.innerHTML = `<p class="text-rose-500 text-center py-6">❌ ${data.message}</p>`;
                    return;
                }

                const r = data.report_card;
                const st = data.student;
                const sum = data.class_summary;

                let html = `
                    <div class="border-2 border-slate-800 p-6 rounded-xl bg-white space-y-6">
                        <div class="text-center border-b border-slate-200 pb-4">
                            <h1 class="text-xl font-black uppercase text-slate-900 tracking-wider">ACADEMIC PERFORMANCE REPORT</h1>
                            <p class="text-xs font-semibold text-slate-500 uppercase mt-1">${data.current_term} · ACADEMIC YEAR ${data.current_year}</p>
                        </div>

                        <div class="flex items-center gap-4 p-3 bg-slate-50 rounded-lg border border-slate-200 text-xs">
                            <img src="${st.photo_url}" class="w-16 h-16 rounded-lg object-cover border" onerror="this.src='/nyacyina/admin/uploads/default.png';">
                            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 w-full">
                                <div><span class="text-slate-400 uppercase text-[10px] font-bold">Name</span><p class="font-bold text-slate-800">${st.student_name}</p></div>
                                <div><span class="text-slate-400 uppercase text-[10px] font-bold">Code</span><p class="font-mono font-bold text-sky-600">${st.student_code}</p></div>
                                <div><span class="text-slate-400 uppercase text-[10px] font-bold">Class</span><p class="font-bold text-slate-800">${st.class_name}</p></div>
                                <div><span class="text-slate-400 uppercase text-[10px] font-bold">Class Rank</span><p class="font-black text-amber-600">Rank ${r ? r.position : 'N/A'} of ${sum.total_students}</p></div>
                            </div>
                        </div>

                        <div class="overflow-x-auto border border-slate-200 rounded-lg">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-200 font-bold uppercase text-slate-500 text-[10px]">
                                        <th class="p-2.5">Subject</th>
                                        <th class="p-2.5">Code</th>
                                        <th class="p-2.5">Type</th>
                                        <th class="p-2.5 text-center">Score</th>
                                        <th class="p-2.5 text-center">Max Marks</th>
                                        <th class="p-2.5 text-center">Percentage</th>
                                        <th class="p-2.5 text-center">Grade</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">`;

                if (r && r.subjects && r.subjects.length > 0) {
                    r.subjects.forEach(sub => {
                        html += `
                            <tr>
                                <td class="p-2.5 font-semibold text-slate-800">${sub.subject_name}</td>
                                <td class="p-2.5 font-mono text-slate-500">${sub.subject_code}</td>
                                <td class="p-2.5"><span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px]">${sub.category_name}</span></td>
                                <td class="p-2.5 text-center font-bold">${sub.score}</td>
                                <td class="p-2.5 text-center text-slate-500">${sub.max_marks}</td>
                                <td class="p-2.5 text-center font-semibold">${sub.percentage}%</td>
                                <td class="p-2.5 text-center font-bold">${sub.grade}</td>
                            </tr>`;
                    });
                } else {
                    html += `<tr><td colspan="7" class="p-4 text-center text-slate-400">No marks recorded.</td></tr>`;
                }

                html += `
                                </tbody>
                            </table>
                        </div>

                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 border p-3 rounded-lg bg-slate-50 text-center text-xs">
                            <div><span class="text-[10px] text-slate-400 font-bold uppercase">Total Obtained</span><p class="font-black">${r ? r.total_score : 0} / ${r ? r.max_possible : 0}</p></div>
                            <div><span class="text-[10px] text-slate-400 font-bold uppercase">Average</span><p class="font-black text-emerald-600">${r ? r.percentage : 0}%</p></div>
                            <div><span class="text-[10px] text-slate-400 font-bold uppercase">Overall Grade</span><p class="font-black text-blue-600">${r && r.grade_info ? r.grade_info.grade : 'N/A'}</p></div>
                            <div><span class="text-[10px] text-slate-400 font-bold uppercase">Class Average</span><p class="font-black text-slate-700">${sum.class_average}%</p></div>
                        </div>
                    </div>`;

                container.innerHTML = html;
            } catch (err) {
                container.innerHTML = `<p class="text-rose-500 text-center py-6">❌ Error: ${err.message}</p>`;
            }
        }

        function closeAdminReportModal() {
            document.getElementById('adminReportModal').classList.add('hidden');
        }

        function showToast(msg, bg) {
            const toast = document.getElementById('toastNotification');
            toast.className = `fixed top-5 right-5 z-50 px-4 py-3 rounded-xl shadow-2xl text-white text-sm flex items-center gap-2 transition-all ${bg}`;
            toast.innerHTML = `<i class="fa-solid fa-circle-info"></i> ${msg}`;
            toast.classList.remove('hidden');
            setTimeout(() => toast.classList.add('hidden'), 3500);
        }

        document.addEventListener('DOMContentLoaded', loadInitialData);
    </script>
</body>
</html>






















<!-- Floating Notification Widget Container -->
<div style="position: fixed; bottom: 25px; right: 25px; z-index: 99999; font-family: system-ui, -apple-system, sans-serif;">
    
    <!-- Animated Notification Toast Popup -->
    <div id="chatToast" 
         onclick="openChatAndResetBadge()"
         style="
            display: none;
            align-items: center;
            gap: 12px;
            position: absolute;
            bottom: 75px;
            right: 0;
            width: 280px;
            background: #ffffff;
            padding: 12px 14px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border: 1px solid #e5e7eb;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            animation: toastSlideUp 0.3s ease-out;
            z-index: 100000;
         ">
        <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; flex-shrink: 0; border: 1px solid #e5e7eb;">
            <img src="/nyacyina/logo.jpg" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">
        </div>
        <div style="flex: 1; overflow: hidden;">
            <div id="toastSender" style="font-weight: 700; font-size: 13px; color: #1f2937; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                Sender
            </div>
            <div id="toastMessage" style="font-size: 12px; color: #4b5563; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px;">
                Message preview...
            </div>
        </div>
    </div>

    <!-- Main Floating Trigger Button Wrapper -->
    <div style="position: relative; display: inline-block;">
        
        <!-- Dynamic Unread Counter Badge -->
        <span 
            id="unreadBadge"
            style="
                display: none;
                position: absolute;
                top: -6px;
                right: -6px;
                background: #ef4444;
                color: #ffffff;
                font-size: 12px;
                font-weight: 800;
                border-radius: 999px;
                padding: 0 6px;
                min-width: 22px;
                height: 22px;
                align-items: center;
                justify-content: center;
                border: 2px solid #ffffff;
                box-shadow: 0 3px 8px rgba(0,0,0,0.3);
                z-index: 100001;
                pointer-events: none;
            "
        >0</span>

        <button 
            id="openChatBtn" 
            onclick="openChatAndResetBadge()"
            style="
                position: relative;
                background: linear-gradient(135deg, #0095f6, #0066cc);
                color: #ffffff;
                border: none;
                border-radius: 50%;
                width: 60px;
                height: 60px;
                box-shadow: 0 8px 20px rgba(0, 149, 246, 0.4);
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.2s ease, box-shadow 0.2s ease;
                outline: none;
                z-index: 99999;
            "
            onmouseover="this.style.transform='scale(1.08)'"
            onmouseout="this.style.transform='scale(1)'"
        >
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z">
                </path>
            </svg>
        </button>
    </div>

</div>

<style>
@keyframes toastSlideUp {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<script>
let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0');
let toastTimer = null;

// Request Desktop Notification Permission
if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
    Notification.requestPermission();
}

function openChatAndResetBadge() {
    // Hide and reset unread counter UI
    const badge = document.getElementById('unreadBadge');
    if (badge) {
        badge.innerText = '0';
        badge.style.display = 'none';
    }

    // Redirect to chat page
    window.location.href = '/nyacyina/admin/ajax_chat.php';
}

function checkChatNotifications() {
    fetch('/nyacyina/admin/ajax_chat.php?action=fetch_messages')
        .then(response => response.json())
        .then(data => {
            if (data.status !== 'success' || !Array.isArray(data.data)) return;

            let latestId = notificationLastId;
            let unreadCount = 0;
            let latestNewMsg = null;

            data.data.forEach(msg => {
                const msgId = parseInt(msg.id);
                const isMyMessage = Number(msg.sender_id) === Number(data.current_user_id) && msg.sender_role === data.current_role;

                if (msgId > notificationLastId && !isMyMessage) {
                    unreadCount++;
                    latestNewMsg = msg;
                }

                if (msgId > latestId) {
                    latestId = msgId;
                }
            });

            // Update Badge UI
            const badge = document.getElementById('unreadBadge');
            if (badge) {
                if (unreadCount > 0) {
                    badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                    badge.style.display = 'flex';
                }
            }

            // Trigger Notifications if new message arrives
            if (latestNewMsg) {
                showToastNotification(latestNewMsg);
                triggerBrowserNotification(latestNewMsg);
            }

            // Save state
            if (latestId > notificationLastId) {
                notificationLastId = latestId;
                localStorage.setItem('chat_notification_last_id', latestId);
            }
        })
        .catch(error => {
            console.log('Notification fetch error:', error);
        });
}

function showToastNotification(msg) {
    const toast = document.getElementById('chatToast');
    const toastSender = document.getElementById('toastSender');
    const toastMessage = document.getElementById('toastMessage');

    if (!toast || !toastSender || !toastMessage) return;

    toastSender.innerText = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
    
    let contentPreview = msg.message;
    if (!contentPreview && msg.media_type) {
        contentPreview = `Sent a ${msg.media_type}`;
    }
    toastMessage.innerText = contentPreview || 'New notification received';

    toast.style.display = 'flex';

    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.style.display = 'none';
    }, 4000);
}

// Native Desktop Browser Notification Trigger with custom logo icon
function triggerBrowserNotification(msg) {
    if ("Notification" in window && Notification.permission === "granted") {
        const sender = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
        let bodyText = msg.message;
        if (!bodyText && msg.media_type) {
            bodyText = `Sent a ${msg.media_type}`;
        }

        const notification = new Notification(sender, {
            body: bodyText || 'You received a new message',
            icon: '/nyacyina/logo.jpg'
        });

        notification.onclick = function() {
            window.focus();
            openChatAndResetBadge();
        };
    }
}

// Initial execution and interval check
checkChatNotifications();
setInterval(checkChatNotifications, 5000);
</script>
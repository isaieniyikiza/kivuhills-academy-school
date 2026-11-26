<?php
session_start();

if (!isset($_SESSION['teacher_id'])) {
    header("Location: teacher_login.php");
    exit;
}

require_once '../db.php';

$teacher_id = (int) $_SESSION['teacher_id'];

$teacher_name = htmlspecialchars($_SESSION['teacher_name'] ?? 'Teacher', ENT_QUOTES, 'UTF-8');
$teacherImage = 'https://ui-avatars.com/api/?name=' . urlencode($teacher_name) . '&background=3b82f6&color=ffffff&size=128';

// Get Active Academic Year & Term
$currentYear = date('Y');
$currentTerm = "Term 1";
$termFilePath = __DIR__ . '/../admin/data/active_term.txt';
if (file_exists($termFilePath)) {
    $termContent = trim(file_get_contents($termFilePath));
    if (!empty($termContent)) {
        $parts = explode(" - ", $termContent);
        $currentTerm = count($parts) >= 2 ? trim(end($parts)) : $termContent;
    }
}

// Fetch all classes for the teacher to choose from
$classes = [];
try {
    $stmt = $pdo->prepare("SELECT id, class_name FROM classes ORDER BY class_name ASC");
    $stmt->execute();
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Database fallback
}

// Handle AJAX Request for Students & Consolidated Marks
if (isset($_GET['action']) && $_GET['action'] === 'get_class_data' && isset($_GET['class_id'])) {
    header('Content-Type: application/json');
    $class_id = (int) $_GET['class_id'];

    try {
        // 1. Get all students in this class
        $stmtStudents = $pdo->prepare("SELECT id, reg_number, full_name, photo_url FROM students WHERE class_id = ? ORDER BY full_name ASC");
        $stmtStudents->execute([$class_id]);
        $students = $stmtStudents->fetchAll(PDO::FETCH_ASSOC);

        // 2. Get all subjects taught in this class
        $stmtSubjects = $pdo->prepare("
            SELECT DISTINCT s.id, s.subject_name 
            FROM subjects s 
            JOIN teacher_assignments ta ON s.id = ta.subject_id 
            WHERE ta.class_id = ? 
            ORDER BY s.subject_name ASC
        ");
        $stmtSubjects->execute([$class_id]);
        $subjects = $stmtSubjects->fetchAll(PDO::FETCH_ASSOC);

        // 3. Get all CAT marks recorded by teachers for this class
        $stmtMarks = $pdo->prepare("
            SELECT m.student_reg, m.marks, c.subject_id, c.category_name, c.total_marks
            FROM marks m
            JOIN cat_categories c ON m.cat_id = c.id
            WHERE c.class_id = ?
        ");
        $stmtMarks->execute([$class_id]);
        $rawMarks = $stmtMarks->fetchAll(PDO::FETCH_ASSOC);

        // Process marks by student & subject
        $compiledMarks = [];
        foreach ($rawMarks as $row) {
            $reg = $row['student_reg'];
            $subId = $row['subject_id'];
            if (!isset($compiledMarks[$reg])) {
                $compiledMarks[$reg] = [];
            }
            if (!isset($compiledMarks[$reg][$subId])) {
                $compiledMarks[$reg][$subId] = ['obtained' => 0, 'max' => 0];
            }
            $compiledMarks[$reg][$subId]['obtained'] += (float)$row['marks'];
            $compiledMarks[$reg][$subId]['max'] += (float)$row['total_marks'];
        }

        echo json_encode([
            'success' => true,
            'students' => $students,
            'subjects' => $subjects,
            'marks' => $compiledMarks
        ]);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Class Overview & All Subject Marks</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        
        body {
            background: #dce5ef;
            background-image: radial-gradient(at 10% 10%, rgba(184, 203, 227, 0.7) 0px, transparent 50%),
                              radial-gradient(at 90% 10%, rgba(200, 214, 233, 0.7) 0px, transparent 50%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        .payno-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 1.25rem;
        }

        .class-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 0.85rem;
            padding: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .class-card:hover, .class-card.active {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(59, 130, 246, 0.15);
        }

        .marks-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .marks-table th, .marks-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }

        .marks-table th {
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.05em;
            position: sticky;
            top: 0;
        }

        .tab-btn {
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 700;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .tab-btn.active {
            background: #0f172a;
            color: white;
        }

        .student-photo {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }

        .spinner { animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
    <link rel="stylesheet" href="teacher_page_height.css">
</head>
<body class="p-2 md:p-6">

<div class="max-w-[1400px] mx-auto flex flex-col gap-4">

    <!-- HEADER -->
    <div class="payno-card p-4 flex flex-wrap justify-between items-center gap-3">
        <div class="flex items-center gap-3">
            <a href="teacher_dashboard.php" class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-slate-700 shadow-sm border border-slate-200">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
            <div>
                <h1 class="text-base md:text-lg font-black text-slate-900">🏫 Class Marks & Students Explorer</h1>
                <p class="text-xs text-slate-500 font-medium">Select a class to view all students and overall subject performance</p>
            </div>
        </div>
        <div class="text-right">
            <span class="text-xs font-bold text-slate-800 block"><?= $teacher_name ?></span>
            <span class="text-[10px] text-slate-400 font-semibold">📅 <?= $currentYear ?> | 📆 <?= $currentTerm ?></span>
        </div>
    </div>

    <!-- CLASS SELECTION GRID -->
    <div>
        <h2 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-2">Select a Class</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3">
            <?php foreach ($classes as $cls): ?>
                <div class="class-card flex items-center gap-3" id="class-btn-<?= $cls['id'] ?>" onclick="loadClassData(<?= $cls['id'] ?>, '<?= htmlspecialchars($cls['class_name']) ?>')">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold text-xs shrink-0">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <span class="text-xs font-bold text-slate-800 truncate"><?= htmlspecialchars($cls['class_name']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- MAIN VIEW AREA -->
    <div class="payno-card p-4 flex-1" id="displayArea" style="display: none;">
        
        <!-- HEADER & TABS -->
        <div class="flex flex-wrap justify-between items-center pb-3 border-b border-slate-200 gap-3">
            <div>
                <h2 class="text-sm md:text-base font-extrabold text-slate-900" id="selectedClassName">Class Name</h2>
                <p class="text-xs text-slate-400" id="studentCount">0 Students</p>
            </div>
            
            <div class="flex bg-slate-100 p-1 rounded-lg gap-1 border border-slate-200">
                <button class="tab-btn active" id="tabStudents" onclick="switchTab('students')">
                    <i class="fa-solid fa-user-group mr-1"></i> Students List
                </button>
                <button class="tab-btn text-slate-600" id="tabMarks" onclick="switchTab('marks')">
                    <i class="fa-solid fa-chart-simple mr-1"></i> All Subject Marks
                </button>
            </div>
        </div>

        <!-- SEARCH BOX -->
        <div class="mt-3 mb-3">
            <input type="text" id="searchInput" onkeyup="filterTable()" placeholder="Search student name or reg number..." 
                class="w-full sm:w-72 bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <!-- LOADING SPINNER -->
        <div id="loader" class="text-center py-10" style="display: none;">
            <i class="fa-solid fa-spinner spinner text-2xl text-blue-600"></i>
            <p class="text-xs font-semibold text-slate-400 mt-2">Fetching class information...</p>
        </div>

        <!-- TAB 1: STUDENTS LIST -->
        <div id="studentsView" class="overflow-x-auto max-h-[500px]">
            <table class="marks-table" id="studentsTable">
                <thead>
                    <tr>
                        <th style="width: 50px;">Photo</th>
                        <th>Reg Number</th>
                        <th>Full Name</th>
                    </tr>
                </thead>
                <tbody id="studentsTableBody"></tbody>
            </table>
        </div>

        <!-- TAB 2: MARKS REPORT CARD -->
        <div id="marksView" class="overflow-x-auto max-h-[500px]" style="display: none;">
            <table class="marks-table" id="marksTable">
                <thead id="marksTableHead"></thead>
                <tbody id="marksTableBody"></tbody>
            </table>
        </div>

    </div>

</div>

<script>
    let classData = { students: [], subjects: [], marks: {} };
    let currentTab = 'students';

    async function loadClassData(classId, className) {
        document.querySelectorAll('.class-card').forEach(card => card.classList.remove('active'));
        document.getElementById(`class-btn-${classId}`).classList.add('active');

        document.getElementById('displayArea').style.display = 'block';
        document.getElementById('selectedClassName').textContent = className;
        document.getElementById('loader').style.display = 'block';
        document.getElementById('studentsView').style.display = 'none';
        document.getElementById('marksView').style.display = 'none';

        try {
            const res = await fetch(`class_marks_view.php?action=get_class_data&class_id=${classId}`);
            const data = await res.json();

            if (!data.success) throw new Error(data.message);

            classData = data;
            document.getElementById('studentCount').textContent = `${data.students.length} Enrolled Students`;

            renderStudentsTable();
            renderMarksTable();

            document.getElementById('loader').style.display = 'none';
            switchTab(currentTab);

        } catch (err) {
            alert("Error loading class data: " + err.message);
            document.getElementById('loader').style.display = 'none';
        }
    }

    function switchTab(tab) {
        currentTab = tab;
        if (tab === 'students') {
            document.getElementById('tabStudents').className = 'tab-btn active';
            document.getElementById('tabMarks').className = 'tab-btn text-slate-600';
            document.getElementById('studentsView').style.display = 'block';
            document.getElementById('marksView').style.display = 'none';
        } else {
            document.getElementById('tabMarks').className = 'tab-btn active';
            document.getElementById('tabStudents').className = 'tab-btn text-slate-600';
            document.getElementById('marksView').style.display = 'block';
            document.getElementById('studentsView').style.display = 'none';
        }
        filterTable();
    }

    function renderStudentsTable() {
        const tbody = document.getElementById('studentsTableBody');
        tbody.innerHTML = '';

        if (classData.students.length === 0) {
            tbody.innerHTML = `<tr><td colspan="3" class="text-center py-6 text-slate-400">No students enrolled in this class.</td></tr>`;
            return;
        }

        classData.students.forEach(st => {
            const photo = st.photo_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(st.full_name)}&background=3b82f6&color=ffffff&size=32`;
            const row = document.createElement('tr');
            row.className = 'student-row';
            row.dataset.search = `${st.full_name} ${st.reg_number}`.toLowerCase();
            row.innerHTML = `
                <td><img src="${photo}" class="student-photo" alt=""></td>
                <td class="font-mono text-slate-600">${st.reg_number}</td>
                <td class="font-bold text-slate-800">${st.full_name}</td>
            `;
            tbody.appendChild(row);
        });
    }

    function renderMarksTable() {
        const thead = document.getElementById('marksTableHead');
        const tbody = document.getElementById('marksTableBody');
        thead.innerHTML = '';
        tbody.innerHTML = '';

        // Build Table Header Dynamically for All Subjects
        let headRow = `<tr><th>Student</th>`;
        classData.subjects.forEach(sub => {
            headRow += `<th>${sub.subject_name}</th>`;
        });
        headRow += `</tr>`;
        thead.innerHTML = headRow;

        if (classData.students.length === 0) {
            tbody.innerHTML = `<tr><td colspan="${classData.subjects.length + 1}" class="text-center py-6 text-slate-400">No data found.</td></tr>`;
            return;
        }

        // Build Rows
        classData.students.forEach(st => {
            const row = document.createElement('tr');
            row.className = 'student-row';
            row.dataset.search = `${st.full_name} ${st.reg_number}`.toLowerCase();

            let rowHtml = `<td>
                <span class="font-bold text-slate-800 block">${st.full_name}</span>
                <span class="text-[10px] text-slate-400 font-mono">${st.reg_number}</span>
            </td>`;

            classData.subjects.forEach(sub => {
                const studentMarks = classData.marks[st.reg_number]?.[sub.id];
                if (studentMarks && studentMarks.max > 0) {
                    const score = studentMarks.obtained;
                    const max = studentMarks.max;
                    rowHtml += `<td class="font-semibold text-slate-700">${score} <span class="text-[10px] text-slate-400">/ ${max}</span></td>`;
                } else {
                    rowHtml += `<td class="text-slate-300 font-medium">N/A</td>`;
                }
            });

            rowHtml += `</tr>`;
            row.innerHTML = rowHtml;
            tbody.appendChild(row);
        });
    }

    function filterTable() {
        const query = document.getElementById('searchInput').value.toLowerCase().trim();
        const rows = document.querySelectorAll('#displayArea .student-row');
        rows.forEach(row => {
            const searchData = row.dataset.search || '';
            row.style.display = searchData.includes(query) ? '' : 'none';
        });
    }
</script>
</body>
</html>

















<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$teacher_id = $_SESSION['teacher_id'] ?? null;

// Handle Real-Time AJAX API Requests directly within the component
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['widget_action'])) {
    header('Content-Type: application/json');
    if (!$teacher_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }

    if (!isset($pdo)) {
        @include_once __DIR__ . "/../db.php";
    }

    if ($_POST['widget_action'] === 'fetch_unread') {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
            $stmt->execute([$teacher_id]);
            $unread_count = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = 'teacher' ORDER BY created_at DESC LIMIT 6");
            $stmt->execute([$teacher_id]);
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'unread_count' => $unread_count, 'notifications' => $notifications]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    if ($_POST['widget_action'] === 'mark_read') {
        $nid = intval($_POST['notification_id']);
        try {
            $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ? AND user_type = 'teacher'");
            $stmt->execute([$nid, $teacher_id]);
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false]);
        }
        exit;
    }
}

// Initial count for immediate rendering
$initial_unread = 0;
if ($teacher_id) {
    if (!isset($pdo)) {
        @include_once __DIR__ . "/../db.php";
    }
    if (isset($pdo)) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND user_type = 'teacher' AND is_read = 0");
            $stmt->execute([$teacher_id]);
            $initial_unread = (int)$stmt->fetchColumn();
        } catch (PDOException $e) {}
    }
}
?>

<!-- FontAwesome CDN for Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Floating Notification Component Styles -->
<style>
    #draggableNotifWidget {
        position: fixed;
        bottom: 28px;
        left: 28px;
        z-index: 99999;
        cursor: move;
        user-select: none;
        touch-action: none;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .bell-floating-btn-widget {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: linear-gradient(135deg, #2563eb, #1d4ed8);
        border: 2px solid rgba(255, 255, 255, 0.8);
        box-shadow: 0 12px 28px -6px rgba(37, 99, 235, 0.45), 0 4px 10px rgba(0, 0, 0, 0.1);
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease;
        text-decoration: none;
        outline: none;
        cursor: pointer;
    }
    .bell-floating-btn-widget:hover {
        transform: scale(1.1);
        box-shadow: 0 16px 32px -4px rgba(37, 99, 235, 0.6);
    }
    .bell-floating-btn-widget.pulse-ring::before {
        content: '';
        position: absolute;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        background: #3b82f6;
        animation: bellPulse 2s infinite;
        z-index: -1;
    }
    @keyframes bellPulse {
        0% { transform: scale(0.95); opacity: 0.8; }
        100% { transform: scale(1.6); opacity: 0; }
    }
    .floating-badge-widget {
        position: absolute;
        top: -3px;
        right: -3px;
        background: #ef4444;
        color: #ffffff;
        font-size: 11px;
        font-weight: 800;
        min-width: 22px;
        height: 22px;
        padding: 0 4px;
        border-radius: 999px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #ffffff;
        box-shadow: 0 2px 6px rgba(0,0,0,0.25);
    }
    
    /* Popover Menu */
    .notif-popover {
        position: absolute;
        bottom: 70px;
        left: 0;
        width: 340px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(12px);
        border: 1px solid rgba(226, 232, 240, 0.8);
        border-radius: 16px;
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.18);
        display: none;
        flex-direction: column;
        overflow: hidden;
        z-index: 100000;
        animation: popUp 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    .notif-popover.active { display: flex; }
    @keyframes popUp {
        from { opacity: 0; transform: translateY(12px) scale(0.95); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .notif-header {
        padding: 14px 16px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .notif-header h4 { margin: 0; font-size: 14px; font-weight: 700; color: #0f172a; }
    .notif-body { max-height: 280px; overflow-y: auto; padding: 8px; }
    .notif-item-card {
        padding: 10px 12px;
        border-radius: 10px;
        margin-bottom: 6px;
        background: #ffffff;
        border: 1px solid #f1f5f9;
        transition: background 0.2s;
        cursor: pointer;
    }
    .notif-item-card.unread { background: #eff6ff; border-color: #bfdbfe; }
    .notif-item-card:hover { background: #f1f5f9; }
    .notif-footer {
        padding: 10px;
        text-align: center;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }
    .notif-footer a {
        font-size: 12px;
        font-weight: 600;
        color: #2563eb;
        text-decoration: none;
    }

    /* Toast Notification Styles */
    .notification-toast-widget {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 100001;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(8px);
        border-radius: 14px;
        padding: 14px 18px;
        box-shadow: 0 12px 32px -4px rgba(0,0,0,0.15);
        border-left: 5px solid #2563eb;
        transform: translateX(180%);
        transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        max-width: 340px;
    }
    .notification-toast-widget.show { transform: translateX(0); }
</style>

<!-- Live Toast Component -->
<div id="notificationToastWidget" class="notification-toast-widget">
    <div style="display: flex; align-items: start; gap: 12px;">
        <div style="color: #2563eb; font-size: 20px; margin-top: 2px;">
            <i class="fa-solid fa-bell"></i>
        </div>
        <div>
            <p id="toastTitleWidget" style="margin:0; font-size: 14px; font-weight: 700; color: #0f172a;">New Notification</p>
            <p id="toastMessageWidget" style="margin: 3px 0 0 0; font-size: 12px; color: #475569; line-height: 1.4;"></p>
        </div>
    </div>
</div>

<!-- Floating Draggable Widget -->
<div id="draggableNotifWidget" title="Drag to move | Click to open notifications">
    
    <!-- Popover Notification List -->
    <div class="notif-popover" id="notifPopover">
        <div class="notif-header">
            <h4>Notifications</h4>
            <span style="font-size: 11px; color: #64748b;" id="popoverUnreadCount">0 unread</span>
        </div>
        <div class="notif-body" id="popoverNotifList">
            <div style="text-align: center; color: #94a3b8; font-size: 12px; padding: 20px;">Loading...</div>
        </div>
        <div class="notif-footer">
            <a href="/nyacyina/teacher/Teacher%20transactions.php"><i class="fa-solid fa-arrow-right"></i> Open Teacher Transactions Page</a>
        </div>
    </div>

    <!-- Floating Bell Button -->
    <div class="bell-floating-btn-widget <?php echo $initial_unread > 0 ? 'pulse-ring' : ''; ?>" id="notifWidgetBtn">
        <i class="fa-solid fa-bell" style="font-size: 22px;"></i>
        <span class="floating-badge-widget" id="floatBadgeWidget" style="<?php echo $initial_unread > 0 ? '' : 'display:none;'; ?>">
            <?php echo $initial_unread; ?>
        </span>
    </div>
</div>

<script>
(function() {
    let lastUnreadCountWidget = <?php echo $initial_unread; ?>;
    const dragElem = document.getElementById('draggableNotifWidget');
    const btnElem = document.getElementById('notifWidgetBtn');
    const popoverElem = document.getElementById('notifPopover');
    
    let isDragging = false, currentX, currentY, initialX, initialY, xOffset = 0, yOffset = 0;
    let hasDragged = false;

    // Toggle Popover on Click (only when not dragged)
    btnElem.addEventListener('click', function(e) {
        if (!hasDragged) {
            popoverElem.classList.toggle('active');
            fetchRealtimeNotifications();
        }
    });

    // Close Popover when clicking outside
    document.addEventListener('click', function(e) {
        if (!dragElem.contains(e.target)) {
            popoverElem.classList.remove('active');
        }
    });

    // Touch & Mouse Drag Logic
    dragElem.addEventListener('mousedown', dragStart);
    document.addEventListener('mouseup', dragEnd);
    document.addEventListener('mousemove', drag);

    dragElem.addEventListener('touchstart', dragStart, { passive: false });
    document.addEventListener('touchend', dragEnd);
    document.addEventListener('touchmove', drag, { passive: false });

    function dragStart(e) {
        hasDragged = false;
        if (e.type === "touchstart") {
            initialX = e.touches[0].clientX - xOffset;
            initialY = e.touches[0].clientY - yOffset;
        } else {
            initialX = e.clientX - xOffset;
            initialY = e.clientY - yOffset;
        }
        if (e.target.closest('#draggableNotifWidget')) {
            isDragging = true;
        }
    }

    function dragEnd() {
        initialX = currentX;
        initialY = currentY;
        isDragging = false;
    }

    function drag(e) {
        if (isDragging) {
            e.preventDefault();
            hasDragged = true;
            if (e.type === "touchmove") {
                currentX = e.touches[0].clientX - initialX;
                currentY = e.touches[0].clientY - initialY;
            } else {
                currentX = e.clientX - initialX;
                currentY = e.clientY - initialY;
            }
            xOffset = currentX;
            yOffset = currentY;
            dragElem.style.transform = `translate3d(${currentX}px, ${currentY}px, 0)`;
        }
    }

    function playAudioChime() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.2);
            gain.gain.setValueAtTime(0.1, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.3);
        } catch(e) {}
    }

    function showToastWidget(title, message) {
        const toast = document.getElementById('notificationToastWidget');
        document.getElementById('toastTitleWidget').textContent = title;
        document.getElementById('toastMessageWidget').textContent = message;
        toast.classList.add('show');
        playAudioChime();
        setTimeout(() => toast.classList.remove('show'), 4500);
    }

    // Real-Time AJAX Retreival without Page Refresh
    function fetchRealtimeNotifications() {
        const formData = new FormData();
        formData.append('widget_action', 'fetch_unread');

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;

            const badge = document.getElementById('floatBadgeWidget');
            const popoverCount = document.getElementById('popoverUnreadCount');
            const notifList = document.getElementById('popoverNotifList');

            // Update Badge & Pulse Ring
            if (data.unread_count > 0) {
                badge.textContent = data.unread_count;
                badge.style.display = 'flex';
                btnElem.classList.add('pulse-ring');
            } else {
                badge.style.display = 'none';
                btnElem.classList.remove('pulse-ring');
            }
            if (popoverCount) popoverCount.textContent = data.unread_count + ' unread';

            // Show Toast if new notifications arrived
            if (data.unread_count > lastUnreadCountWidget) {
                if (data.notifications && data.notifications.length > 0) {
                    showToastWidget(data.notifications[0].title, data.notifications[0].message);
                }
            }
            lastUnreadCountWidget = data.unread_count;

            // Render items in popover
            if (data.notifications && data.notifications.length > 0) {
                notifList.innerHTML = data.notifications.map(n => `
                    <div class="notif-item-card ${n.is_read == 0 ? 'unread' : ''}" onclick="markNotificationRead(${n.id})">
                        <p style="margin: 0; font-size: 13px; font-weight: 700; color: #1e293b;">${escapeHtml(n.title)}</p>
                        <p style="margin: 2px 0 0 0; font-size: 11px; color: #64748b;">${escapeHtml(n.message)}</p>
                    </div>
                `).join('');
            } else {
                notifList.innerHTML = `<div style="text-align: center; color: #94a3b8; font-size: 12px; padding: 20px;">No notifications found</div>`;
            }
        })
        .catch(() => {});
    }

    window.markNotificationRead = function(id) {
        const formData = new FormData();
        formData.append('widget_action', 'mark_read');
        formData.append('notification_id', id);

        fetch(window.location.href, {
            method: 'POST',
            body: formData
        }).then(() => {
            fetchRealtimeNotifications();
            window.location.href = '/nyacyina/teacher/Teacher%20transactions.php';
        });
    };

    function escapeHtml(str) {
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    // Auto-poll notifications every 3 seconds for live updates
    setInterval(fetchRealtimeNotifications, 3000);
})();
</script>




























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

        <!-- Floating Chat Button -->
        <button 
            id="openChatBtn" 
            onclick="openChatAndResetBadge()"
            style="
                position: relative;
                background: #ffffff;
                border: 2px solid #e5e7eb;
                border-radius: 50%;
                width: 60px;
                height: 60px;
                box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.2s ease, box-shadow 0.2s ease;
                outline: none;
                z-index: 99999;
                overflow: hidden;
                padding: 0;
            "
            onmouseover="this.style.transform='scale(1.08)'"
            onmouseout="this.style.transform='scale(1)'"
        >
            <img src="/nyacyina/logo.jpg" alt="Chat" style="width: 100%; height: 100%; object-fit: cover;">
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

if ("Notification" in window && Notification.permission !== "granted" && Notification.permission !== "denied") {
    Notification.requestPermission();
}

function openChatAndResetBadge() {
    // Save current URL as previous page location
    sessionStorage.setItem('chat_return_url', window.location.href);

    // Reset unread counter UI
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

            const badge = document.getElementById('unreadBadge');
            if (badge) {
                if (unreadCount > 0) {
                    badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                    badge.style.display = 'flex';
                }
            }

            if (latestNewMsg) {
                showToastNotification(latestNewMsg);
                triggerBrowserNotification(latestNewMsg);
            }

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

function triggerBrowserNotification(msg) {
    if ("Notification" in window && Notification.permission === "granted") {
        const sender = msg.sender_name ? `${msg.sender_name} (${msg.sender_role})` : 'New Message';
        let bodyText = msg.message;
        if (!bodyText && msg.media_type) {
            bodyText = `Sent a ${msg.media_type}`;
        }

        const notification = new Notification(sender, {
            body: bodyText || 'You received a new message',
            icon: '../nyacyina/logo.jpg'
        });

        notification.onclick = function() {
            window.focus();
            openChatAndResetBadge();
        };
    }
}

checkChatNotifications();
setInterval(checkChatNotifications, 5000);
</script>
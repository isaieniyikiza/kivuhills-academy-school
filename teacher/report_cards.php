<?php
session_start();

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
| Change this path if your db.php is in another folder.
*/
require_once __DIR__ . '/../db.php';

/*
|--------------------------------------------------------------------------
| OPTIONAL LOGIN PROTECTION
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION['teacher_id']) && !isset($_SESSION['admin_id'])) {
    // Uncomment if you want strict login protection:
    // header("Location: ../login.php");
    // exit;
}

function getGrade($percentage)
{
    if ($percentage >= 80) return 'A';
    if ($percentage >= 70) return 'B';
    if ($percentage >= 60) return 'C';
    if ($percentage >= 50) return 'D';
    return 'F';
}

function getActiveYear($pdo)
{
    /*
    This tries to find the active academic year.

    Change table/column names here if your database
    uses different names.
    */

    try {
        $stmt = $pdo->query("
            SELECT *
            FROM academic_years
            WHERE active = 1
            LIMIT 1
        ");

        $year = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($year) {
            return $year;
        }
    } catch (Exception $e) {
        /*
        Fallback to current_year.txt
        */
    }

    $yearFile = __DIR__ . '/../cureent_year.txt';

    if (file_exists($yearFile)) {
        return [
            'id' => trim(file_get_contents($yearFile)),
            'year' => trim(file_get_contents($yearFile))
        ];
    }

    return null;
}

function getActiveTerm()
{
    $termFile = __DIR__ . '/../current_term.txt';

    if (file_exists($termFile)) {
        return trim(file_get_contents($termFile));
    }

    return 'Term 1';
}


/*
|--------------------------------------------------------------------------
| GET ACTIVE YEAR AND TERM
|--------------------------------------------------------------------------
*/

$activeYear = getActiveYear($pdo);
$activeYearId = $activeYear['id'] ?? '';
$activeYearName = $activeYear['year'] ?? $activeYearId;

$activeTerm = getActiveTerm();


/*
|--------------------------------------------------------------------------
| LOAD ALL CLASSES
|--------------------------------------------------------------------------
*/

$classes = [];

try {

    $stmt = $pdo->query("
        SELECT id, class_name
        FROM classes
        ORDER BY class_name ASC
    ");

    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {

    $classes = [];

}


/*
|--------------------------------------------------------------------------
| SELECT CLASS
|--------------------------------------------------------------------------
*/

$selectedClassId = isset($_GET['class_id'])
    ? (int)$_GET['class_id']
    : 0;


/*
|--------------------------------------------------------------------------
| LOAD STUDENTS IN SELECTED CLASS
|--------------------------------------------------------------------------
*/

$students = [];

$selectedClassName = '';

if ($selectedClassId > 0) {

    try {

        $stmt = $pdo->prepare("
            SELECT id, student_name, reg_number
            FROM students
            WHERE class_id = ?
            ORDER BY student_name ASC
        ");

        $stmt->execute([$selectedClassId]);

        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);


        foreach ($classes as $class) {

            if ((int)$class['id'] === $selectedClassId) {

                $selectedClassName = $class['class_name'];

                break;

            }

        }

    } catch (Exception $e) {

        $students = [];

    }

}


/*
|--------------------------------------------------------------------------
| SELECT STUDENT
|--------------------------------------------------------------------------
*/

$selectedStudentId = isset($_GET['student_id'])
    ? (int)$_GET['student_id']
    : 0;

$student = null;

$subjectsReport = [];

$overallTotal = 0;

$overallMax = 0;

$overallPercentage = 0;

$overallGrade = '';


/*
|--------------------------------------------------------------------------
| LOAD STUDENT INFORMATION
|--------------------------------------------------------------------------
*/

if ($selectedStudentId > 0) {

    try {

        $stmt = $pdo->prepare("
            SELECT
                s.id,
                s.student_name,
                s.reg_number,
                s.class_id,
                c.class_name
            FROM students s
            LEFT JOIN classes c ON c.id = s.class_id
            WHERE s.id = ?
            LIMIT 1
        ");

        $stmt->execute([$selectedStudentId]);

        $student = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (Exception $e) {

        $student = null;

    }

}


/*
|--------------------------------------------------------------------------
| LOAD REPORT CARD
|--------------------------------------------------------------------------
|
| This retrieves:
|
| ALL SUBJECTS
| ALL CATS
| ALL MARKS
| FROM ALL TEACHERS
|
| It does NOT filter by teacher_id.
|
|--------------------------------------------------------------------------
*/

if ($student) {

    try {

        /*
        Get all marks for this student.

        IMPORTANT:
        This query assumes:

        marks_entries.student_id
        marks_entries.cat_id
        marks_categories.id
        marks_categories.subject_id
        marks_categories.class_id
        marks_categories.year
        marks_categories.term
        marks_categories.total_marks
        subjects.id
        subjects.subject_name

        Adjust column names if yours are different.
        */

        $sql = "

            SELECT

                sub.id AS subject_id,
                sub.subject_name,

                mc.id AS cat_id,
                mc.category_name,
                mc.total_marks,

                me.marks

            FROM marks_categories mc

            INNER JOIN subjects sub
                ON sub.id = mc.subject_id

            LEFT JOIN marks_entries me
                ON me.cat_id = mc.id
                AND me.student_id = :student_id

            WHERE mc.class_id = :class_id

            AND mc.year = :year

            AND mc.term = :term

            ORDER BY
                sub.subject_name ASC,
                mc.id ASC

        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([

            ':student_id' => $student['id'],

            ':class_id' => $student['class_id'],

            ':year' => $activeYearId,

            ':term' => $activeTerm

        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);


        /*
        --------------------------------------------------------------
        GROUP CATS BY SUBJECT
        --------------------------------------------------------------
        */

        foreach ($rows as $row) {

            $subjectId = $row['subject_id'];

            if (!isset($subjectsReport[$subjectId])) {

                $subjectsReport[$subjectId] = [

                    'subject_name' => $row['subject_name'],

                    'cats' => [],

                    'total' => 0,

                    'max_total' => 0,

                    'percentage' => 0,

                    'grade' => ''

                ];

            }


            $mark = $row['marks'];

            $max = $row['total_marks'];


            /*
            Only count CATs where a mark exists.

            This prevents an unfinished CAT from
            automatically counting as zero.
            */

            if ($mark !== null) {

                $subjectsReport[$subjectId]['total'] += (float)$mark;

                $subjectsReport[$subjectId]['max_total'] += (float)$max;

                $overallTotal += (float)$mark;

                $overallMax += (float)$max;

            }


            $subjectsReport[$subjectId]['cats'][] = [

                'name' => $row['category_name'],

                'mark' => $mark,

                'max' => $max

            ];

        }


        /*
        --------------------------------------------------------------
        CALCULATE SUBJECT PERCENTAGES
        --------------------------------------------------------------
        */

        foreach ($subjectsReport as $key => $subjectData) {

            $total = $subjectData['total'];

            $maxTotal = $subjectData['max_total'];

            $percentage = 0;

            if ($maxTotal > 0) {

                $percentage = ($total / $maxTotal) * 100;

            }

            $subjectsReport[$key]['percentage'] = $percentage;

            $subjectsReport[$key]['grade'] = getGrade($percentage);

        }


        /*
        --------------------------------------------------------------
        OVERALL PERCENTAGE
        --------------------------------------------------------------
        */

        if ($overallMax > 0) {

            $overallPercentage =
                ($overallTotal / $overallMax) * 100;

        }

        $overallGrade = getGrade($overallPercentage);

    } catch (Exception $e) {

        $reportError = $e->getMessage();

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Student Report Cards</title>

<script src="https://cdn.tailwindcss.com"></script>

<link
rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

body {
    background: #f1f5f9;
}

.report-card {
    background: white;
    max-width: 1000px;
    margin: auto;
}

@media print {

    body {
        background: white;
    }

    .no-print {
        display: none !important;
    }

    .report-card {
        box-shadow: none !important;
        max-width: 100%;
    }

}

</style>

    <link rel="stylesheet" href="teacher_page_height.css">
</head>

<body class="min-h-screen">

<!-- HEADER -->

<div class="bg-slate-900 text-white py-6 no-print">

```
<div class="max-w-6xl mx-auto px-4">

    <div class="flex flex-col md:flex-row justify-between gap-4">

        <div>

            <h1 class="text-2xl font-bold">

                <i class="fa-solid fa-file-lines text-blue-400"></i>

                Student Report Card System

            </h1>

            <p class="text-slate-300 text-sm mt-1">

                KIVUHILLS ACADEMY TSS

            </p>

        </div>


        <div class="text-right">

            <div class="text-sm">

                Academic Year:

                <strong>

                    <?= htmlspecialchars($activeYearName) ?>

                </strong>

            </div>


            <div class="text-sm mt-1">

                Active Term:

                <strong>

                    <?= htmlspecialchars($activeTerm) ?>

                </strong>

            </div>

        </div>

    </div>

</div>
```

</div>

<div class="max-w-6xl mx-auto px-4 py-8">

<?php if ($selectedStudentId === 0): ?>

<!-- ========================================================= -->

<!-- STEP 1: SHOW CLASSES -->

<!-- ========================================================= -->

<?php if ($selectedClassId === 0): ?>

<div class="mb-6">

```
<h2 class="text-xl font-bold text-slate-800">

    <i class="fa-solid fa-school text-blue-600"></i>

    Select a Class

</h2>

<p class="text-slate-500 text-sm mt-1">

    Choose a class to see all students.

</p>
```

</div>

<div class="grid
grid-cols-1
sm:grid-cols-2
lg:grid-cols-3
gap-5">

<?php foreach ($classes as $class): ?>

<a

href="?class_id=<?= (int)$class['id'] ?>"

class="bg-white
rounded-xl
shadow-sm
border
border-slate-200
p-6
hover:shadow-lg
hover:border-blue-400
transition">

<div class="flex items-center justify-between">

```
<div>

    <h3 class="font-bold text-lg text-slate-800">

        <?= htmlspecialchars($class['class_name']) ?>

    </h3>

    <p class="text-sm text-slate-500">

        View Students

    </p>

</div>


<div class="w-12 h-12
bg-blue-100
text-blue-600
rounded-full
flex
items-center
justify-center">

    <i class="fa-solid fa-users"></i>

</div>
```

</div>

</a>

<?php endforeach; ?>

</div>

<!-- ========================================================= -->

<!-- STEP 2: SHOW STUDENTS -->

<!-- ========================================================= -->

<?php else: ?>

<div class="flex
items-center
justify-between
mb-6
no-print">

```
<div>

    <h2 class="text-xl font-bold text-slate-800">

        <i class="fa-solid fa-users text-blue-600"></i>

        <?= htmlspecialchars($selectedClassName) ?>

    </h2>

    <p class="text-sm text-slate-500">

        Select a student to view the report card.

    </p>

</div>


<a

href="report_cards.php"

class="bg-slate-200
px-4
py-2
rounded-lg
text-sm
font-semibold">

    ← All Classes

</a>
```

</div>

<div class="grid
grid-cols-1
md:grid-cols-2
lg:grid-cols-3
gap-4">

<?php foreach ($students as $s): ?>

<a

href="?class_id=<?= (int)$selectedClassId ?>&student_id=<?= (int)$s['id'] ?>"

class="bg-white
border
border-slate-200
rounded-xl
p-5
hover:border-blue-500
hover:shadow-md
transition">

<div class="flex items-center gap-4">

<div class="w-12
h-12
rounded-full
bg-blue-100
text-blue-600
flex
items-center
justify-center
font-bold">

<?= strtoupper(substr($s['student_name'], 0, 1)) ?>

</div>

<div>

<h3 class="font-bold text-slate-800">

<?= htmlspecialchars($s['student_name']) ?>

</h3>

<p class="text-xs text-slate-500">

<?= htmlspecialchars($s['reg_number'] ?? 'No Registration Number') ?>

</p>

</div>

</div>

<div class="mt-4
text-blue-600
text-sm
font-semibold">

View Report Card

<i class="fa-solid fa-arrow-right"></i>

</div>

</a>

<?php endforeach; ?>

</div>

<?php endif; ?>

<?php else: ?>

<!-- ========================================================= -->

<!-- STEP 3: STUDENT REPORT CARD -->

<!-- ========================================================= -->

<div class="no-print
mb-5
flex
justify-between">

<a

href="?class_id=<?= (int)$student['class_id'] ?>"

class="bg-slate-200
px-4
py-2
rounded-lg
font-semibold
text-sm">

← Back to Students

</a>

<button

onclick="window.print()"

class="bg-blue-600
hover:bg-blue-700
text-white
px-5
py-2
rounded-lg
font-semibold
text-sm">

<i class="fa-solid fa-print"></i>

Print Report Card

</button>

</div>

<div class="report-card
shadow-xl
rounded-xl
overflow-hidden">

<!-- SCHOOL HEADER -->

<div class="bg-slate-900
text-white
p-8
text-center">

<h1 class="text-2xl font-bold">

KIVUHILLS ACADEMY TSS

</h1>

<p class="text-slate-300 mt-1">

STUDENT ACADEMIC REPORT CARD

</p>

<div class="mt-4
text-sm">

Academic Year:

<strong>

<?= htmlspecialchars($activeYearName) ?>

</strong>

   |

  

Term:

<strong>

<?= htmlspecialchars($activeTerm) ?>

</strong>

</div>

</div>

<!-- STUDENT INFORMATION -->

<div class="p-6
border-b
border-slate-200">

<div class="grid
grid-cols-1
md:grid-cols-2
gap-4
text-sm">

<div>

<span class="text-slate-500">

Student Name:

</span>

<strong>

<?= htmlspecialchars($student['student_name']) ?>

</strong>

</div>

<div>

<span class="text-slate-500">

Registration Number:

</span>

<strong>

<?= htmlspecialchars($student['reg_number'] ?? '-') ?>

</strong>

</div>

<div>

<span class="text-slate-500">

Class:

</span>

<strong>

<?= htmlspecialchars($student['class_name']) ?>

</strong>

</div>

<div>

<span class="text-slate-500">

Number of Subjects:

</span>

<strong>

<?= count($subjectsReport) ?>

</strong>

</div>

</div>

</div>

<!-- SUBJECT RESULTS -->

<div class="p-6">

<h2 class="font-bold
text-lg
text-slate-800
mb-4">

Academic Performance

</h2>

<div class="overflow-x-auto">

<table class="w-full
border-collapse
text-sm">

<thead>

<tr class="bg-slate-100">

<th class="border p-3 text-left">

Subject

</th>

<th class="border p-3">

Assessments

</th>

<th class="border p-3">

Total

</th>

<th class="border p-3">

Maximum

</th>

<th class="border p-3">

Percentage

</th>

<th class="border p-3">

Grade

</th>

</tr>

</thead>

<tbody>

<?php if (empty($subjectsReport)): ?>

<tr>

<td
colspan="6"
class="border
p-8
text-center
text-slate-500">

No marks have been entered for this student yet.

</td>

</tr>

<?php endif; ?>

<?php foreach ($subjectsReport as $subject): ?>

<tr>

<td class="border p-3 font-semibold">

<?= htmlspecialchars($subject['subject_name']) ?>

</td>

<td class="border p-3">

<?php foreach ($subject['cats'] as $cat): ?>

<div class="mb-1">

<strong>

<?= htmlspecialchars($cat['name']) ?>:

</strong>

<?php if ($cat['mark'] !== null): ?>

<?= number_format($cat['mark'], 1) ?>

/

<?= number_format($cat['max'], 1) ?>

<?php else: ?>

<span class="text-slate-400">

Not entered

</span>

<?php endif; ?>

</div>

<?php endforeach; ?>

</td>

<td class="border p-3 text-center">

<?= number_format($subject['total'], 1) ?>

</td>

<td class="border p-3 text-center">

<?= number_format($subject['max_total'], 1) ?>

</td>

<td class="border p-3 text-center
font-bold">

<?= number_format($subject['percentage'], 1) ?>%

</td>

<td class="border p-3
text-center
font-bold">

<?= htmlspecialchars($subject['grade']) ?>

</td>

</tr>

<?php endforeach; ?>

</tbody>

<tfoot>

<tr class="bg-blue-50
font-bold">

<td
colspan="2"
class="border
p-4
text-right">

OVERALL RESULT

</td>

<td class="border
p-4
text-center">

<?= number_format($overallTotal, 1) ?>

</td>

<td class="border
p-4
text-center">

<?= number_format($overallMax, 1) ?>

</td>

<td class="border
p-4
text-center
text-blue-700
text-lg">

<?= number_format($overallPercentage, 1) ?>%

</td>

<td class="border
p-4
text-center
text-lg">

<?= htmlspecialchars($overallGrade) ?>

</td>

</tr>

</tfoot>

</table>

</div>

<!-- SUMMARY -->

<div class="grid
grid-cols-1
md:grid-cols-3
gap-4
mt-8">

<div class="bg-slate-100
rounded-xl
p-5
text-center">

<div class="text-xs
text-slate-500">

Overall Total

</div>

<div class="text-2xl
font-bold
text-slate-800
mt-2">

<?= number_format($overallTotal, 1) ?>

</div>

</div>

<div class="bg-blue-50
rounded-xl
p-5
text-center">

<div class="text-xs
text-slate-500">

Overall Percentage

</div>

<div class="text-2xl
font-bold
text-blue-700
mt-2">

<?= number_format($overallPercentage, 1) ?>%

</div>

</div>

<div class="bg-green-50
rounded-xl
p-5
text-center">

<div class="text-xs
text-slate-500">

Overall Grade

</div>

<div class="text-2xl
font-bold
text-green-700
mt-2">

<?= htmlspecialchars($overallGrade) ?>

</div>

</div>

</div>

<!-- SIGNATURE AREA -->

<div class="grid
grid-cols-2
gap-10
mt-16
pb-6
text-center
text-sm">

<div>

<div class="border-t
border-slate-400
pt-2">

Class Teacher

</div>

</div>

<div>

<div class="border-t
border-slate-400
pt-2">

Head Teacher

</div>

</div>

</div>

</div>

</div>

<?php endif; ?>

</div>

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
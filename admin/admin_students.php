<?php
session_start();

// Security check - Only admin can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
include "../db.php";

// Fallback user display name if not set in session
$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);

// Fetch all classes for the dropdown filter
$classes = $conn->query("SELECT * FROM classes");

// Fetch students based on selected class
$selected_class = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$students_query = "SELECT * FROM students";
if ($selected_class > 0) {
    $students_query .= " WHERE class_id = $selected_class";
}
$students = $conn->query($students_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - View Students & Manage Marks — Kivuhills Academy</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS & Font Awesome -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
        }

        html, body {
            width: 100vw;
            height: 100vh;
            overflow: hidden;
        }

        body {
            background: #94a3b8 url('https://images.unsplash.com/photo-1518837695005-2083093ee35b?auto=format&fit=crop&w=2000&q=80') center/cover no-repeat fixed;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #0f172a;
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 5px; height: 5px; }
        ::-webkit-scrollbar-track { background: rgba(255, 255, 255, 0.1); }
        ::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.3); border-radius: 10px; }

        .glass-wrapper {
            width: 100%;
            max-width: 1500px;
            height: calc(100vh - 40px);
            background: rgba(255, 255, 255, 0.22);
            backdrop-filter: blur(35px);
            -webkit-backdrop-filter: blur(35px);
            border-radius: 32px;
            border: 1px solid rgba(255, 255, 255, 0.45);
            box-shadow: 0 30px 60px -12px rgba(15, 23, 42, 0.25);
            display: flex;
            overflow: hidden;
        }

        /* SIDEBAR */
        .sidebar {
            width: 260px;
            padding: 24px 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: rgba(255, 255, 255, 0.15);
            border-right: 1px solid rgba(255, 255, 255, 0.3);
            flex-shrink: 0;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 24px;
        }

        .brand-icon {
            width: 40px;
            height: 40px;
            background: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: 1px solid rgba(255,255,255,0.8);
        }
        .brand-icon img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .nav-menu {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 6px;
            max-height: calc(100vh - 230px);
            overflow-y: auto;
            padding-right: 4px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 16px;
            border-radius: 16px;
            color: #334155;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.25s ease;
        }

        .nav-item:hover {
            background: rgba(255, 255, 255, 0.35);
            color: #0f172a;
        }

        .nav-item.active {
            background: #0284c7;
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(2, 132, 199, 0.35);
        }

        .user-profile {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(255, 255, 255, 0.3);
            padding: 10px 14px;
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.4);
            margin-top: 10px;
        }

        .avatar-badge {
            width: 34px;
            height: 34px;
            background: #0284c7;
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 12px;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            padding: 28px 36px;
            display: flex;
            flex-direction: column;
            gap: 16px;
            overflow-y: auto;
        }

        .top-bar {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
        }

        .page-title h1 {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.5px;
        }

        .page-title p {
            font-size: 12px;
            color: #475569;
            font-weight: 500;
            margin-top: 2px;
        }

        .notif-btn {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0f172a;
            cursor: pointer;
            position: relative;
        }

        .notif-badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background: #ef4444;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        /* GLASS BOX & TABLE */
        .glass-box {
            background: rgba(255, 255, 255, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(20px);
            border-radius: 22px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            flex: 1;
        }

        .btn-delete {
            background-color: #ef4444;
            color: white;
            border: none;
            padding: 4px 10px;
            cursor: pointer;
            border-radius: 8px;
            font-size: 10px;
            font-weight: 700;
            transition: background 0.2s;
        }
        .btn-delete:hover {
            background-color: #dc2626;
        }

        .mark-item {
            margin-bottom: 6px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.5);
            padding: 4px 10px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.8);
            font-size: 11px;
        }
    </style>
</head>
<body>

<div class="glass-wrapper">

    <!-- LEFT SIDEBAR -->
    <div class="sidebar">
        <div>
            <div class="brand">
                <div class="brand-icon">
                    <img src="nyacyina/icon/image.png" alt="Logo" onerror="this.onerror=null; this.src='../icon/icon.jpg';">
                </div>
                <span>KIVUHILLS ACADEMY</span>
            </div>

            <ul class="nav-menu">
                <li>
                    <a href="dashboard.php" class="nav-item">
                        <i class="fa-solid fa-gauge-high w-4"></i> Overview
                    </a>
                </li>
                <li>
                    <a href="dashboard.php" class="nav-item">
                        <i class="fa-solid fa-folder-tree w-4"></i> Class Categories
                    </a>
                </li>
                <li>
                    <a href="add_class.php" class="nav-item">
                        <i class="fa-solid fa-school w-4"></i> Add Class
                    </a>
                </li>
                <li>
                    <a href="add_student.php" class="nav-item">
                        <i class="fa-solid fa-user-graduate w-4"></i> Students Management
                    </a>
                </li>
                <li>
                    <a href="admin_students.php" class="nav-item active">
                        <i class="fa-solid fa-clipboard-list w-4"></i> Student Marks
                    </a>
                </li>
                <li>
                    <a href="admin_teachers.php" class="nav-item">
                        <i class="fa-solid fa-chalkboard-user w-4"></i> Teacher Management
                    </a>
                </li>
                <li>
                    <a href="/nyacyina/admin/assing_teacher_class.php" class="nav-item">
                        <i class="fa-solid fa-people-arrows w-4"></i> Assign Class to Teacher
                    </a>
                </li>
                <li>
                    <a href="add_subject.php" class="nav-item">
                        <i class="fa-solid fa-book w-4"></i> Subject Management
                    </a>
                </li>
                <li>
                    <a href="discipline.php" class="nav-item">
                        <i class="fa-solid fa-scale-balanced w-4"></i> Discipline System
                    </a>
                </li>
                <li>
                    <a href="add_accountant.php" class="nav-item">
                        <i class="fa-solid fa-calculator w-4"></i> Accountants
                    </a>
                </li>
                <li>
                    <a href="parent_control.php" class="nav-item">
                        <i class="fa-solid fa-people-roof w-4"></i> Parent Management
                    </a>
                </li>
                <li>
                    <a href="/nyacyina/teacher/admin.attendance.php" class="nav-item">
                        <i class="fa-solid fa-clipboard-user w-4"></i> Attendance
                    </a>
                </li>
                <li>
                    <a href="teacher_permissions.php" class="nav-item">
                        <i class="fa-solid fa-shield-halved w-4"></i> Teacher Permissions
                    </a>
                </li>
                <li>
                    <a href="/nyacyina/teacher/admin_full_report.php" class="nav-item">
                        <i class="fa-solid fa-file-lines w-4"></i> Report Cards
                    </a>
                </li>
                <li>
                    <a href="/nyacyina/admin/term_admin.php" class="nav-item">
                        <i class="fa-solid fa-calendar-check w-4"></i> Academic Year
                    </a>
                </li>
            </ul>
        </div>

        <div class="user-profile">
            <div class="avatar-badge"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
            <div style="display:flex; flex-direction:column; overflow:hidden; width: 110px;">
                <span style="font-size:12px; font-weight:700; color:#0f172a; white-space:nowrap; text-overflow:ellipsis; overflow:hidden;"><?php echo $adminName; ?></span>
                <span style="font-size:10px; color:#475569; white-space:nowrap; text-overflow:ellipsis; overflow:hidden;">Administrator</span>
            </div>
            <a href="logout.php" style="color:#ef4444;" title="Logout">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">

        <!-- TOP BAR -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Admin Student Management</h1>
                <p>View student directories and manage recorded academic marks</p>
            </div>
            
            <div class="notif-btn" onclick="openChatAndResetBadge()" title="Notifications">
                <i class="fa-regular fa-bell"></i>
                <span id="unreadBadge" class="notif-badge" style="display:none;">0</span>
            </div>
        </div>

        <!-- GLASS BOX SECTION -->
        <div class="glass-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <!-- Class Filter Form -->
                <form method="GET" action="" style="display: flex; align-items: center; gap: 8px;">
                    <label for="class_id" style="font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase;">Filter by Class:</label>
                    <select name="class_id" id="class_id" onchange="this.form.submit()" style="background: rgba(255,255,255,0.6); border: 1px solid rgba(255,255,255,0.9); border-radius: 12px; padding: 6px 12px; font-size: 12px; outline: none; font-weight: 600; color: #0f172a;">
                        <option value="0">All Classes</option>
                        <?php while ($class = $classes->fetch_assoc()): ?>
                            <option value="<?= $class['id'] ?>" <?= $selected_class == $class['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($class['class_name'] ?? 'Class '.$class['id']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </form>

                <div style="font-size: 11px; font-weight: 700; color: #64748b;">
                    Total Records Found: <?= $students->num_rows ?>
                </div>
            </div>

            <!-- Students & Marks Table -->
            <div style="max-height: calc(100vh - 270px); overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.6); color: #64748b; font-size: 11px; text-transform: uppercase; background: rgba(255,255,255,0.3);">
                            <th style="padding: 10px;">Code</th>
                            <th style="padding: 10px;">Student Name</th>
                            <th style="padding: 10px;">Gender</th>
                            <th style="padding: 10px;">Parent Phone</th>
                            <th style="padding: 10px;">Recorded Marks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($students->num_rows > 0): ?>
                            <?php while ($student = $students->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid rgba(255,255,255,0.3); transition: background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='transparent'">
                                    <td style="padding: 10px; font-weight: 700; color: #0284c7;"><?= htmlspecialchars($student['student_code']) ?></td>
                                    <td style="padding: 10px; font-weight: 800; color: #0f172a;"><?= htmlspecialchars($student['student_name']) ?></td>
                                    <td style="padding: 10px; color: #475569;"><?= htmlspecialchars($student['gender']) ?></td>
                                    <td style="padding: 10px; color: #475569;"><?= htmlspecialchars($student['parent_phone']) ?></td>
                                    <td style="padding: 10px;">
                                        <?php
                                        // Fetch student marks from marks_entries
                                        $student_id = $student['id'];
                                        $marks_query = $conn->query("SELECT * FROM marks_entries WHERE student_id = $student_id");
                                        
                                        if ($marks_query->num_rows > 0):
                                            while ($mark = $marks_query->fetch_assoc()): ?>
                                                <div class="mark-item" id="mark-row-<?= $mark['id'] ?>">
                                                    <span>Subject ID: <strong><?= $mark['subject_id'] ?></strong> | Score: <strong><?= $mark['marks'] ?></strong></span>
                                                    <button class="btn-delete" onclick="deleteMark(<?= $mark['id'] ?>)" title="Remove mark"><i class="fa-solid fa-trash"></i></button>
                                                </div>
                                            <?php endwhile;
                                        else: ?>
                                            <span style="color: #64748b; font-style: italic; font-size: 11px;">No marks recorded</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 30px; color: #64748b;">No students found for this class.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

<script>
function deleteMark(markId) {
    if (!confirm("Are you sure you want to remove this mark?")) return;

    let formData = new FormData();
    formData.append('mark_id', markId);

    fetch('delete_mark.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            let row = document.getElementById('mark-row-' + markId);
            if (row) row.remove();
            alert(data.message);
        } else {
            alert("Error: " + data.message);
        }
    })
    .catch(error => console.error('Error:', error));
}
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
    const badge = document.getElementById('unreadBadge');
    if (badge) {
        badge.innerText = '0';
        badge.style.display = 'none';
    }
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
            if (badge && unreadCount > 0) {
                badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                badge.style.display = 'flex';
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
        .catch(error => {});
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
            icon: '/nyacyina/logo.jpg'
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

</body>
</html>
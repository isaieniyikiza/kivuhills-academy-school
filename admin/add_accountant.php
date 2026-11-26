<?php
session_start();

// Security check - Only admin can access
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
include "../db.php";

$success_message = '';
$error_message = '';

// Handle Delete Accountant
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    $stmt = $pdo->prepare("SELECT profile_image FROM accountants WHERE id = ?");
    $stmt->execute([$id]);
    $accountant = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($accountant) {
        $stmt = $pdo->prepare("DELETE FROM accountants WHERE id = ?");
        if ($stmt->execute([$id])) {
            if ($accountant['profile_image'] && $accountant['profile_image'] !== 'default.png') {
                $image_path = 'uploads/accountants/' . $accountant['profile_image'];
                if (file_exists($image_path)) {
                    unlink($image_path);
                }
            }
            header("Location: add_accountant.php?deleted=1");
            exit();
        }
    }
}

// Handle Toggle Status
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE accountants SET status = IF(status='active', 'inactive', 'active') WHERE id = ?");
    if ($stmt->execute([$id])) {
        header("Location: add_accountant.php?updated=1");
        exit();
    }
}

// Handle Add Accountant
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $profile_image = 'default.png';
    
    if (empty($username) || empty($password) || empty($full_name)) {
        $error_message = "Username, password, and full name are required!";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM accountants WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->rowCount() > 0) {
            $error_message = "Username already exists. Please choose another.";
        } else {
            if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/accountants/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $file_extension = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $profile_image = uniqid() . '.' . $file_extension;
                    $upload_path = $upload_dir . $profile_image;
                    if (!move_uploaded_file($_FILES['profile_image']['tmp_name'], $upload_path)) {
                        $error_message = "Failed to upload profile image.";
                        $profile_image = 'default.png';
                    }
                } else {
                    $error_message = "Invalid image format. Allowed: JPG, PNG, GIF, WEBP.";
                    $profile_image = 'default.png';
                }
            }
            
            if (empty($error_message)) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO accountants (username, password, full_name, email, phone, profile_image, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$username, $hashed_password, $full_name, $email, $phone, $profile_image, $status])) {
                    $success_message = "Accountant added successfully!";
                    $_POST = [];
                } else {
                    $error_message = "Failed to add accountant. Please try again.";
                }
            }
        }
    }
}

// Fetch all accountants
$stmt = $pdo->query("SELECT * FROM accountants ORDER BY created_at DESC");
$accountants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stats
$total = $pdo->query("SELECT COUNT(*) FROM accountants")->fetchColumn();
$active = $pdo->query("SELECT COUNT(*) FROM accountants WHERE status = 'active'")->fetchColumn();
$inactive = $pdo->query("SELECT COUNT(*) FROM accountants WHERE status = 'inactive'")->fetchColumn();

$adminName = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin User';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accountants Management — Kivuhills Academy</title>
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS & Font Awesome -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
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

        /* GLASS BOXES & TABLES */
        .glass-box {
            background: rgba(255, 255, 255, 0.28);
            border: 1px solid rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(20px);
            border-radius: 22px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }

        .stat-card-inner {
            background: rgba(255, 255, 255, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.6);
            border-radius: 18px;
            padding: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .table-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255,255,255,0.8);
        }

        .status-badge {
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .status-active { background: #dcfce7; color: #166534; }
        .status-inactive { background: #fee2e2; color: #991b1b; }

        .btn-action {
            background: rgba(255, 255, 255, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.8);
            padding: 6px 14px;
            border-radius: 18px;
            font-size: 11px;
            font-weight: 700;
            color: #0f172a;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .btn-action:hover {
            background: rgba(255, 255, 255, 0.9);
        }

        @media (max-width: 1100px) {
            .stats-row { grid-template-columns: repeat(2, 1fr); }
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
                    <a href="dashboard.php" onclick="showView('categories')" class="nav-item">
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
                    <a href="add_accountant.php" class="nav-item active">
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

    <!-- MAIN CONTENT AREA -->
    <div class="main-content">

        <!-- TOP BAR -->
        <div class="top-bar">
            <div class="page-title">
                <h1>Accountants Management</h1>
                <p>Manage financial staff accounts, statuses, and permissions</p>
            </div>
            
            <div class="notif-btn" onclick="openChatAndResetBadge()" title="Notifications">
                <i class="fa-regular fa-bell"></i>
                <span id="unreadBadge" class="notif-badge" style="display:none;">0</span>
            </div>
        </div>

        <!-- STATS ROW -->
        <div class="stats-row">
            <div class="stat-card-inner">
                <div>
                    <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Total Accountants</div>
                    <div style="font-size:22px; font-weight:800; color:#0f172a; margin-top:2px;"><?php echo $total; ?></div>
                </div>
                <i class="fa-solid fa-users" style="font-size:20px; color:#0284c7;"></i>
            </div>
            <div class="stat-card-inner">
                <div>
                    <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Active</div>
                    <div style="font-size:22px; font-weight:800; color:#10b981; margin-top:2px;"><?php echo $active; ?></div>
                </div>
                <i class="fa-solid fa-circle-check" style="font-size:20px; color:#10b981;"></i>
            </div>
            <div class="stat-card-inner">
                <div>
                    <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Inactive</div>
                    <div style="font-size:22px; font-weight:800; color:#ef4444; margin-top:2px;"><?php echo $inactive; ?></div>
                </div>
                <i class="fa-solid fa-circle-xmark" style="font-size:20px; color:#ef4444;"></i>
            </div>
            <div class="stat-card-inner">
                <div>
                    <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">New This Month</div>
                    <div style="font-size:22px; font-weight:800; color:#0284c7; margin-top:2px;">
                        <?php
                            $month = date('Y-m-01');
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM accountants WHERE created_at >= ?");
                            $stmt->execute([$month]);
                            echo $stmt->fetchColumn();
                        ?>
                    </div>
                </div>
                <i class="fa-solid fa-user-plus" style="font-size:20px; color:#0284c7;"></i>
            </div>
        </div>

        <!-- MESSAGES -->
        <?php if ($success_message): ?>
            <div style="background:rgba(16,185,129,0.15); border:1px solid #10b981; color:#065f46; padding:10px 14px; border-radius:12px; font-size:12px; font-weight:600;">✅ <?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div style="background:rgba(239,68,68,0.15); border:1px solid #ef4444; color:#991b1b; padding:10px 14px; border-radius:12px; font-size:12px; font-weight:600;">❌ <?php echo $error_message; ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div style="background:rgba(16,185,129,0.15); border:1px solid #10b981; color:#065f46; padding:10px 14px; border-radius:12px; font-size:12px; font-weight:600;">✅ Accountant deleted successfully!</div>
        <?php endif; ?>
        <?php if (isset($_GET['updated'])): ?>
            <div style="background:rgba(2,132,199,0.15); border:1px solid #0284c7; color:#0369a1; padding:10px 14px; border-radius:12px; font-size:12px; font-weight:600;">✅ Accountant status updated!</div>
        <?php endif; ?>

        <!-- TABLE SECTION -->
        <div class="glass-box">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <div>
                    <div style="font-size:16px; font-weight:800; color:#0f172a;">Accountants Directory</div>
                    <div style="font-size:11px; color:#64748b;">Total registered: <?php echo count($accountants); ?></div>
                </div>
                <div style="display:flex; gap:8px;">
                    <input type="text" id="searchInput" onkeyup="searchTable()" placeholder="Search..." style="background:rgba(255,255,255,0.5); border:1px solid rgba(255,255,255,0.8); border-radius:14px; padding:6px 12px; font-size:12px; outline:none; width:160px;">
                    <button onclick="openModal()" class="btn-action" style="background:#10b981; color:#fff; border-color:#059669;"><i class="fa-solid fa-plus"></i> New Accountant</button>
                </div>
            </div>

            <div style="max-height: calc(100vh - 380px); overflow-y:auto;">
                <table style="width:100%; border-collapse:collapse; font-size:12px; text-align:left;">
                    <thead>
                        <tr style="border-bottom:1px solid rgba(255,255,255,0.6); color:#64748b; font-size:11px; text-transform:uppercase;">
                            <th style="padding:10px;">#</th>
                            <th style="padding:10px;">Profile</th>
                            <th style="padding:10px;">Username</th>
                            <th style="padding:10px;">Full Name</th>
                            <th style="padding:10px;">Contact</th>
                            <th style="padding:10px;">Status</th>
                            <th style="padding:10px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="accountantsTable">
                        <?php if (empty($accountants)): ?>
                            <tr><td colspan="7" style="text-align:center; padding:30px; color:#64748b;">No accountants found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($accountants as $index => $accountant): ?>
                            <tr style="border-bottom:1px solid rgba(255,255,255,0.3); transition:background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='transparent'">
                                <td style="padding:10px; color:#64748b;"><?php echo $index + 1; ?></td>
                                <td style="padding:10px;">
                                    <img src="uploads/accountants/<?php echo $accountant['profile_image'] ?? 'default.png'; ?>" class="table-avatar" onerror="this.src='uploads/accountants/default.png'">
                                </td>
                                <td style="padding:10px; font-weight:600; color:#0f172a;"><?php echo htmlspecialchars($accountant['username']); ?></td>
                                <td style="padding:10px; font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($accountant['full_name']); ?></td>
                                <td style="padding:10px; color:#475569;">
                                    <?php if ($accountant['email']): ?><div><i class="fa-regular fa-envelope"></i> <?php echo htmlspecialchars($accountant['email']); ?></div><?php endif; ?>
                                    <?php if ($accountant['phone']): ?><div><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($accountant['phone']); ?></div><?php endif; ?>
                                </td>
                                <td style="padding:10px;">
                                    <span class="status-badge <?php echo $accountant['status'] === 'active' ? 'status-active' : 'status-inactive'; ?>"><?php echo $accountant['status']; ?></span>
                                </td>
                                <td style="padding:10px;">
                                    <div style="display:flex; gap:8px; align-items:center;">
                                        <a href="?toggle=<?php echo $accountant['id']; ?>" class="btn-action" style="padding:4px 10px; font-size:10px; color:<?php echo $accountant['status'] === 'active' ? '#d97706' : '#10b981'; ?>;" title="Toggle Status">
                                            <i class="fa-solid <?php echo $accountant['status'] === 'active' ? 'fa-pause' : 'fa-play'; ?>"></i>
                                        </a>
                                        <button onclick="confirmDelete(<?php echo $accountant['id']; ?>, '<?php echo htmlspecialchars($accountant['full_name'], ENT_QUOTES); ?>')" class="btn-action" style="padding:4px 10px; font-size:10px; color:#ef4444;" title="Delete">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

</div>

<!-- ADD ACCOUNTANT MODAL -->
<div id="accountantModal" style="display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.5); backdrop-filter: blur(8px); z-index: 99999; align-items: center; justify-content: center; padding: 20px;">
    <div style="background: rgba(255,255,255,0.92); backdrop-filter: blur(25px); border-radius: 24px; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.8);">
        <div style="background: #0f172a; color: #fff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="font-size: 14px; font-weight: 700;"><i class="fa-solid fa-user-plus" style="color: #10b981;"></i> Add New Accountant</h3>
            <button onclick="closeModal()" style="background:none; border:none; color:#94a3b8; cursor:pointer; font-size:16px;"><i class="fa-solid fa-xmark"></i></button>
        </div>
        
        <form method="POST" enctype="multipart/form-data" style="padding: 24px; display: flex; flex-direction: column; gap: 16px;">
            <input type="hidden" name="action" value="add">
            
            <div style="display:flex; align-items:center; gap:16px; background:rgba(255,255,255,0.5); padding:12px; border-radius:16px; border:1px solid rgba(255,255,255,0.8);">
                <div style="position:relative;">
                    <img id="profilePreview" src="uploads/accountants/default.png" style="width:60px; height:60px; border-radius:50%; object-fit:cover; border:2px solid #cbd5e1;" onerror="this.src='uploads/accountants/default.png'">
                    <label for="profile_image" style="position:absolute; bottom:0; right:0; background:#0284c7; color:#fff; width:22px; height:22px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:10px; cursor:pointer;">
                        <i class="fa-solid fa-camera"></i>
                    </label>
                    <input type="file" id="profile_image" name="profile_image" accept="image/*" style="display:none;" onchange="previewImage(event)">
                </div>
                <div>
                    <div style="font-size:13px; font-weight:700; color:#0f172a;">Profile Picture</div>
                    <div style="font-size:11px; color:#64748b;">Upload a clear avatar for the accountant.</div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Username <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="username" required placeholder="e.g. accountant_john" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Password <span style="color:#ef4444;">*</span></label>
                    <input type="password" name="password" required placeholder="Min 6 characters" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Full Name <span style="color:#ef4444;">*</span></label>
                    <input type="text" name="full_name" required placeholder="e.g. John Doe" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Email</label>
                    <input type="email" name="email" placeholder="john@school.com" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Phone</label>
                    <input type="tel" name="phone" placeholder="+250 788 123 456" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                </div>
                <div>
                    <label style="display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 6px;">Status</label>
                    <select name="status" style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; font-size: 13px; outline: none;">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid #e2e8f0; padding-top: 14px; margin-top: 4px;">
                <button type="button" onclick="closeModal()" style="padding: 9px 18px; background: #e2e8f0; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;">Cancel</button>
                <button type="submit" style="padding: 9px 18px; background: #10b981; color: #fff; border: none; border-radius: 12px; font-size: 12px; font-weight: 600; cursor: pointer;"><i class="fa-solid fa-check"></i> Save Accountant</button>
            </div>
        </form>
    </div>
</div>

<script>
    function confirmDelete(id, name) {
        Swal.fire({
            title: 'Delete Accountant?',
            html: `Are you sure you want to delete <strong>${name}</strong>?<br><br><span style="color:#ef4444;">⚠️ This cannot be undone!</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Yes, delete!',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `add_accountant.php?delete=${id}`;
            }
        });
    }

    function previewImage(event) {
        const reader = new FileReader();
        reader.onload = function() {
            document.getElementById('profilePreview').src = reader.result;
        }
        reader.readAsDataURL(event.target.files[0]);
    }

    function searchTable() {
        const input = document.getElementById('searchInput');
        const filter = input.value.toLowerCase();
        const rows = document.querySelectorAll('#accountantsTable tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    }

    function openModal() {
        document.getElementById('accountantModal').style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('accountantModal').style.display = 'none';
    }

    document.getElementById('accountantModal').addEventListener('click', function(e) {
        if (e.target === this) closeModal();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeModal();
    });

    // Chat Notifications polling
    let notificationLastId = parseInt(localStorage.getItem('chat_notification_last_id') || '0');
    function openChatAndResetBadge() {
        const badge = document.getElementById('unreadBadge');
        if (badge) { badge.innerText = '0'; badge.style.display = 'none'; }
        window.location.href = '/nyacyina/admin/ajax_chat.php';
    }
    function checkChatNotifications() {
        fetch('/nyacyina/admin/ajax_chat.php?action=fetch_messages')
            .then(response => response.json())
            .then(data => {
                if (data.status !== 'success' || !Array.isArray(data.data)) return;
                let latestId = notificationLastId;
                let unreadCount = 0;
                data.data.forEach(msg => {
                    const msgId = parseInt(msg.id);
                    const isMyMessage = Number(msg.sender_id) === Number(data.current_user_id) && msg.sender_role === data.current_role;
                    if (msgId > notificationLastId && !isMyMessage) unreadCount++;
                    if (msgId > latestId) latestId = msgId;
                });
                const badge = document.getElementById('unreadBadge');
                if (badge && unreadCount > 0) {
                    badge.innerText = unreadCount > 99 ? '99+' : unreadCount;
                    badge.style.display = 'flex';
                }
                if (latestId > notificationLastId) {
                    notificationLastId = latestId;
                    localStorage.setItem('chat_notification_last_id', latestId);
                }
            }).catch(error => {});
    }

    checkChatNotifications();
    setInterval(checkChatNotifications, 5000);
</script>

</body>
</html>
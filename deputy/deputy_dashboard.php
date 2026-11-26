<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['deputy_id'])) {
    header('Location: deputy_login.php');
    exit();
}

if (empty($_SESSION['deputy_csrf'])) {
    $_SESSION['deputy_csrf'] = bin2hex(random_bytes(32));
}

$deputyName = (string) ($_SESSION['deputy_name'] ?? 'Deputy');
$deputyCategory = (string) ($_SESSION['deputy_category_name'] ?? 'Assigned category');
$storedImage = trim((string) ($_SESSION['deputy_profile_image'] ?? ''));
if (strpos($storedImage, '../uploads/deputies/') === 0) {
    $deputyImage = $storedImage;
} elseif (strpos($storedImage, 'uploads/deputies/') === 0) {
    $deputyImage = '../' . $storedImage;
} else {
    $deputyImage = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/png" href="/nyacyina/icon/image.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Deputy Dashboard | Kivuhills Academy</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root{--ink:#0f172a;--muted:#526486;--blue:#0284c7;--glass:rgba(255,255,255,.22);--border:rgba(255,255,255,.45);--shadow:0 18px 38px rgba(15,23,42,.12)}
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{margin:0;height:100vh;overflow:hidden;padding:20px;background:#94a3b8 url('https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=2000&q=80&utm_source=chatgpt.com') center/cover fixed;color:var(--ink);font-family:"Plus Jakarta Sans",sans-serif}
        button,select{font:inherit}
        button{cursor:pointer}
        .app-shell{width:100%;max-width:1500px;height:calc(100vh - 40px);min-height:0;margin:0 auto;display:flex;overflow:hidden;background:var(--glass);backdrop-filter:blur(35px);-webkit-backdrop-filter:blur(35px);border:1px solid var(--border);border-radius:32px;box-shadow:0 30px 60px -12px rgba(15,23,42,.25)}
        .sidebar{width:248px;flex-shrink:0;padding:22px 16px;display:flex;flex-direction:column;justify-content:space-between;background:rgba(255,255,255,.15);border-right:1px solid rgba(255,255,255,.3);transition:width .2s ease,transform .2s ease;overflow:hidden}
        .brand{display:flex;align-items:center;gap:11px;padding:4px 8px 23px;color:var(--ink);font-size:14px;font-weight:800;white-space:nowrap}
        .brand-icon{width:40px;height:40px;flex:0 0 40px;display:grid;place-items:center;overflow:hidden;border-radius:50%;background:#fff;border:1px solid rgba(255,255,255,.8);box-shadow:0 4px 12px rgba(0,0,0,.08)}
        .brand-icon img{width:100%;height:100%;object-fit:cover}
        .nav-menu{display:grid;gap:6px;max-height:calc(100vh - 220px);overflow:auto;padding-right:2px}
        .nav-item{display:flex;align-items:center;gap:12px;padding:11px 13px;border-radius:14px;color:#334155;text-decoration:none;font-size:12px;font-weight:700;white-space:nowrap;transition:background .18s ease,color .18s ease}
        .nav-item i{width:17px;text-align:center;font-size:14px}
        .nav-item:hover{background:rgba(255,255,255,.35);color:var(--ink)}
        .nav-item.active{color:#fff;background:var(--blue);box-shadow:0 8px 20px rgba(2,132,199,.3)}
        .side-note{margin-top:16px;padding:13px;border:1px solid rgba(255,255,255,.36);border-radius:16px;background:rgba(255,255,255,.2)}
        .side-note strong{display:block;font-size:11px;margin-bottom:4px}
        .side-note span{display:block;color:#526486;font-size:10px;line-height:1.55}
        .sidebar-user{display:flex;align-items:center;gap:10px;margin-top:12px;padding:10px;border:1px solid rgba(255,255,255,.42);border-radius:16px;background:rgba(255,255,255,.27);min-width:0}
        .sidebar-user img,.avatar-fallback{width:36px;height:36px;flex:0 0 36px;border-radius:50%;object-fit:cover}
        .avatar-fallback{display:grid;place-items:center;background:linear-gradient(135deg,#0284c7,#7c3aed);color:#fff;font-size:13px;font-weight:800}
        .user-meta{min-width:0}.user-meta strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px}.user-meta span{display:block;margin-top:2px;color:#64748b;font-size:10px}
        .main-content{flex:1;min-width:0;min-height:0;padding:21px 26px 20px;display:flex;flex-direction:column;overflow:hidden}
        .topbar{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:17px}
        .topbar-left{display:flex;align-items:center;gap:12px;min-width:0}
        .menu-button{width:40px;height:40px;flex:0 0 40px;border:1px solid rgba(255,255,255,.58);border-radius:13px;background:rgba(255,255,255,.4);color:#0f172a}
        .page-heading h1{margin:0;font-size:21px;letter-spacing:-.04em}.page-heading p{margin:4px 0 0;color:#526486;font-size:11px}
        .top-actions{display:flex;align-items:center;gap:9px}
        .profile-chip{display:flex;align-items:center;gap:8px;padding:5px 10px 5px 5px;border:1px solid rgba(255,255,255,.58);border-radius:999px;background:rgba(255,255,255,.36);font-size:11px;font-weight:800}
        .profile-chip img,.profile-chip .avatar-fallback{width:32px;height:32px;flex-basis:32px}
        .icon-button,.logout-button{width:38px;height:38px;display:grid;place-items:center;border:1px solid rgba(255,255,255,.58);border-radius:12px;background:rgba(255,255,255,.4);color:#334155;text-decoration:none}
        .logout-button{background:rgba(254,226,226,.7);color:#b91c1c}
        .filterbar{display:flex;align-items:end;gap:10px;flex-wrap:wrap;margin-bottom:16px;padding:13px;border:1px solid rgba(255,255,255,.55);border-radius:18px;background:rgba(255,255,255,.28);backdrop-filter:blur(18px)}
        .filter-group{min-width:150px;flex:1}
        .filter-group label{display:block;margin:0 0 5px;color:#526486;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.04em}
        .filter-group select{width:100%;min-height:38px;padding:8px 10px;border:1px solid rgba(148,163,184,.42);border-radius:10px;background:rgba(255,255,255,.76);color:#17233f;font-size:11px}
        .category-pill{align-self:center;padding:10px 12px;border:1px solid rgba(255,255,255,.62);border-radius:12px;background:rgba(255,255,255,.42);font-size:11px;font-weight:800}
        .category-pill span{display:block;margin-bottom:3px;color:#64748b;font-size:9px;text-transform:uppercase;letter-spacing:.06em}
        .primary-button,.soft-button,.danger-button{min-height:38px;padding:9px 13px;border:0;border-radius:10px;font-size:11px;font-weight:800;transition:transform .16s ease,filter .16s ease}
        .primary-button{background:var(--blue);color:#fff;box-shadow:0 7px 17px rgba(2,132,199,.2)}
        .soft-button{border:1px solid rgba(255,255,255,.7);background:rgba(255,255,255,.56);color:#334155}
        .danger-button{background:rgba(254,226,226,.9);color:#b91c1c;border:1px solid rgba(248,113,113,.25)}
        .primary-button:hover,.soft-button:hover,.danger-button:hover{transform:translateY(-1px);filter:brightness(1.03)}
        .error-box,.success-box{display:none;margin:0 0 14px;padding:11px 13px;border:1px solid #fecaca;border-radius:12px;background:rgba(254,226,226,.9);color:#991b1b;font-size:12px}
        .success-box{border-color:#bbf7d0;background:rgba(220,252,231,.9);color:#166534}
        .dashboard-view{display:none;flex:1;min-height:0;overflow:auto;padding:2px 6px 12px 1px;scrollbar-color:rgba(255,255,255,.55) transparent;scrollbar-width:thin}
        .dashboard-view.active{display:block}
        .dashboard-section{scroll-margin-top:12px;margin-bottom:18px}
        .section-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin:7px 2px 11px}
        .section-heading h2{margin:0;font-size:15px;letter-spacing:-.025em}
        .section-heading p{margin:4px 0 0;color:#526486;font-size:10px;line-height:1.5}
        .stats-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:11px;margin-bottom:16px}
        .stat-card,.glass-card{min-width:0;border:1px solid rgba(255,255,255,.58);border-radius:19px;background:rgba(255,255,255,.35);backdrop-filter:blur(18px);box-shadow:0 12px 30px rgba(15,23,42,.08)}
        .stat-card{padding:14px}
        .stat-top{display:flex;align-items:center;justify-content:space-between;gap:8px}
        .stat-label{color:#526486;font-size:9px;font-weight:800;letter-spacing:.06em;text-transform:uppercase}
        .stat-icon{width:30px;height:30px;display:grid;place-items:center;border-radius:10px;background:var(--tone);color:var(--accent);font-size:12px}
        .stat-value{margin-top:8px;font-size:23px;font-weight:800;letter-spacing:-.04em}
        .stat-note{margin-top:3px;color:#64748b;font-size:9px}
        .analytics-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px}
        .glass-card{padding:16px}
        .card-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:12px}
        .card-heading h3{margin:0;font-size:12px;font-weight:800}.card-heading p{margin:4px 0 0;color:#64748b;font-size:10px;line-height:1.5}
        .card-note{margin-top:5px;color:#64748b;font-size:9px;line-height:1.5}
        .chart-container{height:235px;position:relative}.donut-container{height:230px;position:relative;max-width:360px;margin:0 auto}
        .class-grid,.student-grid,.subject-grid,.teacher-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:11px}
        .class-card,.student-card,.subject-card,.teacher-card{min-width:0;border:1px solid rgba(255,255,255,.66);border-radius:17px;background:rgba(255,255,255,.39);box-shadow:0 9px 20px rgba(15,23,42,.06);transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
        .class-card:hover,.student-card:hover,.subject-card:hover{transform:translateY(-2px);box-shadow:0 14px 26px rgba(15,23,42,.11);border-color:rgba(255,255,255,.95)}
        .class-card{width:100%;padding:14px;text-align:left;color:inherit;cursor:pointer;position:relative;overflow:hidden}
        .class-card:before,.subject-card:before{content:"";position:absolute;inset:0 auto 0 0;width:4px;background:var(--accent)}
        .class-card.active{outline:2px solid var(--accent)}
        .class-card-top{display:flex;align-items:center;justify-content:space-between;gap:8px}
        .class-card h3{margin:0;font-size:15px}.class-symbol{width:34px;height:34px;display:grid;place-items:center;border-radius:11px;background:var(--tone);color:var(--accent)}
        .class-card-meta{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-top:12px}
        .mini-metric{padding:8px;border:1px solid rgba(255,255,255,.52);border-radius:11px;background:rgba(255,255,255,.34)}
        .mini-metric strong{display:block;font-size:13px}.mini-metric span{display:block;margin-top:2px;color:#64748b;font-size:9px}
        .student-tools{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 11px}
        .student-tools input{min-width:190px;flex:1;padding:9px 11px;border:1px solid rgba(148,163,184,.42);border-radius:10px;background:rgba(255,255,255,.76);font:inherit;font-size:10px}
        .student-tools>span{color:#64748b;font-size:9px}
        .student-page-buttons{display:flex;gap:6px}
        .student-page-buttons .soft-button{min-height:31px;padding:6px 9px;font-size:9px}
        .student-page-buttons .soft-button:disabled{opacity:.45;cursor:not-allowed;transform:none}
        .student-card{width:100%;padding:13px;text-align:left;color:inherit;cursor:pointer}
        .student-card-head{display:flex;align-items:center;gap:9px}
        .student-initial{width:34px;height:34px;flex:0 0 34px;display:grid;place-items:center;border-radius:12px;background:var(--tone);color:var(--accent);font-size:12px;font-weight:800}
        .student-card strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:11px}
        .student-card span{display:block;margin-top:3px;color:#64748b;font-size:9px}
        .student-card-bottom{display:flex;justify-content:space-between;gap:8px;margin-top:11px;padding-top:9px;border-top:1px solid rgba(148,163,184,.2);font-size:10px}
        .table-wrap{overflow:auto}
        table{width:100%;border-collapse:collapse;font-size:10px}
        th,td{padding:9px 8px;border-bottom:1px solid rgba(148,163,184,.22);text-align:left;white-space:nowrap}
        th{color:#526486;font-size:9px;text-transform:uppercase;letter-spacing:.045em}
        tbody tr:hover{background:rgba(255,255,255,.3)}
        .table-link{padding:0;border:0;background:none;color:#0369a1;font:inherit;font-weight:800;text-decoration:underline;text-underline-offset:2px}
        .position-pill,.small-tag{display:inline-flex;align-items:center;gap:5px;padding:4px 8px;border:1px solid rgba(255,255,255,.7);border-radius:999px;background:rgba(255,255,255,.52);font-size:9px;font-weight:800}
        .empty-state,.loading-inline{padding:18px;color:#64748b;font-size:11px;text-align:center}
        .subject-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
        .subject-card{position:relative;display:grid;grid-template-columns:minmax(0,1fr) 85px;align-items:center;gap:6px;padding:12px 13px 12px 16px;overflow:hidden}
        .subject-card h3{margin:0;font-size:11px}.subject-card p{margin:4px 0 0;color:#64748b;font-size:9px}
        .subject-card button{grid-column:1/-1}
        .mini-donut{width:82px;height:82px;position:relative}
        .teacher-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
        .teacher-card{display:flex;align-items:center;gap:10px;padding:11px}
        .teacher-card img,.teacher-avatar{width:38px;height:38px;flex:0 0 38px;border-radius:13px;object-fit:cover}
        .teacher-avatar{display:grid;place-items:center;background:linear-gradient(135deg,#0284c7,#7c3aed);color:#fff;font-weight:800;font-size:12px}
        .teacher-card strong{display:block;font-size:10px}.teacher-card span{display:block;margin-top:3px;color:#64748b;font-size:9px}
        .assignment-list{display:grid;gap:8px;margin-top:9px}
        .assignment-row{display:flex;align-items:center;justify-content:space-between;gap:9px;padding:8px;border:1px solid rgba(255,255,255,.65);border-radius:12px;background:rgba(255,255,255,.35)}
        .assignment-row strong{display:block;font-size:10px}.assignment-row span{display:block;margin-top:3px;color:#64748b;font-size:9px}
        .assignment-row .danger-button{min-height:30px;padding:6px 8px;font-size:9px}
        .assignment-form{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:7px;margin-top:10px}
        .assignment-form select{min-width:0;width:100%;padding:8px;border:1px solid rgba(148,163,184,.42);border-radius:9px;background:rgba(255,255,255,.76);font-size:10px}
        .assignment-form .primary-button{min-height:34px;padding:7px 10px;font-size:9px}
        .subject-detail-layout{display:grid;grid-template-columns:minmax(220px,.8fr) minmax(0,1.2fr);align-items:center;gap:15px}
        .subject-class-row{display:grid;grid-template-columns:75px minmax(0,1fr) 46px;align-items:center;gap:8px;margin:10px 0;font-size:9px}
        .bar-track{height:8px;overflow:hidden;border-radius:99px;background:rgba(148,163,184,.22)}
        .bar-fill{height:100%;border-radius:99px;background:var(--accent,#0284c7)}
        .report-header{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}
        .report-summary{display:flex;flex-wrap:wrap;gap:7px;margin:10px 0}
        .report-chip{padding:6px 9px;border:1px solid rgba(255,255,255,.68);border-radius:999px;background:rgba(255,255,255,.45);font-size:9px;font-weight:800}
        .term-positions{margin:9px 0 13px}
        .menu-backdrop{display:none}
        .loading-screen{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;background:rgba(15,23,42,.25);backdrop-filter:blur(13px);transition:opacity .25s ease,visibility .25s ease}
        .loading-screen.hidden{opacity:0;visibility:hidden;pointer-events:none}
        .loader-card{display:grid;justify-items:center;gap:12px;min-width:245px;padding:25px;border:1px solid rgba(255,255,255,.75);border-radius:22px;background:rgba(255,255,255,.78);box-shadow:0 22px 55px rgba(15,23,42,.22)}
        .loader-icon{width:58px;height:58px;display:grid;place-items:center;border-radius:19px;background:linear-gradient(135deg,#0284c7,#7c3aed);color:#fff;font-size:22px;animation:iconPulse 1s ease-in-out infinite alternate}
        .loader-ring{width:27px;height:27px;margin-top:-3px;border:3px solid rgba(2,132,199,.18);border-top-color:#0284c7;border-radius:50%;animation:spin .72s linear infinite}
        .loader-card strong{font-size:12px}.loader-card span{color:#64748b;font-size:10px}
        @keyframes spin{to{transform:rotate(360deg)}}
        @keyframes iconPulse{to{transform:scale(1.08);box-shadow:0 0 0 8px rgba(2,132,199,.1)}}
        .hidden{display:none!important}
        @media(max-width:1180px){.stats-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.class-grid,.student-grid,.subject-grid,.teacher-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:760px){
            body{height:100dvh;padding:10px}.app-shell{height:calc(100dvh - 20px);min-height:0;border-radius:23px;position:relative}
            .sidebar{position:absolute;z-index:50;top:0;bottom:0;left:0;width:260px;transform:translateX(-105%);background:rgba(242,248,255,.94);box-shadow:14px 0 40px rgba(15,23,42,.14)}
            .sidebar.open{transform:translateX(0)}
            .menu-backdrop.open{position:absolute;z-index:40;inset:0;display:block;background:rgba(15,23,42,.22)}
            .main-content{padding:15px 13px 12px}.page-heading h1{font-size:17px}.page-heading p{max-width:55vw;line-height:1.4}
            .topbar{align-items:flex-start}.top-actions{gap:5px}.profile-chip{font-size:0;padding:4px}.profile-chip img,.profile-chip .avatar-fallback{width:31px;height:31px}
            .filterbar{align-items:stretch}.filter-group{min-width:calc(50% - 6px)}.category-pill{flex:1}
            .analytics-grid{grid-template-columns:1fr}.chart-container,.donut-container{height:210px}
            .subject-detail-layout{grid-template-columns:1fr}.section-heading{align-items:flex-start;flex-direction:column}
        }
        @media(max-width:480px){.stats-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.stat-card{padding:11px}.stat-value{font-size:20px}.class-grid,.student-grid,.subject-grid,.teacher-grid{grid-template-columns:1fr}.filterbar{gap:7px;padding:10px}.filter-group{min-width:calc(50% - 4px);flex:1}.category-pill{width:100%;flex:initial}.top-actions .profile-chip span{display:none}.class-card-meta{grid-template-columns:repeat(2,1fr)}}
        @page{size:A4 portrait;margin:8mm}
        @media print{
            body.print-student{min-height:0;padding:0;background:#fff!important}
            body.print-student .app-shell{display:block;width:auto;height:auto;min-height:0;max-width:none;margin:0;overflow:visible;background:#fff;border:0;border-radius:0;box-shadow:none}
            body.print-student .sidebar,body.print-student .menu-backdrop,body.print-student #mainContent>*:not(#studentReport){display:none!important}
            body.print-student #mainContent{padding:0;overflow:visible}
            body.print-student #studentReport{display:block!important;padding:0;border:0;border-radius:0;background:#fff;box-shadow:none}
            body.print-student #studentReport .print-heading{display:block!important}
            body.print-student #studentReport .print-actions{display:none!important}
            body.print-student #studentReport table{font-size:7.5px}
            body.print-student #studentReport th,body.print-student #studentReport td{padding:3px 4px}
            body.print-student #studentReport tr{break-inside:avoid}
            body.print-student #studentReport .report-summary{margin:5px 0 8px}
        }
    </style>
</head>
<body>
<div class="loading-screen" id="pageLoader" role="status" aria-live="polite">
    <div class="loader-card">
        <div class="loader-icon"><i class="fa-solid fa-school"></i></div>
        <div class="loader-ring"></div>
        <strong>Preparing your dashboard</strong>
        <span>Loading your category analytics...</span>
    </div>
</div>
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <div>
            <div class="brand">
                <span class="brand-icon"><img src="../icon/image.png" alt=""></span>
                <span>KIVUHILLS ACADEMY</span>
            </div>
            <nav class="nav-menu" aria-label="Deputy dashboard">
                <a class="nav-item active" href="#overview" data-section="overview"><i class="fa-solid fa-chart-pie"></i><span>Overview</span></a>
                <a class="nav-item" href="#classes" data-section="classes"><i class="fa-solid fa-school"></i><span>Classes & students</span></a>
                <a class="nav-item" href="#teachers" data-section="teachers"><i class="fa-solid fa-chalkboard-user"></i><span>Teachers</span></a>
                <a class="nav-item" href="#subjects" data-section="subjects"><i class="fa-solid fa-book-open"></i><span>Subject analytics</span></a>
                <a class="nav-item" href="#attendance" data-section="attendance"><i class="fa-solid fa-calendar-check"></i><span>Attendance</span></a>
                <a class="nav-item" href="#studentReport" data-section="studentReport"><i class="fa-solid fa-file-lines"></i><span>Student report</span></a>
            </nav>
            <div class="side-note">
                <strong><i class="fa-solid fa-shield-halved"></i> Category access</strong>
                <span>Analytics and teacher assignment tools are limited to your assigned category.</span>
            </div>
        </div>
        <div class="sidebar-user">
            <?php if ($deputyImage !== ''): ?>
                <img src="<?= htmlspecialchars($deputyImage, ENT_QUOTES, 'UTF-8') ?>" alt="">
            <?php else: ?>
                <span class="avatar-fallback"><?= htmlspecialchars(strtoupper(substr($deputyName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <div class="user-meta"><strong><?= htmlspecialchars($deputyName, ENT_QUOTES, 'UTF-8') ?></strong><span><?= htmlspecialchars($deputyCategory, ENT_QUOTES, 'UTF-8') ?> deputy</span></div>
        </div>
    </aside>
    <div class="menu-backdrop" id="menuBackdrop"></div>
    <main class="main-content" id="mainContent">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-button" id="menuToggle" aria-label="Open dashboard menu" aria-expanded="false"><i class="fa-solid fa-bars"></i></button>
                <div class="page-heading">
                    <h1 id="pageTitle">School performance overview</h1>
                    <p id="welcomeText">Welcome, <?= htmlspecialchars($deputyName, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($deputyCategory, ENT_QUOTES, 'UTF-8') ?> · Read-only student records</p>
                </div>
            </div>
            <div class="top-actions">
                <div class="profile-chip">
                    <?php if ($deputyImage !== ''): ?><img src="<?= htmlspecialchars($deputyImage, ENT_QUOTES, 'UTF-8') ?>" alt="">
                    <?php else: ?><span class="avatar-fallback"><?= htmlspecialchars(strtoupper(substr($deputyName, 0, 1)), ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    <span><?= htmlspecialchars($deputyName, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <button type="button" class="icon-button" id="printOverview" aria-label="Print overview" title="Print overview"><i class="fa-solid fa-print"></i></button>
                <a class="logout-button" href="deputy_logout.php" aria-label="Sign out" title="Sign out"><i class="fa-solid fa-right-from-bracket"></i></a>
            </div>
        </header>

        <section class="filterbar" aria-label="Dashboard filters">
            <div class="category-pill"><span>Assigned category</span><?= htmlspecialchars($deputyCategory, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="filter-group"><label for="yearFilter">Academic year</label><select id="yearFilter"><option value="">Loading...</option></select></div>
            <div class="filter-group"><label for="termFilter">Term</label><select id="termFilter"><option value="All">All terms</option></select></div>
            <div class="filter-group"><label for="classFilter">Class</label><select id="classFilter"><option value="0">All classes</option></select></div>
            <button type="button" class="primary-button" id="refreshButton"><i class="fa-solid fa-rotate-right"></i> Update</button>
        </section>
        <div class="error-box" id="errorBox" role="alert"></div>
        <div class="success-box" id="successBox" role="status"></div>

        <section class="dashboard-view dashboard-section active" id="overview">
            <div class="section-heading">
                <div><h2>Category overview</h2><p>School counts and student performance for your assigned category and selected filters.</p></div>
                <span class="small-tag" id="updatedLabel">Loading...</span>
            </div>
            <div class="stats-grid">
                <article class="stat-card"><div class="stat-top"><span class="stat-label">Students</span><span class="stat-icon" style="--accent:#0284c7;--tone:#dbeafe"><i class="fa-solid fa-user-graduate"></i></span></div><div class="stat-value" id="studentsValue">—</div><div class="stat-note">In selected year and class scope</div></article>
                <article class="stat-card"><div class="stat-top"><span class="stat-label">Classes</span><span class="stat-icon" style="--accent:#7c3aed;--tone:#ede9fe"><i class="fa-solid fa-school"></i></span></div><div class="stat-value" id="classesValue">—</div><div class="stat-note">In assigned category</div></article>
                <article class="stat-card"><div class="stat-top"><span class="stat-label">Teachers</span><span class="stat-icon" style="--accent:#059669;--tone:#d1fae5"><i class="fa-solid fa-chalkboard-user"></i></span></div><div class="stat-value" id="teachersValue">—</div><div class="stat-note">Assigned or recording marks here</div></article>
                <article class="stat-card"><div class="stat-top"><span class="stat-label">Average mark</span><span class="stat-icon" style="--accent:#ea580c;--tone:#ffedd5"><i class="fa-solid fa-chart-line"></i></span></div><div class="stat-value" id="averageValue">—</div><div class="stat-note">Weighted by possible marks</div></article>
                <article class="stat-card"><div class="stat-top"><span class="stat-label">Attendance</span><span class="stat-icon" style="--accent:#db2777;--tone:#fce7f3"><i class="fa-solid fa-calendar-check"></i></span></div><div class="stat-value" id="attendanceRateValue">—</div><div class="stat-note">Present in recorded sessions</div></article>
                <article class="stat-card"><div class="stat-top"><span class="stat-label">Assessment entries</span><span class="stat-icon" style="--accent:#0891b2;--tone:#cffafe"><i class="fa-solid fa-clipboard-list"></i></span></div><div class="stat-value" id="entriesValue">—</div><div class="stat-note">Recorded marks in selected term</div></article>
            </div>
            <div class="analytics-grid">
                <article class="glass-card"><div class="card-heading"><div><h3>Student performance mix</h3><p>Share of students in the selected class/category by average grade.</p></div></div><div class="donut-container"><canvas id="classMixChart"></canvas></div></article>
                <article class="glass-card"><div class="card-heading"><div><h3>Mark distribution</h3><p>Share of assessment entries in each grade band.</p></div></div><div class="donut-container"><canvas id="markDistributionChart"></canvas></div></article>
                <article class="glass-card"><div class="card-heading"><div><h3>Average by class</h3><p>Compare class averages for the selected year and term.</p></div></div><div class="chart-container"><canvas id="classAverageChart"></canvas></div></article>
                <article class="glass-card"><div class="card-heading"><div><h3>Term progress</h3><p>Weighted average across each term in the selected year.</p></div></div><div class="chart-container"><canvas id="termChart"></canvas></div></article>
            </div>
        </section>

        <section class="dashboard-view dashboard-section" id="classes">
            <div class="section-heading">
                <div><h2>Classes and students</h2><p>Choose a class card to see its complete roster and student positions.</p></div>
                <span class="small-tag" id="classGridCount">0 classes</span>
            </div>
            <div class="class-grid" id="classGrid"><div class="loading-inline">Loading classes...</div></div>
            <div class="glass-card" style="margin-top:13px">
                <div class="card-heading"><div><h3 id="classStudentsTitle">Students in all classes</h3><p>Students without recorded marks remain listed and are not ranked.</p></div><span class="small-tag" id="studentCount">0 students</span></div>
                <div class="student-tools">
                    <input type="search" id="studentSearch" placeholder="Search students by name or registration" aria-label="Search students by name or registration">
                    <span id="studentPageInfo">Showing 0 students</span>
                    <div class="student-page-buttons">
                        <button class="soft-button" type="button" id="studentPrevious" disabled>Previous</button>
                        <button class="soft-button" type="button" id="studentNext" disabled>Next</button>
                    </div>
                </div>
                <div class="student-grid" id="studentGrid"><div class="loading-inline">Loading students...</div></div>
            </div>
        </section>

        <section class="dashboard-view dashboard-section" id="teachers">
            <div class="section-heading">
                <div><h2>Teachers and subject assignments</h2><p>Review teachers assigned to subjects used in this category. You can add or remove assignments where the subject belongs only to this category.</p></div>
            </div>
            <div class="analytics-grid">
                <article class="glass-card"><div class="card-heading"><div><h3>Teachers in this category</h3><p>Teachers with active subject assignments or recorded assessment activity.</p></div></div><div class="teacher-grid" id="teacherGrid"><div class="loading-inline">Loading teachers...</div></div></article>
                <article class="glass-card"><div class="card-heading"><div><h3>Assigned subjects</h3><p>Assignment changes are category-scoped. Shared subjects stay administrator-managed.</p></div></div><div class="assignment-subject-list" id="assignmentSubjectList"><div class="loading-inline">Loading subject assignments...</div></div></article>
            </div>
        </section>

        <section class="dashboard-view dashboard-section" id="subjects">
            <div class="section-heading">
                <div><h2>Subject analytics</h2><p>Open a subject card to compare its class averages and student grade distribution.</p></div>
            </div>
            <div class="subject-grid" id="subjectGrid"><div class="loading-inline">Loading subjects...</div></div>
            <article class="glass-card hidden" id="subjectDetail" style="margin-top:13px">
                <div class="card-heading"><div><h3 id="subjectDetailTitle">Subject analysis</h3><p id="subjectDetailNote"></p></div><button type="button" class="soft-button" id="closeSubjectDetail">Close</button></div>
                <div class="subject-detail-layout"><div class="donut-container"><canvas id="subjectDetailChart"></canvas></div><div id="subjectClassRows"></div></div>
            </article>
        </section>

        <section class="dashboard-view dashboard-section" id="attendance">
            <div class="section-heading">
                <div><h2>Attendance overview</h2><p>Recorded present, absent, and late entries for classes in your assigned category.</p></div>
                <span class="small-tag" id="attendanceSummary">Loading attendance...</span>
            </div>
            <div class="analytics-grid">
                <article class="glass-card"><div class="card-heading"><div><h3>Attendance distribution</h3><p>Proportion of recorded attendance statuses.</p></div></div><div class="donut-container"><canvas id="attendanceChart"></canvas></div></article>
                <article class="glass-card"><div class="card-heading"><div><h3>Attendance by class</h3><p>Select a class to open its roster and marks.</p></div></div><div class="table-wrap"><table><thead><tr><th>Class</th><th>Present</th><th>Absent</th><th>Late</th><th>Present rate</th></tr></thead><tbody id="attendanceRows"></tbody></table></div></article>
            </div>
        </section>

        <section class="dashboard-view dashboard-section glass-card" id="studentReport">
            <div class="report-empty" id="reportEmpty">
                <div class="section-heading"><div><h2>Student report</h2><p>Select a student card to view all recorded marks and positions for every term.</p></div></div>
                <i class="fa-solid fa-file-lines" style="font-size:25px;color:#94a3b8"></i>
            </div>
            <div id="reportContent" class="hidden">
                <div class="report-header">
                    <div>
                        <div class="print-heading" style="display:none;font-size:9px;font-weight:800;letter-spacing:.08em;text-transform:uppercase">KIVUHILLS ACADEMY | STUDENT ACADEMIC REPORT</div>
                        <h2 id="reportStudentName" style="margin:0;font-size:16px"></h2>
                        <p id="reportStudentMeta" class="card-note"></p>
                    </div>
                    <div class="print-actions"><button type="button" class="primary-button" id="printStudentButton"><i class="fa-solid fa-print"></i> Print student report</button></div>
                </div>
                <div class="report-summary" id="reportSummary"></div>
                <div class="card-heading"><div><h3>Position by term</h3><p>Positions use the student's recorded weighted average against classmates with marks in that term.</p></div></div>
                <div class="table-wrap term-positions"><table><thead><tr><th>Academic term</th><th>Position</th><th>Average</th><th>Assessments</th></tr></thead><tbody id="termPositionRows"></tbody></table></div>
                <div class="card-heading"><div><h3>All recorded marks</h3><p>Assessment results for the selected academic year.</p></div></div>
                <div class="table-wrap"><table><thead><tr><th>Term</th><th>Subject</th><th>Assessment</th><th>Mark</th><th>Maximum</th><th>Percent</th></tr></thead><tbody id="reportMarkRows"></tbody></table></div>
                <div id="emptyMarks" class="empty-state hidden">No recorded marks are available for this student in the selected academic year.</div>
            </div>
        </section>
    </main>
</div>
<script>
const analyticsUrl = 'deputy_analytics_api.php';
const csrfToken = <?= json_encode($_SESSION['deputy_csrf'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const deputyName = <?= json_encode($deputyName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const filterElements = {
    year: document.getElementById('yearFilter'),
    term: document.getElementById('termFilter'),
    classId: document.getElementById('classFilter')
};
const chartInstances = {};
const palette = ['#0284c7','#7c3aed','#059669','#ea580c','#db2777','#0891b2','#d97706'];
const studentsPerPage = 12;
let dashboardData = null;
let dashboardLoading = false;
let pendingFilters = null;
let selectedStudentKey = null;
let selectedSubjectId = null;
let allStudents = [];
let filteredStudents = [];
let studentPage = 1;

function escapeHtml(value) {
    const node = document.createElement('span');
    node.textContent = String(value ?? '');
    return node.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function formatPercent(value) {
    return value === null || value === undefined ? '—' : `${Number(value).toFixed(1)}%`;
}

function colorFor(index) {
    return palette[Math.abs(Number(index) || 0) % palette.length];
}

function setSelectOptions(select, items, selected, valueKey, labelKey) {
    select.innerHTML = '';
    items.forEach(item => {
        const option = document.createElement('option');
        option.value = valueKey ? String(item[valueKey]) : String(item);
        option.textContent = labelKey ? String(item[labelKey]) : String(item);
        select.appendChild(option);
    });
    if (Array.from(select.options).some(option => option.value === String(selected))) {
        select.value = String(selected);
    }
}

function drawChart(id, config, onClick) {
    if (typeof Chart === 'undefined') return;
    if (chartInstances[id]) chartInstances[id].destroy();
    const canvas = document.getElementById(id);
    if (!canvas) return;
    chartInstances[id] = new Chart(canvas, {
        ...config,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            ...(config.options || {}),
            onClick
        }
    });
}

function donutConfig(labels, values, colors) {
    return {
        type: 'doughnut',
        data: { labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 0, hoverOffset: 5 }] },
        options: { cutout: '62%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 13, font: { size: 9 } } } } }
    };
}

function barConfig(labels, values, colors) {
    return {
        type: 'bar',
        data: { labels, datasets: [{ data: values, backgroundColor: colors, borderRadius: 7, maxBarThickness: 38 }] },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: 100, ticks: { callback: value => `${value}%`, font: { size: 9 } }, grid: { color: 'rgba(148,163,184,.2)' } },
                x: { grid: { display: false }, ticks: { font: { size: 9 } } }
            }
        }
    };
}

function attendanceForClass(classId) {
    if (!dashboardData) return null;
    return dashboardData.attendance.by_class.find(item => Number(item.class_id) === Number(classId)) || null;
}

function studentsForClass(classId) {
    return dashboardData.class_students.filter(student => Number(student.class_id) === Number(classId));
}

function renderDashboard(data) {
    dashboardData = data;
    document.getElementById('welcomeText').textContent =
        `Welcome, ${deputyName} · ${data.category} · Assigned-category access`;
    setSelectOptions(filterElements.year, data.options.years, data.filters.year);
    setSelectOptions(filterElements.term, [{value:'All',label:'All terms'}, ...data.options.terms.map(term => ({value:term,label:term}))], data.filters.term, 'value', 'label');
    setSelectOptions(filterElements.classId, [{id:0,class_name:'All classes'}, ...data.options.classes], data.filters.class_id, 'id', 'class_name');

    document.getElementById('studentsValue').textContent = Number(data.summary.students).toLocaleString();
    document.getElementById('classesValue').textContent = Number(data.summary.classes).toLocaleString();
    document.getElementById('teachersValue').textContent = Number(data.summary.teachers).toLocaleString();
    document.getElementById('averageValue').textContent = formatPercent(data.summary.average);
    document.getElementById('attendanceRateValue').textContent = formatPercent(data.attendance.present_rate);
    document.getElementById('entriesValue').textContent = Number(data.summary.mark_entries).toLocaleString();
    document.getElementById('updatedLabel').textContent = `Updated ${new Date().toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'})}`;

    renderCharts(data);
    renderClassCards(data);
    renderStudents(data.class_students);
    renderTeacherAssignments(data);
    renderSubjectCards(data);
    renderAttendance(data);
    if (selectedStudentKey) {
        const student = data.class_students.find(item => `${item.class_id}|${item.registration}` === selectedStudentKey);
        if (student) renderStudentReport(student, false);
        else clearStudentReport();
    }
}

function renderCharts(data) {
    const students = data.class_students;
    const gradeBands = [
        students.filter(student => student.percentage !== null && student.percentage < 50).length,
        students.filter(student => student.percentage !== null && student.percentage >= 50 && student.percentage < 70).length,
        students.filter(student => student.percentage !== null && student.percentage >= 70).length,
        students.filter(student => student.percentage === null).length
    ];
    drawChart('classMixChart', donutConfig(
        ['Needs support (<50%)','Developing (50–69%)','Strong (70%+)','No marks yet'],
        gradeBands,
        ['#ef4444','#f59e0b','#10b981','#94a3b8']
    ));
    drawChart('markDistributionChart', donutConfig(
        Object.keys(data.distribution),
        Object.values(data.distribution),
        ['#ef4444','#f59e0b','#10b981','#0284c7']
    ));
    drawChart('classAverageChart', barConfig(
        data.category_class_performance.map(item => item.class_name),
        data.category_class_performance.map(item => item.average ?? 0),
        data.category_class_performance.map((item,index) => colorFor(item.class_id || index))
    ), (event, elements) => {
        if (elements.length) selectClass(data.category_class_performance[elements[0].index].class_id);
    });
    drawChart('termChart', {
        type: 'line',
        data: { labels: data.term_performance.map(item => item.label), datasets: [{
            label: 'Average mark', data: data.term_performance.map(item => item.average),
            borderColor: '#0284c7', backgroundColor: 'rgba(2,132,199,.14)', fill: true, tension: .32, pointRadius: 4
        }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100, ticks: { callback: value => `${value}%` } } } }
    });
}

function renderClassCards(data) {
    const grid = document.getElementById('classGrid');
    document.getElementById('classGridCount').textContent = `${data.category_classes.length} classes`;
    if (!data.category_classes.length) {
        grid.innerHTML = '<div class="empty-state">No classes are assigned to your category.</div>';
        return;
    }
    const selectedClass = Number(data.filters.class_id);
    grid.innerHTML = data.category_classes.map((item,index) => {
        const accent = colorFor(item.class_id || index);
        return `<button type="button" class="class-card ${selectedClass === Number(item.class_id) ? 'active' : ''}"
            data-class-id="${Number(item.class_id)}" style="--accent:${accent};--tone:${accent}20">
            <div class="class-card-top"><h3>${escapeHtml(item.class_name)}</h3><span class="class-symbol"><i class="fa-solid fa-people-group"></i></span></div>
            <div class="class-card-meta">
                <div class="mini-metric"><strong>${Number(item.students).toLocaleString()}</strong><span>Students</span></div>
                <div class="mini-metric"><strong>${formatPercent(item.average)}</strong><span>Average mark</span></div>
                <div class="mini-metric"><strong>${Number(item.attendance_records).toLocaleString()}</strong><span>Attendance entries</span></div>
                <div class="mini-metric"><strong>${formatPercent(item.present_rate)}</strong><span>Present rate</span></div>
            </div>
        </button>`;
    }).join('');
}

function renderStudents(students) {
    const selectedClass = Number(filterElements.classId.value);
    const classLabel = selectedClass
        ? (dashboardData.options.classes.find(item => Number(item.id) === selectedClass)?.class_name || 'Selected class')
        : 'All classes';
    document.getElementById('classStudentsTitle').textContent = `Students in ${classLabel}`;
    allStudents = students;
    studentPage = 1;
    document.getElementById('studentCount').textContent = `${students.length} student${students.length === 1 ? '' : 's'}`;
    renderStudentPage();
}

function renderStudentPage() {
    const grid = document.getElementById('studentGrid');
    const search = document.getElementById('studentSearch').value.trim().toLowerCase();
    filteredStudents = allStudents.filter(student =>
        `${student.name} ${student.registration} ${student.class_name}`.toLowerCase().includes(search)
    );
    const pageCount = Math.max(1, Math.ceil(filteredStudents.length / studentsPerPage));
    studentPage = Math.min(studentPage, pageCount);
    const start = (studentPage - 1) * studentsPerPage;
    const pageStudents = filteredStudents.slice(start, start + studentsPerPage);
    document.getElementById('studentPageInfo').textContent = filteredStudents.length
        ? `Showing ${start + 1}–${Math.min(start + studentsPerPage, filteredStudents.length)} of ${filteredStudents.length}`
        : 'No matching students';
    document.getElementById('studentPrevious').disabled = studentPage <= 1;
    document.getElementById('studentNext').disabled = studentPage >= pageCount;
    if (!pageStudents.length) {
        grid.innerHTML = `<div class="empty-state">${allStudents.length ? 'No students match this search.' : 'No students are available for this year and class filter.'}</div>`;
        return;
    }
    grid.innerHTML = pageStudents.map((student,index) => {
        const accent = colorFor(student.class_id || index);
        const rank = student.position === null ? 'Not ranked' : `Position ${student.position} of ${student.ranked_count}`;
        const average = student.percentage === null ? 'No marks yet' : formatPercent(student.percentage);
        return `<button type="button" class="student-card" data-student-key="${escapeHtml(`${student.class_id}|${student.registration}`)}" style="--accent:${accent};--tone:${accent}20">
            <div class="student-card-head"><span class="student-initial">${escapeHtml(student.name.slice(0,1).toUpperCase())}</span><div><strong>${escapeHtml(student.name)}</strong><span>${escapeHtml(student.registration)} · ${escapeHtml(student.class_name)}</span></div></div>
            <div class="student-card-bottom"><span>${rank}</span><strong>${average}</strong></div>
        </button>`;
    }).join('');
}

function renderAttendance(data) {
    const attendance = data.attendance;
    drawChart('attendanceChart', donutConfig(
        ['Present','Absent','Late'],
        [attendance.present,attendance.absent,attendance.late],
        ['#10b981','#ef4444','#f59e0b']
    ));
    document.getElementById('attendanceSummary').textContent =
        `${attendance.records.toLocaleString()} entries · ${attendance.sessions.toLocaleString()} sessions`;
    const rows = attendance.by_class;
    document.getElementById('attendanceRows').innerHTML = rows.length
        ? rows.map(item => `<tr>
            <td><button class="table-link" type="button" data-class-id="${Number(item.class_id)}">${escapeHtml(item.class_name)}</button></td>
            <td>${Number(item.present).toLocaleString()}</td>
            <td>${Number(item.absent).toLocaleString()}</td>
            <td>${Number(item.late).toLocaleString()}</td>
            <td>${formatPercent(item.present_rate)}</td>
        </tr>`).join('')
        : '<tr><td colspan="5" class="empty-state">No attendance records are available.</td></tr>';
}

function imageUrl(path, type) {
    const value = String(path || '').trim();
    if (!value) return '';
    if (value.startsWith('../')) return value;
    if (type === 'deputy' && value.startsWith('uploads/deputies/')) return `../${value}`;
    if (value.startsWith('uploads/')) return `../admin/${value}`;
    return '';
}

function renderTeacherAssignments(data) {
    const categoryTeachers = data.teachers.filter(teacher => teacher.in_category);
    const teacherGrid = document.getElementById('teacherGrid');
    if (!categoryTeachers.length) {
        teacherGrid.innerHTML = '<div class="empty-state">No teachers are currently assigned or recording marks in this category.</div>';
    } else {
        teacherGrid.innerHTML = categoryTeachers.map((teacher,index) => {
            const image = imageUrl(teacher.profile_image, 'teacher');
            const assignments = data.teacher_assignments.filter(item => Number(item.teacher_id) === Number(teacher.id));
            const imageTag = image
                ? `<img src="${escapeHtml(image)}" alt="">`
                : `<span class="teacher-avatar">${escapeHtml(teacher.full_name.slice(0,1).toUpperCase())}</span>`;
            return `<article class="teacher-card" style="--accent:${colorFor(teacher.id || index)}">
                ${imageTag}<div><strong>${escapeHtml(teacher.full_name)}</strong><span>${assignments.length} active subject assignment${assignments.length === 1 ? '' : 's'}</span></div>
            </article>`;
        }).join('');
    }

    const container = document.getElementById('assignmentSubjectList');
    if (!data.category_subjects.length) {
        container.innerHTML = '<div class="empty-state">No subjects have been recorded for this category yet.</div>';
        return;
    }
    container.innerHTML = data.category_subjects.map((subject,index) => {
        const accent = colorFor(subject.id || index);
        const subjectAssignments = data.teacher_assignments.filter(item => Number(item.subject_id) === Number(subject.id));
        const assignmentRows = subjectAssignments.length
            ? subjectAssignments.map(item => `<div class="assignment-row">
                <div><strong>${escapeHtml(item.teacher_name)}</strong><span>${escapeHtml(subject.classes.join(', '))}</span></div>
                ${item.can_manage ? `<button type="button" class="danger-button" data-remove-assignment="${Number(item.assignment_id)}"><i class="fa-solid fa-user-minus"></i> Remove</button>` : '<span class="small-tag">Admin managed</span>'}
            </div>`).join('')
            : '<div class="empty-state">No active teacher is assigned to this subject.</div>';
        const options = data.teachers.map(teacher =>
            `<option value="${Number(teacher.id)}">${escapeHtml(teacher.full_name)}</option>`
        ).join('');
        const assignmentForm = subject.can_manage
            ? `<form class="assignment-form" data-subject-id="${Number(subject.id)}">
                <select name="teacher_id" required aria-label="Choose a teacher for ${escapeHtml(subject.name)}"><option value="">Choose teacher</option>${options}</select>
                <button class="primary-button" type="submit"><i class="fa-solid fa-user-plus"></i> Assign</button>
            </form>`
            : '<div class="empty-state">This subject is used by more than one category. Ask an administrator to change its assignment.</div>';
        return `<article class="glass-card" style="margin-bottom:9px;--accent:${accent}">
            <div class="card-heading"><div><h3>${escapeHtml(subject.name)}</h3><p>Classes: ${escapeHtml(subject.classes.join(', '))}</p></div>
            <span class="small-tag">${subject.can_manage ? 'Category scoped' : 'Shared subject'}</span></div>
            <div class="assignment-list">${assignmentRows}</div>${assignmentForm}
        </article>`;
    }).join('');
}

function renderSubjectCards(data) {
    const grid = document.getElementById('subjectGrid');
    if (!data.category_subjects.length) {
        grid.innerHTML = '<div class="empty-state">No subjects are available to analyze for this category.</div>';
        document.getElementById('subjectDetail').classList.add('hidden');
        return;
    }
    const averages = new Map(data.subject_performance.map(item => [Number(item.id), item.average]));
    grid.innerHTML = data.category_subjects.map((subject,index) => {
        const accent = colorFor(subject.id || index);
        const average = averages.has(Number(subject.id)) ? averages.get(Number(subject.id)) : null;
        const chartId = `subjectMini${Number(subject.id)}`;
        const classCount = data.subject_class_performance.filter(item => Number(item.subject_id) === Number(subject.id)).length;
        return `<article class="subject-card" style="--accent:${accent};--tone:${accent}20">
            <div><h3>${escapeHtml(subject.name)}</h3><p>${classCount} class${classCount === 1 ? '' : 'es'} with recorded marks · ${formatPercent(average)}</p></div>
            <div class="mini-donut"><canvas id="${chartId}"></canvas></div>
            <button class="soft-button" type="button" data-analyze-subject="${Number(subject.id)}">Analyze subject</button>
        </article>`;
    }).join('');

    data.category_subjects.forEach(subject => {
        const classRows = data.subject_class_performance.filter(item => Number(item.subject_id) === Number(subject.id));
        const bands = {'Below 50%':0,'50–69%':0,'70%+':0};
        classRows.forEach(row => Object.keys(bands).forEach(label => {
            bands[label] += Number(row.grade_bands[label] || 0);
        }));
        const chartId = `subjectMini${Number(subject.id)}`;
        drawChart(chartId, donutConfig(Object.keys(bands), Object.values(bands), ['#ef4444','#f59e0b','#10b981']));
    });

    if (selectedSubjectId && data.category_subjects.some(item => Number(item.id) === selectedSubjectId)) {
        renderSubjectDetail(selectedSubjectId, false);
    }
}

function renderSubjectDetail(subjectId, shouldScroll = true) {
    selectedSubjectId = Number(subjectId);
    const subject = dashboardData.category_subjects.find(item => Number(item.id) === selectedSubjectId);
    if (!subject) return;
    const rows = dashboardData.subject_class_performance.filter(item => Number(item.subject_id) === selectedSubjectId);
    const bands = {'Below 50%':0,'50–69%':0,'70%+':0};
    rows.forEach(row => Object.keys(bands).forEach(label => {
        bands[label] += Number(row.grade_bands[label] || 0);
    }));
    document.getElementById('subjectDetailTitle').textContent = `${subject.name} performance`;
    document.getElementById('subjectDetailNote').textContent =
        `${dashboardData.filters.year} · ${dashboardData.filters.term === 'All' ? 'All terms' : dashboardData.filters.term} · ${rows.length} classes`;
    const detail = document.getElementById('subjectDetail');
    detail.classList.remove('hidden');
    drawChart('subjectDetailChart', donutConfig(Object.keys(bands), Object.values(bands), ['#ef4444','#f59e0b','#10b981']));
    const list = document.getElementById('subjectClassRows');
    list.innerHTML = rows.length ? rows.map((row,index) => {
        const accent = colorFor(row.class_id || index);
        const average = row.average === null ? 0 : Number(row.average);
        return `<div class="subject-class-row">
            <strong>${escapeHtml(row.class_name)}</strong>
            <div class="bar-track"><div class="bar-fill" style="width:${Math.max(0,Math.min(100,average))}%;--accent:${accent}"></div></div>
            <strong>${formatPercent(row.average)}</strong>
        </div>
        <div class="card-note" style="margin:-4px 0 9px 83px">${Number(row.student_count)} students with marks · ${Number(row.grade_bands['Below 50%'])} below 50%</div>`;
    }).join('') : '<div class="empty-state">No student assessment marks for this subject in the selected filters.</div>';
    if (shouldScroll) detail.scrollIntoView({behavior:'smooth',block:'nearest'});
}

function renderStudentReport(student, shouldScroll = true) {
    selectedStudentKey = `${student.class_id}|${student.registration}`;
    const allMarks = dashboardData.student_marks.filter(mark =>
        Number(mark.class_id) === Number(student.class_id) && mark.registration === student.registration
    );
    document.getElementById('reportEmpty').classList.add('hidden');
    document.getElementById('reportContent').classList.remove('hidden');
    document.getElementById('reportStudentName').textContent = student.name;
    document.getElementById('reportStudentMeta').textContent =
        `${student.registration} · ${student.class_name} · ${dashboardData.filters.year}`;
    document.getElementById('reportSummary').innerHTML = [
        `Position in selected filters: ${student.position === null ? 'Not ranked' : `${student.position} of ${student.ranked_count}`}`,
        `Average in selected filters: ${formatPercent(student.percentage)}`,
        `Assessments: ${allMarks.length}`,
        `Academic year: ${dashboardData.filters.year}`
    ].map(value => `<span class="report-chip">${escapeHtml(value)}</span>`).join('');

    const terms = dashboardData.options.terms;
    document.getElementById('termPositionRows').innerHTML = terms.map(term => {
        const termPosition = student.term_positions[term];
        const termMarks = allMarks.filter(mark => mark.term === term);
        return `<tr><td>${escapeHtml(term)}</td>
            <td>${termPosition ? `${Number(termPosition.position)} of ${Number(termPosition.ranked_count)}` : 'Not ranked'}</td>
            <td>${termPosition ? formatPercent(termPosition.average) : '—'}</td>
            <td>${termMarks.length}</td></tr>`;
    }).join('');
    document.getElementById('emptyMarks').classList.toggle('hidden', allMarks.length > 0);
    document.getElementById('reportMarkRows').innerHTML = allMarks.map(mark => `
        <tr><td>${escapeHtml(mark.term)}</td><td>${escapeHtml(mark.subject_name)}</td><td>${escapeHtml(mark.category_name)}</td>
        <td>${Number(mark.score).toLocaleString()}</td><td>${Number(mark.maximum).toLocaleString()}</td><td>${formatPercent(mark.percentage)}</td></tr>
    `).join('');
    if (shouldScroll) document.getElementById('studentReport').scrollIntoView({behavior:'smooth',block:'start'});
}

function clearStudentReport() {
    selectedStudentKey = null;
    document.getElementById('reportContent').classList.add('hidden');
    document.getElementById('reportEmpty').classList.remove('hidden');
}

function showMessage(message, type) {
    const box = document.getElementById(type === 'success' ? 'successBox' : 'errorBox');
    const other = document.getElementById(type === 'success' ? 'errorBox' : 'successBox');
    other.style.display = 'none';
    box.textContent = message;
    box.style.display = 'block';
    window.setTimeout(() => { box.style.display = 'none'; }, 5000);
}

async function loadDashboard() {
    if (dashboardLoading) {
        pendingFilters = {
            year: filterElements.year.value,
            term: filterElements.term.value,
            classId: filterElements.classId.value
        };
        return;
    }
    dashboardLoading = true;
    document.getElementById('errorBox').style.display = 'none';
    const query = new URLSearchParams({
        year: filterElements.year.value,
        term: filterElements.term.value || 'All',
        class_id: filterElements.classId.value || '0'
    });
    try {
        const response = await fetch(`${analyticsUrl}?${query.toString()}`, {
            credentials:'same-origin',
            headers:{Accept:'application/json'}
        });
        if (response.status === 401) {
            window.location.href = 'deputy_login.php';
            return;
        }
        const text = await response.text();
        let data;
        try {
            data = JSON.parse(text);
        } catch (error) {
            if (response.url.includes('deputy_login.php')) throw new Error('Your deputy session expired. Please sign in again.');
            throw new Error(`Analytics returned an invalid response (HTTP ${response.status}).`);
        }
        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to load your analytics.');
        renderDashboard(data);
    } catch (error) {
        document.getElementById('errorBox').textContent = error.message || 'Unable to load the dashboard.';
        document.getElementById('errorBox').style.display = 'block';
        document.getElementById('classGrid').innerHTML = '<div class="empty-state">Dashboard data could not be loaded.</div>';
        document.getElementById('studentGrid').innerHTML = '<div class="empty-state">Check the error above and try again.</div>';
    } finally {
        dashboardLoading = false;
        document.getElementById('pageLoader').classList.add('hidden');
        if (pendingFilters) {
            const next = pendingFilters;
            pendingFilters = null;
            for (const [key, element] of Object.entries(filterElements)) {
                const value = key === 'classId' ? next.classId : next[key];
                if (Array.from(element.options).some(option => option.value === String(value))) element.value = String(value);
            }
            loadDashboard();
        }
    }
}

async function updateTeacherAssignment(payload) {
    try {
        const response = await fetch(analyticsUrl, {
            method:'POST',
            credentials:'same-origin',
            headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':csrfToken},
            body:JSON.stringify(payload)
        });
        const text = await response.text();
        let result;
        try { result = JSON.parse(text); }
        catch (error) { throw new Error(`Assignment request returned an invalid response (HTTP ${response.status}).`); }
        if (!response.ok || !result.success) throw new Error(result.message || 'Unable to update this assignment.');
        showMessage(result.message, 'success');
        await loadDashboard();
    } catch (error) {
        showMessage(error.message || 'Unable to update this assignment.', 'error');
    }
}

function selectClass(classId) {
    const option = Array.from(filterElements.classId.options).find(item => item.value === String(classId));
    if (!option) return;
    filterElements.classId.value = String(classId);
    activateView('classes');
    loadDashboard();
}

document.getElementById('refreshButton').addEventListener('click', loadDashboard);
filterElements.year.addEventListener('change', loadDashboard);
filterElements.term.addEventListener('change', loadDashboard);
filterElements.classId.addEventListener('change', loadDashboard);
document.getElementById('classGrid').addEventListener('click', event => {
    const card = event.target.closest('[data-class-id]');
    if (card) selectClass(card.dataset.classId);
});
document.getElementById('studentGrid').addEventListener('click', event => {
    const card = event.target.closest('[data-student-key]');
    if (!card || !dashboardData) return;
    const student = dashboardData.class_students.find(item => `${item.class_id}|${item.registration}` === card.dataset.studentKey);
    if (student) {
        renderStudentReport(student, false);
        activateView('studentReport');
    }
});
document.getElementById('attendanceRows').addEventListener('click', event => {
    const button = event.target.closest('[data-class-id]');
    if (button) selectClass(button.dataset.classId);
});
document.getElementById('studentSearch').addEventListener('input', () => {
    studentPage = 1;
    renderStudentPage();
});
document.getElementById('studentPrevious').addEventListener('click', () => {
    if (studentPage > 1) {
        studentPage--;
        renderStudentPage();
    }
});
document.getElementById('studentNext').addEventListener('click', () => {
    if (studentPage < Math.ceil(filteredStudents.length / studentsPerPage)) {
        studentPage++;
        renderStudentPage();
    }
});
document.getElementById('assignmentSubjectList').addEventListener('submit', event => {
    const form = event.target.closest('.assignment-form');
    if (!form) return;
    event.preventDefault();
    const teacherId = new FormData(form).get('teacher_id');
    if (!teacherId) return;
    updateTeacherAssignment({action:'assign_teacher',subject_id:Number(form.dataset.subjectId),teacher_id:Number(teacherId)});
});
document.getElementById('assignmentSubjectList').addEventListener('click', event => {
    const button = event.target.closest('[data-remove-assignment]');
    if (button) updateTeacherAssignment({action:'remove_teacher',assignment_id:Number(button.dataset.removeAssignment)});
});
document.getElementById('subjectGrid').addEventListener('click', event => {
    const button = event.target.closest('[data-analyze-subject]');
    if (button) renderSubjectDetail(button.dataset.analyzeSubject);
});
document.getElementById('closeSubjectDetail').addEventListener('click', () => {
    selectedSubjectId = null;
    document.getElementById('subjectDetail').classList.add('hidden');
});
document.getElementById('printStudentButton').addEventListener('click', () => {
    if (!selectedStudentKey) return;
    document.body.classList.add('print-student');
    window.print();
});
window.addEventListener('afterprint', () => document.body.classList.remove('print-student'));
document.getElementById('printOverview').addEventListener('click', () => window.print());

const sidebar = document.getElementById('sidebar');
const menuBackdrop = document.getElementById('menuBackdrop');
const menuToggle = document.getElementById('menuToggle');
const viewTitles = {
    overview:'School performance overview',
    classes:'Classes and students',
    teachers:'Teachers and assignments',
    subjects:'Subject analytics',
    attendance:'Attendance overview',
    studentReport:'Student report'
};

function closeSidebar() {
    sidebar.classList.remove('open');
    menuBackdrop.classList.remove('open');
    menuToggle.setAttribute('aria-expanded', 'false');
}

function activateView(viewId, updateHistory = true) {
    if (!document.getElementById(viewId)?.classList.contains('dashboard-view')) {
        viewId = 'overview';
    }
    document.querySelectorAll('.dashboard-view').forEach(view => {
        view.classList.toggle('active', view.id === viewId);
    });
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.toggle('active', item.dataset.section === viewId);
    });
    document.getElementById('pageTitle').textContent = viewTitles[viewId];
    if (updateHistory && window.location.hash !== `#${viewId}`) {
        window.history.pushState({viewId}, '', `#${viewId}`);
    }
    closeSidebar();
    window.requestAnimationFrame(() => {
        Object.values(chartInstances).forEach(chart => chart.resize());
    });
}

menuToggle.addEventListener('click', () => {
    const open = !sidebar.classList.contains('open');
    sidebar.classList.toggle('open', open);
    menuBackdrop.classList.toggle('open', open);
    menuToggle.setAttribute('aria-expanded', String(open));
});
menuBackdrop.addEventListener('click', () => {
    closeSidebar();
});
document.querySelectorAll('.nav-item').forEach(item => item.addEventListener('click', event => {
    event.preventDefault();
    activateView(item.dataset.section);
}));
window.addEventListener('popstate', () => activateView(window.location.hash.slice(1) || 'overview', false));
activateView(window.location.hash.slice(1) || 'overview', false);
loadDashboard();
</script>
<?php require_once __DIR__ . '/../assistant_widget.php'; ?>

</body>
</html>

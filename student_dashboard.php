<?php
session_start();
include("db.php");

// 1. Authentication Check
if (!isset($_SESSION['student'])) {
    header("Location: student_login.php");
    exit();
}

$id = $_SESSION['student'];

// 2. Fetch Student Data (Using 'id' column safely)
$stmt = $conn->prepare("SELECT name FROM student WHERE id = ?");
$stmt->bind_param("s", $id);
$stmt->execute();
$result = $stmt->get_result();
$studentName = ($row = $result->fetch_assoc()) ? $row['name'] : "Student";

// 3. Fetch Statistics Counts
$paperCount = ($res = $conn->query("SELECT COUNT(*) as total FROM question_bank")) ? $res->fetch_assoc()['total'] : 0;
$materialCount = ($res = $conn->query("SELECT COUNT(*) as total FROM study_materials")) ? $res->fetch_assoc()['total'] : 0;

// 4. Fetch Announcements for Header & Dashboard
$notifications = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5");
$notifList = [];
if ($notifications) {
    while ($row = $notifications->fetch_assoc()) {
        $notifList[] = $row;
    }
}
$notifCount = count($notifList);

$initials = strtoupper(substr($studentName, 0, 2));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | ZEALHUB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: #6366f1;
            --bg: #f3f4f9;
            --header-bg: #ffffff;
            --sidebar-bg: #ffffff;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --glow: rgba(99, 102, 241, 0.3);
            --danger: #ef4444;
            --success: #10b981;
            --warning: #f59e0b;
            --input-bg: #f8fafc;
        }

        [data-theme="dark"] {
            --bg: #0f172a;
            --header-bg: #0f172a;
            --sidebar-bg: #1e293b;
            --card-bg: #1e293b;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --border: #334155;
            --glow: rgba(99, 102, 241, 0.5);
            --input-bg: #0f172a;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
            transition: all 0.3s ease;
        }

        body {
            background: var(--bg);
            color: var(--text-main);
            overflow-x: hidden;
        }

        /* --- HEADER --- */
        .header {
            height: 75px;
            background: var(--header-bg);
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 25px;
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .menu-btn {
            background: var(--primary);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            cursor: pointer;
        }

        .logo {
            font-size: 22px;
            font-weight: 800;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .notif-wrapper {
            position: relative;
            display: inline-block;
        }

        .icon-btn {
            background: var(--card-bg);
            color: var(--text-main);
            border: 1px solid var(--border);
            width: 40px;
            height: 40px;
            border-radius: 12px;
            cursor: pointer;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }

        .icon-btn:hover {
            background: var(--primary);
            color: white;
        }

        .badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger);
            color: white;
            font-size: 10px;
            padding: 2px 6px;
            border-radius: 50%;
            border: 2px solid var(--header-bg);
            font-weight: 800;
        }

        .user-pill-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 15px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: var(--card-bg);
            text-decoration: none;
            color: inherit;
            cursor: pointer;
        }

        .user-pill-btn:hover {
            border-color: var(--primary);
            box-shadow: 0 4px 12px var(--glow);
        }

        .avatar-circle {
            width: 32px;
            height: 32px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 12px;
        }

        /* --- NOTIFICATION DROPDOWN --- */
        .notif-dropdown-menu {
            position: absolute;
            top: 50px;
            right: 0;
            width: 330px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            z-index: 2500;
            padding: 16px;
            display: none;
        }

        .notif-dropdown-menu.active {
            display: block;
        }

        .notif-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
            margin-bottom: 10px;
        }

        .notif-header h4 {
            font-size: 15px;
            font-weight: 800;
            color: var(--text-main);
            margin: 0;
        }

        .notif-count-badge {
            background: rgba(99, 102, 241, 0.12);
            color: var(--primary);
            font-size: 11px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 10px;
        }

        .notif-body {
            max-height: 280px;
            overflow-y: auto;
        }

        .notif-card-item {
            padding: 10px 8px;
            border-bottom: 1px solid var(--border);
        }

        .notif-card-item:last-child {
            border-bottom: none;
        }

        .notif-title {
            display: block;
            font-size: 13px;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 3px;
            word-break: break-word;
        }

        .notif-text {
            font-size: 12px;
            color: var(--text-muted);
            line-height: 1.4;
            margin: 0 0 5px 0;
            word-break: break-word;
        }

        .notif-time {
            font-size: 10px;
            color: var(--text-muted);
            font-weight: 600;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            width: 80px;
            height: 100vh;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--border);
            position: fixed;
            top: 75px;
            left: 0;
            padding-top: 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            z-index: 999;
        }

        .sidebar.expanded {
            width: 260px;
            align-items: flex-start;
            padding-left: 20px;
        }

        .sidebar a {
            color: var(--text-muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            margin-bottom: 15px;
            border-radius: 12px;
        }

        .sidebar.expanded a {
            width: 90%;
            justify-content: flex-start;
            padding-left: 15px;
        }

        .sidebar a span {
            display: none;
            font-size: 14px;
            font-weight: 600;
            margin-left: 15px;
        }

        .sidebar.expanded a span {
            display: inline;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: var(--primary);
            color: white !important;
            box-shadow: 0 0 15px var(--glow);
        }

        /* --- MAIN CONTENT --- */
        .main-content {
            margin-left: 80px;
            margin-top: 75px;
            padding: 30px;
            height: calc(100vh - 75px);
            overflow-y: auto;
        }

        .main-content.pushed {
            margin-left: 260px;
        }

        .dashboard-header-flex {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 15px;
        }

        .greeting-h1 {
            font-size: 26px;
            font-weight: 800;
            margin: 0;
        }

        .sub-text {
            color: var(--text-muted);
            font-size: 14px;
            margin-top: 4px;
        }

        .date-display {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-muted);
            background: var(--card-bg);
            padding: 10px 18px;
            border-radius: 12px;
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* --- STATS CARDS --- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 22px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            text-decoration: none;
            color: inherit;
            border: 1px solid var(--border);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            border-color: var(--primary);
            box-shadow: 0 8px 20px var(--glow);
        }

        .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-right: 18px;
        }

        .bg-blue { background: rgba(59, 130, 246, 0.1); color: #3b82f6; }
        .bg-green { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .bg-red { background: rgba(239, 68, 68, 0.1); color: #ef4444; }

        .stat-label {
            font-size: 11px;
            font-weight: 800;
            color: var(--text-muted);
            text-transform: uppercase;
            margin: 0;
        }

        .stat-value {
            font-size: 26px;
            font-weight: 900;
            margin: 0;
        }

        /* --- QUICK ACCESS GRID --- */
        .access-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 15px;
            margin-bottom: 35px;
        }

        .access-card {
            background: var(--card-bg);
            padding: 22px 15px;
            border-radius: 18px;
            text-align: center;
            text-decoration: none;
            color: var(--text-main);
            border: 1px solid var(--border);
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .access-card i {
            font-size: 24px;
            color: var(--primary);
        }

        .access-card span {
            font-size: 13px;
            font-weight: 700;
        }

        .access-card:hover {
            background: var(--primary);
            color: #ffffff;
            transform: scale(1.02);
        }

        .access-card:hover i {
            color: #ffffff;
        }

        /* --- BOTTOM SECTION --- */
        .bottom-row {
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        .content-box {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 20px;
            border: 1px solid var(--border);
        }

        .content-box h3 {
            font-size: 1.05rem;
            font-weight: 800;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .notif-item {
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
        }

        .notif-item:last-child {
            border: none;
        }

        .notif-item strong {
            display: block;
            font-size: 13.5px;
            color: var(--text-main);
            margin-bottom: 3px;
        }

        .about-us-box {
            background: var(--card-bg);
            padding: 25px;
            border-radius: 20px;
            border: 1px solid var(--border);
            margin-top: 10px;
        }

        /* --- HELP & THEME MODALS --- */
        .dash-modal, .theme-modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 3000;
            padding: 20px;
        }

        .dash-modal.active, .theme-modal.active {
            display: flex;
        }

        .dash-modal-card, .theme-card {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 24px;
            width: min(90%, 450px);
            padding: 28px;
            color: var(--text-main);
        }

        .contact-pill {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 14px;
            text-decoration: none;
            font-weight: 700;
            font-size: 13.5px;
            border: 1px solid var(--border);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .contact-pill:hover {
            transform: translateY(-2px);
        }

        .theme-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 18px;
        }

        .theme-opt {
            padding: 12px;
            border-radius: 12px;
            border: 2px solid var(--border);
            cursor: pointer;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
        }

        .theme-opt:hover {
            border-color: var(--primary);
        }

        @media (max-width: 900px) {
            .bottom-row { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body data-theme="light">

    <!-- INTERNAL HEADER -->
    <header class="header">
        <div class="header-left">
            <button class="menu-btn" id="menuBtn" type="button" title="Toggle Navigation"><i class="fa-solid fa-bars"></i></button>
            <a href="student_dashboard.php" class="logo"><i class="fa-solid fa-graduation-cap"></i> ZEALHUB</a>
        </div>

        <div class="header-right">
            <!-- Notification Bell Button -->
            <div class="notif-wrapper">
                <button class="icon-btn" id="notifBellBtn" type="button" title="Notifications">
                    <i class="fa-solid fa-bell"></i>
                    <?php if ($notifCount > 0): ?>
                        <span class="badge" id="queryBadge"><?= $notifCount ?></span>
                    <?php endif; ?>
                </button>

                <!-- Notifications Dropdown Box -->
                <div class="notif-dropdown-menu" id="notifDropdown">
                    <div class="notif-header">
                        <h4>Notifications</h4>
                        <span class="notif-count-badge"><?= $notifCount ?> items</span>
                    </div>

                    <div class="notif-body">
                        <?php if (!empty($notifList)): ?>
                            <?php foreach ($notifList as $n): ?>
                                <div class="notif-card-item">
                                    <strong class="notif-title"><?= htmlspecialchars($n['title']) ?></strong>
                                    <p class="notif-text"><?= htmlspecialchars(substr($n['message'] ?? '', 0, 85)) ?>...</p>
                                    <span class="notif-time"><i class="fa-regular fa-clock"></i> <?= isset($n['created_at']) ? date('M d, H:i', strtotime($n['created_at'])) : '' ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; padding: 20px; color: var(--text-muted); font-size: 13px;">
                                No new announcements posted.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Theme Switcher Button -->
            <button class="icon-btn" id="themeBtn" type="button" title="Change Theme">
                <i class="fa-solid fa-palette" id="themeIcon"></i>
            </button>

            <!-- Profile Button Pill (Connected to student_profile.php) -->
            <a href="student_profile.php" class="user-pill-btn" title="View Profile">
                <div style="text-align: right;">
                    <p style="font-size: 11px; font-weight: 800; margin: 0; line-height: 1.2;"><?= htmlspecialchars($studentName) ?></p>
                    <p style="font-size: 9px; color: var(--text-muted); margin: 0;">STUDENT</p>
                </div>
                <div class="avatar-circle"><?= $initials ?></div>
            </a>
        </div>
    </header>

    <!-- INTERNAL SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <a href="student_dashboard.php" class="active"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
        <a href="student_studymaterial.php"><i class="fa-solid fa-cloud-arrow-down"></i> <span>Study Materials</span></a>
        <a href="student_questionbank.php"><i class="fa-solid fa-file-circle-check"></i> <span>Question Bank</span></a>
        <a href="student_syllabus.php"><i class="fa-solid fa-scroll"></i> <span>Syllabus</span></a>
        <a href="student_raise_queries.php"><i class="fa-solid fa-clipboard-question"></i> <span>Ask Queries</span></a>
        <a href="student_alert.php"><i class="fa-solid fa-bell"></i> <span>Announcements</span></a>
        <a href="student_lab.php"><i class="fa-solid fa-flask"></i> <span>Coding Lab</span></a>
        <a href="student_library.php"><i class="fa-solid fa-book-open-reader"></i> <span>Library</span></a>
        <a href="student_logout.php" class="btn-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Logout</span></a>
    </aside>

    <!-- MAIN DASHBOARD CONTENT -->
    <main class="main-content" id="mainContent">
        <div class="dashboard-header-flex">
            <div>
                <h1 class="greeting-h1" id="greeting">Hello, <?= htmlspecialchars($studentName) ?>! 👋</h1>
                <p class="sub-text">Welcome back to your academic command center.</p>
            </div>
            <div class="date-display">
                <i class="fa-regular fa-calendar-check"></i>
                <span id="date-now"></span>
            </div>
        </div>

        <!-- Stats Row -->
        <div class="stats-grid">
            <a href="student_questionbank.php" class="stat-card">
                <div class="stat-icon bg-blue"><i class="fa-solid fa-file-lines"></i></div>
                <div>
                    <p class="stat-label">Papers</p>
                    <h2 class="stat-value"><?= $paperCount ?></h2>
                </div>
            </a>
            <a href="student_studymaterial.php" class="stat-card">
                <div class="stat-icon bg-green"><i class="fa-solid fa-book"></i></div>
                <div>
                    <p class="stat-label">Notes</p>
                    <h2 class="stat-value"><?= $materialCount ?></h2>
                </div>
            </a>
            <div class="stat-card" style="cursor: default;">
                <div class="stat-icon bg-red"><i class="fa-solid fa-bell"></i></div>
                <div>
                    <p class="stat-label">Alerts</p>
                    <h2 class="stat-value"><?= $notifCount ?></h2>
                </div>
            </div>
        </div>

        <!-- Quick Access Grid -->
        <h3 style="margin-bottom: 18px; font-weight: 800;">Quick Access</h3>
        <div class="access-grid">
            <a href="student_questionbank.php" class="access-card">
                <i class="fa-solid fa-file-circle-question"></i>
                <span>Question Bank</span>
            </a>
            <a href="student_studymaterial.php" class="access-card">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Study Material</span>
            </a>
            <a href="student_syllabus.php" class="access-card">
                <i class="fa-solid fa-list-ul"></i>
                <span>Syllabus</span>
            </a>
            <a href="student_library.php" class="access-card">
                <i class="fa-solid fa-book-open-reader"></i>
                <span>Library</span>
            </a>
            <a href="student_lab.php" class="access-card">
                <i class="fa-solid fa-flask"></i>
                <span>Coding Lab</span>
            </a>
            <div class="access-card" onclick="openHelpModal()">
                <i class="fa-solid fa-headset"></i>
                <span>Help & Contact</span>
            </div>
        </div>

        <div class="bottom-row">
            <div class="content-box">
                <h3><i class="fa-solid fa-circle-info" style="color: #3b82f6;"></i> Portal Updates</h3>
                <p style="color: var(--text-muted); line-height: 1.6; font-size: 0.92rem; margin: 0;">
                    Access all semester-wise resources. New features like faculty query responses and material alerts are now live.
                </p>
            </div>

            <div class="content-box">
                <h3><i class="fa-solid fa-bullhorn" style="color: #f59e0b;"></i> Recent Announcements</h3>
                <div style="max-height: 200px; overflow-y: auto;">
                    <?php if (!empty($notifList)): ?>
                        <?php foreach ($notifList as $n): ?>
                            <div class="notif-item">
                                <strong><?= htmlspecialchars($n['title']) ?></strong>
                                <p style="color:var(--text-muted); font-size:12px; margin:2px 0;"><?= htmlspecialchars(substr($n['message'] ?? '', 0, 85)) ?>...</p>
                                <small style="color: var(--text-muted); font-size: 10px; font-weight:600;">
                                    <?= isset($n['created_at']) ? date('M d, H:i', strtotime($n['created_at'])) : '' ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: var(--text-muted); font-size: 0.88rem; font-style: italic; padding: 10px 0;">No announcements posted yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="about-us-box">
            <h3 style="color: var(--primary); font-weight: 800; margin-bottom: 12px; display:flex; align-items:center; gap:8px;">
                <i class="fa-solid fa-graduation-cap"></i> About ZEALHUB
            </h3>
            <p style="color: var(--text-muted); line-height: 1.6; font-size: 0.95rem;">
                <strong>ZEALHUB Academic Study Portal</strong> is an integrated digital platform engineered to provide students and faculty with unified access to course materials, question banks, semester syllabi, interactive coding labs, and virtual e-libraries.
            </p>
        </div>
    </main>

    <!-- HELP MODAL -->
    <div id="helpModal" class="dash-modal">
        <div class="dash-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h3 style="font-size:18px; font-weight:800; color:var(--text-main); display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-headset" style="color:var(--primary);"></i> Help & Support
                </h3>
                <button type="button" onclick="closeHelpModal()" style="background:none; border:none; font-size:22px; color:var(--text-muted); cursor:pointer;">&times;</button>
            </div>
            <p style="font-size:13px; color:var(--text-muted); margin-bottom:15px; line-height:1.5;">
                For support or portal queries, contact us directly:
            </p>

            <!-- 1. Email First -->
            <a href="mailto:shayamkanthale@gmail.com?subject=Student%20Support%20-%20ZEALHUB" class="contact-pill" style="background: rgba(99, 102, 241, 0.08); color: var(--primary); margin-bottom: 12px;">
                <i class="fa-solid fa-envelope"></i> shayamkanthale@gmail.com
            </a>

            <!-- 2. Phone Second -->
            <a href="tel:8551082199" class="contact-pill" style="background: rgba(16, 185, 129, 0.08); color: #10b981;">
                <i class="fa-solid fa-phone"></i> +91 8551082199
            </a>
        </div>
    </div>

    <!-- THEME MODAL -->
    <div id="themeModal" class="theme-modal">
        <div class="theme-card">
            <h3 style="font-size:18px; font-weight:800;">Choose a Theme</h3>
            <div class="theme-grid">
                <div class="theme-opt" data-theme="light"><span style="width:15px;height:15px;background:#4361ee;border-radius:50%;"></span> Light</div>
                <div class="theme-opt" data-theme="dark"><span style="width:15px;height:15px;background:#0f172a;border-radius:50%;"></span> Dark</div>
                <div class="theme-opt" data-theme="sunset"><span style="width:15px;height:15px;background:#ea580c;border-radius:50%;"></span> Sunset</div>
                <div class="theme-opt" data-theme="ocean"><span style="width:15px;height:15px;background:#0891b2;border-radius:50%;"></span> Ocean</div>
                <div class="theme-opt" data-theme="midnight"><span style="width:15px;height:15px;background:#1e293b;border-radius:50%;"></span> Midnight</div>
                <div class="theme-opt" data-theme="forest"><span style="width:15px;height:15px;background:#15803d;border-radius:50%;"></span> Forest</div>
                <div class="theme-opt" data-theme="pink"><span style="width:15px;height:15px;background:#ec4899;border-radius:50%;"></span> Light Pink</div>
            </div>
            <button type="button" id="closeThemeModal" style="margin-top:20px; width:100%; padding:10px; border:none; background:var(--primary); color:white; border-radius:10px; cursor:pointer; font-weight:700;">Close</button>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function () {
            // Sidebar Toggle
            const menuBtn = document.getElementById('menuBtn');
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            if (menuBtn && sidebar && mainContent) {
                menuBtn.addEventListener('click', () => {
                    sidebar.classList.toggle('expanded');
                    mainContent.classList.toggle('pushed');
                });
            }

            // Notifications Dropdown Toggle
            const notifBellBtn = document.getElementById('notifBellBtn');
            const notifDropdown = document.getElementById('notifDropdown');
            if (notifBellBtn && notifDropdown) {
                notifBellBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    notifDropdown.classList.toggle('active');
                });

                document.addEventListener('click', function (e) {
                    if (!notifDropdown.contains(e.target) && !notifBellBtn.contains(e.target)) {
                        notifDropdown.classList.remove('active');
                    }
                });
            }

            // Theme Switcher & Storage Sync
            const themeBtn = document.getElementById('themeBtn');
            const themeModal = document.getElementById('themeModal');
            const closeThemeModalBtn = document.getElementById('closeThemeModal');

            const themes = {
                light: { primary: '#4361ee', bg: '#f3f4f9', header: '#ffffff', sidebar: '#ffffff', card: '#ffffff', text: '#1e293b', muted: '#64748b', border: '#e2e8f0', glow: 'rgba(67, 97, 238, 0.2)' },
                dark: { primary: '#6366f1', bg: '#0f172a', header: '#0f172a', sidebar: '#1e293b', card: '#1e293b', text: '#f1f5f9', muted: '#94a3b8', border: '#334155', glow: 'rgba(99,102,241,0.2)' },
                sunset: { primary: '#ea580c', bg: '#fff7ed', header: '#ffffff', sidebar: '#7c2d12', card: '#ffffff', text: '#431407', muted: '#9a6a52', border: '#fed7aa', glow: 'rgba(234, 88, 12, 0.2)' },
                ocean: { primary: '#0891b2', bg: '#ecfeff', header: '#ffffff', sidebar: '#164e63', card: '#ffffff', text: '#083344', muted: '#5b8a99', border: '#a5f3fc', glow: 'rgba(8, 145, 178, 0.2)' },
                midnight: { primary: '#6366f1', bg: '#0f172a', header: '#0f172a', sidebar: '#1e293b', card: '#1e293b', text: '#f1f5f9', muted: '#94a3b8', border: '#334155', glow: 'rgba(99,102,241,0.2)' },
                forest: { primary: '#15803d', bg: '#f0fdf4', header: '#ffffff', sidebar: '#14532d', card: '#ffffff', text: '#052e16', muted: '#4d7c62', border: '#bbf7d0', glow: 'rgba(21, 128, 61, 0.2)' },
                pink: { primary: '#ec4899', bg: '#fff5f7', header: '#ffffff', sidebar: '#be185d', card: '#ffffff', text: '#4a1034', muted: '#9f4b70', border: '#fbcfe8', glow: 'rgba(236, 72, 153, 0.2)' }
            };

            function applyTheme(key) {
                const selected = themes[key] || themes.light;
                const root = document.documentElement;
                root.style.setProperty('--primary', selected.primary);
                root.style.setProperty('--bg', selected.bg);
                root.style.setProperty('--header-bg', selected.header);
                root.style.setProperty('--sidebar-bg', selected.sidebar);
                root.style.setProperty('--card-bg', selected.card);
                root.style.setProperty('--text-main', selected.text);
                root.style.setProperty('--text-muted', selected.muted);
                root.style.setProperty('--border', selected.border);
                root.style.setProperty('--glow', selected.glow);
                document.body.setAttribute('data-theme', key);
            }

            if (themeBtn && themeModal) {
                themeBtn.addEventListener('click', () => themeModal.classList.add('active'));
            }
            if (closeThemeModalBtn && themeModal) {
                closeThemeModalBtn.addEventListener('click', () => themeModal.classList.remove('active'));
            }

            document.querySelectorAll('.theme-opt').forEach(opt => {
                opt.addEventListener('click', () => {
                    const key = opt.dataset.theme;
                    applyTheme(key);
                    localStorage.setItem('user-theme', key);
                    if (themeModal) themeModal.classList.remove('active');
                });
            });

            const savedTheme = localStorage.getItem('user-theme') || 'light';
            applyTheme(savedTheme);

            // Dynamic Greeting & Date
            const greetingElement = document.getElementById('greeting');
            const hour = new Date().getHours();
            const name = "<?= htmlspecialchars($studentName) ?>";
            let welcomeText = (hour < 12) ? "Good Morning" : (hour < 17) ? "Good Afternoon" : "Good Evening";
            if (greetingElement) greetingElement.innerText = `${welcomeText}, ${name}! 👋`;

            const dateElement = document.getElementById('date-now');
            if (dateElement) dateElement.innerText = new Date().toLocaleDateString(undefined, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        });

        // Help Modal Controls
        function openHelpModal() { document.getElementById('helpModal').classList.add('active'); }
        function closeHelpModal() { document.getElementById('helpModal').classList.remove('active'); }
    </script>
</body>

</html>
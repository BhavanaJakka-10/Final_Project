<?php
session_start();
include("db.php");

if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

$staffID   = $_SESSION['staff'];
$staffName = isset($_SESSION['staff_name']) ? $_SESSION['staff_name'] : $staffID;

// ── Auto-create lab_records if it doesn't exist ────────────────────────
$conn->query("CREATE TABLE IF NOT EXISTS `lab_records` (
    `record_id`     INT AUTO_INCREMENT PRIMARY KEY,
    `student_name`  VARCHAR(100)  DEFAULT NULL,
    `student_id`    INT           DEFAULT NULL,
    `language`      VARCHAR(50)   DEFAULT NULL,
    `program_title` VARCHAR(100)  DEFAULT NULL,
    `source_code`   LONGTEXT      DEFAULT NULL,
    `output`        TEXT          DEFAULT NULL,
    `submitted_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

// ── Auto-create coding_history if it doesn't exist ────────────────────
$conn->query("CREATE TABLE IF NOT EXISTS `coding_history` (
    `id`             INT AUTO_INCREMENT PRIMARY KEY,
    `student_id`     INT           DEFAULT 1,
    `language`       VARCHAR(50)   DEFAULT NULL,
    `code`           LONGTEXT      DEFAULT NULL,
    `program_input`  TEXT          DEFAULT NULL,
    `program_output` TEXT          DEFAULT NULL,
    `output`         TEXT          DEFAULT NULL,
    `created_at`     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Pending queries for badge
$pendingRes     = $conn->query("SELECT COUNT(*) as total FROM queries WHERE status='pending'");
$pendingQueries = ($pendingRes) ? $pendingRes->fetch_assoc()['total'] : 0;

// Student submissions (lab_records)
$submissionsRes   = $conn->query("SELECT COUNT(*) as total FROM lab_records WHERE student_name IS NOT NULL");
$totalSubmissions = ($submissionsRes) ? $submissionsRes->fetch_assoc()['total'] : 0;

// Recent 10 lab record submissions
$recentRecords = $conn->query(
    "SELECT student_name, language, program_title, output, submitted_at
     FROM lab_records
     WHERE student_name IS NOT NULL
     ORDER BY submitted_at DESC
     LIMIT 10"
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coding Lab | ZEALHUB Staff</title>
    <meta name="description" content="ZEALHUB Staff Coding Lab – Monitor student submissions and practice code yourself.">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="lab_custom.css">

    <style>
        /* ── CSS Variables (match staff dashboard) ──────────────────────── */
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
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
            transition: background 0.3s, color 0.3s, border-color 0.3s;
        }

        body {
            background: var(--bg);
            color: var(--text-main);
            overflow: hidden;
        }

        /* ── Header ─────────────────────────────────────────────────────── */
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

        .logo {
            font-size: 22px;
            font-weight: 800;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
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

        .header-right {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .icon-btn {
            background: var(--card-bg);
            color: var(--text-main);
            border: 1px solid var(--border);
            width: 40px;
            height: 40px;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            position: relative;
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

        /* ── Sidebar ─────────────────────────────────────────────────────── */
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

        /* ── Main ───────────────────────────────────────────────────────── */
        .main-content {
            margin-left: 80px;
            margin-top: 75px;
            padding: 28px;
            height: calc(100vh - 75px);
            overflow-y: auto;
        }

        .main-content.pushed {
            margin-left: 260px;
        }

        .main-content::-webkit-scrollbar {
            width: 6px;
        }

        .main-content::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 10px;
        }

        /* ── Tab System ──────────────────────────────────────────────────── */
        .tab-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 22px;
        }

        .tab-btn {
            background: var(--card-bg);
            border: 1px solid var(--border);
            color: var(--text-muted);
            border-radius: 12px;
            padding: 10px 22px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .tab-btn.active,
        .tab-btn:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* ── Page Banner ─────────────────────────────────────────────────── */
        .lab-header-banner {
            background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 50%, #06b6d4 100%);
            border-radius: 20px;
            color: #fff;
            padding: 24px 30px;
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.25);
            margin-bottom: 22px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .lab-header-banner::after {
            content: '';
            position: absolute;
            right: -50px;
            top: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            pointer-events: none;
        }

        .lab-header-banner h1 {
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .lab-header-banner p {
            font-size: 13px;
            opacity: 0.85;
        }

        .lang-badges {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .lang-badge {
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 20px;
            padding: 3px 12px;
            font-size: 11px;
            font-weight: 700;
        }

        /* ── Stat Cards ──────────────────────────────────────────────────── */
        .lab-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 22px;
        }

        .stat-card-custom {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
        }

        .stat-card-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }

        .stat-icon-wrapper {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        /* ── Submissions Table ───────────────────────────────────────────── */
        .submissions-panel {
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 24px;
        }

        .submissions-panel h3 {
            font-size: 18px;
            font-weight: 800;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-wrap {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        thead th {
            background: rgba(99, 102, 241, 0.07);
            padding: 12px 14px;
            text-align: left;
            font-weight: 700;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border);
        }

        tbody td {
            padding: 12px 14px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        tbody tr:hover {
            background: rgba(99, 102, 241, 0.04);
        }

        .lang-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            background: rgba(99, 102, 241, 0.12);
            color: var(--primary);
        }

        .output-preview {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: var(--text-muted);
            font-family: 'Fira Code', monospace;
            font-size: 12px;
        }

        /* ── IDE styles (same as student lab) ───────────────────────────── */
        .ide-container {
            background: #1e1e2e;
            border-radius: 18px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            overflow: hidden;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
            display: flex;
            flex-direction: column;
            height: calc(100vh - 370px);
            min-height: 480px;
        }

        .ide-toolbar {
            background: #181825;
            padding: 10px 18px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .ide-toolbar-left,
        .ide-toolbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .ide-select {
            background: #2a2a3c;
            color: #f1f5f9;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 10px;
            padding: 7px 14px;
            font-weight: 600;
            font-size: 13px;
            outline: none;
            cursor: pointer;
        }

        .ide-select:focus {
            border-color: var(--primary);
        }

        .btn-run-code {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            font-weight: 700;
            border: none;
            border-radius: 10px;
            padding: 8px 18px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
            transition: all 0.2s;
        }

        .btn-run-code:hover {
            transform: scale(1.03);
            box-shadow: 0 6px 18px rgba(16, 185, 129, 0.4);
        }

        .btn-run-code:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-ide-tool {
            background: rgba(255, 255, 255, 0.07);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-radius: 10px;
            padding: 7px 13px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }

        .btn-ide-tool:hover {
            background: rgba(255, 255, 255, 0.16);
            color: white;
        }

        .autosave-badge {
            font-size: 11px;
            color: #94a3b8;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.05);
            padding: 5px 11px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, 0.09);
        }

        .pulse-dot {
            width: 7px;
            height: 7px;
            background: #10b981;
            border-radius: 50%;
            display: inline-block;
            animation: pulseDot 2s infinite;
        }

        @keyframes pulseDot {
            0% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            }

            70% {
                transform: scale(1);
                box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
            }

            100% {
                transform: scale(0.95);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
            }
        }

        .ide-workspace {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        #monacoEditorContainer {
            flex: 1;
            height: 100%;
            min-height: 300px;
        }

        .ide-console-panel {
            width: 360px;
            background: #14141e;
            border-left: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .console-header {
            background: #1a1a27;
            padding: 10px 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            font-weight: 700;
            color: #cbd5e1;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .console-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 10px;
            gap: 10px;
            overflow-y: auto;
        }

        .console-input-area label {
            font-size: 11px;
            color: #94a3b8;
            font-weight: 600;
            margin-bottom: 5px;
            display: block;
        }

        .console-input-area textarea {
            width: 100%;
            background: #0f0f17;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 8px;
            color: #e2e8f0;
            font-family: 'Fira Code', monospace;
            font-size: 12px;
            padding: 8px;
            resize: vertical;
            outline: none;
            min-height: 60px;
        }

        .console-input-area textarea:focus {
            border-color: #6366f1;
        }

        /* ── Theme Modal ─────────────────────────────────────────────────── */
        .theme-modal {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.45);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 3000;
            padding: 20px;
        }

        .theme-modal.active {
            display: flex;
        }

        .theme-card {
            background: var(--card-bg);
            padding: 30px;
            border-radius: 24px;
            width: min(90%, 420px);
            border: 1px solid var(--border);
            text-align: center;
        }

        .theme-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 20px;
        }

        .theme-opt {
            padding: 15px;
            border-radius: 15px;
            border: 2px solid var(--border);
            cursor: pointer;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .theme-opt:hover {
            border-color: var(--primary);
            background: var(--bg);
        }

        /* ── History Modal ───────────────────────────────────────────────── */
        .hist-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.65);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 5000;
        }

        .hist-modal-overlay.active {
            display: flex;
        }

        .hist-modal {
            background: #1e293b;
            color: white;
            width: min(90%, 620px);
            border-radius: 18px;
            padding: 26px;
            max-height: 80vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
        }

        .hist-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            border-bottom: 1px solid #334155;
            padding-bottom: 12px;
        }

        .hist-modal-header h3 {
            margin: 0;
            color: #38bdf8;
            font-size: 18px;
        }

        .hist-close-btn {
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 22px;
            cursor: pointer;
        }

        .hist-close-btn:hover {
            color: white;
        }

        #historyListContainer {
            flex: 1;
            overflow-y: auto;
            padding-right: 4px;
        }

        .history-item-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .history-item-card:hover {
            background: rgba(99, 102, 241, 0.15);
            border-color: #6366f1;
            transform: translateX(4px);
        }

        @media (max-width: 992px) {
            .ide-workspace {
                flex-direction: column;
            }

            .ide-console-panel {
                width: 100%;
                height: 260px;
                border-left: none;
                border-top: 1px solid rgba(255, 255, 255, 0.08);
            }

            .lab-stats {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>

<body data-theme="light">

    <!-- ── HEADER ─────────────────────────────────────────────────────────── -->
    <header class="header">
        <div class="header-left">
            <button class="menu-btn" id="menuBtn"><i class="fa-solid fa-bars"></i></button>
            <a href="#" class="logo"><i class="fa-solid fa-graduation-cap"></i> ZEALHUB</a>
        </div>
        <div class="header-right">
            <a href="staff_queries.php" class="icon-btn">
                <i class="fa-solid fa-message"></i>
                <?php if ($pendingQueries > 0): ?>
                    <span class="badge"><?= $pendingQueries ?></span>
                <?php endif; ?>
            </a>
            <button class="icon-btn" id="themeBtn" type="button" aria-label="Choose theme">
                <i class="fa-solid fa-palette" id="themeIcon"></i>
            </button>
            <a href="staff_profile.php" style="display:flex;align-items:center;gap:12px;padding:6px 15px;border-radius:12px;border:1px solid var(--border);background:var(--card-bg);text-decoration:none;color:inherit;">
                <div style="text-align:right;">
                    <p style="font-size:11px;font-weight:800;"><?= htmlspecialchars($staffName) ?></p>
                    <p style="font-size:9px;color:var(--text-muted);">FACULTY</p>
                </div>
                <div style="width:32px;height:32px;background:var(--primary);color:white;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;">SF</div>
            </a>
        </div>
    </header>

    <!-- ── SIDEBAR ────────────────────────────────────────────────────────── -->
    <aside class="sidebar" id="sidebar">
        <a href="student_dashboard.php"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
        <a href="student_study_material.php"><i class="fa-solid fa-cloud-arrow-up"></i><span>study Materials</span></a>
        <a href="student_questionbank.php"><i class="fa-solid fa-file-circle-plus"></i><span>Question Bank</span></a>
        <a href="student_syllabus.php"><i class="fa-solid fa-scroll"></i><span>Syllabus</span></a>
        <a href="student_queries.php"><i class="fa-solid fa-clipboard-question"></i><span> Queries</span></a>

        <a href="student_lab.php" class="active"><i class="fa-solid fa-flask"></i><span>Coding Lab</span></a>
        <a href="student_library.php"><i class="fa-solid fa-book-open-reader"></i> <span>Library</span></a>
        <a href="student_logout.php"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Logout</span></a>
    </aside>

    <!-- ── MAIN CONTENT ───────────────────────────────────────────────────── -->
    <main class="main-content" id="mainContent">

        <!-- Banner -->
        <div class="lab-header-banner">
            <div>
                <h1><i class="fa-solid fa-flask" style="margin-right:10px;"></i>ZEALHUB Coding Lab</h1>
                <p>Practice coding or monitor student lab submissions from this panel.</p>
            </div>
            <div class="lang-badges">
                <span class="lang-badge">C</span><span class="lang-badge">C++</span>
                <span class="lang-badge">Java</span><span class="lang-badge">Python</span>
                <span class="lang-badge">PHP</span><span class="lang-badge">JS</span>
                <span class="lang-badge">SQL</span>
            </div>
        </div>

        <!-- Stats -->
        <div class="lab-stats">
            <div class="stat-card-custom">
                <div class="stat-icon-wrapper" style="background:rgba(99,102,241,0.12);color:#6366f1;">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <p style="font-size:11px;color:var(--text-muted);font-weight:600;">STUDENT SUBMISSIONS</p>
                    <h3 style="font-size:22px;font-weight:800;"><?= $totalSubmissions ?></h3>
                </div>
            </div>
            <div class="stat-card-custom">
                <div class="stat-icon-wrapper" style="background:rgba(16,185,129,0.12);color:#10b981;">
                    <i class="fa-solid fa-code"></i>
                </div>
                <div>
                    <p style="font-size:11px;color:var(--text-muted);font-weight:600;">LANGUAGES</p>
                    <h3 style="font-size:22px;font-weight:800;">7</h3>
                </div>
            </div>
            <div class="stat-card-custom">
                <div class="stat-icon-wrapper" style="background:rgba(245,158,11,0.12);color:#f59e0b;">
                    <i class="fa-solid fa-bolt-lightning"></i>
                </div>
                <div>
                    <p style="font-size:11px;color:var(--text-muted);font-weight:600;">LIVE EXECUTION</p>
                    <h3 style="font-size:22px;font-weight:800;">ON</h3>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tab-bar">
            <button class="tab-btn active" id="tabIde" onclick="showTab('ide')">
                <i class="fa-solid fa-code"></i> IDE Practice
            </button>
            <button class="tab-btn" id="tabSubmissions" onclick="showTab('submissions')">
                <i class="fa-solid fa-users"></i> Student Submissions (<?= $totalSubmissions ?>)
            </button>
        </div>

        <!-- ── TAB: IDE ─────────────────────────────────────────────────────── -->
        <div id="tabContentIde">
            <div class="ide-container">
                <div class="ide-toolbar">
                    <div class="ide-toolbar-left">
                        <select class="ide-select" id="languageSelect" aria-label="Select Language">
                            <option value="python">🐍 Python</option>
                            <option value="c">⚙️ C</option>
                            <option value="cpp">⚙️ C++</option>
                            <option value="java">☕ Java</option>
                            <option value="php">🐘 PHP</option>
                            <option value="javascript">🌐 JavaScript</option>
                            <option value="html">🎨 HTML / CSS</option>
                            <option value="sql">🗄️ SQL</option>
                        </select>
                        <button class="btn-run-code" id="runCodeBtn">
                            <i class="fa-solid fa-play"></i> Run Code
                        </button>
                        <button class="btn-ide-tool" id="saveCodeBtn">
                            <i class="fa-solid fa-floppy-disk"></i> Save
                        </button>
                        <button class="btn-ide-tool" id="historyModalBtn">
                            <i class="fa-solid fa-clock-rotate-left"></i> History
                        </button>
                    </div>
                    <div class="ide-toolbar-right">
                        <span class="autosave-badge" id="saveStatusBadge">
                            <span class="pulse-dot"></span> Auto-save active
                        </span>
                    </div>
                </div>
                <div class="ide-workspace">
                    <div id="monacoEditorContainer"></div>
                    <div class="ide-console-panel">
                        <div class="console-header">
                            <span><i class="fa-solid fa-terminal" style="margin-right:6px;color:#38bdf8;"></i>Console</span>
                            <button class="btn-ide-tool" id="clearConsoleBtn" style="padding:3px 10px;font-size:11px;">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </div>
                        <div class="console-body">
                            <div class="console-input-area">
                                <label><i class="fa-solid fa-keyboard" style="margin-right:5px;"></i>Program Input (stdin)</label>
                                <textarea id="programInput" placeholder="Enter input for your program here..."></textarea>
                            </div>
                            <div>
                                <label style="font-size:11px;color:#94a3b8;font-weight:600;display:block;margin-bottom:5px;">
                                    <i class="fa-solid fa-square-terminal" style="margin-right:5px;color:#38bdf8;"></i>Output
                                </label>
                                <pre id="consoleOutput" style="flex:1;background:#09090e;border:1px solid rgba(255,255,255,0.08);border-radius:8px;color:#38bdf8;font-family:'Fira Code',monospace;font-size:12.5px;padding:10px;white-space:pre-wrap;word-break:break-word;overflow-y:auto;min-height:200px;">// Output will appear here after running code...</pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── TAB: Submissions ────────────────────────────────────────────── -->
        <div id="tabContentSubmissions" style="display:none;">
            <div class="submissions-panel">
                <h3><i class="fa-solid fa-list-check" style="color:var(--primary);"></i> Recent Student Lab Submissions</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Language</th>
                                <th>Program</th>
                                <th>Output Preview</th>
                                <th>Submitted At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentRecords && $recentRecords->num_rows > 0): $i = 1; ?>
                                <?php while ($rec = $recentRecords->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><strong><?= htmlspecialchars($rec['student_name'] ?? '—') ?></strong></td>
                                        <td><span class="lang-pill"><?= strtoupper(htmlspecialchars($rec['language'] ?? '—')) ?></span></td>
                                        <td><?= htmlspecialchars($rec['program_title'] ?? '—') ?></td>
                                        <td class="output-preview"><?= htmlspecialchars(substr($rec['output'] ?? '', 0, 60)) ?></td>
                                        <td style="font-size:12px;color:var(--text-muted);"><?= date('d M Y, h:i A', strtotime($rec['submitted_at'])) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align:center;padding:30px;color:var(--text-muted);">
                                        <i class="fa-solid fa-inbox fa-2x" style="margin-bottom:10px;display:block;"></i>
                                        No student submissions yet.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <!-- ── HISTORY MODAL ──────────────────────────────────────────────────── -->
    <div class="hist-modal-overlay" id="histModalOverlay">
        <div class="hist-modal">
            <div class="hist-modal-header">
                <h3><i class="fa-solid fa-clock-rotate-left" style="margin-right:8px;"></i>My Coding History</h3>
                <button class="hist-close-btn" id="histCloseBtn">&#x2715;</button>
            </div>
            <div id="historyListContainer">
                <p style="text-align:center;color:#94a3b8;padding:20px;">Loading history...</p>
            </div>
        </div>
    </div>

    <!-- ── THEME MODAL ─────────────────────────────────────────────────────── -->
    <div id="themeModal" class="theme-modal">
        <div class="theme-card">
            <h3>Choose a Theme</h3>
            <div class="theme-grid">
                <div class="theme-opt" data-theme="light"><span style="width:15px;height:15px;background:#4361ee;border-radius:50%;"></span> Light</div>
                <div class="theme-opt" data-theme="dark"><span style="width:15px;height:15px;background:#0f172a;border-radius:50%;"></span> Dark</div>
                <div class="theme-opt" data-theme="sunset"><span style="width:15px;height:15px;background:#ea580c;border-radius:50%;"></span> Sunset</div>
                <div class="theme-opt" data-theme="ocean"><span style="width:15px;height:15px;background:#0891b2;border-radius:50%;"></span> Ocean</div>
                <div class="theme-opt" data-theme="midnight"><span style="width:15px;height:15px;background:#1e293b;border-radius:50%;"></span> Midnight</div>
                <div class="theme-opt" data-theme="forest"><span style="width:15px;height:15px;background:#15803d;border-radius:50%;"></span> Forest</div>
                <div class="theme-opt" data-theme="pink"><span style="width:15px;height:15px;background:#ec4899;border-radius:50%;"></span> Light Pink</div>
            </div>
            <button type="button" id="closeThemeModal" style="margin-top:20px;width:100%;padding:10px;border:none;background:var(--primary);color:white;border-radius:10px;cursor:pointer;font-weight:700;">Close</button>
        </div>
    </div>

    <!-- Monaco Editor -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/monaco-editor/0.45.0/min/vs/loader.min.js"></script>
    <script src="lab_ide.js"></script>

    <script>
        // ── Tab switching ───────────────────────────────────────────────────────
        function showTab(name) {
            document.getElementById('tabContentIde').style.display = name === 'ide' ? 'block' : 'none';
            document.getElementById('tabContentSubmissions').style.display = name === 'submissions' ? 'block' : 'none';
            document.getElementById('tabIde').classList.toggle('active', name === 'ide');
            document.getElementById('tabSubmissions').classList.toggle('active', name === 'submissions');
        }

        // ── Sidebar toggle ──────────────────────────────────────────────────────
        const menuBtn = document.getElementById('menuBtn');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        if (menuBtn && sidebar) {
            menuBtn.addEventListener('click', () => {
                sidebar.classList.toggle('expanded');
                if (mainContent) mainContent.classList.toggle('pushed');
            });
        }

        // ── Theme system ────────────────────────────────────────────────────────
        const themeBtn = document.getElementById('themeBtn');
        const themeModal = document.getElementById('themeModal');
        const closeThemeModal = document.getElementById('closeThemeModal');

        const themes = {
            light: {
                primary: '#4361ee',
                bg: '#f3f4f9',
                header: '#ffffff',
                sidebar: '#ffffff',
                card: '#ffffff',
                text: '#1e293b',
                muted: '#64748b',
                border: '#e2e8f0',
                glow: 'rgba(67,97,238,0.2)'
            },
            dark: {
                primary: '#6366f1',
                bg: '#0f172a',
                header: '#0f172a',
                sidebar: '#1e293b',
                card: '#1e293b',
                text: '#f1f5f9',
                muted: '#94a3b8',
                border: '#334155',
                glow: 'rgba(99,102,241,0.2)'
            },
            sunset: {
                primary: '#ea580c',
                bg: '#fff7ed',
                header: '#ffffff',
                sidebar: '#7c2d12',
                card: '#ffffff',
                text: '#431407',
                muted: '#9a6a52',
                border: '#fed7aa',
                glow: 'rgba(234,88,12,0.2)'
            },
            ocean: {
                primary: '#0891b2',
                bg: '#ecfeff',
                header: '#ffffff',
                sidebar: '#164e63',
                card: '#ffffff',
                text: '#083344',
                muted: '#5b8a99',
                border: '#a5f3fc',
                glow: 'rgba(8,145,178,0.2)'
            },
            midnight: {
                primary: '#6366f1',
                bg: '#0f172a',
                header: '#0f172a',
                sidebar: '#1e293b',
                card: '#1e293b',
                text: '#f1f5f9',
                muted: '#94a3b8',
                border: '#334155',
                glow: 'rgba(99,102,241,0.2)'
            },
            forest: {
                primary: '#15803d',
                bg: '#f0fdf4',
                header: '#ffffff',
                sidebar: '#14532d',
                card: '#ffffff',
                text: '#052e16',
                muted: '#4d7c62',
                border: '#bbf7d0',
                glow: 'rgba(21,128,61,0.2)'
            },
            pink: {
                primary: '#ec4899',
                bg: '#fff5f7',
                header: '#ffffff',
                sidebar: '#be185d',
                card: '#ffffff',
                text: '#4a1034',
                muted: '#9f4b70',
                border: '#fbcfe8',
                glow: 'rgba(236,72,153,0.2)'
            }
        };

        function applyTheme(key) {
            const t = themes[key] || themes.light;
            const r = document.documentElement;
            r.style.setProperty('--primary', t.primary);
            r.style.setProperty('--bg', t.bg);
            r.style.setProperty('--header-bg', t.header);
            r.style.setProperty('--sidebar-bg', t.sidebar);
            r.style.setProperty('--card-bg', t.card);
            r.style.setProperty('--text-main', t.text);
            r.style.setProperty('--text-muted', t.muted);
            r.style.setProperty('--border', t.border);
            r.style.setProperty('--glow', t.glow);
            document.body.setAttribute('data-theme', key);
        }

        function toggleThemeModal(force) {
            if (!themeModal) return;
            themeModal.classList.toggle('active', force ?? !themeModal.classList.contains('active'));
        }
        if (themeBtn) themeBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleThemeModal();
        });
        if (closeThemeModal) closeThemeModal.addEventListener('click', () => toggleThemeModal(false));
        document.querySelectorAll('.theme-opt').forEach(opt => {
            opt.addEventListener('click', () => {
                applyTheme(opt.dataset.theme);
                localStorage.setItem('user-theme', opt.dataset.theme);
                toggleThemeModal(false);
            });
        });
        applyTheme(localStorage.getItem('user-theme') || 'light');

        // ── History Modal ───────────────────────────────────────────────────────
        const histModalOverlay = document.getElementById('histModalOverlay');
        const histCloseBtn = document.getElementById('histCloseBtn');
        if (histCloseBtn) histCloseBtn.addEventListener('click', () => histModalOverlay.classList.remove('active'));
        histModalOverlay?.addEventListener('click', (e) => {
            if (e.target === histModalOverlay) histModalOverlay.classList.remove('active');
        });

        function openCodingHistoryModal() {
            const listContainer = document.getElementById('historyListContainer');
            if (!listContainer) return;
            listContainer.innerHTML = '<p style="text-align:center;color:#94a3b8;padding:20px;"><i class="fa-solid fa-spinner fa-spin fa-2x"></i><br>Loading...</p>';
            histModalOverlay.classList.add('active');

            fetch('history.php?action=list')
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.data.length > 0) {
                        let html = '';
                        data.data.forEach(item => {
                            html += `<div class="history-item-card" onclick="loadHistoryItem(${item.id})">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                            <span style="background:#6366f1;color:white;padding:2px 10px;border-radius:20px;font-size:11px;font-weight:700;">${item.language}</span>
                            <small style="color:#94a3b8;font-size:11px;"><i class="fa-regular fa-clock" style="margin-right:4px;"></i>${item.date}</small>
                        </div>
                        <code style="color:#38bdf8;font-size:12px;">${escapeHtml(item.snippet)}</code>
                    </div>`;
                        });
                        listContainer.innerHTML = html;
                    } else {
                        listContainer.innerHTML = '<div style="text-align:center;padding:30px;color:#94a3b8;"><i class="fa-solid fa-box-open fa-2x" style="margin-bottom:10px;display:block;"></i>No history found.</div>';
                    }
                })
                .catch(() => {
                    listContainer.innerHTML = '<p style="color:#ef4444;text-align:center;padding:20px;">Failed to load history.</p>';
                });
        }

        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        // Greeting
        const hour = new Date().getHours();
        const greet = hour < 12 ? "Good Morning" : hour < 17 ? "Good Afternoon" : "Good Evening";
    </script>
</body>

</html>
<?php
session_start();
include("db.php");

// Security Check
if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

$staffID = $_SESSION['staff'];
$staffName = isset($_SESSION['staff_name']) ? $_SESSION['staff_name'] : $staffID;

// Direct PHP Reply Processing
$replySuccessMsg = "";
$replyErrorMsg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_reply'])) {
    $query_id = isset($_POST['query_id']) ? intval($_POST['query_id']) : 0;
    $reply_text = isset($_POST['reply_message']) ? mysqli_real_escape_string($conn, trim($_POST['reply_message'])) : '';
    $staff_id_escaped = mysqli_real_escape_string($conn, $staffID);

    if ($query_id > 0 && !empty($reply_text)) {
        // 1. Insert into query_replies
        $insertSql = "INSERT INTO query_replies (query_id, staff_id, reply, replied_at) 
                      VALUES ($query_id, '$staff_id_escaped', '$reply_text', NOW())";
        
        if ($conn->query($insertSql)) {
            // 2. Update status in queries table to answered
            $conn->query("UPDATE queries SET status = 'answered' WHERE id = $query_id");
            
            // Redirect to prevent duplicate submission on page refresh
            header("Location: staff_queries.php?status=success");
            exit();
        } else {
            $replyErrorMsg = "Failed to save reply: " . $conn->error;
        }
    } else {
        $replyErrorMsg = "Please enter a valid response before submitting.";
    }
}

// Fetch queries with LEFT JOIN
$sql = "SELECT q.*, 
        COALESCE(s.name, q.student_id) AS student_name, 
        COALESCE(s.email, 'No email') AS student_email 
        FROM queries q
        LEFT JOIN student s ON q.student_id = s.id
        ORDER BY q.created_at DESC";

$result = $conn->query($sql);

$queriesList = [];
$pendingCount = 0;

if ($result) {
    while ($row = $result->fetch_assoc()) {
        if (strtolower($row['status']) == 'pending') $pendingCount++;
        $qId = (int)$row['id'];
        $row['replies'] = [];
        
        $repliesRes = $conn->query("SELECT qr.*, COALESCE(sp.name, qr.staff_id) AS staff_name 
                                    FROM query_replies qr 
                                    LEFT JOIN staff_profile sp ON (qr.staff_id = sp.staff_id OR qr.staff_id = sp.id)
                                    WHERE qr.query_id = $qId 
                                    ORDER BY qr.replied_at ASC");
        if ($repliesRes) {
            while ($replyRow = $repliesRes->fetch_assoc()) {
                $row['replies'][] = $replyRow;
            }
        }
        $queriesList[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Queries | ZEALHUB</title>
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
            overflow: hidden;
        }

        /* --- HEADER (Identical to Dashboard) --- */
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

        /* --- SIDEBAR (Identical to Dashboard) --- */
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

        .card {
            background: var(--card-bg);
            border-radius: 24px;
            padding: 25px;
            border: 1px solid var(--border);
            margin-bottom: 25px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        }

        .filter-grid {
            display: flex;
            gap: 20px;
            align-items: center;
            margin-bottom: 20px;
        }

        .filter-select {
            padding: 10px 15px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: var(--input-bg);
            color: var(--text-main);
            outline: none;
            cursor: pointer;
            font-size: 13px;
        }

        .query-card {
            border: 1px solid var(--border);
            background: var(--input-bg);
            border-radius: 18px;
            padding: 20px;
            margin-bottom: 15px;
            position: relative;
        }

        .query-card:hover {
            border-color: var(--primary);
            box-shadow: 0 5px 15px var(--glow);
        }

        .status-badge {
            font-size: 10px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
        }

        .status-pending {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .status-answered {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .category-tag {
            font-size: 10px;
            font-weight: 700;
            color: var(--primary);
            background: rgba(99, 102, 241, 0.1);
            padding: 3px 8px;
            border-radius: 6px;
        }

        .btn-reply {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--card-bg);
            width: 90%;
            max-width: 600px;
            padding: 30px;
            border-radius: 24px;
            border: 1px solid var(--border);
            max-height: 85vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .reply-textarea {
            width: 100%;
            min-height: 120px;
            padding: 15px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: var(--input-bg);
            color: var(--text-main);
            resize: vertical;
            outline: none;
            margin-bottom: 15px;
        }

        .main-content::-webkit-scrollbar { width: 6px; }
        .main-content::-webkit-scrollbar-thumb { background: var(--border); border-radius: 10px; }

        /* Theme Modal (Identical to Dashboard) */
        .theme-modal {
            position: fixed; inset: 0; background: rgba(0,0,0,0.45); display: none;
            align-items: center; justify-content: center; z-index: 3000; padding: 20px;
        }
        .theme-modal.active { display: flex; }
        .theme-card {
            background: var(--card-bg); padding: 30px; border-radius: 24px; width: min(90%, 420px);
            border: 1px solid var(--border); text-align: center;
        }
        .theme-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; }
        .theme-opt {
            padding: 15px; border-radius: 15px; border: 2px solid var(--border); cursor: pointer; font-weight: 700;
            display: flex; align-items: center; gap: 10px;
        }
        .theme-opt:hover { border-color: var(--primary); background: var(--bg); }
    </style>
</head>

<body data-theme="light">

    <!-- HEADER (Connected with Dashboard) -->
    <header class="header">
        <div class="header-left">
            <button class="menu-btn" id="menuBtn"><i class="fa-solid fa-bars"></i></button>
            <a href="staff_dashboard.php" class="logo"><i class="fa-solid fa-graduation-cap"></i> ZEALHUB</a>
        </div>
        <div class="header-right">
            <a href="staff_queries.php" class="icon-btn" title="Student Queries">
                <i class="fa-solid fa-message"></i>
                <?php if ($pendingCount > 0): ?>
                    <span class="badge" id="queryBadge"><?= $pendingCount ?></span>
                <?php endif; ?>
            </a>

            <button class="icon-btn" id="themeBtn" type="button" aria-label="Choose theme" title="Change Theme"><i class="fa-solid fa-moon" id="themeIcon"></i></button>

            <a href="staff_profile.php" style="display: flex; align-items: center; gap: 12px; padding: 6px 15px; border-radius: 12px; border: 1px solid var(--border); background: var(--card-bg); text-decoration: none; color: inherit;">
                <div style="text-align: right;">
                    <p style="font-size: 11px; font-weight: 800;"><?= htmlspecialchars($staffName) ?></p>
                    <p style="font-size: 9px; color: var(--text-muted);">FACULTY</p>
                </div>
                <div style="width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px;">SF</div>
            </a>
        </div>
    </header>

    <!-- SIDEBAR (Identical Connected Links) -->
    <aside class="sidebar" id="sidebar">
        <a href="staff_dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
        <a href="staff_studymaterial.php"><i class="fa-solid fa-cloud-arrow-up"></i> <span>Upload Materials</span></a>
        <a href="staff_questionbank.php"><i class="fa-solid fa-file-circle-plus"></i> <span>Question Bank</span></a>
        <a href="staff_syllabus.php"><i class="fa-solid fa-scroll"></i> <span>Syllabus</span></a>
        <a href="staff_queries.php" class="active"><i class="fa-solid fa-clipboard-question"></i> <span>Student Queries</span></a>
        <a href="staff_alert.php"><i class="fa-solid fa-bell"></i> <span>Announcements</span></a>
        <a href="staff_lab.php"><i class="fa-solid fa-flask"></i> <span>Coding Lab</span></a>
        <a href="staff_library.php"><i class="fa-solid fa-book-open-reader"></i> <span>Library</span></a>
        <a href="staff_logout.php" class="btn-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i><span>Logout</span></a>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content" id="mainContent">
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; font-weight: 800;">Student Queries</h1>
            <p style="color: var(--text-muted);">Resolve student doubts and academic inquiries in real-time.</p>
        </div>

        <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
            <div style="padding: 12px 20px; background: rgba(16, 185, 129, 0.15); color: var(--success); border: 1px solid var(--success); border-radius: 12px; margin-bottom: 20px;">
                <i class="fa-solid fa-circle-check"></i> Reply submitted successfully!
            </div>
        <?php endif; ?>

        <?php if (!empty($replyErrorMsg)): ?>
            <div style="padding: 12px 20px; background: rgba(239, 68, 68, 0.15); color: var(--danger); border: 1px solid var(--danger); border-radius: 12px; margin-bottom: 20px;">
                <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($replyErrorMsg) ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="filter-grid">
                <div style="display:flex; align-items:center; gap:10px;">
                    <i class="fa-solid fa-filter" style="color:var(--primary)"></i>
                    <select id="categoryFilter" class="filter-select" onchange="applyFilters()">
                        <option value="all">All Categories</option>
                        <option value="questionbank">Question Bank</option>
                        <option value="syllabus">Syllabus</option>
                        <option value="timetable">Timetable</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <select id="statusFilter" class="filter-select" onchange="applyFilters()">
                    <option value="all">All Statuses</option>
                    <option value="pending">Pending</option>
                    <option value="answered">Answered</option>
                </select>
            </div>

            <div id="queriesContainer">
                <?php if (!empty($queriesList)): foreach ($queriesList as $q): ?>
                        <div class="query-card" data-category="<?= strtolower($q['category']) ?>" data-status="<?= strtolower($q['status']) ?>">
                            <div style="display:flex; justify-content:space-between; margin-bottom:12px;">
                                <span class="category-tag"><?= strtoupper(htmlspecialchars($q['category'])) ?></span>
                                <span class="status-badge status-<?= strtolower(htmlspecialchars($q['status'])) ?>"><?= htmlspecialchars($q['status']) ?></span>
                            </div>
                            <h4 style="margin-bottom:5px; color:var(--text-main);"><?= htmlspecialchars($q['subject']) ?></h4>
                            <p style="font-size:13px; color:var(--text-muted); margin-bottom:15px;"><?= nl2br(htmlspecialchars($q['message'])) ?></p>
                            
                            <?php if (!empty($q['replies'])): ?>
                                <div style="margin-bottom: 15px; padding: 12px; background: rgba(255,255,255,0.03); border-radius: 10px; border-left: 3px solid var(--primary);">
                                    <strong style="font-size: 12px; color: var(--primary);">Replies:</strong>
                                    <?php foreach ($q['replies'] as $rep): ?>
                                        <p style="font-size: 12px; margin-top: 5px; color: var(--text-main);">
                                            <strong><?= htmlspecialchars($rep['staff_name']) ?>:</strong> <?= htmlspecialchars($rep['reply']) ?>
                                        </p>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div style="display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border); padding-top:15px;">
                                <div style="font-size:11px; color:var(--text-muted);">
                                    <strong><?= htmlspecialchars($q['student_name']) ?></strong> • <?= date('M d, H:i', strtotime($q['created_at'])) ?>
                                </div>
                                <button class="btn-reply" onclick='openReplyModal(<?= htmlspecialchars(json_encode($q), ENT_QUOTES, "UTF-8") ?>)'>
                                    <i class="fa-solid fa-reply"></i> Resolve
                                </button>
                            </div>
                        </div>
                    <?php endforeach;
                else: ?>
                    <p style="text-align:center; padding:40px; color:var(--text-muted);">No queries found.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Reply Modal -->
    <div class="modal" id="replyModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalSubject">Reply to Query</h3>
                <button type="button" onclick="closeReplyModal()" style="background:none; border:none; font-size:20px; color:var(--text-muted); cursor:pointer;">&times;</button>
            </div>
            <div style="margin-bottom:20px; padding:15px; background:var(--input-bg); border-radius:12px; border-left:4px solid var(--primary);">
                <p id="modalMessage" style="font-size:14px; color:var(--text-main);"></p>
            </div>
            
            <!-- Direct Form Action -->
            <form id="replyForm" action="staff_queries.php" method="POST">
                <input type="hidden" name="submit_reply" value="1">
                <input type="hidden" name="query_id" id="modalQueryId">
                <textarea name="reply_message" id="replyMessage" class="reply-textarea" placeholder="Type your response here..." required></textarea>
                <button type="submit" class="btn-reply" style="width:100%; justify-content:center;">Send Reply</button>
            </form>
        </div>
    </div>

    <!-- THEME MODAL (Identical to Dashboard) -->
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
            <button type="button" id="closeThemeModal" style="margin-top:20px; width:100%; padding:10px; border:none; background:var(--primary); color:white; border-radius:10px; cursor:pointer; font-weight:700;">Close</button>
        </div>
    </div>

    <script>
        // Sidebar Toggle
        const menuBtn = document.getElementById('menuBtn');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        menuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('expanded');
            mainContent.classList.toggle('pushed');
        });

        // Theme Switcher & Storage Persistence (Identical to Dashboard)
        const themeBtn = document.getElementById('themeBtn');
        const themeIcon = document.getElementById('themeIcon');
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
            const selected = themes[key] || themes.sunset;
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
            if (themeIcon) themeIcon.className = 'fa-solid fa-palette';
        }

        function toggleThemeModal(force) {
            if (!themeModal) return;
            themeModal.classList.toggle('active', force ?? !themeModal.classList.contains('active'));
        }

        function changeTheme(key) {
            applyTheme(key);
            localStorage.setItem('user-theme', key);
            toggleThemeModal(false);
        }

        if (themeBtn) {
            themeBtn.addEventListener('click', () => toggleThemeModal());
        }
        if (closeThemeModalBtn) {
            closeThemeModalBtn.addEventListener('click', () => toggleThemeModal(false));
        }
        document.querySelectorAll('.theme-opt').forEach(opt => {
            opt.addEventListener('click', () => changeTheme(opt.dataset.theme));
        });
        window.addEventListener('storage', (event) => {
            if (event.key === 'user-theme' && event.newValue) {
                applyTheme(event.newValue);
            }
        });

        // Load Saved Theme
        const savedTheme = localStorage.getItem('user-theme') || 'light';
        applyTheme(savedTheme);

        // Filter Queries
        function applyFilters() {
            const cat = document.getElementById('categoryFilter').value.toLowerCase();
            const status = document.getElementById('statusFilter').value.toLowerCase();
            document.querySelectorAll('.query-card').forEach(card => {
                const cCat = card.dataset.category;
                const cStatus = card.dataset.status;
                const matchesCat = (cat === 'all' || cCat === cat);
                const matchesStatus = (status === 'all' || cStatus === status);
                card.style.display = (matchesCat && matchesStatus) ? 'block' : 'none';
            });
        }

        function openReplyModal(q) {
            document.getElementById('modalQueryId').value = q.id;
            document.getElementById('modalSubject').innerText = 'Reply: ' + (q.subject || 'Student Query');
            document.getElementById('modalMessage').innerText = q.message;
            document.getElementById('replyModal').style.display = 'flex';
        }

        function closeReplyModal() {
            document.getElementById('replyModal').style.display = 'none';
            document.getElementById('replyMessage').value = '';
        }
    </script>
</body>

</html>
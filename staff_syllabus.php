<?php
session_start();

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

include("db.php");

// Security Check: Only logged-in staff can access
if (!isset($_SESSION['staff'])) {
    header("Location: staff_login.php");
    exit();
}

$staffID = $_SESSION['staff'];
$staffDisplayName = isset($_SESSION['staff_name']) ? $_SESSION['staff_name'] : $staffID;

// Fetch Pending Queries for the Header Badge (Matching Dashboard)
$pendingQueries = ($res = $conn->query("SELECT COUNT(*) as total FROM queries WHERE status='pending'")) ? $res->fetch_assoc()['total'] : 0;

// --- SYLLABUS LOGIC START ---
// Auto-patch schema
$tableExists = $conn->query("SHOW TABLES LIKE 'syllabus'");
if ($tableExists && $tableExists->num_rows > 0) {
    $checkSyllabusCols = $conn->query("SHOW COLUMNS FROM `syllabus` LIKE 'subject'");
    if ($checkSyllabusCols && $checkSyllabusCols->num_rows == 0) {
        $conn->query("DROP TABLE IF EXISTS `syllabus`");
    }
}

$conn->query("CREATE TABLE IF NOT EXISTS `syllabus` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `staff_id` VARCHAR(50) NOT NULL,
  `staff_name` VARCHAR(150) NOT NULL,
  `subject` VARCHAR(100) NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `upload_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

// Fetch staff details (Name & Subject)
$staff_name = $staffDisplayName;
$subject = 'Java Programming'; // default fallback

$stmt = $conn->prepare("SELECT name, subject FROM staff_profile WHERE staff_id = ?");
$stmt->bind_param("s", $staffID);
$stmt->execute();
$res = $stmt->get_result();
if ($row = $res->fetch_assoc()) {
    $staff_name = $row['name'];
    if (!empty($row['subject'])) {
        $subject = $row['subject'];
    }
}

$success = "";
$error = "";

// Handle Upload Submission
if (isset($_POST['upload'])) {
    if (isset($_FILES['syllabus_file']) && $_FILES['syllabus_file']['error'] == 0) {
        $filename = $_FILES['syllabus_file']['name'];
        $temp = $_FILES['syllabus_file']['tmp_name'];
        $file_size = $_FILES['syllabus_file']['size'];

        $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowed_exts = ['pdf', 'doc', 'docx', 'ppt', 'pptx'];
        $max_size = 20 * 1024 * 1024; // 20 MB

        if (!in_array($file_ext, $allowed_exts)) {
            $error = "Invalid file type. Only PDF, DOC, DOCX, PPT, and PPTX allowed.";
        } elseif ($file_size > $max_size) {
            $error = "File size exceeds the 20 MB limit.";
        } else {
            $upload_dir = "uploads/syllabus/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            $newname = time() . "_" . preg_replace("/[^a-zA-Z0-9\._-]/", "_", $filename);
            $target_file = $upload_dir . $newname;

            if (move_uploaded_file($temp, $target_file)) {
                $check_stmt = $conn->prepare("SELECT id, file_path FROM syllabus WHERE subject = ?");
                $check_stmt->bind_param("s", $subject);
                $check_stmt->execute();
                $check_res = $check_stmt->get_result();

                if ($check_res->num_rows > 0) {
                    $existing = $check_res->fetch_assoc();
                    if (file_exists($existing['file_path'])) @unlink($existing['file_path']);

                    $update_stmt = $conn->prepare("UPDATE syllabus SET staff_id = ?, staff_name = ?, file_name = ?, file_path = ?, upload_date = CURRENT_TIMESTAMP WHERE id = ?");
                    $update_stmt->bind_param("ssssi", $staffID, $staff_name, $newname, $target_file, $existing['id']);
                    $update_stmt->execute();
                } else {
                    $insert_stmt = $conn->prepare("INSERT INTO syllabus (staff_id, staff_name, subject, file_name, file_path) VALUES (?, ?, ?, ?, ?)");
                    $insert_stmt->bind_param("sssss", $staffID, $staff_name, $subject, $newname, $target_file);
                    $insert_stmt->execute();
                }
                $success = "Syllabus uploaded successfully!";
            } else {
                $error = "Failed to move uploaded file.";
            }
        }
    }
}

// Fetch stats
$total_uploaded_res = $conn->query("SELECT COUNT(*) as total FROM syllabus");
$total_uploaded = ($total_uploaded_res) ? $total_uploaded_res->fetch_assoc()['total'] : 0;

$current_syllabus_res = $conn->prepare("SELECT * FROM syllabus WHERE subject = ?");
$current_syllabus_res->bind_param("s", $subject);
$current_syllabus_res->execute();
$current_syllabus = $current_syllabus_res->get_result()->fetch_assoc();
// --- SYLLABUS LOGIC END ---
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Syllabus Management | ZEALHUB</title>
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
            padding: 30px;
            border: 1px solid var(--border);
            margin-bottom: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.03);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 20px;
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .icon-box {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 13px;
            color: var(--text-muted);
        }

        .form-control-static {
            width: 100%;
            padding: 12px;
            border-radius: 12px;
            background: var(--input-bg);
            border: 1px solid var(--border);
            font-weight: 700;
            color: var(--primary);
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: var(--input-bg);
            color: var(--text-main);
            outline: none;
        }

        .btn-upload {
            background: var(--primary);
            color: white;
            padding: 14px 25px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }

        .btn-upload:hover {
            box-shadow: 0 0 15px var(--glow);
            transform: translateY(-2px);
        }

        .current-syllabus-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px;
            background: var(--input-bg);
            border-radius: 15px;
            border: 1px dashed var(--primary);
            margin-top: 20px;
        }

        .alert {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .main-content::-webkit-scrollbar {
            width: 6px;
        }

        .main-content::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 10px;
        }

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
    </style>
</head>

<body data-theme="light">

    <header class="header">
        <div class="header-left">
            <button class="menu-btn" id="menuBtn"><i class="fa-solid fa-bars"></i></button>
            <a href="staff_dashboard.php" class="logo"><i class="fa-solid fa-graduation-cap"></i> ZEALHUB</a>
        </div>
        <div class="header-right">
            <a href="staff_queries.php" class="icon-btn">
                <i class="fa-solid fa-message"></i>
                <?php if ($pendingQueries > 0): ?><span class="badge"><?= $pendingQueries ?></span><?php endif; ?>
            </a>
            <button class="icon-btn" id="themeBtn" type="button" aria-label="Choose theme"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
            <a href="staff_profile.php" style="display: flex; align-items: center; gap: 12px; padding: 6px 15px; border-radius: 12px; border: 1px solid var(--border); background: var(--card-bg); text-decoration: none; color: inherit;">
                <div style="text-align: right;">
                    <p style="font-size: 11px; font-weight: 800;"><?= htmlspecialchars($staffDisplayName) ?></p>
                    <p style="font-size: 9px; color: var(--text-muted);">FACULTY</p>
                </div>
                <div style="width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px;">SF</div>
            </a>
        </div>
    </header>

    <aside class="sidebar" id="sidebar">
        <a href="staff_dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
        <a href="staff_studymaterial.php"><i class="fa-solid fa-cloud-arrow-up"></i> <span>Upload Materials</span></a>
        <a href="staff_questionbank.php"><i class="fa-solid fa-file-circle-plus"></i> <span>Question Bank</span></a>
        <a href="staff_syllabus.php" class="active"><i class="fa-solid fa-scroll"></i> <span>Syllabus</span></a>
        <a href="staff_queries.php"><i class="fa-solid fa-clipboard-question"></i> <span>Student Queries</span></a>
        <a href="staff_alert.php"><i class="fa-solid fa-bell"></i> <span>Announcements</span></a>
        <a href="staff_lab.php"><i class="fa-solid fa-flask"></i> <span>Coding Lab</span></a>
        <a href="staff_library.php"><i class="fa-solid fa-book-open-reader"></i> <span>Library</span></a>
          <a href="staff_logout.php" class="btn-logout">
            <i class="fa-solid fa-arrow-right-from-bracket"></i><span>Logout</span> </a>
    </aside>

    <main class="main-content" id="mainContent">
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; font-weight: 800;">Syllabus Management</h1>
            <p style="color: var(--text-muted);">Review and update your subject curriculum files.</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fa-solid fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon-box" style="background: rgba(99, 102, 241, 0.1); color: var(--primary);"><i class="fa-solid fa-file-pdf"></i></div>
                <div>
                    <p style="font-size: 11px; color: var(--text-muted);">TOTAL SYLLABUS UPLOADED</p>
                    <h2 style="font-size: 24px;"><?= $total_uploaded ?></h2>
                </div>
            </div>
        </div>

        <div class="card">
            <h3 style="margin-bottom: 25px;"><i class="fa-solid fa-upload" style="color:var(--primary)"></i> Upload Subject Syllabus</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Faculty Name</label>
                        <div class="form-control-static"><?= htmlspecialchars($staff_name) ?></div>
                    </div>
                    <div class="form-group">
                        <label>Assigned Subject</label>
                        <div class="form-control-static"><?= htmlspecialchars($subject) ?></div>
                    </div>
                    <div class="form-group" style="grid-column: span 2;">
                        <label>Select Syllabus File (PDF/DOCX - Max 20MB)</label>
                        <input type="file" name="syllabus_file" class="form-control" required>
                    </div>
                </div>
                <button type="submit" name="upload" class="btn-upload">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Update Syllabus
                </button>
            </form>

            <?php if ($current_syllabus): ?>
                <div class="current-syllabus-box">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <i class="fa-solid fa-file-invoice" style="font-size: 30px; color: var(--primary);"></i>
                        <div>
                            <p style="font-weight: 700; font-size: 14px;"><?= htmlspecialchars($current_syllabus['file_name']) ?></p>
                            <p style="font-size: 11px; color: var(--text-muted);">Last Updated: <?= date('d M Y, h:i A', strtotime($current_syllabus['upload_date'])) ?></p>
                        </div>
                    </div>
                    <a href="<?= htmlspecialchars($current_syllabus['file_path']) ?>" target="_blank" style="text-decoration:none; color:var(--primary); font-weight:700; font-size:13px; padding:8px 15px; border:1px solid var(--primary); border-radius:8px;">
                        <i class="fa-solid fa-eye"></i> View File
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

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
        const menuBtn = document.getElementById('menuBtn');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        menuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('expanded');
            mainContent.classList.toggle('pushed');
        });

        const themeBtn = document.getElementById('themeBtn');
        const themeIcon = document.getElementById('themeIcon');
        const themeModal = document.getElementById('themeModal');
        const closeThemeModalBtn = document.getElementById('closeThemeModal');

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
                glow: 'rgba(67, 97, 238, 0.2)'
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
                glow: 'rgba(234, 88, 12, 0.2)'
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
                glow: 'rgba(8, 145, 178, 0.2)'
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
                glow: 'rgba(21, 128, 61, 0.2)'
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
                glow: 'rgba(236, 72, 153, 0.2)'
            }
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

        const savedTheme = localStorage.getItem('user-theme') || 'light';
        applyTheme(savedTheme);
    </script>
</body>

</html>

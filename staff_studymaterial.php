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

// Fetch Pending Queries for Header Badge
$pendingQueries = ($res = $conn->query("SELECT COUNT(*) as total FROM queries WHERE status='pending'")) ? $res->fetch_assoc()['total'] : 0;

$message = "";
$msg_type = "";

// --- Handle Deletion Logic ---
if (isset($_GET['delete_id'])) {
    $delete_id = mysqli_real_escape_string($conn, $_GET['delete_id']);
    $file_query = $conn->query("SELECT file_path FROM study_materials WHERE id = '$delete_id'");
    if ($file_query->num_rows > 0) {
        $file_data = $file_query->fetch_assoc();
        $file_to_delete = $file_data['file_path'];
        if (file_exists($file_to_delete)) {
            unlink($file_to_delete);
        }
        $sql_delete = "DELETE FROM study_materials WHERE id = '$delete_id'";
        if ($conn->query($sql_delete)) {
            $message = "Material deleted successfully!";
            $msg_type = "success";
        }
    }
}

// --- Handle File Upload Logic ---
if (isset($_POST['upload_btn'])) {
    $subject = ($_POST['subject'] == 'Other') ? mysqli_real_escape_string($conn, $_POST['custom_subject']) : mysqli_real_escape_string($conn, $_POST['subject']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);

    $file_name = $_FILES['material_file']['name'];
    $file_tmp = $_FILES['material_file']['tmp_name'];
    $target_dir = "uploads/materials/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
    $new_file_name = time() . "_" . preg_replace("/[^a-zA-Z0-9]/", "_", $title) . "." . $file_ext;
    $target_file = $target_dir . $new_file_name;

    if (move_uploaded_file($file_tmp, $target_file)) {
        $sql = "INSERT INTO study_materials (subject, title, file_path, uploaded_by, upload_date) 
                VALUES ('$subject', '$title', '$target_file', '$staffID', NOW())";
        if ($conn->query($sql)) {
            $message = "Material published successfully!";
            $msg_type = "success";
        }
    } else {
        $message = "Upload failed. Check folder permissions.";
        $msg_type = "error";
    }
}

$materials_query = $conn->query("SELECT * FROM study_materials ORDER BY upload_date DESC");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Materials | ZEALHUB</title>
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
            --input-bg: #1e293b;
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

        /* --- CONTENT --- */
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
            margin-bottom: 30px;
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
            padding: 12px 25px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th {
            text-align: left;
            padding: 15px;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border);
            font-size: 12px;
            text-transform: uppercase;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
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
                <?php if ($pendingQueries > 0): ?>
                    <span class="badge"><?= $pendingQueries ?></span>
                <?php endif; ?>
            </a>
            <button class="icon-btn" id="themeBtn" type="button" aria-label="Choose theme"><i class="fa-solid fa-moon" id="themeIcon"></i></button>
            <a href="staff_profile.php" style="display: flex; align-items: center; gap: 12px; padding: 6px 15px; border-radius: 12px; border: 1px solid var(--border); background: var(--card-bg); text-decoration: none; color: inherit;">
                <div style="text-align: right;">
                    <p style="font-size: 11px; font-weight: 800;"><?= htmlspecialchars($staffName) ?></p>
                    <p style="font-size: 9px; color: var(--text-muted);">FACULTY</p>
                </div>
                <div style="width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px;">SF</div>
            </a>
        </div>
    </header>

    <aside class="sidebar" id="sidebar">
        <a href="staff_dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
        <a href="staff_studymaterial.php" class="active"><i class="fa-solid fa-cloud-arrow-up"></i> <span>Upload Materials</span></a>
        <a href="staff_questionbank.php"><i class="fa-solid fa-file-circle-plus"></i> <span>Question Bank</span></a>
        <a href="staff_syllabus.php"><i class="fa-solid fa-scroll"></i> <span>Syllabus</span></a>
        <a href="staff_queries.php"><i class="fa-solid fa-clipboard-question"></i> <span>Student Queries</span></a>
        <a href="staff_alert.php"><i class="fa-solid fa-bell"></i> <span>Announcements</span></a>
        <a href="staff_lab.php"><i class="fa-solid fa-flask"></i> <span>Coding Lab</span></a>
        <a href="staff_library.php"><i class="fa-solid fa-book-open-reader"></i> <span>Library</span></a>
          <a href="staff_logout.php" class="btn-logout">
            <i class="fa-solid fa-arrow-right-from-bracket"></i><span>Logout</span> </a>
    </aside>

    <main class="main-content" id="mainContent">
        <div style="margin-bottom: 25px;">
            <h1 style="font-size: 24px;">Manage Study Materials</h1>
            <p style="color: var(--text-muted);">Upload and organize course notes for students.</p>
        </div>

        <?php if ($message != ""): ?>
            <div style="padding:15px; border-radius:12px; margin-bottom:20px; background: var(--card-bg); color: var(--success); font-weight:600; border: 1px solid var(--border);">
                <i class="fa-solid fa-circle-check"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <h3 style="margin-bottom: 20px; color: var(--primary);"><i class="fa-solid fa-file-arrow-up"></i> New Upload</h3>
            <form action="" method="POST" enctype="multipart/form-data">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
                    <div>
                        <label style="display:block; margin-bottom:8px; font-weight:600; font-size:13px;">Subject Category</label>
                        <select name="subject" class="form-control" required onchange="const d=document.getElementById('custom_subject_div'); d.style.display=(this.value==='Other')?'block':'none';">
                            <option value="">-- Select Subject --</option>
                            <option value="Data Structures">Data Structures</option>
                            <option value="Web Development">Web Development</option>
                            <option value="Mathematics">Mathematics</option>
                            <option value="Other">Other (Type Below)</option>
                        </select>
                        <div id="custom_subject_div" style="display:none; margin-top:10px;">
                            <input type="text" name="custom_subject" class="form-control" placeholder="Enter custom subject name">
                        </div>
                    </div>
                    <div>
                        <label style="display:block; margin-bottom:8px; font-weight:600; font-size:13px;">Document Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. Unit 1 Introduction" required>
                    </div>
                </div>
                <div style="margin-bottom:20px;">
                    <label style="display:block; margin-bottom:8px; font-weight:600; font-size:13px;">Select PDF File</label>
                    <input type="file" name="material_file" class="form-control" accept=".pdf" required>
                </div>
                <button type="submit" name="upload_btn" class="btn-upload">Publish to Student Portal</button>
            </form>
        </div>

        <div class="card">
            <h3 style="margin-bottom: 15px;">Recently Uploaded</h3>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Resource Name</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($materials_query->num_rows > 0): ?>
                            <?php while ($row = $materials_query->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex; align-items:center; gap:12px;">
                                            <i class="fa-solid fa-file-pdf" style="color: var(--danger); font-size: 18px;"></i>
                                            <b><?php echo $row['title']; ?></b>
                                        </div>
                                    </td>
                                    <td><span style="padding: 4px 10px; background: rgba(99, 102, 241, 0.1); color: var(--primary); border-radius: 8px; font-size: 12px; font-weight: 600;"><?php echo $row['subject']; ?></span></td>
                                    <td style="color: var(--text-muted); font-size: 13px;"><?php echo date('d M, Y', strtotime($row['upload_date'])); ?></td>
                                    <td>
                                        <a href="<?php echo $row['file_path']; ?>" target="_blank" style="color:var(--primary); text-decoration:none; margin-right: 15px;"><i class="fa-solid fa-eye"></i></a>
                                        <a href="?delete_id=<?php echo $row['id']; ?>" style="color:var(--danger);" onclick="return confirm('Delete this material?')"><i class="fa-solid fa-trash-can"></i></a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align:center; padding: 30px; color: var(--text-muted);">No materials uploaded yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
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
        // Sidebar logic
        const menuBtn = document.getElementById('menuBtn');
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        menuBtn.addEventListener('click', () => {
            sidebar.classList.toggle('expanded');
            mainContent.classList.toggle('pushed');
        });

        // Theme logic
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

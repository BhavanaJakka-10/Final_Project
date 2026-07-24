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

// Fetch Pending Queries for the Header Badge
$pendingQueries = ($res = $conn->query("SELECT COUNT(*) as total FROM queries WHERE status='pending'")) ? $res->fetch_assoc()['total'] : 0;

$message = "";
$msg_type = "";

// Handle File Upload
if (isset($_POST['upload'])) {
    $subject = ($_POST['subject'] == 'Other') ? mysqli_real_escape_string($conn, $_POST['custom_subject']) : mysqli_real_escape_string($conn, $_POST['subject']);
    $year = mysqli_real_escape_string($conn, $_POST['year']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    $filename = $_FILES['file']['name'];
    $temp = $_FILES['file']['tmp_name'];
    $target_dir = "uploads/";

    if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

    $file_ext = pathinfo($filename, PATHINFO_EXTENSION);
    $newname = time() . "_" . preg_replace("/[^a-zA-Z0-9]/", "_", $title) . "." . $file_ext;

    if (move_uploaded_file($temp, $target_dir . $newname)) {
        $conn->query("INSERT INTO question_bank (subject, year, title, description, file_name) 
                      VALUES ('$subject', '$year', '$title', '$description', '$newname')");

        $log_msg = "Uploaded Question Bank: $title ($subject - $year)";
        $conn->query("INSERT INTO portal_activity (user_name, user_role, action_type, message) VALUES ('$staffName', 'Staff', 'Upload', '$log_msg')");

        $message = "Document uploaded successfully!";
        $msg_type = "success";
    } else {
        $message = "Upload failed. Check folder permissions.";
        $msg_type = "error";
    }
}

// Handle File Deletion
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    $res = $conn->query("SELECT title, file_name FROM question_bank WHERE id=$id");
    if ($row = $res->fetch_assoc()) {
        if (file_exists("uploads/" . $row['file_name'])) unlink("uploads/" . $row['file_name']);

        $title = $row['title'];
        $conn->query("DELETE FROM question_bank WHERE id=$id");

        $log_msg = "Deleted Question Bank item: $title";
        $conn->query("INSERT INTO portal_activity (user_name, user_role, action_type, message) VALUES ('$staffName', 'Staff', 'Delete', '$log_msg')");

        header("Location: staff_questionbank.php");
        exit();
    }
}

$materials_query = $conn->query("SELECT * FROM question_bank ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question Bank | ZEALHUB</title>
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

        /* --- FORM & TABLE --- */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 13px;
            color: var(--text-muted);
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

        .form-control:focus {
            border-color: var(--primary);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            box-shadow: 0 0 15px var(--glow);
            transform: translateY(-2px);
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
            font-size: 11px;
            border-bottom: 2px solid var(--border);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid var(--border);
            font-size: 14px;
        }

        .badge-year {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
        }

        .msg {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 14px;
        }

        .success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success);
        }

        .error {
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
                    <p style="font-size: 11px; font-weight: 800;"><?= htmlspecialchars($staffName) ?></p>
                    <p style="font-size: 9px; color: var(--text-muted);">FACULTY</p>
                </div>
                <div style="width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px;">SF</div>
            </a>
        </div>
    </header>

    <aside class="sidebar" id="sidebar">
        <a href="staff_dashboard.php"><i class="fa-solid fa-house"></i> <span>Dashboard</span></a>
        <a href="staff_studymaterial.php"><i class="fa-solid fa-cloud-arrow-up"></i> <span>Upload Materials</span></a>
        <a href="staff_questionbank.php" class="active"><i class="fa-solid fa-file-circle-plus"></i> <span>Question Bank</span></a>
        <a href="staff_syllabus.php"><i class="fa-solid fa-scroll"></i> <span>Syllabus</span></a>
        <a href="staff_queries.php"><i class="fa-solid fa-clipboard-question"></i> <span>Student Queries</span></a>
        <a href="staff_alert.php"><i class="fa-solid fa-bell"></i> <span>Announcements</span></a>
        <a href="staff_lab.php"><i class="fa-solid fa-flask"></i> <span>Coding Lab</span></a>
        <a href="staff_library.php"><i class="fa-solid fa-book-open-reader"></i> <span>Library</span></a>
          <a href="staff_logout.php" class="btn-logout">
            <i class="fa-solid fa-arrow-right-from-bracket"></i><span>Logout</span> </a>
    </aside>

    <main class="main-content" id="mainContent">
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 28px; font-weight: 800;">Question Bank Portal</h1>
            <p style="color: var(--text-muted);">Upload and manage university examination papers.</p>
        </div>

        <?php if ($message) echo "<div class='msg $msg_type'>$message</div>"; ?>

        <div class="card">
            <h3 style="margin-bottom: 20px;"><i class="fa-solid fa-plus-circle" style="color:var(--primary)"></i> Add New Entry</h3>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Subject</label>
                        <select name="subject" id="subject_select" class="form-control" required onchange="checkOther(this)">
                            <option value="">-- Select --</option>
                            <option value="Data Structures">Data Structures</option>
                            <option value="Web Development">Web Development</option>
                            <option value="Operating Systems">Operating Systems</option>
                            <option value="Database Systems">Database Systems</option>
                            <option value="Other">Other (Specify)</option>
                        </select>
                        <div id="custom_subject_div" style="display:none; margin-top:10px;">
                            <input type="text" name="custom_subject" id="custom_subject" class="form-control" placeholder="Subject Name">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Academic Year</label>
                        <input type="text" name="year" class="form-control" placeholder="e.g., 2023-24" required>
                    </div>
                    <div class="form-group">
                        <label>Paper Title</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g., End Semester Exam" required>
                    </div>
                    <div class="form-group">
                        <label>File (PDF Preferred)</label>
                        <input type="file" name="file" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Short Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="e.g., Paper includes Unit 1 to 5..."></textarea>
                </div>
                <button type="submit" name="upload" class="btn-primary"><i class="fa-solid fa-cloud-arrow-up"></i> Upload to Bank</button>
            </form>
        </div>

        <div class="card">
            <h3 style="margin-bottom: 20px;"><i class="fa-solid fa-list" style="color:var(--primary)"></i> Repository List</h3>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Year</th>
                            <th>Details</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($materials_query->num_rows > 0): while ($row = $materials_query->fetch_assoc()): ?>
                                <tr>
                                    <td><strong style="color: var(--primary);"><?php echo $row['subject']; ?></strong></td>
                                    <td><span class="badge-year"><?php echo $row['year']; ?></span></td>
                                    <td>
                                        <div style="font-weight:700;"><?php echo $row['title']; ?></div>
                                        <div style="font-size:11px; color:var(--text-muted);"><?php echo $row['description']; ?></div>
                                    </td>
                                    <td>
                                        <a href="uploads/<?php echo $row['file_name']; ?>" target="_blank" style="color:var(--primary); text-decoration:none; margin-right:15px;"><i class="fa-solid fa-eye"></i></a>
                                        <a href="?delete=<?php echo $row['id']; ?>" style="color:var(--danger);" onclick="return confirm('Delete this record?')"><i class="fa-solid fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endwhile;
                        else: ?>
                            <tr>
                                <td colspan="4" style="text-align:center; padding:40px; color:var(--text-muted);">No documents found in the bank.</td>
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
        function checkOther(el) {
            const div = document.getElementById('custom_subject_div');
            const input = document.getElementById('custom_subject');
            if (el.value === 'Other') {
                div.style.display = 'block';
                input.required = true;
            } else {
                div.style.display = 'none';
                input.required = false;
            }
        }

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

<?php
session_start();

if (!isset($_SESSION['student'])) {
    header("Location: student_login.php");
    exit();
}

require_once __DIR__ . "/includes/database.php";
require_once __DIR__ . "/includes/security.php";
require_once __DIR__ . "/includes/qr_generator.php";

$studentId = (int)$_SESSION['student'];
$studentResult = getStudentById($studentId);

if (!$studentResult['success'] || !$studentResult['data']) {
    unset($_SESSION['student']);
    header("Location: student_login.php");
    exit();
}

$student = $studentResult['data'];
$idMessage = '';
$idMessageType = '';

// CSRF protection for ID actions
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $idMessage = 'Invalid request (CSRF token mismatch).';
        $idMessageType = 'danger';
    } else {
        if ($_POST['action'] === 'generate_id') {
            $generatedId = saveStudentGeneratedId($conn ?? null, $studentId);
            if ($generatedId) {
                $idMessage = 'Student ID generated successfully.';
                $idMessageType = 'success';
            } else {
                $idMessage = 'Unable to generate the student ID right now.';
                $idMessageType = 'danger';
            }
        } elseif ($_POST['action'] === 'toggle_active_id') {
            $activeValue = !empty($_POST['activate_id']) ? 1 : 0;
            if (setStudentActiveId($conn ?? null, $studentId, $activeValue)) {
                $idMessage = $activeValue ? 'Student ID has been activated.' : 'Student ID has been deactivated.';
                $idMessageType = 'success';
            } else {
                $idMessage = 'Unable to update the ID activation status.';
                $idMessageType = 'danger';
            }
        }
        $studentResult = getStudentById($studentId);
        if ($studentResult['success'] && $studentResult['data']) {
            $student = $studentResult['data'];
        }
    }
}

// Fetch Notifications for Header
$notifCountQuery = "SELECT COUNT(*) as total FROM announcements a WHERE a.id NOT IN (SELECT announcement_id FROM announcement_reads WHERE student_id = '$studentId')";
$notifCount = ($res = $conn->query($notifCountQuery)) ? $res->fetch_assoc()['total'] : 0;
$notifications = $conn->query("SELECT a.* FROM announcements a ORDER BY a.created_at DESC LIMIT 5");

$studentName = $student['name'] ?? 'Student';
$email = $student['email'] ?? 'N/A';
$mobile = $student['student_mobile'] ?? ($student['mobile'] ?? 'N/A');
$roll = $student['roll'] ?? ($student['roll_no'] ?? 'N/A');
$prn = $student['prn'] ?? 'N/A';
$department = $student['department'] ?? 'Science & Chemistry';
$semester = $student['semester'] ?? 'Semester 3';
$dob = $student['dob'] ?? 'N/A';
$gender = $student['gender'] ?? 'N/A';
$bloodGroup = $student['blood_group'] ?? 'N/A';
$aadhaar = $student['aadhaar_no'] ?? 'N/A';
$abcId = $student['abc_id'] ?? 'N/A';
$generatedId = $student['generated_id'] ?? '';
$activeId = !empty($student['active_id']);
$address = $student['address'] ?? '';
$city = $student['city'] ?? '';
$state = $student['state'] ?? '';
$pincode = $student['pincode'] ?? '';
$fullAddress = trim("$address, $city, $state $pincode", " ,");
if (empty($fullAddress)) $fullAddress = 'Not Provided';

$cgpa = $student['cgpa'] ?? '8.5';
$attendance = $student['attendance'] ? $student['attendance'] . '%' : '92%';
$feeStatus = $student['fees_status'] ?? ($student['fee_status'] ?? 'Paid');

$fatherName = $student['father_name'] ?? 'N/A';
$fatherMobile = $student['father_mobile'] ?? 'N/A';
$motherName = $student['mother_name'] ?? 'N/A';
$motherMobile = $student['mother_mobile'] ?? 'N/A';
$guardianName = $student['guardian_name'] ?? 'N/A';
$guardianMobile = $student['guardian_mobile'] ?? 'N/A';
$emergencyContact = !empty($student['emergency_contact']) ? $student['emergency_contact'] : ($student['mobile'] ?? 'N/A');

// Calculate Profile Completion %
$profileFields = ['name', 'email', 'mobile', 'prn', 'roll_no', 'department', 'semester', 'dob', 'gender', 'blood_group', 'address', 'father_name', 'mother_name', 'emergency_contact'];
$filledCount = 0;
foreach ($profileFields as $field) {
    if (!empty($student[$field])) $filledCount++;
}
$completionPercent = round(($filledCount / count($profileFields)) * 100);

$qrUrl = getStudentQRUrl($studentId);
$photo = '';
if (!empty($student['photo'])) {
    $photoName = basename($student['photo']);
    $uploadsDir = realpath(__DIR__ . '/assets/uploads/photos');
    $candidate = $uploadsDir ? realpath($uploadsDir . DIRECTORY_SEPARATOR . $photoName) : false;
    if ($candidate && strpos($candidate, $uploadsDir) === 0 && file_exists($candidate)) {
        $photo = 'assets/uploads/photos/' . $photoName;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | ZEALHUB</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #ea580c;
            --bg: #fff7ed;
            --sidebar-bg: #7c2d12;
            --header-bg: #ffffff;
            --card-bg: #ffffff;
            --text-main: #431407;
            --text-muted: #9a6a52;
            --border: #fed7aa;
            --glow: rgba(234, 88, 12, 0.2);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; transition: all 0.3s ease; }
        body { background: var(--bg); color: var(--text-main); overflow-x: hidden; }

        /* HEADER */
        .header { height: 75px; background: var(--header-bg); border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; padding: 0 25px; position: fixed; top: 0; width: 100%; z-index: 1000; }
        .header-left { display: flex; align-items: center; gap: 15px; }
        .logo { font-size: 22px; font-weight: 800; color: var(--primary); text-decoration: none; display: flex; align-items: center; gap: 8px; }
        .menu-btn { background: var(--primary); color: white; border: none; width: 40px; height: 40px; border-radius: 10px; cursor: pointer; }
        .header-right { display: flex; align-items: center; gap: 12px; position: relative; }
        .icon-btn { background: var(--card-bg); color: var(--text-main); border: 1px solid var(--border); width: 40px; height: 40px; border-radius: 12px; cursor: pointer; display: flex; align-items: center; justify-content: center; position: relative; }
        .icon-btn:hover { background: var(--primary); color: white; }

        .notif-dropdown { position: absolute; top: 56px; right: 100px; width: 320px; background: var(--card-bg); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 10px 24px rgba(0,0,0,0.12); display: none; z-index: 1200; overflow: hidden; }
        .notif-dropdown.show { display: block; }
        .notif-header { padding: 14px 16px; border-bottom: 1px solid var(--border); font-weight: 700; display: flex; justify-content: space-between; }
        .notif-item { padding: 12px 16px; border-bottom: 1px solid var(--border); text-decoration: none; color: inherit; display: block; }
        .notif-item:hover { background: rgba(0,0,0,0.03); }
        .notif-item strong { display: block; font-size: 13px; margin-bottom: 4px; }
        .notif-item small { color: var(--text-muted); font-size: 11px; }
        
        .profile-pill { background: var(--card-bg); border: 1px solid var(--border); padding: 5px 15px; border-radius: 15px; display: flex; align-items: center; gap: 10px; text-decoration: none; color: inherit; }
        .avatar { width: 32px; height: 32px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 12px; }

        /* SIDEBAR */
        .sidebar { width: 70px; height: 100vh; background: var(--sidebar-bg); position: fixed; top: 0; left: 0; padding-top: 85px; display: flex; flex-direction: column; align-items: center; z-index: 999; }
        .sidebar a { color: rgba(255,255,255,0.5); text-decoration: none; width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; border-radius: 12px; margin-bottom: 20px; font-size: 18px; }
        .sidebar a.active { background: var(--primary); color: white; }
        .sidebar a:hover:not(.active) { color: white; background: rgba(255,255,255,0.1); }

        /* MAIN CONTENT */
        .main-content { margin-left: 70px; margin-top: 75px; padding: 40px; min-height: calc(100vh - 75px); }
        .page-title { font-size: 28px; font-weight: 800; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; }
        .btn-edit { background: var(--primary); color: white; text-decoration: none; padding: 10px 20px; border-radius: 12px; font-size: 14px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px; }
        .btn-edit:hover { opacity: 0.9; }

        /* PROFILE SPECIFIC */
        .profile-card { background: var(--card-bg); border-radius: 24px; border: 1px solid var(--border); margin-bottom: 30px; }
        .profile-banner { height: 180px; background: linear-gradient(135deg, var(--primary) 0%, rgba(0,0,0,0.2) 100%); position: relative; border-radius: 24px 24px 0 0; }
        .banner-tag { position: absolute; top: 18px; right: 20px; background: rgba(255,255,255,0.18); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.3); border-radius: 20px; padding: 6px 16px; color: #fff; font-size: 12px; font-weight: 700; display: flex; align-items: center; gap: 6px; }
        .banner-info { position:absolute; bottom:40px; left:2rem; color:rgba(255,255,255,0.85); font-size:14px; font-weight:600; }
        .profile-banner-wave { position: absolute; bottom: 0; left: 0; right: 0; height: 32px; background: var(--card-bg); border-radius: 50% 50% 0 0 / 100% 100% 0 0; }
        
        .profile-avatar-wrapper { margin-top: -60px; padding: 0 2rem; display: flex; justify-content: space-between; align-items: flex-end; position: relative; z-index: 2; margin-bottom: 20px; }
        .profile-img { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; border: 4px solid var(--card-bg); box-shadow: 0 8px 24px var(--glow); background: var(--bg); position: relative; z-index: 3; }
        
        .profile-actions { display: flex; gap: 10px; padding-bottom: 10px; }
        .btn-outline { border: 1px solid var(--primary); color: var(--primary); background: transparent; padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; display: flex; align-items: center; gap: 6px; }
        .btn-outline:hover { background: var(--primary); color: white; }

        .progress-box { padding: 20px 30px; border-bottom: 1px solid var(--border); }
        .progress-header { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; font-weight: 700; color: var(--text-main); }
        .progress-bar-bg { background: var(--bg); height: 8px; border-radius: 4px; overflow: hidden; }
        .progress-bar-fill { background: var(--primary); height: 100%; border-radius: 4px; transition: width 1s ease; }

        /* ID MANAGEMENT SECTION */
        .id-manage-box { padding: 25px 30px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; }
        .id-manage-info h4 { margin-bottom: 5px; color: var(--text-main); }
        .id-manage-info p { color: var(--text-muted); font-size: 13px; margin-bottom: 15px; }
        .id-badges { display: flex; gap: 10px; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; }
        .badge-primary { background: var(--glow); color: var(--primary); }
        .badge-success { background: rgba(16, 185, 129, 0.15); color: #10b981; }
        .badge-secondary { background: rgba(100, 116, 139, 0.15); color: var(--text-muted); }
        
        .id-form { display: flex; gap: 15px; align-items: center; }
        .switch-wrap { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 600; cursor: pointer; }
        .switch-wrap input { width: 18px; height: 18px; cursor: pointer; accent-color: var(--primary); }
        .btn-solid { background: var(--primary); color: white; border: none; padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 6px; }
        
        .alert { padding: 12px 20px; border-radius: 12px; font-size: 14px; font-weight: 600; margin: 0 30px 20px; }
        .alert-success { background: rgba(16, 185, 129, 0.15); color: #047857; }
        .alert-danger { background: rgba(239, 68, 68, 0.15); color: #b91c1c; }

        /* TABS */
        .tabs-nav { display: flex; gap: 10px; margin-bottom: 20px; overflow-x: auto; padding-bottom: 5px; }
        .tab-btn { background: var(--card-bg); border: 1px solid var(--border); color: var(--text-main); padding: 12px 24px; border-radius: 24px; font-size: 14px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 8px; white-space: nowrap; }
        .tab-btn.active { background: var(--primary); color: white; border-color: var(--primary); box-shadow: 0 8px 16px var(--glow); }

        .tab-content { display: none; background: var(--card-bg); border: 1px solid var(--border); border-radius: 24px; padding: 30px; animation: fadeIn 0.3s ease; }
        .tab-content.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

        .section-title { font-size: 18px; font-weight: 800; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; color: var(--text-main); }
        .section-title i { color: var(--primary); }
        
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px; }
        .info-group { display: flex; flex-direction: column; gap: 6px; }
        .info-label { font-size: 12px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { font-size: 16px; font-weight: 600; color: var(--text-main); }
        .info-card { background: var(--bg); border: 1px solid var(--border); border-radius: 16px; padding: 20px; }

        /* THEME MODAL */
        .theme-modal { position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 3000; padding: 20px; }
        .theme-modal.active { display: flex; }
        .theme-card { background: var(--card-bg); padding: 30px; border-radius: 24px; width: min(90%, 420px); text-align: center; border: 1px solid var(--border); }
        .theme-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 20px; }
        .theme-opt { padding: 15px; border-radius: 15px; border: 2px solid var(--border); cursor: pointer; font-weight: 700; display: flex; align-items: center; gap: 10px; color: var(--text-main); }
        .theme-opt:hover { border-color: var(--primary); background: var(--bg); }
    </style>
</head>
<body>

    <header class="header">
        <div class="header-left">
            <button class="menu-btn" id="menuBtn"><i class="fa-solid fa-bars"></i></button>
            <a href="#" class="logo"><i class="fa-solid fa-graduation-cap"></i> ZEALHUB</a>
        </div>
        <div class="header-right">
            <button class="icon-btn" id="themeBtn" type="button" aria-label="Choose theme"><i class="fa-solid fa-palette" id="themeIcon"></i></button>
            <button class="icon-btn" id="notifBtn" type="button" aria-label="Notifications">
                <i class="fa-solid fa-bell"></i>
                <?php if($notifCount > 0): ?><span style="position:absolute; top:-5px; right:-5px; background:red; color:white; font-size:10px; padding:2px 6px; border-radius:50%;"><?= $notifCount ?></span><?php endif; ?>
            </button>
            <div class="notif-dropdown" id="notifDropdown">
                <div class="notif-header">
                    <span>Notifications</span>
                    <span><?= $notifCount ?></span>
                </div>
                <?php if($notifications && $notifications->num_rows > 0): while($n = $notifications->fetch_assoc()): ?>
                    <a class="notif-item" href="student_queries.php">
                        <strong><?= htmlspecialchars($n['title']) ?></strong>
                        <small><?= htmlspecialchars(substr($n['message'], 0, 60)) ?>...</small>
                    </a>
                <?php endwhile; else: ?>
                    <div class="notif-item"><strong>No notifications yet</strong><small>New announcements will appear here.</small></div>
                <?php endif; ?>
            </div>
            <a href="profile.php" class="profile-pill">
                <div style="text-align: right;">
                    <p style="font-size: 11px; font-weight: 800; color: var(--text-main);"><?= $studentName ?></p>
                    <p style="font-size: 9px; color: var(--text-muted);">STUDENT</p>
                </div>
                <div class="avatar">ST</div>
            </a>
        </div>
    </header>

    <aside class="sidebar" id="sidebar">
        <a href="student_dashboard.php"><i class="fa-solid fa-house"></i></a>
        <a href="student_questionbank.php"><i class="fa-solid fa-file-pdf"></i></a>
        <a href="student_study_material.php"><i class="fa-solid fa-book"></i></a>
        <a href="student_syllabus.php"><i class="fa-solid fa-scroll"></i></a>
        <a href="student_queries.php"><i class="fa-solid fa-clipboard-question"></i></a>
        <a href="student_lab.php"><i class="fa-solid fa-flask"></i></a>
        <a href="student_logout.php" style="margin-top:auto; margin-bottom:20px;"><i class="fa-solid fa-arrow-right-from-bracket"></i></a>
    </aside>

    <main class="main-content">
        <div class="page-title">
            My Profile
            <a href="edit_profile.php" class="btn-edit"><i class="fa-solid fa-pen"></i> Edit Profile</a>
        </div>

        <div class="profile-card">
            <div class="profile-banner">
                <div class="banner-tag"><i class="fa-solid fa-building-columns"></i> ZEALHUB ERP</div>
                <div class="banner-info"><?= htmlspecialchars($department) ?> &bull; <?= htmlspecialchars($semester) ?></div>
                <div class="profile-banner-wave"></div>
            </div>
            
            <div class="profile-avatar-wrapper">
                <div>
                    <?php if ($photo): ?>
                        <img src="<?= htmlspecialchars($photo) ?>" alt="Student Photo" class="profile-img" onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($studentName) ?>&background=random&color=fff'">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($studentName) ?>&background=random&color=fff" alt="Student Photo" class="profile-img">
                    <?php endif; ?>
                </div>
                <div class="profile-actions">
                    <a href="download_id.php?id=<?= urlencode($studentId) ?>" class="btn-outline"><i class="fa-solid fa-id-card"></i> ID Card</a>
                </div>
            </div>
            
            <div style="padding: 0 30px 20px;">
                <h2 style="color: var(--text-main); font-weight: 800;"><?= htmlspecialchars($studentName) ?></h2>
                <p style="color: var(--text-muted); font-size: 14px; font-weight: 600;"><?= htmlspecialchars($email) ?> &bull; <?= htmlspecialchars($roll) ?></p>
            </div>

            <div class="progress-box">
                <div class="progress-header">
                    <span><i class="fa-solid fa-shield-halved"></i> Profile Completeness</span>
                    <span style="color: var(--primary);"><?= $completionPercent ?>%</span>
                </div>
                <div class="progress-bar-bg">
                    <div class="progress-bar-fill" style="width: <?= $completionPercent ?>%;"></div>
                </div>
            </div>

            <div class="id-manage-box">
                <div class="id-manage-info">
                    <h4><i class="fa-solid fa-id-card"></i> Student ID Management</h4>
                    <p>Create a unique student ID and activate it for your profile.</p>
                    <div class="id-badges">
                        <span class="badge badge-primary"><i class="fa-solid fa-fingerprint"></i> <?= htmlspecialchars($generatedId ?: 'Not generated') ?></span>
                        <span class="badge <?= $activeId ? 'badge-success' : 'badge-secondary' ?>">
                            <i class="fa-solid <?= $activeId ? 'fa-toggle-on' : 'fa-toggle-off' ?>"></i> <?= $activeId ? 'Active' : 'Inactive' ?>
                        </span>
                    </div>
                </div>
                <form method="post" class="id-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                    <button type="submit" name="action" value="generate_id" class="btn-outline"><i class="fa-solid fa-rotate"></i> Generate ID</button>
                    
                    <label class="switch-wrap">
                        <input type="checkbox" name="activate_id" value="1" <?= $activeId ? 'checked' : '' ?>> Activate ID
                    </label>
                    <button type="submit" name="action" value="toggle_active_id" class="btn-solid"><i class="fa-solid fa-floppy-disk"></i> Save</button>
                </form>
            </div>
            
            <?php if ($idMessage): ?>
                <div class="alert alert-<?= $idMessageType ?>"><?= htmlspecialchars($idMessage) ?></div>
            <?php endif; ?>
        </div>

        <div class="tabs-nav">
            <button class="tab-btn active" onclick="switchTab(this, 'personal')"><i class="fa-solid fa-user"></i> Personal Info</button>
            <button class="tab-btn" onclick="switchTab(this, 'academic')"><i class="fa-solid fa-graduation-cap"></i> Academic Record</button>
            <button class="tab-btn" onclick="switchTab(this, 'parent')"><i class="fa-solid fa-users"></i> Parent / Emergency</button>
            <button class="tab-btn" onclick="switchTab(this, 'qr')"><i class="fa-solid fa-qrcode"></i> Digital QR Code</button>
        </div>

        <div id="personal" class="tab-content active">
            <div class="section-title"><i class="fa-solid fa-address-card"></i> Personal Identification & Contact</div>
            <div class="info-grid">
                <div class="info-group"><div class="info-label">Full Name</div><div class="info-value"><?= htmlspecialchars($studentName) ?></div></div>
                <div class="info-group"><div class="info-label">Email Address</div><div class="info-value"><?= htmlspecialchars($email) ?></div></div>
                <div class="info-group"><div class="info-label">Mobile Number</div><div class="info-value"><?= htmlspecialchars($mobile) ?></div></div>
                <div class="info-group"><div class="info-label">Emergency Phone</div><div class="info-value" style="color:#ef4444;"><i class="fa-solid fa-phone"></i> <?= htmlspecialchars($emergencyContact) ?></div></div>
                <div class="info-group"><div class="info-label">Date of Birth</div><div class="info-value"><?= htmlspecialchars($dob) ?></div></div>
                <div class="info-group"><div class="info-label">Gender</div><div class="info-value"><?= htmlspecialchars($gender) ?></div></div>
                <div class="info-group"><div class="info-label">Blood Group</div><div class="info-value"><?= htmlspecialchars($bloodGroup) ?></div></div>
                <div class="info-group"><div class="info-label">Aadhaar Card No</div><div class="info-value"><?= htmlspecialchars($aadhaar) ?></div></div>
                <div class="info-group" style="grid-column: 1 / -1;"><div class="info-label">Residential Address</div><div class="info-value"><?= htmlspecialchars($fullAddress) ?></div></div>
            </div>
        </div>

        <div id="academic" class="tab-content">
            <div class="section-title"><i class="fa-solid fa-award"></i> Academic Performance & Enrollment</div>
            <div class="info-grid">
                <div class="info-group"><div class="info-label">PRN Number</div><div class="info-value"><?= htmlspecialchars($prn) ?></div></div>
                <div class="info-group"><div class="info-label">Roll Number</div><div class="info-value"><?= htmlspecialchars($roll) ?></div></div>
                <div class="info-group"><div class="info-label">Department</div><div class="info-value"><?= htmlspecialchars($department) ?></div></div>
                <div class="info-group"><div class="info-label">Current Semester</div><div class="info-value"><?= htmlspecialchars($semester) ?></div></div>
                <div class="info-group"><div class="info-label">Cumulative GPA</div><div class="info-value" style="color:var(--primary); font-size:22px;"><?= htmlspecialchars($cgpa) ?> / 10</div></div>
                <div class="info-group"><div class="info-label">Total Attendance</div><div class="info-value" style="color:#10b981; font-size:22px;"><?= htmlspecialchars($attendance) ?></div></div>
                <div class="info-group"><div class="info-label">Fees Status</div><div class="info-value"><span class="badge badge-success"><?= htmlspecialchars($feeStatus) ?></span></div></div>
            </div>
        </div>

        <div id="parent" class="tab-content">
            <div class="section-title"><i class="fa-solid fa-people-roof"></i> Parent & Emergency Contacts</div>
            <div class="info-grid">
                <div class="info-card">
                    <h4 style="margin-bottom:15px; color:var(--primary);"><i class="fa-solid fa-user-tie"></i> Father's Details</h4>
                    <div class="info-group" style="margin-bottom:10px;"><div class="info-label">Name</div><div class="info-value"><?= htmlspecialchars($fatherName) ?></div></div>
                    <div class="info-group"><div class="info-label">Mobile</div><div class="info-value"><?= htmlspecialchars($fatherMobile) ?></div></div>
                </div>
                <div class="info-card">
                    <h4 style="margin-bottom:15px; color:var(--primary);"><i class="fa-solid fa-person-breastfeeding"></i> Mother's Details</h4>
                    <div class="info-group" style="margin-bottom:10px;"><div class="info-label">Name</div><div class="info-value"><?= htmlspecialchars($motherName) ?></div></div>
                    <div class="info-group"><div class="info-label">Mobile</div><div class="info-value"><?= htmlspecialchars($motherMobile) ?></div></div>
                </div>
                <div class="info-card" style="border-color:#fca5a5; background:#fef2f2;">
                    <h4 style="margin-bottom:15px; color:#ef4444;"><i class="fa-solid fa-triangle-exclamation"></i> Guardian Info</h4>
                    <div class="info-group" style="margin-bottom:10px;"><div class="info-label">Name</div><div class="info-value" style="color:#7f1d1d;"><?= htmlspecialchars($guardianName) ?></div></div>
                    <div class="info-group"><div class="info-label">Mobile</div><div class="info-value" style="color:#7f1d1d;"><?= htmlspecialchars($guardianMobile) ?></div></div>
                </div>
            </div>
        </div>

        <div id="qr" class="tab-content text-center" style="text-align: center;">
            <div class="section-title" style="justify-content: center;"><i class="fa-solid fa-qrcode"></i> Official Digital Identity QR</div>
            <p style="color: var(--text-muted); margin-bottom: 25px;">Scan this QR code to verify official student enrollment status.</p>
            <div style="background: white; padding: 20px; border-radius: 20px; display: inline-block; box-shadow: 0 10px 20px rgba(0,0,0,0.05); border: 1px solid var(--border); margin-bottom: 30px;">
                <img src="<?= htmlspecialchars($qrUrl) ?>" alt="QR" width="200" height="200">
            </div>
            <div>
                <a href="view_qr.php?id=<?= $studentId ?>" target="_blank" class="btn-outline" style="display:inline-flex;"><i class="fa-solid fa-up-right-from-square"></i> Open Portal</a>
                <a href="download_id.php?id=<?= urlencode($studentId) ?>" class="btn-solid" style="display:inline-flex; margin-left:10px;"><i class="fa-solid fa-download"></i> Download Card</a>
            </div>
        </div>
    </main>

    <!-- Theme Modal -->
    <div id="themeModal" class="theme-modal">
        <div class="theme-card">
            <h3 style="color:var(--text-main); margin-bottom:10px;">Choose a Theme</h3>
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
        // Sidebar
        const menuBtn = document.getElementById('menuBtn');
        const sidebar = document.getElementById('sidebar');
        if (menuBtn && sidebar) menuBtn.addEventListener('click', () => sidebar.classList.toggle('expanded'));

        // Tabs
        function switchTab(btn, tabId) {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }

        // Notifications
        const notifBtn = document.getElementById('notifBtn');
        const notifDropdown = document.getElementById('notifDropdown');
        if (notifBtn) notifBtn.addEventListener('click', (e) => { e.stopPropagation(); notifDropdown.classList.toggle('show'); });
        document.addEventListener('click', (e) => { if (notifDropdown && !notifDropdown.contains(e.target) && !notifBtn.contains(e.target)) notifDropdown.classList.remove('show'); });

        // Themes
        const themeBtn = document.getElementById('themeBtn');
        const themeIcon = document.getElementById('themeIcon');
        const themeModal = document.getElementById('themeModal');
        const closeThemeModalBtn = document.getElementById('closeThemeModal');

        const themes = {
            light: { primary: '#4361ee', bg: '#f3f4f9', sidebar: '#ffffff', header: '#ffffff', card: '#ffffff', text: '#1e293b', muted: '#64748b', border: '#e2e8f0', glow: 'rgba(67, 97, 238, 0.2)' },
            dark: { primary: '#6366f1', bg: '#0f172a', sidebar: '#1e293b', header: '#0f172a', card: '#1e293b', text: '#f1f5f9', muted: '#94a3b8', border: '#334155', glow: 'rgba(99, 102, 241, 0.2)' },
            sunset: { primary: '#ea580c', bg: '#fff7ed', sidebar: '#7c2d12', header: '#ffffff', card: '#ffffff', text: '#431407', muted: '#9a6a52', border: '#fed7aa', glow: 'rgba(234, 88, 12, 0.2)' },
            ocean: { primary: '#0891b2', bg: '#ecfeff', sidebar: '#164e63', header: '#ffffff', card: '#ffffff', text: '#083344', muted: '#5b8a99', border: '#a5f3fc', glow: 'rgba(8, 145, 178, 0.2)' },
            midnight: { primary: '#6366f1', bg: '#0f172a', sidebar: '#1e293b', header: '#0f172a', card: '#1e293b', text: '#f1f5f9', muted: '#94a3b8', border: '#334155', glow: 'rgba(99, 102, 241, 0.2)' },
            forest: { primary: '#15803d', bg: '#f0fdf4', sidebar: '#14532d', header: '#ffffff', card: '#ffffff', text: '#052e16', muted: '#4d7c62', border: '#bbf7d0', glow: 'rgba(21, 128, 61, 0.2)' },
            pink: { primary: '#ec4899', bg: '#fff5f7', sidebar: '#be185d', header: '#ffffff', card: '#ffffff', text: '#4a1034', muted: '#9f4b70', border: '#fbcfe8', glow: 'rgba(236, 72, 153, 0.2)' }
        };

        function applyTheme(key) {
            const selected = themes[key] || themes.light;
            const root = document.documentElement;
            root.style.setProperty('--primary', selected.primary);
            root.style.setProperty('--bg', selected.bg);
            root.style.setProperty('--sidebar-bg', selected.sidebar);
            root.style.setProperty('--header-bg', selected.header);
            root.style.setProperty('--card-bg', selected.card);
            root.style.setProperty('--text-main', selected.text);
            root.style.setProperty('--text-muted', selected.muted);
            root.style.setProperty('--border', selected.border);
            root.style.setProperty('--glow', selected.glow);
            document.body.setAttribute('data-theme', key);
            if (themeIcon) themeIcon.className = 'fa-solid fa-palette';
        }

        if (themeBtn) themeBtn.addEventListener('click', (e) => { e.stopPropagation(); themeModal.classList.add('active'); });
        if (closeThemeModalBtn) closeThemeModalBtn.addEventListener('click', () => themeModal.classList.remove('active'));
        document.querySelectorAll('.theme-opt').forEach(opt => {
            opt.addEventListener('click', () => {
                applyTheme(opt.dataset.theme);
                localStorage.setItem('user-theme', opt.dataset.theme);
                themeModal.classList.remove('active');
            });
        });
        document.addEventListener('click', (e) => { if (themeModal && themeModal.contains(e.target) || themeBtn?.contains(e.target)) return; themeModal.classList.remove('active'); });

        const savedTheme = localStorage.getItem('user-theme') || 'light';
        applyTheme(savedTheme);
    </script>
</body>
</html>

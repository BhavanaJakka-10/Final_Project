<?php
session_start();
include("db.php");

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Security Check
if (!isset($_SESSION['student'])) {
    header("Location: student_login.php");
    exit();
}

$id = $_SESSION['student'];

// Fetch Student Name for Header (Prepared Statement)
$query = "SELECT name FROM student WHERE id=?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $id);
$stmt->execute();
$res = $stmt->get_result();
$studentName = ($row = $res->fetch_assoc()) ? $row['name'] : "Student";

// --- HEADER DATA ---
// Fetch Announcements Count (Unread)
$notifCountQuery = "SELECT COUNT(*) as total FROM announcements a WHERE a.id NOT IN (SELECT announcement_id FROM announcement_reads WHERE student_id = ?)";
$stmt2 = $conn->prepare($notifCountQuery);
$stmt2->bind_param("s", $id);
$stmt2->execute();
$notifCount = ($res2 = $stmt2->get_result()->fetch_assoc()) ? $res2['total'] : 0;

// --- STUDY MATERIAL LOGIC ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchQuery = "";
if ($search !== '') {
    $safeSearch = "%" . mysqli_real_escape_string($conn, $search) . "%";
    $searchQuery = " AND (sm.subject LIKE '$safeSearch' OR sm.title LIKE '$safeSearch' OR sp.name LIKE '$safeSearch') ";
}

// Fetch Materials with Faculty Info
$dataQuery = "SELECT sm.*, sp.name as faculty_name 
              FROM study_materials sm 
              LEFT JOIN staff_profile sp ON sm.uploaded_by = sp.staff_id 
              WHERE 1=1 $searchQuery 
              ORDER BY sm.upload_date DESC";

$material_res = $conn->query($dataQuery);
$totalFiles = ($material_res) ? $material_res->num_rows : 0;

include('includes/student_header.php');
?>

<!-- FontAwesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* --- UNIFIED THEME VARIABLES --- */
    :root {
        --card-bg: #ffffff;
        --text-primary: #1a1a1a;
        --text-secondary: #64748b;
        --accent-color: #7c3aed;
        /* Dashboard Purple */
        --border-color: rgba(0, 0, 0, 0.08);
        --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 20px rgba(0, 0, 0, 0.08);
        --primary-blue: #3b82f6;
        --success-green: #10b981;
    }

    [data-theme='dark'],
    .dark-mode {
        --card-bg: #242424;
        --text-primary: #f8fafc;
        --text-secondary: #94a3b8;
        --border-color: rgba(255, 255, 255, 0.1);
    }

    .main-content {
        margin-top: 20px;
        /* Overlap Fix */
        padding: 30px;
        font-family: 'Inter', sans-serif;
        color: var(--text-primary);
    }

    /* --- HEADER & STATS --- */
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .page-header h1 {
        font-size: 1.85rem;
        font-weight: 800;
        margin: 0;
    }

    .total-badge {
        background: var(--card-bg);
        padding: 12px 25px;
        border-radius: 15px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .badge-icon {
        width: 40px;
        height: 40px;
        background: rgba(59, 130, 246, 0.1);
        color: var(--primary-blue);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    .total-badge p {
        font-size: 10px;
        font-weight: 800;
        color: var(--text-secondary);
        margin: 0;
        text-transform: uppercase;
    }

    .total-badge h2 {
        margin: 0;
        color: var(--text-primary);
        font-size: 1.4rem;
    }

    /* --- SEARCH SECTION --- */
    .search-card {
        background: var(--card-bg);
        padding: 20px;
        border-radius: 15px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
        margin-bottom: 30px;
    }

    .search-form {
        display: flex;
        gap: 12px;
    }

    .search-input {
        flex: 1;
        padding: 12px 20px;
        border-radius: 10px;
        border: 1px solid var(--border-color);
        background: var(--card-bg);
        color: var(--text-primary);
        font-size: 0.95rem;
        outline: none;
        transition: 0.2s;
    }

    .search-input:focus {
        border-color: var(--accent-color);
        box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.1);
    }

    .btn-search {
        padding: 12px 25px;
        background: var(--accent-color);
        color: white;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .btn-search:hover {
        background: #6d28d9;
        transform: translateY(-2px);
    }

    /* --- TABLE STYLING --- */
    .table-container {
        background: var(--card-bg);
        border-radius: 18px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-md);
        overflow: hidden;
    }

    .custom-table {
        width: 100%;
        border-collapse: collapse;
    }

    .custom-table th {
        background: rgba(0, 0, 0, 0.02);
        padding: 18px 20px;
        text-align: left;
        font-size: 0.8rem;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--border-color);
    }

    .custom-table td {
        padding: 20px;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
    }

    .custom-table tr:hover {
        background: rgba(124, 58, 237, 0.02);
    }

    /* Avatar & Badges */
    .avatar-sm {
        width: 38px;
        height: 38px;
        background: #f1f5f9;
        color: #64748b;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.75rem;
    }

    .subject-badge {
        background: #f5f3ff;
        color: #7c3aed;
        padding: 5px 12px;
        border-radius: 8px;
        font-size: 0.8rem;
        font-weight: 700;
        border: 1px solid rgba(124, 58, 237, 0.1);
    }

    .material-title {
        font-weight: 700;
        color: var(--text-primary);
        display: block;
    }

    /* View Button */
    .btn-view {
        text-decoration: none;
        padding: 10px 18px;
        background: var(--primary-blue);
        color: white;
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 600;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-view:hover {
        background: #2563eb;
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
    }

    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 15px;
        }

        .search-form {
            flex-direction: column;
        }

        .custom-table th:nth-child(2),
        .custom-table td:nth-child(2) {
            display: none;
        }
    }
</style>

<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1>Study Materials</h1>
            <p style="color: var(--text-secondary); margin-top: 5px;">Lecture notes and resources curated by your faculty.</p>
        </div>
        <div class="total-badge">
            <div class="badge-icon"><i class="fa-solid fa-folder-open"></i></div>
            <div>
                <p>Resources</p>
                <h2><?= $totalFiles ?></h2>
            </div>
        </div>
    </div>

    <!-- Search Section -->
    <div class="search-card">
        <form method="GET" class="search-form">
            <input type="text" name="search" class="search-input"
                placeholder="Search by faculty, subject or material name..."
                value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn-search">
                <i class="fa-solid fa-magnifying-glass"></i> Search
            </button>
        </form>
    </div>

    <!-- Content Table -->
    <div class="table-container">
        <div style="overflow-x: auto;">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Faculty Member</th>
                        <th>Course / Subject</th>
                        <th>Resource Name</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($material_res && $material_res->num_rows > 0): ?>
                        <?php while ($row = $material_res->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <div class="avatar-sm">
                                            <?= strtoupper(substr($row['faculty_name'] ?? 'F', 0, 2)) ?>
                                        </div>
                                        <strong style="font-weight: 600;"><?= htmlspecialchars($row['faculty_name'] ?? $row['uploaded_by']) ?></strong>
                                    </div>
                                </td>
                                <td><span class="subject-badge"><?= htmlspecialchars($row['subject']) ?></span></td>
                                <td>
                                    <span class="material-title"><?= htmlspecialchars($row['title']) ?></span>
                                    <small style="color: var(--text-secondary); font-size: 0.7rem;">
                                        <i class="fa-regular fa-calendar" style="margin-right: 4px;"></i>
                                        <?= date('M d, Y', strtotime($row['upload_date'])) ?>
                                    </small>
                                </td>
                                <td style="text-align: right;">
                                    <a href="<?= htmlspecialchars($row['file_path']) ?>" class="btn-view" target="_blank">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 80px; color: var(--text-secondary);">
                                <i class="fa-solid fa-file-circle-xmark" style="font-size: 3.5rem; margin-bottom: 20px; display: block; opacity: 0.2;"></i>
                                <span style="font-size: 1.1rem; font-weight: 500;">No study materials found.</span><br>
                                <small>Try adjusting your search criteria.</small>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
    // Smooth transition for search form
    document.querySelector('.search-form').addEventListener('submit', function() {
        const btn = this.querySelector('.btn-search');
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Searching...';
        btn.style.opacity = '0.8';
    });
</script>

<?php include('includes/student_footer.php'); ?>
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

// Fetch Notifications Count
$notifCountQuery = "SELECT COUNT(*) as total FROM announcements a WHERE a.id NOT IN (SELECT announcement_id FROM announcement_reads WHERE student_id = ?)";
$stmt2 = $conn->prepare($notifCountQuery);
$stmt2->bind_param("s", $id);
$stmt2->execute();
$notifCount = ($res2 = $stmt2->get_result()->fetch_assoc()) ? $res2['total'] : 0;

// --- QUESTION BANK LOGIC ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchQuery = "";
if ($search !== '') {
    $search = mysqli_real_escape_string($conn, $search);
    $searchQuery = " AND (qb.subject LIKE '%$search%' OR qb.title LIKE '%$search%' OR sp.name LIKE '%$search%') ";
}

$dataQuery = "SELECT qb.*, sp.name as faculty_name, sp.subject as staff_specialization 
              FROM question_bank qb 
              LEFT JOIN staff_profile sp ON qb.uploaded_by = sp.staff_id 
              WHERE 1=1 $searchQuery 
              ORDER BY qb.id DESC";

$qb_res = $conn->query($dataQuery);
$totalPapers = ($qb_res) ? $qb_res->num_rows : 0;

include('includes/student_header.php');
?>

<!-- FontAwesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    /* --- REUSED DASHBOARD THEME VARIABLES --- */
    :root {
        --card-bg: #ffffff;
        --text-primary: #1a1a1a;
        --text-secondary: #64748b;
        --accent-color: #7c3aed;
        /* Same Purple as Dashboard */
        --border-color: rgba(0, 0, 0, 0.08);
        --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 20px rgba(0, 0, 0, 0.08);
        --primary-blue: #3b82f6;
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
        /* Fix overlap */
        padding: 30px;
        font-family: 'Inter', sans-serif;
        color: var(--text-primary);
    }

    /* --- HEADER SECTION --- */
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
        text-align: center;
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
        color: var(--primary-blue);
        font-size: 1.5rem;
    }

    /* --- SEARCH FORM --- */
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
        gap: 10px;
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
    }

    .search-input:focus {
        border-color: var(--accent-color);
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
    }

    /* --- TABLE STYLING --- */
    .table-container {
        background: var(--card-bg);
        border-radius: 15px;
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
        padding: 15px 20px;
        text-align: left;
        font-size: 0.85rem;
        color: var(--text-secondary);
        text-transform: uppercase;
        border-bottom: 1px solid var(--border-color);
    }

    .custom-table td {
        padding: 18px 20px;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
        color: var(--text-primary);
    }

    .custom-table tr:hover {
        background: rgba(124, 58, 237, 0.03);
        /* Faint purple hover */
    }

    /* Badges */
    .staff-badge {
        background: #eff6ff;
        color: #3b82f6;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 700;
    }

    .subject-badge {
        background: #f5f3ff;
        color: #7c3aed;
        padding: 4px 10px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 700;
    }

    .avatar-sm {
        width: 35px;
        height: 35px;
        background: #f1f5f9;
        color: #64748b;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.75rem;
    }

    /* Action Button */
    .btn-view {
        text-decoration: none;
        padding: 8px 16px;
        background: #10b981;
        color: white;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        transition: 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-view:hover {
        background: #059669;
        transform: scale(1.05);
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

        /* Hide specialization on mobile */
    }
</style>

<main class="main-content">
    <!-- Header Section -->
    <div class="page-header">
        <div>
            <h1>Question Bank</h1>
            <p style="color: var(--text-secondary); margin-top: 5px;">Access previous year university papers uploaded by faculty.</p>
        </div>
        <div class="total-badge">
            <p>Total Papers</p>
            <h2><?= $totalPapers ?></h2>
        </div>
    </div>

    <!-- Search Section -->
    <div class="search-card">
        <form method="GET" class="search-form">
            <input type="text" name="search" class="search-input"
                placeholder="Search by faculty, subject or paper title..."
                value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn-search">
                <i class="fa-solid fa-magnifying-glass"></i> Search
            </button>
        </form>
    </div>

    <!-- Table Section -->
    <div class="table-container">
        <div style="overflow-x: auto;">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Faculty Name</th>
                        <th>Staff Subject</th>
                        <th>Paper Subject</th>
                        <th>Material Name</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($qb_res && $qb_res->num_rows > 0): ?>
                        <?php while ($row = $qb_res->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <div class="avatar-sm">
                                            <?= strtoupper(substr($row['faculty_name'] ?? 'F', 0, 2)) ?>
                                        </div>
                                        <div>
                                            <strong style="display:block;"><?= htmlspecialchars($row['faculty_name'] ?? $row['uploaded_by']) ?></strong>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="staff-badge"><?= htmlspecialchars($row['staff_specialization'] ?? 'General') ?></span></td>
                                <td><span class="subject-badge"><?= htmlspecialchars($row['subject']) ?></span></td>
                                <td>
                                    <span style="font-weight: 500;"><?= htmlspecialchars($row['title']) ?></span>
                                    <br>
                                    <small style="color: var(--text-secondary); font-size: 0.75rem;">Year: <?= htmlspecialchars($row['year']) ?></small>
                                </td>
                                <td style="text-align: right;">
                                    <a href="uploads/<?= htmlspecialchars($row['file_name']) ?>" class="btn-view" target="_blank">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 60px; color: var(--text-secondary);">
                                <i class="fa-solid fa-folder-open" style="font-size: 3rem; margin-bottom: 15px; display: block; opacity: 0.3;"></i>
                                No question papers found matching your criteria.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
    // Placeholder for any JS interactions (Search feedback, etc)
    document.querySelector('.search-input').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            document.querySelector('.search-form').submit();
        }
    });
</script>

<?php include('includes/student_footer.php'); ?>
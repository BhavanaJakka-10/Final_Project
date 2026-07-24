<?php
session_start();
include("db.php");

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['student'])) {
    header("Location: student_login.php");
    exit();
}

$id = $_SESSION['student'];

// Fetch Student Name (Prepared Statement)
$query = "SELECT name FROM student WHERE id=?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $id);
$stmt->execute();
$res = $stmt->get_result();
$studentName = ($row = $res->fetch_assoc()) ? $row['name'] : "Student";

// --- HEADER DATA ---
$notifCountQuery = "SELECT COUNT(*) as total FROM announcements a WHERE a.id NOT IN (SELECT announcement_id FROM announcement_reads WHERE student_id = ?)";
$stmt2 = $conn->prepare($notifCountQuery);
$stmt2->bind_param("s", $id);
$stmt2->execute();
$notifCount = ($res2 = $stmt2->get_result()->fetch_assoc()) ? $res2['total'] : 0;

// --- SYLLABUS LOGIC ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$searchParam = "%$search%";
$searchQuery = "";
if ($search !== '') {
    $searchQuery = " WHERE staff_name LIKE ? OR subject LIKE ? ";
}

// Fetch Records with Pagination
$countQuery = "SELECT COUNT(*) as total FROM syllabus" . $searchQuery;
$stmt3 = $conn->prepare($countQuery);
if ($search !== '') $stmt3->bind_param("ss", $searchParam, $searchParam);
$stmt3->execute();
$totalRecords = $stmt3->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRecords / $limit);

$dataQuery = "SELECT * FROM syllabus" . $searchQuery . " ORDER BY upload_date DESC LIMIT ? OFFSET ?";
$stmt4 = $conn->prepare($dataQuery);
if ($search !== '') {
    $stmt4->bind_param("ssii", $searchParam, $searchParam, $limit, $offset);
} else {
    $stmt4->bind_param("ii", $limit, $offset);
}
$stmt4->execute();
$syllabus_res = $stmt4->get_result();

$totalSubjects = $conn->query("SELECT COUNT(DISTINCT subject) as total FROM syllabus")->fetch_assoc()['total'];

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
        /* Fix Overlap */
        padding: 30px;
        font-family: 'Inter', sans-serif;
        color: var(--text-primary);
    }

    /* --- PAGE HEADER --- */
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

    .sub-title {
        color: var(--text-secondary);
        margin-top: 5px;
    }

    .stats-badge {
        background: var(--card-bg);
        padding: 12px 22px;
        border-radius: 15px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
        text-align: center;
    }

    .stats-badge p {
        font-size: 10px;
        font-weight: 800;
        color: var(--text-secondary);
        margin: 0;
        text-transform: uppercase;
    }

    .stats-badge h2 {
        margin: 0;
        color: var(--primary-blue);
        font-size: 1.5rem;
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

    .btn-primary {
        padding: 12px 25px;
        background: var(--accent-color);
        color: white;
        border: none;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: 0.2s;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .btn-primary:hover {
        background: #6d28d9;
        transform: translateY(-2px);
    }

    .btn-clear {
        padding: 12px 20px;
        background: var(--text-secondary);
        color: white;
        border-radius: 10px;
        text-decoration: none;
        font-weight: 600;
    }

    /* --- TABLE SECTION --- */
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

    .subject-name {
        font-weight: 700;
        color: var(--text-primary);
    }

    .faculty-cell {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .avatar-circle {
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

    .date-text {
        color: var(--text-secondary);
        font-size: 0.85rem;
    }

    .btn-download {
        text-decoration: none;
        padding: 8px 16px;
        background: var(--primary-blue);
        color: white;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        transition: 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-download:hover {
        background: #2563eb;
        transform: scale(1.05);
    }

    /* --- PAGINATION --- */
    .pagination {
        margin-top: 25px;
        display: flex;
        justify-content: center;
        gap: 8px;
    }

    .page-link {
        padding: 8px 16px;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        text-decoration: none;
        color: var(--text-primary);
        font-weight: 600;
    }

    .page-link.active {
        background: var(--accent-color);
        color: white;
        border-color: var(--accent-color);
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

        .custom-table th:nth-child(3),
        .custom-table td:nth-child(3) {
            display: none;
        }
    }
</style>

<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1>Course Syllabus</h1>
            <p class="sub-title">Download and review your academic curriculum for this semester.</p>
        </div>
        <div class="stats-badge">
            <p>Total Subjects</p>
            <h2><?= $totalSubjects ?></h2>
        </div>
    </div>

    <!-- Search Card -->
    <div class="search-card">
        <form method="GET" class="search-form">
            <input type="text" name="search" class="search-input"
                placeholder="Search by subject or faculty name..."
                value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-magnifying-glass"></i> Search
            </button>
            <?php if ($search): ?>
                <a href="student_syllabus.php" class="btn-clear">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Table Container -->
    <div class="table-container">
        <div style="overflow-x: auto;">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Subject Name</th>
                        <th>Faculty In-charge</th>
                        <th>Upload Date</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($syllabus_res->num_rows > 0): ?>
                        <?php while ($row = $syllabus_res->fetch_assoc()): ?>
                            <tr>
                                <td><span class="subject-name"><?= htmlspecialchars($row['subject']) ?></span></td>
                                <td>
                                    <div class="faculty-cell">
                                        <div class="avatar-circle">
                                            <?= strtoupper(substr($row['staff_name'], 0, 2)) ?>
                                        </div>
                                        <span><?= htmlspecialchars($row['staff_name']) ?></span>
                                    </div>
                                </td>
                                <td><span class="date-text"><?= date('M d, Y', strtotime($row['upload_date'])) ?></span></td>
                                <td style="text-align: right;">
                                    <a href="<?= htmlspecialchars($row['file_path']) ?>" class="btn-download" target="_blank">
                                        <i class="fa-solid fa-file-pdf"></i> PDF
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 60px; color: var(--text-secondary);">
                                <i class="fa-solid fa-book-open" style="font-size: 3rem; opacity: 0.2; display: block; margin-bottom: 15px;"></i>
                                No syllabus records found matching your search.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
                    class="page-link <?= ($i == $page) ? 'active' : '' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</main>

<script>
    // UX: Add loading state to button when searching
    document.querySelector('.search-form').addEventListener('submit', function() {
        const btn = this.querySelector('.btn-primary');
        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Searching...';
    });
</script>

<?php include('includes/student_footer.php'); ?>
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

// Fetch Student Queries & Nested Replies
$queriesQuery = "SELECT * FROM queries WHERE student_id = ? ORDER BY created_at DESC";
$stmt3 = $conn->prepare($queriesQuery);
$stmt3->bind_param("s", $id);
$stmt3->execute();
$queriesResult = $stmt3->get_result();

$queriesList = [];
if ($queriesResult) {
    while ($q = $queriesResult->fetch_assoc()) {
        $qId = $q['id'];
        $q['replies'] = [];

        // Fetch replies for this query
        $repliesResult = $conn->query("SELECT qr.*, sp.name AS staff_name FROM query_replies qr LEFT JOIN staff_profile sp ON qr.staff_id = sp.staff_id WHERE qr.query_id = $qId ORDER BY qr.replied_at ASC");
        if ($repliesResult) {
            while ($r = $repliesResult->fetch_assoc()) {
                $q['replies'][] = $r;
            }
        }
        $queriesList[] = $q;
    }
}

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
        --border-color: rgba(0, 0, 0, 0.08);
        --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 20px rgba(0, 0, 0, 0.08);
        --pending-color: #f59e0b;
        --success-color: #10b981;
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

    /* --- HEADER SECTION --- */
    .dashboard-header-flex {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .greeting-h1 {
        font-size: 1.85rem;
        font-weight: 800;
        margin: 0;
    }

    .sub-text {
        color: var(--text-secondary);
        margin-top: 5px;
    }

    .btn-raise {
        padding: 12px 24px;
        background: var(--accent-color);
        color: white;
        border-radius: 12px;
        text-decoration: none;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 10px;
        transition: 0.3s;
        box-shadow: 0 4px 12px rgba(124, 58, 237, 0.2);
    }

    .btn-raise:hover {
        background: #6d28d9;
        transform: translateY(-2px);
    }

    /* --- FILTERS --- */
    .filter-card {
        background: var(--card-bg);
        padding: 15px 25px;
        border-radius: 15px;
        border: 1px solid var(--border-color);
        margin-bottom: 30px;
        display: flex;
        gap: 20px;
        align-items: center;
    }

    .filter-group {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .filter-group label {
        font-size: 0.85rem;
        font-weight: 700;
        color: var(--text-secondary);
    }

    .filter-select {
        padding: 8px 15px;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        background: var(--card-bg);
        color: var(--text-primary);
        outline: none;
        font-size: 0.9rem;
    }

    /* --- QUERY CARDS --- */
    .query-card {
        background: var(--card-bg);
        border-radius: 18px;
        border: 1px solid var(--border-color);
        box-shadow: var(--shadow-sm);
        margin-bottom: 25px;
        overflow: hidden;
        transition: 0.3s;
    }

    .query-card:hover {
        box-shadow: var(--shadow-md);
        border-color: var(--accent-color);
    }

    .query-header {
        padding: 20px 25px;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .category-tag {
        padding: 5px 12px;
        border-radius: 6px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
    }

    /* Category Colors */
    .category-questionbank {
        background: #eff6ff;
        color: #3b82f6;
    }

    .category-syllabus {
        background: #f5f3ff;
        color: #7c3aed;
    }

    .category-timetable {
        background: #fffbeb;
        color: #d97706;
    }

    .category-other {
        background: #f1f5f9;
        color: #64748b;
    }

    .status-badge {
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 800;
    }

    .status-pending {
        background: rgba(245, 158, 11, 0.1);
        color: var(--pending-color);
    }

    .status-answered {
        background: rgba(16, 185, 129, 0.1);
        color: var(--success-color);
    }

    .query-content {
        padding: 25px;
    }

    .query-subject {
        font-size: 1.1rem;
        font-weight: 800;
        margin: 0 0 10px 0;
        color: var(--text-primary);
    }

    .query-msg {
        color: var(--text-secondary);
        line-height: 1.6;
        margin: 0;
    }

    /* --- REPLIES SECTION --- */
    .replies-container {
        background: rgba(0, 0, 0, 0.02);
        padding: 20px 25px;
        border-top: 1px solid var(--border-color);
    }

    .reply-item {
        background: var(--card-bg);
        padding: 15px;
        border-radius: 12px;
        margin-bottom: 15px;
        border-left: 4px solid var(--accent-color);
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02);
    }

    .reply-header {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        font-size: 0.8rem;
    }

    .reply-staff {
        font-weight: 800;
        color: var(--accent-color);
    }

    .reply-date {
        color: var(--text-secondary);
    }

    .reply-text {
        margin: 0;
        font-size: 0.95rem;
        color: var(--text-primary);
        line-height: 1.5;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 80px 20px;
        color: var(--text-secondary);
    }

    @media (max-width: 768px) {
        .dashboard-header-flex {
            flex-direction: column;
            align-items: flex-start;
            gap: 20px;
        }

        .filter-card {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>

<main class="main-content">
    <!-- Perfect First Line Header -->
    <div class="dashboard-header-flex">
        <div>
            <h1 class="greeting-h1">Queries & Support</h1>
            <p class="sub-text">Raised queries to staff and check reply messages.</p>
        </div>
        <a href="student_raise_queries.php" class="btn-raise">
            <i class="fa-solid fa-plus"></i> Raise Query
        </a>
    </div>

    <!-- Filters Section -->
    <div class="filter-card">
        <div class="filter-group">
            <label>Category:</label>
            <select id="categoryFilter" class="filter-select" onchange="filterQueries()">
                <option value="all">All Categories</option>
                <option value="questionbank">Question Bank</option>
                <option value="syllabus">Syllabus</option>
                <option value="timetable">Timetable</option>
                <option value="other">Other</option>
            </select>
        </div>
        <div class="filter-group">
            <label>Status:</label>
            <select id="statusFilter" class="filter-select" onchange="filterQueries()">
                <option value="all">All Statuses</option>
                <option value="pending">Pending</option>
                <option value="answered">Answered</option>
            </select>
        </div>
    </div>

    <!-- Queries List -->
    <div id="queriesListContainer">
        <?php if (!empty($queriesList)): ?>
            <?php foreach ($queriesList as $q): ?>
                <div class="query-card" data-category="<?= htmlspecialchars($q['category']) ?>" data-status="<?= htmlspecialchars($q['status']) ?>">
                    <div class="query-header">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <span class="category-tag category-<?= htmlspecialchars($q['category']) ?>">
                                <?= htmlspecialchars($q['category'] == 'questionbank' ? 'Question Bank' : ucfirst($q['category'])) ?>
                            </span>
                            <span class="status-badge status-<?= htmlspecialchars($q['status']) ?>">
                                <i class="fa-solid <?= $q['status'] == 'answered' ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                                <?= htmlspecialchars(ucfirst($q['status'])) ?>
                            </span>
                        </div>
                        <span style="font-size: 0.8rem; color: var(--text-secondary);">
                            <?= date('M d, Y h:i A', strtotime($q['created_at'])) ?>
                        </span>
                    </div>

                    <div class="query-content">
                        <?php if (!empty($q['subject'])): ?>
                            <h3 class="query-subject"><?= htmlspecialchars($q['subject']) ?></h3>
                        <?php endif; ?>
                        <p class="query-msg"><?= nl2br(htmlspecialchars($q['message'])) ?></p>
                    </div>

                    <!-- Conversation/Replies -->
                    <div class="replies-container">
                        <h4 style="font-size: 0.85rem; font-weight: 800; margin-bottom: 15px; color: var(--text-secondary);">
                            <i class="fa-solid fa-comments"></i> Conversation History
                        </h4>

                        <?php if (!empty($q['replies'])): ?>
                            <?php foreach ($q['replies'] as $reply): ?>
                                <div class="reply-item">
                                    <div class="reply-header">
                                        <span class="reply-staff"><i class="fa-solid fa-user-tie"></i> <?= htmlspecialchars($reply['staff_name']) ?></span>
                                        <span class="reply-date"><?= date('M d, h:i A', strtotime($reply['replied_at'])) ?></span>
                                    </div>
                                    <p class="reply-text"><?= nl2br(htmlspecialchars($reply['reply'])) ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="display:flex; align-items:center; gap:10px; color: var(--text-secondary); font-size: 0.85rem; padding: 5px;">
                                <i class="fa-solid fa-spinner fa-spin"></i>
                                <span>Staff review in progress. You will be notified of any updates.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <i class="fa-solid fa-clipboard-question" style="font-size: 4rem; opacity: 0.2; display: block; margin-bottom: 20px;"></i>
                <h2>No queries found</h2>
                <p>Have a question? Click the "Raise Query" button to get assistance from faculty.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
    function filterQueries() {
        const category = document.getElementById('categoryFilter').value;
        const status = document.getElementById('statusFilter').value;
        const cards = document.querySelectorAll('.query-card');

        cards.forEach(card => {
            const cardCat = card.getAttribute('data-category');
            const cardStat = card.getAttribute('data-status');

            const catMatch = (category === 'all' || category === cardCat);
            const statMatch = (status === 'all' || status === cardStat);

            if (catMatch && statMatch) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    }
</script>

<?php include('includes/student_footer.php'); ?>
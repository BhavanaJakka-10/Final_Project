<?php
session_start();
include('db.php');

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['student'])) {
    header('Location: student_login.php');
    exit();
}
$id = $_SESSION['student'];

// Fetch Student Name
$query = "SELECT name FROM student WHERE id='$id'";
$result = mysqli_query($conn, $query);
$studentName = ($result && $row = mysqli_fetch_assoc($result)) ? $row['name'] : "Student";

// --- LIBRARY LOGIC ---
$rater_id = isset($_SESSION['student']) ? 'student_' . $_SESSION['student'] : (isset($_SESSION['staff']) ? 'staff_' . $_SESSION['staff'] : (isset($_SESSION['staff_id']) ? 'staff_' . $_SESSION['staff_id'] : 'guest'));
$raterEsc = mysqli_real_escape_string($conn, $rater_id);

// Fetch favorites
$favIds = [];
$favRes = mysqli_query($conn, "SELECT resource_id FROM library_favorites WHERE rater_id='$raterEsc'");
if ($favRes) {
    while ($favRow = mysqli_fetch_assoc($favRes)) {
        $favIds[] = $favRow['resource_id'];
    }
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$subject_filter = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;
$show_favs = isset($_GET['favorites']) && $_GET['favorites'] == '1';

// Trending Resources
$trendingResult = mysqli_query($conn, "SELECT r.*, s.subject_name,
    (SELECT AVG(rating) FROM library_ratings WHERE resource_id = r.id) as avg_rating,
    (SELECT COUNT(*) FROM library_ratings WHERE resource_id = r.id) as rating_count
    FROM library_resources r
    LEFT JOIN library_subjects s ON r.subject_id = s.subject_id
    WHERE r.status = 'approved'
    ORDER BY r.downloads_count DESC, r.views_count DESC
    LIMIT 4");

// Main Gallery SQL
$sql = "SELECT r.*, s.subject_name,
    (SELECT AVG(rating) FROM library_ratings WHERE resource_id = r.id) as avg_rating,
    (SELECT COUNT(*) FROM library_ratings WHERE resource_id = r.id) as rating_count
    FROM library_resources r
    LEFT JOIN library_subjects s ON r.subject_id = s.subject_id
    WHERE r.status = 'approved'";

if ($search !== '') {
    $searchEsc = mysqli_real_escape_string($conn, $search);
    $sql .= " AND (r.title LIKE '%$searchEsc%' OR r.description LIKE '%$searchEsc%')";
}
if ($subject_filter > 0) {
    $sql .= " AND r.subject_id = $subject_filter";
}
if ($show_favs) {
    if (count($favIds) > 0) {
        $sql .= " AND r.id IN (" . implode(',', array_map('intval', $favIds)) . ")";
    } else {
        $sql .= " AND 1=0";
    }
}
$sql .= " ORDER BY r.created_at DESC";

$result = mysqli_query($conn, $sql);
$totalInView = mysqli_num_rows($result);
$subjectsResult = mysqli_query($conn, "SELECT * FROM library_subjects ORDER BY subject_name");

// Header Stats
$notifCountQuery = "SELECT COUNT(*) as total FROM announcements a WHERE a.id NOT IN (SELECT announcement_id FROM announcement_reads WHERE student_id = '$id')";
$notifCount = ($res = $conn->query($notifCountQuery)) ? $res->fetch_assoc()['total'] : 0;

include('includes/student_header.php');
?>

<!-- FontAwesome & PDF.js -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>

<style>
    /* --- UNIFIED DASHBOARD THEME --- */
    :root {
        --card-bg: #ffffff;
        --text-primary: #1e293b;
        --text-secondary: #64748b;
        --accent-color: #6366f1;
        --border-color: #e2e8f0;
        --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.03);
        --shadow-md: 0 10px 25px -5px rgba(99, 102, 241, 0.12);
        --star-yellow: #f59e0b;
        --input-bg: #f8fafc;
    }

    [data-theme='dark'],
    .dark-mode {
        --card-bg: #1e293b;
        --text-primary: #f8fafc;
        --text-secondary: #94a3b8;
        --border-color: #334155;
        --input-bg: #0f172a;
        --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .main-content {
        margin-top: 20px;
        padding: 30px;
        font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
        color: var(--text-primary);
    }

    /* --- HEADER SECTION --- */
    .dashboard-header-flex {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 1px solid var(--border-color);
    }

    .greeting-h1 {
        font-size: 1.85rem;
        font-weight: 800;
        margin: 0;
        letter-spacing: -0.5px;
    }

    .stats-badge {
        background: var(--card-bg);
        padding: 10px 22px;
        border-radius: 14px;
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
        letter-spacing: 0.5px;
    }

    .stats-badge h2 {
        margin: 2px 0 0 0;
        color: var(--accent-color);
        font-size: 1.5rem;
        font-weight: 800;
    }

    /* --- PROFESSIONAL MIDDLE SECTION --- */
    .library-control-bar {
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        padding: 12px;
        border-radius: 20px;
        box-shadow: var(--shadow-sm);
        margin-bottom: 30px;
        display: flex;
        flex-wrap: wrap;
        gap: 15px;
        align-items: center;
        justify-content: space-between;
    }

    .view-tabs {
        display: flex;
        gap: 8px;
    }

    .tab-btn {
        padding: 10px 20px;
        border-radius: 12px;
        text-decoration: none;
        font-size: 0.85rem;
        font-weight: 700;
        background: var(--input-bg);
        border: 1px solid var(--border-color);
        color: var(--text-secondary);
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .tab-btn:hover {
        color: var(--accent-color);
        border-color: var(--accent-color);
    }

    .tab-btn.active {
        background: var(--accent-color);
        color: white;
        border-color: var(--accent-color);
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
    }

    .filter-form {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-grow: 1;
        max-width: 650px;
    }

    .search-input-wrap {
        position: relative;
        flex-grow: 1;
    }

    .search-input-wrap i {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-secondary);
        font-size: 14px;
    }

    .search-input-wrap input {
        width: 100%;
        padding: 10px 14px 10px 40px;
        border-radius: 12px;
        border: 1px solid var(--border-color);
        background: var(--input-bg);
        color: var(--text-primary);
        font-size: 0.88rem;
        outline: none;
        transition: 0.2s;
    }

    .search-input-wrap input:focus {
        border-color: var(--accent-color);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
    }

    .subject-select {
        padding: 10px 14px;
        border-radius: 12px;
        border: 1px solid var(--border-color);
        background: var(--input-bg);
        color: var(--text-primary);
        font-size: 0.88rem;
        outline: none;
        cursor: pointer;
    }

    .btn-search {
        background: var(--accent-color);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 12px;
        cursor: pointer;
        font-weight: 700;
        font-size: 0.88rem;
        transition: 0.2s;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .btn-search:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }

    /* --- SECTION TITLES --- */
    .section-title {
        font-size: 1.15rem;
        font-weight: 800;
        margin: 35px 0 18px;
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--text-primary);
    }

    /* --- TRENDING HORIZONTAL ROW --- */
    .trending-container {
        display: flex;
        gap: 20px;
        overflow-x: auto;
        padding-bottom: 15px;
        margin-bottom: 25px;
    }

    .trending-container::-webkit-scrollbar {
        height: 6px;
    }
    .trending-container::-webkit-scrollbar-thumb {
        background: var(--border-color);
        border-radius: 10px;
    }

    /* --- CARDS GRID --- */
    .resource-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 24px;
    }

    .lib-card {
        background: var(--card-bg);
        border-radius: 20px;
        border: 1px solid var(--border-color);
        padding: 20px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: var(--shadow-sm);
    }

    .lib-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
        border-color: var(--accent-color);
    }

    .thumb-wrapper {
        width: 100%;
        height: 165px;
        background: var(--input-bg);
        border-radius: 14px;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        border: 1px solid var(--border-color);
        position: relative;
    }

    .pdf-thumb {
        max-width: 100%;
        max-height: 100%;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    }

    .fav-btn {
        position: absolute;
        top: 15px;
        right: 15px;
        background: var(--card-bg);
        border: 1px solid var(--border-color);
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        z-index: 10;
        transition: all 0.2s ease;
        color: var(--text-secondary);
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .fav-btn:hover, .fav-btn.favorited {
        color: #ef4444;
        border-color: #ef4444;
        background: rgba(239, 68, 68, 0.08);
    }

    .subject-tag {
        font-size: 0.72rem;
        font-weight: 800;
        color: var(--accent-color);
        background: rgba(99, 102, 241, 0.1);
        padding: 4px 10px;
        border-radius: 8px;
        align-self: flex-start;
        margin-bottom: 10px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .lib-card h3 {
        font-size: 1.05rem;
        font-weight: 800;
        margin: 0 0 6px 0;
        color: var(--text-primary);
        line-height: 1.35;
    }

    .lib-card p {
        font-size: 0.85rem;
        color: var(--text-secondary);
        margin-bottom: 12px;
        line-height: 1.5;
        flex-grow: 1;
    }

    .stars-row {
        color: var(--star-yellow);
        font-size: 0.85rem;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .card-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 12px;
        border-top: 1px solid var(--border-color);
    }

    .stats-text {
        font-size: 0.78rem;
        color: var(--text-secondary);
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .view-link {
        text-decoration: none;
        background: var(--accent-color);
        color: white;
        padding: 8px 16px;
        border-radius: 10px;
        font-size: 0.8rem;
        font-weight: 700;
        transition: 0.2s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .view-link:hover {
        opacity: 0.9;
        transform: translateY(-1px);
    }

    @media (max-width: 900px) {
        .library-control-bar {
            flex-direction: column;
            align-items: stretch;
        }
        .filter-form {
            flex-direction: column;
            max-width: 100%;
        }
    }
</style>

<main class="main-content">
    <!-- Header -->
    <div class="dashboard-header-flex">
        <div>
            <h1 class="greeting-h1">📚 Virtual Library</h1>
            <p style="color: var(--text-secondary); margin-top: 5px; font-size: 0.95rem;">Explore and download academic resources, research papers, and guides.</p>
        </div>
        <div class="stats-badge">
            <p>Total Resources</p>
            <h2><?= $totalInView ?></h2>
        </div>
    </div>

    <!-- Navigation Bar & Search Filters -->
    <div class="library-control-bar">
        <div class="view-tabs">
            <a href="student_library.php" class="tab-btn <?= !$show_favs ? 'active' : ''; ?>">
                <i class="fa-solid fa-book"></i> All Resources
            </a>
            <a href="?favorites=1" class="tab-btn <?= $show_favs ? 'active' : ''; ?>">
                <i class="fa-solid fa-heart"></i> Favorites (<?= count($favIds); ?>)
            </a>
        </div>

        <form class="filter-form" method="GET">
            <?php if ($show_favs): ?><input type="hidden" name="favorites" value="1"><?php endif; ?>
            
            <div class="search-input-wrap">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" placeholder="Search resources by title or keyword..." value="<?= htmlspecialchars($search); ?>">
            </div>

            <select name="subject_id" class="subject-select">
                <option value="0">All Subjects</option>
                <?php mysqli_data_seek($subjectsResult, 0);
                while ($subj = mysqli_fetch_assoc($subjectsResult)): ?>
                    <option value="<?= $subj['subject_id']; ?>" <?= ($subject_filter == $subj['subject_id']) ? 'selected' : ''; ?>>
                        <?= htmlspecialchars($subj['subject_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <button type="submit" class="btn-search">
                <i class="fa-solid fa-filter"></i> Search
            </button>
        </form>
    </div>

    <!-- Trending Section -->
    <?php if (!$show_favs && mysqli_num_rows($trendingResult) > 0): ?>
        <h2 class="section-title"><i class="fa-solid fa-fire" style="color: #ef4444;"></i> Trending This Week</h2>
        <div class="trending-container">
            <?php while ($t = mysqli_fetch_assoc($trendingResult)): ?>
                <div class="lib-card" style="min-width: 280px; max-width: 300px;">
                    <div class="thumb-wrapper">
                        <canvas class="pdf-thumb" data-pdf="library_only/download.php?id=<?= $t['id']; ?>&preview=1"></canvas>
                    </div>
                    <span class="subject-tag"><?= htmlspecialchars($t['subject_name'] ?? 'General'); ?></span>
                    <h3><?= htmlspecialchars($t['title']); ?></h3>
                    <div class="card-footer">
                        <span class="stats-text"><i class="fa-solid fa-download" style="color: var(--accent-color);"></i> <?= $t['downloads_count']; ?> downloads</span>
                        <a href="library_only/view.php?id=<?= $t['id']; ?>" class="view-link">Read <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php endif; ?>

    <!-- Main Resource Grid -->
    <h2 class="section-title">
        <?= $show_favs ? '<i class="fa-solid fa-heart" style="color:#ef4444;"></i> Favorited Items' : '<i class="fa-solid fa-layer-group" style="color:var(--accent-color);"></i> All Documents'; ?>
    </h2>

    <div class="resource-grid">
        <?php if (mysqli_num_rows($result) === 0): ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 80px 20px; background: var(--card-bg); border-radius: 20px; border: 1px solid var(--border-color);">
                <i class="fa-solid fa-book-open" style="font-size: 3rem; color: var(--text-secondary); opacity: 0.3; margin-bottom: 15px; display: block;"></i>
                <h3 style="font-size: 1.1rem; color: var(--text-primary); font-weight: 700;"><?= $show_favs ? "You haven't favorited any resource yet." : "No matching resources found."; ?></h3>
            </div>
        <?php else: ?>
            <?php while ($row = mysqli_fetch_assoc($result)):
                $isFav = in_array($row['id'], $favIds);
                $avg = $row['avg_rating'] ? round($row['avg_rating'], 1) : 0;
                $cnt = $row['rating_count'];
            ?>
                <div class="lib-card">
                    <button class="fav-btn <?= $isFav ? 'favorited' : ''; ?>" data-id="<?= $row['id']; ?>" onclick="toggleFavorite(this)">
                        <i class="fa-<?= $isFav ? 'solid' : 'regular'; ?> fa-heart"></i>
                    </button>

                    <div>
                        <div class="thumb-wrapper">
                            <canvas class="pdf-thumb" data-pdf="library_only/download.php?id=<?= $row['id']; ?>&preview=1"></canvas>
                        </div>

                        <span class="subject-tag"><?= htmlspecialchars($row['subject_name'] ?? 'General'); ?></span>
                        <h3><?= htmlspecialchars($row['title']); ?></h3>
                        <p><?= htmlspecialchars(substr($row['description'], 0, 75)); ?>...</p>

                        <div class="stars-row">
                            <?php if ($avg > 0): ?>
                                <span><?= str_repeat('★', round($avg)) . str_repeat('☆', 5 - round($avg)) ?></span>
                                <span style="font-size: 0.75rem; color: var(--text-secondary); font-weight: 700;">(<?= $avg ?>)</span>
                            <?php else: ?>
                                <span style="font-size: 0.75rem; color: var(--text-secondary);">No ratings yet</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card-footer">
                        <span class="stats-text">
                            <span><i class="fa-regular fa-eye"></i> <?= $row['views_count']; ?></span>
                            <span><i class="fa-solid fa-download"></i> <?= $row['downloads_count']; ?></span>
                        </span>
                        <a href="library_only/view.php?id=<?= $row['id']; ?>" class="view-link">View PDF</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</main>

<script>
    // Global Worker for PDF.js preview rendering
    if (typeof pdfjsLib !== 'undefined') {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        document.querySelectorAll('.pdf-thumb').forEach(canvas => {
            const url = canvas.getAttribute('data-pdf');
            if (url) {
                pdfjsLib.getDocument(url).promise.then(pdf => {
                    pdf.getPage(1).then(page => {
                        const viewport = page.getViewport({ scale: 0.35 });
                        canvas.width = viewport.width;
                        canvas.height = viewport.height;
                        page.render({ canvasContext: canvas.getContext('2d'), viewport: viewport });
                    });
                }).catch(err => console.log('Thumbnail load:', err));
            }
        });
    }

    // Toggle Favorite function
    function toggleFavorite(btn) {
        const resourceId = btn.getAttribute('data-id');
        fetch('library_only/favorite.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'resource_id=' + resourceId
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                btn.classList.toggle('favorited', data.favorited);
                const icon = btn.querySelector('i');
                if (data.favorited) {
                    icon.className = 'fa-solid fa-heart';
                } else {
                    icon.className = 'fa-regular fa-heart';
                }
            }
        });
    }
</script>

<?php include('includes/student_footer.php'); ?>
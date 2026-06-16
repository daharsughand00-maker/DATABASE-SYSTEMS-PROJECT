<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('freelancer');
require_once __DIR__ . '/../includes/db.php';

$freelancerId = (int) $_SESSION['user_id'];

$keyword   = trim($_GET['keyword'] ?? '');
$category  = trim($_GET['category'] ?? '');
$budgetMin = trim($_GET['budget_min'] ?? '');
$budgetMax = trim($_GET['budget_max'] ?? '');
$sort      = $_GET['sort'] ?? 'newest';

$catStmt = $pdo->query(
    "SELECT DISTINCT category FROM jobs WHERE category IS NOT NULL AND category != '' ORDER BY category"
);
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT j.*, u.full_name AS client_name
        FROM jobs j
        JOIN users u ON j.client_id = u.user_id
        WHERE j.status = 'open'
        AND j.job_id NOT IN (
            SELECT job_id FROM applications WHERE freelancer_id = ?
        )";
$params = [$freelancerId];

if ($keyword !== '') {
    $sql .= ' AND (j.title LIKE ? OR j.description LIKE ?)';
    $likeKeyword = '%' . $keyword . '%';
    $params[] = $likeKeyword;
    $params[] = $likeKeyword;
}

if ($category !== '') {
    $sql .= ' AND j.category = ?';
    $params[] = $category;
}

if ($budgetMin !== '' && is_numeric($budgetMin)) {
    $sql .= ' AND j.budget >= ?';
    $params[] = (float) $budgetMin;
}

if ($budgetMax !== '' && is_numeric($budgetMax)) {
    $sql .= ' AND j.budget <= ?';
    $params[] = (float) $budgetMax;
}

$orderBy = match ($sort) {
    'budget_high' => 'j.budget DESC',
    'budget_low'  => 'j.budget ASC',
    'deadline'    => 'j.deadline ASC',
    default       => 'j.created_at DESC',
};

$sql .= ' ORDER BY ' . $orderBy;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();
$resultCount = count($jobs);

$pageTitle = 'Browse Jobs';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Browse Open Jobs</h1>
        <a href="<?= e(base_url('freelancer/my_applications.php')) ?>" class="btn btn-outline">My Applications</a>
    </div>

    <div class="card search-filter-card">
        <form method="GET" action="browse_jobs.php" class="search-filter-form">
            <div class="search-filter-row">
                <input type="text" name="keyword" placeholder="Search by title or keyword" value="<?= e($keyword) ?>">
                <select name="category">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="budget_min" placeholder="Min Budget" value="<?= e($budgetMin) ?>" min="0" step="0.01">
                <input type="number" name="budget_max" placeholder="Max Budget" value="<?= e($budgetMax) ?>" min="0" step="0.01">
                <select name="sort">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="budget_high" <?= $sort === 'budget_high' ? 'selected' : '' ?>>Budget: High to Low</option>
                    <option value="budget_low" <?= $sort === 'budget_low' ? 'selected' : '' ?>>Budget: Low to High</option>
                    <option value="deadline" <?= $sort === 'deadline' ? 'selected' : '' ?>>Deadline: Soonest</option>
                </select>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="<?= e(base_url('freelancer/browse_jobs.php')) ?>" class="btn btn-outline">Clear</a>
            </div>
        </form>
    </div>

    <p class="result-count">Showing <?= $resultCount ?> job<?= $resultCount !== 1 ? 's' : '' ?></p>

    <?php if (empty($jobs)): ?>
        <div class="empty-state card">
            <p>No jobs match your search criteria.</p>
            <a href="<?= e(base_url('freelancer/browse_jobs.php')) ?>" class="btn btn-outline">Clear Filters</a>
        </div>
    <?php else: ?>
        <div class="jobs-grid">
            <?php foreach ($jobs as $job): ?>
                <div class="job-card">
                    <div class="job-card-header">
                        <span class="job-category"><?= e($job['category']) ?></span>
                        <span class="job-budget"><?= e(format_money((float) $job['budget'])) ?></span>
                    </div>
                    <h3><?= e($job['title']) ?></h3>
                    <p class="job-excerpt"><?= e(truncate($job['description'], 120)) ?></p>
                    <div class="job-card-meta">
                        <span>📅 <?= e(format_date($job['deadline'])) ?></span>
                        <span>👤 <?= e($job['client_name']) ?></span>
                    </div>
                    <a href="<?= e(base_url('freelancer/apply_job.php?job_id=' . $job['job_id'])) ?>" class="btn btn-primary btn-block">Apply Now</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

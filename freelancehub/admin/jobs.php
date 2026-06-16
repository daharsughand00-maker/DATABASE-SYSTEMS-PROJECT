<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('admin');
require_once __DIR__ . '/../includes/db.php';

$statusFilter = $_GET['status'] ?? '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jobId = (int) ($_POST['job_id'] ?? 0);
    if ($jobId > 0) {
        $deleteStmt = $pdo->prepare('DELETE FROM jobs WHERE job_id = ?');
        $deleteStmt->execute([$jobId]);
        $message = 'Job deleted successfully.';
    }
}

$sql = 'SELECT j.job_id, j.title, j.budget, j.status, j.created_at,
               u.full_name AS client_name,
               COALESCE(v.total_applications, 0) AS app_count
        FROM jobs j
        JOIN users u ON j.client_id = u.user_id
        LEFT JOIN view_job_stats v ON j.job_id = v.job_id
        WHERE 1=1';
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, ['open', 'in_progress', 'completed'], true)) {
    $sql .= ' AND j.status = ?';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY j.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$pageTitle = 'Manage Jobs';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Jobs</h1>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="card search-filter-card">
        <form method="GET" action="jobs.php" class="search-filter-form">
            <div class="search-filter-row">
                <select name="status">
                    <option value="">All Statuses</option>
                    <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Open</option>
                    <option value="in_progress" <?= $statusFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
                </select>
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="<?= e(base_url('admin/jobs.php')) ?>" class="btn btn-outline">Clear</a>
            </div>
        </form>
    </div>

    <p class="result-count">Showing <?= count($jobs) ?> job<?= count($jobs) !== 1 ? 's' : '' ?></p>

    <div class="card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Client</th>
                        <th>Budget</th>
                        <th>Status</th>
                        <th>Applications</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $job): ?>
                        <tr>
                            <td><strong><?= e($job['title']) ?></strong></td>
                            <td><?= e($job['client_name']) ?></td>
                            <td><?= e(format_money((float) $job['budget'])) ?></td>
                            <td><span class="badge badge-<?= e($job['status']) ?>"><?= e(str_replace('_', ' ', ucfirst($job['status']))) ?></span></td>
                            <td><?= (int) $job['app_count'] ?></td>
                            <td><?= e(format_date($job['created_at'])) ?></td>
                            <td>
                                <form method="POST" action="" class="inline-form">
                                    <input type="hidden" name="job_id" value="<?= (int) $job['job_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this job and all related records?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

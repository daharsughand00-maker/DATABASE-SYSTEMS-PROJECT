<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('freelancer');
require_once __DIR__ . '/../includes/db.php';

$freelancerId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT a.*, j.title AS job_title
     FROM applications a
     JOIN jobs j ON a.job_id = j.job_id
     WHERE a.freelancer_id = ?
     ORDER BY a.applied_at DESC'
);
$stmt->execute([$freelancerId]);
$applications = $stmt->fetchAll();

$pageTitle = 'My Applications';
$appliedSuccess = isset($_GET['applied']);
$alreadyApplied = isset($_GET['already_applied']);
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>My Applications</h1>
        <a href="<?= e(base_url('freelancer/browse_jobs.php')) ?>" class="btn btn-primary">Browse Jobs</a>
    </div>

    <?php if ($appliedSuccess): ?>
        <div class="alert alert-success">Your application has been submitted successfully!</div>
    <?php endif; ?>
    <?php if ($alreadyApplied): ?>
        <div class="alert alert-info">You have already applied to this job.</div>
    <?php endif; ?>

    <div class="card">
        <?php if (empty($applications)): ?>
            <div class="empty-state">
                <p>You haven't applied to any jobs yet.</p>
                <a href="<?= e(base_url('freelancer/browse_jobs.php')) ?>" class="btn btn-primary">Browse Open Jobs</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Bid Amount</th>
                            <th>Proposal</th>
                            <th>Status</th>
                            <th>Date Applied</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($applications as $app): ?>
                            <tr>
                                <td><strong><?= e($app['job_title']) ?></strong></td>
                                <td><?= e(format_money((float) $app['bid_amount'])) ?></td>
                                <td><?= e(truncate($app['proposal'], 80)) ?></td>
                                <td><span class="badge badge-<?= e($app['status']) ?>"><?= e(ucfirst($app['status'])) ?></span></td>
                                <td><?= e(format_date($app['applied_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

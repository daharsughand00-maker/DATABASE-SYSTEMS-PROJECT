<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('client');
require_once __DIR__ . '/../includes/db.php';

$clientId = (int) $_SESSION['user_id'];
$jobId = (int) ($_GET['job_id'] ?? 0);
$message = '';
$error = '';

if ($jobId <= 0) {
    header('Location: ' . base_url('client/dashboard.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM jobs WHERE job_id = ? AND client_id = ?');
$stmt->execute([$jobId, $clientId]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: ' . base_url('client/dashboard.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $job['status'] === 'open') {
    $action = $_POST['action'] ?? '';
    $applicationId = (int) ($_POST['application_id'] ?? 0);

    if (in_array($action, ['accept', 'reject'], true) && $applicationId > 0) {
        $appStmt = $pdo->prepare(
            'SELECT a.*, u.full_name FROM applications a
             JOIN users u ON a.freelancer_id = u.user_id
             WHERE a.application_id = ? AND a.job_id = ?'
        );
        $appStmt->execute([$applicationId, $jobId]);
        $application = $appStmt->fetch();

        if ($application && $application['status'] === 'pending') {
            try {
                $pdo->beginTransaction();

                if ($action === 'accept') {
                    $updateApp = $pdo->prepare(
                        "UPDATE applications SET status = 'accepted' WHERE application_id = ?"
                    );
                    $updateApp->execute([$applicationId]);

                    $rejectOthers = $pdo->prepare(
                        "UPDATE applications SET status = 'rejected'
                         WHERE job_id = ? AND application_id != ? AND status = 'pending'"
                    );

                    $pendingStmt = $pdo->prepare(
                        "SELECT freelancer_id FROM applications
                         WHERE job_id = ? AND application_id != ? AND status = 'pending'"
                    );
                    $pendingStmt->execute([$jobId, $applicationId]);
                    $rejectedFreelancers = $pendingStmt->fetchAll();

                    $rejectOthers->execute([$jobId, $applicationId]);

                    $updateJob = $pdo->prepare(
                        "UPDATE jobs SET status = 'in_progress' WHERE job_id = ?"
                    );
                    $updateJob->execute([$jobId]);

                    create_notification(
                        $pdo,
                        (int) $application['freelancer_id'],
                        'Your application for "' . $job['title'] . '" has been accepted!',
                        'accepted',
                        $applicationId
                    );

                    foreach ($rejectedFreelancers as $rejected) {
                        create_notification(
                            $pdo,
                            (int) $rejected['freelancer_id'],
                            'Your application for "' . $job['title'] . '" was not selected.',
                            'rejected',
                            $jobId
                        );
                    }

                    $message = 'Application from ' . $application['full_name'] . ' has been accepted.';
                } else {
                    $rejectApp = $pdo->prepare(
                        "UPDATE applications SET status = 'rejected' WHERE application_id = ?"
                    );
                    $rejectApp->execute([$applicationId]);

                    create_notification(
                        $pdo,
                        (int) $application['freelancer_id'],
                        'Your application for "' . $job['title'] . '" was not selected.',
                        'rejected',
                        $applicationId
                    );

                    $message = 'Application has been rejected.';
                }

                $pdo->commit();

                $stmt->execute([$jobId, $clientId]);
                $job = $stmt->fetch();
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'An error occurred. Please try again.';
            }
        }
    }
}

$appStmt = $pdo->prepare(
    'SELECT a.*, u.full_name, u.email, u.bio, u.skills
     FROM applications a
     JOIN users u ON a.freelancer_id = u.user_id
     WHERE a.job_id = ?
     ORDER BY a.applied_at DESC'
);
$appStmt->execute([$jobId]);
$applications = $appStmt->fetchAll();

$pageTitle = 'View Applications';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Applications for: <?= e($job['title']) ?></h1>
        <a href="<?= e(base_url('client/dashboard.php')) ?>" class="btn btn-outline">← Back to Dashboard</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card job-detail-card">
        <div class="job-meta">
            <span class="badge badge-<?= e($job['status']) ?>"><?= e(str_replace('_', ' ', ucfirst($job['status']))) ?></span>
            <span>Budget: <strong><?= e(format_money((float) $job['budget'])) ?></strong></span>
            <span>Deadline: <strong><?= e(format_date($job['deadline'])) ?></strong></span>
            <span>Category: <strong><?= e($job['category']) ?></strong></span>
        </div>
        <p class="job-description"><?= e($job['description']) ?></p>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Applications (<?= count($applications) ?>)</h2>
        </div>

        <?php if (empty($applications)): ?>
            <div class="empty-state">
                <p>No applications yet for this job.</p>
            </div>
        <?php else: ?>
            <div class="applications-list">
                <?php foreach ($applications as $app): ?>
                    <div class="application-item">
                        <div class="application-header">
                            <div>
                                <h3>
                                    <a href="<?= e(base_url('profile.php?user_id=' . $app['freelancer_id'])) ?>">
                                        <?= e($app['full_name']) ?>
                                    </a>
                                </h3>
                                <span class="text-muted"><?= e($app['email']) ?></span>
                            </div>
                            <div class="application-meta">
                                <span class="bid-amount"><?= e(format_money((float) $app['bid_amount'])) ?></span>
                                <span class="badge badge-<?= e($app['status']) ?>"><?= e(ucfirst($app['status'])) ?></span>
                            </div>
                        </div>
                        <?php if ($app['skills']): ?>
                            <p class="skills-tags"><?= e($app['skills']) ?></p>
                        <?php endif; ?>
                        <p class="proposal-text"><?= e($app['proposal']) ?></p>
                        <p class="text-muted applied-date">Applied: <?= e(format_date($app['applied_at'])) ?></p>

                        <?php if ($job['status'] === 'open' && $app['status'] === 'pending'): ?>
                            <div class="application-actions">
                                <form method="POST" action="" class="inline-form">
                                    <input type="hidden" name="application_id" value="<?= (int) $app['application_id'] ?>">
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Accept this application? All other pending applications will be rejected.')">Accept</button>
                                </form>
                                <form method="POST" action="" class="inline-form">
                                    <input type="hidden" name="application_id" value="<?= (int) $app['application_id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

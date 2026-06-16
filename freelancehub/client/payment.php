<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('client');
require_once __DIR__ . '/../includes/db.php';

$clientId = (int) $_SESSION['user_id'];
$jobId = (int) ($_GET['job_id'] ?? 0);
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

if ($job['status'] !== 'in_progress') {
    header('Location: ' . base_url('client/dashboard.php'));
    exit;
}

$appStmt = $pdo->prepare(
    "SELECT a.*, u.full_name AS freelancer_name
     FROM applications a
     JOIN users u ON a.freelancer_id = u.user_id
     WHERE a.job_id = ? AND a.status = 'accepted'"
);
$appStmt->execute([$jobId]);
$acceptedApp = $appStmt->fetch();

if (!$acceptedApp) {
    header('Location: ' . base_url('client/view_applications.php?job_id=' . $jobId));
    exit;
}

$payCheck = $pdo->prepare('SELECT payment_id FROM payments WHERE job_id = ? AND status = ?');
$payCheck->execute([$jobId, 'paid']);
$existingPayment = $payCheck->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existingPayment) {
    try {
        $pdo->beginTransaction();

        $insertPay = $pdo->prepare(
            'INSERT INTO payments (job_id, client_id, freelancer_id, amount, status, paid_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $insertPay->execute([
            $jobId,
            $clientId,
            $acceptedApp['freelancer_id'],
            $acceptedApp['bid_amount'],
            'paid',
        ]);

        $updateJob = $pdo->prepare("UPDATE jobs SET status = 'completed' WHERE job_id = ?");
        $updateJob->execute([$jobId]);

        create_notification(
            $pdo,
            (int) $acceptedApp['freelancer_id'],
            'Payment of ' . format_money((float) $acceptedApp['bid_amount']) . ' received for "' . $job['title'] . '"',
            'payment',
            $jobId
        );

        $pdo->commit();

        header('Location: ' . base_url('client/leave_review.php?job_id=' . $jobId . '&paid=1'));
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Payment could not be processed. Please try again.';
    }
}

$pageTitle = 'Payment';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Process Payment</h1>
        <a href="<?= e(base_url('client/dashboard.php')) ?>" class="btn btn-outline">← Back to Dashboard</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card payment-card">
        <h2><?= e($job['title']) ?></h2>

        <div class="payment-details">
            <div class="payment-row">
                <span class="payment-label">Freelancer</span>
                <span class="payment-value">
                    <a href="<?= e(base_url('profile.php?user_id=' . $acceptedApp['freelancer_id'])) ?>">
                        <?= e($acceptedApp['freelancer_name']) ?>
                    </a>
                </span>
            </div>
            <div class="payment-row">
                <span class="payment-label">Agreed Bid Amount</span>
                <span class="payment-value payment-amount"><?= e(format_money((float) $acceptedApp['bid_amount'])) ?></span>
            </div>
            <div class="payment-row">
                <span class="payment-label">Job Status</span>
                <span class="payment-value"><span class="badge badge-in_progress">In Progress</span></span>
            </div>
        </div>

        <?php if ($existingPayment): ?>
            <div class="alert alert-success">Payment has already been marked as paid for this job.</div>
            <a href="<?= e(base_url('client/leave_review.php?job_id=' . $jobId)) ?>" class="btn btn-primary">Leave a Review</a>
        <?php else: ?>
            <form method="POST" action="" onsubmit="return confirm('Confirm payment of <?= e(format_money((float) $acceptedApp['bid_amount'])) ?>?');">
                <button type="submit" class="btn btn-primary btn-lg">Mark as Paid</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

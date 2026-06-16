<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('freelancer');
require_once __DIR__ . '/../includes/db.php';

$freelancerId = (int) $_SESSION['user_id'];
$jobId = (int) ($_GET['job_id'] ?? 0);
$errors = [];
$old = ['proposal' => '', 'bid_amount' => ''];

if ($jobId <= 0) {
    header('Location: ' . base_url('freelancer/browse_jobs.php'));
    exit;
}

$stmt = $pdo->prepare(
    "SELECT j.*, u.full_name AS client_name
     FROM jobs j
     JOIN users u ON j.client_id = u.user_id
     WHERE j.job_id = ? AND j.status = 'open'"
);
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: ' . base_url('freelancer/browse_jobs.php'));
    exit;
}

$dupCheck = $pdo->prepare(
    'SELECT application_id FROM applications WHERE job_id = ? AND freelancer_id = ?'
);
$dupCheck->execute([$jobId, $freelancerId]);
if ($dupCheck->fetch()) {
    header('Location: ' . base_url('freelancer/my_applications.php?already_applied=1'));
    exit;
}

if ($old['bid_amount'] === '') {
    $old['bid_amount'] = (string) $job['budget'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['proposal']   = trim($_POST['proposal'] ?? '');
    $old['bid_amount']  = trim($_POST['bid_amount'] ?? '');

    if ($old['proposal'] === '') {
        $errors['proposal'] = 'Proposal is required.';
    }

    if ($old['bid_amount'] === '') {
        $errors['bid_amount'] = 'Bid amount is required.';
    } elseif (!is_numeric($old['bid_amount']) || (float) $old['bid_amount'] <= 0) {
        $errors['bid_amount'] = 'Please enter a valid bid amount.';
    }

    if (empty($errors)) {
        $dupCheck->execute([$jobId, $freelancerId]);
        if ($dupCheck->fetch()) {
            header('Location: ' . base_url('freelancer/my_applications.php?already_applied=1'));
            exit;
        }

        $insert = $pdo->prepare(
            'INSERT INTO applications (job_id, freelancer_id, proposal, bid_amount, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute([
            $jobId,
            $freelancerId,
            $old['proposal'],
            (float) $old['bid_amount'],
            'pending',
        ]);

        create_notification(
            $pdo,
            (int) $job['client_id'],
            $_SESSION['full_name'] . ' applied to your job: ' . $job['title'],
            'application',
            $jobId
        );

        header('Location: ' . base_url('freelancer/my_applications.php?applied=1'));
        exit;
    }
}

$pageTitle = 'Apply for Job';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Apply for Job</h1>
        <a href="<?= e(base_url('freelancer/browse_jobs.php')) ?>" class="btn btn-outline">← Back to Jobs</a>
    </div>

    <div class="card job-detail-card">
        <h2><?= e($job['title']) ?></h2>
        <div class="job-meta">
            <span class="badge badge-open">Open</span>
            <span>Budget: <strong><?= e(format_money((float) $job['budget'])) ?></strong></span>
            <span>Deadline: <strong><?= e(format_date($job['deadline'])) ?></strong></span>
            <span>Category: <strong><?= e($job['category']) ?></strong></span>
            <span>Client: <strong><?= e($job['client_name']) ?></strong></span>
        </div>
        <p class="job-description"><?= e($job['description']) ?></p>
    </div>

    <div class="card form-card">
        <h3>Your Application</h3>
        <form method="POST" action="" class="form" id="applyForm" novalidate>
            <div class="form-group <?= isset($errors['proposal']) ? 'has-error' : '' ?>">
                <label for="proposal">Proposal</label>
                <textarea id="proposal" name="proposal" rows="6" required placeholder="Explain why you're the best fit for this project..."><?= e($old['proposal']) ?></textarea>
                <?php if (isset($errors['proposal'])): ?>
                    <span class="error-msg"><?= e($errors['proposal']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?= isset($errors['bid_amount']) ? 'has-error' : '' ?>">
                <label for="bid_amount">Bid Amount ($)</label>
                <input type="number" id="bid_amount" name="bid_amount" value="<?= e($old['bid_amount']) ?>" min="1" step="0.01" required>
                <?php if (isset($errors['bid_amount'])): ?>
                    <span class="error-msg"><?= e($errors['bid_amount']) ?></span>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary">Submit Application</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

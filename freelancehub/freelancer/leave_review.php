<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('freelancer');
require_once __DIR__ . '/../includes/db.php';

$freelancerId = (int) $_SESSION['user_id'];
$jobId = (int) ($_GET['job_id'] ?? 0);
$errors = [];
$old = ['rating' => '', 'comment' => ''];

if ($jobId <= 0) {
    header('Location: ' . base_url('freelancer/dashboard.php'));
    exit;
}

$stmt = $pdo->prepare(
    "SELECT j.*, u.full_name AS client_name, u.user_id AS client_user_id
     FROM applications a
     JOIN jobs j ON a.job_id = j.job_id
     JOIN users u ON j.client_id = u.user_id
     WHERE a.job_id = ? AND a.freelancer_id = ? AND a.status = 'accepted' AND j.status = 'completed'"
);
$stmt->execute([$jobId, $freelancerId]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: ' . base_url('freelancer/dashboard.php'));
    exit;
}

$reviewCheck = $pdo->prepare(
    'SELECT review_id FROM reviews WHERE job_id = ? AND reviewer_id = ?'
);
$reviewCheck->execute([$jobId, $freelancerId]);
$existingReview = $reviewCheck->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existingReview) {
    $old['rating']  = trim($_POST['rating'] ?? '');
    $old['comment'] = trim($_POST['comment'] ?? '');

    if ($old['rating'] === '' || !in_array((int) $old['rating'], [1, 2, 3, 4, 5], true)) {
        $errors['rating'] = 'Please select a rating between 1 and 5.';
    }

    if (empty($errors)) {
        $insertReview = $pdo->prepare(
            'INSERT INTO reviews (job_id, reviewer_id, reviewee_id, rating, comment)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insertReview->execute([
            $jobId,
            $freelancerId,
            $job['client_user_id'],
            (int) $old['rating'],
            $old['comment'] !== '' ? $old['comment'] : null,
        ]);

        create_notification(
            $pdo,
            (int) $job['client_user_id'],
            $_SESSION['full_name'] . ' left you a ' . (int) $old['rating'] . '-star review',
            'review',
            $jobId
        );

        header('Location: ' . base_url('freelancer/dashboard.php?reviewed=1'));
        exit;
    }
}

$pageTitle = 'Leave Review';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Leave a Review</h1>
        <a href="<?= e(base_url('freelancer/dashboard.php')) ?>" class="btn btn-outline">← Back to Dashboard</a>
    </div>

    <div class="card form-card">
        <h2><?= e($job['title']) ?></h2>
        <p>Review for: <strong><?= e($job['client_name']) ?></strong></p>

        <?php if ($existingReview): ?>
            <div class="alert alert-info">You have already submitted a review for this job.</div>
        <?php else: ?>
            <form method="POST" action="" class="form" id="reviewForm" novalidate>
                <div class="form-group <?= isset($errors['rating']) ? 'has-error' : '' ?>">
                    <label>Rating</label>
                    <div class="star-rating" id="starRating">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <label class="star-label">
                                <input type="radio" name="rating" value="<?= $i ?>" <?= (int) $old['rating'] === $i ? 'checked' : '' ?> required>
                                <span class="star">★</span>
                            </label>
                        <?php endfor; ?>
                    </div>
                    <?php if (isset($errors['rating'])): ?>
                        <span class="error-msg"><?= e($errors['rating']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="comment">Comment (optional)</label>
                    <textarea id="comment" name="comment" rows="4" placeholder="Share your experience working with this client..."><?= e($old['comment']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Submit Review</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

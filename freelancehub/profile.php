<?php
require_once __DIR__ . '/includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userId = (int) ($_GET['user_id'] ?? 0);
$viewerId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
$isOwnProfile = $viewerId === $userId;

if ($userId <= 0) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$avgRating = (float) $user['average_rating'];
$totalReviews = 0;

$countStmt = $pdo->prepare('SELECT COUNT(*) AS total FROM reviews WHERE reviewee_id = ?');
$countStmt->execute([$userId]);
$totalReviews = (int) $countStmt->fetch()['total'];

$reviewsStmt = $pdo->prepare(
    'SELECT r.*, u.full_name AS reviewer_name
     FROM reviews r
     JOIN users u ON r.reviewer_id = u.user_id
     WHERE r.reviewee_id = ?
     ORDER BY r.created_at DESC'
);
$reviewsStmt->execute([$userId]);
$reviews = $reviewsStmt->fetchAll();

$completedCount = 0;
$totalEarned = 0.0;
$totalJobsPosted = 0;
$totalSpent = 0.0;

if ($user['role'] === 'freelancer') {
    $completedStmt = $pdo->prepare(
        "SELECT COUNT(DISTINCT a.job_id) AS total
         FROM applications a
         JOIN jobs j ON a.job_id = j.job_id
         WHERE a.freelancer_id = ? AND a.status = 'accepted' AND j.status = 'completed'"
    );
    $completedStmt->execute([$userId]);
    $completedCount = (int) $completedStmt->fetch()['total'];

    if ($isOwnProfile) {
        $earnStmt = $pdo->prepare(
            'SELECT total_earned FROM view_freelancer_earnings WHERE freelancer_id = ?'
        );
        $earnStmt->execute([$userId]);
        $earnRow = $earnStmt->fetch();
        $totalEarned = $earnRow ? (float) $earnRow['total_earned'] : 0.0;
    }
} elseif ($user['role'] === 'client') {
    $jobsStmt = $pdo->prepare('SELECT COUNT(*) AS total FROM jobs WHERE client_id = ?');
    $jobsStmt->execute([$userId]);
    $totalJobsPosted = (int) $jobsStmt->fetch()['total'];

    if ($isOwnProfile) {
        $spentStmt = $pdo->prepare(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE client_id = ? AND status = 'paid'"
        );
        $spentStmt->execute([$userId]);
        $totalSpent = (float) $spentStmt->fetch()['total'];
    }
}

$pageTitle = $user['full_name'] . ' — Profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container profile-page">
    <div class="profile-header card">
        <div class="profile-avatar">
            <?= e(strtoupper(substr($user['full_name'], 0, 1))) ?>
        </div>
        <div class="profile-info">
            <h1><?= e($user['full_name']) ?></h1>
            <span class="badge badge-role badge-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span>

            <?php if ($totalReviews > 0): ?>
                <div class="profile-rating">
                    <span class="stars-display"><?= render_stars($avgRating) ?></span>
                    <span><?= e(number_format($avgRating, 1)) ?> (<?= $totalReviews ?> review<?= $totalReviews !== 1 ? 's' : '' ?>)</span>
                </div>
            <?php endif; ?>

            <?php if ($user['bio']): ?>
                <p class="profile-bio"><?= e($user['bio']) ?></p>
            <?php endif; ?>

            <?php if ($user['role'] === 'freelancer' && $user['skills']): ?>
                <div class="skills-list">
                    <?php foreach (array_map('trim', explode(',', $user['skills'])) as $skill): ?>
                        <?php if ($skill !== ''): ?>
                            <span class="skill-tag"><?= e($skill) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($user['role'] === 'freelancer'): ?>
                <div class="profile-stats">
                    <div class="profile-stat">
                        <strong><?= $completedCount ?></strong>
                        <span>Completed Projects</span>
                    </div>
                    <?php if ($isOwnProfile): ?>
                        <div class="profile-stat">
                            <strong><?= e(format_money($totalEarned)) ?></strong>
                            <span>Total Earned</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php elseif ($user['role'] === 'client'): ?>
                <div class="profile-stats">
                    <div class="profile-stat">
                        <strong><?= $totalJobsPosted ?></strong>
                        <span>Jobs Posted</span>
                    </div>
                    <?php if ($isOwnProfile): ?>
                        <div class="profile-stat">
                            <strong><?= e(format_money($totalSpent)) ?></strong>
                            <span>Total Spent</span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Reviews Received</h2>
        </div>
        <?php if (empty($reviews)): ?>
            <div class="empty-state">
                <p>No reviews yet.</p>
            </div>
        <?php else: ?>
            <div class="reviews-list">
                <?php foreach ($reviews as $review): ?>
                    <div class="review-item">
                        <div class="review-header">
                            <strong><?= e($review['reviewer_name']) ?></strong>
                            <span class="stars-display"><?= render_stars((float) $review['rating']) ?></span>
                            <span class="text-muted"><?= e(format_date($review['created_at'])) ?></span>
                        </div>
                        <?php if ($review['comment']): ?>
                            <p><?= e($review['comment']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

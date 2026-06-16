<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/db.php';

$userId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([$userId]);
    header('Location: ' . base_url('notifications.php'));
    exit;
}

if (isset($_GET['read'])) {
    $notifId = (int) $_GET['read'];
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?');
    $stmt->execute([$notifId, $userId]);
    header('Location: ' . base_url('notifications.php'));
    exit;
}

$stmt = $pdo->prepare(
    'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC'
);
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$typeIcons = [
    'application' => '📝',
    'accepted'    => '✅',
    'rejected'    => '❌',
    'payment'     => '💰',
    'review'      => '⭐',
];

$pageTitle = 'Notifications';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Notifications</h1>
        <?php if (!empty($notifications)): ?>
            <form method="POST" action="" class="inline-form">
                <button type="submit" name="mark_all_read" value="1" class="btn btn-outline btn-sm">Mark All as Read</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="empty-state card">
            <p>You have no notifications yet.</p>
        </div>
    <?php else: ?>
        <div class="notifications-list">
            <?php foreach ($notifications as $notif): ?>
                <a href="<?= e(base_url('notifications.php?read=' . $notif['notification_id'])) ?>"
                   class="notification-item <?= !(int) $notif['is_read'] ? 'notification-unread' : '' ?>">
                    <span class="notification-icon"><?= $typeIcons[$notif['type']] ?? '🔔' ?></span>
                    <div class="notification-content">
                        <p><?= e($notif['message']) ?></p>
                        <span class="text-muted"><?= e(format_date($notif['created_at'])) ?></span>
                    </div>
                    <?php if (!(int) $notif['is_read']): ?>
                        <span class="notification-dot"></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

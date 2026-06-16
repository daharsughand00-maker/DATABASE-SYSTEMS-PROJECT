<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? '';
$userName = $_SESSION['full_name'] ?? '';
$unreadNotifications = 0;

if ($isLoggedIn && $userRole !== 'admin') {
    require_once __DIR__ . '/db.php';
    $notifStmt = $pdo->prepare(
        'SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0'
    );
    $notifStmt->execute([(int) $_SESSION['user_id']]);
    $unreadNotifications = (int) $notifStmt->fetch()['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'FreelanceHub') ?> — FreelanceHub</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= e(base_url('index.php')) ?>" class="logo">
                <span class="logo-icon">FH</span>
                FreelanceHub
            </a>
            <nav class="main-nav" id="mainNav">
                <a href="<?= e(base_url('index.php')) ?>" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
                <?php if ($isLoggedIn): ?>
                    <?php if ($userRole === 'client'): ?>
                        <a href="<?= e(base_url('client/dashboard.php')) ?>" class="<?= str_contains($_SERVER['PHP_SELF'], '/client/') ? 'active' : '' ?>">Dashboard</a>
                        <a href="<?= e(base_url('client/post_job.php')) ?>" class="<?= $currentPage === 'post_job.php' ? 'active' : '' ?>">Post Job</a>
                    <?php elseif ($userRole === 'freelancer'): ?>
                        <a href="<?= e(base_url('freelancer/dashboard.php')) ?>" class="<?= str_contains($_SERVER['PHP_SELF'], '/freelancer/') && $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
                        <a href="<?= e(base_url('freelancer/browse_jobs.php')) ?>" class="<?= $currentPage === 'browse_jobs.php' ? 'active' : '' ?>">Browse Jobs</a>
                        <a href="<?= e(base_url('freelancer/my_applications.php')) ?>" class="<?= $currentPage === 'my_applications.php' ? 'active' : '' ?>">My Applications</a>
                    <?php endif; ?>
                    <?php if ($userRole !== 'admin'): ?>
                        <a href="<?= e(base_url('notifications.php')) ?>" class="nav-notifications <?= $currentPage === 'notifications.php' ? 'active' : '' ?>" title="Notifications">
                            🔔
                            <?php if ($unreadNotifications > 0): ?>
                                <span class="notification-badge"><?= $unreadNotifications ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                    <span class="nav-user">Hi, <?= e($userName) ?></span>
                    <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-outline btn-sm">Logout</a>
                <?php else: ?>
                    <a href="<?= e(base_url('login.php')) ?>" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Login</a>
                    <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary btn-sm">Sign Up</a>
                <?php endif; ?>
            </nav>
            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
                <span></span><span></span><span></span>
            </button>
        </div>
    </header>
    <main class="main-content">

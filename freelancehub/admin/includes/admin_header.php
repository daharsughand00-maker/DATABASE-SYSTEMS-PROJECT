<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);
$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? '';
$userName = $_SESSION['full_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin') ?> — FreelanceHub Admin</title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="admin-body">
    <header class="site-header admin-header">
        <div class="container header-inner">
            <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="logo">
                <span class="logo-icon">FH</span>
                FreelanceHub <span class="admin-badge">Admin</span>
            </a>
            <nav class="main-nav" id="mainNav">
                <a href="<?= e(base_url('admin/dashboard.php')) ?>" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
                <a href="<?= e(base_url('admin/users.php')) ?>" class="<?= $currentPage === 'users.php' ? 'active' : '' ?>">Users</a>
                <a href="<?= e(base_url('admin/jobs.php')) ?>" class="<?= $currentPage === 'jobs.php' ? 'active' : '' ?>">Jobs</a>
                <a href="<?= e(base_url('admin/payments.php')) ?>" class="<?= $currentPage === 'payments.php' ? 'active' : '' ?>">Payments</a>
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline btn-sm">Back to Site</a>
                <span class="nav-user">Hi, <?= e($userName) ?></span>
                <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-outline btn-sm">Logout</a>
            </nav>
            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
                <span></span><span></span><span></span>
            </button>
        </div>
    </header>
    <main class="main-content">

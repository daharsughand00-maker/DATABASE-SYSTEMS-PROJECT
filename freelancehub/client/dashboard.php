<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('client');
require_once __DIR__ . '/../includes/db.php';

$clientId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM jobs WHERE client_id = ?');
$stmt->execute([$clientId]);
$totalJobs = (int) $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM jobs WHERE client_id = ? AND status = 'in_progress'");
$stmt->execute([$clientId]);
$activeJobs = (int) $stmt->fetch()['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM jobs WHERE client_id = ? AND status = 'completed'");
$stmt->execute([$clientId]);
$completedJobs = (int) $stmt->fetch()['total'];

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount), 0) AS total FROM payments WHERE client_id = ? AND status = 'paid'"
);
$stmt->execute([$clientId]);
$totalSpent = (float) $stmt->fetch()['total'];

$stmt = $pdo->prepare(
    'SELECT j.job_id, j.title, j.status, j.deadline, j.client_id,
            COALESCE(v.total_applications, 0) AS total_applications,
            COALESCE(v.average_bid, 0) AS average_bid
     FROM jobs j
     LEFT JOIN view_job_stats v ON j.job_id = v.job_id
     WHERE j.client_id = ?
     ORDER BY j.created_at DESC
     LIMIT 10'
);
$stmt->execute([$clientId]);
$recentJobs = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT j.title, COUNT(a.application_id) AS app_count
     FROM jobs j
     LEFT JOIN applications a ON j.job_id = a.job_id
     WHERE j.client_id = ?
     GROUP BY j.job_id, j.title'
);
$stmt->execute([$clientId]);
$appsPerJobData = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT status, COUNT(*) AS count
     FROM jobs
     WHERE client_id = ?
     GROUP BY status'
);
$stmt->execute([$clientId]);
$jobStatusData = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT MONTH(paid_at) AS month, YEAR(paid_at) AS year, SUM(amount) AS total_amount
     FROM payments
     WHERE client_id = ? AND status = 'paid' AND paid_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY YEAR(paid_at), MONTH(paid_at)
     ORDER BY year ASC, month ASC"
);
$stmt->execute([$clientId]);
$monthlySpendingRaw = $stmt->fetchAll();

$monthLabels = get_last_month_labels(6);
$monthlySpendingMap = [];
foreach ($monthlySpendingRaw as $row) {
    $key = date('M Y', mktime(0, 0, 0, (int) $row['month'], 1, (int) $row['year']));
    $monthlySpendingMap[$key] = (float) $row['total_amount'];
}
$monthlySpendingData = [];
foreach ($monthLabels as $label) {
    $monthlySpendingData[] = ['month' => $label, 'total' => $monthlySpendingMap[$label] ?? 0];
}

$chartAppsPerJob = json_encode($appsPerJobData);
$chartJobStatus = json_encode($jobStatusData);
$chartMonthlySpending = json_encode($monthlySpendingData);

$pageTitle = 'Client Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Welcome, <?= e($_SESSION['full_name']) ?>!</h1>
        <a href="<?= e(base_url('client/post_job.php')) ?>" class="btn btn-primary">+ Post New Job</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-icon-blue">📋</div>
            <div class="stat-info">
                <span class="stat-value"><?= $totalJobs ?></span>
                <span class="stat-label">Total Jobs Posted</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-yellow">⚡</div>
            <div class="stat-info">
                <span class="stat-value"><?= $activeJobs ?></span>
                <span class="stat-label">Active Jobs</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-green">✓</div>
            <div class="stat-info">
                <span class="stat-value"><?= $completedJobs ?></span>
                <span class="stat-label">Completed Jobs</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-purple">💰</div>
            <div class="stat-info">
                <span class="stat-value"><?= e(format_money($totalSpent)) ?></span>
                <span class="stat-label">Total Spent</span>
            </div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="card chart-card">
            <h3 class="chart-title">Applications Per Job</h3>
            <div class="chart-container">
                <canvas id="appsPerJobChart"></canvas>
            </div>
        </div>
        <div class="card chart-card">
            <h3 class="chart-title">Job Status Breakdown</h3>
            <div class="chart-container">
                <canvas id="jobStatusChart"></canvas>
            </div>
        </div>
        <div class="card chart-card chart-card-wide">
            <h3 class="chart-title">Monthly Spending</h3>
            <div class="chart-container">
                <canvas id="monthlySpendingChart"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>My Recent Jobs</h2>
        </div>
        <?php if (empty($recentJobs)): ?>
            <div class="empty-state">
                <p>You haven't posted any jobs yet.</p>
                <a href="<?= e(base_url('client/post_job.php')) ?>" class="btn btn-primary">Post Your First Job</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Deadline</th>
                            <th>Applications</th>
                            <th>Avg. Bid</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentJobs as $job): ?>
                            <tr>
                                <td><strong><?= e($job['title']) ?></strong></td>
                                <td><span class="badge badge-<?= e($job['status']) ?>"><?= e(str_replace('_', ' ', ucfirst($job['status']))) ?></span></td>
                                <td><?= e(format_date($job['deadline'])) ?></td>
                                <td><?= (int) $job['total_applications'] ?></td>
                                <td><?= $job['average_bid'] > 0 ? e(format_money((float) $job['average_bid'])) : '—' ?></td>
                                <td class="actions-cell">
                                    <a href="<?= e(base_url('client/view_applications.php?job_id=' . $job['job_id'])) ?>" class="btn btn-sm btn-outline">View Applications</a>
                                    <?php if ($job['status'] === 'in_progress'): ?>
                                        <a href="<?= e(base_url('client/payment.php?job_id=' . $job['job_id'])) ?>" class="btn btn-sm btn-primary">Mark Complete</a>
                                    <?php elseif ($job['status'] === 'completed'): ?>
                                        <?php
                                        $reviewStmt = $pdo->prepare(
                                            'SELECT review_id FROM reviews WHERE job_id = ? AND reviewer_id = ?'
                                        );
                                        $reviewStmt->execute([$job['job_id'], $clientId]);
                                        if (!$reviewStmt->fetch()):
                                        ?>
                                            <a href="<?= e(base_url('client/leave_review.php?job_id=' . $job['job_id'])) ?>" class="btn btn-sm btn-accent">Leave Review</a>
                                        <?php endif; ?>
                                    <?php elseif ($job['status'] === 'open' && (int) $job['total_applications'] > 0): ?>
                                        <span class="text-muted">Accept an application first</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
const appsPerJobData = <?= $chartAppsPerJob ?>;
const jobStatusData = <?= $chartJobStatus ?>;
const monthlySpendingData = <?= $chartMonthlySpending ?>;

const chartColors = {
    navy: '#1E2A3A',
    blue: '#3B82F6',
    accent: '#60A5FA',
    green: '#10B981',
    yellow: '#F59E0B',
    purple: '#8B5CF6',
    gray: '#94A3B8'
};

if (document.getElementById('appsPerJobChart')) {
    new Chart(document.getElementById('appsPerJobChart'), {
        type: 'bar',
        data: {
            labels: appsPerJobData.map(d => d.title.length > 20 ? d.title.substring(0, 20) + '…' : d.title),
            datasets: [{
                label: 'Applications',
                data: appsPerJobData.map(d => d.app_count),
                backgroundColor: chartColors.blue,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
}

if (document.getElementById('jobStatusChart')) {
    const statusColors = {
        open: chartColors.blue,
        in_progress: chartColors.yellow,
        completed: chartColors.green
    };
    new Chart(document.getElementById('jobStatusChart'), {
        type: 'doughnut',
        data: {
            labels: jobStatusData.map(d => d.status.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())),
            datasets: [{
                data: jobStatusData.map(d => d.count),
                backgroundColor: jobStatusData.map(d => statusColors[d.status] || chartColors.gray)
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { position: 'bottom' } }
        }
    });
}

if (document.getElementById('monthlySpendingChart')) {
    new Chart(document.getElementById('monthlySpendingChart'), {
        type: 'line',
        data: {
            labels: monthlySpendingData.map(d => d.month),
            datasets: [{
                label: 'Amount Paid',
                data: monthlySpendingData.map(d => d.total),
                borderColor: chartColors.purple,
                backgroundColor: 'rgba(139, 92, 246, 0.1)',
                fill: true,
                tension: 0.3
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => '$' + v.toLocaleString() }
                }
            }
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

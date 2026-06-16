<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('freelancer');
require_once __DIR__ . '/../includes/db.php';

$freelancerId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM applications WHERE freelancer_id = ?');
$stmt->execute([$freelancerId]);
$totalApplications = (int) $stmt->fetch()['total'];

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total FROM applications WHERE freelancer_id = ? AND status = 'accepted'"
);
$stmt->execute([$freelancerId]);
$acceptedProjects = (int) $stmt->fetch()['total'];

$stmt = $pdo->prepare(
    "SELECT COUNT(DISTINCT a.job_id) AS total
     FROM applications a
     JOIN jobs j ON a.job_id = j.job_id
     WHERE a.freelancer_id = ? AND a.status = 'accepted' AND j.status = 'completed'"
);
$stmt->execute([$freelancerId]);
$completedProjects = (int) $stmt->fetch()['total'];

$stmt = $pdo->prepare(
    'SELECT total_earned FROM view_freelancer_earnings WHERE freelancer_id = ?'
);
$stmt->execute([$freelancerId]);
$earningsRow = $stmt->fetch();
$totalEarned = $earningsRow ? (float) $earningsRow['total_earned'] : 0.0;

$stmt = $pdo->prepare(
    "SELECT j.job_id, j.title, j.deadline, j.status, u.full_name AS client_name
     FROM applications a
     JOIN jobs j ON a.job_id = j.job_id
     JOIN users u ON j.client_id = u.user_id
     WHERE a.freelancer_id = ? AND a.status = 'accepted' AND j.status IN ('in_progress', 'completed')
     ORDER BY j.deadline ASC"
);
$stmt->execute([$freelancerId]);
$activeProjects = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT status, COUNT(*) AS count
     FROM applications
     WHERE freelancer_id = ?
     GROUP BY status'
);
$stmt->execute([$freelancerId]);
$appStatusData = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT MONTH(paid_at) AS month, YEAR(paid_at) AS year, SUM(amount) AS total_amount
     FROM payments
     WHERE freelancer_id = ? AND status = 'paid' AND paid_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY YEAR(paid_at), MONTH(paid_at)
     ORDER BY year ASC, month ASC"
);
$stmt->execute([$freelancerId]);
$monthlyEarningsRaw = $stmt->fetchAll();

$monthLabels = get_last_month_labels(6);
$monthlyEarningsMap = [];
foreach ($monthlyEarningsRaw as $row) {
    $key = date('M Y', mktime(0, 0, 0, (int) $row['month'], 1, (int) $row['year']));
    $monthlyEarningsMap[$key] = (float) $row['total_amount'];
}
$monthlyEarningsData = [];
foreach ($monthLabels as $label) {
    $monthlyEarningsData[] = ['month' => $label, 'total' => $monthlyEarningsMap[$label] ?? 0];
}

$chartAppStatus = json_encode($appStatusData);
$chartMonthlyEarnings = json_encode($monthlyEarningsData);

$pageTitle = 'Freelancer Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Welcome, <?= e($_SESSION['full_name']) ?>!</h1>
        <a href="<?= e(base_url('freelancer/browse_jobs.php')) ?>" class="btn btn-primary">Browse Jobs</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-icon-blue">📝</div>
            <div class="stat-info">
                <span class="stat-value"><?= $totalApplications ?></span>
                <span class="stat-label">Applications Sent</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-yellow">🎯</div>
            <div class="stat-info">
                <span class="stat-value"><?= $acceptedProjects ?></span>
                <span class="stat-label">Accepted Projects</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-green">✓</div>
            <div class="stat-info">
                <span class="stat-value"><?= $completedProjects ?></span>
                <span class="stat-label">Completed Projects</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-purple">💰</div>
            <div class="stat-info">
                <span class="stat-value"><?= e(format_money($totalEarned)) ?></span>
                <span class="stat-label">Total Earned</span>
            </div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="card chart-card">
            <h3 class="chart-title">My Applications by Status</h3>
            <div class="chart-container">
                <canvas id="appStatusChart"></canvas>
            </div>
        </div>
        <div class="card chart-card chart-card-wide">
            <h3 class="chart-title">Monthly Earnings</h3>
            <div class="chart-container">
                <canvas id="monthlyEarningsChart"></canvas>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>My Active Projects</h2>
        </div>
        <?php if (empty($activeProjects)): ?>
            <div class="empty-state">
                <p>You don't have any active projects yet.</p>
                <a href="<?= e(base_url('freelancer/browse_jobs.php')) ?>" class="btn btn-primary">Find Work</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Client</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activeProjects as $project): ?>
                            <tr>
                                <td><strong><?= e($project['title']) ?></strong></td>
                                <td><?= e($project['client_name']) ?></td>
                                <td><?= e(format_date($project['deadline'])) ?></td>
                                <td><span class="badge badge-<?= e($project['status']) ?>"><?= e(str_replace('_', ' ', ucfirst($project['status']))) ?></span></td>
                                <td>
                                    <?php if ($project['status'] === 'completed'): ?>
                                        <?php
                                        $reviewStmt = $pdo->prepare(
                                            'SELECT review_id FROM reviews WHERE job_id = ? AND reviewer_id = ?'
                                        );
                                        $reviewStmt->execute([$project['job_id'], $freelancerId]);
                                        if (!$reviewStmt->fetch()):
                                        ?>
                                            <a href="<?= e(base_url('freelancer/leave_review.php?job_id=' . $project['job_id'])) ?>" class="btn btn-sm btn-accent">Leave Review</a>
                                        <?php else: ?>
                                            <span class="text-muted">Reviewed</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">In progress</span>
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
const appStatusData = <?= $chartAppStatus ?>;
const monthlyEarningsData = <?= $chartMonthlyEarnings ?>;

const chartColors = {
    navy: '#1E2A3A',
    blue: '#3B82F6',
    accent: '#60A5FA',
    green: '#10B981',
    yellow: '#F59E0B',
    red: '#EF4444',
    purple: '#8B5CF6'
};

if (document.getElementById('appStatusChart')) {
    const statusColors = {
        pending: chartColors.yellow,
        accepted: chartColors.green,
        rejected: chartColors.red
    };
    new Chart(document.getElementById('appStatusChart'), {
        type: 'bar',
        data: {
            labels: appStatusData.map(d => d.status.charAt(0).toUpperCase() + d.status.slice(1)),
            datasets: [{
                label: 'Applications',
                data: appStatusData.map(d => d.count),
                backgroundColor: appStatusData.map(d => statusColors[d.status] || chartColors.blue),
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

if (document.getElementById('monthlyEarningsChart')) {
    new Chart(document.getElementById('monthlyEarningsChart'), {
        type: 'line',
        data: {
            labels: monthlyEarningsData.map(d => d.month),
            datasets: [{
                label: 'Earnings',
                data: monthlyEarningsData.map(d => d.total),
                borderColor: chartColors.green,
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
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

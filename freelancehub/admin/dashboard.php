<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('admin');
require_once __DIR__ . '/../includes/db.php';

$totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
$totalJobs = (int) $pdo->query('SELECT COUNT(*) FROM jobs')->fetchColumn();
$totalPayments = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'paid'")->fetchColumn();
$totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid'")->fetchColumn();

$jobStatusStmt = $pdo->query(
    "SELECT status, COUNT(*) AS count FROM jobs GROUP BY status"
);
$jobStatusData = $jobStatusStmt->fetchAll();

$monthlyRevenueStmt = $pdo->query(
    'SELECT month, year, total_amount FROM view_monthly_payments ORDER BY year ASC, month ASC LIMIT 6'
);
$monthlyRevenueRaw = $monthlyRevenueStmt->fetchAll();
$monthLabels = get_last_month_labels(6);
$monthlyMap = [];
foreach ($monthlyRevenueRaw as $row) {
    $key = date('M Y', mktime(0, 0, 0, (int) $row['month'], 1, (int) $row['year']));
    $monthlyMap[$key] = (float) $row['total_amount'];
}
$monthlyRevenueData = [];
foreach ($monthLabels as $label) {
    $monthlyRevenueData[] = ['month' => $label, 'total' => $monthlyMap[$label] ?? 0];
}

$topFreelancersStmt = $pdo->query(
    'SELECT full_name, total_earned FROM view_freelancer_earnings ORDER BY total_earned DESC LIMIT 8'
);
$topFreelancersData = $topFreelancersStmt->fetchAll();

$chartJobStatus = json_encode($jobStatusData);
$chartMonthlyRevenue = json_encode($monthlyRevenueData);
$chartTopFreelancers = json_encode($topFreelancersData);

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Platform Overview</h1>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-icon-blue">👥</div>
            <div class="stat-info">
                <span class="stat-value"><?= $totalUsers ?></span>
                <span class="stat-label">Total Users</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-yellow">📋</div>
            <div class="stat-info">
                <span class="stat-value"><?= $totalJobs ?></span>
                <span class="stat-label">Total Jobs</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-green">💳</div>
            <div class="stat-info">
                <span class="stat-value"><?= $totalPayments ?></span>
                <span class="stat-label">Payments Processed</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon stat-icon-purple">💰</div>
            <div class="stat-info">
                <span class="stat-value"><?= e(format_money($totalRevenue)) ?></span>
                <span class="stat-label">Total Revenue</span>
            </div>
        </div>
    </div>

    <div class="charts-grid">
        <div class="card chart-card">
            <h3 class="chart-title">Jobs by Status</h3>
            <div class="chart-container">
                <canvas id="adminJobStatusChart"></canvas>
            </div>
        </div>
        <div class="card chart-card">
            <h3 class="chart-title">Top Freelancer Earnings</h3>
            <div class="chart-container">
                <canvas id="adminEarningsChart"></canvas>
            </div>
        </div>
        <div class="card chart-card chart-card-wide">
            <h3 class="chart-title">Monthly Platform Revenue</h3>
            <div class="chart-container">
                <canvas id="adminRevenueChart"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
const jobStatusData = <?= $chartJobStatus ?>;
const monthlyRevenueData = <?= $chartMonthlyRevenue ?>;
const topFreelancersData = <?= $chartTopFreelancers ?>;

const chartColors = {
    blue: '#3B82F6',
    yellow: '#F59E0B',
    green: '#10B981',
    purple: '#8B5CF6',
    navy: '#1E2A3A'
};

if (document.getElementById('adminJobStatusChart')) {
    const statusColors = { open: chartColors.blue, in_progress: chartColors.yellow, completed: chartColors.green };
    new Chart(document.getElementById('adminJobStatusChart'), {
        type: 'doughnut',
        data: {
            labels: jobStatusData.map(d => d.status.replace('_', ' ').replace(/\b\w/g, c => c.toUpperCase())),
            datasets: [{
                data: jobStatusData.map(d => d.count),
                backgroundColor: jobStatusData.map(d => statusColors[d.status] || chartColors.navy)
            }]
        },
        options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { position: 'bottom' } } }
    });
}

if (document.getElementById('adminEarningsChart')) {
    new Chart(document.getElementById('adminEarningsChart'), {
        type: 'bar',
        data: {
            labels: topFreelancersData.map(d => d.full_name),
            datasets: [{
                label: 'Total Earned',
                data: topFreelancersData.map(d => d.total_earned),
                backgroundColor: chartColors.purple,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => '$' + v } } }
        }
    });
}

if (document.getElementById('adminRevenueChart')) {
    new Chart(document.getElementById('adminRevenueChart'), {
        type: 'line',
        data: {
            labels: monthlyRevenueData.map(d => d.month),
            datasets: [{
                label: 'Revenue',
                data: monthlyRevenueData.map(d => d.total),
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
            scales: { y: { beginAtZero: true, ticks: { callback: v => '$' + v.toLocaleString() } } }
        }
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

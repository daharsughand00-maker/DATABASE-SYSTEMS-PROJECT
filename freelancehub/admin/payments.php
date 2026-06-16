<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('admin');
require_once __DIR__ . '/../includes/db.php';

$stmt = $pdo->query(
    'SELECT p.*, j.title AS job_title, c.full_name AS client_name, f.full_name AS freelancer_name
     FROM payments p
     JOIN jobs j ON p.job_id = j.job_id
     JOIN users c ON p.client_id = c.user_id
     JOIN users f ON p.freelancer_id = f.user_id
     ORDER BY p.paid_at DESC, p.payment_id DESC'
);
$payments = $stmt->fetchAll();

$totalPaid = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'paid'")->fetchColumn();
$totalPending = (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'pending'")->fetchColumn();

$pageTitle = 'Payments';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Payments</h1>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Job</th>
                        <th>Client</th>
                        <th>Freelancer</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr>
                            <td colspan="6" class="text-muted">No payment records yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><strong><?= e($payment['job_title']) ?></strong></td>
                                <td><?= e($payment['client_name']) ?></td>
                                <td><?= e($payment['freelancer_name']) ?></td>
                                <td><?= e(format_money((float) $payment['amount'])) ?></td>
                                <td><span class="badge badge-<?= e($payment['status'] === 'paid' ? 'completed' : 'pending') ?>"><?= e(ucfirst($payment['status'])) ?></span></td>
                                <td><?= e(format_date($payment['paid_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-totals">
                        <td colspan="3"><strong>Totals</strong></td>
                        <td colspan="3">
                            <strong>Total Paid:</strong> <?= e(format_money($totalPaid)) ?>
                            &nbsp;|&nbsp;
                            <strong>Total Pending:</strong> <?= e(format_money($totalPending)) ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

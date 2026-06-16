<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('admin');
require_once __DIR__ . '/../includes/db.php';

$search = trim($_GET['search'] ?? '');
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) ($_POST['user_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($userId > 0 && in_array($action, ['deactivate', 'reactivate'], true)) {
        $checkStmt = $pdo->prepare("SELECT user_id, role FROM users WHERE user_id = ? AND role != 'admin'");
        $checkStmt->execute([$userId]);
        $targetUser = $checkStmt->fetch();

        if ($targetUser) {
            $newStatus = $action === 'deactivate' ? 0 : 1;
            $updateStmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE user_id = ?');
            $updateStmt->execute([$newStatus, $userId]);
            $message = $action === 'deactivate' ? 'User deactivated successfully.' : 'User reactivated successfully.';
        }
    }
}

$sql = "SELECT user_id, full_name, email, role, is_active, created_at
        FROM users WHERE role != 'admin'";
$params = [];

if ($search !== '') {
    $sql .= ' AND (full_name LIKE ? OR email LIKE ?)';
    $likeSearch = '%' . $search . '%';
    $params[] = $likeSearch;
    $params[] = $likeSearch;
}

$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
require_once __DIR__ . '/includes/admin_header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Users</h1>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card search-filter-card">
        <form method="GET" action="users.php" class="search-filter-form">
            <div class="search-filter-row">
                <input type="text" name="search" placeholder="Search by name or email" value="<?= e($search) ?>">
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="<?= e(base_url('admin/users.php')) ?>" class="btn btn-outline">Clear</a>
            </div>
        </form>
    </div>

    <p class="result-count">Showing <?= count($users) ?> user<?= count($users) !== 1 ? 's' : '' ?></p>

    <div class="card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Join Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><strong><?= e($user['full_name']) ?></strong></td>
                            <td><?= e($user['email']) ?></td>
                            <td><span class="badge badge-role badge-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span></td>
                            <td><?= e(format_date($user['created_at'])) ?></td>
                            <td>
                                <?php if ((int) $user['is_active']): ?>
                                    <span class="badge badge-completed">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-rejected">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="actions-cell">
                                <?php if ((int) $user['is_active']): ?>
                                    <form method="POST" action="" class="inline-form">
                                        <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                                        <input type="hidden" name="action" value="deactivate">
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Deactivate this user?')">Deactivate</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" action="" class="inline-form">
                                        <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                                        <input type="hidden" name="action" value="reactivate">
                                        <button type="submit" class="btn btn-sm btn-primary">Reactivate</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../includes/auth_check.php';
require_once __DIR__ . '/../includes/role_check.php';
require_role('client');
require_once __DIR__ . '/../includes/db.php';

$clientId = (int) $_SESSION['user_id'];
$errors = [];
$old = [
    'title'       => '',
    'category'    => '',
    'description' => '',
    'budget'      => '',
    'deadline'    => '',
];

$categories = [
    'Web Development',
    'Design',
    'Writing',
    'Marketing',
    'Mobile Development',
    'Data Science',
    'Other',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title']       = trim($_POST['title'] ?? '');
    $old['category']    = trim($_POST['category'] ?? '');
    $old['description'] = trim($_POST['description'] ?? '');
    $old['budget']      = trim($_POST['budget'] ?? '');
    $old['deadline']    = trim($_POST['deadline'] ?? '');

    if ($old['title'] === '') {
        $errors['title'] = 'Job title is required.';
    } elseif (strlen($old['title']) > 200) {
        $errors['title'] = 'Title must be 200 characters or less.';
    }

    if ($old['category'] === '') {
        $errors['category'] = 'Please select a category.';
    }

    if ($old['description'] === '') {
        $errors['description'] = 'Description is required.';
    }

    if ($old['budget'] === '') {
        $errors['budget'] = 'Budget is required.';
    } elseif (!is_numeric($old['budget']) || (float) $old['budget'] <= 0) {
        $errors['budget'] = 'Please enter a valid budget amount.';
    }

    if ($old['deadline'] === '') {
        $errors['deadline'] = 'Deadline is required.';
    } elseif (strtotime($old['deadline']) < strtotime('today')) {
        $errors['deadline'] = 'Deadline must be a future date.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            'INSERT INTO jobs (client_id, title, description, budget, deadline, category, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clientId,
            $old['title'],
            $old['description'],
            (float) $old['budget'],
            $old['deadline'],
            $old['category'],
            'open',
        ]);

        header('Location: ' . base_url('client/dashboard.php?posted=1'));
        exit;
    }
}

$pageTitle = 'Post a Job';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container dashboard">
    <div class="page-header">
        <h1>Post a New Job</h1>
        <a href="<?= e(base_url('client/dashboard.php')) ?>" class="btn btn-outline">← Back to Dashboard</a>
    </div>

    <div class="card form-card">
        <form method="POST" action="" class="form" id="postJobForm" novalidate>
            <div class="form-group <?= isset($errors['title']) ? 'has-error' : '' ?>">
                <label for="title">Job Title</label>
                <input type="text" id="title" name="title" value="<?= e($old['title']) ?>" required maxlength="200">
                <?php if (isset($errors['title'])): ?>
                    <span class="error-msg"><?= e($errors['title']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?= isset($errors['category']) ? 'has-error' : '' ?>">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <option value="">Select a category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category'])): ?>
                    <span class="error-msg"><?= e($errors['category']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?= isset($errors['description']) ? 'has-error' : '' ?>">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="6" required placeholder="Describe the project requirements..."><?= e($old['description']) ?></textarea>
                <?php if (isset($errors['description'])): ?>
                    <span class="error-msg"><?= e($errors['description']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <div class="form-group <?= isset($errors['budget']) ? 'has-error' : '' ?>">
                    <label for="budget">Budget ($)</label>
                    <input type="number" id="budget" name="budget" value="<?= e($old['budget']) ?>" min="1" step="0.01" required>
                    <?php if (isset($errors['budget'])): ?>
                        <span class="error-msg"><?= e($errors['budget']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="form-group <?= isset($errors['deadline']) ? 'has-error' : '' ?>">
                    <label for="deadline">Deadline</label>
                    <input type="date" id="deadline" name="deadline" value="<?= e($old['deadline']) ?>" required>
                    <?php if (isset($errors['deadline'])): ?>
                        <span class="error-msg"><?= e($errors['deadline']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Post Job</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

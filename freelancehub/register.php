<?php
session_start();

if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/includes/db.php';
    $redirect = match ($_SESSION['role']) {
        'client' => base_url('client/dashboard.php'),
        'freelancer' => base_url('freelancer/dashboard.php'),
        'admin' => base_url('admin/dashboard.php'),
        default => base_url('index.php'),
    };
    header('Location: ' . $redirect);
    exit;
}

require_once __DIR__ . '/includes/db.php';

$errors = [];
$old = [
    'full_name' => '',
    'email'     => '',
    'role'      => 'client',
    'bio'       => '',
    'skills'    => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim($_POST['full_name'] ?? '');
    $old['email']     = trim($_POST['email'] ?? '');
    $old['role']      = $_POST['role'] ?? 'client';
    $password         = $_POST['password'] ?? '';
    $confirmPassword  = $_POST['confirm_password'] ?? '';
    $old['bio']       = trim($_POST['bio'] ?? '');
    $old['skills']    = trim($_POST['skills'] ?? '');

    if ($old['full_name'] === '') {
        $errors['full_name'] = 'Full name is required.';
    } elseif (strlen($old['full_name']) > 100) {
        $errors['full_name'] = 'Full name must be 100 characters or less.';
    }

    if ($old['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'This email is already registered.';
        }
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }

    if ($confirmPassword === '') {
        $errors['confirm_password'] = 'Please confirm your password.';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!in_array($old['role'], ['client', 'freelancer'], true)) {
        $errors['role'] = 'Please select a valid role.';
    }

    if ($old['role'] === 'freelancer') {
        if ($old['bio'] === '') {
            $errors['bio'] = 'Bio is required for freelancers.';
        }
        if ($old['skills'] === '') {
            $errors['skills'] = 'Skills are required for freelancers.';
        }
    }

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $bio = $old['role'] === 'freelancer' ? $old['bio'] : null;
        $skills = $old['role'] === 'freelancer' ? $old['skills'] : null;

        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password, role, bio, skills) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $old['full_name'],
            $old['email'],
            $hashedPassword,
            $old['role'],
            $bio,
            $skills,
        ]);

        header('Location: ' . base_url('login.php?registered=1'));
        exit;
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container auth-container">
    <div class="auth-card">
        <h1>Create Your Account</h1>
        <p class="auth-subtitle">Join FreelanceHub as a client or freelancer</p>

        <form method="POST" action="" class="form" id="registerForm" novalidate>
            <div class="form-group <?= isset($errors['full_name']) ? 'has-error' : '' ?>">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>
                <?php if (isset($errors['full_name'])): ?>
                    <span class="error-msg"><?= e($errors['full_name']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?= isset($errors['email']) ? 'has-error' : '' ?>">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
                <?php if (isset($errors['email'])): ?>
                    <span class="error-msg"><?= e($errors['email']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-row">
                <div class="form-group <?= isset($errors['password']) ? 'has-error' : '' ?>">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required minlength="6">
                    <?php if (isset($errors['password'])): ?>
                        <span class="error-msg"><?= e($errors['password']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="form-group <?= isset($errors['confirm_password']) ? 'has-error' : '' ?>">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                    <?php if (isset($errors['confirm_password'])): ?>
                        <span class="error-msg"><?= e($errors['confirm_password']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group <?= isset($errors['role']) ? 'has-error' : '' ?>">
                <label for="role">I am a</label>
                <select id="role" name="role" required>
                    <option value="client" <?= $old['role'] === 'client' ? 'selected' : '' ?>>Client — I want to hire</option>
                    <option value="freelancer" <?= $old['role'] === 'freelancer' ? 'selected' : '' ?>>Freelancer — I want to work</option>
                </select>
                <?php if (isset($errors['role'])): ?>
                    <span class="error-msg"><?= e($errors['role']) ?></span>
                <?php endif; ?>
            </div>

            <div id="freelancerFields" class="freelancer-fields" style="<?= $old['role'] === 'freelancer' ? '' : 'display:none;' ?>">
                <div class="form-group <?= isset($errors['bio']) ? 'has-error' : '' ?>">
                    <label for="bio">Bio</label>
                    <textarea id="bio" name="bio" rows="3" placeholder="Tell clients about yourself..."><?= e($old['bio']) ?></textarea>
                    <?php if (isset($errors['bio'])): ?>
                        <span class="error-msg"><?= e($errors['bio']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="form-group <?= isset($errors['skills']) ? 'has-error' : '' ?>">
                    <label for="skills">Skills (comma-separated)</label>
                    <input type="text" id="skills" name="skills" value="<?= e($old['skills']) ?>" placeholder="PHP, JavaScript, Design">
                    <?php if (isset($errors['skills'])): ?>
                        <span class="error-msg"><?= e($errors['skills']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>

        <p class="auth-footer">Already have an account? <a href="<?= e(base_url('login.php')) ?>">Log in</a></p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

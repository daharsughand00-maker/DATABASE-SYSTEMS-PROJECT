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
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT user_id, full_name, email, password, role, is_active FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (!(int) $user['is_active']) {
                $errors['general'] = 'Your account has been deactivated. Please contact support.';
            } else {
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];

                $redirect = match ($user['role']) {
                    'client' => base_url('client/dashboard.php'),
                    'freelancer' => base_url('freelancer/dashboard.php'),
                    'admin' => base_url('admin/dashboard.php'),
                    default => base_url('index.php'),
                };
                header('Location: ' . $redirect);
                exit;
            }
        } else {
            $errors['general'] = 'Invalid email or password.';
        }
    }
}

$pageTitle = 'Login';
$registered = isset($_GET['registered']);
require_once __DIR__ . '/includes/header.php';
?>

<div class="container auth-container">
    <div class="auth-card">
        <h1>Welcome Back</h1>
        <p class="auth-subtitle">Sign in to your FreelanceHub account</p>

        <?php if ($registered): ?>
            <div class="alert alert-success">Registration successful! Please log in.</div>
        <?php endif; ?>

        <?php if (isset($errors['general'])): ?>
            <div class="alert alert-error"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="form" id="loginForm" novalidate>
            <div class="form-group <?= isset($errors['email']) ? 'has-error' : '' ?>">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
                <?php if (isset($errors['email'])): ?>
                    <span class="error-msg"><?= e($errors['email']) ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group <?= isset($errors['password']) ? 'has-error' : '' ?>">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
                <?php if (isset($errors['password'])): ?>
                    <span class="error-msg"><?= e($errors['password']) ?></span>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <p class="auth-footer">Don't have an account? <a href="<?= e(base_url('register.php')) ?>">Sign up</a></p>

        <div class="demo-credentials">
            <p><strong>Demo accounts</strong></p>
            <ul>
                <li>Client: sarah.client@email.com (password: <code>password</code>)</li>
                <li>Freelancer: alex.freelancer@email.com (password: <code>password</code>)</li>
                <li>Admin: admin@freelancehub.com (password: <code>password123</code>)</li>
            </ul>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

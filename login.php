<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($email === '' || $password === '') {
        $error = 'Enter email and password.';
    } elseif (loginUser($pdo, $email, $password)) {
        $u = currentUser();
        if ($u['role'] === 'admin') {
            header('Location: admin/index.php');
        } else {
            header('Location: user/index.php');
        }
        exit;
    } else {
        $error = 'Invalid credentials.';
    }
}

if (currentUser()) {
    header('Location: index.php');
    exit;
}

layout_head('Log in', 'public');
layout_nav('public');
?>
<div class="form-panel">
    <h1>Log in</h1>
    <p class="subtle">Members and staff — same gate, role-based dashboards.</p>
    <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">Account created. Log in to continue.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" class="stack">
        <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autocomplete="username" value="<?= h($_POST['email'] ?? '') ?>">
        </div>
        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Log in</button>
            <a class="btn btn-ghost" href="register.php">Create account</a>
        </div>
    </form>
    <p class="subtle" style="margin-top:2rem;font-size:0.85rem;">Demo admin: <code>admin@fitlifegym.com</code> / <code>password</code></p>
</div>
<?php layout_footer('public');

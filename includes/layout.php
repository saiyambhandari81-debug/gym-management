<?php
declare(strict_types=1);

/**
 * @param 'public'|'admin'|'user' $section
 */
function layout_head(string $title, string $section = 'public'): void
{
    $prefix = $section === 'public' ? '' : '../';
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> — FitLife Gym</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= h($prefix) ?>assets/css/style.css">
</head>
<body class="site <?= h($section) ?>">
<?php
}

function layout_nav(string $section = 'public'): void
{
    $p = $section === 'public' ? '' : '../';
    $u = currentUser();
    ?>
<header class="topbar">
    <a class="brand" href="<?= h($p) ?>index.php"><span class="brand-mark">FL</span> FitLife</a>
    <button type="button" class="nav-toggle" aria-label="Menu" data-nav-toggle></button>
    <nav class="nav-main" data-nav>
        <?php if ($section === 'public'): ?>
            <a href="<?= h($p) ?>index.php#mission">Mission</a>
            <a href="<?= h($p) ?>index.php#services">Services</a>
            <a href="<?= h($p) ?>index.php#equipment">Equipment</a>
            <a href="<?= h($p) ?>index.php#team">Team</a>
        <?php endif; ?>
        <?php if ($u): ?>
            <?php if ($u['role'] === 'admin'): ?>
                <a href="<?= h($p) ?>admin/index.php">Admin</a>
                <a href="<?= h($p) ?>admin/members.php">Members</a>
                <a href="<?= h($p) ?>admin/goals.php">Goals</a>
                <a href="<?= h($p) ?>admin/tasks.php">Tasks</a>
                <a href="<?= h($p) ?>admin/equipment.php">Equipment</a>
                <a href="<?= h($p) ?>admin/services.php">Services</a>
                <a href="<?= h($p) ?>admin/trainers.php">Trainers</a>
                <a href="<?= h($p) ?>admin/progress.php">Progress</a>
            <?php else: ?>
                <a href="<?= h($p) ?>user/index.php">Dashboard</a>
                <a href="<?= h($p) ?>user/goals.php">My Goals</a>
                <a href="<?= h($p) ?>user/tasks.php">My Tasks</a>
                <a href="<?= h($p) ?>user/profile.php">Profile</a>
            <?php endif; ?>
            <span class="nav-user"><?= h($u['name']) ?></span>
            <a class="btn btn-ghost btn-sm" href="<?= h($p) ?>logout.php">Log out</a>
        <?php else: ?>
            <a class="btn btn-ghost btn-sm" href="<?= h($p) ?>login.php">Log in</a>
            <a class="btn btn-primary btn-sm" href="<?= h($p) ?>register.php">Join</a>
        <?php endif; ?>
    </nav>
</header>
<main class="main-content">
<?php
}

function layout_footer(string $section = 'public'): void
{
    $p = $section === 'public' ? '' : '../';
    ?>
</main>
<footer class="site-footer">
    <div class="footer-inner">
        <p><strong>FitLife Gym</strong> — stay fit no matter what. Quality training on a budget.</p>
        <a href="<?= h($p) ?>index.php">Home</a>
    </div>
</footer>
<script src="<?= h($section === 'public' ? '' : '../') ?>assets/js/app.js"></script>
</body>
</html>
<?php
}

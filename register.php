<?php
declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

$error = '';
if (currentUser()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $weight = (float) ($_POST['weight_kg'] ?? 70);
    $height = (float) ($_POST['height_cm'] ?? 170);
    $target = ($_POST['target'] ?? 'fat_loss') === 'muscle_gain' ? 'muscle_gain' : 'fat_loss';
    $bf = isset($_POST['body_fat_percent']) && $_POST['body_fat_percent'] !== ''
        ? (float) $_POST['body_fat_percent'] : null;

    if ($name === '' || $email === '' || strlen($password) < 6) {
        $error = 'Name, email, and password (6+ chars) are required.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'That email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            try {
                $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)')
                    ->execute([$name, $email, $hash, 'user']);
                $uid = (int) $pdo->lastInsertId();
                $pdo->prepare(
                    'INSERT INTO members (user_id, weight_kg, height_cm, body_fat_percent, target) VALUES (?, ?, ?, ?, ?)'
                )->execute([$uid, $weight, $height, $bf, $target]);
                $mid = (int) $pdo->lastInsertId();
                logWeight($pdo, $mid, $weight, date('Y-m-d'));
                regenerateSystemTaskSuggestions($pdo, $mid, $target, $weight, $height);
                $pdo->commit();
                header('Location: login.php?registered=1');
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Could not register. Try again.';
            }
        }
    }
}

layout_head('Join', 'public');
layout_nav('public');
?>
<div class="form-panel" style="max-width:480px;">
    <h1>Create member account</h1>
    <p class="subtle">We’ll tailor tasks from your weight, height, and target.</p>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" class="stack">
        <div>
            <label for="name">Full name</label>
            <input type="text" id="name" name="name" required value="<?= h($_POST['name'] ?? '') ?>">
        </div>
        <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>">
        </div>
        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password">
        </div>
        <div class="inline-form" style="margin:0;">
            <div class="field">
                <label for="weight_kg">Weight (kg)</label>
                <input type="number" step="0.1" id="weight_kg" name="weight_kg" required value="<?= h($_POST['weight_kg'] ?? '70') ?>">
            </div>
            <div class="field">
                <label for="height_cm">Height (cm)</label>
                <input type="number" step="0.1" id="height_cm" name="height_cm" required value="<?= h($_POST['height_cm'] ?? '170') ?>">
            </div>
        </div>
        <div>
            <label for="body_fat_percent">Body fat % (optional)</label>
            <input type="number" step="0.1" id="body_fat_percent" name="body_fat_percent" value="<?= h($_POST['body_fat_percent'] ?? '') ?>">
        </div>
        <div>
            <label for="target">Primary target</label>
            <select id="target" name="target">
                <option value="fat_loss" <?= (($_POST['target'] ?? '') === 'muscle_gain') ? '' : 'selected' ?>>Fat loss</option>
                <option value="muscle_gain" <?= (($_POST['target'] ?? '') === 'muscle_gain') ? 'selected' : '' ?>>Muscle gain</option>
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Register</button>
            <a class="btn btn-ghost" href="login.php">Already a member</a>
        </div>
    </form>
</div>
<?php layout_footer('public');

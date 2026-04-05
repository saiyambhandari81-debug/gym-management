<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireAdmin();

$id = (int) ($_GET['id'] ?? 0);
$st = $pdo->prepare(
    'SELECT m.*, u.name, u.email FROM members m JOIN users u ON u.id = m.user_id WHERE m.id = ?'
);
$st->execute([$id]);
$member = $st->fetch();
if (!$member) {
    http_response_code(404);
    echo 'Member not found';
    exit;
}

$ta = $pdo->prepare('SELECT trainer_id FROM trainer_assignments WHERE member_id = ?');
$ta->execute([$id]);
$currentTrainer = $ta->fetchColumn();
$currentTrainer = $currentTrainer !== false ? (int) $currentTrainer : 0;

$trainers = $pdo->query('SELECT id, name FROM trainers ORDER BY name')->fetchAll();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $weight = (float) ($_POST['weight_kg'] ?? $member['weight_kg']);
    $height = (float) ($_POST['height_cm'] ?? $member['height_cm']);
    $bf = $_POST['body_fat_percent'] === '' || $_POST['body_fat_percent'] === null
        ? null : (float) $_POST['body_fat_percent'];
    $target = ($_POST['target'] ?? 'fat_loss') === 'muscle_gain' ? 'muscle_gain' : 'fat_loss';
    $tid = (int) ($_POST['trainer_id'] ?? 0);

    $pdo->prepare(
        'UPDATE members SET weight_kg = ?, height_cm = ?, body_fat_percent = ?, target = ? WHERE id = ?'
    )->execute([$weight, $height, $bf, $target, $id]);

    $pdo->prepare('DELETE FROM trainer_assignments WHERE member_id = ?')->execute([$id]);
    if ($tid > 0) {
        $pdo->prepare('INSERT INTO trainer_assignments (member_id, trainer_id) VALUES (?, ?)')
            ->execute([$id, $tid]);
    }

    if (
        (float) $member['weight_kg'] !== $weight
        || (float) $member['height_cm'] !== $height
        || $member['target'] !== $target
    ) {
        logWeight($pdo, $id, $weight, date('Y-m-d'));
        regenerateSystemTaskSuggestions($pdo, $id, $target, $weight, $height);
    }

    $msg = 'Member updated.';
    $st->execute([$id]);
    $member = $st->fetch();
    $ta->execute([$id]);
    $cur = $ta->fetchColumn();
    $currentTrainer = $cur !== false ? (int) $cur : 0;
}

$b = bmi((float) $member['weight_kg'], (float) $member['height_cm']);

layout_head('Edit member', 'admin');
layout_nav('admin');
?>
<h1 class="page-title"><?= h($member['name']) ?></h1>
<p class="subtle"><?= h($member['email']) ?> · BMI <?= h((string) $b) ?> (<?= h(bmiLabel($b)) ?>)</p>

<div class="admin-subnav">
    <a href="members.php">← Members</a>
    <a href="goals.php?member=<?= $id ?>">Goals for this member</a>
    <a href="tasks.php?member=<?= $id ?>">Tasks</a>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success"><?= h($msg) ?></div>
<?php endif; ?>

<div class="card" style="max-width:520px;">
    <form method="post" class="stack">
        <div class="inline-form" style="margin:0;">
            <div class="field">
                <label for="weight_kg">Weight (kg)</label>
                <input type="number" step="0.1" id="weight_kg" name="weight_kg" required value="<?= h((string) $member['weight_kg']) ?>">
            </div>
            <div class="field">
                <label for="height_cm">Height (cm)</label>
                <input type="number" step="0.1" id="height_cm" name="height_cm" required value="<?= h((string) $member['height_cm']) ?>">
            </div>
        </div>
        <div>
            <label for="body_fat_percent">Body fat %</label>
            <input type="number" step="0.1" id="body_fat_percent" name="body_fat_percent"
                   value="<?= $member['body_fat_percent'] !== null ? h((string) $member['body_fat_percent']) : '' ?>">
        </div>
        <div>
            <label for="target">Target</label>
            <select id="target" name="target">
                <option value="fat_loss" <?= $member['target'] === 'fat_loss' ? 'selected' : '' ?>>Fat loss</option>
                <option value="muscle_gain" <?= $member['target'] === 'muscle_gain' ? 'selected' : '' ?>>Muscle gain</option>
            </select>
        </div>
        <div>
            <label for="trainer_id">Assigned trainer</label>
            <select id="trainer_id" name="trainer_id">
                <option value="0">— None —</option>
                <?php foreach ($trainers as $t): ?>
                    <option value="<?= (int) $t['id'] ?>" <?= $currentTrainer === (int) $t['id'] ? 'selected' : '' ?>>
                        <?= h($t['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save</button>
        </div>
    </form>
</div>
<?php layout_footer('admin');

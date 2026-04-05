<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireMember();

$uid = currentUser()['id'];
$member = getMemberByUserId($pdo, $uid);
if (!$member) {
    ensureMemberRow($pdo, $uid);
    $member = getMemberByUserId($pdo, $uid);
}
$mid = (int) $member['id'];

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $weight = (float) ($_POST['weight_kg'] ?? $member['weight_kg']);
    $height = (float) ($_POST['height_cm'] ?? $member['height_cm']);
    $bf = $_POST['body_fat_percent'] === '' || $_POST['body_fat_percent'] === null
        ? null : (float) $_POST['body_fat_percent'];
    $target = ($_POST['target'] ?? 'fat_loss') === 'muscle_gain' ? 'muscle_gain' : 'fat_loss';

    $oldW = (float) $member['weight_kg'];
    $oldH = (float) $member['height_cm'];
    $oldT = $member['target'];

    $pdo->prepare(
        'UPDATE members SET weight_kg = ?, height_cm = ?, body_fat_percent = ?, target = ? WHERE id = ?'
    )->execute([$weight, $height, $bf, $target, $mid]);

    if ($oldW !== $weight || $oldH !== $height || $oldT !== $target) {
        logWeight($pdo, $mid, $weight, date('Y-m-d'));
        regenerateSystemTaskSuggestions($pdo, $mid, $target, $weight, $height);
        $msg = 'Profile updated. New BMI-based task suggestions were generated.';
    } else {
        $msg = 'Profile saved.';
    }

    $member = getMemberByUserId($pdo, $uid);
}

$b = bmi((float) $member['weight_kg'], (float) $member['height_cm']);

layout_head('My profile', 'user');
layout_nav('user');
?>
<h1 class="page-title">Body metrics</h1>
<p class="subtle">Update weight and size to refresh recommendations. Current BMI: <?= h((string) $b) ?> (<?= h(bmiLabel($b)) ?>).</p>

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
            <label for="body_fat_percent">Body fat % (optional)</label>
            <input type="number" step="0.1" id="body_fat_percent" name="body_fat_percent"
                   value="<?= $member['body_fat_percent'] !== null ? h((string) $member['body_fat_percent']) : '' ?>">
        </div>
        <div>
            <label for="target">Primary target</label>
            <select id="target" name="target">
                <option value="fat_loss" <?= $member['target'] === 'fat_loss' ? 'selected' : '' ?>>Fat loss</option>
                <option value="muscle_gain" <?= $member['target'] === 'muscle_gain' ? 'selected' : '' ?>>Muscle gain</option>
            </select>
        </div>
        <p class="subtle" style="font-size:0.9rem;">Changing weight, height, or target replaces pending <em>system</em> tasks with new suggestions.</p>
        <button type="submit" class="btn btn-primary">Save</button>
    </form>
</div>
<?php layout_footer('user');

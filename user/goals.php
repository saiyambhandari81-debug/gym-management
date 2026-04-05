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
$target = $member['target'];

$planPresets = [
    'fat_loss' => [
        ['goal_name' => 'Morning cardio', 'target_value' => 30, 'unit' => 'min'],
        ['goal_name' => 'Daily steps', 'target_value' => 10000, 'unit' => 'steps'],
        ['goal_name' => 'Calorie deficit check-in', 'target_value' => 1, 'unit' => 'log'],
        ['goal_name' => 'Hydration', 'target_value' => 2.5, 'unit' => 'L water'],
    ],
    'muscle_gain' => [
        ['goal_name' => 'Strength session', 'target_value' => 1, 'unit' => 'session'],
        ['goal_name' => 'Protein intake', 'target_value' => 1.8, 'unit' => 'g per kg BW'],
        ['goal_name' => 'Progressive overload note', 'target_value' => 1, 'unit' => 'lift tracked'],
        ['goal_name' => 'Sleep', 'target_value' => 8, 'unit' => 'hours'],
    ],
];

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['complete_id'])) {
        $gid = (int) $_POST['complete_id'];
        $chk = $pdo->prepare('SELECT id FROM daily_goals WHERE id = ? AND member_id = ?');
        $chk->execute([$gid, $mid]);
        if ($chk->fetch()) {
            $pdo->prepare('UPDATE daily_goals SET status = ? WHERE id = ?')->execute(['completed', $gid]);
            $msg = 'Goal marked complete.';
        }
    }
    if (isset($_POST['add_goal'])) {
        $name = trim((string) ($_POST['goal_name'] ?? ''));
        $val = (float) ($_POST['target_value'] ?? 1);
        $unit = trim((string) ($_POST['unit'] ?? 'session'));
        $gd = (string) ($_POST['goal_date'] ?? date('Y-m-d'));
        if ($name !== '') {
            $pdo->prepare(
                'INSERT INTO daily_goals (member_id, goal_name, target_value, unit, status, goal_date) VALUES (?,?,?,?,?,?)'
            )->execute([$mid, $name, $val, $unit, 'pending', $gd]);
            $msg = 'Goal added to your plan.';
        }
    }
    if (isset($_POST['apply_preset'])) {
        $idx = (int) ($_POST['preset_index'] ?? -1);
        $list = $planPresets[$target] ?? [];
        if (isset($list[$idx])) {
            $p = $list[$idx];
            $gd = (string) ($_POST['goal_date'] ?? date('Y-m-d'));
            $pdo->prepare(
                'INSERT INTO daily_goals (member_id, goal_name, target_value, unit, status, goal_date) VALUES (?,?,?,?,?,?)'
            )->execute([$mid, $p['goal_name'], $p['target_value'], $p['unit'], 'pending', $gd]);
            $msg = 'Plan goal added for ' . $gd . '.';
        }
    }
}

$goals = $pdo->prepare(
    'SELECT * FROM daily_goals WHERE member_id = ? ORDER BY goal_date DESC, id DESC LIMIT 100'
);
$goals->execute([$mid]);
$rows = $goals->fetchAll();

layout_head('My goals', 'user');
layout_nav('user');
?>
<h1 class="page-title">Daily goals</h1>
<p class="subtle">Portfolio: pick goals from your <?= $target === 'muscle_gain' ? 'muscle gain' : 'fat loss' ?> plan or add your own.</p>

<?php if ($msg): ?>
    <div class="alert alert-success"><?= h($msg) ?></div>
<?php endif; ?>

<div class="card" style="margin-bottom:1.5rem;">
    <h3 style="margin-top:0;">Add from project plan</h3>
    <div class="stack">
        <?php foreach ($planPresets[$target] as $i => $p): ?>
            <form method="post" class="goal-row" style="margin:0;">
                <input type="hidden" name="apply_preset" value="1">
                <input type="hidden" name="preset_index" value="<?= $i ?>">
                <div>
                    <strong><?= h($p['goal_name']) ?></strong>
                    <span class="subtle" style="display:block;margin:0;">Target: <?= h((string) $p['target_value']) ?> <?= h($p['unit']) ?></span>
                </div>
                <div class="inline-form" style="margin:0;">
                    <div class="field">
                        <label for="gd<?= $i ?>">Date</label>
                        <input type="date" id="gd<?= $i ?>" name="goal_date" value="<?= h(date('Y-m-d')) ?>">
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Add</button>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</div>

<div class="card" style="margin-bottom:1.5rem;">
    <h3 style="margin-top:0;">Custom goal</h3>
    <form method="post" class="stack">
        <input type="hidden" name="add_goal" value="1">
        <div>
            <label for="goal_name">Goal name</label>
            <input type="text" id="goal_name" name="goal_name" required>
        </div>
        <div class="inline-form" style="margin:0;">
            <div class="field">
                <label for="target_value">Target value</label>
                <input type="number" step="0.01" id="target_value" name="target_value" value="1">
            </div>
            <div class="field">
                <label for="unit">Unit</label>
                <input type="text" id="unit" name="unit" value="session">
            </div>
            <div class="field">
                <label for="goal_date2">Date</label>
                <input type="date" id="goal_date2" name="goal_date" value="<?= h(date('Y-m-d')) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Save goal</button>
    </form>
</div>

<h2 class="section-title" style="font-size:1.5rem;">Your goals</h2>
<?php foreach ($rows as $g): ?>
    <div class="goal-row">
        <div>
            <strong><?= h($g['goal_name']) ?></strong>
            <span class="subtle" style="display:block;margin:0;">
                <?= h($g['goal_date']) ?> · <?= h((string) $g['target_value']) ?> <?= h($g['unit']) ?>
            </span>
        </div>
        <div style="display:flex;align-items:center;gap:0.75rem;">
            <span class="badge <?= $g['status'] === 'completed' ? 'badge-done' : 'badge-pending' ?>"><?= h($g['status']) ?></span>
            <?php if ($g['status'] === 'pending'): ?>
                <form method="post">
                    <input type="hidden" name="complete_id" value="<?= (int) $g['id'] ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Mark done</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if (!$rows): ?>
    <p class="subtle">No goals yet — add one from your plan above.</p>
<?php endif; ?>

<?php layout_footer('user');

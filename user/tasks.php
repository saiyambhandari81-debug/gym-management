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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['task_id'], $_POST['new_status'])) {
    $tid = (int) $_POST['task_id'];
    $ns = (string) $_POST['new_status'];
    if (!in_array($ns, ['pending', 'in_progress', 'completed'], true)) {
        $ns = 'pending';
    }
    $chk = $pdo->prepare('SELECT id FROM tasks WHERE id = ? AND member_id = ?');
    $chk->execute([$tid, $mid]);
    if ($chk->fetch()) {
        $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ?')->execute([$ns, $tid]);
        $msg = 'Task updated.';
    }
}

$tasks = $pdo->prepare(
    'SELECT * FROM tasks WHERE member_id = ? ORDER BY due_date IS NULL, due_date ASC, created_at DESC'
);
$tasks->execute([$mid]);
$rows = $tasks->fetchAll();

layout_head('My tasks', 'user');
layout_nav('user');
?>
<h1 class="page-title">Trainer &amp; system tasks</h1>
<p class="subtle">Tasks refresh when you update weight or target — BMI-aware suggestions for your goal.</p>

<?php if ($msg): ?>
    <div class="alert alert-success"><?= h($msg) ?></div>
<?php endif; ?>

<?php foreach ($rows as $t): ?>
    <div class="task-row">
        <div style="flex:1;min-width:200px;">
            <p style="margin:0;"><?= h($t['task_description']) ?></p>
            <span class="subtle" style="font-size:0.85rem;">
                <?= (int) $t['assigned_by_trainer'] === 1 ? 'Trainer' : 'System' ?>
                <?php if ($t['due_date']): ?>
                    · Due <?= h($t['due_date']) ?>
                <?php endif; ?>
            </span>
        </div>
        <span class="badge <?= $t['status'] === 'completed' ? 'badge-done' : 'badge-pending' ?>"><?= h($t['status']) ?></span>
        <?php if ($t['status'] !== 'completed'): ?>
            <form method="post" style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                <input type="hidden" name="task_id" value="<?= (int) $t['id'] ?>">
                <?php if ($t['status'] === 'pending'): ?>
                    <button type="submit" name="new_status" value="in_progress" class="btn btn-ghost btn-sm">Start</button>
                <?php endif; ?>
                <button type="submit" name="new_status" value="completed" class="btn btn-primary btn-sm">Complete</button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php if (!$rows): ?>
    <p class="subtle">No tasks yet. Update your profile or ask your coach for assignments.</p>
<?php endif; ?>

<?php layout_footer('user');

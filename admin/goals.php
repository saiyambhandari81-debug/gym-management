<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireAdmin();

$filterMember = (int) ($_GET['member'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_goal'])) {
    $mid = (int) ($_POST['member_id'] ?? 0);
    $name = trim((string) ($_POST['goal_name'] ?? ''));
    $val = (float) ($_POST['target_value'] ?? 1);
    $unit = trim((string) ($_POST['unit'] ?? 'session'));
    $gd = (string) ($_POST['goal_date'] ?? date('Y-m-d'));
    if ($mid && $name !== '') {
        $pdo->prepare(
            'INSERT INTO daily_goals (member_id, goal_name, target_value, unit, status, goal_date) VALUES (?,?,?,?,?,?)'
        )->execute([$mid, $name, $val, $unit, 'pending', $gd]);
    }
    header('Location: goals.php' . ($filterMember ? '?member=' . $filterMember : ''));
    exit;
}

$members = $pdo->query(
    'SELECT m.id, u.name FROM members m JOIN users u ON u.id = m.user_id ORDER BY u.name'
)->fetchAll();

$sql = 'SELECT g.*, u.name AS member_name 
        FROM daily_goals g 
        JOIN members m ON m.id = g.member_id 
        JOIN users u ON u.id = m.user_id';
$params = [];
if ($filterMember > 0) {
    $sql .= ' WHERE g.member_id = ?';
    $params[] = $filterMember;
}
$sql .= ' ORDER BY g.goal_date DESC, g.id DESC LIMIT 200';
$st = $pdo->prepare($sql);
$st->execute($params);
$goals = $st->fetchAll();

layout_head('Daily goals', 'admin');
layout_nav('admin');
?>
<h1 class="page-title">Daily goals</h1>
<p class="subtle">Create goals for members and track completion.</p>

<div class="admin-subnav">
    <a href="index.php">Dashboard</a>
    <a href="members.php">Members</a>
    <a href="tasks.php">Tasks</a>
</div>

<?php if ($members): ?>
<div class="card" style="margin-bottom:2rem;max-width:640px;">
    <h3 style="margin-top:0;">Assign goal</h3>
    <form method="post" class="stack">
        <input type="hidden" name="add_goal" value="1">
        <div>
            <label for="member_id">Member</label>
            <select id="member_id" name="member_id" required>
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['id'] ?>" <?= $filterMember === (int) $m['id'] ? 'selected' : '' ?>>
                        <?= h($m['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="goal_name">Goal name</label>
            <input type="text" id="goal_name" name="goal_name" required placeholder="e.g. 10k steps">
        </div>
        <div class="inline-form" style="margin:0;">
            <div class="field">
                <label for="target_value">Target value</label>
                <input type="number" step="0.01" id="target_value" name="target_value" value="1">
            </div>
            <div class="field">
                <label for="unit">Unit</label>
                <input type="text" id="unit" name="unit" value="session" placeholder="steps, g, min…">
            </div>
            <div class="field">
                <label for="goal_date">Date</label>
                <input type="date" id="goal_date" name="goal_date" value="<?= h(date('Y-m-d')) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Add goal</button>
    </form>
</div>
<?php else: ?>
    <p class="subtle">No members yet — a user must register first.</p>
<?php endif; ?>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>Date</th>
                <th>Member</th>
                <th>Goal</th>
                <th>Target</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($goals as $g): ?>
                <tr>
                    <td><?= h($g['goal_date']) ?></td>
                    <td><?= h($g['member_name']) ?></td>
                    <td><?= h($g['goal_name']) ?></td>
                    <td><?= h((string) $g['target_value']) ?> <?= h($g['unit']) ?></td>
                    <td>
                        <span class="badge <?= $g['status'] === 'completed' ? 'badge-done' : 'badge-pending' ?>">
                            <?= h($g['status']) ?>
                        </span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php layout_footer('admin');

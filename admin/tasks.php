<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireAdmin();

$filterMember = (int) ($_GET['member'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {
    $mid = (int) ($_POST['member_id'] ?? 0);
    $desc = trim((string) ($_POST['task_description'] ?? ''));
    $due = ($_POST['due_date'] ?? '') !== '' ? (string) $_POST['due_date'] : null;
    if ($mid && $desc !== '') {
        $pdo->prepare(
            'INSERT INTO tasks (member_id, task_description, assigned_by_trainer, due_date, status) VALUES (?,?,1,?,?)'
        )->execute([$mid, $desc, $due, 'pending']);
    }
    header('Location: tasks.php' . ($filterMember ? '?member=' . $filterMember : ''));
    exit;
}

$members = $pdo->query(
    'SELECT m.id, u.name FROM members m JOIN users u ON u.id = m.user_id ORDER BY u.name'
)->fetchAll();

$sql = 'SELECT t.*, u.name AS member_name 
        FROM tasks t 
        JOIN members m ON m.id = t.member_id 
        JOIN users u ON u.id = m.user_id';
$params = [];
if ($filterMember > 0) {
    $sql .= ' WHERE t.member_id = ?';
    $params[] = $filterMember;
}
$sql .= ' ORDER BY t.created_at DESC LIMIT 300';
$st = $pdo->prepare($sql);
$st->execute($params);
$tasks = $st->fetchAll();

layout_head('Tasks', 'admin');
layout_nav('admin');
?>
<h1 class="page-title">All tasks</h1>
<p class="subtle">Trainer-assigned and system-suggested tasks across members.</p>

<div class="admin-subnav">
    <a href="index.php">Dashboard</a>
    <a href="members.php">Members</a>
    <a href="goals.php">Goals</a>
</div>

<?php if ($members): ?>
<div class="card" style="margin-bottom:2rem;max-width:640px;">
    <h3 style="margin-top:0;">Assign task (trainer)</h3>
    <form method="post" class="stack">
        <input type="hidden" name="add_task" value="1">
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
            <label for="task_description">Description</label>
            <textarea id="task_description" name="task_description" required placeholder="Trainer notes…"></textarea>
        </div>
        <div>
            <label for="due_date">Due date (optional)</label>
            <input type="date" id="due_date" name="due_date">
        </div>
        <button type="submit" class="btn btn-primary">Create task</button>
    </form>
</div>
<?php else: ?>
    <p class="subtle">No members yet.</p>
<?php endif; ?>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>Member</th>
                <th>Task</th>
                <th>Source</th>
                <th>Due</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tasks as $t): ?>
                <tr>
                    <td><?= h($t['member_name']) ?></td>
                    <td><?= h($t['task_description']) ?></td>
                    <td><?= (int) $t['assigned_by_trainer'] === 1 ? 'Trainer' : 'System' ?></td>
                    <td><?= $t['due_date'] ? h($t['due_date']) : '—' ?></td>
                    <td><span class="badge badge-pending"><?= h($t['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php layout_footer('admin');

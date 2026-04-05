<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireAdmin();

$rows = $pdo->query(
    'SELECT m.id, u.name, u.email, m.weight_kg, m.height_cm, m.body_fat_percent, m.target,
            t.name AS trainer_name, ta.trainer_id
     FROM members m
     JOIN users u ON u.id = m.user_id
     LEFT JOIN trainer_assignments ta ON ta.member_id = m.id
     LEFT JOIN trainers t ON t.id = ta.trainer_id
     ORDER BY u.name'
)->fetchAll();

layout_head('Members', 'admin');
layout_nav('admin');
?>
<h1 class="page-title">Members</h1>
<p class="subtle">View profiles, edit metrics, assign trainers.</p>

<div class="admin-subnav">
    <a href="index.php">Dashboard</a>
    <a href="goals.php">Goals</a>
    <a href="tasks.php">Tasks</a>
</div>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Weight</th>
                <th>Height</th>
                <th>BF%</th>
                <th>Target</th>
                <th>Trainer</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h($r['name']) ?></td>
                    <td><?= h($r['email']) ?></td>
                    <td><?= h((string) $r['weight_kg']) ?> kg</td>
                    <td><?= h((string) $r['height_cm']) ?> cm</td>
                    <td><?= $r['body_fat_percent'] !== null ? h((string) $r['body_fat_percent']) : '—' ?></td>
                    <td><?= $r['target'] === 'muscle_gain' ? 'Muscle' : 'Fat loss' ?></td>
                    <td><?= h($r['trainer_name'] ?? '—') ?></td>
                    <td><a href="member_edit.php?id=<?= (int) $r['id'] ?>">Manage</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php layout_footer('admin');

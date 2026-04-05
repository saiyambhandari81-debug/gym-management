<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireAdmin();

$rows = $pdo->query(
    'SELECT m.id, u.name,
            SUM(CASE WHEN g.status = "completed" THEN 1 ELSE 0 END) AS done,
            COUNT(g.id) AS total
     FROM members m
     JOIN users u ON u.id = m.user_id
     LEFT JOIN daily_goals g ON g.member_id = m.id AND g.goal_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY m.id, u.name
     ORDER BY u.name'
)->fetchAll();

layout_head('Member progress', 'admin');
layout_nav('admin');
?>
<h1 class="page-title">Goal progress (30 days)</h1>
<p class="subtle">Completion rate per member for portfolio tracking.</p>

<div class="admin-subnav">
    <a href="index.php">Dashboard</a>
    <a href="goals.php">Manage goals</a>
</div>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Member</th><th>Completed</th><th>Total goals</th><th>Rate</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r):
                $total = (int) $r['total'];
                $done = (int) $r['done'];
                $rate = $total > 0 ? round(100 * $done / $total) : 0;
                ?>
                <tr>
                    <td><?= h($r['name']) ?></td>
                    <td><?= $done ?></td>
                    <td><?= $total ?></td>
                    <td><?= $rate ?>%</td>
                    <td><a href="member_edit.php?id=<?= (int) $r['id'] ?>">Profile</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php layout_footer('admin');

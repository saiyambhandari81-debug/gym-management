<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireAdmin();

$members = (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn();
$goalsDone = (int) $pdo->query('SELECT COUNT(*) FROM daily_goals WHERE status = "completed" AND goal_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)')->fetchColumn();
$tasksOpen = (int) $pdo->query('SELECT COUNT(*) FROM tasks WHERE status IN ("pending","in_progress")')->fetchColumn();
$trainers = (int) $pdo->query('SELECT COUNT(*) FROM trainers')->fetchColumn();

layout_head('Admin dashboard', 'admin');
layout_nav('admin');
?>
<h1 class="page-title">Admin dashboard</h1>
<p class="subtle">Overview of members, goals, and open tasks.</p>

<div class="admin-subnav">
    <a href="members.php">Members</a>
    <a href="goals.php">Daily goals</a>
    <a href="tasks.php">Tasks</a>
    <a href="equipment.php">Equipment</a>
    <a href="services.php">Services</a>
    <a href="trainers.php">Trainers</a>
    <a href="progress.php">Progress</a>
</div>

<div class="stats-row">
    <div class="stat-pill"><strong><?= $members ?></strong><span>Members</span></div>
    <div class="stat-pill"><strong><?= $goalsDone ?></strong><span>Goals done (7d)</span></div>
    <div class="stat-pill"><strong><?= $tasksOpen ?></strong><span>Open tasks</span></div>
    <div class="stat-pill"><strong><?= $trainers ?></strong><span>Trainers</span></div>
</div>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Recent members</th><th>Weight</th><th>Height</th><th>Target</th><th></th></tr>
        </thead>
        <tbody>
            <?php
            $q = $pdo->query(
                'SELECT m.id, u.name, m.weight_kg, m.height_cm, m.target 
                 FROM members m JOIN users u ON u.id = m.user_id 
                 ORDER BY m.created_at DESC LIMIT 8'
            );
            foreach ($q as $row): ?>
                <tr>
                    <td><?= h($row['name']) ?></td>
                    <td><?= h((string) $row['weight_kg']) ?> kg</td>
                    <td><?= h((string) $row['height_cm']) ?> cm</td>
                    <td><?= $row['target'] === 'muscle_gain' ? 'Muscle gain' : 'Fat loss' ?></td>
                    <td><a href="member_edit.php?id=<?= (int) $row['id'] ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php layout_footer('admin');

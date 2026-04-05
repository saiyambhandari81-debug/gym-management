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

$wl = $pdo->prepare(
    'SELECT logged_at, weight_kg FROM weight_logs WHERE member_id = ? ORDER BY logged_at ASC LIMIT 60'
);
$wl->execute([$mid]);
$weightLogs = $wl->fetchAll();

$stats = goalCompletionStats($pdo, $mid);
$b = bmi((float) $member['weight_kg'], (float) $member['height_cm']);

$trainer = $pdo->prepare(
    'SELECT t.name, t.specialty FROM trainer_assignments ta 
     JOIN trainers t ON t.id = ta.trainer_id WHERE ta.member_id = ?'
);
$trainer->execute([$mid]);
$coach = $trainer->fetch();

$labels = array_column($weightLogs, 'logged_at');
$dataW = array_map(static fn ($r) => (float) $r['weight_kg'], $weightLogs);

layout_head('My dashboard', 'user');
layout_nav('user');
?>
<h1 class="page-title">Hi, <?= h(currentUser()['name']) ?></h1>
<p class="subtle">
    Target: <strong><?= $member['target'] === 'muscle_gain' ? 'Muscle gain' : 'Fat loss' ?></strong>
    · BMI <?= h((string) $b) ?> (<?= h(bmiLabel($b)) ?>)
    <?php if ($coach): ?>
        · Coach: <?= h($coach['name']) ?> (<?= h($coach['specialty']) ?>)
    <?php endif; ?>
</p>

<div class="stats-row">
    <div class="stat-pill"><strong><?= h((string) $member['weight_kg']) ?></strong><span>kg current</span></div>
    <div class="stat-pill"><strong><?= h((string) $member['height_cm']) ?></strong><span>cm height</span></div>
    <div class="stat-pill"><strong><?= (int) $stats['rate'] ?>%</strong><span>Goals done (30d)</span></div>
</div>

<div class="dashboard-grid">
    <div class="chart-box">
        <h2>Weight trend</h2>
        <canvas id="chartWeight" height="220"></canvas>
    </div>
    <div class="chart-box">
        <h2>Goal completion (30 days)</h2>
        <canvas id="chartGoals" height="220"></canvas>
    </div>
</div>

<p style="margin-top:2rem;">
    <a class="btn btn-primary" href="goals.php">My daily goals</a>
    <a class="btn btn-ghost" href="tasks.php">My tasks</a>
    <a class="btn btn-ghost" href="profile.php">Update metrics</a>
</p>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  var wLabels = <?= json_encode($labels, JSON_THROW_ON_ERROR) ?>;
  var wData = <?= json_encode($dataW, JSON_THROW_ON_ERROR) ?>;
  var done = <?= (int) $stats['done'] ?>;
  var total = <?= (int) $stats['total'] ?>;
  var pending = Math.max(0, total - done);

  var ctx1 = document.getElementById('chartWeight');
  if (ctx1 && wLabels.length) {
    new Chart(ctx1, {
      type: 'line',
      data: {
        labels: wLabels,
        datasets: [{
          label: 'Weight (kg)',
          data: wData,
          borderColor: '#00d4aa',
          backgroundColor: 'rgba(0, 212, 170, 0.15)',
          tension: 0.3,
          fill: true
        }]
      },
      options: {
        plugins: { legend: { labels: { color: '#e8eef4' } } },
        scales: {
          x: { ticks: { color: '#8fa3b8' }, grid: { color: '#2a3644' } },
          y: { ticks: { color: '#8fa3b8' }, grid: { color: '#2a3644' } }
        }
      }
    });
  } else if (ctx1) {
    ctx1.parentElement.querySelector('h2').textContent += ' — log weight on your profile to see history.';
  }

  var ctx2 = document.getElementById('chartGoals');
  if (ctx2) {
    new Chart(ctx2, {
      type: 'doughnut',
      data: {
        labels: ['Completed', 'Pending'],
        datasets: [{
          data: total ? [done, pending] : [1, 0],
          backgroundColor: ['#00d4aa', '#ff6b35'],
          borderWidth: 0
        }]
      },
      options: {
        plugins: {
          legend: { position: 'bottom', labels: { color: '#e8eef4' } }
        }
      }
    });
  }
})();
</script>
<?php layout_footer('user');

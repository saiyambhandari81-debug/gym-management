<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_tr'])) {
        $pdo->prepare(
            'INSERT INTO trainers (name, specialty, photo_url, bio) VALUES (?,?,?,?)'
        )->execute([
            trim((string) $_POST['name']),
            trim((string) $_POST['specialty']),
            trim((string) ($_POST['photo_url'] ?? '')) ?: 'assets/img/trainer-placeholder.svg',
            trim((string) ($_POST['bio'] ?? '')),
        ]);
    }
    if (isset($_POST['delete_id'])) {
        $pdo->prepare('DELETE FROM trainers WHERE id = ?')->execute([(int) $_POST['delete_id']]);
    }
    if (isset($_POST['update_id'])) {
        $pdo->prepare(
            'UPDATE trainers SET name = ?, specialty = ?, photo_url = ?, bio = ? WHERE id = ?'
        )->execute([
            trim((string) $_POST['name']),
            trim((string) $_POST['specialty']),
            trim((string) ($_POST['photo_url'] ?? '')) ?: 'assets/img/trainer-placeholder.svg',
            trim((string) ($_POST['bio'] ?? '')),
            (int) $_POST['update_id'],
        ]);
    }
    header('Location: trainers.php');
    exit;
}

$rows = $pdo->query('SELECT * FROM trainers ORDER BY name')->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
if ($editId) {
    $st = $pdo->prepare('SELECT * FROM trainers WHERE id = ?');
    $st->execute([$editId]);
    $editRow = $st->fetch();
}

layout_head('Trainers', 'admin');
layout_nav('admin');
?>
<h1 class="page-title">Trainers (team)</h1>
<p class="subtle">Shown on the homepage team section and available for member assignment.</p>

<div class="admin-subnav">
    <a href="equipment.php">Equipment</a>
    <a href="services.php">Services</a>
</div>

<div class="card" style="margin-bottom:2rem;max-width:640px;">
    <h3 style="margin-top:0;"><?= $editRow ? 'Edit trainer' : 'Add trainer' ?></h3>
    <form method="post" class="stack">
        <?php if ($editRow): ?>
            <input type="hidden" name="update_id" value="<?= (int) $editRow['id'] ?>">
        <?php else: ?>
            <input type="hidden" name="add_tr" value="1">
        <?php endif; ?>
        <div>
            <label for="name">Name</label>
            <input type="text" id="name" name="name" required value="<?= h($editRow['name'] ?? '') ?>">
        </div>
        <div>
            <label for="specialty">Specialty</label>
            <input type="text" id="specialty" name="specialty" required value="<?= h($editRow['specialty'] ?? '') ?>">
        </div>
        <div>
            <label for="photo_url">Photo URL</label>
            <input type="url" id="photo_url" name="photo_url" placeholder="https://…"
                   value="<?= h($editRow['photo_url'] ?? '') ?>">
        </div>
        <div>
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio"><?= h($editRow['bio'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><?= $editRow ? 'Update' : 'Add' ?></button>
        <?php if ($editRow): ?>
            <a class="btn btn-ghost" href="trainers.php">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Name</th><th>Specialty</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h($r['name']) ?></td>
                    <td><?= h($r['specialty']) ?></td>
                    <td>
                        <a href="trainers.php?edit=<?= (int) $r['id'] ?>">Edit</a>
                        <form method="post" style="display:inline;margin-left:0.5rem;" onsubmit="return confirm('Delete?');">
                            <input type="hidden" name="delete_id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php layout_footer('admin');

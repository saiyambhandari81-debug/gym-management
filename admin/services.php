<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_sv'])) {
        $price = $_POST['price_monthly'] === '' || $_POST['price_monthly'] === null
            ? null : (float) $_POST['price_monthly'];
        $pdo->prepare(
            'INSERT INTO services (name, description, price_monthly) VALUES (?,?,?)'
        )->execute([
            trim((string) $_POST['name']),
            trim((string) ($_POST['description'] ?? '')),
            $price,
        ]);
    }
    if (isset($_POST['delete_id'])) {
        $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([(int) $_POST['delete_id']]);
    }
    if (isset($_POST['update_id'])) {
        $price = $_POST['price_monthly'] === '' || $_POST['price_monthly'] === null
            ? null : (float) $_POST['price_monthly'];
        $pdo->prepare(
            'UPDATE services SET name = ?, description = ?, price_monthly = ? WHERE id = ?'
        )->execute([
            trim((string) $_POST['name']),
            trim((string) ($_POST['description'] ?? '')),
            $price,
            (int) $_POST['update_id'],
        ]);
    }
    header('Location: services.php');
    exit;
}

$rows = $pdo->query('SELECT * FROM services ORDER BY name')->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
if ($editId) {
    $st = $pdo->prepare('SELECT * FROM services WHERE id = ?');
    $st->execute([$editId]);
    $editRow = $st->fetch();
}

layout_head('Services', 'admin');
layout_nav('admin');
?>
<h1 class="page-title">Services</h1>
<p class="subtle">Plans and add-ons advertised on the homepage.</p>

<div class="admin-subnav">
    <a href="equipment.php">Equipment</a>
    <a href="trainers.php">Trainers</a>
</div>

<div class="card" style="margin-bottom:2rem;max-width:560px;">
    <h3 style="margin-top:0;"><?= $editRow ? 'Edit service' : 'Add service' ?></h3>
    <form method="post" class="stack">
        <?php if ($editRow): ?>
            <input type="hidden" name="update_id" value="<?= (int) $editRow['id'] ?>">
        <?php else: ?>
            <input type="hidden" name="add_sv" value="1">
        <?php endif; ?>
        <div>
            <label for="name">Name</label>
            <input type="text" id="name" name="name" required value="<?= h($editRow['name'] ?? '') ?>">
        </div>
        <div>
            <label for="description">Description</label>
            <textarea id="description" name="description"><?= h($editRow['description'] ?? '') ?></textarea>
        </div>
        <div>
            <label for="price_monthly">Monthly price (optional)</label>
            <input type="number" step="0.01" id="price_monthly" name="price_monthly"
                   value="<?= $editRow && $editRow['price_monthly'] !== null ? h((string) $editRow['price_monthly']) : '' ?>">
        </div>
        <button type="submit" class="btn btn-primary"><?= $editRow ? 'Update' : 'Add' ?></button>
        <?php if ($editRow): ?>
            <a class="btn btn-ghost" href="services.php">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Name</th><th>Price / mo</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h($r['name']) ?></td>
                    <td><?= $r['price_monthly'] !== null ? '$' . h(number_format((float) $r['price_monthly'], 2)) : '—' ?></td>
                    <td>
                        <a href="services.php?edit=<?= (int) $r['id'] ?>">Edit</a>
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

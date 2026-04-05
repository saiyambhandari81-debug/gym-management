<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_eq'])) {
        $pdo->prepare(
            'INSERT INTO equipment (name, description, category, quantity) VALUES (?,?,?,?)'
        )->execute([
            trim((string) $_POST['name']),
            trim((string) ($_POST['description'] ?? '')),
            trim((string) ($_POST['category'] ?? '')) ?: null,
            max(0, (int) ($_POST['quantity'] ?? 1)),
        ]);
    }
    if (isset($_POST['delete_id'])) {
        $pdo->prepare('DELETE FROM equipment WHERE id = ?')->execute([(int) $_POST['delete_id']]);
    }
    if (isset($_POST['update_id'])) {
        $pdo->prepare(
            'UPDATE equipment SET name = ?, description = ?, category = ?, quantity = ? WHERE id = ?'
        )->execute([
            trim((string) $_POST['name']),
            trim((string) ($_POST['description'] ?? '')),
            trim((string) ($_POST['category'] ?? '')) ?: null,
            max(0, (int) ($_POST['quantity'] ?? 1)),
            (int) $_POST['update_id'],
        ]);
    }
    header('Location: equipment.php');
    exit;
}

$rows = $pdo->query('SELECT * FROM equipment ORDER BY category, name')->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
if ($editId) {
    $st = $pdo->prepare('SELECT * FROM equipment WHERE id = ?');
    $st->execute([$editId]);
    $editRow = $st->fetch();
}

layout_head('Equipment', 'admin');
layout_nav('admin');
?>
<h1 class="page-title">Equipment</h1>
<p class="subtle">Manage floor inventory shown on the public site.</p>

<div class="admin-subnav">
    <a href="services.php">Services</a>
    <a href="trainers.php">Trainers</a>
</div>

<div class="card" style="margin-bottom:2rem;max-width:560px;">
    <h3 style="margin-top:0;"><?= $editRow ? 'Edit equipment' : 'Add equipment' ?></h3>
    <form method="post" class="stack">
        <?php if ($editRow): ?>
            <input type="hidden" name="update_id" value="<?= (int) $editRow['id'] ?>">
        <?php else: ?>
            <input type="hidden" name="add_eq" value="1">
        <?php endif; ?>
        <div>
            <label for="name">Name</label>
            <input type="text" id="name" name="name" required value="<?= h($editRow['name'] ?? '') ?>">
        </div>
        <div>
            <label for="description">Description</label>
            <textarea id="description" name="description"><?= h($editRow['description'] ?? '') ?></textarea>
        </div>
        <div class="inline-form" style="margin:0;">
            <div class="field">
                <label for="category">Category</label>
                <input type="text" id="category" name="category" value="<?= h($editRow['category'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" min="0" value="<?= h((string) ($editRow['quantity'] ?? 1)) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?= $editRow ? 'Update' : 'Add' ?></button>
        <?php if ($editRow): ?>
            <a class="btn btn-ghost" href="equipment.php">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Name</th><th>Category</th><th>Qty</th><th></th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h($r['name']) ?></td>
                    <td><?= h($r['category'] ?? '—') ?></td>
                    <td><?= (int) $r['quantity'] ?></td>
                    <td>
                        <a href="equipment.php?edit=<?= (int) $r['id'] ?>">Edit</a>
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

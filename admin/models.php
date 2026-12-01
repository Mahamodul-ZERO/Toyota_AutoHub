
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $brand_id = (int)($_POST['brand_id'] ?? 0);
    $model_name = trim($_POST['model_name'] ?? '');

    if (in_array($action, ['add', 'edit'], true)) {
        if ($brand_id <= 0 || $model_name === '') {
            flash('error', 'Please enter model name and select a brand.');
        } else {
            $check = $pdo->prepare("
                SELECT id FROM car_models
                WHERE brand_id = ? AND model_name = ? AND id != ?
            ");
            $check->execute([$brand_id, $model_name, $id]);
            
            if ($check->fetch()) {
                flash('error', 'This model already exists for this brand.');
            } else {
                if ($action === 'add') {
                    $stmt = $pdo->prepare("
                        INSERT INTO car_models (brand_id, model_name)
                        VALUES (?, ?)
                    ");
                    $stmt->execute([$brand_id, $model_name]);
                    flash('success', 'Model added successfully.');
                } elseif ($action === 'edit' && $id > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE car_models
                        SET brand_id = ?, model_name = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$brand_id, $model_name, $id]);
                    flash('success', 'Model updated successfully.');
                }
            }
        }
    }

    if ($action === 'delete' && $id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM car_models WHERE id = ?");
            $stmt->execute([$id]);
            flash('success', 'Model deleted successfully.');
        } catch (PDOException $e) {
            flash('error', 'This model is being used by a vehicle. It cannot be deleted.');
        }
    }

    redirect('models.php');
}

$edit_id = (int)($_GET['edit'] ?? 0);
$edit_model = null;

if ($edit_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM car_models WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_model = $stmt->fetch();
}

$brands = $pdo->query("
    SELECT id, brand_name FROM brands ORDER BY brand_name
")->fetchAll();

$models = $pdo->query("
    SELECT m.id, m.model_name, m.brand_id, b.brand_name,
           COUNT(DISTINCT c.id) AS total_cars
    FROM car_models m
    LEFT JOIN brands b ON b.id = m.brand_id
    LEFT JOIN cars c ON c.model_id = m.id
    GROUP BY m.id, m.model_name, m.brand_id, b.brand_name
    ORDER BY b.brand_name, m.model_name
")->fetchAll();

$page_title = 'Model Management';
require __DIR__.'/../includes/admin_header.php';
?>

<style>
.model-panel {
    background: #fff;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 22px;
}
.model-form {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.model-form input,
.model-form select {
    flex: 1;
    min-width: 180px;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
}
.model-form button,
.action-btn {
    padding: 10px 17px;
    border: 0;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
}
.model-table {
    width: 100%;
    border-collapse: collapse;
}
.model-table th,
.model-table td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}
.edit-btn {
    background: #e8efff;
    color: #2454a6;
}
.delete-btn {
    background: #ffe9e9;
    color: #c62828;
}
</style>

<div class="model-panel">
    <h2><?= $edit_model ? 'Edit Model' : 'Add New Model' ?></h2>

    <form method="POST" class="model-form">
        <?= csrf_token() ?>

        <input type="hidden" name="action"
               value="<?= $edit_model ? 'edit' : 'add' ?>">

        <?php if ($edit_model): ?>
            <input type="hidden" name="id"
                   value="<?= (int)$edit_model['id'] ?>">
        <?php endif; ?>

        <select name="brand_id" required>
            <option value="">Select Brand</option>
            <?php foreach ($brands as $brand): ?>
                <option value="<?= (int)$brand['id'] ?>"
                    <?= (int)($edit_model['brand_id'] ?? 0) === (int)$brand['id'] ? 'selected' : '' ?>>
                    <?= e($brand['brand_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="text" name="model_name"
               placeholder="Enter model name"
               value="<?= e($edit_model['model_name'] ?? '') ?>"
               required>

        <button type="submit">
            <?= $edit_model ? 'Update Model' : 'Add Model' ?>
        </button>

        <?php if ($edit_model): ?>
            <a href="models.php">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<div class="model-panel">
    <h2>All Models (<?= count($models) ?>)</h2>

    <div style="overflow-x:auto">
        <table class="model-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Brand</th>
                    <th>Model Name</th>
                    <th>Total Cars</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($models as $model): ?>
                <tr>
                    <td><?= (int)$model['id'] ?></td>
                    <td><?= e($model['brand_name'] ?? '') ?></td>
                    <td><?= e($model['model_name']) ?></td>
                    <td><?= (int)$model['total_cars'] ?></td>
                    <td>
                        <a class="action-btn edit-btn"
                           href="models.php?edit=<?= (int)$model['id'] ?>">
                            Edit
                        </a>

                        <form method="POST" style="display:inline"
                              onsubmit="return confirm('Are you sure you want to delete this model?')">
                            <?= csrf_token() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id"
                                   value="<?= (int)$model['id'] ?>">
                            <button class="action-btn delete-btn" type="submit">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$models): ?>
                <tr><td colspan="5">No models found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

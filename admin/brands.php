
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? '';
    $name = trim($_POST['brand_name'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'add' && $name !== '') {
        $check = $pdo->prepare("SELECT id FROM brands WHERE brand_name = ?");
        $check->execute([$name]);

        if ($check->fetch()) {
            flash('error', 'This brand already exists.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO brands (brand_name) VALUES (?)");
            $stmt->execute([$name]);
            flash('success', 'Brand added successfully.');
        }
    }

    if ($action === 'edit' && $id > 0 && $name !== '') {
        $stmt = $pdo->prepare("UPDATE brands SET brand_name = ? WHERE id = ?");
        $stmt->execute([$name, $id]);
        flash('success', 'Brand updated successfully.');
    }

    if ($action === 'delete' && $id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM brands WHERE id = ?");
            $stmt->execute([$id]);
            flash('success', 'Brand deleted successfully.');
        } catch (PDOException $e) {
            flash('error', 'This brand is being used by vehicles or models. Delete those references first.');
        }
    }

    redirect('brands.php');
}

$edit_id = (int)($_GET['edit'] ?? 0);
$edit_brand = null;

if ($edit_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM brands WHERE id = ?");
    $stmt->execute([$edit_id]);
    $edit_brand = $stmt->fetch();
}

$brands = $pdo->query("
    SELECT b.id, b.brand_name, COUNT(DISTINCT c.id) AS total_cars
    FROM brands b
    LEFT JOIN cars c ON c.brand_id = b.id
    GROUP BY b.id, b.brand_name
    ORDER BY b.brand_name ASC
")->fetchAll();

$page_title = 'Brand Management';
require __DIR__.'/../includes/admin_header.php';
?>

<style>
.brand-panel {
    background: #fff;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 22px;
}
.brand-form {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.brand-form input {
    flex: 1;
    min-width: 200px;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
}
.brand-form button, .action-btn {
    padding: 10px 17px;
    border: 0;
    border-radius: 6px;
    cursor: pointer;
    text-decoration: none;
}
.brand-table {
    width: 100%;
    border-collapse: collapse;
}
.brand-table th, .brand-table td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}
.edit-btn { background: #e8efff; color: #2454a6; }
.delete-btn { background: #ffe9e9; color: #c62828; }
</style>

<div class="brand-panel">
    <h2><?= $edit_brand ? 'Edit Brand' : 'Add New Brand' ?></h2>

    <form method="POST" class="brand-form">
        <?= csrf_token() ?>

        <input type="hidden" name="action"
               value="<?= $edit_brand ? 'edit' : 'add' ?>">

        <?php if ($edit_brand): ?>
            <input type="hidden" name="id"
                   value="<?= (int)$edit_brand['id'] ?>">
        <?php endif; ?>

        <input type="text" name="brand_name"
               placeholder="Enter brand name"
               value="<?= e($edit_brand['brand_name'] ?? '') ?>"
               required>

        <button type="submit">
            <?= $edit_brand ? 'Update Brand' : 'Add Brand' ?>
        </button>

        <?php if ($edit_brand): ?>
            <a href="brands.php">Cancel</a>
        <?php endif; ?>
    </form>
</div>

<div class="brand-panel">
    <h2>All Brands (<?= count($brands) ?>)</h2>

    <div style="overflow-x:auto">
        <table class="brand-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Brand Name</th>
                    <th>Total Cars</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($brands as $brand): ?>
                <tr>
                    <td><?= (int)$brand['id'] ?></td>
                    <td><?= e($brand['brand_name']) ?></td>
                    <td><?= (int)$brand['total_cars'] ?></td>
                    <td>
                        <a class="action-btn edit-btn"
                           href="brands.php?edit=<?= (int)$brand['id'] ?>">
                            Edit
                        </a>

                        <form method="POST" style="display:inline"
                              onsubmit="return confirm('Are you sure you want to delete this brand?')">
                            <?= csrf_token() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id"
                                   value="<?= (int)$brand['id'] ?>">
                            <button class="action-btn delete-btn" type="submit">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$brands): ?>
                <tr><td colspan="4">No brands found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

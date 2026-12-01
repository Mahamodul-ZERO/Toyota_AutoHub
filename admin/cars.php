
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];

    $s = $pdo->prepare("DELETE FROM car_images WHERE car_id=?");
    $s->execute([$id]);

    $s = $pdo->prepare("DELETE FROM cars WHERE id=?");
    $s->execute([$id]);

    flash('Vehicle deleted.');
    redirect('cars.php');
}

$q = trim($_GET['q'] ?? '');

$sql = "
    SELECT
        c.*,
        b.brand_name,
        m.model_name,
        (
            SELECT ci.image_path
            FROM car_images ci
            WHERE ci.car_id = c.id
            ORDER BY ci.id ASC
            LIMIT 1
        ) AS car_image
    FROM cars c
    LEFT JOIN brands b ON b.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
";

$args = [];

if($q !== ''){
    $sql .= " WHERE b.brand_name LIKE ? OR m.model_name LIKE ? OR c.chassis_number LIKE ?";
    $args = ["%$q%", "%$q%", "%$q%"];
}

$sql .= " ORDER BY c.id DESC";

$s = $pdo->prepare($sql);
$s->execute($args);
$cars = $s->fetchAll();

$page_title = 'Vehicle inventory';
require __DIR__.'/../includes/admin_header.php';
?>

<div class="toolbar">

    <form class="search" method="get">
        <input
            name="q"
            placeholder="Search brand, model or chassis..."
            value="<?= e($q) ?>"
        >
        <button class="btn">Search</button>
    </form>

    <a class="btn" href="car_add.php">＋ Add vehicle</a>

</div>

<div class="panel table-wrap">

<table>

    <thead>
        <tr>
            <th>Vehicle</th>
            <th>Year</th>
            <th>Price</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>

    <tbody>

    <?php foreach($cars as $c): ?>

        <tr>

            <td>

                <a
                    href="car_view.php?id=<?= (int)$c['id'] ?>"
                    style="display:flex;align-items:center;gap:12px;text-decoration:none;color:inherit;"
                >

                    <?php if(!empty($c['car_image'])): ?>

                        <img
                            src="../<?= e($c['car_image']) ?>"
                            alt="Car image"
                            style="width:85px;height:60px;object-fit:cover;border-radius:7px;"
                        >

                    <?php else: ?>

                        <div style="width:85px;height:60px;background:#eee;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:11px;color:#666;">
                            No Image
                        </div>

                    <?php endif; ?>

                    <div>
                        <b>
                            <?= e(($c['brand_name'] ?? '').' '.($c['model_name'] ?? '')) ?>
                        </b>

                        <small>
                            <?= e($c['chassis_number'] ?? '') ?>
                        </small>
                    </div>

                </a>

            </td>

            <td><?= e($c['year']) ?></td>

            <td><?= money($c['selling_price']) ?></td>

            <td>
                <span class="pill">
                    <?= e($c['status']) ?>
                </span>
            </td>

            <td>
                <a href="car_add.php?id=<?= (int)$c['id'] ?>">Edit</a>
                ·
                <a
                    onclick="return confirm('Delete this vehicle?')"
                    href="?delete=<?= (int)$c['id'] ?>"
                >
                    Delete
                </a>
            </td>

        </tr>

    <?php endforeach; ?>

    <?php if(!$cars): ?>

        <tr>
            <td colspan="5">No vehicles found.</td>
        </tr>

    <?php endif; ?>

    </tbody>

</table>

</div>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

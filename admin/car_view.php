
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect('cars.php');
}

$stmt = $pdo->prepare("
    SELECT c.*, b.brand_name, m.model_name
    FROM cars c
    LEFT JOIN brands b ON b.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$car = $stmt->fetch();

if (!$car) {
    flash('Vehicle not found.');
    redirect('cars.php');
}

$stmt = $pdo->prepare("
    SELECT image_path
    FROM car_images
    WHERE car_id = ?
    ORDER BY id ASC
");
$stmt->execute([$id]);
$images = $stmt->fetchAll();

$page_title = 'Vehicle Details';
require __DIR__.'/../includes/admin_header.php';
?>

<div style="margin-bottom:20px;">
    <a class="btn" href="cars.php">← Back to Vehicles</a>
</div>

<div class="panel" style="padding:22px;">

    <h2>
        <?= e($car['brand_name'].' '.$car['model_name']) ?>
    </h2>

    <p>
        <b>Price:</b> <?= money($car['selling_price']) ?>
        &nbsp; | &nbsp;
        <b>Status:</b> <?= e($car['status']) ?>
    </p>

    <hr>

    <h3>Vehicle Gallery</h3>

    <?php if ($images): ?>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:15px;margin:20px 0;">

            <?php foreach ($images as $image): ?>

                <div>
                    <img
                        src="../<?= e($image['image_path']) ?>"
                        alt="Vehicle Image"
                        style="width:100%;height:200px;object-fit:cover;border-radius:10px;"
                    >
                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <p>No images uploaded for this vehicle.</p>

    <?php endif; ?>

    <hr>

    <h3>Vehicle Information</h3>

    <table style="width:100%;border-collapse:collapse;">
        <tbody>

        <?php
        $details = [
            'Brand' => $car['brand_name'],
            'Model' => $car['model_name'],
            'Year' => $car['year'],
            'Condition' => $car['condition_type'],
            'Color' => $car['color'],
            'Mileage' => $car['mileage'],
            'Engine' => $car['engine'],
            'Transmission' => $car['transmission'],
            'Fuel Type' => $car['fuel_type'],
            'Chassis Number' => $car['chassis_number'],
            'Engine Number' => $car['engine_number'],
            'Purchase Price' => money($car['purchase_price']),
            'Extra Cost' => money($car['extra_cost']),
            'Selling Price' => money($car['selling_price']),
            'Status' => $car['status']
        ];

        foreach ($details as $label => $value):
        ?>

            <tr>
                <td style="padding:10px;border-bottom:1px solid #ddd;">
                    <b><?= e($label) ?></b>
                </td>

                <td style="padding:10px;border-bottom:1px solid #ddd;">
                    <?= e((string)($value ?? '')) ?>
                </td>
            </tr>

        <?php endforeach; ?>

        </tbody>
    </table>

    <?php if (!empty($car['description'])): ?>
        <h3>Description</h3>
        <p><?= nl2br(e($car['description'])) ?></p>
    <?php endif; ?>

    <div style="margin-top:20px;">
        <a class="btn" href="car_add.php?id=<?= $id ?>">Edit Vehicle</a>
    </div>

</div>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

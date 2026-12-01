
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

$car = [
    'brand_id'=>'',
    'model_id'=>'',
    'year'=>'',
    'condition_type'=>'',
    'color'=>'',
    'mileage'=>'',
    'engine'=>'',
    'transmission'=>'',
    'fuel_type'=>'',
    'chassis_number'=>'',
    'engine_number'=>'',
    'purchase_price'=>'',
    'extra_cost'=>'0',
    'selling_price'=>'',
    'status'=>'Available',
    'description'=>''
];

if ($id) {
    $s = $pdo->prepare("SELECT * FROM cars WHERE id=?");
    $s->execute([$id]);
    $car = $s->fetch() ?: $car;
}

$brands = $pdo->query(
    "SELECT * FROM brands ORDER BY brand_name"
)->fetchAll();

$models = $pdo->query(
    "SELECT * FROM car_models ORDER BY model_name"
)->fetchAll();

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    foreach ($car as $k => $v) {
        $car[$k] = $_POST[$k] ?? $v;
    }

    try {
        $fields = [
            'brand_id','model_id','year','condition_type',
            'color','mileage','engine','transmission',
            'fuel_type','chassis_number','engine_number',
            'purchase_price','extra_cost','selling_price',
            'status','description'
        ];

        // Check selected model belongs to selected brand
        $check = $pdo->prepare(
            "SELECT id FROM car_models WHERE id=? AND brand_id=?"
        );

        $check->execute([
            $_POST['model_id'] ?? 0,
            $_POST['brand_id'] ?? 0
        ]);

        if (!$check->fetch()) {
            throw new Exception('Invalid brand or model selected.');
        }

        // Save vehicle details
        if ($id) {
            $sets = implode(',', array_map(
                fn($f) => "$f=?", $fields
            ));

            $vals = array_map(
                fn($f) => $_POST[$f] ?? null, $fields
            );

            $vals[] = $id;

            $pdo->prepare(
                "UPDATE cars SET $sets WHERE id=?"
            )->execute($vals);

            $carId = $id;

        } else {
            $cols = implode(',', $fields);
            $marks = implode(',', array_fill(0, count($fields), '?'));

            $vals = array_map(
                fn($f) => $_POST[$f] ?? null, $fields
            );

            $pdo->prepare(
                "INSERT INTO cars($cols) VALUES($marks)"
            )->execute($vals);

            $carId = (int)$pdo->lastInsertId();
        }

        // Upload multiple car images
        if (isset($_FILES['car_images'])) {

            $files = $_FILES['car_images'];
            $uploadDir = __DIR__.'/../uploads/cars/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            $total = count($files['name']);

            if ($total > 8) {
                throw new Exception('Maximum 8 images allowed.');
            }

            for ($i = 0; $i < $total; $i++) {

                if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                    throw new Exception('Image upload failed.');
                }

                if ($files['size'][$i] > 5 * 1024 * 1024) {
                    throw new Exception('Each image must be under 5 MB.');
                }

                $mime = $finfo->file($files['tmp_name'][$i]);

                if (!isset($allowedTypes[$mime])) {
                    throw new Exception(
                        'Only JPG, PNG and WEBP images are allowed.'
                    );
                }

                $extension = $allowedTypes[$mime];

                $filename = bin2hex(random_bytes(16))
                    .'.'.$extension;

                $destination = $uploadDir.$filename;

                if (!move_uploaded_file(
                    $files['tmp_name'][$i],
                    $destination
                )) {
                    throw new Exception('Could not save uploaded image.');
                }

                $imagePath = 'uploads/cars/'.$filename;

                $imageStmt = $pdo->prepare(
                    "INSERT INTO car_images (car_id, image_path)
                     VALUES (?, ?)"
                );

                $imageStmt->execute([$carId, $imagePath]);
            }
        }

        flash('Vehicle saved successfully.');
        redirect('cars.php');

    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

$page_title = $id ? 'Edit vehicle' : 'Add vehicle';

require __DIR__.'/../includes/admin_header.php';
?>

<div class="panel">

<?php if ($err): ?>
    <div class="alert error"><?= e($err) ?></div>
<?php endif; ?>

<form method="post" class="form-grid" enctype="multipart/form-data">

<?= csrf_token() ?>

<label>
    Brand
    <select name="brand_id" id="brand_id" required>
        <option value="">Select Brand</option>

        <?php foreach ($brands as $brand): ?>
            <option
                value="<?= e($brand['id']) ?>"
                <?= (string)$car['brand_id'] === (string)$brand['id'] ? 'selected' : '' ?>
            >
                <?= e($brand['brand_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</label>

<label>
    Model
    <select name="model_id" id="model_id" required>
        <option value="">Select Model</option>

        <?php foreach ($models as $model): ?>
            <option
                value="<?= e($model['id']) ?>"
                data-brand="<?= e($model['brand_id']) ?>"
                <?= (string)$car['model_id'] === (string)$model['id'] ? 'selected' : '' ?>
            >
                <?= e($model['model_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</label>

<?php
$fields = [
    'year'=>'Year',
    'condition_type'=>'Condition',
    'color'=>'Color',
    'mileage'=>'Mileage (KM)',
    'engine'=>'Engine',
    'transmission'=>'Transmission',
    'fuel_type'=>'Fuel type',
    'chassis_number'=>'Chassis number',
    'engine_number'=>'Engine number',
    'purchase_price'=>'Purchase price',
    'extra_cost'=>'Extra costs',
    'selling_price'=>'Selling price'
];

foreach ($fields as $key => $label):
?>
    <label>
        <?= e($label) ?>
        <input
            name="<?= e($key) ?>"
            value="<?= e($car[$key] ?? '') ?>"
            <?= in_array($key, ['selling_price']) ? 'required' : '' ?>
        >
    </label>
<?php endforeach; ?>

<label>
    Status
    <select name="status">
        <?php foreach (['Available','Reserved','Sold'] as $st): ?>
            <option <?= ($car['status'] ?? '') === $st ? 'selected' : '' ?>>
                <?= e($st) ?>
            </option>
        <?php endforeach; ?>
    </select>
</label>

<label class="wide">
    Car Images (Maximum 8 images, 5 MB each)
    <input
        type="file"
        name="car_images[]"
        accept=".jpg,.jpeg,.png,.webp"
        multiple
    >
</label>

<label class="wide">
    Description
    <textarea name="description"><?= e($car['description'] ?? '') ?></textarea>
</label>

<div class="wide">
    <button class="btn">Save vehicle</button>
    <a href="cars.php">Cancel</a>
</div>

</form>
</div>

<script>
const brandSelect = document.getElementById('brand_id');
const modelSelect = document.getElementById('model_id');

function filterModels(resetModel = false) {
    const selectedBrand = brandSelect.value;

    if (resetModel) {
        modelSelect.value = '';
    }

    Array.from(modelSelect.options).forEach(option => {
        if (option.value === '') {
            option.hidden = false;
            return;
        }

        option.hidden = option.dataset.brand !== selectedBrand;
    });

    if (
        modelSelect.selectedOptions.length &&
        modelSelect.selectedOptions[0].hidden
    ) {
        modelSelect.value = '';
    }
}

brandSelect.addEventListener('change', () => filterModels(true));

filterModels();
</script>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

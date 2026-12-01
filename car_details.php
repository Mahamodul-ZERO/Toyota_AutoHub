
<?php
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect('index.php');
}

$stmt = $pdo->prepare("
    SELECT c.*, b.brand_name, m.model_name
    FROM cars c
    LEFT JOIN brands b ON b.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
    WHERE c.id = ? AND c.status = 'Available'
");
$stmt->execute([$id]);
$car = $stmt->fetch();

if (!$car) {
    http_response_code(404);
    exit('Vehicle not found.');
}

// Check customer login
$customer_logged_in = !empty($_SESSION['customer_id']);
$customer_id = $customer_logged_in ? (int)$_SESSION['customer_id'] : 0;

// Handle wishlist actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wishlist_action'])) {

    csrf_check();

    if (!$customer_logged_in) {
        redirect('customer/login.php');
    }

    $action = $_POST['wishlist_action'];

    if ($action === 'add') {

        $insert = $pdo->prepare("
            INSERT IGNORE INTO wishlists (customer_id, car_id)
            VALUES (?, ?)
        ");

        $insert->execute([$customer_id, $id]);

        flash('Vehicle added to your Wishlist.');

    } elseif ($action === 'remove') {

        $delete = $pdo->prepare("
            DELETE FROM wishlists
            WHERE customer_id = ? AND car_id = ?
        ");

        $delete->execute([$customer_id, $id]);

        flash('Vehicle removed from your Wishlist.');
    }

    redirect('car_details.php?id='.$id);
}

// Check whether vehicle is already in wishlist
$is_favorite = false;

if ($customer_logged_in) {

    $wish = $pdo->prepare("
        SELECT id FROM wishlists
        WHERE customer_id = ? AND car_id = ?
    ");

    $wish->execute([$customer_id, $id]);

    $is_favorite = (bool)$wish->fetch();
}

// Vehicle images
$stmt = $pdo->prepare("
    SELECT image_path
    FROM car_images
    WHERE car_id = ?
    ORDER BY id ASC
");
$stmt->execute([$id]);
$images = $stmt->fetchAll();

$page_title = 'Vehicle Details';
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title><?= e($car['brand_name'].' '.$car['model_name']) ?> - Auvex Motors</title>

<link rel="stylesheet" href="assets/css/style.css">

<style>

.details-container {
    max-width:1100px;
    margin:45px auto;
    padding:0 20px;
}

.gallery {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
    gap:16px;
    margin:25px 0;
}

.gallery img {
    width:100%;
    height:230px;
    object-fit:cover;
    border-radius:12px;
    cursor:pointer;
    transition:transform .2s;
}

.gallery img:hover {
    transform:scale(1.02);
}

.no-image {
    padding:70px 20px;
    text-align:center;
    background:#e8eee9;
    border-radius:12px;
}

.details-info {
    background:white;
    padding:25px;
    border-radius:12px;
    margin-top:25px;
}

.details-info table {
    width:100%;
    border-collapse:collapse;
}

.details-info td {
    padding:13px 10px;
    border-bottom:1px solid #eee;
}

.details-info td:first-child {
    font-weight:bold;
    width:40%;
}

.detail-price {
    font-size:25px;
    font-weight:bold;
    margin:20px 0;
}

.wishlist-form {
    display:inline-block;
    margin-right:10px;
}

.wishlist-btn {
    background:#333;
    color:white;
    border:0;
    padding:12px 18px;
    border-radius:6px;
    cursor:pointer;
    font-size:14px;
}

.wishlist-btn.remove {
    background:#a83232;
}

.wishlist-btn:hover {
    opacity:.85;
}

.lightbox {
    display:none;
    position:fixed;
    z-index:9999;
    inset:0;
    background:rgba(0,0,0,.94);
    align-items:center;
    justify-content:center;
    padding:25px;
}

.lightbox img {
    max-width:95%;
    max-height:85vh;
    object-fit:contain;
}

.lightbox .close {
    position:absolute;
    top:15px;
    right:25px;
    color:white;
    font-size:38px;
    cursor:pointer;
}

</style>

</head>

<body>

<header class="topbar">

    <a class="brand" href="index.php">
        AUVEX <span>MOTORS</span>
    </a>

    <nav>
        <a href="index.php">Home</a>
        <a href="index.php#cars">Available Cars</a>
        <a href="customer/register.php">Register</a>
        <a href="customer/login.php">Customer Login</a>
    </nav>

</header>

<main class="details-container">

    <a href="index.php#cars">← Back to Vehicles</a>

    <h1 style="margin-top:25px;">
        <?= e($car['brand_name'].' '.$car['model_name']) ?>
    </h1>

    <p class="eyebrow">VEHICLE GALLERY</p>

    <?php if ($images): ?>

        <div class="gallery">

            <?php foreach ($images as $image): ?>

                <?php
                $path = $image['image_path'];
                $fullPath = __DIR__.'/'.$path;
                ?>

                <?php if (is_file($fullPath)): ?>

                    <img
                        src="<?= e($path) ?>"
                        alt="<?= e($car['brand_name'].' '.$car['model_name']) ?>"
                        onclick="openImage(this.src)"
                    >

                <?php endif; ?>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="no-image">
            No vehicle images available.
        </div>

    <?php endif; ?>

    <section class="details-info">

        <h2>Vehicle Information</h2>

        <div class="detail-price">
            <?= money($car['selling_price']) ?>
        </div>

        <table>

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
                'Status' => $car['status']
            ];

            foreach ($details as $label => $value):

            ?>

                <tr>
                    <td><?= e($label) ?></td>
                    <td><?= e((string)($value ?? '')) ?></td>
                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

        <?php if (!empty($car['description'])): ?>

            <h3>Description</h3>

            <p><?= nl2br(e($car['description'])) ?></p>

        <?php endif; ?>

        <div style="margin-top:25px;">

            <?php if ($customer_logged_in): ?>

                <form method="post" class="wishlist-form">

                    <?= csrf_token() ?>

                    <?php if ($is_favorite): ?>

                        <input
                            type="hidden"
                            name="wishlist_action"
                            value="remove"
                        >

                        <button type="submit" class="wishlist-btn remove">
                            ♥ Remove from Wishlist
                        </button>

                    <?php else: ?>

                        <input
                            type="hidden"
                            name="wishlist_action"
                            value="add"
                        >

                        <button type="submit" class="wishlist-btn">
                            ♡ Add to Wishlist
                        </button>

                    <?php endif; ?>

                </form>

            <?php else: ?>

                <a class="wishlist-btn"
                   href="customer/login.php">
                    ♡ Login to Add Wishlist
                </a>

            <?php endif; ?>

            <a class="btn" href="customer/register.php">
                Register to Book →
            </a>

        </div>

    </section>

</main>

<div class="lightbox" id="imageLightbox" onclick="closeImage()">

    <span class="close">&times;</span>

    <img id="largeImage" src="" alt="Large Vehicle Image">

</div>

<script>

function openImage(src) {
    document.getElementById('largeImage').src = src;
    document.getElementById('imageLightbox').style.display = 'flex';
}

function closeImage() {
    document.getElementById('imageLightbox').style.display = 'none';
}

</script>

</body>
</html>

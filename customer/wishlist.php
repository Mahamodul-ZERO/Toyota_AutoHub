
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

customer_only();

$customer_id = (int)$_SESSION['customer_id'];

// Remove vehicle from wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $car_id = (int)($_POST['car_id'] ?? 0);

    if ($car_id > 0) {
        $stmt = $pdo->prepare("
            DELETE FROM wishlists
            WHERE customer_id = ? AND car_id = ?
        ");
        $stmt->execute([$customer_id, $car_id]);

        flash('Vehicle removed from your wishlist.');
    }

    redirect('wishlist.php');
}

// Get wishlist vehicles
$stmt = $pdo->prepare("
    SELECT
        c.id,
        c.year,
        c.selling_price,
        c.color,
        c.transmission,
        b.brand_name,
        m.model_name,
        (
            SELECT image_path
            FROM car_images
            WHERE car_id = c.id
            ORDER BY id ASC
            LIMIT 1
        ) AS image_path
    FROM wishlists w
    INNER JOIN cars c ON c.id = w.car_id
    LEFT JOIN brands b ON b.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
    WHERE w.customer_id = ?
    ORDER BY w.created_at DESC
");

$stmt->execute([$customer_id]);
$wishlist = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Wishlist | Auvex Motors</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
.wishlist-container {
    max-width:1100px;
    margin:40px auto;
    padding:0 20px;
}

.wishlist-grid {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
    gap:22px;
    margin-top:25px;
}

.wishlist-card {
    background:white;
    border-radius:14px;
    overflow:hidden;
    box-shadow:0 4px 18px rgba(0,0,0,.08);
}

.wishlist-card img {
    width:100%;
    height:190px;
    object-fit:cover;
}

.wishlist-content {
    padding:18px;
}

.wishlist-price {
    font-size:21px;
    font-weight:bold;
    margin:12px 0;
}

.wishlist-actions {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin-top:15px;
}

.remove-form {
    margin:0;
}

.empty-wishlist {
    background:white;
    padding:45px 20px;
    text-align:center;
    border-radius:12px;
    margin-top:25px;
}
</style>
</head>

<body>

<header class="topbar">
    <a class="brand" href="../index.php">AUVEX <span>MOTORS</span></a>
    <nav>
        <a href="../index.php">Home</a>
        <a href="account.php">My Account</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="wishlist-container">

    <a href="account.php">← Back to My Account</a>

    <h1 style="margin-top:25px;">My Wishlist</h1>
    <p>Your favorite vehicles are saved here.</p>

    <?php if ($wishlist): ?>

        <div class="wishlist-grid">

            <?php foreach ($wishlist as $car): ?>

                <div class="wishlist-card">

                    <?php if (!empty($car['image_path']) &&
                        is_file(__DIR__.'/../'.$car['image_path'])): ?>

                        <img
                            src="../<?= e($car['image_path']) ?>"
                            alt="Vehicle Image"
                        >

                    <?php else: ?>

                        <div style="height:190px;background:#eee;display:flex;align-items:center;justify-content:center;">
                            No Image Available
                        </div>

                    <?php endif; ?>

                    <div class="wishlist-content">

                        <h3>
                            <?= e($car['brand_name'].' '.$car['model_name']) ?>
                        </h3>

                        <p>Year: <?= e($car['year']) ?></p>
                        <p>Color: <?= e($car['color']) ?></p>
                        <p>Transmission: <?= e($car['transmission']) ?></p>

                        <div class="wishlist-price">
                            <?= money($car['selling_price']) ?>
                        </div>

                        <div class="wishlist-actions">

                            <a class="btn"
                               href="../car_details.php?id=<?= (int)$car['id'] ?>">
                                View Details
                            </a>

                            <form method="POST" class="remove-form"
                                  onsubmit="return confirm('Remove this vehicle from wishlist?');">

                                <?= csrf_token() ?>

                                <input type="hidden" name="car_id"
                                       value="<?= (int)$car['id'] ?>">

                                <button type="submit" class="btn"
                                        style="background:#b42318;">
                                    Remove
                                </button>

                            </form>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-wishlist">
            <h2>Your Wishlist Is Empty</h2>
            <p>You have not added any favorite vehicles yet.</p>

            <a class="btn" href="../index.php">
                Explore Vehicles
            </a>
        </div>

    <?php endif; ?>

</main>

</body>
</html>

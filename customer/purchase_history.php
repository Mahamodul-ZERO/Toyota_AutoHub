
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

customer_only();

$customer_id = (int)$_SESSION['customer_id'];

// Get customer purchase history
$stmt = $pdo->prepare("
    SELECT
        s.id AS sale_id,
        s.selling_price,
        s.discount,
        s.tax,
        s.total_amount,
        s.sale_date,
        i.id AS invoice_id,
        i.invoice_number,
        i.invoice_date,
        b.brand_name,
        m.model_name,
        c.year,
        c.color,
        (
            SELECT image_path
            FROM car_images
            WHERE car_id = c.id
            ORDER BY id ASC
            LIMIT 1
        ) AS image_path
    FROM sales s
    LEFT JOIN invoices i ON i.sale_id = s.id
    LEFT JOIN cars c ON c.id = s.car_id
    LEFT JOIN brands b ON b.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
    WHERE s.customer_id = ?
    ORDER BY s.sale_date DESC, s.id DESC
");

$stmt->execute([$customer_id]);
$purchases = $stmt->fetchAll();

// Purchase summary
$total_purchases = count($purchases);
$total_spent = 0;

foreach ($purchases as $purchase) {
    $total_spent += (float)$purchase['total_amount'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Purchase History | Auvex Motors</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
.purchase-container {
    max-width:1100px;
    margin:40px auto;
    padding:0 20px;
}

.purchase-summary {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:18px;
    margin:25px 0;
}

.summary-card {
    background:white;
    padding:22px;
    border:1px solid #e5e5e5;
    border-radius:12px;
}

.summary-card h2 {
    margin:10px 0 0;
}

.purchase-table-wrap {
    overflow-x:auto;
    background:white;
    border-radius:12px;
    margin-top:25px;
}

.purchase-table {
    width:100%;
    border-collapse:collapse;
    min-width:750px;
}

.purchase-table th,
.purchase-table td {
    padding:14px;
    text-align:left;
    border-bottom:1px solid #eee;
}

.purchase-table th {
    background:#f5f5f5;
}

.purchase-image {
    width:85px;
    height:65px;
    object-fit:cover;
    border-radius:8px;
}

.invoice-number {
    font-weight:bold;
    color:#333;
}

.empty-purchase {
    background:white;
    padding:45px 20px;
    text-align:center;
    border-radius:12px;
    margin-top:25px;
}

.back-link {
    display:inline-block;
    margin-bottom:15px;
}
</style>
</head>

<body>

<header class="topbar">
    <a class="brand" href="../index.php">
        AUVEX <span>MOTORS</span>
    </a>

    <nav>
        <a href="../index.php">Website</a>
        <a href="account.php">My Account</a>
        <a href="wishlist.php">My Wishlist</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="purchase-container">

    <a href="account.php" class="back-link">
        ← Back to My Account
    </a>

    <h1>My Purchase History</h1>

    <p>View all vehicles you have purchased from Auvex Motors.</p>

    <section class="purchase-summary">

        <div class="summary-card">
            <h3>Total Purchases</h3>
            <h2><?= $total_purchases ?></h2>
        </div>

        <div class="summary-card">
            <h3>Total Amount Spent</h3>
            <h2><?= money($total_spent) ?></h2>
        </div>

    </section>

    <?php if ($purchases): ?>

        <div class="purchase-table-wrap">

            <table class="purchase-table">

                <thead>
                    <tr>
                        <th>Vehicle</th>
                        <th>Invoice Number</th>
                        <th>Purchase Date</th>
                        <th>Selling Price</th>
                        <th>Discount</th>
                        <th>Tax</th>
                        <th>Total Amount</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($purchases as $purchase): ?>

                        <tr>

                            <td>
                                <?php if (!empty($purchase['image_path']) &&
                                    is_file(__DIR__.'/../'.$purchase['image_path'])): ?>

                                    <img
                                        class="purchase-image"
                                        src="../<?= e($purchase['image_path']) ?>"
                                        alt="Vehicle Image"
                                    >

                                <?php endif; ?>

                                <br>

                                <strong>
                                    <?= e(($purchase['brand_name'] ?? 'Unknown').' '.($purchase['model_name'] ?? 'Vehicle')) ?>
                                </strong>

                                <br>

                                <small>
                                    Year: <?= e($purchase['year'] ?? '') ?>
                                </small>
                            </td>

                            <td class="invoice-number">
                                <?= e($purchase['invoice_number'] ?? 'Not available') ?>
                            </td>

                            <td>
                                <?= e($purchase['sale_date'] ?? '') ?>
                            </td>

                            <td>
                                <?= money($purchase['selling_price']) ?>
                            </td>

                            <td>
                                <?= money($purchase['discount']) ?>
                            </td>

                            <td>
                                <?= money($purchase['tax']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= money($purchase['total_amount']) ?>
                                </strong>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div class="empty-purchase">

            <h2>No Purchase History Yet</h2>

            <p>
                You have not purchased any vehicles yet.
                Your purchases will appear here.
            </p>

            <a href="../index.php" class="btn">
                Explore Vehicles
            </a>

        </div>

    <?php endif; ?>

</main>

</body>
</html>

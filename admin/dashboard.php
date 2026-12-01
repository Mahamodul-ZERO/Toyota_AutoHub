
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

// Dashboard statistics
$stats = [
    'Total Vehicles' => (int)$pdo->query(
        "SELECT COUNT(*) FROM cars"
    )->fetchColumn(),

    'Available Cars' => (int)$pdo->query(
        "SELECT COUNT(*) FROM cars WHERE status='Available'"
    )->fetchColumn(),

    'Sold Cars' => (int)$pdo->query(
        "SELECT COUNT(*) FROM cars WHERE status='Sold'"
    )->fetchColumn(),

    'Total Customers' => (int)$pdo->query(
        "SELECT COUNT(*) FROM customers"
    )->fetchColumn(),

    'Pending Bookings' => (int)$pdo->query(
        "SELECT COUNT(*) FROM bookings WHERE status='Pending'"
    )->fetchColumn(),

    'Approved Bookings' => (int)$pdo->query(
        "SELECT COUNT(*) FROM bookings WHERE status='Approved'"
    )->fetchColumn(),

    'Total Bookings' => (int)$pdo->query(
        "SELECT COUNT(*) FROM bookings"
    )->fetchColumn(),

    'Total Sales' => (int)$pdo->query(
        "SELECT COUNT(*) FROM sales"
    )->fetchColumn()
];

// Recent vehicles
$recentVehicles = $pdo->query("
    SELECT
        c.id,
        c.year,
        c.selling_price,
        c.status,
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
    ORDER BY c.id DESC
    LIMIT 6
")->fetchAll();

// Recent booking requests
$recentBookings = $pdo->query("
    SELECT
        bk.id,
        bk.booking_date,
        bk.status,
        cu.name AS customer_name,
        cu.phone AS customer_phone,
        br.brand_name,
        m.model_name
    FROM bookings bk
    LEFT JOIN customers cu ON cu.id = bk.customer_id
    LEFT JOIN cars c ON c.id = bk.car_id
    LEFT JOIN brands br ON br.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
    ORDER BY bk.id DESC
    LIMIT 6
")->fetchAll();

$page_title = 'Dashboard';
require __DIR__.'/../includes/admin_header.php';
?>

<style>
.dashboard-stats {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
    gap:16px;
}

.dashboard-stats .stat-card {
    min-width:0;
}

.dashboard-table {
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}

.dashboard-table th,
.dashboard-table td {
    padding:12px;
    border-bottom:1px solid #ddd;
    text-align:left;
}

.dashboard-table th {
    background:#f5f5f5;
}

.dashboard-status {
    font-weight:bold;
}

@media(max-width:600px) {
    .dashboard-table {
        font-size:12px;
    }

    .dashboard-table th,
    .dashboard-table td {
        padding:8px 5px;
    }
}
</style>

<!-- Statistics -->
<div class="stat-grid dashboard-stats">

    <?php foreach ($stats as $k => $v): ?>

        <div class="stat-card">
            <p><?= e($k) ?></p>
            <strong><?= number_format($v) ?></strong>
        </div>

    <?php endforeach; ?>

</div>

<!-- Quick Actions -->
<section class="panel">

    <div class="section-head">
        <div>
            <p class="eyebrow">QUICK ACTIONS</p>
            <h2>Manage Your Showroom</h2>
        </div>
    </div>

    <div class="quick-links">
        <a href="car_add.php">＋ Add a Vehicle</a>
        <a href="cars.php">View Inventory</a>
        <a href="bookings.php">Manage Bookings</a>
        <a href="sales.php">Record a Sale</a>
        <a href="customers.php">View Customers</a>
        <a href="reports.php">Open Reports</a>
        <a href="contact_messages.php">Contact Messages</a>
    </div>

</section>

<!-- Recent Bookings -->
<section class="panel" style="margin-top:20px;">

    <div class="section-head">
        <div>
            <p class="eyebrow">CUSTOMER REQUESTS</p>
            <h2>Recent Booking Requests</h2>
        </div>

        <a class="btn" href="bookings.php">View All</a>
    </div>

    <?php if ($recentBookings): ?>

        <div style="overflow-x:auto;">

            <table class="dashboard-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Vehicle</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($recentBookings as $booking): ?>

                        <tr>

                            <td>#<?= (int)$booking['id'] ?></td>

                            <td>
                                <?= e($booking['customer_name'] ?? 'Unknown') ?>
                            </td>

                            <td>
                                <?= e($booking['customer_phone'] ?? '') ?>
                            </td>

                            <td>
                                <?= e(($booking['brand_name'] ?? 'Unknown').' '.($booking['model_name'] ?? 'Vehicle')) ?>
                            </td>

                            <td>
                                <?= e($booking['booking_date']) ?>
                            </td>

                            <td class="dashboard-status">
                                <?= e($booking['status']) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <p>No booking requests yet.</p>

    <?php endif; ?>

</section>

<!-- Recent Vehicles -->
<section class="panel" style="margin-top:20px;">

    <div class="section-head">
        <div>
            <p class="eyebrow">LATEST STOCK</p>
            <h2>Recent Vehicles</h2>
        </div>

        <a class="btn" href="cars.php">View All</a>
    </div>

    <?php if ($recentVehicles): ?>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:18px;">

            <?php foreach ($recentVehicles as $car): ?>

                <div style="border:1px solid #ddd;border-radius:12px;overflow:hidden;">

                    <?php if (!empty($car['car_image'])): ?>

                        <img
                            src="../<?= e($car['car_image']) ?>"
                            alt="Vehicle Image"
                            style="width:100%;height:170px;object-fit:cover;display:block;"
                        >

                    <?php else: ?>

                        <div style="height:170px;background:#eee;display:flex;align-items:center;justify-content:center;">
                            No Image
                        </div>

                    <?php endif; ?>

                    <div style="padding:14px;">

                        <h3 style="margin:0 0 8px;">
                            <?= e($car['brand_name'].' '.$car['model_name']) ?>
                        </h3>

                        <p><?= e((string)$car['year']) ?></p>

                        <p>
                            <b>Price:</b>
                            <?= money($car['selling_price']) ?>
                        </p>

                        <p>
                            <b>Status:</b>
                            <?= e($car['status']) ?>
                        </p>

                        <a class="btn" href="car_view.php?id=<?= (int)$car['id'] ?>">
                            View Details
                        </a>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <p>No vehicles added yet.</p>

    <?php endif; ?>

</section>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

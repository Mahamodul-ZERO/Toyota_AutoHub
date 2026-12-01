
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

// Handle booking approval or rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $booking_id = (int)($_POST['booking_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'approve' || $action === 'reject') {

        $new_status = ($action === 'approve')
            ? 'Approved'
            : 'Rejected';

        $update = $pdo->prepare("
            UPDATE bookings
            SET status = ?
            WHERE id = ?
            AND status = 'Pending'
        ");

        $update->execute([$new_status, $booking_id]);

        if ($update->rowCount() > 0) {
            flash("Booking {$new_status} successfully.");
        } else {
            flash('Booking could not be updated.');
        }

    } else {
        flash('Invalid action.');
    }

    redirect('bookings.php');
}

// Get all bookings
$query = $pdo->query("
    SELECT
        b.id,
        b.booking_date,
        b.status,
        cu.name AS customer_name,
        cu.email AS customer_email,
        cu.phone AS customer_phone,
        c.selling_price,
        br.brand_name,
        m.model_name
    FROM bookings b
    LEFT JOIN customers cu ON cu.id = b.customer_id
    LEFT JOIN cars c ON c.id = b.car_id
    LEFT JOIN brands br ON br.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
    ORDER BY b.id DESC
");

$bookings = $query->fetchAll();
?>

<!doctype html>
<html lang="en">

<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>Booking Management - Auvex Motors</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
.booking-table {
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}

.booking-table th,
.booking-table td {
    padding:12px;
    border-bottom:1px solid #ddd;
    text-align:left;
}

.booking-table th {
    background:#f3f3f3;
}

.approve-btn {
    background:#198754;
    color:white;
    border:0;
    padding:8px 12px;
    border-radius:5px;
    cursor:pointer;
}

.reject-btn {
    background:#c62828;
    color:white;
    border:0;
    padding:8px 12px;
    border-radius:5px;
    cursor:pointer;
}

.status {
    font-weight:bold;
}

.action-form {
    display:inline-block;
    margin:3px;
}

@media(max-width:700px) {
    .booking-table {
        font-size:12px;
    }

    .booking-table th,
    .booking-table td {
        padding:7px;
    }
}
</style>

</head>

<body>

<header class="topbar">

    <a class="brand" href="dashboard.php">
        AUVEX <span>MOTORS</span>
    </a>

    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="cars.php">Inventory</a>
        <a href="bookings.php">Bookings</a>
        <a href="logout.php">Logout</a>
    </nav>

</header>

<main class="container">

    <h1>Booking Management</h1>

    <?php show_flash(); ?>

    <section class="panel">

        <h2>All Customer Bookings</h2>

        <?php if ($bookings): ?>

        <div style="overflow-x:auto">

            <table class="booking-table">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Vehicle</th>
                        <th>Price</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($bookings as $booking): ?>

                    <tr>

                        <td>
                            #<?= (int)$booking['id'] ?>
                        </td>

                        <td>
                            <?= e($booking['customer_name'] ?? 'Unknown') ?>
                            <br>
                            <small>
                                <?= e($booking['customer_email'] ?? '') ?>
                            </small>
                        </td>

                        <td>
                            <?= e($booking['customer_phone'] ?? '') ?>
                        </td>

                        <td>
                            <?= e(($booking['brand_name'] ?? 'Unknown').' '.($booking['model_name'] ?? 'Vehicle')) ?>
                        </td>

                        <td>
                            <?= money($booking['selling_price'] ?? 0) ?>
                        </td>

                        <td>
                            <?= e($booking['booking_date']) ?>
                        </td>

                        <td class="status">
                            <?= e($booking['status']) ?>
                        </td>

                        <td>

                            <?php if ($booking['status'] === 'Pending'): ?>

                                <!-- Approve Form -->
                                <form method="post"
                                      class="action-form"
                                      onsubmit="return confirm('Approve this booking?');">

                                    <?= csrf_token() ?>

                                    <input type="hidden"
                                           name="booking_id"
                                           value="<?= (int)$booking['id'] ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="approve">

                                    <button class="approve-btn" type="submit">
                                        Approve
                                    </button>

                                </form>

                                <!-- Reject Form -->
                                <form method="post"
                                      class="action-form"
                                      onsubmit="return confirm('Reject this booking?');">

                                    <?= csrf_token() ?>

                                    <input type="hidden"
                                           name="booking_id"
                                           value="<?= (int)$booking['id'] ?>">

                                    <input type="hidden"
                                           name="action"
                                           value="reject">

                                    <button class="reject-btn" type="submit">
                                        Reject
                                    </button>

                                </form>

                            <?php else: ?>

                                <span>—</span>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <?php else: ?>

            <p>No bookings found.</p>

        <?php endif; ?>

    </section>

</main>

</body>
</html>

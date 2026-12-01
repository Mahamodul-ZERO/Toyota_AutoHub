
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../config/mail.php';

customer_only();

// Customer information
$s = $pdo->prepare("SELECT * FROM customers WHERE id=?");
$s->execute([$_SESSION['customer_id']]);
$c = $s->fetch();

if (!$c) {
    redirect('logout.php');
}

// Available cars
$cars = $pdo->query("
    SELECT c.id, c.selling_price, b.brand_name, m.model_name
    FROM cars c
    LEFT JOIN brands b ON b.id=c.brand_id
    LEFT JOIN car_models m ON m.id=c.model_id
    WHERE c.status='Available'
    ORDER BY c.id DESC
")->fetchAll();

// Wishlist count
$wishQuery = $pdo->prepare("
    SELECT COUNT(*) FROM wishlists WHERE customer_id=?
");
$wishQuery->execute([$c['id']]);
$wishlist_count = (int)$wishQuery->fetchColumn();

// Purchase count
$purchaseQuery = $pdo->prepare("
    SELECT COUNT(*) FROM sales WHERE customer_id=?
");
$purchaseQuery->execute([$c['id']]);
$purchase_count = (int)$purchaseQuery->fetchColumn();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    // Update customer profile
    if (isset($_POST['update_profile'])) {

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($name === '' || $phone === '') {
            flash('Name and phone number are required.', 'error');
        } else {
            $update = $pdo->prepare("
                UPDATE customers SET name=?, phone=? WHERE id=?
            ");
            $update->execute([$name, $phone, $c['id']]);

            $_SESSION['customer_name'] = $name;
            flash('Profile updated successfully.');
        }

        redirect('account.php');
    }

    // Cancel booking
    if (isset($_POST['cancel_booking_id'])) {

        $booking_id = (int)$_POST['cancel_booking_id'];

        $cancel = $pdo->prepare("
            UPDATE bookings
            SET status='Cancelled'
            WHERE id=? AND customer_id=? AND status='Pending'
        ");

        $cancel->execute([$booking_id, $c['id']]);

        if ($cancel->rowCount() > 0) {
            flash('Booking cancelled successfully.');
        } else {
            flash('Booking could not be cancelled.', 'error');
        }

        redirect('account.php');
    }

    // Create booking
    $car_id = (int)($_POST['car_id'] ?? 0);

    $check = $pdo->prepare("
        SELECT
            c.id,
            c.selling_price,
            b.brand_name,
            m.model_name
        FROM cars c
        LEFT JOIN brands b ON b.id=c.brand_id
        LEFT JOIN car_models m ON m.id=c.model_id
        WHERE c.id=? AND c.status='Available'
    ");
    $check->execute([$car_id]);
    $car = $check->fetch();

    if ($car) {

        // Save booking first
        $insert = $pdo->prepare("
            INSERT INTO bookings (customer_id, car_id)
            VALUES (?, ?)
        ");
        $insert->execute([$c['id'], $car_id]);

        $booking_id = (int)$pdo->lastInsertId();

        // Prepare confirmation email
        $vehicle_name = trim(
            ($car['brand_name'] ?? 'Unknown') . ' ' .
            ($car['model_name'] ?? 'Vehicle')
        );

        $customer_name = e($c['name']);
        $safe_vehicle = e($vehicle_name);
        $safe_booking_id = $booking_id;
        $safe_date = e(date('d M Y, h:i A'));
        $safe_price = e(money($car['selling_price']));

        $email_body = "
        <!doctype html>
        <html>
        <body style='margin:0;padding:25px;background:#f4f4f4;font-family:Arial,sans-serif;'>
            <div style='max-width:600px;margin:auto;background:#ffffff;padding:30px;border-radius:10px;'>
                <h2 style='color:#b58b45;text-align:center;'>AUVEX MOTORS</h2>

                <h2>Hello {$customer_name},</h2>

                <p>Your vehicle booking request has been submitted successfully.</p>

                <h3 style='color:#b58b45;'>Booking Details</h3>

                <table style='width:100%;border-collapse:collapse;'>
                    <tr>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'>Booking ID</td>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'><strong>#{$safe_booking_id}</strong></td>
                    </tr>
                    <tr>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'>Vehicle</td>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'>{$safe_vehicle}</td>
                    </tr>
                    <tr>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'>Price</td>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'>{$safe_price}</td>
                    </tr>
                    <tr>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'>Booking Date</td>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'>{$safe_date}</td>
                    </tr>
                    <tr>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'>Status</td>
                        <td style='padding:10px;border-bottom:1px solid #ddd;'>
                            <strong style='color:#d28b20;'>Pending</strong>
                        </td>
                    </tr>
                </table>

                <p>Our team will review your booking request. Please wait for confirmation.</p>

                <p style='margin-top:30px;'>Thank you for choosing Auvex Motors.</p>

                <p style='color:#777;'>Auvex Motors Team</p>
            </div>
        </body>
        </html>
        ";

        // Send email without interrupting booking redirect
        ob_start();

        $email_sent = send_mail(
            $c['email'],
            $c['name'],
            'Auvex Motors - Booking Confirmation #' . $booking_id,
            $email_body,
            'Your Auvex Motors booking request has been submitted. Booking ID: #' . $booking_id . '. Status: Pending.'
        );

        ob_end_clean();

        if ($email_sent) {
            flash('Booking submitted successfully! Confirmation email sent to your email address.');
        } else {
            flash('Booking submitted successfully, but confirmation email could not be sent. Please check your email settings.', 'error');
        }

    } else {
        flash('Selected vehicle is not available.', 'error');
    }

    redirect('account.php');
}

// Booking history
$bookingQuery = $pdo->prepare("
    SELECT
        b.id,
        b.booking_date,
        b.status,
        c.selling_price,
        br.brand_name,
        m.model_name
    FROM bookings b
    LEFT JOIN cars c ON c.id=b.car_id
    LEFT JOIN brands br ON br.id=c.brand_id
    LEFT JOIN car_models m ON m.id=c.model_id
    WHERE b.customer_id=?
    ORDER BY b.id DESC
");

$bookingQuery->execute([$c['id']]);
$bookings = $bookingQuery->fetchAll();
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>My Account - Auvex Motors</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
.account-grid {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:18px;
    margin:22px 0;
}

.account-card {
    background:#fff;
    padding:22px;
    border-radius:12px;
    border:1px solid #e5e5e5;
}

.account-card h3 {
    margin-top:0;
}

.account-table {
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}

.account-table th,
.account-table td {
    padding:12px;
    text-align:left;
    border-bottom:1px solid #ddd;
}

.account-table th {
    background:#f5f5f5;
}

.status {
    font-weight:bold;
}

.cancel-btn {
    background:#c62828;
    color:white;
    border:0;
    padding:8px 12px;
    border-radius:5px;
    cursor:pointer;
}

.profile-form {
    margin-top:18px;
}

.profile-form label {
    display:block;
    margin:12px 0 5px;
}

.profile-form input {
    width:100%;
    padding:11px;
    box-sizing:border-box;
}

.account-links {
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    margin-top:12px;
}

@media(max-width:600px) {
    .account-table {
        font-size:12px;
    }

    .account-table th,
    .account-table td {
        padding:8px 5px;
    }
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
        <a href="wishlist.php">My Wishlist (<?= $wishlist_count ?>)</a>
        <a href="purchase_history.php">Purchase History</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">

<h1>Welcome, <?= e($c['name']) ?></h1>

<?php show_flash(); ?>

<section class="account-grid">

    <div class="account-card">
        <h3>My Profile</h3>

        <p><strong>Name:</strong> <?= e($c['name']) ?></p>
        <p><strong>Email:</strong> <?= e($c['email']) ?></p>
        <p><strong>Phone:</strong> <?= e($c['phone']) ?></p>

        <div class="account-links">
            <a class="btn" href="change_password.php">Change Password</a>
            <a class="btn" href="wishlist.php">My Wishlist (<?= $wishlist_count ?>)</a>
            <a class="btn" href="purchase_history.php">Purchase History (<?= $purchase_count ?>)</a>
        </div>

        <hr style="margin:20px 0">

        <h3>Edit Profile</h3>

        <form method="post" class="profile-form">
            <?= csrf_token() ?>

            <input type="hidden" name="update_profile" value="1">

            <label>Name</label>
            <input type="text" name="name" value="<?= e($c['name']) ?>" required>

            <label>Phone Number</label>
            <input type="text" name="phone" value="<?= e($c['phone']) ?>" required>

            <button class="btn" type="submit" style="margin-top:15px">
                Update Profile
            </button>
        </form>
    </div>

    <div class="account-card">
        <h3>My Bookings</h3>
        <h2><?= count($bookings) ?></h2>
        <p>Total booking requests</p>
    </div>

    <div class="account-card">
        <h3>My Purchases</h3>
        <h2><?= $purchase_count ?></h2>
        <p>Total vehicles purchased</p>
        <a class="btn" href="purchase_history.php">View Purchase History</a>
    </div>

    <div class="account-card">
        <h3>Available Cars</h3>
        <h2><?= count($cars) ?></h2>
        <p>Vehicles available for booking</p>
        <a class="btn" href="../index.php">View Website</a>
    </div>

</section>

<section class="panel">

    <h2>Request a Vehicle Booking</h2>

    <?php if ($cars): ?>

        <form method="post">
            <?= csrf_token() ?>

            <select name="car_id" required>
                <option value="">Select a vehicle</option>

                <?php foreach ($cars as $car): ?>
                    <option value="<?= (int)$car['id'] ?>">
                        <?= e($car['brand_name'].' '.$car['model_name']) ?>
                        — <?= money($car['selling_price']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button class="btn" type="submit">Book Vehicle</button>
        </form>

    <?php else: ?>
        <p>No vehicles are currently available.</p>
    <?php endif; ?>

</section>

<section class="panel" style="margin-top:25px">

    <h2>My Booking History</h2>

    <?php if ($bookings): ?>

        <div style="overflow-x:auto">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Vehicle</th>
                        <th>Price</th>
                        <th>Booking Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td>#<?= (int)$booking['id'] ?></td>

                            <td>
                                <?= e(($booking['brand_name'] ?? 'Unknown').' '.($booking['model_name'] ?? 'Vehicle')) ?>
                            </td>

                            <td><?= money($booking['selling_price'] ?? 0) ?></td>

                            <td><?= e($booking['booking_date']) ?></td>

                            <td class="status"><?= e($booking['status']) ?></td>

                            <td>
                                <?php if ($booking['status'] === 'Pending'): ?>
                                    <form method="post"
                                          onsubmit="return confirm('Are you sure you want to cancel this booking?');">

                                        <?= csrf_token() ?>

                                        <input type="hidden"
                                               name="cancel_booking_id"
                                               value="<?= (int)$booking['id'] ?>">

                                        <button type="submit" class="cancel-btn">
                                            Cancel Booking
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
        <p>You have not made any bookings yet.</p>
    <?php endif; ?>

</section>

</main>

</body>
</html>

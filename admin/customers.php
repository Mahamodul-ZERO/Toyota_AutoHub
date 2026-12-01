
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

// Reset customer password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $new_password = $_POST['new_password'] ?? '';

    if ($customer_id <= 0) {
        flash('Invalid customer.', 'error');
    } elseif (strlen($new_password) < 8) {
        flash('Password must be at least 8 characters.', 'error');
    } else {

        $check = $pdo->prepare("SELECT id FROM customers WHERE id=?");
        $check->execute([$customer_id]);

        if ($check->fetch()) {

            $hashed_password = password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );

            $update = $pdo->prepare("
                UPDATE customers
                SET password=?
                WHERE id=?
            ");

            $update->execute([$hashed_password, $customer_id]);

            flash('Customer password reset successfully.');

        } else {
            flash('Customer not found.', 'error');
        }
    }

    redirect('customers.php');
}

// Search customers
$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        c.id,
        c.name,
        c.email,
        c.phone,
        c.is_verified,
        c.created_at,
        COUNT(b.id) AS total_bookings
    FROM customers c
    LEFT JOIN bookings b ON b.customer_id = c.id
";

if ($search !== '') {
    $sql .= "
        WHERE c.name LIKE ?
        OR c.email LIKE ?
        OR c.phone LIKE ?
    ";
}

$sql .= "
    GROUP BY
        c.id,
        c.name,
        c.email,
        c.phone,
        c.is_verified,
        c.created_at
    ORDER BY c.id DESC
";

$stmt = $pdo->prepare($sql);

if ($search !== '') {
    $term = "%".$search."%";
    $stmt->execute([$term, $term, $term]);
} else {
    $stmt->execute();
}

$rows = $stmt->fetchAll();

// Statistics
$totalCustomers = (int)$pdo->query(
    "SELECT COUNT(*) FROM customers"
)->fetchColumn();

$verifiedCustomers = (int)$pdo->query(
    "SELECT COUNT(*) FROM customers WHERE is_verified=1"
)->fetchColumn();

$page_title = 'Customers';
require __DIR__.'/../includes/admin_header.php';
?>

<style>
.customer-stats {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(200px,1fr));
    gap:16px;
    margin-bottom:20px;
}

.customer-search {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    margin:15px 0;
}

.customer-search input {
    flex:1;
    min-width:200px;
}

.customer-table {
    width:100%;
    border-collapse:collapse;
}

.customer-table th,
.customer-table td {
    padding:12px;
    text-align:left;
    border-bottom:1px solid #ddd;
}

.customer-table th {
    background:#f3f3f3;
}

.reset-form {
    min-width:190px;
}

.reset-form input {
    width:100%;
    margin-bottom:7px;
    box-sizing:border-box;
}

.reset-btn {
    background:#b7791f;
    color:white;
    border:0;
    padding:8px 12px;
    border-radius:5px;
    cursor:pointer;
}

@media(max-width:650px) {
    .customer-table {
        font-size:12px;
    }

    .customer-table th,
    .customer-table td {
        padding:8px 5px;
    }
}
</style>

<div class="customer-stats">

    <div class="stat-card">
        <p>Total Customers</p>
        <strong><?= number_format($totalCustomers) ?></strong>
    </div>

    <div class="stat-card">
        <p>Verified Customers</p>
        <strong><?= number_format($verifiedCustomers) ?></strong>
    </div>

</div>

<section class="panel">

    <div class="section-head">
        <div>
            <p class="eyebrow">CUSTOMER MANAGEMENT</p>
            <h2>All Customers</h2>
        </div>
    </div>

    <form method="get" class="customer-search">

        <input
            type="text"
            name="search"
            placeholder="Search by name, email or phone..."
            value="<?= e($search) ?>"
        >

        <button class="btn" type="submit">Search</button>

        <a class="btn" href="customers.php">Reset</a>

    </form>

    <p>Showing <?= count($rows) ?> customer(s)</p>

    <div style="overflow-x:auto;">

        <table class="customer-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Verified</th>
                    <th>Total Bookings</th>
                    <th>Joined</th>
                    <th>Reset Password</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($rows): ?>

                    <?php foreach ($rows as $r): ?>

                        <tr>

                            <td>#<?= (int)$r['id'] ?></td>
                            <td><?= e($r['name']) ?></td>
                            <td><?= e($r['email']) ?></td>
                            <td><?= e($r['phone']) ?></td>
                            <td><?= $r['is_verified'] ? 'Yes' : 'No' ?></td>
                            <td><?= (int)$r['total_bookings'] ?></td>
                            <td><?= e($r['created_at'] ?? 'N/A') ?></td>

                            <td>

                                <form method="post"
                                      class="reset-form"
                                      onsubmit="return confirm('Reset this customer password?');">

                                    <?= csrf_token() ?>

                                    <input type="hidden"
                                           name="customer_id"
                                           value="<?= (int)$r['id'] ?>">

                                    <input type="password"
                                           name="new_password"
                                           placeholder="New password (min 8)"
                                           minlength="8"
                                           required>

                                    <button type="submit"
                                            class="reset-btn">
                                        Reset Password
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8">No customers found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</section>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

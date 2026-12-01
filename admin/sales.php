
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

// Record sale
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $car = (int)($_POST['car_id'] ?? 0);
    $cust = (int)($_POST['customer_id'] ?? 0);
    $price = (float)($_POST['selling_price'] ?? 0);
    $discount = (float)($_POST['discount'] ?? 0);
    $tax = (float)($_POST['tax'] ?? 0);
    $paid = (float)($_POST['paid'] ?? 0);
    $method = $_POST['method'] ?? 'Cash';

    $allowed_methods = ['Cash', 'Bank Transfer', 'Mobile Banking'];

    if (
        $car <= 0 || $cust <= 0 ||
        $price <= 0 || $discount < 0 ||
        $tax < 0 || $paid < 0 ||
        !in_array($method, $allowed_methods, true)
    ) {
        flash('Please enter valid sale information.', 'error');
        redirect('sales.php');
    }

    $total = $price - $discount + $tax;

    if ($total < 0 || $paid > $total) {
        flash('Invalid total or paid amount.', 'error');
        redirect('sales.php');
    }

    $pdo->beginTransaction();

    try {
        // Check vehicle availability and lock its record
        $check = $pdo->prepare(
            "SELECT id, selling_price FROM cars
             WHERE id = ? AND status = 'Available'
             FOR UPDATE"
        );
        $check->execute([$car]);
        $vehicle = $check->fetch();

        if (!$vehicle) {
            throw new Exception('Vehicle is no longer available.');
        }

        // Check customer
        $check = $pdo->prepare(
            "SELECT id FROM customers
             WHERE id = ? AND is_verified = 1"
        );
        $check->execute([$cust]);

        if (!$check->fetch()) {
            throw new Exception('Invalid customer.');
        }

        // Selling price cannot exceed listed price
        if ($price > (float)$vehicle['selling_price']) {
            throw new Exception('Selling price cannot exceed listed price.');
        }

        // Save sale
        $stmt = $pdo->prepare(
            "INSERT INTO sales
            (customer_id, car_id, selling_price, discount, tax, total_amount)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $cust, $car, $price, $discount, $tax, $total
        ]);

        $sale = $pdo->lastInsertId();

        // Save payment
        if ($paid > 0) {
            $stmt = $pdo->prepare(
                "INSERT INTO payments
                (sale_id, amount, payment_method)
                VALUES (?, ?, ?)"
            );

            $stmt->execute([$sale, $paid, $method]);
        }

        // Generate invoice
        $invoice = 'AUV-' . date('Ymd') . '-' .
                   str_pad($sale, 5, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare(
            "INSERT INTO invoices (sale_id, invoice_number)
             VALUES (?, ?)"
        );

        $stmt->execute([$sale, $invoice]);

        // Mark vehicle as sold
        $stmt = $pdo->prepare(
            "UPDATE cars SET status = 'Sold'
             WHERE id = ? AND status = 'Available'"
        );

        $stmt->execute([$car]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception('Could not update vehicle status.');
        }

        $pdo->commit();

        flash('Sale recorded successfully. Invoice: ' . $invoice);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('Sale could not be saved. ' . $e->getMessage(), 'error');
    }

    redirect('sales.php');
}

// Available vehicles
$cars = $pdo->query(
    "SELECT c.id, c.selling_price, b.brand_name, m.model_name
     FROM cars c
     LEFT JOIN brands b ON b.id = c.brand_id
     LEFT JOIN car_models m ON m.id = c.model_id
     WHERE c.status = 'Available'
     ORDER BY c.id DESC"
)->fetchAll();

// Verified customers
$customers = $pdo->query(
    "SELECT id, name, email
     FROM customers
     WHERE is_verified = 1
     ORDER BY name"
)->fetchAll();

// Sales history
$sales = $pdo->query(
    "SELECT s.*, cu.name AS customer_name,
            i.invoice_number
     FROM sales s
     JOIN customers cu ON cu.id = s.customer_id
     LEFT JOIN invoices i ON i.sale_id = s.id
     ORDER BY s.id DESC"
)->fetchAll();

$page_title = 'Sales & Payments';

require __DIR__.'/../includes/admin_header.php';
?>

<div class="panel">
    <h2>Record a Sale</h2>

    <?php if (empty($cars)): ?>
        <p>No available vehicles for sale.</p>

    <?php elseif (empty($customers)): ?>
        <p>No verified customers found.</p>

    <?php else: ?>

    <form method="post" class="form-grid">

        <?= csrf_token() ?>

        <label class="wide">
            Available Vehicle
            <select name="car_id" id="car_id" required>
                <option value="">Select Vehicle</option>

                <?php foreach ($cars as $c): ?>
                    <option
                        value="<?= (int)$c['id'] ?>"
                        data-price="<?= e($c['selling_price']) ?>">
                        <?= e($c['brand_name'].' '.$c['model_name']) ?>
                        — <?= money($c['selling_price']) ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </label>

        <label class="wide">
            Customer
            <select name="customer_id" required>
                <option value="">Select Customer</option>

                <?php foreach ($customers as $c): ?>
                    <option value="<?= (int)$c['id'] ?>">
                        <?= e($c['name'].' ('.$c['email'].')') ?>
                    </option>
                <?php endforeach; ?>

            </select>
        </label>

        <label>
            Selling Price
            <input type="number" step="0.01"
                   min="0.01" name="selling_price"
                   id="selling_price" required>
        </label>

        <label>
            Discount
            <input type="number" step="0.01"
                   min="0" name="discount" value="0" required>
        </label>

        <label>
            Tax
            <input type="number" step="0.01"
                   min="0" name="tax" value="0" required>
        </label>

        <label>
            Paid Amount
            <input type="number" step="0.01"
                   min="0" name="paid" value="0" required>
        </label>

        <label>
            Payment Method
            <select name="method" required>
                <option value="Cash">Cash</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Mobile Banking">Mobile Banking</option>
            </select>
        </label>

        <div class="wide">
            <button type="submit" class="btn"
                    onclick="return confirm('Are you sure you want to complete this sale?')">
                Complete Sale
            </button>
        </div>

    </form>

    <?php endif; ?>
</div>

<div class="panel table-wrap">
    <h2>Sales History</h2>

    <table>
        <thead>
            <tr>
                <th>Sale ID</th>
                <th>Invoice</th>
                <th>Customer</th>
                <th>Selling Price</th>
                <th>Total Amount</th>
                <th>Date</th>
            </tr>
        </thead>

        <tbody>

            <?php if (empty($sales)): ?>
                <tr>
                    <td colspan="6">No sales recorded yet.</td>
                </tr>
            <?php else: ?>

                <?php foreach ($sales as $s): ?>
                    <tr>
                        <td><?= (int)$s['id'] ?></td>
                        <td><?= e($s['invoice_number'] ?? 'N/A') ?></td>
                        <td><?= e($s['customer_name']) ?></td>
                        <td><?= money($s['selling_price']) ?></td>
                        <td><?= money($s['total_amount']) ?></td>
                        <td><?= e($s['sale_date']) ?></td>
                    </tr>
                <?php endforeach; ?>

            <?php endif; ?>

        </tbody>
    </table>
</div>

<script>
document.getElementById('car_id')?.addEventListener('change', function () {
    const option = this.options[this.selectedIndex];
    const price = option.dataset.price || '';

    document.getElementById('selling_price').value = price;
});
</script>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

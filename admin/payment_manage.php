
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

// Receive a new payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $sale_id = (int)($_POST['sale_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $method = $_POST['payment_method'] ?? '';

    $allowed_methods = ['Cash', 'Bank Transfer', 'Mobile Banking'];

    if (
        $sale_id <= 0 ||
        $amount <= 0 ||
        !in_array($method, $allowed_methods, true)
    ) {
        flash('Please enter valid payment information.', 'error');
        redirect('payment_manage.php');
    }

    try {
        $pdo->beginTransaction();

        // Lock sale record
        $stmt = $pdo->prepare("
            SELECT id, total_amount
            FROM sales
            WHERE id = ?
            FOR UPDATE
        ");
        $stmt->execute([$sale_id]);
        $sale = $stmt->fetch();

        if (!$sale) {
            throw new Exception('Sale not found.');
        }

        // Calculate already paid amount
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(amount), 0)
            FROM payments
            WHERE sale_id = ?
        ");
        $stmt->execute([$sale_id]);
        $paid = (float)$stmt->fetchColumn();

        $due = (float)$sale['total_amount'] - $paid;

        if ($amount > $due + 0.001) {
            throw new Exception('Payment cannot be greater than due amount.');
        }

        if ($due <= 0) {
            throw new Exception('This sale is already fully paid.');
        }

        // Save payment
        $stmt = $pdo->prepare("
            INSERT INTO payments
            (sale_id, amount, payment_method)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$sale_id, $amount, $method]);

        $pdo->commit();

        flash('Payment received successfully.');

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('Payment could not be saved. '.$e->getMessage(), 'error');
    }

    redirect('payment_manage.php');
}

// Fetch sales with payment totals
$sales = $pdo->query("
    SELECT
        s.id AS sale_id,
        s.total_amount,
        s.sale_date,
        cu.name AS customer_name,
        cu.phone,
        b.brand_name,
        m.model_name,
        COALESCE(SUM(p.amount), 0) AS paid_amount
    FROM sales s
    JOIN customers cu ON cu.id = s.customer_id
    JOIN cars c ON c.id = s.car_id
    LEFT JOIN brands b ON b.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
    LEFT JOIN payments p ON p.sale_id = s.id
    GROUP BY
        s.id, s.total_amount, s.sale_date,
        cu.name, cu.phone, b.brand_name, m.model_name
    ORDER BY s.id DESC
")->fetchAll();

// Payment history
$payments = $pdo->query("
    SELECT
        p.id,
        p.amount,
        p.payment_method,
        p.payment_date,
        s.id AS sale_id,
        cu.name AS customer_name
    FROM payments p
    JOIN sales s ON s.id = p.sale_id
    JOIN customers cu ON cu.id = s.customer_id
    ORDER BY p.id DESC
")->fetchAll();

$page_title = 'Payment Management';
require __DIR__.'/../includes/admin_header.php';
?>

<style>
.payment-panel {
    background: #fff;
    padding: 22px;
    border-radius: 12px;
    margin-bottom: 22px;
}
.payment-panel h2 {
    margin-bottom: 18px;
}
.payment-form {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
    align-items: end;
}
.payment-form label {
    flex: 1;
    min-width: 180px;
}
.payment-form input,
.payment-form select {
    width: 100%;
    padding: 11px;
    margin-top: 7px;
    border: 1px solid #ddd;
    border-radius: 7px;
}
.payment-table {
    width: 100%;
    border-collapse: collapse;
}
.payment-table th,
.payment-table td {
    padding: 13px;
    border-bottom: 1px solid #eee;
    text-align: left;
}
.due-amount {
    color: #c62828;
    font-weight: bold;
}
.paid-amount {
    color: #16834a;
    font-weight: bold;
}
</style>

<div class="payment-panel">
    <h2>Sales Payment Overview</h2>

    <div style="overflow-x:auto">
        <table class="payment-table">
            <thead>
                <tr>
                    <th>Sale ID</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Due</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($sales as $s):
                $due = max(0, (float)$s['total_amount'] - (float)$s['paid_amount']);
            ?>
                <tr>
                    <td>#<?= (int)$s['sale_id'] ?></td>
                    <td><?= e($s['customer_name']) ?></td>
                    <td><?= e($s['brand_name'].' '.$s['model_name']) ?></td>
                    <td><?= money($s['total_amount']) ?></td>
                    <td class="paid-amount"><?= money($s['paid_amount']) ?></td>
                    <td class="due-amount"><?= money($due) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$sales): ?>
                <tr>
                    <td colspan="6">No sales found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="payment-panel">
    <h2>Receive Due Payment</h2>

    <form method="POST" class="payment-form">
        <?= csrf_token() ?>

        <label>
            Select Sale
            <select name="sale_id" required>
                <option value="">Select Customer / Sale</option>

                <?php foreach ($sales as $s):
                    $due = max(0, (float)$s['total_amount'] - (float)$s['paid_amount']);

                    if ($due <= 0) continue;
                ?>
                    <option value="<?= (int)$s['sale_id'] ?>">
                        #<?= (int)$s['sale_id'] ?>
                        — <?= e($s['customer_name']) ?>
                        — Due: <?= money($due) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Payment Amount
            <input type="number" name="amount"
                   min="0.01" step="0.01"
                   placeholder="Enter amount" required>
        </label>

        <label>
            Payment Method
            <select name="payment_method" required>
                <option value="Cash">Cash</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Mobile Banking">Mobile Banking</option>
            </select>
        </label>

        <button type="submit" class="btn"
                onclick="return confirm('Confirm this payment?')">
            Receive Payment
        </button>
    </form>
</div>

<div class="payment-panel">
    <h2>Payment History</h2>

    <div style="overflow-x:auto">
        <table class="payment-table">
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Sale ID</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Date</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= (int)$p['id'] ?></td>
                    <td>#<?= (int)$p['sale_id'] ?></td>
                    <td><?= e($p['customer_name']) ?></td>
                    <td class="paid-amount"><?= money($p['amount']) ?></td>
                    <td><?= e($p['payment_method']) ?></td>
                    <td><?= e($p['payment_date']) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$payments): ?>
                <tr>
                    <td colspan="6">No payments found.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

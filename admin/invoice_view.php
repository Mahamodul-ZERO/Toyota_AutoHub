
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT
        i.id AS invoice_id,
        i.invoice_number,
        s.id AS sale_id,
        s.selling_price,
        s.discount,
        s.tax,
        s.total_amount,
        s.sale_date,
        cu.name AS customer_name,
        cu.email AS customer_email,
        cu.phone AS customer_phone,
        b.brand_name,
        m.model_name,
        c.year,
        c.color,
        c.transmission,
        c.fuel_type
    FROM invoices i
    JOIN sales s ON s.id = i.sale_id
    JOIN customers cu ON cu.id = s.customer_id
    JOIN cars c ON c.id = s.car_id
    LEFT JOIN brands b ON b.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
    WHERE i.id = ?
");

$stmt->execute([$id]);
$inv = $stmt->fetch();

if (!$inv) {
    exit('Invoice not found.');
}

// Payment history
$stmt = $pdo->prepare("
    SELECT amount, payment_method, payment_date
    FROM payments
    WHERE sale_id = ?
");
$stmt->execute([$inv['sale_id']]);
$payments = $stmt->fetchAll();

$paid = 0;

foreach ($payments as $payment) {
    $paid += (float)$payment['amount'];
}

$due = max(0, (float)$inv['total_amount'] - $paid);

$page_title = 'Invoice Details';

require __DIR__.'/../includes/admin_header.php';
?>

<style>
.invoice-box {
    max-width: 900px;
    margin: 25px auto;
    padding: 40px;
    background: #fff;
    color: #222;
    border-radius: 12px;
    box-shadow: 0 5px 25px rgba(0,0,0,.08);
}

.invoice-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 20px;
    border-bottom: 3px solid #222;
    padding-bottom: 22px;
}

.invoice-header h1 {
    margin: 0;
    font-size: 30px;
    letter-spacing: 2px;
}

.invoice-header h2 {
    margin: 0;
    font-size: 25px;
}

.invoice-section {
    margin-top: 28px;
}

.invoice-section h3 {
    border-bottom: 1px solid #ddd;
    padding-bottom: 10px;
    margin-bottom: 15px;
}

.invoice-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
}

.invoice-info p {
    margin: 5px 0;
}

.invoice-box table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

.invoice-box th,
.invoice-box td {
    border: 1px solid #ddd;
    padding: 12px;
    text-align: left;
}

.invoice-box th {
    background: #f1f1f1;
}

.invoice-total {
    width: 100%;
    max-width: 400px;
    margin: 25px 0 0 auto;
}

.invoice-total p {
    display: flex;
    justify-content: space-between;
    gap: 15px;
}

.invoice-grand {
    font-size: 18px;
    border-top: 2px solid #222;
    padding-top: 12px;
}

.invoice-footer {
    text-align: center;
    margin-top: 55px;
    border-top: 1px solid #ddd;
    padding-top: 20px;
}

.invoice-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

@media(max-width:600px) {
    .invoice-box {
        padding: 18px;
    }

    .invoice-info {
        grid-template-columns: 1fr;
    }
}

@media print {
    body * {
        visibility: hidden;
    }

    #printInvoice,
    #printInvoice * {
        visibility: visible;
    }

    #printInvoice {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        max-width: none;
        margin: 0;
        padding: 15px;
        box-shadow: none;
        border-radius: 0;
    }

    .no-print {
        display: none !important;
    }
}
</style>

<div class="panel no-print">
    <div class="invoice-actions">

        <a href="invoices.php" class="btn">
            Back to Invoices
        </a>

        <button type="button" class="btn"
                onclick="window.print()">
            Print Invoice
        </button>

        <a href="invoice_pdf.php?id=<?= (int)$inv['invoice_id'] ?>"
           class="btn">
            Download PDF
        </a>

    </div>
</div>

<div class="invoice-box" id="printInvoice">

    <div class="invoice-header">

        <div>
            <h1>AUVEX MOTORS</h1>
            <p>Premium Car Showroom</p>
            <p>Vehicle Sales Invoice</p>
        </div>

        <div>
            <h2>INVOICE</h2>
            <p>
                <strong>Invoice No:</strong>
                <?= e($inv['invoice_number']) ?>
            </p>

            <p>
                <strong>Sale ID:</strong>
                #<?= (int)$inv['sale_id'] ?>
            </p>

            <p>
                <strong>Date:</strong>
                <?= e($inv['sale_date']) ?>
            </p>
        </div>

    </div>

    <div class="invoice-section">

        <h3>Customer Information</h3>

        <div class="invoice-info">

            <p>
                <strong>Name:</strong>
                <?= e($inv['customer_name']) ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?= e($inv['customer_email']) ?>
            </p>

            <p>
                <strong>Phone:</strong>
                <?= e($inv['customer_phone']) ?>
            </p>

        </div>

    </div>

    <div class="invoice-section">

        <h3>Vehicle Information</h3>

        <table>
            <thead>
                <tr>
                    <th>Vehicle</th>
                    <th>Year</th>
                    <th>Color</th>
                    <th>Transmission</th>
                    <th>Fuel</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>
                        <?= e($inv['brand_name'].' '.$inv['model_name']) ?>
                    </td>

                    <td><?= e($inv['year']) ?></td>
                    <td><?= e($inv['color']) ?></td>
                    <td><?= e($inv['transmission']) ?></td>
                    <td><?= e($inv['fuel_type']) ?></td>
                </tr>
            </tbody>
        </table>

    </div>

    <div class="invoice-section">

        <h3>Payment Summary</h3>

        <div class="invoice-total">

            <p>
                <span>Selling Price</span>
                <strong><?= money($inv['selling_price']) ?></strong>
            </p>

            <p>
                <span>Discount</span>
                <strong><?= money($inv['discount']) ?></strong>
            </p>

            <p>
                <span>Tax</span>
                <strong><?= money($inv['tax']) ?></strong>
            </p>

            <p class="invoice-grand">
                <strong>Total Amount</strong>
                <strong><?= money($inv['total_amount']) ?></strong>
            </p>

            <p>
                <span>Paid Amount</span>
                <strong><?= money($paid) ?></strong>
            </p>

            <p>
                <span>Due Amount</span>
                <strong><?= money($due) ?></strong>
            </p>

        </div>

    </div>

    <div class="invoice-section">

        <h3>Payment History</h3>

        <table>
            <thead>
                <tr>
                    <th>Amount</th>
                    <th>Payment Method</th>
                    <th>Payment Date</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($payments)): ?>

                    <tr>
                        <td colspan="3">No payment recorded.</td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($payments as $p): ?>

                        <tr>
                            <td><?= money($p['amount']) ?></td>
                            <td><?= e($p['payment_method']) ?></td>
                            <td><?= e($p['payment_date']) ?></td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

    <div class="invoice-footer">

        <h3>Thank You for Choosing Auvex Motors!</h3>

        <p>We appreciate your business.</p>

        <p>Computer Generated Invoice</p>

    </div>

</div>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

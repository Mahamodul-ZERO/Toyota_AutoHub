
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

admin_only();

// Get all invoices
$stmt = $pdo->query("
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
        c.year
    FROM invoices i
    JOIN sales s ON s.id = i.sale_id
    JOIN customers cu ON cu.id = s.customer_id
    JOIN cars c ON c.id = s.car_id
    LEFT JOIN brands b ON b.id = c.brand_id
    LEFT JOIN car_models m ON m.id = c.model_id
    ORDER BY i.id DESC
");

$invoices = $stmt->fetchAll();

$page_title = 'Invoice Management';

require __DIR__.'/../includes/admin_header.php';
?>

<div class="panel">
    <h2>Invoice Management</h2>
    <p>View and manage all vehicle sales invoices.</p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice No.</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Total Amount</th>
                    <th>Sale Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($invoices)): ?>

                <tr>
                    <td colspan="6">No invoices found.</td>
                </tr>

            <?php else: ?>

                <?php foreach ($invoices as $inv): ?>

                    <tr>
                        <td>
                            <?= e($inv['invoice_number']) ?>
                        </td>

                        <td>
                            <?= e($inv['customer_name']) ?>
                        </td>

                        <td>
                            <?= e(
                                $inv['brand_name'].' '.
                                $inv['model_name'].' '.
                                $inv['year']
                            ) ?>
                        </td>

                        <td>
                            <?= money($inv['total_amount']) ?>
                        </td>

                        <td>
                            <?= e($inv['sale_date']) ?>
                        </td>

                        <td>
                            <a class="btn"
                               href="invoice_view.php?id=<?= (int)$inv['invoice_id'] ?>">
                                View Invoice
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__.'/../includes/admin_footer.php'; ?>

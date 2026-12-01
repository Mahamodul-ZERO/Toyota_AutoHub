
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../vendor/autoload.php';

admin_only();

use Dompdf\Dompdf;
use Dompdf\Options;

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT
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

$html = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
body {
    font-family: DejaVu Sans, sans-serif;
    color: #222;
    font-size: 12px;
}
.header {
    border-bottom: 3px solid #222;
    padding-bottom: 15px;
}
.header h1 {
    margin: 0;
    font-size: 27px;
}
.header p {
    margin: 5px 0;
}
.invoice-title {
    text-align: right;
}
h3 {
    margin-top: 25px;
    border-bottom: 1px solid #ddd;
    padding-bottom: 7px;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 12px;
}
th, td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: left;
}
th {
    background: #eeeeee;
}
.total {
    width: 55%;
    margin-left: auto;
}
.total td {
    padding: 9px;
}
.grand {
    font-weight: bold;
    background: #eeeeee;
}
.footer {
    text-align: center;
    margin-top: 40px;
    border-top: 1px solid #ddd;
    padding-top: 15px;
}
</style>
</head>
<body>

<div class="header">
<table>
<tr>
<td style="border:none">
<h1>AUVEX MOTORS</h1>
<p>Premium Car Showroom</p>
</td>
<td class="invoice-title" style="border:none">
<h2>INVOICE</h2>
<p><b>Invoice:</b> '.htmlspecialchars($inv['invoice_number']).'</p>
<p><b>Date:</b> '.htmlspecialchars($inv['sale_date']).'</p>
</td>
</tr>
</table>
</div>

<h3>Customer Information</h3>

<p><b>Name:</b> '.htmlspecialchars($inv['customer_name']).'</p>
<p><b>Email:</b> '.htmlspecialchars($inv['customer_email']).'</p>
<p><b>Phone:</b> '.htmlspecialchars($inv['customer_phone'] ?? '').'</p>

<h3>Vehicle Information</h3>

<table>
<tr>
<th>Vehicle</th>
<th>Year</th>
<th>Color</th>
<th>Transmission</th>
<th>Fuel</th>
</tr>
<tr>
<td>'.htmlspecialchars(($inv['brand_name'] ?? '').' '.($inv['model_name'] ?? '')).'</td>
<td>'.htmlspecialchars((string)$inv['year']).'</td>
<td>'.htmlspecialchars($inv['color'] ?? '').'</td>
<td>'.htmlspecialchars($inv['transmission'] ?? '').'</td>
<td>'.htmlspecialchars($inv['fuel_type'] ?? '').'</td>
</tr>
</table>

<h3>Payment Summary</h3>

<table class="total">
<tr>
<td>Selling Price</td>
<td>'.number_format($inv['selling_price'], 2).'</td>
</tr>
<tr>
<td>Discount</td>
<td>'.number_format($inv['discount'], 2).'</td>
</tr>
<tr>
<td>Tax</td>
<td>'.number_format($inv['tax'], 2).'</td>
</tr>
<tr class="grand">
<td>Total Amount</td>
<td>'.number_format($inv['total_amount'], 2).'</td>
</tr>
<tr>
<td>Paid Amount</td>
<td>'.number_format($paid, 2).'</td>
</tr>
<tr>
<td>Due Amount</td>
<td>'.number_format($due, 2).'</td>
</tr>
</table>

<h3>Payment History</h3>

<table>
<tr>
<th>Amount</th>
<th>Payment Method</th>
<th>Date</th>
</tr>';

if (empty($payments)) {
    $html .= '<tr><td colspan="3">No payment recorded.</td></tr>';
} else {
    foreach ($payments as $p) {
        $html .= '<tr>
        <td>'.number_format($p['amount'], 2).'</td>
        <td>'.htmlspecialchars($p['payment_method']).'</td>
        <td>'.htmlspecialchars($p['payment_date']).'</td>
        </tr>';
    }
}

$html .= '
</table>

<div class="footer">
<p>Thank you for choosing Auvex Motors!</p>
<p>Computer generated invoice.</p>
</div>

</body>
</html>';

$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$filename = preg_replace(
    '/[^A-Za-z0-9_-]/',
    '_',
    $inv['invoice_number']
);

$dompdf->stream($filename.'.pdf', [
    'Attachment' => true
]);

exit;

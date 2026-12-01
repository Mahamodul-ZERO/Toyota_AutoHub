
<?php
require_once __DIR__.'/functions.php';
admin_only();
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page_title ?? 'Admin') ?> | Auvex Motors</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="admin-body">

<aside class="sidebar">

<a class="brand" href="dashboard.php">
AUVEX <span>MOTORS</span>
</a>

<p class="side-label">MANAGEMENT</p>

<a href="dashboard.php">Dashboard</a>
<a href="cars.php">Inventory</a>
<a href="car_add.php">Add vehicle</a>
<a href="brands.php">Brands</a>
<a href="models.php">Models</a>
<a href="customers.php">Customers</a>
<a href="bookings.php">Bookings</a>
<a href="sales.php">Sales & payments</a>
<a href="payment_manage.php">Payment Management</a>
<a href="invoices.php">Invoices</a>
<a href="reports.php">Reports</a>

<a href="contact_messages.php">Contact Messages</a>

<a href="../index.php">View website</a>
<a href="logout.php">Logout</a>

</aside>

<main class="admin-main">

<div class="admin-top">

<div>
<p class="eyebrow">AUVEX MOTORS / ADMIN</p>
<h1><?= e($page_title ?? 'Dashboard') ?></h1>
</div>

<span class="admin-user">
<?= e($_SESSION['admin_name'] ?? 'Administrator') ?>
</span>

</div>

<?php show_flash(); ?>

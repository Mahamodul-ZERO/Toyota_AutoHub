
<?php
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/functions.php';

// Search and filter values
$brand_id = (int)($_GET['brand'] ?? 0);
$model_id = (int)($_GET['model'] ?? 0);
$min_price = trim($_GET['min_price'] ?? '');
$max_price = trim($_GET['max_price'] ?? '');
$year = trim($_GET['year'] ?? '');
$fuel_type = trim($_GET['fuel_type'] ?? '');
$transmission = trim($_GET['transmission'] ?? '');

// Build vehicle query
$sql = "
    SELECT
        c.*,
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
    WHERE c.status = 'Available'
";

$params = [];

if ($brand_id > 0) {
    $sql .= " AND c.brand_id = ?";
    $params[] = $brand_id;
}

if ($model_id > 0) {
    $sql .= " AND c.model_id = ?";
    $params[] = $model_id;
}

if ($min_price !== '' && is_numeric($min_price)) {
    $sql .= " AND c.selling_price >= ?";
    $params[] = (float)$min_price;
}

if ($max_price !== '' && is_numeric($max_price)) {
    $sql .= " AND c.selling_price <= ?";
    $params[] = (float)$max_price;
}

if ($year !== '' && ctype_digit($year)) {
    $sql .= " AND c.year = ?";
    $params[] = (int)$year;
}

if ($fuel_type !== '') {
    $sql .= " AND c.fuel_type = ?";
    $params[] = $fuel_type;
}

if ($transmission !== '') {
    $sql .= " AND c.transmission = ?";
    $params[] = $transmission;
}

$sql .= " ORDER BY c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$featured = $stmt->fetchAll();

// Dropdown data
$brands = $pdo->query("
    SELECT id, brand_name
    FROM brands
    ORDER BY brand_name ASC
")->fetchAll();

$models = $pdo->query("
    SELECT id, model_name, brand_id
    FROM car_models
    ORDER BY model_name ASC
")->fetchAll();

$years = $pdo->query("
    SELECT DISTINCT year
    FROM cars
    WHERE status='Available' AND year IS NOT NULL
    ORDER BY year DESC
")->fetchAll();

$fuel_types = $pdo->query("
    SELECT DISTINCT fuel_type
    FROM cars
    WHERE status='Available'
    AND fuel_type IS NOT NULL
    AND fuel_type != ''
    ORDER BY fuel_type ASC
")->fetchAll();

$transmissions = $pdo->query("
    SELECT DISTINCT transmission
    FROM cars
    WHERE status='Available'
    AND transmission IS NOT NULL
    AND transmission != ''
    ORDER BY transmission ASC
")->fetchAll();

// Homepage statistics
$total_available = (int)$pdo->query("
    SELECT COUNT(*) FROM cars WHERE status='Available'
")->fetchColumn();

$total_brands = (int)$pdo->query("
    SELECT COUNT(*) FROM brands
")->fetchColumn();

$total_sold = (int)$pdo->query("
    SELECT COUNT(*) FROM cars WHERE status='Sold'
")->fetchColumn();
?>

<!doctype html>
<html lang="en">

<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>Auvex Motors | Premium Car Showroom</title>

<link rel="stylesheet" href="assets/css/style.css">

<style>
:root {
    --gold:#c69b58;
    --gold-dark:#a87c3c;
    --dark:#101820;
    --navy:#17232e;
    --muted:#707985;
    --light:#f5f6f7;
    --white:#ffffff;
}

* {
    box-sizing:border-box;
}

html {
    scroll-behavior:smooth;
}

body {
    margin:0;
    background:#f7f8fa;
    color:#18212b;
    font-family:Arial, Helvetica, sans-serif;
}

/* Navigation */

.topbar {
    position:sticky;
    top:0;
    z-index:100;
    min-height:76px;
    padding:14px 6%;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:20px;
    background:#101820;
    box-shadow:0 4px 20px rgba(0,0,0,.13);
}

.topbar .brand {
    color:white;
    font-size:24px;
    font-weight:900;
    letter-spacing:2px;
    text-decoration:none;
    white-space:nowrap;
}

.topbar .brand span {
    color:var(--gold);
}

.topbar nav {
    display:flex;
    align-items:center;
    justify-content:flex-end;
    flex-wrap:wrap;
    gap:22px;
}

.topbar nav a {
    color:#e6e9ed;
    text-decoration:none;
    font-size:14px;
    font-weight:600;
    transition:.2s;
}

.topbar nav a:hover {
    color:var(--gold);
}

.topbar nav .btn {
    background:var(--gold);
    color:#101820;
    padding:11px 17px;
    border-radius:5px;
}

/* Hero */

.hero {
    position:relative;
    min-height:540px;
    padding:90px 8%;
    display:flex;
    align-items:center;
    overflow:hidden;
    color:white;
    background:
        radial-gradient(ellipse at 80% 65%,rgba(198,155,88,.23),transparent 35%),
        linear-gradient(110deg,#101820 0%,#1d2d3b 60%,#263a49 100%);
}

.hero::before {
    content:"";
    position:absolute;
    width:430px;
    height:430px;
    border:1px solid rgba(198,155,88,.22);
    border-radius:50%;
    right:7%;
    top:50%;
    transform:translateY(-50%);
}

.hero::after {
    content:"";
    position:absolute;
    width:330px;
    height:330px;
    border:1px solid rgba(255,255,255,.09);
    border-radius:50%;
    right:11%;
    top:50%;
    transform:translateY(-50%);
}

.hero-content {
    position:relative;
    z-index:2;
    max-width:650px;
}

.eyebrow {
    color:var(--gold);
    font-size:12px;
    font-weight:800;
    letter-spacing:3px;
    text-transform:uppercase;
}

.hero h1 {
    font-size:clamp(42px,6vw,72px);
    line-height:1.08;
    margin:22px 0;
    letter-spacing:-2px;
}

.hero h1 em {
    color:var(--gold);
    font-style:normal;
}

.hero-content > p:not(.eyebrow) {
    max-width:520px;
    color:#d0d6dc;
    line-height:1.8;
    font-size:16px;
}

.hero-actions {
    display:flex;
    gap:14px;
    flex-wrap:wrap;
    margin-top:30px;
}

.hero-btn {
    display:inline-block;
    padding:15px 24px;
    border-radius:5px;
    text-decoration:none;
    font-weight:700;
    transition:.2s;
}

.hero-btn.primary {
    background:var(--gold);
    color:#101820;
}

.hero-btn.secondary {
    border:1px solid rgba(255,255,255,.5);
    color:white;
}

.hero-btn:hover {
    transform:translateY(-3px);
}

.hero-decoration {
    position:absolute;
    z-index:1;
    right:8%;
    bottom:65px;
    width:38%;
    max-width:480px;
    text-align:center;
    color:rgba(255,255,255,.10);
    font-size:clamp(45px,8vw,105px);
    font-weight:900;
    letter-spacing:8px;
    transform:skewY(-8deg);
    user-select:none;
}

/* Statistics */

.stats-section {
    position:relative;
    z-index:3;
    max-width:1100px;
    margin:-35px auto 65px;
    padding:0 20px;
}

.stats-grid {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    background:white;
    border-radius:12px;
    box-shadow:0 12px 40px rgba(0,0,0,.09);
    overflow:hidden;
}

.stat-item {
    padding:25px;
    text-align:center;
    border-right:1px solid #eee;
}

.stat-item:last-child {
    border-right:0;
}

.stat-item h2 {
    margin:0 0 8px;
    font-size:30px;
    color:var(--gold-dark);
}

.stat-item p {
    margin:0;
    color:var(--muted);
    font-size:13px;
    font-weight:600;
}

/* Main content */

.container {
    max-width:1200px;
    margin:0 auto;
    padding:0 22px 65px;
}

.section-head {
    display:flex;
    justify-content:space-between;
    align-items:flex-end;
    gap:20px;
    margin-bottom:25px;
}

.section-head h2 {
    margin:8px 0 0;
    font-size:34px;
    color:var(--dark);
}

.section-head > a {
    color:var(--gold-dark);
    text-decoration:none;
    font-weight:700;
}

/* Filter panel */

.filter-panel {
    background:white;
    padding:28px;
    border-radius:12px;
    margin:25px 0 25px;
    border:1px solid #e8eaed;
    box-shadow:0 8px 30px rgba(0,0,0,.035);
}

.filter-heading {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:15px;
    margin-bottom:22px;
}

.filter-heading h2 {
    margin:0;
    font-size:22px;
}

.filter-heading span {
    color:var(--gold-dark);
    font-size:13px;
    font-weight:700;
}

.filter-grid {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
    gap:18px;
}

.filter-grid label {
    display:block;
    font-weight:700;
    margin-bottom:8px;
    font-size:13px;
    color:#343e48;
}

.filter-grid input,
.filter-grid select {
    width:100%;
    min-height:46px;
    padding:12px;
    border:1px solid #dce0e4;
    border-radius:6px;
    background:#fff;
    color:#222;
    outline:none;
}

.filter-grid input:focus,
.filter-grid select:focus {
    border-color:var(--gold);
    box-shadow:0 0 0 3px rgba(198,155,88,.12);
}

.filter-actions {
    display:flex;
    gap:12px;
    align-items:center;
    margin-top:22px;
    flex-wrap:wrap;
}

.filter-actions .btn {
    border:0;
    cursor:pointer;
    background:var(--dark);
    color:white;
    padding:13px 23px;
    border-radius:5px;
    font-weight:700;
}

.reset-link {
    padding:12px 18px;
    color:#333;
    text-decoration:none;
    border:1px solid #ddd;
    border-radius:5px;
}

.result-count {
    margin:22px 0;
    color:#707985;
    font-size:14px;
}

/* Vehicle cards */

.cards {
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
    gap:24px;
}

.car-card {
    background:white;
    border:1px solid #e8eaed;
    border-radius:12px;
    overflow:hidden;
    transition:transform .25s,box-shadow .25s;
}

.car-card:hover {
    transform:translateY(-6px);
    box-shadow:0 14px 35px rgba(0,0,0,.10);
}

.car-photo {
    display:flex;
    align-items:center;
    justify-content:center;
    height:215px;
    overflow:hidden;
    cursor:pointer;
    text-decoration:none;
    background:linear-gradient(135deg,#e7e9ec,#f6f7f8);
    color:#a8afb7;
    font-size:38px;
    font-weight:900;
    letter-spacing:4px;
}

.car-photo img {
    width:100%;
    height:100%;
    object-fit:cover;
    transition:transform .4s ease;
}

.car-card:hover .car-photo img {
    transform:scale(1.06);
}

.card-body {
    padding:21px;
}

.card-body .eyebrow {
    margin:0 0 10px;
    font-size:11px;
    letter-spacing:1.5px;
}

.car-card h3 {
    margin:0 0 10px;
    font-size:20px;
}

.car-card h3 a {
    color:#17232e;
    text-decoration:none;
}

.car-card h3 a:hover {
    color:var(--gold-dark);
}

.car-card .muted {
    color:#7b8490;
    font-size:13px;
    margin:0 0 17px;
}

.price {
    display:block;
    font-size:21px;
    color:var(--gold-dark);
    margin-bottom:18px;
}

.text-link {
    display:inline-block;
    color:#17232e;
    text-decoration:none;
    font-size:13px;
    font-weight:800;
    border-bottom:1px solid var(--gold);
    padding-bottom:5px;
}

.text-link:hover {
    color:var(--gold-dark);
}

.empty {
    grid-column:1/-1;
    padding:45px 20px;
    text-align:center;
    background:white;
    border-radius:10px;
    color:#666;
}

/* Contact banner */

.contact-banner {
    margin-top:70px;
    padding:45px 35px;
    border-radius:12px;
    background:linear-gradient(110deg,#17232e,#263b4a);
    color:white;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:25px;
}

.contact-banner h2 {
    font-size:28px;
    margin:8px 0;
}

.contact-banner p {
    color:#d0d6dc;
    line-height:1.6;
}

.contact-banner a {
    display:inline-block;
    padding:14px 23px;
    background:var(--gold);
    color:#101820;
    text-decoration:none;
    border-radius:5px;
    font-weight:800;
    white-space:nowrap;
}

/* Footer */

.footer {
    background:#101820;
    color:#c7cdd3;
    padding:38px 6% 22px;
}

.footer-content {
    max-width:1200px;
    margin:auto;
    display:flex;
    justify-content:space-between;
    gap:25px;
    flex-wrap:wrap;
}

.footer-brand {
    color:white;
    font-size:22px;
    font-weight:900;
    letter-spacing:2px;
}

.footer-brand span {
    color:var(--gold);
}

.footer-links {
    display:flex;
    flex-wrap:wrap;
    gap:18px;
}

.footer-links a {
    color:#c7cdd3;
    text-decoration:none;
    font-size:13px;
}

.footer-links a:hover {
    color:var(--gold);
}

.footer-bottom {
    max-width:1200px;
    margin:25px auto 0;
    padding-top:18px;
    border-top:1px solid rgba(255,255,255,.12);
    color:#89939d;
    font-size:12px;
}

/* Responsive */

@media(max-width:850px) {
    .topbar {
        padding:15px 4%;
        flex-direction:column;
    }

    .topbar nav {
        justify-content:center;
        gap:14px;
    }

    .hero {
        min-height:470px;
        padding:65px 7%;
    }

    .hero-decoration {
        right:4%;
        bottom:35px;
        opacity:.5;
    }
}

@media(max-width:600px) {
    .topbar nav {
        gap:12px;
    }

    .topbar nav a {
        font-size:12px;
    }

    .hero {
        min-height:440px;
        padding:55px 22px;
    }

    .hero h1 {
        font-size:44px;
    }

    .hero-decoration {
        display:none;
    }

    .stats-section {
        margin-top:-20px;
    }

    .stats-grid {
        grid-template-columns:1fr;
    }

    .stat-item {
        border-right:0;
        border-bottom:1px solid #eee;
    }

    .stat-item:last-child {
        border-bottom:0;
    }

    .section-head {
        align-items:flex-start;
        flex-direction:column;
    }

    .section-head h2 {
        font-size:28px;
    }

    .filter-panel {
        padding:18px;
    }

    .filter-heading {
        align-items:flex-start;
        flex-direction:column;
    }

    .contact-banner {
        flex-direction:column;
        align-items:flex-start;
        padding:30px 22px;
    }
}
</style>
</head>

<body>

<!-- Navigation -->

<header class="topbar">

    <a class="brand" href="index.php">
        AUVEX <span>MOTORS</span>
    </a>

    <nav>
        <a href="index.php">Home</a>
        <a href="#cars">Available Cars</a>
        <a href="contact.php">Contact Us</a>

        <?php if (!empty($_SESSION['customer_id'])): ?>

            <a href="customer/account.php">My Account</a>
            <a href="customer/logout.php">Logout</a>

        <?php else: ?>

            <a href="customer/register.php">Register</a>
            <a href="customer/login.php">Customer Login</a>

        <?php endif; ?>

        <a class="btn small" href="admin/login.php">Admin Login</a>
    </nav>

</header>

<!-- Hero Section -->

<section class="hero">

    <div class="hero-content">

        <p class="eyebrow">WELCOME TO AUVEX MOTORS</p>

        <h1>
            Discover Your<br>
            <em>Dream Drive.</em>
        </h1>

        <p>
            Explore a carefully selected collection of quality vehicles.
            Find the right car with transparent pricing and a smoother
            showroom experience.
        </p>

        <div class="hero-actions">

            <a class="hero-btn primary" href="#cars">
                Explore Inventory
            </a>

            <a class="hero-btn secondary" href="contact.php">
                Contact Our Team
            </a>

        </div>

    </div>

    <div class="hero-decoration">
        AUVEX
    </div>

</section>

<!-- Showroom Statistics -->

<section class="stats-section">

    <div class="stats-grid">

        <div class="stat-item">
            <h2><?= $total_available ?></h2>
            <p>AVAILABLE VEHICLES</p>
        </div>

        <div class="stat-item">
            <h2><?= $total_brands ?></h2>
            <p>REGISTERED BRANDS</p>
        </div>

        <div class="stat-item">
            <h2><?= $total_sold ?></h2>
            <p>VEHICLES SOLD</p>
        </div>

    </div>

</section>

<main class="container" id="cars">

    <!-- Collection Heading -->

    <div class="section-head">

        <div>
            <p class="eyebrow">OUR COLLECTION</p>
            <h2>Explore Available Vehicles</h2>
        </div>

        <a href="customer/register.php">
            Create Customer Account →
        </a>

    </div>

    <!-- Advanced Search and Filter -->

    <section class="filter-panel">

        <div class="filter-heading">

            <div>
                <p class="eyebrow">SMART VEHICLE SEARCH</p>
                <h2>Find Your Perfect Car</h2>
            </div>

            <span>SEARCH · FILTER · DISCOVER</span>

        </div>

        <form method="GET" action="index.php">

            <div class="filter-grid">

                <div>
                    <label>Brand</label>

                    <select name="brand" id="brand">
                        <option value="">All Brands</option>

                        <?php foreach ($brands as $b): ?>

                            <option
                                value="<?= (int)$b['id'] ?>"
                                <?= $brand_id === (int)$b['id'] ? 'selected' : '' ?>
                            >
                                <?= e($b['brand_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label>Model</label>

                    <select name="model" id="model">

                        <option value="">All Models</option>

                        <?php foreach ($models as $m): ?>

                            <option
                                value="<?= (int)$m['id'] ?>"
                                data-brand="<?= (int)$m['brand_id'] ?>"
                                <?= $model_id === (int)$m['id'] ? 'selected' : '' ?>
                            >
                                <?= e($m['model_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label>Minimum Price (৳)</label>

                    <input
                        type="number"
                        name="min_price"
                        min="0"
                        placeholder="Minimum price"
                        value="<?= e($min_price) ?>"
                    >
                </div>

                <div>
                    <label>Maximum Price (৳)</label>

                    <input
                        type="number"
                        name="max_price"
                        min="0"
                        placeholder="Maximum price"
                        value="<?= e($max_price) ?>"
                    >
                </div>

                <div>
                    <label>Manufacturing Year</label>

                    <select name="year">

                        <option value="">All Years</option>

                        <?php foreach ($years as $y): ?>

                            <option
                                value="<?= e($y['year']) ?>"
                                <?= $year === (string)$y['year'] ? 'selected' : '' ?>
                            >
                                <?= e($y['year']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label>Fuel Type</label>

                    <select name="fuel_type">

                        <option value="">All Fuel Types</option>

                        <?php foreach ($fuel_types as $f): ?>

                            <option
                                value="<?= e($f['fuel_type']) ?>"
                                <?= $fuel_type === $f['fuel_type'] ? 'selected' : '' ?>
                            >
                                <?= e($f['fuel_type']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label>Transmission</label>

                    <select name="transmission">

                        <option value="">All Transmissions</option>

                        <?php foreach ($transmissions as $t): ?>

                            <option
                                value="<?= e($t['transmission']) ?>"
                                <?= $transmission === $t['transmission'] ? 'selected' : '' ?>
                            >
                                <?= e($t['transmission']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <div class="filter-actions">

                <button class="btn" type="submit">
                    Search Vehicles
                </button>

                <a class="reset-link" href="index.php">
                    Reset Filters
                </a>

            </div>

        </form>

    </section>

    <p class="result-count">
        Showing <?= count($featured) ?> available vehicle(s).
    </p>

    <!-- Vehicle Collection -->

    <div class="cards">

        <?php foreach ($featured as $car): ?>

            <?php
            $img = $car['car_image'] ?? '';
            $imageFile = $img ? __DIR__.'/'.$img : '';
            $detailsLink = 'car_details.php?id='.(int)$car['id'];
            ?>

            <article class="car-card">

                <a href="<?= e($detailsLink) ?>" class="car-photo">

                    <?php if ($img && is_file($imageFile)): ?>

                        <img
                            src="<?= e($img) ?>"
                            alt="<?= e(($car['brand_name'] ?? 'Vehicle').' '.($car['model_name'] ?? '')) ?>"
                        >

                    <?php else: ?>

                        <span>AU</span>

                    <?php endif; ?>

                </a>

                <div class="card-body">

                    <p class="eyebrow">

                        <?= e($car['brand_name'] ?? 'Vehicle') ?>

                        · <?= e($car['year'] ?? '') ?>

                    </p>

                    <h3>
                        <a href="<?= e($detailsLink) ?>">
                            <?= e(($car['brand_name'] ?? '').' '.($car['model_name'] ?? '')) ?>
                        </a>
                    </h3>

                    <p class="muted">

                        <?= e($car['condition_type'] ?? '') ?>

                        · <?= e($car['transmission'] ?? '') ?>

                    </p>

                    <strong class="price">
                        <?= money($car['selling_price']) ?>
                    </strong>

                    <a class="text-link" href="<?= e($detailsLink) ?>">
                        View Vehicle Details →
                    </a>

                </div>

            </article>

        <?php endforeach; ?>

        <?php if (!$featured): ?>

            <div class="empty">
                <h3>No Vehicles Found</h3>
                <p>No vehicles match your search. Try changing your filters.</p>
                <a class="text-link" href="index.php">View All Vehicles →</a>
            </div>

        <?php endif; ?>

    </div>

    <!-- Contact Section -->

    <section class="contact-banner">

        <div>
            <p class="eyebrow">WE ARE HERE TO HELP</p>

            <h2>Looking for your next vehicle?</h2>

            <p>
                Have questions about a vehicle?
                Contact the Auvex Motors team.
            </p>
        </div>

        <a href="contact.php">
            Contact Us →
        </a>

    </section>

</main>

<!-- Footer -->

<footer class="footer">

    <div class="footer-content">

        <div>
            <div class="footer-brand">
                AUVEX <span>MOTORS</span>
            </div>

            <p>Find your next drive with confidence.</p>
        </div>

        <div class="footer-links">

            <a href="index.php">Home</a>
            <a href="#cars">Available Cars</a>
            <a href="contact.php">Contact Us</a>
            <a href="customer/login.php">Customer Login</a>
            <a href="admin/login.php">Admin Login</a>

        </div>

    </div>

    <div class="footer-bottom">
        © <?= date('Y') ?> Auvex Motors. All rights reserved.
    </div>

</footer>

<script>

// Filter models according to selected brand
const brandSelect = document.getElementById('brand');
const modelSelect = document.getElementById('model');

function filterModels() {

    const selectedBrand = brandSelect.value;

    Array.from(modelSelect.options).forEach(option => {

        if (!option.value) {
            option.hidden = false;
            return;
        }

        const optionBrand = option.dataset.brand;

        option.hidden = selectedBrand !== '' &&
                        optionBrand !== selectedBrand;

    });

    if (
        modelSelect.selectedOptions.length &&
        modelSelect.selectedOptions[0].hidden
    ) {
        modelSelect.value = '';
    }
}

brandSelect.addEventListener('change', filterModels);

filterModels();

</script>

</body>
</html>

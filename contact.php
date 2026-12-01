
<?php
require_once __DIR__.'/config/db.php';
require_once __DIR__.'/includes/functions.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || $email === '' || $subject === '' || $message === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {

        $stmt = $pdo->prepare("
            INSERT INTO contact_messages
            (name, email, phone, subject, message)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $name,
            $email,
            $phone,
            $subject,
            $message
        ]);

        $success = 'Your message has been sent successfully!';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Contact Us | Auvex Motors</title>
<link rel="stylesheet" href="assets/css/style.css">

<style>
.contact-container {
    max-width:750px;
    margin:50px auto;
    padding:25px;
}

.contact-card {
    background:white;
    padding:30px;
    border-radius:14px;
    border:1px solid #e5e5e5;
}

.contact-card label {
    display:block;
    margin:15px 0 7px;
    font-weight:600;
}

.contact-card input,
.contact-card textarea {
    width:100%;
    padding:13px;
    border:1px solid #ddd;
    border-radius:7px;
    box-sizing:border-box;
    font:inherit;
}

.contact-card textarea {
    min-height:150px;
    resize:vertical;
}

.contact-card button {
    margin-top:20px;
}

.message-success {
    padding:14px;
    background:#e8f7ed;
    color:#176b35;
    border-radius:8px;
    margin-bottom:18px;
}

.message-error {
    padding:14px;
    background:#fdecec;
    color:#a11;
    border-radius:8px;
    margin-bottom:18px;
}
</style>
</head>

<body>

<header class="topbar">
    <a class="brand" href="index.php">
        AUVEX <span>MOTORS</span>
    </a>

    <nav>
        <a href="index.php">Home</a>
        <a href="customer/account.php">My Account</a>
        <a href="contact.php">Contact Us</a>
    </nav>
</header>

<main class="contact-container">

    <div class="contact-card">

        <p class="eyebrow">GET IN TOUCH</p>

        <h1>Contact Us</h1>

        <p>
            Have a question about our vehicles or services?
            Send us a message. Our team will get back to you.
        </p>

        <?php if ($success): ?>
            <div class="message-success">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message-error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <?= csrf_token() ?>

            <label>Your Name *</label>
            <input
                type="text"
                name="name"
                value="<?= e($_POST['name'] ?? '') ?>"
                maxlength="100"
                required
            >

            <label>Email Address *</label>
            <input
                type="email"
                name="email"
                value="<?= e($_POST['email'] ?? '') ?>"
                maxlength="150"
                required
            >

            <label>Phone Number</label>
            <input
                type="text"
                name="phone"
                value="<?= e($_POST['phone'] ?? '') ?>"
                maxlength="30"
            >

            <label>Subject *</label>
            <input
                type="text"
                name="subject"
                value="<?= e($_POST['subject'] ?? '') ?>"
                maxlength="200"
                required
            >

            <label>Your Message *</label>
            <textarea
                name="message"
                required
            ><?= e($_POST['message'] ?? '') ?></textarea>

            <button type="submit" class="btn">
                Send Message
            </button>

        </form>

    </div>

</main>

</body>
</html>

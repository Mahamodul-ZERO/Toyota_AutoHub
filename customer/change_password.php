
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

customer_only();

$customer_id = (int)$_SESSION['customer_id'];

$stmt = $pdo->prepare("SELECT id, password FROM customers WHERE id=?");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch();

if (!$customer) {
    redirect('logout.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (
        $current_password === '' ||
        $new_password === '' ||
        $confirm_password === ''
    ) {
        $error = 'Please fill in all fields.';
    }
    elseif (!password_verify($current_password, $customer['password'])) {
        $error = 'Current password is incorrect.';
    }
    elseif (strlen($new_password) < 8) {
        $error = 'New password must be at least 8 characters.';
    }
    elseif ($new_password !== $confirm_password) {
        $error = 'New password and confirm password do not match.';
    }
    elseif ($current_password === $new_password) {
        $error = 'New password must be different from current password.';
    }
    else {

        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $update = $pdo->prepare("
            UPDATE customers
            SET password=?
            WHERE id=?
        ");

        $update->execute([$hashed_password, $customer_id]);

        flash('Password changed successfully.');

        redirect('account.php');
    }
}
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Change Password - Auvex Motors</title>
<link rel="stylesheet" href="../assets/css/style.css">

<style>
.password-box {
    max-width: 500px;
    margin: 45px auto;
    padding: 28px;
    background: #fff;
    border: 1px solid #e5e5e5;
    border-radius: 12px;
}
.password-box input {
    width: 100%;
    padding: 12px;
    margin: 8px 0 18px;
    box-sizing: border-box;
}
.error-message {
    color: #c62828;
    margin-bottom: 15px;
}
</style>
</head>

<body>

<header class="topbar">
    <a class="brand" href="../index.php">
        AUVEX <span>MOTORS</span>
    </a>

    <nav>
        <a href="account.php">My Account</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="container">

<section class="password-box">

    <h2>Change Password</h2>

    <p>Update your account password securely.</p>

    <?php if ($error): ?>
        <p class="error-message"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post">

        <?= csrf_token() ?>

        <label>Current Password</label>
        <input type="password"
               name="current_password"
               required>

        <label>New Password</label>
        <input type="password"
               name="new_password"
               minlength="8"
               required>

        <label>Confirm New Password</label>
        <input type="password"
               name="confirm_password"
               minlength="8"
               required>

        <button class="btn" type="submit">
            Update Password
        </button>

    </form>

    <p style="margin-top:20px">
        <a href="account.php">Back to My Account</a>
    </p>

</section>

</main>

</body>
</html>

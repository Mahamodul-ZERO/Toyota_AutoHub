
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $s = $pdo->prepare("SELECT * FROM customers WHERE email = ?");
    $s->execute([$email]);
    $c = $s->fetch();

    if ($c && password_verify($password, $c['password'])) {

        session_regenerate_id(true);

        $_SESSION['customer_id'] = $c['id'];
        $_SESSION['customer_name'] = $c['name'];

        header('Location: account.php');
        exit;

    } else {
        $error = 'Invalid email or password.';
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Customer Login - Auvex Motors</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
    .forgot-link {
        display:block;
        text-align:right;
        margin:10px 0 18px;
        font-size:14px;
    }
    </style>
</head>

<body class="auth-page">

<form class="auth-card" method="post">

    <a class="brand" href="../index.php">
        AUVEX <span>MOTORS</span>
    </a>

    <p class="eyebrow">CUSTOMER PORTAL</p>
    <h1>Login</h1>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <?= csrf_token() ?>

    <label>Email</label>
    <input type="email" name="email" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <a class="forgot-link" href="forgot_password.php">
        Forgot Password?
    </a>

    <button class="btn full" type="submit">Login</button>

    <p class="hint">
        New customer?
        <a href="register.php">Create account</a>
    </p>

</form>

</body>
</html>

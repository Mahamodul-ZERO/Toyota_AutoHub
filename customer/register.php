
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$phone || strlen($pass) < 8) {
        $error = 'Complete all fields. Password must be at least 8 characters.';
    } else {
        try {
            $s = $pdo->prepare("
                INSERT INTO customers (name, email, phone, password, is_verified)
                VALUES (?, ?, ?, ?, 1)
            ");

            $s->execute([
                $name,
                $email,
                $phone,
                password_hash($pass, PASSWORD_DEFAULT)
            ]);

            session_regenerate_id(true);
            $_SESSION['customer_id'] = $pdo->lastInsertId();
            $_SESSION['customer_name'] = $name;

            header('Location: account.php');
            exit;

        } catch (PDOException $e) {
            $error = 'This email may already be registered.';
        }
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Customer Registration</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="auth-page">

<form class="auth-card" method="post">

    <a class="brand" href="../index.php">
        AUVEX <span>MOTORS</span>
    </a>

    <p class="eyebrow">CUSTOMER ACCOUNT</p>
    <h1>Create account</h1>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <?= csrf_token() ?>

    <label>Full name</label>
    <input name="name" required>

    <label>Email</label>
    <input type="email" name="email" required>

    <label>Phone</label>
    <input name="phone" required>

    <label>Password (min. 8 characters)</label>
    <input type="password" name="password" minlength="8" required>

    <button class="btn full" type="submit">Register</button>

    <p class="hint">
        Already registered?
        <a href="login.php">Login</a>
    </p>

</form>

</body>
</html>

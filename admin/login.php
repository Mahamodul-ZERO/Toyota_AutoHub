
<?php
require_once __DIR__.'/../config/db.php';
require_once __DIR__.'/../includes/functions.php';

if (!empty($_SESSION['admin_id'])) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';

    $s = $pdo->prepare("
        SELECT * FROM admins
        WHERE email = ?
        LIMIT 1
    ");

    $s->execute([$email]);
    $a = $s->fetch();

    if ($a && password_verify($pass, $a['password'])) {

        session_regenerate_id(true);

        $_SESSION['admin_id'] = $a['id'];
        $_SESSION['admin_name'] = $a['name'];

        redirect('dashboard.php');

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
<title>Admin Login | Auvex Motors</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="auth-page">

<form class="auth-card" method="post">

    <a class="brand" href="../index.php">
        AUVEX <span>MOTORS</span>
    </a>

    <p class="eyebrow">ADMIN PORTAL</p>

    <h1>Welcome back</h1>

    <p class="muted">Sign in to manage your showroom.</p>

    <?php if ($error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <?= csrf_token() ?>

    <label>Email address</label>
    <input type="email" name="email"
           value="<?= e($_POST['email'] ?? '') ?>" required>

    <label>Password</label>
    <input type="password" name="password" required>

    <button class="btn full" type="submit">
        Sign in
    </button>

</form>

</body>
</html>

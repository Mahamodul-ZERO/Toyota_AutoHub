
<?php
require_once __DIR__.'/../includes/functions.php';

?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Forgot Password - Auvex Motors</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
    .forgot-card {
        max-width:480px;
        margin:70px auto;
        padding:30px;
        background:#fff;
        border:1px solid #e5e5e5;
        border-radius:12px;
        text-align:center;
    }

    .forgot-card h1 {
        margin-bottom:15px;
    }

    .forgot-card p {
        line-height:1.7;
        color:#555;
    }

    .forgot-card .btn {
        display:inline-block;
        margin-top:15px;
    }
    </style>
</head>

<body class="auth-page">

<section class="forgot-card">

    <a class="brand" href="../index.php">
        AUVEX <span>MOTORS</span>
    </a>

    <p class="eyebrow">CUSTOMER SUPPORT</p>

    <h1>Forgot Password?</h1>

    <p>
        If you have forgotten your account password,
        please contact the Auvex Motors administrator.
    </p>

    <p>
        The administrator can reset your password
        from the Customer Management section.
    </p>

    <p>
        After receiving your temporary password,
        log in and change it from your My Account page.
    </p>

    <a class="btn full" href="login.php">
        Back to Login
    </a>

    <p style="margin-top:20px">
        <a href="../index.php">Back to Website</a>
    </p>

</section>

</body>
</html>

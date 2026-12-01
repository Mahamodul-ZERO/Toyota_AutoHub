
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function money($v) {
    return '৳' . number_format((float)$v, 2);
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function flash($msg, $type = 'success') {
    $_SESSION['flash'] = [
        'msg' => $msg,
        'type' => $type
    ];
}

function show_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];

        echo '<div class="alert ' . e($f['type']) . '">'
            . e($f['msg']) . '</div>';

        unset($_SESSION['flash']);
    }
}

function admin_only() {
    if (empty($_SESSION['admin_id'])) {
        redirect('login.php');
    }
}

function customer_only() {
    if (empty($_SESSION['customer_id'])) {
        redirect('login.php');
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf" value="' .
        e($_SESSION['csrf']) . '">';
}

function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $session_token = $_SESSION['csrf'] ?? '';
        $posted_token = $_POST['csrf'] ?? '';

        if (
            empty($session_token) ||
            empty($posted_token) ||
            !hash_equals($session_token, $posted_token)
        ) {
            http_response_code(419);
            exit('Invalid request token. Please refresh the page and try again.');
        }
    }
}

function app_url($path = '') {
    return $path;
}

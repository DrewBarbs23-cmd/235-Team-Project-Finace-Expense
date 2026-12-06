<?php
require_once __DIR__ . '/security.php';
require_post();
try {
    $username = input_text($_POST, 'username');
    $email = input_text($_POST, 'email');
    if (strlen($username) <= 255 && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 255 && ($_SESSION['reset_last_request'] ?? 0) < time() - 60) {
        $_SESSION['reset_last_request'] = time();
        require_once __DIR__ . '/config.php';
        require_once __DIR__ . '/password_reset_service.php';
        request_password_reset($db_connection, $username, $email);
    }
} catch (Throwable $error) { error_log('Reset request: ' . $error->getMessage()); }
$_SESSION['message'] = 'If those details match an account, a reset link has been sent. Please allow a minute before requesting another.';
header('Location: ' . BASE_URL . '/pages/forgot_pass.php');
exit();

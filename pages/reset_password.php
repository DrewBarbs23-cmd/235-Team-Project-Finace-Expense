<?php
require_once dirname(__DIR__) . '/php/security.php';
header('Referrer-Policy: no-referrer');
$token = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['token'] ?? '') : ($_GET['token'] ?? '');
$token = is_string($token) ? $token : '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    $password = $_POST['password'] ?? null;
    $confirmation = $_POST['confirm_password'] ?? null;
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || $password !== $confirmation) {
        $error = 'Enter matching passwords of 8–72 characters.';
    } else {
        try {
            require_once ROOT_SRC_PATH . '/config.php';
            require_once ROOT_SRC_PATH . '/password_reset_service.php';
            if (reset_password($db_connection, $token, $password)) {
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['message'] = 'Your password was reset. Sign in with your new password.';
                header('Location: ' . BASE_URL . '/');
                exit();
            }
            $error = 'This reset link expired or has already been used. Request a new link.';
        } catch (Throwable $exception) { error_log('Password reset: ' . $exception->getMessage()); $error = 'Password reset is temporarily unavailable. Please try again.'; }
    }
}
?>
<!doctype html><html lang="en"><head><?php include TEMPLATE_PATH . '/head.php'; ?></head><body>
<?php include TEMPLATE_PATH . '/header.php'; ?>
<main id="main-content" tabindex="-1" class="container py-4"><div class="col-md-6 mx-auto">
<h1>Reset your password</h1>
<?php if ($error): ?><p class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post">
<?= csrf_field() ?><input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
<label class="form-label" for="password">New password (8–72 characters)</label><input class="form-control mb-3" id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
<label class="form-label" for="confirm_password">Confirm password</label><input class="form-control mb-3" id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
<button class="btn btn-primary" type="submit">Reset password</button>
</form><p class="mt-3"><a href="<?= BASE_URL ?>/pages/forgot_pass.php">Request another link</a></p>
</div></main><?php include TEMPLATE_PATH . '/footer.php'; ?></body></html>

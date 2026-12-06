<?php require_once dirname(__DIR__) . '/php/security.php'; ?>
<!doctype html><html lang="en"><head><?php include TEMPLATE_PATH . '/head.php'; ?></head><body>
<?php include TEMPLATE_PATH . '/header.php'; ?>
<main id="main-content" tabindex="-1" class="container py-4"><div class="col-md-6 mx-auto">
<h1>Account Recovery</h1><p>Enter your username and the email address on your account to request a reset link.</p>
<?php include ROOT_SRC_PATH . '/error_rprt.php'; ?>
<form action="<?= SRC_PATH ?>/request_password_reset.php" method="post">
<?= csrf_field() ?>
<label class="form-label" for="username">Username</label><input id="username" name="username" class="form-control mb-3" maxlength="255" autocomplete="username" required>
<label class="form-label" for="email">Email address</label><input type="email" id="email" name="email" class="form-control mb-3" maxlength="255" autocomplete="email" required>
<button type="submit" class="btn btn-primary">Send reset link</button>
</form><p class="mt-3"><a href="<?= BASE_URL ?>/">Return to login</a></p>
</div></main><?php include TEMPLATE_PATH . '/footer.php'; ?></body></html>

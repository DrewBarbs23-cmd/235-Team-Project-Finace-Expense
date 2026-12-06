<?php
require_once __DIR__ . '/security.php';
require_post();
$_SESSION = [];
setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => BASE_URL ?: '/', 'httponly' => true, 'samesite' => 'Lax']);
session_destroy();
header('Location: ' . BASE_URL . '/');
exit();

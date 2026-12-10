<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/finance.php';
if (!in_array($user_role, [1, 2], true)) {
    http_response_code(403);
    exit('This guest account cannot access personal finance records.');
}

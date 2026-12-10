<?php
require_once __DIR__ . '/path.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true, 'samesite' => 'Lax', 'path' => BASE_URL ?: '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}
function csrf_token(): string {
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}
function csrf_check(): bool {
    $sent = $_POST['csrf_token'] ?? null;
    return is_string($sent) && hash_equals(csrf_token(), $sent);
}
function require_post(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Please submit the form using its Save button.');
    }
    if (!csrf_check()) {
        http_response_code(403);
        exit('This form expired. Return to the previous page, refresh it, and try again.');
    }
    foreach ($_POST as $value) {
        if (!is_string($value)) { http_response_code(400); exit('Please submit one value per form field.'); }
    }
}
function input_text(array $source, string $key, string $default = ''): string {
    $value = $source[$key] ?? $default;
    if (!is_string($value)) throw new InvalidArgumentException('Please enter valid text.');
    return trim($value);
}
function valid_date(string $value): bool {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value && (int) substr($value, 0, 4) >= 1000;
}
function decimal_amount(string $value, bool $allow_zero = false, bool $allow_negative = false): string {
    $pattern = $allow_negative ? '/^-?\d{1,8}(?:\.\d{1,2})?$/D' : '/^\d{1,8}(?:\.\d{1,2})?$/D';
    if (!preg_match($pattern, $value) || (!$allow_zero && (float) $value <= 0)) {
        throw new InvalidArgumentException('Enter a valid amount with no more than two decimal places.');
    }
    return number_format((float) $value, 2, '.', '');
}

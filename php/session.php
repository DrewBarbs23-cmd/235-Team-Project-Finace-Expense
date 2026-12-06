<?php
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/config.php';
$login = $_SESSION['login_user'] ?? null;
$started = $_SESSION['signed_in_at'] ?? 0;
$user = null;
if (is_string($login) && $started > time() - 8 * 60 * 60) {
    $stmt = $db_connection->prepare('SELECT u.user_id, u.role_id, c.first_name, cr.username,
        cr.password_salted, r.role_type FROM Users u
        JOIN Contacts c ON u.contact_id = c.contact_id
        JOIN Credentials cr ON u.user_id = cr.user_id
        JOIN Roles r ON u.role_id = r.role_id WHERE cr.username = ?');
    $stmt->bind_param('s', $login);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
// Resetting a password invalidates sessions carrying the old credential hash.
if (!$user || !hash_equals(hash('sha256', $user['password_salted']), $_SESSION['credential_fingerprint'] ?? '')) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['message'] = 'Please sign in to continue.';
    header('Location: ' . BASE_URL . '/');
    exit();
}
$user_id = (int) $user['user_id'];
$user_role = (int) $user['role_id'];
$first_name = $user['first_name'];
$username = $user['username'];
$user_type = $user['role_type'];
$_SESSION['user_id'] = $user_id;
$_SESSION['user_role'] = $user_role;
$_SESSION['user_first'] = $first_name;
$_SESSION['user_name'] = $username;
$_SESSION['user_type'] = $user_type;

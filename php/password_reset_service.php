<?php
require_once __DIR__ . '/private_storage.php';

function request_password_reset(mysqli $db, string $username, string $email): void {
    $stmt = $db->prepare('SELECT u.user_id, c.email FROM Users u JOIN Contacts c ON c.contact_id = u.contact_id
        JOIN Credentials cr ON cr.user_id = u.user_id WHERE cr.username = ? AND c.email = ? LIMIT 1');
    $stmt->bind_param('ss', $username, $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$user) return;
    $userId = (int) $user['user_id'];
    $db->query('DELETE FROM Password_Resets WHERE expires_at < UTC_TIMESTAMP()');
    $stmt = $db->prepare('SELECT token_hash FROM Password_Resets WHERE user_id = ? AND created_at > UTC_TIMESTAMP() - INTERVAL 60 SECOND LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $recent = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($recent) return;
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    $stmt = $db->prepare('INSERT INTO Password_Resets (token_hash, user_id, created_at, expires_at) VALUES (?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP() + INTERVAL 30 MINUTE)');
    $stmt->bind_param('si', $hash, $userId);
    $stmt->execute();
    $stmt->close();
    // Use configured origin, never an untrusted Host header.
    $origin = rtrim(getenv('SF_APP_URL') ?: 'http://localhost' . BASE_URL, '/');
    $link = $origin . '/pages/reset_password.php?token=' . rawurlencode($token);
    $message = "Reset your Simple Finance password using this link within 30 minutes:\n$link\nIf you did not request this, ignore this message.";
    if ((getenv('SF_MAIL_TRANSPORT') ?: 'file') === 'mail') {
        $from = getenv('SF_MAIL_FROM') ?: 'noreply@localhost';
        if (!filter_var($from, FILTER_VALIDATE_EMAIL) || !mail($user['email'], 'Reset your Simple Finance password', $message, 'From: ' . $from)) {
            throw new RuntimeException('Password reset delivery failed.');
        }
    } else {
        // Local classroom outbox: no reset tokens or links are returned by HTTP.
        $file = private_storage('outbox') . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16)) . '.json';
        if (file_put_contents($file, json_encode(['username' => $username, 'to' => $user['email'], 'created' => gmdate('c'), 'message' => $message], JSON_THROW_ON_ERROR), LOCK_EX) === false) {
            throw new RuntimeException('Password reset delivery failed.');
        }
        chmod($file, 0600);
    }
}

function reset_password(mysqli $db, string $token, string $password): bool {
    if (!preg_match('/^[a-f0-9]{64}$/D', $token) || strlen($password) < 8 || strlen($password) > 72) return false;
    $hash = hash('sha256', $token);
    $db->begin_transaction();
    try {
        $stmt = $db->prepare('SELECT user_id FROM Password_Resets WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row) { $db->rollback(); return false; }
        $userId = (int) $row['user_id'];
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare('UPDATE Credentials SET password_salted = ? WHERE user_id = ?');
        $stmt->bind_param('si', $passwordHash, $userId);
        $stmt->execute();
        $stmt->close();
        $stmt = $db->prepare('DELETE FROM Password_Resets WHERE user_id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();
        $db->commit();
        return true;
    } catch (Throwable $error) { $db->rollback(); throw $error; }
}

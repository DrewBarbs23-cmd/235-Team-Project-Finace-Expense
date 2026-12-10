<?php
// Create and remove our own fixture. Never reset the database or real accounts.
putenv('SF_MAIL_TRANSPORT=file'); // Tests must never send email.
require_once dirname(__DIR__) . '/php/config.php';
require_once dirname(__DIR__) . '/php/account_service.php';
require_once dirname(__DIR__) . '/php/password_reset_service.php';
function check_feature(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
    echo "PASS: $message\n";
}
$username = 'feature_test_' . bin2hex(random_bytes(6));
$email = $username . '@example.com';
$account = ['first_name' => 'Feature', 'last_name' => 'Test', 'email' => $email,
    'phone' => '555-0100', 'street' => '', 'street_additional' => '', 'city' => '',
    'state' => '', 'zip' => null, 'username' => $username, 'password' => 'original-test-password'];
$userId = createAccount($db_connection, $account);
$row = $db_connection->query('SELECT contact_id FROM Users WHERE user_id = ' . (int) $userId)->fetch_assoc();
$contactId = (int) $row['contact_id'];
$outboxBefore = glob(private_storage('outbox') . '/*.json');
try {
    request_password_reset($db_connection, $username, 'wrong@example.com');
    check_feature((int) $db_connection->query('SELECT COUNT(*) FROM Password_Resets WHERE user_id = ' . (int) $userId)->fetch_row()[0] === 0, 'wrong recovery details create no reset token');
    request_password_reset($db_connection, $username, $email);
    $files = array_values(array_diff(glob(private_storage('outbox') . '/*.json'), $outboxBefore));
    check_feature(count($files) === 1, 'local recovery delivers exactly one private message');
    $message = json_decode(file_get_contents($files[0]), true, 512, JSON_THROW_ON_ERROR);
    preg_match('/token=([a-f0-9]{64})/', $message['message'], $match);
    $token = $match[1];
    $row = $db_connection->query('SELECT token_hash FROM Password_Resets WHERE user_id = ' . (int) $userId)->fetch_assoc();
    check_feature($row['token_hash'] === hash('sha256', $token) && $row['token_hash'] !== $token, 'database stores a hash of the recovery token');
    request_password_reset($db_connection, $username, $email);
    check_feature(count(array_diff(glob(private_storage('outbox') . '/*.json'), $outboxBefore)) === 1, 'repeat recovery requests are throttled');
    check_feature(!reset_password($db_connection, $token, 'short'), 'short recovery passwords are rejected');
    check_feature(reset_password($db_connection, $token, 'changed-test-password'), 'valid recovery updates the password');
    check_feature(!reset_password($db_connection, $token, 'reuse-test-password'), 'recovery links work only once');
    $row = $db_connection->query('SELECT password_salted FROM Credentials WHERE user_id = ' . (int) $userId)->fetch_assoc();
    check_feature(password_verify('changed-test-password', $row['password_salted']) && !password_verify($account['password'], $row['password_salted']), 'only the new password verifies');
    $expired = bin2hex(random_bytes(32));
    $hash = hash('sha256', $expired);
    $stmt = $db_connection->prepare('INSERT INTO Password_Resets (token_hash, user_id, created_at, expires_at) VALUES (?, ?, UTC_TIMESTAMP() - INTERVAL 1 HOUR, UTC_TIMESTAMP() - INTERVAL 1 MINUTE)');
    $stmt->bind_param('si', $hash, $userId);
    $stmt->execute();
    $stmt->close();
    check_feature(!reset_password($db_connection, $expired, 'expired-test-password'), 'expired recovery links are rejected');
} finally {
    $db_connection->query('DELETE FROM Credentials WHERE user_id = ' . (int) $userId);
    $db_connection->query('DELETE FROM Users WHERE user_id = ' . (int) $userId);
    $db_connection->query('DELETE FROM Contacts WHERE contact_id = ' . (int) $contactId);
    foreach (array_diff(glob(private_storage('outbox') . '/*.json'), $outboxBefore) as $file) {
        $message = json_decode(file_get_contents($file), true);
        if (($message['username'] ?? '') === $username) unlink($file);
    }
}
echo "PASS: recovery test fixture cleaned up\n";

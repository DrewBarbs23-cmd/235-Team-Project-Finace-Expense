<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(); }
require_once dirname(__DIR__) . '/php/private_storage.php';
$username = $argv[1] ?? '';
if ($username === '') exit("Usage: php bin/read-outbox.php USERNAME\n");
$messages = [];
foreach (glob(private_storage('outbox') . '/*.json') as $file) {
    $message = json_decode(file_get_contents($file), true);
    if (($message['username'] ?? '') === $username) $messages[] = $message;
}
usort($messages, fn($a, $b) => strcmp($a['created'], $b['created']));
if (!$messages) exit("No local reset message for this username.\n");
$message = end($messages);
echo 'To: ' . $message['to'] . "\n" . $message['message'] . "\n";

<?php
require_once __DIR__ . '/finance_page.php';
require_once __DIR__ . '/receipt_storage.php';
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$receipt = db_one($db_connection, 'SELECT r.file_name FROM Receipts r JOIN Transactions t ON t.transaction_id = r.transaction_id
    JOIN Accounts a ON a.account_id = t.account_id WHERE r.receipt_id = ? AND a.user_id = ?', 'ii', $id, $user_id);
if (!$receipt) { http_response_code(404); exit('Receipt not found.'); }
try { $file = receipt_file($receipt['file_name']); }
catch (InvalidArgumentException $error) { http_response_code(404); exit('Receipt not found.'); }
if (!is_file($file)) { http_response_code(410); exit('This image is no longer available.'); }
header('Content-Type: image/png');
header('Content-Disposition: inline; filename="receipt.png"');
header('Content-Length: ' . filesize($file));
header("Content-Security-Policy: default-src 'none'; sandbox");
readfile($file);

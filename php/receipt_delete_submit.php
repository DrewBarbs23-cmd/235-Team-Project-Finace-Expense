<?php
require_once __DIR__ . '/finance_page.php';
require_once __DIR__ . '/receipt_storage.php';
require_post();
$id = filter_var($_POST['receipt_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$receipt = db_one($db_connection, 'SELECT r.file_name FROM Receipts r JOIN Transactions t ON t.transaction_id = r.transaction_id
    JOIN Accounts a ON a.account_id = t.account_id WHERE r.receipt_id = ? AND a.user_id = ?', 'ii', $id, $user_id);
if (!$receipt) { http_response_code(404); exit('Receipt not found.'); }
$stmt = $db_connection->prepare('DELETE r FROM Receipts r JOIN Transactions t ON t.transaction_id = r.transaction_id JOIN Accounts a ON a.account_id = t.account_id WHERE r.receipt_id = ? AND a.user_id = ?');
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$stmt->close();
remove_receipt_file($receipt['file_name']);
$_SESSION['receipt_success'] = 'Image removed. The expense was kept.';
header('Location: ' . BASE_URL . '/mockups/receipt.php');
exit();

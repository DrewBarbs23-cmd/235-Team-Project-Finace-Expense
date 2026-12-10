<?php
// Save a receipt expense and its optional image together. Original form: James Montgomery.
require_once __DIR__ . '/finance_page.php';
require_once __DIR__ . '/receipt_storage.php';
require_post();
$back = BASE_URL . '/mockups/receipt.php';
$file = null;
try {
    $merchant = input_text($_POST, 'merchant');
    $date = input_text($_POST, 'receipt_date');
    if ($merchant === '' || mb_strlen($merchant) > 250) throw new InvalidArgumentException('Enter a merchant of 1–250 characters.');
    if (!valid_date($date)) throw new InvalidArgumentException('Choose a valid receipt date.');
    $total = input_text($_POST, 'total');
    $cents = 0;
    foreach (['subtotal', 'tax', 'tip'] as $field) {
        $value = input_text($_POST, $field);
        if ($value !== '') $cents += (int) str_replace('.', '', decimal_amount($value, true));
    }
    $total = decimal_amount($total === '' ? number_format($cents / 100, 2, '.', '') : $total);
    $account = filter_var($_POST['account_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
    $category = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
    if (!user_owns_account($db_connection, $user_id, $account)) throw new InvalidArgumentException('Choose one of your accounts.');
    if (!user_can_use_category($db_connection, $user_id, $category)) throw new InvalidArgumentException('Choose a category.');
    $upload = $_FILES['receipt_image'] ?? [];
    if (!is_array($upload)) throw new InvalidArgumentException('Choose a valid receipt image.');
    $file = store_receipt_image($upload);
    $db_connection->begin_transaction();
    try {
        $stmt = $db_connection->prepare('INSERT INTO Transactions (account_id, category_id, type_id, description, amount, transaction_date) VALUES (?, ?, 2, ?, ?, ?)');
        $stmt->bind_param('iisss', $account, $category, $merchant, $total, $date);
        $stmt->execute();
        $transaction = $db_connection->insert_id;
        $stmt->close();
        if ($file !== null) {
            $stmt = $db_connection->prepare('INSERT INTO Receipts (transaction_id, file_name) VALUES (?, ?)');
            $stmt->bind_param('is', $transaction, $file);
            $stmt->execute();
            $stmt->close();
        }
        $db_connection->commit();
    } catch (Throwable $error) { $db_connection->rollback(); throw $error; }
    $_SESSION['receipt_success'] = 'Saved: ' . $merchant . ' for $' . $total . ($file ? ' with image.' : '.');
} catch (Throwable $error) {
    if ($file !== null) remove_receipt_file($file);
    $_SESSION['receipt_old'] = array_filter($_POST, 'is_string');
    $_SESSION['receipt_error'] = $error instanceof InvalidArgumentException ? $error->getMessage() : 'The receipt could not be saved. Please try again.';
    if (!$error instanceof InvalidArgumentException) error_log('Receipt save: ' . $error->getMessage());
}
header('Location: ' . $back);
exit();

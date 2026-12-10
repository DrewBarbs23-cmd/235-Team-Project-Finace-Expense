<?php
/**
 * Account Delete Submit - deletes one of the user's accounts.
 * Its transactions (and their receipts) are removed too, by the
 * ON DELETE CASCADE foreign keys in schema.sql.
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */





require_once __DIR__ . '/finance_page.php';
require_post();
require_once __DIR__ . '/receipt_storage.php';

$list_page = BASE_URL . "/mockups/accounts.php";

/* only accept the confirm form being submitted */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("location: " . $list_page);
    exit();
}




/* logged in */
if (empty($_SESSION['user_id'])) {
    header("location: " . BASE_URL . "/index.php");
    exit();
}
$user_id = (int)$_SESSION['user_id'];

$account_id = filter_var($_POST['account_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;

$images = db_all($db_connection, 'SELECT r.file_name FROM Receipts r JOIN Transactions t ON t.transaction_id = r.transaction_id JOIN Accounts a ON a.account_id = t.account_id WHERE a.user_id = ? AND a.account_id = ?', 'ii', $user_id, $account_id);

/*user can only delete their own accounts */
try {
    $stmt = $db_connection->prepare(
        "DELETE FROM Accounts WHERE account_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $account_id, $user_id);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log("account_delete_submit: " . $e->getMessage());
    $deleted = 0;
}

if ($deleted > 0) {
    foreach ($images as $image) remove_receipt_file($image['file_name']);
    $_SESSION['acct_success'] = "Account deleted.";

} else {
    $_SESSION['acct_error'] = "That account couldn't be deleted.";
}

header("location: " . $list_page);
exit();

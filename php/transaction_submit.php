<?php
/**
 * Transaction Submit - submit page for transactions eidt and add
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

require_once __DIR__ . '/finance_page.php';
require_post();

$list_page = BASE_URL . "/mockups/transactions.php";
$form_page = BASE_URL . "/mockups/transaction_form.php";

/*keep what they typed */
function back_with_error($message, $page) {
    $_SESSION['tx_error'] = $message;
    $_SESSION['tx_old'] = [
        'type_id'          => $_POST['type_id'] ?? '',
        'description'      => $_POST['description'] ?? '',
        'amount'           => $_POST['amount'] ?? '',
        'transaction_date' => $_POST['transaction_date'] ?? '',
        'category_id'      => $_POST['category_id'] ?? '',
        'account_id'       => $_POST['account_id'] ?? '',
    ];
    header("location: " . $page);
    exit();
}

/* check if one row exists */
function row_exists($db, $sql, $types, ...$params) {
    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->store_result();
    $found = ($stmt->num_rows === 1);
    $stmt->close();
    return $found;
}

/* only accept the form being submitted */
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

/* add or edit */
$transaction_id = filter_var($_POST['transaction_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
if ($transaction_id > 0) {
    $form_page .= "?id=" . $transaction_id;

    /* editing make sure transaction belong to this user */
    if (!row_exists($db_connection,
            "SELECT t.transaction_id FROM Transactions t
             JOIN Accounts a ON a.account_id = t.account_id
             WHERE t.transaction_id = ? AND a.user_id = ?",
            "ii", $transaction_id, $user_id)) {
        $_SESSION['tx_error'] = "That transaction couldn't be found.";
        header("location: " . $list_page);
        exit();
    }
}

/* type: must exist in Transaction_Types */
$type_id = filter_var($_POST['type_id'] ?? '', FILTER_VALIDATE_INT);
if (!$type_id || !row_exists($db_connection,
        "SELECT type_id FROM Transaction_Types WHERE type_id = ?", "i", $type_id)) {
    back_with_error("Please choose Income or Expense.", $form_page);
}

/* description */
$description = trim($_POST['description'] ?? '');
if ($description === '') {
    back_with_error("Please enter a description.", $form_page);
}
if (mb_strlen($description) > 255) {
    back_with_error("Description is too long (255 characters max).", $form_page);
}

/* amount: a number above 0 */
try {
    $amount = decimal_amount(input_text($_POST, 'amount'));
} catch (InvalidArgumentException $error) {
    back_with_error($error->getMessage(), $form_page);
}

/* date: a real date in YYYY-MM-DD form */
$transaction_date = $_POST['transaction_date'] ?? '';
$date = DateTime::createFromFormat('Y-m-d', $transaction_date);
if (!$date || $date->format('Y-m-d') !== $transaction_date) {
    back_with_error("Please choose a valid date.", $form_page);
}

/* account must belong to this user */
$account_id = filter_var($_POST['account_id'] ?? '', FILTER_VALIDATE_INT);
if (!$account_id || !row_exists($db_connection,
        "SELECT account_id FROM Accounts WHERE account_id = ? AND user_id = ?",
        "ii", $account_id, $user_id)) {
    back_with_error("Please choose one of your accounts.", $form_page);
}

/* category must be a default one or this user's own */
$category_id = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT);
if (!$category_id || !row_exists($db_connection,
        "SELECT category_id FROM Categories WHERE category_id = ? AND (user_id IS NULL OR user_id = ?)",
        "ii", $category_id, $user_id)) {
    back_with_error("Please choose a category.", $form_page);
}

/* save */
try {
    if ($transaction_id > 0) {
        $stmt = $db_connection->prepare(
            "UPDATE Transactions
             SET account_id = ?, category_id = ?, type_id = ?, description = ?, amount = ?, transaction_date = ?
             WHERE transaction_id = ?");
        $stmt->bind_param("iiisdsi", $account_id, $category_id, $type_id, $description, $amount, $transaction_date, $transaction_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['tx_success'] = "Updated: " . $description . ".";
    } else {
        $stmt = $db_connection->prepare(
            "INSERT INTO Transactions (account_id, category_id, type_id, description, amount, transaction_date)
             VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiisds", $account_id, $category_id, $type_id, $description, $amount, $transaction_date);
        $stmt->execute();
        $stmt->close();
        $_SESSION['tx_success'] = "Added: " . $description . " for $" . number_format($amount, 2) . ".";
    }
} catch (mysqli_sql_exception $e) {
    error_log("transaction_submit: " . $e->getMessage());
    back_with_error("Something went wrong saving the transaction. Please try again.", $form_page);
}

header("location: " . $list_page);
exit();

<?php
// Add and edit financial accounts. Original account feature: James Montgomery.
require_once __DIR__ . '/finance_page.php';
require_post();
$id = filter_var($_POST['account_id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
$back = BASE_URL . '/mockups/account_form.php' . ($id > 0 ? '?id=' . $id : '');
try {
    if ($id > 0 && !user_owns_account($db_connection, $user_id, $id)) throw new InvalidArgumentException('Account not found.');
    $name = input_text($_POST, 'account_name');
    $type = input_text($_POST, 'account_type');
    if ($name === '' || mb_strlen($name) > 255) throw new InvalidArgumentException('Enter an account name of 1–255 characters.');
    if (!in_array($type, ['checking', 'savings', 'credit', 'cash'], true)) throw new InvalidArgumentException('Choose an account type.');
    $balance = decimal_amount(input_text($_POST, 'starting_balance', '0'), true, true);
    if ($id > 0) {
        $stmt = $db_connection->prepare('UPDATE Accounts SET account_name = ?, account_type = ?, starting_balance = ? WHERE account_id = ? AND user_id = ?');
        $stmt->bind_param('sssii', $name, $type, $balance, $id, $user_id);
    } else {
        $stmt = $db_connection->prepare('INSERT INTO Accounts (account_name, account_type, starting_balance, user_id) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('sssi', $name, $type, $balance, $user_id);
    }
    $stmt->execute();
    $stmt->close();
    $_SESSION['acct_success'] = $id > 0 ? 'Account updated.' : 'Account added.';
    header('Location: ' . BASE_URL . '/mockups/accounts.php');
    exit();
} catch (InvalidArgumentException $error) {
    $_SESSION['acct_error'] = $error->getMessage();
} catch (mysqli_sql_exception $error) {
    error_log('Account save: ' . $error->getMessage());
    $_SESSION['acct_error'] = $error->getCode() === 1062 ? 'You already have an account with that name.' : 'The account could not be saved. Please try again.';
}
$_SESSION['acct_old'] = array_filter($_POST, 'is_string');
header('Location: ' . $back);
exit();

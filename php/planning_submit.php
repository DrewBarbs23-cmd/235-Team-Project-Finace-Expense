<?php
require_once __DIR__ . '/finance_page.php';
require_post();
$kind = is_string($_POST['kind'] ?? null) ? $_POST['kind'] : '';
$tables = ['bills' => ['Bills', 'bill_id'], 'goals' => ['Savings_Goals', 'goal_id'], 'budgets' => ['Budgets', 'budget_id']];
if (!isset($tables[$kind])) { http_response_code(400); exit('Choose a planning page.'); }
[$table, $key] = $tables[$kind];
$back = BASE_URL . '/mockups/' . $kind . '.php';
$id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
try {
    $action = input_text($_POST, 'action', 'save');
    if ($id > 0 && !db_one($db_connection, "SELECT $key FROM $table WHERE $key = ? AND user_id = ?", 'ii', $id, $user_id)) {
        throw new InvalidArgumentException('That record could not be found.');
    }
    if ($action === 'delete' && $id > 0) {
        $stmt = $db_connection->prepare("DELETE FROM $table WHERE $key = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $user_id);
    } elseif ($action === 'toggle-paid' && $kind === 'bills' && $id > 0) {
        $stmt = $db_connection->prepare('UPDATE Bills SET paid_on = IF(paid_on IS NULL, CURRENT_DATE, NULL) WHERE bill_id = ? AND user_id = ?');
        $stmt->bind_param('ii', $id, $user_id);
    } elseif ($action === 'save') {
        if ($kind === 'budgets') {
            $category = filter_var($_POST['category_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
            if (!user_can_use_category($db_connection, $user_id, $category)) throw new InvalidArgumentException('Choose one of your categories.');
            $month = input_text($_POST, 'budget_month');
            if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $month) || !valid_date($month . '-01')) throw new InvalidArgumentException('Choose a valid month.');
            $month .= '-01';
            $limit = decimal_amount(input_text($_POST, 'amount_limit'));
            if ($id > 0) {
                $stmt = $db_connection->prepare('UPDATE Budgets SET category_id = ?, budget_month = ?, amount_limit = ? WHERE budget_id = ? AND user_id = ?');
                $stmt->bind_param('issii', $category, $month, $limit, $id, $user_id);
            } else {
                $stmt = $db_connection->prepare('INSERT INTO Budgets (category_id, budget_month, amount_limit, user_id) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('issi', $category, $month, $limit, $user_id);
            }
        } else {
            $name = input_text($_POST, 'name');
            if ($name === '' || mb_strlen($name) > 255) throw new InvalidArgumentException('Enter a name of 1–255 characters.');
            $amount = decimal_amount(input_text($_POST, 'amount'));
            if ($kind === 'bills') {
                $date = input_text($_POST, 'due_date');
                if (!valid_date($date)) throw new InvalidArgumentException('Choose a valid due date.');
                if ($id > 0) {
                    $stmt = $db_connection->prepare('UPDATE Bills SET bill_name = ?, amount = ?, due_date = ? WHERE bill_id = ? AND user_id = ?');
                    $stmt->bind_param('sssii', $name, $amount, $date, $id, $user_id);
                } else {
                    $stmt = $db_connection->prepare('INSERT INTO Bills (bill_name, amount, due_date, user_id) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('sssi', $name, $amount, $date, $user_id);
                }
            } else {
                $saved = decimal_amount(input_text($_POST, 'current_amount', '0'), true);
                if ($id > 0) {
                    $stmt = $db_connection->prepare('UPDATE Savings_Goals SET goal_name = ?, target_amount = ?, current_amount = ? WHERE goal_id = ? AND user_id = ?');
                    $stmt->bind_param('sssii', $name, $amount, $saved, $id, $user_id);
                } else {
                    $stmt = $db_connection->prepare('INSERT INTO Savings_Goals (goal_name, target_amount, current_amount, user_id) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('sssi', $name, $amount, $saved, $user_id);
                }
            }
        }
    } else { throw new InvalidArgumentException('Choose a valid action.'); }
    $stmt->execute();
    $stmt->close();
    redirect_with($back, 'success', $action === 'delete' ? 'Record deleted.' : 'Changes saved.');
} catch (InvalidArgumentException $error) {
    $_SESSION['planning_old'] = $_POST;
    redirect_with($back . ($id > 0 ? '?id=' . $id : ''), 'error', $error->getMessage());
} catch (mysqli_sql_exception $error) {
    error_log('Planning save: ' . $error->getMessage());
    $_SESSION['planning_old'] = $_POST;
    redirect_with($back . ($id > 0 ? '?id=' . $id : ''), 'error', $error->getCode() === 1062 ? 'A budget already exists for that category and month. Edit that budget instead.' : 'The changes could not be saved. Please try again.');
}

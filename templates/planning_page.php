<?php
require_once dirname(__DIR__) . '/php/finance_page.php';
$kind = $kind ?? '';
$definitions = ['bills' => ['Bills', 'Bills', 'bill_id'], 'goals' => ['Savings Goals', 'Savings_Goals', 'goal_id'], 'budgets' => ['Budgets', 'Budgets', 'budget_id']];
if (!isset($definitions[$kind])) { http_response_code(404); exit('Page not found.'); }
[$title, $table, $key] = $definitions[$kind];
$active_page = $kind;
$back = BASE_URL . '/mockups/' . $kind . '.php';
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
$record = $id > 0 ? db_one($db_connection, "SELECT * FROM $table WHERE $key = ? AND user_id = ?", 'ii', $id, $user_id) : [];
if ($id > 0 && !$record) { http_response_code(404); exit('Record not found.'); }
$old = $_SESSION['planning_old'] ?? [];
unset($_SESSION['planning_old']);
$record = array_merge($record, ($old['kind'] ?? '') === $kind && (int) ($old['id'] ?? 0) === $id ? array_filter($old, 'is_string') : []);
$rows = db_all($db_connection, "SELECT * FROM $table WHERE user_id = ? ORDER BY $key DESC", 'i', $user_id);
$categories = db_all($db_connection, 'SELECT category_id, category_name FROM Categories WHERE user_id IS NULL OR user_id = ? ORDER BY category_name', 'i', $user_id);
$category_names = array_column($categories, 'category_name', 'category_id');
if ($kind === 'bills') {
    usort($rows, fn($a, $b) => [!empty($a['paid_on']), $a['due_date'], $a['bill_id']] <=> [!empty($b['paid_on']), $b['due_date'], $b['bill_id']]);
}
$name_field = $kind === 'bills' ? 'bill_name' : 'goal_name';
$amount_field = $kind === 'bills' ? 'amount' : 'target_amount';
$name_value = $record['name'] ?? $record[$name_field] ?? '';
$amount_value = $record['amount'] ?? $record[$amount_field] ?? '';
?>
<!doctype html>
<html lang="en"><head><?php include TEMPLATE_PATH . '/head.php'; ?></head>
<body><?php include TEMPLATE_PATH . '/header.php'; ?>
<div class="app-shell d-flex min-vh-100"><?php include TEMPLATE_PATH . '/sidebar.php'; ?>
<main id="main-content" tabindex="-1" class="flex-grow-1 p-4">
  <h1><?= h($title) ?></h1>
  <p><?= $kind === 'bills' ? 'Track due dates and mark bills paid. Record actual spending separately in Transactions.' : ($kind === 'goals' ? 'Set a target and keep track of how much you have saved. Updating a goal does not move money between accounts.' : 'Set monthly limits by category. Your Dashboard compares each limit with actual expenses.') ?></p>
  <?php include ROOT_SRC_PATH . '/error_rprt.php'; ?>
  <div class="row g-4">
    <section class="col-xl-4"><div class="card"><div class="card-body">
      <h2 class="h4"><?= $id > 0 ? 'Edit record' : 'Add record' ?></h2>
      <form method="post" action="<?= SRC_PATH ?>/planning_submit.php">
        <?= csrf_field() ?><input type="hidden" name="kind" value="<?= h($kind) ?>"><input type="hidden" name="id" value="<?= $id ?>">
        <?php if ($kind === 'budgets'): ?>
          <label for="category_id" class="form-label">Category</label>
          <select id="category_id" name="category_id" class="form-select mb-3" required>
            <option value="">Choose a category</option>
            <?php foreach ($categories as $category): ?><option value="<?= (int) $category['category_id'] ?>" <?= (string) ($record['category_id'] ?? '') === (string) $category['category_id'] ? 'selected' : '' ?>><?= h($category['category_name']) ?></option><?php endforeach; ?>
          </select>
          <label for="budget_month" class="form-label">Month</label><input id="budget_month" name="budget_month" type="month" class="form-control mb-3" value="<?= h(substr($record['budget_month'] ?? date('Y-m'), 0, 7)) ?>" required>
          <label for="amount_limit" class="form-label">Monthly limit ($)</label><input id="amount_limit" name="amount_limit" type="number" min="0.01" max="99999999.99" step="0.01" class="form-control mb-3" value="<?= h($record['amount_limit'] ?? '') ?>" required>
        <?php else: ?>
          <label for="name" class="form-label"><?= $kind === 'bills' ? 'Bill name' : 'Goal name' ?></label><input id="name" name="name" class="form-control mb-3" maxlength="255" value="<?= h($name_value) ?>" required>
          <label for="amount" class="form-label"><?= $kind === 'bills' ? 'Amount ($)' : 'Target amount ($)' ?></label><input id="amount" name="amount" type="number" min="0.01" max="99999999.99" step="0.01" class="form-control mb-3" value="<?= h($amount_value) ?>" required>
          <?php if ($kind === 'bills'): ?>
            <label for="due_date" class="form-label">Due date</label><input id="due_date" name="due_date" type="date" class="form-control mb-3" value="<?= h($record['due_date'] ?? date('Y-m-d')) ?>" required>
          <?php else: ?>
            <label for="current_amount" class="form-label">Amount saved ($)</label><input id="current_amount" name="current_amount" type="number" min="0" max="99999999.99" step="0.01" class="form-control mb-3" value="<?= h($record['current_amount'] ?? '0.00') ?>" required>
          <?php endif; ?>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit">Save</button>
        <?php if ($id > 0): ?><a href="<?= h($back) ?>" class="btn btn-outline-secondary">Cancel edit</a><?php endif; ?>
      </form>
    </div></div></section>
    <section class="col-xl-8"><h2 class="h4">Saved records</h2>
      <?php if (!$rows): ?><p class="alert alert-info">No records yet. Add your first one using the form.</p><?php else: ?>
      <div class="table-responsive"><table class="table align-middle"><caption><?= h($title) ?> belonging to your account</caption>
      <thead><tr><th><?= $kind === 'budgets' ? 'Category / month' : 'Name' ?></th><th>Amount</th><th><?= $kind === 'bills' ? 'Due / status' : ($kind === 'goals' ? 'Progress' : 'Spent / remaining') ?></th><th>Actions</th></tr></thead><tbody>
      <?php foreach ($rows as $row): $row_id = (int) $row[$key]; ?>
        <tr><td><?= h($kind === 'budgets' ? ($category_names[$row['category_id']] ?? 'Category') : $row[$name_field]) ?>
          <?php if ($kind === 'budgets'): ?><small class="d-block"><?= h(month_label(substr($row['budget_month'], 0, 7))) ?></small><?php endif; ?>
        </td><td><?= money($kind === 'budgets' ? $row['amount_limit'] : $row[$amount_field]) ?></td><td>
          <?php if ($kind === 'bills'): ?>
            <?= h($row['due_date']) ?><span class="d-block <?= !$row['paid_on'] && $row['due_date'] < date('Y-m-d') ? 'text-danger' : '' ?>"><?= $row['paid_on'] ? 'Paid ' . h($row['paid_on']) : ($row['due_date'] < date('Y-m-d') ? 'Overdue' : 'Unpaid') ?></span>
          <?php elseif ($kind === 'goals'): $percent = min(100, (int) floor((float) $row['current_amount'] / max(.01, (float) $row['target_amount']) * 100)); ?>
            <?= money($row['current_amount']) ?> saved (<?= $percent ?>%)
            <progress max="100" value="<?= $percent ?>" aria-label="<?= h($row['goal_name']) ?> progress" class="w-100"><?= $percent ?>%</progress>
            <small><?= (float) $row['current_amount'] >= (float) $row['target_amount'] ? 'Goal reached' : money((float) $row['target_amount'] - (float) $row['current_amount']) . ' to go' ?></small>
          <?php else:
            $spent = db_one($db_connection, "SELECT COALESCE(SUM(t.amount), 0) AS total FROM Transactions t JOIN Accounts a ON a.account_id = t.account_id WHERE a.user_id = ? AND t.type_id = 2 AND t.category_id = ? AND DATE_FORMAT(t.transaction_date, '%Y-%m') = ?", 'iis', $user_id, $row['category_id'], substr($row['budget_month'], 0, 7))['total'];
          ?><?= money($spent) ?> spent<small class="d-block <?= (float) $spent > (float) $row['amount_limit'] ? 'text-danger' : '' ?>"><?= money((float) $row['amount_limit'] - (float) $spent) ?> remaining</small><?php endif; ?>
        </td><td><a class="btn btn-outline-primary btn-sm" href="<?= h($back) ?>?id=<?= $row_id ?>">Edit</a>
          <form method="post" action="<?= SRC_PATH ?>/planning_submit.php" class="d-inline" data-confirm="Delete this record?">
            <?= csrf_field() ?><input type="hidden" name="kind" value="<?= h($kind) ?>"><input type="hidden" name="id" value="<?= $row_id ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-outline-danger btn-sm" type="submit">Delete</button>
          </form>
          <?php if ($kind === 'bills'): ?><form method="post" action="<?= SRC_PATH ?>/planning_submit.php" class="d-inline">
            <?= csrf_field() ?><input type="hidden" name="kind" value="bills"><input type="hidden" name="id" value="<?= $row_id ?>"><input type="hidden" name="action" value="toggle-paid"><button type="submit" class="btn btn-outline-secondary btn-sm"><?= $row['paid_on'] ? 'Mark unpaid' : 'Mark paid' ?></button>
          </form><?php endif; ?>
        </td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section>
  </div>
</main></div><?php include TEMPLATE_PATH . '/footer.php'; ?></body></html>

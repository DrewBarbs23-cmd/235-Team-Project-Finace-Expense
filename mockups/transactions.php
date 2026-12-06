<?php
/**
 * Transactions Page
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

  require_once dirname(__DIR__) . '/php/finance_page.php';



  $month = is_string($_GET['month'] ?? null) ? $_GET['month'] : '';
  if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = '';  
  }
  $category_id = filter_var($_GET['category_id'] ?? '', FILTER_VALIDATE_INT) ?: 0;

  /* search box (Drew) - matches description, category or account name */
  $query = '';
  if (isset($_GET['q']) && is_string($_GET['q'])) {
    $query = mb_substr(trim($_GET['q']), 0, 120);
  }
  /* treat % _ ! as normal characters, not LIKE wildcards */
  $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query) . '%';

  $stmt = $db_connection->prepare(
    "SELECT DISTINCT DATE_FORMAT(t.transaction_date, '%Y-%m') AS ym
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    WHERE a.user_id = ?
    ORDER BY ym DESC");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $months = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  /* categories this user can see, for the category dropdown */
  $stmt = $db_connection->prepare(
    "SELECT category_id, category_name
    FROM Categories
    WHERE user_id IS NULL OR user_id = ?
    ORDER BY category_name");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  /* this user's transactions, newest first*/
  $stmt = $db_connection->prepare(
    "SELECT t.transaction_id, t.transaction_date, t.description, t.amount,
            c.category_name, a.account_name, tt.type_name, t.type_id
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    JOIN Categories c ON c.category_id = t.category_id
    JOIN Transaction_Types tt ON tt.type_id = t.type_id
    WHERE a.user_id = ?
      AND (? = '' OR DATE_FORMAT(t.transaction_date, '%Y-%m') = ?)
      AND (? = 0 OR t.category_id = ?)
      AND (? = '' OR t.description LIKE ? ESCAPE '!' OR c.category_name LIKE ? ESCAPE '!' OR a.account_name LIKE ? ESCAPE '!')
    ORDER BY t.transaction_date DESC, t.transaction_id DESC");
  $stmt->bind_param("issiissss", $user_id, $month, $month, $category_id, $category_id,
                    $query, $pattern, $pattern, $pattern);
  $stmt->execute();
  $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  /* totals for what's shown (1 = income, 2 = expense) */
  $total_income = 0;
  $total_expenses = 0;
  foreach ($transactions as $t) {
    if ($t['type_id'] == 1) {
      $total_income += $t['amount'];
    } else {
      $total_expenses += $t['amount'];
    }
  }
  $net = $total_income - $total_expenses;

  /* message from the add / edit / delete scripts (shown once, then cleared) */
  $tx_success = $_SESSION['tx_success'] ?? null;
  $tx_error   = $_SESSION['tx_error'] ?? null;
  unset($_SESSION['tx_success'], $_SESSION['tx_error'], $_SESSION['tx_old']);

  /* safely print values into the HTML */
  function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
  }
?>
<!doctype html>
<html lang="en">
  <head>
    <?php include_once TEMPLATE_PATH . "/head.php"; ?>
  </head>
  <body class="h-100">
    <?php include_once TEMPLATE_PATH . "/header.php"; ?>

    <?php $active_page = 'transactions'; ?>
    <div class="d-flex min-vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- main-->
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Transactions</h1>
        <p>View your recent transactions</p>
        <div class="btn-group mb-4" role="group" aria-label="Transaction actions">
          <a href="<?= BASE_URL ?>/mockups/transaction_form.php" class="btn btn-primary">Add Transaction</a>
          <button type="submit" form="tx-pick" formaction="<?= BASE_URL ?>/mockups/transaction_form.php"
                  class="btn btn-secondary">Edit Transaction</button>
          <button type="submit" form="tx-pick" formaction="<?= BASE_URL ?>/mockups/transaction_delete.php"
                  class="btn btn-danger">Delete Transaction</button>
        </div>
        <form id="tx-pick" method="GET"></form>

        <?php if ($tx_success): ?>
          <div class="alert alert-success" role="alert"><?= e($tx_success) ?></div>
        <?php endif; ?>
        <?php if ($tx_error): ?>
          <div class="alert alert-danger" role="alert"><?= e($tx_error) ?></div>
        <?php endif; ?>

        <form method="GET" class="row g-2 align-items-end mb-4" role="search" aria-label="Search and filter transactions">
          <div class="col-sm-12 col-md-4">
            <label for="transaction-search" class="form-label">Search</label>
            <input id="transaction-search" class="form-control" type="search" name="q" maxlength="120"
                   value="<?= e($query) ?>" placeholder="Try rent, groceries, or checking">
          </div>
          <div class="col-sm-4 col-md-3">
            <label for="month" class="form-label">Month</label>
            <select class="form-select" id="month" name="month">
              <option value="">All months</option>
              <?php foreach ($months as $m): ?>
                <option value="<?= e($m['ym']) ?>" <?= ($month === $m['ym']) ? 'selected' : '' ?>>
                  <?= e(date('F Y', strtotime($m['ym'] . '-01'))) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-sm-4 col-md-3">
            <label for="category_id" class="form-label">Category</label>
            <select class="form-select" id="category_id" name="category_id">
              <option value="">All categories</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['category_id']) ?>" <?= ($category_id == $c['category_id']) ? 'selected' : '' ?>>
                  <?= e($c['category_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-auto">
            <button type="submit" class="btn btn-primary"><i aria-hidden="true" class="bi bi-search me-1"></i>Search</button>
            <a href="<?= BASE_URL ?>/mockups/transactions.php" class="btn btn-outline-secondary">Reset</a>
          </div>
        </form>

          <div class="row g-4 mb-4">
          <div class="col-md-4">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-arrow-down-circle me-2"></i>Income</h5>
                <p class="card-text fs-4 fw-bold text-success">$<?= number_format($total_income, 2) ?></p>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-arrow-up-circle me-2"></i>Expenses</h5>
                <p class="card-text fs-4 fw-bold text-danger">$<?= number_format($total_expenses, 2) ?></p>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-piggy-bank me-2"></i>Net</h5>
                <p class="card-text fs-4 fw-bold text-primary">
                  <?= $net < 0 ? '-' : '' ?>$<?= number_format(abs($net), 2) ?>
                </p>
              </div>
            </div>
          </div>
        </div>

        <p id="search-results" role="status" aria-live="polite">
          <?= count($transactions) ?> transaction<?= count($transactions) == 1 ? '' : 's' ?> found<?php if ($query !== ''): ?> for "<?= e($query) ?>"<?php endif; ?>.
        </p>
        <div class="table-responsive">
          <table class="table table-striped table-hover">
            <thead class="table-dark">
              <tr>
                <th style="width: 2.5rem;"><span class="visually-hidden">Select</span></th>
                <th>Date</th>
                <th>Description</th>
                <th>Category</th>
                <th>Account</th>
                <th class="text-end">Amount</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($transactions)): ?>
                <tr>
                  <td colspan="6" class="text-center text-muted py-4">No transactions found. Try another search or click Reset.</td>
                </tr>
              <?php endif; ?>
              <?php foreach ($transactions as $t): ?>
                <tr>
                  <td><input class="form-check-input" type="radio" form="tx-pick" name="id"
                           id="tx_<?= e($t['transaction_id']) ?>" value="<?= e($t['transaction_id']) ?>" required
                           aria-label="Select <?= e($t['description']) ?>">
                  </td>
                  <td><label for="tx_<?= e($t['transaction_id']) ?>"><?= e(date('M j, Y', strtotime($t['transaction_date']))) ?></label></td>
                  <td><?= e($t['description']) ?></td>
                  <td><?= e($t['category_name']) ?></td>
                  <td><?= e($t['account_name']) ?></td>
                  <?php if ($t['type_id'] == 1): ?>
                    <td class="text-end fw-bold text-success">+$<?= number_format($t['amount'], 2) ?></td>
                  <?php else: ?>
                    <td class="text-end fw-bold text-danger">-$<?= number_format($t['amount'], 2) ?></td>
                  <?php endif; ?>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>

<?php
/**
 * Dashboard Page
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   2.0
 */

  require_once dirname(__DIR__) . '/php/finance_page.php';


  $stmt = $db_connection->prepare(
    "SELECT DISTINCT DATE_FORMAT(t.transaction_date, '%Y-%m') AS ym
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    WHERE a.user_id = ?
    ORDER BY ym DESC");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $months = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'ym');
  $stmt->close();

  $this_month = date('Y-m');
  $month = is_string($_GET['month'] ?? null) ? $_GET['month'] : '';
  if ($month !== 'all' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
  
    $month = in_array($this_month, $months) || empty($months) ? $this_month : $months[0];
  }
  $all_time = ($month === 'all');

  $period_label = $all_time ? 'All Time' : date('F Y', strtotime($month . '-01'));

  if (!in_array($this_month, $months)) {
    array_unshift($months, $this_month);
  }

  $stmt = $db_connection->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN t.type_id = 1 THEN t.amount END), 0) AS income,
        COALESCE(SUM(CASE WHEN t.type_id = 2 THEN t.amount END), 0) AS expenses
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    WHERE a.user_id = ?
      AND (? = 'all' OR DATE_FORMAT(t.transaction_date, '%Y-%m') = ?)");
  $stmt->bind_param("iss", $user_id, $month, $month);
  $stmt->execute();
  $totals = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  $income   = (float)$totals['income'];
  $expenses = (float)$totals['expenses'];
  $balance  = $income - $expenses;





  ///////////////////////////////////////////////////////////
  $stmt = $db_connection->prepare(
    "SELECT c.category_id, c.category_name, SUM(t.amount) AS spent
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    JOIN Categories c ON c.category_id = t.category_id
    WHERE a.user_id = ? AND t.type_id = 2
      AND (? = 'all' OR DATE_FORMAT(t.transaction_date, '%Y-%m') = ?)
    GROUP BY c.category_id, c.category_name
    ORDER BY spent DESC");
  $stmt->bind_param("iss", $user_id, $month, $month);
  $stmt->execute();
  $spending = [];
  foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $spending[$row['category_id']] = [
      'name'  => $row['category_name'],
      'spent' => (float)$row['spent'],
      'limit' => null,
    ];
  }
  $stmt->close();

  $budget_total = 0;
  $budget_spent = 0;
  $has_budgets = false;
  if (!$all_time) {
    $budget_month = $month . '-01';
    $stmt = $db_connection->prepare(
      "SELECT b.category_id, c.category_name, b.amount_limit
      FROM Budgets b
      JOIN Categories c ON c.category_id = b.category_id
      WHERE b.user_id = ? AND b.budget_month = ?");
    $stmt->bind_param("is", $user_id, $budget_month);
    $stmt->execute();
    foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
      $id = $row['category_id'];
      if (!isset($spending[$id])) {
        $spending[$id] = ['name' => $row['category_name'], 'spent' => 0.0, 'limit' => null];
      }
      $spending[$id]['limit'] = (float)$row['amount_limit'];
      $budget_total += (float)$row['amount_limit'];
      $budget_spent += $spending[$id]['spent'];
      $has_budgets = true;
    }
    $stmt->close();
  }
  $left_to_spend = $budget_total - $budget_spent;

  $bar_max = 0;
  foreach ($spending as $s) {
    $bar_max = max($bar_max, $s['spent'], $s['limit'] ?? 0);
  }

  $stmt = $db_connection->prepare(
    "SELECT t.transaction_date, t.description, t.amount, t.type_id, c.category_name
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    JOIN Categories c ON c.category_id = t.category_id
    WHERE a.user_id = ?
      AND (? = 'all' OR DATE_FORMAT(t.transaction_date, '%Y-%m') = ?)
    ORDER BY t.transaction_date DESC, t.transaction_id DESC
    LIMIT 5");
  $stmt->bind_param("iss", $user_id, $month, $month);
  $stmt->execute();
  $recent = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();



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

    <?php $active_page = 'dashboard'; ?>
    <div class="d-flex min-vh-100 m-0">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Simple Finance Dashboard</h1>
        <p>Welcome to Simple Finance<?= !empty($_SESSION['user_first']) ? ', ' . e($_SESSION['user_first']) : '' ?></p>

        <div class="dropdown">
          <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i aria-hidden="true" class="bi bi-calendar3 me-1"></i><?= e($period_label) ?>
          </button>
          <ul class="dropdown-menu">
            <li>
              <a class="dropdown-item <?= $all_time ? 'active' : '' ?>" href="?month=all">All Time</a>
            </li>
            <li><hr class="dropdown-divider"></li>
            <?php foreach ($months as $m): ?>
              <li>
                <a class="dropdown-item <?= ($month === $m) ? 'active' : '' ?>" href="?month=<?= e($m) ?>">
                  <?= e(date('F Y', strtotime($m . '-01'))) ?><?= ($m === $this_month) ? ' (this month)' : '' ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

  
                <!-- Budget Overview -->
        <div class="row g-4 mt-2">
          <div class="col-md-6 col-xl-3">
            <div class="card h-100">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-arrow-down-circle me-2"></i>Income</h5>
                <p class="card-text fs-4 fw-bold text-success"><?= money($income) ?></p>
              </div>
            </div>
          </div>
          <div class="col-md-6 col-xl-3">
            <div class="card h-100">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-cart me-2"></i>Spent</h5>
                <p class="card-text fs-4 fw-bold text-danger"><?= money($expenses) ?></p>
              </div>
            </div>
          </div>
          <div class="col-md-6 col-xl-3">
            <div class="card h-100">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-wallet2 me-2"></i>Balance</h5>
                <p class="card-text fs-4 fw-bold <?= $balance < 0 ? 'text-danger' : 'text-primary' ?>"><?= money($balance) ?></p>
                <p class="card-text small text-muted">income minus spent</p>
              </div>
            </div>
          </div>
          <div class="col-md-6 col-xl-3">
            <div class="card h-100">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-cash-stack me-2"></i>Left to Spend</h5>
                <?php if ($has_budgets): ?>
                  <p class="card-text fs-4 fw-bold <?= $left_to_spend < 0 ? 'text-danger' : 'text-primary' ?>"><?= money($left_to_spend) ?></p>
                  <p class="card-text small text-muted">of <?= money($budget_total) ?> budgeted</p>
                <?php else: ?>
                  <p class="card-text fs-4 fw-bold text-muted">&mdash;</p>
                  <p class="card-text small text-muted"><?= $all_time ? 'pick a month to see budgets' : 'no budgets set this month' ?></p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-4 mt-1">
   
          <div class="col-lg-7">
            <div class="card h-100">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-bar-chart me-2"></i>Spending by Category</h5>
                <p class="card-text text-muted"><?= e($period_label) ?></p>

                <?php if (empty($spending)): ?>
                  <p class="text-muted mb-0">No spending recorded for this period.</p>
                <?php endif; ?>

                <?php foreach ($spending as $s): ?>
                  <?php
                    $over = ($s['limit'] !== null && $s['spent'] > $s['limit']);
                    $pct = $bar_max > 0 ? round($s['spent'] / $bar_max * 100) : 0;
                  ?>
                  <div class="mb-3">
                    <div class="d-flex justify-content-between">
                      <span><?= e($s['name']) ?></span>
                      <span class="fw-bold <?= $over ? 'text-danger' : '' ?>">
                        <?= money($s['spent']) ?>
                        <?php if ($s['limit'] !== null): ?>
                          <span class="fw-normal text-muted">/ <?= money($s['limit']) ?></span>
                        <?php endif; ?>
                      </span>
                    </div>
                    <div class="progress" style="height: 8px;" role="progressbar"
                         aria-label="<?= e($s['name']) ?> spending" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                      <div class="progress-bar <?= $over ? 'bg-danger' : '' ?>" style="width: <?= $pct ?>%"></div>
                    </div>
                    <?php if ($over): ?>
                      <small class="text-danger">Over budget by <?= money($s['spent'] - $s['limit']) ?></small>
                    <?php elseif ($s['limit'] !== null): ?>
                      <small class="text-muted"><?= money($s['limit'] - $s['spent']) ?> left of budget</small>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- Recent transactions -->
          <div class="col-lg-5">
            <div class="card h-100">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-clock-history me-2"></i>Recent Transactions</h5>
                <p class="card-text text-muted"><?= e($period_label) ?></p>

                <?php if (empty($recent)): ?>
                  <p class="text-muted">No transactions for this period.</p>
                <?php else: ?>
                  <ul class="list-group list-group-flush mb-3">
                    <?php foreach ($recent as $t): ?>
                      <li class="list-group-item d-flex justify-content-between align-items-start px-0">
                        <div>
                          <div><?= e($t['description']) ?></div>
                          <small class="text-muted"><?= e(date('M j', strtotime($t['transaction_date']))) ?> &middot; <?= e($t['category_name']) ?></small>
                        </div>
                        <?php if ($t['type_id'] == 1): ?>
                          <span class="fw-bold text-success">+<?= money($t['amount']) ?></span>
                        <?php else: ?>
                          <span class="fw-bold text-danger">-<?= money($t['amount']) ?></span>
                        <?php endif; ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>

                <a href="<?= BASE_URL ?>/mockups/transactions.php<?= $all_time ? '' : '?month=' . e($month) ?>" class="btn btn-outline-primary btn-sm">
                  View all transactions
                </a>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>

    <!-- One footer file for all pages -->
    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>
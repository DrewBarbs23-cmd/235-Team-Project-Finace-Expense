<?php
/**
 * Reports Page
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

  require_once dirname(__DIR__) . '/php/finance_page.php';




  $stmt = $db_connection->prepare(
    "SELECT DATE_FORMAT(t.transaction_date, '%Y-%m') AS ym,
            COALESCE(SUM(CASE WHEN t.type_id = 1 THEN t.amount END), 0) AS income,
            COALESCE(SUM(CASE WHEN t.type_id = 2 THEN t.amount END), 0) AS expenses
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    WHERE a.user_id = ?
    GROUP BY ym
    ORDER BY ym DESC");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
  $months = array_column($history, 'ym');


  $this_month = date('Y-m');
  $month = is_string($_GET['month'] ?? null) ? $_GET['month'] : '';
  if ($month !== 'all' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {

    $month = in_array($this_month, $months) || empty($months) ? $this_month : $months[0];
  }
  $all_time = ($month === 'all');
  $period_label = $all_time ? 'All Time' : date('F Y', strtotime($month . '-01'));

  $menu_months = $months;
  if (!in_array($this_month, $menu_months)) {
    array_unshift($menu_months, $this_month);
  }

  $stmt = $db_connection->prepare(
    "SELECT c.category_name, SUM(t.amount) AS spent, COUNT(*) AS purchases
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    JOIN Categories c ON c.category_id = t.category_id
    WHERE a.user_id = ? AND t.type_id = 2
      AND (? = 'all' OR DATE_FORMAT(t.transaction_date, '%Y-%m') = ?)
    GROUP BY c.category_id, c.category_name
    ORDER BY spent DESC");
  $stmt->bind_param("iss", $user_id, $month, $month);
  $stmt->execute();
  $spending = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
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

  $total_income   = (float)$totals['income'];
  $total_expenses = (float)$totals['expenses'];
  $net_savings    = $total_income - $total_expenses;

  $savings_rate   = $total_income > 0 ? round($net_savings / $total_income * 100) : null;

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

    <?php $active_page = 'reports'; ?>
    <div class="d-flex min-vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Reports</h1>
        <p>View your financial reports and analytics.</p>

        <div class="dropdown mb-4">
          <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i aria-hidden="true" class="bi bi-calendar3 me-1"></i><?= e($period_label) ?>
          </button>
          <ul class="dropdown-menu">
            <li>
              <a class="dropdown-item <?= $all_time ? 'active' : '' ?>" href="?month=all">All Time</a>
            </li>
            <li><hr class="dropdown-divider"></li>
            <?php foreach ($menu_months as $m): ?>
              <li>
                <a class="dropdown-item <?= ($month === $m) ? 'active' : '' ?>" href="?month=<?= e($m) ?>">
                  <?= e(date('F Y', strtotime($m . '-01'))) ?><?= ($m === $this_month) ? ' (this month)' : '' ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="row g-4">
          <div class="col-md-6">
            <div class="card h-100">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-bar-chart me-2"></i>Monthly Spending</h5>
                <p class="card-text">Spending by category for <?= e($period_label) ?>.</p>
                <ul class="list-group list-group-flush">
                  <?php if (empty($spending)): ?>
                    <li class="list-group-item text-muted">No spending recorded for this period.</li>
                  <?php endif; ?>
                  <?php foreach ($spending as $s): ?>
                    <?php $share = $total_expenses > 0 ? round($s['spent'] / $total_expenses * 100) : 0; ?>
                    <li class="list-group-item d-flex justify-content-between">
                      <span>
                        <?= e($s['category_name']) ?>
                        <small class="text-muted ms-1"><?= $share ?>%</small>
                      </span>
                      <span class="fw-bold"><?= money($s['spent']) ?></span>
                    </li>
                  <?php endforeach; ?>
                  <?php if (!empty($spending)): ?>
                    <li class="list-group-item d-flex justify-content-between">
                      <span class="fw-bold">Total</span>
                      <span class="fw-bold text-danger"><?= money($total_expenses) ?></span>
                    </li>
                  <?php endif; ?>
                </ul>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="card h-100">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-pie-chart me-2"></i>Income vs Expenses</h5>
                <p class="card-text">Overview of your income and expenses for <?= e($period_label) ?>.</p>
                <ul class="list-group list-group-flush">
                  <li class="list-group-item d-flex justify-content-between">Total Income <span class="fw-bold text-success"><?= money($total_income) ?></span></li>
                  <li class="list-group-item d-flex justify-content-between">Total Expenses <span class="fw-bold text-danger"><?= money($total_expenses) ?></span></li>
                  <li class="list-group-item d-flex justify-content-between">Net Savings <span class="fw-bold <?= $net_savings < 0 ? 'text-danger' : 'text-primary' ?>"><?= money($net_savings) ?></span></li>
                  <li class="list-group-item d-flex justify-content-between">
                    Savings Rate
                    <span class="fw-bold"><?= $savings_rate === null ? '&mdash;' : $savings_rate . '%' ?></span>
                  </li>
                </ul>
              </div>
            </div>
          </div>

          <div class="col-12">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-calendar-range me-2"></i>Month by Month</h5>
                <p class="card-text">Track your spending trends over time.</p>
                <div class="table-responsive">
                  <table class="table table-hover mb-0">
                    <thead>
                      <tr>
                        <th>Month</th>
                        <th class="text-end">Income</th>
                        <th class="text-end">Expenses</th>
                        <th class="text-end">Net Savings</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($history)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No transactions yet.</td></tr>
                      <?php endif; ?>
                      <?php foreach ($history as $h): ?>
                        <?php $net = $h['income'] - $h['expenses']; ?>
                        <tr class="<?= ($month === $h['ym']) ? 'table-primary' : '' ?>">
                          <td>
                            <a href="?month=<?= e($h['ym']) ?>" class="text-decoration-none">
                              <?= e(date('F Y', strtotime($h['ym'] . '-01'))) ?>
                            </a>
                          </td>
                          <td class="text-end text-success"><?= money($h['income']) ?></td>
                          <td class="text-end text-danger"><?= money($h['expenses']) ?></td>
                          <td class="text-end fw-bold <?= $net < 0 ? 'text-danger' : 'text-primary' ?>"><?= money($net) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>

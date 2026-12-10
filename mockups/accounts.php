<?php
/**
 * Accounts Page
 *
 * @author    James C Montgomery
 * @copyright 2026
 * @version   1.0
 */

  require_once dirname(__DIR__) . '/php/finance_page.php';


  $stmt = $db_connection->prepare(
    "SELECT a.account_id, a.account_name, a.account_type, a.starting_balance,
            a.starting_balance
              + COALESCE(SUM(CASE WHEN t.type_id = 1 THEN t.amount ELSE -t.amount END), 0) AS balance,
            COUNT(t.transaction_id) AS transaction_count
    FROM Accounts a
    LEFT JOIN Transactions t ON t.account_id = a.account_id
    WHERE a.user_id = ?
    GROUP BY a.account_id
    ORDER BY FIELD(a.account_type, 'checking', 'savings', 'credit', 'cash'), a.account_name");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $accounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  /* total across all accounts */
  $total_assets = 0; 
  $total_owed = 0;    
  foreach ($accounts as $a) {
    if ($a['account_type'] === 'credit') {
      $total_owed += max(0, -$a['balance']);
      $total_assets += max(0, $a['balance']);  
    } else {
      $total_assets += $a['balance'];
    }
  }
  $net_worth = $total_assets - $total_owed;


  $acct_success = $_SESSION['acct_success'] ?? null;
  $acct_error   = $_SESSION['acct_error'] ?? null;
  unset($_SESSION['acct_success'], $_SESSION['acct_error'], $_SESSION['acct_old']);

  $type_info = [
    'checking'=> ['icon'=> 'bi-bank', 'label' => 'Checking'],
    'savings'=> ['icon'=> 'bi-piggy-bank', 'label' => 'Savings'],
    'credit'=> ['icon'=> 'bi-credit-card', 'label' => 'Credit Card'],
    'cash'=> ['icon'=> 'bi-cash-coin', 'label' => 'Cash'],
  ];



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

    <?php $active_page = 'accounts'; ?>
    <div class="d-flex min-vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- mainnnn -->
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Accounts</h1>
        <p>Manage your  accounts</p>

        <div class="btn-group mb-4" role="group" aria-label="Account actions">
          <a href="<?= BASE_URL ?>/mockups/account_form.php" class="btn btn-primary">Add Account</a>
          <button type="submit" form="acct-pick" formaction="<?= BASE_URL ?>/mockups/account_form.php" class="btn btn-secondary">Edit Account</button>
          <button type="submit" form="acct-pick" formaction="<?= BASE_URL ?>/mockups/account_delete.php"
                  class="btn btn-danger">Delete Account</button>
        </div>
        <form id="acct-pick" method="GET"></form>

        <?php if ($acct_success): ?>
          <div class="alert alert-success" role="alert"><?= e($acct_success) ?></div>
        <?php endif; ?>
        <?php if ($acct_error): ?>
          <div class="alert alert-danger" role="alert"><?= e($acct_error) ?></div>
        <?php endif; ?>
        <div class="row g-4 mb-4">
          <div class="col-md-4">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-wallet2 me-2"></i>Total Assets</h5>
                <p class="card-text fs-4 fw-bold text-success"><?= money($total_assets) ?></p>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-credit-card me-2"></i>Credit Owed</h5>
                <p class="card-text fs-4 fw-bold text-danger"><?= money($total_owed) ?></p>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card">
              <div class="card-body">
                <h5 class="card-title"><i aria-hidden="true" class="bi bi-graph-up me-2"></i>Net Worth</h5>
                <p class="card-text fs-4 fw-bold text-primary"><?= money($net_worth) ?></p>
              </div>
            </div>
          </div>
        </div>

        <?php if (empty($accounts)): ?>
          <div class="alert alert-info" role="alert">You don't have any accounts yet.</div>
        <?php endif; ?>
        <div class="row g-4">
          <?php foreach ($accounts as $a): ?>
            <?php
              $info = $type_info[$a['account_type']] ?? ['icon' => 'bi-wallet2', 'label' => ucfirst($a['account_type'])];
              $is_credit = ($a['account_type'] === 'credit');
              $owed = $is_credit && $a['balance'] < 0;
            ?>
            <div class="col-md-4">
              <div class="card h-100">
                <div class="card-body">
                  <div class="d-flex justify-content-between align-items-start">
                    <h5 class="card-title">
                      <label for="acct_<?= e($a['account_id']) ?>">
                        <i aria-hidden="true" class="bi <?= e($info['icon']) ?> me-2"></i><?= e($a['account_name']) ?>
                      </label>
                    </h5>
                    <input class="form-check-input mt-1" type="radio" form="acct-pick" name="id"
                           id="acct_<?= e($a['account_id']) ?>" value="<?= e($a['account_id']) ?>" required
                           aria-label="Select <?= e($a['account_name']) ?>">
                  </div>
                  <?php if ($owed): ?>
                    <p class="card-text fs-4 fw-bold text-danger mb-0"><?= money(-$a['balance']) ?></p>
                    <p class="card-text small text-danger">owed</p>
                  <?php else: ?>
                    <p class="card-text fs-4 fw-bold <?= $a['balance'] < 0 ? 'text-danger' : 'text-success' ?>"><?= money($a['balance']) ?></p>
                  <?php endif; ?>
                  <p class="card-text text-muted mb-0">
                    <?= e($info['label']) ?> &middot;
                    <?= (int)$a['transaction_count'] ?> transaction<?= $a['transaction_count'] == 1 ? '' : 's' ?>
                  </p>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>

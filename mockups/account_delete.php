<?php
/**
 * Delete Account Page - asks "are you sure?" before deleting (?id=3)
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

  require_once dirname(__DIR__) . '/php/finance_page.php';






  $account_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
  $stmt = $db_connection->prepare(
    "SELECT a.account_id, a.account_name, a.account_type,
            a.starting_balance
              + COALESCE(SUM(CASE WHEN t.type_id = 1 THEN t.amount ELSE -t.amount END), 0) AS balance,
            COUNT(t.transaction_id) AS transaction_count,
            (SELECT COUNT(*) FROM Receipts r
             JOIN Transactions t2 ON t2.transaction_id = r.transaction_id
             WHERE t2.account_id = a.account_id) AS receipt_count
    FROM Accounts a
    LEFT JOIN Transactions t ON t.account_id = a.account_id
    WHERE a.account_id = ? AND a.user_id = ?
    GROUP BY a.account_id");
  $stmt->bind_param("ii", $account_id, $user_id);
  $stmt->execute();
  $a = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if (!$a) {
    $_SESSION['acct_error'] = "That account couldn't be found.";
    header("location: " . BASE_URL . "/mockups/accounts.php");
    exit();
  }

  $type_labels = [
    'checking' => 'Checking',
    'savings'  => 'Savings',
    'credit'   => 'Credit Card',
    'cash'     => 'Cash',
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
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Delete Account</h1>
        <p>Are you sure you want to delete this account? This can't be undone.</p>

        <div class="card mb-4" style="max-width: 560px;">
          <div class="card-body p-3">
            <h5 class="card-title fw-normal"><i aria-hidden="true" class="bi bi-exclamation-triangle me-2 text-danger"></i><?= e($a['account_name']) ?></h5>
            <table class="table table-sm mb-0">
              <tr><th class="fw-normal text-muted">Type</th><td><?= e($type_labels[$a['account_type']] ?? $a['account_type']) ?></td></tr>
              <tr><th class="fw-normal text-muted">Balance</th><td class="fw-bold"><?= money($a['balance']) ?></td></tr>
              <tr><th class="fw-normal text-muted">Transactions</th><td><?= (int)$a['transaction_count'] ?></td></tr>
            </table>

            <?php if ($a['transaction_count'] > 0): ?>
              <div class="alert alert-danger mt-3 mb-0" role="alert">
                <strong>All <?= (int)$a['transaction_count'] ?> transaction<?= $a['transaction_count'] == 1 ? '' : 's' ?></strong>
                in this account will be deleted too<?php if ($a['receipt_count'] > 0): ?>,
                along with <?= (int)$a['receipt_count'] ?> attached receipt<?= $a['receipt_count'] == 1 ? '' : 's' ?><?php endif; ?>.
                They'll disappear from your totals and reports.
              </div>
            <?php endif; ?>
          </div>
        </div>

        <form action="<?= SRC_PATH ?>/account_delete_submit.php" method="POST" class="d-flex gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="account_id" value="<?= e($a['account_id']) ?>">
          <a href="<?= BASE_URL ?>/mockups/accounts.php" class="btn btn-outline-secondary">Cancel</a>
          <button type="submit" class="btn btn-danger"><i aria-hidden="true" class="bi bi-trash me-1"></i>Yes, Delete Account</button>
        </form>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>

<?php
/**
 * Delete Transaction Page - asks "are you sure?" before deleting (?id=5)
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

  require_once dirname(__DIR__) . '/php/finance_page.php';


  /* load the transaction only if it belongs to this user */
  $transaction_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
  $stmt = $db_connection->prepare(
    "SELECT t.transaction_id, t.transaction_date, t.description, t.amount, t.type_id,
            c.category_name, a.account_name,
            (SELECT COUNT(*) FROM Receipts r WHERE r.transaction_id = t.transaction_id) AS receipt_count
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    JOIN Categories c ON c.category_id = t.category_id
    WHERE t.transaction_id = ? AND a.user_id = ?");
  $stmt->bind_param("ii", $transaction_id, $user_id);
  $stmt->execute();
  $t = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if (!$t) {
    $_SESSION['tx_error'] = "That transaction couldn't be found bad.";
    header("location: " . BASE_URL . "/mockups/transactions.php");
    exit();
  }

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

      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Delete Transaction</h1>
        <p>Are you sure you want to delete this transaction? This can't be undone!!</p>
        <div class="card mb-4" style="max-width: 560px;">
          <div class="card-body p-3">
            <h5 class="card-title fw-normal"><i aria-hidden="true" class="bi bi-exclamation-triangle me-2 text-danger"></i><?= e($t['description']) ?></h5>
            <table class="table table-sm mb-0">
              <tr><th class="fw-normal text-muted">Date</th><td><?= e(date('M j, Y', strtotime($t['transaction_date']))) ?></td></tr>
              <tr><th class="fw-normal text-muted">Category</th><td><?= e($t['category_name']) ?></td></tr>
              <tr><th class="fw-normal text-muted">Account</th><td><?= e($t['account_name']) ?></td></tr>
              <tr>
                <th class="fw-normal text-muted">Amount</th>
                <?php if ($t['type_id'] == 1): ?>
                  <td class="fw-bold text-success">+$<?= number_format($t['amount'], 2) ?></td>
                <?php else: ?>
                  <td class="fw-bold text-danger">-$<?= number_format($t['amount'], 2) ?></td>
                <?php endif; ?>
              </tr>
            </table>
            <?php if ($t['receipt_count'] > 0): ?>
              <p class="text-danger small mt-3 mb-0">
                <?= (int)$t['receipt_count'] ?> attached receipt(s) will also be deleted.
              </p>
            <?php endif; ?>
          </div>
        </div>

        <form action="<?= SRC_PATH ?>/transaction_delete_submit.php" method="POST" class="d-flex gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="transaction_id" value="<?= e($t['transaction_id']) ?>">
          <a href="<?= BASE_URL ?>/mockups/transactions.php" class="btn btn-outline-secondary">Cancel</a>
          <button type="submit" class="btn btn-danger"><i aria-hidden="true" class="bi bi-trash me-1"></i>Yes, Delete</button>
        </form>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>

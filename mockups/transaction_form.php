<?php
/**
 * Transaction Form Page - add a new transaction edit one
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

  require_once dirname(__DIR__) . '/php/finance_page.php';


  /* Edit mode when an id is given, otherwise Add mode */
  $transaction_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
  $editing = $transaction_id > 0;

  /* default values for a new transaction */
  $values = [
    'type_id'          => 2,
    'description'      => '',
    'amount'           => '',
    'transaction_date' => date('Y-m-d'),
    'category_id'      => '',
    'account_id'       => '',
  ];

  /* if you want to edit: load the transaction only if it belongs to this user */
  if ($editing) {
    $stmt = $db_connection->prepare(
      "SELECT t.type_id, t.description, t.amount, t.transaction_date, t.category_id, t.account_id
      FROM Transactions t
      JOIN Accounts a ON a.account_id = t.account_id
      WHERE t.transaction_id = ? AND a.user_id = ?");
    $stmt->bind_param("ii", $transaction_id, $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
      $_SESSION['tx_error'] = "That transaction couldn't be found.";
      header("location: " . BASE_URL . "/mockups/transactions.php");
      exit();
    }
    $values = $row;
  }

  /*if failed save, show what the user typed instead */
  $tx_error = $_SESSION['tx_error'] ?? null;
  $old = $_SESSION['tx_old'] ?? [];
  unset($_SESSION['tx_error'], $_SESSION['tx_old']);
  $values = array_merge($values, $old);

  /* dropdown  */
  $stmt = $db_connection->prepare(
    "SELECT type_id, type_name FROM Transaction_Types ORDER BY type_id");
  $stmt->execute();
  $types = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  $stmt = $db_connection->prepare(
    "SELECT category_id, category_name
    FROM Categories
    WHERE user_id IS NULL OR user_id = ?
    ORDER BY category_name");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();

  $accounts = [];
  $stmt = $db_connection->prepare(
    "SELECT account_id, account_name, account_type
    FROM Accounts
    WHERE user_id = ?
    ORDER BY FIELD(account_type, 'checking', 'savings', 'credit', 'cash'), account_name");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();
  while ($row = $result->fetch_assoc()) {
    $accounts[$row['account_type']][] = $row;
  }
  $stmt->close();

  $account_labels = [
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

    <?php $active_page = 'transactions'; ?>
    <div class="d-flex min-vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1><?= $editing ? 'Edit Transaction' : 'Add Transaction' ?></h1>
        <p><?= $editing ? 'Change the details and save.' : 'Record a new income or expense.' ?></p>

        <?php if ($tx_error): ?>
          <div class="alert alert-danger" role="alert"><?= e($tx_error) ?></div>
        <?php endif; ?>

        <form action="<?= SRC_PATH ?>/transaction_submit.php" method="POST" style="max-width: 720px;">
          <?= csrf_field() ?>
          <input type="hidden" name="transaction_id" value="<?= e($transaction_id) ?>">

          <div class="card">
            <div class="card-body p-3">
              <h5 class="card-title fw-normal"><i aria-hidden="true" class="bi bi-arrow-left-right me-2"></i>Details</h5>

              <div class="mb-3">
                <label class="form-label d-block">Type <span class="text-danger">*</span></label>
                <?php foreach ($types as $t): ?>
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="type_id"
                           id="type_<?= e($t['type_id']) ?>" value="<?= e($t['type_id']) ?>"
                           <?= ($values['type_id'] == $t['type_id']) ? 'checked' : '' ?> required>
                    <label class="form-check-label" for="type_<?= e($t['type_id']) ?>"><?= e($t['type_name']) ?></label>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="mb-3">
                <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="description" name="description"
                       maxlength="255" placeholder="e.g. Paycheck or Stop & Shop"
                       value="<?= e($values['description']) ?>" required>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-sm-6">
                  <label for="amount" class="form-label">Amount <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <span class="input-group-text">$</span>
                    <input type="number" class="form-control" id="amount" name="amount"
                           step="0.01" min="0.01" placeholder="0.00"
                           value="<?= e($values['amount']) ?>" required>
                  </div>
                </div>
                <div class="col-sm-6">
                  <label for="transaction_date" class="form-label">Date <span class="text-danger">*</span></label>
                  <input type="date" class="form-control" id="transaction_date" name="transaction_date"
                         value="<?= e($values['transaction_date']) ?>" required>
                </div>
              </div>

              <div class="row g-3">
                <div class="col-sm-6">
                  <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                  <select class="form-select" id="category_id" name="category_id" required>
                    <option value="">Select</option>
                    <?php foreach ($categories as $c): ?>
                      <option value="<?= e($c['category_id']) ?>"
                        <?= ($values['category_id'] == $c['category_id']) ? 'selected' : '' ?>>
                        <?= e($c['category_name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-sm-6">
                  <label for="account_id" class="form-label">Account <span class="text-danger">*</span></label>
                  <select class="form-select" id="account_id" name="account_id" required>
                    <option value="">Select</option>
                    <?php foreach ($accounts as $type => $list): ?>
                      <optgroup label="<?= e($account_labels[$type] ?? $type) ?>">
                        <?php foreach ($list as $a): ?>
                          <option value="<?= e($a['account_id']) ?>"
                            <?= ($values['account_id'] == $a['account_id']) ? 'selected' : '' ?>>
                            <?= e($a['account_name']) ?>
                          </option>
                        <?php endforeach; ?>
                      </optgroup>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= BASE_URL ?>/mockups/transactions.php" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary">
              <i aria-hidden="true" class="bi bi-check-lg me-1"></i><?= $editing ? 'Save Changes' : 'Add Transaction' ?>
            </button>
          </div>
        </form>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>

<?php
/**
 * Add Account Page
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

  require_once dirname(__DIR__) . '/php/finance_page.php';

  $account_id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT) ?: 0;
  $editing = $account_id > 0;
  $existing = $editing ? db_one($db_connection, 'SELECT account_name, account_type, starting_balance FROM Accounts WHERE account_id = ? AND user_id = ?', 'ii', $account_id, $user_id) : [];
  if ($editing && !$existing) { http_response_code(404); exit('Account not found.'); }
  /* after a failed save, show the error and what the user typed */
  $acct_error = $_SESSION['acct_error'] ?? null;
  $old = $_SESSION['acct_old'] ?? [];
  unset($_SESSION['acct_error'], $_SESSION['acct_old']);

  $values = array_merge([
    'account_name'     => '',
    'account_type'     => 'checking',
    'starting_balance' => '0.00',
  ], $existing, $old);

  /* the four types allowed by the ENUM in schema.sql */
  $types = [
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
        <h1><?= $editing ? 'Edit Account' : 'Add Account' ?></h1>
        <p>Add a bank account, credit card or cash wallet.</p>

        <?php if ($acct_error): ?>
          <div class="alert alert-danger" role="alert"><?= e($acct_error) ?></div>
        <?php endif; ?>

        <form action="<?= SRC_PATH ?>/account_submit.php" method="POST" style="max-width: 560px;">
          <?= csrf_field() ?><input type="hidden" name="account_id" value="<?= $account_id ?>">
          <div class="card">
            <div class="card-body p-3">
              <h5 class="card-title fw-normal"><i aria-hidden="true" class="bi bi-wallet2 me-2"></i>Account Details</h5>

              <div class="mb-3">
                <label for="account_name" class="form-label">Account Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="account_name" name="account_name"
                       maxlength="255" placeholder="e.g. Main Checking or Chase Visa"
                       value="<?= e($values['account_name']) ?>" required>
              </div>

              <div class="row g-3">
                <div class="col-sm-6">
                  <label for="account_type" class="form-label">Type <span class="text-danger">*</span></label>
                  <select class="form-select" id="account_type" name="account_type" required>
                    <?php foreach ($types as $value => $label): ?>
                      <option value="<?= e($value) ?>" <?= ($values['account_type'] === $value) ? 'selected' : '' ?>>
                        <?= e($label) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-sm-6">
                  <label for="starting_balance" class="form-label">Starting Balance</label>
                  <div class="input-group">
                    <span class="input-group-text">$</span>
                    <input type="number" class="form-control" id="starting_balance" name="starting_balance"
                           step="0.01" value="<?= e($values['starting_balance']) ?>">
                  </div>
                </div>
              </div>
              <div class="form-text mt-2">
                For a credit card, enter what you owe as a negative number (ex. -250.00).
              </div>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2 mt-4">
            <a href="<?= BASE_URL ?>/mockups/accounts.php" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary"><i aria-hidden="true" class="bi bi-check-lg me-1"></i><?= $editing ? 'Save changes' : 'Add Account' ?></button>
          </div>
        </form>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>

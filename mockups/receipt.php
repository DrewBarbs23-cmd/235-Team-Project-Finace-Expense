<?php
/**
 * Accounts Page
 *
 * @author    James Montgomery
 * @copyright 2026
 * @version   1.0
 */

  require_once dirname(__DIR__) . '/php/finance_page.php';


  /* accounts of users */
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

  $categories = [];
  $stmt = $db_connection->prepare(
    "SELECT category_id, category_name
    FROM Categories
    WHERE user_id IS NULL OR user_id = ?
    ORDER BY category_name");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();


  $receipt_success= $_SESSION['receipt_success'] ?? null;
  $receipt_error= $_SESSION['receipt_error'] ?? null;
  $old= $_SESSION['receipt_old'] ?? [];
  unset($_SESSION['receipt_success'], $_SESSION['receipt_error'], $_SESSION['receipt_old']);

  $account_labels = [
    'checking' => 'Checking',
    'savings'=> 'Savings',
    'credit' => 'Credit Card',
    'cash'=> 'Cash',
  ];
  
    /* merchants this user has used before - suggestions for the Merchant box */
  $merchants = [];
  $stmt = $db_connection->prepare(
    "SELECT DISTINCT t.description
    FROM Transactions t
    JOIN Accounts a ON a.account_id = t.account_id
    WHERE a.user_id = ? AND t.type_id = 2
    ORDER BY t.description");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $merchants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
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

    <?php $active_page = 'receipt'; ?>
    <div class="d-flex vh-100 m-0" style="margin-top: 56px;">
      <?php include_once TEMPLATE_PATH . "/sidebar.php"; ?>

      <!-- main -->
      <main id="main-content" tabindex="-1" role="main" class="flex-grow-1 p-4">
        <h1>Receipt</h1>
        <p>Add your receipt to add to transactions</p>


        <?php if ($receipt_success): ?>
          <div class="alert alert-success" role="alert"><?= e($receipt_success) ?></div>
        <?php endif; ?>
        <?php if ($receipt_error): ?>
          <div class="alert alert-danger" role="alert"><?= e($receipt_error) ?></div>
        <?php endif; ?>

        <?php if (empty($accounts)): ?>
          <div class="alert alert-warning" role="alert">
            You don't have any accounts yet. Add one on the
            <a href="<?= BASE_URL ?>/mockups/accounts.php">Accounts</a> page first.
          </div>
        <?php endif; ?>

        <form action="<?= SRC_PATH ?>/add_receipt_submit.php" method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <div class="row g-4">

            <div class="col-lg-6">
              <div class="card h-100">
                <div class="card-body p-3">
                  <h5 class="card-title fw-normal"><i aria-hidden="true" class="bi bi-shop me-2"></i>Details</h5>
                  <p class="card-text mb-3">Where and when you made the purchase</p>

                  <div class="mb-3">
                    <label for="merchant" class="form-label">Merchant <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="merchant" name="merchant"
                           list="merchant-list" placeholder="e.g. Walmart" maxlength="255"
                           value="<?= e($old['merchant'] ?? '') ?>" required>
                    <datalist id="merchant-list">
                      <?php foreach ($merchants as $m): ?>
                        <option value="<?= e($m['description']) ?>">
                      <?php endforeach; ?>
                    </datalist>
                  </div>

                  <div class="mb-3">
                    <label for="receipt_date" class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="receipt_date" name="receipt_date"
                           value="<?= e($old['receipt_date'] ?? date('Y-m-d')) ?>" required>
                  </div>

                  <div class="row g-3">
                    <div class="col-sm-6">
                      <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                      <select class="form-select" id="category_id" name="category_id" required>
                        <option value="">Select</option>
                        <?php foreach ($categories as $c): ?>
                          <option value="<?= e($c['category_id']) ?>"
                            <?= (($old['category_id'] ?? '') == $c['category_id']) ? 'selected' : '' ?>>
                            <?= e($c['category_name']) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="col-sm-6">
                      <label for="account_id" class="form-label">Paid From <span class="text-danger">*</span></label>
                      <select class="form-select" id="account_id" name="account_id" required>
                        <option value="">Select</option>
                        <?php foreach ($accounts as $type => $list): ?>
                          <optgroup label="<?= e($account_labels[$type] ?? $type) ?>">
                            <?php foreach ($list as $a): ?>
                              <option value="<?= e($a['account_id']) ?>"
                                <?= (($old['account_id'] ?? '') == $a['account_id']) ? 'selected' : '' ?>>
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
            </div>

            <div class="col-lg-6">
              <div class="card h-100">
                <div class="card-body p-3">
                  <h5 class="card-title fw-normal"><i aria-hidden="true" class="bi bi-cash-stack me-2"></i>Amount</h5>
                  <p class="card-text mb-3">Enter the total, or leave it blank to add up subtotal, tax and tip</p>

                  <div class="row g-3">
                    <div class="col-sm-6">
                      <label for="subtotal" class="form-label">Subtotal</label>
                      <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" class="form-control" id="subtotal" name="subtotal" step="0.01" min="0" placeholder="0.00"
                               value="<?= e($old['subtotal'] ?? '') ?>">
                      </div>
                    </div>
                    <div class="col-sm-6">
                      <label for="tax" class="form-label">Tax</label>
                      <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" class="form-control" id="tax" name="tax" step="0.01" min="0" placeholder="0.00"
                               value="<?= e($old['tax'] ?? '') ?>">
                      </div>
                    </div>
                    <div class="col-sm-6">
                      <label for="tip" class="form-label">Tip</label>
                      <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" class="form-control" id="tip" name="tip" step="0.01" min="0" placeholder="0.00"
                               value="<?= e($old['tip'] ?? '') ?>">
                      </div>
                    </div>
                    <div class="col-sm-6">
                      <label for="total" class="form-label fw-bold">Total</label>
                      <div class="input-group">
                        <span class="input-group-text">$</span>
                        <input type="number" class="form-control fw-bold text-danger" id="total" name="total" step="0.01" min="0.01" placeholder="0.00"
                               value="<?= e($old['total'] ?? '') ?>">
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div>

          <div class="mt-4"><label for="receipt_image" class="form-label">Receipt image (optional)</label>
            <input class="form-control" id="receipt_image" name="receipt_image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="receipt-image-help">
            <p id="receipt-image-help" class="form-text">PNG, JPEG or WebP, up to 5 MB and 12 million pixels. Only you can view the saved image.</p>
          </div>
          <div class="d-flex justify-content-end gap-2 mt-4">
            <button type="reset" class="btn btn-outline-secondary">Clear</button>
            <button type="submit" class="btn btn-primary"><i aria-hidden="true" class="bi bi-check-lg me-1"></i>Save Receipt</button>
          </div>
        </form>

        <section class="mt-5"><h2>Saved receipt images</h2>
        <?php $images = db_all($db_connection, 'SELECT r.receipt_id, t.description, t.transaction_date FROM Receipts r JOIN Transactions t ON t.transaction_id = r.transaction_id JOIN Accounts a ON a.account_id = t.account_id WHERE a.user_id = ? ORDER BY r.receipt_id DESC', 'i', $user_id); ?>
        <?php if (!$images): ?><p>No receipt images saved yet.</p><?php endif; ?>
        <ul class="list-group"><?php foreach ($images as $image): ?><li class="list-group-item d-flex flex-wrap align-items-center gap-3">
          <a href="<?= SRC_PATH ?>/receipt_image.php?id=<?= (int) $image['receipt_id'] ?>" target="_blank" rel="noopener"><?= h($image['description']) ?> — <?= h($image['transaction_date']) ?> (view image)</a>
          <form method="post" action="<?= SRC_PATH ?>/receipt_delete_submit.php" data-confirm="Remove this image? The expense will be kept.">
            <?= csrf_field() ?><input type="hidden" name="receipt_id" value="<?= (int) $image['receipt_id'] ?>"><button class="btn btn-outline-danger btn-sm" type="submit">Remove image</button>
          </form>
        </li><?php endforeach; ?></ul></section>
      </main>
    </div>

    <?php include_once TEMPLATE_PATH . "/footer.php"; ?>
  </body>
</html>
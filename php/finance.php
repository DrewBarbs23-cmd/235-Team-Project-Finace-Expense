<?php
/**
 * Finance helper functions
 *
 * Every query here takes the logged-in user's id and only returns that
 * user's data, so pages never need to write their own WHERE user_id checks.
 *
 * Include after php/session.php (which gives you $db_connection and $user_id):
 *   include_once (ROOT_SRC_PATH . '/finance.php');
 */

require_once __DIR__ . '/security.php';

//======================================================================
// SMALL HELPERS
//======================================================================

/* Escape text before printing it into HTML */
function h($value) {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/* 1234.5 -> "$1,234.50", -20 -> "-$20.00" */
function money($amount) {
  $amount = (float) $amount;
  return ($amount < 0 ? '-' : '') . '$' . number_format(abs($amount), 2);
}

/* "2026-10" -> "October 2026" */
function month_label($ym) {
  return date('F Y', strtotime($ym . '-01'));
}

/* Run a prepared SELECT and return every row as an associative array */
function db_all($db, $sql, $types = '', ...$params) {
  $stmt = $db->prepare($sql);
  if ($types !== '') {
    $stmt->bind_param($types, ...$params);
  }
  $stmt->execute();
  $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
  $stmt->close();
  return $rows;
}

/* Same as db_all but only the first row (or null) */
function db_one($db, $sql, $types = '', ...$params) {
  $rows = db_all($db, $sql, $types, ...$params);
  return $rows[0] ?? null;
}

/* Send the user back to a page with a message shown by php/error_rprt.php */
function redirect_with($url, $type, $text) {
  $_SESSION[$type] = $text; // 'success', 'error' or 'message'
  header("location: " . $url);
  exit();
}

//======================================================================
// CSRF PROTECTION (stops other sites from submitting our forms)
//======================================================================

//======================================================================
// MONTH SELECTION (?month=2026-10 or ?month=all)
//======================================================================

/* Months that have transactions for this user, newest first, plus the current month */
function available_months($db, $user_id) {
  $rows = db_all($db,
    "SELECT DISTINCT DATE_FORMAT(t.transaction_date, '%Y-%m') AS ym
     FROM Transactions t
     JOIN Accounts a ON a.account_id = t.account_id
     WHERE a.user_id = ?
     ORDER BY ym DESC", "i", $user_id);
  $months = array_column($rows, 'ym');
  if (!in_array(date('Y-m'), $months)) {
    array_unshift($months, date('Y-m'));
  }
  return $months;
}

/**
 * Read ?month= from the URL. Falls back to the newest month that has
 * transactions (so the seed data shows up), or 'all' when $allow_all is true.
 */
function selected_month($db, $user_id, $allow_all = false) {
  $month = $_GET['month'] ?? '';
  if ($allow_all && $month === 'all') {
    return 'all';
  }
  if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
    return $month;
  }
  if ($allow_all) {
    return 'all';
  }
  $latest = db_one($db,
    "SELECT DATE_FORMAT(MAX(t.transaction_date), '%Y-%m') AS ym
     FROM Transactions t
     JOIN Accounts a ON a.account_id = t.account_id
     WHERE a.user_id = ?", "i", $user_id);
  return $latest['ym'] ?? date('Y-m');
}

/* First and last day of a "YYYY-MM" month */
function month_range($ym) {
  $start = $ym . '-01';
  return [$start, date('Y-m-t', strtotime($start))];
}

//======================================================================
// READ QUERIES
//======================================================================

/* Name, email, phone and address for the settings page */
function get_profile($db, $user_id) {
  return db_one($db,
    "SELECT c.contact_id, c.first_name, c.last_name, c.email, c.phone,
            c.street_1, c.street_2, c.city, c.state_code, c.post_code,
            cr.username, r.role_type, u.creation_date
     FROM Users u
     JOIN Contacts c ON c.contact_id = u.contact_id
     JOIN Credentials cr ON cr.user_id = u.user_id
     JOIN Roles r ON r.role_id = u.role_id
     WHERE u.user_id = ?", "i", $user_id);
}

//======================================================================
// OWNERSHIP CHECKS (use before every insert / update / delete)
//======================================================================

function user_owns_account($db, $user_id, $account_id) {
  return db_one($db,
    "SELECT 1 AS ok FROM Accounts WHERE account_id = ? AND user_id = ?",
    "ii", $account_id, $user_id) !== null;
}

function user_can_use_category($db, $user_id, $category_id) {
  return db_one($db,
    "SELECT 1 AS ok FROM Categories
     WHERE category_id = ? AND (user_id IS NULL OR user_id = ?)",
    "ii", $category_id, $user_id) !== null;
}

function user_owns_transaction($db, $user_id, $transaction_id) {
  return db_one($db,
    "SELECT 1 AS ok FROM Transactions t
     JOIN Accounts a ON a.account_id = t.account_id
     WHERE t.transaction_id = ? AND a.user_id = ?",
    "ii", $transaction_id, $user_id) !== null;
}

/* Icon and label for each account type */
function account_type_info($type) {
  $types = [
    'checking' => ['bi-bank',        'Checking'],
    'savings'  => ['bi-piggy-bank',  'Savings'],
    'credit'   => ['bi-credit-card', 'Credit Card'],
    'cash'     => ['bi-cash-coin',   'Cash'],
  ];
  return $types[$type] ?? ['bi-wallet2', ucfirst($type)];
}

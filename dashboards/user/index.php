<?php
/**
 * User Index Page
 *
 * @author    Joshua Connor <connorj4@southernct.edu>
 * @author    James Montgomery
 * @copyright 2026
 * @version   2.0
 *
 * Logs the user in (session.php sets their name and role for the header),
 * checks they are a user, then sends them to the finance dashboard.
 */

  /* note the 3 after __FILE__, because it's 3 directories deep */
  include_once (realpath(dirname(__FILE__, 3).'/php/session.php'));

  /* Check Role */
  include_once (ROOT_SRC_PATH .'/check_user.php');

  header("location: " . BASE_URL . "/mockups/dashboard.php");
  exit();

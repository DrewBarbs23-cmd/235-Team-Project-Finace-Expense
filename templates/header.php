<?php
/**
 * Header Include File
 *
 * @author    Joshua Connor <connorj4@southernct.edu>
 * @copyright 2026 
 * @date      2026-02-24
 * @version   1.0
 */
// 
require_once dirname(__DIR__) . '/php/security.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Only include session if not already started
    include_once (realpath(dirname(__FILE__, 2).'/php/path.php'));
    // Include session file
    include_once (ROOT_PATH . '/php/security.php');
}
?>
<a href="#main-content" class="skip-link">Skip to main content</a>
<header>
<?php
// navigation bar
?>
<nav class="navbar navbar-expand-lg" data-bs-theme="dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?php echo BASE_URL; ?>/">   
    <img src="<?php echo ASSET_URL; ?>/img/SimpleFinanceLogo.png" alt="Simple Finance" height="30" class="me-2">Simple Finance</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarText" aria-controls="navbarText" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarText">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php
          /* Show Home link only when user is NOT logged in */
          if (!isset($_SESSION['user_name'])) {
            echo '<li class="nav-item">';
            echo '<a class="nav-link active" aria-current="page" href="' . BASE_URL . '/">Home</a>';
            echo '</li>';
          }
        ?>
        <?php
          /* User Information */
          if (isset($_SESSION['user_name']) && $_SESSION['user_role'] == 1) { // Only display when user is logged in
            echo '<li class="nav-item"><a class="nav-link" href="' . BASE_URL . '/dashboards/admin/">Admin Dashboard</a></li>';
          }
        ?>
        <?php
          /* User Information */
          if (isset($_SESSION['user_name']) && $_SESSION['user_role'] == 2) { // Only display when user is logged in
            echo '<li class="nav-item"><a class="nav-link" href="' . BASE_URL . '/dashboards/user/">User Dashboard</a></li>';
          }
        ?>
        <?php
          /* User Information */
          if (isset($_SESSION['user_name']) && $_SESSION['user_role'] == 3) { // Only display when user is logged in
            echo '<li class="nav-item"><a class="nav-link" href="' . BASE_URL . '/dashboards/guest/">Guest Dashboard</a></li>';
          }
        ?>
      </ul>
      <div class="d-flex flex-wrap gap-2 align-items-center me-3 my-2 my-lg-0" aria-label="Display preferences" role="group">
        <button id="theme-toggle" type="button" class="btn btn-outline-light btn-sm" aria-pressed="false">Switch to dark mode</button>
        <button id="text-size-toggle" type="button" class="btn btn-outline-light btn-sm" aria-pressed="false">Use larger text</button>
      </div>
      <span class="navbar-text">
        <?php
            /* User Information */
            if (isset($_SESSION['user_first']) && isset($_SESSION['user_type'])) {
                echo 'Welcome ' . htmlspecialchars($_SESSION['user_first'], ENT_QUOTES, 'UTF-8') . ' (' . htmlspecialchars($_SESSION['user_type'], ENT_QUOTES, 'UTF-8') . ')' ;
                echo '<form method="post" action="' . SRC_PATH . '/logout.php" class="d-inline ms-2">' . csrf_field() . '<button class="btn btn-outline-light btn-sm" type="submit">Logout</button></form>';
            } else {
                echo 'Not Logged In';
            }
            ?>
      </span>
    </div>
  </div>
</nav>
</header>
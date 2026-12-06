<?php
/**
 * Guest Index Page
 *
 * @author    Joshua Connor <connorj4@southernct.edu>
 * @copyright 2026 
 * @date      2026-02-24
 * @version   1.0
 */
  /* Quick Paths */
  /* note the 2 after __FILE__, because it's 3 directories deep */
  include_once (realpath(dirname(__FILE__, 3).'/php/session.php'));
  /* Check Role */
  include_once (ROOT_SRC_PATH .'/check_guest.php');

  /* Page Name */
  $page_name = "guest";

?>
<!doctype html>
<html lang="en">
  <head>
  <?php include_once (TEMPLATE_PATH . '/head.php'); ?>
  </head>
  <body class="<?php echo $page_name; ?>">
  

  <?php include_once (TEMPLATE_PATH . '/header.php'); ?>
    <main id="main-content" tabindex="-1" role="main" class="container">

    <div class="container text-center">
  <div class="row align-items-center">
    
    <div class="col">
      <h1>Welcome Guest <?php echo htmlspecialchars($_SESSION['user_first'], ENT_QUOTES, 'UTF-8'); ?></h1>
    </div>
    
  </div>
</div>  
       
    </main>
    <?php include_once (TEMPLATE_PATH . '/footer.php'); ?>
  </body>
</html>

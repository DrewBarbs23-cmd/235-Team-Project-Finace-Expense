<?php
//======================================================================
// DATABASE CONNECTION
//======================================================================

$directory = rtrim(getenv('SF_BASE_PATH') === false ? '/SimpleFinance' : getenv('SF_BASE_PATH'), '/');

/* Define base url path */
DEFINE("BASE_URL", $directory);
DEFINE("ROOT_PATH", dirname(__DIR__));
DEFINE("ROOT_SRC_PATH", ROOT_PATH . "/php");
DEFINE("TEMPLATE_PATH", ROOT_PATH . "/templates");
DEFINE("ASSET_URL", $directory . "/assets");
DEFINE("SRC_PATH", $directory . "/php");
?>

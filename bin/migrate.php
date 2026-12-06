<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(); }
require_once dirname(__DIR__) . '/php/config.php';
$sql = file_get_contents(dirname(__DIR__) . '/src/db/migrations/20261206_complete_features.sql');
$db_connection->multi_query($sql);
do { if ($result = $db_connection->store_result()) $result->free(); } while ($db_connection->more_results() && $db_connection->next_result());
echo "Feature migration complete. Existing records were preserved.\n";

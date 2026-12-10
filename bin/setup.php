<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit(); }
// start.php refuses an existing database unless --reset was explicitly passed.
require dirname(__DIR__) . '/php/start.php';
require dirname(__DIR__) . '/php/config.php';
$files = ['schema.sql'];
if (in_array('--demo', $argv, true)) $files[] = 'seeds.sql';
foreach ($files as $file) {
    $sql = file_get_contents(dirname(__DIR__) . '/src/db/' . $file);
    $sql = preg_replace('/^USE login_db;\s*$/m', '', $sql);
    $db_connection->multi_query($sql);
    do { if ($result = $db_connection->store_result()) $result->free(); } while ($db_connection->more_results() && $db_connection->next_result());
    echo "Imported $file.\n";
}
require __DIR__ . '/migrate.php';

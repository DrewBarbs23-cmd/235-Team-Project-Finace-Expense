<?php
require_once __DIR__ . '/path.php';
function private_storage(string $folder): string {
    $profile = getenv('LOCALAPPDATA') ?: getenv('HOME') ?: sys_get_temp_dir();
    $root = getenv('SF_STORAGE_DIR') ?: $profile . DIRECTORY_SEPARATOR . '.simplefinance-' . substr(hash('sha256', ROOT_PATH), 0, 12);
    $path = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) throw new RuntimeException('Private storage is unavailable.');
    return $path;
}

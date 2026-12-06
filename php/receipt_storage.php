<?php
require_once __DIR__ . '/private_storage.php';
function receipt_file(string $name): string {
    if (!preg_match('/^[a-f0-9]{32}\.png$/D', $name)) throw new InvalidArgumentException('Invalid receipt image.');
    return private_storage('receipts') . DIRECTORY_SEPARATOR . $name;
}
function store_receipt_image(array $upload): ?string {
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($upload['error'] ?? -1) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) {
        throw new InvalidArgumentException('The image could not be uploaded. Choose an image up to 5 MB.');
    }
    $size = filesize($upload['tmp_name']);
    if ($size === false || $size > 5 * 1024 * 1024 || $size === 0) throw new InvalidArgumentException('Choose an image up to 5 MB.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) throw new InvalidArgumentException('Choose a PNG, JPEG, or WebP image.');
    $info = @getimagesize($upload['tmp_name']);
    if (!$info || $info[0] * $info[1] > 12000000) throw new InvalidArgumentException('Choose a valid image with no more than 12 million pixels.');
    $image = @imagecreatefromstring(file_get_contents($upload['tmp_name']));
    if (!$image) throw new InvalidArgumentException('The image could not be read.');
    $name = bin2hex(random_bytes(16)) . '.png';
    // Re-encode pixels so executable content and original metadata are discarded.
    try {
        if (!imagepng($image, receipt_file($name))) throw new RuntimeException('The receipt image could not be saved.');
        chmod(receipt_file($name), 0600);
    } finally { imagedestroy($image); }
    return $name;
}
function remove_receipt_file(string $name): void {
    try { $file = receipt_file($name); if (is_file($file) && !unlink($file)) error_log('Receipt file cleanup failed.'); }
    catch (InvalidArgumentException $error) { error_log('Receipt file cleanup: invalid stored name.'); }
}

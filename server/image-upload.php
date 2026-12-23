<?php
// Root-owned shared validator. This module is outside every public webroot.
function foildata_store_image($upload, $targetDir, $allowWebP = true) {
    if (!is_array($upload) || ($upload['error'] ?? null) !== UPLOAD_ERR_OK || !isset($upload['tmp_name']) || !is_string($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
        throw new RuntimeException('No file was uploaded or there was an upload error.');
    }
    if (!isset($upload['size']) || !is_int($upload['size']) || $upload['size'] < 1 || $upload['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Please upload an image smaller than 5 MB.');
    }
    $image = @getimagesize($upload['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
    if ($allowWebP) $allowed['image/webp'] = 'webp';
    $mime = class_exists('finfo') ? (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']) : false;
    if (!$image || !isset($allowed[$mime]) || ($image['mime'] ?? '') !== $mime || $image[0] < 1 || $image[1] < 1 || $image[0] > 12000 || $image[1] > 12000 || $image[0] * $image[1] > 40000000) {
        throw new RuntimeException('Please upload a valid JPG, PNG, GIF or WebP image.');
    }
    if (!is_dir($targetDir)) throw new RuntimeException('The image directory is unavailable.');
    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $target = rtrim($targetDir, '/') . '/' . $filename;
    if (file_exists($target) || !move_uploaded_file($upload['tmp_name'], $target)) {
        throw new RuntimeException('Sorry, there was an error uploading your file.');
    }
    chmod($target, 0644);
    return $filename;
}

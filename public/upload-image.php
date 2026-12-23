<?php
// Public community image upload: never overwrite another upload or expose PHP errors.
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$response = ['success' => false, 'message' => '', 'filename' => ''];
$upload = $_FILES['imageFile'] ?? null;

if (!is_array($upload) || ($upload['error'] ?? null) !== UPLOAD_ERR_OK || !isset($upload['tmp_name']) || !is_string($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
    $response['message'] = 'No file was uploaded or there was an upload error.';
} elseif (!isset($upload['size']) || !is_int($upload['size']) || $upload['size'] < 1 || $upload['size'] > 5 * 1024 * 1024) {
    $response['message'] = 'Please upload an image smaller than 5 MB.';
} else {
    $image = @getimagesize($upload['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
    $mime = class_exists('finfo') ? (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']) : false;
    if (!$image || !isset($allowed[$mime]) || ($image['mime'] ?? '') !== $mime || $image[0] < 1 || $image[1] < 1 || $image[0] > 12000 || $image[1] > 12000 || $image[0] * $image[1] > 40000000) {
        $response['message'] = 'Sorry, only valid JPG, JPEG, PNG & GIF images are allowed.';
    } else {
        $targetDir = __DIR__ . '/images/parawings/';
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
            $response['message'] = 'Sorry, there was an error uploading your file.';
        } else {
            $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            $target = $targetDir . $filename;
            if (!file_exists($target) && move_uploaded_file($upload['tmp_name'], $target)) {
                chmod($target, 0644);
                $response = ['success' => true, 'message' => 'The image has been uploaded.', 'filename' => $filename];
            } else {
                $response['message'] = 'Sorry, there was an error uploading your file.';
            }
        }
    }
}
echo json_encode($response);

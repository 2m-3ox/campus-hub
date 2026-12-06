<?php
/**
 * Safe image upload helper.
 * Checks the real file type (not just the name), limits the size to 3 MB,
 * gives the file a random name and stores it in assets/uploads/.
 * Returns ['path' => 'assets/uploads/...'] on success, ['path' => ''] when no
 * file was sent, or ['error' => 'message'] when the file is rejected.
 */
function save_image_upload(string $field, string $prefix): array
{
    if (empty($_FILES[$field]['name']) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['path' => ''];
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['error' => 'The image could not be uploaded. Please try again.'];
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        return ['error' => 'The image is too large. The maximum size is 3 MB.'];
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $info  = @getimagesize($file['tmp_name']);
    $mime  = $info['mime'] ?? '';
    if (!isset($types[$mime])) {
        return ['error' => 'Only JPG, PNG, GIF or WEBP images are allowed.'];
    }
    $dir = __DIR__ . '/../assets/uploads';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return ['error' => 'The image could not be saved. Please try again.'];
    }
    return ['path' => 'assets/uploads/' . $name];
}

<?php
const NEXT_STATUS = [
    'Assigned'         => ['Out for Delivery'],
    'Out for Delivery' => ['Delivered', 'Failed'],
];

function save_proof_photo(array $file): string
{
    // Check 1: Verify that the upload completed without errors
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('upload error');
    }

    // Check 2: Confirm that the file was received through an HTTP upload.
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('not an uploaded file');
    }

    // Check 3: Reject empty files and files larger than 2 MB
    if ($file['size'] === 0 || $file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('bad size');
    }

    // Check 4: Ensure that the content can be read as an image
    if (getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('not an image');
    }

    // Check 5: Detect the type from the file content and allow JPEG or PNG only
    $type    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (!isset($allowed[$type])) {
        throw new RuntimeException('type not allowed');
    }

    // Rename: Generate a random file name. The user's original name is never used
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$type];

    // Store the file in the upload directory, outside the public web folder
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('move failed');
    }

    return $name;
}
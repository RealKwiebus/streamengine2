<?php
require_once(__DIR__ . '/media_helpers.php');

function uploadError($message) {
    http_response_code(400);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Upload failed - StreamEngine</title><link rel="stylesheet" href="styles.css"></head><body><main class="app-shell"><div class="empty-player"><h1>Upload failed</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><a class="secondary-button" href="admin.php">Return to add movie</a></div></main></body></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    uploadError('Please submit the upload form.');
}

if (!isset($_FILES['fileToUpload']) || $_FILES['fileToUpload']['error'] !== UPLOAD_ERR_OK) {
    uploadError('No file was uploaded, or the file is too large.');
}

if ($_FILES['fileToUpload']['size'] > 100 * 1024 * 1024) {
    uploadError('The selected file exceeds 100 MB.');
}

$filename = basename($_FILES['fileToUpload']['name']);
if (!isValidMediaFilename($filename)) {
    uploadError('Choose a supported media file.');
}

$mediaDirectory = __DIR__ . '/media';
$destination = $mediaDirectory . DIRECTORY_SEPARATOR . $filename;

if (file_exists($destination)) {
    uploadError('A file with that name already exists.');
}

if (!move_uploaded_file($_FILES['fileToUpload']['tmp_name'], $destination)) {
    uploadError('The file could not be saved to the media library.');
}

header('Location: admin.php', true, 303);
exit;
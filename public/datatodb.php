<?php
require_once(dirname(__DIR__) . '/JsonCRUD.php');
require_once(__DIR__ . '/media_helpers.php');

function showError($message) {
    http_response_code(400);
    echo '<!DOCTYPE html><html lang="en"><meta charset="UTF-8"><title>Could not add movie</title><body>';
    echo '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><a href="admin.php">Go back</a></p></body></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    showError('Please submit the Add Movie form.');
}

$name = trim($_POST['name'] ?? '');
$imdbId = trim($_POST['imdb_id'] ?? '');
$year = trim($_POST['year'] ?? '');
$selectedMediaFile = trim($_POST['media_file'] ?? '');

if ($name === '' || preg_match('/^tt\d{7,8}$/', $imdbId) !== 1 || $year === '') {
    showError('Movie name, a valid IMDb ID, and year are required.');
}

$movie = [
    'name' => $name,
    'imdb_id' => $imdbId,
    'year' => $year
];

if ($selectedMediaFile !== '') {
    $separatorPosition = strrpos($selectedMediaFile, '/');
    $mediaFilename = $separatorPosition === false
        ? $selectedMediaFile
        : substr($selectedMediaFile, $separatorPosition + 1);
    $mediaLocation = $separatorPosition === false
        ? ''
        : substr($selectedMediaFile, 0, $separatorPosition);

    if (
        !isValidMediaFilename($mediaFilename)
        || !isValidMediaLocation($mediaLocation)
        || resolveMediaPath($mediaFilename, $mediaLocation, __DIR__ . '/media') === null
    ) {
        showError('Choose an existing supported media file from public/media/.');
    }

    $movie['media_filename'] = $mediaFilename;
    $movie['media_location'] = $mediaLocation;
}

$dataManager = new JsonCRUD(__DIR__ . '/db/movies.json');
$dataManager->create($movie);
header('Location: admin.php', true, 303);
exit;
?>
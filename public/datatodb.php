<?php
require_once(dirname(__DIR__) . '/JsonCRUD.php');
require_once(__DIR__ . '/media_helpers.php');

function showError($message) {
    http_response_code(400);
    echo '<!DOCTYPE html>
            <html lang="en">
            <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Could not add movie - StreamEngine</title>
            <link rel="stylesheet" href="styles.css">
            </head>
            <body>
            <main class="app-shell">
            <div class="empty-player">
            <h1>Could not add movie</h1>
            <p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>
            <a class="secondary-button" href="admin.php">Return to add movie</a>
            </div>
            </main>
            </body>
            </html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    showError('Please submit the Add Movie form.');
}

$name = trim($_POST['name'] ?? '');
$imdbId = trim($_POST['imdb_id'] ?? '');
$year = trim($_POST['year'] ?? '');
$selectedMediaFile = trim($_POST['media_file'] ?? '');
$selectedSubtitleLocation = trim($_POST['subtitle_location'] ?? '');

if ($name === '') {
    showError('A movie name is required.');
}

if ($imdbId !== '' && preg_match('/^tt\d{7,8}$/', $imdbId) !== 1) {
    showError('Enter a valid IMDb ID, such as tt1234567, or leave it empty.');
}

if ($year === '') {
    $year = ' ';
}

$movie = [
    'name' => $name,
    'year' => $year
];

if ($imdbId !== '') {
    $movie['imdb_id'] = $imdbId;
}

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

if ($selectedSubtitleLocation !== '') {
    $baseLocation = $movie['media_location'] ?? '';
    $resolved = resolveSubtitleDirectory($selectedSubtitleLocation, __DIR__ . '/media', $baseLocation);
    if ($resolved === null) {
        showError('Choose an existing subtitle folder inside public/media/.');
    }

    $mediaRoot = realpath(__DIR__ . '/media');
    $relative = substr($resolved, strlen($mediaRoot) + 1);
    $movie['subtitle_location'] = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
}

$dataManager = new JsonCRUD(__DIR__ . '/db/movies.json');
$dataManager->create($movie);
header('Location: admin.php', true, 303);
exit;
?>
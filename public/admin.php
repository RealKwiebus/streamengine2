<?php
require_once(__DIR__ . '/media_helpers.php');
$mediaFiles = listMediaFiles(__DIR__ . '/media');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add movie</title>
</head>
<body>
    <h2>Add Movie</h2>
    <form action="datatodb.php" method="POST">
        <label for="name">Movie Name:</label><br>
        <input type="text" id="name" name="name" placeholder="Enter movie name" required><br><br>

        <label for="imdb_id">IMDB ID:</label><br>
        <input type="text" id="imdb_id" name="imdb_id" placeholder="tt0000000" required><br><br>

        <label for="year">Year:</label><br>
        <input type="text" id="year" name="year" placeholder="Insert Year" required><br><br>

        <label for="media_file">Choose a media file (optional):</label><br>
        <select id="media_file" name="media_file">
            <option value="">Use IMDb ID as the file name</option>
            <?php foreach ($mediaFiles as $mediaFile): ?>
                <option value="<?php echo htmlspecialchars($mediaFile, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($mediaFile, ENT_QUOTES, 'UTF-8'); ?></option>
            <?php endforeach; ?>
        </select><br>
        <small>Choose a file from public/media/ or one of its subfolders. Add files there to make them appear here.</small><br><br>

        <button type="submit">Add Movie</button>
    </form>
</body>
</html>
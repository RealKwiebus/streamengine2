<?php require_once(dirname(__DIR__) . "/JsonCRUD.php"); ?>
<?php $dataManager = new JsonCRUD(__DIR__ . '/db/movies.json'); ?>
<?php $json = $dataManager->read(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Media Player</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <h1>Media Player</h1>
    <form action="watch.php" method="GET">
        <label for="imdb_id">Select movie to watch:</label><br>
        <?php foreach ($json as $index => $movie): ?>
            <?php if (!isset($movie['name'], $movie['imdb_id'])) continue; ?>
            <input type="radio" id="movie-<?php echo $index; ?>" name="imdb_id" value="<?php echo htmlspecialchars($movie['imdb_id'], ENT_QUOTES, 'UTF-8'); ?>">
            <label for="movie-<?php echo $index; ?>"><?php echo htmlspecialchars($movie['name'], ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($movie['year'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)</label><br>
        <?php endforeach; ?>
        <button type="submit" style="margin-top: 10px; background-color: #70747d; color: white; padding: 10px 20px; border: none; cursor: pointer;">Submit</button>
    </form>
</body>
</html>
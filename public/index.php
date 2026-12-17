<?php require_once(dirname(__DIR__) . "/JsonCRUD.php"); ?>
<?php $dataManager = new JsonCRUD(__DIR__ . '/db/movies.json'); ?>
<?php $json = $dataManager->read(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StreamEngine</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <main class="app-shell">
        <header class="app-header">
            <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"></span>StreamEngine</a>
            <nav class="app-nav" aria-label="Primary navigation">
                <a class="nav-primary" href="index.php" style="width:72px;height:24px;text-align:center;">Library</a>
                <a class="nav-primary" href="youtube.php"><img src="/requirements/YouTube-icon.svg" role="img" alt="YouTube" style="width:19px;height:19px;"></a>
                <a class="nav-primary" href="admin.php" style="width:96px;height:24px;">Add movie</a>
            </nav>
        </header>

        <section aria-labelledby="library-title">
            <div class="page-header">
                <h1 id="library-title">Movie library</h1>
                <?php
                $movieCount = 0;
                foreach ($json as $movie) {
                    if (isset($movie['name'], $movie['id'])) $movieCount++;
                }
                ?>
                <span class="page-meta"><?php echo $movieCount; ?> <?php echo $movieCount === 1 ? 'title' : 'titles'; ?></span>
            </div>

            <form class="selection-form" action="watch.php" method="GET">
                <div class="movie-grid">
                    <?php foreach ($json as $index => $movie): ?>
                        <?php if (!isset($movie['name'], $movie['id'])) continue; ?>
                        <article class="movie-card">
                            <input class="radio-input" type="radio" id="movie-<?php echo $index; ?>" name="movie_id" value="<?php echo htmlspecialchars($movie['id'], ENT_QUOTES, 'UTF-8'); ?>" required>
                            <label for="movie-<?php echo $index; ?>">
                                <span class="movie-name"><?php echo htmlspecialchars($movie['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                <span class="movie-year"><?php echo htmlspecialchars($movie['year'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'); ?></span>
                            </label>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?php if ($movieCount === 0): ?>
                    <p class="empty">The library is empty. Add a movie to begin.</p>
                <?php endif; ?>
                <button class="primary-button" type="submit">Watch selected movie</button>
            </form>
        </section>
    </main>
</body>
</html>
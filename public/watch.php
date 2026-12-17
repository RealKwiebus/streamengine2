<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Now playing - StreamEngine</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body class="player-page">
    <?php
    require_once(dirname(__DIR__) . '/JsonCRUD.php');
    require_once(__DIR__ . '/media_helpers.php');

    $movieId = trim($_POST['movie_id'] ?? $_GET['movie_id'] ?? '');

    $movie = null;
    $dataManager = new JsonCRUD(__DIR__ . '/db/movies.json');
    foreach ($dataManager->read() as $item) {
        if (!isset($item['name'], $item['id'])) {
            continue;
        }

        if ($movieId !== '' && ($item['id'] ?? '') === $movieId) {
            $movie = $item;
            break;
        }
    }

    $mediaTypes = [
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'ogv' => 'video/ogg',
        'ogg' => 'audio/ogg',
        'mkv' => 'video/x-matroska',
        'mov' => 'video/quicktime',
        'm4v' => 'video/x-m4v',
        'avi' => 'video/x-msvideo',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'flac' => 'audio/flac'
    ];

    $mediaFile = null;
    $mediaExtension = null;
    $mediaRelativePath = null;

    if (!empty($movie['media_filename'])) {
        $mediaFile = resolveMediaPath(
            $movie['media_filename'],
            $movie['media_location'] ?? '',
            __DIR__ . '/media'
        );
        if ($mediaFile !== null) {
            $mediaExtension = strtolower(pathinfo($mediaFile, PATHINFO_EXTENSION));
            $mediaRelativePath = ($movie['media_location'] ?? '') === ''
                ? $movie['media_filename']
                : $movie['media_location'] . '/' . $movie['media_filename'];
        }
    } else if ($movie !== null && !empty($movie['media_filename'])) {
        $mediaFile = resolveMediaPath(
            $movie['media_filename'],
            $movie['media_location'] ?? '',
            __DIR__ . '/media'
        );
        if ($mediaFile !== null) {
            $mediaExtension = strtolower(pathinfo($mediaFile, PATHINFO_EXTENSION));
            $mediaRelativePath = ($movie['media_location'] ?? '') === ''
                ? $movie['media_filename']
                : $movie['media_location'] . '/' . $movie['media_filename'];
        }
    } else if ($movie !== null) {
        $fallback = findMediaFileByMovieName(
            $movie['name'],
            __DIR__ . '/media',
            array_keys($mediaTypes)
        );

        if ($fallback === null && !empty($movie['imdb_id'])) {
            $fallback = findMediaFileByImdbId(
                $movie['imdb_id'],
                __DIR__ . '/media',
                array_keys($mediaTypes)
            );
        }

        if ($fallback !== null) {
            $mediaFile = $fallback['path'];
            $mediaExtension = $fallback['extension'];
            $mediaRelativePath = $fallback['relative'];
        }
    }

    $mediaUrl = null;
    if ($mediaFile !== null && $mediaRelativePath !== null) {
        $mediaUrl = 'media/' . implode('/', array_map('rawurlencode', explode('/', $mediaRelativePath)));
    }

    $subtitles = $mediaRelativePath !== null
        ? findSubtitleFiles(
            $mediaRelativePath,
            $movie['name'] ?? '',
            __DIR__ . '/media',
            $movie['subtitle_location'] ?? ''
        )
        : [];

    $defaultSubtitleIndex = 0;
    foreach ($subtitles as $subtitleIndex => $subtitle) {
        if ($subtitle['code'] === 'en') {
            $defaultSubtitleIndex = $subtitleIndex;
            break;
        }
    }
    ?>

    <main class="app-shell">
        <header class="app-header">
            <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true"></span>StreamEngine</a>
            <nav class="app-nav" aria-label="Primary navigation">
                <a class="nav-primary" href="index.php" style="width:72px;height:24px;text-align:center;">Library</a>
                <a class="nav-primary" href="youtube.php"><img src="/requirements/YouTube-icon.svg" role="img" alt="YouTube" style="width:19px;height:19px;"></a>
                <a class="nav-primary" href="admin.php" style="width:96px;height:24px;">Add movie</a>
            </nav>
        </header>

        <section class="player-stage" aria-label="Media player">
            <?php if ($mediaFile): ?>
                <?php $isAudio = str_starts_with($mediaTypes[$mediaExtension], 'audio/'); ?>
                <div class="player-heading">
                    <div>
                        <h1><?php echo htmlspecialchars($movie['name'] ?? 'Now playing', ENT_QUOTES, 'UTF-8'); ?></h1>
                        <p><?php echo htmlspecialchars($movie['year'] ?? 'Unknown', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>

                <div class="player-frame">
                    <?php if ($isAudio): ?>
                        <audio id="media-player" controls>
                            <source src="<?php echo htmlspecialchars($mediaUrl, ENT_QUOTES, 'UTF-8'); ?>" type="<?php echo $mediaTypes[$mediaExtension]; ?>">
                            Your browser does not support audio playback.
                        </audio>
                    <?php else: ?>
                        <video id="media-player" controls playsinline>
                            <source src="<?php echo htmlspecialchars($mediaUrl, ENT_QUOTES, 'UTF-8'); ?>" type="<?php echo $mediaTypes[$mediaExtension]; ?>">
                            <?php foreach ($subtitles as $subtitleIndex => $subtitle): ?>
                                <track
                                    kind="subtitles"
                                    src="subtitle.php?file=<?php echo rawurlencode($subtitle['relative']); ?>"
                                    srclang="<?php echo htmlspecialchars($subtitle['code'], ENT_QUOTES, 'UTF-8'); ?>"
                                    label="<?php echo htmlspecialchars($subtitle['label'], ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo $subtitleIndex === $defaultSubtitleIndex ? 'default' : ''; ?>
                                >
                            <?php endforeach; ?>
                            Your browser does not support <?php echo htmlspecialchars($mediaExtension); ?> video playback.
                        </video>
                    <?php endif; ?>
                </div>

                <div class="player-actions">
                    <a href="index.php" id="return-button" class="secondary-button">Return to library</a>
                    <?php if (!$isAudio): ?>
                        <button id="fullscreen-button" type="button">Enter full screen</button>
                    <?php endif; ?>
                </div>

                <?php if (!$isAudio): ?>
                    <script>
                        const media = document.getElementById('media-player');
                        const fullscreenButton = document.getElementById('fullscreen-button');

                        function isFullscreen() {
                            return Boolean(document.fullscreenElement || document.webkitFullscreenElement);
                        }

                        function updateFullscreenButton() {
                            fullscreenButton.textContent = isFullscreen()
                                ? 'Exit full screen'
                                : 'Enter full screen';
                        }

                        fullscreenButton.addEventListener('click', async () => {
                            try {
                                if (isFullscreen()) {
                                    if (document.exitFullscreen) {
                                        await document.exitFullscreen();
                                    } else if (document.webkitExitFullscreen) {
                                        document.webkitExitFullscreen();
                                    }
                                } else if (media.requestFullscreen) {
                                    await media.requestFullscreen();
                                } else if (media.webkitRequestFullscreen) {
                                    media.webkitRequestFullscreen();
                                } else if (media.webkitEnterFullscreen) {
                                    media.webkitEnterFullscreen();
                                } else {
                                    alert('Full screen is not supported by this browser.');
                                    console.warn('Browser does not support full screen.');
                                }
                            } catch (error) {
                                alert('Could not change full-screen mode.');
                                console.error(error);
                            }

                            updateFullscreenButton();
                        });

                        document.addEventListener('fullscreenchange', updateFullscreenButton);
                        document.addEventListener('webkitfullscreenchange', updateFullscreenButton);
                        updateFullscreenButton();
                    </script>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-player">
                    <h1>Media not found</h1>
                    <p>No supported media file was found for <strong><?php echo htmlspecialchars($movie['name'] ?? 'this title', ENT_QUOTES, 'UTF-8'); ?></strong>.</p>
                    <p>Place a matching file in <code>public/media/</code> or select an existing file when adding the movie.</p>
                    <a href="index.php" id="return-button" class="secondary-button">Return to library</a>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
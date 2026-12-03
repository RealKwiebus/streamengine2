<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Media Player</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <?php
    require_once(dirname(__DIR__) . '/JsonCRUD.php');
    require_once(__DIR__ . '/media_helpers.php');

    $id = $_POST['imdb_id'] ?? $_GET['imdb_id'] ?? '';

    if (!preg_match('/^tt\d{7,8}$/', $id)) {
        $id = '';
    }

    $movie = null;
    if ($id !== '') {
        $dataManager = new JsonCRUD(__DIR__ . '/db/movies.json');
        foreach ($dataManager->read() as $item) {
            if (($item['imdb_id'] ?? null) === $id) {
                $movie = $item;
                break;
            }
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
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'flac' => 'audio/flac'
    ];

    $mediaFile = null;
    $mediaExtension = null;

    if (!empty($movie['media_filename'])) {
        $mediaFile = resolveMediaPath(
            $movie['media_filename'],
            $movie['media_location'] ?? '',
            __DIR__ . '/media'
        );
        if ($mediaFile !== null) {
            $mediaExtension = strtolower(pathinfo($mediaFile, PATHINFO_EXTENSION));
        }
    } else {
        foreach (array_keys($mediaTypes) as $extension) {
            $candidate = __DIR__ . '/media/' . $id . '.' . $extension;
            if ($id !== '' && is_file($candidate)) {
                $mediaFile = $candidate;
                $mediaExtension = $extension;
                break;
            }
        }
    }

    $mediaUrl = null;
    if ($mediaFile !== null) {
        if (!empty($movie['media_filename'])) {
            $mediaRelativePath = ($movie['media_location'] ?? '') === ''
                ? $movie['media_filename']
                : $movie['media_location'] . '/' . $movie['media_filename'];
        } else {
            $mediaRelativePath = $id . '.' . $mediaExtension;
        }
        $mediaUrl = 'media/' . implode('/', array_map('rawurlencode', explode('/', $mediaRelativePath)));
    }
    ?>

    <a href="index.php" id="return-button">Return to movie selection</a>

    <?php if ($mediaFile): ?>
        <?php $isAudio = str_starts_with($mediaTypes[$mediaExtension], 'audio/'); ?>
        <div id="player-container">
            <?php if ($isAudio): ?>
                <audio id="media-player" controls>
                    <source src="<?php echo htmlspecialchars($mediaUrl, ENT_QUOTES, 'UTF-8'); ?>" type="<?php echo $mediaTypes[$mediaExtension]; ?>">
                    Your browser does not support audio playback.
                </audio>
            <?php else: ?>
                <video id="media-player" controls playsinline>
                    <source src="<?php echo htmlspecialchars($mediaUrl, ENT_QUOTES, 'UTF-8'); ?>" type="<?php echo $mediaTypes[$mediaExtension]; ?>">
                    Your browser does not support <?php echo htmlspecialchars($mediaExtension); ?> video playback.
                </video>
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
        <p>No supported media file found for <strong><?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?></strong>.</p>
        <p>Use a file named <code><?php echo htmlspecialchars($id ?: 'tt1234567', ENT_QUOTES, 'UTF-8'); ?>.mp4</code>, <code>.webm</code>, <code>.mkv</code>, or another supported format in <code>public/media/</code>.</p>
    <?php endif; ?>
</body>
</html>
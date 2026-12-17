<?php
require_once(__DIR__ . '/media_helpers.php');
$mediaFiles = listMediaFiles(__DIR__ . '/media');
$subtitleDirectories = listSubtitleDirectories(__DIR__ . '/media');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add movie - StreamEngine</title>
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

        <div class="page-header">
            <h1>Add media</h1>
            <span class="page-meta">Local library</span>
        </div>

        <div class="admin-layout">
            <form class="form-panel" action="datatodb.php" method="POST" enctype="multipart/form-data">
                <h2>Movie details</h2>
                <div class="form-grid">
                    <div class="form-field full">
                        <label for="name">Movie name</label>
                        <input type="text" id="name" name="name" placeholder="Enter movie name" required>
                    </div>

                    <div class="form-field">
                        <label for="imdb_id">IMDb ID <span class="optional-label">Optional</span></label>
                        <input type="text" id="imdb_id" name="imdb_id" placeholder="tt0000000">
                    </div>
                    
                    <div class="form-field">
                        <label for="year">Year <span class="optional-label">Optional</span></label>
                        <input type="text" id="year" name="year" placeholder="Optional">
                    </div>

                    <div class="form-field full">
                        <label for="media_file">Media file</label>
                        <select id="media_file" name="media_file">
                            <option value="">Use movie name as the file name</option>
                            <?php
                            $mediaGroups = [];
                            foreach ($mediaFiles as $mediaFile) {
                                $separatorPosition = strrpos($mediaFile, '/');
                                $group = $separatorPosition === false ? '/' : '/' . substr($mediaFile, 0, $separatorPosition);
                                $mediaGroups[$group][] = $mediaFile;
                            }
                            foreach ($mediaGroups as $groupName => $groupFiles):
                            ?>
                                <optgroup label="<?php echo htmlspecialchars($groupName, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php foreach ($groupFiles as $mediaFile):
                                        $separatorPosition = strrpos($mediaFile, '/');
                                        $displayName = $separatorPosition === false ? $mediaFile : substr($mediaFile, $separatorPosition + 1);
                                    ?>
                                        <option value="<?php echo htmlspecialchars($mediaFile, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <small>Choose a file from media or one of its subfolders.</small>
                    </div>

                    <div class="form-field full">
                        <label for="subtitle_location">Subtitle folder <span class="optional-label">Optional</span></label>
                        <select id="subtitle_location" name="subtitle_location">
                            <option value="">No subtitle folder</option>
                            <?php foreach ($subtitleDirectories as $subtitleDirectory): ?>
                                <option value="<?php echo htmlspecialchars($subtitleDirectory, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars($subtitleDirectory, ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small>Select an existing folder containing the language subtitle files.</small>
                    </div>
                </div>
                <button class="primary-button" type="submit">Add movie</button>
            </form>

            <form class="form-panel" action="upload.php" method="POST" enctype="multipart/form-data">
                <h2>Upload media</h2>
                <div class="form-field">
                    <label for="fileToUpload">Media file</label>
                    <input type="file" name="fileToUpload" id="fileToUpload" accept=".mp4,.webm,.ogv,.ogg,.mkv,.mov,.m4v,.avi,.mp3,.wav,.flac" required>
                    <small>Maximum file size: 100 MB</small>
                    <small>Supported formats: MP4, WebM, OGV, OGG, MKV, MOV, M4V, AVI, MP3, WAV, FLAC</small>
                    <small>If you have a large file, please upload it via the file manager.</small>
                    <small>If you upload larger files my laptop will crash.</small>
                </div>
                <button class="primary-button" type="submit">Upload file</button>
            </form>
        </div>
    </main>
</body>
</html>
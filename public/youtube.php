<?php
require_once(dirname(__DIR__) . '/JsonCRUD.php');

session_start();
if (!isset($_SESSION['youtube_csrf'])) {
    $_SESSION['youtube_csrf'] = bin2hex(random_bytes(32));
}

$dataManager = new JsonCRUD(__DIR__ . '/db/youtube.json');
$message = '';
$messageType = 'success';

function escapeHtml($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function requestString($source, $key) {
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function getYouTubeVideoId($url) {
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['host'])) {
        return null;
    }

    $host = strtolower($parts['host']);
    $allowedHosts = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'];
    if (!in_array($host, $allowedHosts, true)) {
        return null;
    }

    $videoId = null;
    if ($host === 'youtu.be' || $host === 'www.youtu.be') {
        $videoId = trim($parts['path'] ?? '', '/');
    } elseif (isset($parts['query'])) {
        parse_str($parts['query'], $query);
        $videoId = $query['v'] ?? null;
        if (!$videoId && preg_match('~^/(?:embed|shorts|live)/([^/]+)~', $parts['path'] ?? '', $matches)) {
            $videoId = $matches[1];
        }
    } elseif (preg_match('~^/(?:embed|shorts|live)/([^/]+)~', $parts['path'] ?? '', $matches)) {
        $videoId = $matches[1];
    }

    return is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1
        ? $videoId
        : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['youtube_csrf'], $token)) {
        http_response_code(403);
        $message = 'Your session expired. Refresh the page and try again.';
        $messageType = 'error';
    } else {
        $action = requestString($_POST, 'action');

        if ($action === 'add') {
            $url = requestString($_POST, 'url');
            $videoId = getYouTubeVideoId($url);
            if ($url === '' || strlen($url) > 2048 || $videoId === null) {
                $message = 'Enter a valid YouTube video link.';
                $messageType = 'error';
            } else {
                $name = requestString($_POST, 'name');
                if ($name === '') {
                    $name = 'YouTube video ' . $videoId;
                }
                if (strlen($name) > 160) {
                    $message = 'Names must be 160 characters or fewer.';
                    $messageType = 'error';
                } else {
                    $dataManager->create([
                        'name' => $name,
                        'url' => 'https://www.youtube.com/watch?v=' . $videoId,
                        'video_id' => $videoId
                    ]);
                    header('Location: youtube.php?notice=added', true, 303);
                    exit;
                }
            }
        } elseif ($action === 'rename') {
            $id = requestString($_POST, 'id');
            $name = requestString($_POST, 'name');
            if ($id === '' || $name === '' || strlen($name) > 160) {
                $message = 'Enter a name between 1 and 160 characters.';
                $messageType = 'error';
            } elseif ($dataManager->update($id, ['name' => $name]) === null) {
                $message = 'That saved video could not be found.';
                $messageType = 'error';
            } else {
                header('Location: youtube.php?notice=renamed', true, 303);
                exit;
            }
        } elseif ($action === 'delete') {
            $id = requestString($_POST, 'id');
            if ($id === '' || !$dataManager->delete($id)) {
                $message = 'That saved video could not be found.';
                $messageType = 'error';
            } else {
                header('Location: youtube.php?notice=removed', true, 303);
                exit;
            }
        }
    }
}

$notices = [
    'added' => 'YouTube link added to your library.',
    'renamed' => 'Video name updated.',
    'removed' => 'YouTube link removed.'
];
$notice = requestString($_GET, 'notice');
if ($message === '' && isset($notices[$notice])) {
    $message = $notices[$notice];
}

$videos = array_values(array_filter($dataManager->read(), function ($video) {
    return is_array($video)
        && isset($video['id'], $video['name'], $video['video_id'])
        && preg_match('/^[A-Za-z0-9_-]{11}$/', (string)$video['video_id']) === 1;
}));
$selectedId = requestString($_GET, 'play');
$selectedVideo = null;
foreach ($videos as $video) {
    if ($video['id'] === $selectedId) {
        $selectedVideo = $video;
        break;
    }
}
if ($selectedVideo === null && count($videos) > 0) {
    $selectedVideo = $videos[0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YouTube player - StreamEngine</title>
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
            <div>
                <h1>YouTube player</h1>
                <p class="youtube-intro">Save video links to your library and play them here.</p>
            </div>
            <span class="page-meta"><?php echo count($videos); ?> saved <?php echo count($videos) === 1 ? 'video' : 'videos'; ?></span>
        </div>

        <?php if ($message !== ''): ?>
            <p class="youtube-message <?php echo $messageType === 'error' ? 'is-error' : ''; ?>" role="status"><?php echo escapeHtml($message); ?></p>
        <?php endif; ?>

        <form class="form-panel youtube-add-form" action="youtube.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo escapeHtml($_SESSION['youtube_csrf']); ?>">
            <input type="hidden" name="action" value="add">
            <div class="youtube-add-fields">
                <div class="form-field">
                    <label for="youtube-url">YouTube link</label>
                    <input type="text" id="youtube-url" name="url" placeholder="https://www.youtube.com/watch?v=…" inputmode="url" required>
                </div>
                <div class="form-field">
                    <label for="youtube-name">Name <span class="optional-label">Optional</span></label>
                    <input type="text" id="youtube-name" name="name" maxlength="160" placeholder="Name this video">
                </div>
                <button class="primary-button" type="submit">Add video</button>
            </div>
            <small>Supports: Youtube Videos, Shorts, and Livestreams</small>
        </form>

        <section class="youtube-layout" aria-label="Saved videos and player">
            <div class="youtube-watch-panel">
                <div class="youtube-player-heading">
                    <div>
                        <h2><?php echo $selectedVideo ? escapeHtml($selectedVideo['name']) : 'Ready when you are'; ?></h2>
                        <p><?php echo $selectedVideo ? 'Playing from your saved links' : 'Add a YouTube link to start watching.'; ?></p>
                    </div>
                </div>
                <?php if ($selectedVideo): ?>
                    <div class="youtube-player-frame">
                        <iframe
                            src="https://www.youtube-nocookie.com/embed/<?php echo rawurlencode($selectedVideo['video_id']); ?>"
                            title="<?php echo escapeHtml($selectedVideo['name']); ?>"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen>
                        </iframe>
                    </div>
                    <a class="youtube-watch-link" href="<?php echo escapeHtml($selectedVideo['url']); ?>" target="_blank" rel="noopener noreferrer">Open on YouTube</a>
                <?php else: ?>
                    <div class="youtube-empty-player">
                        <p>Your selected video will appear here.</p>
                    </div>
                <?php endif; ?>
            </div>

            <aside class="youtube-library" aria-labelledby="youtube-library-title">
                <div class="youtube-library-heading">
                    <h2 id="youtube-library-title">Saved videos</h2>
                    <span><?php echo count($videos); ?></span>
                </div>
                <?php if (count($videos) === 0): ?>
                    <p class="youtube-empty-list">No YouTube links yet. Add one above to save it to your list.</p>
                <?php else: ?>
                    <ul class="youtube-video-list">
                        <?php foreach ($videos as $video): ?>
                            <li class="youtube-video-item<?php echo $selectedVideo && $selectedVideo['id'] === $video['id'] ? ' is-selected' : ''; ?>">
                                <a class="youtube-video-select" href="youtube.php?play=<?php echo rawurlencode($video['id']); ?>">
                                    <span class="youtube-play-icon" aria-hidden="true">▶</span>
                                    <span class="youtube-video-copy">
                                        <strong><?php echo escapeHtml($video['name']); ?></strong>
                                        <small><?php echo escapeHtml($video['url']); ?></small>
                                    </span>
                                </a>
                                <form class="youtube-rename-form" action="youtube.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml($_SESSION['youtube_csrf']); ?>">
                                    <input type="hidden" name="action" value="rename">
                                    <input type="hidden" name="id" value="<?php echo escapeHtml($video['id']); ?>">
                                    <label class="visually-hidden" for="name-<?php echo escapeHtml($video['id']); ?>">Edit name for <?php echo escapeHtml($video['name']); ?></label>
                                    <input id="name-<?php echo escapeHtml($video['id']); ?>" type="text" name="name" maxlength="160" value="<?php echo escapeHtml($video['name']); ?>" required>
                                    <button class="small-action-button" type="submit">Save name</button>
                                </form>
                                <form class="youtube-delete-form" action="youtube.php" method="POST" onsubmit="return confirm('Remove this YouTube link from your library?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo escapeHtml($_SESSION['youtube_csrf']); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo escapeHtml($video['id']); ?>">
                                    <button class="small-action-button danger-button" type="submit">Remove link</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </aside>
        </section>
    </main>
</body>
</html>

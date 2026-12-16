<?php
function isValidMediaFilename($filename) {
    if ($filename === '' || preg_match('/[\\\\\/\x00-\x1F\x7F]/', $filename) !== 0) {
        return false;
    }

    return preg_match('/\.(mp4|webm|ogv|ogg|mkv|mov|m4v|mp3|wav|flac|avi)$/i', $filename) === 1;
}

function isValidMediaLocation($location) {
    if ($location === '') {
        return true;
    }

    if (preg_match('/[\\\\\x00-\x1F\x7F]/', $location) !== 0) {
        return false;
    }

    foreach (explode('/', $location) as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..') {
            return false;
        }
    }

    return true;
}

function resolveMediaPath($filename, $location, $mediaDirectory) {
    if (!isValidMediaFilename($filename) || !isValidMediaLocation($location)) {
        return null;
    }

    $mediaRoot = realpath($mediaDirectory);
    if ($mediaRoot === false) {
        return null;
    }

    $relativePath = $location === ''
        ? $filename
        : str_replace('/', DIRECTORY_SEPARATOR, $location) . DIRECTORY_SEPARATOR . $filename;
    $resolvedPath = realpath($mediaRoot . DIRECTORY_SEPARATOR . $relativePath);
    if ($resolvedPath === false || !is_file($resolvedPath)) {
        return null;
    }

    $rootPrefix = $mediaRoot . DIRECTORY_SEPARATOR;
    $isInsideMediaDirectory = DIRECTORY_SEPARATOR === '\\'
        ? strncasecmp($resolvedPath, $rootPrefix, strlen($rootPrefix)) === 0
        : strncmp($resolvedPath, $rootPrefix, strlen($rootPrefix)) === 0;

    return $isInsideMediaDirectory ? $resolvedPath : null;
}

function listMediaFiles($mediaDirectory) {
    $mediaRoot = realpath($mediaDirectory);
    if ($mediaRoot === false) {
        return [];
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($mediaRoot, FilesystemIterator::SKIP_DOTS)
    );
    $files = [];

    foreach ($iterator as $entry) {
        if (!$entry->isFile()) {
            continue;
        }

        $relativePath = substr($entry->getPathname(), strlen($mediaRoot) + 1);
        $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
        $separatorPosition = strrpos($relativePath, '/');
        $filename = $separatorPosition === false
            ? $relativePath
            : substr($relativePath, $separatorPosition + 1);
        $location = $separatorPosition === false
            ? ''
            : substr($relativePath, 0, $separatorPosition);

        if (
            isValidMediaFilename($filename)
            && isValidMediaLocation($location)
            && resolveMediaPath($filename, $location, $mediaRoot) !== null
        ) {
            $files[] = $relativePath;
        }
    }

    natcasesort($files);
    return array_values($files);
}

function findMediaFileByImdbId($imdbId, $mediaDirectory, $preferredExtensions = []) {
    if (!preg_match('/^tt\d{7,8}$/', $imdbId)) {
        return null;
    }

    $matches = [];
    foreach (listMediaFiles($mediaDirectory) as $relativePath) {
        $separatorPosition = strrpos($relativePath, '/');
        $filename = $separatorPosition === false
            ? $relativePath
            : substr($relativePath, $separatorPosition + 1);
        $location = $separatorPosition === false
            ? ''
            : substr($relativePath, 0, $separatorPosition);

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $stem = pathinfo($filename, PATHINFO_FILENAME);
        if ($stem === $imdbId) {
            $matches[strtolower($extension)][] = [
                'path' => resolveMediaPath($filename, $location, $mediaDirectory),
                'relative' => $relativePath,
                'extension' => $extension
            ];
        }
    }

    foreach ($preferredExtensions as $extension) {
        $extension = strtolower($extension);
        if (!empty($matches[$extension])) {
            return $matches[$extension][0];
        }
    }

    foreach ($matches as $extensionMatches) {
        if (!empty($extensionMatches)) {
            return $extensionMatches[0];
        }
    }

    return null;
}

function findMediaFileByMovieName($movieName, $mediaDirectory, $preferredExtensions = []) {
    if (trim($movieName) === '') {
        return null;
    }

    $normalize = static function ($value) {
        $value = strtolower(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        return preg_replace('/[^a-z0-9]+/', '', $value);
    };

    $wanted = $normalize($movieName);
    $matches = [];

    foreach (listMediaFiles($mediaDirectory) as $relativePath) {
        $separatorPosition = strrpos($relativePath, '/');
        $filename = $separatorPosition === false
            ? $relativePath
            : substr($relativePath, $separatorPosition + 1);
        $location = $separatorPosition === false
            ? ''
            : substr($relativePath, 0, $separatorPosition);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $stem = pathinfo($filename, PATHINFO_FILENAME);

        if ($normalize($stem) !== $wanted) {
            continue;
        }

        $matches[strtolower($extension)][] = [
            'path' => resolveMediaPath($filename, $location, $mediaDirectory),
            'relative' => $relativePath,
            'extension' => $extension
        ];
    }

    foreach ($preferredExtensions as $extension) {
        $extension = strtolower($extension);
        if (!empty($matches[$extension])) {
            return $matches[$extension][0];
        }
    }

    foreach ($matches as $extensionMatches) {
        if (!empty($extensionMatches)) {
            return $extensionMatches[0];
        }
    }

    return null;
}

function isValidSubtitleFilename($filename) {
    if ($filename === '' || preg_match('~[\\\\/\x00-\x1F\x7F]~', $filename) !== 0) {
        return false;
    }

    return preg_match('/\.(srt|vtt)$/i', $filename) === 1;
}

function resolveSubtitlePath($filename, $location, $mediaDirectory) {
    if (!isValidSubtitleFilename($filename) || !isValidMediaLocation($location)) {
        return null;
    }

    $mediaRoot = realpath($mediaDirectory);
    if ($mediaRoot === false) {
        return null;
    }

    $relativePath = $location === ''
        ? $filename
        : str_replace('/', DIRECTORY_SEPARATOR, $location) . DIRECTORY_SEPARATOR . $filename;
    $resolvedPath = realpath($mediaRoot . DIRECTORY_SEPARATOR . $relativePath);
    if ($resolvedPath === false || !is_file($resolvedPath)) {
        return null;
    }

    $rootPrefix = $mediaRoot . DIRECTORY_SEPARATOR;
    $isInsideMediaDirectory = DIRECTORY_SEPARATOR === '\\'
        ? strncasecmp($resolvedPath, $rootPrefix, strlen($rootPrefix)) === 0
        : strncmp($resolvedPath, $rootPrefix, strlen($rootPrefix)) === 0;

    return $isInsideMediaDirectory ? $resolvedPath : null;
}

function resolveSubtitleDirectory($location, $mediaDirectory, $baseLocation = '') {
    if (!isValidMediaLocation($location)) {
        return null;
    }

    $mediaRoot = realpath($mediaDirectory);
    if ($mediaRoot === false) {
        return null;
    }

    $candidates = [];
    if ($baseLocation !== '' && isValidMediaLocation($baseLocation)) {
        $candidates[] = rtrim($baseLocation, '/') . '/' . $location;
    }
    $candidates[] = $location;

    foreach ($candidates as $candidate) {
        $resolvedPath = realpath($mediaRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $candidate));
        if (
            $resolvedPath !== false
            && is_dir($resolvedPath)
            && (DIRECTORY_SEPARATOR === '\\'
                ? strncasecmp($resolvedPath . DIRECTORY_SEPARATOR, $mediaRoot . DIRECTORY_SEPARATOR, strlen($mediaRoot) + 1) === 0
                : strncmp($resolvedPath . DIRECTORY_SEPARATOR, $mediaRoot . DIRECTORY_SEPARATOR, strlen($mediaRoot) + 1) === 0)
        ) {
            return $resolvedPath;
        }
    }

    return null;
}

function listSubtitleDirectories($mediaDirectory) {
    $mediaRoot = realpath($mediaDirectory);
    if ($mediaRoot === false) {
        return [];
    }

    $directories = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($mediaRoot, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $entry) {
        if (!$entry->isDir()) {
            continue;
        }

        $relativePath = substr($entry->getPathname(), strlen($mediaRoot) + 1);
        $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
        if (isValidMediaLocation($relativePath)) {
            $directories[] = $relativePath;
        }
    }

    natcasesort($directories);
    return array_values($directories);
}

function getSubtitleLanguage($relativePath) {
    $name = strtolower(basename($relativePath));
    $folder = strtolower(dirname(str_replace('\\', '/', $relativePath)));
    $text = $name . ' ' . $folder;

    $languages = [
        'en' => ['english', ' eng', ' en ', '.en.', '[en]', '_en_', ' en-us ', 'en-us'],
        'nl' => ['dutch', ' nederlands', ' nl ', '.nl.', '[nl]', '_nl_'],
        'de' => ['german', ' deutsch', ' de ', '.de.', '[de]', '_de_'],
        'fr' => ['french', ' francais', ' français', ' fr ', '.fr.', '[fr]', '_fr_'],
        'es' => ['spanish', ' español', ' castellano', ' es ', '.es.', '[es]', '_es_'],
        'pt' => ['portuguese', ' português', ' pt ', '.pt.', '[pt]', '_pt_', 'pt-br'],
        'it' => ['italian', ' italiano', ' it ', '.it.', '[it]', '_it_'],
        'ja' => ['japanese', ' japanese ', ' jp ', '.ja.', '[ja]', '_ja_'],
        'ko' => ['korean', ' ko ', '.ko.', '[ko]', '_ko_'],
        'zh' => ['chinese', ' mandarin', ' zh ', '.zh.', '[zh]', '_zh_'],
        'ru' => ['russian', ' русский', ' ru ', '.ru.', '[ru]', '_ru_'],
        'pl' => ['polish', ' polski', ' pl ', '.pl.', '[pl]', '_pl_'],
        'sv' => ['swedish', ' svenska', ' sv ', '.sv.', '[sv]', '_sv_'],
        'da' => ['danish', ' dansk', ' da ', '.da.', '[da]', '_da_'],
        'fi' => ['finnish', ' suomi', ' fi ', '.fi.', '[fi]', '_fi_'],
        'no' => ['norwegian', ' norsk', ' no ', '.no.', '[no]', '_no_'],
        'tr' => ['turkish', ' türkçe', ' turkce', ' tr ', '.tr.', '[tr]', '_tr_'],
        'ar' => ['arabic', ' arab ', ' ar ', '.ar.', '[ar]', '_ar_']
    ];

    $labels = [
        'en' => 'English', 'nl' => 'Dutch', 'de' => 'German', 'fr' => 'French',
        'es' => 'Spanish', 'pt' => 'Portuguese', 'it' => 'Italian', 'ja' => 'Japanese',
        'ko' => 'Korean', 'zh' => 'Chinese', 'ru' => 'Russian', 'pl' => 'Polish',
        'sv' => 'Swedish', 'da' => 'Danish', 'fi' => 'Finnish', 'no' => 'Norwegian',
        'tr' => 'Turkish', 'ar' => 'Arabic'
    ];

    $searchText = ' ' . str_replace(['-', '_'], ' ', $text) . ' ';
    foreach ($languages as $code => $markers) {
        foreach ($markers as $marker) {
            if (strpos($searchText, $marker) !== false) {
                return ['code' => $code, 'label' => $labels[$code]];
            }
        }
    }

    return ['code' => 'en', 'label' => 'English'];
}

function findSubtitleFiles($mediaFile, $movieName, $mediaDirectory, $subtitleLocation = '') {
    $mediaRoot = realpath($mediaDirectory);
    if ($mediaRoot === false) {
        return [];
    }

    $mediaLocation = $mediaFile !== null
        ? dirname(str_replace('\\', '/', $mediaFile))
        : '';
    if ($mediaLocation === '.') {
        $mediaLocation = '';
    }

    if ($subtitleLocation !== '') {
        $subtitleDirectory = resolveSubtitleDirectory($subtitleLocation, $mediaDirectory, $mediaLocation);
        $directories = $subtitleDirectory !== null ? [$subtitleDirectory] : [];
    } else {
        $subtitleDirectory = $mediaLocation === ''
            ? $mediaRoot
            : $mediaRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $mediaLocation);
        $subtitleDirectory = realpath($subtitleDirectory);
        if ($subtitleDirectory === false || !is_dir($subtitleDirectory)) {
            return [];
        }

        $directories = [$subtitleDirectory];
        $subsDirectory = $subtitleDirectory . DIRECTORY_SEPARATOR . 'Subs';
        if (is_dir($subsDirectory)) {
            $directories[] = $subsDirectory;
        }
    }

    $subtitles = [];
    foreach ($directories as $directory) {
        foreach (new DirectoryIterator($directory) as $entry) {
            if (!$entry->isFile()) {
                continue;
            }

            $filename = $entry->getFilename();
            if (!isValidSubtitleFilename($filename)) {
                continue;
            }

            $fullPath = $entry->getPathname();
            $relativePath = substr($fullPath, strlen($mediaRoot) + 1);
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
            $language = getSubtitleLanguage($relativePath);
            $subtitles[] = [
                'path' => $fullPath,
                'relative' => $relativePath,
                'code' => $language['code'],
                'label' => $language['label']
            ];
        }
    }

    usort($subtitles, static function ($a, $b) {
        return strcmp($a['relative'], $b['relative']);
    });
    return array_values(array_map(static function ($subtitle) {
        return $subtitle;
    }, $subtitles));
}
?>

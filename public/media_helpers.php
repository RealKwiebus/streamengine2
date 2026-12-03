<?php
function isValidMediaFilename($filename) {
    return preg_match('/^[A-Za-z0-9][A-Za-z0-9 _().-]*\.(mp4|webm|ogv|ogg|mkv|mov|m4v|mp3|wav|flac)$/i', $filename) === 1;
}

function isValidMediaLocation($location) {
    if ($location === '') {
        return true;
    }

    if (preg_match('/^[A-Za-z0-9 _.-]+(?:\/[A-Za-z0-9 _.-]+)*$/', $location) !== 1) {
        return false;
    }

    foreach (explode('/', $location) as $segment) {
        if ($segment === '.' || $segment === '..') {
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
?>

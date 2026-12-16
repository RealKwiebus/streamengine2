<?php
require_once(__DIR__ . '/media_helpers.php');

$relativePath = trim($_GET['file'] ?? '');
if ($relativePath === '' || strpos($relativePath, "\0") !== false) {
    http_response_code(404);
    exit;
}

$separatorPosition = strrpos($relativePath, '/');
$filename = $separatorPosition === false ? $relativePath : substr($relativePath, $separatorPosition + 1);
$location = $separatorPosition === false ? '' : substr($relativePath, 0, $separatorPosition);
$subtitlePath = resolveSubtitlePath($filename, $location, __DIR__ . '/media');

if ($subtitlePath === null) {
    http_response_code(404);
    exit;
}

header('Content-Type: text/vtt; charset=utf-8');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');

$extension = strtolower(pathinfo($subtitlePath, PATHINFO_EXTENSION));
$contents = file_get_contents($subtitlePath);
if ($contents === false) {
    http_response_code(500);
    exit;
}

if (substr($contents, 0, 3) === "\xEF\xBB\xBF") {
    $contents = substr($contents, 3);
} elseif (substr($contents, 0, 2) === "\xFF\xFE") {
    $contents = mb_convert_encoding(substr($contents, 2), 'UTF-8', 'UTF-16LE');
} elseif (substr($contents, 0, 2) === "\xFE\xFF") {
    $contents = mb_convert_encoding(substr($contents, 2), 'UTF-8', 'UTF-16BE');
}

$contents = str_replace(["\r\n", "\r"], "\n", $contents);

if ($extension === 'vtt') {
    echo $contents;
    exit;
}

$output = "WEBVTT\n\n";
$blocks = preg_split('/\n{2,}/', trim($contents));
foreach ($blocks as $block) {
    $lines = preg_split('/\n/', trim($block));
    if (count($lines) === 0) {
        continue;
    }

    $timeLineIndex = 0;
    if (!preg_match('/\d{1,2}:?\d{2}:\d{2}[,.]\d{3}/', $lines[0])) {
        $timeLineIndex = 1;
    }
    if (!isset($lines[$timeLineIndex]) || !preg_match('/(\d{1,2}:?\d{2}:\d{2}[,.]\d{3})\s*-->\s*(\d{1,2}:?\d{2}:\d{2}[,.]\d{3})/', $lines[$timeLineIndex], $matches)) {
        continue;
    }

    $start = str_replace(',', '.', $matches[1]);
    $end = str_replace(',', '.', $matches[2]);

    $parts = explode(':', $start);
    if (count($parts) === 2) {
        $start = '00:' . $start;
    }
    $parts = explode(':', $end);
    if (count($parts) === 2) {
        $end = '00:' . $end;
    }

    $output .= $start . ' --> ' . $end;
    $cueText = array_slice($lines, $timeLineIndex + 1);
    if (!empty($cueText)) {
        $output .= "\n" . implode("\n", $cueText);
    }
    $output .= "\n\n";
}

echo $output;

<?php

function deleteImageFromServer(?string $pathFromDb): bool {
    if ($pathFromDb === null || trim($pathFromDb) === '') {
        return false;
    }

    $normalized = str_replace('\\', '/', trim($pathFromDb));
    $normalized = ltrim($normalized, '/');

    if (str_contains($normalized, '..') || str_contains($normalized, "\0")) {
        return false;
    }

    $allowedSubdirs = [
        'assets/images/uploads/' => ['assets', 'images', 'uploads'],
        'assets/docs/uploads/'   => ['assets', 'docs', 'uploads'],
        'assets/videos/uploads/' => ['assets', 'videos', 'uploads'],
    ];

    $matchedParts = null;
    foreach ($allowedSubdirs as $prefix => $parts) {
        if (str_starts_with($normalized, $prefix)) {
            $matchedParts = $parts;
            break;
        }
    }

    if ($matchedParts === null) {
        return false;
    }

    $projectRoot = defined('BASE_PATH') ? BASE_PATH : realpath(__DIR__ . '/../../');
    if (!$projectRoot) {
        return false;
    }

    $uploadsRoot = realpath($projectRoot . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $matchedParts));
    if (!$uploadsRoot) {
        return false;
    }

    $candidate = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
    $realTarget = realpath($candidate);

    if ($realTarget === false || !is_file($realTarget)) {
        return false;
    }

    $uploadsPrefix = rtrim($uploadsRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    if (!str_starts_with($realTarget, $uploadsPrefix)) {
        return false;
    }

    $baseName = basename($realTarget);
    if ($baseName === '.htaccess' || $baseName === '.gitkeep') {
        return false;
    }

    return @unlink($realTarget);
}

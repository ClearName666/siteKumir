<?php

function deleteImageFromServer(?string $pathFromDb): bool {
    if ($pathFromDb === null || trim($pathFromDb) === '') {
        return false;
    }

    $normalized = str_replace('\\', '/', trim($pathFromDb));
    $normalized = ltrim($normalized, '/');

    // Запрещаем любые попытки выхода за пределы каталога загрузок и удаление статики/системных файлов
    if (str_contains($normalized, '..') || str_contains($normalized, "\0") || !str_starts_with($normalized, 'assets/images/uploads/')) {
        return false;
    }

    $projectRoot = defined('BASE_PATH') ? BASE_PATH : realpath(__DIR__ . '/../../');
    if (!$projectRoot) {
        return false;
    }

    $uploadsRoot = realpath($projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'uploads');
    if (!$uploadsRoot) {
        return false;
    }

    $candidate = $projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
    $realTarget = realpath($candidate);

    if ($realTarget === false || !is_file($realTarget)) {
        return false;
    }

    // Строгая проверка принадлежности файла директории uploads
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

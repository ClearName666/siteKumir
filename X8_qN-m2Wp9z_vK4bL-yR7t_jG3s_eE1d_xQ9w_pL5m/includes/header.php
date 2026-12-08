<?php
require_once __DIR__ . '/../../config/config.php';
$adminSiteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$adminFavicon = (string)getSetting($conn, 'favicon_path', '');
$adminFaviconHref = $adminFavicon !== '' ? '../' . ltrim($adminFavicon, '/') : '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Админ-панель - <?= e($adminSiteTitle) ?></title>

    <?php if ($adminFaviconHref !== ''): ?>
    <link rel="icon" href="<?= e($adminFaviconHref) ?>" type="image/x-icon">
    <?php endif; ?>

    <!-- Font Awesome (минифицированная локальная сборка) -->
    <link rel="stylesheet" href="assets/fontawesome-free-7.2.0-web/css/all.min.css">

    <!-- Стили -->
    <link rel="stylesheet" href="assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="assets/css/mobile.css?version=<?= e($version_code) ?>">
</head>
<body>

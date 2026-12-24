<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();
$views_view = ((int)getSetting($conn, 'views_view', 0) === 1);
$newsItem = null;
$currentViews = 0;

if (!empty($_GET['news'])) {
    $newsItem = getNewsBySlug($conn, (string)$_GET['news']);
    if ($newsItem) {
        incrementNewsViews($conn, (int)$newsItem['id']);
        $currentViews = getActualNewsViews($conn, (int)$newsItem['id']);
    } else {
        http_response_code(404);
    }
}

$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$defaultSocialImage = (string)getSetting($conn, 'social_default_image', '');
$currentUrl = getCurrentUrl(false, true);
$baseNewsUrl = getBaseUrl(true) . '/news.php';
$faviconPath = (string)getSetting($conn, 'favicon_path', '');

if ($newsItem) {
    $pageTitle = $newsItem['title'] . ' - Новости - ' . $siteTitle;
    $rawDescription = $newsItem['excerpt'] ?: $newsItem['content'];
    $pageDescription = truncateDescription($rawDescription, 160);
    $pageKeyword = $pageDescription;
    $pageImage = !empty($newsItem['image_path']) ? $newsItem['image_path'] : ($defaultSocialImage ?: (string)getSetting($conn, 'logo_path', ''));
    $ogType = 'article';
    $canonicalUrl = $baseNewsUrl . '?news=' . urlencode((string)$newsItem['slug']);
    $robotsDirective = 'index, follow, max-image-preview:large, max-snippet:-1';
} else {
    $totalPages = max(1, (int)ceil(getNewsCount($conn) / PUBLICATIONS_PER_PAGE));
    $currentPage = min($totalPages, max(1, (int)($_GET['page'] ?? 1)));
    $items = preparePublicationCards(getNews($conn, PUBLICATIONS_PER_PAGE, ($currentPage - 1) * PUBLICATIONS_PER_PAGE), true);
    $pageTitle = 'Новости - ' . $siteTitle;
    $pageDescription = 'Актуальные новости и события компании НТЦ КУМИР';
    $pageKeyword = 'новости НТЦ КУМИР, события, аскуэ, модемы, автоматизация';
    $pageImage = $defaultSocialImage ?: (string)getSetting($conn, 'logo_path', '');
    $ogType = 'website';
    $canonicalUrl = $currentPage > 1 ? ($baseNewsUrl . '?page=' . $currentPage) : $baseNewsUrl;
    $robotsDirective = $currentPage > 1
        ? 'index, follow, max-image-preview:large'
        : 'index, follow, max-image-preview:large, max-snippet:-1';
}

if ($pageDescription === '') {
    $pageDescription = 'Новости компании НТЦ КУМИР — современные решения для учёта энергоресурсов.';
}

$headerPath = __DIR__ . '/includes/header.php';
$footerPath = __DIR__ . '/includes/footer.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <?php preloadSiteBackground($conn); ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <title><?= e($pageTitle) ?></title>

    <!-- SEO -->
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="keywords" content="<?= e($pageKeyword) ?>">
    <meta name="robots" content="<?= e($robotsDirective) ?>">
    <meta name="author" content="НТЦ КУМИР">
    <meta name="copyright" content="<?= date('Y') ?> <?= e($siteTitle) ?>">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">

    <?php if (!$newsItem && isset($totalPages) && $totalPages > 1): ?>
        <?php if ($currentPage > 1): ?>
            <link rel="prev" href="<?= e($baseNewsUrl . ($currentPage - 1 > 1 ? '?page=' . ($currentPage - 1) : '')) ?>">
        <?php endif; ?>
        <?php if ($currentPage < $totalPages): ?>
            <link rel="next" href="<?= e($baseNewsUrl . '?page=' . ($currentPage + 1)) ?>">
        <?php endif; ?>
    <?php endif; ?>

    <!-- Open Graph / Facebook -->
    <meta property="og:locale" content="ru_RU">
    <meta property="og:site_name" content="<?= e($siteTitle) ?>">
    <meta property="og:url" content="<?= e($currentUrl) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:image" content="<?= e($pageImage) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:type" content="<?= e($ogType) ?>">

    <?php if ($newsItem): ?>
        <meta property="article:published_time" content="<?= e($newsItem['published_at'] ?? '') ?>">
        <meta property="article:author" content="<?= e($newsItem['author'] ?: 'НТЦ КУМИР') ?>">
        <?php if (!empty($newsItem['updated_at'])): ?>
            <meta property="article:modified_time" content="<?= e($newsItem['updated_at']) ?>">
        <?php endif; ?>
    <?php endif; ?>

    <meta name="theme-color" content="#ffffff">

    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="<?= e($faviconPath) ?>" type="image/x-icon">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> – новости" href="/rss.xml">

    <!-- Стили -->
    <link rel="stylesheet" href="/assets/css/news.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/homeSections.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn)) ?>">
    <?php include $headerPath; ?>

    <?php if ($newsItem): ?>
        <section class="news-detail-page">
            <div class="container" style="position: relative;">
                <article id="realContent" class="news-detail-container">
                    <header class="news-detail-header">
                        <h1 class="news-detail-title"><?= e($newsItem['title']) ?></h1>

                        <div class="news-detail-meta">
                            <?php if (!empty($newsItem['published_at'])): ?>
                                <div class="news-date meta-badge">
                                    📅 <?= date('d.m.Y H:i', strtotime((string)$newsItem['published_at'])) ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($newsItem['author'])): ?>
                                <span class="news-author meta-badge">👤 <?= e($newsItem['author']) ?></span>
                            <?php endif; ?>
                            <?php if ($views_view): ?>
                                <span class="news-views meta-badge">👁 <?= (int)$currentViews ?> просмотров</span>
                            <?php endif; ?>
                        </div>
                    </header>

                    <?php if (!empty($newsItem['image_path'])): ?>
                        <div class="news-detail-image-wrapper">
                            <div class="image-frame">
                                <img src="<?= e($newsItem['image_path']) ?>"
                                     alt="<?= e($newsItem['title']) ?>"
                                     class="news-detail-image"
                                     loading="lazy">
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="news-detail-body">
                        <?= $newsItem['content'] ?>
                    </div>

                    <div class="back-to-news">
                        <a href="news.php" class="btn">← К списку новостей</a>
                    </div>
                </article>
            </div>
        </section>

    <?php else: ?>
        <main class="publication-list">
            <header class="hsec-head">
                <h1 class="hsec-title">Новости</h1>
                <p class="hsec-subtitle">Следите за последними событиями и обновлениями компании НТЦ КУМИР</p>
            </header>
            <?php if ($items): ?>
                <?php renderPublicationList($items, $currentPage, $totalPages, '/news.php'); ?>
            <?php else: ?>
                <p class="hsec-subtitle">Новости скоро будут добавлены.</p>
            <?php endif; ?>
        </main>
    <?php endif; ?>

    <?php include $footerPath; ?>
    <script src="/assets/js/news.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();
$views_view = ((int)getSetting($conn, 'views_view', 0) === 1);
$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');

$article = null;
if (!empty($_GET['article'])) {
    $article = getArticleBySlug($conn, (string)$_GET['article']);

    if ($article) {
        incrementArticleViews($conn, (int)$article['id']);
        $article['views'] = getActualViews($conn, (int)$article['id']);
    } else {
        http_response_code(404);
    }
}

if ($article) {
    $pageTitle = $article['title'] . ' - ' . $siteTitle;
    $pageDescription = truncatePlainText($article['excerpt'] ?: $article['content'], 160);
    $pageKeyword = $pageDescription;
    $pageImage = !empty($article['image_path']) ? $article['image_path'] : (string)getSetting($conn, 'logo_path', '');
} else {
    $pageTitle = 'Статьи - ' . $siteTitle;
    $pageDescription = 'Полезные материалы и новости о современных технологиях учета энергоресурсов';
    $pageKeyword = 'Полезные материалы и новости о современных технологиях учета энергоресурсов';
    $pageImage = (string)getSetting($conn, 'logo_path', '');
    $cards = getArticleCards($conn);
    $q = safeSubstr(cleanText($_GET['q'] ?? ''), 0, 100);
    $topic = safeSubstr(cleanText($_GET['topic'] ?? ''), 0, 100);
    $items = filterArticleCards($cards, $q, $topic);
    $totalPages = max(1, (int)ceil(count($items) / PUBLICATIONS_PER_PAGE));
    $currentPage = min($totalPages, max(1, (int)($_GET['page'] ?? 1)));
}

$currentUrl = $article ? getCurrentUrl(false, true)
    : getBaseUrl(true) . publicationPageUrl('/articles.php', $currentPage, $q, $topic);
$faviconPath = (string)getSetting($conn, 'favicon_path', '');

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
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <meta name="author" content="<?= e($article['author'] ?? getSetting($conn, 'site_author') ?? 'НТЦ КУМИР') ?>">
    <meta name="copyright" content="<?= date('Y') ?> <?= e($siteTitle) ?>">
    <link rel="canonical" href="<?= e($currentUrl) ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:locale" content="ru_RU">
    <meta property="og:site_name" content="<?= e($siteTitle) ?>">
    <meta property="og:url" content="<?= e($currentUrl) ?>">
    <?php if ($article): ?>
    <meta property="og:title" content="<?= e($article['title']) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:image" content="<?= e($pageImage) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:type" content="article">
    <meta property="article:published_time" content="<?= e($article['published_at'] ?? '') ?>">
    <meta property="article:author" content="<?= e($article['author'] ?: 'НТЦ КУМИР') ?>">
    <?php endif; ?>

    <meta name="theme-color" content="#ffffff">

    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="<?= e($faviconPath) ?>" type="image/x-icon">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> – лента статей" href="/rss.xml">

    <!-- Стили -->
    <link rel="stylesheet" href="/assets/css/articles.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/homeSections.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn)) ?>">
    <?php include $headerPath; ?>

    <?php if ($article): ?>
        <section class="article-detail">
            <div class="container" style="position: relative;">
                <article id="realContent" class="article-container">
                    <header class="article-header">
                        <h1 class="page-title"><?= e($article['title']) ?></h1>

                        <div class="article-meta-stack">
                            <?php if (!empty($article['published_at'])): ?>
                                <span class="article-date">
                                    📅 <?= date('d.m.Y', strtotime((string)$article['published_at'])) ?>
                                </span>
                            <?php endif; ?>

                            <?php if (!empty($article['author'])): ?>
                                <span class="article-author">👤 <?= e($article['author']) ?></span>
                            <?php endif; ?>

                            <?php if ($views_view): ?>
                                <span class="article-views">👁 <?= (int)$article['views'] ?> просмотров</span>
                            <?php endif; ?>
                        </div>
                    </header>

                    <?php if (!empty($article['image_path'])): ?>
                        <div class="article-detail-image-wrapper">
                            <div class="image-frame">
                                <img src="<?= e($article['image_path']) ?>"
                                     alt="<?= e($article['title']) ?>"
                                     class="article-detail-image"
                                     loading="lazy">
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="article-body">
                        <?= $article['content'] ?>
                    </div>

                    <div class="back-link-container">
                        <a href="articles.php" class="back-link">← Назад к статьям</a>
                    </div>
                </article>
            </div>
        </section>

    <?php else: ?>
        <main class="publication-list">
            <header class="hsec-head">
                <h1 class="hsec-title">Статьи</h1>
                <p class="hsec-subtitle"><?= eMultiline(trim((string)(getContentBlock($conn, 'articles_home_subtitle')['content'] ?? '')) ?: 'Полезные материалы, инструкции и экспертные публикации') ?></p>
            </header>
            <?php if ($cards): ?>
                <?php renderArticleList($cards, $currentPage, $q, $topic, $items); ?>
            <?php else: ?>
                <p class="hsec-subtitle">Статьи скоро будут добавлены.</p>
            <?php endif; ?>
        </main>
    <?php endif; ?>

    <?php include $footerPath; ?>
    <script src="/assets/js/homeSections.js?version=<?= e($version_code) ?>"></script>
    <script src="/assets/js/articles.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

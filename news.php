<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();
$views_view = ((int)getSetting($conn, 'views_view', 0) === 1);
$newsPerPage = 6;
$currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($currentPage - 1) * $newsPerPage;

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

if (!$newsItem) {
    $newsList = getNews($conn, $newsPerPage, $offset);
    $totalNews = getNewsCount($conn);
    $totalPages = (int)ceil($totalNews / $newsPerPage);
}

$headerPath = __DIR__ . '/includes/header.php';
$footerPath = __DIR__ . '/includes/footer.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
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
</head>
<body class="<?= e(getSiteBodyClass($conn)) ?>">
    <?php include $headerPath; ?>

    <?php if ($newsItem): ?>
        <style>
        .skeleton-news {
            max-width: 900px;
            margin: 0 auto;
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            background-color: var(--bg-white-transparent);
            backdrop-filter: blur(10px);
            position: absolute;
            inset: 0;
            z-index: 2;
        }
        .skeleton-news-header { padding: 3rem 3rem 2rem; border-bottom: var(--border-light); text-align: center; }
        .skeleton-news-body { padding: 2.5rem 3rem 3rem; }
        .skeleton-item { position: relative; overflow: hidden; background: #e5e7eb; border-radius: 8px; }
        .skeleton-item::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(100deg, transparent 20%, rgba(255,255,255,0.6) 50%, transparent 80%);
            transform: translateX(-100%);
            animation: shimmer 1.4s infinite;
        }
        @keyframes shimmer { 100% { transform: translateX(100%); } }
        .skeleton-title { height: 34px; width: 65%; margin: 0 auto 20px; }
        .skeleton-meta { height: 14px; width: 50%; margin: 0 auto; }
        .skeleton-image { width: 100%; height: 400px; }
        .skeleton-text { height: 16px; margin-bottom: 12px; }
        .skeleton-text.short { width: 60%; }
        .skeleton-hide { animation: skeletonFadeOut 0.6s ease forwards; }
        @keyframes skeletonFadeOut { to { opacity: 0; } }
        .content-show { animation: contentFadeIn 0.6s ease forwards; }
        @keyframes contentFadeIn {
            from { opacity: 0; transform: translateY(10px); filter: blur(4px); }
            to { opacity: 1; transform: translateY(0); filter: blur(0); }
        }
        .hidden { display: none; }
        </style>

        <section class="news-detail-page">
            <div class="container" style="position: relative;">
                <div id="skeleton" class="skeleton-news">
                    <div class="skeleton-news-header">
                        <div class="skeleton-item skeleton-title"></div>
                        <div class="skeleton-item skeleton-meta"></div>
                    </div>
                    <div class="skeleton-item skeleton-image"></div>
                    <div class="skeleton-news-body">
                        <div class="skeleton-item skeleton-text"></div>
                        <div class="skeleton-item skeleton-text"></div>
                        <div class="skeleton-item skeleton-text short"></div>
                    </div>
                </div>

                <article id="realContent" class="news-detail-container hidden">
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

        <script>
        window.addEventListener('load', () => {
            const skeleton = document.getElementById('skeleton');
            const content = document.getElementById('realContent');
            if (!content) return;

            content.classList.remove('hidden');
            content.style.opacity = '0';

            requestAnimationFrame(() => {
                content.classList.add('content-show');
            });

            if (skeleton) {
                setTimeout(() => {
                    skeleton.classList.add('skeleton-hide');
                    setTimeout(() => skeleton.remove(), 600);
                }, 200);
            }
        });
        </script>
    <?php else: ?>
        <section class="news-page">
            <div class="container">
                <header class="news-header">
                    <h1 class="news-page-title">Новости</h1>
                    <p class="news-page-description">Следите за последними событиями и обновлениями компании НТЦ КУМИР</p>
                </header>

                <?php if (!empty($newsList)): ?>
                    <div class="news-grid" id="newsGrid">
                        <?php
                        $now = new DateTimeImmutable();
                        foreach ($newsList as $index => $item):
                            $isNew = false;
                            if (!empty($item['published_at'])) {
                                try {
                                    $publishDate = new DateTimeImmutable((string)$item['published_at']);
                                    $isNew = $now->diff($publishDate)->days < 7;
                                } catch (Throwable) {
                                    $isNew = false;
                                }
                            }
                        ?>
                            <article class="news-card-stack <?= $isNew ? 'new' : '' ?>"
                                     data-index="<?= (int)$index ?>"
                                     data-date="<?= e($item['published_at'] ?? '') ?>">
                                <a href="?news=<?= e(urlencode((string)$item['slug'])) ?>" class="news-link">
                                    <?php if (!empty($item['image_path'])): ?>
                                        <div class="news-image-container" style="background-image: url('<?= e($item['image_path']) ?>');">
                                            <img src="<?= e($item['image_path']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
                                        </div>
                                    <?php endif; ?>

                                    <div class="news-content">
                                        <?php if (!empty($item['published_at'])): ?>
                                            <div class="news-date meta-badge">
                                                <span class="date-icon">📅</span>
                                                <time datetime="<?= date('Y-m-d', strtotime((string)$item['published_at'])) ?>">
                                                    <?= date('d.m.Y', strtotime((string)$item['published_at'])) ?>
                                                </time>
                                            </div>
                                        <?php endif; ?>

                                        <h3 class="news-title"><?= e($item['title']) ?></h3>

                                        <?php if (!empty($item['excerpt'])): ?>
                                            <p class="news-excerpt"><?= e($item['excerpt']) ?></p>
                                        <?php endif; ?>

                                        <div class="news-meta">
                                            <?php if (!empty($item['author'])): ?>
                                                <span class="news-author meta-badge"><?= e($item['author']) ?></span>
                                            <?php endif; ?>
                                            <span class="read-more">Подробнее →</span>
                                        </div>
                                    </div>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if (isset($totalPages) && $totalPages > 1): ?>
                        <?php renderNewsPagination($currentPage, $totalPages, 'news.php'); ?>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="no-news" style="text-align: center; padding: 4rem 1rem;">
                        <p style="font-size: 1.125rem; color: #7f8c8d;">Новости скоро будут добавлены.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php include $footerPath; ?>
    <script src="/assets/js/news.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

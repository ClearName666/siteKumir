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
    $articles = getArticles($conn);
}

$currentUrl = getCurrentUrl(false, true);
$faviconPath = (string)getSetting($conn, 'favicon_path', '');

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
</head>
<body class="<?= e(getSiteBodyClass($conn)) ?>">
    <?php include $headerPath; ?>

    <?php if ($article): ?>
        <style>
        .skeleton-hide { animation: skeletonFadeOut 0.6s ease forwards; }
        @keyframes skeletonFadeOut { from { opacity: 1; } to { opacity: 0; } }
        .content-show { animation: contentFadeIn 0.6s ease forwards; }
        @keyframes contentFadeIn {
            from { opacity: 0; transform: translateY(10px); filter: blur(4px); }
            to { opacity: 1; transform: translateY(0); filter: blur(0); }
        }
        .skeleton-container {
            max-width: 900px;
            margin: 0 auto;
            border-radius: var(--border-radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            background-color: var(--bg-white-transparent);
            backdrop-filter: blur(10px);
        }
        .skeleton-header { padding: 3rem 3rem 2rem; border-bottom: var(--border-light); text-align: center; }
        .skeleton-body { padding: 2.5rem 3rem 3rem; }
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
        .skeleton-title { height: 36px; width: 60%; margin: 0 auto 20px; }
        .skeleton-meta { height: 14px; width: 40%; margin: 0 auto; }
        .skeleton-image { width: 100%; height: 400px; }
        .skeleton-text { height: 16px; margin-bottom: 12px; }
        .skeleton-text.short { width: 60%; }
        .hidden { display: none; }
        #skeleton { position: absolute; inset: 0; z-index: 2; }
        </style>

        <section class="article-detail">
            <div class="container" style="position: relative;">
                <div id="skeleton" class="skeleton-container">
                    <div class="skeleton-header">
                        <div class="skeleton-item skeleton-title"></div>
                        <div class="skeleton-item skeleton-meta"></div>
                    </div>
                    <div class="skeleton-item skeleton-image"></div>
                    <div class="skeleton-body">
                        <div class="skeleton-item skeleton-text"></div>
                        <div class="skeleton-item skeleton-text"></div>
                        <div class="skeleton-item skeleton-text short"></div>
                    </div>
                </div>

                <article id="realContent" class="article-container hidden">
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
        <section class="articles-page">
            <div class="container">
                <header class="page-header">
                    <h1 class="page-title">Статьи</h1>
                    <p class="page-description">Полезные материалы и новости о современных технологиях учета энергоресурсов</p>
                </header>

                <?php if (!empty($articles)): ?>
                    <div class="articles-stack">
                        <?php foreach ($articles as $index => $item): ?>
                            <article class="article-card-stack" data-index="<?= (int)$index ?>">
                                <a href="?article=<?= e(urlencode((string)$item['slug'])) ?>"
                                   class="article-link-stack"
                                   aria-label="Читать статью: <?= e($item['title']) ?>">

                                    <?php if (!empty($item['image_path'])): ?>
                                        <div class="article-image-container" style="background-image: url('<?= e($item['image_path']) ?>');">
                                            <img src="<?= e($item['image_path']) ?>"
                                                 alt="<?= e($item['title']) ?>"
                                                 loading="lazy">
                                        </div>
                                    <?php endif; ?>

                                    <div class="article-content-stack">
                                        <h2 class="article-title-stack"><?= e($item['title']) ?></h2>

                                        <div class="article-excerpt-stack">
                                            <?= e(truncatePlainText(!empty($item['excerpt']) ? $item['excerpt'] : $item['content'], 200)) ?>
                                        </div>

                                        <div class="article-meta-stack">
                                            <div class="meta-info">
                                                <?php if (!empty($item['author'])): ?>
                                                    <span class="article-author">👤 <?= e($item['author']) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($item['published_at'])): ?>
                                                    <span class="article-date">
                                                        📅 <?= date('d.m.Y', strtotime((string)$item['published_at'])) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <span class="read-more">Читать далее</span>
                                        </div>
                                    </div>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-articles">
                        <p>Статьи скоро будут добавлены.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php include $footerPath; ?>
    <script src="/assets/js/articles.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

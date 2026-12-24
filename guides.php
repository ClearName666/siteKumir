<?php
/**
 * Страница «Руководство по настройке» (/guides.php) — по макету Figma 07_Руководство_по_настройке
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();

$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$companyName = (string)getSetting($conn, 'company_name', 'НТЦ КУМИР');
$faviconPath = (string)getSetting($conn, 'favicon_path', '');
$logoPath = sanitizeAssetPath((string)getSetting($conn, 'logo_path', ''));
$defaultSocialImage = (string)getSetting($conn, 'social_default_image', '');
$ogImage = $defaultSocialImage !== '' ? $defaultSocialImage : ($logoPath !== '' ? '/' . $logoPath : '');

$guides = getSetupGuides($conn);

$guidesTitle = trim((string)(getContentBlock($conn, 'guides_page_title')['content'] ?? ''))
    ?: 'РУКОВОДСТВО ПО НАСТРОЙКЕ';
$guidesSubtitle = trim((string)(getContentBlock($conn, 'guides_page_subtitle')['content'] ?? ''))
    ?: 'Пошаговые инструкции и видеоуроки по настройке оборудования';

$requestedGuideId = isset($_GET['guide']) ? (int)$_GET['guide'] : 0;
$activeGuideIdx = 0;
if ($requestedGuideId > 0) {
    foreach ($guides as $gIdx => $gRow) {
        if ((int)($gRow['id'] ?? 0) === $requestedGuideId) {
            $activeGuideIdx = $gIdx;
            break;
        }
    }
}

$pageTitle = 'Руководства и инструкции — ' . $siteTitle;
$pageDescription = $guidesSubtitle;
$currentUrl = getCurrentUrl(true, false);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <?php preloadSiteBackground($conn); ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="keywords" content="руководство по настройке кумир, инструкции, подключение датчиков, настройка контроллера, личный кабинет кумир">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <link rel="canonical" href="<?= e($currentUrl) ?>">

    <meta property="og:locale" content="ru_RU">
    <meta property="og:site_name" content="<?= e($siteTitle) ?>">
    <meta property="og:url" content="<?= e($currentUrl) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <?php if ($ogImage !== ''): ?>
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>
    <meta property="og:type" content="website">

    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="/<?= e(ltrim($faviconPath, '/')) ?>" type="image/x-icon">
    <?php endif; ?>

    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/home.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/guides.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn, 'guides-page')) ?>">

<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="guides-main">
    <div class="home-wide-container">
        <div class="guides-print-header" aria-hidden="true">
            <strong><?= e($companyName) ?></strong>
            <span>Техническое руководство по настройке и эксплуатации</span>
        </div>

        <header class="guides-head">
            <h1 class="guides-title"><?= e($guidesTitle) ?></h1>
            <p class="guides-subtitle"><?= eMultiline($guidesSubtitle) ?></p>
        </header>

        <?php if (!empty($guides)):
            $initGuide = $guides[$activeGuideIdx] ?? $guides[0];
            $initPdfClean = sanitizeAssetPath((string)($initGuide['pdf_url'] ?? ''));
        ?>
        <div class="guides-layout" id="guidesLayout">
            <!-- Левая карточка: список инструкций -->
            <nav class="guides-nav-card guides-no-print" aria-label="Разделы руководства">
                <ul class="guides-nav-list" role="tablist">
                    <?php foreach ($guides as $gIdx => $gItem):
                        $gId = (int)($gItem['id'] ?? ($gIdx + 1));
                        $isAct = ($gIdx === $activeGuideIdx);
                        $gPdf = sanitizeAssetPath((string)($gItem['pdf_url'] ?? ''));
                    ?>
                    <li class="guides-nav-item" role="presentation">
                        <button type="button"
                                role="tab"
                                id="guide-tab-<?= $gId ?>"
                                class="guides-tab-btn<?= $isAct ? ' is-active' : '' ?>"
                                aria-selected="<?= $isAct ? 'true' : 'false' ?>"
                                aria-controls="guide-pane-<?= $gId ?>"
                                data-guide-id="<?= $gId ?>"
                                data-pdf-url="<?= $gPdf !== '' ? ('/' . e($gPdf)) : '' ?>">
                            <span class="guides-tab-btn__icon" aria-hidden="true">
                                <?= renderGuideSvgIcon((string)($gItem['icon_key'] ?? 'doc')) ?>
                            </span>
                            <span class="guides-tab-btn__body">
                                <span class="guides-tab-btn__title"><?= e((string)($gItem['title'] ?? '')) ?></span>
                                <?php if (trim((string)($gItem['subtitle'] ?? '')) !== ''): ?>
                                <span class="guides-tab-btn__sub"><?= eMultiline((string)$gItem['subtitle']) ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="guides-tab-btn__chevron" aria-hidden="true">
                                <svg viewBox="0 0 16 16" fill="none">
                                    <path d="m6 3.5 4.5 4.5L6 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        </button>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <!-- Правая карточка: видеоурок (если загружен) и пошаговая инструкция -->
            <div class="guides-player-card">
                <?php foreach ($guides as $gIdx => $gItem):
                    $gId = (int)($gItem['id'] ?? ($gIdx + 1));
                    $isAct = ($gIdx === $activeGuideIdx);
                    $videoUrl = sanitizeMediaOrExternalUrl((string)($gItem['video_url'] ?? ''));
                    $isDirectVideo = $videoUrl !== '' && (
                        str_starts_with($videoUrl, '/')
                        || (bool)preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $videoUrl)
                    );
                    $caption = trim((string)($gItem['video_caption'] ?? ''))
                        ?: (string)($gItem['title'] ?? '');
                    $stepsList = splitTextLines((string)($gItem['steps_text'] ?? ''));
                ?>
                <section class="guide-detail-pane<?= $isAct ? ' is-active' : '' ?>"
                         id="guide-pane-<?= $gId ?>"
                         role="tabpanel"
                         aria-labelledby="guide-tab-<?= $gId ?>"
                         <?= $isAct ? '' : 'hidden' ?>>

                    <!-- Область видеоурока -->
                    <?php if ($isDirectVideo): ?>
                    <div class="guide-screen guides-no-print">
                        <video class="guide-native-video" controls preload="metadata" src="<?= e($videoUrl) ?>"></video>
                    </div>
                    <?php elseif ($videoUrl !== ''): ?>
                    <div class="guide-screen guide-screen--external guides-no-print">
                        <a href="<?= e($videoUrl) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="guide-external-link">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M8.5 6.2c0-1 1.1-1.6 2-1l9.5 5.8c.8.5.8 1.5 0 2l-9.5 5.8c-.9.6-2 0-2-1V6.2Z"/>
                            </svg>
                            <span>Смотреть видеоурок</span>
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="guide-screen guide-screen--empty guides-no-print">
                        <div class="guide-no-video">
                            <svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4.2 8.2A2.4 2.4 0 0 1 6.6 5.8h9.2a2.4 2.4 0 0 1 2.4 2.4v9.6a2.4 2.4 0 0 1-2.4 2.4H6.6a2.4 2.4 0 0 1-2.4-2.4V8.2Z"/>
                                <path d="m18.2 11.4 5.6-3.1v9.4l-5.6-3.1"/>
                                <path d="M3.5 3.5 24.5 24.5"/>
                            </svg>
                            <span>Видео нет</span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Заголовок для печати и подпись раздела -->
                    <div class="guide-caption-row<?= $videoUrl === '' ? ' guide-caption-row--compact' : '' ?>">
                        <?php if ($videoUrl !== ''): ?>
                        <span class="guide-caption-icon guides-no-print" aria-hidden="true">
                            <svg viewBox="0 0 26 26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3.2" y="6.8" width="13.5" height="12.4" rx="2.4"/>
                                <path d="m16.7 11 5.8-3.2v10.4L16.7 15"/>
                            </svg>
                        </span>
                        <?php endif; ?>
                        <div class="guide-caption-copy">
                            <h2 class="guide-print-only-title"><?= e((string)($gItem['title'] ?? '')) ?></h2>
                            <?php if ($videoUrl !== ''): ?>
                            <p class="guide-caption-text"><?= e($caption) ?></p>
                            <?php else: ?>
                            <p class="guide-caption-text"><?= e((string)($gItem['title'] ?? '')) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($stepsList)): ?>
                    <ol class="guide-steps-list">
                        <?php foreach ($stepsList as $sIdx => $stepText): ?>
                        <li class="guide-step-row">
                            <span class="guide-step-num"><?= (int)($sIdx + 1) ?></span>
                            <span class="guide-step-body"><?= e($stepText) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                    <?php endif; ?>
                </section>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Нижняя ссылка «Скачать PDF-инструкцию» -->
        <div class="guides-pdf-row guides-no-print">
            <a href="<?= $initPdfClean !== '' ? ('/' . e($initPdfClean)) : '#print-guide' ?>"
               id="guidesPdfLink"
               class="guides-pdf-link"
               <?= $initPdfClean !== '' ? 'download' : 'data-print-fallback="1"' ?>>
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M10 3.2v9.2m0 0-3.4-3.4M10 12.4l3.4-3.4M3.8 14.6v1.2a1.2 1.2 0 0 0 1.2 1.2h10a1.2 1.2 0 0 0 1.2-1.2v-1.2" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Скачать PDF-инструкцию</span>
            </a>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="/assets/js/guides.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

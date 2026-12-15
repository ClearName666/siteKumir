<?php
/**
 * Страница «Готовое решение под ключ» (/solutions.php) — по макету Figma 02_Готовое_решение_под_ключ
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

$solutions = getTurnkeySolutions($conn);

$solutionsTitle = trim((string)(getContentBlock($conn, 'solutions_page_title')['content'] ?? ''))
    ?: 'ГОТОВОЕ РЕШЕНИЕ ПОД КЛЮЧ';
$solutionsSubtitle = trim((string)(getContentBlock($conn, 'solutions_page_subtitle')['content'] ?? ''))
    ?: 'Комплексные решения: оборудование, установка, обслуживание — фиксированная цена.';

$requestedSolutionId = isset($_GET['solution']) ? (int)$_GET['solution'] : 0;
$activeIndex = -1;
if ($requestedSolutionId > 0) {
    foreach ($solutions as $idx => $sRow) {
        if ((int)($sRow['id'] ?? 0) === $requestedSolutionId) {
            $activeIndex = $idx;
            break;
        }
    }
}
if ($activeIndex < 0) {
    foreach ($solutions as $idx => $sRow) {
        if (!empty($sRow['is_featured'])) {
            $activeIndex = $idx;
            break;
        }
    }
}
if ($activeIndex < 0 && !empty($solutions)) {
    $activeIndex = isset($solutions[1]) ? 1 : 0;
}

$pageTitle = 'Готовое решение под ключ — ' . $siteTitle;
$pageDescription = $solutionsSubtitle;
$currentUrl = getCurrentUrl(true, false);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="keywords" content="готовое решение под ключ, аскуэ для снт, бюджетные организации, жкх, предприятия, нтц кумир">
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
    <link rel="stylesheet" href="/assets/css/solutions.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn, 'solutions-page')) ?>">

<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="solutions-main">
    <div class="home-wide-container">
        <header class="solutions-head">
            <h1 class="solutions-title"><?= e($solutionsTitle) ?></h1>
            <p class="solutions-subtitle"><?= e($solutionsSubtitle) ?></p>
        </header>

        <?php if (!empty($solutions)): ?>
        <div class="solutions-grid" id="solutionsGrid">
            <?php
            static $defaultBadges = ['А', 'Б', 'В', 'Г', 'Д', 'Е'];
            foreach ($solutions as $idx => $sol):
                $solId = (int)($sol['id'] ?? ($idx + 1));
                $isActive = ($idx === $activeIndex);
                $badgeCode = trim((string)($sol['badge_code'] ?? ''));
                if ($badgeCode === '') {
                    $badgeCode = $defaultBadges[$idx % count($defaultBadges)];
                }
                $solTitle = (string)($sol['title'] ?? '');
                $priceLabel = trim((string)($sol['price_label'] ?? ''));
                $priceHasPrefix = (bool)preg_match('/^(от|по)\s+/iu', $priceLabel);
                $reqMsg = 'Запрос расчёта готового решения под ключ: «' . $solTitle . '»'
                    . ($priceLabel !== '' ? (' (' . ($priceHasPrefix ? $priceLabel : 'от ' . $priceLabel) . ')') : '');
            ?>
            <article class="sol-card<?= $isActive ? ' is-featured' : '' ?>"
                     id="solution-card-<?= $solId ?>"
                     data-solution-id="<?= $solId ?>"
                     tabindex="0"
                     aria-selected="<?= $isActive ? 'true' : 'false' ?>">
                <img src="/assets/images/static/figma/solution-circuit-overlay.svg"
                     alt=""
                     class="sol-card__circuit"
                     aria-hidden="true"
                     loading="lazy">

                <div class="sol-card__top">
                    <div class="sol-card__icon" aria-hidden="true">
                        <?= renderSolutionSvgIcon((string)($sol['icon_key'] ?? 'snt')) ?>
                    </div>

                    <div class="sol-card__badges">
                        <span class="sol-card__active-pill">Активная вкладка</span>
                        <span class="sol-card__code"><?= e($badgeCode) ?></span>
                    </div>
                </div>

                <h2 class="sol-card__title"><?= e($solTitle) ?></h2>

                <hr class="sol-card__divider">

                <ul class="sol-card__features">
                    <li class="sol-feature">
                        <span class="sol-feature__icon" aria-hidden="true">
                            <?= renderSolutionSvgIcon('equipment') ?>
                        </span>
                        <div class="sol-feature__body">
                            <span class="sol-feature__name">Оборудование</span>
                            <?php if (trim((string)($sol['equipment_note'] ?? '')) !== ''): ?>
                            <span class="sol-feature__note"><?= e((string)$sol['equipment_note']) ?></span>
                            <?php endif; ?>
                        </div>
                    </li>

                    <li class="sol-feature">
                        <span class="sol-feature__icon" aria-hidden="true">
                            <?= renderSolutionSvgIcon('install') ?>
                        </span>
                        <div class="sol-feature__body">
                            <span class="sol-feature__name">Монтаж</span>
                            <?php if (trim((string)($sol['install_note'] ?? '')) !== ''): ?>
                            <span class="sol-feature__note"><?= e((string)$sol['install_note']) ?></span>
                            <?php endif; ?>
                        </div>
                    </li>

                    <li class="sol-feature">
                        <span class="sol-feature__icon" aria-hidden="true">
                            <?= renderSolutionSvgIcon('service') ?>
                        </span>
                        <div class="sol-feature__body">
                            <span class="sol-feature__name">Сервис</span>
                            <?php if (trim((string)($sol['service_note'] ?? '')) !== ''): ?>
                            <span class="sol-feature__note"><?= e((string)$sol['service_note']) ?></span>
                            <?php endif; ?>
                        </div>
                    </li>
                </ul>

                <div class="sol-card__bottom">
                    <?php if ($priceLabel !== ''): ?>
                    <div class="sol-card__price-wrap">
                        <div class="sol-card__price">
                            <?php if (!$priceHasPrefix): ?>
                            <span class="sol-card__price-prefix">от</span>
                            <?php endif; ?>
                            <strong class="sol-card__price-val"><?= e($priceLabel) ?></strong>
                        </div>
                        <?php if (trim((string)($sol['price_note'] ?? '')) !== ''): ?>
                        <div class="sol-card__price-note"><?= e((string)$sol['price_note']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <button type="button"
                            class="sol-card__cta open-header-request"
                            data-request-subject="Готовое решение под ключ"
                            data-request-message="<?= e($reqMsg) ?>">
                        <span>Рассчитать стоимость</span>
                        <svg viewBox="0 0 18 18" fill="none" aria-hidden="true">
                            <path d="M3.8 9h10.4M10 4.8 14.2 9 10 13.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="/assets/js/solutions.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

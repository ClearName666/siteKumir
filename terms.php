<?php
/**
 * Отдельная страница и печатная PDF-версия «Справочник терминов» НТЦ КУМИР
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();

$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$companyName = (string)getSetting($conn, 'company_name', 'НТЦ КУМИР');
$faviconPath = (string)getSetting($conn, 'favicon_path', '');

$glossaryTerms = getGlossaryTerms($conn);
$glossaryAlphabet = getGlossaryAlphabet();
$termsPdfSetting = sanitizeAssetPath((string)getSetting($conn, 'terms_pdf_url', ''));

$termsHomeTitle = trim((string)(getContentBlock($conn, 'terms_home_title')['content'] ?? '')) ?: 'СПРАВОЧНИК ТЕРМИНОВ';
$termsHomeSubtitle = trim((string)(getContentBlock($conn, 'terms_home_subtitle')['content'] ?? ''))
    ?: 'Ключевые понятия и определения в области ИТ-решений для мониторинга и управления инфраструктурой';

$autoPrint = !empty($_GET['autoprint']);
$requestedTermId = isset($_GET['term']) ? (int)$_GET['term'] : 0;

$pageTitle = 'Справочник терминов — ' . $siteTitle;
$pageDescription = $termsHomeSubtitle;
$currentUrl = getCurrentUrl(true, false);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <?php preloadSiteBackground($conn); ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="robots" content="<?= $autoPrint ? 'noindex, follow' : 'index, follow' ?>">
    <link rel="canonical" href="<?= e($currentUrl) ?>">

    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="/<?= e(ltrim($faviconPath, '/')) ?>" type="image/x-icon">
    <?php endif; ?>

    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/home.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/homeSections.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/terms.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn, 'terms-standalone-page')) ?>" data-autoprint="<?= $autoPrint ? '1' : '0' ?>">

<?php require_once __DIR__ . '/includes/header.php'; ?>

<main class="terms-page-main">
    <div class="home-wide-container">
        <div class="terms-print-brand" aria-hidden="true">
            <strong><?= e($companyName) ?></strong>
            <span>Официальный справочник терминов и определений</span>
        </div>

        <header class="hsec-head">
            <h1 class="hsec-title"><?= e($termsHomeTitle) ?></h1>
            <p class="hsec-subtitle"><?= eMultiline($termsHomeSubtitle) ?></p>
        </header>

        <div class="hsec-terms-wrap terms-standalone-wrap">
            <div class="terms-no-print">
                <label class="hsec-search-box hsec-search-box--wide" for="homeTermsSearch">
                    <svg class="hsec-search-box__icon" viewBox="0 0 22 22" fill="none" aria-hidden="true">
                        <circle cx="9.8" cy="9.8" r="6.3" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M14.5 14.5 19 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <input type="search" id="homeTermsSearch" class="hsec-search-box__input" placeholder="Поиск по терминам..." autocomplete="off" maxlength="100">
                </label>

                <div class="hsec-terms-alphabet" id="homeTermsAlphabet" role="toolbar" aria-label="Фильтр терминов по алфавиту">
                    <button type="button" class="hsec-alpha-btn is-active" data-letter="" aria-pressed="true">Все</button>
                    <?php foreach ($glossaryAlphabet as $letter): ?>
                    <button type="button" class="hsec-alpha-btn" data-letter="<?= e($letter) ?>" aria-pressed="false"><?= e($letter) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="hsec-terms-list terms-standalone-list" id="homeTermsList">
                <?php foreach ($glossaryTerms as $tIdx => $tRow):
                    $termId = (int)($tRow['id'] ?? ($tIdx + 1));
                    $isOpen = $autoPrint || ($requestedTermId > 0 ? ($termId === $requestedTermId) : true);
                ?>
                <article class="hsec-term-card<?= $isOpen ? ' is-open' : '' ?>"
                         id="term-card-<?= $termId ?>"
                         data-term-id="<?= $termId ?>"
                         data-letter="<?= e($tRow['letter']) ?>"
                         data-search="<?= e(utf8ToLower(($tRow['term'] ?? '') . ' ' . ($tRow['definition'] ?? ''))) ?>">
                    <button type="button"
                            class="hsec-term-card__trigger"
                            aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
                            aria-controls="term-body-<?= $termId ?>">
                        <span class="hsec-term-card__icon" aria-hidden="true">
                            <?= renderGlossarySvgIcon((string)($tRow['icon_key'] ?? 'book')) ?>
                        </span>
                        <span class="hsec-term-card__content">
                            <span class="hsec-term-card__title"><?= e($tRow['term'] ?? '') ?></span>
                            <span class="hsec-term-card__text" id="term-body-<?= $termId ?>"><?= eMultiline($tRow['definition'] ?? '') ?></span>
                        </span>
                        <span class="hsec-term-card__chevron terms-no-print" aria-hidden="true">
                            <svg viewBox="0 0 18 18" fill="none">
                                <path d="m4.5 6.8 4.5 4.5 4.5-4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </button>
                </article>
                <?php endforeach; ?>
            </div>

            <div class="hsec-empty-msg terms-no-print" id="homeTermsEmpty" hidden>
                <span>На выбранную букву или запрос термины не найдены.</span>
                <button type="button" class="hsec-reset-link" id="homeTermsReset">Показать все термины</button>
            </div>

            <div class="hsec-terms-footer terms-no-print">
                <?php if ($termsPdfSetting !== ''): ?>
                <a href="/<?= e($termsPdfSetting) ?>" class="hsec-pdf-btn" download>
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M10 3.5v9m0 0-3.4-3.4M10 12.5l3.4-3.4M4 14.5v1.3a1.2 1.2 0 0 0 1.2 1.2h9.6a1.2 1.2 0 0 0 1.2-1.2v-1.3" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Скачать справочник PDF</span>
                </a>
                <?php else: ?>
                <button type="button" class="hsec-pdf-btn" data-print-btn="1">
                    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="M10 3.5v9m0 0-3.4-3.4M10 12.5l3.4-3.4M4 14.5v1.3a1.2 1.2 0 0 0 1.2 1.2h9.6a1.2 1.2 0 0 0 1.2-1.2v-1.3" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>Сохранить / распечатать в PDF</span>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="/assets/js/homeSections.js?version=<?= e($version_code) ?>"></script>
<script src="/assets/js/termsPrint.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

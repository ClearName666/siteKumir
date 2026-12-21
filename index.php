<?php

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();

$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$companyName = (string)getSetting($conn, 'company_name', 'НТЦ КУМИР');
$logoPath = sanitizeAssetPath((string)getSetting($conn, 'logo_path', ''));
$useDefaultHeroEmblem = shouldUseDefaultKumirEmblem($logoPath);
$faviconPath = (string)getSetting($conn, 'favicon_path', '');

$showAdvantages = ((int)getSetting($conn, 'advantages_of_our_system_view', 1) === 1);
$advantagesList = $showAdvantages ? getAdvantages($conn) : [];

$heroSubtitleBlock = getContentBlock($conn, 'hero_subtitle');
$heroSubtitle = trim((string)($heroSubtitleBlock['content'] ?? '')) ?: 'Высокотехнологичные ИТ-решения для сложных задач и устойчивого роста';

$advTitleBlock = getContentBlock($conn, 'advantages_title');
$advTitle = trim((string)($advTitleBlock['content'] ?? '')) ?: 'ПРЕИМУЩЕСТВА НТЦ КУМИР';

$advSubtitleBlock = getContentBlock($conn, 'advantages_subtitle');
$advSubtitle = trim((string)($advSubtitleBlock['content'] ?? '')) ?: 'Надёжные технологии. Проверенные решения. Устойчивое развитие.';

$showCooperation = ((int)getSetting($conn, 'cooperation_section_view', 1) === 1);
$coopData = $showCooperation ? getCooperationItems($conn) : ['steps' => [], 'cards' => []];
$coopSteps = $coopData['steps'] ?? [];
$coopCards = $coopData['cards'] ?? [];

$coopLeftCards = [];
$coopRightCards = [];
foreach ($coopCards as $idx => $cItem) {
    $slot = (string)($cItem['card_slot'] ?? 'auto');
    if ($slot === 'left') {
        $coopLeftCards[] = $cItem;
    } elseif ($slot === 'right') {
        $coopRightCards[] = $cItem;
    } elseif ($idx % 2 === 0) {
        $coopLeftCards[] = $cItem;
    } else {
        $coopRightCards[] = $cItem;
    }
}

$coopTitleBlock = getContentBlock($conn, 'cooperation_title');
$coopTitle = trim((string)($coopTitleBlock['content'] ?? '')) ?: 'СОТРУДНИЧЕСТВО';

$coopSubtitleBlock = getContentBlock($conn, 'cooperation_subtitle');
$coopSubtitle = trim((string)($coopSubtitleBlock['content'] ?? '')) ?: 'Вместе создаём цифровые решения для устойчивого роста';

$coopFormTitleBlock = getContentBlock($conn, 'cooperation_form_title');
$coopFormTitle = trim((string)($coopFormTitleBlock['content'] ?? '')) ?: 'Оставить заявку на сотрудничество';

$coopFormSubBlock = getContentBlock($conn, 'cooperation_form_subtitle');
$coopFormSubtitle = trim((string)($coopFormSubBlock['content'] ?? '')) ?: 'Давайте обсудим, как мы можем быть полезны друг другу';

// Секция 4: Статьи
$showArticlesSection = ((int)getSetting($conn, 'articles_section_view', 1) === 1);
$homeArticles = $showArticlesSection ? getHomeArticlesShowcase($conn, 8) : [];
$homeArticleTopics = [];
foreach ($homeArticles as $hArt) {
    $tp = trim((string)($hArt['topic'] ?? ''));
    if ($tp !== '' && !in_array($tp, $homeArticleTopics, true)) {
        $homeArticleTopics[] = $tp;
    }
}
$artHomeTitle = trim((string)(getContentBlock($conn, 'articles_home_title')['content'] ?? '')) ?: 'СТАТЬИ';
$artHomeSubtitle = trim((string)(getContentBlock($conn, 'articles_home_subtitle')['content'] ?? '')) ?: 'Полезные материалы, инструкции и экспертные публикации';

// Секция 5: Справочник терминов
$showTermsSection = ((int)getSetting($conn, 'terms_section_view', 1) === 1);
$glossaryTerms = $showTermsSection ? getGlossaryTerms($conn) : [];
$glossaryAlphabet = getGlossaryAlphabet();
$termsPdfSetting = sanitizeAssetPath((string)getSetting($conn, 'terms_pdf_url', ''));
$termsPdfHref = $termsPdfSetting !== '' ? ('/' . $termsPdfSetting) : '/terms.php?autoprint=1';
$termsHomeTitle = trim((string)(getContentBlock($conn, 'terms_home_title')['content'] ?? '')) ?: 'СПРАВОЧНИК ТЕРМИНОВ';
$termsHomeSubtitle = trim((string)(getContentBlock($conn, 'terms_home_subtitle')['content'] ?? '')) ?: 'Ключевые понятия и определения в области ИТ-решений для мониторинга и управления инфраструктурой';
$requestedTermId = isset($_GET['term']) ? (int)$_GET['term'] : 0;

// Секция 6: Контакты
$showContactsSection = ((int)getSetting($conn, 'contacts_section_view', 1) === 1);

$pageTitle = $siteTitle;
$pageDescription = 'НТЦ КУМИР — высокотехнологичные ИТ-решения, разработка ПО и аппаратных комплексов телеметрии, информационная безопасность и автоматизированный учёт ресурсов.';
$pageKeywords = 'кумир, ntc kumir, ит-решения, разработка по, информационная безопасность, аналитика данных, облачная инфраструктура, аскуэ, телеметрия';

$defaultSocialImage = (string)getSetting($conn, 'social_default_image', '');
$ogImage = $defaultSocialImage !== '' ? $defaultSocialImage : ($logoPath !== '' ? '/' . $logoPath : '');
$currentUrl = getCurrentUrl(true, true);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <title><?= e($pageTitle) ?></title>

    <!-- SEO -->
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="keywords" content="<?= e($pageKeywords) ?>">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1">
    <meta name="author" content="<?= e($companyName) ?>">
    <meta name="copyright" content="<?= date('Y') ?> <?= e($siteTitle) ?>">
    <link rel="canonical" href="<?= e($currentUrl) ?>">

    <!-- Open Graph -->
    <meta property="og:locale" content="ru_RU">
    <meta property="og:site_name" content="<?= e($siteTitle) ?>">
    <meta property="og:url" content="<?= e($currentUrl) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <?php if ($ogImage !== ''): ?>
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <?php endif; ?>
    <meta property="og:type" content="website">

    <meta name="theme-color" content="#0b224e">

    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="/<?= e(ltrim($faviconPath, '/')) ?>" type="image/x-icon">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> – новости и статьи" href="/rss.xml">

    <?php if ($showContactsSection): ?>
    <script src="https://api-maps.yandex.ru/2.1/?apikey=942369a1-f9ea-437f-a44a-460ac101ca32&lang=ru_RU" defer></script>
    <?php endif; ?>

    <!-- Стили -->
    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/home.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/homeSections.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/sectionSnap.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn, 'home-snap-page')) ?>">

<?php require_once __DIR__ . '/includes/header.php'; ?>

<main id="homeMain">
    <!-- ==================== СЕКЦИЯ 1: ГЛАВНЫЙ ЭКРАН ==================== -->
    <section class="home-hero-section" id="sec-hero" data-snap-title="Главная">
        <div class="home-wide-container">
            <div class="hero-stage-content">
                <div class="hero-brand-head">
                    <h1 class="sr-only"><?= e($siteTitle) ?></h1>
                    <div class="hero-brand-emblem">
                        <?php if ($useDefaultHeroEmblem): ?>
                            <?= renderKumirBrandSvg('hero-kumir-svg') ?>
                        <?php else: ?>
                            <img src="/<?= e($logoPath) ?>" alt="<?= e($companyName) ?>">
                        <?php endif; ?>
                    </div>
                    <p class="hero-brand-subtitle"><?= eMultiline($heroSubtitle) ?></p>
                </div>

                <!-- Четыре ключевых направления (стеклянная панель) -->
                <div class="hero-capabilities-panel">
                    <article class="capability-card">
                        <div class="capability-icon" aria-hidden="true">
                            <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="8" y="8" width="16" height="16" rx="3"/>
                                <rect x="12.5" y="12.5" width="7" height="7" rx="1.5"/>
                                <path d="M11 4v4M16 4v4M21 4v4M11 24v4M16 24v4M21 24v4M4 11h4M4 16h4M4 21h4M24 11h4M24 16h4M24 21h4"/>
                            </svg>
                        </div>
                        <h2 class="capability-title">Разработка<br>и интеграция</h2>
                        <p class="capability-desc">Создаем надежные программные решения и системы</p>
                    </article>

                    <article class="capability-card">
                        <div class="capability-icon" aria-hidden="true">
                            <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M16 28s10-4.6 10-12.5V7.5L16 4 6 7.5v8C6 23.4 16 28 16 28Z"/>
                                <path d="m11.5 16 3 3 6-6.5"/>
                            </svg>
                        </div>
                        <h2 class="capability-title">Информационная<br>безопасность</h2>
                        <p class="capability-desc">Защищаем данные и обеспечиваем соответствие стандартам</p>
                    </article>

                    <article class="capability-card">
                        <div class="capability-icon" aria-hidden="true">
                            <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 26h22"/>
                                <path d="M9 26v-6h3.5v6M15.2 26v-10h3.5v10M21.5 26V12H25v14"/>
                                <path d="m8 15 6.5-5.5 4 3L24 7"/>
                            </svg>
                        </div>
                        <h2 class="capability-title">Аналитика<br>и данные</h2>
                        <p class="capability-desc">Превращаем данные в полезные инсайты для бизнеса</p>
                    </article>

                    <article class="capability-card">
                        <div class="capability-icon" aria-hidden="true">
                            <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9.5 24h13.2a5.3 5.3 0 0 0 .7-10.55A7.5 7.5 0 0 0 9 11.8a5.8 5.8 0 0 0 .5 12.2Z"/>
                            </svg>
                        </div>
                        <h2 class="capability-title">Облачная<br>инфраструктура</h2>
                        <p class="capability-desc">Проектируем и развиваем отказоустойчивую ИТ-инфраструктуру</p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <?php if ($showAdvantages && !empty($advantagesList)): ?>
    <!-- ==================== СЕКЦИЯ 2: ПРЕИМУЩЕСТВА НТЦ КУМИР ==================== -->
    <section class="home-advantages-section" id="sec-advantages" data-snap-title="Преимущества">
        <div class="home-wide-container">
            <header class="adv-section-head">
                <h2 class="adv-main-title"><?= e($advTitle) ?></h2>
                <p class="adv-main-subtitle"><?= eMultiline($advSubtitle) ?></p>
            </header>

            <div class="adv-showcase-layout">
                <!-- Левая часть: структурная таблица-матрица преимуществ -->
                <div class="adv-matrix-card" role="region" aria-label="<?= e($advTitle) ?>">
                    <div class="adv-matrix-head" aria-hidden="true">
                        <div class="adv-col-title">Преимущество</div>
                        <div class="adv-col-desc">Описание</div>
                        <div class="adv-col-result">Пример/Результат</div>
                    </div>

                    <div class="adv-matrix-body">
                        <?php foreach ($advantagesList as $adv):
                            $iconKey = (string)($adv['icon_key'] ?? 'shield');
                            $customIcon = sanitizeAssetPath($adv['icon_path'] ?? '');
                        ?>
                        <div class="adv-matrix-row">
                            <div class="adv-cell adv-cell--feature">
                                <div class="adv-icon-badge">
                                    <?php if ($iconKey === 'custom' && $customIcon !== ''): ?>
                                        <img src="/<?= e($customIcon) ?>" alt="" loading="lazy">
                                    <?php else: ?>
                                        <?= renderAdvantageSvgIcon($iconKey) ?>
                                    <?php endif; ?>
                                </div>
                                <h3 class="adv-feature-name"><?= eMultiline($adv['title'] ?? '') ?></h3>
                            </div>

                            <div class="adv-cell adv-cell--desc" data-label="Описание">
                                <p><?= eMultiline($adv['description'] ?? '') ?></p>
                            </div>

                            <div class="adv-cell adv-cell--result" data-label="Пример / Результат">
                                <p><?= eMultiline($adv['result_text'] ?? '') ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Правая часть: векторная экосистема надёжности и защиты -->
                <div class="adv-shield-ecosystem" aria-hidden="true">
                    <svg class="adv-ecosystem-svg" viewBox="0 0 460 460" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <radialGradient id="ecoGlow" cx="50%" cy="52%" r="48%">
                                <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.28"/>
                                <stop offset="65%" stop-color="#60a5fa" stop-opacity="0.08"/>
                                <stop offset="100%" stop-color="#60a5fa" stop-opacity="0"/>
                            </radialGradient>
                            <linearGradient id="shieldRim" x1="130" y1="95" x2="330" y2="335" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#e0edff"/>
                                <stop offset="50%" stop-color="#93c5fd"/>
                                <stop offset="100%" stop-color="#dbeafe"/>
                            </linearGradient>
                            <linearGradient id="shieldLeft" x1="145" y1="110" x2="235" y2="325" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#3b82f6"/>
                                <stop offset="100%" stop-color="#1d4ed8"/>
                            </linearGradient>
                            <linearGradient id="shieldRight" x1="230" y1="110" x2="320" y2="325" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#2563eb"/>
                                <stop offset="100%" stop-color="#1e3a8a"/>
                            </linearGradient>
                            <linearGradient id="pedestalRing" x1="115" y1="368" x2="345" y2="398" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#60a5fa" stop-opacity="0.35"/>
                                <stop offset="50%" stop-color="#ffffff" stop-opacity="0.95"/>
                                <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.45"/>
                            </linearGradient>
                            <filter id="nodeShadow" x="-25%" y="-25%" width="150%" height="150%">
                                <feDropShadow dx="0" dy="10" stdDeviation="12" flood-color="#0f2942" flood-opacity="0.14"/>
                            </filter>
                        </defs>

                        <!-- Фоновое свечение и двухконтурная вращающаяся орбитальная сетка вокруг щита -->
                        <circle cx="230" cy="225" r="206" fill="url(#ecoGlow)"/>

                        <g class="eco-orbit-root" transform="translate(230 218)">
                            <!-- Внешнее кольцо радарной сетки (вращение по часовой стрелке) -->
                            <g class="eco-orbit-ring eco-orbit-ring--cw">
                                <circle cx="0" cy="0" r="182" class="eco-grid-stroke-faint" stroke-width="1.2" stroke-dasharray="4 8"/>
                                <circle cx="0" cy="0" r="160" class="eco-grid-stroke-main" stroke-width="1.5" stroke-dasharray="58 18 14 18"/>
                                <polygon points="0,-160 113,-113 160,0 113,113 0,160 -113,113 -160,0 -113,-113"
                                         class="eco-grid-mesh-poly" stroke-width="1" stroke-dasharray="3 6"/>
                                <!-- Радиальные засечки сетки -->
                                <line x1="0" y1="-186" x2="0" y2="-168" class="eco-grid-stroke-main" stroke-width="1.6"/>
                                <line x1="0" y1="168" x2="0" y2="186" class="eco-grid-stroke-main" stroke-width="1.6"/>
                                <line x1="-186" y1="0" x2="-168" y2="0" class="eco-grid-stroke-main" stroke-width="1.6"/>
                                <line x1="168" y1="0" x2="186" y2="0" class="eco-grid-stroke-main" stroke-width="1.6"/>
                                <line x1="-128" y1="-128" x2="-115" y2="-115" class="eco-grid-stroke-faint" stroke-width="1.4"/>
                                <line x1="115" y1="-115" x2="128" y2="-128" class="eco-grid-stroke-faint" stroke-width="1.4"/>
                                <line x1="-128" y1="128" x2="-115" y2="115" class="eco-grid-stroke-faint" stroke-width="1.4"/>
                                <line x1="115" y1="115" x2="128" y2="128" class="eco-grid-stroke-faint" stroke-width="1.4"/>
                                <!-- Орбитальные маяки -->
                                <circle cx="0" cy="-160" r="4.5" class="eco-grid-dot-bright"/>
                                <circle cx="160" cy="0" r="4.5" class="eco-grid-dot-bright"/>
                                <circle cx="0" cy="160" r="3.8" class="eco-grid-dot-soft"/>
                                <circle cx="-160" cy="0" r="4" class="eco-grid-dot-soft"/>
                            </g>

                            <!-- Внутренняя кибер-сетка (вращение против часовой стрелки) -->
                            <g class="eco-orbit-ring eco-orbit-ring--ccw">
                                <circle cx="0" cy="0" r="134" class="eco-grid-stroke-main" stroke-width="1.35" stroke-dasharray="28 12 6 12"/>
                                <circle cx="0" cy="0" r="110" class="eco-grid-stroke-faint" stroke-width="1.15" stroke-dasharray="2 7"/>
                                <polygon points="0,-134 116,-67 116,67 0,134 -116,67 -116,-67"
                                         class="eco-grid-mesh-poly" stroke-width="1"/>
                                <line x1="-134" y1="0" x2="134" y2="0" class="eco-grid-mesh-axis" stroke-width="1" stroke-dasharray="4 8"/>
                                <line x1="0" y1="-134" x2="0" y2="134" class="eco-grid-mesh-axis" stroke-width="1" stroke-dasharray="4 8"/>
                                <circle cx="116" cy="-67" r="3.6" class="eco-grid-dot-bright"/>
                                <circle cx="-116" cy="67" r="3.6" class="eco-grid-dot-bright"/>
                                <circle cx="0" cy="-110" r="3" class="eco-grid-dot-soft"/>
                            </g>
                        </g>

                        <!-- Линии связи к узлам -->
                        <line x1="122" y1="120" x2="185" y2="178" class="eco-grid-stroke-main" stroke-width="1.4"/>
                        <line x1="338" y1="116" x2="275" y2="176" class="eco-grid-stroke-main" stroke-width="1.4"/>
                        <line x1="116" y1="308" x2="184" y2="256" class="eco-grid-stroke-main" stroke-width="1.4"/>
                        <line x1="344" y1="312" x2="276" y2="258" class="eco-grid-stroke-main" stroke-width="1.4"/>

                        <!-- Голографический пьедестал -->
                        <ellipse cx="230" cy="382" rx="116" ry="22" fill="#dbeafe" fill-opacity="0.45" stroke="url(#pedestalRing)" stroke-width="2.5"/>
                        <ellipse cx="230" cy="376" rx="88" ry="14" fill="#ffffff" fill-opacity="0.72" stroke="#60a5fa" stroke-opacity="0.55" stroke-width="1.5"/>

                        <!-- Центральный 3D-щит -->
                        <g class="eco-float-shield">
                            <path d="M230 96C258 112 292 120 322 123V212C322 276 276 320 230 344C184 320 138 276 138 212V123C168 120 202 112 230 96Z"
                                  fill="url(#shieldRim)" filter="url(#nodeShadow)"/>
                            <path d="M230 106C255 120 285 127 312 130V211C312 269 271 309 230 332C189 309 148 269 148 211V130C175 127 205 120 230 106Z"
                                  fill="url(#shieldLeft)"/>
                            <path d="M230 106C255 120 285 127 312 130V211C312 269 271 309 230 332V106Z"
                                  fill="url(#shieldRight)"/>
                            <!-- Галочка внутри щита -->
                            <path d="M196 218L220 242L268 190" stroke="#ffffff" stroke-width="14" stroke-linecap="round" stroke-linejoin="round"/>
                        </g>

                        <!-- Узел 1 (верхний левый): Облако -->
                        <g class="eco-node eco-node--1" filter="url(#nodeShadow)">
                            <circle cx="106" cy="112" r="38" fill="#ffffff" fill-opacity="0.94" stroke="#dbeafe" stroke-width="1.5"/>
                            <path d="M94 120h23.5a7.5 7.5 0 0 0 .9-14.9A10.5 10.5 0 0 0 93.5 103a8.2 8.2 0 0 0 .5 17Z"
                                  stroke="#1d4ed8" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                        </g>

                        <!-- Узел 2 (верхний правый): Серверная стойка -->
                        <g class="eco-node eco-node--2" filter="url(#nodeShadow)">
                            <circle cx="354" cy="106" r="38" fill="#ffffff" fill-opacity="0.94" stroke="#dbeafe" stroke-width="1.5"/>
                            <rect x="337" y="89" width="34" height="10" rx="2.5" stroke="#1d4ed8" stroke-width="2.1"/>
                            <rect x="337" y="102" width="34" height="10" rx="2.5" stroke="#1d4ed8" stroke-width="2.1"/>
                            <rect x="337" y="115" width="34" height="10" rx="2.5" stroke="#1d4ed8" stroke-width="2.1"/>
                            <circle cx="343" cy="94" r="1.5" fill="#1d4ed8"/>
                            <circle cx="343" cy="107" r="1.5" fill="#1d4ed8"/>
                            <circle cx="343" cy="120" r="1.5" fill="#1d4ed8"/>
                        </g>

                        <!-- Узел 3 (нижний левый): Шестерёнка / Автоматизация -->
                        <g class="eco-node eco-node--3" filter="url(#nodeShadow)">
                            <circle cx="104" cy="316" r="38" fill="#ffffff" fill-opacity="0.94" stroke="#dbeafe" stroke-width="1.5"/>
                            <g transform="translate(89, 301) scale(1.25)" stroke="#1d4ed8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="3.2"/>
                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>
                            </g>
                        </g>

                        <!-- Узел 4 (нижний правый): СУБД / Хранилище -->
                        <g class="eco-node eco-node--4" filter="url(#nodeShadow)">
                            <circle cx="356" cy="320" r="38" fill="#ffffff" fill-opacity="0.94" stroke="#dbeafe" stroke-width="1.5"/>
                            <ellipse cx="356" cy="307" rx="13" ry="5" stroke="#1d4ed8" stroke-width="2.1"/>
                            <path d="M343 307v13c0 2.8 5.8 5 13 5s13-2.2 13-5v-13" stroke="#1d4ed8" stroke-width="2.1"/>
                            <path d="M343 314v13c0 2.8 5.8 5 13 5s13-2.2 13-5v-13" stroke="#1d4ed8" stroke-width="2.1"/>
                        </g>
                    </svg>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($showCooperation): ?>
    <!-- ==================== СЕКЦИЯ 3: СОТРУДНИЧЕСТВО ==================== -->
    <section class="home-cooperation-section" id="sec-cooperation" data-snap-title="Сотрудничество">
        <div class="home-wide-container">
            <header class="coop-section-head">
                <h2 class="coop-main-title"><?= e($coopTitle) ?></h2>
                <p class="coop-main-subtitle"><?= eMultiline($coopSubtitle) ?></p>
            </header>

            <?php
            $hasLeftCol = !empty($coopLeftCards);
            $hasRightCol = !empty($coopRightCards);
            $gridModClass = (!$hasLeftCol && !$hasRightCol)
                ? ' coop-showcase-grid--center-only'
                : ((!$hasLeftCol || !$hasRightCol) ? ' coop-showcase-grid--two-col' : '');
            ?>
            <div class="coop-showcase-grid<?= $gridModClass ?>">
                <?php if ($hasLeftCol): ?>
                <div class="coop-side-col coop-side-col--left">
                    <?php foreach ($coopLeftCards as $pCard):
                        $bullets = splitTextLines((string)($pCard['bullets_text'] ?? ''));
                    ?>
                    <article class="coop-partner-card">
                        <div class="coop-partner-icon" aria-hidden="true">
                            <?= renderCooperationSvgIcon((string)($pCard['icon_key'] ?? 'supplier')) ?>
                        </div>
                        <h3 class="coop-partner-title"><?= e($pCard['title'] ?? '') ?></h3>
                        <?php if (trim((string)($pCard['subtitle'] ?? '')) !== ''): ?>
                        <p class="coop-partner-desc"><?= eMultiline($pCard['subtitle']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($bullets)): ?>
                        <hr class="coop-partner-divider">
                        <ul class="coop-partner-list">
                            <?php foreach ($bullets as $bLine): ?>
                            <li class="coop-partner-item">
                                <span class="coop-check-badge" aria-hidden="true">
                                    <svg viewBox="0 0 16 16" fill="none">
                                        <path d="M3.8 8.3 6.7 11.2 12.4 5.2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <span><?= e($bLine) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Центральная колонка: 5 круглых этапов с вращающимися полукругами + форма заявки -->
                <div class="coop-center-col">
                    <?php if (!empty($coopSteps)): ?>
                    <ol class="coop-steps-track" aria-label="Этапы сотрудничества">
                        <?php
                        $totalSteps = count($coopSteps);
                        foreach ($coopSteps as $sIdx => $step):
                            $badge = trim((string)($step['badge_num'] ?? ''));
                            if ($badge === '') {
                                $badge = str_pad((string)($sIdx + 1), 2, '0', STR_PAD_LEFT);
                            }
                            $gradId = 'coopArcGrad_' . (int)$sIdx;
                        ?>
                        <li class="coop-step-unit" style="--step-idx: <?= (int)$sIdx ?>;">
                            <div class="coop-step-orbital">
                                <svg class="coop-step-loader-svg" viewBox="0 0 168 168" fill="none" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="<?= $gradId ?>" x1="-80" y1="-80" x2="80" y2="80" gradientUnits="userSpaceOnUse">
                                            <stop offset="0%" stop-color="#0284c7" stop-opacity="0.98"/>
                                            <stop offset="60%" stop-color="#38bdf8" stop-opacity="0.88"/>
                                            <stop offset="100%" stop-color="#93c5fd" stop-opacity="0.08"/>
                                        </linearGradient>
                                    </defs>
                                    <g transform="translate(84 84)">
                                        <circle cx="0" cy="0" r="78" class="coop-step-track-ring" stroke-width="1.4"/>
                                        <g class="coop-step-arc-rotor">
                                            <circle cx="0" cy="0" r="78" stroke="url(#<?= $gradId ?>)" stroke-width="3" stroke-linecap="round" stroke-dasharray="205 285"/>
                                            <circle cx="0" cy="0" r="78" class="coop-step-accent-arc" stroke-width="2.2" stroke-linecap="round" stroke-dasharray="36 454" stroke-dashoffset="-245"/>
                                        </g>
                                    </g>
                                </svg>

                                <div class="coop-step-circle">
                                    <div class="coop-step-icon" aria-hidden="true">
                                        <?= renderCooperationSvgIcon((string)($step['icon_key'] ?? 'doc')) ?>
                                    </div>
                                    <h3 class="coop-step-title"><?= e($step['title'] ?? '') ?></h3>
                                    <p class="coop-step-desc"><?= eMultiline($step['subtitle'] ?? '') ?></p>
                                </div>

                                <span class="coop-step-badge"><?= e($badge) ?></span>
                            </div>

                            <?php if ($sIdx < $totalSteps - 1): ?>
                            <span class="coop-step-arrow" aria-hidden="true">
                                <svg viewBox="0 0 16 24" fill="none">
                                    <path d="M4.5 4.5 11.5 12 4.5 19.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                            <?php endif; ?>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                    <?php endif; ?>

                    <!-- Нижняя карточка формы сотрудничества -->
                    <div class="coop-form-card">
                        <div class="coop-form-intro">
                            <div class="coop-form-handshake" aria-hidden="true">
                                <?= renderCooperationSvgIcon('handshake') ?>
                            </div>
                            <h3 class="coop-form-heading"><?= e($coopFormTitle) ?></h3>
                            <p class="coop-form-subtext"><?= eMultiline($coopFormSubtitle) ?></p>
                        </div>

                        <form id="coop_req_form" class="coop-form-body" action="/contacts.php" method="POST">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="send_feedback">
                            <input type="hidden" name="source" value="cooperation">
                            <div class="sr-only" aria-hidden="true">
                                <label for="coop_req_website">Не заполняйте это поле</label>
                                <input type="text" id="coop_req_website" name="website_url" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="coop-inputs-grid">
                                <label class="coop-input-field" for="coop_req_name">
                                    <span class="coop-input-icon" aria-hidden="true">
                                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="10" cy="6.5" r="3.2"/>
                                            <path d="M4 16.8c0-2.9 2.7-4.8 6-4.8s6 1.9 6 4.8"/>
                                        </svg>
                                    </span>
                                    <input type="text" id="coop_req_name" name="name" placeholder="Ваше имя *" required maxlength="150" autocomplete="name">
                                </label>

                                <label class="coop-input-field" for="coop_req_email">
                                    <span class="coop-input-icon" aria-hidden="true">
                                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="2.5" y="4.5" width="15" height="11" rx="2"/>
                                            <path d="m3.5 6 6.5 4.8L16.5 6"/>
                                        </svg>
                                    </span>
                                    <input type="email" id="coop_req_email" name="email" placeholder="Email *" required maxlength="150" autocomplete="email">
                                </label>

                                <label class="coop-input-field" for="coop_req_company">
                                    <span class="coop-input-icon" aria-hidden="true">
                                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3.5" y="3" width="9" height="14" rx="1.2"/>
                                            <path d="M12.5 8h4v9h-4M6.5 6.5h3M6.5 9.5h3M6.5 12.5h3"/>
                                        </svg>
                                    </span>
                                    <input type="text" id="coop_req_company" name="company" placeholder="Компания *" required maxlength="120" autocomplete="organization">
                                </label>

                                <label class="coop-input-field" for="coop_req_phone">
                                    <span class="coop-input-icon" aria-hidden="true">
                                        <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M16.2 13.6v2.1a1.4 1.4 0 0 1-1.5 1.4 13.8 13.8 0 0 1-6-2.1 13.5 13.5 0 0 1-4.2-4.2 13.8 13.8 0 0 1-2.1-6A1.4 1.4 0 0 1 3.8 3.3h2.1a1.4 1.4 0 0 1 1.4 1.2c.1.7.3 1.4.6 2a1.4 1.4 0 0 1-.3 1.5l-.9.9a11.2 11.2 0 0 0 4.2 4.2l.9-.9a1.4 1.4 0 0 1 1.5-.3c.6.3 1.3.5 2 .6a1.4 1.4 0 0 1 1.2 1.4Z"/>
                                        </svg>
                                    </span>
                                    <input type="tel" id="coop_req_phone" name="phone" placeholder="Телефон *" required maxlength="50" autocomplete="tel">
                                </label>
                            </div>

                            <label class="coop-input-field coop-input-field--textarea" for="coop_req_message">
                                <span class="coop-input-icon" aria-hidden="true">
                                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3.5 4.5h13a1.5 1.5 0 0 1 1.5 1.5v7.5a1.5 1.5 0 0 1-1.5 1.5H8l-4.5 3v-3.5A1.5 1.5 0 0 1 2 13.5V6a1.5 1.5 0 0 1 1.5-1.5Z"/>
                                        <path d="M6.5 8.5h7M6.5 11.5h4.5"/>
                                    </svg>
                                </span>
                                <textarea id="coop_req_message" name="message" rows="2" maxlength="3500" placeholder="Сообщение"></textarea>
                            </label>

                            <div id="coop_req_status" class="coop-form-status" role="status" aria-live="polite" hidden></div>

                            <div class="coop-form-footer">
                                <label class="coop-consent-label" for="coop_req_agreement">
                                    <input type="checkbox" id="coop_req_agreement" name="agreement" value="1" checked required>
                                    <span>Согласен с <a href="/privacy.php" target="_blank" rel="noopener">политикой конфиденциальности</a></span>
                                </label>

                                <button type="submit" id="coop_req_submit" class="coop-submit-btn">
                                    <span>Отправить заявку</span>
                                    <svg viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                        <path d="M3.8 9h10.4M10 4.8 14.2 9 10 13.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($hasRightCol): ?>
                <div class="coop-side-col coop-side-col--right">
                    <?php foreach ($coopRightCards as $pCard):
                        $bullets = splitTextLines((string)($pCard['bullets_text'] ?? ''));
                    ?>
                    <article class="coop-partner-card">
                        <div class="coop-partner-icon" aria-hidden="true">
                            <?= renderCooperationSvgIcon((string)($pCard['icon_key'] ?? 'integrator')) ?>
                        </div>
                        <h3 class="coop-partner-title"><?= e($pCard['title'] ?? '') ?></h3>
                        <?php if (trim((string)($pCard['subtitle'] ?? '')) !== ''): ?>
                        <p class="coop-partner-desc"><?= eMultiline($pCard['subtitle']) ?></p>
                        <?php endif; ?>

                        <?php if (!empty($bullets)): ?>
                        <hr class="coop-partner-divider">
                        <ul class="coop-partner-list">
                            <?php foreach ($bullets as $bLine): ?>
                            <li class="coop-partner-item">
                                <span class="coop-check-badge" aria-hidden="true">
                                    <svg viewBox="0 0 16 16" fill="none">
                                        <path d="M3.8 8.3 6.7 11.2 12.4 5.2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </span>
                                <span><?= e($bLine) ?></span>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($showArticlesSection && !empty($homeArticles)): ?>
    <!-- ==================== СЕКЦИЯ 4: СТАТЬИ ==================== -->
    <section class="home-articles-section" id="sec-articles" data-snap-title="Статьи">
        <div class="home-wide-container">
            <header class="hsec-head">
                <h2 class="hsec-title"><?= e($artHomeTitle) ?></h2>
                <p class="hsec-subtitle"><?= eMultiline($artHomeSubtitle) ?></p>
            </header>

            <div class="hsec-articles-toolbar">
                <label class="hsec-search-box" for="homeArticlesSearch">
                    <svg class="hsec-search-box__icon" viewBox="0 0 22 22" fill="none" aria-hidden="true">
                        <circle cx="9.8" cy="9.8" r="6.3" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M14.5 14.5 19 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <input type="search" id="homeArticlesSearch" class="hsec-search-box__input" placeholder="Поиск по статьям..." autocomplete="off" maxlength="100">
                </label>

                <label class="hsec-topic-box" for="homeArticlesTopic">
                    <svg class="hsec-topic-box__icon" viewBox="0 0 22 22" fill="none" aria-hidden="true">
                        <path d="M11 3.5 3.5 7.5 11 11.5l7.5-4L11 3.5Z" stroke="currentColor" stroke-width="1.65" stroke-linejoin="round"/>
                        <path d="M3.5 11.2 11 15.2l7.5-4" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M3.5 14.8 11 18.8l7.5-4" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <select id="homeArticlesTopic" class="hsec-topic-box__select" aria-label="Фильтр статей по теме">
                        <option value="">По теме</option>
                        <?php foreach ($homeArticleTopics as $topicItem): ?>
                        <option value="<?= e($topicItem) ?>"><?= e($topicItem) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <svg class="hsec-topic-box__chevron" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                        <path d="m3.5 5.2 3.5 3.6 3.5-3.6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </label>
            </div>

            <div class="hsec-articles-grid" id="homeArticlesGrid">
                <?php foreach ($homeArticles as $aIdx => $artItem): ?>
                <article class="hsec-article-card"
                         data-topic="<?= e($artItem['topic']) ?>"
                         data-search="<?= e(utf8ToLower($artItem['title'] . ' ' . $artItem['excerpt'] . ' ' . $artItem['topic'])) ?>"
                         <?= $aIdx >= 4 ? 'hidden' : '' ?>>
                    <a href="<?= e($artItem['url']) ?>" class="hsec-article-card__media" tabindex="-1" aria-hidden="true">
                        <img src="<?= e($artItem['image_url']) ?>" alt="" loading="lazy">
                    </a>
                    <div class="hsec-article-card__body">
                        <div class="hsec-article-card__meta">
                            <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                <rect x="2.2" y="3.2" width="11.6" height="10.6" rx="1.8" stroke="currentColor" stroke-width="1.35"/>
                                <path d="M2.2 6.4h11.6M5.4 1.8v2.4M10.6 1.8v2.4" stroke="currentColor" stroke-width="1.35" stroke-linecap="round"/>
                            </svg>
                            <span><?= e($artItem['date_label'] !== '' ? $artItem['date_label'] : $artItem['topic']) ?></span>
                        </div>
                        <h3 class="hsec-article-card__title">
                            <a href="<?= e($artItem['url']) ?>"><?= e($artItem['title']) ?></a>
                        </h3>
                        <p class="hsec-article-card__excerpt"><?= eMultiline($artItem['excerpt']) ?></p>
                        <div class="hsec-article-card__actions">
                            <a href="<?= e($artItem['url']) ?>" class="hsec-article-card__btn">
                                <span>Читать далее</span>
                                <svg viewBox="0 0 14 14" fill="none" aria-hidden="true">
                                    <path d="M5.2 3.2 8.8 7l-3.6 3.8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <div class="hsec-empty-msg" id="homeArticlesEmpty" hidden>
                <span>По выбранному запросу статьи не найдены.</span>
                <button type="button" class="hsec-reset-link" id="homeArticlesReset">Показать все публикации</button>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($showTermsSection && !empty($glossaryTerms)): ?>
    <!-- ==================== СЕКЦИЯ 5: СПРАВОЧНИК ТЕРМИНОВ ==================== -->
    <section class="home-terms-section" id="sec-terms" data-snap-title="Термины">
        <div class="home-wide-container">
            <header class="hsec-head">
                <h2 class="hsec-title"><?= e($termsHomeTitle) ?></h2>
                <p class="hsec-subtitle"><?= eMultiline($termsHomeSubtitle) ?></p>
            </header>

            <div class="hsec-terms-wrap">
                <label class="hsec-search-box hsec-search-box--wide" for="homeTermsSearch">
                    <svg class="hsec-search-box__icon" viewBox="0 0 22 22" fill="none" aria-hidden="true">
                        <circle cx="9.8" cy="9.8" r="6.3" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M14.5 14.5 19 19" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <input type="search" id="homeTermsSearch" class="hsec-search-box__input" placeholder="Поиск по терминам..." autocomplete="off" maxlength="100">
                </label>

                <div class="hsec-terms-alphabet" id="homeTermsAlphabet" role="toolbar" aria-label="Фильтр терминов по алфавиту">
                    <button type="button" class="hsec-alpha-btn is-active" data-letter="" aria-pressed="true" title="Показать все термины">Все</button>
                    <?php foreach ($glossaryAlphabet as $letter): ?>
                    <button type="button" class="hsec-alpha-btn" data-letter="<?= e($letter) ?>" aria-pressed="false"><?= e($letter) ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="hsec-terms-list" id="homeTermsList">
                    <?php foreach ($glossaryTerms as $tIdx => $tRow):
                        $termId = (int)($tRow['id'] ?? ($tIdx + 1));
                        $isInitiallyOpen = $requestedTermId > 0 ? ($termId === $requestedTermId) : ($tIdx === 0);
                    ?>
                    <article class="hsec-term-card<?= $isInitiallyOpen ? ' is-open' : '' ?>"
                             id="term-card-<?= $termId ?>"
                             data-term-id="<?= $termId ?>"
                             data-letter="<?= e($tRow['letter']) ?>"
                             data-search="<?= e(utf8ToLower(($tRow['term'] ?? '') . ' ' . ($tRow['definition'] ?? ''))) ?>">
                        <button type="button"
                                class="hsec-term-card__trigger"
                                aria-expanded="<?= $isInitiallyOpen ? 'true' : 'false' ?>"
                                aria-controls="term-body-<?= $termId ?>">
                            <span class="hsec-term-card__icon" aria-hidden="true">
                                <?= renderGlossarySvgIcon((string)($tRow['icon_key'] ?? 'book')) ?>
                            </span>
                            <span class="hsec-term-card__content">
                                <span class="hsec-term-card__title"><?= e($tRow['term'] ?? '') ?></span>
                                <span class="hsec-term-card__text" id="term-body-<?= $termId ?>"><?= eMultiline($tRow['definition'] ?? '') ?></span>
                            </span>
                            <span class="hsec-term-card__chevron" aria-hidden="true">
                                <svg viewBox="0 0 18 18" fill="none">
                                    <path d="m4.5 6.8 4.5 4.5 4.5-4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        </button>
                    </article>
                    <?php endforeach; ?>
                </div>

                <div class="hsec-empty-msg" id="homeTermsEmpty" hidden>
                    <span>На выбранную букву или запрос термины не найдены.</span>
                    <button type="button" class="hsec-reset-link" id="homeTermsReset">Показать все термины</button>
                </div>

                <div class="hsec-terms-footer">
                    <a href="<?= e($termsPdfHref) ?>"
                       class="hsec-pdf-btn"
                       <?= $termsPdfSetting !== '' ? 'download' : 'target="_blank" rel="noopener noreferrer"' ?>>
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M10 3.5v9m0 0-3.4-3.4M10 12.5l3.4-3.4M4 14.5v1.3a1.2 1.2 0 0 0 1.2 1.2h9.6a1.2 1.2 0 0 0 1.2-1.2v-1.3" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>Скачать справочник PDF</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($showContactsSection): ?>
    <!-- ==================== СЕКЦИЯ 6: КОНТАКТЫ ==================== -->
    <?php
    $isStandaloneContactsPage = false;
    require __DIR__ . '/includes/contacts-section-view.php';
    ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<script src="/assets/js/homeSections.js?version=<?= e($version_code) ?>"></script>
<script src="/assets/js/sectionSnap.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

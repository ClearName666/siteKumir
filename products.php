<?php
/**
 * Каталог оборудования и карточка товара (/products.php)
 * Витрина реализована по макету Figma 08_Каталог_оборудования с сохранением детальных страниц ?product=<slug>
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();
$showForm = ((int)getSetting($conn, 'form_view', 0) === 1);
$showPrice = ((int)getSetting($conn, 'price_view', 0) === 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest' && isset($_POST['phone'])) {
    header('Content-Type: application/json; charset=UTF-8');

    if (!empty($_POST['website_url'])) {
        echo json_encode(['status' => 'success', 'message' => 'Заявка успешно отправлена! Менеджер свяжется с вами.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!verifyCsrfToken()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Ошибка безопасности. Обновите страницу и попробуйте снова.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (empty($_POST['agreement'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Необходимо согласие с политикой конфиденциальности.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!checkRateLimit('public_kp_request', 5, 300)) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => 'Слишком много запросов. Пожалуйста, подождите пару минут.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (addProductRequest($conn, $_POST)) {
        echo json_encode(['status' => 'success', 'message' => 'Заявка успешно отправлена! Менеджер свяжется с вами.'], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Проверьте правильность заполнения полей (Имя, Телефон, Email).'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$category = isset($_GET['category']) && $_GET['category'] !== '' ? trim((string)$_GET['category']) : null;
$product = isset($_GET['product']) && $_GET['product'] !== '' ? trim((string)$_GET['product']) : null;

$categoryData = null;
$productData = null;
$notFoundMessage = '';

try {
    $allCategories = getProductCategories($conn);
} catch (Throwable $e) {
    $allCategories = [];
}

if ($product !== null) {
    try {
        $productData = getProductBySlug($conn, $product);
    } catch (Throwable $e) {
        $productData = null;
    }
    if ($productData) {
        try {
            $categoryData = getCategoryBySlug($conn, (string)($productData['category_slug'] ?? ''));
        } catch (Throwable $e) {
            $categoryData = null;
        }
    } else {
        http_response_code(404);
        $notFoundMessage = 'Запрошенный товар не найден. Ознакомьтесь с актуальным каталогом оборудования ниже.';
    }
} elseif ($category !== null) {
    try {
        $categoryData = getCategoryBySlug($conn, $category);
    } catch (Throwable $e) {
        $categoryData = null;
    }
    if (!$categoryData) {
        http_response_code(404);
        $notFoundMessage = 'Запрошенная категория не найдена. Показан полный каталог оборудования.';
    }
}

$catalogProducts = !$productData ? getCatalogShowcaseProducts($conn) : [];

$catalogHeading = trim((string)(getContentBlock($conn, 'catalog_page_title')['content'] ?? ''))
    ?: 'КАТАЛОГ ОБОРУДОВАНИЯ';
$catalogSubheading = trim((string)(getContentBlock($conn, 'catalog_page_subtitle')['content'] ?? ''))
    ?: 'Надёжное оборудование для умных решений';

// Диапазон фильтра цены (активен только при включённой настройке price_view и наличии числовых цен)
$sliderMinBound = 0;
$sliderMaxBound = 500000;
$hasAnyNumericPrice = false;
if ($showPrice) {
    foreach ($catalogProducts as $cp) {
        if ($cp['numeric_price'] !== null) {
            $hasAnyNumericPrice = true;
            if ((int)$cp['numeric_price'] > $sliderMaxBound) {
                $sliderMaxBound = (int)(ceil(((float)$cp['numeric_price']) / 50000) * 50000);
            }
        }
    }
}
$priceFilterInteractive = ($showPrice && $hasAnyNumericPrice);

// Начальный фильтр типа/категории при переходе по ?category=<slug>
$initialTypeValue = $categoryData && !$productData ? ('cat:' . (string)$categoryData['slug']) : '';
$initialTypeLabel = $categoryData && !$productData ? (string)$categoryData['name'] : 'Все типы';
$initialTypeIcon = $categoryData && !$productData ? 'category' : 'all';

$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$defaultSocialImage = (string)getSetting($conn, 'social_default_image', '');
$currentUrl = getCurrentUrl(false, true);
$baseUrl = getBaseUrl(true);
$faviconPath = (string)getSetting($conn, 'favicon_path', '');

if ($productData) {
    $pageTitle = $productData['name'] . ' — ' . $siteTitle;
    $rawDescription = $productData['description'] ?: ($productData['full_description'] ?? '');
    $pageDescription = truncateDescription($rawDescription, 160);
    $pageKeyword = strip_tags((string)$productData['name']);
    $prodImgClean = sanitizeAssetPath((string)($productData['image_path'] ?? ''));
    $pageImage = $prodImgClean !== '' ? ('/' . $prodImgClean) : ($defaultSocialImage ?: (string)getSetting($conn, 'logo_path', ''));
    $ogType = 'product';
    $canonicalUrl = $baseUrl . '/products.php?product=' . urlencode((string)$productData['slug']);
    $robotsDirective = 'index, follow, max-image-preview:large, max-snippet:-1';
    $ogPrice = ($showPrice && !empty($productData['price'])) ? number_format((float)$productData['price'], 0, '.', '') : null;
    $ogAvailability = !empty($productData['is_available']) ? 'in stock' : 'out of stock';
} elseif ($categoryData) {
    $pageTitle = $categoryData['name'] . ' — Каталог оборудования — ' . $siteTitle;
    $pageDescription = truncateDescription($categoryData['description'] ?: ('Оборудование категории ' . $categoryData['name']), 160);
    $pageKeyword = $categoryData['description'] ?: ('Оборудование категории ' . $categoryData['name']);
    $catImgClean = sanitizeAssetPath((string)($categoryData['image_path'] ?? ''));
    $pageImage = $catImgClean !== '' ? ('/' . $catImgClean) : ($defaultSocialImage ?: (string)getSetting($conn, 'logo_path', ''));
    $ogType = 'website';
    $canonicalUrl = $baseUrl . '/products.php?category=' . urlencode((string)$categoryData['slug']);
    $robotsDirective = 'index, follow, max-image-preview:large, max-snippet:-1';
} else {
    $pageTitle = 'Каталог оборудования — ' . $siteTitle;
    $pageDescription = $catalogSubheading;
    $pageKeyword = 'каталог оборудования НТЦ КУМИР, контроллеры, модемы, радиомодули, датчики, аскуэ';
    $pageImage = $defaultSocialImage ?: (string)getSetting($conn, 'logo_path', '');
    $ogType = 'website';
    $canonicalUrl = $baseUrl . '/products.php';
    $robotsDirective = $notFoundMessage !== '' ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1';
}

if ($pageDescription === '') {
    $pageDescription = 'Оборудование НТЦ КУМИР для автоматизации учёта энергоресурсов и диспетчеризации объектов.';
}

/**
 * Векторные иконки выпадающего фильтра «Тип оборудования» (Тепло / Газ / Вода / Электричество / Категория)
 */
function renderCatalogFilterTypeIcon(string $type): string {
    return match ($type) {
        'heat' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.8 10.6V4a1.8 1.8 0 0 0-3.6 0v6.6a3.2 3.2 0 1 0 3.6 0Z"/><circle cx="9" cy="13" r="1"/></svg>',
        'gas' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.4 2.3c.4 2.5-1.6 3.7-1.6 6a2.6 2.6 0 0 0 4.7 1.5c.4-1 .4-2.1.1-3.1 1.7 1.2 2.7 3.1 2.4 5.2a5.8 5.8 0 0 1-11.5-.8c0-3.5 2.7-5.8 5.9-8.8Z"/></svg>',
        'water' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 2.4S4 8 4 11.4a5 5 0 0 0 10 0C14 8 9 2.4 9 2.4Z"/></svg>',
        'electric' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.2 2.2 4.6 9.8h4.2l-.8 6 5.6-7.6H9.4l.8-6Z"/></svg>',
        'category' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="3.5" width="13" height="11" rx="2"/><path d="M2.5 7h13"/></svg>',
        default => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.6" y="2.6" width="5.2" height="5.2" rx="1.2"/><rect x="10.2" y="2.6" width="5.2" height="5.2" rx="1.2"/><rect x="2.6" y="10.2" width="5.2" height="5.2" rx="1.2"/><rect x="10.2" y="10.2" width="5.2" height="5.2" rx="1.2"/></svg>',
    };
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="keywords" content="<?= e($pageKeyword) ?>">
    <meta name="robots" content="<?= e($robotsDirective) ?>">
    <meta name="author" content="НТЦ КУМИР">
    <meta name="copyright" content="<?= date('Y') ?> <?= e($siteTitle) ?>">
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">

    <meta property="og:locale" content="ru_RU">
    <meta property="og:site_name" content="<?= e($siteTitle) ?>">
    <meta property="og:url" content="<?= e($currentUrl) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <?php if ($pageImage !== ''): ?>
    <meta property="og:image" content="<?= e($pageImage) ?>">
    <?php endif; ?>
    <meta property="og:type" content="<?= e($ogType) ?>">

    <?php if ($productData && !empty($ogPrice)): ?>
    <meta property="product:price:amount" content="<?= e($ogPrice) ?>">
    <meta property="product:price:currency" content="RUB">
    <meta property="product:availability" content="<?= e($ogAvailability) ?>">
    <?php if (!empty($productData['sku'])): ?>
    <meta property="product:retailer_item_id" content="<?= e($productData['sku']) ?>">
    <?php endif; ?>
    <?php endif; ?>

    <meta name="theme-color" content="#0b224e">
    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="/<?= e(ltrim($faviconPath, '/')) ?>" type="image/x-icon">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> – продукция" href="/rss.xml">

    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/home.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/products.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn, 'catalog-page')) ?>">
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <main class="products-page">
        <?php if ($productData):
            $detailImageClean = sanitizeAssetPath((string)($productData['image_path'] ?? ''));
        ?>
        <!-- ==================== ДЕТАЛЬНАЯ КАРТОЧКА ТОВАРА ==================== -->
        <div class="container">
            <div class="breadcrumbs-card">
                <div class="breadcrumbs">
                    <a href="/products.php">Каталог оборудования</a>
                    <?php if (!empty($productData['category_slug']) && !empty($productData['category_name'])): ?>
                    <span>→</span>
                    <a href="/products.php?category=<?= e(urlencode((string)$productData['category_slug'])) ?>"><?= e($productData['category_name']) ?></a>
                    <?php endif; ?>
                    <span>→</span>
                    <span><?= e($productData['name']) ?></span>
                </div>
            </div>

            <article class="product-detail-container">
                <div class="product-detail-header">
                    <h1 class="product-detail-title"><?= e($productData['name']) ?></h1>
                    <?php if (!empty($productData['category_name'])): ?>
                    <div class="product-category"><?= e($productData['category_name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="product-detail-layout">
                    <?php if ($detailImageClean !== ''): ?>
                    <div class="product-detail-image">
                        <div class="image-frame">
                            <img src="/<?= e($detailImageClean) ?>" alt="<?= e($productData['name']) ?>" loading="lazy">
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="product-sidebar-card">
                        <div class="product-price-value">
                            <?php if ($showPrice && !empty($productData['price']) && (float)$productData['price'] > 0): ?>
                                от <?= number_format((float)$productData['price'], 0, '.', ' ') ?> ₽
                            <?php else: ?>
                                Цена по запросу
                            <?php endif; ?>
                        </div>
                        <div class="product-availability"><?= !empty($productData['is_available']) ? 'В наличии' : 'Под заказ' ?></div>
                        <button type="button" class="request-button open-kp-modal" data-product="<?= e($productData['name']) ?>">
                            <span>Оформить заказ / КП →</span>
                        </button>
                    </div>
                </div>

                <?php if (!empty($productData['specifications_array'])): ?>
                <div class="product-specifications">
                    <h3 class="specifications-title">Характеристики</h3>
                    <ul class="specifications-list">
                        <?php foreach ($productData['specifications_array'] as $key => $value): ?>
                        <li>
                            <span class="spec-label"><?= e((string)$key) ?></span>
                            <span class="spec-value"><?= e((string)$value) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <?php if (!empty($productData['full_description'])): ?>
                <div class="product-full-description">
                    <h3 class="full-description-title">Описание</h3>
                    <div class="description-content"><?= $productData['full_description'] ?></div>
                </div>
                <?php elseif (!empty($productData['description'])): ?>
                <div class="product-full-description">
                    <h3 class="full-description-title">Описание</h3>
                    <div class="description-content"><p><?= eMultiline((string)$productData['description']) ?></p></div>
                </div>
                <?php endif; ?>

                <div class="offer-disclaimer-card">
                    <div class="offer-disclaimer">© Информация носит справочный характер и не является публичной офертой</div>
                </div>

                <div class="back-button-wrapper">
                    <a href="/products.php" class="back-button">← Назад в каталог оборудования</a>
                </div>
            </article>
        </div>

        <?php else: ?>
        <!-- ==================== ВИТРИНА «КАТАЛОГ ОБОРУДОВАНИЯ» (FIGMA 08) ==================== -->
        <div class="home-wide-container">
            <?php if ($notFoundMessage !== ''): ?>
            <div class="catalog-alert-banner" role="alert">
                <span><?= e($notFoundMessage) ?></span>
                <a href="/products.php">Сбросить адрес</a>
            </div>
            <?php endif; ?>

            <header class="catalog-head">
                <h1 class="catalog-title"><?= e($categoryData ? (string)$categoryData['name'] : $catalogHeading) ?></h1>
                <p class="catalog-subtitle"><?= eMultiline($categoryData && !empty($categoryData['description']) ? (string)$categoryData['description'] : $catalogSubheading) ?></p>
            </header>

            <!-- Верхняя панель 3 карточек фильтрации -->
            <section class="catalog-filters-bar" aria-label="Фильтры оборудования">
                <!-- 1. Тип оборудования (выпадающий список с иконками) -->
                <div class="cfilter-card cfilter-card--type">
                    <div class="cfilter-card__label">
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M3 5.5h14M3 10h14M3 14.5h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                            <circle cx="7" cy="5.5" r="1.8" fill="#ffffff" stroke="currentColor" stroke-width="1.5"/>
                            <circle cx="13" cy="10" r="1.8" fill="#ffffff" stroke="currentColor" stroke-width="1.5"/>
                            <circle cx="8.5" cy="14.5" r="1.8" fill="#ffffff" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                        <span>Тип оборудования</span>
                    </div>

                    <div class="ctype-dropdown" id="catalogTypeDropdown" data-selected="<?= e($initialTypeValue) ?>">
                        <button type="button"
                                class="ctype-dropdown__btn"
                                id="catalogTypeBtn"
                                aria-haspopup="listbox"
                                aria-expanded="false">
                            <span class="ctype-dropdown__current">
                                <span class="ctype-dropdown__icon" id="catalogTypeCurrentIcon"><?= renderCatalogFilterTypeIcon($initialTypeIcon) ?></span>
                                <span class="ctype-dropdown__text" id="catalogTypeCurrentText"><?= e($initialTypeLabel) ?></span>
                            </span>
                            <svg class="ctype-dropdown__chevron" viewBox="0 0 14 14" fill="none" aria-hidden="true">
                                <path d="m3.5 5.2 3.5 3.6 3.5-3.6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>

                        <ul class="ctype-dropdown__menu" id="catalogTypeMenu" role="listbox" aria-label="Выберите тип оборудования" hidden>
                            <?php
                            $typeOptions = [
                                ['val' => '',             'label' => 'Все типы',      'icon' => 'all'],
                                ['val' => 'res:heat',     'label' => 'Тепло',         'icon' => 'heat'],
                                ['val' => 'res:gas',      'label' => 'Газ',           'icon' => 'gas'],
                                ['val' => 'res:water',    'label' => 'Вода',          'icon' => 'water'],
                                ['val' => 'res:electric', 'label' => 'Электричество', 'icon' => 'electric'],
                            ];
                            foreach ($typeOptions as $tOpt):
                                $isOptSelected = ($initialTypeValue === $tOpt['val']);
                            ?>
                            <li role="option"
                                tabindex="-1"
                                class="ctype-dropdown__option<?= $isOptSelected ? ' is-selected' : '' ?>"
                                aria-selected="<?= $isOptSelected ? 'true' : 'false' ?>"
                                data-value="<?= e($tOpt['val']) ?>"
                                data-label="<?= e($tOpt['label']) ?>">
                                <span class="ctype-opt-icon"><?= renderCatalogFilterTypeIcon($tOpt['icon']) ?></span>
                                <span><?= e($tOpt['label']) ?></span>
                            </li>
                            <?php endforeach; ?>

                            <?php if (!empty($allCategories)): ?>
                            <li class="ctype-dropdown__divider" role="separator" aria-hidden="true"></li>
                            <?php foreach ($allCategories as $catOpt):
                                $catVal = 'cat:' . (string)($catOpt['slug'] ?? '');
                                $isCatSelected = ($initialTypeValue === $catVal);
                            ?>
                            <li role="option"
                                tabindex="-1"
                                class="ctype-dropdown__option<?= $isCatSelected ? ' is-selected' : '' ?>"
                                aria-selected="<?= $isCatSelected ? 'true' : 'false' ?>"
                                data-value="<?= e($catVal) ?>"
                                data-label="<?= e((string)$catOpt['name']) ?>">
                                <span class="ctype-opt-icon"><?= renderCatalogFilterTypeIcon('category') ?></span>
                                <span><?= e((string)$catOpt['name']) ?></span>
                            </li>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <!-- 2. Сегмент (чипы быстрого отбора) -->
                <div class="cfilter-card cfilter-card--segment">
                    <div class="cfilter-card__label">
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <circle cx="10" cy="6.5" r="2.7" stroke="currentColor" stroke-width="1.5"/>
                            <circle cx="4.8" cy="7.8" r="2.1" stroke="currentColor" stroke-width="1.4"/>
                            <circle cx="15.2" cy="7.8" r="2.1" stroke="currentColor" stroke-width="1.4"/>
                            <path d="M5.2 15.8c0-2.3 2.1-3.8 4.8-3.8s4.8 1.5 4.8 3.8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                            <path d="M1.8 15.6c0-1.7 1.3-2.9 3.1-3.1M18.2 15.6c0-1.7-1.3-2.9-3.1-3.1" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                        </svg>
                        <span>Сегмент</span>
                    </div>

                    <div class="csegment-chips" id="catalogSegmentChips" role="group" aria-label="Фильтр по сегменту">
                        <button type="button" class="csegment-chip" data-segment="snt" aria-pressed="false">СНТ</button>
                        <button type="button" class="csegment-chip" data-segment="budget" aria-pressed="false">Бюджетные организации</button>
                        <button type="button" class="csegment-chip" data-segment="enterprise" aria-pressed="false">Предприятия</button>
                        <button type="button" class="csegment-chip" data-segment="utility" aria-pressed="false">ЖКХ</button>
                    </div>
                </div>

                <!-- 3. Цена (двухползунковый диапазон либо статус «По запросу») -->
                <div class="cfilter-card cfilter-card--price">
                    <div class="cfilter-card__label">
                        <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <ellipse cx="10" cy="5.5" rx="6.2" ry="2.4" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M3.8 5.5V10c0 1.3 2.8 2.4 6.2 2.4s6.2-1.1 6.2-2.4V5.5" stroke="currentColor" stroke-width="1.5"/>
                            <path d="M3.8 10v4.5c0 1.3 2.8 2.4 6.2 2.4s6.2-1.1 6.2-2.4V10" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                        <span>Цена</span>
                    </div>

                    <?php if ($priceFilterInteractive): ?>
                    <div class="cprice-range"
                         id="catalogPriceFilter"
                         data-enabled="1"
                         data-min="<?= (int)$sliderMinBound ?>"
                         data-max="<?= (int)$sliderMaxBound ?>">
                        <div class="cprice-range__track-wrap">
                            <div class="cprice-range__rail"></div>
                            <div class="cprice-range__fill" id="catalogPriceFill"></div>
                            <input type="range"
                                   id="catalogPriceMin"
                                   class="cprice-range__input"
                                   min="<?= (int)$sliderMinBound ?>"
                                   max="<?= (int)$sliderMaxBound ?>"
                                   step="5000"
                                   value="<?= (int)$sliderMinBound ?>"
                                   aria-label="Минимальная цена">
                            <input type="range"
                                   id="catalogPriceMax"
                                   class="cprice-range__input"
                                   min="<?= (int)$sliderMinBound ?>"
                                   max="<?= (int)$sliderMaxBound ?>"
                                   step="5000"
                                   value="<?= (int)$sliderMaxBound ?>"
                                   aria-label="Максимальная цена">
                        </div>
                        <div class="cprice-range__labels">
                            <span id="catalogPriceMinLabel">от <?= number_format($sliderMinBound > 0 ? $sliderMinBound : 10000, 0, '.', ' ') ?> ₽</span>
                            <span id="catalogPriceMaxLabel">до <?= number_format($sliderMaxBound, 0, '.', ' ') ?> ₽</span>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="cprice-range cprice-range--request" id="catalogPriceFilter" data-enabled="0">
                        <div class="cprice-range__track-wrap" aria-hidden="true">
                            <div class="cprice-range__rail"></div>
                            <div class="cprice-range__fill cprice-range__fill--full"></div>
                        </div>
                        <div class="cprice-range__labels">
                            <span>По запросу</span>
                            <span class="cprice-range__note">расчёт КП под объект</span>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Сетка 3x2 карточек оборудования -->
            <section class="catalog-cards-grid" id="catalogCardsGrid" aria-label="Список оборудования">
                <?php
                $initiallyVisible = 0;
                foreach ($catalogProducts as $pItem):
                    $catSlug = (string)($pItem['category_slug'] ?? '');
                    $matchesInitialCat = (!$categoryData) || ($catSlug === (string)$categoryData['slug']);
                    $shouldShowInitial = ($matchesInitialCat && $initiallyVisible < 6);
                    if ($shouldShowInitial) {
                        $initiallyVisible++;
                    }
                    $slug = trim((string)($pItem['slug'] ?? ''));
                    $detailHref = $slug !== '' ? ('/products.php?product=' . rawurlencode($slug)) : '#';
                    $hasPriceAttr = ($showPrice && $pItem['numeric_price'] !== null);
                ?>
                <article class="catalog-item-card"
                         data-category="<?= e($catSlug) ?>"
                         data-resources="<?= e(implode(',', $pItem['resource_types'] ?? [])) ?>"
                         data-segments="<?= e(implode(',', $pItem['segments_list'] ?? [])) ?>"
                         <?= $hasPriceAttr ? ('data-price="' . e((string)((int)$pItem['numeric_price'])) . '"') : '' ?>
                         <?= $shouldShowInitial ? '' : 'hidden' ?>>
                    <div class="catalog-item-card__top">
                        <a href="<?= e($detailHref) ?>" class="catalog-item-card__photo" tabindex="-1" aria-hidden="true">
                            <img src="<?= e((string)$pItem['image_url']) ?>" alt="" loading="lazy">
                        </a>
                        <div class="catalog-item-card__info">
                            <h2 class="catalog-item-card__title">
                                <?php if ($slug !== ''): ?>
                                <a href="<?= e($detailHref) ?>"><?= e((string)$pItem['name']) ?></a>
                                <?php else: ?>
                                <span><?= e((string)$pItem['name']) ?></span>
                                <?php endif; ?>
                            </h2>
                            <p class="catalog-item-card__desc"><?= e((string)$pItem['clean_description']) ?></p>
                        </div>
                    </div>

                    <?php if (!empty($pItem['card_badges'])): ?>
                    <ul class="catalog-item-card__badges" aria-label="Ключевые особенности">
                        <?php foreach ($pItem['card_badges'] as $bItem): ?>
                        <li class="catalog-mini-badge">
                            <span class="catalog-mini-badge__icon" aria-hidden="true">
                                <?= renderCatalogBadgeIcon((string)($bItem['icon'] ?? 'shield')) ?>
                            </span>
                            <span class="catalog-mini-badge__text"><?= e((string)($bItem['label'] ?? '')) ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>

                    <div class="catalog-item-card__footer">
                        <div class="catalog-item-card__price">
                            <?php if ($hasPriceAttr): ?>
                                <span class="catalog-item-card__price-from">от</span>
                                <strong><?= number_format((float)$pItem['numeric_price'], 0, '.', ' ') ?> ₽</strong>
                            <?php else: ?>
                                <strong class="catalog-item-card__price-req">По запросу</strong>
                            <?php endif; ?>
                        </div>

                        <button type="button"
                                class="catalog-cart-btn open-kp-modal"
                                data-product="<?= e((string)$pItem['name']) ?>">
                            <svg viewBox="0 0 18 18" fill="none" aria-hidden="true">
                                <circle cx="7.2" cy="15" r="1.3" fill="currentColor"/>
                                <circle cx="13.5" cy="15" r="1.3" fill="currentColor"/>
                                <path d="M2 3h2.2l1.6 8.2a1.2 1.2 0 0 0 1.2 1h6.6a1.2 1.2 0 0 0 1.2-.9L16 5.5H4.8" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <span>В корзину</span>
                        </button>
                    </div>
                </article>
                <?php endforeach; ?>
            </section>

            <div class="catalog-empty-state" id="catalogEmptyState" <?= $initiallyVisible === 0 ? '' : 'hidden' ?>>
                <p>По выбранным параметрам фильтра оборудование не найдено.</p>
                <button type="button" class="catalog-reset-btn" id="catalogResetBtn">Сбросить фильтры</button>
            </div>

            <!-- Нижняя панель пагинации + кнопка «Показать все» -->
            <div class="catalog-bottom-bar" id="catalogBottomBar">
                <div class="catalog-bottom-spacer" aria-hidden="true"></div>

                <nav class="catalog-pagination" id="catalogPagination" aria-label="Страницы каталога"></nav>

                <div class="catalog-showall-wrap">
                    <button type="button" class="catalog-showall-btn" id="catalogShowAllBtn" aria-pressed="false">
                        <svg viewBox="0 0 18 18" fill="none" aria-hidden="true">
                            <path d="M3 5h12M3 9h12M3 13h12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                        </svg>
                        <span id="catalogShowAllText">Показать все</span>
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <!-- Модальное окно заказа оборудования / запроса КП (сохраняет заявку в product_requests) -->
    <div id="kpModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="kpModalHeading">
        <div class="modal-content">
            <button type="button" class="close-modal" aria-label="Закрыть окно">&times;</button>
            <div class="modal-header">
                <h3 id="kpModalHeading">Оформление заказа / запрос КП</h3>
                <p id="modalProductName">Товар: <?= e($productData['name'] ?? '') ?></p>
            </div>
            <form id="kpForm" class="modal-form" action="/products.php" method="POST">
                <?= csrfField() ?>
                <div class="sr-only" aria-hidden="true">
                    <label for="kp_website_url">Не заполняйте это поле</label>
                    <input type="text" id="kp_website_url" name="website_url" tabindex="-1" autocomplete="off">
                </div>
                <input type="hidden" name="product_name" id="kpProductInput" value="<?= e($productData['name'] ?? '') ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="kp_name">Ваше имя *</label>
                        <input type="text" id="kp_name" name="name" placeholder="Иван Иванов" required maxlength="150" autocomplete="name">
                    </div>
                    <div class="form-group">
                        <label for="kp_phone">Телефон *</label>
                        <input type="tel" id="kp_phone" name="phone" placeholder="+7 (___) ___-__-__" required maxlength="50" autocomplete="tel">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="kp_email">Email</label>
                        <input type="email" id="kp_email" name="email" placeholder="example@mail.ru" maxlength="150" autocomplete="email">
                    </div>
                    <div class="form-group">
                        <label for="kp_quantity">Количество (шт.)</label>
                        <input type="number" id="kp_quantity" name="quantity" value="1" min="1" max="10000">
                    </div>
                </div>

                <div class="form-group">
                    <label for="kp_message">Комментарий к заказу</label>
                    <textarea id="kp_message" name="message" rows="3" maxlength="3000" placeholder="Укажите дополнительные пожелания или реквизиты организации"></textarea>
                </div>

                <div id="kpFormStatus" class="kp-form-status" role="status" aria-live="polite" hidden></div>

                <div class="custom-checkbox-wrapper">
                    <label class="custom-checkbox-label" for="kp_agreement">
                        <input type="checkbox" id="kp_agreement" name="agreement" value="1" checked required>
                        <span class="label-text">Я согласен с <a href="/privacy.php" target="_blank" rel="noopener noreferrer">политикой конфиденциальности</a> *</span>
                    </label>
                </div>

                <button type="submit" class="submit-kp-btn">Отправить заявку</button>
                <p class="form-note">* — поля, обязательные для заполнения</p>
            </form>
        </div>
    </div>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>
    <script src="/assets/js/products.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

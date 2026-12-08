<?php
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

    if (!checkRateLimit('public_kp_request', 5, 300)) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => 'Слишком много запросов. Пожалуйста, подождите пару минут.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (addProductRequest($conn, $_POST)) {
        echo json_encode(['status' => 'success', 'message' => 'Заявка успешно отправлена! Менеджер свяжется с вами.'], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Проверьте правильность заполнения полей (Имя, Телефон, Email).'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$category = isset($_GET['category']) && $_GET['category'] !== '' ? (string)$_GET['category'] : null;
$product = isset($_GET['product']) && $_GET['product'] !== '' ? (string)$_GET['product'] : null;

$categoryData = null;
$productData = null;
$productsList = [];
$allCategories = [];

if ($product !== null) {
    $productData = getProductBySlug($conn, $product);
    if ($productData) {
        $categoryData = getCategoryBySlug($conn, (string)$productData['category_slug']);
        $relatedProducts = getRelatedProducts($conn, (int)$productData['id'], (int)$productData['category_id'], 3);
    } else {
        http_response_code(404);
        $allCategories = getProductCategories($conn);
    }
} elseif ($category !== null) {
    $categoryData = getCategoryBySlug($conn, $category);
    if ($categoryData) {
        $productsList = getProductsByCategory($conn, (int)$categoryData['id']);
    } else {
        http_response_code(404);
        $allCategories = getProductCategories($conn);
    }
} else {
    $allCategories = getProductCategories($conn);
}

$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$defaultSocialImage = (string)getSetting($conn, 'social_default_image', '');
$currentUrl = getCurrentUrl(false, true);
$baseUrl = getBaseUrl(true);
$faviconPath = (string)getSetting($conn, 'favicon_path', '');

if ($productData) {
    $pageTitle = $productData['name'] . ' - ' . $siteTitle;
    $rawDescription = $productData['description'] ?: ($productData['full_description'] ?? '');
    $pageDescription = truncateDescription($rawDescription, 160);
    $pageKeyword = strip_tags((string)$productData['name']);
    $pageImage = !empty($productData['image_path']) ? $productData['image_path'] : ($defaultSocialImage ?: (string)getSetting($conn, 'logo_path', ''));
    $ogType = 'product';
    $canonicalUrl = $baseUrl . '/products.php?product=' . urlencode((string)$productData['slug']);
    $robotsDirective = 'index, follow, max-image-preview:large, max-snippet:-1';
    $ogPrice = !empty($productData['price']) ? number_format((float)$productData['price'], 0, '.', '') : null;
    $ogAvailability = !empty($productData['is_available']) ? 'in stock' : 'out of stock';
} elseif ($categoryData) {
    $pageTitle = $categoryData['name'] . ' - Продукция - ' . $siteTitle;
    $pageDescription = truncateDescription($categoryData['description'] ?: ('Оборудование категории ' . $categoryData['name']), 160);
    $pageKeyword = $categoryData['description'] ?: ('Оборудование категории ' . $categoryData['name']);
    $pageImage = !empty($categoryData['image_path']) ? $categoryData['image_path'] : ($defaultSocialImage ?: (string)getSetting($conn, 'logo_path', ''));
    $ogType = 'website';
    $canonicalUrl = $baseUrl . '/products.php?category=' . urlencode((string)$categoryData['slug']);
    $robotsDirective = 'index, follow, max-image-preview:large, max-snippet:-1';
} else {
    $pageTitle = 'Продукция - ' . $siteTitle;
    $pageDescription = 'Оборудование и решения для автоматизации учета энергоресурсов';
    $pageKeyword = 'продукция НТЦ КУМИР, оборудование, аскуэ, модемы, счетчики';
    $pageImage = $defaultSocialImage ?: (string)getSetting($conn, 'logo_path', '');
    $ogType = 'website';
    $canonicalUrl = $baseUrl . '/products.php';
    $robotsDirective = 'index, follow, max-image-preview:large, max-snippet:-1';
}

if ($pageDescription === '') {
    $pageDescription = 'Оборудование НТЦ КУМИР для автоматизации учёта энергоресурсов. Полные характеристики и цены.';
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
    <meta property="og:image" content="<?= e($pageImage) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <?php if ($productData && !empty($ogPrice)): ?>
    <meta property="product:price:amount" content="<?= e($ogPrice) ?>">
    <meta property="product:price:currency" content="RUB">
    <meta property="product:availability" content="<?= e($ogAvailability) ?>">
    <?php if (!empty($productData['sku'])): ?>
        <meta property="product:retailer_item_id" content="<?= e($productData['sku']) ?>">
    <?php endif; ?>
    <?php endif; ?>
    <meta name="theme-color" content="#ffffff">
    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="<?= e($faviconPath) ?>" type="image/x-icon">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> – продукция" href="/rss.xml">
    <link rel="stylesheet" href="/assets/css/products.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn)) ?>">
    <?php include $headerPath; ?>
    <section class="products-page">
        <div class="container">
            <?php if ($productData): ?>
                <div class="breadcrumbs-card">
                    <div class="breadcrumbs">
                        <a href="products.php">Продукция</a>
                        <span>→</span>
                        <a href="products.php?category=<?= e(urlencode((string)$productData['category_slug'])) ?>"><?= e($productData['category_name']) ?></a>
                        <span>→</span>
                        <span><?= e($productData['name']) ?></span>
                    </div>
                </div>

                <article class="product-detail-container">
                    <div class="product-detail-header">
                        <h1 class="product-detail-title"><?= e($productData['name']) ?></h1>
                        <div class="product-category"><?= e($productData['category_name']) ?></div>
                    </div>

                    <div class="product-detail-layout">
                        <div class="product-detail-image">
                            <?php if (!empty($productData['image_path'])): ?>
                                <div class="image-frame">
                                    <img src="<?= e($productData['image_path']) ?>" alt="<?= e($productData['name']) ?>" loading="lazy">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="product-sidebar-card">
                        <div class="product-price-value"><?php if ($showPrice && !empty($productData['price'])) echo number_format((float)$productData['price'], 0, '.', ' ') . ' ₽'; ?></div>
                        <div class="product-availability"><?= $productData['is_available'] ? 'В наличии' : 'Под заказ' ?></div>
                        <?php if ($showForm): ?>
                            <button type="button" class="request-button open-kp-modal" data-product="<?= e($productData['name']) ?>">Запросить КП →</button>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($productData['specifications_array'])): ?>
                        <div class="product-specifications">
                            <h3 class="specifications-title">Характеристики</h3>
                            <ul class="specifications-list">
                                <?php foreach ($productData['specifications_array'] as $key => $value): ?>
                                    <li><span class="spec-label"><?= e($key) ?></span><span class="spec-value"><?= e($value) ?></span></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($productData['full_description'])): ?>
                        <div class="product-full-description">
                            <h3 class="full-description-title">Описание</h3>
                            <div class="description-content"><?= $productData['full_description'] ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="offer-disclaimer-card">
                        <div class="offer-disclaimer">© Не является публичной офертой</div>
                    </div>

                    <div class="back-button-wrapper">
                        <a href="products.php?category=<?= e(urlencode((string)$productData['category_slug'])) ?>" class="back-button">← Назад к категории</a>
                    </div>
                </article>

            <?php elseif ($categoryData): ?>
                <div class="breadcrumbs-card">
                    <div class="breadcrumbs">
                        <a href="products.php">Продукция</a>
                        <span>→</span>
                        <span><?= e($categoryData['name']) ?></span>
                    </div>
                </div>

                <header class="page-header">
                    <h1 class="page-title"><?= e($categoryData['name']) ?></h1>
                    <?php if (!empty($categoryData['description'])): ?>
                        <p class="page-description"><?= e($categoryData['description']) ?></p>
                    <?php endif; ?>
                </header>

                <?php if (!empty($productsList)): ?>
                    <div class="products-grid categories-grid" id="productsGrid">
                        <?php foreach ($productsList as $index => $productItem): ?>
                            <div class="product-card category-card" data-index="<?= (int)$index ?>">
                                <a href="products.php?product=<?= e(urlencode((string)$productItem['slug'])) ?>" class="product-link category-link">
                                    <div class="product-image-wrapper category-image">
                                        <?php if (!empty($productItem['image_path'])): ?>
                                            <img src="<?= e($productItem['image_path']) ?>" alt="<?= e($productItem['name']) ?>" class="product-image" loading="lazy">
                                        <?php endif; ?>
                                        <div class="product-overlay-info">
                                            <?php if ($showPrice && !empty($productItem['price'])): ?>
                                                <div class="product-price-overlay"><?= number_format((float)$productItem['price'], 0, '.', ' ') ?> ₽</div>
                                            <?php endif; ?>
                                            <div class="product-availability-overlay"><?= $productItem['is_available'] ? 'В наличии' : 'Под заказ' ?></div>
                                            <?php if ($showForm): ?>
                                                <button type="button" class="request-button-overlay open-kp-modal" data-product="<?= e($productItem['name']) ?>">Запросить КП</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="product-content category-content">
                                        <h3 class="product-name category-name"><?= e($productItem['name']) ?></h3>
                                        <?php if (!empty($productItem['description'])): ?>
                                            <p class="product-description category-description"><?= e($productItem['description']) ?></p>
                                        <?php endif; ?>
                                        <span class="product-action category-action">Подробнее →</span>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><p>Товары в этой категории скоро будут добавлены.</p></div>
                <?php endif; ?>

            <?php else: ?>
                <header class="page-header">
                    <h1 class="page-title">Продукция</h1>
                    <p class="page-description">Оборудование и решения для автоматизации учета энергоресурсов</p>
                </header>
                <?php if (!empty($allCategories)): ?>
                    <div class="categories-grid">
                        <?php foreach ($allCategories as $categoryItem): ?>
                            <div class="category-card" data-category="<?= e($categoryItem['slug']) ?>">
                                <a href="products.php?category=<?= e(urlencode((string)$categoryItem['slug'])) ?>" class="category-link">
                                    <?php if (!empty($categoryItem['image_path'])): ?>
                                        <div class="category-image"><img src="<?= e($categoryItem['image_path']) ?>" alt="<?= e($categoryItem['name']) ?>" loading="lazy"></div>
                                    <?php endif; ?>
                                    <div class="category-content">
                                        <h3 class="category-name"><?= e($categoryItem['name']) ?></h3>
                                        <?php if (!empty($categoryItem['description'])): ?>
                                            <p class="category-description"><?= e($categoryItem['description']) ?></p>
                                        <?php endif; ?>
                                        <span class="category-action">Смотреть товары →</span>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state"><p>Категории продукции скоро будут добавлены.</p></div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($showForm): ?>
    <div id="kpModal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="modal-header">
                <h3>Запрос коммерческого предложения</h3>
                <p id="modalProductName">Товар: <?= e($productData['name'] ?? '') ?></p>
            </div>
            <form id="kpForm" class="modal-form">
                <?= csrfField() ?>
                <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                    <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                </div>
                <input type="hidden" name="product_name" id="kpProductInput" value="<?= e($productData['name'] ?? '') ?>">
                <div class="form-row">
                    <div class="form-group"><label for="kp_name">Ваше имя *</label><input type="text" id="kp_name" name="name" placeholder="Иван Иванов" required></div>
                    <div class="form-group"><label for="kp_phone">Телефон *</label><input type="tel" id="kp_phone" name="phone" placeholder="+7 (___) ___-__-__" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label for="kp_email">Email</label><input type="email" id="kp_email" name="email" placeholder="example@mail.ru"></div>
                    <div class="form-group"><label for="kp_quantity">Количество (шт.)</label><input type="number" id="kp_quantity" name="quantity" value="1" min="1"></div>
                </div>
                <div class="form-group"><label for="kp_message">Комментарий к заказу</label><textarea id="kp_message" name="message" rows="3" placeholder="Укажите дополнительные пожелания или реквизиты организации"></textarea></div>
                <div class="custom-checkbox-wrapper">
                    <label class="custom-checkbox-label">
                        <input type="checkbox" name="agreement" required>
                        <span class="checkmark"></span>
                        <span class="label-text">Я согласен с <a href="/privacy.php" target="_blank" rel="noopener noreferrer">политикой конфиденциальности</a> *</span>
                    </label>
                </div>
                <button type="submit" class="submit-kp-btn">Отправить запрос</button>
                <p class="form-note">* — поля, обязательные для заполнения</p>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php include $footerPath; ?>
    <script src="/assets/js/products.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

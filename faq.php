<?php

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();
$showForm = ((int)getSetting($conn, 'form_view', 0) === 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
    header('Content-Type: application/json; charset=UTF-8');

    if (!empty($_POST['website_url'])) {
        echo json_encode(['status' => 'success', 'message' => 'Вопрос отправлен и появится после модерации!'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!verifyCsrfToken()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Ошибка безопасности. Обновите страницу и попробуйте снова.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!checkRateLimit('public_faq', 5, 300)) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => 'Слишком много запросов. Пожалуйста, подождите несколько минут.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $name     = cleanText($_POST['name'] ?? '');
    $email    = cleanText($_POST['email'] ?? '');
    $category = cleanText($_POST['category'] ?? 'Общее') ?: 'Общее';
    $question = cleanText($_POST['question'] ?? '');

    if ($name === '' || $email === '' || $question === '') {
        echo json_encode(['status' => 'error', 'message' => 'Заполните все обязательные поля!'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        echo json_encode(['status' => 'error', 'message' => 'Укажите корректный Email-адрес!'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (addFAQQuestion($conn, $name, $email, $category, $question)) {
        echo json_encode(['status' => 'success', 'message' => 'Вопрос отправлен и появится после модерации!'], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Ошибка базы данных.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$categories = getFAQCategories($conn);
$selectedCategory = isset($_GET['category']) && $_GET['category'] !== '' ? cleanText($_GET['category']) : null;
$faqItems = getFAQ($conn, $selectedCategory);

$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$pageTitle = 'Вопросы и сотрудничество - ' . $siteTitle;
$pageDescription = 'Вопросы и ответы по оборудованию, программным решениям и условиям сотрудничества с НТЦ КУМИР.';
$pageKeyword = 'помощь НТЦ КУМИР, поддержка АСКУЭ, настройка модема M32, вопросы по телеметрии, инструкция кумир, как подключить счетчик, технические вопросы ЖКХ, база знаний НТЦ КУМИР, обслуживание подстанций вопросы, FAQ автоматизация';

$defaultSocialImage = (string)getSetting($conn, 'social_default_image', '');
$ogImage = $defaultSocialImage !== '' ? $defaultSocialImage : (string)getSetting($conn, 'logo_path', '');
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
    <meta name="author" content="НТЦ КУМИР">
    <meta name="copyright" content="<?= date('Y') ?> <?= e($siteTitle) ?>">
    <link rel="canonical" href="<?= e($currentUrl) ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:locale" content="ru_RU">
    <meta property="og:site_name" content="<?= e($siteTitle) ?>">
    <meta property="og:url" content="<?= e($currentUrl) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:type" content="website">

    <meta name="theme-color" content="#ffffff">

    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="<?= e($faviconPath) ?>" type="image/x-icon">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> – Часто задаваемые вопросы" href="/rss.xml">

    <!-- Стили -->
    <link rel="stylesheet" href="/assets/css/faq.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn)) ?>">
    <?php include $headerPath; ?>

    <section class="faq-page">
        <div class="container">
            <header class="page-header">
                <h1 class="page-title">Вопросы и сотрудничество</h1>
                <p class="page-description">Ответы на частые вопросы по оборудованию, внедрению решений и партнёрству</p>
            </header>

            <?php if (!empty($categories)): ?>
                <section class="categories-section">
                    <h2 class="categories-title">Категории вопросов</h2>
                    <div class="categories-grid">
                        <a href="faq.php" style="margin-top: 5px;" class="category-btn all <?= !$selectedCategory ? 'active' : '' ?>">
                            Все вопросы
                        </a>
                        <?php foreach ($categories as $category): ?>
                            <a href="faq.php?category=<?= e(urlencode($category)) ?>"
                               class="category-btn <?= $selectedCategory === $category ? 'active' : '' ?>">
                                <?= e($category) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <section class="faq-section">
                <?php if (!empty($faqItems)): ?>
                    <?php renderFAQ($faqItems, true); ?>
                <?php else: ?>
                    <div style="text-align: center; padding: 4rem 1rem;">
                        <p style="font-size: 1.125rem; color: var(--site-muted, #64748b);">Вопросы в выбранной категории скоро будут добавлены.</p>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($showForm): ?>
            <section class="question-form-section">
                <h2 class="form-title">Задайте свой вопрос</h2>
                <form class="question-form" id="questionForm">
                    <?= csrfField() ?>
                    <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="question_name">Ваше имя *</label>
                        <input type="text" id="question_name" name="name" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="question_email">Email *</label>
                        <input type="email" id="question_email" name="email" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="question_category">Категория вопроса</label>
                        <select id="question_category" name="category" class="form-input">
                            <option value="">Выберите категорию</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= e($category) ?>"><?= e($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="question_text">Ваш вопрос *</label>
                        <textarea id="question_text" name="question" class="form-textarea" required></textarea>
                    </div>

                    <div class="custom-checkbox-wrapper">
                        <label class="custom-checkbox-label">
                            <input type="checkbox" name="agreement" required>
                            <span class="checkmark"></span>
                            <span class="label-text">
                                Я согласен с <a href="/privacy.php" target="_blank" rel="noopener noreferrer">политикой конфиденциальности</a> *
                            </span>
                        </label>
                    </div>

                    <button type="submit" class="submit-btn">Задать вопрос</button>
                </form>
            </section>
            <?php endif; ?>
        </div>
    </section>

    <?php include $footerPath; ?>
    <script src="/assets/js/faq.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

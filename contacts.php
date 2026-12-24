<?php

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_feedback') {
    header('Content-Type: application/json; charset=UTF-8');
    requirePublicFormsEnabled($conn);

    // Honeypot от спам-ботов
    if (!empty($_POST['website_url'])) {
        echo json_encode(['status' => 'success', 'message' => 'Сообщение успешно отправлено!'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!verifyCsrfToken()) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Ошибка безопасности. Обновите страницу и попробуйте снова.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!checkRateLimit('public_feedback', 5, 300)) {
        http_response_code(429);
        echo json_encode(['status' => 'error', 'message' => 'Слишком много отправок. Пожалуйста, подождите пару минут.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $name    = cleanText($_POST['name'] ?? '');
    $email   = cleanText($_POST['email'] ?? '');
    $phone   = cleanText($_POST['phone'] ?? '');
    $company = cleanText($_POST['company'] ?? '');
    $subject = cleanText($_POST['subject'] ?? '');
    $message = cleanText($_POST['message'] ?? '');
    $source  = cleanText($_POST['source'] ?? '');

    if (empty($_POST['agreement'])) {
        echo json_encode(['status' => 'error', 'message' => 'Необходимо подтвердить согласие на обработку персональных данных.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($source === 'cooperation') {
        if ($name === '' || $email === '' || $company === '' || $phone === '') {
            echo json_encode(['status' => 'error', 'message' => 'Пожалуйста, заполните все обязательные поля со звёздочкой (*).'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            echo json_encode(['status' => 'error', 'message' => 'Укажите корректный Email-адрес.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($phoneDigits) < 7 || strlen($phoneDigits) > 18) {
            echo json_encode(['status' => 'error', 'message' => 'Укажите корректный номер телефона.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $subject = safeSubstr('Сотрудничество: ' . $company, 0, 100);
        $messageBody = $message !== '' ? $message : 'Заявка на сотрудничество с главной страницы.';
        $message = "Компания: {$company}\n{$messageBody}";

        if (saveFeedback($conn, $name, $email, $phone, $subject, $message)) {
            echo json_encode(['status' => 'success', 'message' => 'Заявка на сотрудничество успешно отправлена! Мы свяжемся с вами в ближайшее время.'], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Ошибка при сохранении заявки.'], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if (in_array($source, ['home_contacts', 'contacts_page'], true) && $subject === '') {
        $subject = $source === 'contacts_page'
            ? 'Обращение со страницы «Контакты»'
            : 'Обращение с главной страницы (Контакты)';
    }

    if ($name === '' || $email === '' || $message === '') {
        echo json_encode(['status' => 'error', 'message' => 'Пожалуйста, заполните обязательные поля.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        echo json_encode(['status' => 'error', 'message' => 'Укажите корректный Email-адрес.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (saveFeedback($conn, $name, $email, $phone, $subject, $message)) {
        echo json_encode(['status' => 'success', 'message' => 'Сообщение успешно отправлено!'], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Ошибка при сохранении обращения.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$pageTitle = 'Контакты — ' . $siteTitle;
$pageDescription = 'Контактная информация компании НТЦ КУМИР. Головной офис, региональные представительства, телефоны и обратная связь.';
$pageKeyword = 'контакты НТЦ КУМИР, адрес НТЦ КУМИР Иркутск, телефон техподдержки КУМИР, региональные офисы КУМИР, обратная связь НТЦ КУМИР, техническая поддержка АСКУЭ';

$logoPath = sanitizeAssetPath((string)getSetting($conn, 'logo_path', ''));
$defaultSocialImage = (string)getSetting($conn, 'social_default_image', '');
$ogImage = $defaultSocialImage !== '' ? $defaultSocialImage : ($logoPath !== '' ? '/' . $logoPath : '');
$currentUrl = getCurrentUrl(true, false);
$faviconPath = (string)getSetting($conn, 'favicon_path', '');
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
    <meta name="author" content="НТЦ КУМИР">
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

    <!-- Yandex Maps API -->
    <script src="https://api-maps.yandex.ru/2.1/?apikey=942369a1-f9ea-437f-a44a-460ac101ca32&lang=ru_RU" defer></script>

    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="/<?= e(ltrim($faviconPath, '/')) ?>" type="image/x-icon">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> – контакты" href="/rss.xml">

    <!-- Стили (единое оформление с секцией «Контакты» главной страницы) -->
    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/home.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/homeSections.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn, 'contacts-standalone-page')) ?>">
    <?php require_once __DIR__ . '/includes/header.php'; ?>

    <main class="contacts-standalone-main">
        <?php
        $isStandaloneContactsPage = true;
        require __DIR__ . '/includes/contacts-section-view.php';
        ?>
    </main>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>
    <script src="/assets/js/homeSections.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

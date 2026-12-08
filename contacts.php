<?php

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/config/config.php';

$conn = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_feedback') {
    header('Content-Type: application/json; charset=UTF-8');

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

    if ($source === 'cooperation') {
        if (empty($_POST['agreement'])) {
            echo json_encode(['status' => 'error', 'message' => 'Необходимо подтвердить согласие на обработку персональных данных.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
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

$contacts = getContactsByType($conn);
$offices = getOffices($conn);
$mainOffice = getMainOffice($conn);
$showForm = ((int)getSetting($conn, 'form_view', 0) === 1) || (($_GET['request'] ?? '') === '1');
$office_view = ((int)getSetting($conn, 'office_view', 0) === 1);

$siteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
$pageTitle = 'Контакты - ' . $siteTitle;
$pageDescription = 'Контактная информация компании НТЦ КУМИР. Адреса, телефоны, email для связи.';
$pageKeyword = 'контакты НТЦ КУМИР, адрес НТЦ КУМИР Иркутск, телефон техподдержки КУМИР, купить модем M32 Иркутск, обратная связь НТЦ КУМИР, офис НТЦ КУМИР, техническая поддержка АСКУЭ, автоматизация ЖКХ контакты, заказать приборы учета Иркутск, поддержка пользователей модем M32';

$defaultSocialImage = (string)getSetting($conn, 'social_default_image', '');
$ogImage = $defaultSocialImage !== '' ? $defaultSocialImage : (string)getSetting($conn, 'logo_path', '');
$currentUrl = getCurrentUrl(true, true);
$faviconPath = (string)getSetting($conn, 'favicon_path', '');

$headerPath = __DIR__ . '/includes/header.php';
$footerPath = __DIR__ . '/includes/footer.php';

$mapLat = ($mainOffice && is_numeric($mainOffice['latitude'])) ? (float)$mainOffice['latitude'] : 52.275444;
$mapLng = ($mainOffice && is_numeric($mainOffice['longitude'])) ? (float)$mainOffice['longitude'] : 104.278817;
$mainAddress = ($mainOffice && !empty($mainOffice['address']))
    ? (string)$mainOffice['address']
    : 'г. Иркутск, Университетский микрорайон, 114/1';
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

    <!-- Yandex Maps API -->
    <script src="https://api-maps.yandex.ru/2.1/?apikey=942369a1-f9ea-437f-a44a-460ac101ca32&lang=ru_RU" defer></script>

    <?php if ($faviconPath !== ''): ?>
    <link rel="icon" href="<?= e($faviconPath) ?>" type="image/x-icon">
    <?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="<?= e($siteTitle) ?> – контакты" href="/rss.xml">

    <!-- Стили -->
    <link rel="stylesheet" href="/assets/css/contacts.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/style.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/responsive.css?version=<?= e($version_code) ?>">
    <link rel="stylesheet" href="/assets/css/header.css?version=<?= e($version_code) ?>">
</head>
<body class="<?= e(getSiteBodyClass($conn)) ?>">
    <?php include $headerPath; ?>

    <section class="contacts-page">
        <div class="container">
            <header class="page-header">
                <h1 class="page-title">Контакты</h1>
                <p class="page-description">Свяжитесь с нами любым удобным способом. Мы всегда рады помочь!</p>
            </header>

            <div class="contacts-map-wrapper">
                <div class="contacts-col">
                    <h2 class="section-title">Контактная информация</h2>
                    <div class="contacts-grid">
                        <?php renderContacts($contacts); ?>
                    </div>
                </div>

                <div class="map-col" id="map-location">
                    <h2 class="section-title">Мы на карте</h2>
                    <div class="map-container">
                        <div id="yandex-map"></div>
                        <div class="map-info-card map-overlay">
                            <h3 class="map-info-title"><?= e($mainOffice['city'] ?? 'Иркутск') ?></h3>
                            <p class="map-address"><?= e($mainAddress) ?></p>
                            <div class="map-actions">
                                <a href="https://yandex.ru/maps/?text=<?= e(urlencode($mainAddress)) ?>"
                                   class="map-btn" target="_blank" rel="noopener noreferrer">
                                    Построить маршрут
                                </a>
                                <button type="button" onclick="copyAddress()" class="map-btn">
                                    Скопировать адрес
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($office_view): ?>
                <section class="offices-section">
                    <h2 class="section-title">Наши офисы</h2>
                    <div class="offices-grid">
                        <?php renderOffices($offices); ?>
                    </div>
                </section><br>
            <?php endif; ?>

            <?php if ($showForm): ?>
            <section class="contact-form-section" id="contact-request">
                <h2 class="form-title">Обратная связь</h2>
                <form class="contact-form" id="contactForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="send_feedback">
                    <div style="position:absolute;left:-9999px;opacity:0;pointer-events:none;" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="name">Ваше имя *</label>
                        <input type="text" id="name" name="name" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">Email *</label>
                        <input type="email" id="email" name="email" class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="phone">Телефон</label>
                        <input type="tel" id="phone" name="phone" class="form-input">
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="subject">Тема обращения</label>
                        <select id="subject" name="subject" class="form-input">
                            <option value="">Выберите тему</option>
                            <option value="general">Общий вопрос</option>
                            <option value="technical">Техническая поддержка</option>
                            <option value="commercial">Коммерческое предложение</option>
                            <option value="partnership">Сотрудничество</option>
                            <option value="other">Другое</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="message">Сообщение *</label>
                        <textarea id="message" name="message" class="form-textarea" required></textarea>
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
                    <button type="submit" class="submit-btn">Отправить сообщение</button>
                </form>
            </section>
            <?php endif; ?>
        </div>
    </section>

    <?php include $footerPath; ?>

    <script>
        const OFFICE_COORDS = [<?= json_encode($mapLat) ?>, <?= json_encode($mapLng) ?>];
        const OFFICE_ADDRESS = <?= json_encode($mainAddress, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

        function initMap() {
            const map = new ymaps.Map('yandex-map', {
                center: OFFICE_COORDS,
                zoom: 16,
                controls: ['zoomControl', 'fullscreenControl']
            });

            const placemark = new ymaps.Placemark(OFFICE_COORDS, {
                balloonContent: OFFICE_ADDRESS,
                hintContent: 'НТЦ КУМИР'
            }, {
                preset: 'islands#darkBlueDotIconWithCaption'
            });

            map.geoObjects.add(placemark);
            placemark.balloon.open();
        }

        window.addEventListener('load', () => {
            if (typeof ymaps !== 'undefined') {
                ymaps.ready(initMap);
            }
        });

        function copyAddress() {
            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                navigator.clipboard.writeText(OFFICE_ADDRESS).then(() => {
                    alert('Адрес скопирован в буфер обмена: ' + OFFICE_ADDRESS);
                }).catch(err => {
                    console.error('Ошибка копирования:', err);
                });
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });

            document.querySelectorAll('.contacts-section, .map-section, .offices-section').forEach(section => {
                section.style.opacity = '0';
                section.style.transform = 'translateY(30px)';
                section.style.transition = 'opacity 0.6s, transform 0.6s';
                observer.observe(section);
            });

            document.querySelectorAll('.contact-item').forEach((item, index) => {
                item.style.animationDelay = (index * 0.1) + 's';
            });
        });
    </script>
    <script src="/assets/js/contacts.js?version=<?= e($version_code) ?>"></script>
</body>
</html>

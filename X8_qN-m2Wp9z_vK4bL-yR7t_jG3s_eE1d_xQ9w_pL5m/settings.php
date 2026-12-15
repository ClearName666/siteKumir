<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'admin')) {
    redirectWithNotification('index.php', 'Недостаточно прав для доступа к этой странице', 'error');
}

$legacySectionKeys = [
    'hero_background', 'hero_bg_type', 'hero_bg_color1', 'hero_bg_color2', 'hero_bg_image_path', 'hero_text_color',
    'for_whom_background', 'for_whom_bg_type', 'for_whom_bg_color1', 'for_whom_bg_color2', 'for_whom_bg_image_path', 'for_whom_text_color',
    'our_products_background', 'our_products_bg_type', 'our_products_bg_color1', 'our_products_bg_color2', 'our_products_bg_image_path', 'our_products_text_color',
    'advantages_of_our_system_background', 'advantages_of_our_system_bg_type', 'advantages_of_our_system_bg_color1', 'advantages_of_our_system_bg_color2', 'advantages_of_our_system_bg_image_path', 'advantages_of_our_system_text_color',
    'about_the_company_background', 'about_the_company_bg_type', 'about_the_company_bg_color1', 'about_the_company_bg_color2', 'about_the_company_bg_image_path', 'about_the_company_text_color',
    'geography_of_application_background', 'geography_of_application_bg_type', 'geography_of_application_bg_color1', 'geography_of_application_bg_color2', 'geography_of_application_bg_image_path', 'geography_of_application_text_color',
    'news_artcles_background', 'news_artcles_bg_type', 'news_artcles_bg_color1', 'news_artcles_bg_color2', 'news_artcles_bg_image_path', 'news_artcles_text_color',
];

$defaultGradientCss = 'radial-gradient(at 14% 18%, rgba(29, 78, 216, 0.52) 0px, transparent 58%), '
    . 'radial-gradient(at 84% 16%, rgba(14, 165, 233, 0.42) 0px, transparent 54%), '
    . 'radial-gradient(at 76% 84%, rgba(16, 185, 129, 0.34) 0px, transparent 58%), '
    . 'radial-gradient(at 18% 82%, rgba(99, 102, 241, 0.38) 0px, transparent 56%), '
    . 'linear-gradient(135deg, #071120 0%, #0c1e38 50%, #091526 100%)';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('settings.php');

    if (isset($_POST['reset_global_bg'])) {
        $resetKeys = array_merge($legacySectionKeys, [
            'site_bg_type', 'site_bg_color', 'site_bg_gradient_css', 'site_bg_gradient_state',
            'site_bg_overlay_opacity', 'site_bg_overlay_tone', 'site_bg_image_blur',
            'site_bg_theme', 'site_bg_is_dark',
        ]);
        $delStmt = $conn->prepare('DELETE FROM settings WHERE setting_key = ?');
        foreach ($resetKeys as $key) {
            $delStmt->bind_param('s', $key);
            $delStmt->execute();
        }
        $delStmt->close();
        clearSettingsCache();

        logAdminAction($conn, 'settings_reset', 'Сброшен глобальный фон сайта до стандартного');
        redirectWithNotification('settings.php', 'Глобальный фон сброшен до настроек по умолчанию', 'success');
    }

    $checkboxes = [
        'setting_advantages_of_our_system_view',
        'setting_cooperation_section_view',
        'setting_articles_section_view',
        'setting_terms_section_view',
        'setting_contacts_section_view',
        'setting_contacts_map_regions_view',
        'setting_form_view',
        'setting_price_view',
        'setting_views_view',
        'setting_office_view',
    ];
    foreach ($checkboxes as $cb) {
        $val = (isset($_POST[$cb]) && (string)$_POST[$cb] === '1') ? 1 : 0;
        $key = substr($cb, 8);
        updateOrInsertSetting($conn, $key, $val);
    }

    $textSettings = [
        'site_title', 'company_name', 'phone', 'company_email', 'company_address',
        'copyright_text', 'developer_text',
        'social_tg_url', 'social_vk_url', 'social_youtube_url', 'social_max_url',
    ];
    foreach ($textSettings as $tKey) {
        if (isset($_POST['setting_' . $tKey])) {
            $value = cleanInput($_POST['setting_' . $tKey]);
            updateOrInsertSetting($conn, $tKey, $value);
        }
    }

    // ========== СОХРАНЕНИЕ ЕДИНОГО ГЛОБАЛЬНОГО ФОНА ==========
    $bgType = (string)($_POST['site_bg_type'] ?? 'gradient');
    if (!in_array($bgType, ['solid', 'gradient', 'image'], true)) {
        $bgType = 'gradient';
    }

    $solidColor = sanitizeCssColor($_POST['site_bg_color'] ?? '', '#0b192c');
    $gradientCss = sanitizeCssGradient($_POST['site_bg_gradient_css'] ?? '', $defaultGradientCss);
    $overlayOpacity = max(0, min(85, (int)($_POST['site_bg_overlay_opacity'] ?? 0)));
    $overlayTone = ((string)($_POST['site_bg_overlay_tone'] ?? 'dark') === 'light') ? 'light' : 'dark';
    $imageBlur = max(0, min(24, (int)($_POST['site_bg_image_blur'] ?? 0)));

    $themeMode = (string)($_POST['site_bg_theme'] ?? 'auto');
    if (!in_array($themeMode, ['auto', 'dark', 'light'], true)) {
        $themeMode = 'auto';
    }
    $isDarkFlag = ((string)($_POST['site_bg_is_dark'] ?? '1') === '1') ? '1' : '0';

    // Валидируем и сохраняем состояние конструктора сложного градиента (JSON)
    $rawGradState = (string)($_POST['site_bg_gradient_state'] ?? '');
    if ($rawGradState !== '' && strlen($rawGradState) <= 8000) {
        $decodedState = json_decode($rawGradState, true);
        if (is_array($decodedState)) {
            updateOrInsertSetting(
                $conn,
                'site_bg_gradient_state',
                json_encode($decodedState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );
        }
    }

    // Загрузка новой фотографии глобального фона
    if (isset($_FILES['site_bg_file']) && $_FILES['site_bg_file']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadImage($_FILES['site_bg_file']);
        if ($uploadResult['success']) {
            syncGlobalBackgroundImage($conn, $uploadResult['path']);
            $bgType = 'image';
        } else {
            redirectWithNotification('settings.php', 'Ошибка загрузки фона: ' . $uploadResult['error'], 'error');
        }
    }

    updateOrInsertSetting($conn, 'site_bg_type', $bgType);
    updateOrInsertSetting($conn, 'site_bg_color', $solidColor);
    updateOrInsertSetting($conn, 'site_bg_gradient_css', $gradientCss);
    updateOrInsertSetting($conn, 'site_bg_overlay_opacity', $overlayOpacity);
    updateOrInsertSetting($conn, 'site_bg_overlay_tone', $overlayTone);
    updateOrInsertSetting($conn, 'site_bg_image_blur', $imageBlur);
    updateOrInsertSetting($conn, 'site_bg_theme', $themeMode);
    updateOrInsertSetting($conn, 'site_bg_is_dark', $isDarkFlag);

    // Удаляем устаревшие посекционные переопределения фонов и цветов текста
    $cleanupStmt = $conn->prepare('DELETE FROM settings WHERE setting_key = ?');
    if ($cleanupStmt) {
        foreach ($legacySectionKeys as $legacyKey) {
            $cleanupStmt->bind_param('s', $legacyKey);
            $cleanupStmt->execute();
        }
        $cleanupStmt->close();
    }

    // Системные изображения (логотип и favicon)
    $imageFields = [
        'logo'    => 'logo_path',
        'favicon' => 'favicon_path',
    ];
    foreach ($imageFields as $field => $settingKey) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadImage($_FILES[$field]);
            if ($uploadResult['success']) {
                updateImageSettings($conn, $field, $settingKey, $uploadResult['path']);
            }
        }
    }

    clearSettingsCache();
    logAdminAction($conn, 'settings_update', 'Обновлены настройки и глобальный фон сайта');
    redirectWithNotification('settings.php', 'Настройки успешно сохранены', 'success');
}

$settings = getAllSettings($conn);

// Текущий путь к глобальному фоновому фото (из settings или таблицы images)
$fallbackBgRow = null;
$imgRes = $conn->query("SELECT image_path FROM images WHERE image_key = 'image_background_all' LIMIT 1");
if ($imgRes && ($row = $imgRes->fetch_assoc())) {
    $fallbackBgRow = (string)($row['image_path'] ?? '');
}
if ($imgRes) {
    $imgRes->free();
}

$currentBgImage = sanitizeAssetPath($settings['site_bg_image'] ?? '') ?: sanitizeAssetPath($fallbackBgRow);
$currentBgType = $settings['site_bg_type'] ?? ($currentBgImage !== '' ? 'image' : 'gradient');
if (!in_array($currentBgType, ['solid', 'gradient', 'image'], true)) {
    $currentBgType = 'gradient';
}

$defaultGradState = [
    'style'      => 'mesh',
    'angle'      => 135,
    'spread'     => 58,
    'baseColor'  => '#071120',
    'baseColor2' => '#0c1e38',
    'stops'      => [
        ['color' => '#1d4ed8', 'x' => 14, 'y' => 18, 'alpha' => 0.52],
        ['color' => '#0ea5e9', 'x' => 84, 'y' => 16, 'alpha' => 0.42],
        ['color' => '#10b981', 'x' => 76, 'y' => 84, 'alpha' => 0.34],
        ['color' => '#6366f1', 'x' => 18, 'y' => 82, 'alpha' => 0.38],
    ],
];

$savedGradState = null;
if (!empty($settings['site_bg_gradient_state'])) {
    $parsed = json_decode((string)$settings['site_bg_gradient_state'], true);
    if (is_array($parsed) && !empty($parsed['stops']) && is_array($parsed['stops'])) {
        $savedGradState = $parsed;
    }
}

$frontendBgConfig = [
    'type'           => $currentBgType,
    'solidColor'     => sanitizeCssColor($settings['site_bg_color'] ?? '', '#0b192c'),
    'imagePath'      => $currentBgImage,
    'gradientCss'    => sanitizeCssGradient($settings['site_bg_gradient_css'] ?? '', $defaultGradientCss),
    'gradientState'  => $savedGradState ?: $defaultGradState,
    'overlayOpacity' => max(0, min(85, (int)($settings['site_bg_overlay_opacity'] ?? 0))),
    'overlayTone'    => (($settings['site_bg_overlay_tone'] ?? 'dark') === 'light') ? 'light' : 'dark',
    'imageBlur'      => max(0, min(24, (int)($settings['site_bg_image_blur'] ?? 0))),
    'themeMode'      => in_array($settings['site_bg_theme'] ?? 'auto', ['auto', 'dark', 'light'], true) ? ($settings['site_bg_theme'] ?? 'auto') : 'auto',
    'isDark'         => (($settings['site_bg_is_dark'] ?? '0') === '1'),
];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>
<link rel="stylesheet" href="assets/css/settings.css?version=<?= e($version_code ?? '29') ?>">

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar" style="display: none;">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="header-title">Настройки сайта</h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <form method="POST" action="" enctype="multipart/form-data" id="settingsForm">
            <?= csrfField() ?>

            <!-- ========== ОСНОВНЫЕ НАСТРОЙКИ ========== -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-cog"></i> Основные настройки</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label for="setting_site_title">Название сайта</label>
                        <input type="text" id="setting_site_title" name="setting_site_title" value="<?= e($settings['site_title'] ?? '') ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="setting_company_name">Название компании</label>
                            <input type="text" id="setting_company_name" name="setting_company_name" value="<?= e($settings['company_name'] ?? '') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="setting_phone">Телефон</label>
                            <input type="text" id="setting_phone" name="setting_phone" value="<?= e($settings['phone'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="setting_company_email">Email компании</label>
                            <input type="email" id="setting_company_email" name="setting_company_email" value="<?= e($settings['company_email'] ?? '') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="setting_company_address">Адрес компании</label>
                            <input type="text" id="setting_company_address" name="setting_company_address" value="<?= e($settings['company_address'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="settings-toggles-grid">
                        <label class="toggle-item"><input type="checkbox" name="setting_advantages_of_our_system_view" value="1" <?= (($settings['advantages_of_our_system_view'] ?? 1) == 1) ? 'checked' : '' ?>> <span>Секция «Преимущества НТЦ КУМИР» на главной</span></label>
                        <label class="toggle-item"><input type="checkbox" name="setting_cooperation_section_view" value="1" <?= (($settings['cooperation_section_view'] ?? 1) == 1) ? 'checked' : '' ?>> <span>Секция «Сотрудничество» на главной</span></label>
                        <label class="toggle-item"><input type="checkbox" name="setting_articles_section_view" value="1" <?= (($settings['articles_section_view'] ?? 1) == 1) ? 'checked' : '' ?>> <span>Секция «Статьи» на главной</span></label>
                        <label class="toggle-item"><input type="checkbox" name="setting_terms_section_view" value="1" <?= (($settings['terms_section_view'] ?? 1) == 1) ? 'checked' : '' ?>> <span>Секция «Справочник терминов» на главной</span></label>
                        <label class="toggle-item"><input type="checkbox" name="setting_contacts_section_view" value="1" <?= (($settings['contacts_section_view'] ?? 1) == 1) ? 'checked' : '' ?>> <span>Секция «Контакты» на главной</span></label>
                        <label class="toggle-item"><input type="checkbox" name="setting_contacts_map_regions_view" value="1" <?= (($settings['contacts_map_regions_view'] ?? 1) == 1) ? 'checked' : '' ?>> <span>Регионы присутствия на карте России</span></label>
                        <label class="toggle-item"><input type="checkbox" name="setting_form_view" value="1" <?= (($settings['form_view'] ?? 0) == 1) ? 'checked' : '' ?>> <span>Формы обратной связи и заявок</span></label>
                        <label class="toggle-item"><input type="checkbox" name="setting_price_view" value="1" <?= (($settings['price_view'] ?? 0) == 1) ? 'checked' : '' ?>> <span>Цены товаров в каталоге</span></label>
                        <label class="toggle-item"><input type="checkbox" name="setting_views_view" value="1" <?= (($settings['views_view'] ?? 0) == 1) ? 'checked' : '' ?>> <span>Просмотры статей и новостей</span></label>
                        <label class="toggle-item"><input type="checkbox" name="setting_office_view" value="1" <?= (($settings['office_view'] ?? 0) == 1) ? 'checked' : '' ?>> <span>Блок «Наши офисы» в контактах</span></label>
                    </div>

                    <hr style="margin: 22px 0; border-color: #e5e7eb;">
                    <h4 style="font-size: 15px; font-weight: 600; margin-bottom: 14px;">Социальные сети и мессенджеры (в секции «Контакты» и подвале)</h4>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="setting_social_tg_url">Telegram (URL)</label>
                            <input type="url" id="setting_social_tg_url" name="setting_social_tg_url" placeholder="https://t.me/..." value="<?= e($settings['social_tg_url'] ?? '') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="setting_social_vk_url">ВКонтакте (URL)</label>
                            <input type="url" id="setting_social_vk_url" name="setting_social_vk_url" placeholder="https://vk.com/..." value="<?= e($settings['social_vk_url'] ?? 'https://vk.com/clubntckumir') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="setting_social_youtube_url">YouTube / Видеоканал (URL)</label>
                            <input type="url" id="setting_social_youtube_url" name="setting_social_youtube_url" placeholder="https://youtube.com/..." value="<?= e($settings['social_youtube_url'] ?? '') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="setting_social_max_url">MAX / Корпоративный профиль (URL)</label>
                            <input type="url" id="setting_social_max_url" name="setting_social_max_url" placeholder="https://max.ru/..." value="<?= e($settings['social_max_url'] ?? 'https://max.ru/u/f9LHodD0cOIOjiPi5KDbFdRV2H_2QaUnyrvGQD5NoGHvd_08qOEdZgorbtM') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========== ЕДИНЫЙ ГЛОБАЛЬНЫЙ ФОН САЙТА ========== -->
            <div class="card mt-4 bg-studio-card">
                <div class="card-header bg-studio-header">
                    <div>
                        <h3><i class="fas fa-palette"></i> Единый глобальный фон сайта</h3>
                        <p class="text-muted mb-0">Единое бесшовное оформление для всех секторов главной страницы и внутренних разделов</p>
                    </div>
                    <button type="submit" name="reset_global_bg" value="1" class="btn-reset-bg" formnovalidate onclick="return confirm('Сбросить глобальный фон до стандартного?');">
                        <i class="fas fa-undo"></i> Сбросить фон
                    </button>
                </div>

                <div class="card-body">
                    <input type="hidden" name="site_bg_type" id="site_bg_type" value="<?= e($frontendBgConfig['type']) ?>">
                    <input type="hidden" name="site_bg_gradient_css" id="site_bg_gradient_css" value="<?= e($frontendBgConfig['gradientCss']) ?>">
                    <input type="hidden" name="site_bg_gradient_state" id="site_bg_gradient_state" value="">
                    <input type="hidden" name="site_bg_is_dark" id="site_bg_is_dark" value="<?= $frontendBgConfig['isDark'] ? '1' : '0' ?>">

                    <!-- Переключатель режимов фона -->
                    <div class="bg-mode-tabs" role="tablist" aria-label="Режим глобального фона">
                        <button type="button" class="bg-mode-tab" data-mode="solid">
                            <i class="fas fa-fill-drip"></i>
                            <span>Сплошная заливка</span>
                        </button>
                        <button type="button" class="bg-mode-tab" data-mode="gradient">
                            <i class="fas fa-wand-magic-sparkles"></i>
                            <span>Сложный градиент</span>
                        </button>
                        <button type="button" class="bg-mode-tab" data-mode="image">
                            <i class="fas fa-image"></i>
                            <span>Фотография</span>
                        </button>
                    </div>

                    <div class="bg-studio-grid">
                        <!-- Левая колонка: управление -->
                        <div class="bg-studio-controls">
                            <!-- 1. ЗАЛИВКА -->
                            <div class="bg-panel" id="panel_solid" style="display: none;">
                                <div class="form-group">
                                    <label for="site_bg_color">Цвет глобальной заливки</label>
                                    <div class="solid-color-picker-row">
                                        <input type="color" id="site_bg_color" name="site_bg_color" value="<?= e($frontendBgConfig['solidColor']) ?>" class="color-swatch-input">
                                        <input type="text" id="site_bg_color_hex" value="<?= e($frontendBgConfig['solidColor']) ?>" class="hex-code-input" maxlength="7" spellcheck="false" aria-label="HEX-код цвета">
                                    </div>
                                </div>

                                <div class="form-group mb-0">
                                    <label>Быстрые оттенки:</label>
                                    <div class="quick-swatches" id="solidQuickSwatches">
                                        <button type="button" class="swatch-chip" data-color="#071120" title="Глубокий космос" style="background:#071120;"></button>
                                        <button type="button" class="swatch-chip" data-color="#0f2942" title="Индустриальный синий" style="background:#0f2942;"></button>
                                        <button type="button" class="swatch-chip" data-color="#111827" title="Графит" style="background:#111827;"></button>
                                        <button type="button" class="swatch-chip" data-color="#092624" title="Тёмный изумруд" style="background:#092624;"></button>
                                        <button type="button" class="swatch-chip" data-color="#f1f5f9" title="Светлый лёд" style="background:#f1f5f9;"></button>
                                        <button type="button" class="swatch-chip" data-color="#e8eef6" title="Холодный кварц" style="background:#e8eef6;"></button>
                                        <button type="button" class="swatch-chip" data-color="#f8f7f4" title="Тёплый камень" style="background:#f8f7f4;"></button>
                                        <button type="button" class="swatch-chip" data-color="#ffffff" title="Чистый белый" style="background:#ffffff;"></button>
                                    </div>
                                </div>
                            </div>

                            <!-- 2. СЛОЖНЫЙ ГРАДИЕНТ -->
                            <div class="bg-panel" id="panel_gradient" style="display: none;">
                                <div class="generator-toolbar">
                                    <button type="button" class="btn-generate-gradient" id="btnGenerateGradient">
                                        <i class="fas fa-dice"></i> Сгенерировать сложный градиент
                                    </button>
                                    <select id="generatorToneFilter" class="generator-tone-select" aria-label="Тональность генерации">
                                        <option value="dark">Тёмный (Tech / Aurora)</option>
                                        <option value="light">Светлый (Air / Glass)</option>
                                        <option value="any">Любой тон</option>
                                    </select>
                                    <button type="button" class="btn-shuffle-spots" id="btnShuffleSpots" title="Перемешать расположение световых пятен">
                                        <i class="fas fa-random"></i> Пятна
                                    </button>
                                </div>

                                <div class="form-group">
                                    <label>Готовые дизайнерские композиции:</label>
                                    <div class="preset-pills" id="gradientPresets">
                                        <button type="button" class="preset-pill" data-preset="aurora">Северное сияние</button>
                                        <button type="button" class="preset-pill" data-preset="ocean">Глубокий океан</button>
                                        <button type="button" class="preset-pill" data-preset="cyber">Кибер-кобальт</button>
                                        <button type="button" class="preset-pill" data-preset="emerald">Изумрудный импульс</button>
                                        <button type="button" class="preset-pill" data-preset="copper">Графит и медь</button>
                                        <button type="button" class="preset-pill" data-preset="arctic">Арктический лёд</button>
                                        <button type="button" class="preset-pill" data-preset="pearl">Перламутр</button>
                                        <button type="button" class="preset-pill" data-preset="mint">Мятное стекло</button>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="gradStyleSelect">Архитектура градиента</label>
                                        <select id="gradStyleSelect" class="form-control custom-select-styled">
                                            <option value="mesh">Mesh-сетка (многослойные сферы)</option>
                                            <option value="aurora">Аврора (мягкие световые волны)</option>
                                            <option value="conic">Конический спектр + свечение</option>
                                            <option value="linear">Многоступенчатый линейный</option>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label>Цвета базовой подложки</label>
                                        <div class="base-colors-row">
                                            <div class="mini-color-control">
                                                <input type="color" id="gradBase1" value="#071120">
                                                <span>База 1</span>
                                            </div>
                                            <div class="mini-color-control">
                                                <input type="color" id="gradBase2" value="#0c1e38">
                                                <span>База 2</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="gradAngleRange">Угол направления: <strong id="gradAngleVal">135°</strong></label>
                                        <input type="range" id="gradAngleRange" min="0" max="360" step="5" value="135" class="studio-range">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="gradSpreadRange">Рассеивание пятен: <strong id="gradSpreadVal">58%</strong></label>
                                        <input type="range" id="gradSpreadRange" min="38" max="85" step="1" value="58" class="studio-range">
                                    </div>
                                </div>

                                <div class="form-group mb-0">
                                    <div class="stops-header">
                                        <label class="mb-0">Цветовые узлы слоёв (<span id="stopsCountLabel">4</span>/6):</label>
                                        <button type="button" class="btn-add-stop" id="btnAddStop">+ Добавить цвет</button>
                                    </div>
                                    <div class="gradient-stops-list" id="gradientStopsList"></div>
                                </div>
                            </div>

                            <!-- 3. ФОТОГРАФИЯ -->
                            <div class="bg-panel" id="panel_image" style="display: none;">
                                <div class="form-group">
                                    <label>Фоновое изображение (единое для всего сайта)</label>
                                    <div class="bg-photo-dropzone" id="bgPhotoDropzone">
                                        <img src="<?= $currentBgImage !== '' ? '../' . e($currentBgImage) : '' ?>"
                                             id="bgPhotoThumb"
                                             class="bg-photo-thumb"
                                             style="<?= $currentBgImage !== '' ? 'display:block;' : 'display:none;' ?>"
                                             alt="Текущий фон">
                                        <div class="bg-photo-prompt" id="bgPhotoPrompt">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            <span>Перетащите изображение или нажмите для выбора файла</span>
                                            <small>JPG, PNG, WebP, SVG до 5 МБ</small>
                                        </div>
                                        <input type="file" name="site_bg_file" id="site_bg_file" accept="image/*" class="bg-photo-input">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="site_bg_overlay_opacity">Вуаль поверх фото: <strong id="overlayOpacityVal"><?= (int)$frontendBgConfig['overlayOpacity'] ?>%</strong></label>
                                        <input type="range" id="site_bg_overlay_opacity" name="site_bg_overlay_opacity" min="0" max="80" step="5" value="<?= (int)$frontendBgConfig['overlayOpacity'] ?>" class="studio-range">
                                    </div>
                                    <div class="form-group col-md-6">
                                        <label for="site_bg_image_blur">Мягкое размытие фото: <strong id="imageBlurVal"><?= (int)$frontendBgConfig['imageBlur'] ?>px</strong></label>
                                        <input type="range" id="site_bg_image_blur" name="site_bg_image_blur" min="0" max="24" step="1" value="<?= (int)$frontendBgConfig['imageBlur'] ?>" class="studio-range">
                                    </div>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="site_bg_overlay_tone">Оттенок вуали</label>
                                    <select id="site_bg_overlay_tone" name="site_bg_overlay_tone" class="form-control custom-select-styled">
                                        <option value="dark" <?= $frontendBgConfig['overlayTone'] === 'dark' ? 'selected' : '' ?>>Тёмное затемнение (для светлого текста)</option>
                                        <option value="light" <?= $frontendBgConfig['overlayTone'] === 'light' ? 'selected' : '' ?>>Светлая дымка (для тёмного текста)</option>
                                    </select>
                                </div>
                            </div>

                            <hr class="studio-divider">

                            <!-- Контрастность заголовков и текста -->
                            <div class="form-group mb-0">
                                <label for="site_bg_theme"><i class="fas fa-adjust"></i> Контраст заголовков и текста на прозрачных секциях</label>
                                <select id="site_bg_theme" name="site_bg_theme" class="form-control custom-select-styled">
                                    <option value="auto" <?= $frontendBgConfig['themeMode'] === 'auto' ? 'selected' : '' ?>>Автоматически (определять по яркости фона)</option>
                                    <option value="dark" <?= $frontendBgConfig['themeMode'] === 'dark' ? 'selected' : '' ?>>Светлый текст (для тёмного фона)</option>
                                    <option value="light" <?= $frontendBgConfig['themeMode'] === 'light' ? 'selected' : '' ?>>Тёмный текст (для светлого фона)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Правая колонка: живой предпросмотр -->
                        <div class="bg-studio-preview-col">
                            <div class="preview-header-row">
                                <label class="mb-0">Живой предпросмотр на сайте:</label>
                                <span class="theme-badge" id="previewThemeBadge">Авто</span>
                            </div>

                            <div class="live-site-preview" id="liveSitePreview">
                                <div class="live-site-preview__media" id="livePreviewMedia"></div>
                                <div class="live-site-preview__overlay" id="livePreviewOverlay"></div>

                                <div class="live-site-preview__content" id="livePreviewContent">
                                    <div class="mock-nav-pill">
                                        <span class="mock-dot"></span>
                                        <span>НТЦ КУМИР</span>
                                    </div>
                                    <h4 class="mock-section-title">Автоматизированный учёт ресурсов</h4>
                                    <div class="mock-glass-card">
                                        <div class="mock-card-title">Телеметрия и оборудование М32</div>
                                        <div class="mock-card-text">Единый бесшовный фон во всех секторах главной страницы с плавным доводчиком секций.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="css-output-bar" id="cssOutputBar">
                                <code id="cssCodePreview"></code>
                                <button type="button" class="btn-copy-css" id="btnCopyCss" title="Скопировать CSS">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========== ИЗОБРАЖЕНИЯ ========== -->
            <div class="card mt-4">
                <div class="card-header">
                    <h3><i class="fas fa-images"></i> Логотип и иконка сайта</h3>
                </div>
                <div class="card-body">
                    <div class="form-row images-container">
                        <div class="form-group image-field-col">
                            <label>Логотип</label>
                            <div class="image-upload-container">
                                <div class="drop-zone">
                                    <?php if (!empty($settings['logo_path'])): ?>
                                        <img src="../<?= e(ltrim($settings['logo_path'], '/')) ?>" class="drop-zone__thumb" alt="Лого">
                                    <?php else: ?>
                                        <span class="drop-zone__prompt"><i class="fas fa-cloud-upload-alt"></i>Перетащите лого</span>
                                    <?php endif; ?>
                                    <input type="file" name="logo" id="logo-input" class="drop-zone__input" accept="image/*">
                                </div>
                            </div>
                        </div>
                        <div class="form-group image-field-col">
                            <label>Favicon</label>
                            <div class="image-upload-container">
                                <div class="drop-zone">
                                    <?php if (!empty($settings['favicon_path'])): ?>
                                        <img src="../<?= e(ltrim($settings['favicon_path'], '/')) ?>" class="drop-zone__thumb" style="width: 48px; height: 48px;" alt="Favicon">
                                    <?php else: ?>
                                        <span class="drop-zone__prompt"><i class="fas fa-upload"></i>Favicon</span>
                                    <?php endif; ?>
                                    <input type="file" name="favicon" id="favicon-input" class="drop-zone__input" accept="image/*,.ico">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========== ТЕКСТЫ ========== -->
            <div class="card mt-4">
                <div class="card-header">
                    <h3><i class="fas fa-file-alt"></i> Тексты подвала</h3>
                </div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="setting_copyright_text">Текст копирайта</label>
                            <input type="text" id="setting_copyright_text" name="setting_copyright_text" value="<?= e($settings['copyright_text'] ?? '© 2026 Все права защищены') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="setting_developer_text">Текст разработчика</label>
                            <input type="text" id="setting_developer_text" name="setting_developer_text" value="<?= e($settings['developer_text'] ?? 'Разработано в Prime Group') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-actions mt-4">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save"></i> Сохранить все настройки
                </button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/scripts.js?version=<?= e($version_code ?? '29') ?>"></script>
<script>
(() => {
    const initial = <?= json_encode($frontendBgConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

    const PRESETS = {
        aurora: {
            style: 'mesh', angle: 135, spread: 58, baseColor: '#071120', baseColor2: '#0c1e38',
            stops: [
                { color: '#1d4ed8', x: 14, y: 18, alpha: 0.52 },
                { color: '#0ea5e9', x: 84, y: 16, alpha: 0.42 },
                { color: '#10b981', x: 76, y: 84, alpha: 0.34 },
                { color: '#6366f1', x: 18, y: 82, alpha: 0.38 }
            ]
        },
        ocean: {
            style: 'aurora', angle: 150, spread: 64, baseColor: '#041221', baseColor2: '#0a2540',
            stops: [
                { color: '#0284c7', x: 20, y: 22, alpha: 0.50 },
                { color: '#06b6d4', x: 80, y: 28, alpha: 0.40 },
                { color: '#1e40af', x: 52, y: 82, alpha: 0.48 },
                { color: '#14b8a6', x: 15, y: 78, alpha: 0.32 }
            ]
        },
        cyber: {
            style: 'conic', angle: 125, spread: 56, baseColor: '#090d16', baseColor2: '#131b2e',
            stops: [
                { color: '#3b82f6', x: 18, y: 20, alpha: 0.48 },
                { color: '#8b5cf6', x: 82, y: 24, alpha: 0.44 },
                { color: '#ec4899', x: 74, y: 82, alpha: 0.30 },
                { color: '#06b6d4', x: 22, y: 78, alpha: 0.36 }
            ]
        },
        emerald: {
            style: 'mesh', angle: 140, spread: 60, baseColor: '#041715', baseColor2: '#0b2926',
            stops: [
                { color: '#10b981', x: 16, y: 22, alpha: 0.44 },
                { color: '#0ea5e9', x: 85, y: 18, alpha: 0.38 },
                { color: '#22c55e', x: 72, y: 82, alpha: 0.30 },
                { color: '#0f766e', x: 24, y: 78, alpha: 0.46 }
            ]
        },
        copper: {
            style: 'mesh', angle: 130, spread: 58, baseColor: '#111318', baseColor2: '#1c2029',
            stops: [
                { color: '#ea580c', x: 82, y: 20, alpha: 0.36 },
                { color: '#2563eb', x: 16, y: 24, alpha: 0.40 },
                { color: '#d97706', x: 70, y: 84, alpha: 0.28 },
                { color: '#334155', x: 25, y: 78, alpha: 0.48 }
            ]
        },
        arctic: {
            style: 'mesh', angle: 135, spread: 65, baseColor: '#f1f5f9', baseColor2: '#e2e8f0',
            stops: [
                { color: '#bae6fd', x: 15, y: 18, alpha: 0.65 },
                { color: '#c7d2fe', x: 84, y: 20, alpha: 0.58 },
                { color: '#99f6e4', x: 78, y: 84, alpha: 0.48 },
                { color: '#dbeafe', x: 20, y: 80, alpha: 0.62 }
            ]
        },
        pearl: {
            style: 'aurora', angle: 120, spread: 68, baseColor: '#f8fafc', baseColor2: '#eef2ff',
            stops: [
                { color: '#ddd6fe', x: 18, y: 22, alpha: 0.55 },
                { color: '#bae6fd', x: 82, y: 16, alpha: 0.58 },
                { color: '#fbcfe8', x: 74, y: 82, alpha: 0.42 },
                { color: '#bfdbfe', x: 22, y: 76, alpha: 0.52 }
            ]
        },
        mint: {
            style: 'mesh', angle: 145, spread: 62, baseColor: '#f0fdf9', baseColor2: '#e0f2fe',
            stops: [
                { color: '#a7f3d0', x: 16, y: 20, alpha: 0.58 },
                { color: '#bae6fd', x: 84, y: 22, alpha: 0.56 },
                { color: '#6ee7b7', x: 75, y: 82, alpha: 0.36 },
                { color: '#c7d2fe', x: 20, y: 80, alpha: 0.46 }
            ]
        }
    };

    const bgTypeInput = document.getElementById('site_bg_type');
    const gradCssInput = document.getElementById('site_bg_gradient_css');
    const gradStateInput = document.getElementById('site_bg_gradient_state');
    const isDarkInput = document.getElementById('site_bg_is_dark');

    const solidColorInput = document.getElementById('site_bg_color');
    const solidHexInput = document.getElementById('site_bg_color_hex');
    const gradStyleSelect = document.getElementById('gradStyleSelect');
    const gradBase1 = document.getElementById('gradBase1');
    const gradBase2 = document.getElementById('gradBase2');
    const gradAngleRange = document.getElementById('gradAngleRange');
    const gradAngleVal = document.getElementById('gradAngleVal');
    const gradSpreadRange = document.getElementById('gradSpreadRange');
    const gradSpreadVal = document.getElementById('gradSpreadVal');
    const stopsListEl = document.getElementById('gradientStopsList');
    const stopsCountLabel = document.getElementById('stopsCountLabel');
    const btnAddStop = document.getElementById('btnAddStop');
    const btnGenerateGradient = document.getElementById('btnGenerateGradient');
    const generatorToneFilter = document.getElementById('generatorToneFilter');
    const btnShuffleSpots = document.getElementById('btnShuffleSpots');

    const fileInput = document.getElementById('site_bg_file');
    const photoThumb = document.getElementById('bgPhotoThumb');
    const overlayOpacityInput = document.getElementById('site_bg_overlay_opacity');
    const overlayOpacityVal = document.getElementById('overlayOpacityVal');
    const imageBlurInput = document.getElementById('site_bg_image_blur');
    const imageBlurVal = document.getElementById('imageBlurVal');
    const overlayToneSelect = document.getElementById('site_bg_overlay_tone');
    const themeSelect = document.getElementById('site_bg_theme');

    const livePreviewMedia = document.getElementById('livePreviewMedia');
    const livePreviewOverlay = document.getElementById('livePreviewOverlay');
    const liveSitePreview = document.getElementById('liveSitePreview');
    const previewThemeBadge = document.getElementById('previewThemeBadge');
    const cssCodePreview = document.getElementById('cssCodePreview');
    const btnCopyCss = document.getElementById('btnCopyCss');

    let currentMode = initial.type || 'gradient';
    let gradState = structuredClone(initial.gradientState);
    let detectedImageIsDark = false;

    const clamp = (val, min, max) => Math.max(min, Math.min(max, val));

    const hexToRgb = (hex) => {
        const clean = String(hex || '').replace('#', '').trim();
        const full = clean.length === 3
            ? clean.split('').map(c => c + c).join('')
            : clean.padEnd(6, '0').slice(0, 6);
        const num = parseInt(full, 16);
        if (Number.isNaN(num)) return { r: 15, g: 23, b: 42 };
        return { r: (num >> 16) & 255, g: (num >> 8) & 255, b: num & 255 };
    };

    const hslToHex = (h, s, l) => {
        const hue = ((h % 360) + 360) % 360;
        const sat = clamp(s, 0, 100) / 100;
        const lig = clamp(l, 0, 100) / 100;
        const a = sat * Math.min(lig, 1 - lig);
        const f = (n) => {
            const k = (n + hue / 30) % 12;
            const color = lig - a * Math.max(Math.min(k - 3, 9 - k, 1), -1);
            return Math.round(255 * color).toString(16).padStart(2, '0');
        };
        return `#${f(0)}${f(8)}${f(4)}`;
    };

    const getRelativeLuminance = (hex) => {
        const { r, g, b } = hexToRgb(hex);
        const toLin = (c) => {
            const v = c / 255;
            return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
        };
        return 0.2126 * toLin(r) + 0.7152 * toLin(g) + 0.0722 * toLin(b);
    };

    const rgbaStr = (hex, alpha) => {
        const { r, g, b } = hexToRgb(hex);
        return `rgba(${r}, ${g}, ${b}, ${Number(alpha).toFixed(2)})`;
    };

    // Анализ средней яркости загруженного изображения на микро-холсте 16x16
    const analyzeImageLuminance = (imgEl) => {
        if (!imgEl || !imgEl.complete || !imgEl.naturalWidth) return;
        try {
            const canvas = document.createElement('canvas');
            canvas.width = 16;
            canvas.height = 16;
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            ctx.drawImage(imgEl, 0, 0, 16, 16);
            const data = ctx.getImageData(0, 0, 16, 16).data;
            let totalLum = 0;
            const pixels = data.length / 4;
            for (let i = 0; i < data.length; i += 4) {
                const r = data[i] / 255;
                const g = data[i + 1] / 255;
                const b = data[i + 2] / 255;
                totalLum += 0.2126 * r + 0.7152 * g + 0.0722 * b;
            }
            detectedImageIsDark = (totalLum / pixels) < 0.48;
            refreshAll();
        } catch {
            detectedImageIsDark = false;
        }
    };

    if (photoThumb && photoThumb.getAttribute('src')) {
        if (photoThumb.complete) {
            analyzeImageLuminance(photoThumb);
        } else {
            photoThumb.addEventListener('load', () => analyzeImageLuminance(photoThumb), { once: true });
        }
    }

    const buildComplexGradientCss = () => {
        const style = gradState.style || 'mesh';
        const angle = clamp(parseInt(gradState.angle, 10) || 135, 0, 360);
        const spread = clamp(parseInt(gradState.spread, 10) || 58, 35, 90);
        const base1 = gradState.baseColor || '#071120';
        const base2 = gradState.baseColor2 || '#0c1e38';
        const stops = Array.isArray(gradState.stops) ? gradState.stops : [];

        if (style === 'linear') {
            const allColors = [base1, ...stops.map(s => s.color), base2];
            const stepPct = allColors.map((col, idx) => `${col} ${Math.round((idx / (allColors.length - 1)) * 100)}%`);
            return `linear-gradient(${angle}deg, ${stepPct.join(', ')})`;
        }

        if (style === 'aurora') {
            const layers = stops.map((s, idx) => {
                const rx = 65 + (idx % 2) * 35;
                const ry = 45 + ((idx + 1) % 2) * 30;
                return `radial-gradient(${rx}% ${ry}% at ${s.x}% ${s.y}%, ${rgbaStr(s.color, s.alpha ?? 0.46)} 0%, transparent ${spread + 8}%)`;
            });
            layers.push(`linear-gradient(${angle}deg, ${base1} 0%, ${base2} 100%)`);
            return layers.join(', ');
        }

        if (style === 'conic') {
            const radialLayers = stops.slice(0, 3).map(s =>
                `radial-gradient(at ${s.x}% ${s.y}%, ${rgbaStr(s.color, s.alpha ?? 0.42)} 0px, transparent ${spread}%)`
            );
            const conicStops = stops.map((s, idx) =>
                `${rgbaStr(s.color, 0.24)} ${Math.round((idx / Math.max(1, stops.length)) * 360)}deg`
            );
            if (stops[0]) {
                conicStops.push(`${rgbaStr(stops[0].color, 0.24)} 360deg`);
            }
            radialLayers.push(`conic-gradient(from ${angle}deg at 50% 50%, ${conicStops.join(', ')})`);
            radialLayers.push(`linear-gradient(${angle}deg, ${base1} 0%, ${base2} 100%)`);
            return radialLayers.join(', ');
        }

        // mesh (по умолчанию)
        const meshLayers = stops.map(s =>
            `radial-gradient(at ${s.x}% ${s.y}%, ${rgbaStr(s.color, s.alpha ?? 0.45)} 0px, transparent ${spread}%)`
        );
        meshLayers.push(`linear-gradient(${angle}deg, ${base1} 0%, ${base2} 100%)`);
        return meshLayers.join(', ');
    };

    const computeAutoIsDark = () => {
        if (currentMode === 'solid') {
            return getRelativeLuminance(solidColorInput.value) < 0.44;
        }
        if (currentMode === 'image') {
            const op = (parseInt(overlayOpacityInput.value, 10) || 0) / 100;
            const toneDark = overlayToneSelect.value === 'dark';
            if (op >= 0.45) return toneDark;
            return detectedImageIsDark;
        }
        // Для градиента усредняем яркость подложки и цветовых узлов
        const baseLum = (getRelativeLuminance(gradState.baseColor) + getRelativeLuminance(gradState.baseColor2)) / 2;
        const stops = gradState.stops || [];
        if (stops.length === 0) return baseLum < 0.44;
        const stopsLum = stops.reduce((acc, s) => acc + getRelativeLuminance(s.color), 0) / stops.length;
        const blendedLum = baseLum * 0.62 + stopsLum * 0.38;
        return blendedLum < 0.44;
    };

    const renderStopsList = () => {
        stopsListEl.innerHTML = '';
        const stops = gradState.stops || [];
        stopsCountLabel.textContent = String(stops.length);
        btnAddStop.disabled = stops.length >= 6;

        stops.forEach((stop, index) => {
            const item = document.createElement('div');
            item.className = 'stop-row-item';
            item.innerHTML = `
                <input type="color" class="stop-color-input" value="${stop.color}" aria-label="Цвет пятна ${index + 1}">
                <div class="stop-coords">
                    <span>X: ${stop.x}%</span>
                    <span>Y: ${stop.y}%</span>
                </div>
                <input type="range" class="stop-alpha-range" min="18" max="80" value="${Math.round((stop.alpha ?? 0.45) * 100)}" title="Интенсивность свечения">
                ${stops.length > 2 ? `<button type="button" class="btn-remove-stop" title="Удалить узел">&times;</button>` : ''}
            `;

            const colorEl = item.querySelector('.stop-color-input');
            const alphaEl = item.querySelector('.stop-alpha-range');
            const removeBtn = item.querySelector('.btn-remove-stop');

            colorEl.addEventListener('input', (e) => {
                gradState.stops[index].color = e.target.value;
                refreshAll();
            });
            alphaEl.addEventListener('input', (e) => {
                gradState.stops[index].alpha = Number(e.target.value) / 100;
                refreshAll();
            });
            removeBtn?.addEventListener('click', () => {
                gradState.stops.splice(index, 1);
                renderStopsList();
                refreshAll();
            });

            stopsListEl.appendChild(item);
        });
    };

    const syncControlsFromGradState = () => {
        gradStyleSelect.value = gradState.style || 'mesh';
        gradBase1.value = gradState.baseColor || '#071120';
        gradBase2.value = gradState.baseColor2 || '#0c1e38';
        gradAngleRange.value = gradState.angle ?? 135;
        gradAngleVal.textContent = `${gradAngleRange.value}°`;
        gradSpreadRange.value = gradState.spread ?? 58;
        gradSpreadVal.textContent = `${gradSpreadRange.value}%`;
        renderStopsList();
    };

    // Процедурный генератор гармоничных сложных градиентов
    const generateProceduralGradient = () => {
        const toneChoice = generatorToneFilter.value;
        const isDarkGen = toneChoice === 'any' ? (Math.random() > 0.32) : (toneChoice === 'dark');
        const styles = ['mesh', 'mesh', 'aurora', 'conic'];
        const chosenStyle = styles[Math.floor(Math.random() * styles.length)];

        const baseHue = Math.floor(Math.random() * 360);
        const harmonyOffsets = [
            [0, 38, 185, 225],
            [0, 55, 120, 295],
            [0, 28, 65, 200],
            [0, 145, 195, 320]
        ][Math.floor(Math.random() * 4)];

        const anchors = [
            { x: 12 + Math.floor(Math.random() * 18), y: 12 + Math.floor(Math.random() * 20) },
            { x: 72 + Math.floor(Math.random() * 20), y: 12 + Math.floor(Math.random() * 22) },
            { x: 68 + Math.floor(Math.random() * 22), y: 70 + Math.floor(Math.random() * 20) },
            { x: 12 + Math.floor(Math.random() * 22), y: 68 + Math.floor(Math.random() * 22) },
            { x: 42 + Math.floor(Math.random() * 18), y: 40 + Math.floor(Math.random() * 22) }
        ];

        const count = 4 + (Math.random() > 0.5 ? 1 : 0);
        const stops = [];

        for (let i = 0; i < count; i++) {
            const h = (baseHue + harmonyOffsets[i % harmonyOffsets.length] + Math.floor(Math.random() * 18 - 9)) % 360;
            const s = isDarkGen ? (68 + Math.floor(Math.random() * 24)) : (65 + Math.floor(Math.random() * 25));
            const l = isDarkGen ? (46 + Math.floor(Math.random() * 16)) : (76 + Math.floor(Math.random() * 14));
            const alpha = isDarkGen
                ? Number((0.34 + Math.random() * 0.20).toFixed(2))
                : Number((0.46 + Math.random() * 0.20).toFixed(2));

            stops.push({
                color: hslToHex(h, s, l),
                x: anchors[i].x,
                y: anchors[i].y,
                alpha
            });
        }

        gradState = {
            style: chosenStyle,
            angle: Math.floor(Math.random() * 72) * 5,
            spread: 52 + Math.floor(Math.random() * 18),
            baseColor: isDarkGen ? hslToHex(baseHue, 48, 7) : hslToHex(baseHue, 32, 96),
            baseColor2: isDarkGen ? hslToHex((baseHue + 32) % 360, 44, 13) : hslToHex((baseHue + 35) % 360, 38, 92),
            stops
        };

        syncControlsFromGradState();
        refreshAll();
    };

    const setMode = (mode) => {
        currentMode = mode;
        bgTypeInput.value = mode;

        document.querySelectorAll('.bg-mode-tab').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.mode === mode);
        });

        document.getElementById('panel_solid').style.display = mode === 'solid' ? 'block' : 'none';
        document.getElementById('panel_gradient').style.display = mode === 'gradient' ? 'block' : 'none';
        document.getElementById('panel_image').style.display = mode === 'image' ? 'block' : 'none';

        refreshAll();
    };

    const refreshAll = () => {
        const compiledGrad = buildComplexGradientCss();
        gradCssInput.value = compiledGrad;
        gradStateInput.value = JSON.stringify(gradState);

        // Обновление предпросмотра
        livePreviewMedia.style.filter = 'none';
        livePreviewMedia.style.transform = 'none';
        livePreviewOverlay.style.background = 'transparent';

        if (currentMode === 'solid') {
            livePreviewMedia.style.background = solidColorInput.value;
            cssCodePreview.textContent = `background-color: ${solidColorInput.value};`;
        } else if (currentMode === 'gradient') {
            livePreviewMedia.style.background = compiledGrad;
            cssCodePreview.textContent = `background: ${compiledGrad};`;
        } else if (currentMode === 'image') {
            const src = photoThumb.getAttribute('src');
            if (src && photoThumb.style.display !== 'none') {
                livePreviewMedia.style.background = `url('${src}') center / cover no-repeat`;
                const blurPx = parseInt(imageBlurInput.value, 10) || 0;
                if (blurPx > 0) {
                    livePreviewMedia.style.filter = `blur(${blurPx}px)`;
                    livePreviewMedia.style.transform = 'scale(1.06)';
                }
                const op = (parseInt(overlayOpacityInput.value, 10) || 0) / 100;
                if (op > 0) {
                    const rgb = overlayToneSelect.value === 'light' ? '255, 255, 255' : '6, 12, 24';
                    livePreviewOverlay.style.background = `rgba(${rgb}, ${op.toFixed(2)})`;
                }
                cssCodePreview.textContent = `background-image: url('/assets/images/uploads/...');`;
            } else {
                livePreviewMedia.style.background = '#1e293b';
                cssCodePreview.textContent = 'Выберите изображение для глобального фона';
            }
        }

        const chosenTheme = themeSelect.value;
        const effectiveIsDark = chosenTheme === 'dark'
            ? true
            : (chosenTheme === 'light' ? false : computeAutoIsDark());

        isDarkInput.value = effectiveIsDark ? '1' : '0';
        liveSitePreview.classList.toggle('is-dark-preview', effectiveIsDark);
        liveSitePreview.classList.toggle('is-light-preview', !effectiveIsDark);
        previewThemeBadge.textContent = effectiveIsDark ? 'Тёмный фон • Светлый текст' : 'Светлый фон • Тёмный текст';
    };

    // События вкладок
    document.querySelectorAll('.bg-mode-tab').forEach(btn => {
        btn.addEventListener('click', () => setMode(btn.dataset.mode));
    });

    // События сплошного цвета
    solidColorInput.addEventListener('input', () => {
        solidHexInput.value = solidColorInput.value;
        refreshAll();
    });
    solidHexInput.addEventListener('input', () => {
        const val = solidHexInput.value.trim();
        if (/^#[0-9a-fA-F]{6}$/.test(val)) {
            solidColorInput.value = val;
            refreshAll();
        }
    });
    document.querySelectorAll('#solidQuickSwatches .swatch-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            solidColorInput.value = chip.dataset.color;
            solidHexInput.value = chip.dataset.color;
            refreshAll();
        });
    });

    // События конструктора градиентов
    btnGenerateGradient.addEventListener('click', generateProceduralGradient);

    btnShuffleSpots.addEventListener('click', () => {
        gradState.stops = (gradState.stops || []).map(s => ({
            ...s,
            x: 10 + Math.floor(Math.random() * 80),
            y: 10 + Math.floor(Math.random() * 80)
        }));
        renderStopsList();
        refreshAll();
    });

    document.querySelectorAll('#gradientPresets .preset-pill').forEach(pill => {
        pill.addEventListener('click', () => {
            const preset = PRESETS[pill.dataset.preset];
            if (!preset) return;
            gradState = structuredClone(preset);
            syncControlsFromGradState();
            refreshAll();
        });
    });

    gradStyleSelect.addEventListener('change', () => {
        gradState.style = gradStyleSelect.value;
        refreshAll();
    });
    gradBase1.addEventListener('input', () => {
        gradState.baseColor = gradBase1.value;
        refreshAll();
    });
    gradBase2.addEventListener('input', () => {
        gradState.baseColor2 = gradBase2.value;
        refreshAll();
    });
    gradAngleRange.addEventListener('input', () => {
        gradState.angle = parseInt(gradAngleRange.value, 10) || 135;
        gradAngleVal.textContent = `${gradState.angle}°`;
        refreshAll();
    });
    gradSpreadRange.addEventListener('input', () => {
        gradState.spread = parseInt(gradSpreadRange.value, 10) || 58;
        gradSpreadVal.textContent = `${gradState.spread}%`;
        refreshAll();
    });

    btnAddStop.addEventListener('click', () => {
        if ((gradState.stops || []).length >= 6) return;
        gradState.stops.push({
            color: hslToHex(Math.floor(Math.random() * 360), 75, 55),
            x: 15 + Math.floor(Math.random() * 70),
            y: 15 + Math.floor(Math.random() * 70),
            alpha: 0.42
        });
        renderStopsList();
        refreshAll();
    });

    // События фотографии
    fileInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = (ev) => {
            photoThumb.src = ev.target.result;
            photoThumb.style.display = 'block';
            photoThumb.onload = () => analyzeImageLuminance(photoThumb);
            refreshAll();
        };
        reader.readAsDataURL(file);
    });

    overlayOpacityInput.addEventListener('input', () => {
        overlayOpacityVal.textContent = `${overlayOpacityInput.value}%`;
        refreshAll();
    });
    imageBlurInput.addEventListener('input', () => {
        imageBlurVal.textContent = `${imageBlurInput.value}px`;
        refreshAll();
    });
    overlayToneSelect.addEventListener('change', refreshAll);
    themeSelect.addEventListener('change', refreshAll);

    btnCopyCss.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(cssCodePreview.textContent || '');
            btnCopyCss.innerHTML = '<i class="fas fa-check"></i>';
            setTimeout(() => { btnCopyCss.innerHTML = '<i class="fas fa-copy"></i>'; }, 1400);
        } catch {
            // Игнорируем отсутствие доступа к буферу
        }
    });

    syncControlsFromGradState();
    setMode(currentMode);
})();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

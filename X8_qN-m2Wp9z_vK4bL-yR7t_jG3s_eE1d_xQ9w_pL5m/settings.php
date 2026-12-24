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
    if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        redirectWithNotification('settings.php', 'Запрос превышает лимит PHP (' . ini_get('post_max_size') . '). Уменьшите размер файлов.', 'error');
    }
    requireValidCsrf('settings.php');
    $values = [];
    $newFiles = [];
    $reset = isset($_POST['reset_global_bg']);

    if ($reset) {
        $legacySectionKeys = array_merge($legacySectionKeys, [
            'site_bg_type', 'site_bg_color', 'site_bg_gradient_css', 'site_bg_gradient_state',
            'site_bg_overlay_opacity', 'site_bg_overlay_tone', 'site_bg_image_blur',
            'site_bg_theme', 'site_bg_is_dark',
        ]);
        $values['site_bg_type'] = 'gradient';
    } else {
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
        ];
        foreach ($checkboxes as $cb) {
            $val = (isset($_POST[$cb]) && (string)$_POST[$cb] === '1') ? 1 : 0;
            $key = substr($cb, 8);
            $values[$key] = $val;
        }

        $textSettings = [
            'site_title', 'company_name', 'phone', 'company_email', 'company_address',
            'copyright_text', 'developer_text',
            'social_tg_url', 'social_vk_url', 'social_youtube_url', 'social_max_url',
        ];
        foreach ($textSettings as $tKey) {
            if (isset($_POST['setting_' . $tKey])) {
                $value = cleanInput($_POST['setting_' . $tKey]);
                $values[$tKey] = $value;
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
                $values['site_bg_gradient_state'] = json_encode($decodedState, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        }

        $values['site_bg_type'] = $bgType;
        $values['site_bg_color'] = $solidColor;
        $values['site_bg_gradient_css'] = $gradientCss;
        $values['site_bg_overlay_opacity'] = $overlayOpacity;
        $values['site_bg_overlay_tone'] = $overlayTone;
        $values['site_bg_image_blur'] = $imageBlur;
        $values['site_bg_theme'] = $themeMode;
        $values['site_bg_is_dark'] = $isDarkFlag;

        $fields = [
            'site_bg_file' => ['site_bg_image', 'Фон', BACKGROUND_MAX_BYTES],
            'logo' => ['logo_path', 'Логотип', 5 * 1024 * 1024],
            'favicon' => ['favicon_path', 'Иконка', 5 * 1024 * 1024],
        ];
        foreach ($fields as $field => [$key, $label, $limit]) {
            if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $upload = uploadImage($_FILES[$field], maxSize: $limit);
            if (!$upload['success']) {
                foreach ($newFiles as $path) {
                    deleteImageFromServer($path);
                }
                redirectWithNotification('settings.php', $label . '. ' . $upload['error'], 'error');
            }
            $newFiles[$key] = $upload['path'];
        }
    }

    if (!saveSiteSettings($conn, $values, $legacySectionKeys, $newFiles)) {
        redirectWithNotification('settings.php', 'Не удалось сохранить настройки. Проверьте журнал ошибок сервера.', 'error');
    }
    logAdminAction($conn, $reset ? 'settings_reset' : 'settings_update', $reset ? 'Сброшен глобальный фон' : 'Обновлены настройки сайта');
    redirectWithNotification('settings.php', $reset ? 'Глобальный фон сброшен' : 'Настройки успешно сохранены', 'success');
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
        <form method="POST" action="" enctype="multipart/form-data" id="settingsForm"
              data-background="<?= e(json_encode($frontendBgConfig, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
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
                    <button type="submit" name="reset_global_bg" value="1" class="btn-reset-bg" formnovalidate>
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
                                            <small>JPG, PNG, WebP, SVG до 20 МБ</small>
                                        </div>
                                        <input type="file" name="site_bg_file" id="site_bg_file" accept="image/*" class="bg-photo-input">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group col-md-6">
                                        <label for="site_bg_overlay_opacity">Вуаль поверх фото: <strong id="overlayOpacityVal"><?= (int)$frontendBgConfig['overlayOpacity'] ?>%</strong></label>
                                        <input type="range" id="site_bg_overlay_opacity" name="site_bg_overlay_opacity" min="0" max="85" step="1" value="<?= (int)$frontendBgConfig['overlayOpacity'] ?>" class="studio-range">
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
<script src="/assets/js/adminSettings.js?version=<?= e($version_code) ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

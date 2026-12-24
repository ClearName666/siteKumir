<?php

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../Cache.php';

if (!isset($cache) || !($cache instanceof Cache)) {
    $cache = new Cache();
}

sendSecurityHeaders();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/article-functions.php';
require_once __DIR__ . '/faq-functions.php';
require_once __DIR__ . '/news-functions.php';
require_once __DIR__ . '/publication-list.php';
require_once __DIR__ . '/product-functions.php';
require_once __DIR__ . '/contact-functions.php';
require_once __DIR__ . '/auth-functions.php';

function publicFormsEnabled(mysqli $conn): bool {
    return (int)getSetting($conn, 'form_view', 0) === 1;
}

// Учитываем и отправку со страницы, открытой до отключения форм в админке.
function requirePublicFormsEnabled(mysqli $conn): void {
    if (!publicFormsEnabled($conn)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Приём заявок через сайт временно отключён.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/**
 * Пакетное кэширование системных изображений (1 запрос вместо отдельных запросов на каждый ключ)
 */
function getImage(mysqli $conn, string $key): array {
    static $imagesMap = null;
    global $cache;

    if ($imagesMap === null) {
        $cachedMap = $cache->get('images_map_all');
        if (is_array($cachedMap)) {
            $imagesMap = $cachedMap;
        } else {
            $imagesMap = [];
            $result = $conn->query('SELECT image_key, image_path, alt_text FROM images');
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $imagesMap[$row['image_key']] = [
                        'image_path' => (string)($row['image_path'] ?? ''),
                        'alt_text'   => (string)($row['alt_text'] ?? ''),
                    ];
                }
                $result->free();
                $cache->set('images_map_all', $imagesMap);
            }
        }
    }

    return $imagesMap[$key] ?? ['image_path' => '', 'alt_text' => ''];
}

function getNavigationMenu(mysqli $conn): array {
    return getMenuItems($conn);
}

/**
 * Построение двухуровневого дерева публичного меню за один проход (отбрасывает подпункты с неактивным родителем)
 */
function buildPublicMenuTree(array $items): array {
    $byId = [];
    foreach ($items as $item) {
        $id = (int)($item['id'] ?? 0);
        if ($id <= 0) {
            continue;
        }
        $item['children'] = [];
        $byId[$id] = $item;
    }

    $tree = [];
    foreach ($byId as $id => &$item) {
        $parentId = (int)($item['parent_id'] ?? 0);
        if ($parentId === 0) {
            $tree[] = &$item;
        } elseif (isset($byId[$parentId])) {
            $byId[$parentId]['children'][] = &$item;
        }
    }
    unset($item);

    return $tree;
}

/**
 * Нормализация локального пути ссылки для подсветки активного пункта меню
 */
function normalizeMenuPath(string $url): string {
    $path = (string)(parse_url($url, PHP_URL_PATH) ?? '');
    if ($path === '' || $path === '/') {
        return '/index.php';
    }
    return '/' . ltrim($path, '/');
}

/**
 * Проверка активности конкретного пункта меню без ложных срабатываний на якоря #sec-* и внешние домены
 */
function isMenuUrlActive(string $itemUrl, string $currentUri, bool $isChild = false): bool {
    $trimmed = trim($itemUrl);
    if ($trimmed === '' || $trimmed === '#' || str_starts_with($trimmed, '#')) {
        return false;
    }

    $scheme = parse_url($trimmed, PHP_URL_SCHEME);
    if (is_string($scheme) && $scheme !== '') {
        return false;
    }

    // Якорные подпункты (/index.php#sec-advantages) не должны подсвечивать сразу несколько веток на главной
    $fragment = parse_url($trimmed, PHP_URL_FRAGMENT);
    if ($isChild && is_string($fragment) && $fragment !== '') {
        return false;
    }

    $itemPath = normalizeMenuPath($trimmed);
    $currPath = normalizeMenuPath($currentUri);
    if ($itemPath !== $currPath) {
        return false;
    }

    $itemQuery = (string)(parse_url($trimmed, PHP_URL_QUERY) ?? '');
    if ($itemQuery !== '') {
        $currQuery = (string)(parse_url($currentUri, PHP_URL_QUERY) ?? '');
        parse_str($itemQuery, $itemParams);
        parse_str($currQuery, $currParams);
        foreach ($itemParams as $k => $v) {
            if (!isset($currParams[$k]) || (string)$currParams[$k] !== (string)$v) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Проверка активности ветки верхнего уровня меню (учитывая подпункты)
 */
function isMenuBranchActive(array $item, string $currentUri): bool {
    $url = (string)($item['url'] ?? '');
    $currPath = normalizeMenuPath($currentUri);

    // На главной странице подсвечиваем только основную ветку с чистым /index.php или /index.php#sec-hero
    if ($currPath === '/index.php') {
        $trimmed = trim($url);
        if ($trimmed === '/' || $trimmed === '/index.php' || $trimmed === '/index.php#sec-hero' || $trimmed === '/#sec-hero') {
            return true;
        }
        return false;
    }

    if (isMenuUrlActive($url, $currentUri, false)) {
        return true;
    }

    if (!empty($item['children']) && is_array($item['children'])) {
        foreach ($item['children'] as $child) {
            if (isMenuUrlActive((string)($child['url'] ?? ''), $currentUri, true)) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Определяет, нужно ли рендерить векторную эмблему КУМИР с currentColor вместо старого белого SVG по умолчанию
 */
function shouldUseDefaultKumirEmblem(string $logoPath): bool {
    $clean = trim($logoPath, " \t\n\r\0\x0B/");
    if ($clean === '') {
        return true;
    }
    return str_ends_with(strtolower($clean), '6a295569ccda2_1781093737_logo.svg');
}

/**
 * Векторная эмблема КУМИР (с внутренней дугой «НАУЧНО-ТЕХНИЧЕСКИЙ ЦЕНТР» и поддержкой currentColor)
 */
function renderKumirBrandSvg(string $className = 'kumir-emblem-svg'): string {
    $emblemClass = $className;
    ob_start();
    include __DIR__ . '/kumir-emblem.php';
    return (string)ob_get_clean();
}

/**
 * SVG-иконки преимуществ для секции «Преимущества НТЦ КУМИР»
 */
function renderAdvantageSvgIcon(string $iconKey): string {
    return match ($iconKey) {
        'bulb' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.75c.64.54 1 1.33 1 2.17V18h6v-1.08c0-.84.36-1.63 1-2.17A7 7 0 0 0 12 2Z"/><path d="M12 8v4"/><path d="M10 10h4"/></svg>',
        'gost' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h7"/><path d="M14 2v6h6"/><path d="M8 13h5"/><path d="M8 9h2"/><circle cx="17.5" cy="16.5" r="3"/><path d="m16 19-1 3 2.5-1.2L20 22l-1-3"/></svg>',
        'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>',
        'support' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 14v-2a9 9 0 0 1 18 0v2"/><path d="M21 15a2 2 0 0 1-2 2h-1v-5h1a2 2 0 0 1 2 2v1ZM3 15a2 2 0 0 0 2 2h1v-5H5a2 2 0 0 0-2 2v1Z"/><path d="M19 17v1a3 3 0 0 1-3 3h-3"/><circle cx="12" cy="21" r="1"/></svg>',
        'gov' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M4 10h16"/><path d="M12 3 3 10h18L12 3Z"/><path d="M6 10v8M10 10v8M14 10v8M18 10v8"/></svg>',
        'team' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        default => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>',
    };
}

/**
 * SVG-иконки для секции «Сотрудничество» (этапы и карточки партнёров)
 */
function renderCooperationSvgIcon(string $iconKey): string {
    return match ($iconKey) {
        'doc' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="19" rx="2.2"/><path d="M8.5 9h7M8.5 13h7M8.5 17h4"/><path d="m17.5 19.5 5-5a1.5 1.5 0 0 1 2.1 2.1l-5 5-2.8.7.7-2.8Z"/></svg>',
        'search' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12.5" cy="12.5" r="7.5"/><path d="m18 18 5.5 5.5"/></svg>',
        'bulb' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.5 21h7M11.5 24.5h5"/><path d="M14 4a7.5 7.5 0 0 0-4.3 13.65c.7.56 1.1 1.4 1.1 2.3V21h6.4v-1.05c0-.9.4-1.74 1.1-2.3A7.5 7.5 0 0 0 14 4Z"/></svg>',
        'gear' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="14" cy="14" r="3.6"/><path d="M22.2 17.2a1.8 1.8 0 0 0 .36 1.98l.07.07a2.2 2.2 0 1 1-3.11 3.11l-.07-.07a1.8 1.8 0 0 0-1.98-.36 1.8 1.8 0 0 0-1.1 1.65V24a2.2 2.2 0 1 1-4.4 0v-.1a1.8 1.8 0 0 0-1.1-1.65 1.8 1.8 0 0 0-1.98.36l-.07.07a2.2 2.2 0 1 1-3.11-3.11l.07-.07a1.8 1.8 0 0 0 .36-1.98 1.8 1.8 0 0 0-1.65-1.1H4a2.2 2.2 0 1 1 0-4.4h.1a1.8 1.8 0 0 0 1.65-1.1 1.8 1.8 0 0 0-.36-1.98l-.07-.07a2.2 2.2 0 1 1 3.11-3.11l.07.07a1.8 1.8 0 0 0 1.98.36h.1a1.8 1.8 0 0 0 1.1-1.65V4a2.2 2.2 0 1 1 4.4 0v.1a1.8 1.8 0 0 0 1.1 1.65 1.8 1.8 0 0 0 1.98-.36l.07-.07a2.2 2.2 0 1 1 3.11 3.11l-.07.07a1.8 1.8 0 0 0-.36 1.98v.1a1.8 1.8 0 0 0 1.65 1.1H24a2.2 2.2 0 1 1 0 4.4h-.1a1.8 1.8 0 0 0-1.7 1.02Z"/></svg>',
        'support' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 16v-2a9 9 0 0 1 18 0v2"/><rect x="3.5" y="14.5" width="3.8" height="6.5" rx="1.8"/><rect x="20.7" y="14.5" width="3.8" height="6.5" rx="1.8"/><path d="M22.5 21v1a3 3 0 0 1-3 3H15"/><circle cx="13.8" cy="25" r="1.1"/></svg>',
        'supplier' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M24 8 8 16v18l16 8 16-8V16L24 8Z"/><path d="M8 16l16 8 16-8"/><path d="M24 24v18"/><path d="m16 12 16 8"/><path d="m8 16-4-4 16-7 4 3"/><path d="m40 16 4-4-16-7-4 3"/></svg>',
        'integrator' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="24" cy="18" r="5"/><path d="M24 8v3M24 25v3M14 18h3M31 18h3M17 11l2.2 2.2M28.8 22.8 31 25M31 11l-2.2 2.2M19.2 22.8 17 25"/><circle cx="11" cy="37" r="3.5"/><circle cx="24" cy="40" r="3.5"/><circle cx="37" cy="37" r="3.5"/><path d="M19.5 27.5 13 34M24 28v8.5M28.5 27.5 35 34"/><path d="M14.5 37.5 20.5 39.2M27.5 39.2 33.5 37.5"/></svg>',
        'handshake' => '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 19 8-8 7 3 5-3 8 8"/><path d="m14 11-8 8 6 7 4-3"/><path d="m34 11 8 8-6 7-8-7-5 4a3 3 0 0 1-4.2-.3L17 21l7-7"/><path d="m15 26 7 7a2.8 2.8 0 0 0 4 0l9-9"/><path d="m19 30 3.5 3.5M23 34l3 3"/></svg>',
        default => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 25s9-4.5 9-11.2V6.5L14 3 5 6.5v7.3C5 20.5 14 25 14 25Z"/><path d="m10 14 2.8 2.8 5.5-5.6"/></svg>',
    };
}

/**
 * Определение тёмного оттенка HEX-цвета по относительной яркости (WCAG)
 */
function isHexColorDark(string $hex): bool {
    $clean = ltrim(trim($hex), '#');
    if (strlen($clean) === 3) {
        $clean = $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2];
    }
    if (strlen($clean) < 6 || !ctype_xdigit(substr($clean, 0, 6))) {
        return true;
    }
    $r = hexdec(substr($clean, 0, 2)) / 255;
    $g = hexdec(substr($clean, 2, 2)) / 255;
    $b = hexdec(substr($clean, 4, 2)) / 255;

    $toLinear = static fn(float $c): float => ($c <= 0.03928) ? ($c / 12.92) : (($c + 0.055) / 1.055) ** 2.4;
    $luminance = 0.2126 * $toLinear($r) + 0.7152 * $toLinear($g) + 0.0722 * $toLinear($b);

    return $luminance < 0.44;
}

/**
 * Многослойный градиент по умолчанию (Mesh Aurora)
 */
function getDefaultComplexGradient(): string {
    return 'radial-gradient(at 14% 18%, rgba(29, 78, 216, 0.52) 0px, transparent 58%), '
         . 'radial-gradient(at 84% 16%, rgba(14, 165, 233, 0.42) 0px, transparent 54%), '
         . 'radial-gradient(at 76% 84%, rgba(16, 185, 129, 0.34) 0px, transparent 58%), '
         . 'radial-gradient(at 18% 82%, rgba(99, 102, 241, 0.38) 0px, transparent 56%), '
         . 'linear-gradient(135deg, #071120 0%, #0c1e38 50%, #091526 100%)';
}

/**
 * Единая конфигурация глобального фона сайта (кэшируется в рамках запроса)
 */
function getGlobalBackgroundConfig(mysqli $conn): array {
    static $cachedConfig = null;
    if ($cachedConfig !== null) {
        return $cachedConfig;
    }

    $rawType = (string)getSetting($conn, 'site_bg_type', '');
    $fallbackImg = sanitizeAssetPath(getImage($conn, 'image_background_all')['image_path'] ?? '');
    $settingImg = sanitizeAssetPath((string)getSetting($conn, 'site_bg_image', ''));
    $imagePath = $settingImg !== '' ? $settingImg : $fallbackImg;

    if (!in_array($rawType, ['solid', 'gradient', 'image'], true)) {
        $type = ($imagePath !== '') ? 'image' : 'gradient';
    } else {
        $type = $rawType;
    }

    if ($type === 'image' && $imagePath === '') {
        $type = 'gradient';
    }

    $solidColor = sanitizeCssColor((string)getSetting($conn, 'site_bg_color', ''), '#0b192c');
    $gradientCss = sanitizeCssGradient((string)getSetting($conn, 'site_bg_gradient_css', ''), getDefaultComplexGradient());
    $overlayOpacity = max(0, min(85, (int)getSetting($conn, 'site_bg_overlay_opacity', 0)));
    $overlayTone = ((string)getSetting($conn, 'site_bg_overlay_tone', 'dark') === 'light') ? 'light' : 'dark';
    $imageBlur = max(0, min(24, (int)getSetting($conn, 'site_bg_image_blur', 0)));

    $themeMode = (string)getSetting($conn, 'site_bg_theme', 'auto');
    if (!in_array($themeMode, ['auto', 'dark', 'light'], true)) {
        $themeMode = 'auto';
    }

    $storedIsDark = getSetting($conn, 'site_bg_is_dark', null);
    if ($themeMode === 'dark') {
        $isDark = true;
    } elseif ($themeMode === 'light') {
        $isDark = false;
    } elseif ($storedIsDark !== null && $storedIsDark !== '') {
        $isDark = ((string)$storedIsDark === '1');
    } else {
        if ($type === 'solid') {
            $isDark = isHexColorDark($solidColor);
        } elseif ($type === 'image') {
            // Если включено сильное тёмное затемнение поверх фото — используем светлую типографику
            $isDark = ($overlayTone === 'dark' && $overlayOpacity >= 40);
        } else {
            $isDark = true;
        }
    }

    $cachedConfig = [
        'type'            => $type,
        'solid_color'     => $solidColor,
        'image_path'      => $imagePath,
        'gradient_css'    => $gradientCss,
        'overlay_opacity' => $overlayOpacity,
        'overlay_tone'    => $overlayTone,
        'image_blur'      => $imageBlur,
        'theme_mode'      => $themeMode,
        'is_dark'         => $isDark,
    ];

    return $cachedConfig;
}

/** Сообщаем браузеру о фоновом изображении до загрузки стилей страницы. */
function preloadSiteBackground(mysqli $conn): void {
    $cfg = getGlobalBackgroundConfig($conn);
    if ($cfg['type'] === 'image') {
        echo '<link rel="preload" as="image" fetchpriority="high" href="/' . e($cfg['image_path']) . '">';
    }
}

/**
 * Классы для тега <body> с учётом контрастности глобального фона
 */
function getSiteBodyClass(mysqli $conn, string $extraClass = ''): string {
    $cfg = getGlobalBackgroundConfig($conn);
    $classes = [$cfg['is_dark'] ? 'theme-bg-dark' : 'theme-bg-light'];
    if (trim($extraClass) !== '') {
        $classes[] = trim($extraClass);
    }
    return implode(' ', $classes);
}

/**
 * Рендеринг GPU-ускоренного фиксированного глобального фона (без тяжёлого background-attachment: fixed)
 */
function renderGlobalBackgroundLayer(mysqli $conn): void {
    $cfg = getGlobalBackgroundConfig($conn);
    $type = $cfg['type'];

    if ($type === 'solid') {
        echo '<div class="site-global-bg" aria-hidden="true" style="background-color: ' . e($cfg['solid_color']) . ';"></div>';
        return;
    }

    if ($type === 'image' && $cfg['image_path'] !== '') {
        $url = '/' . ltrim($cfg['image_path'], '/');
        $blur = (int)$cfg['image_blur'];
        $mediaStyle = $blur > 0 ? ' style="filter:blur(' . $blur . 'px);transform:scale(1.06) translateZ(0)"' : '';

        echo '<div class="site-global-bg" aria-hidden="true">';
        echo '<img class="site-global-bg__media" src="' . e($url) . '" alt="" fetchpriority="high" decoding="sync"' . $mediaStyle . '>';

        $opacity = (int)$cfg['overlay_opacity'];
        if ($opacity > 0) {
            $alpha = round($opacity / 100, 2);
            $rgb = ($cfg['overlay_tone'] === 'light') ? '255, 255, 255' : '6, 12, 24';
            echo '<div class="site-global-bg__overlay" style="background-color: rgba(' . $rgb . ', ' . $alpha . ');"></div>';
        }
        echo '</div>';
        return;
    }

    echo '<div class="site-global-bg" aria-hidden="true" style="background: ' . e($cfg['gradient_css']) . ';"></div>';
}

/**
 * Обрезка описания для SEO/карточек (возвращает чистый текст без двойного HTML-экранирования)
 */
function truncateDescription(?string $text, int $length = 160): string {
    return truncatePlainText($text, $length, '...');
}

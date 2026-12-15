<?php

require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../Cache.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (!isset($cache) || !($cache instanceof Cache)) {
    $cache = new Cache();
}

/**
 * Нативная загрузка переменных из файла .env в корне сайта (без внешних зависимостей)
 */
(static function (): void {
    $candidates = [
        dirname(__DIR__) . '/.env',
        dirname(__DIR__, 2) . '/.env',
    ];

    foreach ($candidates as $envFile) {
        if (!is_file($envFile) || !is_readable($envFile)) {
            continue;
        }

        $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            break;
        }

        foreach ($lines as $rawLine) {
            $line = trim(ltrim($rawLine, "\xEF\xBB\xBF"));
            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
                continue;
            }
            if (str_starts_with($line, 'export ')) {
                $line = trim(substr($line, 7));
            }

            $eqPos = strpos($line, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $eqPos));
            if ($key === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key)) {
                continue;
            }

            $val = trim(substr($line, $eqPos + 1));
            $len = strlen($val);
            if ($len >= 2 && (($val[0] === '"' && $val[$len - 1] === '"') || ($val[0] === "'" && $val[$len - 1] === "'"))) {
                $val = substr($val, 1, -1);
            } else {
                $commentPos = strpos($val, ' #');
                if ($commentPos !== false) {
                    $val = rtrim(substr($val, 0, $commentPos));
                }
            }

            if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
                if (function_exists('putenv')) {
                    @putenv("{$key}={$val}");
                }
            }
        }
        break;
    }
})();

$readEnv = static function (string $key, string $default): string {
    if (array_key_exists($key, $_ENV) && is_scalar($_ENV[$key])) {
        return (string)$_ENV[$key];
    }
    $val = getenv($key);
    return ($val !== false) ? (string)$val : $default;
};

if (!defined('DB_HOST')) {
    define('DB_HOST', $readEnv('DB_HOST', 'localhost') ?: 'localhost');
}
if (!defined('DB_USER')) {
    define('DB_USER', $readEnv('DB_USER', 'root') ?: 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', $readEnv('DB_PASS', 'password'));
}
if (!defined('DB_NAME')) {
    define('DB_NAME', $readEnv('DB_NAME', 'ntc-kumir') ?: 'ntc-kumir');
}
unset($readEnv);

function getDBConnection(): mysqli {
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    mysqli_report(MYSQLI_REPORT_OFF);

    try {
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    } catch (Throwable $e) {
        error_log('Database connection exception: ' . $e->getMessage());
        if (!headers_sent()) {
            http_response_code(503);
            header('Content-Type: text/html; charset=UTF-8');
        }
        exit('Сервис временно недоступен. Пожалуйста, попробуйте обновить страницу позже.');
    }

    if ($conn->connect_errno) {
        error_log('Database connection error (' . $conn->connect_errno . '): ' . $conn->connect_error);
        if (!headers_sent()) {
            http_response_code(503);
            header('Content-Type: text/html; charset=UTF-8');
        }
        exit('Сервис временно недоступен. Пожалуйста, попробуйте обновить страницу позже.');
    }

    if (!$conn->set_charset('utf8mb4')) {
        error_log('Failed to set charset utf8mb4: ' . $conn->error);
    }

    // Один запрос инициализации сессии вместо 5 отдельных запросов на каждый HTTP-вызов
    $conn->query("SET SESSION sql_mode = '', time_zone = '+03:00'");

    return $conn;
}

/**
 * Сброс кэша настроек (в памяти текущего запроса и в файловом кэше)
 */
function clearSettingsCache(): void {
    global $cache;
    getSetting(null, '__reset_runtime_cache__');
    if ($cache instanceof Cache) {
        $cache->delete('settings_all_map');
        $cache->deleteByPrefix('settings_');
    }
}

/**
 * O(1) получение настройки сайта с двухуровневым кэшированием (RAM + файл)
 */
function getSetting(?mysqli $conn, string $key, mixed $default = null): mixed {
    static $settingsMap = null;
    global $cache;

    if ($key === '__reset_runtime_cache__') {
        $settingsMap = null;
        return null;
    }

    if ($settingsMap === null) {
        $cached = ($cache instanceof Cache) ? $cache->get('settings_all_map') : null;
        if (is_array($cached)) {
            $settingsMap = $cached;
        } else {
            $settingsMap = [];
            $db = $conn ?? getDBConnection();
            $result = $db->query('SELECT setting_key, setting_value FROM settings');
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $settingsMap[$row['setting_key']] = $row['setting_value'];
                }
                $result->free();
                if ($cache instanceof Cache) {
                    $cache->set('settings_all_map', $settingsMap);
                }
            }
        }
    }

    return $settingsMap[$key] ?? $default;
}

/**
 * Кэшируемое получение активных пунктов меню
 */
function getMenuItems(mysqli $conn): array {
    global $cache;
    $cacheKey = 'system_menu';

    if ($cache instanceof Cache) {
        $cached = $cache->get($cacheKey);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }
    }

    try {
        $result = @$conn->query('SELECT * FROM menu_items WHERE is_active = 1 ORDER BY sort_order');
    } catch (Throwable $e) {
        return function_exists('getDefaultMenuItems') ? getDefaultMenuItems() : [];
    }
    if (!($result instanceof mysqli_result)) {
        return function_exists('getDefaultMenuItems') ? getDefaultMenuItems() : [];
    }

    $items = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();

    if (empty($items)) {
        return function_exists('getDefaultMenuItems') ? getDefaultMenuItems() : [];
    }

    // До выполнения миграции v3 (например, при запуске со старым дампом БД на другом ПК)
    // отдаём актуальное меню v3 с разделами «Решения», «Каталог» и «Руководства и инструкции»
    if ((int)getSetting($conn, 'sections_v3_migrated', 0) !== 1 && function_exists('getDefaultMenuItems')) {
        $hasV3Links = false;
        foreach ($items as $mRow) {
            $u = (string)($mRow['url'] ?? '');
            if (str_contains($u, 'solutions.php') || str_contains($u, 'guides.php')) {
                $hasV3Links = true;
                break;
            }
        }
        if (!$hasV3Links) {
            return getDefaultMenuItems();
        }
    }

    if ($cache instanceof Cache) {
        $cache->set($cacheKey, $items);
    }
    return $items;
}

function getAdvantages(mysqli $conn): array {
    global $cache;
    $cacheKey = 'advantages_active_all';

    if ($cache instanceof Cache) {
        $cached = $cache->get($cacheKey);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }
    }

    try {
        $result = @$conn->query('SELECT * FROM advantages WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    } catch (Throwable $e) {
        return [];
    }
    if (!($result instanceof mysqli_result)) {
        return [];
    }

    $items = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();

    if (($cache instanceof Cache) && !empty($items)) {
        $cache->set($cacheKey, $items);
    }
    return $items;
}

/**
 * Базовые элементы секции «Сотрудничество» (используются до первичной миграции БД)
 */
function getDefaultCooperationData(): array {
    return [
        'steps' => [
            ['id' => 1, 'item_type' => 'step', 'card_slot' => 'auto', 'badge_num' => '01', 'title' => 'Заявка', 'subtitle' => 'Оставьте заявку на сотрудничество', 'bullets_text' => '', 'icon_key' => 'doc', 'sort_order' => 10, 'is_active' => 1],
            ['id' => 2, 'item_type' => 'step', 'card_slot' => 'auto', 'badge_num' => '02', 'title' => 'Аудит', 'subtitle' => 'Анализируем ваши потребности и возможности', 'bullets_text' => '', 'icon_key' => 'search', 'sort_order' => 20, 'is_active' => 1],
            ['id' => 3, 'item_type' => 'step', 'card_slot' => 'auto', 'badge_num' => '03', 'title' => 'Решение', 'subtitle' => 'Формируем оптимальное предложение', 'bullets_text' => '', 'icon_key' => 'bulb', 'sort_order' => 30, 'is_active' => 1],
            ['id' => 4, 'item_type' => 'step', 'card_slot' => 'auto', 'badge_num' => '04', 'title' => 'Внедрение', 'subtitle' => 'Реализуем проект и обучаем команду', 'bullets_text' => '', 'icon_key' => 'gear', 'sort_order' => 40, 'is_active' => 1],
            ['id' => 5, 'item_type' => 'step', 'card_slot' => 'auto', 'badge_num' => '05', 'title' => 'Поддержка', 'subtitle' => 'Сопровождаем и развиваем дальше', 'bullets_text' => '', 'icon_key' => 'support', 'sort_order' => 50, 'is_active' => 1],
        ],
        'cards' => [
            [
                'id' => 6,
                'item_type' => 'card',
                'card_slot' => 'left',
                'badge_num' => '',
                'title' => 'Для поставщиков',
                'subtitle' => 'Станьте частью нашей экосистемы и расширьте сбытовые возможности',
                'bullets_text' => "Стабильный долгосрочный спрос\nПрозрачные условия сотрудничества\nТехническая и маркетинговая поддержка\nСовместное участие в проектах",
                'icon_key' => 'supplier',
                'sort_order' => 10,
                'is_active' => 1,
            ],
            [
                'id' => 7,
                'item_type' => 'card',
                'card_slot' => 'right',
                'badge_num' => '',
                'title' => 'Для интеграторов',
                'subtitle' => 'Расширяйте экспертизу, используя наши технологии и компетенции',
                'bullets_text' => "Доступ к передовым технологиям и продуктам\nМетодическая и техническая поддержка\nСовместные проекты и экспертиза\nПривлекательные условия сотрудничества",
                'icon_key' => 'integrator',
                'sort_order' => 20,
                'is_active' => 1,
            ],
        ],
    ];
}

/**
 * Кэшируемое получение активных этапов и карточек секции «Сотрудничество»
 */
function getCooperationItems(mysqli $conn): array {
    global $cache;
    $cacheKey = 'cooperation_active_all';

    if ($cache instanceof Cache) {
        $cached = $cache->get($cacheKey);
        if (is_array($cached) && isset($cached['steps'], $cached['cards'])) {
            return $cached;
        }
    }

    try {
        $result = @$conn->query('SELECT * FROM cooperation_items WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
        if (!$result) {
            return getDefaultCooperationData();
        }
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    } catch (Throwable $e) {
        error_log('Cooperation query fallback: ' . $e->getMessage());
        return getDefaultCooperationData();
    }

    $grouped = ['steps' => [], 'cards' => []];
    foreach ($rows as $row) {
        if (($row['item_type'] ?? '') === 'card') {
            $grouped['cards'][] = $row;
        } else {
            $grouped['steps'][] = $row;
        }
    }

    if ($cache instanceof Cache) {
        $cache->set($cacheKey, $grouped);
    }

    return $grouped;
}

/**
 * Пакетное кэширование текстовых блоков (1 запрос ко всем блокам вместо N запросов)
 */
function getContentBlock(mysqli $conn, string $key): array {
    static $blocksMap = null;
    global $cache;

    if ($blocksMap === null) {
        $cachedMap = ($cache instanceof Cache) ? $cache->get('content_blocks_map') : null;
        if (is_array($cachedMap)) {
            $blocksMap = $cachedMap;
        } else {
            $blocksMap = [];
            $result = $conn->query('SELECT block_key, title, content FROM content_blocks');
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $blocksMap[$row['block_key']] = [
                        'title'   => $row['title'] ?? '',
                        'content' => $row['content'] ?? '',
                    ];
                }
                $result->free();
                if ($cache instanceof Cache) {
                    $cache->set('content_blocks_map', $blocksMap);
                }
            }
        }
    }

    return $blocksMap[$key] ?? ['title' => '', 'content' => ''];
}

require_once __DIR__ . '/../includes/article-functions.php';
require_once __DIR__ . '/../includes/sections-data.php';

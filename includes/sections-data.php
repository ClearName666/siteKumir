<?php

require_once __DIR__ . '/security.php';

/**
 * Базовое двухуровневое меню по умолчанию (используется до первичного импорта БД)
 */
function getDefaultMenuItems(): array {
    return [
        ['id' => 101, 'title' => 'О компании', 'url' => '/index.php#sec-hero', 'parent_id' => 0, 'sort_order' => 10, 'is_active' => 1],
        ['id' => 102, 'title' => 'Главная', 'url' => '/index.php#sec-hero', 'parent_id' => 101, 'sort_order' => 10, 'is_active' => 1],
        ['id' => 103, 'title' => 'Преимущества НТЦ КУМИР', 'url' => '/index.php#sec-advantages', 'parent_id' => 101, 'sort_order' => 20, 'is_active' => 1],
        ['id' => 104, 'title' => 'Сотрудничество', 'url' => '/index.php#sec-cooperation', 'parent_id' => 101, 'sort_order' => 30, 'is_active' => 1],
        ['id' => 105, 'title' => 'Статьи на главной', 'url' => '/index.php#sec-articles', 'parent_id' => 101, 'sort_order' => 40, 'is_active' => 1],
        ['id' => 106, 'title' => 'Справочник терминов', 'url' => '/index.php#sec-terms', 'parent_id' => 101, 'sort_order' => 50, 'is_active' => 1],
        ['id' => 107, 'title' => 'Контакты', 'url' => '/index.php#sec-contacts', 'parent_id' => 101, 'sort_order' => 60, 'is_active' => 1],
        ['id' => 108, 'title' => 'Новости компании', 'url' => '/news.php', 'parent_id' => 101, 'sort_order' => 70, 'is_active' => 1],
        ['id' => 109, 'title' => 'Вопрос/ответ', 'url' => '/faq.php', 'parent_id' => 101, 'sort_order' => 80, 'is_active' => 1],

        ['id' => 110, 'title' => 'Решения', 'url' => '/solutions.php', 'parent_id' => 0, 'sort_order' => 20, 'is_active' => 1],
        ['id' => 120, 'title' => 'Каталог', 'url' => '/products.php', 'parent_id' => 0, 'sort_order' => 30, 'is_active' => 1],
        ['id' => 130, 'title' => 'Руководства и инструкции', 'url' => '/guides.php', 'parent_id' => 0, 'sort_order' => 40, 'is_active' => 1],
        ['id' => 140, 'title' => 'Статьи', 'url' => '/articles.php', 'parent_id' => 0, 'sort_order' => 50, 'is_active' => 1],
        ['id' => 150, 'title' => 'Контакты', 'url' => '/contacts.php', 'parent_id' => 0, 'sort_order' => 60, 'is_active' => 1],
    ];
}

/**
 * Русский алфавит для фильтра секции «Справочник терминов»
 */
function getGlossaryAlphabet(): array {
    return [
        'А', 'Б', 'В', 'Г', 'Д', 'Е', 'Ё', 'Ж', 'З', 'И', 'Й',
        'К', 'Л', 'М', 'Н', 'О', 'П', 'Р', 'С', 'Т', 'У', 'Ф',
        'Х', 'Ц', 'Ч', 'Ш', 'Щ', 'Ъ', 'Ы', 'Ь', 'Э', 'Ю', 'Я',
    ];
}

/**
 * Определение кириллической индексной буквы А..Я для термина (включая латинские аббревиатуры API -> А и др.)
 */
function resolveGlossaryLetter(string $term): string {
    $trimmed = ltrim($term, " \t\n\r\0\x0B\"'«»([");
    if ($trimmed === '') {
        return 'А';
    }
    $first = utf8ToUpper(safeSubstr($trimmed, 0, 1));

    static $latinToCyrillic = [
        'A' => 'А', 'B' => 'Б', 'C' => 'С', 'D' => 'Д', 'E' => 'Е',
        'F' => 'Ф', 'G' => 'Г', 'H' => 'Х', 'I' => 'И', 'J' => 'Д',
        'K' => 'К', 'L' => 'Л', 'M' => 'М', 'N' => 'Н', 'O' => 'О',
        'P' => 'П', 'Q' => 'К', 'R' => 'Р', 'S' => 'С', 'T' => 'Т',
        'U' => 'У', 'V' => 'В', 'W' => 'В', 'X' => 'К', 'Y' => 'И',
        'Z' => 'З',
    ];

    if (isset($latinToCyrillic[$first])) {
        return $latinToCyrillic[$first];
    }

    if (in_array($first, getGlossaryAlphabet(), true)) {
        return $first;
    }

    return 'А';
}

/**
 * Базовые термины справочника из макета Figma 05_Справочник_терминов
 */
function getDefaultGlossaryTerms(): array {
    return [
        [
            'id'         => 1,
            'term'       => 'API',
            'definition' => 'API (Application Programming Interface) — это набор правил и протоколов, который позволяет различным программным приложениям взаимодействовать между собой. В контексте систем мониторинга API обеспечивает автоматизированный обмен данными между оборудованием, сервером «КУМИР-Ресурс», внешними биллинговыми системами и пользовательскими интерфейсами.',
            'icon_key'   => 'book',
            'sort_order' => 10,
            'is_active'  => 1,
        ],
        [
            'id'         => 2,
            'term'       => 'Базовая станция',
            'definition' => 'Устройство, обеспечивающее приём и передачу данных от конечных приборов учёта и датчиков в информационную систему. В радиосети «КУМИР-Net» базовая станция координирует опрос удалённых радиомодулей на дальности до 20 км на открытой местности и автоматически маршрутизирует пакеты телеметрии.',
            'icon_key'   => 'network',
            'sort_order' => 20,
            'is_active'  => 1,
        ],
        [
            'id'         => 3,
            'term'       => 'Датчик',
            'definition' => 'Первичное устройство, предназначенное для измерения параметров окружающей среды или состояния инженерного оборудования и передачи данных в систему. Датчики фиксируют температуру, давление, влажность, загазованность и срабатывание защитной автоматики на объектах ЖКХ и энергетики.',
            'icon_key'   => 'sensor',
            'sort_order' => 30,
            'is_active'  => 1,
        ],
        [
            'id'         => 4,
            'term'       => 'Интеграция',
            'definition' => 'Процесс объединения различных информационных систем и аппаратных устройств для обеспечения их совместной работы и бесшовного обмена данными. Позволяет связывать узлы учёта тепла, воды, газа и электроэнергии по протоколам RS-232, RS-485, CAN, Modbus и GSM в единый диспетчерский контур.',
            'icon_key'   => 'cloud',
            'sort_order' => 40,
            'is_active'  => 1,
        ],
        [
            'id'         => 5,
            'term'       => 'Кибербезопасность',
            'definition' => 'Комплекс организационных и программно-аппаратных мер, направленных на защиту информационных систем и телеметрических данных от несанкционированного доступа, подмены показаний, утечек и кибератак, включая помехоустойчивое кодирование и шифрование каналов связи.',
            'icon_key'   => 'shield',
            'sort_order' => 50,
            'is_active'  => 1,
        ],
        [
            'id'         => 6,
            'term'       => 'Аналитика',
            'definition' => 'Метод автоматизированной обработки и анализа архивных и текущих данных энергопотребления, позволяющий оперативно выявлять небалансы, утечки, аварийные режимы, прогнозировать нагрузку и формировать ведомости для ресурсоснабжающих организаций.',
            'icon_key'   => 'chart',
            'sort_order' => 60,
            'is_active'  => 1,
        ],
    ];
}

/**
 * Кэшируемое получение активных терминов справочника (фолбэк только при отсутствии таблицы до миграции)
 */
function getGlossaryTerms(mysqli $conn): array {
    global $cache;
    $cacheKey = 'terms_active_all';
    $hasCache = (isset($cache) && class_exists('Cache', false) && $cache instanceof Cache);

    if ($hasCache) {
        $cached = $cache->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }
    }

    try {
        $result = @$conn->query('SELECT * FROM glossary_terms WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
        if (!($result instanceof mysqli_result)) {
            return enrichGlossaryTerms(getDefaultGlossaryTerms());
        }
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    } catch (Throwable $e) {
        error_log('Glossary query fallback: ' . $e->getMessage());
        return enrichGlossaryTerms(getDefaultGlossaryTerms());
    }

    $enriched = enrichGlossaryTerms($rows);
    if ($hasCache) {
        $cache->set($cacheKey, $enriched);
    }
    return $enriched;
}

function enrichGlossaryTerms(array $rows): array {
    foreach ($rows as &$row) {
        $term = (string)($row['term'] ?? '');
        $def = (string)($row['definition'] ?? '');
        $row['letter'] = resolveGlossaryLetter($term);
        $row['preview'] = truncatePlainText($def, 165);
    }
    unset($row);
    return $rows;
}

/**
 * SVG-иконки справочника терминов
 */
function renderGlossarySvgIcon(string $iconKey): string {
    return match ($iconKey) {
        'book' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 6.5A2.5 2.5 0 0 1 6.5 4H14v18H6.5A2.5 2.5 0 0 0 4 24.5v-18Z"/><path d="M24 6.5A2.5 2.5 0 0 0 21.5 4H14v18h7.5a2.5 2.5 0 0 1 2.5 2.5v-18Z"/></svg>',
        'network' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="10.5" y="4" width="7" height="5.5" rx="1.2"/><rect x="4" y="18.5" width="6" height="5.5" rx="1.2"/><rect x="18" y="18.5" width="6" height="5.5" rx="1.2"/><path d="M14 9.5V14M7 18.5V14h14v4.5"/><circle cx="14" cy="19.5" r="1.6"/></svg>',
        'sensor' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="14" cy="14" r="2.4"/><path d="M9.8 9.8a6 6 0 0 0 0 8.4M18.2 9.8a6 6 0 0 1 0 8.4"/><path d="M6.6 6.6a10.5 10.5 0 0 0 0 14.8M21.4 6.6a10.5 10.5 0 0 1 0 14.8"/></svg>',
        'cloud' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 21.5h11.3a4.7 4.7 0 0 0 .6-9.36A6.6 6.6 0 0 0 8 10.7a5.1 5.1 0 0 0 .5 10.8Z"/></svg>',
        'shield' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 24.5s8.5-4.2 8.5-10.8V6.8L14 3.5 5.5 6.8v6.9c0 6.6 8.5 10.8 8.5 10.8Z"/><path d="m10.4 14 2.5 2.5 5-5.2"/></svg>',
        'chart' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 23.5h19"/><rect x="7" y="15.5" width="3.2" height="8" rx="0.8"/><rect x="12.6" y="12" width="3.2" height="11.5" rx="0.8"/><rect x="18.2" y="8" width="3.2" height="15.5" rx="0.8"/><path d="m7.5 11.5 5-4 3.5 2.2 4.5-4.2"/></svg>',
        'cpu' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7.5" y="7.5" width="13" height="13" rx="2.4"/><rect x="11" y="11" width="6" height="6" rx="1"/><path d="M10.5 4v3.5M17.5 4v3.5M10.5 20.5V24M17.5 20.5V24M4 10.5h3.5M4 17.5h3.5M20.5 10.5H24M20.5 17.5H24"/></svg>',
        default => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="14" cy="7.5" rx="8" ry="3.2"/><path d="M6 7.5v6.5c0 1.8 3.6 3.2 8 3.2s8-1.4 8-3.2V7.5"/><path d="M6 14v6.5c0 1.8 3.6 3.2 8 3.2s8-1.4 8-3.2V14"/></svg>',
    };
}

/**
 * Базовые карточки страницы «Готовое решение под ключ» (Figma 02_Готовое_решение_под_ключ)
 */
function getDefaultTurnkeySolutions(): array {
    return [
        [
            'id'             => 1,
            'badge_code'     => '',
            'title'          => 'Бюджетные организации',
            'icon_key'       => 'gov',
            'equipment_note' => '(сертифицированное)',
            'install_note'   => '(по ГОСТ и нормам)',
            'service_note'   => '(гарантия и поддержка)',
            'price_label'    => '',
            'price_note'     => '',
            'is_featured'    => 0,
            'sort_order'     => 10,
            'is_active'      => 1,
        ],
        [
            'id'             => 2,
            'badge_code'     => '',
            'title'          => 'СНТ',
            'icon_key'       => 'snt',
            'equipment_note' => '(оптимальное решение)',
            'install_note'   => '(быстро и аккуратно)',
            'service_note'   => '(удалённая и выездная поддержка)',
            'price_label'    => '',
            'price_note'     => '',
            'is_featured'    => 1,
            'sort_order'     => 20,
            'is_active'      => 1,
        ],
        [
            'id'             => 3,
            'badge_code'     => '',
            'title'          => 'Крупные предприятия',
            'icon_key'       => 'factory',
            'equipment_note' => '(промышленного класса)',
            'install_note'   => '(в сжатые сроки)',
            'service_note'   => '(выделенная техподдержка)',
            'price_label'    => '',
            'price_note'     => '',
            'is_featured'    => 0,
            'sort_order'     => 30,
            'is_active'      => 1,
        ],
        [
            'id'             => 4,
            'badge_code'     => '',
            'title'          => 'ЖКХ',
            'icon_key'       => 'utility',
            'equipment_note' => '(надёжное и долговечное)',
            'install_note'   => '(поэтапная реализация)',
            'service_note'   => '(круглосуточная поддержка)',
            'price_label'    => '',
            'price_note'     => '',
            'is_featured'    => 0,
            'sort_order'     => 40,
            'is_active'      => 1,
        ],
    ];
}

function getTurnkeySolutions(mysqli $conn): array {
    global $cache;
    $cacheKey = 'solutions_active_all';
    $hasCache = (isset($cache) && class_exists('Cache', false) && $cache instanceof Cache);

    if ($hasCache) {
        $cached = $cache->get($cacheKey);
        if (is_array($cached) && !empty($cached)) {
            return $cached;
        }
    }

    try {
        $result = @$conn->query('SELECT * FROM turnkey_solutions WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
        if (!($result instanceof mysqli_result)) {
            return getDefaultTurnkeySolutions();
        }
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    } catch (Throwable $e) {
        error_log('Turnkey solutions query fallback: ' . $e->getMessage());
        return getDefaultTurnkeySolutions();
    }

    if (empty($rows) && (string)getSetting($conn, 'solutions_v3_seeded', '') !== '1') {
        return getDefaultTurnkeySolutions();
    }

    if ($hasCache && !empty($rows)) {
        $cache->set($cacheKey, $rows);
    }
    return $rows;
}

function renderSolutionSvgIcon(string $iconKey): string {
    return match ($iconKey) {
        'gov' => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 26h22"/><path d="M6.5 13h19"/><path d="M16 5 5.5 13h21L16 5Z"/><path d="M9 13v10M13.6 13v10M18.4 13v10M23 13v10"/></svg>',
        'snt' => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 15.5 13.5 8l8.5 7.5"/><path d="M7.5 13.8V25h12V13.8"/><path d="M11.8 25v-5.5h3.4V25"/><circle cx="24.5" cy="14" r="3.4"/><path d="M24.5 17.4V25"/><path d="M4.5 25h23"/></svg>',
        'factory' => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 26V15.5l6.5 4v-4l6.5 4V8.5h4.5L24 26H5Z"/><path d="M9 22.5h2.2M13.8 22.5H16M18.6 22.5h2.2"/></svg>',
        'utility' => '<svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5.5 15 15 7l9.5 8"/><path d="M8 13.2V25h9.5"/><circle cx="22.5" cy="21.5" r="2.6"/><path d="M22.5 17v1.6M22.5 24.4V26M18 21.5h1.6M25.4 21.5H27M19.3 18.3l1.1 1.1M24.6 23.6l1.1 1.1M25.7 18.3l-1.1 1.1M20.4 23.6l-1.1 1.1"/></svg>',
        'equipment' => '<svg viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="3.5" width="15" height="6.2" rx="1.4"/><rect x="3.5" y="12.3" width="15" height="6.2" rx="1.4"/><circle cx="6.8" cy="6.6" r="0.9" fill="currentColor"/><circle cx="6.8" cy="15.4" r="0.9" fill="currentColor"/><path d="M11.5 6.6h4M11.5 15.4h4"/></svg>',
        'install' => '<svg viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13.8 5.2a4.2 4.2 0 0 0-4.9 4.9l-5.1 5.1a1.6 1.6 0 0 0 2.3 2.3l5.1-5.1a4.2 4.2 0 0 0 4.9-4.9l-2.4 2.4-2.1-.6-.6-2.1 2.8-2Z"/></svg>',
        default => '<svg viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 19s6.5-3.2 6.5-8.3V5.4L11 3 4.5 5.4v5.3C4.5 15.8 11 19 11 19Z"/><path d="m8.3 11 2 2 3.8-4"/></svg>',
    };
}

/**
 * Базовые инструкции страницы «Руководство по настройке» (Figma 07_Руководство_по_настройке)
 */
function getDefaultSetupGuides(): array {
    return [
        [
            'id'             => 1,
            'title'          => 'Как войти в личный кабинет',
            'subtitle'       => 'Пошаговая инструкция по авторизации и основным функциям личного кабинета',
            'icon_key'       => 'user',
            'video_caption'  => 'Видеоинструкция: вход в личный кабинет за 2 минуты',
            'video_duration' => '2:00',
            'video_url'      => '',
            'steps_text'     => "Откройте веб-интерфейс ИИС «КУМИР-Ресурс» по адресу v4.ntckumir.ru.\nВведите логин и пароль, выданные при заключении договора обслуживания.\nВыберите ваш объект или СНТ в дереве диспетчеризации слева.\nПроверьте актуальность показаний, статус связи модемов и сформируйте отчётную ведомость.",
            'pdf_url'        => '',
            'sort_order'     => 10,
            'is_active'      => 1,
        ],
        [
            'id'             => 2,
            'title'          => 'Настройка контроллера',
            'subtitle'       => 'Подробная инструкция по настройке и параметрам контроллера',
            'icon_key'       => 'gear',
            'video_caption'  => 'Видеоинструкция: первичная настройка контроллера и GSM-модема КУМИР',
            'video_duration' => '3:40',
            'video_url'      => '',
            'steps_text'     => "Установите устройство на DIN-рейку и подключите питание 9–12 В постоянного тока.\nУстановите активную SIM-карту с поддержкой передачи данных GPRS/CSD и дождитесь регистрации в сети.\nЗадайте параметры скорости порта (1200–115200 бит/с) и режим подключения к серверу KumirNet.\nОтправьте тестовый запрос из личного кабинета или SMS-команду проверки статуса соединения.",
            'pdf_url'        => '',
            'sort_order'     => 20,
            'is_active'      => 1,
        ],
        [
            'id'             => 3,
            'title'          => 'Подключение датчиков',
            'subtitle'       => 'Инструкция по подключению и настройке датчиков в системе',
            'icon_key'       => 'sensor',
            'video_caption'  => 'Видеоинструкция: подключение приборов учёта по RS-485, RS-232 и CAN',
            'video_duration' => '4:15',
            'video_url'      => '',
            'steps_text'     => "Обесточьте клеммную линию перед монтажом сигнальных проводников.\nПодключите витую пару интерфейса RS-485 (клеммы A/B) или порт RS-232 согласно паспорту прибора учёта.\nПри работе по радиоканалу «КУМИР-Net» установите радиомодуль РМ81 и закрепите выносную антенну 50 Ом.\nДобавьте серийный номер и тип прибора учёта в конфигурацию узла в системе «КУМИР-Ресурс».",
            'pdf_url'        => '',
            'sort_order'     => 30,
            'is_active'      => 1,
        ],
        [
            'id'             => 4,
            'title'          => 'Устранение неисправностей',
            'subtitle'       => 'Решение типовых проблем и ошибок в работе оборудования',
            'icon_key'       => 'doc',
            'video_caption'  => 'Видеоинструкция: диагностика индикации, уровня сигнала и обмена данными',
            'video_duration' => '2:50',
            'video_url'      => '',
            'steps_text'     => "Проверьте световую индикацию питания и регистрации GSM-модема на лицевой панели корпуса.\nУбедитесь в надёжности контакта антенного разъёма SMA и достаточном уровне сигнала сотовой сети.\nСверьте сетевой адрес прибора учёта, чётность и скорость обмена данными в настройках порта.\nПри необходимости обратитесь в техническую поддержку НТЦ КУМИР с указанием номера модема и кода узла.",
            'pdf_url'        => '',
            'sort_order'     => 40,
            'is_active'      => 1,
        ],
    ];
}

function getSetupGuides(mysqli $conn): array {
    global $cache;
    $cacheKey = 'guides_active_all';
    $hasCache = (isset($cache) && class_exists('Cache', false) && $cache instanceof Cache);

    if ($hasCache) {
        $cached = $cache->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }
    }

    try {
        $result = @$conn->query('SELECT * FROM setup_guides WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
        if (!($result instanceof mysqli_result)) {
            return getDefaultSetupGuides();
        }
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    } catch (Throwable $e) {
        error_log('Setup guides query fallback: ' . $e->getMessage());
        return getDefaultSetupGuides();
    }

    if ($hasCache) {
        $cache->set($cacheKey, $rows);
    }
    return $rows;
}

function renderGuideSvgIcon(string $iconKey): string {
    return match ($iconKey) {
        'user' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="14" cy="9.5" r="4.2"/><path d="M6.5 23c0-4 3.4-6.8 7.5-6.8s7.5 2.8 7.5 6.8"/></svg>',
        'gear' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="14" cy="14" r="3.5"/><path d="M21.8 17a1.7 1.7 0 0 0 .34 1.88l.06.06a2.1 2.1 0 1 1-2.97 2.97l-.06-.06a1.7 1.7 0 0 0-1.88-.34 1.7 1.7 0 0 0-1.04 1.56V23.2a2.1 2.1 0 1 1-4.2 0v-.09a1.7 1.7 0 0 0-1.04-1.56 1.7 1.7 0 0 0-1.88.34l-.06.06a2.1 2.1 0 1 1-2.97-2.97l.06-.06a1.7 1.7 0 0 0 .34-1.88 1.7 1.7 0 0 0-1.56-1.04H4.8a2.1 2.1 0 1 1 0-4.2h.09a1.7 1.7 0 0 0 1.56-1.04 1.7 1.7 0 0 0-.34-1.88l-.06-.06a2.1 2.1 0 1 1 2.97-2.97l.06.06a1.7 1.7 0 0 0 1.88.34h.08a1.7 1.7 0 0 0 1.04-1.56V4.8a2.1 2.1 0 1 1 4.2 0v.09a1.7 1.7 0 0 0 1.04 1.56 1.7 1.7 0 0 0 1.88-.34l.06-.06a2.1 2.1 0 1 1 2.97 2.97l-.06.06a1.7 1.7 0 0 0-.34 1.88v.08a1.7 1.7 0 0 0 1.56 1.04h.09a2.1 2.1 0 1 1 0 4.2h-.09a1.7 1.7 0 0 0-1.56 1.04Z"/></svg>',
        'sensor' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="14" cy="14" r="2.2"/><path d="M10.2 10.2a5.4 5.4 0 0 0 0 7.6M17.8 10.2a5.4 5.4 0 0 1 0 7.6"/><path d="M7.2 7.2a9.6 9.6 0 0 0 0 13.6M20.8 7.2a9.6 9.6 0 0 1 0 13.6"/></svg>',
        'wrench' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.6 6.4a5.2 5.2 0 0 0-6.2 6.2l-6.2 6.2a2 2 0 0 0 2.8 2.8l6.2-6.2a5.2 5.2 0 0 0 6.2-6.2l-3 3-2.6-.7-.7-2.6 3.5-2.5Z"/></svg>',
        'shield' => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 24.5s8.5-4.2 8.5-10.8V6.8L14 3.5 5.5 6.8v6.9c0 6.6 8.5 10.8 8.5 10.8Z"/><path d="m10.4 14 2.5 2.5 5-5.2"/></svg>',
        default => '<svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="4.5" width="14" height="19" rx="2"/><path d="M20 8h2v13.5a2 2 0 0 1-2 2H9"/><path d="M9.5 9.5h7M9.5 13.5h7M9.5 17.5h4.5"/></svg>',
    };
}

/**
 * Форматирование даты статьи на русском языке («12 августа 2025») без зависимости от ext-intl
 */
function formatRussianDate(?string $dateStr): string {
    $raw = trim((string)$dateStr);
    if ($raw === '' || str_starts_with($raw, '0000-00-00')) {
        return '';
    }
    $ts = strtotime($raw);
    if ($ts === false || $ts <= 0) {
        return '';
    }
    static $months = [
        1 => 'января', 2 => 'февраля', 3 => 'марта', 4 => 'апреля',
        5 => 'мая', 6 => 'июня', 7 => 'июля', 8 => 'августа',
        9 => 'сентября', 10 => 'октября', 11 => 'ноября', 12 => 'декабря',
    ];
    $day = (int)date('j', $ts);
    $month = $months[(int)date('n', $ts)] ?? '';
    $year = date('Y', $ts);
    return "{$day} {$month} {$year}";
}

/**
 * Определение темы статьи для фильтра «По теме» в секции #sec-articles
 */
function inferArticleTopic(array $article): string {
    $explicit = trim((string)($article['topic'] ?? ''));
    if ($explicit !== '') {
        return $explicit;
    }

    $haystack = (string)($article['title'] ?? '') . ' ' . (string)($article['excerpt'] ?? '');
    if (preg_match('/(аналитик|отчет|отчёт|данн|прогноз)/iu', $haystack)) {
        return 'Аналитика';
    }
    if (preg_match('/(интеграц|система|аскуэ|облач|протокол)/iu', $haystack)) {
        return 'Интеграция';
    }
    if (preg_match('/(контроллер|модем|оборудован|подстанц|радио|gprs)/iu', $haystack)) {
        return 'Оборудование';
    }
    return 'Мониторинг';
}

/**
 * Подготовка статей для секции #sec-articles на главной странице
 */
function getHomeArticlesShowcase(mysqli $conn, int $limit = 8): array {
    $articles = [];
    if (function_exists('getArticles')) {
        try {
            $articles = getArticles($conn, $limit, 0);
        } catch (Throwable $e) {
            error_log('Home articles fallback: ' . $e->getMessage());
            $articles = [];
        }
    }

    static $fallbackCovers = [
        'assets/images/static/figma/article-cover-1.png',
        'assets/images/static/figma/article-cover-2.png',
        'assets/images/static/figma/article-cover-3.png',
        'assets/images/static/figma/article-cover-4.png',
    ];

    if (empty($articles)) {
        $articles = [
            [
                'title'        => 'Современные подходы к мониторингу инженерных систем',
                'slug'         => '',
                'excerpt'      => 'Как интеллектуальные датчики и аналитика помогают повысить надёжность и сократить затраты на обслуживание.',
                'content'      => '',
                'image_path'   => $fallbackCovers[0],
                'topic'        => 'Мониторинг',
                'published_at' => '2025-08-12 10:00:00',
            ],
            [
                'title'        => 'Аналитика данных в системах КУМИР: от сбора до решений',
                'slug'         => '',
                'excerpt'      => 'Как данные с объектов помогают выявлять риски, оптимизировать процессы и принимать обоснованные решения.',
                'content'      => '',
                'image_path'   => $fallbackCovers[1],
                'topic'        => 'Аналитика',
                'published_at' => '2025-08-05 10:00:00',
            ],
            [
                'title'        => 'Настройка контроллера КУМИР: пошаговая инструкция',
                'slug'         => '',
                'excerpt'      => 'Подробное руководство по первичной настройке контроллера и подключению оборудования.',
                'content'      => '',
                'image_path'   => $fallbackCovers[2],
                'topic'        => 'Оборудование',
                'published_at' => '2025-07-28 10:00:00',
            ],
            [
                'title'        => 'Интеграция оборудования КУМИР в существующую инфраструктуру',
                'slug'         => '',
                'excerpt'      => 'Практические рекомендации по подключению и настройке оборудования в комплексных системах мониторинга.',
                'content'      => '',
                'image_path'   => $fallbackCovers[3],
                'topic'        => 'Интеграция',
                'published_at' => '2025-07-18 10:00:00',
            ],
        ];
    }

    $prepared = [];
    foreach ($articles as $idx => $art) {
        $img = sanitizeAssetPath((string)($art['image_path'] ?? ''));
        if ($img === '') {
            $img = $fallbackCovers[$idx % count($fallbackCovers)];
        }
        $slug = trim((string)($art['slug'] ?? ''));
        $rawDate = (string)($art['published_at'] ?? ($art['created_at'] ?? ''));
        $excerptSource = trim((string)($art['excerpt'] ?? '')) !== ''
            ? (string)$art['excerpt']
            : (string)($art['content'] ?? '');

        $prepared[] = [
            'title'      => (string)($art['title'] ?? ''),
            'excerpt'    => truncatePlainText($excerptSource, 138),
            'date_label' => formatRussianDate($rawDate),
            'topic'      => inferArticleTopic($art),
            'image_url'  => '/' . ltrim($img, '/'),
            'url'        => $slug !== '' ? ('/articles.php?article=' . rawurlencode($slug)) : '/articles.php',
        ];
    }

    return $prepared;
}

/**
 * Словарь реальных географических координат городов РФ (широта lat, долгота lng) для Яндекс.Карт API
 */
function resolveCityGeoCoords(string $cityName): ?array {
    $norm = utf8ToLower(trim($cityName));
    $norm = preg_replace('/^(г\.|город)\s*/iu', '', $norm) ?? $norm;
    $norm = trim(preg_replace('/[\s\-]+/u', ' ', $norm) ?? $norm);

    static $geo = [
        'калининград'       => ['lat' => 54.710426, 'lng' => 20.452214],
        'санкт петербург'   => ['lat' => 59.934280, 'lng' => 30.335099],
        'санкт-петербург'   => ['lat' => 59.934280, 'lng' => 30.335099],
        'спб'               => ['lat' => 59.934280, 'lng' => 30.335099],
        'мурманск'          => ['lat' => 68.970663, 'lng' => 33.074918],
        'архангельск'       => ['lat' => 64.539911, 'lng' => 40.515762],
        'москва'            => ['lat' => 55.755826, 'lng' => 37.617300],
        'воронеж'           => ['lat' => 51.660781, 'lng' => 39.200296],
        'ростов на дону'    => ['lat' => 47.222078, 'lng' => 39.720358],
        'ростов-на-дону'    => ['lat' => 47.222078, 'lng' => 39.720358],
        'краснодар'         => ['lat' => 45.035470, 'lng' => 38.975313],
        'волгоград'         => ['lat' => 48.707067, 'lng' => 44.516975],
        'нижний новгород'   => ['lat' => 56.326797, 'lng' => 44.006516],
        'казань'            => ['lat' => 55.796127, 'lng' => 49.106414],
        'самара'            => ['lat' => 53.195878, 'lng' => 50.100202],
        'саратов'           => ['lat' => 51.533562, 'lng' => 46.034266],
        'уфа'               => ['lat' => 54.735152, 'lng' => 55.958736],
        'пермь'             => ['lat' => 58.010455, 'lng' => 56.229443],
        'екатеринбург'      => ['lat' => 56.838011, 'lng' => 60.597474],
        'челябинск'         => ['lat' => 55.159902, 'lng' => 61.402554],
        'тюмень'            => ['lat' => 57.152985, 'lng' => 65.541227],
        'сургут'            => ['lat' => 61.254035, 'lng' => 73.396230],
        'омск'              => ['lat' => 54.989347, 'lng' => 73.368221],
        'новосибирск'       => ['lat' => 55.030204, 'lng' => 82.920430],
        'барнаул'           => ['lat' => 53.346785, 'lng' => 83.776856],
        'томск'             => ['lat' => 56.484645, 'lng' => 84.947649],
        'кемерово'          => ['lat' => 55.354968, 'lng' => 86.087314],
        'красноярск'        => ['lat' => 56.015283, 'lng' => 92.893248],
        'иркутск'           => ['lat' => 52.250085, 'lng' => 104.259150],
        'ангарск'           => ['lat' => 52.544358, 'lng' => 103.888240],
        'улан удэ'          => ['lat' => 51.834811, 'lng' => 107.584547],
        'улан-удэ'          => ['lat' => 51.834811, 'lng' => 107.584547],
        'чита'              => ['lat' => 52.033635, 'lng' => 113.501052],
        'якутск'            => ['lat' => 62.027221, 'lng' => 129.732178],
        'хабаровск'         => ['lat' => 48.480229, 'lng' => 135.071917],
        'владивосток'       => ['lat' => 43.115542, 'lng' => 131.885494],
    ];

    if (isset($geo[$norm])) {
        return $geo[$norm];
    }

    foreach ($geo as $known => $latLng) {
        if ($norm !== '' && str_contains($norm, $known)) {
            return $latLng;
        }
    }

    return null;
}

/**
 * Точки присутствия и офисов компании для интерактивной Яндекс.Карты в секции #sec-contacts
 */
function getHomeContactsMapPoints(mysqli $conn): array {
    $dbOffices = [];
    if (function_exists('getOffices')) {
        try {
            $dbOffices = getOffices($conn);
        } catch (Throwable $e) {
            $dbOffices = [];
        }
    }

    $globalPhone = trim((string)getSetting($conn, 'phone', '8 (800) 222 48 59')) ?: '8 (800) 222 48 59';
    $globalEmail = trim((string)getSetting($conn, 'company_email', 'office@ntckumir.ru')) ?: 'office@ntckumir.ru';
    $showRegionalPresence = ((int)getSetting($conn, 'contacts_map_regions_view', 1) === 1);

    $pointsByCity = [];

    foreach ($dbOffices as $off) {
        $city = trim((string)($off['city'] ?? ''));
        if ($city === '') {
            continue;
        }
        $hasDbCoords = isset($off['latitude'], $off['longitude'])
            && is_numeric($off['latitude'])
            && is_numeric($off['longitude'])
            && (abs((float)$off['latitude']) > 0.001 || abs((float)$off['longitude']) > 0.001);

        $geo = $hasDbCoords
            ? ['lat' => (float)$off['latitude'], 'lng' => (float)$off['longitude']]
            : resolveCityGeoCoords($city);

        if ($geo === null) {
            continue;
        }

        $cityKey = utf8ToLower($city);
        $pointsByCity[$cityKey] = [
            'city'    => $city,
            'address' => trim((string)($off['address'] ?? '')),
            'phone'   => trim((string)($off['phone'] ?? '')) ?: $globalPhone,
            'email'   => trim((string)($off['email'] ?? '')) ?: $globalEmail,
            'is_main' => !empty($off['is_main']) ? 1 : 0,
            'kind'    => !empty($off['is_main']) ? 'Головной офис' : 'Офис компании',
            'lat'     => $geo['lat'],
            'lng'     => $geo['lng'],
            'zoom'    => $hasDbCoords ? 16 : 13,
        ];
    }

    if ($showRegionalPresence) {
        $regionalCities = [
            'Санкт-Петербург',
            'Москва',
            'Екатеринбург',
            'Новосибирск',
            'Красноярск',
            'Иркутск',
            'Владивосток',
        ];
        foreach ($regionalCities as $regCity) {
            $key = utf8ToLower($regCity);
            if (isset($pointsByCity[$key])) {
                continue;
            }
            $geo = resolveCityGeoCoords($regCity);
            if ($geo === null) {
                continue;
            }
            $isDefaultIrkutsk = ($key === 'иркутск' && empty($dbOffices));
            $pointsByCity[$key] = [
                'city'    => $regCity,
                'address' => $isDefaultIrkutsk
                    ? 'г. Иркутск, мкр-н Университетский, 114/2, цокольный этаж'
                    : 'Регион внедрения и технической поддержки ИИС «КУМИР-Ресурс»',
                'phone'   => $globalPhone,
                'email'   => $globalEmail,
                'is_main' => $isDefaultIrkutsk ? 1 : 0,
                'kind'    => $isDefaultIrkutsk ? 'Головной офис' : 'Регион присутствия',
                'lat'     => $geo['lat'],
                'lng'     => $geo['lng'],
                'zoom'    => $isDefaultIrkutsk ? 16 : 11,
            ];
        }
    }

    return array_values($pointsByCity);
}

/**
 * Рендеринг векторной SVG-карты России
 */
function renderRussiaPresenceMapSvg(): string {
    ob_start();
    include __DIR__ . '/russia-map-svg.php';
    return (string)ob_get_clean();
}

/**
 * Получение и нормализация товаров для витрины «Каталог оборудования» (префикс кэша product_ для автоинвалидации)
 */
function getCatalogShowcaseProducts(mysqli $conn): array {
    global $cache;
    $cacheKey = 'product_catalog_active_all';
    $hasCache = (isset($cache) && class_exists('Cache', false) && $cache instanceof Cache);

    if ($hasCache) {
        $cached = $cache->get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }
    }

    try {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                INNER JOIN product_categories c ON p.category_id = c.id
                WHERE p.is_active = 1 AND c.is_active = 1
                ORDER BY p.sort_order ASC, p.id ASC';
        $res = @$conn->query($sql);
        if (!($res instanceof mysqli_result)) {
            return getDefaultCatalogFallbackProducts();
        }
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        $res->free();
    } catch (Throwable $e) {
        error_log('Catalog products fallback: ' . $e->getMessage());
        return getDefaultCatalogFallbackProducts();
    }

    $normalized = [];
    foreach ($rows as $idx => $row) {
        $normalized[] = normalizeCatalogProductRow($row, $idx);
    }

    if ($hasCache) {
        $cache->set($cacheKey, $normalized);
    }

    return $normalized;
}

function normalizeCatalogProductRow(array $row, int $idx = 0): array {
    static $fallbackPhotos = [
        'assets/images/static/figma/catalog-prod-1.png',
        'assets/images/static/figma/catalog-prod-2.png',
        'assets/images/static/figma/catalog-prod-3.png',
        'assets/images/static/figma/catalog-prod-4.png',
        'assets/images/static/figma/catalog-prod-5.png',
        'assets/images/static/figma/catalog-prod-6.png',
    ];

    $img = sanitizeAssetPath((string)($row['image_path'] ?? ''));
    if ($img === '') {
        $img = $fallbackPhotos[$idx % count($fallbackPhotos)];
    }

    $specs = [];
    if (!empty($row['specifications'])) {
        $decoded = is_array($row['specifications'])
            ? $row['specifications']
            : json_decode((string)$row['specifications'], true);
        if (is_array($decoded)) {
            $specs = $decoded;
        }
    }

    // Тип ресурса (Тепло / Газ / Вода / Электричество)
    $rawRes = trim((string)($row['resource_type'] ?? ''));
    $allowedRes = ['heat', 'gas', 'water', 'electric'];
    $resourceTypes = [];
    if ($rawRes !== '') {
        foreach (explode(',', $rawRes) as $part) {
            $p = trim($part);
            if (in_array($p, $allowedRes, true)) {
                $resourceTypes[] = $p;
            }
        }
    }
    if (empty($resourceTypes)) {
        $text = (string)($row['name'] ?? '') . ' ' . (string)($row['description'] ?? '');
        if (preg_match('/(газо|газ)/iu', $text)) {
            $resourceTypes = ['gas'];
        } elseif (preg_match('/(расходомер|вод|гвс)/iu', $text)) {
            $resourceTypes = ['water', 'heat'];
        } elseif (preg_match('/(электроснабж|солнечн|электросчет)/iu', $text)) {
            $resourceTypes = ['electric'];
        } elseif (preg_match('/(температур|тепл)/iu', $text)) {
            $resourceTypes = ['heat'];
        } else {
            // Универсальное оборудование телеметрии КУМИР подходит для всех 4 видов учёта ресурсов
            $resourceTypes = ['heat', 'gas', 'water', 'electric'];
        }
    }

    // Сегменты (СНТ / Бюджетные организации / Предприятия / ЖКХ)
    $rawSeg = trim((string)($row['segments'] ?? ''));
    $allowedSeg = ['snt', 'budget', 'enterprise', 'utility'];
    $segments = [];
    if ($rawSeg !== '') {
        foreach (explode(',', $rawSeg) as $part) {
            $s = trim($part);
            if (in_array($s, $allowedSeg, true)) {
                $segments[] = $s;
            }
        }
    }
    if (empty($segments)) {
        $segments = $allowedSeg;
    }

    // 3 мини-бейджа преимуществ карточки товара из specifications JSON
    $badges = extractProductCardBadges($specs);

    $rawDesc = trim((string)($row['description'] ?? ''));
    // Очищаем технический хвост черновика в старом описании ПИ11, если он присутствует
    $rawDesc = trim(preg_replace('/\s*Вариант\s*\d+\s*\([^)]*\)\s*:?\s*$/iu', '', $rawDesc) ?? $rawDesc);
    if ($rawDesc === '') {
        $rawDesc = (string)($row['full_description'] ?? '');
    }

    $priceVal = (isset($row['price']) && $row['price'] !== '' && (float)$row['price'] > 0)
        ? (float)$row['price']
        : null;

    $row['image_url'] = '/' . ltrim($img, '/');
    $row['clean_description'] = truncatePlainText($rawDesc, 130);
    $row['resource_types'] = array_values(array_unique($resourceTypes));
    $row['segments_list'] = array_values(array_unique($segments));
    $row['card_badges'] = $badges;
    $row['numeric_price'] = $priceVal;

    return $row;
}

function extractProductCardBadges(array $specs): array {
    $badges = [];
    foreach ($specs as $k => $v) {
        if (count($badges) >= 3) {
            break;
        }
        $keyLower = utf8ToLower((string)$k);
        $valStr = trim((string)$v);
        if ($valStr === '') {
            continue;
        }

        if (str_contains($keyLower, 'температур')) {
            $badges[] = ['icon' => 'thermo', 'label' => truncatePlainText($valStr, 26)];
        } elseif (str_contains($keyLower, 'стандарт') || str_contains($keyLower, 'частот')) {
            $badges[] = ['icon' => 'signal', 'label' => truncatePlainText($valStr, 26)];
        } elseif (str_contains($keyLower, 'способ') || str_contains($keyLower, 'режим') || str_contains($keyLower, 'скорост')) {
            $badges[] = ['icon' => 'gear', 'label' => truncatePlainText($valStr, 26)];
        } elseif (str_contains($keyLower, 'напряжен') || str_contains($keyLower, 'мощност') || str_contains($keyLower, 'ток')) {
            $badges[] = ['icon' => 'bolt', 'label' => 'Питание ' . truncatePlainText($valStr, 20)];
        } elseif (str_contains($keyLower, 'габарит') || str_contains($keyLower, 'din')) {
            $badges[] = ['icon' => 'shield', 'label' => str_contains($keyLower, 'din') ? ('DIN-рейка (' . $valStr . ' мод.)') : truncatePlainText($valStr, 24)];
        }
    }

    $fallbacks = [
        ['icon' => 'shield', 'label' => 'Надёжная работа'],
        ['icon' => 'gear',   'label' => 'Простая интеграция'],
        ['icon' => 'clock',  'label' => 'Долгий срок службы'],
    ];
    foreach ($fallbacks as $fb) {
        if (count($badges) >= 3) {
            break;
        }
        $badges[] = $fb;
    }

    return array_slice($badges, 0, 3);
}

function getDefaultCatalogFallbackProducts(): array {
    $items = [
        [
            'id' => 1, 'name' => 'Контроллер управления КУМИР-100', 'slug' => 'kontroller-kumir-100',
            'category_name' => 'Контроллеры', 'category_slug' => 'kontrollery',
            'description' => 'Универсальный контроллер для автоматизации инженерных систем. Поддержка протоколов Modbus, OPC UA.',
            'image_path' => 'assets/images/static/figma/catalog-prod-1.png', 'price' => 45000,
            'resource_type' => 'heat,electric', 'segments' => 'snt,budget,enterprise,utility', 'is_available' => 1,
            'specifications' => ['Температурный диапазон' => 'Управление температурой', 'Надёжность' => 'Надёжная работа', 'Способы подключения' => 'Простая интеграция'],
        ],
        [
            'id' => 2, 'name' => 'Датчик температуры и влажности ДТВ-2', 'slug' => 'datchik-dtv-2',
            'category_name' => 'Датчики', 'category_slug' => 'datchiki',
            'description' => 'Измерение температуры, влажности и точки росы. Для помещений и уличной установки.',
            'image_path' => 'assets/images/static/figma/catalog-prod-2.png', 'price' => 12000,
            'resource_type' => 'heat', 'segments' => 'snt,budget,utility', 'is_available' => 1,
            'specifications' => ['Температурный диапазон' => 'Высокая точность', 'Габариты' => 'Защита IP65', 'Режим' => 'Долгий срок службы'],
        ],
        [
            'id' => 3, 'name' => 'Шкаф автоматики ША-01', 'slug' => 'shkaf-avtomatiki-sha-01',
            'category_name' => 'Шкафы автоматики', 'category_slug' => 'shkafy',
            'description' => 'Компактный шкаф управления для инженерных систем (отопление, вентиляция, ГВС).',
            'image_path' => 'assets/images/static/figma/catalog-prod-3.png', 'price' => 80000,
            'resource_type' => 'heat,water,electric', 'segments' => 'budget,enterprise,utility', 'is_available' => 1,
            'specifications' => ['Способы подключения' => 'Готовое решение', 'Габариты' => 'Надёжные компоненты', 'Режим' => 'Гибкая конфигурация'],
        ],
        [
            'id' => 4, 'name' => 'Расходомер электромагнитный РЭМ-50', 'slug' => 'rashodomer-rem-50',
            'category_name' => 'Приборы учёта', 'category_slug' => 'pribory-ucheta',
            'description' => 'Измерение расхода воды и теплоносителя. Высокая точность и стабильность показаний.',
            'image_path' => 'assets/images/static/figma/catalog-prod-4.png', 'price' => 120000,
            'resource_type' => 'water,heat', 'segments' => 'budget,enterprise,utility', 'is_available' => 1,
            'specifications' => ['Температурный диапазон' => 'Точность ±0,5%', 'Габариты' => 'Пыле- и влагозащита IP68', 'Скорость' => 'Широкий диапазон'],
        ],
        [
            'id' => 5, 'name' => 'Газоанализатор ГК-4', 'slug' => 'gazoanalizator-gk-4',
            'category_name' => 'Газовое оборудование', 'category_slug' => 'gazovoe',
            'description' => 'Контроль загазованности помещений и технологических процессов. Поддержка нескольких газов.',
            'image_path' => 'assets/images/static/figma/catalog-prod-5.png', 'price' => 35000,
            'resource_type' => 'gas', 'segments' => 'enterprise,utility', 'is_available' => 1,
            'specifications' => ['Стандарт' => 'Многоканальный контроль', 'Габариты' => 'Сигнализация превышений', 'Способы подключения' => 'Простая калибровка'],
        ],
        [
            'id' => 6, 'name' => 'Система автономного электроснабжения 1 кВт', 'slug' => 'sistema-avtonomnogo-elektrosnabzheniya-1kvt',
            'category_name' => 'Электроснабжение', 'category_slug' => 'elektrosnabzhenie',
            'description' => 'Комплект для автономного питания объектов. Солнечная панель, контроллер, аккумулятор.',
            'image_path' => 'assets/images/static/figma/catalog-prod-6.png', 'price' => 95000,
            'resource_type' => 'electric', 'segments' => 'snt,enterprise', 'is_available' => 1,
            'specifications' => ['Напряжение' => '1 кВт автономно', 'Габариты' => 'Экологичность', 'Режим' => 'Работа в любых условиях'],
        ],
    ];

    $out = [];
    foreach ($items as $i => $row) {
        $out[] = normalizeCatalogProductRow($row, $i);
    }
    return $out;
}

function renderCatalogBadgeIcon(string $iconKey): string {
    return match ($iconKey) {
        'thermo' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.8 10.6V4a1.8 1.8 0 0 0-3.6 0v6.6a3.2 3.2 0 1 0 3.6 0Z"/><circle cx="9" cy="13" r="1"/></svg>',
        'signal' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="9" r="1.5"/><path d="M6.2 6.2a4 4 0 0 0 0 5.6M11.8 6.2a4 4 0 0 1 0 5.6"/><path d="M4 4a7 7 0 0 0 0 10M14 4a7 7 0 0 1 0 10"/></svg>',
        'bolt' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 2.2 4.5 10h4.2L8 15.8 13.5 8H9.3L10 2.2Z"/></svg>',
        'gear' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="9" r="2.3"/><path d="M9 2.5v1.6M9 13.9v1.6M2.5 9h1.6M13.9 9h1.6M4.4 4.4l1.1 1.1M12.5 12.5l1.1 1.1M13.6 4.4l-1.1 1.1M5.5 12.5l-1.1 1.1"/></svg>',
        'clock' => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="9" r="6.5"/><path d="M9 5.5V9l2.4 1.5"/></svg>',
        default => '<svg viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 15.5s5.5-2.7 5.5-7V4.3L9 2.5 3.5 4.3v4.2c0 4.3 5.5 7 5.5 7Z"/><path d="m6.8 9 1.6 1.6 3.1-3.2"/></svg>',
    };
}

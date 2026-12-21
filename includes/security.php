<?php

if (!defined('SECURITY_HELPERS_LOADED')) {
    define('SECURITY_HELPERS_LOADED', true);

    /**
     * Проверка HTTPS-соединения (включая работу за reverse-proxy)
     */
    function isHttpsRequest(): bool {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }
        return false;
    }

    /**
     * Безопасная инициализация PHP-сессии
     */
    function initSecureSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            if (!headers_sent()) {
                ini_set('session.use_strict_mode', '1');
                ini_set('session.use_only_cookies', '1');
                ini_set('session.cookie_httponly', '1');

                $cookieParams = session_get_cookie_params();
                session_set_cookie_params([
                    'lifetime' => $cookieParams['lifetime'] ?? 0,
                    'path'     => $cookieParams['path'] ?: '/',
                    'domain'   => $cookieParams['domain'] ?? '',
                    'secure'   => isHttpsRequest(),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            session_start();
        }
    }

    /**
     * Отправка базовых HTTP-заголовков безопасности
     */
    function sendSecurityHeaders(): void {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    }

    /**
     * Декодирование типографских и кавычечных HTML-сущностей (&quot;, &#039;, &laquo;, &raquo;, &nbsp; и др.)
     * без раскрытия угловых скобок (< и >), чтобы исключить двойное экранирование при выводе через e()
     */
    function decodeHtmlTextEntities(?string $value): string {
        $str = (string)$value;
        if ($str === '' || !str_contains($str, '&')) {
            return $str;
        }

        // Снимаем повторное кодирование амперсанда перед безопасными сущностями (&amp;quot; -> &quot;)
        $str = preg_replace('/&amp;(quot|apos|laquo|raquo|bdquo|ldquo|rdquo|lsquo|rsquo|mdash|ndash|hellip|nbsp|#0*34|#0*39|#x0*22|#x0*27);/iu', '&$1;', $str) ?? $str;

        static $entityMap = [
            '&quot;'   => '"',
            '&#34;'    => '"',
            '&#034;'   => '"',
            '&#x22;'   => '"',
            '&#X22;'   => '"',
            '&apos;'   => "'",
            '&#39;'    => "'",
            '&#039;'   => "'",
            '&#x27;'   => "'",
            '&#X27;'   => "'",
            '&laquo;'  => '«',
            '&raquo;'  => '»',
            '&bdquo;'  => '„',
            '&ldquo;'  => '“',
            '&rdquo;'  => '”',
            '&lsquo;'  => '‘',
            '&rsquo;'  => '’',
            '&mdash;'  => '—',
            '&ndash;'  => '–',
            '&hellip;' => '…',
            '&nbsp;'   => ' ',
            '&#160;'   => ' ',
        ];

        return strtr($str, $entityMap);
    }

    /**
     * Нормализация маркеров переноса строки (/n, \n, CRLF) в стандартный символ "\n"
     * Не затрагивает URL-пути (/news.php) и дроби (114/2, об/мин, s/n)
     */
    function normalizeLineBreaks(?string $value): string {
        $str = (string)$value;
        if ($str === '') {
            return '';
        }

        $str = str_replace(["\r\n", "\r"], "\n", $str);

        if (str_contains($str, '\\n')) {
            $str = preg_replace('/(?<!\\\\)\\\\n(?=\s|$|[А-Яа-яЁёA-Z0-9«"\'(])/u', "\n", $str) ?? $str;
        }

        if (str_contains($str, '/n')) {
            $str = preg_replace('/(^|[\s.,!?;:»"\')\]])\/n(?=\s|$|[А-ЯЁ«"\'(])/u', "$1\n", $str) ?? $str;
        }

        if (str_contains($str, "\n")) {
            $str = preg_replace('/[ \t]*\n[ \t]*/u', "\n", $str) ?? $str;
        }

        return $str;
    }

    /**
     * Безопасное экранирование вывода в HTML и атрибуты (с защитой от двойного экранирования кавычек)
     */
    function e(mixed $value): string {
        if ($value === null) {
            return '';
        }
        $normalized = decodeHtmlTextEntities((string)$value);
        return htmlspecialchars($normalized, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Безопасный вывод многострочного текста с поддержкой Enter, /n и \n -> <br>
     */
    function eMultiline(mixed $value): string {
        if ($value === null) {
            return '';
        }
        $normalized = normalizeLineBreaks(decodeHtmlTextEntities((string)$value));
        if ($normalized === '') {
            return '';
        }
        return nl2br(htmlspecialchars($normalized, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);
    }

    /**
     * Разбиение многострочного поля (списки преимуществ, шагов инструкций) с поддержкой Enter, /n и \n
     */
    function splitTextLines(?string $value): array {
        $normalized = normalizeLineBreaks(decodeHtmlTextEntities((string)$value));
        if ($normalized === '') {
            return [];
        }
        $parts = preg_split('/\R+/u', $normalized) ?: [];
        return array_values(array_filter(array_map('trim', $parts), static fn(string $line): bool => $line !== ''));
    }

    /**
     * Нормализация текстового ввода без двойного HTML-кодирования и устаревшего stripslashes()
     */
    function cleanText(mixed $data): string {
        if ($data === null || is_array($data) || is_object($data)) {
            return '';
        }
        $str = trim(decodeHtmlTextEntities((string)$data));
        // Удаляем нулевые байты и управляющие символы кроме переводов строк и табуляции
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $str) ?? '';
    }

    /**
     * Валидация URL для безопасного использования в href / src
     */
    function sanitizeUrl(?string $url, string $default = '#'): string {
        $url = trim((string)$url);
        if ($url === '') {
            return $default;
        }
        $normalized = preg_replace('/[\x00-\x20]+/', '', strtolower($url)) ?? '';
        if (
            str_starts_with($normalized, 'javascript:') ||
            str_starts_with($normalized, 'vbscript:') ||
            str_starts_with($normalized, 'data:')
        ) {
            return $default;
        }
        return $url;
    }

    /**
     * Безопасная нормализация относительного пути к медиафайлу проекта
     */
    function sanitizeAssetPath(?string $path): string {
        $path = trim((string)$path);
        if ($path === '') {
            return '';
        }
        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');

        if (
            str_contains($path, '..') ||
            str_contains($path, "\0") ||
            str_contains($path, '://') ||
            preg_match('/["\'<>()\r\n;]/', $path)
        ) {
            return '';
        }

        if (!str_starts_with($path, 'assets/')) {
            return '';
        }

        return $path;
    }

    /**
     * Валидация CSS-цвета для защиты от инъекций в style
     */
    function sanitizeCssColor(?string $color, string $default = ''): string {
        $color = trim((string)$color);
        if ($color === '') {
            return $default;
        }
        if (preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color)) {
            return $color;
        }
        if (preg_match('/^(rgb|rgba|hsl|hsla)\(\s*[0-9.,%\s\/]+\)$/i', $color)) {
            return $color;
        }
        if (preg_match('/^[a-zA-Z]{3,20}$/', $color)) {
            return $color;
        }
        return $default;
    }

    /**
     * Санитизация сложного CSS-градиента (radial / linear / conic) без внешних URL и инъекций
     */
    function sanitizeCssGradient(?string $css, string $default = ''): string {
        $css = trim((string)$css);
        if ($css === '') {
            return $default;
        }
        // Разрешаем только безопасные символы цветовых функций и градиентов CSS
        if (
            strlen($css) > 4000 ||
            preg_match('/["\'<>\\\\;{}]|url\s*\(|expression\s*\(|javascript\s*:|vbscript\s*:|@import/i', $css) ||
            !preg_match('/^[a-zA-Z0-9#(),.%+\-\s\/]+$/', $css)
        ) {
            return $default;
        }
        return $css;
    }

    /**
     * Санитизация inline-стиля фона из настроек БД
     */
    function sanitizeInlineCssBg(?string $css): string {
        $css = trim((string)$css);
        if ($css === '') {
            return '';
        }
        $css = html_entity_decode($css, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Запрещаем выход из атрибута, выражения, внешние скрипты и опасные конструкции
        if (preg_match('/["<>]|expression\s*\(|javascript\s*:|vbscript\s*:|@import|<\/style/i', $css)) {
            return '';
        }
        // Нормализуем устаревший относительный путь url('../assets/...') -> url('/assets/...')
        $css = preg_replace("#url\(\s*(['\"]?)\.\./(assets/[a-zA-Z0-9._/\- %()]+)\\1\s*\)#", "url('/$2')", $css) ?? $css;
        return $css;
    }

    /**
     * Безопасное получение имени хоста (защита от Host Header Injection)
     */
    function getSafeHost(): string {
        $host = trim((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost'));
        if (preg_match('/^[a-zA-Z0-9.-]+(?::\d{1,5})?$/', $host)) {
            return $host;
        }
        return 'localhost';
    }

    /**
     * Базовый URL сайта с корректной схемой
     */
    function getBaseUrl(bool $forceHttps = false): string {
        $scheme = ($forceHttps || isHttpsRequest()) ? 'https' : 'http';
        return $scheme . '://' . getSafeHost();
    }

    /**
     * Безопасный текущий URL (без XSS через REQUEST_URI)
     */
    function getCurrentUrl(bool $stripQuery = false, bool $forceHttps = true): string {
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        $uri = preg_replace('/[\x00-\x1F\x7F"<>`]/', '', $uri) ?? '/';
        if ($stripQuery) {
            $path = parse_url($uri, PHP_URL_PATH);
            $uri = is_string($path) && $path !== '' ? $path : '/';
        }
        if (!str_starts_with($uri, '/')) {
            $uri = '/' . $uri;
        }
        return getBaseUrl($forceHttps) . $uri;
    }

    /**
     * Генерация / получение CSRF-токена сессии
     */
    function getCsrfToken(): string {
        initSecureSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * HTML-поле скрытого CSRF-токена для форм
     */
    function csrfField(): string {
        return '<input type="hidden" name="csrf_token" value="' . e(getCsrfToken()) . '">';
    }

    /**
     * Проверка CSRF-токена из POST, заголовка X-CSRF-Token или переданного значения
     */
    function verifyCsrfToken(?string $token = null): bool {
        initSecureSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            return false;
        }
        $candidate = $token
            ?? ($_POST['csrf_token'] ?? null)
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

        if (!is_string($candidate) || $candidate === '') {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $candidate);
    }

    /**
     * Ограничение частоты запросов (Rate Limiting) по IP + действию через файловый кэш
     */
    function checkRateLimit(string $action, int $maxAttempts = 5, int $windowSeconds = 60): bool {
        global $cache;
        if (!isset($cache) || !($cache instanceof Cache)) {
            return true;
        }

        if (random_int(1, 50) === 1 && method_exists($cache, 'pruneExpiredByPrefix')) {
            $cache->pruneExpiredByPrefix('ratelimit_', max(3600, $windowSeconds * 2));
        }

        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $key = 'ratelimit_' . md5($action . '|' . $ip);
        $now = time();

        $record = $cache->get($key);
        $timestamps = [];

        if (is_array($record)) {
            foreach ($record as $ts) {
                if (is_int($ts) && ($now - $ts) < $windowSeconds) {
                    $timestamps[] = $ts;
                }
            }
        }

        if (count($timestamps) >= $maxAttempts) {
            return false;
        }

        $timestamps[] = $now;
        $cache->set($key, $timestamps);
        return true;
    }

    /**
     * Сброс счетчика Rate Limit (например, после успешного входа)
     */
    function resetRateLimit(string $action): void {
        global $cache;
        if (!isset($cache) || !($cache instanceof Cache)) {
            return;
        }
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $cache->delete('ratelimit_' . md5($action . '|' . $ip));
    }

    /**
     * Длина UTF-8 строки (работает даже если расширение mbstring отключено)
     */
    function utf8Length(?string $string): int {
        $string = (string)$string;
        if ($string === '') {
            return 0;
        }
        if (function_exists('mb_strlen')) {
            return mb_strlen($string, 'UTF-8');
        }
        $count = preg_match_all('/./us', $string);
        return $count !== false ? $count : strlen($string);
    }

    /**
     * Безопасная обрезка UTF-8 строки (работает с mbstring и без него)
     */
    function safeSubstr(?string $string, int $start, ?int $length = null): string {
        $string = (string)$string;
        if ($string === '') {
            return '';
        }

        if (function_exists('mb_substr')) {
            return $length === null
                ? mb_substr($string, $start, null, 'UTF-8')
                : mb_substr($string, $start, $length, 'UTF-8');
        }

        if (preg_match_all('/./us', $string, $matches) !== false) {
            $chars = $matches[0];
            $slice = $length === null
                ? array_slice($chars, $start)
                : array_slice($chars, $start, $length);
            return implode('', $slice);
        }

        return $length === null ? substr($string, $start) : substr($string, $start, $length);
    }

    /**
     * Безопасная обрезка текста описания (возвращает чистый текст без HTML-сущностей для повторного экранирования через e())
     */
    function truncatePlainText(?string $text, int $length = 160, string $suffix = '...'): string {
        $raw = normalizeLineBreaks(decodeHtmlTextEntities((string)$text));
        $clean = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if ($clean === '') {
            return '';
        }
        if (utf8Length($clean) > $length) {
            return rtrim(safeSubstr($clean, 0, $length)) . $suffix;
        }
        return $clean;
    }

    /**
     * Перевод UTF-8 строки в нижний регистр (работает с mbstring и без него для кириллицы и латиницы)
     */
    function utf8ToLower(?string $string): string {
        $string = (string)$string;
        if ($string === '') {
            return '';
        }
        if (function_exists('mb_strtolower')) {
            return mb_strtolower($string, 'UTF-8');
        }
        static $upperToLower = [
            'А' => 'а', 'Б' => 'б', 'В' => 'в', 'Г' => 'г', 'Д' => 'д', 'Е' => 'е', 'Ё' => 'ё',
            'Ж' => 'ж', 'З' => 'з', 'И' => 'и', 'Й' => 'й', 'К' => 'к', 'Л' => 'л', 'М' => 'м',
            'Н' => 'н', 'О' => 'о', 'П' => 'п', 'Р' => 'р', 'С' => 'с', 'Т' => 'т', 'У' => 'у',
            'Ф' => 'ф', 'Х' => 'х', 'Ц' => 'ц', 'Ч' => 'ч', 'Ш' => 'ш', 'Щ' => 'щ', 'Ъ' => 'ъ',
            'Ы' => 'ы', 'Ь' => 'ь', 'Э' => 'э', 'Ю' => 'ю', 'Я' => 'я',
            'A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd', 'E' => 'e', 'F' => 'f', 'G' => 'g',
            'H' => 'h', 'I' => 'i', 'J' => 'j', 'K' => 'k', 'L' => 'l', 'M' => 'm', 'N' => 'n',
            'O' => 'o', 'P' => 'p', 'Q' => 'q', 'R' => 'r', 'S' => 's', 'T' => 't', 'U' => 'u',
            'V' => 'v', 'W' => 'w', 'X' => 'x', 'Y' => 'y', 'Z' => 'z',
        ];
        return strtr($string, $upperToLower);
    }

    /**
     * Перевод UTF-8 строки в верхний регистр (работает с mbstring и без него для кириллицы и латиницы)
     */
    function utf8ToUpper(?string $string): string {
        $string = (string)$string;
        if ($string === '') {
            return '';
        }
        if (function_exists('mb_strtoupper')) {
            return mb_strtoupper($string, 'UTF-8');
        }
        static $lowerToUpper = [
            'а' => 'А', 'б' => 'Б', 'в' => 'В', 'г' => 'Г', 'д' => 'Д', 'е' => 'Е', 'ё' => 'Ё',
            'ж' => 'Ж', 'з' => 'З', 'и' => 'И', 'й' => 'Й', 'к' => 'К', 'л' => 'Л', 'м' => 'М',
            'н' => 'Н', 'о' => 'О', 'п' => 'П', 'р' => 'Р', 'с' => 'С', 'т' => 'Т', 'у' => 'У',
            'ф' => 'Ф', 'х' => 'Х', 'ц' => 'Ц', 'ч' => 'Ч', 'ш' => 'Ш', 'щ' => 'Щ', 'ъ' => 'Ъ',
            'ы' => 'Ы', 'ь' => 'Ь', 'э' => 'Э', 'ю' => 'Ю', 'я' => 'Я',
            'a' => 'A', 'b' => 'B', 'c' => 'C', 'd' => 'D', 'e' => 'E', 'f' => 'F', 'g' => 'G',
            'h' => 'H', 'i' => 'I', 'j' => 'J', 'k' => 'K', 'l' => 'L', 'm' => 'M', 'n' => 'N',
            'o' => 'O', 'p' => 'P', 'q' => 'Q', 'r' => 'R', 's' => 'S', 't' => 'T', 'u' => 'U',
            'v' => 'V', 'w' => 'W', 'x' => 'X', 'y' => 'Y', 'z' => 'Z',
        ];
        return strtr($string, $lowerToUpper);
    }

    /**
     * Безопасная нормализация локального пути (assets/...) либо внешней https:// ссылки на медиа/PDF
     */
    function sanitizeMediaOrExternalUrl(?string $raw): string {
        $raw = trim((string)$raw);
        if ($raw === '') {
            return '';
        }
        $localAsset = sanitizeAssetPath($raw);
        if ($localAsset !== '') {
            return '/' . $localAsset;
        }
        if (preg_match('/^https:\/\/[^\s"\'<>\\\\]+$/i', $raw) && filter_var($raw, FILTER_VALIDATE_URL) !== false) {
            return $raw;
        }
        return '';
    }
}

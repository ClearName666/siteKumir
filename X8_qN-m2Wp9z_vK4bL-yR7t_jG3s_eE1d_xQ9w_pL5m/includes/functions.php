<?php

if (!defined('BASE_PATH')) {
    define('BASE_PATH', realpath(__DIR__ . '/../../'));
}

require_once BASE_PATH . '/includes/security.php';
initSecureSession();
sendSecurityHeaders();

require_once __DIR__ . '/deleteFile.php';
require_once BASE_PATH . '/Cache.php';

if (!isset($cache) || !($cache instanceof Cache)) {
    $cache = new Cache();
}

require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';

/**
 * Разрешенные таблицы БД для универсальной пагинации и проверки уникальности slug
 */
const ALLOWED_ADMIN_TABLES = [
    'admins',
    'admin_logs',
    'advantages',
    'articles',
    'contacts',
    'content_blocks',
    'cooperation_items',
    'faq',
    'feedback',
    'glossary_terms',
    'images',
    'menu_items',
    'news',
    'offices',
    'product_categories',
    'product_requests',
    'products',
    'settings',
    'setup_guides',
    'turnkey_solutions',
];

function assertAllowedTable(string $table): string {
    if (!in_array($table, ALLOWED_ADMIN_TABLES, true)) {
        throw new InvalidArgumentException('Недопустимое имя таблицы: ' . $table);
    }
    return $table;
}

function requireAdminAuth(mysqli $conn): void {
    if (empty($_SESSION['admin_id']) || empty($_SESSION['admin_token'])) {
        header('Location: login.php');
        exit;
    }

    $admin = getCurrentAdmin($conn);
    if (!$admin || empty($admin['is_active'])) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit;
    }
}

function getCurrentAdmin(mysqli $conn): ?array {
    static $cachedAdmin = false;

    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    if ($cachedAdmin !== false) {
        return $cachedAdmin;
    }

    $adminId = (int)$_SESSION['admin_id'];
    $stmt = $conn->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $adminId);
    $stmt->execute();
    $result = $stmt->get_result();
    $cachedAdmin = ($result ? $result->fetch_assoc() : null) ?: null;
    $stmt->close();

    return $cachedAdmin;
}

function hasPermission(mysqli $conn, string $requiredRole = 'admin'): bool {
    $admin = getCurrentAdmin($conn);
    if (!$admin || empty($admin['is_active'])) {
        return false;
    }

    $roles = ['editor' => 1, 'admin' => 2, 'superadmin' => 3];
    $currentRole = (string)($admin['role'] ?? '');

    if (!isset($roles[$currentRole], $roles[$requiredRole])) {
        return false;
    }

    return $roles[$currentRole] >= $roles[$requiredRole];
}

function setNotification(string $message, string $type = 'info'): void {
    initSecureSession();
    $_SESSION['notification'] = [
        'message' => $message,
        'type'    => $type,
    ];
}

function getNotification(): ?array {
    initSecureSession();
    if (isset($_SESSION['notification']) && is_array($_SESSION['notification'])) {
        $notification = $_SESSION['notification'];
        unset($_SESSION['notification']);
        return $notification;
    }
    return null;
}

function redirectWithNotification(string $url, string $message, string $type = 'info'): never {
    setNotification($message, $type);
    header('Location: ' . $url);
    exit;
}

/**
 * Обязательная проверка CSRF-токена для всех изменяющих POST-запросов в админке
 */
function requireValidCsrf(string $fallbackRedirect = 'index.php'): void {
    if (!verifyCsrfToken()) {
        redirectWithNotification($fallbackRedirect, 'Ошибка безопасности (недействительный CSRF-токен). Повторите действие.', 'error');
    }
}

/**
 * Генерация защищенной POST-формы для кнопок действий (удаление / смена статуса) в таблицах
 */
function renderAdminActionForm(string $actionUrl, string $innerHtml, string $btnClass = 'btn btn-sm btn-delete', string $title = ''): string {
    $titleAttr = $title !== '' ? ' title="' . e($title) . '"' : '';
    return '<form method="POST" action="' . e($actionUrl) . '" style="display:inline;margin:0;">'
         . csrfField()
         . '<button type="submit" class="' . e($btnClass) . '"' . $titleAttr . '>' . $innerHtml . '</button>'
         . '</form>';
}

function getPagination(mysqli $conn, string $table, int $perPage = 10): array {
    $safeTable = assertAllowedTable($table);
    $safePerPage = max(1, $perPage);

    $result = $conn->query("SELECT COUNT(*) AS total FROM `{$safeTable}`");
    $row = $result ? $result->fetch_assoc() : null;
    $totalItems = (int)($row['total'] ?? 0);

    $totalPages = max(1, (int)ceil($totalItems / $safePerPage));
    if ($totalItems === 0) {
        $totalPages = 0;
    }
    $currentPage = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    if ($totalPages > 0 && $currentPage > $totalPages) {
        $currentPage = $totalPages;
    }
    $offset = ($currentPage - 1) * $safePerPage;

    return [
        'totalItems'  => $totalItems,
        'totalPages'  => $totalPages,
        'currentPage' => $currentPage,
        'perPage'     => $safePerPage,
        'offset'      => $offset,
    ];
}

function generatePaginationLinks(array $pagination, string $urlParams = ''): string {
    $currentPage = (int)($pagination['currentPage'] ?? 1);
    $totalPages = (int)($pagination['totalPages'] ?? 0);

    if ($totalPages <= 1) {
        return '';
    }

    $safeParams = e($urlParams);
    $links = '<div class="pagination">';

    if ($currentPage > 1) {
        $prevPage = $currentPage - 1;
        $links .= '<a href="?page=' . $prevPage . $safeParams . '" class="page-link"><i class="fas fa-chevron-left"></i></a>';
    }

    $startPage = max(1, $currentPage - 2);
    $endPage = min($totalPages, $currentPage + 2);

    for ($i = $startPage; $i <= $endPage; $i++) {
        $activeClass = ($i === $currentPage) ? ' active' : '';
        $links .= '<a href="?page=' . $i . $safeParams . '" class="page-link' . $activeClass . '">' . $i . '</a>';
    }

    if ($currentPage < $totalPages) {
        $nextPage = $currentPage + 1;
        $links .= '<a href="?page=' . $nextPage . $safeParams . '" class="page-link"><i class="fas fa-chevron-right"></i></a>';
    }

    $links .= '</div>';
    return $links;
}

function logAdminAction(mysqli $conn, string $action, ?string $description = null, ?int $adminId = null): void {
    if ($adminId === null && isset($_SESSION['admin_id'])) {
        $adminId = (int)$_SESSION['admin_id'];
    }

    $ipAddress = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $desc = $description ?? '';

    $stmt = $conn->prepare('INSERT INTO admin_logs (admin_id, action, description, ip_address) VALUES (?, ?, ?, ?)');
    if (!$stmt) {
        error_log('Ошибка подготовки лога: ' . $conn->error);
        return;
    }

    $stmt->bind_param('isss', $adminId, $action, $desc, $ipAddress);
    if (!$stmt->execute()) {
        error_log('Ошибка записи лога: ' . $stmt->error);
    }
    $stmt->close();
}

function cleanInput(mixed $data): string {
    return cleanText($data);
}

function createSlug(string $string): string {
    static $translitMap = [
        'а' => 'a',  'б' => 'b',  'в' => 'v',  'г' => 'g',  'д' => 'd',
        'е' => 'e',  'ё' => 'e',  'ж' => 'zh', 'з' => 'z',  'и' => 'i',
        'й' => 'y',  'к' => 'k',  'л' => 'l',  'м' => 'm',  'н' => 'n',
        'о' => 'o',  'п' => 'p',  'р' => 'r',  'с' => 's',  'т' => 't',
        'у' => 'u',  'ф' => 'f',  'х' => 'h',  'ц' => 'ts', 'ч' => 'ch',
        'ш' => 'sh', 'щ' => 'sch','ъ' => '',   'ы' => 'y',  'ь' => '',
        'э' => 'e',  'ю' => 'yu', 'я' => 'ya',
        'А' => 'a',  'Б' => 'b',  'В' => 'v',  'Г' => 'g',  'Д' => 'd',
        'Е' => 'e',  'Ё' => 'e',  'Ж' => 'zh', 'З' => 'z',  'И' => 'i',
        'Й' => 'y',  'К' => 'k',  'Л' => 'l',  'М' => 'm',  'Н' => 'n',
        'О' => 'o',  'П' => 'p',  'Р' => 'r',  'С' => 's',  'Т' => 't',
        'У' => 'u',  'Ф' => 'f',  'Х' => 'h',  'Ц' => 'ts', 'Ч' => 'ch',
        'Ш' => 'sh', 'Щ' => 'sch','Ъ' => '',   'Ы' => 'y',  'Ь' => '',
        'Э' => 'e',  'Ю' => 'yu', 'Я' => 'ya',
    ];

    $slug = strtr($string, $translitMap);
    $slug = strtolower($slug);
    $slug = preg_replace('/[^a-z0-9\-]/', '-', $slug) ?? '';
    $slug = preg_replace('/-+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');

    return $slug !== '' ? $slug : 'item-' . time();
}

function isSlugUnique(mysqli $conn, string $table, string $slug, int|string|null $excludeId = null): bool {
    $safeTable = assertAllowedTable($table);
    $excludeInt = (int)($excludeId ?? 0);

    if ($excludeInt > 0) {
        $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM `{$safeTable}` WHERE slug = ? AND id != ?");
        $stmt->bind_param('si', $slug, $excludeInt);
    } else {
        $stmt = $conn->prepare("SELECT COUNT(*) AS count FROM `{$safeTable}` WHERE slug = ?");
        $stmt->bind_param('s', $slug);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    return (int)($row['count'] ?? 0) === 0;
}

/**
 * Строгая очистка SVG-файлов от XSS, XXE и активного контента
 */
function sanitizeSvgContent(string $svg): ?string {
    if (!str_contains($svg, '<svg')) {
        return null;
    }

    // Блокируем XML External Entities (XXE)
    if (preg_match('/<!(?:DOCTYPE|ENTITY)\b/i', $svg)) {
        return null;
    }

    // Удаляем опасные теги вместе с содержимым
    $dangerousTags = ['script', 'foreignObject', 'iframe', 'object', 'embed', 'applet', 'meta', 'link'];
    foreach ($dangerousTags as $tag) {
        $svg = preg_replace('#<' . $tag . '\b[^>]*>.*?</' . $tag . '\s*>#is', '', $svg) ?? $svg;
        $svg = preg_replace('#<' . $tag . '\b[^>]*/?>#is', '', $svg) ?? $svg;
    }

    // Удаляем любые inline-обработчики событий (onload, onclick, onerror и т.д.)
    $svg = preg_replace('/\s+on[a-zA-Z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg) ?? $svg;

    // Удаляем javascript:, vbscript: и опасные data:-URI в href / xlink:href / style
    $svg = preg_replace('/\b(?:xlink:)?href\s*=\s*(?:"\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"]*"|\'\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^\']*\')/i', '', $svg) ?? $svg;

    return str_contains($svg, '<svg') ? $svg : null;
}

function uploadImage(array $file, string $targetDir = '../assets/images/uploads/', int $maxSize = 5242880): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'Файл не выбран'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessage = match ($file['error']) {
            UPLOAD_ERR_INI_SIZE   => 'Файл превышает допустимый размер сервера (upload_max_filesize)',
            UPLOAD_ERR_FORM_SIZE  => 'Файл превышает допустимый размер формы',
            UPLOAD_ERR_PARTIAL    => 'Файл был загружен только частично',
            UPLOAD_ERR_NO_TMP_DIR => 'Отсутствует временная папка на сервере',
            UPLOAD_ERR_CANT_WRITE => 'Не удалось записать файл на диск',
            UPLOAD_ERR_EXTENSION  => 'Загрузка файла остановлена расширением PHP',
            default               => 'Неизвестная ошибка загрузки (код: ' . (int)$file['error'] . ')',
        };
        return ['success' => false, 'error' => $errorMessage];
    }

    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'error' => 'Некорректный загруженный файл'];
    }

    if (($file['size'] ?? 0) > $maxSize) {
        $sizeInMB = round($maxSize / 1048576, 1);
        $fileSizeInMB = round($file['size'] / 1048576, 2);
        return ['success' => false, 'error' => "Файл слишком большой ({$fileSizeInMB} МБ). Максимум: {$sizeInMB} МБ"];
    }

    $originalBase = basename((string)($file['name'] ?? 'image'));
    $fileExtension = strtolower(pathinfo($originalBase, PATHINFO_EXTENSION));
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'];

    if (!in_array($fileExtension, $allowedExtensions, true)) {
        return ['success' => false, 'error' => 'Недопустимый формат файла: ' . $fileExtension];
    }

    $isSvg = ($fileExtension === 'svg');
    $sanitizedSvg = null;
    $imageInfo = [0, 0, 'mime' => 'image/svg+xml'];

    if (!$isSvg) {
        $imageInfo = @getimagesize($file['tmp_name']);
        if (!$imageInfo || empty($imageInfo['mime'])) {
            return ['success' => false, 'error' => 'Файл не является корректным изображением'];
        }

        $allowedMimeTypes = [
            'image/jpeg',
            'image/jpg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/x-icon',
            'image/vnd.microsoft.icon',
        ];
        if (!in_array($imageInfo['mime'], $allowedMimeTypes, true)) {
            return ['success' => false, 'error' => 'Недопустимый MIME-тип: ' . $imageInfo['mime']];
        }

        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detectedMime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if ($detectedMime && !in_array($detectedMime, $allowedMimeTypes, true)) {
                    return ['success' => false, 'error' => 'Несоответствие содержимого файла MIME-типу'];
                }
            }
        }
    } else {
        $rawSvg = @file_get_contents($file['tmp_name']);
        if ($rawSvg === false) {
            return ['success' => false, 'error' => 'Не удалось прочитать SVG-файл'];
        }
        $sanitizedSvg = sanitizeSvgContent($rawSvg);
        if ($sanitizedSvg === null) {
            return ['success' => false, 'error' => 'SVG-файл поврежден или содержит небезопасные элементы'];
        }
    }

    $projectRoot = defined('BASE_PATH') && BASE_PATH ? BASE_PATH : realpath(__DIR__ . '/../../');
    $absolutePath = rtrim((string)$projectRoot, '/\\') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;

    if (!is_dir($absolutePath) && !@mkdir($absolutePath, 0755, true)) {
        return ['success' => false, 'error' => 'Не удалось подготовить директорию загрузок'];
    }

    $nameWithoutExt = pathinfo($originalBase, PATHINFO_FILENAME);
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nameWithoutExt) ?? 'img';
    $safeBase = substr(trim($safeBase, '_'), 0, 40) ?: 'img';
    $newFileName = bin2hex(random_bytes(8)) . '_' . time() . '_' . $safeBase . '.' . $fileExtension;
    $targetPath = $absolutePath . $newFileName;

    $saved = false;
    if ($isSvg && $sanitizedSvg !== null) {
        $saved = @file_put_contents($targetPath, $sanitizedSvg, LOCK_EX) !== false;
    } else {
        $saved = move_uploaded_file($file['tmp_name'], $targetPath);
    }

    if ($saved) {
        @chmod($targetPath, 0644);
        return [
            'success' => true,
            'path'    => 'assets/images/uploads/' . $newFileName,
            'width'   => $imageInfo[0] ?? 0,
            'height'  => $imageInfo[1] ?? 0,
            'mime'    => $isSvg ? 'image/svg+xml' : $imageInfo['mime'],
        ];
    }

    return ['success' => false, 'error' => 'Не удалось сохранить файл на сервере'];
}

/**
 * Безопасная загрузка PDF-документов без зависимости от расширения fileinfo
 */
function uploadPdfDocument(array $file, int $maxSize = 15728640): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'PDF-файл не выбран'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['success' => false, 'error' => 'Размер PDF превышает лимит загрузки PHP (' . ini_get('upload_max_filesize') . ')'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Ошибка загрузки PDF (код: ' . (int)$file['error'] . ')'];
    }
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'error' => 'Некорректный загруженный файл'];
    }
    if (($file['size'] ?? 0) > $maxSize) {
        $maxMb = round($maxSize / 1048576, 1);
        return ['success' => false, 'error' => "PDF слишком большой. Максимум: {$maxMb} МБ"];
    }

    $originalBase = basename((string)($file['name'] ?? 'document.pdf'));
    $ext = strtolower(pathinfo($originalBase, PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        return ['success' => false, 'error' => 'Разрешены только файлы в формате PDF (.pdf)'];
    }

    $fh = @fopen($file['tmp_name'], 'rb');
    $header = $fh ? @fread($fh, 5) : false;
    if ($fh) {
        @fclose($fh);
    }
    if ($header !== '%PDF-') {
        return ['success' => false, 'error' => 'Содержимое файла не соответствует формату PDF'];
    }

    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = @finfo_file($finfo, $file['tmp_name']);
            @finfo_close($finfo);
            if ($mime && !in_array($mime, ['application/pdf', 'application/x-pdf', 'application/octet-stream'], true)) {
                return ['success' => false, 'error' => 'Недопустимый MIME-тип PDF: ' . $mime];
            }
        }
    }

    $projectRoot = defined('BASE_PATH') && BASE_PATH ? BASE_PATH : realpath(__DIR__ . '/../../');
    $absDir = rtrim((string)$projectRoot, '/\\') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;

    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true)) {
        return ['success' => false, 'error' => 'Не удалось создать директорию assets/docs/uploads'];
    }

    $nameNoExt = pathinfo($originalBase, PATHINFO_FILENAME);
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nameNoExt) ?? 'doc';
    $safeBase = substr(trim($safeBase, '_'), 0, 40) ?: 'doc';
    $newFileName = bin2hex(random_bytes(8)) . '_' . time() . '_' . $safeBase . '.pdf';
    $targetPath = $absDir . $newFileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        @chmod($targetPath, 0644);
        return [
            'success' => true,
            'path'    => 'assets/docs/uploads/' . $newFileName,
        ];
    }

    return ['success' => false, 'error' => 'Не удалось сохранить PDF на сервере'];
}

/**
 * Безопасная загрузка видеофайлов (.mp4, .webm, .ogg) без зависимости от расширения fileinfo
 */
function uploadVideoFile(array $file, int $maxSize = 125829120): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => false, 'error' => 'Видеофайл не выбран'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['success' => false, 'error' => 'Размер видео превышает лимит загрузки PHP (' . ini_get('upload_max_filesize') . '). Перезапустите start-local.bat.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Ошибка загрузки видео (код: ' . (int)$file['error'] . ')'];
    }
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'error' => 'Некорректный загруженный видеофайл'];
    }
    if (($file['size'] ?? 0) > $maxSize) {
        $maxMb = round($maxSize / 1048576);
        return ['success' => false, 'error' => "Видео слишком большое. Максимум: {$maxMb} МБ"];
    }

    $originalBase = basename((string)($file['name'] ?? 'video.mp4'));
    $ext = strtolower(pathinfo($originalBase, PATHINFO_EXTENSION));
    if (!in_array($ext, ['mp4', 'webm', 'ogg'], true)) {
        return ['success' => false, 'error' => 'Разрешены только видеофайлы в форматах MP4, WebM или OGG'];
    }

    $fh = @fopen($file['tmp_name'], 'rb');
    $header = $fh ? (string)@fread($fh, 16) : '';
    if ($fh) {
        @fclose($fh);
    }

    $validSignature = false;
    if ($ext === 'mp4') {
        $validSignature = (strlen($header) >= 8 && substr($header, 4, 4) === 'ftyp');
    } elseif ($ext === 'webm') {
        $validSignature = str_starts_with($header, "\x1A\x45\xDF\xA3");
    } elseif ($ext === 'ogg') {
        $validSignature = str_starts_with($header, 'OggS');
    }

    if (!$validSignature) {
        return ['success' => false, 'error' => 'Содержимое файла не соответствует выбранному видеоформату (' . strtoupper($ext) . ')'];
    }

    $projectRoot = defined('BASE_PATH') && BASE_PATH ? BASE_PATH : realpath(__DIR__ . '/../../');
    $absDir = rtrim((string)$projectRoot, '/\\') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'videos' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR;

    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true)) {
        return ['success' => false, 'error' => 'Не удалось создать директорию assets/videos/uploads'];
    }

    $nameNoExt = pathinfo($originalBase, PATHINFO_FILENAME);
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', $nameNoExt) ?? 'video';
    $safeBase = substr(trim($safeBase, '_'), 0, 40) ?: 'video';
    $newFileName = bin2hex(random_bytes(8)) . '_' . time() . '_' . $safeBase . '.' . $ext;
    $targetPath = $absDir . $newFileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        @chmod($targetPath, 0644);
        return [
            'success' => true,
            'path'    => 'assets/videos/uploads/' . $newFileName,
        ];
    }

    return ['success' => false, 'error' => 'Не удалось сохранить видеофайл на сервере'];
}

function getAllFeedback(mysqli $conn): array {
    $result = $conn->query('SELECT * FROM feedback ORDER BY is_read ASC, created_at DESC');
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function markFeedbackAsRead(mysqli $conn, int $id): bool {
    $stmt = $conn->prepare('UPDATE feedback SET is_read = 1 WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function deleteFeedback(mysqli $conn, int $id): bool {
    $stmt = $conn->prepare('DELETE FROM feedback WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function getProductRequests(mysqli $conn, int $perPage, int $offset): mysqli_result|bool {
    $stmt = $conn->prepare('SELECT * FROM product_requests ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('ii', $perPage, $offset);
    $stmt->execute();
    return $stmt->get_result();
}

function deleteProductRequest(mysqli $conn, int $id): bool {
    $stmt = $conn->prepare('SELECT product_name, name FROM product_requests WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $requestData = $result ? $result->fetch_assoc() : null;
    $stmt->close();

    if (!$requestData) {
        return false;
    }

    $del = $conn->prepare('DELETE FROM product_requests WHERE id = ?');
    $del->bind_param('i', $id);
    $ok = $del->execute();
    $del->close();

    if ($ok) {
        logAdminAction($conn, 'request_delete', 'Удалена заявка на ' . $requestData['product_name'] . ' от ' . $requestData['name']);
        return true;
    }
    return false;
}

function clearCache(mysqli $conn): array {
    global $cache;

    $result = $cache->clearAll();
    clearSettingsCache();
    logAdminAction($conn, 'clear_cache', 'Очистка кэша: ' . $result['message']);

    if ($result['success'] && $result['errors'] === 0) {
        return [
            'success' => true,
            'message' => 'Очистка кэша прошла успешно! ' . $result['message'],
        ];
    }

    return [
        'success' => false,
        'message' => 'Ошибка при очистке кэша: ' . $result['message'],
    ];
}

function getAllSettings(mysqli $conn): array {
    $result = $conn->query('SELECT setting_key, setting_value FROM settings ORDER BY setting_key');
    $settings = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        $result->free();
    }
    return $settings;
}

function updateOrInsertSetting(mysqli $conn, string $key, mixed $value): bool {
    $strVal = (string)$value;
    $stmt = $conn->prepare('SELECT id FROM settings WHERE setting_key = ? LIMIT 1');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result && $result->num_rows > 0;
    $stmt->close();

    if ($exists) {
        $updateStmt = $conn->prepare('UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?');
        $updateStmt->bind_param('ss', $strVal, $key);
        $ok = $updateStmt->execute();
        $updateStmt->close();
    } else {
        $insertStmt = $conn->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
        $insertStmt->bind_param('ss', $key, $strVal);
        $ok = $insertStmt->execute();
        $insertStmt->close();
    }

    if ($ok) {
        clearSettingsCache();
    }
    return $ok;
}

function updateImageSettings(mysqli $conn, string $imageKey, string $settingKey, string $path): bool {
    global $cache;

    $oldPath = null;
    $sel = $conn->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    $sel->bind_param('s', $settingKey);
    $sel->execute();
    $res = $sel->get_result();
    if ($res && ($row = $res->fetch_assoc())) {
        $oldPath = $row['setting_value'];
    }
    $sel->close();

    $success = updateOrInsertSetting($conn, $settingKey, $path);

    if ($success) {
        if (!empty($oldPath) && $oldPath !== $path) {
            deleteImageFromServer($oldPath);
        }
        $cache->delete('images_map_all');
        $cache->deleteByPrefix('image_key_');
        clearSettingsCache();
    }

    return $success;
}

function getAllImagesFromDB(mysqli $conn): array {
    global $cache;
    $cacheKey = 'all_site_images';

    $cachedData = $cache->get($cacheKey);
    if (is_array($cachedData)) {
        return $cachedData;
    }

    $result = $conn->query('SELECT * FROM images ORDER BY category, id');
    $images = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    $cache->set($cacheKey, $images);
    return $images;
}

function updateImageInTable(mysqli $conn, int $id, string $newPath): bool {
    global $cache;

    $oldPath = null;
    $imageKey = '';
    $stmtGet = $conn->prepare('SELECT image_key, image_path FROM images WHERE id = ?');
    $stmtGet->bind_param('i', $id);
    $stmtGet->execute();
    $result = $stmtGet->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $oldPath = $row['image_path'];
        $imageKey = (string)($row['image_key'] ?? '');
    }
    $stmtGet->close();

    $stmt = $conn->prepare('UPDATE images SET image_path = ? WHERE id = ?');
    $stmt->bind_param('si', $newPath, $id);
    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        if ($imageKey === 'image_background_all') {
            updateOrInsertSetting($conn, 'site_bg_image', $newPath);
        }
        $currentGlobalBg = (string)getSetting($conn, 'site_bg_image', '');
        if ($oldPath && $oldPath !== $newPath && $oldPath !== $currentGlobalBg) {
            deleteImageFromServer($oldPath);
        }
        $cache->delete('all_site_images');
        $cache->delete('images_map_all');
        $cache->deleteByPrefix('image_key_');
        clearSettingsCache();
    }

    return $res;
}

/**
 * Синхронизация глобального фонового изображения между таблицами settings и images
 */
function syncGlobalBackgroundImage(mysqli $conn, string $newPath): void {
    global $cache;

    $prevSettingPath = (string)getSetting($conn, 'site_bg_image', '');
    $prevTablePath = '';

    $stmt = $conn->prepare("SELECT id, image_path FROM images WHERE image_key = 'image_background_all' LIMIT 1");
    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && ($row = $res->fetch_assoc())) {
            $prevTablePath = (string)($row['image_path'] ?? '');
            $imgId = (int)$row['id'];
            $upd = $conn->prepare('UPDATE images SET image_path = ? WHERE id = ?');
            $upd->bind_param('si', $newPath, $imgId);
            $upd->execute();
            $upd->close();
        } else {
            $ins = $conn->prepare("INSERT INTO images (image_key, image_path, alt_text, category) VALUES ('image_background_all', ?, 'Глобальный фон сайта', 'background')");
            $ins->bind_param('s', $newPath);
            $ins->execute();
            $ins->close();
        }
        $stmt->close();
    }

    updateOrInsertSetting($conn, 'site_bg_image', $newPath);

    if ($prevSettingPath !== '' && $prevSettingPath !== $newPath) {
        deleteImageFromServer($prevSettingPath);
    }
    if ($prevTablePath !== '' && $prevTablePath !== $newPath && $prevTablePath !== $prevSettingPath) {
        deleteImageFromServer($prevTablePath);
    }

    $cache->delete('all_site_images');
    $cache->delete('images_map_all');
    $cache->deleteByPrefix('image_key_');
    clearSettingsCache();
}

function isEmailTaken(mysqli $conn, string $email, int $excludeId): bool {
    $stmt = $conn->prepare('SELECT id FROM admins WHERE email = ? AND id != ? LIMIT 1');
    $stmt->bind_param('si', $email, $excludeId);
    $stmt->execute();
    $taken = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $taken;
}

function updateAdminProfile(mysqli $conn, int $id, string $fullName, string $email): bool {
    global $cache;
    $stmt = $conn->prepare('UPDATE admins SET full_name = ?, email = ? WHERE id = ?');
    $stmt->bind_param('ssi', $fullName, $email, $id);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        $cache->delete('admin_item_' . $id);
        $cache->deleteByPrefix('admins_');
    }
    return $ok;
}

function updateAdminPassword(mysqli $conn, int $id, string $newPassword): bool {
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
    $stmt->bind_param('si', $hash, $id);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function getAdminStats(mysqli $conn, int $adminId): array {
    $stmt = $conn->prepare(
        "SELECT
            COUNT(*) AS actions,
            COALESCE(SUM(CASE WHEN action LIKE '%login%' THEN 1 ELSE 0 END), 0) AS logins,
            MAX(CASE WHEN action = 'login' THEN created_at ELSE NULL END) AS last_login
         FROM admin_logs
         WHERE admin_id = ?"
    );
    $stmt->bind_param('i', $adminId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    return [
        'logins'     => (int)($row['logins'] ?? 0),
        'actions'    => (int)($row['actions'] ?? 0),
        'last_login' => $row['last_login'] ?? null,
    ];
}

function getActiveCategories(mysqli $conn): array {
    $res = $conn->query('SELECT id, name FROM product_categories WHERE is_active = 1 ORDER BY sort_order');
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function getProductById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'product_id_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function getProductsList(mysqli $conn, int $limit, int $offset): array {
    global $cache;
    $cacheKey = "admin_product_list_l{$limit}_o{$offset}";

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare(
        'SELECT p.*, pc.name AS category_name
         FROM products p
         LEFT JOIN product_categories pc ON p.category_id = pc.id
         ORDER BY p.sort_order, p.created_at DESC
         LIMIT ? OFFSET ?'
    );
    $stmt->bind_param('ii', $limit, $offset);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $cache->set($cacheKey, $data);
    return $data;
}

function addProduct(mysqli $conn, array $data): int|false {
    global $cache;
    ensureSectionsV3Schema($conn);
    $resourceType = (string)($data['resource_type'] ?? '');
    $segments = (string)($data['segments'] ?? '');
    $stmt = $conn->prepare(
        'INSERT INTO products (category_id, name, slug, description, full_description, image_path, price, specifications, resource_type, segments, is_available, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'isssssdsssiii',
        $data['category_id'],
        $data['name'],
        $data['slug'],
        $data['description'],
        $data['full_description'],
        $data['image_path'],
        $data['price'],
        $data['specifications'],
        $resourceType,
        $segments,
        $data['is_available'],
        $data['sort_order'],
        $data['is_active']
    );

    $res = $stmt->execute();
    $insertId = $conn->insert_id;
    $stmt->close();

    if ($res) {
        $cache->deleteByPrefix('product_');
        $cache->deleteByPrefix('admin_product_');
        $cache->deleteByPrefix('products_cat_');
        $cache->deleteByPrefix('categories_');
        return (int)$insertId;
    }
    return false;
}

function updateProduct(mysqli $conn, int $id, array $data): bool {
    global $cache;
    ensureSectionsV3Schema($conn);

    $oldImagePath = null;
    $sel = $conn->prepare('SELECT image_path FROM products WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $oldImagePath = $row['image_path'];
    }
    $sel->close();

    $resourceType = (string)($data['resource_type'] ?? '');
    $segments = (string)($data['segments'] ?? '');

    $stmt = $conn->prepare(
        'UPDATE products
         SET category_id = ?, name = ?, slug = ?, description = ?, full_description = ?, image_path = ?, price = ?, specifications = ?, resource_type = ?, segments = ?, is_available = ?, sort_order = ?, is_active = ?, updated_at = NOW()
         WHERE id = ?'
    );
    $stmt->bind_param(
        'isssssdsssiiii',
        $data['category_id'],
        $data['name'],
        $data['slug'],
        $data['description'],
        $data['full_description'],
        $data['image_path'],
        $data['price'],
        $data['specifications'],
        $resourceType,
        $segments,
        $data['is_available'],
        $data['sort_order'],
        $data['is_active'],
        $id
    );

    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        if (!empty($oldImagePath) && $oldImagePath !== $data['image_path']) {
            deleteImageFromServer($oldImagePath);
        }
        $cache->deleteByPrefix('product_');
        $cache->deleteByPrefix('admin_product_');
        $cache->deleteByPrefix('products_cat_');
        $cache->deleteByPrefix('categories_');
        $cache->delete('product_id_' . $id);
    }

    return $res;
}

function deleteProduct(mysqli $conn, int $id): bool {
    global $cache;

    $imagePath = null;
    $sel = $conn->prepare('SELECT image_path FROM products WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $imagePath = $row['image_path'];
    }
    $sel->close();

    $stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
    $stmt->bind_param('i', $id);
    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        if (!empty($imagePath)) {
            deleteImageFromServer($imagePath);
        }
        $cache->deleteByPrefix('product_');
        $cache->deleteByPrefix('admin_product_');
        $cache->deleteByPrefix('products_cat_');
        $cache->deleteByPrefix('categories_');
        $cache->delete('product_id_' . $id);
    }

    return $res;
}

function getNewsList(mysqli $conn, int $perPage, int $offset): array {
    global $cache;
    $cacheKey = "admin_news_list_p{$perPage}_o{$offset}";

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM news ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('ii', $perPage, $offset);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $cache->set($cacheKey, $data);
    return $data;
}

function getNewsById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'news_id_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM news WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function addNews(mysqli $conn, array $data): bool {
    global $cache;
    $stmt = $conn->prepare(
        'INSERT INTO news (title, slug, excerpt, content, author, image_path, is_published, published_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssssssis',
        $data['title'],
        $data['slug'],
        $data['excerpt'],
        $data['content'],
        $data['author'],
        $data['image_path'],
        $data['is_published'],
        $data['published_at']
    );
    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        $cache->deleteByPrefix('news_');
        $cache->deleteByPrefix('admin_news_');
    }
    return $res;
}

function updateNews(mysqli $conn, int $id, array $data): bool {
    global $cache;

    $oldImagePath = null;
    $sel = $conn->prepare('SELECT image_path FROM news WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $oldImagePath = $row['image_path'];
    }
    $sel->close();

    $stmt = $conn->prepare(
        'UPDATE news
         SET title = ?, slug = ?, excerpt = ?, content = ?, author = ?, image_path = ?, is_published = ?, published_at = ?, updated_at = NOW()
         WHERE id = ?'
    );
    $stmt->bind_param(
        'ssssssisi',
        $data['title'],
        $data['slug'],
        $data['excerpt'],
        $data['content'],
        $data['author'],
        $data['image_path'],
        $data['is_published'],
        $data['published_at'],
        $id
    );

    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        if (!empty($oldImagePath) && $oldImagePath !== $data['image_path']) {
            deleteImageFromServer($oldImagePath);
        }
        $cache->deleteByPrefix('news_');
        $cache->deleteByPrefix('admin_news_');
        $cache->delete('news_id_' . $id);
    }

    return $res;
}

function deleteNews(mysqli $conn, int $id): bool {
    global $cache;

    $imagePath = null;
    $sel = $conn->prepare('SELECT image_path FROM news WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $imagePath = $row['image_path'];
    }
    $sel->close();

    $stmt = $conn->prepare('DELETE FROM news WHERE id = ?');
    $stmt->bind_param('i', $id);
    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        if (!empty($imagePath)) {
            deleteImageFromServer($imagePath);
        }
        $cache->deleteByPrefix('news_');
        $cache->deleteByPrefix('admin_news_');
        $cache->delete('news_id_' . $id);
    }

    return $res;
}

function getAllMenuItems(mysqli $conn): array {
    global $cache;
    $cacheKey = 'admin_menu_all';

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $result = $conn->query('SELECT * FROM menu_items ORDER BY sort_order');
    $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    $cache->set($cacheKey, $data);
    return $data;
}

function getMenuItemById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'menu_item_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM menu_items WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function addMenuItem(mysqli $conn, array $data): bool {
    global $cache;
    $parentId = (int)($data['parent_id'] ?? 0);
    $stmt = $conn->prepare('INSERT INTO menu_items (title, url, parent_id, sort_order, is_active) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('ssiii', $data['title'], $data['url'], $parentId, $data['sort_order'], $data['is_active']);

    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        $cache->deleteByPrefix('system_menu');
        $cache->deleteByPrefix('admin_menu');
    }
    return $success;
}

function updateMenuItem(mysqli $conn, int $id, array $data): bool {
    global $cache;
    $parentId = (int)($data['parent_id'] ?? 0);
    $stmt = $conn->prepare('UPDATE menu_items SET title = ?, url = ?, parent_id = ?, sort_order = ?, is_active = ? WHERE id = ?');
    $stmt->bind_param('ssiiii', $data['title'], $data['url'], $parentId, $data['sort_order'], $data['is_active'], $id);

    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        $cache->delete('menu_item_' . $id);
        $cache->deleteByPrefix('system_menu');
        $cache->deleteByPrefix('admin_menu');
    }
    return $success;
}

function deleteMenuItem(mysqli $conn, int $id): bool {
    global $cache;
    $stmt = $conn->prepare('DELETE FROM menu_items WHERE id = ?');
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        $cache->delete('menu_item_' . $id);
        $cache->deleteByPrefix('system_menu');
        $cache->deleteByPrefix('admin_menu');
    }
    return $success;
}

function hasChildMenu(mysqli $conn, int $id): bool {
    $stmt = $conn->prepare('SELECT COUNT(*) AS count FROM menu_items WHERE parent_id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($row['count'] ?? 0) > 0;
}

function buildMenuTree(array $items, int $parentId = 0): array {
    $tree = [];
    foreach ($items as $item) {
        if ((int)($item['parent_id'] ?? 0) === $parentId) {
            $children = buildMenuTree($items, (int)$item['id']);
            if ($children) {
                $item['children'] = $children;
            }
            $tree[] = $item;
        }
    }
    return $tree;
}

function getPotentialParents(mysqli $conn, int $excludeId = 0): array {
    if ($excludeId > 0) {
        $stmt = $conn->prepare('SELECT id, title FROM menu_items WHERE parent_id = 0 AND id != ? ORDER BY title');
        $stmt->bind_param('i', $excludeId);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $data;
    }

    $res = $conn->query('SELECT id, title FROM menu_items WHERE parent_id = 0 ORDER BY title');
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function getAdminLogs(mysqli $conn, array $filters = [], int $limit = 100): mysqli_result|bool {
    $where = '1=1';
    $params = [];
    $types = '';

    if (!empty($filters['admin_id'])) {
        $where .= ' AND al.admin_id = ?';
        $params[] = (int)$filters['admin_id'];
        $types .= 'i';
    }

    if (!empty($filters['action'])) {
        $where .= ' AND al.action LIKE ?';
        $params[] = '%' . $filters['action'] . '%';
        $types .= 's';
    }

    if (!empty($filters['date_from'])) {
        $where .= ' AND al.created_at >= ?';
        $params[] = $filters['date_from'] . ' 00:00:00';
        $types .= 's';
    }

    if (!empty($filters['date_to'])) {
        $where .= ' AND al.created_at <= ?';
        $params[] = $filters['date_to'] . ' 23:59:59';
        $types .= 's';
    }

    $query = "SELECT al.*, a.username
              FROM admin_logs al
              LEFT JOIN admins a ON al.admin_id = a.id
              WHERE {$where}
              ORDER BY al.created_at DESC
              LIMIT ?";

    $params[] = max(1, $limit);
    $types .= 'i';

    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result();
}

function clearOldLogs(mysqli $conn, int $days): bool {
    $safeDays = max(1, $days);
    $date = date('Y-m-d H:i:s', strtotime("-{$safeDays} days"));
    $stmt = $conn->prepare('DELETE FROM admin_logs WHERE created_at < ?');
    $stmt->bind_param('s', $date);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function getAdminsList(mysqli $conn): array {
    $res = $conn->query('SELECT id, username FROM admins ORDER BY username');
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

/**
 * 1 комбинированный SQL-запрос вместо 10 отдельных запросов на каждую страницу админки + мемоизация
 */
function getDashboardStats(mysqli $conn): array {
    static $stats = null;
    if ($stats !== null) {
        return $stats;
    }

    $sql = "SELECT
                (SELECT COUNT(*) FROM articles) AS articles,
                (SELECT COUNT(*) FROM news) AS news,
                (SELECT COUNT(*) FROM products) AS products,
                (SELECT COUNT(*) FROM faq) AS faq,
                (SELECT COUNT(*) FROM product_categories) AS categories,
                (SELECT COUNT(*) FROM admins WHERE is_active = 1) AS admins,
                (SELECT COUNT(*) FROM feedback) AS feedback,
                (SELECT COUNT(*) FROM feedback WHERE is_read = 0) AS feedback_new,
                (SELECT COUNT(*) FROM product_requests) AS requests,
                (SELECT COUNT(*) FROM product_requests WHERE status = 'new') AS requests_new";

    $result = $conn->query($sql);
    $row = $result ? $result->fetch_assoc() : [];

    $stats = [
        'articles'     => (int)($row['articles'] ?? 0),
        'news'         => (int)($row['news'] ?? 0),
        'products'     => (int)($row['products'] ?? 0),
        'faq'          => (int)($row['faq'] ?? 0),
        'categories'   => (int)($row['categories'] ?? 0),
        'admins'       => (int)($row['admins'] ?? 0),
        'feedback'     => (int)($row['feedback'] ?? 0),
        'feedback_new' => (int)($row['feedback_new'] ?? 0),
        'requests'     => (int)($row['requests'] ?? 0),
        'requests_new' => (int)($row['requests_new'] ?? 0),
    ];

    return $stats;
}

function getRecentAdminLogs(mysqli $conn, int $limit = 10): array {
    $safeLimit = max(1, $limit);
    $stmt = $conn->prepare(
        'SELECT al.*, a.username
         FROM admin_logs al
         LEFT JOIN admins a ON al.admin_id = a.id
         ORDER BY al.created_at DESC
         LIMIT ?'
    );
    $stmt->bind_param('i', $safeLimit);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();

    return $data;
}

function getLogIcon(string $action): string {
    return match (true) {
        str_contains($action, 'login')  => 'fa-sign-in-alt',
        str_contains($action, 'logout') => 'fa-sign-out-alt',
        str_contains($action, 'add')    => 'fa-plus',
        str_contains($action, 'edit')   => 'fa-edit',
        str_contains($action, 'delete') => 'fa-trash',
        default                         => 'fa-user',
    };
}

function clearFaqCache(): void {
    global $cache;
    $cache->deleteByPrefix('faq_');
    $cache->deleteByPrefix('admin_faq_');
}

function getFaqList(mysqli $conn, int $limit, int $offset): array {
    global $cache;
    $cacheKey = "admin_faq_list_l{$limit}_o{$offset}";

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM faq ORDER BY category, sort_order, id DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('ii', $limit, $offset);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $cache->set($cacheKey, $data);
    return $data;
}

function getFaqById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'faq_item_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM faq WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function addFaq(mysqli $conn, array $data): bool {
    $stmt = $conn->prepare('INSERT INTO faq (question, answer, category, sort_order, is_active) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('sssii', $data['question'], $data['answer'], $data['category'], $data['sort_order'], $data['is_active']);
    $res = $stmt->execute();
    $stmt->close();
    if ($res) {
        clearFaqCache();
    }
    return $res;
}

function updateFaq(mysqli $conn, int $id, array $data): bool {
    global $cache;
    $stmt = $conn->prepare('UPDATE faq SET question = ?, answer = ?, category = ?, sort_order = ?, is_active = ? WHERE id = ?');
    $stmt->bind_param('sssiii', $data['question'], $data['answer'], $data['category'], $data['sort_order'], $data['is_active'], $id);
    $res = $stmt->execute();
    $stmt->close();
    if ($res) {
        clearFaqCache();
        $cache->delete('faq_item_' . $id);
    }
    return $res;
}

function deleteFaq(mysqli $conn, int $id): bool {
    global $cache;
    $stmt = $conn->prepare('DELETE FROM faq WHERE id = ?');
    $stmt->bind_param('i', $id);
    $res = $stmt->execute();
    $stmt->close();
    if ($res) {
        clearFaqCache();
        $cache->delete('faq_item_' . $id);
    }
    return $res;
}

function getAllContentBlocks(mysqli $conn): array {
    global $cache;
    $cacheKey = 'admin_content_blocks_all';

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $result = $conn->query('SELECT * FROM content_blocks ORDER BY block_key');
    $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    $cache->set($cacheKey, $data);
    return $data;
}

function getContentBlockById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'content_block_id_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM content_blocks WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function updateContentBlock(mysqli $conn, int $id, string $title, string $content): bool {
    global $cache;

    $stmt = $conn->prepare('UPDATE content_blocks SET title = ?, content = ?, updated_at = NOW() WHERE id = ?');
    $stmt->bind_param('ssi', $title, $content, $id);
    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        $cache->delete('content_block_id_' . $id);
        $cache->delete('content_blocks_map');
        $cache->deleteByPrefix('content_block_');
        $cache->deleteByPrefix('admin_content_blocks_');
    }

    return $res;
}

function getContentPreview(?string $text, int $limit = 100): string {
    return e(truncatePlainText($text, $limit, '...'));
}

function getContactsList(mysqli $conn, int $perPage, int $offset): array {
    global $cache;
    $cacheKey = "contacts_list_p{$perPage}_o{$offset}";

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM contacts ORDER BY contact_type, sort_order, title LIMIT ? OFFSET ?');
    $stmt->bind_param('ii', $perPage, $offset);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $cache->set($cacheKey, $data);
    return $data;
}

function getContactById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'contact_item_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM contacts WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function addContact(mysqli $conn, array $data): bool {
    global $cache;
    $stmt = $conn->prepare('INSERT INTO contacts (contact_type, title, value, icon, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param(
        'ssssii',
        $data['contact_type'],
        $data['title'],
        $data['value'],
        $data['icon'],
        $data['sort_order'],
        $data['is_active']
    );

    $result = $stmt->execute();
    $stmt->close();
    if ($result) {
        $cache->deleteByPrefix('contacts_list');
        $cache->deleteByPrefix('contacts_type');
    }
    return $result;
}

function updateContact(mysqli $conn, int $id, array $data): bool {
    global $cache;
    $stmt = $conn->prepare('UPDATE contacts SET contact_type = ?, title = ?, value = ?, icon = ?, sort_order = ?, is_active = ? WHERE id = ?');
    $stmt->bind_param(
        'ssssiii',
        $data['contact_type'],
        $data['title'],
        $data['value'],
        $data['icon'],
        $data['sort_order'],
        $data['is_active'],
        $id
    );

    $result = $stmt->execute();
    $stmt->close();
    if ($result) {
        $cache->delete('contact_item_' . $id);
        $cache->deleteByPrefix('contacts_list');
        $cache->deleteByPrefix('contacts_type');
    }
    return $result;
}

function deleteContact(mysqli $conn, int $id): bool {
    global $cache;
    $stmt = $conn->prepare('DELETE FROM contacts WHERE id = ?');
    $stmt->bind_param('i', $id);
    $result = $stmt->execute();
    $stmt->close();
    if ($result) {
        $cache->delete('contact_item_' . $id);
        $cache->deleteByPrefix('contacts_list');
        $cache->deleteByPrefix('contacts_type');
    }
    return $result;
}

function getAllCategoriesWithCount(mysqli $conn): array {
    global $cache;
    $cacheKey = 'categories_all_with_count';

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $sql = 'SELECT pc.*, COUNT(p.id) AS product_count
            FROM product_categories pc
            LEFT JOIN products p ON pc.id = p.category_id
            GROUP BY pc.id
            ORDER BY pc.sort_order, pc.name';

    $res = $conn->query($sql);
    $data = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    $cache->set($cacheKey, $data);
    return $data;
}

function getCategoryById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'categories_item_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM product_categories WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function addCategory(mysqli $conn, array $data): bool {
    global $cache;
    $stmt = $conn->prepare('INSERT INTO product_categories (name, slug, description, image_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ssssii', $data['name'], $data['slug'], $data['description'], $data['image_path'], $data['sort_order'], $data['is_active']);

    $success = $stmt->execute();
    $stmt->close();
    if ($success) {
        $cache->deleteByPrefix('categories_');
    }
    return $success;
}

function updateCategory(mysqli $conn, int $id, array $data): bool {
    global $cache;

    $oldImagePath = null;
    $sel = $conn->prepare('SELECT image_path FROM product_categories WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $oldImagePath = $row['image_path'];
    }
    $sel->close();

    $stmt = $conn->prepare('UPDATE product_categories SET name = ?, slug = ?, description = ?, image_path = ?, sort_order = ?, is_active = ? WHERE id = ?');
    $stmt->bind_param(
        'ssssiii',
        $data['name'],
        $data['slug'],
        $data['description'],
        $data['image_path'],
        $data['sort_order'],
        $data['is_active'],
        $id
    );

    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        if (!empty($oldImagePath) && $oldImagePath !== $data['image_path']) {
            deleteImageFromServer($oldImagePath);
        }
        $cache->deleteByPrefix('categories_');
        $cache->deleteByPrefix('product_');
        $cache->deleteByPrefix('products_cat_');
        $cache->deleteByPrefix('admin_product_');
    }

    return $success;
}

function getCategoryProductCount(mysqli $conn, int $categoryId): int {
    $stmt = $conn->prepare('SELECT COUNT(*) AS count FROM products WHERE category_id = ?');
    $stmt->bind_param('i', $categoryId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($row['count'] ?? 0);
}

function generateUniqueCategorySlug(mysqli $conn, string $name, int $currentId = 0): string {
    $slug = createSlug($name);
    $originalSlug = $slug;
    $counter = 1;

    while (!isSlugUnique($conn, 'product_categories', $slug, $currentId)) {
        $slug = $originalSlug . '-' . $counter++;
    }
    return $slug;
}

function deleteCategory(mysqli $conn, int $id): bool {
    global $cache;

    $imagePath = null;
    $sel = $conn->prepare('SELECT image_path FROM product_categories WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $imagePath = $row['image_path'];
    }
    $sel->close();

    $stmt = $conn->prepare('DELETE FROM product_categories WHERE id = ?');
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        if (!empty($imagePath)) {
            deleteImageFromServer($imagePath);
        }
        $cache->deleteByPrefix('categories_');
        $cache->deleteByPrefix('product_');
        $cache->deleteByPrefix('products_cat_');
    }

    return $success;
}

function getArticlesList(mysqli $conn, int $perPage, int $offset): array {
    global $cache;
    $cacheKey = "articles_list_p{$perPage}_o{$offset}";

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM articles ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('ii', $perPage, $offset);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $cache->set($cacheKey, $data);
    return $data;
}

function getArticleById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'article_item_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM articles WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function addArticle(mysqli $conn, array $data): bool {
    global $cache;
    ensureSectionsV3Schema($conn);
    $topic = (string)($data['topic'] ?? '');
    $stmt = $conn->prepare(
        'INSERT INTO articles (title, slug, excerpt, content, author, topic, image_path, is_published, published_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'sssssssis',
        $data['title'],
        $data['slug'],
        $data['excerpt'],
        $data['content'],
        $data['author'],
        $topic,
        $data['image_path'],
        $data['is_published'],
        $data['published_at']
    );

    $success = $stmt->execute();
    $stmt->close();
    if ($success) {
        $cache->deleteByPrefix('articles_');
        $cache->deleteByPrefix('article_');
    }
    return $success;
}

function updateArticle(mysqli $conn, int $id, array $data): bool {
    global $cache;
    ensureSectionsV3Schema($conn);

    $oldImagePath = null;
    $sel = $conn->prepare('SELECT image_path FROM articles WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $oldImagePath = $row['image_path'];
    }
    $sel->close();

    $topic = (string)($data['topic'] ?? '');
    $stmt = $conn->prepare(
        'UPDATE articles
         SET title = ?, slug = ?, excerpt = ?, content = ?, author = ?, topic = ?, image_path = ?, is_published = ?, published_at = ?, updated_at = NOW()
         WHERE id = ?'
    );
    $stmt->bind_param(
        'sssssssisi',
        $data['title'],
        $data['slug'],
        $data['excerpt'],
        $data['content'],
        $data['author'],
        $topic,
        $data['image_path'],
        $data['is_published'],
        $data['published_at'],
        $id
    );

    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        if (!empty($oldImagePath) && $oldImagePath !== $data['image_path']) {
            deleteImageFromServer($oldImagePath);
        }
        $cache->deleteByPrefix('articles_');
        $cache->deleteByPrefix('article_');
    }

    return $success;
}

function deleteArticle(mysqli $conn, int $id): bool {
    global $cache;

    $imagePath = null;
    $sel = $conn->prepare('SELECT image_path FROM articles WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $imagePath = $row['image_path'];
    }
    $sel->close();

    $stmt = $conn->prepare('DELETE FROM articles WHERE id = ?');
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();

    if ($success) {
        if (!empty($imagePath)) {
            deleteImageFromServer($imagePath);
        }
        $cache->deleteByPrefix('articles_');
        $cache->deleteByPrefix('article_');
    }

    return $success;
}

function generateUniqueArticleSlug(mysqli $conn, string $title, int $currentId = 0): string {
    $slug = createSlug($title);
    $originalSlug = $slug;
    $counter = 1;
    while (!isSlugUnique($conn, 'articles', $slug, $currentId)) {
        $slug = $originalSlug . '-' . $counter++;
    }
    return $slug;
}

function getAllAdmins(mysqli $conn): array {
    global $cache;
    $cacheKey = 'admins_all';

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $result = $conn->query('SELECT * FROM admins ORDER BY role, username');
    $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

    $cache->set($cacheKey, $data);
    return $data;
}

function getAdminById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'admin_item_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM admins WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function isAdminUnique(mysqli $conn, string $username, string $email, int $excludeId = 0): bool {
    $stmt = $conn->prepare('SELECT id FROM admins WHERE (username = ? OR email = ?) AND id != ? LIMIT 1');
    $stmt->bind_param('ssi', $username, $email, $excludeId);
    $stmt->execute();
    $unique = $stmt->get_result()->num_rows === 0;
    $stmt->close();
    return $unique;
}

function addAdmin(mysqli $conn, array $data): bool {
    global $cache;
    $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
    $stmt = $conn->prepare('INSERT INTO admins (username, email, password_hash, full_name, role, is_active) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssssi', $data['username'], $data['email'], $passwordHash, $data['full_name'], $data['role'], $data['is_active']);

    $success = $stmt->execute();
    $stmt->close();
    if ($success) {
        $cache->deleteByPrefix('admins_');
    }
    return $success;
}

function updateAdmin(mysqli $conn, int $id, array $data): bool {
    global $cache;

    if (!empty($data['password'])) {
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE admins SET username = ?, email = ?, password_hash = ?, full_name = ?, role = ?, is_active = ? WHERE id = ?');
        $stmt->bind_param('sssssii', $data['username'], $data['email'], $passwordHash, $data['full_name'], $data['role'], $data['is_active'], $id);
    } else {
        $stmt = $conn->prepare('UPDATE admins SET username = ?, email = ?, full_name = ?, role = ?, is_active = ? WHERE id = ?');
        $stmt->bind_param('ssssii', $data['username'], $data['email'], $data['full_name'], $data['role'], $data['is_active'], $id);
    }

    $success = $stmt->execute();
    $stmt->close();
    if ($success) {
        $cache->delete('admin_item_' . $id);
        $cache->deleteByPrefix('admins_');
    }
    return $success;
}

function deleteAdmin(mysqli $conn, int $id): bool {
    global $cache;
    $stmt = $conn->prepare('DELETE FROM admins WHERE id = ?');
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();
    if ($success) {
        $cache->delete('admin_item_' . $id);
        $cache->deleteByPrefix('admins_');
    }
    return $success;
}

function getAdminAdvantagesList(mysqli $conn, int $limit, int $offset): array {
    return getAdvantagesList($conn, $limit, $offset);
}

function addAdvantage(mysqli $conn, array $data): bool {
    global $cache;
    $resultText = (string)($data['result_text'] ?? '');
    $iconKey = (string)($data['icon_key'] ?? 'shield');
    $stmt = $conn->prepare('INSERT INTO advantages (title, description, result_text, icon_key, icon_path, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssssii', $data['title'], $data['description'], $resultText, $iconKey, $data['icon_path'], $data['sort_order'], $data['is_active']);
    $res = $stmt->execute();
    $stmt->close();
    if ($res) {
        $cache->deleteByPrefix('advantages_active_');
        $cache->deleteByPrefix('admin_advantages_');
        $cache->deleteByPrefix('advantage_item_');
    }
    return $res;
}

function updateAdvantage(mysqli $conn, int $id, array $data): bool {
    global $cache;

    $oldIconPath = null;
    $sel = $conn->prepare('SELECT icon_path FROM advantages WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $oldIconPath = $row['icon_path'];
    }
    $sel->close();

    $resultText = (string)($data['result_text'] ?? '');
    $iconKey = (string)($data['icon_key'] ?? 'shield');
    $stmt = $conn->prepare('UPDATE advantages SET title = ?, description = ?, result_text = ?, icon_key = ?, icon_path = ?, sort_order = ?, is_active = ? WHERE id = ?');
    $stmt->bind_param('sssssiii', $data['title'], $data['description'], $resultText, $iconKey, $data['icon_path'], $data['sort_order'], $data['is_active'], $id);
    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        if (!empty($oldIconPath) && $oldIconPath !== $data['icon_path']) {
            deleteImageFromServer($oldIconPath);
        }
        $cache->deleteByPrefix('advantages_active_');
        $cache->deleteByPrefix('admin_advantages_');
        $cache->deleteByPrefix('advantage_item_');
    }

    return $res;
}

function getAdvantageById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'advantage_item_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT id, title, description, result_text, icon_key, icon_path, sort_order, is_active FROM advantages WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function deleteAdvantage(mysqli $conn, int $id): bool {
    global $cache;

    $iconPath = null;
    $sel = $conn->prepare('SELECT icon_path FROM advantages WHERE id = ?');
    $sel->bind_param('i', $id);
    $sel->execute();
    $result = $sel->get_result();
    if ($result && ($row = $result->fetch_assoc())) {
        $iconPath = $row['icon_path'];
    }
    $sel->close();

    $stmt = $conn->prepare('DELETE FROM advantages WHERE id = ?');
    $stmt->bind_param('i', $id);
    $res = $stmt->execute();
    $stmt->close();

    if ($res) {
        if (!empty($iconPath)) {
            deleteImageFromServer($iconPath);
        }
        $cache->deleteByPrefix('advantages_active_');
        $cache->deleteByPrefix('admin_advantages_');
        $cache->deleteByPrefix('advantage_item_');
    }

    return $res;
}

function getAdvantagesList(mysqli $conn, int $limit = 100, int $offset = 0): array {
    global $cache;
    $cacheKey = "admin_advantages_list_l{$limit}_o{$offset}";

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM advantages ORDER BY sort_order ASC, id ASC LIMIT ? OFFSET ?');
    $stmt->bind_param('ii', $limit, $offset);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $cache->set($cacheKey, $data);
    return $data;
}

function getAdminOfficesList(mysqli $conn, ?int $limit = null, int $offset = 0): array {
    global $cache;
    $cacheKey = 'admin_offices_' . ($limit ?? 'all') . '_' . $offset;
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    if ($limit !== null && $limit > 0) {
        $stmt = $conn->prepare('SELECT * FROM offices ORDER BY is_main DESC, sort_order ASC LIMIT ? OFFSET ?');
        $stmt->bind_param('ii', $limit, $offset);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    } else {
        $result = $conn->query('SELECT * FROM offices ORDER BY is_main DESC, sort_order ASC');
        $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    $cache->set($cacheKey, $data);
    return $data;
}

function addOffice(mysqli $conn, array $data): bool {
    global $cache;
    $lat = ($data['latitude'] !== '' && $data['latitude'] !== null) ? (float)$data['latitude'] : null;
    $lng = ($data['longitude'] !== '' && $data['longitude'] !== null) ? (float)$data['longitude'] : null;

    $stmt = $conn->prepare(
        'INSERT INTO offices (city, address, phone, email, work_hours, latitude, longitude, is_main, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'sssssddii',
        $data['city'],
        $data['address'],
        $data['phone'],
        $data['email'],
        $data['work_hours'],
        $lat,
        $lng,
        $data['is_main'],
        $data['sort_order']
    );
    $res = $stmt->execute();
    $stmt->close();
    if ($res) {
        $cache->deleteByPrefix('office');
        $cache->deleteByPrefix('offices_');
        $cache->deleteByPrefix('admin_offices_');
    }
    return $res;
}

function updateOffice(mysqli $conn, int $id, array $data): bool {
    global $cache;
    $lat = ($data['latitude'] !== '' && $data['latitude'] !== null) ? (float)$data['latitude'] : null;
    $lng = ($data['longitude'] !== '' && $data['longitude'] !== null) ? (float)$data['longitude'] : null;

    $stmt = $conn->prepare(
        'UPDATE offices SET city = ?, address = ?, phone = ?, email = ?, work_hours = ?, latitude = ?, longitude = ?, is_main = ?, sort_order = ? WHERE id = ?'
    );
    $stmt->bind_param(
        'sssssddiii',
        $data['city'],
        $data['address'],
        $data['phone'],
        $data['email'],
        $data['work_hours'],
        $lat,
        $lng,
        $data['is_main'],
        $data['sort_order'],
        $id
    );
    $res = $stmt->execute();
    $stmt->close();
    if ($res) {
        $cache->deleteByPrefix('office');
        $cache->deleteByPrefix('offices_');
        $cache->deleteByPrefix('admin_offices_');
    }
    return $res;
}

function getOfficeById(mysqli $conn, int $id): ?array {
    global $cache;
    $cacheKey = 'office_item_' . $id;

    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    $stmt = $conn->prepare('SELECT * FROM offices WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data) {
        $cache->set($cacheKey, $data);
    }
    return $data ?: null;
}

function deleteOffice(mysqli $conn, int $id): bool {
    global $cache;
    $stmt = $conn->prepare('DELETE FROM offices WHERE id = ?');
    $stmt->bind_param('i', $id);
    $res = $stmt->execute();
    $stmt->close();
    if ($res) {
        $cache->deleteByPrefix('office');
        $cache->deleteByPrefix('offices_');
        $cache->deleteByPrefix('admin_offices_');
    }
    return $res;
}

function clearCooperationCache(): void {
    global $cache;
    if ($cache instanceof Cache) {
        $cache->deleteByPrefix('cooperation_');
    }
}

function ensureCooperationSchema(mysqli $conn): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $check = @$conn->query("SHOW TABLES LIKE 'cooperation_items'");
        if ($check && $check->num_rows > 0) {
            $check->free();
            return;
        }
        if ($check) {
            $check->free();
        }

        $ddl = "CREATE TABLE IF NOT EXISTS cooperation_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_type ENUM('step', 'card') NOT NULL DEFAULT 'step',
            card_slot ENUM('left', 'right', 'auto') NOT NULL DEFAULT 'auto',
            badge_num VARCHAR(16) NOT NULL DEFAULT '',
            title VARCHAR(255) NOT NULL,
            subtitle VARCHAR(500) NOT NULL DEFAULT '',
            bullets_text TEXT NULL,
            icon_key VARCHAR(40) NOT NULL DEFAULT 'doc',
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_type_active_sort (item_type, is_active, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        @$conn->query($ddl);

        $cntRes = @$conn->query('SELECT COUNT(*) AS cnt FROM cooperation_items');
        $cntRow = $cntRes ? $cntRes->fetch_assoc() : ['cnt' => 0];
        if ($cntRes) {
            $cntRes->free();
        }

        if ((int)($cntRow['cnt'] ?? 0) === 0 && function_exists('getDefaultCooperationData')) {
            $defaults = getDefaultCooperationData();
            $all = array_merge($defaults['steps'] ?? [], $defaults['cards'] ?? []);
            $ins = $conn->prepare(
                'INSERT INTO cooperation_items (item_type, card_slot, badge_num, title, subtitle, bullets_text, icon_key, sort_order, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            if ($ins) {
                foreach ($all as $row) {
                    $type = (string)$row['item_type'];
                    $slot = (string)$row['card_slot'];
                    $badge = (string)$row['badge_num'];
                    $title = (string)$row['title'];
                    $sub = (string)$row['subtitle'];
                    $bullets = (string)$row['bullets_text'];
                    $icon = (string)$row['icon_key'];
                    $sort = (int)$row['sort_order'];
                    $active = (int)$row['is_active'];
                    $ins->bind_param('sssssssii', $type, $slot, $badge, $title, $sub, $bullets, $icon, $sort, $active);
                    $ins->execute();
                }
                $ins->close();
            }
            clearCooperationCache();
        }
    } catch (Throwable $e) {
        error_log('ensureCooperationSchema error: ' . $e->getMessage());
    }
}

function getCooperationAdminList(mysqli $conn): array {
    global $cache;
    ensureCooperationSchema($conn);

    $cacheKey = 'cooperation_admin_all';
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    try {
        $result = $conn->query('SELECT * FROM cooperation_items ORDER BY item_type ASC, sort_order ASC, id ASC');
        $data = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        if ($result) {
            $result->free();
        }
        $cache->set($cacheKey, $data);
        return $data;
    } catch (Throwable $e) {
        error_log('getCooperationAdminList error: ' . $e->getMessage());
        return [];
    }
}

function getCooperationItemById(mysqli $conn, int $id): ?array {
    global $cache;
    ensureCooperationSchema($conn);

    $cacheKey = 'cooperation_item_' . $id;
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }

    try {
        $stmt = $conn->prepare('SELECT * FROM cooperation_items WHERE id = ? LIMIT 1');
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        $data = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if ($data) {
            $cache->set($cacheKey, $data);
        }
        return $data ?: null;
    } catch (Throwable $e) {
        error_log('getCooperationItemById error: ' . $e->getMessage());
        return null;
    }
}

function addCooperationItem(mysqli $conn, array $data): bool {
    ensureCooperationSchema($conn);
    $stmt = $conn->prepare(
        'INSERT INTO cooperation_items (item_type, card_slot, badge_num, title, subtitle, bullets_text, icon_key, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param(
        'sssssssii',
        $data['item_type'],
        $data['card_slot'],
        $data['badge_num'],
        $data['title'],
        $data['subtitle'],
        $data['bullets_text'],
        $data['icon_key'],
        $data['sort_order'],
        $data['is_active']
    );
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        clearCooperationCache();
    }
    return $ok;
}

function updateCooperationItem(mysqli $conn, int $id, array $data): bool {
    ensureCooperationSchema($conn);
    $stmt = $conn->prepare(
        'UPDATE cooperation_items
         SET item_type = ?, card_slot = ?, badge_num = ?, title = ?, subtitle = ?, bullets_text = ?, icon_key = ?, sort_order = ?, is_active = ?
         WHERE id = ?'
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param(
        'sssssssiii',
        $data['item_type'],
        $data['card_slot'],
        $data['badge_num'],
        $data['title'],
        $data['subtitle'],
        $data['bullets_text'],
        $data['icon_key'],
        $data['sort_order'],
        $data['is_active'],
        $id
    );
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        clearCooperationCache();
    }
    return $ok;
}

function deleteCooperationItem(mysqli $conn, int $id): bool {
    ensureCooperationSchema($conn);
    $stmt = $conn->prepare('DELETE FROM cooperation_items WHERE id = ?');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();

    if ($ok) {
        clearCooperationCache();
    }
    return $ok;
}

function seedDefaultTurnkeySolutions(mysqli $conn): int {
    require_once BASE_PATH . '/includes/sections-data.php';
    if (!function_exists('getDefaultTurnkeySolutions')) {
        return 0;
    }

    $inserted = 0;
    $ins = $conn->prepare(
        'INSERT INTO turnkey_solutions (badge_code, title, icon_key, equipment_note, install_note, service_note, price_label, price_note, is_featured, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    if ($ins) {
        foreach (getDefaultTurnkeySolutions() as $r) {
            $badge = (string)($r['badge_code'] ?? '');
            $title = (string)($r['title'] ?? '');
            $icon = (string)($r['icon_key'] ?? 'gov');
            $eq = (string)($r['equipment_note'] ?? '');
            $inst = (string)($r['install_note'] ?? '');
            $srv = (string)($r['service_note'] ?? '');
            $price = (string)($r['price_label'] ?? '');
            $pNote = (string)($r['price_note'] ?? '');
            $feat = (int)($r['is_featured'] ?? 0);
            $sort = (int)($r['sort_order'] ?? 10);
            $act = (int)($r['is_active'] ?? 1);
            $ins->bind_param('ssssssssiii', $badge, $title, $icon, $eq, $inst, $srv, $price, $pNote, $feat, $sort, $act);
            if ($ins->execute()) {
                $inserted++;
            }
        }
        $ins->close();
    }

    if ($inserted > 0) {
        updateOrInsertSetting($conn, 'solutions_v3_seeded', '1');
        clearSolutionsCache();
    }

    return $inserted;
}

if (!function_exists('upsertContentBlock')) {
    function upsertContentBlock(mysqli $conn, string $blockKey, string $title, string $content): bool {
        global $cache;
        $sel = $conn->prepare('SELECT id FROM content_blocks WHERE block_key = ? LIMIT 1');
        if (!$sel) {
            return false;
        }
        $sel->bind_param('s', $blockKey);
        $sel->execute();
        $res = $sel->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $sel->close();

        if ($row && isset($row['id'])) {
            $id = (int)$row['id'];
            $upd = $conn->prepare('UPDATE content_blocks SET content = ?, updated_at = NOW() WHERE id = ?');
            if (!$upd) {
                return false;
            }
            $upd->bind_param('si', $content, $id);
            $ok = $upd->execute();
            $upd->close();
        } else {
            $ins = $conn->prepare('INSERT INTO content_blocks (block_key, title, content) VALUES (?, ?, ?)');
            if (!$ins) {
                return false;
            }
            $ins->bind_param('sss', $blockKey, $title, $content);
            $ok = $ins->execute();
            $ins->close();
        }

        if ($ok && ($cache instanceof Cache)) {
            $cache->delete('content_blocks_map');
            $cache->deleteByPrefix('content_block_');
            $cache->deleteByPrefix('admin_content_blocks_');
        }
        return $ok;
    }
}

/**
 * Ленивая инициализация схемы v3 ТОЛЬКО при работе в админ-панели (никогда не вызывается на публичных GET-запросах)
 * Каждый DDL/seed-блок изолирован в собственном try/catch, чтобы strict SQL mode в старых таблицах не прерывал заполнение новых.
 */
function ensureSectionsV3Schema(mysqli $conn): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    require_once BASE_PATH . '/includes/sections-data.php';

    $ddlStatements = [
        "CREATE TABLE IF NOT EXISTS glossary_terms (
            id INT AUTO_INCREMENT PRIMARY KEY,
            term VARCHAR(180) NOT NULL,
            definition TEXT NOT NULL,
            icon_key VARCHAR(40) NOT NULL DEFAULT 'book',
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_terms_active_sort (is_active, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS turnkey_solutions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            badge_code VARCHAR(8) NOT NULL DEFAULT '',
            title VARCHAR(180) NOT NULL,
            icon_key VARCHAR(40) NOT NULL DEFAULT 'gov',
            equipment_note VARCHAR(255) NOT NULL DEFAULT '',
            install_note VARCHAR(255) NOT NULL DEFAULT '',
            service_note VARCHAR(255) NOT NULL DEFAULT '',
            price_label VARCHAR(120) NOT NULL DEFAULT '',
            price_note VARCHAR(255) NOT NULL DEFAULT '',
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_solutions_active_sort (is_active, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS setup_guides (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            subtitle VARCHAR(500) NOT NULL DEFAULT '',
            icon_key VARCHAR(40) NOT NULL DEFAULT 'user',
            video_caption VARCHAR(255) NOT NULL DEFAULT '',
            video_duration VARCHAR(32) NOT NULL DEFAULT '2:00',
            video_url VARCHAR(500) NOT NULL DEFAULT '',
            steps_text TEXT NULL,
            pdf_url VARCHAR(500) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_guides_active_sort (is_active, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($ddlStatements as $ddlSql) {
        try {
            $conn->query($ddlSql);
        } catch (Throwable $e) {
            error_log('ensureSectionsV3Schema create table error: ' . $e->getMessage());
        }
    }

    $cols = [
        ['articles', 'topic', "VARCHAR(100) NOT NULL DEFAULT '' AFTER `author`"],
        ['products', 'resource_type', "VARCHAR(60) NOT NULL DEFAULT '' AFTER `specifications`"],
        ['products', 'segments', "VARCHAR(200) NOT NULL DEFAULT '' AFTER `resource_type`"],
    ];
    foreach ($cols as [$tbl, $col, $def]) {
        try {
            $chk = $conn->query("SHOW COLUMNS FROM `{$tbl}` LIKE '{$col}'");
            $has = ($chk && $chk->num_rows > 0);
            if ($chk) {
                $chk->free();
            }
            if (!$has) {
                $conn->query("ALTER TABLE `{$tbl}` ADD COLUMN `{$col}` {$def}");
            }
        } catch (Throwable $e) {
            error_log("ensureSectionsV3Schema alter {$tbl}.{$col} error: " . $e->getMessage());
        }
    }

    // Независимое первичное заполнение каждой таблицы v3 (если таблица пуста и ещё не помечена собственным маркером)
    try {
        if ((string)getSetting($conn, 'terms_v3_seeded', '') !== '1') {
            $cntT = $conn->query('SELECT COUNT(*) AS c FROM glossary_terms');
            $nT = (int)(($cntT ? $cntT->fetch_assoc() : null)['c'] ?? 0);
            if ($cntT) {
                $cntT->free();
            }
            if ($nT === 0 && function_exists('getDefaultGlossaryTerms')) {
                $ins = $conn->prepare('INSERT INTO glossary_terms (term, definition, icon_key, sort_order, is_active) VALUES (?, ?, ?, ?, ?)');
                if ($ins) {
                    foreach (getDefaultGlossaryTerms() as $r) {
                        $ins->bind_param('sssii', $r['term'], $r['definition'], $r['icon_key'], $r['sort_order'], $r['is_active']);
                        $ins->execute();
                    }
                    $ins->close();
                }
            }
            updateOrInsertSetting($conn, 'terms_v3_seeded', '1');
            clearGlossaryCache();
        }
    } catch (Throwable $e) {
        error_log('ensureSectionsV3Schema seed terms error: ' . $e->getMessage());
    }

    try {
        if ((string)getSetting($conn, 'solutions_v3_seeded', '') !== '1') {
            $cntS = $conn->query('SELECT COUNT(*) AS c FROM turnkey_solutions');
            $nS = (int)(($cntS ? $cntS->fetch_assoc() : null)['c'] ?? 0);
            if ($cntS) {
                $cntS->free();
            }
            if ($nS === 0) {
                seedDefaultTurnkeySolutions($conn);
            } else {
                updateOrInsertSetting($conn, 'solutions_v3_seeded', '1');
                clearSolutionsCache();
            }
        }
    } catch (Throwable $e) {
        error_log('ensureSectionsV3Schema seed solutions error: ' . $e->getMessage());
    }

    try {
        if ((string)getSetting($conn, 'guides_v3_seeded', '') !== '1') {
            $cntG = $conn->query('SELECT COUNT(*) AS c FROM setup_guides');
            $nG = (int)(($cntG ? $cntG->fetch_assoc() : null)['c'] ?? 0);
            if ($cntG) {
                $cntG->free();
            }
            if ($nG === 0 && function_exists('getDefaultSetupGuides')) {
                $ins = $conn->prepare('INSERT INTO setup_guides (title, subtitle, icon_key, video_caption, video_duration, video_url, steps_text, pdf_url, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                if ($ins) {
                    foreach (getDefaultSetupGuides() as $r) {
                        $ins->bind_param('ssssssssii', $r['title'], $r['subtitle'], $r['icon_key'], $r['video_caption'], $r['video_duration'], $r['video_url'], $r['steps_text'], $r['pdf_url'], $r['sort_order'], $r['is_active']);
                        $ins->execute();
                    }
                    $ins->close();
                }
            }
            updateOrInsertSetting($conn, 'guides_v3_seeded', '1');
            clearGuidesCache();
        }
    } catch (Throwable $e) {
        error_log('ensureSectionsV3Schema seed guides error: ' . $e->getMessage());
    }
}

// ==================== СПРАВОЧНИК ТЕРМИНОВ (ADMIN CRUD) ====================
function clearGlossaryCache(): void {
    global $cache;
    if ($cache instanceof Cache) {
        $cache->deleteByPrefix('terms_');
        $cache->deleteByPrefix('sitemap_xml_');
    }
}

function getGlossaryAdminList(mysqli $conn): array {
    global $cache;
    ensureSectionsV3Schema($conn);
    $cacheKey = 'terms_admin_all';
    $cached = $cache->get($cacheKey);
    if (is_array($cached) && !empty($cached)) {
        return $cached;
    }
    $res = $conn->query('SELECT * FROM glossary_terms ORDER BY sort_order ASC, id ASC');
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    if ($res) $res->free();
    if (!empty($rows)) {
        $cache->set($cacheKey, $rows);
    }
    return $rows;
}

function getGlossaryTermById(mysqli $conn, int $id): ?array {
    global $cache;
    ensureSectionsV3Schema($conn);
    $cacheKey = 'terms_item_' . $id;
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }
    $stmt = $conn->prepare('SELECT * FROM glossary_terms WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if ($row) {
        $cache->set($cacheKey, $row);
    }
    return $row ?: null;
}

function addGlossaryTerm(mysqli $conn, array $data): bool {
    ensureSectionsV3Schema($conn);
    $stmt = $conn->prepare('INSERT INTO glossary_terms (term, definition, icon_key, sort_order, is_active) VALUES (?, ?, ?, ?, ?)');
    $stmt->bind_param('sssii', $data['term'], $data['definition'], $data['icon_key'], $data['sort_order'], $data['is_active']);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        clearGlossaryCache();
    }
    return $ok;
}

function updateGlossaryTerm(mysqli $conn, int $id, array $data): bool {
    ensureSectionsV3Schema($conn);
    $stmt = $conn->prepare('UPDATE glossary_terms SET term = ?, definition = ?, icon_key = ?, sort_order = ?, is_active = ? WHERE id = ?');
    $stmt->bind_param('sssiii', $data['term'], $data['definition'], $data['icon_key'], $data['sort_order'], $data['is_active'], $id);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        clearGlossaryCache();
    }
    return $ok;
}

function deleteGlossaryTerm(mysqli $conn, int $id): bool {
    ensureSectionsV3Schema($conn);
    $stmt = $conn->prepare('DELETE FROM glossary_terms WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        clearGlossaryCache();
    }
    return $ok;
}

// ==================== ГОТОВЫЕ РЕШЕНИЯ ПОД КЛЮЧ (ADMIN CRUD) ====================
function clearSolutionsCache(): void {
    global $cache;
    if ($cache instanceof Cache) {
        $cache->deleteByPrefix('solutions_');
        $cache->deleteByPrefix('sitemap_xml_');
    }
}

function getSolutionsAdminList(mysqli $conn): array {
    global $cache;
    ensureSectionsV3Schema($conn);
    $cacheKey = 'solutions_admin_all';
    $cached = $cache->get($cacheKey);
    if (is_array($cached) && !empty($cached)) {
        return $cached;
    }
    $res = $conn->query('SELECT * FROM turnkey_solutions ORDER BY sort_order ASC, id ASC');
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    if ($res) $res->free();
    if (!empty($rows)) {
        $cache->set($cacheKey, $rows);
    }
    return $rows;
}

function getSolutionById(mysqli $conn, int $id): ?array {
    global $cache;
    ensureSectionsV3Schema($conn);
    $cacheKey = 'solutions_item_' . $id;
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }
    $stmt = $conn->prepare('SELECT * FROM turnkey_solutions WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if ($row) {
        $cache->set($cacheKey, $row);
    }
    return $row ?: null;
}

function addSolution(mysqli $conn, array $data): bool {
    ensureSectionsV3Schema($conn);
    if (!empty($data['is_featured'])) {
        $conn->query('UPDATE turnkey_solutions SET is_featured = 0');
    }
    $stmt = $conn->prepare(
        'INSERT INTO turnkey_solutions (badge_code, title, icon_key, equipment_note, install_note, service_note, price_label, price_note, is_featured, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssssssssiii',
        $data['badge_code'],
        $data['title'],
        $data['icon_key'],
        $data['equipment_note'],
        $data['install_note'],
        $data['service_note'],
        $data['price_label'],
        $data['price_note'],
        $data['is_featured'],
        $data['sort_order'],
        $data['is_active']
    );
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        clearSolutionsCache();
    }
    return $ok;
}

function updateSolution(mysqli $conn, int $id, array $data): bool {
    ensureSectionsV3Schema($conn);
    if (!empty($data['is_featured'])) {
        $stmtReset = $conn->prepare('UPDATE turnkey_solutions SET is_featured = 0 WHERE id != ?');
        $stmtReset->bind_param('i', $id);
        $stmtReset->execute();
        $stmtReset->close();
    }
    $stmt = $conn->prepare(
        'UPDATE turnkey_solutions
         SET badge_code = ?, title = ?, icon_key = ?, equipment_note = ?, install_note = ?, service_note = ?, price_label = ?, price_note = ?, is_featured = ?, sort_order = ?, is_active = ?
         WHERE id = ?'
    );
    $stmt->bind_param(
        'ssssssssiiii',
        $data['badge_code'],
        $data['title'],
        $data['icon_key'],
        $data['equipment_note'],
        $data['install_note'],
        $data['service_note'],
        $data['price_label'],
        $data['price_note'],
        $data['is_featured'],
        $data['sort_order'],
        $data['is_active'],
        $id
    );
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        clearSolutionsCache();
    }
    return $ok;
}

function deleteSolution(mysqli $conn, int $id): bool {
    ensureSectionsV3Schema($conn);
    $stmt = $conn->prepare('DELETE FROM turnkey_solutions WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        clearSolutionsCache();
    }
    return $ok;
}

// ==================== РУКОВОДСТВА И ИНСТРУКЦИИ (ADMIN CRUD) ====================
function clearGuidesCache(): void {
    global $cache;
    if ($cache instanceof Cache) {
        $cache->deleteByPrefix('guides_');
        $cache->deleteByPrefix('sitemap_xml_');
    }
}

function getGuidesAdminList(mysqli $conn): array {
    global $cache;
    ensureSectionsV3Schema($conn);
    $cacheKey = 'guides_admin_all';
    $cached = $cache->get($cacheKey);
    if (is_array($cached) && !empty($cached)) {
        return $cached;
    }
    $res = $conn->query('SELECT * FROM setup_guides ORDER BY sort_order ASC, id ASC');
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    if ($res) $res->free();
    if (!empty($rows)) {
        $cache->set($cacheKey, $rows);
    }
    return $rows;
}

function getGuideById(mysqli $conn, int $id): ?array {
    global $cache;
    ensureSectionsV3Schema($conn);
    $cacheKey = 'guides_item_' . $id;
    $cached = $cache->get($cacheKey);
    if (is_array($cached)) {
        return $cached;
    }
    $stmt = $conn->prepare('SELECT * FROM setup_guides WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if ($row) {
        $cache->set($cacheKey, $row);
    }
    return $row ?: null;
}

function addGuide(mysqli $conn, array $data): bool {
    ensureSectionsV3Schema($conn);
    $stmt = $conn->prepare(
        'INSERT INTO setup_guides (title, subtitle, icon_key, video_caption, video_duration, video_url, steps_text, pdf_url, sort_order, is_active)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->bind_param(
        'ssssssssii',
        $data['title'],
        $data['subtitle'],
        $data['icon_key'],
        $data['video_caption'],
        $data['video_duration'],
        $data['video_url'],
        $data['steps_text'],
        $data['pdf_url'],
        $data['sort_order'],
        $data['is_active']
    );
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        clearGuidesCache();
    }
    return $ok;
}

function updateGuide(mysqli $conn, int $id, array $data): bool {
    ensureSectionsV3Schema($conn);
    $oldPdf = '';
    $oldVideo = '';
    $existing = getGuideById($conn, $id);
    if ($existing) {
        $oldPdf = (string)($existing['pdf_url'] ?? '');
        $oldVideo = (string)($existing['video_url'] ?? '');
    }

    $stmt = $conn->prepare(
        'UPDATE setup_guides
         SET title = ?, subtitle = ?, icon_key = ?, video_caption = ?, video_duration = ?, video_url = ?, steps_text = ?, pdf_url = ?, sort_order = ?, is_active = ?
         WHERE id = ?'
    );
    $stmt->bind_param(
        'ssssssssiii',
        $data['title'],
        $data['subtitle'],
        $data['icon_key'],
        $data['video_caption'],
        $data['video_duration'],
        $data['video_url'],
        $data['steps_text'],
        $data['pdf_url'],
        $data['sort_order'],
        $data['is_active'],
        $id
    );
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        if ($oldPdf !== '' && $oldPdf !== $data['pdf_url']) {
            deleteImageFromServer($oldPdf);
        }
        if ($oldVideo !== '' && $oldVideo !== $data['video_url'] && str_starts_with(ltrim($oldVideo, '/'), 'assets/videos/uploads/')) {
            deleteImageFromServer($oldVideo);
        }
        clearGuidesCache();
    }
    return $ok;
}

function deleteGuide(mysqli $conn, int $id): bool {
    ensureSectionsV3Schema($conn);
    $existing = getGuideById($conn, $id);
    $stmt = $conn->prepare('DELETE FROM setup_guides WHERE id = ?');
    $stmt->bind_param('i', $id);
    $ok = $stmt->execute();
    $stmt->close();
    if ($ok) {
        if ($existing && !empty($existing['pdf_url'])) {
            deleteImageFromServer((string)$existing['pdf_url']);
        }
        if ($existing && !empty($existing['video_url']) && str_starts_with(ltrim((string)$existing['video_url'], '/'), 'assets/videos/uploads/')) {
            deleteImageFromServer((string)$existing['video_url']);
        }
        clearGuidesCache();
    }
    return $ok;
}

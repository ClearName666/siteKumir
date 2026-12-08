<?php

class Cache {
    private string $cacheDir;
    /** @var array<string, mixed> Внутризапросный L1-кэш в памяти */
    private array $memoryCache = [];

    public function __construct(?string $cacheDir = null) {
        $this->cacheDir = rtrim($cacheDir ?? (__DIR__ . '/cache'), '/\\') . DIRECTORY_SEPARATOR;

        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }

    private function sanitizeKey(string $key): string {
        return preg_replace('/[^a-zA-Z0-9_-]/', '_', $key) ?? 'default';
    }

    private function getFilePath(string $key): string {
        return $this->cacheDir . $this->sanitizeKey($key) . '.cache';
    }

    public function get(string $key, int $ttlSeconds = 0): mixed {
        $safeKey = $this->sanitizeKey($key);

        if ($ttlSeconds <= 0 && array_key_exists($safeKey, $this->memoryCache)) {
            return $this->memoryCache[$safeKey];
        }

        $file = $this->cacheDir . $safeKey . '.cache';
        if (!is_file($file)) {
            return null;
        }

        if ($ttlSeconds > 0) {
            $mtime = @filemtime($file);
            if ($mtime !== false && (time() - $mtime) > $ttlSeconds) {
                @unlink($file);
                unset($this->memoryCache[$safeKey]);
                return null;
            }
        }

        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return null;
        }

        // Современный безопасный формат JSON (без риска PHP Object Injection)
        if (str_starts_with($raw, '{"__v":1,')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && array_key_exists('data', $decoded)) {
                $this->memoryCache[$safeKey] = $decoded['data'];
                return $decoded['data'];
            }
        }

        // Безопасная обратная совместимость со старыми файлами кэша (запрет инстанцирования классов)
        $legacy = @unserialize($raw, ['allowed_classes' => false]);
        if ($legacy !== false || $raw === 'b:0;') {
            $this->memoryCache[$safeKey] = $legacy;
            // Прозрачная миграция в JSON-формат
            $this->set($safeKey, $legacy);
            return $legacy;
        }

        return null;
    }

    public function set(string $key, mixed $data): bool {
        $safeKey = $this->sanitizeKey($key);
        $this->memoryCache[$safeKey] = $data;

        if (!is_dir($this->cacheDir) && !@mkdir($this->cacheDir, 0755, true)) {
            return false;
        }

        $file = $this->cacheDir . $safeKey . '.cache';
        $payload = json_encode(
            ['__v' => 1, 'data' => $data],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );

        if ($payload === false) {
            return false;
        }

        return @file_put_contents($file, $payload, LOCK_EX) !== false;
    }

    public function delete(string $key): void {
        $safeKey = $this->sanitizeKey($key);
        unset($this->memoryCache[$safeKey]);

        $file = $this->cacheDir . $safeKey . '.cache';
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public function deleteByPrefix(string $prefix): void {
        $safePrefix = $this->sanitizeKey($prefix);

        foreach (array_keys($this->memoryCache) as $memKey) {
            if (str_starts_with($memKey, $safePrefix)) {
                unset($this->memoryCache[$memKey]);
            }
        }

        $files = glob($this->cacheDir . $safePrefix . '*.cache');
        if (is_array($files)) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }

    public function clearAll(bool $includeProtected = false): array {
        $this->memoryCache = [];

        $result = [
            'success'         => true,
            'deleted_files'   => 0,
            'errors'          => 0,
            'protected_files' => 0,
            'message'         => '',
        ];

        if (!is_dir($this->cacheDir)) {
            $result['message'] = 'Директория кэша не существует';
            return $result;
        }

        $protectedNames = ['.gitkeep', '.htaccess', 'index.html'];
        $files = array_merge(
            glob($this->cacheDir . '*') ?: [],
            glob($this->cacheDir . '.*') ?: []
        );

        $seen = [];
        foreach ($files as $file) {
            $real = realpath($file) ?: $file;
            if (isset($seen[$real]) || is_dir($file)) {
                continue;
            }
            $seen[$real] = true;

            $filename = basename($file);
            if ($filename === '.' || $filename === '..') {
                continue;
            }

            if (!$includeProtected && in_array($filename, $protectedNames, true)) {
                $result['protected_files']++;
                continue;
            }

            // Не удаляем активные файлы rate-limit при обычной очистке кэша контента
            if (!$includeProtected && str_starts_with($filename, 'ratelimit_')) {
                $result['protected_files']++;
                continue;
            }

            if (@unlink($file)) {
                $result['deleted_files']++;
            } else {
                $result['errors']++;
                error_log("Не удалось удалить файл кэша: $file");
            }
        }

        $messages = [];
        if ($result['deleted_files'] > 0) {
            $messages[] = "Удалено файлов: {$result['deleted_files']}";
        }
        if ($result['protected_files'] > 0) {
            $messages[] = "Защищено файлов: {$result['protected_files']}";
        }
        if ($result['errors'] > 0) {
            $messages[] = "Ошибок: {$result['errors']}";
        }

        $result['message'] = implode(', ', $messages) ?: 'Нет файлов для удаления';
        return $result;
    }

    public function getStats(): int {
        if (!is_dir($this->cacheDir)) {
            return 0;
        }
        $files = glob($this->cacheDir . '*.cache');
        if (!is_array($files)) {
            return 0;
        }
        $count = 0;
        foreach ($files as $file) {
            if (is_file($file) && !str_starts_with(basename($file), 'ratelimit_')) {
                $count++;
            }
        }
        return $count;
    }

    public function pruneExpiredByPrefix(string $prefix, int $maxAgeSeconds = 3600): void {
        if (!is_dir($this->cacheDir)) {
            return;
        }
        $safePrefix = $this->sanitizeKey($prefix);
        $files = glob($this->cacheDir . $safePrefix . '*.cache');
        if (!is_array($files)) {
            return;
        }
        $now = time();
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $mtime = @filemtime($file);
            if ($mtime !== false && ($now - $mtime) > $maxAgeSeconds) {
                @unlink($file);
            }
        }
    }
}

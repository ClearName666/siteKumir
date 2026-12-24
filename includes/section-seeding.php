<?php
require_once __DIR__ . '/sections-data.php';

const SECTION_DEFAULTS = [
    'terms' => ['glossary_terms', 'getDefaultGlossaryTerms'],
    'solutions' => ['turnkey_solutions', 'getDefaultTurnkeySolutions'],
    'guides' => ['setup_guides', 'getDefaultSetupGuides'],
];

/**
 * Вызывать внутри транзакции. Блокировка метки сериализует миграцию и ручное восстановление.
 * Удалённые редактором записи восстанавливаются только по явному запросу.
 */
function seedEmptySection(mysqli $conn, string $section, bool $restore = false): int {
    [$table, $defaults] = SECTION_DEFAULTS[$section];
    $key = $section . '_v3_seeded';
    $conn->execute_query(
        "INSERT INTO settings (setting_key, setting_value) VALUES (?, '0') ON DUPLICATE KEY UPDATE setting_key = setting_key",
        [$key]
    );
    $marker = $conn->execute_query('SELECT setting_value FROM settings WHERE setting_key = ? FOR UPDATE', [$key]);
    if (!$restore && $marker->fetch_column() === '1') {
        return 0;
    }

    $added = 0;
    if (!$conn->query("SELECT id FROM {$table} LIMIT 1 FOR UPDATE")->num_rows) {
        $rows = $defaults();
        // Имена столбцов берутся только из встроенных наборов данных. ID назначает MySQL.
        $columns = array_values(array_diff(array_keys($rows[0]), ['id']));
        $fields = implode(', ', $columns);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $insert = $conn->prepare("INSERT INTO {$table} ({$fields}) VALUES ({$placeholders})");
        foreach ($rows as $row) {
            $insert->execute(array_map(static fn($column) => $row[$column], $columns));
            $added++;
        }
        $insert->close();
    }
    $conn->execute_query("UPDATE settings SET setting_value = '1' WHERE setting_key = ?", [$key]);
    return $added;
}

function initializeSections(mysqli $conn, ?string $restore = null): int {
    global $cache;
    $driver = new mysqli_driver();
    $previousMode = $driver->report_mode;
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $added = 0;
    try {
        $sections = $restore === null ? array_keys(SECTION_DEFAULTS) : [$restore];
        // После импорта базы файловый кэш настроек может относиться к прежней базе.
        $markers = $conn->query("SELECT setting_key FROM settings WHERE setting_value = '1'
                                AND setting_key IN ('terms_v3_seeded', 'solutions_v3_seeded', 'guides_v3_seeded')")->fetch_all(MYSQLI_NUM);
        $ready = array_column($markers, 0);
        foreach ($sections as $section) {
            if ($restore === null && in_array($section . '_v3_seeded', $ready, true)) {
                continue;
            }
            $conn->begin_transaction();
            try {
                $added += seedEmptySection($conn, $section, $restore !== null);
                $conn->commit();
            } catch (Throwable $e) {
                $conn->rollback();
                throw $e;
            }
            clearSettingsCache();
            $cache->deleteByPrefix($section . '_');
            $cache->deleteByPrefix('sitemap_xml_');
        }
    } finally {
        mysqli_report($previousMode);
    }
    return $added;
}

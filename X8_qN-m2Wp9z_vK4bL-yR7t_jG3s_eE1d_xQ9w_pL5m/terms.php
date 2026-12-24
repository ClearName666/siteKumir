<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);
ensureSectionsV3Schema($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

$allowedIcons = [
    'book'     => 'Книга (API / Справочник)',
    'network'  => 'Сетевая топология (Базовая станция)',
    'sensor'   => 'Радиоволна (Датчик / Телеметрия)',
    'cloud'    => 'Облако (Интеграция / Платформа)',
    'shield'   => 'Щит (Кибербезопасность)',
    'chart'    => 'График (Аналитика данных)',
    'cpu'      => 'Процессор (Контроллер / Аппаратура)',
    'database' => 'База данных (Хранилище)',
];

handleSectionRestore($conn, 'terms');

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    redirectWithNotification('terms.php', 'Размер загружаемого файла превышает лимит сервера PHP (' . ini_get('post_max_size') . '). Перезапустите start-local.bat.', 'error');
}

// Сохранение общего PDF-файла справочника терминов
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_terms_pdf'])) {
    requireValidCsrf('terms.php');

    $currentPdf = sanitizeAssetPath((string)getSetting($conn, 'terms_pdf_url', ''));
    if (!empty($_POST['remove_terms_pdf'])) {
        if ($currentPdf !== '') {
            deleteImageFromServer($currentPdf);
        }
        updateOrInsertSetting($conn, 'terms_pdf_url', '');
        clearSettingsCache();
        logAdminAction($conn, 'terms_pdf_remove', 'Удалён PDF-файл справочника терминов (активирована печатная PDF-версия)');
        redirectWithNotification('terms.php', 'PDF-файл удалён — кнопка на сайте использует автогенерируемую печатную версию', 'success');
    }

    if (isset($_FILES['terms_pdf_file']) && $_FILES['terms_pdf_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $up = uploadPdfDocument($_FILES['terms_pdf_file']);
        if (!$up['success']) {
            redirectWithNotification('terms.php', 'Ошибка загрузки PDF: ' . $up['error'], 'error');
        }
        if ($currentPdf !== '' && $currentPdf !== $up['path']) {
            deleteImageFromServer($currentPdf);
        }
        updateOrInsertSetting($conn, 'terms_pdf_url', $up['path']);
        clearSettingsCache();
        logAdminAction($conn, 'terms_pdf_upload', 'Обновлён PDF-файл справочника терминов');
        redirectWithNotification('terms.php', 'PDF-файл справочника успешно загружен', 'success');
    }

    redirectWithNotification('terms.php', 'Выберите PDF-файл для загрузки', 'info');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('terms.php');

    $term = safeSubstr(cleanInput($_POST['term'] ?? ''), 0, 180);
    $definition = safeSubstr(cleanText($_POST['definition'] ?? ''), 0, 6000);
    $iconKey = (string)($_POST['icon_key'] ?? 'book');
    if (!array_key_exists($iconKey, $allowedIcons)) {
        $iconKey = 'book';
    }

    if ($term === '' || $definition === '') {
        redirectWithNotification("terms.php?action={$action}&id={$id}", 'Заполните название термина и определение', 'error');
    }

    $data = [
        'term'       => $term,
        'definition' => $definition,
        'icon_key'   => $iconKey,
        'sort_order' => (int)($_POST['sort_order'] ?? 10),
        'is_active'  => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($action === 'add') {
        if (addGlossaryTerm($conn, $data)) {
            logAdminAction($conn, 'term_add', "Добавлен термин: {$term}");
            redirectWithNotification('terms.php', 'Термин успешно добавлен', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateGlossaryTerm($conn, $id, $data)) {
            logAdminAction($conn, 'term_edit', "Обновлён термин: {$term}");
            redirectWithNotification('terms.php', 'Термин успешно обновлён', 'success');
        }
    }

    redirectWithNotification('terms.php', 'Ошибка при сохранении термина', 'error');
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('terms.php');
    $existing = getGlossaryTermById($conn, $id);
    if ($existing && deleteGlossaryTerm($conn, $id)) {
        logAdminAction($conn, 'term_delete', 'Удалён термин: ' . ($existing['term'] ?? $id));
        redirectWithNotification('terms.php', 'Термин удалён', 'success');
    }
}

$termsList = ($action === 'list') ? getGlossaryAdminList($conn) : [];
$termsPdfPath = sanitizeAssetPath((string)getSetting($conn, 'terms_pdf_url', ''));

$currentItem = null;
if ($action === 'edit' && $id > 0) {
    $currentItem = getGlossaryTermById($conn, $id);
    if (!$currentItem) {
        redirectWithNotification('terms.php', 'Термин не найден', 'error');
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar" style="display: none;"><i class="fas fa-bars"></i></button>
            <h1 class="header-title">
                <?= $action === 'add' ? 'Добавить термин' : ($action === 'edit' ? 'Редактировать термин' : 'Справочник терминов') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions" style="display:flex;flex-wrap:wrap;gap:10px;">
                <a href="terms.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить термин
                </a>
                <a href="content.php" class="btn btn-secondary">
                    <i class="fas fa-heading"></i> Заголовки секции
                </a>
                <a href="../terms.php" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">
                    <i class="fas fa-print"></i> Печатная версия справочника
                </a>
            </div>
        </div>

        <div class="card" style="margin-bottom: 22px;">
            <div class="card-header">
                <h3>PDF-файл для кнопки «Скачать справочник PDF»</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data" style="display:flex;flex-wrap:wrap;align-items:flex-start;gap:14px;">
                    <?= csrfField() ?>
                    <input type="hidden" name="save_terms_pdf" value="1">
                    <div style="flex:1;min-width:280px;max-width:540px;">
                        <label class="admin-file-picker" for="terms_pdf_file">
                            <input type="file" id="terms_pdf_file" name="terms_pdf_file" accept="application/pdf,.pdf" class="admin-file-picker__input">
                            <span class="admin-file-picker__btn">
                                <i class="fas fa-file-pdf"></i> Выбрать PDF
                            </span>
                            <span class="admin-file-picker__info">
                                <span class="admin-file-picker__name" data-placeholder="Файл не выбран">Файл не выбран</span>
                                <span class="admin-file-picker__sub">Перетащите PDF сюда или нажмите для выбора (до 15 МБ)</span>
                            </span>
                        </label>
                        <small class="text-muted" style="display:block;margin-top:6px;">Если PDF не загружен, кнопка на сайте автоматически открывает чистую печатную PDF-версию всех активных терминов.</small>
                    </div>
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding-top:6px;">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Загрузить PDF</button>
                        <?php if ($termsPdfPath !== ''): ?>
                            <a href="../<?= e($termsPdfPath) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">
                                <i class="fas fa-file-pdf"></i> Открыть текущий PDF
                            </a>
                            <button type="submit" name="remove_terms_pdf" value="1" class="btn btn-danger" onclick="return confirm('Удалить загруженный PDF и использовать автогенерируемую версию?');">
                                <i class="fas fa-trash"></i> Сбросить PDF
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Термины и определения (секция на главной странице)</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>Сорт.</th>
                                <th>Буква</th>
                                <th>Термин</th>
                                <th>Иконка</th>
                                <th>Определение</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($termsList)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">Термины пока не добавлены
                                    <form method="post" action="terms.php">
                                        <?= csrfField() ?>
                                        <button type="submit" class="btn btn-primary" name="seed_default_terms" value="1">
                                            Загрузить базовые термины
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($termsList as $row): ?>
                                <tr>
                                    <td data-label="Сорт."><?= (int)$row['sort_order'] ?></td>
                                    <td data-label="Буква">
                                        <span class="badge badge-primary" style="min-width:28px;text-align:center;">
                                            <?= e(resolveGlossaryLetter((string)$row['term'])) ?>
                                        </span>
                                    </td>
                                    <td data-label="Термин"><strong><?= e($row['term']) ?></strong></td>
                                    <td data-label="Иконка"><?= e($allowedIcons[$row['icon_key'] ?? 'book'] ?? $row['icon_key']) ?></td>
                                    <td data-label="Определение"><?= e(truncatePlainText((string)$row['definition'], 110)) ?></td>
                                    <td data-label="Статус">
                                        <span class="status-badge <?= !empty($row['is_active']) ? 'active' : 'inactive' ?>">
                                            <?= !empty($row['is_active']) ? 'Активен' : 'Скрыт' ?>
                                        </span>
                                    </td>
                                    <td data-label="Действия">
                                        <div class="action-buttons">
                                            <a href="terms.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?= renderAdminActionForm('terms.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Новый термин справочника' : 'Редактирование термина: ' . e($currentItem['term'] ?? '') ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrfField() ?>
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="term">Термин / Понятие *</label>
                            <input type="text" id="term" name="term" class="form-control" required maxlength="180"
                                   value="<?= e($currentItem['term'] ?? '') ?>" placeholder="Например: API, Базовая станция, Датчик">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="icon_key">Иконка карточки</label>
                            <select id="icon_key" name="icon_key" class="form-control">
                                <?php foreach ($allowedIcons as $ik => $il): ?>
                                <option value="<?= e($ik) ?>" <?= (($currentItem['icon_key'] ?? 'book') === $ik) ? 'selected' : '' ?>>
                                    <?= e($il) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="definition">Полное определение *</label>
                        <textarea id="definition" name="definition" rows="5" class="form-control" required maxlength="6000"
                                  placeholder="Подробное описание термина (в свёрнутом виде показываются первые 2 строки, при раскрытии — полный текст)"><?= e($currentItem['definition'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?= (int)($currentItem['sort_order'] ?? 10) ?>">
                        </div>
                        <div class="form-group col-md-4" style="display:flex;align-items:center;padding-top:28px;">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_active" value="1" <?= (!isset($currentItem['is_active']) || !empty($currentItem['is_active'])) ? 'checked' : '' ?>>
                                <span>Отображать в справочнике</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                        <a href="terms.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '35') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);
ensureSectionsV3Schema($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

$allowedIcons = [
    'user'   => 'Пользователь (Личный кабинет)',
    'gear'   => 'Шестерёнка (Настройка контроллера)',
    'sensor' => 'Датчик и радиоканал (Подключение приборов)',
    'doc'    => 'Документ (Устранение неисправностей / Регламент)',
    'wrench' => 'Инструмент (Монтаж и обслуживание)',
    'shield' => 'Щит (Безопасность и диагностика)',
];

handleSectionRestore($conn, 'guides');

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    $backTarget = ($action === 'add' || $action === 'edit') ? "guides.php?action={$action}&id={$id}" : 'guides.php';
    redirectWithNotification($backTarget, 'Размер загружаемого файла превышает лимит сервера PHP (' . ini_get('post_max_size') . '). Перезапустите start-local.bat.', 'error');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('guides.php');

    $title = safeSubstr(cleanInput($_POST['title'] ?? ''), 0, 255);
    if ($title === '') {
        redirectWithNotification("guides.php?action={$action}&id={$id}", 'Укажите название руководства', 'error');
    }

    $iconKey = (string)($_POST['icon_key'] ?? 'user');
    if (!array_key_exists($iconKey, $allowedIcons)) {
        $iconKey = 'user';
    }

    // 1. Обработка PDF-файла инструкции
    $pdfUrl = sanitizeAssetPath((string)($_POST['existing_pdf'] ?? ''));
    if (!empty($_POST['remove_pdf'])) {
        $pdfUrl = '';
    }
    if (isset($_FILES['pdf_file']) && $_FILES['pdf_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $up = uploadPdfDocument($_FILES['pdf_file']);
        if (!$up['success']) {
            redirectWithNotification("guides.php?action={$action}&id={$id}", 'Ошибка загрузки PDF: ' . $up['error'], 'error');
        }
        $pdfUrl = $up['path'];
    }

    // 2. Обработка видеофайла ИЛИ внешней видеоссылки
    $existingVideoRaw = trim((string)($_POST['existing_video'] ?? ''));
    $cleanVideoUrl = '';
    if ($existingVideoRaw !== '' && empty($_POST['remove_video'])) {
        $localPrev = sanitizeAssetPath($existingVideoRaw);
        if ($localPrev !== '') {
            $cleanVideoUrl = $localPrev;
        } elseif (preg_match('/^https:\/\/[^\s"\'<>\\\\]+$/i', $existingVideoRaw) && filter_var($existingVideoRaw, FILTER_VALIDATE_URL) !== false) {
            $cleanVideoUrl = $existingVideoRaw;
        }
    }

    $rawVideoUrl = trim((string)($_POST['video_url'] ?? ''));
    if (!empty($_POST['remove_video'])) {
        $cleanVideoUrl = '';
    } elseif (isset($_FILES['video_file']) && $_FILES['video_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $vUp = uploadVideoFile($_FILES['video_file']);
        if (!$vUp['success']) {
            redirectWithNotification("guides.php?action={$action}&id={$id}", 'Ошибка загрузки видео: ' . $vUp['error'], 'error');
        }
        $cleanVideoUrl = $vUp['path'];
    } elseif ($rawVideoUrl !== '') {
        $localVideo = sanitizeAssetPath($rawVideoUrl);
        if ($localVideo !== '') {
            $cleanVideoUrl = $localVideo;
        } elseif (preg_match('/^https:\/\/[^\s"\'<>\\\\]+$/i', $rawVideoUrl) && filter_var($rawVideoUrl, FILTER_VALIDATE_URL) !== false) {
            $cleanVideoUrl = $rawVideoUrl;
        } else {
            redirectWithNotification("guides.php?action={$action}&id={$id}", 'Видеоссылка должна начинаться с https:// или указывать на файл в assets/', 'error');
        }
    } elseif (!str_starts_with($cleanVideoUrl, 'assets/videos/uploads/')) {
        // Если поле внешней ссылки очистили вручную (и нет загруженного локального видеофайла)
        $cleanVideoUrl = '';
    }

    $data = [
        'title'          => $title,
        'subtitle'       => safeSubstr(cleanText($_POST['subtitle'] ?? ''), 0, 500),
        'icon_key'       => $iconKey,
        'video_caption'  => safeSubstr(cleanInput($_POST['video_caption'] ?? ''), 0, 255),
        'video_duration' => safeSubstr(cleanInput($_POST['video_duration'] ?? '2:00'), 0, 32) ?: '2:00',
        'video_url'      => $cleanVideoUrl,
        'steps_text'     => safeSubstr(cleanText($_POST['steps_text'] ?? ''), 0, 8000),
        'pdf_url'        => $pdfUrl,
        'sort_order'     => (int)($_POST['sort_order'] ?? 10),
        'is_active'      => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($action === 'add') {
        if (addGuide($conn, $data)) {
            logAdminAction($conn, 'guide_add', "Добавлено руководство: {$title}");
            redirectWithNotification('guides.php', 'Руководство успешно добавлено', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateGuide($conn, $id, $data)) {
            logAdminAction($conn, 'guide_edit', "Обновлено руководство: {$title}");
            redirectWithNotification('guides.php', 'Руководство обновлено', 'success');
        }
    }

    redirectWithNotification('guides.php', 'Ошибка при сохранении руководства', 'error');
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('guides.php');
    $existing = getGuideById($conn, $id);
    if ($existing && deleteGuide($conn, $id)) {
        logAdminAction($conn, 'guide_delete', 'Удалено руководство: ' . ($existing['title'] ?? $id));
        redirectWithNotification('guides.php', 'Руководство удалено', 'success');
    }
}

$guidesList = ($action === 'list') ? getGuidesAdminList($conn) : [];
$currentItem = null;
if ($action === 'edit' && $id > 0) {
    $currentItem = getGuideById($conn, $id);
    if (!$currentItem) {
        redirectWithNotification('guides.php', 'Руководство не найдено', 'error');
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
                <?= $action === 'add' ? 'Добавить инструкцию' : ($action === 'edit' ? 'Редактировать инструкцию' : 'Руководства и инструкции') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions" style="display:flex;flex-wrap:wrap;gap:10px;">
                <a href="guides.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить руководство
                </a>
                <a href="../guides.php" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">
                    <i class="fas fa-external-link-alt"></i> Открыть страницу «Руководства»
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Список инструкций по настройке оборудования (/guides.php)</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>Сорт.</th>
                                <th>Название</th>
                                <th>Краткое описание</th>
                                <th>Видео / Шаги</th>
                                <th>PDF</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($guidesList)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">Инструкции пока не добавлены
                                    <form method="post" action="guides.php">
                                        <?= csrfField() ?>
                                        <button type="submit" class="btn btn-primary" name="seed_default_guides" value="1">
                                            Загрузить базовые руководства
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($guidesList as $row):
                                    $stepCount = count(array_filter(array_map('trim', preg_split('/\R/u', (string)($row['steps_text'] ?? '')) ?: [])));
                                    $rowVid = trim((string)($row['video_url'] ?? ''));
                                ?>
                                <tr>
                                    <td data-label="Сорт."><?= (int)$row['sort_order'] ?></td>
                                    <td data-label="Название"><strong><?= e($row['title']) ?></strong></td>
                                    <td data-label="Описание"><?= e(truncatePlainText((string)$row['subtitle'], 80)) ?></td>
                                    <td data-label="Видео / Шаги">
                                        <?php if ($rowVid !== ''): ?>
                                            <span class="badge badge-primary">
                                                <?= str_starts_with(ltrim($rowVid, '/'), 'assets/videos/') ? 'Видеофайл' : 'Видеоссылка' ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">Видео нет (<?= (int)$stepCount ?> ш.)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="PDF">
                                        <?= !empty($row['pdf_url']) ? '<span class="badge badge-primary">PDF загружен</span>' : '<span class="text-muted">Авто-печать</span>' ?>
                                    </td>
                                    <td data-label="Статус">
                                        <span class="status-badge <?= !empty($row['is_active']) ? 'active' : 'inactive' ?>">
                                            <?= !empty($row['is_active']) ? 'Активна' : 'Скрыта' ?>
                                        </span>
                                    </td>
                                    <td data-label="Действия">
                                        <div class="action-buttons">
                                            <a href="guides.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?= renderAdminActionForm('guides.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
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

        <?php elseif ($action === 'add' || $action === 'edit'):
            $currentVideo = trim((string)($currentItem['video_url'] ?? ''));
            $isUploadedLocalVideo = ($currentVideo !== '' && str_starts_with(ltrim($currentVideo, '/'), 'assets/videos/uploads/'));
            $externalVideoFieldVal = $isUploadedLocalVideo ? '' : $currentVideo;
        ?>
        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Новая инструкция по настройке' : 'Редактирование: ' . e($currentItem['title'] ?? '') ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="video_duration" value="<?= e($currentItem['video_duration'] ?? '2:00') ?>">

                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="title">Название раздела инструкции *</label>
                            <input type="text" id="title" name="title" class="form-control" required maxlength="255"
                                   value="<?= e($currentItem['title'] ?? '') ?>" placeholder="Например: Настройка контроллера">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="icon_key">Иконка</label>
                            <select id="icon_key" name="icon_key" class="form-control">
                                <?php foreach ($allowedIcons as $ik => $il): ?>
                                <option value="<?= e($ik) ?>" <?= (($currentItem['icon_key'] ?? 'user') === $ik) ? 'selected' : '' ?>>
                                    <?= e($il) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="subtitle">Краткое описание в списке слева</label>
                        <input type="text" id="subtitle" name="subtitle" class="form-control" maxlength="500"
                               value="<?= e($currentItem['subtitle'] ?? '') ?>" placeholder="Подробная инструкция по настройке и параметрам контроллера">
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="video_file">Видеофайл инструкции (необязательно, MP4 / WebM до 120 МБ)</label>
                            <label class="admin-file-picker" for="video_file">
                                <input type="file" id="video_file" name="video_file" accept="video/mp4,video/webm,video/ogg,.mp4,.webm,.ogg" class="admin-file-picker__input">
                                <span class="admin-file-picker__btn">
                                    <i class="fas fa-video"></i> Выбрать видео
                                </span>
                                <span class="admin-file-picker__info">
                                    <span class="admin-file-picker__name" data-placeholder="Файл не выбран">Файл не выбран</span>
                                    <span class="admin-file-picker__sub">Перетащите MP4 / WebM или нажмите для выбора</span>
                                </span>
                            </label>
                            <input type="hidden" name="existing_video" value="<?= e($currentVideo) ?>">
                            <?php if ($currentVideo !== ''): ?>
                                <div class="admin-uploaded-pill">
                                    <i class="fas fa-film" style="color:#1d4ed8;"></i>
                                    <a href="<?= str_starts_with($currentVideo, 'https://') ? e($currentVideo) : ('../' . e(ltrim($currentVideo, '/'))) ?>" target="_blank" rel="noopener noreferrer">
                                        <?= $isUploadedLocalVideo ? 'Открыть загруженное видео' : 'Открыть текущую видеоссылку' ?>
                                    </a>
                                    <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;margin:0;color:#b91c1c;">
                                        <input type="checkbox" name="remove_video" value="1">
                                        <span>Удалить видео</span>
                                    </label>
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Если видео не загружено и ссылка не указана, на сайте отображается статус «Видео нет».</small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="video_url">Или внешняя ссылка на видео (необязательно)</label>
                            <input type="text" id="video_url" name="video_url" class="form-control" maxlength="500"
                                   value="<?= e($externalVideoFieldVal) ?>" placeholder="https://...mp4 или ссылка на видеоурок">
                            <label for="video_caption" style="margin-top:12px;">Подпись под видеоуроком (необязательно)</label>
                            <input type="text" id="video_caption" name="video_caption" class="form-control" maxlength="255"
                                   value="<?= e($currentItem['video_caption'] ?? '') ?>" placeholder="Видеоинструкция: вход в личный кабинет">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="steps_text">Пошаговые пункты инструкции (каждый шаг с новой строки)</label>
                        <textarea id="steps_text" name="steps_text" rows="5" class="form-control"
                                  placeholder="Откройте веб-интерфейс v4.ntckumir.ru&#10;Введите логин и пароль..."><?= e($currentItem['steps_text'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="pdf_file">PDF-файл инструкции (необязательно, до 15 МБ)</label>
                            <label class="admin-file-picker" for="pdf_file">
                                <input type="file" id="pdf_file" name="pdf_file" accept="application/pdf,.pdf" class="admin-file-picker__input">
                                <span class="admin-file-picker__btn">
                                    <i class="fas fa-file-pdf"></i> Выбрать PDF
                                </span>
                                <span class="admin-file-picker__info">
                                    <span class="admin-file-picker__name" data-placeholder="Файл не выбран">Файл не выбран</span>
                                    <span class="admin-file-picker__sub">Перетащите PDF или нажмите для выбора</span>
                                </span>
                            </label>
                            <input type="hidden" name="existing_pdf" value="<?= e($currentItem['pdf_url'] ?? '') ?>">
                            <?php if (!empty($currentItem['pdf_url'])): ?>
                                <div class="admin-uploaded-pill">
                                    <i class="fas fa-file-pdf" style="color:#dc2626;"></i>
                                    <a href="../<?= e(ltrim((string)$currentItem['pdf_url'], '/')) ?>" target="_blank" rel="noopener noreferrer">Открыть загруженный PDF</a>
                                    <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;margin:0;color:#b91c1c;">
                                        <input type="checkbox" name="remove_pdf" value="1">
                                        <span>Удалить PDF</span>
                                    </label>
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Если PDF не прикреплён, кнопка «Скачать PDF-инструкцию» открывает чистую печатную версию инструкции.</small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group col-md-3">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?= (int)($currentItem['sort_order'] ?? 10) ?>">
                        </div>

                        <div class="form-group col-md-3" style="display:flex;align-items:center;padding-top:28px;">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_active" value="1" <?= (!isset($currentItem['is_active']) || !empty($currentItem['is_active'])) ? 'checked' : '' ?>>
                                <span>Отображать на сайте</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                        <a href="guides.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '36') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

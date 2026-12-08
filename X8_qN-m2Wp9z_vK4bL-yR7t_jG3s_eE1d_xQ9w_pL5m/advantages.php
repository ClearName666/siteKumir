<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

$allowedIconKeys = [
    'bulb'    => 'Лампочка (Разработка / Инновации)',
    'gost'    => 'Документ с печатью (ГОСТ / Сертификация)',
    'shield'  => 'Щит с галочкой (Отказоустойчивость / Защита)',
    'support' => 'Гарнитура (Поддержка 24/7)',
    'gov'     => 'Здание с колоннами (Госсектор)',
    'team'    => 'Команда специалистов (Экспертиза)',
    'custom'  => 'Загруженное изображение',
];

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('advantages.php');

    $title = cleanInput($_POST['title'] ?? '');
    $iconKey = (string)($_POST['icon_key'] ?? 'shield');
    if (!array_key_exists($iconKey, $allowedIconKeys)) {
        $iconKey = 'shield';
    }

    $data = [
        'title'       => $title,
        'description' => cleanText($_POST['description'] ?? ''),
        'result_text' => cleanText($_POST['result_text'] ?? ''),
        'icon_key'    => $iconKey,
        'sort_order'  => (int)($_POST['sort_order'] ?? 0),
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
        'icon_path'   => sanitizeAssetPath($_POST['existing_icon'] ?? ''),
    ];

    if (isset($_FILES['icon']) && $_FILES['icon']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadImage($_FILES['icon']);
        if (!$uploadResult['success']) {
            redirectWithNotification("advantages.php?action={$action}&id={$id}", 'Ошибка загрузки: ' . $uploadResult['error'], 'error');
        }
        $data['icon_path'] = $uploadResult['path'];
        $data['icon_key'] = 'custom';
    } elseif ($iconKey !== 'custom') {
        $data['icon_path'] = '';
    }

    if ($action === 'add') {
        if (addAdvantage($conn, $data)) {
            logAdminAction($conn, 'advantage_add', "Добавлено преимущество: {$title}");
            redirectWithNotification('advantages.php', 'Преимущество успешно добавлено', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateAdvantage($conn, $id, $data)) {
            logAdminAction($conn, 'advantage_edit', "Отредактировано преимущество: {$title}");
            redirectWithNotification('advantages.php', 'Преимущество успешно обновлено', 'success');
        }
    }
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('advantages.php');
    $item = getAdvantageById($conn, $id);
    if ($item && deleteAdvantage($conn, $id)) {
        logAdminAction($conn, 'advantage_delete', 'Удалено преимущество: ' . $item['title']);
        redirectWithNotification('advantages.php', 'Преимущество успешно удалено', 'success');
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar"><i class="fas fa-bars" style="display: none;"></i></button>
            <h1 class="header-title">
                <?= $action === 'add' ? 'Добавить преимущество' : ($action === 'edit' ? 'Редактировать преимущество' : 'Преимущества НТЦ КУМИР') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions">
                <a href="advantages.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить строку преимущества
                </a>
                <a href="content.php" class="btn btn-secondary">
                    <i class="fas fa-heading"></i> Заголовки секции
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Таблица преимуществ на главной странице</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>Сорт.</th>
                                <th>Иконка</th>
                                <th>Преимущество</th>
                                <th>Описание</th>
                                <th>Пример / Результат</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $items = getAdvantagesList($conn);
                            foreach ($items as $row):
                                $iconRel = ltrim((string)($row['icon_path'] ?? ''), '/');
                                $rowIconKey = (string)($row['icon_key'] ?? 'shield');
                            ?>
                            <tr>
                                <td data-label="Сорт."><?= (int)$row['sort_order'] ?></td>
                                <td data-label="Иконка">
                                    <?php if ($rowIconKey === 'custom' && $iconRel !== ''): ?>
                                        <img src="../<?= e($iconRel) ?>" width="36" height="36" style="object-fit:contain;" alt="" loading="lazy">
                                    <?php else: ?>
                                        <span class="badge badge-info" style="background:#eff6ff;color:#1d4ed8;padding:5px 10px;border-radius:8px;font-weight:600;">
                                            <?= e($allowedIconKeys[$rowIconKey] ?? 'Щит') ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Преимущество"><strong><?= e($row['title']) ?></strong></td>
                                <td data-label="Описание"><small><?= e($row['description'] ?? '') ?></small></td>
                                <td data-label="Пример / Результат"><small><?= e($row['result_text'] ?? '') ?></small></td>
                                <td data-label="Статус">
                                    <span class="status-badge <?= $row['is_active'] ? 'published' : 'draft' ?>">
                                        <?= $row['is_active'] ? 'Активно' : 'Скрыто' ?>
                                    </span>
                                </td>
                                <td data-label="Действия">
                                    <div class="action-buttons">
                                        <a href="advantages.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?= renderAdminActionForm('advantages.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php elseif ($action === 'add' || $action === 'edit'):
            $adv = [];
            if ($action === 'edit' && $id > 0) {
                $adv = getAdvantageById($conn, $id);
                if (!$adv) {
                    redirectWithNotification('advantages.php', 'Не найдено', 'error');
                }
            }
            $selectedIconKey = (string)($adv['icon_key'] ?? 'shield');
        ?>
        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Новое преимущество' : 'Редактирование преимущества' ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <div class="form-group">
                        <label for="title">Преимущество (первая колонка) *</label>
                        <input type="text" id="title" name="title" value="<?= e($adv['title'] ?? '') ?>" placeholder="Например: Собственная разработка" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="description">Описание (вторая колонка) *</label>
                            <textarea id="description" name="description" rows="4" required placeholder="Полный цикл разработки ПО и аппаратных решений внутри компании."><?= e($adv['description'] ?? '') ?></textarea>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="result_text">Пример / Результат (третья колонка) *</label>
                            <textarea id="result_text" name="result_text" rows="4" required placeholder="Гибкая настройка под задачи клиента, независимость от сторонних вендоров."><?= e($adv['result_text'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="icon_key">Векторная иконка</label>
                            <select id="icon_key" name="icon_key" class="form-control">
                                <?php foreach ($allowedIconKeys as $k => $label): ?>
                                    <option value="<?= e($k) ?>" <?= $selectedIconKey === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" value="<?= (int)($adv['sort_order'] ?? 1) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Своя иконка (необязательно — если выбран пункт «Загруженное изображение»)</label>
                        <div class="image-upload-container">
                            <div class="drop-zone">
                                <?php if (!empty($adv['icon_path'])): ?>
                                    <img src="../<?= e(ltrim($adv['icon_path'], '/')) ?>" class="drop-zone__thumb" id="preview-img" alt="Иконка">
                                <?php else: ?>
                                    <span class="drop-zone__prompt">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        Перетащите SVG/PNG иконку или оставьте встроенную векторную
                                    </span>
                                <?php endif; ?>
                                <input type="file" id="advantage-icon" name="icon" class="drop-zone__input" accept="image/*">
                                <input type="hidden" name="existing_icon" id="existing_image_input" value="<?= e($adv['icon_path'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" value="1" <?= ($adv['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <span>Отображать на сайте</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                        <a href="advantages.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/scripts.js?version=<?= e($version_code ?? '31') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

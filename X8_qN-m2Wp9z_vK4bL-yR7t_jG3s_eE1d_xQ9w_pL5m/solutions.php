<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);
ensureSectionsV3Schema($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

$allowedIcons = [
    'gov'     => 'Здание с колоннами (Бюджетные организации)',
    'snt'     => 'Дом с деревом (СНТ / Посёлки)',
    'factory' => 'Заводской корпус (Крупные предприятия)',
    'utility' => 'Инженерный дом с шестерёнкой (ЖКХ)',
];

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('solutions.php');

    $title = safeSubstr(cleanInput($_POST['title'] ?? ''), 0, 180);
    if ($title === '') {
        redirectWithNotification("solutions.php?action={$action}&id={$id}", 'Укажите название решения', 'error');
    }

    $iconKey = (string)($_POST['icon_key'] ?? 'gov');
    if (!array_key_exists($iconKey, $allowedIcons)) {
        $iconKey = 'gov';
    }

    $data = [
        'badge_code'     => safeSubstr(cleanInput($_POST['badge_code'] ?? 'А'), 0, 8) ?: 'А',
        'title'          => $title,
        'icon_key'       => $iconKey,
        'equipment_note' => safeSubstr(cleanInput($_POST['equipment_note'] ?? ''), 0, 255),
        'install_note'   => safeSubstr(cleanInput($_POST['install_note'] ?? ''), 0, 255),
        'service_note'   => safeSubstr(cleanInput($_POST['service_note'] ?? ''), 0, 255),
        'price_label'    => safeSubstr(cleanInput($_POST['price_label'] ?? ''), 0, 120),
        'price_note'     => safeSubstr(cleanInput($_POST['price_note'] ?? ''), 0, 255),
        'is_featured'    => isset($_POST['is_featured']) ? 1 : 0,
        'sort_order'     => (int)($_POST['sort_order'] ?? 10),
        'is_active'      => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($action === 'add') {
        if (addSolution($conn, $data)) {
            logAdminAction($conn, 'solution_add', "Добавлено готовое решение: {$title}");
            redirectWithNotification('solutions.php', 'Карточка решения добавлена', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateSolution($conn, $id, $data)) {
            logAdminAction($conn, 'solution_edit', "Обновлено готовое решение: {$title}");
            redirectWithNotification('solutions.php', 'Карточка решения обновлена', 'success');
        }
    }

    redirectWithNotification('solutions.php', 'Ошибка сохранения карточки', 'error');
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('solutions.php');
    $existing = getSolutionById($conn, $id);
    if ($existing && deleteSolution($conn, $id)) {
        logAdminAction($conn, 'solution_delete', 'Удалено решение: ' . ($existing['title'] ?? $id));
        redirectWithNotification('solutions.php', 'Карточка удалена', 'success');
    }
}

$solutionsList = ($action === 'list') ? getSolutionsAdminList($conn) : [];
$currentItem = null;
if ($action === 'edit' && $id > 0) {
    $currentItem = getSolutionById($conn, $id);
    if (!$currentItem) {
        redirectWithNotification('solutions.php', 'Решение не найдено', 'error');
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
                <?= $action === 'add' ? 'Добавить готовое решение' : ($action === 'edit' ? 'Редактировать решение' : 'Готовые решения под ключ') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions" style="display:flex;flex-wrap:wrap;gap:10px;">
                <a href="solutions.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить карточку решения
                </a>
                <a href="../solutions.php" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">
                    <i class="fas fa-external-link-alt"></i> Открыть страницу «Решения»
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Пакетные решения (страница /solutions.php)</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>Сорт.</th>
                                <th>Код</th>
                                <th>Сегмент / Название</th>
                                <th>Стоимость</th>
                                <th>Выделение</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($solutionsList)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">Карточки решений не добавлены</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($solutionsList as $row): ?>
                                <tr>
                                    <td data-label="Сорт."><?= (int)$row['sort_order'] ?></td>
                                    <td data-label="Код"><span class="badge badge-secondary"><?= e($row['badge_code']) ?></span></td>
                                    <td data-label="Название"><strong><?= e($row['title']) ?></strong></td>
                                    <td data-label="Стоимость">от <?= e($row['price_label']) ?></td>
                                    <td data-label="Выделение">
                                        <?php if (!empty($row['is_featured'])): ?>
                                            <span class="badge badge-primary">Активная по умолч.</span>
                                        <?php else: ?>
                                            <span class="text-muted">Стандартная</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Статус">
                                        <span class="status-badge <?= !empty($row['is_active']) ? 'active' : 'inactive' ?>">
                                            <?= !empty($row['is_active']) ? 'Активна' : 'Скрыта' ?>
                                        </span>
                                    </td>
                                    <td data-label="Действия">
                                        <div class="action-buttons">
                                            <a href="solutions.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?= renderAdminActionForm('solutions.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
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
                <h3><?= $action === 'add' ? 'Новая карточка решения' : 'Редактирование: ' . e($currentItem['title'] ?? '') ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrfField() ?>
                    <div class="form-row">
                        <div class="form-group col-md-2">
                            <label for="badge_code">Код (А/Б/В/Г)</label>
                            <input type="text" id="badge_code" name="badge_code" class="form-control" maxlength="8"
                                   value="<?= e($currentItem['badge_code'] ?? 'А') ?>">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="title">Название сегмента *</label>
                            <input type="text" id="title" name="title" class="form-control" required maxlength="180"
                                   value="<?= e($currentItem['title'] ?? '') ?>" placeholder="Например: СНТ или Бюджетные организации">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="icon_key">Иконка</label>
                            <select id="icon_key" name="icon_key" class="form-control">
                                <?php foreach ($allowedIcons as $ik => $il): ?>
                                <option value="<?= e($ik) ?>" <?= (($currentItem['icon_key'] ?? 'gov') === $ik) ? 'selected' : '' ?>>
                                    <?= e($il) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="equipment_note">Пункт «Оборудование» (пояснение)</label>
                            <input type="text" id="equipment_note" name="equipment_note" class="form-control" maxlength="255"
                                   value="<?= e($currentItem['equipment_note'] ?? '') ?>" placeholder="(сертифицированное)">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="install_note">Пункт «Монтаж» (пояснение)</label>
                            <input type="text" id="install_note" name="install_note" class="form-control" maxlength="255"
                                   value="<?= e($currentItem['install_note'] ?? '') ?>" placeholder="(по ГОСТ и нормам)">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="service_note">Пункт «Сервис» (пояснение)</label>
                            <input type="text" id="service_note" name="service_note" class="form-control" maxlength="255"
                                   value="<?= e($currentItem['service_note'] ?? '') ?>" placeholder="(гарантия и поддержка)">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="price_label">Стоимость (после «от») *</label>
                            <input type="text" id="price_label" name="price_label" class="form-control" required maxlength="120"
                                   value="<?= e($currentItem['price_label'] ?? '') ?>" placeholder="450 000 ₽">
                        </div>
                        <div class="form-group col-md-5">
                            <label for="price_note">Примечание под ценой</label>
                            <input type="text" id="price_note" name="price_note" class="form-control" maxlength="255"
                                   value="<?= e($currentItem['price_note'] ?? '') ?>" placeholder="(в зависимости от объекта)">
                        </div>
                        <div class="form-group col-md-3">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" class="form-control"
                                   value="<?= (int)($currentItem['sort_order'] ?? 10) ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_featured" value="1" <?= !empty($currentItem['is_featured']) ? 'checked' : '' ?>>
                                <span>Выделить синим цветом по умолчанию («Активная вкладка»)</span>
                            </label>
                        </div>
                        <div class="form-group col-md-6">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_active" value="1" <?= (!isset($currentItem['is_active']) || !empty($currentItem['is_active'])) ? 'checked' : '' ?>>
                                <span>Отображать на сайте</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                        <a href="solutions.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '35') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

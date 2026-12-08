<?php

require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'admin')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('menu.php');

    $formData = [
        'title'      => cleanInput($_POST['title'] ?? ''),
        'url'        => sanitizeUrl(cleanInput($_POST['url'] ?? ''), '#'),
        'parent_id'  => (int)($_POST['parent_id'] ?? 0),
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'is_active'  => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($action === 'add') {
        if (addMenuItem($conn, $formData)) {
            logAdminAction($conn, 'menu_add', 'Добавлен пункт: ' . $formData['title']);
            redirectWithNotification('menu.php', 'Успешно добавлено', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateMenuItem($conn, $id, $formData)) {
            logAdminAction($conn, 'menu_edit', 'Изменен пункт: ' . $formData['title']);
            redirectWithNotification('menu.php', 'Успешно обновлено', 'success');
        }
    }
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('menu.php');

    if (hasChildMenu($conn, $id)) {
        redirectWithNotification('menu.php', 'Сначала удалите подпункты!', 'error');
    }

    $menuItem = getMenuItemById($conn, $id);
    if ($menuItem && deleteMenuItem($conn, $id)) {
        logAdminAction($conn, 'menu_delete', 'Удален пункт: ' . ($menuItem['title'] ?? $id));
        redirectWithNotification('menu.php', 'Пункт удален', 'success');
    }
}

$allMenuItems = getAllMenuItems($conn);
$menuTree = buildMenuTree($allMenuItems);
$menuItem = ($action === 'edit' && $id > 0) ? getMenuItemById($conn, $id) : null;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar" style="display: none;">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="header-title">
                <?= $action === 'add' ? 'Добавить пункт меню' : ($action === 'edit' ? 'Редактировать пункт меню' : 'Управление меню') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions">
                <a href="menu.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить пункт меню
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Структура меню</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Название</th>
                                <th>URL</th>
                                <th>Родитель</th>
                                <th>Сортировка</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            function renderMenuRows(array $items, int $level = 0): void {
                                foreach ($items as $item) {
                                    $paddingLeft = $level * 20;
                                    ?>
                                    <tr>
                                        <td data-label="ID"><?= (int)$item['id'] ?></td>
                                        <td data-label="Название" style="padding-left: <?= $paddingLeft ?>px;">
                                            <?php if ($level > 0): ?>
                                            <i class="fas fa-level-up-alt fa-rotate-90 text-muted mr-2"></i>
                                            <?php endif; ?>
                                            <?= e($item['title']) ?>
                                        </td>
                                        <td data-label="URL"><?= e($item['url']) ?></td>
                                        <td data-label="Родитель">
                                            <?php if ((int)($item['parent_id'] ?? 0) > 0): ?>
                                            <span class="badge badge-secondary">Подпункт</span>
                                            <?php else: ?>
                                            <span class="badge badge-primary">Основной</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Сортировка"><?= (int)$item['sort_order'] ?></td>
                                        <td data-label="Статус">
                                            <span class="status-badge <?= $item['is_active'] ? 'active' : 'inactive' ?>">
                                                <?= $item['is_active'] ? 'Активен' : 'Неактивен' ?>
                                            </span>
                                        </td>
                                        <td data-label="Действия">
                                            <div class="action-buttons">
                                                <a href="menu.php?action=edit&id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <?= renderAdminActionForm('menu.php?action=delete&id=' . (int)$item['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                    if (!empty($item['children'])) {
                                        renderMenuRows($item['children'], $level + 1);
                                    }
                                }
                            }

                            renderMenuRows($menuTree);
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <?php $mainMenuItems = getPotentialParents($conn, $id); ?>

        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Добавить новый пункт меню' : 'Редактировать пункт меню' ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrfField() ?>
                    <div class="form-group">
                        <label for="title">Название пункта меню *</label>
                        <input type="text" id="title" name="title" value="<?= e($menuItem['title'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="url">URL *</label>
                        <input type="text" id="url" name="url" value="<?= e($menuItem['url'] ?? '') ?>" required>
                        <small>Пример: /products.php или # для заголовка</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="parent_id">Родительский пункт</label>
                            <select id="parent_id" name="parent_id">
                                <option value="0">Основной пункт меню</option>
                                <?php foreach ($mainMenuItems as $parentItem): ?>
                                <option value="<?= (int)$parentItem['id'] ?>" <?= ((int)($menuItem['parent_id'] ?? 0) === (int)$parentItem['id']) ? 'selected' : '' ?>>
                                    <?= e($parentItem['title']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" value="<?= (int)($menuItem['sort_order'] ?? 0) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" value="1" <?= ($menuItem['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <span>Активный пункт меню</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="menu.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '28') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

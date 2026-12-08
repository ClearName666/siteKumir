<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('categories.php');

    $name = cleanInput($_POST['name'] ?? '');
    $imagePath = sanitizeAssetPath($_POST['existing_image'] ?? '');

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadImage($_FILES['image']);
        if (!$uploadResult['success']) {
            redirectWithNotification("categories.php?action={$action}&id={$id}", 'Ошибка загрузки: ' . $uploadResult['error'], 'error');
        }
        $imagePath = $uploadResult['path'];
    }

    $data = [
        'name'        => $name,
        'slug'        => generateUniqueCategorySlug($conn, $name, $id),
        'description' => cleanInput($_POST['description'] ?? ''),
        'sort_order'  => (int)($_POST['sort_order'] ?? 0),
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
        'image_path'  => $imagePath,
    ];

    if ($action === 'add') {
        if (addCategory($conn, $data)) {
            logAdminAction($conn, 'category_add', "Добавлена категория: {$name}");
            redirectWithNotification('categories.php', 'Успешно добавлена', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateCategory($conn, $id, $data)) {
            logAdminAction($conn, 'category_edit', "Изменена категория: {$name}");
            redirectWithNotification('categories.php', 'Успешно обновлена', 'success');
        }
    }
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('categories.php');

    if (getCategoryProductCount($conn, $id) > 0) {
        redirectWithNotification('categories.php', 'Нельзя удалить категорию с товарами', 'error');
    }

    $category = getCategoryById($conn, $id);
    if ($category && deleteCategory($conn, $id)) {
        logAdminAction($conn, 'category_delete', 'Удалена категория: ' . ($category['name'] ?? $id));
        redirectWithNotification('categories.php', 'Категория успешно удалена', 'success');
    } else {
        redirectWithNotification('categories.php', 'Ошибка при удалении', 'error');
    }
}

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
                <?= $action === 'add' ? 'Добавить категорию' : ($action === 'edit' ? 'Редактировать категорию' : 'Категории товаров') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions">
                <a href="categories.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить категорию
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Список категорий</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Изображение</th>
                                <th>Название</th>
                                <th>Описание</th>
                                <th>Кол-во товаров</th>
                                <th>Сортировка</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $categories = getAllCategoriesWithCount($conn);
                            foreach ($categories as $cat):
                            ?>
                            <tr>
                                <td data-label="ID"><?= (int)$cat['id'] ?></td>
                                <td data-label="Изображение">
                                    <?php if (!empty($cat['image_path'])): ?>
                                    <img src="../<?= e(ltrim($cat['image_path'], '/')) ?>" alt="<?= e($cat['name']) ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" loading="lazy">
                                    <?php else: ?>
                                    <span style="color: #999;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Название">
                                    <strong><?= e($cat['name']) ?></strong>
                                    <small class="text-muted d-block"><?= e($cat['slug']) ?></small>
                                </td>
                                <td data-label="Описание">
                                    <?= !empty($cat['description']) ? e(truncatePlainText($cat['description'], 50)) : '—' ?>
                                </td>
                                <td data-label="Кол-во товаров"><?= (int)$cat['product_count'] ?></td>
                                <td data-label="Сортировка"><?= (int)$cat['sort_order'] ?></td>
                                <td data-label="Статус">
                                    <span class="status-badge <?= $cat['is_active'] ? 'active' : 'inactive' ?>">
                                        <?= $cat['is_active'] ? 'Активна' : 'Неактивна' ?>
                                    </span>
                                </td>
                                <td data-label="Действия">
                                    <div class="action-buttons">
                                        <a href="categories.php?action=edit&id=<?= (int)$cat['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?= renderAdminActionForm('categories.php?action=delete&id=' . (int)$cat['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <?php
        $category = [];
        if ($action === 'edit' && $id > 0) {
            $category = getCategoryById($conn, $id);
            if (!$category) {
                redirectWithNotification('categories.php', 'Категория не найдена', 'error');
            }
        }
        ?>

        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Добавить новую категорию' : 'Редактировать категорию' ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <div class="form-group">
                        <label for="name">Название категории *</label>
                        <input type="text" id="name" name="name" class="form-control" value="<?= e($category['name'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="slug">URL (слаг)</label>
                        <input type="text" id="slug" name="slug" class="form-control" value="<?= e($category['slug'] ?? '') ?>" readonly>
                        <small class="text-muted">Генерируется автоматически из названия</small>
                    </div>

                    <div class="form-group">
                        <label for="description">Описание</label>
                        <textarea id="description" name="description" rows="3" class="form-control"><?= e($category['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?= (int)($category['sort_order'] ?? 0) ?>">
                        </div>

                        <div class="form-group">
                            <label>Изображение категории</label>
                            <div class="image-upload-container">
                                <div class="drop-zone">
                                    <?php if (!empty($category['image_path'])): ?>
                                        <img src="../<?= e(ltrim($category['image_path'], '/')) ?>" class="drop-zone__thumb" id="preview-img" alt="">
                                    <?php else: ?>
                                        <span class="drop-zone__prompt">
                                            <i class="fas fa-image"></i>
                                            Кликните или перетащите иконку категории
                                        </span>
                                    <?php endif; ?>
                                    <input type="file" id="cat-image" name="image" class="drop-zone__input" accept="image/*">
                                    <input type="hidden" name="existing_image" id="existing_image_input" value="<?= e($category['image_path'] ?? '') ?>">
                                </div>
                                <small class="text-muted">Рекомендуемый размер: 400×400px (квадрат)</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" value="1" <?= ($category['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <span>Активная категория</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="categories.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/categories.js?version=<?= e($version_code ?? '28') ?>"></script>
<script src="assets/js/scripts.js?version=<?= e($version_code ?? '28') ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

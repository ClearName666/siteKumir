<?php

require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);
ensureSectionsV3Schema($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав для доступа к этой странице', 'error');
}

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);
$categories = getActiveCategories($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('products.php');

    $name = cleanInput($_POST['name'] ?? '');
    $imagePath = sanitizeAssetPath($_POST['existing_image'] ?? '');

    $specifications = [];
    if (isset($_POST['spec_key'], $_POST['spec_value']) && is_array($_POST['spec_key']) && is_array($_POST['spec_value'])) {
        $keys = $_POST['spec_key'];
        $values = $_POST['spec_value'];
        $count = min(count($keys), count($values));

        for ($i = 0; $i < $count; $i++) {
            $k = cleanInput($keys[$i]);
            $v = cleanInput($values[$i]);
            if ($k !== '' && $v !== '') {
                $specifications[$k] = $v;
            }
        }
    }

    $specificationsJson = json_encode($specifications, JSON_UNESCAPED_UNICODE);

    $slug = createSlug($name);
    $counter = 1;
    $originalSlug = $slug;
    while (!isSlugUnique($conn, 'products', $slug, $id)) {
        $slug = $originalSlug . '-' . $counter++;
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadImage($_FILES['image']);
        if (!$uploadResult['success']) {
            redirectWithNotification("products.php?action={$action}&id={$id}", 'Ошибка загрузки изображения: ' . $uploadResult['error'], 'error');
        }
        $imagePath = $uploadResult['path'];
    }

    $allowedRes = ['heat', 'gas', 'water', 'electric'];
    $pickedRes = [];
    if (!empty($_POST['resource_types']) && is_array($_POST['resource_types'])) {
        foreach ($_POST['resource_types'] as $rVal) {
            $rClean = trim((string)$rVal);
            if (in_array($rClean, $allowedRes, true)) {
                $pickedRes[] = $rClean;
            }
        }
    }

    $allowedSeg = ['snt', 'budget', 'enterprise', 'utility'];
    $pickedSeg = [];
    if (!empty($_POST['segments_list']) && is_array($_POST['segments_list'])) {
        foreach ($_POST['segments_list'] as $sVal) {
            $sClean = trim((string)$sVal);
            if (in_array($sClean, $allowedSeg, true)) {
                $pickedSeg[] = $sClean;
            }
        }
    }

    $productData = [
        'category_id'      => (int)($_POST['category_id'] ?? 0),
        'name'             => $name,
        'slug'             => $slug,
        'description'      => cleanInput($_POST['description'] ?? ''),
        'full_description' => (string)($_POST['full_description'] ?? ''),
        'image_path'       => $imagePath,
        'price'            => ($_POST['price'] ?? '') !== '' ? (float)$_POST['price'] : null,
        'specifications'   => $specificationsJson,
        'resource_type'    => implode(',', array_unique($pickedRes)),
        'segments'         => implode(',', array_unique($pickedSeg)),
        'is_available'     => isset($_POST['is_available']) ? 1 : 0,
        'is_active'        => isset($_POST['is_active']) ? 1 : 0,
        'sort_order'       => (int)($_POST['sort_order'] ?? 0),
    ];

    if ($action === 'add') {
        $newId = addProduct($conn, $productData);
        if ($newId) {
            logAdminAction($conn, 'product_add', 'Добавлен товар: ' . safeSubstr($productData['name'], 0, 50));
            redirectWithNotification('products.php', 'Товар успешно добавлен', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateProduct($conn, $id, $productData)) {
            logAdminAction($conn, 'product_edit', 'Отредактирован товар: ' . safeSubstr($productData['name'], 0, 50));
            redirectWithNotification('products.php', 'Товар успешно обновлен', 'success');
        }
    }
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('products.php');
    $product = getProductById($conn, $id);
    if ($product && deleteProduct($conn, $id)) {
        logAdminAction($conn, 'product_delete', 'Удален товар: ' . $product['name']);
        redirectWithNotification('products.php', 'Товар успешно удален', 'success');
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
                <?= $action === 'add' ? 'Добавить товар' : ($action === 'edit' ? 'Редактировать товар' : 'Товары') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions">
                <a href="products.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить товар
                </a>
                <a href="categories.php" class="btn btn-secondary">
                    <i class="fas fa-tags"></i> Управление категориями
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Список товаров</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Изображение</th>
                                <th>Название</th>
                                <th>Категория</th>
                                <th>Цена</th>
                                <th>Наличие</th>
                                <th>Сортировка</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $pagination = getPagination($conn, 'products', 10);
                            $products = getProductsList($conn, $pagination['perPage'], $pagination['offset']);

                            foreach ($products as $row):
                            ?>
                            <tr>
                                <td data-label="ID"><?= (int)$row['id'] ?></td>
                                <td data-label="Изображение">
                                    <?php if (!empty($row['image_path'])): ?>
                                    <img src="../<?= e(ltrim($row['image_path'], '/')) ?>" alt="<?= e($row['name']) ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;" loading="lazy">
                                    <?php else: ?>
                                    <span style="color: #999;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Название">
                                    <strong><?= e($row['name']) ?></strong>
                                    <?php if (!empty($row['description'])): ?>
                                    <small class="text-muted d-block"><?= e(truncatePlainText($row['description'], 50)) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Категория"><?= e($row['category_name'] ?? '—') ?></td>
                                <td data-label="Цена">
                                    <?php if ($row['price'] !== null && $row['price'] !== '' && (float)$row['price'] > 0): ?>
                                    <?= number_format((float)$row['price'], 2, '.', ' ') ?> ₽
                                    <?php else: ?>
                                    —
                                    <?php endif; ?>
                                </td>
                                <td data-label="Наличие">
                                    <span class="status-badge <?= $row['is_available'] ? 'available' : 'not-available' ?>">
                                        <?= $row['is_available'] ? 'В наличии' : 'Нет в наличии' ?>
                                    </span>
                                </td>
                                <td data-label="Сортировка"><?= (int)$row['sort_order'] ?></td>
                                <td data-label="Статус">
                                    <span class="status-badge <?= $row['is_active'] ? 'active' : 'inactive' ?>">
                                        <?= $row['is_active'] ? 'Активен' : 'Неактивен' ?>
                                    </span>
                                </td>
                                <td data-label="Действия">
                                    <div class="action-buttons">
                                        <a href="products.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?= renderAdminActionForm('products.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?= generatePaginationLinks($pagination) ?>
            </div>
        </div>

        <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <?php
        $product = [];
        $specifications = [];

        if ($action === 'edit' && $id > 0) {
            $product = getProductById($conn, $id);
            if (!$product) {
                redirectWithNotification('products.php', 'Товар не найден', 'error');
            }
            $decodedSpecs = !empty($product['specifications']) ? json_decode((string)$product['specifications'], true) : [];
            $specifications = is_array($decodedSpecs) ? $decodedSpecs : [];
        }
        ?>

        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Добавить новый товар' : 'Редактировать товар' ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="name">Название товара *</label>
                            <input type="text" id="name" name="name" class="form-control" value="<?= e($product['name'] ?? '') ?>" required>
                        </div>

                        <div class="form-group col-md-4">
                            <label for="category_id">Категория *</label>
                            <select id="category_id" name="category_id" class="form-control" required>
                                <option value="">Выберите категорию</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= ((int)($product['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="slug">URL (слаг)</label>
                        <input type="text" id="slug" name="slug" class="form-control" value="<?= e($product['slug'] ?? '') ?>" readonly>
                        <small class="text-muted">Генерируется автоматически из названия</small>
                    </div>

                    <div class="form-group">
                        <label for="description">Краткое описание</label>
                        <textarea id="description" name="description" rows="3" class="form-control"><?= e($product['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="full_description">Полное описание</label>
                        <textarea id="full_description" name="full_description" rows="6" class="form-control"><?= e($product['full_description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="price">Цена (₽)</label>
                            <input type="number" id="price" name="price" class="form-control" step="0.01" min="0" value="<?= e($product['price'] ?? '') ?>">
                        </div>

                        <div class="form-group col-md-4">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?= (int)($product['sort_order'] ?? 0) ?>">
                        </div>

                        <div class="form-group col-md-4">
                            <label>Изображение товара</label>
                            <div class="image-upload-container">
                                <div class="drop-zone <?= !empty($product['image_path']) ? 'has-image' : '' ?>">
                                    <?php if (!empty($product['image_path'])): ?>
                                        <img src="../<?= e(ltrim($product['image_path'], '/')) ?>" class="drop-zone__thumb" id="preview-img" alt="">
                                    <?php else: ?>
                                        <span class="drop-zone__prompt">
                                            <i class="fas fa-cloud-upload-alt"></i>
                                            <span>Перетащите фото или кликните</span>
                                        </span>
                                    <?php endif; ?>

                                    <input type="file" id="product-image" name="image" class="drop-zone__input" accept="image/*">
                                    <input type="hidden" name="existing_image" id="existing_image_input" value="<?= e($product['image_path'] ?? '') ?>">
                                </div>
                                <small class="text-muted d-block mt-1">Рекомендуемый размер: 800×800px (JPG, PNG, WebP)</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Характеристики</label>
                        <div id="specifications-container">
                            <?php if (!empty($specifications)): ?>
                                <?php foreach ($specifications as $key => $value): ?>
                                <div class="specification-row row mb-2">
                                    <div class="col-md-5">
                                        <input type="text" name="spec_key[]" class="form-control" placeholder="Название характеристики" value="<?= e($key) ?>">
                                    </div>
                                    <div class="col-md-5">
                                        <input type="text" name="spec_value[]" class="form-control" placeholder="Значение" value="<?= e($value) ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-danger remove-spec">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="specification-row row mb-2">
                                    <div class="col-md-5">
                                        <input type="text" name="spec_key[]" class="form-control" placeholder="Название характеристики">
                                    </div>
                                    <div class="col-md-5">
                                        <input type="text" name="spec_value[]" class="form-control" placeholder="Значение">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-danger remove-spec">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <button type="button" id="add-spec" class="btn btn-secondary btn-sm mt-2">
                            <i class="fas fa-plus"></i> Добавить характеристику
                        </button>
                    </div>

                    <?php
                    $curRes = array_filter(array_map('trim', explode(',', (string)($product['resource_type'] ?? ''))));
                    $curSeg = array_filter(array_map('trim', explode(',', (string)($product['segments'] ?? ''))));
                    ?>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Вид ресурса (фильтр «Тип оборудования» в каталоге)</label>
                            <div style="display:flex;flex-wrap:wrap;gap:14px;padding-top:6px;">
                                <?php foreach (['heat' => 'Тепло', 'gas' => 'Газ', 'water' => 'Вода', 'electric' => 'Электричество'] as $rk => $rl): ?>
                                <label class="checkbox-label" style="margin:0;">
                                    <input type="checkbox" name="resource_types[]" value="<?= e($rk) ?>" <?= (empty($curRes) || in_array($rk, $curRes, true)) ? 'checked' : '' ?>>
                                    <span><?= e($rl) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group col-md-6">
                            <label>Сегменты заказчиков (фильтр «Сегмент» в каталоге)</label>
                            <div style="display:flex;flex-wrap:wrap;gap:14px;padding-top:6px;">
                                <?php foreach (['snt' => 'СНТ', 'budget' => 'Бюджетные организации', 'enterprise' => 'Предприятия', 'utility' => 'ЖКХ'] as $sk => $sl): ?>
                                <label class="checkbox-label" style="margin:0;">
                                    <input type="checkbox" name="segments_list[]" value="<?= e($sk) ?>" <?= (empty($curSeg) || in_array($sk, $curSeg, true)) ? 'checked' : '' ?>>
                                    <span><?= e($sl) ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_available" value="1" <?= ($product['is_available'] ?? 1) ? 'checked' : '' ?>>
                                <span>В наличии</span>
                            </label>
                        </div>

                        <div class="form-group col-md-6">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_active" value="1" <?= ($product['is_active'] ?? 1) ? 'checked' : '' ?>>
                                <span>Активный</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="products.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/products.js?version=<?= e($version_code ?? '28') ?>"></script>
<script src="assets/js/scripts.js?version=<?= e($version_code ?? '28') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

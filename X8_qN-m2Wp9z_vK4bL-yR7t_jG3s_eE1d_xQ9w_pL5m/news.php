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
    requireValidCsrf('news.php');

    $title = cleanInput($_POST['title'] ?? '');
    $data = [
        'title'        => $title,
        'excerpt'      => cleanInput($_POST['excerpt'] ?? ''),
        'content'      => (string)($_POST['content'] ?? ''),
        'author'       => cleanInput($_POST['author'] ?? ''),
        'is_published' => isset($_POST['is_published']) ? 1 : 0,
        'published_at' => !empty($_POST['published_at']) ? cleanInput($_POST['published_at']) : date('Y-m-d H:i:s'),
        'image_path'   => sanitizeAssetPath($_POST['existing_image'] ?? ''),
        'slug'         => createSlug($title),
    ];

    $counter = 1;
    $originalSlug = $data['slug'];
    while (!isSlugUnique($conn, 'news', $data['slug'], $id)) {
        $data['slug'] = $originalSlug . '-' . $counter++;
    }

    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = uploadImage($_FILES['image']);
        if (!$uploadResult['success']) {
            redirectWithNotification("news.php?action={$action}&id={$id}", 'Ошибка загрузки обложки: ' . $uploadResult['error'], 'error');
        }
        $data['image_path'] = $uploadResult['path'];
    }

    if ($action === 'add') {
        if (addNews($conn, $data)) {
            logAdminAction($conn, 'news_add', "Добавлена новость: {$title}");
            redirectWithNotification('news.php', 'Новость успешно добавлена', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateNews($conn, $id, $data)) {
            logAdminAction($conn, 'news_edit', "Отредактирована новость: {$title}");
            redirectWithNotification('news.php', 'Новость успешно обновлена', 'success');
        }
    }
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('news.php');
    $news = getNewsById($conn, $id);
    if ($news && deleteNews($conn, $id)) {
        logAdminAction($conn, 'news_delete', 'Удалена новость: ' . $news['title']);
        redirectWithNotification('news.php', 'Новость успешно удалена', 'success');
    }
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<link rel="stylesheet" href="assets/css/redactor.css?version=<?= e($version_code) ?>">

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar" style="display: none;">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="header-title">
                <?= $action === 'add' ? 'Добавить новость' : ($action === 'edit' ? 'Редактировать новость' : 'Новости') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions">
                <a href="news.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить новость
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Список новостей</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Заголовок</th>
                                <th>Автор</th>
                                <th>Просмотры</th>
                                <th>Статус</th>
                                <th>Дата публикации</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $pagination = getPagination($conn, 'news', 10);
                            $newsList = getNewsList($conn, $pagination['perPage'], $pagination['offset']);

                            foreach ($newsList as $row):
                            ?>
                            <tr>
                                <td data-label="ID"><?= (int)$row['id'] ?></td>
                                <td data-label="Заголовок">
                                    <a href="../news.php?news=<?= e(urlencode((string)$row['slug'])) ?>" target="_blank" rel="noopener noreferrer">
                                        <?= e($row['title']) ?>
                                    </a>
                                </td>
                                <td data-label="Автор"><?= e($row['author']) ?></td>
                                <td data-label="Просмотры"><?= (int)$row['views'] ?></td>
                                <td data-label="Статус">
                                    <span class="status-badge <?= $row['is_published'] ? 'published' : 'draft' ?>">
                                        <?= $row['is_published'] ? 'Опубликовано' : 'Черновик' ?>
                                    </span>
                                </td>
                                <td data-label="Дата публикации"><?= !empty($row['published_at']) ? date('d.m.Y H:i', strtotime((string)$row['published_at'])) : '—' ?></td>
                                <td data-label="Действия">
                                    <div class="action-buttons">
                                        <a href="news.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?= renderAdminActionForm('news.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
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
        $news = [];
        if ($action === 'edit' && $id > 0) {
            $news = getNewsById($conn, $id);
            if (!$news) {
                redirectWithNotification('news.php', 'Новость не найдена', 'error');
            }
        }
        $publishedAtVal = '';
        $rawPub = (string)($news['published_at'] ?? '');
        if ($rawPub !== '' && !str_starts_with($rawPub, '0000-00-00')) {
            $ts = strtotime($rawPub);
            if ($ts !== false && $ts > 0 && (int)date('Y', $ts) > 1970) {
                $publishedAtVal = date('Y-m-d\TH:i', $ts);
            }
        }
        ?>

        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Добавить новую новость' : 'Редактировать новость' ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <div class="form-group">
                        <label for="title">Заголовок *</label>
                        <input type="text" id="title" name="title" value="<?= e($news['title'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="slug">URL (слаг)</label>
                        <input type="text" id="slug" name="slug" value="<?= e($news['slug'] ?? '') ?>" readonly>
                        <small>Генерируется автоматически из заголовка</small>
                    </div>

                    <div class="form-group">
                        <label for="excerpt">Краткое описание</label>
                        <textarea id="excerpt" name="excerpt" rows="3"><?= e($news['excerpt'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="content" style="display: flex; justify-content: space-between; align-items: center;">
                            <span>Содержание *</span>
                            <button type="button" onclick="openArticleBuilder()" style="background: #3b82f6; color: white; border: none; padding: 6px 12px; border-radius: 6px; cursor: pointer;">
                                <i class="fas fa-pen"></i> Редактор блоков
                            </button>
                        </label>
                        <textarea id="content" name="content" rows="10" required><?= e($news['content'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="author">Автор</label>
                            <input type="text" id="author" name="author" value="<?= e($news['author'] ?? '') ?>">
                        </div>

                        <div class="form-group col-md-6">
                            <label for="published_at">Дата публикации</label>
                            <input type="datetime-local" id="published_at" name="published_at" value="<?= e($publishedAtVal) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Обложка новости</label>
                        <div class="image-upload-container">
                            <div class="drop-zone">
                                <?php if (!empty($news['image_path'])): ?>
                                    <img src="../<?= e(ltrim($news['image_path'], '/')) ?>" class="drop-zone__thumb" id="preview-img" alt="Обложка">
                                <?php else: ?>
                                    <span class="drop-zone__prompt">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                        Перетащите обложку новости или кликните для выбора
                                    </span>
                                <?php endif; ?>
                                <input type="file" id="news-image" name="image" class="drop-zone__input" accept="image/*">
                                <input type="hidden" name="existing_image" id="existing_image_input" value="<?= e($news['image_path'] ?? '') ?>">
                            </div>
                            <small class="text-muted">Рекомендуемый размер: 1200×600px, форматы: JPG, PNG, WebP, SVG</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_published" value="1" <?= ($news['is_published'] ?? 1) ? 'checked' : '' ?>>
                            <span>Опубликовать новость</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="news.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div id="articleBuilderModal" class="builder-modal">
    <div class="builder-modal__content">
        <div class="builder-modal__header">
            <h2>Редактор статей</h2>
            <button type="button" class="builder-modal__close" onclick="closeArticleBuilder()">&times;</button>
        </div>
        <div class="builder-modal__body">
            <div class="builder-toolbar">
                <button type="button" class="builder-btn builder-btn-primary" onclick="addTextBlock()">
                    <i class="fas fa-font"></i> Текстовый блок
                </button>
                <button type="button" class="builder-btn builder-btn-primary" onclick="addImageBlock()">
                    <i class="fas fa-image"></i> Блок изображения
                </button>
                <button type="button" class="builder-btn builder-btn-primary" onclick="addSliderBlock()">
                    <i class="fas fa-images"></i> Слайдер
                </button>
                <button type="button" class="builder-btn builder-btn-primary" onclick="addListBlock()">
                    <i class="fas fa-list-ul"></i> Перечисление
                </button>
                <button type="button" class="builder-btn builder-btn-danger" onclick="clearAllBlocks()">
                    <i class="fas fa-trash-alt"></i> Очистить всё
                </button>
                <button type="button" class="builder-btn builder-btn-primary" onclick="generateAndSave()">
                    <i class="fas fa-code"></i> Сохранить и сгенерировать HTML
                </button>
            </div>
            <div id="blocksGrid" class="builder-grid"></div>
        </div>
    </div>
</div>

<script>
    window.isNewArticle = <?= $action === 'add' ? 'true' : 'false' ?>;
</script>
<script src="assets/js/redactor.js?version=<?= e($version_code) ?>"></script>
<script src="assets/js/news.js?version=<?= e($version_code) ?>"></script>
<script src="assets/js/scripts.js?version=<?= e($version_code) ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

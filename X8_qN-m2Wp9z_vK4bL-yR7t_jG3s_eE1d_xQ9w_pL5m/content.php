<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit' && $id > 0) {
    requireValidCsrf('content.php');
    $title = cleanInput($_POST['title'] ?? '');
    $content = cleanText($_POST['content'] ?? '');

    if (updateContentBlock($conn, $id, $title, $content)) {
        logAdminAction($conn, 'content_edit', "Отредактирован блок: {$title}");
        redirectWithNotification('content.php', 'Текстовый блок успешно обновлён', 'success');
    } else {
        redirectWithNotification('content.php', 'Ошибка при обновлении', 'error');
    }
}

$blocks = ($action === 'list') ? getAllContentBlocks($conn) : [];
$currentBlock = ($action === 'edit' && $id > 0) ? getContentBlockById($conn, $id) : null;

if ($action === 'edit' && !$currentBlock) {
    redirectWithNotification('content.php', 'Блок не найден', 'error');
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar"><i class="fas fa-bars" style="display: none;"></i></button>
            <h1 class="header-title">
                <?= $action === 'edit' ? 'Редактирование текстового блока' : 'Текстовые блоки главной страницы' ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
            <div class="card">
                <div class="card-body">
                    <div class="content-blocks-grid">
                        <?php foreach ($blocks as $block): ?>
                        <div class="content-block-card">
                            <div class="block-header">
                                <h4><?= e($block['title'] ?: $block['block_key']) ?></h4>
                                <code class="small text-muted"><?= e($block['block_key']) ?></code>
                            </div>
                            <div class="block-content">
                                <p><?= nl2br(getContentPreview($block['content'] ?? '', 180)) ?></p>
                            </div>
                            <div class="block-actions">
                                <a href="content.php?action=edit&id=<?= (int)$block['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i> Редактировать
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        <?php elseif ($action === 'edit'): ?>
            <div class="card">
                <div class="card-header">
                    <h3><?= e($currentBlock['title'] ?: $currentBlock['block_key']) ?></h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <?= csrfField() ?>
                        <div class="form-group">
                            <label for="title">Название блока в админке</label>
                            <input type="text" id="title" name="title" class="form-control" value="<?= e($currentBlock['title'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="content">Текст на сайте *</label>
                            <textarea id="content" name="content" rows="5" class="form-control" required><?= e($currentBlock['content'] ?? '') ?></textarea>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                            <a href="content.php" class="btn btn-secondary">Отмена</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '31') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

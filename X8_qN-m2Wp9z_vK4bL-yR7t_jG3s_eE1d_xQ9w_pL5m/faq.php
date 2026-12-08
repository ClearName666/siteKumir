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
    requireValidCsrf('faq.php');

    $formData = [
        'question'   => cleanInput($_POST['question'] ?? ''),
        'answer'     => (string)($_POST['answer'] ?? ''),
        'category'   => cleanInput($_POST['category'] ?? 'Общие вопросы'),
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'is_active'  => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($action === 'add') {
        if (addFaq($conn, $formData)) {
            logAdminAction($conn, 'faq_add', 'Добавлен FAQ: ' . safeSubstr($formData['question'], 0, 50));
            redirectWithNotification('faq.php', 'Вопрос добавлен', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateFaq($conn, $id, $formData)) {
            logAdminAction($conn, 'faq_edit', 'Изменен FAQ: ' . safeSubstr($formData['question'], 0, 50));
            redirectWithNotification('faq.php', 'Вопрос обновлен', 'success');
        }
    }
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('faq.php');
    $faq = getFaqById($conn, $id);
    if ($faq && deleteFaq($conn, $id)) {
        logAdminAction($conn, 'faq_delete', 'Удален FAQ: ' . safeSubstr($faq['question'], 0, 50));
        redirectWithNotification('faq.php', 'Вопрос удален', 'success');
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
                <?= $action === 'add' ? 'Добавить вопрос' : ($action === 'edit' ? 'Редактировать вопрос' : 'Вопросы и ответы') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions">
                <a href="faq.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить вопрос
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Список вопросов</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Вопрос</th>
                                <th>Категория</th>
                                <th>Ответ</th>
                                <th>Сортировка</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $pagination = getPagination($conn, 'faq', 10);
                            $faqs = getFaqList($conn, $pagination['perPage'], $pagination['offset']);

                            foreach ($faqs as $row):
                            ?>
                            <tr>
                                <td data-label="ID"><?= (int)$row['id'] ?></td>
                                <td data-label="Вопрос"><?= e($row['question']) ?></td>
                                <td data-label="Категория">
                                    <span class="category-badge"><?= e($row['category']) ?></span>
                                </td>
                                <td data-label="Ответ"><?= e(truncatePlainText($row['answer'] ?? '', 50)) ?></td>
                                <td data-label="Сортировка"><?= (int)$row['sort_order'] ?></td>
                                <td data-label="Статус">
                                    <span class="status-badge <?= $row['is_active'] ? 'active' : 'inactive' ?>">
                                        <?= $row['is_active'] ? 'Активен' : 'Неактивен' ?>
                                    </span>
                                </td>
                                <td data-label="Действия">
                                    <div class="action-buttons">
                                        <a href="faq.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?= renderAdminActionForm('faq.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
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
            $faq = ($action === 'edit' && $id > 0) ? getFaqById($conn, $id) : [];
            if ($action === 'edit' && !$faq) {
                redirectWithNotification('faq.php', 'Не найден', 'error');
            }
            $defaultCategories = [
                'Общие вопросы', 'Технические вопросы', 'Финансовые вопросы',
                'Монтаж и настройка', 'Техническое обслуживание', 'Обучение и поддержка',
                'Программное обеспечение', 'Оборудование', 'Поддержка', 'Документация',
            ];
            $currentCat = (string)($faq['category'] ?? '');
            if ($currentCat !== '' && !in_array($currentCat, $defaultCategories, true)) {
                array_unshift($defaultCategories, $currentCat);
            }
        ?>

        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Добавить новый вопрос' : 'Редактировать вопрос' ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrfField() ?>
                    <div class="form-group">
                        <label for="category">Категория</label>
                        <select id="category" name="category" class="form-control" required>
                            <?php foreach ($defaultCategories as $catOption): ?>
                                <option value="<?= e($catOption) ?>" <?= $currentCat === $catOption ? 'selected' : '' ?>><?= e($catOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="question">Вопрос *</label>
                        <textarea id="question" name="question" rows="2" class="form-control" required><?= e($faq['question'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="answer">Ответ *</label>
                        <textarea id="answer" name="answer" rows="6" class="form-control" required><?= e($faq['answer'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?= (int)($faq['sort_order'] ?? 0) ?>">
                        </div>

                        <div class="form-group col-md-6">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_active" value="1" <?= ($faq['is_active'] ?? 1) ? 'checked' : '' ?>>
                                <span>Активный вопрос</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="faq.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '28') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

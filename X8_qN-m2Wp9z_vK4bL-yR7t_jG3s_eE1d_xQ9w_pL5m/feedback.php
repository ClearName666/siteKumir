<?php

require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'admin')) {
    redirectWithNotification('index.php', 'Недостаточно прав для доступа к этой странице', 'error');
}

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id > 0) {
    requireValidCsrf('feedback.php');

    if ($action === 'read') {
        if (markFeedbackAsRead($conn, $id)) {
            logAdminAction($conn, 'feedback_read', "Обращение ID {$id} помечено как прочитанное");
            redirectWithNotification('feedback.php', 'Обращение помечено как прочитанное', 'success');
        }
    } elseif ($action === 'delete') {
        if (deleteFeedback($conn, $id)) {
            logAdminAction($conn, 'feedback_delete', "Удалено обращение ID {$id}");
            redirectWithNotification('feedback.php', 'Обращение успешно удалено', 'success');
        } else {
            redirectWithNotification('feedback.php', 'Ошибка при удалении', 'error');
        }
    }
}

$feedbacks = getAllFeedback($conn);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar" style="display: none;">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="header-title">Обращения с сайта</h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <div class="card">
            <div class="card-header">
                <h3>Список входящих сообщений</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Отправитель</th>
                                <th>Контакты</th>
                                <th>Тема</th>
                                <th>Сообщение</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($feedbacks)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center;">Сообщений пока нет</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($feedbacks as $item): ?>
                                    <tr class="<?= !$item['is_read'] ? 'unread-row' : '' ?>">
                                        <td data-label="Дата" style="white-space: nowrap;">
                                            <?= date('d.m.Y H:i', strtotime((string)$item['created_at'])) ?>
                                        </td>

                                        <td data-label="Отправитель">
                                            <strong><?= e($item['name']) ?></strong>
                                        </td>

                                        <td data-label="Контакты">
                                            <small>
                                                <i class="fas fa-envelope"></i> <?= e($item['email']) ?><br>
                                                <i class="fas fa-phone"></i> <?= e($item['phone'] ?: '-') ?>
                                            </small>
                                        </td>

                                        <td data-label="Тема"><?= e($item['subject'] ?: 'Не указана') ?></td>

                                        <td data-label="Сообщение">
                                            <div style="font-size: 0.9em;">
                                                <?= nl2br(e($item['message'])) ?>
                                            </div>
                                        </td>

                                        <td data-label="Статус">
                                            <span class="status-badge <?= $item['is_read'] ? 'active' : 'inactive' ?>">
                                                <?= $item['is_read'] ? '<i class="fas fa-check-circle"></i> Прочитано' : '<i class="fas fa-clock"></i> Новое' ?>
                                            </span>
                                        </td>

                                        <td data-label="Действия">
                                            <div class="action-buttons">
                                                <?php if (!$item['is_read']): ?>
                                                    <?= renderAdminActionForm('feedback.php?action=read&id=' . (int)$item['id'], '<i class="fas fa-check"></i>', 'btn btn-sm btn-edit', 'Пометить прочитанным') ?>
                                                <?php endif; ?>
                                                <?= renderAdminActionForm('feedback.php?action=delete&id=' . (int)$item['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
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
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '28') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

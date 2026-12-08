<?php

require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав для доступа к этой странице', 'error');
}

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('requests.php');
    if (deleteProductRequest($conn, $id)) {
        redirectWithNotification('requests.php', 'Заявка успешно удалена', 'success');
    } else {
        redirectWithNotification('requests.php', 'Ошибка при удалении или заявка не найдена', 'error');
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
            <h1 class="header-title">Заявки на коммерческие предложения</h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <div class="card">
            <div class="card-header">
                <h3>Список активных запросов</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>Дата</th>
                                <th>Товар</th>
                                <th>Клиент</th>
                                <th>Контакты</th>
                                <th>Кол-во</th>
                                <th>Сообщение</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $pagination = getPagination($conn, 'product_requests', 10);
                            $result = getProductRequests($conn, $pagination['perPage'], $pagination['offset']);

                            if (!$result || $result->num_rows === 0): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 20px;">Заявок пока нет</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td data-label="Дата" style="font-size: 0.85rem;">
                                        <strong><?= date('d.m.Y', strtotime((string)$row['created_at'])) ?></strong><br>
                                        <?= date('H:i', strtotime((string)$row['created_at'])) ?>
                                    </td>

                                    <td data-label="Товар">
                                        <span class="category-badge" style="background: #f1f4f9; color: #333; border: 1px solid #ddd;">
                                            <?= e($row['product_name']) ?>
                                        </span>
                                    </td>

                                    <td data-label="Клиент">
                                        <strong><?= e($row['name']) ?></strong>
                                    </td>

                                    <td data-label="Контакты">
                                        <i class="fas fa-phone-alt" style="font-size: 0.7rem;"></i> <?= e($row['phone']) ?><br>
                                        <i class="fas fa-envelope" style="font-size: 0.7rem;"></i> <small><?= e($row['email']) ?></small>
                                    </td>

                                    <td data-label="Кол-во">
                                        <?= (int)$row['quantity'] ?> шт.
                                    </td>

                                    <td data-label="Сообщение">
                                        <div style="max-width: 200px; font-size: 0.9rem; color: #666;">
                                            <?= nl2br(e($row['message'])) ?>
                                        </div>
                                    </td>

                                    <td data-label="Действия">
                                        <div class="action-buttons">
                                            <?= renderAdminActionForm('requests.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?= generatePaginationLinks($pagination) ?>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '28') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

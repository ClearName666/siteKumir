<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'admin')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_logs'])) {
    requireValidCsrf('logs.php');
    $days = (int)($_POST['days'] ?? 0);
    if ($days > 0 && clearOldLogs($conn, $days)) {
        logAdminAction($conn, 'logs_clear', "Очищены логи старше {$days} дней");
        redirectWithNotification('logs.php', 'Логи успешно очищены', 'success');
    }
}

$filters = [
    'admin_id'  => $_GET['admin_id'] ?? '',
    'action'    => cleanInput($_GET['action'] ?? ''),
    'date_from' => cleanInput($_GET['date_from'] ?? ''),
    'date_to'   => cleanInput($_GET['date_to'] ?? ''),
];

$admins = getAdminsList($conn);
$logsResult = getAdminLogs($conn, $filters);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="header-title">Логи действий</h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <div class="card mb-4">
            <div class="card-header">
                <h3><i class="fas fa-filter"></i> Фильтры</h3>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="row">
                    <div class="form-group col-md-3">
                        <label for="admin_id">Администратор</label>
                        <select id="admin_id" name="admin_id" class="form-control">
                            <option value="">Все администраторы</option>
                            <?php foreach ($admins as $adm): ?>
                            <option value="<?= (int)$adm['id'] ?>" <?= ((string)$filters['admin_id'] === (string)$adm['id']) ? 'selected' : '' ?>>
                                <?= e($adm['username']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group col-md-3">
                        <label for="action">Действие</label>
                        <input type="text" id="action" name="action" class="form-control" value="<?= e($filters['action']) ?>" placeholder="Например: login">
                    </div>

                    <div class="form-group col-md-2">
                        <label for="date_from">Дата с</label>
                        <input type="date" id="date_from" name="date_from" class="form-control" value="<?= e($filters['date_from']) ?>">
                    </div>

                    <div class="form-group col-md-2">
                        <label for="date_to">Дата по</label>
                        <input type="date" id="date_to" name="date_to" class="form-control" value="<?= e($filters['date_to']) ?>">
                    </div>

                    <div class="form-group col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-search"></i> Применить
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3>Журнал действий</h3>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Время</th>
                                <th>Администратор</th>
                                <th>Действие</th>
                                <th>Описание</th>
                                <th>IP-адрес</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($logsResult): ?>
                                <?php while ($row = $logsResult->fetch_assoc()): ?>
                                <tr>
                                    <td data-label="ID"><?= (int)$row['id'] ?></td>
                                    <td data-label="Время">
                                        <?= date('d.m.Y', strtotime((string)$row['created_at'])) ?><br>
                                        <small class="text-muted"><?= date('H:i:s', strtotime((string)$row['created_at'])) ?></small>
                                    </td>
                                    <td data-label="Администратор">
                                        <?php if (!empty($row['username'])): ?>
                                            <strong><?= e($row['username']) ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted">Система</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Действие">
                                        <span class="badge badge-action badge-<?= e(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$row['action'])) ?>">
                                            <?= e($row['action']) ?>
                                        </span>
                                    </td>
                                    <td data-label="Описание"><?= e($row['description'] ?: '—') ?></td>
                                    <td data-label="IP-адрес"><code><?= e($row['ip_address']) ?></code></td>
                                </tr>
                                <?php endwhile; ?>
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

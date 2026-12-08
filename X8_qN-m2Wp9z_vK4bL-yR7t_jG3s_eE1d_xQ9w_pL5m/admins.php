<?php

require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'superadmin')) {
    redirectWithNotification('index.php', 'Недостаточно прав для доступа к этой странице', 'error');
}

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('admins.php');

    $username = cleanInput($_POST['username'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');
    $role = cleanInput($_POST['role'] ?? 'admin');
    $allowedRoles = ['editor', 'admin', 'superadmin'];
    if (!in_array($role, $allowedRoles, true)) {
        $role = 'editor';
    }

    if ($username === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        redirectWithNotification("admins.php?action={$action}&id={$id}", 'Укажите корректные имя пользователя и Email', 'error');
    }

    if (!isAdminUnique($conn, $username, $email, $id)) {
        redirectWithNotification("admins.php?action={$action}&id={$id}", 'Пользователь с таким логином или Email уже существует', 'error');
    }

    $data = [
        'username'  => $username,
        'email'     => $email,
        'full_name' => cleanInput($_POST['full_name'] ?? ''),
        'role'      => $role,
        'is_active' => isset($_POST['is_active']) ? 1 : 0,
        'password'  => $password,
    ];

    if ($action === 'add') {
        if ($password === '' || strlen($password) < 6 || $password !== $passwordConfirm) {
            redirectWithNotification('admins.php?action=add', 'Пароль должен быть не короче 6 символов и совпадать с подтверждением', 'error');
        }
        if (addAdmin($conn, $data)) {
            logAdminAction($conn, 'admin_add', "Добавлен: {$username}");
            redirectWithNotification('admins.php', 'Админ добавлен', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if ($password !== '' && (strlen($password) < 6 || $password !== $passwordConfirm)) {
            redirectWithNotification("admins.php?action=edit&id={$id}", 'Пароли не совпадают или слишком короткие', 'error');
        }
        if (updateAdmin($conn, $id, $data)) {
            logAdminAction($conn, 'admin_edit', "Обновлен: {$username}");
            redirectWithNotification('admins.php', 'Данные обновлены', 'success');
        }
    }
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('admins.php');

    if ($id === (int)$_SESSION['admin_id']) {
        redirectWithNotification('admins.php', 'Нельзя удалить собственный аккаунт', 'error');
    }

    $adminInfo = getAdminById($conn, $id);
    if ($adminInfo && deleteAdmin($conn, $id)) {
        logAdminAction($conn, 'admin_delete', 'Удален: ' . ($adminInfo['username'] ?? $id));
        redirectWithNotification('admins.php', 'Удалено', 'success');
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
                <?= $action === 'add' ? 'Добавить администратора' : ($action === 'edit' ? 'Редактировать администратора' : 'Администраторы') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions">
                <a href="admins.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить администратора
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Список администраторов</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Имя пользователя</th>
                                <th>Email</th>
                                <th>Полное имя</th>
                                <th>Роль</th>
                                <th>Статус</th>
                                <th>Последний вход</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $admins = getAllAdmins($conn);
                            $roleNames = [
                                'superadmin' => 'Супер-админ',
                                'admin'      => 'Администратор',
                                'editor'     => 'Редактор',
                            ];
                            foreach ($admins as $adminRow):
                            ?>
                            <tr>
                                <td data-label="ID"><?= (int)$adminRow['id'] ?></td>

                                <td data-label="Имя пользователя">
                                    <strong><?= e($adminRow['username']) ?></strong>
                                    <?php if ((int)$adminRow['id'] === (int)$_SESSION['admin_id']): ?>
                                    <span class="badge badge-primary ml-2">Вы</span>
                                    <?php endif; ?>
                                </td>

                                <td data-label="Email"><?= e($adminRow['email']) ?></td>
                                <td data-label="Полное имя"><?= e($adminRow['full_name'] ?: '—') ?></td>

                                <td data-label="Роль">
                                    <span class="role-badge role-<?= e($adminRow['role']) ?>">
                                        <?= e($roleNames[$adminRow['role']] ?? $adminRow['role']) ?>
                                    </span>
                                </td>

                                <td data-label="Статус">
                                    <span class="status-badge <?= $adminRow['is_active'] ? 'active' : 'inactive' ?>">
                                        <?= $adminRow['is_active'] ? 'Активен' : 'Неактивен' ?>
                                    </span>
                                </td>

                                <td data-label="Последний вход">
                                    <?= !empty($adminRow['last_login']) ? date('d.m.Y H:i', strtotime((string)$adminRow['last_login'])) : '—' ?>
                                </td>

                                <td data-label="Действия">
                                    <div class="action-buttons">
                                        <a href="admins.php?action=edit&id=<?= (int)$adminRow['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if ((int)$adminRow['id'] !== (int)$_SESSION['admin_id']): ?>
                                            <?= renderAdminActionForm('admins.php?action=delete&id=' . (int)$adminRow['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
                                        <?php endif; ?>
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
        $adminData = [];
        if ($action === 'edit' && $id > 0) {
            $adminData = getAdminById($conn, $id);
            if (!$adminData) {
                redirectWithNotification('admins.php', 'Администратор не найден', 'error');
            }
        }
        ?>

        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Добавить нового администратора' : 'Редактировать администратора' ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrfField() ?>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="username">Имя пользователя *</label>
                            <input type="text" id="username" name="username" value="<?= e($adminData['username'] ?? '') ?>" required>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="email">Email *</label>
                            <input type="email" id="email" name="email" value="<?= e($adminData['email'] ?? '') ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="full_name">Полное имя</label>
                        <input type="text" id="full_name" name="full_name" value="<?= e($adminData['full_name'] ?? '') ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="role">Роль *</label>
                            <select id="role" name="role" required>
                                <option value="editor" <?= ($adminData['role'] ?? '') === 'editor' ? 'selected' : '' ?>>Редактор</option>
                                <option value="admin" <?= ($adminData['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Администратор</option>
                                <option value="superadmin" <?= ($adminData['role'] ?? '') === 'superadmin' ? 'selected' : '' ?>>Супер-администратор</option>
                            </select>
                        </div>

                        <div class="form-group col-md-6">
                            <label class="checkbox-label">
                                <input type="checkbox" name="is_active" value="1" <?= ($adminData['is_active'] ?? 1) ? 'checked' : '' ?>>
                                <span>Активный аккаунт</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="password"><?= $action === 'add' ? 'Пароль *' : 'Новый пароль' ?></label>
                            <input type="password" id="password" name="password" autocomplete="new-password" <?= $action === 'add' ? 'required' : '' ?>>
                            <?php if ($action === 'edit'): ?>
                            <small>Оставьте пустым, если не хотите менять пароль</small>
                            <?php endif; ?>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="password_confirm">Подтверждение пароля</label>
                            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" <?= $action === 'add' ? 'required' : '' ?>>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="admins.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/admin.js?version=<?= e($version_code ?? '28') ?>"></script>
<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '28') ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

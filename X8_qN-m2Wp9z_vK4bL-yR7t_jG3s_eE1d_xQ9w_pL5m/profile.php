<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);
$admin = getCurrentAdmin($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['change_password'])) {
    requireValidCsrf('profile.php');

    $fullName = cleanInput($_POST['full_name'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        redirectWithNotification('profile.php', 'Укажите корректный Email', 'error');
    }

    if (isEmailTaken($conn, $email, (int)$admin['id'])) {
        redirectWithNotification('profile.php', 'Пользователь с таким email уже существует', 'error');
    }

    if (updateAdminProfile($conn, (int)$admin['id'], $fullName, $email)) {
        logAdminAction($conn, 'profile_update', 'Обновлен профиль администратора');
        redirectWithNotification('profile.php', 'Профиль успешно обновлен', 'success');
    } else {
        redirectWithNotification('profile.php', 'Ошибка при обновлении профиля', 'error');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    requireValidCsrf('profile.php');

    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (!password_verify($currentPassword, $admin['password_hash'])) {
        redirectWithNotification('profile.php', 'Неверный текущий пароль', 'error');
    }

    if ($newPassword !== $confirmPassword || strlen($newPassword) < 6) {
        redirectWithNotification('profile.php', 'Ошибка в новом пароле или его подтверждении (минимум 6 символов)', 'error');
    }

    if (updateAdminPassword($conn, (int)$admin['id'], $newPassword)) {
        session_regenerate_id(true);
        logAdminAction($conn, 'password_change', 'Изменен пароль администратора');
        redirectWithNotification('profile.php', 'Пароль успешно изменен', 'success');
    }
}

$stats_admin = getAdminStats($conn, (int)$admin['id']);
$avatarChar = safeSubstr((string)($admin['username'] ?? 'A'), 0, 1);
$avatarUpper = function_exists('mb_strtoupper') ? mb_strtoupper($avatarChar, 'UTF-8') : strtoupper($avatarChar);
$roleNames = [
    'superadmin' => 'Супер-администратор',
    'admin'      => 'Администратор',
    'editor'     => 'Редактор',
];
$roleTitle = $roleNames[$admin['role']] ?? $admin['role'];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar" style="display: none;">
                <i class="fas fa-bars"></i>
            </button>
            <h1 class="header-title">Мой профиль</h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-circle"></i> Информация о профиле</h3>
                    </div>
                    <div class="card-body text-center">
                        <div class="profile-avatar mb-3">
                            <div class="avatar-large"><?= e($avatarUpper) ?></div>
                        </div>

                        <h4><?= e($admin['full_name'] ?: $admin['username']) ?></h4>
                        <p class="text-muted">@<?= e($admin['username']) ?></p>

                        <div class="profile-info mt-4">
                            <div class="info-item">
                                <i class="fas fa-envelope"></i>
                                <span><?= e($admin['email']) ?></span>
                            </div>

                            <div class="info-item">
                                <i class="fas fa-user-tag"></i>
                                <span><?= e($roleTitle) ?></span>
                            </div>

                            <div class="info-item">
                                <i class="fas fa-calendar-alt"></i>
                                <span>Регистрация: <?= date('d.m.Y', strtotime((string)$admin['created_at'])) ?></span>
                            </div>

                            <?php if (!empty($stats_admin['last_login'])): ?>
                            <div class="info-item">
                                <i class="fas fa-sign-in-alt"></i>
                                <span>Последний вход: <?= date('d.m.Y H:i', strtotime((string)$stats_admin['last_login'])) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-bar"></i> Статистика</h3>
                    </div>
                    <div class="card-body">
                        <div class="stats-list">
                            <div class="stat-item">
                                <div class="stat-value"><?= (int)$stats_admin['actions'] ?></div>
                                <div class="stat-label">Всего действий</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?= (int)$stats_admin['logins'] ?></div>
                                <div class="stat-label">Входов в систему</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?= $admin['is_active'] ? 'Активен' : 'Неактивен' ?></div>
                                <div class="stat-label">Статус аккаунта</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-edit"></i> Редактирование профиля</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <?= csrfField() ?>
                            <div class="form-group">
                                <label for="username">Имя пользователя</label>
                                <input type="text" id="username" class="form-control" value="<?= e($admin['username']) ?>" disabled>
                                <small class="text-muted">Имя пользователя нельзя изменить</small>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="full_name">Полное имя</label>
                                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($admin['full_name'] ?? '') ?>">
                                </div>

                                <div class="form-group col-md-6">
                                    <label for="email">Email *</label>
                                    <input type="email" id="email" name="email" class="form-control" value="<?= e($admin['email']) ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="role">Роль</label>
                                <input type="text" id="role" class="form-control" value="<?= e($roleTitle) ?>" disabled>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Сохранить изменения
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="assets/js/scripts.js?version=<?= e($version_code ?? '28') ?>"></script>

<?php
require_once __DIR__ . '/assets/css/profile.php';
require_once __DIR__ . '/includes/footer.php';
?>

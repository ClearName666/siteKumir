<?php
$admin = getCurrentAdmin($conn);
$avatarChar = safeSubstr((string)($admin['username'] ?? 'A'), 0, 1);
$avatarUpper = function_exists('mb_strtoupper') ? mb_strtoupper($avatarChar, 'UTF-8') : strtoupper($avatarChar);
$roleLabel = match ((string)($admin['role'] ?? '')) {
    'superadmin' => 'Супер-администратор',
    'editor'     => 'Редактор',
    default      => 'Администратор',
};
?>

<div class="header-right">
    <div class="user-menu">
        <div class="user-avatar">
            <?= e($avatarUpper) ?>
        </div>
        <div class="user-info">
            <h4><?= e($admin['full_name'] ?: ($admin['username'] ?? '')) ?></h4>
            <span><?= e($roleLabel) ?></span>
        </div>
        <div class="user-dropdown">
            <a href="profile.php" class="dropdown-item">
                <i class="fas fa-user"></i>
                <span>Профиль</span>
            </a>
            <?php if (hasPermission($conn, 'admin')): ?>
            <a href="settings.php" class="dropdown-item">
                <i class="fas fa-cog"></i>
                <span>Настройки</span>
            </a>
            <?php endif; ?>
            <div class="dropdown-divider"></div>
            <a href="logout.php?csrf_token=<?= e(urlencode(getCsrfToken())) ?>" class="dropdown-item">
                <i class="fas fa-sign-out-alt"></i>
                <span>Выйти</span>
            </a>
        </div>
    </div>
</div>

<?php
$sidebarStats = getDashboardStats($conn);
$current_page = basename((string)($_SERVER['PHP_SELF'] ?? ''));
$sidebarLogo = ltrim((string)getSetting($conn, 'logo_path', ''), '/');
?>

<!-- Сайдбар -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="/" class="sidebar-logo">
            <img src="../<?= e($sidebarLogo) ?>" alt="Логотип">
            <div class="logo-text">
                <h2>НТЦ КУМИР</h2>
                <span>Админ-панель</span>
            </div>
        </a>
    </div>
    <nav class="sidebar-menu">
        <div class="menu-title">Главная</div>
        <a href="index.php" class="menu-item <?= ($current_page === 'index.php') ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Дашборд</span>
        </a>

        <div class="menu-title">Взаимодействие</div>
        <a href="feedback.php" class="menu-item <?= ($current_page === 'feedback.php') ? 'active' : '' ?>">
            <i class="fas fa-envelope"></i>
            <span>Обращения</span>
            <?php if ($sidebarStats['feedback_new'] > 0): ?>
                <span class="menu-badge" style="background: #e74c3c;"><?= (int)$sidebarStats['feedback_new'] ?></span>
            <?php else: ?>
                <span class="menu-badge"><?= (int)$sidebarStats['feedback'] ?></span>
            <?php endif; ?>
        </a>

        <a href="requests.php" class="menu-item <?= ($current_page === 'requests.php') ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>Заявки на КП</span>
            <?php if ($sidebarStats['requests_new'] > 0): ?>
                <span class="menu-badge" style="background: #e67e22;"><?= (int)$sidebarStats['requests_new'] ?></span>
            <?php else: ?>
                <span class="menu-badge"><?= (int)$sidebarStats['requests'] ?></span>
            <?php endif; ?>
        </a>

        <div class="menu-title">Контент</div>
        <a href="content.php" class="menu-item <?= ($current_page === 'content.php') ? 'active' : '' ?>">
            <i class="fas fa-file-alt"></i>
            <span>Текстовые блоки</span>
        </a>
        <a href="advantages.php" class="menu-item <?= ($current_page === 'advantages.php') ? 'active' : '' ?>">
            <i class="fas fa-shield-alt"></i>
            <span>Преимущества</span>
        </a>
        <a href="cooperation.php" class="menu-item <?= ($current_page === 'cooperation.php') ? 'active' : '' ?>">
            <i class="fas fa-handshake"></i>
            <span>Сотрудничество</span>
        </a>
        <a href="terms.php" class="menu-item <?= ($current_page === 'terms.php') ? 'active' : '' ?>">
            <i class="fas fa-book"></i>
            <span>Справочник терминов</span>
        </a>
        <a href="solutions.php" class="menu-item <?= ($current_page === 'solutions.php') ? 'active' : '' ?>">
            <i class="fas fa-layer-group"></i>
            <span>Готовые решения</span>
        </a>
        <a href="guides.php" class="menu-item <?= ($current_page === 'guides.php') ? 'active' : '' ?>">
            <i class="fas fa-book-open"></i>
            <span>Инструкции</span>
        </a>
        <a href="offices.php" class="menu-item <?= ($current_page === 'offices.php') ? 'active' : '' ?>">
            <i class="fas fa-building"></i>
            <span>Офисы</span>
        </a>
        <a href="articles.php" class="menu-item <?= ($current_page === 'articles.php') ? 'active' : '' ?>">
            <i class="fas fa-newspaper"></i>
            <span>Статьи</span>
            <span class="menu-badge"><?= (int)$sidebarStats['articles'] ?></span>
        </a>
        <a href="news.php" class="menu-item <?= ($current_page === 'news.php') ? 'active' : '' ?>">
            <i class="fas fa-bullhorn"></i>
            <span>Новости</span>
            <span class="menu-badge"><?= (int)$sidebarStats['news'] ?></span>
        </a>
        <a href="faq.php" class="menu-item <?= ($current_page === 'faq.php') ? 'active' : '' ?>">
            <i class="fas fa-question-circle"></i>
            <span>Вопрос-ответ</span>
            <span class="menu-badge"><?= (int)$sidebarStats['faq'] ?></span>
        </a>

        <div class="menu-title">Товары</div>
        <a href="categories.php" class="menu-item <?= ($current_page === 'categories.php') ? 'active' : '' ?>">
            <i class="fas fa-tags"></i>
            <span>Категории</span>
        </a>
        <a href="products.php" class="menu-item <?= ($current_page === 'products.php') ? 'active' : '' ?>">
            <i class="fas fa-box"></i>
            <span>Товары</span>
            <span class="menu-badge"><?= (int)$sidebarStats['products'] ?></span>
        </a>

        <div class="menu-title">Настройки</div>
        <a href="settings.php" class="menu-item <?= ($current_page === 'settings.php') ? 'active' : '' ?>">
            <i class="fas fa-cog"></i>
            <span>Настройки сайта</span>
        </a>
        <a href="images.php" class="menu-item <?= ($current_page === 'images.php') ? 'active' : '' ?>">
            <i class="fas fa-images"></i>
            <span>Изображения</span>
        </a>
        <a href="menu.php" class="menu-item <?= ($current_page === 'menu.php') ? 'active' : '' ?>">
            <i class="fas fa-bars"></i>
            <span>Меню</span>
        </a>
        <a href="contacts.php" class="menu-item <?= ($current_page === 'contacts.php') ? 'active' : '' ?>">
            <i class="fas fa-address-book"></i>
            <span>Контакты</span>
        </a>

        <div class="menu-title">Система</div>
        <a href="admins.php" class="menu-item <?= ($current_page === 'admins.php') ? 'active' : '' ?>">
            <i class="fas fa-users-cog"></i>
            <span>Администраторы</span>
            <span class="menu-badge"><?= (int)$sidebarStats['admins'] ?></span>
        </a>
        <a href="logs.php" class="menu-item <?= ($current_page === 'logs.php') ? 'active' : '' ?>">
            <i class="fas fa-history"></i>
            <span>Логи</span>
        </a>
    </nav>
</aside>

<link rel="stylesheet" href="assets/css/mobile-menu.css?version=<?= e($version_code ?? '28') ?>">
<script src="assets/js/setPositionScroll.js?version=<?= e($version_code ?? '28') ?>"></script>
<script src="assets/js/mobile-menu.js?version=<?= e($version_code ?? '28') ?>"></script>

<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear_cache') {
    header('Content-Type: application/json; charset=UTF-8');

    if (!verifyCsrfToken()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Ошибка безопасности (CSRF)'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $result = clearCache($conn);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);
    exit;
}

$csrfToken = getCsrfToken();
$cacheStats = $cache->getStats();
$admin = getCurrentAdmin($conn);
$stats = getDashboardStats($conn);
$recentLogs = hasPermission($conn, 'superadmin') ? getRecentAdminLogs($conn, 10) : [];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar"><i class="fas fa-bars" style="display: none;"></i></button>
            <h1 class="header-title">Дашборд</h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <section class="welcome-section">
            <div class="welcome-header">
                <div class="welcome-text">
                    <h1>Добро пожаловать, <?= e($admin['username'] ?? '') ?>!</h1>
                    <p>Управляйте контентом и настройками вашего сайта</p>
                </div>
                <div class="welcome-icon"><i class="fas fa-crown"></i></div>
            </div>
        </section>

        <div class="stats-grid">
            <?php
            $cards = [
                ['icon' => 'fa-newspaper',       'title' => 'Статьи',    'val' => $stats['articles'],   'href' => 'articles.php'],
                ['icon' => 'fa-bullhorn',        'title' => 'Новости',   'val' => $stats['news'],       'href' => 'news.php'],
                ['icon' => 'fa-box',             'title' => 'Товары',    'val' => $stats['products'],   'href' => 'products.php'],
                ['icon' => 'fa-question-circle', 'title' => 'Вопросы',   'val' => $stats['faq'],        'href' => 'faq.php'],
                ['icon' => 'fa-tags',            'title' => 'Категории', 'val' => $stats['categories'], 'href' => 'categories.php'],
                ['icon' => 'fa-users',           'title' => 'Админы',    'val' => $stats['admins'],     'href' => 'admins.php'],
            ];
            foreach ($cards as $card): ?>
                <a style="text-decoration: none;" href="<?= e($card['href']) ?>" class="stat-card-link">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-icon">
                                <i class="fas <?= e($card['icon']) ?>"></i>
                            </div>
                            <div class="stat-title"><?= e($card['title']) ?></div>
                        </div>
                        <div class="stat-value"><?= (int)$card['val'] ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Быстрые действия -->
        <section class="quick-actions">
            <h2 class="section-title">
                <i class="fas fa-bolt"></i>
                Быстрые действия
            </h2>

            <div class="actions-grid">
                <a href="articles.php?action=add" class="action-btn">
                    <div class="action-icon"><i class="fas fa-plus"></i></div>
                    <div class="action-text">
                        <h4>Добавить статью</h4>
                        <p>Создать новую статью</p>
                    </div>
                </a>

                <a href="news.php?action=add" class="action-btn">
                    <div class="action-icon"><i class="fas fa-plus"></i></div>
                    <div class="action-text">
                        <h4>Добавить новость</h4>
                        <p>Опубликовать новость</p>
                    </div>
                </a>

                <a href="products.php?action=add" class="action-btn">
                    <div class="action-icon"><i class="fas fa-plus"></i></div>
                    <div class="action-text">
                        <h4>Добавить товар</h4>
                        <p>Добавить новый товар</p>
                    </div>
                </a>

                <a href="faq.php?action=add" class="action-btn">
                    <div class="action-icon"><i class="fas fa-plus"></i></div>
                    <div class="action-text">
                        <h4>Добавить вопрос</h4>
                        <p>Добавить новый FAQ</p>
                    </div>
                </a>

                <button type="button" onclick="clearSiteCache()" class="action-btn" id="clearCacheBtn">
                    <div class="action-icon"><i class="fas fa-broom"></i></div>
                    <div class="action-text">
                        <h4>Очистить кэш</h4>
                        <p>Файлов: <?= (int)$cacheStats ?></p>
                    </div>
                </button>
            </div>
        </section>

        <?php if (hasPermission($conn, 'superadmin')): ?>
            <section class="recent-activity">
                <h2 class="section-title"><i class="fas fa-history"></i> Последние действия</h2>
                <div class="activity-list">
                    <?php if (!empty($recentLogs)): ?>
                        <?php foreach ($recentLogs as $log): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas <?= e(getLogIcon((string)$log['action'])) ?>"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title"><?= e($log['username'] ?? 'Система') ?></div>
                                    <div class="activity-desc"><?= e($log['description'] ?: $log['action']) ?></div>
                                </div>
                                <div class="activity-time"><?= date('d.m.Y H:i', strtotime((string)$log['created_at'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Нет последних действий</p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/scripts.js?version=<?= e($version_code ?? '28') ?>"></script>
<script>
async function clearSiteCache() {
    if (!confirm('Вы уверены, что хотите очистить кэш?')) {
        return;
    }

    const btn = document.getElementById('clearCacheBtn');
    if (btn) {
        btn.style.opacity = '0.6';
        btn.disabled = true;
    }

    try {
        const response = await fetch(window.location.href, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'clear_cache',
                csrf_token: <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
            })
        });
        const data = await response.json();

        if (data.success) {
            window.AdminPanel?.showNotification(data.message || 'Кэш успешно очищен!', 'success');
            setTimeout(() => location.reload(), 600);
        } else {
            window.AdminPanel?.showNotification('Ошибка: ' + (data.message || 'Неизвестная ошибка'), 'error');
        }
    } catch {
        window.AdminPanel?.showNotification('Ошибка соединения с сервером', 'error');
    } finally {
        if (btn) {
            btn.style.opacity = '1';
            btn.disabled = false;
        }
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

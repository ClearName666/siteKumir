<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

$allowedIcons = [
    'doc'        => 'Документ и карандаш (Заявка)',
    'search'     => 'Лупа (Аудит / Анализ)',
    'bulb'       => 'Лампочка (Решение / Идея)',
    'gear'       => 'Шестерёнка (Внедрение / Настройка)',
    'support'    => 'Гарнитура (Поддержка)',
    'supplier'   => '3D-коробка (Для поставщиков)',
    'integrator' => 'Шестерёнка с сетью (Для интеграторов)',
    'shield'     => 'Щит с галочкой (Надёжность)',
];

$allowedSlots = [
    'left'  => 'Слева (колонка поставщиков)',
    'right' => 'Справа (колонка интеграторов)',
    'auto'  => 'Автоматически',
];

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);
$presetType = ((string)($_GET['type'] ?? 'step') === 'card') ? 'card' : 'step';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('cooperation.php');

    $itemType = ((string)($_POST['item_type'] ?? 'step') === 'card') ? 'card' : 'step';
    $cardSlot = (string)($_POST['card_slot'] ?? 'auto');
    if (!array_key_exists($cardSlot, $allowedSlots)) {
        $cardSlot = 'auto';
    }

    $iconKey = (string)($_POST['icon_key'] ?? ($itemType === 'card' ? 'supplier' : 'doc'));
    if (!array_key_exists($iconKey, $allowedIcons)) {
        $iconKey = $itemType === 'card' ? 'supplier' : 'doc';
    }

    $title = safeSubstr(cleanInput($_POST['title'] ?? ''), 0, 250);
    if ($title === '') {
        redirectWithNotification("cooperation.php?action={$action}&id={$id}&type={$itemType}", 'Укажите название элемента', 'error');
    }

    $data = [
        'item_type'    => $itemType,
        'card_slot'    => $itemType === 'card' ? $cardSlot : 'auto',
        'badge_num'    => $itemType === 'step' ? safeSubstr(cleanInput($_POST['badge_num'] ?? ''), 0, 12) : '',
        'title'        => $title,
        'subtitle'     => safeSubstr(cleanText($_POST['subtitle'] ?? ''), 0, 500),
        'bullets_text' => $itemType === 'card' ? safeSubstr(cleanText($_POST['bullets_text'] ?? ''), 0, 4000) : '',
        'icon_key'     => $iconKey,
        'sort_order'   => (int)($_POST['sort_order'] ?? 0),
        'is_active'    => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($action === 'add') {
        if (addCooperationItem($conn, $data)) {
            logAdminAction($conn, 'cooperation_add', "Добавлен элемент сотрудничества: {$title}");
            redirectWithNotification('cooperation.php', 'Элемент успешно добавлен', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateCooperationItem($conn, $id, $data)) {
            logAdminAction($conn, 'cooperation_edit', "Обновлён элемент сотрудничества: {$title}");
            redirectWithNotification('cooperation.php', 'Элемент успешно обновлён', 'success');
        }
    }

    redirectWithNotification('cooperation.php', 'Ошибка при сохранении данных', 'error');
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('cooperation.php');
    $existing = getCooperationItemById($conn, $id);
    if ($existing && deleteCooperationItem($conn, $id)) {
        logAdminAction($conn, 'cooperation_delete', 'Удалён элемент сотрудничества: ' . ($existing['title'] ?? $id));
        redirectWithNotification('cooperation.php', 'Элемент удалён', 'success');
    }
}

$allItems = ($action === 'list') ? getCooperationAdminList($conn) : [];
$stepsList = array_values(array_filter($allItems, static fn(array $r): bool => ($r['item_type'] ?? 'step') === 'step'));
$cardsList = array_values(array_filter($allItems, static fn(array $r): bool => ($r['item_type'] ?? '') === 'card'));

$currentItem = null;
if ($action === 'edit' && $id > 0) {
    $currentItem = getCooperationItemById($conn, $id);
    if (!$currentItem) {
        redirectWithNotification('cooperation.php', 'Элемент не найден', 'error');
    }
}

$formType = (string)($currentItem['item_type'] ?? $presetType);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/menu.php';
?>

<div class="main-content">
    <header class="header">
        <div class="header-left">
            <button class="toggle-sidebar" id="toggleSidebar"><i class="fas fa-bars" style="display: none;"></i></button>
            <h1 class="header-title">
                <?= $action === 'add' ? 'Добавить элемент сотрудничества' : ($action === 'edit' ? 'Редактировать элемент сотрудничества' : 'Секция «Сотрудничество»') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions" style="display:flex;flex-wrap:wrap;gap:10px;">
                <a href="cooperation.php?action=add&type=step" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить круглый этап
                </a>
                <a href="cooperation.php?action=add&type=card" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить карточку партнёров
                </a>
                <a href="content.php" class="btn btn-secondary">
                    <i class="fas fa-heading"></i> Заголовки секции и формы
                </a>
                <a href="feedback.php" class="btn btn-secondary">
                    <i class="fas fa-envelope-open-text"></i> Заявки на сотрудничество
                </a>
            </div>
        </div>

        <div class="card" style="margin-bottom: 24px;">
            <div class="card-header">
                <h3>Круглые этапы сотрудничества (с анимацией загрузки в центре)</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>Сорт.</th>
                                <th>Номер</th>
                                <th>Иконка</th>
                                <th>Этап</th>
                                <th>Описание</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($stepsList)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">Этапы не добавлены</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($stepsList as $row): ?>
                                <tr>
                                    <td data-label="Сорт."><?= (int)$row['sort_order'] ?></td>
                                    <td data-label="Номер">
                                        <span class="badge badge-info" style="background:#e0f2fe;color:#0369a1;padding:4px 9px;border-radius:999px;font-weight:700;">
                                            <?= e($row['badge_num'] ?: '—') ?>
                                        </span>
                                    </td>
                                    <td data-label="Иконка"><?= e($allowedIcons[$row['icon_key'] ?? 'doc'] ?? $row['icon_key']) ?></td>
                                    <td data-label="Этап"><strong><?= e($row['title']) ?></strong></td>
                                    <td data-label="Описание"><?= e($row['subtitle']) ?></td>
                                    <td data-label="Статус">
                                        <span class="status-badge <?= !empty($row['is_active']) ? 'active' : 'inactive' ?>">
                                            <?= !empty($row['is_active']) ? 'Активен' : 'Скрыт' ?>
                                        </span>
                                    </td>
                                    <td data-label="Действия">
                                        <div class="action-buttons">
                                            <a href="cooperation.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?= renderAdminActionForm('cooperation.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete js-confirm-delete', 'Удалить') ?>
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

        <div class="card">
            <div class="card-header">
                <h3>Боковые карточки партнёров («Для поставщиков» / «Для интеграторов»)</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>Сорт.</th>
                                <th>Позиция</th>
                                <th>Заголовок</th>
                                <th>Подзаголовок</th>
                                <th>Пункты преимуществ</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($cardsList)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">Карточки партнёров не добавлены</td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($cardsList as $row):
                                    $bCount = count(array_filter(array_map('trim', preg_split('/\R/u', (string)($row['bullets_text'] ?? '')) ?: [])));
                                ?>
                                <tr>
                                    <td data-label="Сорт."><?= (int)$row['sort_order'] ?></td>
                                    <td data-label="Позиция"><?= e($allowedSlots[$row['card_slot'] ?? 'auto'] ?? 'Авто') ?></td>
                                    <td data-label="Заголовок"><strong><?= e($row['title']) ?></strong></td>
                                    <td data-label="Подзаголовок"><?= e(truncatePlainText($row['subtitle'] ?? '', 90)) ?></td>
                                    <td data-label="Пункты"><?= (int)$bCount ?> шт.</td>
                                    <td data-label="Статус">
                                        <span class="status-badge <?= !empty($row['is_active']) ? 'active' : 'inactive' ?>">
                                            <?= !empty($row['is_active']) ? 'Активна' : 'Скрыта' ?>
                                        </span>
                                    </td>
                                    <td data-label="Действия">
                                        <div class="action-buttons">
                                            <a href="cooperation.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?= renderAdminActionForm('cooperation.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete js-confirm-delete', 'Удалить') ?>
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

        <?php elseif ($action === 'add' || $action === 'edit'): ?>
        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Новый элемент секции «Сотрудничество»' : 'Редактирование: ' . e($currentItem['title'] ?? '') ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrfField() ?>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="coop_item_type">Тип элемента *</label>
                            <select id="coop_item_type" name="item_type" class="form-control">
                                <option value="step" <?= $formType === 'step' ? 'selected' : '' ?>>Круглый этап (в центре)</option>
                                <option value="card" <?= $formType === 'card' ? 'selected' : '' ?>>Боковая карточка партнёров</option>
                            </select>
                        </div>

                        <div class="form-group col-md-4 js-coop-step-only">
                            <label for="badge_num">Номер этапа (напр. 01)</label>
                            <input type="text" id="badge_num" name="badge_num" class="form-control" maxlength="12"
                                   value="<?= e($currentItem['badge_num'] ?? '') ?>" placeholder="01">
                        </div>

                        <div class="form-group col-md-4 js-coop-card-only">
                            <label for="card_slot">Колонка размещения</label>
                            <select id="card_slot" name="card_slot" class="form-control">
                                <?php foreach ($allowedSlots as $slotKey => $slotLabel): ?>
                                <option value="<?= e($slotKey) ?>" <?= (($currentItem['card_slot'] ?? 'left') === $slotKey) ? 'selected' : '' ?>>
                                    <?= e($slotLabel) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group col-md-4">
                            <label for="icon_key">Векторная иконка *</label>
                            <select id="icon_key" name="icon_key" class="form-control">
                                <?php foreach ($allowedIcons as $iKey => $iLabel): ?>
                                <option value="<?= e($iKey) ?>" <?= (($currentItem['icon_key'] ?? ($formType === 'card' ? 'supplier' : 'doc')) === $iKey) ? 'selected' : '' ?>>
                                    <?= e($iLabel) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="title">Заголовок *</label>
                        <input type="text" id="title" name="title" class="form-control" required maxlength="250"
                               value="<?= e($currentItem['title'] ?? '') ?>" placeholder="Например: Заявка или Для поставщиков">
                    </div>

                    <div class="form-group">
                        <label for="subtitle">Описание / подзаголовок</label>
                        <textarea id="subtitle" name="subtitle" rows="3" class="form-control" maxlength="500"
                                  placeholder="Краткое описание этапа или карточки"><?= e($currentItem['subtitle'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group js-coop-card-only">
                        <label for="bullets_text">Пункты преимуществ с галочками (каждый пункт с новой строки)</label>
                        <textarea id="bullets_text" name="bullets_text" rows="5" class="form-control"
                                  placeholder="Стабильный долгосрочный спрос&#10;Прозрачные условия сотрудничества"><?= e($currentItem['bullets_text'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" class="form-control"
                                   value="<?= (int)($currentItem['sort_order'] ?? 10) ?>">
                        </div>
                        <div class="form-group col-md-4" style="display:flex;align-items:center;padding-top:28px;">
                            <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer;">
                                <input type="checkbox" name="is_active" value="1" <?= (!isset($currentItem['is_active']) || !empty($currentItem['is_active'])) ? 'checked' : '' ?>>
                                <span>Отображать на сайте</span>
                            </label>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Сохранить</button>
                        <a href="cooperation.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '34') ?>"></script>
<script src="assets/js/cooperation.js?version=<?= e($version_code ?? '34') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

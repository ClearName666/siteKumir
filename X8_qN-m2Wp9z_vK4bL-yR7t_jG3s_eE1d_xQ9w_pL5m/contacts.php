<?php
require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();
requireAdminAuth($conn);

if (!hasPermission($conn, 'editor')) {
    redirectWithNotification('index.php', 'Недостаточно прав', 'error');
}

$action = (string)($_GET['action'] ?? 'list');
$id = (int)($_GET['id'] ?? 0);

$allowedTypes = ['address', 'email', 'phone', 'legal', 'mobile', 'phone-free'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($action === 'add' || $action === 'edit')) {
    requireValidCsrf('contacts.php');

    $contactType = cleanInput($_POST['contact_type'] ?? 'phone');
    if (!in_array($contactType, $allowedTypes, true)) {
        $contactType = 'phone';
    }
    $iconName = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_POST['icon'] ?? '')) ?? '';

    $formData = [
        'contact_type' => $contactType,
        'title'        => cleanInput($_POST['title'] ?? ''),
        'value'        => cleanInput($_POST['value'] ?? ''),
        'icon'         => $iconName,
        'sort_order'   => (int)($_POST['sort_order'] ?? 0),
        'is_active'    => isset($_POST['is_active']) ? 1 : 0,
    ];

    if ($action === 'add') {
        if (addContact($conn, $formData)) {
            logAdminAction($conn, 'contact_add', 'Добавлен контакт: ' . $formData['title']);
            redirectWithNotification('contacts.php', 'Контакт добавлен', 'success');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if (updateContact($conn, $id, $formData)) {
            logAdminAction($conn, 'contact_edit', 'Изменен контакт: ' . $formData['title']);
            redirectWithNotification('contacts.php', 'Контакт обновлен', 'success');
        }
    }
}

if ($action === 'delete' && $id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('contacts.php');
    $contact = getContactById($conn, $id);
    if ($contact && deleteContact($conn, $id)) {
        logAdminAction($conn, 'contact_delete', 'Удален: ' . ($contact['title'] ?? $id));
        redirectWithNotification('contacts.php', 'Контакт удален', 'success');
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
                <?= $action === 'add' ? 'Добавить контакт' : ($action === 'edit' ? 'Редактировать контакт' : 'Контакты') ?>
            </h1>
        </div>
        <?php require_once __DIR__ . '/includes/header-right.php'; ?>
    </header>

    <div class="content-container">
        <?php if ($action === 'list'): ?>
        <div class="page-header">
            <div class="header-actions">
                <a href="contacts.php?action=add" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Добавить контакт
                </a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Список контактов</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="data-table responsive-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Тип</th>
                                <th>Название</th>
                                <th>Значение</th>
                                <th>Иконка</th>
                                <th>Сортировка</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $pagination = getPagination($conn, 'contacts', 10);
                            $contacts = getContactsList($conn, $pagination['perPage'], $pagination['offset']);
                            $typeNames = [
                                'address'    => 'Адрес',
                                'email'      => 'Email',
                                'phone'      => 'Телефон',
                                'legal'      => 'Реквизиты',
                                'mobile'     => 'Мобильный',
                                'phone-free' => 'Бесплатный',
                            ];

                            foreach ($contacts as $row):
                                $safeIcon = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($row['icon'] ?? '')) ?? '';
                            ?>
                            <tr>
                                <td data-label="ID"><?= (int)$row['id'] ?></td>
                                <td data-label="Тип">
                                    <span class="badge badge-<?= e(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$row['contact_type'])) ?>">
                                        <?= e($typeNames[$row['contact_type']] ?? $row['contact_type']) ?>
                                    </span>
                                </td>
                                <td data-label="Название"><?= e($row['title']) ?></td>
                                <td data-label="Значение"><?= e($row['value']) ?></td>
                                <td data-label="Иконка">
                                    <?php if ($safeIcon !== ''): ?>
                                    <i class="fas fa-<?= e($safeIcon) ?>"></i>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Сортировка"><?= (int)$row['sort_order'] ?></td>
                                <td data-label="Статус">
                                    <span class="status-badge <?= $row['is_active'] ? 'active' : 'inactive' ?>">
                                        <?= $row['is_active'] ? 'Активен' : 'Неактивен' ?>
                                    </span>
                                </td>
                                <td data-label="Действия">
                                    <div class="action-buttons">
                                        <a href="contacts.php?action=edit&id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-edit" title="Редактировать">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?= renderAdminActionForm('contacts.php?action=delete&id=' . (int)$row['id'], '<i class="fas fa-trash"></i>', 'btn btn-sm btn-delete', 'Удалить') ?>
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
        $contact = [];
        if ($action === 'edit' && $id > 0) {
            $contact = getContactById($conn, $id);
            if (!$contact) {
                redirectWithNotification('contacts.php', 'Не найден', 'error');
            }
        }
        ?>

        <div class="card">
            <div class="card-header">
                <h3><?= $action === 'add' ? 'Добавить новый контакт' : 'Редактировать контакт' ?></h3>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrfField() ?>
                    <div class="form-group">
                        <label for="contact_type">Тип контакта *</label>
                        <select id="contact_type" name="contact_type" required>
                            <option value="address" <?= ($contact['contact_type'] ?? '') === 'address' ? 'selected' : '' ?>>Адрес</option>
                            <option value="email" <?= ($contact['contact_type'] ?? '') === 'email' ? 'selected' : '' ?>>Email</option>
                            <option value="phone" <?= ($contact['contact_type'] ?? '') === 'phone' ? 'selected' : '' ?>>Телефон</option>
                            <option value="legal" <?= ($contact['contact_type'] ?? '') === 'legal' ? 'selected' : '' ?>>Реквизиты</option>
                            <option value="mobile" <?= ($contact['contact_type'] ?? '') === 'mobile' ? 'selected' : '' ?>>Мобильный телефон</option>
                            <option value="phone-free" <?= ($contact['contact_type'] ?? '') === 'phone-free' ? 'selected' : '' ?>>Бесплатный телефон</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="title">Название *</label>
                        <input type="text" id="title" name="title" value="<?= e($contact['title'] ?? '') ?>" required>
                        <small>Например: "Офис", "Техническая поддержка" и т.д.</small>
                    </div>

                    <div class="form-group">
                        <label for="value">Значение *</label>
                        <input type="text" id="value" name="value" value="<?= e($contact['value'] ?? '') ?>" required>
                        <small>Например: "office@ntckumir.ru", "+7 (3952) 50-48-59"</small>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="icon">Иконка Font Awesome</label>
                            <div class="input-with-icon">
                                <i class="fas fa-icons"></i>
                                <input type="text" id="icon" name="icon" placeholder="location, phone, envelope" value="<?= e($contact['icon'] ?? '') ?>">
                            </div>
                            <small>Название иконки (например: location, phone, email, support)</small>
                        </div>

                        <div class="form-group col-md-6">
                            <label for="sort_order">Порядок сортировки</label>
                            <input type="number" id="sort_order" name="sort_order" value="<?= (int)($contact['sort_order'] ?? 0) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="is_active" value="1" <?= ($contact['is_active'] ?? 1) ? 'checked' : '' ?>>
                            <span>Активный контакт</span>
                        </label>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить
                        </button>
                        <a href="contacts.php" class="btn btn-secondary">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script src="assets/js/miniAdminstration.js?version=<?= e($version_code ?? '28') ?>"></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

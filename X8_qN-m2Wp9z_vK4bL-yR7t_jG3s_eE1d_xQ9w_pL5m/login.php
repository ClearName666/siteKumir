<?php

require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();

if (!empty($_SESSION['admin_id']) && !empty($_SESSION['admin_token'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $error = 'Ошибка безопасности. Обновите страницу и попробуйте снова.';
    } elseif (!checkRateLimit('admin_login', 5, 300)) {
        $error = 'Слишком много неудачных попыток входа. Подождите 5 минут.';
    } else {
        $username = cleanInput($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Пожалуйста, заполните все поля';
        } else {
            $stmt = $conn->prepare('SELECT * FROM admins WHERE username = ? AND is_active = 1 LIMIT 1');
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                resetRateLimit('admin_login');
                session_regenerate_id(true);

                if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $rehash = $conn->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
                    if ($rehash) {
                        $rehash->bind_param('si', $newHash, $admin['id']);
                        $rehash->execute();
                        $rehash->close();
                    }
                }

                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_role'] = $admin['role'];
                $_SESSION['admin_token'] = bin2hex(random_bytes(32));
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                $updateStmt = $conn->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?');
                $updateStmt->bind_param('i', $admin['id']);
                $updateStmt->execute();
                $updateStmt->close();

                logAdminAction($conn, 'login', 'Успешный вход в систему', (int)$admin['id']);

                header('Location: index.php');
                exit;
            }

            logAdminAction($conn, 'failed_login', 'Неудачная попытка входа: ' . safeSubstr($username, 0, 60), null);
            $error = 'Неверное имя пользователя или пароль';
        }
    }
}

$loginSiteTitle = (string)getSetting($conn, 'site_title', 'НТЦ КУМИР');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Вход в админ-панель - <?= e($loginSiteTitle) ?></title>
    <link rel="stylesheet" href="assets/fontawesome-free-7.2.0-web/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css?version=<?= e($version_code ?? '28') ?>">
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <div class="login-logo">
                <i class="fas fa-lock"></i>
            </div>
            <h1>Админ-панель</h1>
            <p><?= e($loginSiteTitle) ?></p>
        </div>

        <?php if ($error !== ''): ?>
        <div class="error-message">
            <i class="fas fa-exclamation-circle"></i>
            <span><?= e($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="on">
            <?= csrfField() ?>
            <div class="form-group">
                <label for="username">Имя пользователя</label>
                <div class="input-with-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" id="username" name="username" autocomplete="username" required>
                </div>
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <div class="input-with-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Войти
            </button>
        </form>

        <div class="login-footer">
            <p>© <?= date('Y') ?> <?= e($loginSiteTitle) ?></p>
            <p>Вернуться на <a href="../">главную</a></p>
        </div>
    </div>

    <script>
        document.getElementById('username')?.focus();
    </script>
</body>
</html>

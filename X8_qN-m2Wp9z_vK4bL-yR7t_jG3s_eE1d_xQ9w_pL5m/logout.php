<?php

require_once __DIR__ . '/includes/functions.php';

$conn = getDBConnection();

$token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? null;
if (!empty($_SESSION['admin_id'])) {
    if (!verifyCsrfToken(is_string($token) ? $token : null)) {
        redirectWithNotification('index.php', 'Ошибка безопасности при выходе. Повторите попытку.', 'error');
    }

    $adminId = (int)$_SESSION['admin_id'];
    logAdminAction($conn, 'logout', 'Выход из системы', $adminId);

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?? '',
                'secure'   => (bool)$params['secure'],
                'httponly' => (bool)$params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}

header('Location: login.php');
exit;

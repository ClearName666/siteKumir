<?php

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

initSecureSession();

if (!function_exists('isAdminLoggedIn')) {
    function isAdminLoggedIn(): bool {
        return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_token']);
    }
}

if (!function_exists('getCurrentAdmin')) {
    function getCurrentAdmin(mysqli $conn): ?array {
        if (!isAdminLoggedIn()) {
            return null;
        }

        $adminId = (int)$_SESSION['admin_id'];
        $stmt = $conn->prepare('SELECT * FROM admins WHERE id = ? AND is_active = 1');
        $stmt->bind_param('i', $adminId);
        $stmt->execute();
        $result = $stmt->get_result();

        return $result ? $result->fetch_assoc() : null;
    }
}

if (!function_exists('logAdminAction')) {
    function logAdminAction(mysqli $conn, string $action, ?string $description = null, ?int $adminId = null): void {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');

        if ($adminId === null && isset($_SESSION['admin_id'])) {
            $adminId = (int)$_SESSION['admin_id'];
        }

        $desc = $description ?? '';
        $stmt = $conn->prepare('INSERT INTO admin_logs (admin_id, action, description, ip_address) VALUES (?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('isss', $adminId, $action, $desc, $ip);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('adminLogin')) {
    function adminLogin(mysqli $conn, string $username, string $password): array {
        $stmt = $conn->prepare('SELECT * FROM admins WHERE (username = ? OR email = ?) AND is_active = 1 LIMIT 1');
        $stmt->bind_param('ss', $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && ($admin = $result->fetch_assoc())) {
            if (password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);

                if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $rehashStmt = $conn->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
                    if ($rehashStmt) {
                        $rehashStmt->bind_param('si', $newHash, $admin['id']);
                        $rehashStmt->execute();
                        $rehashStmt->close();
                    }
                }

                $updateStmt = $conn->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?');
                $updateStmt->bind_param('i', $admin['id']);
                $updateStmt->execute();
                $updateStmt->close();

                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_role'] = $admin['role'];
                $_SESSION['admin_token'] = bin2hex(random_bytes(32));

                logAdminAction($conn, 'login', 'Успешный вход в систему', (int)$admin['id']);

                return [
                    'success' => true,
                    'message' => 'Успешный вход',
                    'admin'   => $admin,
                ];
            }
        }

        logAdminAction($conn, 'failed_login', 'Неудачная попытка входа для: ' . cleanText($username), null);

        return [
            'success' => false,
            'message' => 'Неверные учетные данные',
        ];
    }
}

if (!function_exists('adminLogout')) {
    function adminLogout(?mysqli $conn = null): array {
        if (isAdminLoggedIn()) {
            $db = $conn ?? getDBConnection();
            logAdminAction($db, 'logout', 'Выход из системы', (int)$_SESSION['admin_id']);
        }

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

        return [
            'success' => true,
            'message' => 'Успешный выход',
        ];
    }
}

if (!function_exists('requireAdminAuth')) {
    function requireAdminAuth(): void {
        if (!isAdminLoggedIn()) {
            header('Location: ' . ADMIN_URL . '/login.php');
            exit;
        }
    }
}

if (!function_exists('redirectIfLoggedIn')) {
    function redirectIfLoggedIn(): void {
        if (isAdminLoggedIn()) {
            header('Location: ' . ADMIN_URL . '/index.php');
            exit;
        }
    }
}

if (!function_exists('hashPassword')) {
    function hashPassword(string $password): string {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}

if (!function_exists('validatePassword')) {
    function validatePassword(string $password): bool|string {
        if (utf8Length($password) < 8) {
            return 'Пароль должен содержать минимум 8 символов';
        }
        if (!preg_match('/\p{Lu}/u', $password)) {
            return 'Пароль должен содержать хотя бы одну заглавную букву';
        }
        if (!preg_match('/\p{Ll}/u', $password)) {
            return 'Пароль должен содержать хотя бы одну строчную букву';
        }
        if (!preg_match('/[0-9]/', $password)) {
            return 'Пароль должен содержать хотя бы одну цифру';
        }
        return true;
    }
}

if (!function_exists('cleanInput')) {
    function cleanInput(mixed $data): string {
        return cleanText($data);
    }
}

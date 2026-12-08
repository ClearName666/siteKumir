<?php

require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/config/config.php';

initSecureSession();
sendSecurityHeaders();

if (!empty($_SESSION['admin_id']) && !empty($_SESSION['admin_token'])) {
    header('Location: ' . ADMIN_URL . '/index.php');
    exit;
}

header('Location: /index.php');
exit;

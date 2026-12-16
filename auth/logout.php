<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !validasiTokenCsrf()) {
    http_response_code(400);
    exit('Permintaan logout tidak valid.');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $parameter = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $parameter['path'],
        $parameter['domain'],
        $parameter['secure'],
        $parameter['httponly']
    );
}
session_destroy();
header('Location: ' . appUrl('auth/login.php'));
exit;

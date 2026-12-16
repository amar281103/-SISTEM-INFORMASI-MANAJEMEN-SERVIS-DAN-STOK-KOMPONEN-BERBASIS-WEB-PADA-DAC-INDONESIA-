<?php

declare(strict_types=1);

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function penggunaSaatIni(): ?array
{
    static $pengguna = false;
    if ($pengguna !== false) {
        return $pengguna;
    }

    $username = $_SESSION['username'] ?? '';
    if (!is_string($username) || $username === '') {
        return $pengguna = null;
    }

    $stmt = koneksiDatabase()->prepare('SELECT username, role FROM pengguna WHERE username = ?');
    $stmt->execute([$username]);
    $baris = $stmt->fetch();
    if (!is_array($baris)) {
        unset($_SESSION['username']);
        return $pengguna = null;
    }

    return $pengguna = $baris;
}

function wajibLogin(): void
{
    if (penggunaSaatIni() !== null) {
        return;
    }

    header('Location: ' . appUrl('auth/login.php'));
    exit;
}

function wajibAdmin(): void
{
    wajibLogin();
    if ((penggunaSaatIni()['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo 'Akses ditolak. Halaman ini hanya untuk admin.';
        exit;
    }
}

function tokenCsrf(): string
{
    if (!isset($_SESSION['token_csrf']) || !is_string($_SESSION['token_csrf'])) {
        $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['token_csrf'];
}

function validasiTokenCsrf(): bool
{
    $token = $_POST['token_csrf'] ?? '';
    return is_string($token)
        && isset($_SESSION['token_csrf'])
        && is_string($_SESSION['token_csrf'])
        && hash_equals($_SESSION['token_csrf'], $token);
}

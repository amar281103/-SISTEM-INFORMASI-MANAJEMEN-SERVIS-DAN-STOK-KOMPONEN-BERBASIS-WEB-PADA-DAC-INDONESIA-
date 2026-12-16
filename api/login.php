<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Gunakan metode POST untuk login.');
}

$redirectWithError = static function (string $code): never {
    header('Location: ' . appUrl('auth/login.php?error=' . rawurlencode($code)));
    exit;
};

if (!validasiTokenCsrf()) {
    $redirectWithError('csrf');
}

$username = strtolower(trim((string) ($_POST['username'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
$daftarPengguna = bacaData('pengguna');

if ($daftarPengguna === []) {
    $passwordKonfirmasi = (string) ($_POST['password_konfirmasi'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
        $redirectWithError('username');
    }
    if (strlen($password) < 8) {
        $redirectWithError('password');
    }
    if ($password !== $passwordKonfirmasi) {
        $redirectWithError('confirmation');
    }
    if (bacaData('pengguna') !== []) {
        $redirectWithError('initialized');
    }

    simpanData('pengguna', [[
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'admin',
    ]]);
    session_regenerate_id(true);
    $_SESSION['username'] = $username;
    header('Location: ' . appUrl('dashboard/index.php'));
    exit;
}

$stmt = koneksiDatabase()->prepare('SELECT username, password_hash FROM pengguna WHERE username = ?');
$stmt->execute([$username]);
$akun = $stmt->fetch();
if (!is_array($akun) || !password_verify($password, (string) $akun['password_hash'])) {
    $redirectWithError('credentials');
}

session_regenerate_id(true);
$_SESSION['username'] = $akun['username'];
header('Location: ' . appUrl('dashboard/index.php'));
exit;

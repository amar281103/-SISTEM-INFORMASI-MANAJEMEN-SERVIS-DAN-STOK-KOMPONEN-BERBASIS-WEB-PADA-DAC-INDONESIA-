<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
wajibAdmin();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Gunakan metode POST untuk mengelola akun.');
}

$redirectWithError = static function (string $code): never {
    header('Location: ' . appUrl('dashboard/kelola_user.php?error=' . rawurlencode($code)));
    exit;
};

if (!validasiTokenCsrf()) {
    $redirectWithError('csrf');
}

$aksi = (string) ($_POST['aksi'] ?? '');
$daftarPengguna = bacaData('pengguna');
$usernameAktif = (string) (penggunaSaatIni()['username'] ?? '');
$usernameLama = strtolower(trim((string) ($_POST['username_lama'] ?? '')));
$username = strtolower(trim((string) ($_POST['username'] ?? '')));
$role = (string) ($_POST['role'] ?? '');
$password = (string) ($_POST['password'] ?? '');
$indeksTarget = null;

foreach ($daftarPengguna as $indeks => $akun) {
    if (($akun['username'] ?? '') === $usernameLama) {
        $indeksTarget = $indeks;
        break;
    }
}

if ($aksi === 'hapus') {
    if ($indeksTarget === null) {
        $redirectWithError('not_found');
    }
    if ($usernameLama === $usernameAktif) {
        $redirectWithError('delete_self');
    }
    if (($daftarPengguna[$indeksTarget]['role'] ?? '') === 'admin'
        && count(array_filter($daftarPengguna, static fn(array $akun): bool => ($akun['role'] ?? '') === 'admin')) <= 1) {
        $redirectWithError('last_admin');
    }

    array_splice($daftarPengguna, $indeksTarget, 1);
    simpanData('pengguna', $daftarPengguna);
    header('Location: ' . appUrl('dashboard/kelola_user.php?pesan=dihapus'));
    exit;
}

if (!in_array($aksi, ['tambah', 'edit'], true)) {
    $redirectWithError('action');
}
if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
    $redirectWithError('username');
}
if (!in_array($role, ['admin', 'karyawan'], true)) {
    $redirectWithError('role');
}
if (($aksi === 'tambah' || $password !== '') && strlen($password) < 8) {
    $redirectWithError('password');
}
if ($aksi === 'edit' && $indeksTarget === null) {
    $redirectWithError('not_found');
}

foreach ($daftarPengguna as $indeks => $akun) {
    if ($akun['username'] === $username && ($aksi === 'tambah' || $indeks !== $indeksTarget)) {
        $redirectWithError('duplicate');
    }
}

if ($aksi === 'edit'
    && ($daftarPengguna[$indeksTarget]['role'] ?? '') === 'admin'
    && $role !== 'admin'
    && count(array_filter($daftarPengguna, static fn(array $akun): bool => ($akun['role'] ?? '') === 'admin')) <= 1) {
    $redirectWithError('last_admin');
}

if ($aksi === 'tambah') {
    $daftarPengguna[] = [
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => $role,
    ];
} else {
    $daftarPengguna[$indeksTarget]['username'] = $username;
    $daftarPengguna[$indeksTarget]['role'] = $role;
    if ($password !== '') {
        $daftarPengguna[$indeksTarget]['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    }
}

simpanData('pengguna', $daftarPengguna);
if ($usernameLama === $usernameAktif && $usernameLama !== $username) {
    $_SESSION['username'] = $username;
}
header('Location: ' . appUrl('dashboard/kelola_user.php?pesan=disimpan'));
exit;

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
wajibLogin();

if ((penggunaSaatIni()['role'] ?? '') !== 'karyawan') {
    http_response_code(403);
    exit('Akses ditolak. Aksi ini hanya untuk karyawan.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Gunakan metode POST untuk mengubah akun.');
}

$redirectWithError = static function (string $code): never {
    header('Location: ' . appUrl('dashboard/akun_saya.php?error=' . rawurlencode($code)));
    exit;
};

if (!validasiTokenCsrf()) {
    $redirectWithError('csrf');
}

$usernameAktif = (string) (penggunaSaatIni()['username'] ?? '');
$usernameInput = $_POST['username'] ?? '';
$passwordSaatIni = $_POST['password_saat_ini'] ?? '';
$passwordBaru = $_POST['password_baru'] ?? '';
$passwordKonfirmasi = $_POST['password_konfirmasi'] ?? '';
if (!is_string($usernameInput) || !is_string($passwordSaatIni)
    || !is_string($passwordBaru) || !is_string($passwordKonfirmasi)) {
    $redirectWithError('username');
}

$username = strtolower(trim($usernameInput));
if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
    $redirectWithError('username');
}
if ($passwordBaru !== '' && strlen($passwordBaru) < 8) {
    $redirectWithError('password');
}
if ($passwordBaru !== $passwordKonfirmasi) {
    $redirectWithError('confirmation');
}

$daftarPengguna = bacaData('pengguna');
$indeksAkun = null;
foreach ($daftarPengguna as $indeks => $akun) {
    if (($akun['username'] ?? '') === $usernameAktif) {
        $indeksAkun = $indeks;
        break;
    }
}
if ($indeksAkun === null) {
    $redirectWithError('not_found');
}
if (!password_verify($passwordSaatIni, (string) ($daftarPengguna[$indeksAkun]['password_hash'] ?? ''))) {
    $redirectWithError('current_password');
}

foreach ($daftarPengguna as $indeks => $akun) {
    if ($indeks !== $indeksAkun && strtolower((string) ($akun['username'] ?? '')) === $username) {
        $redirectWithError('duplicate');
    }
}

$daftarPengguna[$indeksAkun]['username'] = $username;
if ($passwordBaru !== '') {
    $daftarPengguna[$indeksAkun]['password_hash'] = password_hash($passwordBaru, PASSWORD_DEFAULT);
}

simpanData('pengguna', $daftarPengguna);
session_regenerate_id(true);
$_SESSION['username'] = $username;
header('Location: ' . appUrl('dashboard/akun_saya.php?pesan=disimpan'));
exit;

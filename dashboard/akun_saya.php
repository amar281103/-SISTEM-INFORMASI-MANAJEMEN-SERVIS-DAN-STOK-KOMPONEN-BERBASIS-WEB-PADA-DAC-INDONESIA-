<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
wajibLogin();

if ((penggunaSaatIni()['role'] ?? '') !== 'karyawan') {
    http_response_code(403);
    exit('Akses ditolak. Halaman ini hanya untuk karyawan.');
}

$usernameAktif = (string) (penggunaSaatIni()['username'] ?? '');
$pesanHasil = ($_GET['pesan'] ?? '') === 'disimpan'
    ? 'Username atau kata sandi berhasil diperbarui.'
    : '';
$pesanError = match ($_GET['error'] ?? '') {
    'csrf' => 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.',
    'username' => 'Username harus 3-50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
    'current_password' => 'Kata sandi saat ini salah.',
    'password' => 'Kata sandi baru minimal 8 karakter.',
    'confirmation' => 'Konfirmasi kata sandi baru tidak sama.',
    'duplicate' => 'Username tersebut sudah digunakan.',
    'not_found' => 'Akun Anda tidak ditemukan.',
    default => '',
};
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Saya - Dashboard Servis</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/assistant_widget.css">
    <link rel="stylesheet" href="../assets/css/user.css">
</head>

<body>
    <?php include dirname(__DIR__) . '/includes/hedr.php'; ?>
    <main class="wadah-user">
        <h1>Akun Saya</h1>
        <p>Ubah username dan kata sandi akun karyawan Anda.</p>

        <?php if ($pesanError !== '' || $pesanHasil !== ''): ?>
            <div class="pesan-user" role="<?= $pesanError !== '' ? 'alert' : 'status' ?>"><?= htmlspecialchars($pesanError !== '' ? $pesanError : $pesanHasil, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif ?>

        <section class="kartu-user">
            <h2>Ubah Informasi Akun</h2>
            <form method="post" action="../api/akun_saya.php" class="form-user">
                <input type="hidden" name="token_csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
                <label>Username
                    <input name="username" type="text" required minlength="3" maxlength="50" pattern="[A-Za-z0-9._\-]+"
                        value="<?= htmlspecialchars($usernameAktif, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username">
                </label>
                <label>Kata sandi saat ini
                    <input name="password_saat_ini" type="password" required autocomplete="current-password">
                </label>
                <label>Kata sandi baru (opsional)
                    <input name="password_baru" type="password" minlength="8" autocomplete="new-password">
                </label>
                <label>Konfirmasi kata sandi baru
                    <input name="password_konfirmasi" type="password" minlength="8" autocomplete="new-password">
                </label>
                <button type="submit">Simpan Perubahan</button>
            </form>
        </section>
    </main>
</body>

</html>
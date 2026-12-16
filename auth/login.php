<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

if (penggunaSaatIni() !== null) {
    header('Location: ../dashboard/index.php');
    exit;
}

$perluAdminAwal = bacaData('pengguna') === [];
$pesanError = match ($_GET['error'] ?? '') {
    'csrf' => 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.',
    'username' => 'Username harus 3-50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
    'password' => 'Kata sandi admin minimal 8 karakter.',
    'confirmation' => 'Konfirmasi kata sandi tidak sama.',
    'initialized' => 'Admin awal sudah dibuat. Silakan masuk dengan akun Anda.',
    'credentials' => 'Username atau kata sandi salah.',
    default => '',
};
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $perluAdminAwal ? 'Buat Admin Pertama' : 'Login' ?> - Dashboard Servis</title>
    <link rel="stylesheet" href="../assets/css/login.css">
</head>

<body>
    <main class="kartu-login">
        <h1><?= $perluAdminAwal ? 'Buat Admin Pertama' : 'Login' ?></h1>
        <p><?= $perluAdminAwal
            ? 'Buat akun admin untuk mulai menggunakan aplikasi. Setelah itu, admin dapat menambahkan akun karyawan.'
            : 'Masuk menggunakan akun yang diberikan oleh admin.' ?></p>

        <?php if ($pesanError !== ''): ?>
            <div class="pesan-error" role="alert"><?= htmlspecialchars($pesanError, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif ?>

        <form method="post" action="../api/login.php">
            <input type="hidden" name="token_csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" autocomplete="username" required maxlength="50"
                value="<?= htmlspecialchars((string) ($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password"
                autocomplete="<?= $perluAdminAwal ? 'new-password' : 'current-password' ?>" required>

            <?php if ($perluAdminAwal): ?>
                <label for="password_konfirmasi">Konfirmasi kata sandi</label>
                <input id="password_konfirmasi" name="password_konfirmasi" type="password" autocomplete="new-password" required>
            <?php endif ?>

            <button type="submit"><?= $perluAdminAwal ? 'Buat Akun Admin' : 'Masuk' ?></button>
        </form>
    </main>
</body>

</html>

<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';
wajibAdmin();

$daftarPengguna = bacaData('pengguna');
$usernameAktif = (string) (penggunaSaatIni()['username'] ?? '');

$pesanHasil = match ($_GET['pesan'] ?? '') {
    'disimpan' => 'Akun berhasil disimpan.',
    'dihapus' => 'Akun berhasil dihapus.',
    default => '',
};
$pesanError = match ($_GET['error'] ?? '') {
    'csrf' => 'Sesi formulir tidak valid. Muat ulang halaman, lalu coba lagi.',
    'action' => 'Aksi tidak dikenali.',
    'username' => 'Username harus 3-50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
    'role' => 'Pilih role admin atau karyawan.',
    'password' => 'Kata sandi minimal 8 karakter.',
    'not_found' => 'Akun yang diminta tidak ditemukan.',
    'delete_self' => 'Anda tidak dapat menghapus akun yang sedang digunakan.',
    'last_admin' => 'Akun admin terakhir tidak dapat dihapus atau diubah menjadi karyawan.',
    'duplicate' => 'Username tersebut sudah digunakan.',
    default => '',
};
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Dashboard Servis</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/assistant_widget.css">
    <link rel="stylesheet" href="../assets/css/user.css">
</head>

<body>
    <?php include dirname(__DIR__) . '/includes/hedr.php'; ?>
    <main class="wadah-user">
        <h1>Kelola User</h1>
        <p>Tambahkan akun admin atau karyawan, ubah role, username, dan kata sandi.</p>

        <?php if ($pesanError !== '' || $pesanHasil !== ''): ?>
            <div class="pesan-user" role="<?= $pesanError !== '' ? 'alert' : 'status' ?>"><?= htmlspecialchars($pesanError !== '' ? $pesanError : $pesanHasil, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif ?>

        <section class="kartu-user">
            <h2>Tambah User</h2>
            <form method="post" action="../api/user.php" class="form-user">
                <input type="hidden" name="token_csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="aksi" value="tambah">
                <label>Username
                    <input name="username" type="text" required minlength="3" maxlength="50" pattern="[A-Za-z0-9._\-]+">
                </label>
                <label>Kata sandi
                    <input name="password" type="password" required minlength="8" autocomplete="new-password">
                </label>
                <label>Role
                    <select name="role" required>
                        <option value="karyawan">Karyawan</option>
                        <option value="admin">Admin</option>
                    </select>
                </label>
                <button type="submit">Tambah User</button>
            </form>
        </section>

        <section class="kartu-user">
            <h2>Daftar User</h2>
            <?php if ($daftarPengguna === []): ?>
                <p>Belum ada user.</p>
            <?php else: ?>
                <div class="tabel-user">
                    <table>
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Role</th>
                                <th>Ganti Kata Sandi (opsional)</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftarPengguna as $akun): ?>
                                <?php $usernameAkun = (string) $akun['username']; ?>
                                <?php $formId = 'edit-user-' . $usernameAkun; ?>
                                <tr>
                                    <td>
                                        <form id="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>" method="post" action="../api/user.php">
                                            <input type="hidden" name="token_csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="aksi" value="edit">
                                            <input type="hidden" name="username_lama" value="<?= htmlspecialchars($usernameAkun, ENT_QUOTES, 'UTF-8') ?>">
                                            <input name="username" type="text" required minlength="3" maxlength="50" pattern="[A-Za-z0-9._\-]+"
                                                value="<?= htmlspecialchars($usernameAkun, ENT_QUOTES, 'UTF-8') ?>">
                                        </form>
                                        <?php if ($usernameAkun === $usernameAktif): ?><small>Akun Anda</small><?php endif ?>
                                    </td>
                                    <td>
                                        <select name="role" form="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>" required>
                                            <option value="admin" <?= $akun['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                            <option value="karyawan" <?= $akun['role'] === 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                                        </select>
                                    </td>
                                    <td><input name="password" type="password" form="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak diganti"></td>
                                    <td class="aksi-user">
                                        <button type="submit" form="<?= htmlspecialchars($formId, ENT_QUOTES, 'UTF-8') ?>">Simpan</button>
                                        <?php if ($usernameAkun !== $usernameAktif): ?>
                                            <form method="post" action="../api/user.php" data-konfirmasi-hapus>
                                                <input type="hidden" name="token_csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="username_lama" value="<?= htmlspecialchars($usernameAkun, ENT_QUOTES, 'UTF-8') ?>">
                                                <button class="tombol-hapus" type="submit">Hapus</button>
                                            </form>
                                        <?php endif ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </section>
    </main>
</body>

</html>
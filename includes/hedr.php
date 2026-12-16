<?php
require_once dirname(__DIR__) . '/config/auth.php';
$penggunaNavigasi = penggunaSaatIni();
$halamanAktif = basename($_SERVER['PHP_SELF'] ?? '');
$menuNavigasi = [
    'index.php' => ['dashboard/index.php', 'Dashboard'],
    'tipe_barang.php' => ['dashboard/tipe_barang.php', 'Tipe Barang'],
    'masuk.php' => ['dashboard/masuk.php', 'Unit Masuk'],
    'Pemecahan.php' => ['dashboard/Pemecahan.php', 'Pemecahan'],
    'PencarianPart.php' => ['dashboard/PencarianPart.php', 'Pencarian Part'],
    'Pengembalian.php' => ['dashboard/Pengembalian.php', 'Pengembalian'],
];
?>
<script>
    (function() {
        if (window.matchMedia('(min-width: 601px)').matches) {
            try {
                if (localStorage.getItem('sidebarTerbuka') === '0') {
                    document.documentElement.classList.add('sidebar-tertutup', 'sidebar-initializing');
                } else {
                    document.documentElement.classList.add('sidebar-initializing');
                }
            } catch (error) {
                document.documentElement.classList.add('sidebar-initializing');
            }
        } else {
            document.documentElement.classList.add('sidebar-initializing');
        }
    })();
</script>

<header class="navbar-atas">
    <button class="tombol-sidebar" type="button" aria-label="Tutup sidebar" aria-controls="navigasi-utama" aria-expanded="true">
        <span aria-hidden="true">&#9776;</span>
    </button>

    <div class="profil-pengguna">
        <button class="profil-trigger" type="button" aria-expanded="false" aria-controls="menu-profil">
            <span class="profil-avatar" aria-hidden="true"><?= strtoupper(substr((string) ($penggunaNavigasi['username'] ?? 'U'), 0, 1)) ?></span>
            <span class="profil-teks">
                <strong><?= htmlspecialchars((string) ($penggunaNavigasi['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
                <small><?= htmlspecialchars((string) ($penggunaNavigasi['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small>
            </span>
            <span class="profil-chevron" aria-hidden="true">⌄</span>
        </button>
        <div id="menu-profil" class="menu-profil" hidden>
            <?php if (($penggunaNavigasi['role'] ?? '') === 'karyawan'): ?>
                <a href="<?= htmlspecialchars(appUrl('dashboard/akun_saya.php'), ENT_QUOTES, 'UTF-8') ?>">
                    <span aria-hidden="true">✎</span> Edit Profil
                </a>
            <?php elseif (($penggunaNavigasi['role'] ?? '') === 'admin'): ?>
                <a href="<?= htmlspecialchars(appUrl('dashboard/kelola_user.php'), ENT_QUOTES, 'UTF-8') ?>">
                    <span aria-hidden="true">✎</span> Edit Profil
                </a>
            <?php endif ?>
            <form method="post" action="<?= htmlspecialchars(appUrl('auth/logout.php'), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="token_csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit"><span aria-hidden="true">↪</span> Keluar</button>
            </form>
        </div>
    </div>
</header>
<div class="lapisan-sidebar" hidden></div>

<nav id="navigasi-utama" class="navigasi-utama" aria-label="Menu utama">
    <div class="brand-sidebar">
        <span class="brand-mark" aria-hidden="true">DAC</span>
        <div>
            <strong>DAC INDONESIA</strong>
            <small>Manajemen servis</small>
        </div>
    </div>

    <div class="navigasi-menu">
        <?php
        $ikonMenu = [
            'index.php' => '⌂',
            'tipe_barang.php' => '▦',
            'masuk.php' => '↓',
            'Pemecahan.php' => '◆',
            'PencarianPart.php' => '⌕',
            'Pengembalian.php' => '↩',
        ];
        ?>
        <?php foreach ($menuNavigasi as $namaHalaman => [$url, $label]): ?>
            <a href="<?= htmlspecialchars(appUrl($url), ENT_QUOTES, 'UTF-8') ?>" <?= $halamanAktif === $namaHalaman ? ' class="aktif" aria-current="page"' : '' ?>>
                <span class="ikon-menu" aria-hidden="true"><?= $ikonMenu[$namaHalaman] ?></span>
                <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        <?php endforeach ?>
        <?php if (($penggunaNavigasi['role'] ?? '') === 'admin'): ?>
            <a href="<?= htmlspecialchars(appUrl('dashboard/kelola_user.php'), ENT_QUOTES, 'UTF-8') ?>" <?= $halamanAktif === 'kelola_user.php' ? ' class="aktif" aria-current="page"' : '' ?>>
                <span class="ikon-menu" aria-hidden="true">⚙</span><span>Kelola User</span>
            </a>
        <?php endif ?>
        <?php if (($penggunaNavigasi['role'] ?? '') === 'karyawan'): ?>
            <a href="<?= htmlspecialchars(appUrl('dashboard/akun_saya.php'), ENT_QUOTES, 'UTF-8') ?>" <?= $halamanAktif === 'akun_saya.php' ? ' class="aktif" aria-current="page"' : '' ?>>
                <span class="ikon-menu" aria-hidden="true">●</span><span>Akun Saya</span>
            </a>
        <?php endif ?>
        <?php if (in_array(($penggunaNavigasi['role'] ?? ''), ['admin', 'karyawan'], true)): ?>
            <a class="tombol-backup-database" href="<?= htmlspecialchars(appUrl('api/backup_database.php'), ENT_QUOTES, 'UTF-8') ?>" title="Unduh backup database">
                <span class="ikon-menu" aria-hidden="true">⇩</span>
                <span><?= ($penggunaNavigasi['role'] ?? '') === 'admin' ? 'Pulihkan / Backup' : 'Backup Data' ?></span>
            </a>
        <?php endif ?>
    </div>

    <div class="footer-sidebar">
        <span class="footer-profil-avatar" aria-hidden="true"><?= strtoupper(substr((string) ($penggunaNavigasi['username'] ?? 'U'), 0, 1)) ?></span>
        <span class="info-pengguna">
            <strong><?= htmlspecialchars((string) ($penggunaNavigasi['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong>
            <small><?= htmlspecialchars((string) ($penggunaNavigasi['role'] ?? ''), ENT_QUOTES, 'UTF-8') ?></small>
        </span>
        <form class="form-logout" method="post" action="<?= htmlspecialchars(appUrl('auth/logout.php'), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="token_csrf" value="<?= htmlspecialchars(tokenCsrf(), ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" title="Keluar" aria-label="Keluar"><span aria-hidden="true">↪</span><span class="teks-keluar"> Keluar</span></button>
        </form>
    </div>
</nav>
<?php if (function_exists('databaseMenggunakanJson') && databaseMenggunakanJson()): ?>
    <p class="status-penyimpanan-json" role="status">
        MySQL tidak tersedia. Mode cadangan JSON aktif; nyalakan kembali MySQL lalu klik “Pulihkan / Backup Data” untuk membuat atau memulihkan database dan mengunduh backup.
    </p>
<?php endif ?>
<?php include __DIR__ . '/assistant_widget.php'; ?>
<script src="<?= htmlspecialchars(appUrl('assets/js/navigation.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
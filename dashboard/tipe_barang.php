<?php
require_once dirname(__DIR__) . '/api/tipe_barang.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Tipe Barang</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/assistant_widget.css">
    <link rel="stylesheet" href="../assets/css/tipe_barang.css">
    
</head>

<body>
    <?php include dirname(__DIR__) . '/includes/hedr.php'; ?>
    <div class="kotak">
        <h2>📋 Daftar Tipe Barang</h2>

        <?php if (isset($_GET['sukses'])): ?>
            <div class="sukses">✅ Tipe barang berhasil ditambahkan!</div>
        <?php endif ?>
        <?php if ($pesanCrud !== ''): ?>
            <div class="pesan-crud"><?= htmlspecialchars($pesanCrud, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif ?>

        <form method="post">
            <label>Tambah Tipe Barang Baru</label>
            <input type="text" name="nama_tipe" placeholder="Contoh: Asus X441" required>
            <button type="submit">➕ Tambah</button>
        </form>
        <h3 class="type-list-heading">Daftar Tipe</h3>
        <div class="aksi-daftar-tipe">
            <a class="btn-export" href="tipe_barang.php?export=excel">⬇️ Export Excel</a>
            <button type="button" class="btn-impor" data-toggle-target="form-impor-tipe">⬆️ Impor</button>
        </div>
        <form id="form-impor-tipe" method="post" enctype="multipart/form-data" class="form-edit-data" hidden>
            <h3>Impor Banyak Tipe Barang</h3>
            <input type="hidden" name="aksi_data" value="impor_tipe">
            <label>File CSV, XLS, atau XLSX (kolom: Nama Tipe; opsional Nama Tipe Lama untuk mengganti tipe yang sudah ada)</label>
            <input type="file" name="file_impor" accept=".csv,.xls,.xlsx" required>
            <button class="tombol-edit" type="submit">Impor Tipe</button>
        </form>
        <?php if ($editTipe !== null && in_array($editTipe, $daftarTipe, true)): ?>
            <form method="post" class="form-edit-data">
                <h3>Edit Tipe Barang</h3>
                <input type="hidden" name="aksi_data" value="edit_tipe">
                <input type="hidden" name="tipe_target" value="<?= htmlspecialchars($editTipe, ENT_QUOTES, 'UTF-8') ?>">
                <label>Nama Tipe</label>
                <input name="tipe_baru" value="<?= htmlspecialchars($editTipe, ENT_QUOTES, 'UTF-8') ?>" required>
                <button class="tombol-edit" type="submit">Simpan Perubahan</button>
                <a class="tombol-batal" href="tipe_barang.php">Batal</a>
            </form>
        <?php elseif ($editTipe !== null): ?>
            <p class="pesan-crud">Tipe barang yang akan diedit tidak ditemukan.</p>
        <?php endif ?>
        <?php if (empty($daftarTipe)): ?>
            <p class="type-list-empty">Belum ada data. Tambahkan di atas!</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Nama Tipe</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarTipe)): ?>
                        <tr>
                            <td colspan="2">Belum ada data.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarTipe as $t): ?>
                            <tr>
                                <td><?= htmlspecialchars($t) ?></td>
                                <td>
                                    <div class="aksi-tabel">
                                        <button type="button" class="aksi-detail lihat-detail" data-judul="Detail Tipe Barang" data-detail="<?= htmlspecialchars(json_encode(['Nama Tipe' => $t], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>">Detail</button>
                                        <a class="aksi-edit" href="tipe_barang.php?edit=<?= rawurlencode($t) ?>">Edit</a>
                                        <form method="post" data-konfirmasi-hapus>
                                            <input type="hidden" name="aksi_data" value="hapus_tipe">
                                            <input type="hidden" name="tipe_target" value="<?= htmlspecialchars($t, ENT_QUOTES, 'UTF-8') ?>">
                                            <button class="aksi-hapus" type="submit">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    <?php endif ?>
                </tbody>
            </table>
        <?php endif ?>
    </div>
</body>

</html>
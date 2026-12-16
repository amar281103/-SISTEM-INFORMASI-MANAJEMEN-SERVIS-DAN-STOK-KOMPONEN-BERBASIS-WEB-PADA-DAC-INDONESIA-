<?php
require_once dirname(__DIR__) . '/api/unit.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unit Masuk - Dashboard Servis</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/assistant_widget.css">
    <link rel="stylesheet" href="../assets/css/masuk.css">
    
</head>

<body>

    <?php include dirname(__DIR__) . '/includes/hedr.php'; ?>

    <div class="kotak">
        <h2>📥 Catat Unit Masuk</h2>
        <div class="toolbar-unit">
            <a href="tipe_barang.php" class="link-tipe">⚙️ Kelola Daftar Tipe Barang</a>
            <div class="toolbar-unit-kanan">
                <a href="masuk.php?export=excel" class="btn-export">⬇️ Export Excel</a>
                <button type="button" class="btn-impor" data-toggle-target="form-impor-unit">⬆️ Impor</button>
            </div>
        </div>
        <form id="form-impor-unit" method="post" enctype="multipart/form-data" class="form-edit-data" hidden>
            <h3>Impor Banyak Unit</h3>
            <input type="hidden" name="aksi_data" value="impor_unit">
            <label>File CSV, XLS hasil ekspor aplikasi, atau XLSX. Kolom: No. Unit, Tipe Barang, Tanggal, Status.</label>
            <input type="file" name="file_impor" accept=".csv,.xls,.xlsx" required>
            <button type="submit" class="tombol-edit">Impor Unit</button>
        </form>

        <form method="post">
            <label for="nomor_unit">Nomor Unit <span class="required-marker">*</span></label>
            <input class="input-nomor-unit" type="text" id="nomor_unit" name="nomor_unit" value="<?= htmlspecialchars($nilaiNomorUnitInput, ENT_QUOTES, 'UTF-8') ?>" inputmode="numeric" pattern="[0-9]+" required>
            <p class="bantuan-nomor-unit">Nomor berikutnya terisi otomatis. Hapus atau ubah angka ini jika ingin memasukkan nomor lain.</p>

            <label>Pilih Tipe Barang <span class="required-marker">*</span></label>
            <select name="tipe_pilih" required>
                <option value="">-- Pilih dari Daftar --</option>
                <?php foreach ($daftarTipe as $t): ?>
                    <option value="<?= htmlspecialchars($t) ?>"><?= htmlspecialchars($t) ?></option>
                <?php endforeach ?>
            </select>

            <?php if (empty($daftarTipe)): ?>
                <p class="warning-tip">⚠️ Belum ada tipe barang! Klik "Kelola Daftar Tipe Barang" di atas untuk menambah.</p>
            <?php endif ?>

            <button type="submit" <?= empty($daftarTipe) ? 'disabled' : '' ?>>
                ✅ Simpan Unit
            </button>
        </form>

        <?php if ($pesanCrud !== '' || isset($_GET['pesan'])): ?>
            <div class="pesan-crud"><?= htmlspecialchars($pesanCrud !== '' ? $pesanCrud : 'Data unit berhasil ' . (($_GET['pesan'] ?? '') === 'unit_dihapus' ? 'dihapus.' : 'diperbarui.'), ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif ?>

        <?php if ($editUnit): ?>
            <form method="post" class="form-edit-data">
                <h3>Edit Data Unit</h3>
                <input type="hidden" name="aksi_data" value="edit_unit">
                <input type="hidden" name="id_target" value="<?= htmlspecialchars($editUnit['id'], ENT_QUOTES, 'UTF-8') ?>">
                <label>Nomor Unit</label>
                <input type="text" name="nomor_edit" value="<?= htmlspecialchars(preg_match('/^(\d+)-/', (string) $editUnit['id'], $nomorEdit) ? $nomorEdit[1] : '', ENT_QUOTES, 'UTF-8') ?>" inputmode="numeric" pattern="[0-9]+" required>
                <label>Tipe Barang</label>
                <select name="tipe_edit" required>
                    <?php foreach ($daftarTipe as $tipe): ?>
                        <option value="<?= htmlspecialchars($tipe, ENT_QUOTES, 'UTF-8') ?>" <?= $tipe === $editUnit['tipe'] ? ' selected' : '' ?>><?= htmlspecialchars($tipe) ?></option>
                    <?php endforeach ?>
                </select>
                <label>Tanggal</label>
                <input type="text" name="tanggal_edit" value="<?= htmlspecialchars($editUnit['tanggal'], ENT_QUOTES, 'UTF-8') ?>" required>
                <label>Status</label>
                <input type="text" name="status_edit" value="<?= htmlspecialchars($editUnit['status'], ENT_QUOTES, 'UTF-8') ?>" required>
                <button class="tombol-edit" type="submit">Simpan Perubahan</button>
                <a class="tombol-batal" href="masuk.php">Batal</a>
            </form>
        <?php elseif (isset($_GET['edit'])): ?>
            <p class="pesan-crud">Data unit yang akan diedit tidak ditemukan.</p>
        <?php endif ?>

        <h2 class="unit-list-heading">📋 Daftar Unit Masuk</h2>
        <table>
            <tr>
                <th>No. Unit</th>
                <th>Tipe Barang</th>
                <th>Tanggal</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
            <?php if (empty($daftarUnit)): ?>
                <tr>
                    <td colspan="5" class="kosong">Belum ada data unit masuk.</td>
                </tr>
            <?php else: ?>
                <?php foreach (array_reverse($daftarUnit) as $u): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($u['id'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars($u['tipe']) ?></td>
                        <td><?= htmlspecialchars($u['tanggal'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><span class="status"><?= htmlspecialchars($u['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                            <div class="aksi-tabel">
                                <button type="button" class="aksi-detail lihat-detail" data-judul="Detail Unit" data-detail="<?= htmlspecialchars(json_encode(['No. Unit' => $u['id'], 'Tipe Barang' => $u['tipe'], 'Tanggal' => $u['tanggal'], 'Status' => $u['status']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>">Detail</button>
                                <a class="aksi-edit" href="masuk.php?edit=<?= rawurlencode($u['id']) ?>">Edit</a>
                                <form method="post" data-konfirmasi-hapus>
                                    <input type="hidden" name="aksi_data" value="hapus_unit">
                                    <input type="hidden" name="id_target" value="<?= htmlspecialchars($u['id'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="aksi-hapus" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
            <?php endif ?>
        </table>
    </div>

</body>

</html>
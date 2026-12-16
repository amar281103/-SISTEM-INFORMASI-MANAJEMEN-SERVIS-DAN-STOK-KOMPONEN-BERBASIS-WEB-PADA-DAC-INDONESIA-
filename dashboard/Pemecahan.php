<?php
require_once dirname(__DIR__) . '/api/pemecahan.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemecahan Komponen</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/assistant_widget.css">
    <link rel="stylesheet" href="../assets/css/pemecahan.css">

</head>

<body>

    <?php include dirname(__DIR__) . '/includes/hedr.php'; ?>

    <div class="kotak">
        <h2>🔧 Pemecahan Komponen Unit</h2>

        <?php if (isset($_GET['sukses'])): ?>
            <div class="pesan-pemecahan pesan-pemecahan-sukses pesan-pemecahan-notifikasi">✅ Data berhasil disimpan!</div>
        <?php endif ?>

        <?= $pesan ?>

        <!-- BAGIAN TAMBAH KOMPONEN -->
        <div class="form-tambah">
            <h3>➕ Tambah Nama Komponen</h3>
            <form method="post">
                <input type="text" name="nama_komponen_baru" placeholder="Contoh: Motherboard, LCD, Keyboard..." required>
                <button type="submit" name="btn_tambah" class="btn-tambah">Simpan Nama Komponen</button>
            </form>
            <div class="daftar-saat-ini">
                <strong>Daftar Komponen:</strong><br>
                <?php if (empty($daftarNamaKomponen)): ?>
                    <span class="teks-kosong">(Kosong — silakan tambah)</span>
                <?php else: ?>
                    <?= implode(' — ', array_map('htmlspecialchars', $daftarNamaKomponen)) ?>
                <?php endif ?>
            </div>
        </div>

        <!-- FORM PEMECAHAN -->
        <form method="post">
            <!-- 1. Pilih Tipe Barang -->
            <label>1. Pilih Tipe Barang <span class="wajib">*</span></label>
            <select name="pilih_tipe" id="pilih_tipe" required>
                <option value="">-- Pilih Tipe Barang --</option>
                <?php foreach ($daftarTipeGroup as $tipe => $daftarNomor): ?>
                    <option value="<?= htmlspecialchars($tipe) ?>"><?= htmlspecialchars($tipe) ?></option>
                <?php endforeach ?>
            </select>

            <!-- 2. Pilih Nomor Unit — TANPA LABEL TIPE, HANYA NOMOR -->
            <div id="bagian_nomor" class="tersembunyi">
                <label>2. Pilih Nomor Unit <span class="wajib">*</span></label>
                <input type="search" id="cari_nomor_unit" placeholder="Ketik nomor unit, contoh: 090" autocomplete="off" aria-label="Cari nomor unit">
                <select name="id_unit" id="pilih_nomor" required>
                    <option value="">-- Pilih Nomor --</option>
                    <?php
                    // Tampilkan hanya nomor, tanpa optgroup yang menampilkan nama tipe
                    foreach ($daftarTipeGroup as $tipe => $daftarNomor):
                        foreach ($daftarNomor as $item):
                    ?>
                            <option value="<?= $item['id'] ?>" data-tipe="<?= htmlspecialchars($tipe) ?>">
                                <?= $item['nomor'] ?>
                            </option>
                    <?php
                        endforeach;
                    endforeach;
                    ?>
                </select>
            </div>

            <!-- Nomor yang terpilih -->
            <label>3. Nomor Unit Terpilih</label>
            <div class="nomor-tampil" id="nomor_terpilih">— Pilih Dulu —</div>

            <!-- 4. Nama Komponen -->
            <label>4. Nama Komponen <span class="wajib">*</span></label>
            <select name="nama_komponen" required>
                <option value="">-- Pilih Komponen --</option>
                <?php foreach ($daftarNamaKomponen as $k): ?>
                    <option value="<?= htmlspecialchars($k) ?>"><?= htmlspecialchars($k) ?></option>
                <?php endforeach ?>
            </select>
            <?php if (empty($daftarNamaKomponen)): ?>
                <p class="peringatan-komponen">⚠️ Tambahkan nama komponen di bagian atas dulu!</p>
            <?php endif ?>

            <!-- 5. Nomor Serial -->
            <label>5. Nomor Serial Number <span class="opsional">(jika ada)</span></label>
            <input type="text" name="nomor_serial" placeholder="Kosongkan jika tidak ada">

            <!-- 6. Kondisi -->
            <label>6. Kondisi <span class="wajib">*</span></label>
            <select name="kondisi" required>
                <option value="">-- Pilih Kondisi --</option>
                <option value="Bagus / Berfungsi">✅ Bagus / Berfungsi</option>
                <option value="Perlu Pemeriksaan">⚠️ Perlu Pemeriksaan</option>
                <option value="Rusak">❌ Rusak</option>
            </select>

            <!-- 7. Tujuan -->
            <label>7. Tujuan Penggunaan <span class="wajib">*</span></label>
            <select name="tujuan" required>
                <option value="">-- Pilih Tujuan --</option>
                <option value="Service Center CSB">Service Center CSB</option>
                <option value="Diperbaiki">Diperbaiki</option>
                <option value="Retur ke vendor">Retur ke vendor</option>
            </select>

            <!-- 8. Nomor Permintaan -->
            <label>8. Nomor Permintaan <span class="opsional">(jika ada)</span></label>
            <input type="text" name="nomor_permintaan" placeholder="Kosongkan jika tidak ada">

            <button type="submit" name="btn_simpan" class="btn-simpan" <?= empty($daftarNamaKomponen) ? 'disabled' : '' ?>>
                ✅ Simpan Data Pemecahan
            </button>
        </form>

        <!-- TABEL DAFTAR -->
        <div class="judul-tabel">
            <h3>Daftar Pemecahan Komponen</h3>
            <div>
                <a href="Pemecahan.php?export=excel" class="btn-export">⬇️ Export Excel</a>
                <button type="button" class="btn-impor" data-toggle-target="form-impor-komponen">⬆️ Impor</button>
            </div>
        </div>
        <form id="form-impor-komponen" method="post" enctype="multipart/form-data" class="form-edit-data" hidden>
            <h3>Impor Banyak Pemecahan</h3>
            <input type="hidden" name="aksi_data" value="impor_komponen">
            <label>File CSV, XLS hasil ekspor aplikasi, atau XLSX. Kolom: No. Unit, Tipe Barang, Nama Komponen, No. Serial, Kondisi, Tujuan, No. Permintaan.</label>
            <input type="file" name="file_impor" accept=".csv,.xls,.xlsx" required>
            <button type="submit" class="tombol-edit">Impor Pemecahan</button>
        </form>
        <?php if ($editKomponen): ?>
            <form method="post" class="form-edit-data">
                <h3>Edit Data Pemecahan</h3>
                <input type="hidden" name="aksi_data" value="edit_komponen">
                <input type="hidden" name="id_target" value="<?= htmlspecialchars($editKomponen['id'], ENT_QUOTES, 'UTF-8') ?>">
                <label>Unit</label>
                <select name="id_unit_edit" required>
                    <?php foreach ($daftarUnit as $unit): ?>
                        <option value="<?= htmlspecialchars($unit['id'], ENT_QUOTES, 'UTF-8') ?>" <?= $unit['id'] === $editKomponen['id_unit'] ? ' selected' : '' ?>><?= htmlspecialchars($unit['id'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach ?>
                </select>
                <label>Nama Komponen</label>
                <select name="nama_komponen_edit" required>
                    <?php foreach ($daftarNamaKomponen as $nama): ?>
                        <option value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>" <?= $nama === $editKomponen['nama_komponen'] ? ' selected' : '' ?>><?= htmlspecialchars($nama) ?></option>
                    <?php endforeach ?>
                </select>
                <label>Nomor Serial</label>
                <input name="nomor_serial_edit" value="<?= htmlspecialchars($editKomponen['nomor_serial'], ENT_QUOTES, 'UTF-8') ?>">
                <label>Kondisi</label>
                <select name="kondisi_edit" required>
                    <?php foreach (['Bagus / Berfungsi', 'Perlu Pemeriksaan', 'Rusak'] as $opsi): ?>
                        <option value="<?= htmlspecialchars($opsi, ENT_QUOTES, 'UTF-8') ?>" <?= $opsi === $editKomponen['kondisi'] ? ' selected' : '' ?>><?= htmlspecialchars($opsi) ?></option>
                    <?php endforeach ?>
                </select>
                <label>Tujuan</label>
                <select name="tujuan_edit" required>
                    <?php foreach (['Service Center CSB', 'Diperbaiki', 'Retur ke vendor'] as $opsi): ?>
                        <option value="<?= htmlspecialchars($opsi, ENT_QUOTES, 'UTF-8') ?>" <?= $opsi === $editKomponen['tujuan'] ? ' selected' : '' ?>><?= htmlspecialchars($opsi) ?></option>
                    <?php endforeach ?>
                </select>
                <label>Nomor Permintaan</label>
                <input name="nomor_permintaan_edit" value="<?= htmlspecialchars($editKomponen['nomor_permintaan'], ENT_QUOTES, 'UTF-8') ?>">
                <button class="tombol-edit" type="submit">Simpan Perubahan</button>
                <a class="tombol-batal" href="Pemecahan.php">Batal</a>
            </form>
        <?php elseif (isset($_GET['edit'])): ?>
            <p class="pesan-crud">Data pemecahan yang akan diedit tidak ditemukan.</p>
        <?php endif ?>
        <table>
            <tr>
                <th>No. Unit</th>
                <th>Tipe Barang</th>
                <th>Nama Komponen</th>
                <th>No. Serial</th>
                <th>Kondisi</th>
                <th>Tujuan</th>
                <th>No. Permintaan</th>
                <th>Aksi</th>
            </tr>
            <?php if (empty($daftarKomponen)): ?>
                <tr>
                    <td colspan="8" class="tabel-kosong">Belum ada data.</td>
                </tr>
            <?php else: ?>
                <?php foreach (array_reverse($daftarKomponen) as $k): ?>
                    <tr>
                        <td><strong><?= ambilNomorUnit($k['id_unit']) ?></strong></td>
                        <td><?= preg_replace('/^\d+-/', '', $k['id_unit']) ?></td>
                        <td><?= htmlspecialchars($k['nama_komponen']) ?></td>
                        <td><?= $k['nomor_serial'] === '-' ? '<span class="nilai-kosong">-</span>' : htmlspecialchars($k['nomor_serial']) ?></td>
                        <td><?= htmlspecialchars($k['kondisi']) ?></td>
                        <td><?= htmlspecialchars($k['tujuan']) ?></td>
                        <td><?= $k['nomor_permintaan'] === '-' ? '<span class="nilai-kosong">-</span>' : htmlspecialchars($k['nomor_permintaan']) ?></td>
                        <td>
                            <div class="aksi-tabel">
                                <button type="button" class="aksi-detail lihat-detail" data-judul="Detail Pemecahan" data-detail="<?= htmlspecialchars(json_encode(['No. Unit' => $k['id_unit'], 'Tipe Barang' => preg_replace('/^\d+-/', '', $k['id_unit']), 'Nama Komponen' => $k['nama_komponen'], 'No. Serial' => $k['nomor_serial'], 'Kondisi' => $k['kondisi'], 'Tujuan' => $k['tujuan'], 'No. Permintaan' => $k['nomor_permintaan'], 'Tanggal' => $k['tanggal']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>">Detail</button>
                                <a class="aksi-edit" href="Pemecahan.php?edit=<?= rawurlencode($k['id']) ?>">Edit</a>
                                <form method="post" data-konfirmasi-hapus>
                                    <input type="hidden" name="aksi_data" value="hapus_komponen">
                                    <input type="hidden" name="id_target" value="<?= htmlspecialchars($k['id'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="aksi-hapus" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
            <?php endif ?>
        </table>
    </div>

    <script src="../assets/js/pemecahan.js"></script>

</body>

</html>
<?php
require_once dirname(__DIR__) . '/api/pengembalian.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Sparepart</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/assistant_widget.css">
    <link rel="stylesheet" href="../assets/css/pengembalian.css">

</head>

<body>

    <?php include dirname(__DIR__) . '/includes/hedr.php'; ?>

    <div class="wadah">
        <h2>🔄 Pengembalian Sparepart</h2>

        <?php if (isset($_GET['sukses'])): ?>
            <div class="pesan-pengembalian pesan-pengembalian-sukses">✅ Pengembalian berhasil dicatat!</div>
        <?php endif ?>

        <a href="Pengembalian.php?export=excel" class="btn-export">⬇️ Export Excel</a>
        <button type="button" class="btn-impor" data-toggle-target="form-impor-pengembalian">⬆️ Impor</button>
        <form id="form-impor-pengembalian" method="post" enctype="multipart/form-data" class="form-edit-data" hidden>
            <h3>Impor Banyak Pengembalian</h3>
            <input type="hidden" name="aksi_data" value="impor_pengembalian">
            <label>File CSV, XLS hasil ekspor aplikasi (sheet pertama), atau XLSX. Kolom: Tanggal Kembali, No. Unit, Nama Komponen, No. Serial, Alasan, Keterangan.</label>
            <input type="file" name="file_impor" accept=".csv,.xls,.xlsx" required>
            <button type="submit" class="tombol-edit">Impor Pengembalian</button>
        </form>

        <?= $pesan ?>

        <!-- FORM PENGEMBALIAN -->
        <div class="kotak">
            <form method="post">
                <!-- 1. Pilih Tipe Barang -->
                <label>1. Pilih Tipe Barang <span class="wajib">*</span></label>
                <select name="pilih_tipe" id="pilih_tipe" required>
                    <option value="">-- Pilih Tipe Barang --</option>
                    <?php foreach ($daftarTipeGroup as $tipe => $daftarNomor): ?>
                        <option value="<?= htmlspecialchars($tipe) ?>"><?= htmlspecialchars($tipe) ?></option>
                    <?php endforeach ?>
                </select>

                <!-- 2. Pilih Nomor Unit -->
                <div id="bagian_nomor" class="tersembunyi">
                    <label>2. Pilih Nomor Unit <span class="wajib">*</span></label>
                    <input type="search" id="cari_nomor_unit" placeholder="Ketik nomor unit, contoh: 090" autocomplete="off" aria-label="Cari nomor unit">
                    <select name="id_unit" id="pilih_nomor" required>
                        <option value="">-- Pilih Nomor --</option>
                        <?php
                        foreach ($daftarTipeGroup as $tipe => $daftarNomor):
                            foreach ($daftarNomor as $item):
                        ?>
                                <option value="<?= $item['id'] ?>" data-tipe="<?= htmlspecialchars($tipe) ?>">
                                    <?= $item['nomor'] ?>
                                </option>
                        <?php endforeach;
                        endforeach; ?>
                    </select>
                </div>

                <!-- Nomor Terpilih -->
                <label>3. Nomor Unit Terpilih</label>
                <div class="nomor-tampil" id="nomor_terpilih">— Pilih Dulu —</div>

                <!-- 4. Pilih Nama Komponen (hanya yang belum dikembalikan) -->
                <div id="bagian_komponen" class="tersembunyi">
                    <label>4. Pilih Nama Komponen yang Dikembalikan <span class="wajib">*</span></label>
                    <select name="id_komponen" id="pilih_komponen" required>
                        <option value="">-- Pilih Komponen --</option>
                        <!-- Diupload otomatis oleh JavaScript -->
                    </select>
                    <label for="nomor_serial_terpilih">No. Serial</label>
                    <input type="text" id="nomor_serial_terpilih" name="nomor_serial" value="" placeholder="Masukkan No. Serial (opsional)">
                </div>

                <!-- 5. Alasan Pengembalian -->
                <label>5. Alasan Pengembalian <span class="wajib">*</span></label>
                <select name="alasan" required>
                    <option value="">-- Pilih Alasan --</option>
                    <option value="Balikan Service CSB">Balikan Service CSB</option>
                    <option value="Buffer">Buffer</option>
                    <option value="Balikan Retur Vendor">Balikan Retur Vendor</option>
                    <option value="Selesai Perbaikan">Selesai Perbaikan</option>
                    <option value="Lainnya">Lainnya</option>
                </select>

                <!-- 6. Keterangan -->
                <label>6. Keterangan Tambahan <span class="opsional">(jika ada)</span></label>
                <textarea name="keterangan" rows="3" placeholder="Kosongkan jika tidak ada"></textarea>

                <button type="submit" name="btn_kembalikan" class="btn-simpan">✅ Simpan Pengembalian</button>
            </form>
        </div>

        <!-- RIWAYAT PENGEMBALIAN -->
        <div class="kotak">
            <h3>📋 Riwayat Pengembalian</h3>
            <?php if ($editPengembalian): ?>
                <form method="post" class="form-edit-data">
                    <h3>Edit Data Pengembalian</h3>
                    <input type="hidden" name="aksi_data" value="edit_pengembalian">
                    <input type="hidden" name="id_target" value="<?= htmlspecialchars($editPengembalian['id'], ENT_QUOTES, 'UTF-8') ?>">
                    <label>Nama Komponen</label>
                    <input name="nama_komponen_edit" value="<?= htmlspecialchars($editPengembalian['nama_komponen'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                    <label>No. Unit</label>
                    <input name="nomor_unit_edit" value="<?= htmlspecialchars(ambilNomorUnit((string) ($editPengembalian['id_unit'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" required>
                    <label>Tipe Barang</label>
                    <input name="tipe_barang_edit" value="<?= htmlspecialchars($editPengembalian['tipe_barang'] ?? preg_replace('/^\d+-/', '', (string) ($editPengembalian['id_unit'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" required>
                    <label>No. Serial (SN)</label>
                    <input name="nomor_serial_edit" value="<?= htmlspecialchars(($editPengembalian['nomor_serial'] ?? '-') === '-' ? '' : ($editPengembalian['nomor_serial'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    <label>Alasan Pengembalian</label>
                    <input name="alasan_edit" value="<?= htmlspecialchars($editPengembalian['alasan'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <label>Keterangan</label>
                    <textarea name="keterangan_edit" rows="3"><?= htmlspecialchars($editPengembalian['keterangan'] === '-' ? '' : $editPengembalian['keterangan'], ENT_QUOTES, 'UTF-8') ?></textarea>
                    <label>Tanggal Pengembalian</label>
                    <input name="tanggal_edit" value="<?= htmlspecialchars($editPengembalian['tanggal_kembali'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <button class="tombol-edit" type="submit">Simpan Perubahan</button>
                    <a class="tombol-batal" href="Pengembalian.php">Batal</a>
                </form>
            <?php elseif (isset($_GET['edit'])): ?>
                <p class="pesan-crud">Data pengembalian yang akan diedit tidak ditemukan.</p>
            <?php endif ?>
            <?php if (empty($daftarKembali)): ?>
                <p class="kosong">Belum ada komponen yang dikembalikan.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Tanggal Kembali</th>
                        <th>No. Unit</th>
                        <th>Tipe Barang</th>
                        <th>Nama Komponen</th>
                        <th>No. Serial</th>
                        <th>Alasan</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                    <?php foreach (array_reverse($daftarKembali) as $k): ?>
                        <tr>
                            <td><?= htmlspecialchars($k['tanggal_kembali']) ?></td>
                            <td><strong><?= ambilNomorUnit($k['id_unit']) ?></strong></td>
                            <td><?= htmlspecialchars($k['tipe_barang'] ?? preg_replace('/^\d+-/', '', (string) ($k['id_unit'] ?? '')), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="sudah-kembali"><?= htmlspecialchars($k['nama_komponen']) ?></td>
                            <td><?= $k['nomor_serial'] === '-' ? '<span class="nilai-kosong">-</span>' : htmlspecialchars($k['nomor_serial']) ?></td>
                            <td><?= htmlspecialchars($k['alasan']) ?></td>
                            <td><?= $k['keterangan'] === '-' ? '<span class="nilai-kosong">-</span>' : htmlspecialchars($k['keterangan']) ?></td>
                            <td>
                                <div class="aksi-tabel">
                                    <button type="button" class="aksi-detail lihat-detail" data-judul="Detail Pengembalian" data-detail="<?= htmlspecialchars(json_encode(['Tanggal Kembali' => $k['tanggal_kembali'], 'No. Unit' => $k['id_unit'], 'Tipe Barang' => $k['tipe_barang'] ?? preg_replace('/^\d+-/', '', (string) ($k['id_unit'] ?? '')), 'Nama Komponen' => $k['nama_komponen'], 'No. Serial' => $k['nomor_serial'], 'Kondisi Saat Diambil' => $k['kondisi_saat_ambil'], 'Alasan' => $k['alasan'], 'Keterangan' => $k['keterangan']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>">Detail</button>
                                    <a class="aksi-edit" href="Pengembalian.php?edit=<?= rawurlencode($k['id']) ?>">Edit</a>
                                    <form method="post" data-konfirmasi-hapus>
                                        <input type="hidden" name="aksi_data" value="hapus_pengembalian">
                                        <input type="hidden" name="id_target" value="<?= htmlspecialchars($k['id'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="aksi-hapus" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </table>
            <?php endif ?>
        </div>

        <!-- BELUM DIKEMBALIKAN -->
        <div class="kotak">
            <h3>📦 Komponen Belum Dikembalikan / Tersimpan</h3>
            <?php
            $belumKembali = [];
            foreach ($daftarKomponen as $k) {
                if (!sudahDikembalikan($k['id'], $daftarKembali)) {
                    $belumKembali[] = $k;
                }
            }
            if (empty($belumKembali)):
            ?>
                <p class="kosong">Semua komponen sudah dikembalikan atau belum ada data.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>No. Unit</th>
                        <th>Tipe Barang</th>
                        <th>Nama Komponen</th>
                        <th>No. Serial</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                    <?php foreach ($belumKembali as $k): ?>
                        <tr>
                            <td><strong><?= ambilNomorUnit($k['id_unit']) ?></strong></td>
                            <td><?= preg_replace('/^\d+-/', '', $k['id_unit']) ?></td>
                            <td><?= htmlspecialchars($k['nama_komponen']) ?></td>
                            <td><?= $k['nomor_serial'] === '-' ? '<span class="nilai-kosong">-</span>' : htmlspecialchars($k['nomor_serial']) ?></td>
                            <td><?= htmlspecialchars($k['kondisi']) ?></td>
                            <td class="belum-kembali">⏳ Belum Dikembalikan</td>
                            <td>
                                <div class="aksi-tabel">
                                    <button type="button" class="aksi-detail lihat-detail" data-judul="Detail Komponen" data-detail="<?= htmlspecialchars(json_encode(['No. Unit' => $k['id_unit'], 'Nama Komponen' => $k['nama_komponen'], 'No. Serial' => $k['nomor_serial'], 'Kondisi' => $k['kondisi'], 'Tujuan' => $k['tujuan'], 'No. Permintaan' => $k['nomor_permintaan'], 'Tanggal Dicatat' => $k['tanggal']], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>">Detail</button>
                                    <a class="aksi-edit" href="Pemecahan.php?edit=<?= rawurlencode($k['id']) ?>">Edit</a>
                                    <form method="post" action="Pemecahan.php" data-konfirmasi-hapus>
                                        <input type="hidden" name="aksi_data" value="hapus_komponen">
                                        <input type="hidden" name="id_target" value="<?= htmlspecialchars($k['id'], ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="aksi-hapus" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </table>
            <?php endif ?>
        </div>
    </div>

    <script type="application/json" id="data-pengembalian">
        <?= json_encode(["komponen" => $daftarKomponen, "sudahKembali" => array_column($daftarKembali, "id_komponen")], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>
    </script>
    <script src="../assets/js/pengembalian.js"></script>

</body>

</html>
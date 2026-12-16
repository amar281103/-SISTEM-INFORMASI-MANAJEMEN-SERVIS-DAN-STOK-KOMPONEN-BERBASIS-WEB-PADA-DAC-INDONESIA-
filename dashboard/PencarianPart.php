<?php
require_once dirname(__DIR__) . '/api/pemecahan.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencarian Part - Dashboard Servis</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/assistant_widget.css">
    <link rel="stylesheet" href="../assets/css/pencarian_part.css">
</head>

<body>
    <?php include dirname(__DIR__) . '/includes/hedr.php'; ?>

    <main class="wadah-pencarian-part">
        <div class="judul-halaman">
            <div>
                <p class="judul-keterangan">Pemecahan Komponen</p>
                <h1>Pencarian Part</h1>
            </div>
        </div>

        <section class="panel-pencarian" aria-labelledby="judul-belum-dipecah">
            <h2 id="judul-belum-dipecah">Cari Unit yang Belum Dipecah</h2>
            <form method="get" class="form-pencarian">
                <div class="field-pencarian">
                    <label for="tipe_belum_dipecah">Tipe Barang</label>
                    <select name="tipe_belum_dipecah" id="tipe_belum_dipecah" required>
                        <option value="">-- Pilih Tipe Barang --</option>
                        <?php foreach ($daftarTipeGroup as $tipe => $daftarNomor): ?>
                            <option value="<?= htmlspecialchars($tipe, ENT_QUOTES, 'UTF-8') ?>" <?= $tipe === $tipeBelumDipecah ? 'selected' : '' ?>><?= htmlspecialchars($tipe) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>

                <div class="field-pencarian">
                    <label for="komponen_belum_dipecah">Nama Komponen</label>
                    <select name="komponen_belum_dipecah" id="komponen_belum_dipecah" required>
                        <option value="">-- Pilih Nama Komponen --</option>
                        <?php foreach ($daftarNamaKomponen as $nama): ?>
                            <option value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>" <?= $nama === $namaKomponenBelumDipecah ? 'selected' : '' ?>><?= htmlspecialchars($nama) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>

                <button type="submit" name="cari_belum_dipecah" value="1">Cari Belum Dipecah</button>
            </form>

            <?php if ($pencarianBelumDipecahDikirim): ?>
                <div class="hasil-pencarian" aria-live="polite">
                    <?php if ($pesanPencarianBelumDipecah !== ''): ?>
                        <p class="pesan-hasil"><?= htmlspecialchars($pesanPencarianBelumDipecah, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php elseif ($hasilBelumDipecah === []): ?>
                        <p class="pesan-hasil">Semua unit tipe <?= htmlspecialchars($tipeBelumDipecah, ENT_QUOTES, 'UTF-8') ?> sudah memiliki pemecahan aktif <?= htmlspecialchars($namaKomponenBelumDipecah, ENT_QUOTES, 'UTF-8') ?>.</p>
                    <?php else: ?>
                        <strong class="ringkasan-hasil">Terdapat <?= count($hasilBelumDipecah) ?> unit yang belum memiliki pemecahan aktif <?= htmlspecialchars($namaKomponenBelumDipecah, ENT_QUOTES, 'UTF-8') ?>.</strong>
                        <div class="bungkus-hasil-tabel">
                            <table>
                                <thead>
                                    <tr>
                                        <th>No. Unit</th>
                                        <th>Tipe Barang</th>
                                        <th>Komponen Dicari</th>
                                        <th>Komponen Lain Belum Dipecah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($hasilBelumDipecah as $unit): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($unit['nomor'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($unit['tipe'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($namaKomponenBelumDipecah, ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= $unit['komponen_lain'] === [] ? 'Tidak ada' : htmlspecialchars(implode(', ', $unit['komponen_lain']), ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </section>

        <section class="panel-pencarian" aria-labelledby="judul-sudah-dipecah">
            <h2 id="judul-sudah-dipecah">Cari Unit yang Sudah Dipecah</h2>
            <form method="get" class="form-pencarian">
                <div class="field-pencarian">
                    <label for="tipe_sudah_dipecah">Tipe Barang</label>
                    <select name="tipe_sudah_dipecah" id="tipe_sudah_dipecah" required>
                        <option value="">-- Pilih Tipe Barang --</option>
                        <?php foreach ($daftarTipeGroup as $tipe => $daftarNomor): ?>
                            <option value="<?= htmlspecialchars($tipe, ENT_QUOTES, 'UTF-8') ?>" <?= $tipe === $tipeSudahDipecah ? 'selected' : '' ?>><?= htmlspecialchars($tipe) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>

                <div class="field-pencarian">
                    <label for="komponen_sudah_dipecah">Nama Komponen</label>
                    <select name="komponen_sudah_dipecah" id="komponen_sudah_dipecah" required>
                        <option value="">-- Pilih Nama Komponen --</option>
                        <?php foreach ($daftarNamaKomponen as $nama): ?>
                            <option value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>" <?= $nama === $namaKomponenSudahDipecah ? 'selected' : '' ?>><?= htmlspecialchars($nama) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>

                <button type="submit" name="cari_sudah_dipecah" value="1">Cari Sudah Dipecah</button>
            </form>

            <?php if ($pencarianSudahDipecahDikirim): ?>
                <div class="hasil-pencarian" aria-live="polite">
                    <?php if ($pesanPencarianSudahDipecah !== ''): ?>
                        <p class="pesan-hasil"><?= htmlspecialchars($pesanPencarianSudahDipecah, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php elseif ($hasilSudahDipecah === []): ?>
                        <p class="pesan-hasil">Tidak ada unit tipe <?= htmlspecialchars($tipeSudahDipecah, ENT_QUOTES, 'UTF-8') ?> yang memiliki pemecahan aktif <?= htmlspecialchars($namaKomponenSudahDipecah, ENT_QUOTES, 'UTF-8') ?>.</p>
                    <?php else: ?>
                        <strong class="ringkasan-hasil">Terdapat <?= count($hasilSudahDipecah) ?> unit yang sudah memiliki pemecahan aktif <?= htmlspecialchars($namaKomponenSudahDipecah, ENT_QUOTES, 'UTF-8') ?>.</strong>
                        <div class="bungkus-hasil-tabel">
                            <table>
                                <thead>
                                    <tr>
                                        <th>No. Unit</th>
                                        <th>Tipe Barang</th>
                                        <th>Komponen</th>
                                        <th>No. Serial</th>
                                        <th>Kondisi</th>
                                        <th>Tujuan</th>
                                        <th>No. Permintaan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($hasilSudahDipecah as $unit): ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($unit['nomor'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                            <td><?= htmlspecialchars($unit['tipe'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($unit['nama_komponen'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($unit['nomor_serial'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($unit['kondisi'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($unit['tujuan'], ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($unit['nomor_permintaan'], ENT_QUOTES, 'UTF-8') ?></td>
                                        </tr>
                                    <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </section>
    </main>
</body>

</html>
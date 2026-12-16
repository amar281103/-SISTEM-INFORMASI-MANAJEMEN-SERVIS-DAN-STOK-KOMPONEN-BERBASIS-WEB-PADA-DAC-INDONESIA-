<?php
require_once dirname(__DIR__) . '/api/dashboard.php';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Servis - Ringkasan Data</title>
    <link rel="stylesheet" href="../assets/css/navigation.css">
    <link rel="stylesheet" href="../assets/css/assistant_widget.css">
    <link rel="stylesheet" href="../assets/css/index.css">
    
</head>

<body>

    <?php include dirname(__DIR__) . '/includes/hedr.php'; ?>

    <div class="wadah">
        <h1>📊 DASHBOARD SERVIS & STOK</h1>

        <p class="dashboard-export-container">
            <a href="index.php?export=excel" class="dashboard-export-link">⬇️ Export Excel Dashboard</a>
        </p>

        <!-- KARTU RINGKASAN ATAS -->
        <div class="grid-atas">
            <div class="kartu biru">
                <h3>Total Tipe Barang</h3>
                <div class="angka"><?= count($jumlahUnitPerTipe) ?></div>
            </div>
            <div class="kartu hijau">
                <h3>Total Unit Masuk</h3>
                <div class="angka"><?= $totalUnit ?></div>
            </div>
            <div class="kartu oranye">
                <h3>Jenis Komponen Dipecah</h3>
                <div class="angka"><?= count($ringkasanKomponen) ?></div>
            </div>
            <div class="kartu ungu">
                <h3>Total Komponen Dicatat</h3>
                <div class="angka"><?= $totalKomponen ?></div>
            </div>
        </div>

        <!-- BAGIAN 1: DAFTAR TIPE BARANG & JUMLAH UNIT -->
        <div class="kotak-bagian">
            <h2>📦 Daftar Tipe Barang & Jumlah Unit</h2>

            <?php if (empty($jumlahUnitPerTipe)): ?>
                <p class="kosong">Belum ada data unit. Silakan masukkan data di halaman <a href="masuk.php">Unit Masuk</a>.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>No</th>
                        <th>Nama Tipe Barang</th>
                        <th>Jumlah Unit</th>
                    </tr>
                    <?php $no = 1;
                    foreach ($jumlahUnitPerTipe as $namaTipe => $jumlah): ?>
                        <tr>
                            <td><?= $no ?>.</td>
                            <td><?= htmlspecialchars($namaTipe) ?></td>
                            <td class="jumlah"><?= $jumlah ?> unit</td>
                        </tr>
                    <?php $no++;
                    endforeach ?>
                </table>
            <?php endif ?>
        </div>

        <!-- BAGIAN 2: RINGKASAN KOMPONEN BERDASARKAN TIPE BARANG -->
        <div class="kotak-bagian">
            <h2>🔩 Komponen yang Dipecah — Berdasarkan Tipe Barang</h2>

            <?php if (empty($komponenPerTipe)): ?>
                <p class="kosong">Belum ada data pemecahan. Silakan catat di <a href="Pemecahan.php">Pemecahan Komponen</a>.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Nama Tipe Barang / Komponen</th>
                        <th>Jumlah</th>
                    </tr>
                    <?php foreach ($komponenPerTipe as $namaTipe => $daftarKmp): ?>
                        <tr class="tipe-baris">
                            <td><?= htmlspecialchars($namaTipe) ?></td>
                            <td class="jumlah"><?= array_sum($daftarKmp) ?> komponen</td>
                        </tr>
                        <?php foreach ($daftarKmp as $namaKmp => $jml): ?>
                            <tr>
                                <td class="kmp-baris">— <?= htmlspecialchars($namaKmp) ?></td>
                                <td><?= $jml ?> pcs</td>
                            </tr>
                        <?php endforeach ?>
                    <?php endforeach ?>
                </table>
            <?php endif ?>
        </div>

        <!-- BAGIAN 3: TOTAL SEMUA KOMPONEN SECARA KESELURUHAN -->
        <div class="kotak-bagian">
            <h2>📋 Ringkasan Semua Komponen</h2>

            <?php if (empty($ringkasanKomponen)): ?>
                <p class="kosong">Belum ada komponen yang dipecah.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Nama Komponen</th>
                        <th>Total Jumlah</th>
                    </tr>
                    <?php foreach ($ringkasanKomponen as $nama => $jumlah): ?>
                        <tr>
                            <td><?= htmlspecialchars($nama) ?></td>
                            <td class="jumlah"><?= $jumlah ?> pcs</td>
                        </tr>
                    <?php endforeach ?>
                    <tr class="dashboard-total-row">
                        <td>GRAND TOTAL</td>
                        <td class="jumlah"><?= $totalKomponen ?> komponen</td>
                    </tr>
                </table>
            <?php endif ?>
        </div>

    </div>

</body>

</html>